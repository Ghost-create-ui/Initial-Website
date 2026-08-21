
<?php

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

    die("No Connection");

}


$id =
    filter_input(
        INPUT_GET,
        "id",
        FILTER_VALIDATE_INT
    );


if (!$id) {

    die("Invalid application ID.");

}


$stmt =
    $pdo->prepare("
        SELECT *
        FROM applications
        WHERE id = ?
    ");

$stmt->execute([$id]);

$app =
    $stmt->fetch(PDO::FETCH_ASSOC);


if (!$app) {

    die("Application not found.");

}


$resultStmt =
    $pdo->prepare("
        SELECT *
        FROM application_results
        WHERE application_id = ?
    ");

$resultStmt->execute([$id]);

$results =
    $resultStmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>

<html>

<head>

<title>Review Application</title>

<style>

body {
    font-family: Arial;
    background: #f2f5f9;
    padding: 20px;
}

.container {
    max-width: 1100px;
    margin: auto;
    background: white;
    padding: 25px;
}

.info {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 15px;
}

.box {
    padding: 12px;
    background: #f5f5f5;
    border: 1px solid #ddd;
}

table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 20px;
}

th,
td {
    border: 1px solid #aaa;
    padding: 10px;
}

th {
    background: #003366;
    color: white;
}

a {
    text-decoration: none;
    padding: 10px;
    display: inline-block;
}

.approve {
    background: green;
    color: white;
}

.reject {
    background: red;
    color: white;
}

.document {
    background: #0069d9;
    color: white;
}

</style>

</head>

<body>

<div class="container">

<h1>Application Review</h1>

<h2>Personal Details</h2>

<div class="info">

<div class="box">
<strong>Name(s):</strong>
<?= htmlspecialchars($app["names"]) ?>
</div>

<div class="box">
<strong>Surname:</strong>
<?= htmlspecialchars($app["surname"]) ?>
</div>

<div class="box">
<strong>Sex:</strong>
<?= htmlspecialchars($app["sex"]) ?>
</div>

<div class="box">
<strong>Contact:</strong>
<?= htmlspecialchars($app["contact"]) ?>
</div>

<div class="box">
<strong>Nationality:</strong>
<?= htmlspecialchars($app["nationality"]) ?>
</div>

<div class="box">
<strong>Citizenship:</strong>
<?= htmlspecialchars($app["citizenship"]) ?>
</div>

<div class="box">
<strong>Status:</strong>
<?= htmlspecialchars($app["status"]) ?>
</div>

<div class="box">
<strong>Application Date:</strong>
<?= htmlspecialchars($app["application_date"]) ?>
</div>

</div>


<h3>Address</h3>

<div class="box">

<?= nl2br(
    htmlspecialchars(
        $app["address"]
    )
) ?>

</div>


<h2>Documents</h2>

<a class="document"
   href="<?= htmlspecialchars($app["national_id"]) ?>"
   target="_blank">

View National ID

</a>


<a class="document"
   href="<?= htmlspecialchars($app["birth_certificate"]) ?>"
   target="_blank">

View Birth Certificate

</a>


<a class="document"
   href="<?= htmlspecialchars($app["results_pdf"]) ?>"
   target="_blank">

View Results PDF

</a>


<h2>Academic Results</h2>

<table>

<tr>

<th>Year</th>
<th>Subject</th>
<th>Level</th>
<th>Board</th>
<th>Grade</th>

</tr>

<?php foreach ($results as $result): ?>

<tr>

<td>
<?= htmlspecialchars($result["year"]) ?>
</td>

<td>
<?= htmlspecialchars($result["subject"]) ?>
</td>

<td>
<?= htmlspecialchars($result["level"]) ?>
</td>

<td>
<?= htmlspecialchars($result["board"]) ?>
</td>

<td>
<?= htmlspecialchars($result["grade"]) ?>
</td>

</tr>

<?php endforeach; ?>

</table>


<?php if ($app["status"] === "Pending"): ?>

<br><br>

<a class="approve"
   href="approve.php?id=<?= $app["id"] ?>"
   onclick="
   return confirm(
      'Are you sure you want to approve this application?'
   );
   ">

APPROVE APPLICATION

</a>


<a class="reject"
   href="reject.php?id=<?= $app["id"] ?>"
   onclick="
   return confirm(
      'Are you sure you want to reject this application?'
   );
   ">

REJECT APPLICATION

</a>

<?php endif; ?>


<br><br>

<a href="admin.php">
← Back to Applications
</a>

</div>

</body>

</html>
```
