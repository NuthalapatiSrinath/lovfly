<?php
// webhook.php
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Read JSON
$rawData = file_get_contents("php://input");
$data = json_decode($rawData, true);

// Log for debugging
//file_put_contents("cashfree_payment_webhook_log.txt", date("Y-m-d H:i:s") . " - " . $rawData . PHP_EOL, FILE_APPEND);

$cfPaymentId = $data['data']['payment']['cf_payment_id'] ?? null;
$processedFile = "processed_payments.txt";

// Load already processed payments
$processedIds = file_exists($processedFile) ? file($processedFile, FILE_IGNORE_NEW_LINES) : [];

// If already processed, skip
if (in_array($cfPaymentId, $processedIds)) {
    http_response_code(200);
    exit;
}

// Mark as processed
file_put_contents($processedFile, $cfPaymentId . PHP_EOL, FILE_APPEND);
// Check payment status
$status = $data['data']['payment']['payment_status'] ?? null;

if ($status === "SUCCESS") {

    $totalPayment = $data['data']['payment']['payment_amount'] ?? 0;
    $gstRate = 18;
    $unitAmount = $totalPayment / (1 + $gstRate / 100);
    $gstAmount  = $totalPayment - $unitAmount;

    $postData = [
        "name" => $data['data']['customer_details']['customer_name'] ?? '',
        "email" => $data['data']['customer_details']['customer_email'] ?? '',
        "phone" => $data['data']['customer_details']['customer_phone'] ?? '',
        "invoice_Id" => $data['data']['order']['order_id'] ?? '',
        "payment_method" => $data['data']['payment']['payment_group'] ?? '',
        "items" => [
            ["desc" => "Premium Plan", "qty" => 1, "unit" => $unitAmount, "total" => $unitAmount],
            ["desc" => "GST 18%", "qty" => "", "unit" => "", "total" => $gstAmount]
        ]
    ];

    // Call your API via cURL
    $ch = curl_init('https://web.lovfly.com/api/test_pdf.php');
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($postData));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

    $response = curl_exec($ch);
    curl_close($ch);

    // Log response
    //file_put_contents("cashfree_payment_webhook_log.txt", "API Response: " . $response . PHP_EOL, FILE_APPEND);
}

// Always return 200 OK
http_response_code(200);
echo json_encode(["status" => "ok"]);
