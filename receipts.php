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
| CHECK LOGIN
|--------------------------------------------------------------------------
*/

if (
    !isset($_SESSION['student_number']) ||
    empty($_SESSION['student_number'])
) {

    header("Location: login.php");
    exit();

}


$studentNumber = $_SESSION['student_number'];


/*
|--------------------------------------------------------------------------
| GET STUDENT
|--------------------------------------------------------------------------
*/

$stmt = $pdo->prepare("
    SELECT
        student_number,
        names,
        surname
    FROM students
    WHERE student_number = ?
    LIMIT 1
");

$stmt->execute([
    $studentNumber
]);

$student = $stmt->fetch();


if (!$student) {

    session_destroy();

    header("Location: login.php");

    exit();

}


$fullName =
    $student['names'] .
    " " .
    $student['surname'];


/*
|--------------------------------------------------------------------------
| GET ALL RECEIPTS FOR THIS STUDENT
|--------------------------------------------------------------------------
*/

$receiptStmt = $pdo->prepare("
    SELECT
        receipt_number,
        institution_name,
        amount,
        currency,
        payment_type,
        transaction_reference,
        payment_phone,
        payment_date
    FROM receipts
    WHERE student_number = ?
    ORDER BY payment_date DESC
");

$receiptStmt->execute([
    $studentNumber
]);

$receipts = $receiptStmt->fetchAll();

?>

<!DOCTYPE html>

<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>My Receipts</title>


<style>

* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
}


body {

    font-family: Arial, sans-serif;

    background: #f1f4f8;

    min-height: 100vh;

}


/* HEADER */

.header {

    background: linear-gradient(
        135deg,
        #003366,
        #0055a5
    );

    color: white;

    text-align: center;

    padding: 25px 15px;

}


.institution {

    font-size: 27px;

    font-weight: bold;

    text-transform: uppercase;

}


.page-title {

    margin-top: 7px;

    font-size: 15px;

}


/* MAIN */

.container {

    max-width: 900px;

    margin: auto;

    padding: 30px 15px 50px;

}


.student {

    text-align: center;

    margin-bottom: 25px;

}


.student h2 {

    color: #003366;

}


.student p {

    color: #666;

    margin-top: 5px;

}


/* RECEIPT */

.receipt {

    background: white;

    border-radius: 15px;

    padding: 30px;

    margin-bottom: 25px;

    box-shadow:
        0 6px 20px rgba(0,0,0,0.10);

}


.receipt-header {

    text-align: center;

    border-bottom: 2px solid #003366;

    padding-bottom: 20px;

    margin-bottom: 20px;

}


.receipt-header h2 {

    color: #003366;

}


.receipt-number {

    margin-top: 8px;

    color: #777;

    font-size: 13px;

}


.receipt-row {

    display: flex;

    justify-content: space-between;

    padding: 12px 0;

    border-bottom: 1px solid #eee;

}


.receipt-row strong {

    color: #003366;

}


.amount {

    font-size: 25px;

    font-weight: bold;

    color: #003366;

}


.download {

    display: block;

    width: 100%;

    margin-top: 20px;

    padding: 13px;

    background: #003366;

    color: white;

    text-align: center;

    text-decoration: none;

    border-radius: 8px;

    font-weight: bold;

}


.download:hover {

    background: #0055a5;

}


/* EMPTY */

.no-receipts {

    background: white;

    padding: 40px;

    border-radius: 15px;

    text-align: center;

    color: #777;

}


.back {

    display: block;

    text-align: center;

    color: #003366;

    text-decoration: none;

    margin-top: 25px;

}


/* PRINT */

@media print {

    body {

        background: white;

    }

    .header {

        background: white;

        color: black;

        box-shadow: none;

    }

    .download,

    .back {

        display: none;

    }

    .receipt {

        box-shadow: none;

        border: 1px solid #ccc;

        page-break-inside: avoid;

    }

}

</style>

</head>


<body>


<header class="header">

    <div class="institution">

        CHIREDZI INSTITUTE OF TECHNOLOGY

    </div>

    <div class="page-title">

        STUDENT PORTAL — RECEIPTS

    </div>

</header>


<main class="container">


    <div class="student">

        <h2>

            <?php echo htmlspecialchars($fullName); ?>

        </h2>

        <p>

            Student Number:

            <?php echo htmlspecialchars($studentNumber); ?>

        </p>

    </div>



    <?php if (count($receipts) > 0): ?>


        <?php foreach ($receipts as $receipt): ?>


            <div class="receipt">


                <div class="receipt-header">

                    <h2>

                        PAYMENT RECEIPT

                    </h2>

                    <div class="receipt-number">

                        Receipt No:

                        <?php
                        echo htmlspecialchars(
                            $receipt['receipt_number']
                        );
                        ?>

                    </div>

                </div>



                <div class="receipt-row">

                    <span>
                        Institution
                    </span>

                    <strong>

                        <?php
                        echo htmlspecialchars(
                            $receipt['institution_name']
                        );
                        ?>

                    </strong>

                </div>



                <div class="receipt-row">

                    <span>
                        Student
                    </span>

                    <strong>

                        <?php
                        echo htmlspecialchars(
                            $fullName
                        );
                        ?>

                    </strong>

                </div>



                <div class="receipt-row">

                    <span>
                        Student Number
                    </span>

                    <strong>

                        <?php
                        echo htmlspecialchars(
                            $studentNumber
                        );
                        ?>

                    </strong>

                </div>



                <div class="receipt-row">

                    <span>
                        Payment Type
                    </span>

                    <strong>

                        <?php
                        echo htmlspecialchars(
                            $receipt['payment_type']
                        );
                        ?>

                    </strong>

                </div>



                <div class="receipt-row">

                    <span>
                        Amount Paid
                    </span>

                    <strong class="amount">

                        <?php
                        echo htmlspecialchars(
                            $receipt['currency']
                        );
                        ?>

                        <?php
                        echo number_format(
                            (float)$receipt['amount'],
                            2
                        );
                        ?>

                    </strong>

                </div>



                <div class="receipt-row">

                    <span>
                        Payment Date
                    </span>

                    <strong>

                        <?php
                        echo htmlspecialchars(
                            $receipt['payment_date']
                        );
                        ?>

                    </strong>

                </div>



                <div class="receipt-row">

                    <span>
                        Transaction Reference
                    </span>

                    <strong>

                        <?php
                        echo htmlspecialchars(
                            $receipt['transaction_reference']
                        );
                        ?>

                    </strong>

                </div>



                <a
                    href="#"
                    class="download"
                    onclick="window.print(); return false;"
                >

                    Download / Print Receipt

                </a>


            </div>


        <?php endforeach; ?>


    <?php else: ?>


        <div class="no-receipts">

            <h3>

                No Receipts Available

            </h3>

            <p>

                Your successful school fees payments
                will appear here.

            </p>

        </div>


    <?php endif; ?>


    <a
        href="portal.php"
        class="back"
    >

        ← Back to Student Portal

    </a>


</main>


</body>

</html>