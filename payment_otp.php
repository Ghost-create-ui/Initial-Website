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
| CHECK STUDENT LOGIN
|--------------------------------------------------------------------------
*/

if (
    !isset($_SESSION['student_number']) ||
    empty($_SESSION['student_number'])
) {

    header("Location: login.php");
    exit();

}


/*
|--------------------------------------------------------------------------
| CHECK PENDING PAYMENT
|--------------------------------------------------------------------------
*/

if (
    !isset($_SESSION['payment_reference']) ||
    !isset($_SESSION['payment_amount']) ||
    !isset($_SESSION['payment_currency']) ||
    !isset($_SESSION['payment_phone'])
) {

    header("Location: fees_payment.php");
    exit();

}


$studentNumber = $_SESSION['student_number'];

$paymentReference = $_SESSION['payment_reference'];

$amount = $_SESSION['payment_amount'];

$currency = $_SESSION['payment_currency'];

$phone = $_SESSION['payment_phone'];


$message = "";

$messageType = "";


/*
|--------------------------------------------------------------------------
| VERIFY OTP
|--------------------------------------------------------------------------
*/

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $otp = trim($_POST['otp'] ?? "");


    if ($otp === "") {

        $message = "Please enter the OTP.";

        $messageType = "error";

    } else {


        /*
        |--------------------------------------------------------------------------
        | PAYMENT PROVIDER OTP VERIFICATION
        |--------------------------------------------------------------------------
        |
        | Replace this section with the real API supplied by your
        | payment provider.
        |
        */

        $apiUrl =
            "https://YOUR-PAYMENT-PROVIDER-API/payment/verify";

        $apiKey =
            "YOUR_API_KEY";


        $verificationData = [

            "reference" => $paymentReference,

            "otp" => $otp,

            "student_number" => $studentNumber,

            "phone" => $phone,

            "amount" => $amount,

            "currency" => $currency

        ];


        /*
        |--------------------------------------------------------------------------
        | SEND OTP TO PAYMENT PROVIDER
        |--------------------------------------------------------------------------
        */

        $ch = curl_init($apiUrl);

        curl_setopt(
            $ch,
            CURLOPT_RETURNTRANSFER,
            true
        );

        curl_setopt(
            $ch,
            CURLOPT_POST,
            true
        );

        curl_setopt(
            $ch,
            CURLOPT_POSTFIELDS,
            json_encode($verificationData)
        );

        curl_setopt(
            $ch,
            CURLOPT_HTTPHEADER,
            [
                "Content-Type: application/json",
                "Authorization: Bearer " . $apiKey
            ]
        );


        $response = curl_exec($ch);

        $httpCode = curl_getinfo(
            $ch,
            CURLINFO_HTTP_CODE
        );

        $curlError = curl_error($ch);

        curl_close($ch);


        /*
        |--------------------------------------------------------------------------
        | API CONNECTION ERROR
        |--------------------------------------------------------------------------
        */

        if ($response === false || !empty($curlError)) {

            $message =
                "Unable to verify the payment with the payment provider.";

            $messageType = "error";

        } else {


            $result = json_decode(
                $response,
                true
            );


            /*
            |--------------------------------------------------------------------------
            | ONLY CONTINUE IF PAYMENT PROVIDER CONFIRMS SUCCESS
            |--------------------------------------------------------------------------
            */

            if (
                $httpCode >= 200 &&
                $httpCode < 300 &&
                isset($result['success']) &&
                $result['success'] === true
            ) {


                /*
                |--------------------------------------------------------------------------
                | GET CONFIRMED TRANSACTION REFERENCE
                |--------------------------------------------------------------------------
                */

                $confirmedReference =
                    $result['reference']
                    ?? $paymentReference;


                /*
                |--------------------------------------------------------------------------
                | GENERATE PERMANENT RECEIPT NUMBER
                |--------------------------------------------------------------------------
                */

                $receiptNumber =
                    "CIT-" .
                    date("YmdHis") .
                    "-" .
                    strtoupper(
                        substr(
                            bin2hex(random_bytes(4)),
                            0,
                            8
                        )
                    );


                /*
                |--------------------------------------------------------------------------
                | PREVENT DUPLICATE RECEIPT
                |--------------------------------------------------------------------------
                */

                $existingStmt = $pdo->prepare("
                    SELECT id
                    FROM receipts
                    WHERE transaction_reference = ?
                    LIMIT 1
                ");

                $existingStmt->execute([
                    $confirmedReference
                ]);

                $existingReceipt =
                    $existingStmt->fetch();


                /*
                |--------------------------------------------------------------------------
                | SAVE RECEIPT PERMANENTLY
                |--------------------------------------------------------------------------
                */

                if (!$existingReceipt) {

                    $receiptStmt = $pdo->prepare("
                        INSERT INTO receipts (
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
                        VALUES (
                            ?, ?, ?, ?, ?, ?, ?, ?, NOW()
                        )
                    ");


                    $receiptStmt->execute([

                        $receiptNumber,

                        $studentNumber,

                        "CHIREDZI INSTITUTE OF TECHNOLOGY",

                        $amount,

                        $currency,

                        "School Fees",

                        $confirmedReference,

                        $phone

                    ]);

                }


                /*
                |--------------------------------------------------------------------------
                | UPDATE SCHOOL FEES
                |--------------------------------------------------------------------------
                */

                /*
                | If you are using the school_fees table created earlier,
                | add the payment to amount_paid.
                */

                $feesStmt = $pdo->prepare("
                    SELECT id
                    FROM school_fees
                    WHERE student_number = ?
                    ORDER BY academic_year DESC
                    LIMIT 1
                ");

                $feesStmt->execute([
                    $studentNumber
                ]);

                $fees = $feesStmt->fetch();


                if ($fees) {

                    $updateFees = $pdo->prepare("
                        UPDATE school_fees
                        SET
                            amount_paid = amount_paid + ?,
                            last_payment_date = NOW()
                        WHERE id = ?
                    ");

                    $updateFees->execute([
                        $amount,
                        $fees['id']
                    ]);

                }


                /*
                |--------------------------------------------------------------------------
                | REMOVE PENDING PAYMENT SESSION DATA
                |--------------------------------------------------------------------------
                */

                unset($_SESSION['payment_reference']);

                unset($_SESSION['payment_phone']);

                unset($_SESSION['payment_amount']);

                unset($_SESSION['payment_currency']);


                /*
                |--------------------------------------------------------------------------
                | REDIRECT TO RECEIPTS
                |--------------------------------------------------------------------------
                */

                header(
                    "Location: receipts.php?payment=success"
                );

                exit();


            } else {

                $message =
                    $result['message']
                    ?? "Payment verification failed.";

                $messageType = "error";

            }

        }

    }

}

?>

<!DOCTYPE html>

<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>Verify Payment</title>

<style>

* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
}

body {

    font-family: Arial, sans-serif;

    background: #f1f4f8;

    min-height: 100vh;

    display: flex;

    justify-content: center;

    align-items: center;

}

.card {

    width: 430px;

    max-width: 95%;

    background: white;

    padding: 35px;

    border-radius: 18px;

    box-shadow:
        0 8px 30px rgba(0,0,0,0.12);

}

h2 {

    text-align: center;

    color: #003366;

    margin-bottom: 12px;

}

.info {

    text-align: center;

    color: #666;

    margin-bottom: 25px;

    line-height: 1.6;

}

.message {

    padding: 12px;

    border-radius: 8px;

    margin-bottom: 20px;

    text-align: center;

}

.error {

    background: #f8d7da;

    color: #721c24;

}

input {

    width: 100%;

    padding: 15px;

    border: 1px solid #ccc;

    border-radius: 8px;

    text-align: center;

    font-size: 20px;

    letter-spacing: 5px;

}

button {

    width: 100%;

    padding: 14px;

    margin-top: 20px;

    border: none;

    border-radius: 8px;

    background: #003366;

    color: white;

    font-size: 16px;

    font-weight: bold;

    cursor: pointer;

}

button:hover {

    background: #0055a5;

}

</style>

</head>

<body>

<div class="card">

    <h2>
        Verify Payment
    </h2>

    <div class="info">

        Enter the OTP provided by your payment provider.

        <br><br>

        Amount:
        <strong>
            <?php echo htmlspecialchars($currency); ?>
            <?php echo htmlspecialchars($amount); ?>
        </strong>

    </div>


    <?php if (!empty($message)): ?>

        <div class="message <?php echo $messageType; ?>">

            <?php echo htmlspecialchars($message); ?>

        </div>

    <?php endif; ?>


    <form method="POST">

        <input
            type="text"
            name="otp"
            placeholder="ENTER OTP"
            maxlength="10"
            autocomplete="one-time-code"
            required
        >

        <button type="submit">

            Verify & Complete Payment

        </button>

    </form>

</div>

</body>

</html>