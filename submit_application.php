<?php

/*
|--------------------------------------------------------------------------
| DATABASE CONNECTION
|--------------------------------------------------------------------------
*/

$host = "localhost";
$dbname = "chiredzi_institute";
$username = "root";
$password = "";

try {

    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password
    );

    $pdo->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
    );

} catch (PDOException $e) {

    die(
        "Database connection failed."
    );

}


/*
|--------------------------------------------------------------------------
| CHECK REQUEST
|--------------------------------------------------------------------------
*/

if (
    $_SERVER["REQUEST_METHOD"] !== "POST"
) {

    die(
        "Invalid request."
    );

}


/*
|--------------------------------------------------------------------------
| GET FORM DATA
|--------------------------------------------------------------------------
*/

$names =
    trim(
        $_POST["names"] ?? ""
    );

$surname =
    trim(
        $_POST["surname"] ?? ""
    );

$dob =
    trim(
        $_POST["dob"] ?? ""
    );

$sex =
    trim(
        $_POST["sex"] ?? ""
    );

$contact =
    trim(
        $_POST["contact"] ?? ""
    );

$address =
    trim(
        $_POST["address"] ?? ""
    );

$nationality =
    trim(
        $_POST["nationality"] ?? ""
    );

$citizenship =
    trim(
        $_POST["citizenship"] ?? ""
    );


/*
|--------------------------------------------------------------------------
| GET PROGRAMME DETAILS
|--------------------------------------------------------------------------
*/

$course =
    trim(
        $_POST["course"] ?? ""
    );

$level =
    trim(
        $_POST["level"] ?? ""
    );


/*
|--------------------------------------------------------------------------
| REQUIRED FIELDS
|--------------------------------------------------------------------------
*/

if (

    empty($names) ||

    empty($surname) ||

    empty($dob) ||

    empty($sex) ||

    empty($contact) ||

    empty($address) ||

    empty($nationality) ||

    empty($citizenship) ||

    empty($course) ||

    empty($level)

) {

    die(
        "Please complete all required fields."
    );

}


/*
|--------------------------------------------------------------------------
| VALIDATE DATE OF BIRTH
|--------------------------------------------------------------------------
*/

$dobDate =
    DateTime::createFromFormat(
        "Y-m-d",
        $dob
    );


if (

    !$dobDate ||

    $dobDate->format("Y-m-d") !== $dob

) {

    die(
        "Invalid date of birth."
    );

}


/*
|--------------------------------------------------------------------------
| VALIDATE PROGRAMME LEVEL
|--------------------------------------------------------------------------
*/

$allowedLevels = [

    "NFC",

    "NC",

    "ND",

    "HND"

];


if (
    !in_array(
        $level,
        $allowedLevels,
        true
    )
) {

    die(
        "Invalid programme level."
    );

}


/*
|--------------------------------------------------------------------------
| VALIDATE COURSE
|--------------------------------------------------------------------------
*/

$allowedCourses = [

    "Human Resource Management",

    "Book Keeping",

    "Computer Programming",

    "Computer Operations & Packages",

    "Purchasing & Supply",

    "Accountancy",

    "Information Technology",

    "Sales & Marketing",

    "Diesel Plant Fitting",

    "Car Maintenance",

    "Tractor Maintenance",

    "Fabrication",

    "Basic Welding",

    "Brick and Block Laying",

    "Plumbing & Drain Laying",

    "Engineering Drawing",

    "Building Technology"

];


if (
    !in_array(
        $course,
        $allowedCourses,
        true
    )
) {

    die(
        "Invalid course selected."
    );

}


/*
|--------------------------------------------------------------------------
| UPLOAD DIRECTORY
|--------------------------------------------------------------------------
*/

$uploadDirectory =
    "uploads/";


if (
    !is_dir(
        $uploadDirectory
    )
) {

    mkdir(
        $uploadDirectory,
        0755,
        true
    );

}


/*
|--------------------------------------------------------------------------
| FUNCTION TO VALIDATE PDF
|--------------------------------------------------------------------------
*/

function uploadPDF(
    $file,
    $maxSizeMB,
    $prefix
) {

    global $uploadDirectory;


    /*
    |----------------------------------------------------------------------
    | CHECK UPLOAD ERROR
    |----------------------------------------------------------------------
    */

    if (

        !isset($file) ||

        $file["error"] !== UPLOAD_ERR_OK

    ) {

        die(

            "Error uploading " .

            htmlspecialchars(
                $file["name"] ?? "file"
            )

        );

    }


    /*
    |----------------------------------------------------------------------
    | CHECK FILE SIZE
    |----------------------------------------------------------------------
    */

    $maxSize =
        $maxSizeMB *
        1024 *
        1024;


    if (
        $file["size"] > $maxSize
    ) {

        die(

            htmlspecialchars(
                $file["name"]
            )

            .

            " is larger than "

            .

            $maxSizeMB

            .

            " MB."

        );

    }


    /*
    |----------------------------------------------------------------------
    | CHECK MIME TYPE
    |----------------------------------------------------------------------
    */

    $finfo =
        finfo_open(
            FILEINFO_MIME_TYPE
        );


    $mimeType =
        finfo_file(
            $finfo,
            $file["tmp_name"]
        );


    finfo_close(
        $finfo
    );


    if (
        $mimeType !== "application/pdf"
    ) {

        die(

            htmlspecialchars(
                $file["name"]
            )

            .

            " must be a PDF."

        );

    }


    /*
    |----------------------------------------------------------------------
    | CHECK FILE EXTENSION
    |----------------------------------------------------------------------
    */

    $extension =
        strtolower(
            pathinfo(
                $file["name"],
                PATHINFO_EXTENSION
            )
        );


    if (
        $extension !== "pdf"
    ) {

        die(
            "Only PDF files are allowed."
        );

    }


    /*
    |----------------------------------------------------------------------
    | GENERATE UNIQUE FILE NAME
    |----------------------------------------------------------------------
    */

    $newName =

        $prefix

        .

        "_"

        .

        bin2hex(
            random_bytes(12)
        )

        .

        ".pdf";


    $destination =

        $uploadDirectory

        .

        $newName;


    /*
    |----------------------------------------------------------------------
    | MOVE UPLOADED FILE
    |----------------------------------------------------------------------
    */

    if (

        !move_uploaded_file(
            $file["tmp_name"],
            $destination
        )

    ) {

        die(
            "Failed to save uploaded file."
        );

    }


    return $destination;

}


/*
|--------------------------------------------------------------------------
| UPLOAD DOCUMENTS
|--------------------------------------------------------------------------
*/

$nationalID =

    uploadPDF(
        $_FILES["national_id"],
        2,
        "national_id"
    );


$birthCertificate =

    uploadPDF(
        $_FILES["birth_certificate"],
        2,
        "birth_certificate"
    );


$resultsPDF =

    uploadPDF(
        $_FILES["results_pdf"],
        3,
        "results"
    );


/*
|--------------------------------------------------------------------------
| START DATABASE TRANSACTION
|--------------------------------------------------------------------------
*/

$pdo->beginTransaction();


try {


    /*
    |--------------------------------------------------------------------------
    | INSERT APPLICATION
    |--------------------------------------------------------------------------
    |
    | The following fields are saved:
    |
    | names
    | surname
    | dob
    | sex
    | contact
    | address
    | nationality
    | citizenship
    | course
    | level
    | national_id
    | birth_certificate
    | results_pdf
    | status
    |
    */


    $sql = "

        INSERT INTO applications

        (

            names,

            surname,

            dob,

            sex,

            contact,

            address,

            nationality,

            citizenship,

            course,

            level,

            national_id,

            birth_certificate,

            results_pdf,

            status

        )

        VALUES

        (

            ?,

            ?,

            ?,

            ?,

            ?,

            ?,

            ?,

            ?,

            ?,

            ?,

            ?,

            ?,

            ?,

            'Pending'

        )

    ";


    /*
    |--------------------------------------------------------------------------
    | PREPARE SQL
    |--------------------------------------------------------------------------
    */

    $stmt =
        $pdo->prepare(
            $sql
        );


    /*
    |--------------------------------------------------------------------------
    | EXECUTE APPLICATION INSERT
    |--------------------------------------------------------------------------
    */

    $stmt->execute([

        $names,

        $surname,

        $dob,

        $sex,

        $contact,

        $address,

        $nationality,

        $citizenship,

        $course,

        $level,

        $nationalID,

        $birthCertificate,

        $resultsPDF

    ]);


    /*
    |--------------------------------------------------------------------------
    | GET NEW APPLICATION ID
    |--------------------------------------------------------------------------
    */

    $applicationID =
        $pdo->lastInsertId();


    /*
    |--------------------------------------------------------------------------
    | GET ACADEMIC RESULTS
    |--------------------------------------------------------------------------
    */

    $years =
        $_POST["year"] ?? [];


    $subjects =
        $_POST["subject"] ?? [];


    /*
    | IMPORTANT:
    |
    | The HTML form should use:
    |
    | result_level[]
    |
    | for academic result levels.
    |
    */

    $resultLevels =
        $_POST["result_level"] ?? [];


    $boards =
        $_POST["board"] ?? [];


    $grades =
        $_POST["grade"] ?? [];


    /*
    |--------------------------------------------------------------------------
    | INSERT ACADEMIC RESULTS
    |--------------------------------------------------------------------------
    */

    $resultSQL = "

        INSERT INTO application_results

        (

            application_id,

            year,

            subject,

            level,

            board,

            grade

        )

        VALUES

        (

            ?,

            ?,

            ?,

            ?,

            ?,

            ?

        )

    ";


    /*
    |--------------------------------------------------------------------------
    | PREPARE RESULTS STATEMENT
    |--------------------------------------------------------------------------
    */

    $resultStmt =
        $pdo->prepare(
            $resultSQL
        );


    /*
    |--------------------------------------------------------------------------
    | LOOP THROUGH RESULTS
    |--------------------------------------------------------------------------
    */

    for (

        $i = 0;

        $i < count($subjects);

        $i++

    ) {


        /*
        |----------------------------------------------------------------------
        | SKIP INCOMPLETE RESULTS
        |----------------------------------------------------------------------
        */

        if (

            empty($years[$i]) ||

            empty($subjects[$i]) ||

            empty($resultLevels[$i]) ||

            empty($boards[$i]) ||

            empty($grades[$i])

        ) {

            continue;

        }


        /*
        |----------------------------------------------------------------------
        | SAVE RESULT
        |----------------------------------------------------------------------
        */

        $resultStmt->execute([

            $applicationID,

            $years[$i],

            $subjects[$i],

            $resultLevels[$i],

            $boards[$i],

            $grades[$i]

        ]);

    }


    /*
    |--------------------------------------------------------------------------
    | COMPLETE DATABASE TRANSACTION
    |--------------------------------------------------------------------------
    */

    $pdo->commit();


    /*
    |--------------------------------------------------------------------------
    | REDIRECT TO SUCCESS PAGE
    |--------------------------------------------------------------------------
    */

    header(
        "Location: application_success.html"
    );


    exit;


} catch (Exception $e) {


    /*
    |--------------------------------------------------------------------------
    | ROLLBACK IF SOMETHING FAILS
    |--------------------------------------------------------------------------
    */

    if (
        $pdo->inTransaction()
    ) {

        $pdo->rollBack();

    }


    /*
    |--------------------------------------------------------------------------
    | DISPLAY ERROR
    |--------------------------------------------------------------------------
    */

    die(
        "Application could not be submitted."
    );

}

?>