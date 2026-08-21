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


/*
|--------------------------------------------------------------------------
| GET LOGGED-IN STUDENT
|--------------------------------------------------------------------------
*/

$studentNumber = $_SESSION['student_number'];

$stmt = $pdo->prepare("
    SELECT *
    FROM students
    WHERE student_number = ?
    LIMIT 1
");

$stmt->execute([
    $studentNumber
]);

$student = $stmt->fetch();


/*
|--------------------------------------------------------------------------
| STUDENT NOT FOUND
|--------------------------------------------------------------------------
*/

if (!$student) {

    session_destroy();

    header("Location: login.php");
    exit();

}


/*
|--------------------------------------------------------------------------
| STUDENT DETAILS
|--------------------------------------------------------------------------
*/

$studentID = htmlspecialchars(
    $student['student_number'] ?? ''
);

$names = htmlspecialchars(
    $student['names'] ?? ''
);

$surname = htmlspecialchars(
    $student['surname'] ?? ''
);


/*
|--------------------------------------------------------------------------
| GET COURSE
|--------------------------------------------------------------------------
*/

$course = htmlspecialchars(
    $student['course'] ?? 'Not Assigned'
);


/*
|--------------------------------------------------------------------------
| GET LEVEL
|--------------------------------------------------------------------------
*/

$level = htmlspecialchars(
    $student['Level'] ??
    $student['level'] ??
    'Not Assigned'
);


$fullName = trim(
    $names . " " . $surname
);


/*
|--------------------------------------------------------------------------
| GET STUDENT FEES
|--------------------------------------------------------------------------
*/

$feesStmt = $pdo->prepare("
    SELECT
        total_fees,
        amount_paid,
        fees_balance,
        currency,
        payment_status,
        academic_year

    FROM school_fees

    WHERE student_number = ?

    ORDER BY academic_year DESC

    LIMIT 1
");

$feesStmt->execute([
    $studentNumber
]);

$fees = $feesStmt->fetch();


/*
|--------------------------------------------------------------------------
| FEES DETAILS
|--------------------------------------------------------------------------
*/

if ($fees) {

    $totalFees =
        (float) $fees['total_fees'];

    $amountPaid =
        (float) $fees['amount_paid'];

    $feesBalance =
        (float) $fees['fees_balance'];

    $feesBalanceDisplay =
        number_format(
            $feesBalance,
            2
        );

    $currency =
        htmlspecialchars(
            $fees['currency']
        );

    $paymentStatus =
        htmlspecialchars(
            $fees['payment_status']
        );

    $academicYear =
        htmlspecialchars(
            $fees['academic_year']
        );

} else {

    $totalFees = 0;

    $amountPaid = 0;

    $feesBalance = 0;

    $feesBalanceDisplay = "0.00";

    $currency = "USD";

    $paymentStatus =
        "No Fees Record";

    $academicYear =
        date("Y");

}


/*
|--------------------------------------------------------------------------
| INSTITUTION NAME
|--------------------------------------------------------------------------
*/

$institutionName =
    "CHIREDZI INSTITUTE OF TECHNOLOGY";

?>

<!DOCTYPE html>

<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>
    Student Portal
</title>


<style>

* {

    box-sizing: border-box;

    margin: 0;

    padding: 0;

}


body {

    font-family:
        Arial,
        Helvetica,
        sans-serif;

    background: #f1f4f8;

    min-height: 100vh;

    color: #222;

}


/* =========================================================
   HEADER
========================================================= */

.header {

    background:
        linear-gradient(
            135deg,
            #003366,
            #0055a5
        );

    color: white;

    text-align: center;

    padding: 25px 15px;

    box-shadow:
        0 3px 10px
        rgba(0,0,0,0.15);

}


.institution {

    font-size: 28px;

    font-weight: bold;

    letter-spacing: 1px;

    text-transform: uppercase;

}


.portal-title {

    margin-top: 7px;

    font-size: 15px;

    opacity: 0.9;

}


/* =========================================================
   STUDENT INFORMATION
========================================================= */

.student-section {

    text-align: center;

    padding: 25px 15px 10px;

}


.student-name {

    font-size: 25px;

    font-weight: bold;

    color: #003366;

}


.student-number {

    margin-top: 7px;

    font-size: 16px;

    color: #555;

}


.student-number span {

    font-weight: bold;

    color: #003366;

}


/* =========================================================
   COURSE AND LEVEL
========================================================= */

.academic-info {

    display: flex;

    justify-content: center;

    align-items: stretch;

    gap: 15px;

    max-width: 800px;

    margin: 18px auto 0;

    padding: 0 15px;

}


.academic-card {

    flex: 1;

    background: white;

    padding: 15px 20px;

    border-radius: 10px;

    box-shadow:
        0 4px 12px
        rgba(0,0,0,0.08);

}


.academic-label {

    font-size: 13px;

    color: #777;

    margin-bottom: 6px;

    font-weight: bold;

    text-transform: uppercase;

}


.academic-value {

    font-size: 16px;

    color: #003366;

    font-weight: bold;

}


/* =========================================================
   FEES BALANCE
========================================================= */

.balance-container {

    display: flex;

    justify-content: center;

    align-items: center;

    padding: 25px 15px 35px;

}


.balance-card {

    width: 380px;

    max-width: 95%;

    background: white;

    border-radius: 18px;

    padding: 30px;

    text-align: center;

    box-shadow:
        0 8px 25px
        rgba(0,0,0,0.12);

}


.balance-title {

    font-size: 18px;

    color: #666;

    margin-bottom: 15px;

}


.balance-amount {

    font-size: 40px;

    font-weight: bold;

    color: #003366;

}


.balance-currency {

    font-size: 15px;

    color: #777;

    margin-top: 5px;

}


.balance-status {

    display: inline-block;

    margin-top: 18px;

    padding: 8px 18px;

    border-radius: 20px;

    background: #fff3cd;

    color: #856404;

    font-size: 13px;

}


/* =========================================================
   MENU
========================================================= */

.menu-container {

    max-width: 1000px;

    margin: auto;

    padding: 10px 20px 40px;

}


.menu-grid {

    display: grid;

    grid-template-columns:
        repeat(4, 1fr);

    gap: 18px;

}


.menu-card {

    background: white;

    text-decoration: none;

    color: #222;

    border-radius: 15px;

    padding: 25px 15px;

    text-align: center;

    box-shadow:
        0 5px 18px
        rgba(0,0,0,0.08);

    transition: 0.25s;

}


.menu-card:hover {

    transform:
        translateY(-5px);

    box-shadow:
        0 10px 25px
        rgba(0,0,0,0.15);

}


.menu-icon {

    font-size: 35px;

    margin-bottom: 12px;

}


.menu-title {

    font-size: 16px;

    font-weight: bold;

    color: #003366;

}


.menu-description {

    font-size: 12px;

    color: #777;

    margin-top: 6px;

}


/* =========================================================
   FOOTER
========================================================= */

.footer {

    text-align: center;

    padding: 20px;

    color: #777;

    font-size: 13px;

}


/* =========================================================
   RESPONSIVE DESIGN
========================================================= */

@media (max-width: 800px) {

    .menu-grid {

        grid-template-columns:
            repeat(2, 1fr);

    }

}


@media (max-width: 600px) {

    .academic-info {

        flex-direction: column;

        max-width: 450px;

    }

}


@media (max-width: 500px) {

    .institution {

        font-size: 21px;

    }


    .student-name {

        font-size: 21px;

    }


    .balance-amount {

        font-size: 32px;

    }


    .menu-grid {

        grid-template-columns:
            1fr 1fr;

        gap: 12px;

    }


    .menu-card {

        padding: 20px 10px;

    }


    .menu-icon {

        font-size: 28px;

    }

}

</style>

</head>


<body>


<!-- =====================================================
     INSTITUTION HEADER
====================================================== -->

<header class="header">

    <div class="institution">

        <?php
        echo $institutionName;
        ?>

    </div>

    <div class="portal-title">

        STUDENT PORTAL

    </div>

</header>



<!-- =====================================================
     STUDENT INFORMATION
====================================================== -->

<section class="student-section">

    <div class="student-name">

        <?php
        echo $fullName;
        ?>

    </div>


    <div class="student-number">

        Student ID:

        <span>

            <?php
            echo $studentID;
            ?>

        </span>

    </div>


    <!-- COURSE AND LEVEL -->

    <div class="academic-info">

        <div class="academic-card">

            <div class="academic-label">

                Course

            </div>

            <div class="academic-value">

                <?php
                echo $course;
                ?>

            </div>

        </div>


        <div class="academic-card">

            <div class="academic-label">

                Level

            </div>

            <div class="academic-value">

                <?php
                echo $level;
                ?>

            </div>

        </div>

    </div>

</section>



<!-- =====================================================
     SCHOOL FEES BALANCE
====================================================== -->

<section class="balance-container">

    <div class="balance-card">

        <div class="balance-title">

            School Fees Balance

        </div>


        <div class="balance-amount">

            <?php
            echo $currency;
            ?>

            <?php
            echo $feesBalanceDisplay;
            ?>

        </div>


        <div class="balance-currency">

            USD

        </div>


        <div class="balance-status">

            Current Fees Balance

        </div>

    </div>

</section>



<!-- =====================================================
     STUDENT OPTIONS
====================================================== -->

<section class="menu-container">

    <div class="menu-grid">


        <!-- FEES PAYMENT -->

        <a href="fees_payment.php"
           class="menu-card">

            <div class="menu-icon">

                💳

            </div>

            <div class="menu-title">

                Fees Payment

            </div>

            <div class="menu-description">

                Pay your school fees

            </div>

        </a>



        <!-- RECEIPTS -->

        <a href="receipts.php"
           class="menu-card">

            <div class="menu-icon">

                🧾

            </div>

            <div class="menu-title">

                Receipts

            </div>

            <div class="menu-description">

                View your payment receipts

            </div>

        </a>



        <!-- REGISTRATION -->

        <a href="registration.php"
           class="menu-card">

            <div class="menu-icon">

                📝

            </div>

            <div class="menu-title">

                Registration

            </div>

            <div class="menu-description">

                Register for courses

            </div>

        </a>

                <!-- RESULTS -->

        <a href="results.php"
           class="menu-card">

            <div class="menu-icon">
                📊
            </div>

            <div class="menu-title">
                Results
            </div>

            <div class="menu-description">
                View your examination results
            </div>

        </a>



        <!-- SETTINGS -->

        <a href="settings.php"
           class="menu-card">

            <div class="menu-icon">

                ⚙️

            </div>

            <div class="menu-title">

                Settings

            </div>

            <div class="menu-description">

                Manage your account

            </div>

        </a>


    </div>

</section>



<!-- =====================================================
     FOOTER
====================================================== -->

<footer class="footer">

    ©

    <?php
    echo date("Y");
    ?>

    <?php
    echo $institutionName;
    ?>

    — Student Portal

</footer>


</body>

</html>