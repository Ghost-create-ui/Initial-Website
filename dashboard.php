```php
<?php

session_start();

/*
|--------------------------------------------------------------------------
| CHECK LOGIN
|--------------------------------------------------------------------------
*/

if (
    !isset($_SESSION["applicant_logged_in"]) ||
    $_SESSION["applicant_logged_in"] !== true
) {

    header("Location: login.php");
    exit;

}


/*
|--------------------------------------------------------------------------
| GET LOGGED-IN USERNAME
|--------------------------------------------------------------------------
*/

$applicantUsername =
    $_SESSION["applicant_username"] ?? "";


if ($applicantUsername === "") {

    die("Applicant account information is missing.");

}


/*
|--------------------------------------------------------------------------
| DATABASE CONNECTION
|--------------------------------------------------------------------------
*/

$host = "localhost";
$dbname = "chiredzi_institute";
$dbusername = "root";
$dbpassword = "";

try {

    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $dbusername,
        $dbpassword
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
| GET APPLICANT APPLICATION
|--------------------------------------------------------------------------
|
| IMPORTANT:
| This assumes the applications table contains a "username"
| column containing the username used when the applicant
| created/logged into the account.
|
*/

$stmt = $pdo->prepare("

    SELECT
        a.*

    FROM applications a

    WHERE a.username = ?

    ORDER BY a.application_date DESC

    LIMIT 1

");

$stmt->execute([
    $applicantUsername
]);

$application =
    $stmt->fetch(PDO::FETCH_ASSOC);


/*
|--------------------------------------------------------------------------
| APPLICATION NOT FOUND
|--------------------------------------------------------------------------
*/

if (!$application) {

    $applicationFound = false;

} else {

    $applicationFound = true;

    $status =
        $application["status"] ?? "Pending";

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
    Applicant Dashboard
</title>


<style>

* {
    box-sizing: border-box;
}


body {

    margin: 0;

    font-family:
        Arial,
        Helvetica,
        sans-serif;

    background:
        #f2f5f9;

    color: #222;

}


/*
|--------------------------------------------------------------------------
| HEADER
|--------------------------------------------------------------------------
*/

.header {

    background:
        #003366;

    color: white;

    padding: 25px;

    text-align: center;

}


.header h1 {

    margin: 0;

    font-size: 28px;

}


.header p {

    margin: 8px 0 0;

}


/*
|--------------------------------------------------------------------------
| CONTAINER
|--------------------------------------------------------------------------
*/

.container {

    width: 95%;

    max-width: 1100px;

    margin: 30px auto;

}


/*
|--------------------------------------------------------------------------
| WELCOME
|--------------------------------------------------------------------------
*/

.welcome {

    background: white;

    padding: 25px;

    border-radius: 10px;

    margin-bottom: 25px;

    box-shadow:
        0 3px 12px
        rgba(0,0,0,0.08);

}


.welcome h2 {

    margin-top: 0;

    color: #003366;

}


/*
|--------------------------------------------------------------------------
| APPLICATION CARD
|--------------------------------------------------------------------------
*/

.application-card {

    background: white;

    padding: 30px;

    border-radius: 10px;

    box-shadow:
        0 3px 12px
        rgba(0,0,0,0.08);

}


.application-card h2 {

    color: #003366;

    margin-top: 0;

}


/*
|--------------------------------------------------------------------------
| DETAILS TABLE
|--------------------------------------------------------------------------
*/

.details {

    width: 100%;

    border-collapse: collapse;

    margin-top: 20px;

}


.details th,
.details td {

    border: 1px solid #ddd;

    padding: 12px;

    text-align: left;

}


.details th {

    background: #003366;

    color: white;

    width: 30%;

}


/*
|--------------------------------------------------------------------------
| STATUS
|--------------------------------------------------------------------------
*/

.status-box {

    margin-top: 25px;

    padding: 25px;

    border-radius: 8px;

    text-align: center;

}


.status-box h2 {

    margin-top: 0;

}


.pending {

    background: #fff3cd;

    border: 1px solid #ffda6a;

    color: #664d03;

}


.approved {

    background: #d1e7dd;

    border: 1px solid #a3cfbb;

    color: #0f5132;

}


.rejected {

    background: #f8d7da;

    border: 1px solid #f1aeb5;

    color: #842029;

}


.not-found {

    background: #e2e3e5;

    border: 1px solid #c6c7c8;

    color: #41464b;

}


/*
|--------------------------------------------------------------------------
| OFFER LETTER BUTTON
|--------------------------------------------------------------------------
*/

.offer-letter {

    display: inline-block;

    margin-top: 15px;

    padding: 13px 22px;

    background: #198754;

    color: white;

    text-decoration: none;

    border-radius: 6px;

    font-weight: bold;

}


.offer-letter:hover {

    background: #146c43;

}


/*
|--------------------------------------------------------------------------
| LOGOUT
|--------------------------------------------------------------------------
*/

.logout {

    display: inline-block;

    margin-top: 20px;

    padding: 11px 20px;

    background: #dc3545;

    color: white;

    text-decoration: none;

    border-radius: 6px;

}


.logout:hover {

    background: #bb2d3b;

}


/*
|--------------------------------------------------------------------------
| MOBILE
|--------------------------------------------------------------------------
*/

@media (max-width: 700px) {

    .container {

        width: 94%;

    }


    .header h1 {

        font-size: 21px;

    }


    .details th,
    .details td {

        padding: 8px;

        font-size: 14px;

    }

}

</style>

</head>


<body>


<!-- ==========================================================
     HEADER
=========================================================== -->

<div class="header">

    <h1>
        CHIREDZI INSTITUTE OF TECHNOLOGY
    </h1>

    <p>
        Applicant Dashboard
    </p>

</div>


<div class="container">


<!-- ==========================================================
     WELCOME MESSAGE
=========================================================== -->

<div class="welcome">

    <h2>
        Welcome,
        <?= htmlspecialchars($applicantUsername) ?>
    </h2>

    <p>
        This is your applicant dashboard.
        You can view your application information
        and application progress below.
    </p>

</div>


<?php if (!$applicationFound): ?>


<!-- ==========================================================
     APPLICATION NOT FOUND
=========================================================== -->

<div class="application-card">

    <div class="status-box not-found">

        <h2>
            Application Not Found
        </h2>

        <p>
            We could not find an application associated
            with this applicant account.
        </p>

        <p>
            If you have already submitted an application,
            please contact Chiredzi Institute of Technology.
        </p>

    </div>

</div>


<?php else: ?>


<!-- ==========================================================
     APPLICATION DETAILS
=========================================================== -->

<div class="application-card">

    <h2>
        My Application
    </h2>


    <table class="details">

        <tr>

            <th>
                Application ID
            </th>

            <td>
                <?= htmlspecialchars(
                    $application["id"]
                ) ?>
            </td>

        </tr>


        <tr>

            <th>
                Name(s)
            </th>

            <td>
                <?= htmlspecialchars(
                    $application["names"] ?? ""
                ) ?>
            </td>

        </tr>


        <tr>

            <th>
                Surname
            </th>

            <td>
                <?= htmlspecialchars(
                    $application["surname"] ?? ""
                ) ?>
            </td>

        </tr>


        <tr>

            <th>
                Sex
            </th>

            <td>
                <?= htmlspecialchars(
                    $application["sex"] ?? ""
                ) ?>
            </td>

        </tr>


        <tr>

            <th>
                Contact
            </th>

            <td>
                <?= htmlspecialchars(
                    $application["contact"] ?? ""
                ) ?>
            </td>

        </tr>


        <tr>

            <th>
                Nationality
            </th>

            <td>
                <?= htmlspecialchars(
                    $application["nationality"] ?? ""
                ) ?>
            </td>

        </tr>


        <tr>

            <th>
                Application Date
            </th>

            <td>
                <?= htmlspecialchars(
                    $application["application_date"] ?? ""
                ) ?>
            </td>

        </tr>


        <tr>

            <th>
                Application Status
            </th>

            <td>

                <strong>

                    <?= htmlspecialchars(
                        $status
                    ) ?>

                </strong>

            </td>

        </tr>

    </table>


<?php if (
    strtolower($status) === "approved"
): ?>


<!-- ==========================================================
     APPROVED
=========================================================== -->

<div class="status-box approved">

    <h2>
        🎉 Application Approved
    </h2>

    <p>

        Congratulations!

        Your application to
        <strong>
            Chiredzi Institute of Technology
        </strong>
        has been approved.

    </p>

    <p>

        You have been successfully selected
        for admission.

    </p>


    <!--
    |----------------------------------------------------------
    | OFFER LETTER
    |----------------------------------------------------------
    |
    | This assumes offer_letter.php receives the application
    | ID. The applicant cannot manually change the displayed
    | dashboard information because the dashboard itself is
    | tied to the logged-in account.
    |
    -->

    <a
        class="offer-letter"
        href="offer_letter.php?id=<?= urlencode(
            $application["id"]
        ) ?>"
        target="_blank"
    >

        📄 VIEW OFFER LETTER

    </a>

</div>


<?php elseif (
    strtolower($status) === "rejected"
): ?>


<!-- ==========================================================
     REJECTED
=========================================================== -->

<div class="status-box rejected">

    <h2>
        Application Not Successful
    </h2>

    <p>

        Unfortunately, your application to
        Chiredzi Institute of Technology
        was not successful.

    </p>

    <p>

        Thank you for your interest in the
        institution.

    </p>

</div>


<?php else: ?>


<!-- ==========================================================
     PENDING
=========================================================== -->

<div class="status-box pending">

    <h2>
        ⏳ Application Still Under Review
    </h2>

    <p>

        Your application has been received
        successfully.

    </p>

    <p>

        The admissions team is currently
        reviewing your application.

    </p>

    <p>

        Please check your dashboard regularly
        for updates.

    </p>

</div>


<?php endif; ?>


</div>


<?php endif; ?>


<!-- ==========================================================
     LOGOUT
=========================================================== -->

<a
    class="logout"
    href="logout.php"
>
    LOGOUT
</a>


</div>


</body>

</html>
