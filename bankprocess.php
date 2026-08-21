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
            PDO::ATTR_ERRMODE =>
                PDO::ERRMODE_EXCEPTION,

            PDO::ATTR_DEFAULT_FETCH_MODE =>
                PDO::FETCH_ASSOC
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
| BANK API CONFIGURATION
|--------------------------------------------------------------------------
|
| IMPORTANT:
|
| Replace these values with the REAL values supplied
| by your bank.
|
|--------------------------------------------------------------------------
*/

$bankApiBaseUrl =
    "https://YOUR-BANK-API-URL";

$bankTransactionsEndpoint =
    "/accounts/YOUR_ACCOUNT_ID/transactions";

$bankApiClientId =
    "YOUR_CLIENT_ID";

$bankApiClientSecret =
    "YOUR_CLIENT_SECRET";

$bankAccessToken =
    "YOUR_ACCESS_TOKEN";


/*
|--------------------------------------------------------------------------
| SCHOOL BANK ACCOUNT
|--------------------------------------------------------------------------
*/

$schoolBankAccount =
    "YOUR_SCHOOL_BANK_ACCOUNT";


/*
|--------------------------------------------------------------------------
| HELPER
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
| BANK API REQUEST
|--------------------------------------------------------------------------
|
| This function communicates with the bank.
|
| The exact authentication headers may need to be
| adjusted according to your bank's API.
|
|--------------------------------------------------------------------------
*/

function bankApiRequest(
    $url,
    $accessToken
) {

    $ch =
        curl_init();


    curl_setopt_array(
        $ch,
        [

            CURLOPT_URL =>
                $url,

            CURLOPT_RETURNTRANSFER =>
                true,

            CURLOPT_TIMEOUT =>
                30,

            CURLOPT_HTTPHEADER =>
                [

                    "Accept: application/json",

                    "Authorization: Bearer " .
                    $accessToken

                ]

        ]
    );


    $response =
        curl_exec($ch);


    $httpCode =
        curl_getinfo(
            $ch,
            CURLINFO_HTTP_CODE
        );


    $curlError =
        curl_error($ch);


    curl_close($ch);


    if ($response === false) {

        throw new Exception(

            "Bank API connection failed: " .
            $curlError

        );

    }


    if (
        $httpCode < 200 ||
        $httpCode >= 300
    ) {

        throw new Exception(

            "Bank API returned HTTP " .
            $httpCode .
            ": " .
            $response

        );

    }


    $data =
        json_decode(
            $response,
            true
        );


    if (
        json_last_error()
        !== JSON_ERROR_NONE
    ) {

        throw new Exception(
            "Bank API returned invalid JSON."
        );

    }


    return $data;

}


/*
|--------------------------------------------------------------------------
| EXTRACT STUDENT NUMBER
|--------------------------------------------------------------------------
|
| The bank transaction should contain the student's
| number in the narration/reference.
|
| Example:
|
| CIT001 SCHOOL FEES
|
| or
|
| Student Number: CIT001
|
|--------------------------------------------------------------------------
*/

function extractStudentNumber(
    $text
) {

    $text =
        strtoupper(
            trim($text)
        );


    /*
    |--------------------------------------------------------------------------
    | Preferred format:
    | Student Number: CIT001
    |--------------------------------------------------------------------------
    */

    if (
        preg_match(
            '/STUDENT\s*NUMBER\s*[:\-]?\s*([A-Z0-9\-]+)/i',
            $text,
            $matches
        )
    ) {

        return trim(
            $matches[1]
        );

    }


    /*
    |--------------------------------------------------------------------------
    | Alternative:
    | STUDENT:CIT001
    |--------------------------------------------------------------------------
    */

    if (
        preg_match(
            '/STUDENT\s*[:\-]\s*([A-Z0-9\-]+)/i',
            $text,
            $matches
        )
    ) {

        return trim(
            $matches[1]
        );

    }


    /*
    |--------------------------------------------------------------------------
    | If your bank narration uses another format,
    | modify this section.
    |--------------------------------------------------------------------------
    */

    return "";

}


/*
|--------------------------------------------------------------------------
| DETERMINE PAYMENT TYPE
|--------------------------------------------------------------------------
*/

function determinePaymentType(
    $text
) {

    $text =
        strtoupper(
            trim($text)
        );


    if (
        strpos(
            $text,
            "EXAM"
        ) !== false
    ) {

        return "Exam Fees";

    }


    return "School Fees";

}


/*
|--------------------------------------------------------------------------
| GENERATE RECEIPT NUMBER
|--------------------------------------------------------------------------
*/

function generateReceiptNumber()
{

    return

        "BANK-" .
        date("YmdHis") .
        "-" .
        strtoupper(
            bin2hex(
                random_bytes(4)
            )
        );

}


/*
|--------------------------------------------------------------------------
| IMPORT BANK TRANSACTIONS
|--------------------------------------------------------------------------
*/

function importBankTransactions(
    $pdo,
    $bankApiBaseUrl,
    $bankTransactionsEndpoint,
    $bankAccessToken,
    $institutionName
) {

    /*
    |--------------------------------------------------------------------------
    | Build API URL
    |--------------------------------------------------------------------------
    */

    $apiUrl =
        rtrim(
            $bankApiBaseUrl,
            "/"
        )
        .
        "/"
        .
        ltrim(
            $bankTransactionsEndpoint,
            "/"
        );


    /*
    |--------------------------------------------------------------------------
    | CALL BANK
    |--------------------------------------------------------------------------
    */

    $bankData =
        bankApiRequest(
            $apiUrl,
            $bankAccessToken
        );


    /*
    |--------------------------------------------------------------------------
    | IMPORTANT:
    |
    | Different banks return different JSON structures.
    |
    | This supports common structures:
    |
    | transactions
    | data.transactions
    | Data.Transaction
    |--------------------------------------------------------------------------
    */

    if (
        isset(
            $bankData["transactions"]
        )
    ) {

        $transactions =
            $bankData["transactions"];

    } elseif (
        isset(
            $bankData["data"]["transactions"]
        )
    ) {

        $transactions =
            $bankData[
                "data"
            ][
                "transactions"
            ];

    } elseif (
        isset(
            $bankData["Data"]["Transaction"]
        )
    ) {

        $transactions =
            $bankData[
                "Data"
            ][
                "Transaction"
            ];

    } else {

        throw new Exception(

            "The bank API response does not contain a recognized transactions list."

        );

    }


    $imported =
        0;

    $skipped =
        0;

    $unmatched =
        0;


    /*
    |--------------------------------------------------------------------------
    | PROCESS EACH TRANSACTION
    |--------------------------------------------------------------------------
    */

    foreach (
        $transactions
        as $transaction
    ) {


        /*
        |--------------------------------------------------------------------------
        | MAP BANK FIELDS
        |--------------------------------------------------------------------------
        |
        | These field names may need to be changed to match
        | your bank's API response.
        |--------------------------------------------------------------------------
        */

        $bankTransactionId =
            $transaction[
                "transactionId"
            ]
            ??
            $transaction[
                "transaction_id"
            ]
            ??
            $transaction[
                "id"
            ]
            ??
            "";


        $amount =
            (float)(
                $transaction[
                    "amount"
                ]
                ??
                0
            );


        $currency =
            strtoupper(

                $transaction[
                    "currency"
                ]
                ??
                "USD"

            );


        $reference =
            $transaction[
                "reference"
            ]
            ??
            $transaction[
                "transactionReference"
            ]
            ??
            "";


        $narration =
            $transaction[
                "narration"
            ]
            ??
            $transaction[
                "description"
            ]
            ??
            "";


        $transactionDate =
            $transaction[
                "transactionDate"
            ]
            ??
            $transaction[
                "date"
            ]
            ??
            date(
                "Y-m-d H:i:s"
            );


        $transactionType =
            strtoupper(

                $transaction[
                    "type"
                ]
                ??
                $transaction[
                    "creditDebitIndicator"
                ]
                ??
                "CREDIT"

            );


        /*
        |--------------------------------------------------------------------------
        | ONLY PROCESS CREDIT TRANSACTIONS
        |--------------------------------------------------------------------------
        */

        if (
            !in_array(
                $transactionType,
                [
                    "CREDIT",
                    "CR",
                    "C"
                ],
                true
            )
        ) {

            continue;

        }


        /*
        |--------------------------------------------------------------------------
        | VALIDATE BANK TRANSACTION ID
        |--------------------------------------------------------------------------
        */

        if (
            $bankTransactionId === ""
        ) {

            continue;

        }


        /*
        |--------------------------------------------------------------------------
        | CHECK IF ALREADY IMPORTED
        |--------------------------------------------------------------------------
        */

        $existing =
            $pdo->prepare("

                SELECT id

                FROM bank_transactions

                WHERE bank_transaction_id = ?

                LIMIT 1

            ");

        $existing->execute([

            $bankTransactionId

        ]);


        if (
            $existing->fetch()
        ) {

            $skipped++;

            continue;

        }


        /*
        |--------------------------------------------------------------------------
        | COMBINE REFERENCE + NARRATION
        |--------------------------------------------------------------------------
        */

        $searchText =

            $reference .
            " " .
            $narration;


        /*
        |--------------------------------------------------------------------------
        | FIND STUDENT NUMBER
        |--------------------------------------------------------------------------
        */

        $studentNumber =
            extractStudentNumber(
                $searchText
            );


        /*
        |--------------------------------------------------------------------------
        | DETERMINE PAYMENT TYPE
        |--------------------------------------------------------------------------
        */

        $paymentType =
            determinePaymentType(
                $searchText
            );


        /*
        |--------------------------------------------------------------------------
        | STORE BANK TRANSACTION FIRST
        |--------------------------------------------------------------------------
        */

        $insertBank =
            $pdo->prepare("

                INSERT INTO bank_transactions
                (
                    bank_transaction_id,
                    student_number,
                    transaction_reference,
                    narration,
                    amount,
                    currency,
                    transaction_type,
                    transaction_date,
                    processed
                )

                VALUES
                (
                    ?,
                    ?,
                    ?,
                    ?,
                    ?,
                    ?,
                    ?,
                    ?,
                    0
                )

            ");


        $insertBank->execute([

            $bankTransactionId,

            $studentNumber !== ""
                ? $studentNumber
                : null,

            $reference,

            $narration,

            $amount,

            $currency,

            $transactionType,

            date(
                "Y-m-d H:i:s",
                strtotime(
                    $transactionDate
                )
            )

        ]);


        /*
        |--------------------------------------------------------------------------
        | IF NO STUDENT NUMBER WAS FOUND
        |--------------------------------------------------------------------------
        */

        if (
            $studentNumber === ""
        ) {

            $unmatched++;

            continue;

        }


        /*
        |--------------------------------------------------------------------------
        | FIND STUDENT
        |--------------------------------------------------------------------------
        */

        $studentStmt =
            $pdo->prepare("

                SELECT

                    student_number,
                    names,
                    surname

                FROM students

                WHERE student_number = ?

                LIMIT 1

            ");


        $studentStmt->execute([

            $studentNumber

        ]);


        $student =
            $studentStmt->fetch();


        /*
        |--------------------------------------------------------------------------
        | STUDENT DOES NOT EXIST
        |--------------------------------------------------------------------------
        */

        if (!$student) {

            $unmatched++;

            continue;

        }


        /*
        |--------------------------------------------------------------------------
        | START DATABASE TRANSACTION
        |--------------------------------------------------------------------------
        */

        $pdo->beginTransaction();


        try {


            /*
            |--------------------------------------------------------------------------
            | CHECK SCHOOL FEES ACCOUNT
            |--------------------------------------------------------------------------
            */

            $feesStmt =
                $pdo->prepare("

                    SELECT

                        id,
                        total_fees,
                        amount_paid,
                        fees_balance,
                        currency

                    FROM school_fees

                    WHERE student_number = ?

                    LIMIT 1

                    FOR UPDATE

                ");


            $feesStmt->execute([

                $studentNumber

            ]);


            $fees =
                $feesStmt->fetch();


            /*
            |--------------------------------------------------------------------------
            | CREATE FEES ACCOUNT IF NECESSARY
            |--------------------------------------------------------------------------
            */

            if (!$fees) {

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
                            0,
                            0,
                            0,
                            ?,
                            'Pending',
                            ?
                        )

                    ");


                $createFees->execute([

                    $studentNumber,

                    $currency,

                    date("Y")

                ]);


                $feesStmt->execute([

                    $studentNumber

                ]);


                $fees =
                    $feesStmt->fetch();

            }


            /*
            |--------------------------------------------------------------------------
            | UPDATE FEES ACCOUNT
            |--------------------------------------------------------------------------
            */

            $currentPaid =
                (float)
                $fees[
                    "amount_paid"
                ];


            $currentBalance =
                (float)
                $fees[
                    "fees_balance"
                ];


            $newPaid =
                $currentPaid +
                $amount;


            $newBalance =
                max(
                    $currentBalance -
                    $amount,
                    0
                );


            $paymentStatus =

                $newBalance <= 0
                ? "Paid"
                : "Pending";


            $updateFees =
                $pdo->prepare("

                    UPDATE school_fees

                    SET

                        amount_paid = ?,

                        fees_balance = ?,

                        payment_status = ?

                    WHERE student_number = ?

                ");


            $updateFees->execute([

                $newPaid,

                $newBalance,

                $paymentStatus,

                $studentNumber

            ]);


            /*
            |--------------------------------------------------------------------------
            | GENERATE RECEIPT
            |--------------------------------------------------------------------------
            */

            $receiptNumber =
                generateReceiptNumber();


            /*
            |--------------------------------------------------------------------------
            | SAVE RECEIPT
            |--------------------------------------------------------------------------
            */

            $receiptStmt =
                $pdo->prepare("

                    INSERT INTO receipts
                    (
                        receipt_number,
                        student_number,
                        institution_name,
                        amount,
                        currency,
                        payment_type,
                        transaction_reference,
                        payment_phone,
                        payment_date
                    )

                    VALUES
                    (
                        ?,
                        ?,
                        ?,
                        ?,
                        ?,
                        ?,
                        ?,
                        NULL,
                        ?
                    )

                ");


            $receiptStmt->execute([

                $receiptNumber,

                $studentNumber,

                $institutionName,

                $amount,

                $currency,

                $paymentType,

                $reference !== ""
                    ? $reference
                    : $bankTransactionId,

                date(
                    "Y-m-d H:i:s",
                    strtotime(
                        $transactionDate
                    )
                )

            ]);


            /*
            |--------------------------------------------------------------------------
            | MARK BANK TRANSACTION PROCESSED
            |--------------------------------------------------------------------------
            */

            $processed =
                $pdo->prepare("

                    UPDATE bank_transactions

                    SET

                        processed = 1,

                        receipt_number = ?

                    WHERE bank_transaction_id = ?

                ");


            $processed->execute([

                $receiptNumber,

                $bankTransactionId

            ]);


            /*
            |--------------------------------------------------------------------------
            | COMMIT
            |--------------------------------------------------------------------------
            */

            $pdo->commit();


            $imported++;


        } catch (Exception $e) {


            if (
                $pdo->inTransaction()
            ) {

                $pdo->rollBack();

            }


            throw $e;

        }

    }


    return [

        "imported" =>
            $imported,

        "skipped" =>
            $skipped,

        "unmatched" =>
            $unmatched

    ];

}


/*
|--------------------------------------------------------------------------
| SYNCHRONIZE BANK
|--------------------------------------------------------------------------
*/

$message = "";
$messageType = "";


if (
    $_SERVER["REQUEST_METHOD"] === "POST"
    &&
    ($_POST["action"] ?? "") ===
    "sync_bank"
) {

    try {

        $result =
            importBankTransactions(

                $pdo,

                $bankApiBaseUrl,

                $bankTransactionsEndpoint,

                $bankAccessToken,

                $institutionName

            );


        $message =

            "Bank synchronization completed. " .

            $result["imported"] .
            " new payment(s) imported, " .

            $result["skipped"] .
            " already imported, " .

            $result["unmatched"] .
            " transaction(s) require student-number matching.";

        $messageType =
            "success";


    } catch (Exception $e) {

        $message =
            $e->getMessage();

        $messageType =
            "error";

    }

}


/*
|--------------------------------------------------------------------------
| CURRENT STUDENT
|--------------------------------------------------------------------------
*/

$studentNumber =
    $_SESSION[
        "student_number"
    ]
    ?? "";


if (
    $studentNumber === ""
) {

    die(
        "Please log in to your student portal first."
    );

}


/*
|--------------------------------------------------------------------------
| GET STUDENT
|--------------------------------------------------------------------------
*/

$studentStmt =
    $pdo->prepare("

        SELECT

            student_number,
            names,
            surname

        FROM students

        WHERE student_number = ?

        LIMIT 1

    ");


$studentStmt->execute([

    $studentNumber

]);


$student =
    $studentStmt->fetch();


if (!$student) {

    die(
        "Student account could not be found."
    );

}


/*
|--------------------------------------------------------------------------
| GET RECEIPTS
|--------------------------------------------------------------------------
*/

$stmt =
    $pdo->prepare("

        SELECT

            receipt_number,

            institution_name,

            amount,

            currency,

            payment_type,

            transaction_reference,

            payment_date

        FROM receipts

        WHERE student_number = ?

        ORDER BY
            payment_date DESC

    ");


$stmt->execute([

    $studentNumber

]);


$receipts =
    $stmt->fetchAll();

?>

<!DOCTYPE html>

<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>
    My Receipts
</title>

<style>

* {
    box-sizing: border-box;
}

body {

    margin: 0;

    font-family: Arial, sans-serif;

    background: #f1f4f8;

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

.container {

    width: 95%;

    max-width: 1100px;

    margin: 30px auto;

}

.card {

    background: white;

    padding: 25px;

    border-radius: 12px;

    box-shadow:
        0 5px 20px
        rgba(0,0,0,0.08);

}

.student-info {

    background: #eef5fb;

    padding: 15px;

    border-left:
        5px solid #003366;

    margin-bottom: 25px;

}

.message {

    padding: 15px;

    border-radius: 7px;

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

.sync-box {

    background: #fff3cd;

    padding: 15px;

    border-radius: 7px;

    margin-bottom: 25px;

}

.sync-button {

    background: #003366;

    color: white;

    border: none;

    padding: 11px 18px;

    border-radius: 6px;

    cursor: pointer;

    font-weight: bold;

}

table {

    width: 100%;

    border-collapse: collapse;

}

th,
td {

    padding: 13px;

    border-bottom:
        1px solid #ddd;

    text-align: left;

}

th {

    background: #003366;

    color: white;

}

.view-button {

    display: inline-block;

    padding: 8px 13px;

    background: #198754;

    color: white;

    text-decoration: none;

    border-radius: 5px;

    font-weight: bold;

}

@media(max-width:750px) {

    .card {

        overflow-x: auto;

    }

    table {

        min-width: 850px;

    }

}

</style>

</head>


<body>


<header class="header">

    <h1>

        CHIREDZI INSTITUTE OF TECHNOLOGY

    </h1>

    <p>
        STUDENT PAYMENT RECEIPTS
    </p>

</header>


<div class="container">


<?php if ($message !== ""): ?>

    <div class="message
        <?php
        echo clean(
            $messageType
        );
        ?>">

        <?php
        echo clean(
            $message
        );
        ?>

    </div>

<?php endif; ?>


<!--
|--------------------------------------------------------------------------
| BANK SYNCHRONIZATION
|--------------------------------------------------------------------------
|
| IMPORTANT:
| This should normally be an ADMIN/CRON operation,
| not something every student can trigger.
|
-->

<div class="card sync-box">

    <strong>
        Bank Integration
    </strong>

    <p>
        Synchronize new transactions from the
        school's bank account.
    </p>

    <form method="POST">

        <input
            type="hidden"
            name="action"
            value="sync_bank"
        >

        <button
            type="submit"
            class="sync-button"
        >

            SYNCHRONIZE BANK TRANSACTIONS

        </button>

    </form>

</div>


<div class="card">


    <h2>
        My Payment Receipts
    </h2>


    <div class="student-info">

        <strong>
            Student Number:
        </strong>

        <?php

        echo clean(
            $student[
                "student_number"
            ]
        );

        ?>

        <br>


        <strong>
            Student Name:
        </strong>

        <?php

        echo clean(

            $student["names"]
            .
            " "
            .
            $student["surname"]

        );

        ?>

    </div>


    <?php if (!$receipts): ?>

        <p>
            You do not have any payment receipts yet.
        </p>

    <?php else: ?>


        <table>

            <thead>

                <tr>

                    <th>
                        Receipt Number
                    </th>

                    <th>
                        Date Paid
                    </th>

                    <th>
                        Type
                    </th>

                    <th>
                        Amount
                    </th>

                    <th>
                        Transaction Reference
                    </th>

                    <th>
                        Receipt
                    </th>

                </tr>

            </thead>


            <tbody>


            <?php foreach (
                $receipts
                as $receipt
            ): ?>

                <tr>


                    <td>

                        <?php

                        echo clean(

                            $receipt[
                                "receipt_number"
                            ]

                        );

                        ?>

                    </td>


                    <td>

                        <?php

                        echo date(

                            "d/m/Y H:i",

                            strtotime(

                                $receipt[
                                    "payment_date"
                                ]

                            )

                        );

                        ?>

                    </td>


                    <td>

                        <?php

                        echo clean(

                            $receipt[
                                "payment_type"
                            ]

                        );

                        ?>

                    </td>


                    <td>

                        <?php

                        echo clean(

                            $receipt[
                                "currency"
                            ]

                        );

                        ?>

                        <?php

                        echo number_format(

                            $receipt[
                                "amount"
                            ],

                            2

                        );

                        ?>

                    </td>


                    <td>

                        <?php

                        echo clean(

                            $receipt[
                                "transaction_reference"
                            ]

                        );

                        ?>

                    </td>


                    <td>

                        <a

                            class="view-button"

                            href="receipt.php?receipt_number=<?php

                                echo urlencode(

                                    $receipt[
                                        "receipt_number"
                                    ]

                                );

                            ?>"

                            target="_blank"

                        >

                            VIEW / PRINT

                        </a>

                    </td>


                </tr>

            <?php endforeach; ?>


            </tbody>

        </table>


    <?php endif; ?>


</div>


</div>


</body>

</html>