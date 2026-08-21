<?php

session_start();

$host = "localhost";
$dbname = "chiredzi_institute";
$username = "root";
$password = "";

try {

    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password
    );

    $pdo->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
    );

} catch (PDOException $e) {

    die("Database connection failed.");
}


/*
|--------------------------------------------------------------------------
| CHECK APPLICATION ID
|--------------------------------------------------------------------------
*/

if (!isset($_GET["id"]) || !is_numeric($_GET["id"])) {

    die("Invalid application ID.");

}

$id = (int) $_GET["id"];


/*
|--------------------------------------------------------------------------
| UPDATE APPLICATION STATUS
|--------------------------------------------------------------------------
*/

$stmt = $pdo->prepare("
    UPDATE applications
    SET status = 'Rejected'
    WHERE id = ?
");

$stmt->execute([$id]);


/*
|--------------------------------------------------------------------------
| RETURN TO ADMIN APPLICATIONS
|--------------------------------------------------------------------------
*/

header("Location: applications.php");
exit;

?>