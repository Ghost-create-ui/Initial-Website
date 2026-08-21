<?php

session_start();


/*
--------------------------------------------------------
ONLY ALLOW VERIFIED USERS
--------------------------------------------------------
*/

if (
    !isset($_SESSION["reset_verified"]) ||
    $_SESSION["reset_verified"] !== true
) {

    header(
        "Location: login.php"
    );

    exit();

}


$data_file = "admin_data.json";

$admin_data = json_decode(
    file_get_contents($data_file),
    true
);

$error = "";
$success = "";


/*
--------------------------------------------------------
RESET PASSWORD
--------------------------------------------------------
*/

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $new_password =
        $_POST["new_password"] ?? "";

    $confirm_password =
        $_POST["confirm_password"] ?? "";


    /*
    Minimum password length
    */

    if (strlen($new_password) < 8) {

        $error =
            "Password must contain at least 8 characters.";

    }


    /*
    Passwords must match
    */

    elseif (
        $new_password !==
        $confirm_password
    ) {

        $error =
            "The passwords do not match.";

    }


    else {

        /*
        Create secure password hash
        */

        $admin_data["password"] =
            password_hash(
                $new_password,
                PASSWORD_DEFAULT
            );


        /*
        Save new password
        */

        file_put_contents(
            $data_file,
            json_encode(
                $admin_data,
                JSON_PRETTY_PRINT
            )
        );


        /*
        Remove reset permission
        */

        unset(
            $_SESSION["reset_verified"]
        );


        $success =
            "Password reset successfully. " .
            "You can now log in with your new password.";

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
    Reset Password
</title>

<style>

* {
    box-sizing: border-box;
}

body {

    margin: 0;

    font-family: Arial, sans-serif;

    min-height: 100vh;

    display: flex;

    justify-content: center;

    align-items: center;

    background: #063b73;

}


.container {

    width: 400px;

    max-width: 92%;

    background: white;

    padding: 35px;

    border-radius: 12px;

    box-shadow:
        0 10px 30px
        rgba(0,0,0,0.3);

}


h1 {

    text-align: center;

    color: #063b73;

    margin-bottom: 20px;

}


label {

    display: block;

    color: #063b73;

    font-weight: bold;

    margin-bottom: 7px;

}


input {

    width: 100%;

    padding: 13px;

    border: 1px solid #ccc;

    border-radius: 6px;

    margin-bottom: 18px;

    font-size: 15px;

}


button {

    width: 100%;

    padding: 13px;

    border: none;

    border-radius: 6px;

    background: #063b73;

    color: white;

    font-weight: bold;

    cursor: pointer;

}


button:hover {

    background: #f5b400;

    color: #063b73;

}


.error {

    background: #ffe5e5;

    border: 1px solid #ff5c5c;

    color: #b30000;

    padding: 12px;

    border-radius: 6px;

    text-align: center;

    margin-bottom: 18px;

}


.success {

    background: #e2f7e9;

    border: 1px solid #43a866;

    color: #176b31;

    padding: 15px;

    border-radius: 6px;

    text-align: center;

    margin-bottom: 18px;

}


.back {

    display: block;

    text-align: center;

    margin-top: 20px;

    text-decoration: none;

    color: #063b73;

    font-weight: bold;

}

</style>

</head>

<body>

<div class="container">

<h1>
    Reset Password
</h1>


<?php if (!empty($error)): ?>

    <div class="error">

        <?php
            echo htmlspecialchars($error);
        ?>

    </div>

<?php endif; ?>


<?php if (!empty($success)): ?>

    <div class="success">

        <?php
            echo htmlspecialchars($success);
        ?>

    </div>


    <a
        href="adminlogin.php"
        class="back"
    >
        GO TO LOGIN
    </a>


<?php else: ?>


    <form method="POST">


        <label for="new_password">
            New Password
        </label>

        <input
            type="password"
            id="new_password"
            name="new_password"
            placeholder="Enter new password"
            required
        >


        <label for="confirm_password">
            Confirm New Password
        </label>

        <input
            type="password"
            id="confirm_password"
            name="confirm_password"
            placeholder="Confirm new password"
            required
        >


        <button type="submit">

            RESET PASSWORD

        </button>


    </form>


    <a
        href="adminlogin.php"
        class="back"
    >
        ← Back to Login
    </a>


<?php endif; ?>


</div>

</body>

</html>

