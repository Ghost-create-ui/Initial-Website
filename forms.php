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
| GET ALL APPROVED APPLICANTS
|--------------------------------------------------------------------------
*/

$stmt = $pdo->query("

    SELECT
        s.id AS student_id,
        s.student_number,
        s.names,
        s.surname,
        s.sex,
        s.contact,
        s.address,
        s.nationality,
        s.citizenship,
        a.id AS application_id,
        a.status,
        al.id AS letter_id,
        al.letter_date

    FROM students s

    INNER JOIN applications a
        ON s.application_id = a.id

    LEFT JOIN acceptance_letters al
        ON al.application_id = a.id

    WHERE a.status = 'Approved'

    ORDER BY s.id DESC

");

$acceptedApplicants =
    $stmt->fetchAll(PDO::FETCH_ASSOC);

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
    Accepted Applicants
</title>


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

    text-align: center;

    padding: 25px;

}

.container {

    width: 95%;

    max-width: 1300px;

    margin: 30px auto;

}

.card {

    background: white;

    padding: 25px;

    border-radius: 10px;

    box-shadow:
        0 4px 15px
        rgba(0,0,0,0.1);

}

.table-container {

    overflow-x: auto;

}

table {

    width: 100%;

    border-collapse: collapse;

    margin-top: 20px;

}

th,
td {

    border: 1px solid #ccc;

    padding: 12px;

    text-align: left;

}

th {

    background: #003366;

    color: white;

}

tr:nth-child(even) {

    background: #f7f9fb;

}

.button {

    display: inline-block;

    padding: 8px 12px;

    color: white;

    text-decoration: none;

    border-radius: 4px;

    font-size: 13px;

}

.letter {

    background: #198754;

}

.form {

    background: #0066cc;

}

.print {

    background: #6f42c1;

}

.empty {

    text-align: center;

    padding: 40px;

    color: #666;

}

.total {

    background: #e7f1ff;

    color: #003366;

    padding: 15px;

    border-radius: 5px;

    font-weight: bold;

}

</style>

</head>


<body>


<div class="header">

    <h1>
        CHIREDZI INSTITUTE OF TECHNOLOGY
    </h1>

    <p>
        Accepted Applicants
    </p>

</div>


<div class="container">

    <div class="card">


        <h2>
            List of Accepted Applicants
        </h2>


        <div class="total">

            Total Accepted Applicants:

            <?php
            echo count($acceptedApplicants);
            ?>

        </div>


        <?php if (count($acceptedApplicants) > 0): ?>


        <div class="table-container">

            <table>

                <thead>

                    <tr>

                        <th>
                            #
                        </th>

                        <th>
                            Student Number
                        </th>

                        <th>
                            Name(s)
                        </th>

                        <th>
                            Surname
                        </th>

                        <th>
                            Sex
                        </th>

                        <th>
                            Contact
                        </th>

                        <th>
                            Application ID
                        </th>

                        <th>
                            Letter
                        </th>

                        <th>
                            Form
                        </th>

                    </tr>

                </thead>


                <tbody>


                <?php

                $number = 1;

                foreach (
                    $acceptedApplicants
                    as $applicant
                ):

                ?>


                <tr>

                    <td>
                        <?php
                        echo $number++;
                        ?>
                    </td>


                    <td>

                        <strong>

                        <?php
                        echo htmlspecialchars(
                            $applicant[
                                "student_number"
                            ]
                        );
                        ?>

                        </strong>

                    </td>


                    <td>

                        <?php
                        echo htmlspecialchars(
                            $applicant["names"]
                        );
                        ?>

                    </td>


                    <td>

                        <?php
                        echo htmlspecialchars(
                            $applicant["surname"]
                        );
                        ?>

                    </td>


                    <td>

                        <?php
                        echo htmlspecialchars(
                            $applicant["sex"]
                        );
                        ?>

                    </td>


                    <td>

                        <?php
                        echo htmlspecialchars(
                            $applicant["contact"]
                        );
                        ?>

                    </td>


                    <td>

                        <?php
                        echo htmlspecialchars(
                            $applicant[
                                "application_id"
                            ]
                        );
                        ?>

                    </td>


                    <td>

                        <?php

                        if (
                            !empty(
                                $applicant["letter_id"]
                            )
                        ):

                        ?>

                        <a
                            class="button letter"
                            href="acceptance_letter.php?id=<?php
                                echo $applicant[
                                    "application_id"
                                ];
                            ?>"
                        >
                            View Letter
                        </a>

                        <?php else: ?>

                            Not Generated

                        <?php endif; ?>

                    </td>


                    <td>

                        <a
                            class="button form"
                            href="application_form.php?id=<?php
                                echo $applicant[
                                    "application_id"
                                ];
                            ?>"
                        >
                            View Form
                        </a>

                    </td>

                </tr>


                <?php endforeach; ?>


                </tbody>

            </table>

        </div>


        <?php else: ?>


            <div class="empty">

                <h3>
                    No Accepted Applicants
                </h3>

                <p>
                    There are currently no approved
                    applicants.
                </p>

            </div>


        <?php endif; ?>


    </div>

</div>


</body>

</html>