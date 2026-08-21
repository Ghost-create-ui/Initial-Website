<?php

session_start();

/*
|--------------------------------------------------------------------------
| DATABASE CONNECTION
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
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );

} catch (PDOException $e) {

    die("Database connection failed.");

}


/*
|--------------------------------------------------------------------------
| INSTITUTION
|--------------------------------------------------------------------------
*/

$institutionName =
    "CHIREDZI INSTITUTE OF TECHNOLOGY";


/*
|--------------------------------------------------------------------------
| BILLING LEVEL AMOUNTS
|--------------------------------------------------------------------------
*/

$levelFees = [

    "NFC" => 300,

    "NC" => 340,

    "ND" => 0,

    "ATTACHMENT" => 0,

    "HND" => 0

];


/*
|--------------------------------------------------------------------------
| MESSAGE VARIABLES
|--------------------------------------------------------------------------
*/

$message = "";

$messageType = "";


/*
|--------------------------------------------------------------------------
| HELPER FUNCTION
|--------------------------------------------------------------------------
*/

function clean($value)
{
    return htmlspecialchars(
        trim($value ?? ""),
        ENT_QUOTES,
        "UTF-8"
    );
}


/*
|--------------------------------------------------------------------------
| PROCESS FORMS
|--------------------------------------------------------------------------
*/

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $action =
        $_POST["action"] ?? "";


    /*
    |--------------------------------------------------------------------------
    | 1. LEVEL BILLING
    |--------------------------------------------------------------------------
    */

    if ($action === "level_bill") {

        $level =
            trim($_POST["bill_level"] ?? "");


        if ($level === "") {

            $message =
                "Please select a level.";

            $messageType = "error";

        } else {

            $amount =
                $levelFees[$level] ?? null;


            if ($amount === null) {

                $message =
                    "Invalid level selected.";

                $messageType = "error";

            } elseif ($amount <= 0) {

                $message =
                    "The selected level has a billing amount of $0.00.";

                $messageType = "error";

            } else {

                try {

                    $pdo->beginTransaction();


                    /*
                    | Generate unique billing group
                    */

                    $billingGroupID =
                        "LEVEL-" .
                        $level .
                        "-" .
                        date("YmdHis") .
                        "-" .
                        bin2hex(random_bytes(4));


                    /*
                    | Get students
                    */

                    $stmt =
                        $pdo->prepare("
                            SELECT
                                student_number,
                                names,
                                surname,
                                Level,
                                course

                            FROM students

                            WHERE Level = ?
                        ");

                    $stmt->execute([
                        $level
                    ]);


                    $students =
                        $stmt->fetchAll();


                    if (!$students) {

                        throw new Exception(
                            "No students were found in the selected level."
                        );

                    }


                    /*
                    | Insert bills
                    */

                    $insertBill =
                        $pdo->prepare("
                            INSERT INTO account_bills
                            (
                                student_number,
                                bill_type,
                                description,
                                amount,
                                level,
                                course,
                                billing_group_id,
                                billing_date,
                                status
                            )

                            VALUES
                            (
                                ?,
                                'School Fees',
                                ?,
                                ?,
                                ?,
                                ?,
                                ?,
                                NOW(),
                                'Active'
                            )
                        ");


                    /*
                    | Update school fees
                    */

                    $checkFees =
                        $pdo->prepare("
                            SELECT id
                            FROM school_fees
                            WHERE student_number = ?
                            LIMIT 1
                        ");


                    $updateFees =
                        $pdo->prepare("
                            UPDATE school_fees

                            SET
                                total_fees =
                                    total_fees + ?,

                                fees_balance =
                                    fees_balance + ?

                            WHERE student_number = ?
                        ");


                    $createFees =
                        $pdo->prepare("
                            INSERT INTO school_fees
                            (
                                student_number,
                                total_fees,
                                amount_paid,
                                fees_balance,
                                currency,
                                payment_status,
                                academic_year
                            )

                            VALUES
                            (
                                ?,
                                ?,
                                0,
                                ?,
                                'USD',
                                'Pending',
                                ?
                            )
                        ");


                    $count = 0;


                    foreach ($students as $student) {

                        /*
                        | Prevent duplicate active billing
                        */

                        $duplicate =
                            $pdo->prepare("
                                SELECT id

                                FROM account_bills

                                WHERE student_number = ?

                                AND bill_type = 'School Fees'

                                AND billing_group_id = ?

                                AND status = 'Active'

                                LIMIT 1
                            ");

                        $duplicate->execute([
                            $student["student_number"],
                            $billingGroupID
                        ]);


                        if ($duplicate->fetch()) {

                            continue;

                        }


                        /*
                        | Add billing history
                        */

                        $insertBill->execute([

                            $student["student_number"],

                            "School Fees - " .
                            $level,

                            $amount,

                            $level,

                            $student["course"],

                            $billingGroupID

                        ]);


                        /*
                        | Check existing fees account
                        */

                        $checkFees->execute([
                            $student["student_number"]
                        ]);


                        $existingFees =
                            $checkFees->fetch();


                        if ($existingFees) {

                            $updateFees->execute([

                                $amount,

                                $amount,

                                $student["student_number"]

                            ]);

                        } else {

                            $createFees->execute([

                                $student["student_number"],

                                $amount,

                                $amount,

                                date("Y")

                            ]);

                        }


                        $count++;

                    }


                    $pdo->commit();


                    $message =
                        $count .
                        " student(s) billed successfully. " .
                        "Amount: USD " .
                        number_format($amount, 2) .
                        " per student.";

                    $messageType =
                        "success";


                } catch (Exception $e) {

                    if ($pdo->inTransaction()) {

                        $pdo->rollBack();

                    }


                    $message =
                        $e->getMessage();

                    $messageType =
                        "error";

                }

            }

        }

    }


    /*
    |--------------------------------------------------------------------------
    | 2. EXAM FEE BILLING
    |--------------------------------------------------------------------------
    */

    elseif ($action === "exam_bill") {

        $level =
            trim($_POST["exam_level"] ?? "");

        $course =
            trim($_POST["exam_course"] ?? "");

        $amount =
            (float)($_POST["exam_amount"] ?? 0);


        if ($level === "") {

            $message =
                "Please select a level.";

            $messageType =
                "error";

        } elseif ($amount <= 0) {

            $message =
                "Please enter a valid exam fee amount.";

            $messageType =
                "error";

        } else {

            try {

                $pdo->beginTransaction();


                /*
                | Unique billing group
                */

                $billingGroupID =
                    "EXAM-" .
                    $level .
                    "-" .
                    ($course !== "" ? $course : "ALL") .
                    "-" .
                    date("YmdHis") .
                    "-" .
                    bin2hex(random_bytes(4));


                /*
                | Get students
                */

                if ($course !== "") {

                    $studentsStmt =
                        $pdo->prepare("
                            SELECT
                                student_number,
                                names,
                                surname,
                                Level,
                                course

                            FROM students

                            WHERE Level = ?
                            AND course = ?
                        ");

                    $studentsStmt->execute([
                        $level,
                        $course
                    ]);

                } else {

                    $studentsStmt =
                        $pdo->prepare("
                            SELECT
                                student_number,
                                names,
                                surname,
                                Level,
                                course

                            FROM students

                            WHERE Level = ?
                        ");

                    $studentsStmt->execute([
                        $level
                    ]);

                }


                $students =
                    $studentsStmt->fetchAll();


                if (!$students) {

                    throw new Exception(
                        "No students were found for the selected group."
                    );

                }


                /*
                | Statements
                */

                $insertBill =
                    $pdo->prepare("
                        INSERT INTO account_bills
                        (
                            student_number,
                            bill_type,
                            description,
                            amount,
                            level,
                            course,
                            billing_group_id,
                            billing_date,
                            status
                        )

                        VALUES
                        (
                            ?,
                            'Exam Fee',
                            'Examination Fee',
                            ?,
                            ?,
                            ?,
                            ?,
                            NOW(),
                            'Active'
                        )
                    ");


                $checkFees =
                    $pdo->prepare("
                        SELECT id

                        FROM school_fees

                        WHERE student_number = ?

                        LIMIT 1
                    ");


                $updateFees =
                    $pdo->prepare("
                        UPDATE school_fees

                        SET
                            total_fees =
                                total_fees + ?,

                            fees_balance =
                                fees_balance + ?

                        WHERE student_number = ?
                    ");


                $createFees =
                    $pdo->prepare("
                        INSERT INTO school_fees
                        (
                            student_number,
                            total_fees,
                            amount_paid,
                            fees_balance,
                            currency,
                            payment_status,
                            academic_year
                        )

                        VALUES
                        (
                            ?,
                            ?,
                            0,
                            ?,
                            'USD',
                            'Pending',
                            ?
                        )
                    ");


                $count = 0;


                foreach ($students as $student) {

                    $insertBill->execute([

                        $student["student_number"],

                        $amount,

                        $level,

                        $student["course"],

                        $billingGroupID

                    ]);


                    $checkFees->execute([

                        $student["student_number"]

                    ]);


                    $existingFees =
                        $checkFees->fetch();


                    if ($existingFees) {

                        $updateFees->execute([

                            $amount,

                            $amount,

                            $student["student_number"]

                        ]);

                    } else {

                        $createFees->execute([

                            $student["student_number"],

                            $amount,

                            $amount,

                            date("Y")

                        ]);

                    }


                    $count++;

                }


                $pdo->commit();


                $groupDescription =
                    $course === ""
                    ? "all courses"
                    : $course;


                $message =
                    $count .
                    " student(s) billed successfully for Exam Fees. " .
                    "Level: " .
                    $level .
                    ", Course: " .
                    $groupDescription .
                    ", Amount: USD " .
                    number_format($amount, 2);


                $messageType =
                    "success";


            } catch (Exception $e) {

                if ($pdo->inTransaction()) {

                    $pdo->rollBack();

                }


                $message =
                    $e->getMessage();

                $messageType =
                    "error";

            }

        }

    }


    /*
    |--------------------------------------------------------------------------
    | 3. UNDO INDIVIDUAL BILL
    |--------------------------------------------------------------------------
    */

    elseif ($action === "undo_student_bill") {

        $studentNumber =
            trim($_POST["undo_student_number"] ?? "");

        $billingDate =
            trim($_POST["billing_date"] ?? "");


        if (
            $studentNumber === "" ||
            $billingDate === ""
        ) {

            $message =
                "Please enter the Student Number and Billing Date.";

            $messageType =
                "error";

        } else {

            try {

                $pdo->beginTransaction();


                /*
                | Find active bill
                */

                $stmt =
                    $pdo->prepare("
                        SELECT *

                        FROM account_bills

                        WHERE student_number = ?

                        AND DATE(billing_date) = ?

                        AND status = 'Active'

                        ORDER BY id DESC

                        LIMIT 1
                    ");

                $stmt->execute([

                    $studentNumber,

                    $billingDate

                ]);


                $bill =
                    $stmt->fetch();


                if (!$bill) {

                    throw new Exception(
                        "No active bill was found for this student on the selected date."
                    );

                }


                /*
                | Reverse school fees
                */

                $updateFees =
                    $pdo->prepare("
                        UPDATE school_fees

                        SET
                            total_fees =
                                GREATEST(
                                    total_fees - ?,
                                    0
                                ),

                            fees_balance =
                                GREATEST(
                                    fees_balance - ?,
                                    0
                                )

                        WHERE student_number = ?
                    ");


                $updateFees->execute([

                    $bill["amount"],

                    $bill["amount"],

                    $studentNumber

                ]);


                /*
                | Mark bill as reversed
                */

                $reverse =
                    $pdo->prepare("
                        UPDATE account_bills

                        SET
                            status = 'Reversed',
                            reversed_date = NOW()

                        WHERE id = ?
                    ");


                $reverse->execute([
                    $bill["id"]
                ]);


                $pdo->commit();


                $message =
                    "Bill reversed successfully. Amount: USD " .
                    number_format(
                        $bill["amount"],
                        2
                    );

                $messageType =
                    "success";


            } catch (Exception $e) {

                if ($pdo->inTransaction()) {

                    $pdo->rollBack();

                }


                $message =
                    $e->getMessage();

                $messageType =
                    "error";

            }

        }

    }


    /*
    |--------------------------------------------------------------------------
    | 4. UNDO GROUP BILL
    |--------------------------------------------------------------------------
    */

    elseif ($action === "undo_group_bill") {

        $level =
            trim($_POST["undo_level"] ?? "");

        $course =
            trim($_POST["undo_course"] ?? "");

        $billingDate =
            trim($_POST["undo_group_date"] ?? "");


        if (
            $level === "" ||
            $billingDate === ""
        ) {

            $message =
                "Please select a level and billing date.";

            $messageType =
                "error";

        } else {

            try {

                $pdo->beginTransaction();


                /*
                | Build query
                */

                if ($course !== "") {

                    $stmt =
                        $pdo->prepare("
                            SELECT *

                            FROM account_bills

                            WHERE level = ?

                            AND course = ?

                            AND DATE(billing_date) = ?

                            AND status = 'Active'
                        ");

                    $stmt->execute([

                        $level,

                        $course,

                        $billingDate

                    ]);

                } else {

                    $stmt =
                        $pdo->prepare("
                            SELECT *

                            FROM account_bills

                            WHERE level = ?

                            AND DATE(billing_date) = ?

                            AND status = 'Active'
                        ");

                    $stmt->execute([

                        $level,

                        $billingDate

                    ]);

                }


                $bills =
                    $stmt->fetchAll();


                if (!$bills) {

                    throw new Exception(
                        "No active bills were found for the selected group and date."
                    );

                }


                /*
                | Prepare fee reversal
                */

                $updateFees =
                    $pdo->prepare("
                        UPDATE school_fees

                        SET
                            total_fees =
                                GREATEST(
                                    total_fees - ?,
                                    0
                                ),

                            fees_balance =
                                GREATEST(
                                    fees_balance - ?,
                                    0
                                )

                        WHERE student_number = ?
                    ");


                $reverse =
                    $pdo->prepare("
                        UPDATE account_bills

                        SET
                            status = 'Reversed',
                            reversed_date = NOW()

                        WHERE id = ?
                    ");


                $count = 0;


                foreach ($bills as $bill) {

                    $updateFees->execute([

                        $bill["amount"],

                        $bill["amount"],

                        $bill["student_number"]

                    ]);


                    $reverse->execute([

                        $bill["id"]

                    ]);


                    $count++;

                }


                $pdo->commit();


                $message =
                    $count .
                    " billing record(s) successfully reversed.";

                $messageType =
                    "success";


            } catch (Exception $e) {

                if ($pdo->inTransaction()) {

                    $pdo->rollBack();

                }


                $message =
                    $e->getMessage();

                $messageType =
                    "error";

            }

        }

    }

}


/*
|--------------------------------------------------------------------------
| GET COURSES
|--------------------------------------------------------------------------
*/

$coursesStmt =
    $pdo->query("
        SELECT DISTINCT course

        FROM students

        WHERE course IS NOT NULL
        AND course <> ''

        ORDER BY course
    ");

$courses =
    $coursesStmt->fetchAll();


/*
|--------------------------------------------------------------------------
| GET LEVELS
|--------------------------------------------------------------------------
*/

$levelsStmt =
    $pdo->query("
        SELECT DISTINCT Level

        FROM students

        WHERE Level IS NOT NULL
        AND Level <> ''

        ORDER BY Level
    ");

$levels =
    $levelsStmt->fetchAll();

?>

<!DOCTYPE html>

<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>
    Accounts - <?php echo $institutionName; ?>
</title>


<style>

* {

    box-sizing: border-box;

}


body {

    margin: 0;

    font-family: Arial, sans-serif;

    background: #f1f4f8;

    color: #222;

}


.header {

    background:
        linear-gradient(
            135deg,
            #003366,
            #0055a5
        );

    color: white;

    text-align: center;

    padding: 25px;

}


.header h1 {

    margin: 0;

    font-size: 28px;

}


.header p {

    margin-top: 8px;

}


.container {

    width: 95%;

    max-width: 1200px;

    margin: 30px auto;

}


.message {

    padding: 15px;

    border-radius: 8px;

    margin-bottom: 20px;

    font-weight: bold;

}


.success {

    background: #d1e7dd;

    color: #0f5132;

}


.error {

    background: #f8d7da;

    color: #842029;

}


.grid {

    display: grid;

    grid-template-columns:
        repeat(2, 1fr);

    gap: 25px;

}


.card {

    background: white;

    padding: 25px;

    border-radius: 12px;

    box-shadow:
        0 5px 20px
        rgba(0,0,0,0.08);

}


.card h2 {

    margin-top: 0;

    color: #003366;

    border-bottom:
        2px solid #003366;

    padding-bottom: 10px;

}


.card h3 {

    color: #0055a5;

}


.form-group {

    margin-bottom: 15px;

}


label {

    display: block;

    font-weight: bold;

    margin-bottom: 6px;

}


input,
select {

    width: 100%;

    padding: 12px;

    border:
        1px solid #aaa;

    border-radius: 6px;

    font-size: 15px;

}


button {

    border: none;

    padding: 12px 20px;

    border-radius: 6px;

    cursor: pointer;

    font-weight: bold;

}


.primary {

    background: #003366;

    color: white;

}


.danger {

    background: #dc3545;

    color: white;

}


.info {

    background: #0d6efd;

    color: white;

}


button:hover {

    opacity: 0.88;

}


.amount-info {

    background: #f5f7fa;

    padding: 12px;

    border-radius: 6px;

    margin-bottom: 15px;

}


.divider {

    border: 0;

    border-top:
        1px solid #ddd;

    margin: 25px 0;

}


.full-width {

    grid-column:
        1 / -1;

}


.statement-form {

    display: grid;

    grid-template-columns:
        1fr auto;

    gap: 15px;

    align-items: end;

}


@media(max-width: 800px) {

    .grid {

        grid-template-columns: 1fr;

    }

    .full-width {

        grid-column: auto;

    }

}

</style>

</head>


<body>


<header class="header">

    <h1>

        <?php
        echo $institutionName;
        ?>

    </h1>

    <p>

        ACCOUNTS MANAGEMENT

    </p>

</header>


<div class="container">


<?php if ($message !== ""): ?>

    <div class="message
        <?php
        echo $messageType;
        ?>">

        <?php
        echo clean($message);
        ?>

    </div>

<?php endif; ?>


<div class="grid">


<!-- =====================================================
     STUDENT STATEMENT
====================================================== -->

<div class="card">

    <h2>
        1. Student Statement
    </h2>

    <p style="margin-bottom:20px;">

        Print a complete statement showing the
        student's account information and successful
        payments.

    </p>


    <form action="student_statement.php"
          method="GET"
          target="_blank">

        <div class="form-group">

            <label>
                Student Number
            </label>

            <input type="text"
                   name="student_number"
                   placeholder="Enter Student Number"
                   required>

        </div>


        <button type="submit"
                class="info">

            🖨 PRINT STUDENT STATEMENT

        </button>

    </form>

</div>



<!-- =====================================================
     LEVEL BILLING
====================================================== -->

<div class="card">

    <h2>
        2. Level Billing
    </h2>

    <p style="margin-bottom:15px;">

        Bill all students belonging to a selected
        qualification level.

    </p>


    <div class="amount-info">

        <strong>
            Current Billing Rates
        </strong>

        <br><br>

        NFC:
        <strong>USD 300</strong>

        <br>

        NC:
        <strong>USD 340</strong>

        <br>

        ND:
        <strong>USD 0</strong>

        <br>

        ATTACHMENT:
        <strong>USD 0</strong>

        <br>

        HND:
        <strong>USD 0</strong>

    </div>


    <form method="POST">

        <input type="hidden"
               name="action"
               value="level_bill">


        <div class="form-group">

            <label>
                Select Level
            </label>

            <select name="bill_level"
                    required>

                <option value="">
                    -- Select Level --
                </option>

                <?php foreach ($levelFees as $level => $amount): ?>

                    <option value="<?php echo clean($level); ?>">

                        <?php echo clean($level); ?>

                        -
                        USD
                        <?php echo number_format($amount, 2); ?>

                    </option>

                <?php endforeach; ?>

            </select>

        </div>


        <button type="submit"
                class="primary">

            BILL SELECTED LEVEL

        </button>

    </form>

</div>



<!-- =====================================================
     EXAM FEE BILLING
====================================================== -->

<div class="card">

    <h2>
        3. Exam Fee Billing
    </h2>

    <p style="margin-bottom:20px;">

        Enter the examination fee and select the
        student group to be billed.

    </p>


    <form method="POST">

        <input type="hidden"
               name="action"
               value="exam_bill">


        <div class="form-group">

            <label>
                Level
            </label>

            <select name="exam_level"
                    required>

                <option value="">
                    -- Select Level --
                </option>

                <?php foreach ($levels as $row): ?>

                    <option value="<?php echo clean($row['Level']); ?>">

                        <?php
                        echo clean(
                            $row['Level']
                        );
                        ?>

                    </option>

                <?php endforeach; ?>

            </select>

        </div>


        <div class="form-group">

            <label>
                Course
            </label>

            <select name="exam_course">

                <option value="">
                    ALL COURSES IN SELECTED LEVEL
                </option>

                <?php foreach ($courses as $row): ?>

                    <option value="<?php echo clean($row['course']); ?>">

                        <?php
                        echo clean(
                            $row['course']
                        );
                        ?>

                    </option>

                <?php endforeach; ?>

            </select>

        </div>


        <div class="form-group">

            <label>
                Exam Fee Amount (USD)
            </label>

            <input type="number"
                   name="exam_amount"
                   min="0.01"
                   step="0.01"
                   placeholder="Enter amount"
                   required>

        </div>


        <button type="submit"
                class="primary">

            BILL EXAM FEES

        </button>

    </form>

</div>



<!-- =====================================================
     UNDO INDIVIDUAL BILL
====================================================== -->

<div class="card">

    <h2>
        4. Undo Student Bill
    </h2>

    <p style="margin-bottom:20px;">

        Reverse an individual billing transaction
        using the Student Number and billing date.

    </p>


    <form method="POST">

        <input type="hidden"
               name="action"
               value="undo_student_bill">


        <div class="form-group">

            <label>
                Student Number
            </label>

            <input type="text"
                   name="undo_student_number"
                   placeholder="Student Number"
                   required>

        </div>


        <div class="form-group">

            <label>
                Billing Date
            </label>

            <input type="date"
                   name="billing_date"
                   required>

        </div>


        <button type="submit"
                class="danger"
                onclick="
                    return confirm(
                        'Are you sure you want to reverse this bill?'
                    );
                ">

            ↩ UNDO BILL

        </button>

    </form>

</div>



<!-- =====================================================
     UNDO GROUP BILL
====================================================== -->

<div class="card full-width">

    <h2>
        5. Undo Group Billing
    </h2>

    <p style="margin-bottom:20px;">

        Reverse billing for an entire level or for
        one course within a selected level.

    </p>


    <form method="POST">

        <input type="hidden"
               name="action"
               value="undo_group_bill">


        <div class="form-group">

            <label>
                Level
            </label>

            <select name="undo_level"
                    required>

                <option value="">
                    -- Select Level --
                </option>

                <?php foreach ($levels as $row): ?>

                    <option value="<?php echo clean($row['Level']); ?>">

                        <?php
                        echo clean(
                            $row['Level']
                        );
                        ?>

                    </option>

                <?php endforeach; ?>

            </select>

        </div>


        <div class="form-group">

            <label>
                Course
            </label>

            <select name="undo_course">

                <option value="">
                    ALL COURSES IN SELECTED LEVEL
                </option>

                <?php foreach ($courses as $row): ?>

                    <option value="<?php echo clean($row['course']); ?>">

                        <?php
                        echo clean(
                            $row['course']
                        );
                        ?>

                    </option>

                <?php endforeach; ?>

            </select>

        </div>


        <div class="form-group">

            <label>
                Billing Date
            </label>

            <input type="date"
                   name="undo_group_date"
                   required>

        </div>


        <button type="submit"
                class="danger"
                onclick="
                    return confirm(
                        'Are you sure you want to reverse this group billing?'
                    );
                ">

            ↩ UNDO GROUP BILLING

        </button>

    </form>

</div>


</div>

</div>

</body>

</html>