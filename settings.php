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
| CHECK IF STUDENT IS LOGGED IN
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
    SELECT
        student_number,
        names,
        surname
    FROM students
    WHERE student_number = ?
    LIMIT 1
");

$stmt->execute([$studentNumber]);

$student = $stmt->fetch();


if (!$student) {

    session_destroy();

    header("Location: login.php");
    exit();

}


$fullName = htmlspecialchars(
    $student['names'] . " " . $student['surname']
);

$message = "";
$messageType = "";


/*
|--------------------------------------------------------------------------
| CHANGE PASSWORD
|--------------------------------------------------------------------------
*/

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $currentPassword = $_POST['current_password'] ?? "";

    $newPassword = $_POST['new_password'] ?? "";

    $confirmPassword = $_POST['confirm_password'] ?? "";


    /*
    |--------------------------------------------------------------
    | CHECK THAT ALL FIELDS WERE ENTERED
    |--------------------------------------------------------------
    */

    if (
        empty($currentPassword) ||
        empty($newPassword) ||
        empty($confirmPassword)
    ) {

        $message = "Please complete all password fields.";

        $messageType = "error";

    }


    /*
    |--------------------------------------------------------------
    | CHECK NEW PASSWORD MATCH
    |--------------------------------------------------------------
    */

    elseif ($newPassword !== $confirmPassword) {

        $message = "The new passwords do not match.";

        $messageType = "error";

    }


    /*
    |--------------------------------------------------------------
    | CHECK PASSWORD LENGTH
    |--------------------------------------------------------------
    */

    elseif (strlen($newPassword) < 5) {

        $message = "The new password must contain at least 5 characters.";

        $messageType = "error";

    }


    /*
    |--------------------------------------------------------------
    | GET CURRENT PASSWORD
    |--------------------------------------------------------------
    */

    else {

        $passwordStmt = $pdo->prepare("
            SELECT PortalPassword
            FROM students
            WHERE student_number = ?
            LIMIT 1
        ");

        $passwordStmt->execute([$studentNumber]);

        $account = $passwordStmt->fetch();


        if (!$account) {

            $message = "Student account could not be found.";

            $messageType = "error";

        }

        /*
        |----------------------------------------------------------
        | VERIFY CURRENT PASSWORD
        |----------------------------------------------------------
        */

        elseif (
            !password_verify(
                $currentPassword,
                $account['PortalPassword']
            )
        ) {

            $message = "The current password is incorrect.";

            $messageType = "error";

        }

        /*
        |----------------------------------------------------------
        | PREVENT SAME PASSWORD
        |----------------------------------------------------------
        */

        elseif (
            password_verify(
                $newPassword,
                $account['PortalPassword']
            )
        ) {

            $message = "Your new password must be different from the current password.";

            $messageType = "error";

        }

        /*
        |----------------------------------------------------------
        | UPDATE PASSWORD
        |----------------------------------------------------------
        */

        else {

            /*
            |------------------------------------------------------
            | HASH THE NEW PASSWORD
            |------------------------------------------------------
            */

            $hashedPassword = password_hash(
                $newPassword,
                PASSWORD_DEFAULT
            );


            $updateStmt = $pdo->prepare("
                UPDATE students
                SET PortalPassword = ?
                WHERE student_number = ?
            ");

            $updateStmt->execute([
                $hashedPassword,
                $studentNumber
            ]);


            if ($updateStmt->rowCount() > 0) {

                $message = "Password changed successfully.";

                $messageType = "success";

            } else {

                $message = "The password could not be changed.";

                $messageType = "error";

            }

        }

    }

}

?>

<!DOCTYPE html>

<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Student Settings</title>


<style>

* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
}


body {

    font-family: Arial, Helvetica, sans-serif;

    background: #f1f4f8;

    min-height: 100vh;

}


/* =========================================================
   HEADER
========================================================= */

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

    margin-top: 8px;

    font-size: 15px;

}


/* =========================================================
   MAIN
========================================================= */

.container {

    min-height: calc(100vh - 120px);

    display: flex;

    justify-content: center;

    align-items: center;

    padding: 30px 15px;

}


/* =========================================================
   PASSWORD CARD
========================================================= */

.password-card {

    width: 450px;

    max-width: 100%;

    background: white;

    border-radius: 18px;

    padding: 35px;

    box-shadow:
        0 8px 30px rgba(0,0,0,0.12);

}


.card-title {

    text-align: center;

    font-size: 25px;

    font-weight: bold;

    color: #003366;

    margin-bottom: 8px;

}


.student-name {

    text-align: center;

    color: #666;

    margin-bottom: 25px;

}


.student-number {

    text-align: center;

    font-size: 13px;

    color: #888;

    margin-bottom: 25px;

}


/* =========================================================
   MESSAGE
========================================================= */

.message {

    padding: 12px;

    border-radius: 8px;

    margin-bottom: 20px;

    text-align: center;

    font-size: 14px;

}


.message.success {

    background: #d4edda;

    color: #155724;

}


.message.error {

    background: #f8d7da;

    color: #721c24;

}


/* =========================================================
   FORM
========================================================= */

.form-group {

    margin-bottom: 20px;

}


.form-group label {

    display: block;

    margin-bottom: 7px;

    font-weight: bold;

    color: #333;

}


.form-group input {

    width: 100%;

    padding: 13px;

    border: 1px solid #ccc;

    border-radius: 8px;

    font-size: 15px;

    outline: none;

}


.form-group input:focus {

    border-color: #0055a5;

    box-shadow:
        0 0 0 2px rgba(0,85,165,0.10);

}


/* =========================================================
   BUTTON
========================================================= */

.change-button {

    width: 100%;

    border: none;

    padding: 14px;

    background: #003366;

    color: white;

    border-radius: 8px;

    font-size: 16px;

    font-weight: bold;

    cursor: pointer;

}


.change-button:hover {

    background: #0055a5;

}


/* =========================================================
   BACK BUTTON
========================================================= */

.back-button {

    display: block;

    text-align: center;

    margin-top: 18px;

    color: #003366;

    text-decoration: none;

    font-size: 14px;

}


.back-button:hover {

    text-decoration: underline;

}


/* =========================================================
   MOBILE
========================================================= */

@media (max-width: 500px) {

    .password-card {

        padding: 25px 20px;

    }

    .institution {

        font-size: 21px;

    }

    .card-title {

        font-size: 21px;

    }

}

</style>

</head>


<body>


<!-- =====================================================
     HEADER
====================================================== -->

<header class="header">

    <div class="institution">

        CHIREDZI INSTITUTE OF TECHNOLOGY

    </div>

    <div class="page-title">

        STUDENT PORTAL — SETTINGS

    </div>

</header>



<!-- =====================================================
     PASSWORD CARD
====================================================== -->

<main class="container">

    <div class="password-card">


        <div class="card-title">

            Change Password

        </div>


        <div class="student-name">

            <?php echo $fullName; ?>

        </div>


        <div class="student-number">

            Student Number:

            <?php echo htmlspecialchars($studentNumber); ?>

        </div>



        <?php if (!empty($message)): ?>

            <div class="message <?php echo $messageType; ?>">

                <?php echo htmlspecialchars($message); ?>

            </div>

        <?php endif; ?>



        <form method="POST" action="">


            <!-- CURRENT PASSWORD -->

            <div class="form-group">

                <label for="current_password">

                    Current Password

                </label>

                <input
                    type="password"
                    id="current_password"
                    name="current_password"
                    placeholder="Enter current password"
                    required
                >

            </div>



            <!-- NEW PASSWORD -->

            <div class="form-group">

                <label for="new_password">

                    New Password

                </label>

                <input
                    type="password"
                    id="new_password"
                    name="new_password"
                    placeholder="Enter new password"
                    minlength="5"
                    required
                >

            </div>



            <!-- CONFIRM PASSWORD -->

            <div class="form-group">

                <label for="confirm_password">

                    Confirm New Password

                </label>

                <input
                    type="password"
                    id="confirm_password"
                    name="confirm_password"
                    placeholder="Confirm new password"
                    minlength="5"
                    required
                >

            </div>



            <!-- SUBMIT -->

            <button
                type="submit"
                class="change-button"
            >

                Change Password

            </button>


        </form>



        <a
            href="portal.php"
            class="back-button"
        >

            ← Back to Student Portal

        </a>


    </div>

</main>


</body>

</html>