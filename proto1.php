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

    die(
        "Database connection failed: " .
        $e->getMessage()
    );

}


$message = "";
$messageType = "";


/*
|--------------------------------------------------------------------------
| REMOVE EXPIRED ACCOUNTS
|--------------------------------------------------------------------------
|
| Accounts whose expiration date has passed are automatically
| changed from Active to Expired.
|
*/

$pdo->query("
    UPDATE temporary_applicant_accounts
    SET status = 'Expired'
    WHERE expires_at <= NOW()
    AND status = 'Active'
");


/*
|--------------------------------------------------------------------------
| CREATE NEW ACCOUNT
|--------------------------------------------------------------------------
*/

if (
    $_SERVER["REQUEST_METHOD"] === "POST"
    &&
    isset($_POST["action"])
    &&
    $_POST["action"] === "register"
) {

    $newUsername = trim(
        $_POST["new_username"] ?? ""
    );

    $newPassword =
        $_POST["new_password"] ?? "";


    /*
    |--------------------------------------------------------------------------
    | VALIDATE USERNAME
    |--------------------------------------------------------------------------
    */

    if (strlen($newUsername) < 3) {

        $message =
            "Username must contain at least 3 characters.";

        $messageType = "error";

    }


    /*
    |--------------------------------------------------------------------------
    | VALIDATE PASSWORD
    |--------------------------------------------------------------------------
    */

    elseif (strlen($newPassword) < 3) {

        $message =
            "Password must contain at least 3 characters.";

        $messageType = "error";

    }


    else {

        /*
        |--------------------------------------------------------------------------
        | CHECK WHETHER USERNAME ALREADY EXISTS
        |--------------------------------------------------------------------------
        */

        $check = $pdo->prepare("
            SELECT id
            FROM temporary_applicant_accounts
            WHERE username = ?
            LIMIT 1
        ");

        $check->execute([
            $newUsername
        ]);

        $existing =
            $check->fetch(PDO::FETCH_ASSOC);


        if ($existing) {

            $message =
                "That username already exists. Please choose another username.";

            $messageType = "error";

        }


        else {

            /*
            |--------------------------------------------------------------------------
            | CREATE EXPIRATION DATE
            |--------------------------------------------------------------------------
            */

            $createdAt = new DateTime();

            $expiresAt = clone $createdAt;

            $expiresAt->modify("+5 weeks");


            /*
            |--------------------------------------------------------------------------
            | HASH PASSWORD
            |--------------------------------------------------------------------------
            */

            $passwordHash = password_hash(
                $newPassword,
                PASSWORD_DEFAULT
            );


            /*
            |--------------------------------------------------------------------------
            | INSERT NEW ACCOUNT
            |--------------------------------------------------------------------------
            */

            $stmt = $pdo->prepare("
                INSERT INTO temporary_applicant_accounts
                (
                    username,
                    password_hash,
                    created_at,
                    expires_at,
                    status
                )
                VALUES
                (?, ?, ?, ?, 'Active')
            ");

            $stmt->execute([

                $newUsername,

                $passwordHash,

                $createdAt->format(
                    "Y-m-d H:i:s"
                ),

                $expiresAt->format(
                    "Y-m-d H:i:s"
                )

            ]);


            $message =
                "Account created successfully. "
                . "Your account will expire on "
                . $expiresAt->format("d F Y")
                . ".";

            $messageType = "success";

        }

    }

}


/*
|--------------------------------------------------------------------------
| LOGIN
|--------------------------------------------------------------------------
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
    | GET LOGIN DETAILS
    |--------------------------------------------------------------------------
    */

    $loginUsername = trim(
        $_POST["username"] ?? ""
    );

    $loginPassword =
        $_POST["password"] ?? "";


    /*
    |--------------------------------------------------------------------------
    | VALIDATE EMPTY LOGIN
    |--------------------------------------------------------------------------
    */

    if (
        $loginUsername === ""
        ||
        $loginPassword === ""
    ) {

        $message =
            "Please enter both username and password.";

        $messageType = "error";

    }


    else {

        /*
        |--------------------------------------------------------------------------
        | FIND EXACT USERNAME
        |--------------------------------------------------------------------------
        |
        | We retrieve ONE account belonging to the supplied username.
        |
        */

        $stmt = $pdo->prepare("
            SELECT *
            FROM temporary_applicant_accounts
            WHERE username = ?
            LIMIT 1
        ");

        $stmt->execute([
            $loginUsername
        ]);

        $account =
            $stmt->fetch(PDO::FETCH_ASSOC);


        /*
        |--------------------------------------------------------------------------
        | ACCOUNT DOES NOT EXIST
        |--------------------------------------------------------------------------
        */

        if (!$account) {

            $message =
                "Incorrect username or password.";

            $messageType = "error";

        }


        /*
        |--------------------------------------------------------------------------
        | CHECK ACCOUNT EXPIRATION
        |--------------------------------------------------------------------------
        */

        elseif (
            strtotime($account["expires_at"]) <= time()
            ||
            $account["status"] !== "Active"
        ) {

            /*
            | Mark account as expired.
            */

            $update = $pdo->prepare("
                UPDATE temporary_applicant_accounts
                SET status = 'Expired'
                WHERE id = ?
            ");

            $update->execute([
                $account["id"]
            ]);


            $message =
                "This applicant account has expired. "
                . "Please create a new account.";

            $messageType = "error";

        }


        /*
        |--------------------------------------------------------------------------
        | VERIFY PASSWORD
        |--------------------------------------------------------------------------
        |
        | The password supplied during login is compared against
        | the password hash belonging to the EXACT username.
        |
        */

        elseif (
            !password_verify(
                $loginPassword,
                $account["password_hash"]
            )
        ) {

            $message =
                "Incorrect username or password.";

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
            | STORE EXACT ACCOUNT IN SESSION
            |--------------------------------------------------------------------------
            */

            $_SESSION["applicant_logged_in"] = true;

            $_SESSION["applicant_id"] =
                $account["id"];

            $_SESSION["applicant_username"] =
                $account["username"];


            /*
            |--------------------------------------------------------------------------
            | OPTIONAL: STORE ACCOUNT DATA IN SESSION
            |--------------------------------------------------------------------------
            |
            | These values belong specifically to the account that
            | just logged in.
            |
            */

            $_SESSION["applicant_account"] =
                $account;


            /*
            |--------------------------------------------------------------------------
            | REDIRECT
            |--------------------------------------------------------------------------
            */

            header(
                "Location: login.php"
            );

            exit;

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
    Applicant Login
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

    display: flex;

    align-items: center;

    justify-content: center;

    padding: 20px;

}


/*
|--------------------------------------------------------------------------
| MAIN CONTAINER
|--------------------------------------------------------------------------
*/

.container {

    width: 100%;

    max-width: 900px;

    background: white;

    border-radius: 15px;

    overflow: hidden;

    box-shadow:
        0 10px 35px
        rgba(0,0,0,0.25);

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

}

.header h1 {

    margin: 0;

    font-size: 28px;

}

.header p {

    margin-top: 10px;

}


/*
|--------------------------------------------------------------------------
| CONTENT
|--------------------------------------------------------------------------
*/

.content {

    display: grid;

    grid-template-columns:
        1fr 1fr;

}


/*
|--------------------------------------------------------------------------
| PANELS
|--------------------------------------------------------------------------
*/

.panel {

    padding: 40px;

}

.login-panel {

    border-right:
        1px solid #ddd;

}

.panel h2 {

    color: #003366;

    margin-top: 0;

}


/*
|--------------------------------------------------------------------------
| FORM
|--------------------------------------------------------------------------
*/

label {

    display: block;

    margin-top: 18px;

    margin-bottom: 7px;

    font-weight: bold;

}

input {

    width: 100%;

    padding: 13px;

    border:
        1px solid #ccc;

    border-radius: 6px;

    font-size: 15px;

}

input:focus {

    outline: none;

    border-color: #0066aa;

}


/*
|--------------------------------------------------------------------------
| BUTTON
|--------------------------------------------------------------------------
*/

button {

    width: 100%;

    padding: 13px;

    margin-top: 25px;

    border: none;

    border-radius: 6px;

    background: #003366;

    color: white;

    font-size: 16px;

    font-weight: bold;

    cursor: pointer;

}

button:hover {

    background: #0055a5;

}


/*
|--------------------------------------------------------------------------
| INFORMATION
|--------------------------------------------------------------------------
*/

.info {

    margin-top: 20px;

    padding: 13px;

    background: #eef6ff;

    border-radius: 6px;

    font-size: 14px;

    line-height: 1.6;

}


/*
|--------------------------------------------------------------------------
| MESSAGES
|--------------------------------------------------------------------------
*/

.success {

    background: #d1e7dd;

    color: #0f5132;

    border:
        1px solid #badbcc;

    padding: 15px;

    margin: 20px;

    border-radius: 6px;

    text-align: center;

}

.error {

    background: #f8d7da;

    color: #842029;

    border:
        1px solid #f5c2c7;

    padding: 15px;

    margin: 20px;

    border-radius: 6px;

    text-align: center;

}


/*
|--------------------------------------------------------------------------
| FOOTER
|--------------------------------------------------------------------------
*/

.footer {

    text-align: center;

    padding: 20px;

    color: #666;

    font-size: 13px;

}


/*
|--------------------------------------------------------------------------
| MOBILE
|--------------------------------------------------------------------------
*/

@media(max-width:700px) {

    .content {

        grid-template-columns: 1fr;

    }

    .login-panel {

        border-right: none;

        border-bottom:
            1px solid #ddd;

    }

    .panel {

        padding: 25px;

    }

    .header h1 {

        font-size: 22px;

    }

}

</style>

</head>


<body>


<div class="container">


    <!-- =====================================================
         HEADER
    ====================================================== -->

    <div class="header">

        <h1>
            CHIREDZI INSTITUTE OF TECHNOLOGY
        </h1>

        <p>
            Applicant Application Portal
        </p>

    </div>


    <!-- =====================================================
         MESSAGES
    ====================================================== -->

    <?php if (!empty($message)): ?>

        <div
            class="<?php
                echo $messageType;
            ?>"
        >

            <?php
            echo htmlspecialchars(
                $message
            );
            ?>

        </div>

    <?php endif; ?>


    <div class="content">


        <!-- =================================================
             LOGIN
        ================================================== -->

        <div class="panel login-panel">

            <h2>
                Applicant Login
            </h2>

            <p>
                If you already have an applicant account,
                enter your login details below.
            </p>


            <form
                method="POST"
            >

                <input
                    type="hidden"
                    name="action"
                    value="login"
                >


                <label>
                    Username
                </label>

                <input
                    type="text"
                    name="username"
                    minlength="3"
                    required
                    autocomplete="username"
                    placeholder="Enter username"
                >


                <label>
                    Password
                </label>

                <input
                    type="password"
                    name="password"
                    minlength="3"
                    required
                    autocomplete="current-password"
                    placeholder="Enter password"
                >


                <button
                    type="submit"
                >
                    LOGIN
                </button>

            </form>


            <div class="info">

                <strong>
                    Important:
                </strong>

                Applicants are encoraged to <br>check their dashboards within 
                <strong>2 weeks</strong> of applying for progress check.

            </div>

        </div>


        <!-- =================================================
             CREATE ACCOUNT
        ================================================== -->

        <div class="panel">

            <h2>
                New Applicant?
            </h2>

          

            <form
                method="POST"
            >

                <input
                    type="hidden"
                    name="action"
                    value="register"
                >


                <label>
                    Create Username
                </label>

                <input
                    type="text"
                    name="new_username"
                    minlength="3"
                    required
                    placeholder="Minimum 3 characters"
                >


                <label>
                    Create Password
                </label>

                <input
                    type="password"
                    name="new_password"
                    minlength="3"
                    required
                    placeholder="Minimum 3 characters"
                >


                <button
                    type="submit"
                >
                    CREATE ACCOUNT
                </button>

            </form>


          

        </div>


    </div>


    <div class="footer">

        &copy; 2026 Chiredzi Institute of Technology

    </div>


</div>


</body>

</html>