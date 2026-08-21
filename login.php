<?php

session_start();


/*
|--------------------------------------------------------------------------
| CHECK LOGIN
|--------------------------------------------------------------------------
*/

if (!isset($_SESSION["applicant_id"])) {

    header("Location: login.php");
    exit;
}


/*
|--------------------------------------------------------------------------
| GET LOGGED-IN APPLICANT ID
|--------------------------------------------------------------------------
*/

$applicantID = $_SESSION["applicant_id"];


/*
|--------------------------------------------------------------------------
| DATABASE CONNECTION
|--------------------------------------------------------------------------
*/

$host = "localhost";
$dbname = "chiredzi_institute";
$db_username = "root";
$db_password = "";

try {

    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $db_username,
        $db_password
    );

    $pdo->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
    );

} catch (PDOException $e) {

    die(
        "Database connection failed: " .
        $e->getMessage()
    );

}


/*
|--------------------------------------------------------------------------
| GET ONLY THE LOGGED-IN APPLICANT'S DATA
|--------------------------------------------------------------------------
*/

$stmt = $pdo->prepare("

    SELECT

        a.id,
        a.username,
        a.status,

        s.student_number,

        al.id AS letter_id

    FROM applications a

    LEFT JOIN students s
        ON s.application_id = a.id

    LEFT JOIN acceptance_letters al
        ON al.application_id = a.id

    WHERE a.id = ?

    LIMIT 1

");

$stmt->execute([$applicantID]);

$applicantStatus = $stmt->fetch(PDO::FETCH_ASSOC);


/*
|--------------------------------------------------------------------------
| IF ACCOUNT WAS NOT FOUND
|--------------------------------------------------------------------------
*/

if (!$applicantStatus) {

    die("Applicant account was not found.");

}

?>


<?php if (
    $applicantStatus["status"] === "Approved"
): ?>

<div class="acceptance-box">

    <h2>
        ✅ Application Approved
    </h2>

    <p>
        Congratulations,
        <strong>
            <?php
            echo htmlspecialchars(
                $applicantStatus["username"]
            );
            ?>
        </strong>
    </p>

    <p>
        Your application to
        Chiredzi Institute of Technology
        has been approved.
    </p>


    <p>

        <strong>
            Student Number:
        </strong>

        <?php

        echo htmlspecialchars(
            $applicantStatus["student_number"]
            ?? "Not yet assigned"
        );

        ?>

    </p>


    <?php if (
        !empty($applicantStatus["letter_id"])
    ): ?>

        <a
            href="acceptance_letter.php"
            target="_blank"
        >
            📄 View Acceptance Letter
        </a>

    <?php endif; ?>

</div>


<?php elseif (
    $applicantStatus["status"] === "Rejected"
): ?>


<div class="rejected-box">

    <h2>
        Application Status
    </h2>

    <p>
        Unfortunately, your application was
        not successful.
    </p>

</div>


<?php else: ?>


<div class="pending-box">

    <h2>
        Application Pending
    </h2>

    <p>
        Your application is still being reviewed.
    </p>

</div>


<?php endif; ?>