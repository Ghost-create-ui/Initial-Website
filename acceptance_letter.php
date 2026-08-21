<?php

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

    die("Database connection failed.");

}


/*
|--------------------------------------------------------------------------
| GET APPLICATION ID
|--------------------------------------------------------------------------
*/

$id = filter_input(
    INPUT_GET,
    "id",
    FILTER_VALIDATE_INT
);


if (!$id) {

    die("Invalid application ID.");

}


/*
|--------------------------------------------------------------------------
| GET ACCEPTANCE LETTER
|--------------------------------------------------------------------------
*/

$stmt = $pdo->prepare("

    SELECT
        al.*,
        s.names,
        s.surname,
        s.student_number,
        s.contact,
        s.address,
        s.nationality,
        s.citizenship

    FROM acceptance_letters al

    INNER JOIN students s
        ON al.student_id = s.id

    WHERE al.application_id = ?

");

$stmt->execute([$id]);

$letter =
    $stmt->fetch(PDO::FETCH_ASSOC);


if (!$letter) {

    die(
        "Acceptance letter not found."
    );

}

?>

<!DOCTYPE html>

<html lang="en">

<head>

<meta charset="UTF-8">

<meta
    name="viewport"
    content="width=device-width, initial-scale=1.0"
>

<title>
    Acceptance Letter
</title>


<style>

body {

    margin: 0;

    background: #e9ecef;

    font-family: Arial, sans-serif;

}

.toolbar {

    background: #003366;

    padding: 15px;

    text-align: center;

}

.toolbar button {

    padding: 11px 20px;

    border: none;

    border-radius: 5px;

    margin: 5px;

    cursor: pointer;

    font-weight: bold;

}

.print {

    background: white;

    color: #003366;

}

.back {

    background: #198754;

    color: white;

}

.letter {

    width: 210mm;

    min-height: 297mm;

    background: white;

    margin: 30px auto;

    padding: 30mm 25mm;

    box-shadow:
        0 4px 15px
        rgba(0,0,0,0.15);

}

.header {

    text-align: center;

    border-bottom: 3px solid #003366;

    padding-bottom: 20px;

}

.header h1 {

    color: #003366;

    margin: 0;

}

.header p {

    margin: 5px;

}

.date {

    text-align: right;

    margin-top: 30px;

}

.subject {

    font-weight: bold;

    margin-top: 30px;

}

.content {

    margin-top: 25px;

    line-height: 1.8;

    white-space: pre-line;

}

.signature {

    margin-top: 60px;

}

.footer {

    margin-top: 80px;

    text-align: center;

    color: #666;

    font-size: 13px;

}

@media print {

    body {

        background: white;

    }

    .toolbar {

        display: none;

    }

    .letter {

        width: 100%;

        min-height: auto;

        margin: 0;

        padding: 20mm;

        box-shadow: none;

    }

}

</style>

</head>


<body>


<div class="toolbar">

    <button
        class="print"
        onclick="window.print()"
    >
        🖨 Print / Save as PDF
    </button>


    <button
        class="back"
        onclick="history.back()"
    >
        ← Back
    </button>

</div>


<div class="letter">


    <div class="header">

        <h1>
            CHIREDZI INSTITUTE OF TECHNOLOGY
        </h1>

        <p>
            ADMISSIONS OFFICE
        </p>

        <p>
            ACCEPTANCE LETTER
        </p>

    </div>


    <div class="date">

        <?php
        echo date(
            "d F Y",
            strtotime(
                $letter["letter_date"]
            )
        );
        ?>

    </div>


    <p>

        <strong>
            Student Number:
        </strong>

        <?php
        echo htmlspecialchars(
            $letter["student_number"]
        );
        ?>

    </p>


    <p>

        <strong>
            To:
        </strong>

        <?php
        echo htmlspecialchars(
            $letter["names"]
        );
        ?>

        <?php
        echo htmlspecialchars(
            $letter["surname"]
        );
        ?>

    </p>


    <div class="subject">

        Subject:

        <?php
        echo htmlspecialchars(
            $letter["subject"]
        );
        ?>

    </div>


    <div class="content">

        <?php
        echo htmlspecialchars(
            $letter["letter_content"]
        );
        ?>

    </div>


    <div class="signature">

        ______________________________

        <br><br>

        <strong>
            Admissions Officer
        </strong>

        <br>

        CHIREDZI INSTITUTE OF TECHNOLOGY

    </div>


    <div class="footer">

        Official Acceptance Letter

        <br>

        Student Number:

        <?php
        echo htmlspecialchars(
            $letter["student_number"]
        );
        ?>

    </div>


</div>


</body>

</html>