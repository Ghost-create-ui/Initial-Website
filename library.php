<?php

$host = "localhost";
$user = "root";
$password = "";
$database = "chiredzi_institute";

$conn = new mysqli(
    $host,
    $user,
    $password,
    $database
);

if ($conn->connect_error) {
    die("Database connection failed.");
}


$sql = "
    SELECT *
    FROM library_documents
    ORDER BY uploaded_at DESC
";

$result = $conn->query($sql);

?>

<!DOCTYPE html>

<html lang="en">

<head>

<meta charset="UTF-8">

<meta
    name="viewport"
    content="width=device-width, initial-scale=1.0"
>

<title>Library - Chiredzi Institute of Technology</title>


<style>

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f2f4f7;
}


.header {
    background: #003366;
    color: white;
    text-align: center;
    padding: 30px;
}


.container {
    width: 90%;
    max-width: 1100px;
    margin: 30px auto;
}


.document-card {
    background: white;
    padding: 25px;
    margin-bottom: 20px;
    border-radius: 10px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.1);
}


.document-title {
    color: #003366;
    font-size: 22px;
    font-weight: bold;
}


.description {
    color: #555;
    margin: 10px 0 15px;
}


.document-info {
    font-size: 14px;
    color: #777;
    margin-bottom: 15px;
}


.btn {
    display: inline-block;
    padding: 10px 18px;
    border-radius: 5px;
    text-decoration: none;
    color: white;
    margin-right: 8px;
}


.view {
    background: #0069d9;
}


.download {
    background: #198754;
}


.view:hover {
    background: #0056b3;
}


.download:hover {
    background: #157347;
}


.no-documents {
    background: white;
    padding: 30px;
    text-align: center;
    border-radius: 10px;
}


</style>

</head>


<body>


<div class="header">

    <h1>CHIREDZI INSTITUTE OF TECHNOLOGY</h1>

    <h2>LIBRARY</h2>

    <p>Academic Documents and Resources</p>

</div>


<div class="container">


<?php if ($result && $result->num_rows > 0): ?>


    <?php while ($document = $result->fetch_assoc()): ?>


        <div class="document-card">


            <div class="document-title">

                📄
                <?= htmlspecialchars(
                    $document["title"]
                ) ?>

            </div>


            <?php if (
                !empty($document["description"])
            ): ?>

                <div class="description">

                    <?= nl2br(
                        htmlspecialchars(
                            $document["description"]
                        )
                    ) ?>

                </div>

            <?php endif; ?>


            <div class="document-info">

                File:
                <?= htmlspecialchars(
                    $document["original_name"]
                ) ?>

                <br>

                Type:
                <?= strtoupper(
                    htmlspecialchars(
                        $document["file_type"]
                    )
                ) ?>

                <br>

                Uploaded:
                <?= htmlspecialchars(
                    $document["uploaded_at"]
                ) ?>

            </div>


            <a
                class="btn view"
                href="uploads/library/<?= rawurlencode($document["file_name"]) ?>"
                target="_blank"
            >

                👁 VIEW

            </a>


            <a
                class="btn download"
                href="uploads/library/<?= rawurlencode($document["file_name"]) ?>"
                download="<?= htmlspecialchars($document["original_name"]) ?>"
            >

                ⬇ DOWNLOAD

            </a>


        </div>


    <?php endwhile; ?>


<?php else: ?>


    <div class="no-documents">

        <h2>Library Currently Empty</h2>

        <p>
            No documents have been uploaded yet.
        </p>

    </div>


<?php endif; ?>


</div>


</body>

</html>

<?php

$conn->close();

?>