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

    die("Database connection failed.");

}


/*
|--------------------------------------------------------------------------
| GET APPLICATIONS
|--------------------------------------------------------------------------
*/

$stmt = $pdo->query("
    SELECT *
    FROM applications
    ORDER BY application_date DESC
");

$applications = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>Admin - Applications</title>

<style>

body {
    font-family: Arial, sans-serif;
    background: #f2f5f9;
    margin: 0;
}

button {
    margin-top: 25px;
    background: #003366;
    color: white;
    border: none;
    padding: 14px 30px;
    border-radius: 6px;
    font-size: 16px;
    cursor: pointer;
}

.header {
    background: #003366;
    color: white;
    padding: 25px;
    text-align: center;
}

a {
    color: white;
}

.publish {
    font-weight: bold;
    color: #ffffff;
    font-size: 20px;
}

.container {
    width: 95%;
    margin: 30px auto;
    background: white;
    padding: 25px;
    border-radius: 10px;
    box-sizing: border-box;
}

table {
    width: 100%;
    border-collapse: collapse;
}

th,
td {
    border: 1px solid #ccc;
    padding: 10px;
    text-align: center;
}

th {
    background: #003366;
    color: white;
}

.status {
    font-weight: bold;
}

.pending {
    color: #d97706;
}

.approved {
    color: green;
}

.rejected {
    color: red;
}

.btn {
    display: inline-block;
    padding: 8px 12px;
    text-decoration: none;
    border-radius: 4px;
    color: white;
    margin: 2px;
}

.view {
    background: #0069d9;
}

.approve {
    background: #198754;
}

.reject {
    background: #dc3545;
}

</style>

</head>

<body>


<div class="header">

<h1>CHIREDZI INSTITUTE OF TECHNOLOGY</h1>

<h2>ADMINISTRATION</h2>

</div>


<br><br>


<button>
    <div class="publish">
        <a href="accounts.php">ACCOUNTS SECTION</a>
    </div>
</button>

<button>
    <div class="publish">
        <a href="upload_results.php">UPLOAD RESULTS</a>
    </div>
</button>

<button>
    <div class="publish">
        <a href="publish_article.php">PUBLISH ARTICLE</a>
    </div>
</button>


<br><br>


<div class="container">

<h2>Student Applications</h2>

<table>

<thead>

<tr>

<th>ID</th>
<th>Name</th>
<th>Surname</th>
<th>Sex</th>
<th>Contact</th>
<th>Nationality</th>
<th>Status</th>
<th>Application Date</th>
<th>Action</th>

</tr>

</thead>


<tbody>

<?php foreach ($applications as $app): ?>

<?php

$status = trim($app["status"] ?? "Pending");

$statusClass = "";

if (strcasecmp($status, "Pending") === 0) {

    $statusClass = "pending";

} elseif (strcasecmp($status, "Approved") === 0) {

    $statusClass = "approved";

} elseif (strcasecmp($status, "Rejected") === 0) {

    $statusClass = "rejected";

}

?>

<tr>

<td>
<?= htmlspecialchars($app["id"]) ?>
</td>

<td>
<?= htmlspecialchars($app["names"]) ?>
</td>

<td>
<?= htmlspecialchars($app["surname"]) ?>
</td>

<td>
<?= htmlspecialchars($app["sex"]) ?>
</td>

<td>
<?= htmlspecialchars($app["contact"]) ?>
</td>

<td>
<?= htmlspecialchars($app["nationality"]) ?>
</td>


<td class="status <?= $statusClass ?>">

<?= htmlspecialchars($status) ?>

</td>


<td>
<?= htmlspecialchars($app["application_date"]) ?>
</td>


<td>

<a
    class="btn view"
    href="view_application.php?id=<?= urlencode($app["id"]) ?>"
>
    Review
</a>


<?php if (strcasecmp($status, "Pending") === 0): ?>

<br><br>

<a
    class="btn approve"
    href="approve.php?id=<?= urlencode($app["id"]) ?>"
    onclick="return confirm('Approve this application?');"
>
    Approve
</a>


<a
    class="btn reject"
    href="reject.php?id=<?= urlencode($app["id"]) ?>"
    onclick="return confirm('Reject this application?');"
>
    Reject
</a>

<?php endif; ?>


</td>

</tr>

<?php endforeach; ?>

</tbody>

</table>

</div>

</body>

</html>