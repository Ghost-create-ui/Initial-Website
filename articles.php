<?php

// ===============================
// DATABASE CONNECTION
// ===============================

$host = "localhost";
$user = "root";
$password = "";
$database = "chiredzi_institute";

$conn = new mysqli($host, $user, $password, $database);

if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}

// ===============================
// GET CURRENT ARTICLES
// ===============================

$sql = "SELECT *
        FROM articles
        WHERE NOW() >= start_date
        AND NOW() <= end_date
        ORDER BY created_at DESC";

$result = $conn->query($sql);

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>Published Articles</title>

<style>

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f1f3f6;
}

.header {
    background: #003366;
    color: white;
    text-align: center;
    padding: 30px;
}

.header h1 {
    margin: 0;
}

.article-container {
    width: 92%;
    max-width: 1100px;
    margin: 30px auto;
}

.article {
    background: white;
    margin-bottom: 35px;
    padding: 30px;
    border-radius: 10px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
}

.article h2 {
    color: #003366;
    margin-top: 0;
}

.date {
    color: #666;
    font-size: 14px;
    margin-bottom: 20px;
}

.content {
    line-height: 1.8;
    white-space: pre-wrap;
    font-size: 16px;
}

/* ===============================
   PICTURES
   =============================== */

.picture-gallery {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 15px;
    margin-top: 25px;
}

.picture-gallery img {
    width: 100%;
    height: 220px;
    object-fit: cover;
    border-radius: 8px;
    cursor: pointer;
    transition: 0.3s;
}

.picture-gallery img:hover {
    transform: scale(1.03);
}

/* ===============================
   PDF SECTION
   =============================== */

.pdf-section {
    margin-top: 30px;
}

.pdf-section h3 {
    color: #003366;
}

.pdf-item {
    background: #f4f6f8;
    padding: 15px;
    margin: 10px 0;
    border-radius: 7px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
}

.pdf-name {
    font-weight: bold;
}

.pdf-buttons a {
    text-decoration: none;
    padding: 9px 15px;
    border-radius: 5px;
    margin-left: 5px;
    color: white;
}

.view {
    background: #0066cc;
}

.download {
    background: #198754;
}

.no-articles {
    background: white;
    text-align: center;
    padding: 50px;
    border-radius: 10px;
    color: #666;
}

@media(max-width: 650px) {

    .article {
        padding: 20px;
    }

    .pdf-item {
        flex-direction: column;
        align-items: flex-start;
    }

    .pdf-buttons a {
        display: inline-block;
        margin-top: 5px;
    }

}

</style>

</head>

<body>

<div class="header">

    <h1>PUBLISHED ARTICLES</h1>

    <p>News, Announcements and Information</p>

</div>

<div class="article-container">

<?php

if ($result->num_rows > 0) {

    while ($article = $result->fetch_assoc()) {

?>

<div class="article">

    <h2>
        <?php echo htmlspecialchars($article["title"]); ?>
    </h2>

    <div class="date">

        Published from:
        <strong>
            <?php echo date(
                "d M Y H:i",
                strtotime($article["start_date"])
            ); ?>
        </strong>

        to

        <strong>
            <?php echo date(
                "d M Y H:i",
                strtotime($article["end_date"])
            ); ?>
        </strong>

    </div>

    <div class="content">

        <?php
        echo htmlspecialchars($article["content"]);
        ?>

    </div>


    <!-- ===============================
         PICTURES
         =============================== -->

    <?php

    if (!empty($article["pictures"])) {

        $pictures = json_decode(
            $article["pictures"],
            true
        );

        if (!empty($pictures)) {

    ?>

    <div class="picture-gallery">

        <?php

        foreach ($pictures as $picture) {

        ?>

        <a
            href="uploads/pictures/<?php echo htmlspecialchars($picture); ?>"
            target="_blank"
        >

            <img
                src="uploads/pictures/<?php echo htmlspecialchars($picture); ?>"
                alt="Article picture"
            >

        </a>

        <?php

        }

        ?>

    </div>

    <?php

        }

    }

    ?>


    <!-- ===============================
         PDF FILES
         =============================== -->

    <div class="pdf-section">

        <h3>Attached Documents</h3>

        <?php

        $pdfs = [
            $article["pdf1"],
            $article["pdf2"],
            $article["pdf3"]
        ];

        $pdfNumber = 1;

        foreach ($pdfs as $pdf) {

            if (!empty($pdf)) {

        ?>

        <div class="pdf-item">

            <div class="pdf-name">

                📄 PDF Document <?php echo $pdfNumber; ?>

            </div>

            <div class="pdf-buttons">

                <!-- VIEW PDF -->

                <a
                    class="view"
                    href="uploads/pdfs/<?php echo htmlspecialchars($pdf); ?>"
                    target="_blank"
                >
                    View
                </a>

                <!-- DOWNLOAD PDF -->

                <a
                    class="download"
                    href="uploads/pdfs/<?php echo htmlspecialchars($pdf); ?>"
                    download
                >
                    Download
                </a>

            </div>

        </div>

        <?php

                $pdfNumber++;

            }

        }

        ?>

    </div>

</div>

<?php

    }

} else {

?>

<div class="no-articles">

    <h2>No Published Articles</h2>

    <p>
        There are currently no articles available for viewing.
    </p>

</div>

<?php

}

$conn->close();

?>

</div>

</body>

</html>