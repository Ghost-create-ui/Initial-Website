<?php

session_start();


/*
|--------------------------------------------------------------------------
| DATABASE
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
            PDO::ATTR_ERRMODE =>
                PDO::ERRMODE_EXCEPTION,

            PDO::ATTR_DEFAULT_FETCH_MODE =>
                PDO::FETCH_ASSOC
        ]

    );

} catch (PDOException $e) {

    die("Database connection failed.");

}


/*
|--------------------------------------------------------------------------
| LOGIN CHECK
|--------------------------------------------------------------------------
*/

if (
    !isset(
        $_SESSION["student_number"]
    )
) {

    header(
        "Location: login.php"
    );

    exit();

}


$studentNumber =
    $_SESSION["student_number"];


/*
|--------------------------------------------------------------------------
| GET STUDENT
|--------------------------------------------------------------------------
*/

$stmt =
    $pdo->prepare("

        SELECT

            student_number,
            names,
            surname,
            course,
            Level

        FROM students

        WHERE student_number = ?

        LIMIT 1

    ");


$stmt->execute([
    $studentNumber
]);


$student =
    $stmt->fetch();


if (!$student) {

    die(
        "Student account not found."
    );

}


/*
|--------------------------------------------------------------------------
| GET RESULT
|--------------------------------------------------------------------------
*/

$resultStmt =
    $pdo->prepare("

        SELECT

            candidate_number,
            names,
            surname,
            result_file,
            original_filename,
            uploaded_at

        FROM student_results

        WHERE student_number = ?

        LIMIT 1

    ");


$resultStmt->execute([
    $studentNumber
]);


$result =
    $resultStmt->fetch();


function clean($value)
{

    return htmlspecialchars(
        $value ?? "",
        ENT_QUOTES,
        "UTF-8"
    );

}

?>

<!DOCTYPE html>

<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>
    My Results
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

    border-radius: 14px;

    box-shadow:
        0 5px 20px
        rgba(0,0,0,0.10);

}

.student-info {

    background: #eef5fb;

    padding: 18px;

    border-left:
        5px solid #003366;

    margin-bottom: 25px;

    line-height: 1.8;

}

.result-card {

    border:
        1px solid #ddd;

    padding: 25px;

    border-radius: 10px;

}

.result-card h2 {

    color: #003366;

    margin-top: 0;

}

.button {

    display: inline-block;

    background: #198754;

    color: white;

    text-decoration: none;

    padding: 13px 20px;

    border-radius: 6px;

    font-weight: bold;

    margin-top: 15px;

}

.button:hover {

    opacity: .9;

}

.no-result {

    background: #fff3cd;

    color: #664d03;

    padding: 18px;

    border-radius: 8px;

}

</style>

</head>


<body>


<header class="header">

    <h1>
        CHIREDZI INSTITUTE OF TECHNOLOGY
    </h1>

    <p>
        STUDENT RESULTS
    </p>

</header>


<div class="container">

<div class="card">


    <h2>
        My Examination Results
    </h2>


    <div class="student-info">

        <strong>
            Student Number:
        </strong>

        <?php
        echo clean(
            $student[
                "student_number"
            ]
        );
        ?>

        <br>


        <strong>
            Name:
        </strong>

        <?php
        echo clean(
            $student["names"] .
            " " .
            $student["surname"]
        );
        ?>

        <br>


        <strong>
            Course:
        </strong>

        <?php
        echo clean(
            $student["course"] ??
            "Not Assigned"
        );
        ?>

        <br>


        <strong>
            Level:
        </strong>

        <?php
        echo clean(
            $student["Level"] ??
            "Not Assigned"
        );
        ?>

    </div>


    <?php if (!$result): ?>

        <div class="no-result">

            <strong>
                Results Not Yet Available
            </strong>

            <br><br>

            Your result slip has not yet been
            uploaded to the student portal.

        </div>

    <?php else: ?>


        <div class="result-card">

            <h2>
                Result Slip Available
            </h2>


            <p>

                <strong>
                    Candidate Number:
                </strong>

                <?php
                echo clean(
                    $result[
                        "candidate_number"
                    ]
                );
                ?>

            </p>


            <p>

                <strong>
                    Name:
                </strong>

                <?php
                echo clean(
                    $result["names"] .
                    " " .
                    $result["surname"]
                );
                ?>

            </p>


            <p>

                <strong>
                    Uploaded:
                </strong>

                <?php
                echo date(
                    "d/m/Y H:i",
                    strtotime(
                        $result[
                            "uploaded_at"
                        ]
                    )
                );
                ?>

            </p>


            <a
                class="button"
                href="view_result.php"
                target="_blank"
            >

                📄 VIEW / PRINT RESULT SLIP

            </a>

        </div>


    <?php endif; ?>


</div>

</div>

</body>

</html>