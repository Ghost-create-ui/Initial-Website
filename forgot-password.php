
<?php

session_start();

$data_file = "admin_data.json";


/*
--------------------------------------------------------
READ ADMIN DATA
--------------------------------------------------------
*/

if (!file_exists($data_file)) {

    header("Location: login.php");

    exit();

}

$admin_data = json_decode(
    file_get_contents($data_file),
    true
);


$error = "";


/*
--------------------------------------------------------
VERIFY EMAIL
--------------------------------------------------------
*/

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim(
        $_POST["email"] ?? ""
    );


    if (
        strtolower($email)
        ===
        strtolower($admin_data["email"])
    ) {

        /*
        Email is correct.
        Allow password reset.
        */

        $_SESSION["reset_verified"] = true;

        header(
            "Location: reset-password.php"
        );

        exit();

    } else {

        $error =
            "The recovery email is incorrect.";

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
    Recover Password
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

    margin-bottom: 12px;

}


.description {

    text-align: center;

    color: #666;

    font-size: 14px;

    line-height: 1.5;

    margin-bottom: 20px;

}


.error {

    background: #ffe5e5;

    border: 1px solid #ff5c5c;

    color: #b30000;

    padding: 12px;

    border-radius: 6px;

    text-align: center;

    margin-bottom: 15px;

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

    font-size: 15px;

}


button {

    width: 100%;

    padding: 13px;

    margin-top: 20px;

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


.back {

    display: block;

    text-align: center;

    margin-top: 20px;

    text-decoration: none;

    color: #063b73;

}

</style>

</head>


<body>


<div class="container">

    <h1>
        Password Recovery
    </h1>

    <p class="description">

        Enter the registered administrator
        email address to continue.

    </p>


    <?php if (!empty($error)): ?>

        <div class="error">

            <?php
                echo htmlspecialchars($error);
            ?>

        </div>

    <?php endif; ?>


    <form method="POST">


        <label for="email">
            Recovery Email
        </label>


        <input
            type="email"
            id="email"
            name="email"
            placeholder="chiredziinstitute@gmail.com"
            required
        >


        <button type="submit">

            VERIFY EMAIL

        </button>


    </form>


    <a
        href="adminlogin.php"
        class="back"
    >
        ← Back to Login
    </a>

</div>


</body>

</html>

