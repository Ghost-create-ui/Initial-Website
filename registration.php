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


$studentNumber = $_SESSION['student_number'];


/*
|--------------------------------------------------------------------------
| GET STUDENT
|--------------------------------------------------------------------------
*/

$stmt = $pdo->prepare("
    SELECT student_number, names, surname
    FROM students
    WHERE student_number = ?
    LIMIT 1
");

$stmt->execute([$studentNumber]);

$student = $stmt->fetch();


if (!$student) {

    session_destroy();

    header("Location: login.php");
    exit();

}


$fullName = htmlspecialchars(
    $student['names'] . " " . $student['surname']
);


$message = "";

$messageType = "";


/*
|--------------------------------------------------------------------------
| PROCESS PAYMENT REQUEST
|--------------------------------------------------------------------------
*/

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $phone = trim($_POST['phone'] ?? "");

    $amount = trim($_POST['amount'] ?? "");

    $currency = $_POST['currency'] ?? "";


    /*
    |--------------------------------------------------------------------------
    | VALIDATE PHONE
    |--------------------------------------------------------------------------
    */

    if (!preg_match('/^\+?[0-9]{9,15}$/', $phone)) {

        $message = "Please enter a valid phone number.";

        $messageType = "error";

    }


    /*
    |--------------------------------------------------------------------------
    | VALIDATE AMOUNT
    |--------------------------------------------------------------------------
    */

    elseif (!is_numeric($amount) || (float)$amount <= 0) {

        $message = "Please enter a valid payment amount.";

        $messageType = "error";

    }


    /*
    |--------------------------------------------------------------------------
    | VALIDATE CURRENCY
    |--------------------------------------------------------------------------
    */

    elseif (!in_array($currency, ['USD', 'ZiG'], true)) {

        $message = "Please select USD or ZiG.";

        $messageType = "error";

    }


    /*
    |--------------------------------------------------------------------------
    | PAYMENT REQUEST
    |--------------------------------------------------------------------------
    */

    else {

        $amount = number_format(
            (float)$amount,
            2,
            '.',
            ''
        );


        /*
        |--------------------------------------------------------------------------
        | IMPORTANT
        |--------------------------------------------------------------------------
        |
        | Replace this section with your actual payment provider's API.
        |
        | The provider should receive:
        |
        | student number
        | phone number
        | amount
        | currency
        |
        */

        $paymentData = [

            "student_number" => $studentNumber,

            "phone" => $phone,

            "amount" => $amount,

            "currency" => $currency

        ];


        /*
        |--------------------------------------------------------------------------
        | EXAMPLE API REQUEST
        |--------------------------------------------------------------------------
        |
        | Replace the URL and API key with those supplied by your provider.
        |
        */

        $apiUrl = "https://YOUR-PAYMENT-PROVIDER-API/payment/initiate";

        $apiKey = "YOUR_API_KEY";


        $ch = curl_init($apiUrl);

        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

        curl_setopt($ch, CURLOPT_POST, true);

        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($paymentData));

        curl_setopt($ch, CURLOPT_HTTPHEADER, [

            "Content-Type: application/json",

            "Authorization: Bearer " . $apiKey

        ]);


        $response = curl_exec($ch);

        $httpCode = curl_getinfo(
            $ch,
            CURLINFO_HTTP_CODE
        );

        $curlError = curl_error($ch);

        curl_close($ch);


        /*
        |--------------------------------------------------------------------------
        | API ERROR
        |--------------------------------------------------------------------------
        */

        if ($response === false || !empty($curlError)) {

            $message =
                "Unable to contact the payment provider.";

            $messageType = "error";

        }


        /*
        |--------------------------------------------------------------------------
        | PROCESS PROVIDER RESPONSE
        |--------------------------------------------------------------------------
        */

        else {

            $result = json_decode(
                $response,
                true
            );


            if (
                $httpCode >= 200 &&
                $httpCode < 300 &&
                !empty($result['success'])
            ) {

                /*
                |--------------------------------------------------------------------------
                | STORE TRANSACTION INFORMATION IN SESSION
                |--------------------------------------------------------------------------
                */

              $_SESSION['payment_reference'] =
              $result['reference'] ?? '';

              $_SESSION['payment_phone'] =
              $phone;

              $_SESSION['payment_amount'] =
              $amount;

              $_SESSION['payment_currency'] =
              $currency;

              $_SESSION['payment_type'] = "Exam Fee";

                /*
                |--------------------------------------------------------------------------
                | REDIRECT TO OTP PAGE
                |--------------------------------------------------------------------------
                */

                header(
                    "Location: payment_otp.php"
                );

                exit();

            } else {

                $message =
                    $result['message']
                    ?? "The payment request was rejected by the provider.";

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

<title>Fees Payment</title>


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

}


/* HEADER */

.header {

    background: linear-gradient(
        135deg,
        #003366,
        #0055a5
    );

    color: white;

    text-align: center;

    padding: 25px 15px;

}


.institution {

    font-size: 26px;

    font-weight: bold;

    text-transform: uppercase;

}


.page-title {

    margin-top: 7px;

    font-size: 15px;

}


/* CONTAINER */

.container {

    min-height: calc(100vh - 120px);

    display: flex;

    justify-content: center;

    align-items: center;

    padding: 30px 15px;

}


/* CARD */

.payment-card {

    width: 450px;

    max-width: 100%;

    background: white;

    padding: 35px;

    border-radius: 18px;

    box-shadow:
        0 8px 30px rgba(0,0,0,0.12);

}


.student {

    text-align: center;

    margin-bottom: 25px;

}


.student-name {

    font-size: 22px;

    font-weight: bold;

    color: #003366;

}


.student-number {

    margin-top: 5px;

    color: #777;

    font-size: 14px;

}


/* MESSAGE */

.message {

    padding: 12px;

    border-radius: 8px;

    margin-bottom: 20px;

    text-align: center;

}


.message.error {

    background: #f8d7da;

    color: #721c24;

}


/* FORM */

.form-group {

    margin-bottom: 20px;

}


.form-group label {

    display: block;

    margin-bottom: 7px;

    font-weight: bold;

    color: #333;

}


.form-group input,
.form-group select {

    width: 100%;

    padding: 13px;

    border: 1px solid #ccc;

    border-radius: 8px;

    font-size: 15px;

}


.form-group input:focus,
.form-group select:focus {

    outline: none;

    border-color: #0055a5;

}


/* BUTTON */

.pay-button {

    width: 100%;

    padding: 14px;

    border: none;

    border-radius: 8px;

    background: #003366;

    color: white;

    font-size: 16px;

    font-weight: bold;

    cursor: pointer;

}


.pay-button:hover {

    background: #0055a5;

}


/* BACK */

.back {

    display: block;

    text-align: center;

    margin-top: 20px;

    text-decoration: none;

    color: #003366;

}


</style>

</head>


<body>


<header class="header">

    <div class="institution">

        CHIREDZI INSTITUTE OF TECHNOLOGY

    </div>

    <div class="page-title">

        STUDENT PORTAL — FEES PAYMENT

    </div>

</header>



<main class="container">

    <div class="payment-card">


        <div class="student">

            <div class="student-name">

                <?php echo $fullName; ?>

            </div>

            <div class="student-number">

                Student Number:

                <?php echo htmlspecialchars($studentNumber); ?>

            </div>

        </div>



        <?php if (!empty($message)): ?>

            <div class="message <?php echo $messageType; ?>">

                <?php echo htmlspecialchars($message); ?>

            </div>

        <?php endif; ?>



        <form method="POST">


            <!-- PHONE -->

            <div class="form-group">

                <label for="phone">

                    Payment Phone Number

                </label>

                <input
                    type="tel"
                    id="phone"
                    name="phone"
                    placeholder="e.g. 0771234567"
                    required
                >

            </div>



            <!-- AMOUNT -->

            <div class="form-group">

                <label for="amount">

                    Amount to Pay

                </label>

                <input
                    type="number"
                    id="amount"
                    name="amount"
                    min="0.01"
                    step="0.01"
                    placeholder="Enter amount"
                    required
                >

            </div>



            <!-- CURRENCY -->

            <div class="form-group">

                <label for="currency">

                    Currency

                </label>

                <select
                    id="currency"
                    name="currency"
                    required
                >

                    <option value="">
                        -- Select Currency --
                    </option>

                    <option value="USD">
                        USD
                    </option>

                    <option value="ZiG">
                        ZiG
                    </option>

                </select>

            </div>



            <button
                type="submit"
                class="pay-button"
            >

                Continue to Payment

            </button>


        </form>



        <a
            href="portal.php"
            class="back"
        >

            ← Back to Portal

        </a>


    </div>

</main>


</body>

</html>