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
        $dbpassword
    );

    $pdo->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
    );

} catch (PDOException $e) {

    die("Database connection failed.");

}


$message = "";
$messageType = "";


/*
|--------------------------------------------------------------------------
| STUDENT LOGIN
|--------------------------------------------------------------------------
|
| Username = student_number
| Password = PortalPassword
|
*/

if (
    $_SERVER["REQUEST_METHOD"] === "POST"
    &&
    isset($_POST["action"])
    &&
    $_POST["action"] === "login"
) {

    /*
    |--------------------------------------------------------------------------
    | GET USERNAME AND PASSWORD
    |--------------------------------------------------------------------------
    */

    $username = trim(
        $_POST["username"] ?? ""
    );

    $password =
        $_POST["password"] ?? "";


    /*
    |--------------------------------------------------------------------------
    | VALIDATE INPUT
    |--------------------------------------------------------------------------
    */

    if (
        empty($username)
        ||
        empty($password)
    ) {

        $message =
            "Please enter your student number and password.";

        $messageType = "error";

    }

    else {

        /*
        |--------------------------------------------------------------------------
        | FIND EXACT STUDENT NUMBER
        |--------------------------------------------------------------------------
        */

        $stmt = $pdo->prepare("
            SELECT
                id,
                application_id,
                student_number,
                PortalPassword,
                names,
                surname,
                sex,
                contact,
                address,
                nationality,
                citizenship,
                date_admitted
            FROM students
            WHERE student_number = ?
            LIMIT 1
        ");

        $stmt->execute([
            $username
        ]);

        $student =
            $stmt->fetch(PDO::FETCH_ASSOC);


        /*
        |--------------------------------------------------------------------------
        | STUDENT NUMBER NOT FOUND
        |--------------------------------------------------------------------------
        */

        if (!$student) {

            $message =
                "Incorrect student number or password.";

            $messageType = "error";

        }

        else {

            /*
            |--------------------------------------------------------------------------
            | CHECK PASSWORD
            |--------------------------------------------------------------------------
            */

            $storedPassword =
                $student["PortalPassword"];

            $passwordCorrect = false;


            /*
            |--------------------------------------------------------------------------
            | CHECK HASHED PASSWORD
            |--------------------------------------------------------------------------
            */

            if (
                password_verify(
                    $password,
                    $storedPassword
                )
            ) {

                $passwordCorrect = true;

            }


            /*
            |--------------------------------------------------------------------------
            | CHECK PLAIN-TEXT PASSWORD
            |--------------------------------------------------------------------------
            |
            | This allows the current default value:
            |
            | ciotstud
            |
            | to work if it is currently stored as plain text.
            |
            */

            elseif (
                hash_equals(
                    (string) $storedPassword,
                    (string) $password
                )
            ) {

                $passwordCorrect = true;

            }


            /*
            |--------------------------------------------------------------------------
            | PASSWORD INCORRECT
            |--------------------------------------------------------------------------
            */

            if (!$passwordCorrect) {

                $message =
                    "Incorrect student number or password.";

                $messageType = "error";

            }


            /*
            |--------------------------------------------------------------------------
            | SUCCESSFUL LOGIN
            |--------------------------------------------------------------------------
            */

            else {

                /*
                |--------------------------------------------------------------------------
                | REGENERATE SESSION ID
                |--------------------------------------------------------------------------
                */

                session_regenerate_id(true);


                /*
                |--------------------------------------------------------------------------
                | STORE AUTHENTICATED STUDENT
                |--------------------------------------------------------------------------
                */

                $_SESSION["student_logged_in"] = true;

                $_SESSION["student_id"] =
                    $student["id"];

                $_SESSION["student_number"] =
                    $student["student_number"];

                $_SESSION["student_names"] =
                    $student["names"];

                $_SESSION["student_surname"] =
                    $student["surname"];


                /*
                |--------------------------------------------------------------------------
                | REDIRECT TO STUDENT PORTAL
                |--------------------------------------------------------------------------
                */

                header(
                    "Location: portal.html"
                );

                exit;

            }

        }

    }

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
    Chiredzi Institute of Technology - Student Portal
</title>


<style>

/*
|--------------------------------------------------------------------------
| GENERAL
|--------------------------------------------------------------------------
*/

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
        linear-gradient(
            135deg,
            #003366,
            #0066aa
        );

    min-height: 100vh;

    padding: 30px 20px;

}


/*
|--------------------------------------------------------------------------
| MAIN WRAPPER
|--------------------------------------------------------------------------
*/

.page-wrapper {

    width: 100%;

    max-width: 1100px;

    margin: 0 auto;

}


/*
|--------------------------------------------------------------------------
| HEADER
|--------------------------------------------------------------------------
*/

.header {

    background: #003366;

    color: white;

    text-align: center;

    padding: 30px 20px;

    border-radius:
        15px 15px 0 0;

    box-shadow:
        0 8px 25px
        rgba(0,0,0,0.20);

}


.header h1 {

    margin: 0;

    font-size: 28px;

}


.header p {

    margin: 10px 0 0;

    font-size: 16px;

}


/*
|--------------------------------------------------------------------------
| MESSAGE
|--------------------------------------------------------------------------
*/

.message-container {

    margin-top: 20px;

}


/*
|--------------------------------------------------------------------------
| ERROR
|--------------------------------------------------------------------------
*/

.error {

    background: #f8d7da;

    color: #842029;

    border:
        1px solid #f5c2c7;

    padding: 15px;

    border-radius: 8px;

    text-align: center;

    font-weight: bold;

}


/*
|--------------------------------------------------------------------------
| CARDS CONTAINER
|--------------------------------------------------------------------------
*/

.cards-container {

    display: flex;

    flex-direction: column;

    align-items: center;

    gap: 30px;

    margin-top: 30px;

    width: 100%;

}


/*
|--------------------------------------------------------------------------
| CARD
|--------------------------------------------------------------------------
*/

.card {

    background: white;

    border-radius: 15px;

    padding: 35px;

    box-shadow:
        0 10px 35px
        rgba(0,0,0,0.25);

    width: 100%;

    max-width: 650px;

    min-height: 480px;

}


/*
|--------------------------------------------------------------------------
| CARD HEADER
|--------------------------------------------------------------------------
*/

.card-header {

    text-align: center;

    margin-bottom: 25px;

}


.card-header h2 {

    margin: 0;

    color: #003366;

    font-size: 25px;

}


.card-header p {

    color: #666;

    margin-top: 10px;

    line-height: 1.5;

}


/*
|--------------------------------------------------------------------------
| ICON
|--------------------------------------------------------------------------
*/

.card-icon {

    width: 70px;

    height: 70px;

    margin:
        0 auto 18px;

    border-radius: 50%;

    background: #003366;

    color: white;

    display: flex;

    align-items: center;

    justify-content: center;

    font-size: 30px;

    font-weight: bold;

}


/*
|--------------------------------------------------------------------------
| FORM
|--------------------------------------------------------------------------
*/

form {

    width: 100%;

}


/*
|--------------------------------------------------------------------------
| LABEL
|--------------------------------------------------------------------------
*/

label {

    display: block;

    margin-top: 18px;

    margin-bottom: 7px;

    font-weight: bold;

    color: #333;

}


/*
|--------------------------------------------------------------------------
| INPUT
|--------------------------------------------------------------------------
*/

input {

    width: 100%;

    padding: 14px;

    border:
        1px solid #cccccc;

    border-radius: 7px;

    font-size: 15px;

    background: #ffffff;

    transition:
        border-color 0.2s,
        box-shadow 0.2s;

}


input:focus {

    outline: none;

    border-color: #0066aa;

    box-shadow:
        0 0 0 3px
        rgba(0,102,170,0.10);

}


/*
|--------------------------------------------------------------------------
| BUTTON
|--------------------------------------------------------------------------
*/

button {

    width: 100%;

    padding: 14px;

    margin-top: 25px;

    border: none;

    border-radius: 7px;

    background: #003366;

    color: white;

    font-size: 16px;

    font-weight: bold;

    cursor: pointer;

    transition:
        background 0.2s;

}


button:hover {

    background: #0055a5;

}


/*
|--------------------------------------------------------------------------
| INFORMATION BOX
|--------------------------------------------------------------------------
*/

.info {

    margin-top: 25px;

    padding: 15px;

    background: #eef6ff;

    border-left:
        4px solid #0066aa;

    border-radius: 6px;

    font-size: 14px;

    line-height: 1.6;

    color: #333;

}


/*
|--------------------------------------------------------------------------
| FOOTER
|--------------------------------------------------------------------------
*/

.footer {

    background: white;

    margin-top: 30px;

    padding: 20px;

    border-radius: 10px;

    text-align: center;

    color: #666;

    font-size: 13px;

    box-shadow:
        0 5px 20px
        rgba(0,0,0,0.15);

}


/*
|--------------------------------------------------------------------------
| MOBILE
|--------------------------------------------------------------------------
*/

@media (max-width: 750px) {

    body {

        padding: 15px;

    }


    .card {

        width: 100%;

        max-width: 650px;

        min-height: auto;

        padding:
            30px 25px;

    }


    .header {

        border-radius: 10px;

    }


    .header h1 {

        font-size: 22px;

    }

}


/*
|--------------------------------------------------------------------------
| SMALL MOBILE
|--------------------------------------------------------------------------
*/

@media (max-width: 450px) {

    .card {

        padding:
            25px 20px;

    }


    .card-header h2 {

        font-size: 22px;

    }

}

</style>

</head>


<body>


<div class="page-wrapper">


<!--
|--------------------------------------------------------------------------
| HEADER
|--------------------------------------------------------------------------
-->

<div class="header">

    <h1>
        CHIREDZI INSTITUTE OF TECHNOLOGY
    </h1>

    <p>
        STUDENT PORTAL
    </p>

</div>


<!--
|--------------------------------------------------------------------------
| ERROR MESSAGE
|--------------------------------------------------------------------------
-->

<?php if (!empty($message)): ?>

<div class="message-container">

    <div
        class="<?php
            echo htmlspecialchars(
                $messageType
            );
        ?>"
    >

        <?php

        echo htmlspecialchars(
            $message
        );

        ?>

    </div>

</div>

<?php endif; ?>


<!--
|--------------------------------------------------------------------------
| LOGIN CARD
|--------------------------------------------------------------------------
-->

<div class="cards-container">


<div class="card">


<div class="card-header">


<div class="card-icon">

    🔐

</div>


<h2>

    STUDENT LOGIN

</h2>


<p>

    Enter your student number
    and portal password.

</p>


</div>


<!--
|--------------------------------------------------------------------------
| LOGIN FORM
|--------------------------------------------------------------------------
-->

<form
    method="POST"
    action=""
>


<input
    type="hidden"
    name="action"
    value="login"
>


<!--
|--------------------------------------------------------------------------
| STUDENT NUMBER
|--------------------------------------------------------------------------
-->

<label
    for="login_username"
>

    Student Number

</label>


<input
    type="text"
    id="login_username"
    name="username"
    minlength="3"
    maxlength="50"
    required
    autocomplete="username"
    placeholder="Enter your student number"
>


<!--
|--------------------------------------------------------------------------
| PASSWORD
|--------------------------------------------------------------------------
-->

<label
    for="login_password"
>

    Password

</label>


<input
    type="password"
    id="login_password"
    name="password"
    required
    autocomplete="current-password"
    placeholder="Enter your portal password"
>


<!--
|--------------------------------------------------------------------------
| LOGIN BUTTON
|--------------------------------------------------------------------------
-->

<button
    type="submit"
>

    LOGIN

</button>


</form>





</div>


</div>


<!--
|--------------------------------------------------------------------------
| FOOTER
|--------------------------------------------------------------------------
-->

<div class="footer">

    &copy; 2026 Chiredzi Institute of Technology

</div>


</div>


</body>

</html>