<?php

// ===============================
// DATABASE CONNECTION
// ===============================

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
    die("Database connection failed: " . $conn->connect_error);
}

$message = "";
$messageType = "";


// ======================================================
// CREATE LIBRARY UPLOAD DIRECTORY
// ======================================================

$libraryDirectory = "uploads/library/";

if (!is_dir($libraryDirectory)) {
    mkdir($libraryDirectory, 0777, true);
}


// ======================================================
// ARTICLE PUBLICATION FORM
// ======================================================

if (
    $_SERVER["REQUEST_METHOD"] == "POST"
    && isset($_POST["publish_article"])
) {

    $title = trim($_POST["title"]);
    $content = trim($_POST["content"]);
    $start_date = $_POST["start_date"];
    $end_date = $_POST["end_date"];


    // Validate basic information

    if (
        empty($title) ||
        empty($content) ||
        empty($start_date) ||
        empty($end_date)
    ) {

        $message = "Please complete all required fields.";
        $messageType = "error";

    } elseif (
        strtotime($end_date) <= strtotime($start_date)
    ) {

        $message = "The end date must be later than the start date.";
        $messageType = "error";

    } else {


        // ===============================
        // CREATE UPLOAD DIRECTORIES
        // ===============================

        $pdfDirectory = "uploads/pdfs/";
        $pictureDirectory = "uploads/pictures/";


        if (!is_dir($pdfDirectory)) {
            mkdir($pdfDirectory, 0777, true);
        }


        if (!is_dir($pictureDirectory)) {
            mkdir($pictureDirectory, 0777, true);
        }


        // ===============================
        // PDF VARIABLES
        // ===============================

        $pdf1 = NULL;
        $pdf2 = NULL;
        $pdf3 = NULL;

        $pdfFiles = [];


        if (isset($_FILES["pdfs"])) {

            foreach (
                $_FILES["pdfs"]["name"]
                as $key => $name
            ) {

                if (
                    $_FILES["pdfs"]["error"][$key]
                    == UPLOAD_ERR_NO_FILE
                ) {
                    continue;
                }


                if (
                    $_FILES["pdfs"]["error"][$key]
                    != UPLOAD_ERR_OK
                ) {

                    $message =
                        "There was an error uploading one of the PDFs.";

                    $messageType = "error";

                    break;
                }


                // Maximum PDF size = 10MB

                if (
                    $_FILES["pdfs"]["size"][$key]
                    > 10 * 1024 * 1024
                ) {

                    $message =
                        "Each PDF must be 10MB or smaller.";

                    $messageType = "error";

                    break;
                }


                $extension = strtolower(
                    pathinfo(
                        $_FILES["pdfs"]["name"][$key],
                        PATHINFO_EXTENSION
                    )
                );


                if ($extension != "pdf") {

                    $message =
                        "Only PDF files are allowed.";

                    $messageType = "error";

                    break;
                }


                // Generate safe unique filename

                $newName =
                    uniqid("pdf_", true) . ".pdf";


                $destination =
                    $pdfDirectory . $newName;


                if (
                    move_uploaded_file(
                        $_FILES["pdfs"]["tmp_name"][$key],
                        $destination
                    )
                ) {

                    $pdfFiles[] = $newName;
                }
            }
        }


        // ===============================
        // SAVE UP TO 3 PDFs
        // ===============================

        if ($messageType != "error") {

            if (isset($pdfFiles[0])) {
                $pdf1 = $pdfFiles[0];
            }

            if (isset($pdfFiles[1])) {
                $pdf2 = $pdfFiles[1];
            }

            if (isset($pdfFiles[2])) {
                $pdf3 = $pdfFiles[2];
            }


            if (count($pdfFiles) > 3) {

                $message =
                    "You can upload a maximum of 3 PDFs.";

                $messageType = "error";

            } else {


                // ===============================
                // UPLOAD PICTURES
                // ===============================

                $pictureFiles = [];


                if (isset($_FILES["pictures"])) {

                    foreach (
                        $_FILES["pictures"]["name"]
                        as $key => $name
                    ) {

                        if (
                            $_FILES["pictures"]["error"][$key]
                            == UPLOAD_ERR_NO_FILE
                        ) {
                            continue;
                        }


                        if (
                            $_FILES["pictures"]["error"][$key]
                            != UPLOAD_ERR_OK
                        ) {
                            continue;
                        }


                        // Maximum image size = 5MB

                        if (
                            $_FILES["pictures"]["size"][$key]
                            > 5 * 1024 * 1024
                        ) {
                            continue;
                        }


                        $extension = strtolower(
                            pathinfo(
                                $_FILES["pictures"]["name"][$key],
                                PATHINFO_EXTENSION
                            )
                        );


                        $allowedImages = [
                            "jpg",
                            "jpeg",
                            "png",
                            "gif",
                            "webp"
                        ];


                        if (
                            !in_array(
                                $extension,
                                $allowedImages
                            )
                        ) {
                            continue;
                        }


                        $newName =
                            uniqid("image_", true)
                            . "."
                            . $extension;


                        $destination =
                            $pictureDirectory . $newName;


                        if (
                            move_uploaded_file(
                                $_FILES["pictures"]["tmp_name"][$key],
                                $destination
                            )
                        ) {

                            $pictureFiles[] = $newName;
                        }
                    }
                }


                // Store picture names as JSON

                $picturesJSON =
                    json_encode($pictureFiles);


                // ===============================
                // INSERT ARTICLE
                // ===============================

                $stmt = $conn->prepare(
                    "INSERT INTO articles
                    (
                        title,
                        content,
                        start_date,
                        end_date,
                        pdf1,
                        pdf2,
                        pdf3,
                        pictures
                    )
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
                );


                $stmt->bind_param(
                    "ssssssss",
                    $title,
                    $content,
                    $start_date,
                    $end_date,
                    $pdf1,
                    $pdf2,
                    $pdf3,
                    $picturesJSON
                );


                if ($stmt->execute()) {

                    $message =
                        "Article published successfully.";

                    $messageType = "success";

                } else {

                    $message =
                        "Error publishing article.";

                    $messageType = "error";
                }


                $stmt->close();
            }
        }
    }
}


// ======================================================
// LIBRARY DOCUMENT UPLOAD
// ======================================================

if (
    $_SERVER["REQUEST_METHOD"] == "POST"
    && isset($_POST["upload_library_document"])
) {

    $documentTitle =
        trim($_POST["document_title"] ?? "");

    $documentDescription =
        trim($_POST["document_description"] ?? "");


    if (
        empty($documentTitle)
        || !isset($_FILES["library_document"])
    ) {

        $message =
            "Please enter the document title and select a document.";

        $messageType = "error";

    } else {


        $file = $_FILES["library_document"];


        if ($file["error"] !== UPLOAD_ERR_OK) {

            $message =
                "There was an error uploading the document.";

            $messageType = "error";

        } else {


            // ===============================
            // MAXIMUM FILE SIZE = 20MB
            // ===============================

            if ($file["size"] > 20 * 1024 * 1024) {

                $message =
                    "The document must not exceed 20MB.";

                $messageType = "error";

            } else {


                // ===============================
                // ALLOWED DOCUMENT TYPES
                // ===============================

                $allowedExtensions = [
                    "pdf",
                    "doc",
                    "docx",
                    "ppt",
                    "pptx",
                    "xls",
                    "xlsx"
                ];


                $extension = strtolower(
                    pathinfo(
                        $file["name"],
                        PATHINFO_EXTENSION
                    )
                );


                if (
                    !in_array(
                        $extension,
                        $allowedExtensions
                    )
                ) {

                    $message =
                        "Invalid document type. "
                        . "Allowed: PDF, DOC, DOCX, PPT, PPTX, XLS and XLSX.";

                    $messageType = "error";

                } else {


                    // ===============================
                    // GENERATE UNIQUE FILE NAME
                    // ===============================

                    $newFileName =
                        uniqid("library_", true)
                        . "."
                        . $extension;


                    $destination =
                        $libraryDirectory
                        . $newFileName;


                    // ===============================
                    // MOVE FILE
                    // ===============================

                    if (
                        move_uploaded_file(
                            $file["tmp_name"],
                            $destination
                        )
                    ) {


                        // ===============================
                        // SAVE DOCUMENT INFORMATION
                        // ===============================

                        $stmt = $conn->prepare(
                            "INSERT INTO library_documents
                            (
                                title,
                                description,
                                file_name,
                                original_name,
                                file_type,
                                file_size
                            )
                            VALUES (?, ?, ?, ?, ?, ?)"
                        );


                        $stmt->bind_param(
                            "sssssi",
                            $documentTitle,
                            $documentDescription,
                            $newFileName,
                            $file["name"],
                            $extension,
                            $file["size"]
                        );


                        if ($stmt->execute()) {

                            $message =
                                "Document uploaded successfully "
                                . "and added to the library.";

                            $messageType = "success";

                        } else {


                            // Delete uploaded file if database failed

                            if (file_exists($destination)) {
                                unlink($destination);
                            }


                            $message =
                                "The document could not be saved.";

                            $messageType = "error";
                        }


                        $stmt->close();

                    } else {

                        $message =
                            "Unable to save the uploaded document.";

                        $messageType = "error";
                    }
                }
            }
        }
    }
}


$conn->close();

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta
    name="viewport"
    content="width=device-width, initial-scale=1.0"
>

<title>Publish Article & Library</title>


<style>

* {
    box-sizing: border-box;
}


body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f2f4f7;
}


.header {
    background: #003366;
    color: white;
    padding: 25px;
    text-align: center;
}


.container {
    width: 90%;
    max-width: 1000px;
    margin: 30px auto;
}


.card {
    background: white;
    padding: 30px;
    border-radius: 10px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    margin-bottom: 30px;
}


.card h2 {
    color: #003366;
    margin-top: 0;
}


label {
    display: block;
    font-weight: bold;
    margin-top: 20px;
    margin-bottom: 7px;
}


input,
textarea {
    width: 100%;
    padding: 12px;
    border: 1px solid #ccc;
    border-radius: 6px;
    font-size: 15px;
}


textarea {
    min-height: 200px;
    resize: vertical;
}


input[type="file"] {
    background: #f8f8f8;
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


button:hover {
    background: #0055a5;
}


.library-button {
    background: #198754;
}


.library-button:hover {
    background: #157347;
}


.success {
    background: #d4edda;
    color: #155724;
    padding: 15px;
    border-radius: 6px;
    margin-bottom: 20px;
}


.error {
    background: #f8d7da;
    color: #721c24;
    padding: 15px;
    border-radius: 6px;
    margin-bottom: 20px;
}


.info {
    background: #e8f1ff;
    padding: 15px;
    border-radius: 6px;
    margin-top: 10px;
    color: #003366;
}


.library-card {
    border-left: 6px solid #198754;
}


.icon {
    font-size: 35px;
    margin-bottom: 10px;
}


</style>

</head>


<body>


<div class="header">

    <h1>CHIREDZI INSTITUTE OF TECHNOLOGY</h1>

    <p>ADMINISTRATION</p>

</div>


<div class="container">


<?php if (!empty($message)): ?>

    <div class="<?php echo $messageType; ?>">

        <?php
        echo htmlspecialchars($message);
        ?>

    </div>

<?php endif; ?>


<!-- =====================================================
     ARTICLE PUBLICATION CARD
====================================================== -->

<div class="card">

    <h2>📝 Write and Publish Article</h2>


    <form
        method="POST"
        enctype="multipart/form-data"
    >

        <input
            type="hidden"
            name="publish_article"
            value="1"
        >


        <label>Article Title *</label>

        <input
            type="text"
            name="title"
            placeholder="Enter article title"
            required
        >


        <label>Article Content *</label>

        <textarea
            name="content"
            placeholder="Write your article here..."
            required
        ></textarea>


        <label>
            Publication Start Date and Time *
        </label>

        <input
            type="datetime-local"
            name="start_date"
            required
        >


        <label>
            Publication End Date and Time *
        </label>

        <input
            type="datetime-local"
            name="end_date"
            required
        >


        <div class="info">

            The article will automatically appear on
            the public page when the current date/time
            is between the start and end dates.

        </div>


        <label>Upload PDFs</label>

        <input
            type="file"
            name="pdfs[]"
            accept="application/pdf"
            multiple
        >


        <div class="info">

            Maximum:
            <strong>3 PDF files</strong>.
            Maximum size:
            <strong>10MB per PDF</strong>.

        </div>


        <label>Upload Pictures</label>

        <input
            type="file"
            name="pictures[]"
            accept="image/*"
            multiple
        >


        <div class="info">

            Supported pictures:
            JPG, JPEG, PNG, GIF and WEBP.
            Maximum size:
            5MB per picture.

        </div>


        <button type="submit">

            PUBLISH ARTICLE

        </button>

    </form>

</div>



<!-- =====================================================
     LIBRARY DOCUMENT UPLOAD CARD
====================================================== -->

<div class="card library-card">

    <div class="icon">📚</div>

    <h2>Library Document Upload</h2>

    <p>
        Upload documents that will be available
        to students and visitors through the
        Library page.
    </p>


    <form
        method="POST"
        enctype="multipart/form-data"
    >


        <input
            type="hidden"
            name="upload_library_document"
            value="1"
        >


        <label>
            Document Title *
        </label>

        <input
            type="text"
            name="document_title"
            placeholder="e.g. Student Handbook 2026"
            required
        >


        <label>
            Document Description
        </label>

        <textarea
            name="document_description"
            placeholder="Enter a short description of the document..."
            style="min-height:120px;"
        ></textarea>


        <label>
            Select Document *
        </label>

        <input
            type="file"
            name="library_document"
            accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx"
            required
        >


        <div class="info">

            <strong>Allowed documents:</strong>

            PDF, DOC, DOCX, PPT, PPTX, XLS and XLSX.

            <br><br>

            <strong>Maximum file size:</strong>
            20MB.

            <br><br>

            Uploaded documents will appear on
            the Library page where users can view
            or download them.

        </div>


        <button
            type="submit"
            class="library-button"
        >

            📤 UPLOAD TO LIBRARY

        </button>


    </form>

</div>


</div>

</body>

</html>