<?php

session_start();

/*
|--------------------------------------------------------------------------
| DATABASE CONNECTION
|--------------------------------------------------------------------------
*/

$host = "localhost";
$dbname = "chiredzi_institute";
$dbuser = "root";
$dbpassword = "";

try {

    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $dbuser,
        $dbpassword,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );

} catch (PDOException $e) {

    die("Database connection failed.");

}


/*
|--------------------------------------------------------------------------
| COMPOSER
|--------------------------------------------------------------------------
*/

require_once __DIR__ . "/vendor/autoload.php";

use PhpOffice\PhpSpreadsheet\IOFactory;
use Dompdf\Dompdf;
use Dompdf\Options;


/*
|--------------------------------------------------------------------------
| CONFIGURATION
|--------------------------------------------------------------------------
*/

$uploadDirectory =
    __DIR__ . "/student_results/";

$institutionName =
    "CHIREDZI INSTITUTE OF TECHNOLOGY";


/*
|--------------------------------------------------------------------------
| CREATE RESULTS DIRECTORY
|--------------------------------------------------------------------------
*/

if (!is_dir($uploadDirectory)) {

    mkdir(
        $uploadDirectory,
        0755,
        true
    );

}


/*
|--------------------------------------------------------------------------
| MESSAGES
|--------------------------------------------------------------------------
*/

$message = "";
$messageType = "";

$successCount = 0;
$errorCount = 0;

$errors = [];


/*
|--------------------------------------------------------------------------
| NORMALIZE TEXT
|--------------------------------------------------------------------------
*/

function normalizeExact($value)
{

    $value = trim(
        (string)$value
    );

    $value = preg_replace(
        '/\s+/',
        ' ',
        $value
    );

    return $value;

}


/*
|--------------------------------------------------------------------------
| ESCAPE HTML
|--------------------------------------------------------------------------
*/

function clean($value)
{

    return htmlspecialchars(
        (string)($value ?? ""),
        ENT_QUOTES,
        "UTF-8"
    );

}


/*
|--------------------------------------------------------------------------
| CREATE ONE-PAGE PDF
|--------------------------------------------------------------------------
*/

function createResultPDF(
    $institutionName,
    $candidateNumber,
    $names,
    $surname,
    $headers,
    $results
) {

    $tableRows = "";

    foreach ($headers as $index => $header) {

        /*
        |--------------------------------------------------------------------------
        | IGNORE FIRST THREE COLUMNS
        |--------------------------------------------------------------------------
        */

        if ($index < 3) {
            continue;
        }

        $value =
            $results[$index] ?? "";

        /*
        |--------------------------------------------------------------------------
        | IGNORE EMPTY COLUMNS
        |--------------------------------------------------------------------------
        */

        if (
            trim((string)$header) === "" &&
            trim((string)$value) === ""
        ) {
            continue;
        }

        $tableRows .= "

            <tr>

                <td class='subject'>
                    " . clean($header) . "
                </td>

                <td>
                    " . clean($value) . "
                </td>

            </tr>

        ";

    }


    /*
    |--------------------------------------------------------------------------
    | PDF HTML
    |--------------------------------------------------------------------------
    */

    $html = "

    <!DOCTYPE html>

    <html>

    <head>

        <meta charset='UTF-8'>

        <style>

            @page {

                margin: 20px;

                size: A4 portrait;

            }

            body {

                font-family:
                    DejaVu Sans,
                    Arial,
                    sans-serif;

                font-size: 9px;

                margin: 0;

                padding: 0;

                color: #222;

            }

            .header {

                text-align: center;

                border-bottom:
                    2px solid #003366;

                padding-bottom: 8px;

                margin-bottom: 10px;

            }

            .institution {

                font-size: 16px;

                font-weight: bold;

                color: #003366;

            }

            .title {

                font-size: 12px;

                font-weight: bold;

                margin-top: 4px;

            }

            .student-info {

                width: 100%;

                border-collapse:
                    collapse;

                margin-bottom: 10px;

            }

            .student-info td {

                border:
                    1px solid #aaa;

                padding: 5px;

            }

            .label {

                font-weight: bold;

                background: #eeeeee;

                width: 25%;

            }

            .results {

                width: 100%;

                border-collapse:
                    collapse;

                margin-top: 8px;

            }

            .results th {

                background: #003366;

                color: white;

                padding: 5px;

                border:
                    1px solid #777;

                text-align: left;

            }

            .results td {

                padding: 4px;

                border:
                    1px solid #aaa;

            }

            .subject {

                font-weight: bold;

            }

            .footer {

                margin-top: 10px;

                text-align: center;

                font-size: 8px;

                color: #666;

            }

        </style>

    </head>

    <body>

        <div class='header'>

            <div class='institution'>

                " . clean($institutionName) . "

            </div>

            <div class='title'>

                STUDENT RESULTS SLIP

            </div>

        </div>


        <table class='student-info'>

            <tr>

                <td class='label'>
                    Candidate Number
                </td>

                <td>
                    " . clean($candidateNumber) . "
                </td>

            </tr>


            <tr>

                <td class='label'>
                    Names
                </td>

                <td>
                    " . clean($names) . "
                </td>

            </tr>


            <tr>

                <td class='label'>
                    Surname
                </td>

                <td>
                    " . clean($surname) . "
                </td>

            </tr>

        </table>


        <table class='results'>

            <thead>

                <tr>

                    <th>
                        SUBJECT / RESULT
                    </th>

                    <th>
                        RESULT
                    </th>

                </tr>

            </thead>

            <tbody>

                " . $tableRows . "

            </tbody>

        </table>


        <div class='footer'>

            This result slip was generated electronically.

        </div>

    </body>

    </html>

    ";


    /*
    |--------------------------------------------------------------------------
    | DOMPDF
    |--------------------------------------------------------------------------
    */

    $options =
        new Options();

    $options->set(
        "isRemoteEnabled",
        false
    );

    $options->set(
        "defaultFont",
        "DejaVu Sans"
    );


    $dompdf =
        new Dompdf($options);


    $dompdf->loadHtml(
        $html
    );


    $dompdf->setPaper(
        "A4",
        "portrait"
    );


    $dompdf->render();


    return $dompdf->output();

}


/*
|--------------------------------------------------------------------------
| PROCESS POST REQUEST
|--------------------------------------------------------------------------
*/

if ($_SERVER["REQUEST_METHOD"] === "POST") {


    /*
    |--------------------------------------------------------------------------
    | DETERMINE WHICH FORM WAS SUBMITTED
    |--------------------------------------------------------------------------
    */

    $action =
        $_POST["action"] ?? "";


    /*
    |--------------------------------------------------------------------------
    | ================================================================
    | EXCEL RESULT GENERATION
    | ================================================================
    |--------------------------------------------------------------------------
    */

    if ($action === "excel_results") {


        /*
        |--------------------------------------------------------------------------
        | CHECK EXCEL
        |--------------------------------------------------------------------------
        */

        if (
            !isset($_FILES["excel_file"]) ||
            $_FILES["excel_file"]["error"]
                !== UPLOAD_ERR_OK
        ) {

            $errors[] =
                "Please upload an Excel file.";

        }


        if (empty($errors)) {

            try {

                /*
                |--------------------------------------------------------------------------
                | LOAD EXCEL
                |--------------------------------------------------------------------------
                */

                $excelTmp =
                    $_FILES["excel_file"]["tmp_name"];


                $spreadsheet =
                    IOFactory::load(
                        $excelTmp
                    );


                $worksheet =
                    $spreadsheet
                        ->getActiveSheet();


                /*
                |--------------------------------------------------------------------------
                | GET HEADERS
                |--------------------------------------------------------------------------
                */

                $highestColumn =
                    $worksheet
                        ->getHighestColumn();


                $highestColumnIndex =
                    \PhpOffice\PhpSpreadsheet\Cell\Coordinate::
                    columnIndexFromString(
                        $highestColumn
                    );


                $headers = [];


                for (
                    $column = 1;
                    $column <= $highestColumnIndex;
                    $column++
                ) {

                    $headers[] =
                        normalizeExact(
                            $worksheet
                                ->getCellByColumnAndRow(
                                    $column,
                                    1
                                )
                                ->getValue()
                        );

                }


                /*
                |--------------------------------------------------------------------------
                | PROCESS STUDENTS
                |--------------------------------------------------------------------------
                */

                $highestRow =
                    $worksheet->getHighestRow();


                for (
                    $row = 2;
                    $row <= $highestRow;
                    $row++
                ) {


                    /*
                    |--------------------------------------------------------------------------
                    | CANDIDATE NUMBER
                    |--------------------------------------------------------------------------
                    */

                    $candidateNumber =
                        normalizeExact(
                            $worksheet
                                ->getCellByColumnAndRow(
                                    1,
                                    $row
                                )
                                ->getValue()
                        );


                    /*
                    |--------------------------------------------------------------------------
                    | NAMES
                    |--------------------------------------------------------------------------
                    */

                    $names =
                        normalizeExact(
                            $worksheet
                                ->getCellByColumnAndRow(
                                    2,
                                    $row
                                )
                                ->getValue()
                        );


                    /*
                    |--------------------------------------------------------------------------
                    | SURNAME
                    |--------------------------------------------------------------------------
                    */

                    $surname =
                        normalizeExact(
                            $worksheet
                                ->getCellByColumnAndRow(
                                    3,
                                    $row
                                )
                                ->getValue()
                        );


                    /*
                    |--------------------------------------------------------------------------
                    | SKIP EMPTY ROW
                    |--------------------------------------------------------------------------
                    */

                    if (
                        $candidateNumber === "" ||
                        $names === "" ||
                        $surname === ""
                    ) {

                        continue;

                    }


                    /*
                    |--------------------------------------------------------------------------
                    | GET RESULTS
                    |--------------------------------------------------------------------------
                    */

                    $results = [];


                    for (
                        $column = 1;
                        $column <= $highestColumnIndex;
                        $column++
                    ) {

                        $results[$column - 1] =
                            $worksheet
                                ->getCellByColumnAndRow(
                                    $column,
                                    $row
                                )
                                ->getFormattedValue();

                    }


                    /*
                    |--------------------------------------------------------------------------
                    | FIND STUDENT
                    |--------------------------------------------------------------------------
                    */

                    $studentStmt =
                        $pdo->prepare("

                            SELECT

                                student_number,
                                names,
                                surname

                            FROM students

                            WHERE names = ?

                            AND surname = ?

                            LIMIT 1

                        ");


                    $studentStmt->execute([

                        $names,

                        $surname

                    ]);


                    $student =
                        $studentStmt->fetch();


                    if (!$student) {

                        $errors[] =
                            "Candidate " .
                            $candidateNumber .
                            ": Student was not found.";

                        $errorCount++;

                        continue;

                    }


                    /*
                    |--------------------------------------------------------------------------
                    | CHECK EXISTING RESULT
                    |--------------------------------------------------------------------------
                    */

                    $resultCheck =
                        $pdo->prepare("

                            SELECT id

                            FROM student_results

                            WHERE student_number = ?

                            LIMIT 1

                        ");


                    $resultCheck->execute([

                        $student[
                            "student_number"
                        ]

                    ]);


                    if ($resultCheck->fetch()) {

                        $errors[] =
                            "Candidate " .
                            $candidateNumber .
                            ": Student already has a result.";

                        $errorCount++;

                        continue;

                    }


                    /*
                    |--------------------------------------------------------------------------
                    | GENERATE PDF
                    |--------------------------------------------------------------------------
                    */

                    try {

                        $pdfContent =
                            createResultPDF(

                                $institutionName,

                                $candidateNumber,

                                $student["names"],

                                $student["surname"],

                                $headers,

                                $results

                            );

                    } catch (Exception $e) {

                        $errors[] =
                            "Candidate " .
                            $candidateNumber .
                            ": Could not generate PDF.";

                        $errorCount++;

                        continue;

                    }


                    /*
                    |--------------------------------------------------------------------------
                    | FILE NAME
                    |--------------------------------------------------------------------------
                    */

                    $safeCandidate =
                        preg_replace(
                            '/[^A-Za-z0-9_-]/',
                            '_',
                            $candidateNumber
                        );


                    $newFileName =
                        $safeCandidate .
                        "_" .
                        time() .
                        "_" .
                        bin2hex(
                            random_bytes(4)
                        ) .
                        ".pdf";


                    $destination =
                        $uploadDirectory .
                        $newFileName;


                    /*
                    |--------------------------------------------------------------------------
                    | SAVE PDF
                    |--------------------------------------------------------------------------
                    */

                    if (
                        file_put_contents(
                            $destination,
                            $pdfContent
                        ) === false
                    ) {

                        $errors[] =
                            "Candidate " .
                            $candidateNumber .
                            ": Could not save PDF.";

                        $errorCount++;

                        continue;

                    }


                    /*
                    |--------------------------------------------------------------------------
                    | DATABASE
                    |--------------------------------------------------------------------------
                    */

                    try {

                        $insert =
                            $pdo->prepare("

                                INSERT INTO student_results

                                (
                                    student_number,
                                    candidate_number,
                                    names,
                                    surname,
                                    result_file,
                                    original_filename
                                )

                                VALUES

                                (?, ?, ?, ?, ?, ?)

                            ");


                        $insert->execute([

                            $student[
                                "student_number"
                            ],

                            $candidateNumber,

                            $student["names"],

                            $student["surname"],

                            $newFileName,

                            "Excel Result - " .
                            $candidateNumber .
                            ".pdf"

                        ]);


                        $successCount++;


                    } catch (PDOException $e) {

                        if (
                            file_exists(
                                $destination
                            )
                        ) {

                            unlink(
                                $destination
                            );

                        }


                        $errors[] =
                            "Candidate " .
                            $candidateNumber .
                            ": Database error.";

                        $errorCount++;

                    }

                }


            } catch (Exception $e) {

                $errors[] =
                    "Unable to read Excel file: " .
                    $e->getMessage();

            }

        }


        if ($successCount > 0) {

            $message =
                $successCount .
                " result PDF(s) generated and assigned successfully.";

            $messageType =
                "success";

        }

    }


    /*
    |--------------------------------------------------------------------------
    | ================================================================
    | MANUAL RESULT UPLOAD
    | ================================================================
    |--------------------------------------------------------------------------
    */

    if ($action === "manual_result") {


        /*
        |--------------------------------------------------------------------------
        | GET STUDENT NUMBER
        |--------------------------------------------------------------------------
        */

        $manualStudentNumber =
            normalizeExact(
                $_POST["student_number"] ?? ""
            );


        /*
        |--------------------------------------------------------------------------
        | CHECK STUDENT NUMBER
        |--------------------------------------------------------------------------
        */

        if ($manualStudentNumber === "") {

            $errors[] =
                "Please enter a student number.";

        }


        /*
        |--------------------------------------------------------------------------
        | CHECK PDF
        |--------------------------------------------------------------------------
        */

        if (
            !isset($_FILES["manual_result_pdf"]) ||
            $_FILES["manual_result_pdf"]["error"]
                !== UPLOAD_ERR_OK
        ) {

            $errors[] =
                "Please select a PDF result slip.";

        }


        if (empty($errors)) {


            /*
            |--------------------------------------------------------------------------
            | FIND STUDENT
            |--------------------------------------------------------------------------
            */

            $studentStmt =
                $pdo->prepare("

                    SELECT

                        student_number,
                        names,
                        surname

                    FROM students

                    WHERE student_number = ?

                    LIMIT 1

                ");


            $studentStmt->execute([

                $manualStudentNumber

            ]);


            $student =
                $studentStmt->fetch();


            /*
            |--------------------------------------------------------------------------
            | STUDENT NOT FOUND
            |--------------------------------------------------------------------------
            */

            if (!$student) {

                $errors[] =
                    "No student was found with student number " .
                    $manualStudentNumber . ".";

            }

        }


        if (empty($errors)) {


            /*
            |--------------------------------------------------------------------------
            | CHECK WHETHER STUDENT ALREADY HAS RESULT
            |--------------------------------------------------------------------------
            */

            $resultCheck =
                $pdo->prepare("

                    SELECT

                        id,
                        result_file

                    FROM student_results

                    WHERE student_number = ?

                    LIMIT 1

                ");


            $resultCheck->execute([

                $manualStudentNumber

            ]);


            $existingResult =
                $resultCheck->fetch();


            if ($existingResult) {

                $errors[] =
                    "This student already has a result slip.";

            }

        }


        if (empty($errors)) {


            /*
            |--------------------------------------------------------------------------
            | FILE INFORMATION
            |--------------------------------------------------------------------------
            */

            $tmpName =
                $_FILES["manual_result_pdf"]["tmp_name"];


            $originalName =
                $_FILES["manual_result_pdf"]["name"];


            /*
            |--------------------------------------------------------------------------
            | EXTENSION
            |--------------------------------------------------------------------------
            */

            $extension =
                strtolower(
                    pathinfo(
                        $originalName,
                        PATHINFO_EXTENSION
                    )
                );


            if ($extension !== "pdf") {

                $errors[] =
                    "Only PDF files are allowed.";

            }


            /*
            |--------------------------------------------------------------------------
            | MIME TYPE
            |--------------------------------------------------------------------------
            */

            if (empty($errors)) {

                $mime =
                    mime_content_type(
                        $tmpName
                    );


                if (
                    $mime !==
                    "application/pdf"
                ) {

                    $errors[] =
                        "The uploaded file is not a valid PDF.";

                }

            }

        }


        /*
        |--------------------------------------------------------------------------
        | SAVE MANUAL RESULT
        |--------------------------------------------------------------------------
        */

        if (empty($errors)) {


            /*
            |--------------------------------------------------------------------------
            | GENERATE UNIQUE FILE NAME
            |--------------------------------------------------------------------------
            */

            $safeStudentNumber =
                preg_replace(
                    '/[^A-Za-z0-9_-]/',
                    '_',
                    $manualStudentNumber
                );


            $newFileName =
                "MANUAL_" .
                $safeStudentNumber .
                "_" .
                time() .
                "_" .
                bin2hex(
                    random_bytes(4)
                ) .
                ".pdf";


            $destination =
                $uploadDirectory .
                $newFileName;


            /*
            |--------------------------------------------------------------------------
            | MOVE FILE
            |--------------------------------------------------------------------------
            */

            if (
                !move_uploaded_file(
                    $tmpName,
                    $destination
                )
            ) {

                $errors[] =
                    "Could not save the uploaded PDF.";

            }

        }


        /*
        |--------------------------------------------------------------------------
        | INSERT DATABASE RECORD
        |--------------------------------------------------------------------------
        */

        if (empty($errors)) {

            try {

                $insert =
                    $pdo->prepare("

                        INSERT INTO student_results

                        (
                            student_number,
                            candidate_number,
                            names,
                            surname,
                            result_file,
                            original_filename
                        )

                        VALUES

                        (?, ?, ?, ?, ?, ?)

                    ");


                $insert->execute([

                    $student[
                        "student_number"
                    ],

                    NULL,

                    $student[
                        "names"
                    ],

                    $student[
                        "surname"
                    ],

                    $newFileName,

                    $originalName

                ]);


                $successCount = 1;


                $message =
                    "Result slip successfully assigned to " .
                    $student["names"] .
                    " " .
                    $student["surname"] .
                    " (" .
                    $student["student_number"] .
                    ").";


                $messageType =
                    "success";


            } catch (PDOException $e) {


                /*
                |--------------------------------------------------------------------------
                | DELETE FILE IF DATABASE FAILED
                |--------------------------------------------------------------------------
                */

                if (
                    file_exists(
                        $destination
                    )
                ) {

                    unlink(
                        $destination
                    );

                }


                $errors[] =
                    "Database error while saving the result.";

            }

        }

    }

}

?>

<!DOCTYPE html>

<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>
    Student Results Management
</title>


<style>

* {

    box-sizing: border-box;

}


body {

    margin: 0;

    font-family:
        Arial,
        sans-serif;

    background: #f1f4f8;

    color: #222;

}


.header {

    background:
        linear-gradient(
            135deg,
            #003366,
            #0055a5
        );

    color: white;

    text-align: center;

    padding: 25px;

}


.container {

    width: 95%;

    max-width: 1100px;

    margin: 35px auto;

}


.card {

    background: white;

    padding: 30px;

    border-radius: 12px;

    box-shadow:
        0 5px 20px
        rgba(0,0,0,0.10);

    margin-bottom: 30px;

}


h2 {

    color: #003366;

    margin-top: 0;

}


h3 {

    color: #003366;

}


.info {

    background: #eef5fb;

    border-left:
        5px solid #003366;

    padding: 15px;

    margin: 20px 0;

    line-height: 1.6;

}


.form-group {

    margin-bottom: 20px;

}


label {

    display: block;

    font-weight: bold;

    margin-bottom: 8px;

}


input[type="file"],
input[type="text"] {

    width: 100%;

    padding: 12px;

    border:
        1px solid #aaa;

    border-radius: 6px;

    background: #fafafa;

    font-size: 15px;

}


button {

    background: #003366;

    color: white;

    border: none;

    padding: 13px 22px;

    border-radius: 6px;

    font-weight: bold;

    cursor: pointer;

}


button:hover {

    background: #0055a5;

}


.manual-button {

    background: #198754;

}


.manual-button:hover {

    background: #157347;

}


.message {

    padding: 15px;

    margin-bottom: 20px;

    border-radius: 7px;

    font-weight: bold;

}


.success {

    background: #d1e7dd;

    color: #0f5132;

}


.error {

    background: #f8d7da;

    color: #842029;

}


.error-list {

    margin-top: 15px;

    padding: 15px;

    background: #fff3cd;

    color: #664d03;

    border-radius: 7px;

}


li {

    margin-bottom: 7px;

}


.student-preview {

    display: none;

    background: #e8f5e9;

    border-left:
        5px solid #198754;

    padding: 15px;

    margin-top: 15px;

    border-radius: 6px;

}


.student-preview strong {

    color: #155724;

}


.divider {

    height: 1px;

    background: #ddd;

    margin: 35px 0;

}


.card-icon {

    font-size: 35px;

    margin-bottom: 10px;

}


@media(max-width:600px) {

    .card {

        padding: 20px;

    }

}

</style>

</head>


<body>


<header class="header">

    <h1>
        CHIREDZI INSTITUTE OF TECHNOLOGY
    </h1>

    <p>
        STUDENT RESULTS MANAGEMENT
    </p>

</header>


<div class="container">


<!-- =====================================================
     MESSAGES
====================================================== -->

<?php if ($message !== ""): ?>

    <div class="message <?php echo clean($messageType); ?>">

        <?php
        echo clean($message);
        ?>

    </div>

<?php endif; ?>


<?php if (!empty($errors)): ?>

    <div class="message error">

        Some information could not be processed.

    </div>


    <div class="error-list">

        <strong>
            Processing Details:
        </strong>

        <ul>

            <?php foreach ($errors as $error): ?>

                <li>

                    <?php
                    echo clean($error);
                    ?>

                </li>

            <?php endforeach; ?>

        </ul>

    </div>

<?php endif; ?>



<!-- =====================================================
     EXCEL RESULT CARD
====================================================== -->

<div class="card">


    <div class="card-icon">
        📊
    </div>


    <h2>
        Generate Student Results
    </h2>


    <div class="info">

        <strong>
            Excel Result Processing
        </strong>

        <br><br>

        Upload the Excel results document.

        <br>

        Each row represents one student.

        <br>

        The system matches the student's
        <strong>names and surname</strong>
        against the students table.

        <br>

        A separate PDF result slip is then generated
        and assigned to that student's portal.

        <br><br>

        Each student can have only one result slip.

    </div>


    <form
        method="POST"
        enctype="multipart/form-data"
    >

        <input
            type="hidden"
            name="action"
            value="excel_results"
        >


        <div class="form-group">

            <label>
                Excel Results Document
            </label>

            <input
                type="file"
                name="excel_file"
                accept=".xlsx,.xls"
                required
            >

        </div>


        <button type="submit">

            GENERATE STUDENT RESULT PDFs

        </button>

    </form>

</div>



<!-- =====================================================
     MANUAL RESULT CARD
====================================================== -->

<div class="card">


    <div class="card-icon">
        📄
    </div>


    <h2>
        Manually Add Student Result
    </h2>


    <div class="info">

        <strong>
            Manual Result Assignment
        </strong>

        <br><br>

        Use this option when you already have a student's
        result slip as a PDF.

        <br>

        Enter the student's number and upload the PDF.

        <br>

        The system will automatically retrieve the
        student's names and surname from the
        <strong>students</strong> table.

        <br>

        The PDF will then be permanently assigned to
        that student's portal.

    </div>


    <form
        method="POST"
        enctype="multipart/form-data"
    >

        <input
            type="hidden"
            name="action"
            value="manual_result"
        >


        <div class="form-group">

            <label>
                Student Number
            </label>

            <input
                type="text"
                name="student_number"
                id="student_number"
                placeholder="Enter student number"
                required
            >

        </div>


        <div
            class="student-preview"
            id="studentPreview"
        >

            <strong>
                Student Found:
            </strong>

            <br>

            <span id="studentName">
            </span>

        </div>


        <div class="form-group">

            <label>
                Result Slip PDF
            </label>

            <input
                type="file"
                name="manual_result_pdf"
                accept="application/pdf,.pdf"
                required
            >

        </div>


        <button
            type="submit"
            class="manual-button"
        >

            ASSIGN RESULT TO STUDENT

        </button>


    </form>

</div>


</div>



<script>

/*
|--------------------------------------------------------------------------
| OPTIONAL STUDENT LOOKUP
|--------------------------------------------------------------------------
|
| This provides a quick preview of the student's name.
| The server still performs the actual verification.
|--------------------------------------------------------------------------
*/

const studentNumberInput =
    document.getElementById(
        "student_number"
    );

const studentPreview =
    document.getElementById(
        "studentPreview"
    );

const studentName =
    document.getElementById(
        "studentName"
    );


let lookupTimer;


studentNumberInput.addEventListener(
    "input",
    function () {

        clearTimeout(
            lookupTimer
        );


        const studentNumber =
            this.value.trim();


        studentPreview.style.display =
            "none";


        studentName.textContent =
            "";


        if (
            studentNumber.length < 2
        ) {

            return;

        }


        /*
        |--------------------------------------------------------------------------
        | NOTE
        |--------------------------------------------------------------------------
        | This preview requires a separate lookup endpoint.
        | The actual upload remains fully protected by the PHP
        | server-side student-number lookup.
        |--------------------------------------------------------------------------
        */

    }
);

</script>


</body>

</html>