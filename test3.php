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

$uploadDirectory = __DIR__ . "/student_results/";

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

    /*
    |--------------------------------------------------------------------------
    | BUILD RESULT TABLE
    |--------------------------------------------------------------------------
    */

    $tableRows = "";

    foreach ($headers as $index => $header) {

        /*
        | Ignore first three columns because
        | they contain candidate/name information.
        */

        if ($index < 3) {
            continue;
        }


        $value =
            $results[$index] ?? "";


        /*
        | Do not display completely empty columns.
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

                border-collapse: collapse;

                margin-bottom: 10px;

            }


            .student-info td {

                border: 1px solid #aaa;

                padding: 5px;

            }


            .label {

                font-weight: bold;

                background: #eeeeee;

                width: 25%;

            }


            .results {

                width: 100%;

                border-collapse: collapse;

                margin-top: 8px;

            }


            .results th {

                background: #003366;

                color: white;

                padding: 5px;

                border: 1px solid #777;

                text-align: left;

            }


            .results td {

                padding: 4px;

                border: 1px solid #aaa;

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

    $options = new Options();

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
| PROCESS EXCEL
|--------------------------------------------------------------------------
*/

if ($_SERVER["REQUEST_METHOD"] === "POST") {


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
                \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString(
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
            | PROCESS EACH STUDENT ROW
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
                | READ BASIC INFORMATION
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


                $names =
                    normalizeExact(
                        $worksheet
                            ->getCellByColumnAndRow(
                                2,
                                $row
                            )
                            ->getValue()
                    );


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
                | GET ALL RESULT COLUMNS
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
                | FIND STUDENT IN DATABASE
                |--------------------------------------------------------------------------
                |
                | Names and surname must match exactly after
                | normalizing spaces.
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


                /*
                |--------------------------------------------------------------------------
                | STUDENT NOT FOUND
                |--------------------------------------------------------------------------
                */

                if (!$student) {

                    $errors[] =
                        "Candidate " .
                        $candidateNumber .
                        " (" .
                        $names .
                        " " .
                        $surname .
                        "): Student was not found in the students table.";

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
                        ": This student already has a result slip.";

                    $errorCount++;

                    continue;

                }


                /*
                |--------------------------------------------------------------------------
                | CREATE PDF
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
                | SAVE DATABASE RECORD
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

                            (

                                ?,
                                ?,
                                ?,
                                ?,
                                ?,
                                ?

                            )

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


                    /*
                    |--------------------------------------------------------------------------
                    | DELETE PDF IF DATABASE FAILED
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


    /*
    |--------------------------------------------------------------------------
    | FINAL MESSAGE
    |--------------------------------------------------------------------------
    */

    if ($successCount > 0) {

        $message =
            $successCount .
            " student result PDF(s) generated and assigned successfully.";

        $messageType =
            "success";

    } elseif (empty($errors)) {

        $message =
            "No results were processed.";

        $messageType =
            "error";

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
    Upload Student Results
</title>


<style>

* {
    box-sizing: border-box;
}


body {

    margin: 0;

    font-family: Arial, sans-serif;

    background: #f1f4f8;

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

    max-width: 850px;

    margin: 35px auto;

}


.card {

    background: white;

    padding: 30px;

    border-radius: 12px;

    box-shadow:
        0 5px 20px
        rgba(0,0,0,0.1);

}


h2 {

    color: #003366;

}


.info {

    background: #eef5fb;

    border-left: 5px solid #003366;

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


input[type="file"] {

    width: 100%;

    padding: 12px;

    border: 1px solid #aaa;

    border-radius: 6px;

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


<div class="card">


<h2>
    Generate Student Results
</h2>


<div class="info">

    <strong>How this works:</strong>

    <br><br>

    Upload the Excel results document.

    <br>

    Each row represents one student.

    <br>

    The system reads the candidate number,
    names, surname and result information.

    <br>

    It then searches the
    <strong>students</strong>
    table for the matching names and surname.

    <br>

    A separate
    <strong>one-page PDF result slip</strong>
    is generated for every student.

    <br>

    Each student receives only their own result.

</div>


<?php if ($message !== ""): ?>

    <div class="message <?php echo clean($messageType); ?>">

        <?php
        echo clean($message);
        ?>

    </div>

<?php endif; ?>


<?php if (!empty($errors)): ?>

    <div class="message error">

        Some results could not be processed.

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


<form
    method="POST"
    enctype="multipart/form-data"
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


</div>


</body>

</html>