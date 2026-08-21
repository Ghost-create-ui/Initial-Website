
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
| CREATE NEW ACCOUNT
|--------------------------------------------------------------------------
|
| Accounts DO NOT expire.
|
*/

if (
    $_SERVER["REQUEST_METHOD"] === "POST"
    &&
    isset($_POST["action"])
    &&
    $_POST["action"] === "register"
) {

    $username = trim($_POST["new_username"] ?? "");
    $password = $_POST["new_password"] ?? "";


    /*
    |--------------------------------------------------------------------------
    | VALIDATE USERNAME
    |--------------------------------------------------------------------------
    */

    if (strlen($username) < 3) {

        $message =
            "Username must contain at least 3 characters.";

        $messageType = "error";

    }


    /*
    |--------------------------------------------------------------------------
    | VALIDATE PASSWORD
    |--------------------------------------------------------------------------
    */

    elseif (strlen($password) < 3) {

        $message =
            "Password must contain at least 3 characters.";

        $messageType = "error";

    }


    else {

        /*
        |--------------------------------------------------------------------------
        | CHECK USERNAME
        |--------------------------------------------------------------------------
        */

        $check = $pdo->prepare("
            SELECT id
            FROM admin_logins
            WHERE username = ?
            LIMIT 1
        ");

        $check->execute([$username]);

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
            | CREATE ACCOUNT DATE
            |--------------------------------------------------------------------------
            |
            | The account has NO expiration date.
            |
            */

            $createdAt = date("Y-m-d H:i:s");


            /*
            |--------------------------------------------------------------------------
            | HASH PASSWORD
            |--------------------------------------------------------------------------
            */

            $passwordHash =
                password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );


            /*
            |--------------------------------------------------------------------------
            | INSERT ACCOUNT
            |--------------------------------------------------------------------------
            |
            | expires_at = NULL
            |
            */

            $stmt = $pdo->prepare("
                INSERT INTO admin_logins
                (
                    username,
                    password_hash,
                    created_at,
                    expires_at,
                    status
                )
                VALUES
                (?, ?, ?, NULL, 'Active')
            ");


            $stmt->execute([

                $username,

                $passwordHash,

                $createdAt

            ]);


            $message =
                "Account created successfully. "
                . "This account does not expire.";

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

    $username = trim(
        $_POST["username"] ?? ""
    );

    $password =
        $_POST["password"] ?? "";


    /*
    |--------------------------------------------------------------------------
    | CHECK USERNAME
    |--------------------------------------------------------------------------
    */

    $stmt = $pdo->prepare("
        SELECT *
        FROM admin_logins
        WHERE username = ?
        LIMIT 1
    ");

    $stmt->execute([$username]);

    $account =
        $stmt->fetch(PDO::FETCH_ASSOC);


    /*
    |--------------------------------------------------------------------------
    | ACCOUNT NOT FOUND
    |--------------------------------------------------------------------------
    */

    if (!$account) {

        $message =
            "Incorrect username or password.";

        $messageType = "error";

    }


    /*
    |--------------------------------------------------------------------------
    | CHECK ACCOUNT STATUS
    |--------------------------------------------------------------------------
    |
    | There is NO expiration check.
    |
    */

    elseif (
        $account["status"] !== "Active"
    ) {

        $message =
            "This account is not active. "
            . "Please contact the administrator.";

        $messageType = "error";

    }


    /*
    |--------------------------------------------------------------------------
    | CHECK PASSWORD
    |--------------------------------------------------------------------------
    */

    elseif (
        !password_verify(
            $password,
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
        | STORE LOGIN INFORMATION IN SESSION
        |--------------------------------------------------------------------------
        */

        $_SESSION["applicant_logged_in"] = true;

        $_SESSION["applicant_id"] =
            $account["id"];

        $_SESSION["applicant_username"] =
            $account["username"];


        /*
        |--------------------------------------------------------------------------
        | REDIRECT
        |--------------------------------------------------------------------------
        */

        header(
            "Location: admin.php"
        );

        exit;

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
    ADMIN LOGIN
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
            ADMINISTRATION
        </p>

    </div>


    <!-- =====================================================
         MESSAGES
    ====================================================== -->

    <?php if (!empty($message)): ?>

        <div
            class="<?php
                echo htmlspecialchars($messageType);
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
                Admin Login
            </h2>

            <p>
                Enter Details Below.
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

        </div>

 
        <!-- =================================================
             CREATE ACCOUNT
        ================================================== -->

        <div class="panel">

            <h2>
                New Account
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


            <div class="info">

                <strong>Account Information:</strong><br><br>

                Accounts created here do not expire
                automatically.

                <br><br>

                The account remains active until an
                administrator changes its status.

            </div>

        </div>


    </div>


    <div class="footer">

        &copy; 2026 Chiredzi Institute of Technology

    </div>


</div>


</body>

</html>

