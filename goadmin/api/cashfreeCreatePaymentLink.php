<?php
require dirname(dirname(__FILE__)) . '/inc/Connection.php';

header('Content-type: application/json');
$data = json_decode(file_get_contents('php://input'), true);

if(empty($data['name']) || empty($data['amount']) || empty($data['purpose']) || empty($data['phone'])){
    echo json_encode([
        "ResponseCode" => "401",
        "Result"       => "false",
        "ResponseMsg"  => "Missing required fields!"
    ]);
    exit;
}

// Sanitize inputs using DB connection $dating
$name    = strip_tags(mysqli_real_escape_string($dating, $data['name']));
$purpose = strip_tags(mysqli_real_escape_string($dating, $data['purpose']));
$email   = isset($data['email']) ? strip_tags(mysqli_real_escape_string($dating, $data['email'])) : "nomail@lovfly.com";
$phone   = strip_tags(mysqli_real_escape_string($dating, $data['phone']));
$amount  = floatval($data['amount']);
$notify_url = "https://web.lovfly.com/api/payment_webhook.php";

// Cashfree credentials
$clientId     = "TEST107676022bdf9cdba7f0a71c81e420676701";
$clientSecret = "cfsk_ma_test_40c604310970b53b695df20e48cdb03d_fc532ac5";
$apiVersion   = "2025-01-01";
$url          = "https://sandbox.cashfree.com/pg/links"; 

$link_id = "link_" . preg_replace('/\D/', '', $phone) . "_" . time();

// Build payload
$dataArr = [
    "customer_details" => [
        "customer_email" => $email,
        "customer_name"  => $name,
        "customer_phone" => $phone
    ],
    "link_amount"   => $amount,
    "link_currency" => "INR",
    "link_id"       => $link_id,
    "link_purpose"  => $purpose,
    "link_meta"     => [
        "notify_url" => "https://lovfly.com/webhook",
        "return_url" => $notify_url
    ]
];

// cURL request
$ch = curl_init();
curl_setopt_array($ch, [
    CURLOPT_URL            => $url,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CUSTOMREQUEST  => "POST",
    CURLOPT_POSTFIELDS     => json_encode($dataArr, JSON_UNESCAPED_SLASHES),
    CURLOPT_HTTPHEADER     => [
        "Content-Type: application/json",
        "x-api-version: $apiVersion",
        "x-client-id: $clientId",
        "x-client-secret: $clientSecret"
    ],
]);

$response = curl_exec($ch);
$error    = curl_error($ch);
curl_close($ch);

if ($error) {
    echo json_encode([
        "ResponseCode" => "500",
        "Result"       => "false",
        "ResponseMsg"  => "Payment API Error: " . $error
    ]);
    exit;
}

$res = json_decode($response, true);
if(isset($res['link_url'])) {
    echo json_encode([
        "ResponseCode" => "200",
        "Result"       => "true",
        "ResponseMsg"  => "Payment link created successfully!",
        "PaymentLink"  => $res['link_url'],
        "CashfreeRes"  => $res
    ]);
} else {
    echo json_encode([
        "ResponseCode" => "500",
        "Result"       => "false",
        "ResponseMsg"  => isset($res['message']) ? $res['message'] : "Payment API Failed",
        "CashfreeRes"  => $res
    ]);
}
