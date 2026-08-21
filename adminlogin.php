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

    $username = trim(
        $_POST["new_username"] ?? ""
    );

    $password =
        $_POST["new_password"] ?? "";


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

        $check->execute([
            $username
        ]);

        $existing =
            $check->fetch(PDO::FETCH_ASSOC);


        if ($existing) {

            $message =
                "That username already exists. "
                . "Please choose another username.";

            $messageType = "error";

        }


        else {

            /*
            |--------------------------------------------------------------------------
            | CREATE ACCOUNT DATE
            |--------------------------------------------------------------------------
            */

            $createdAt =
                date("Y-m-d H:i:s");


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
            | Account never expires automatically.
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
    | FIND ACCOUNT
    |--------------------------------------------------------------------------
    */

    $stmt = $pdo->prepare("
        SELECT *
        FROM admin_logins
        WHERE username = ?
        LIMIT 1
    ");

    $stmt->execute([
        $username
    ]);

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
        | STORE LOGIN SESSION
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
    Chiredzi Institute of Technology - Administration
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

    border-radius: 15px 15px 0 0;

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
| MESSAGES
|--------------------------------------------------------------------------
*/

.message-container {

    margin-top: 20px;

}


/*
|--------------------------------------------------------------------------
| SUCCESS
|--------------------------------------------------------------------------
*/

.success {

    background: #d1e7dd;

    color: #0f5132;

    border:
        1px solid #badbcc;

    padding: 15px;

    border-radius: 8px;

    text-align: center;

    font-weight: bold;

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
|
| The two cards are completely separate.
|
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
| INDIVIDUAL CARD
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
| CARD ICON
|--------------------------------------------------------------------------
*/

.card-icon {

    width: 70px;

    height: 70px;

    margin: 0 auto 18px;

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

    .cards-container {

        flex-direction: column;

        align-items: center;

        gap: 20px;

    }

    .card {

        width: 100%;

        max-width: 650px;

        min-height: auto;

        padding: 30px 25px;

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

        padding: 25px 20px;

    }

    .card-header h2 {

        font-size: 22px;

    }

}

}

</style>

</head>


<body>


<div class="page-wrapper">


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
         MESSAGE
    ====================================================== -->

    <?php if (!empty($message)): ?>

        <div class="message-container">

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

        </div>

    <?php endif; ?>


    <!-- =====================================================
         SEPARATE CARDS
    ====================================================== -->

    <div class="cards-container">


        <!-- =================================================
             CARD 1 - LOGIN
        ================================================== -->

        <div class="card">


            <div class="card-header">

                <div class="card-icon">
                    🔐
                </div>

                <h2>
                    Admin Login
                </h2>

                <p>
                    Enter your administrator
                    username and password.
                </p>

            </div>


            <!-- =============================================
                 LOGIN FORM
            ============================================== -->

            <form
                method="POST"
                action=""
            >

                <!-- Form identifier -->

                <input
                    type="hidden"
                    name="action"
                    value="login"
                >


                <!-- Username -->

                <label
                    for="login_username"
                >
                    Username
                </label>

                <input
                    type="text"
                    id="login_username"
                    name="username"
                    minlength="3"
                    maxlength="100"
                    required
                    autocomplete="username"
                    placeholder="Enter username"
                >


                <!-- Password -->

                <label
                    for="login_password"
                >
                    Password
                </label>

                <input
                    type="password"
                    id="login_password"
                    name="password"
                    minlength="3"
                    required
                    autocomplete="current-password"
                    placeholder="Enter password"
                >


                <!-- Login button -->

                <button
                    type="submit"
                >
                    LOGIN
                </button>

            </form>


        </div>

        <!--
        
         <div class="card">


            <div class="card-header">

                <div class="card-icon">
                    👤
                </div>

                <h2>
                    Create Account
                </h2>

                <p>
                    Create a new administrator
                    account.
                </p>

            </div>



    
            
            
    

            <form
                method="POST"
                action=""
            >

                

                <input
                    type="hidden"
                    name="action"
                    value="register"
                >


                

                <label
                    for="new_username"
                >
                    Create Username
                </label>

                <input
                    type="text"
                    id="new_username"
                    name="new_username"
                    minlength="3"
                    maxlength="100"
                    required
                    autocomplete="username"
                    placeholder="Minimum 3 characters"
                >


                

                <label
                    for="new_password"
                >
                    Create Password
                </label>

                <input
                    type="password"
                    id="new_password"
                    name="new_password"
                    minlength="3"
                    required
                    autocomplete="new-password"
                    placeholder="Minimum 3 characters"
                >


                

                <button
                    type="submit"
                >
                    CREATE ACCOUNT
                </button>

            </form> 


           


        </div>
    -->
        


  

       


    </div>


    <!-- =====================================================
         FOOTER
    ====================================================== -->

    <div class="footer">

        &copy; 2026 Chiredzi Institute of Technology

    </div>


</div>


</body>

</html>