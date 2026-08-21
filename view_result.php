<?php

session_start();


/*
|--------------------------------------------------------------------------
| DATABASE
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
            PDO::ATTR_ERRMODE =>
                PDO::ERRMODE_EXCEPTION,

            PDO::ATTR_DEFAULT_FETCH_MODE =>
                PDO::FETCH_ASSOC
        ]

    );

} catch (PDOException $e) {

    http_response_code(500);

    exit(
        "Database connection failed."
    );

}


/*
|--------------------------------------------------------------------------
| LOGIN CHECK
|--------------------------------------------------------------------------
*/

if (
    empty(
        $_SESSION["student_number"]
    )
) {

    http_response_code(403);

    exit(
        "Access denied."
    );

}


$studentNumber =
    $_SESSION["student_number"];


/*
|--------------------------------------------------------------------------
| GET RESULT BELONGING TO THIS STUDENT
|--------------------------------------------------------------------------
*/

$stmt =
    $pdo->prepare("

        SELECT

            result_file,
            original_filename

        FROM student_results

        WHERE student_number = ?

        LIMIT 1

    ");


$stmt->execute([
    $studentNumber
]);


$result =
    $stmt->fetch();


if (!$result) {

    http_response_code(404);

    exit(
        "Result slip not found."
    );

}


/*
|--------------------------------------------------------------------------
| BUILD FILE PATH
|--------------------------------------------------------------------------
*/

$file =
    __DIR__ .
    "/student_results/" .
    basename(
        $result["result_file"]
    );


/*
|--------------------------------------------------------------------------
| CHECK FILE
|--------------------------------------------------------------------------
*/

if (
    !is_file($file)
) {

    http_response_code(404);

    exit(
        "Result file could not be found."
    );

}


/*
|--------------------------------------------------------------------------
| SEND PDF
|--------------------------------------------------------------------------
*/

header(
    "Content-Type: application/pdf"
);

header(
    "Content-Disposition: inline; filename=\"" .
    basename(
        $result["original_filename"]
    ) .
    "\""
);

header(
    "Content-Length: " .
    filesize($file)
);


readfile($file);

exit();

?>