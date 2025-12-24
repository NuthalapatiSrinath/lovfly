<?php
require dirname(dirname(__FILE__)) . '/inc/Connection.php';

header('Content-Type: application/json');

// Only POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        "ResponseCode" => "405",
        "Result" => "false",
        "ResponseMsg" => "Only POST requests are allowed!"
    ]);
    exit;
}

// Read input JSON
$data = json_decode(file_get_contents('php://input'), true);

// Validate required fields
$requiredFields = ['email','phone','amount','purpose','id'];
foreach ($requiredFields as $field) {
    if (empty($data[$field])) {
        echo json_encode([
            "ResponseCode"=>"401",
            "Result"=>"false",
            "ResponseMsg"=>"Missing required field: $field"
        ]);
        exit;
    }
}

// Sanitize
$email = filter_var($data['email'], FILTER_SANITIZE_EMAIL);
$phoneRaw = $data['phone'];
$phone = preg_replace('/\D/', '', $phoneRaw);
if(substr($phone,0,2)==='91' && strlen($phone)>10) $phone = substr($phone,2);
$phone = mysqli_real_escape_string($dating, $phone);

$amount = floatval($data['amount']);
$purpose = strip_tags(mysqli_real_escape_string($dating,$data['purpose']));
$customer_id = strip_tags(mysqli_real_escape_string($dating,$data['id']));
$name = $data['name'] ?? 'Customer';

// Cashfree credentials
$clientId     = "TEST107676022bdf9cdba7f0a71c81e420676701";
$clientSecret = "cfsk_ma_test_40c604310970b53b695df20e48cdb03d_fc532ac5";
$apiVersion   = "2025-01-01";
$order_id     = "order_".$phone."_".time();
$notify_url   = "https://web.lovfly.com/api/payment_webhook.php";

// Build Cashfree payload
$orderData = [
    "order_currency" => "INR",
    "order_amount"   => $amount,
    "order_note"     => $purpose,
    "customer_details" => [
        "customer_id" => $customer_id,
        "customer_phone" => $phone,
        "customer_name" => $name,
        "customer_email" => $email
    ],
    "order_meta" => [
        "return_url" => "https://lovfly.com/payment/thankyou?order_id={$order_id}",
        "notify_url" => $notify_url
    ]
];

// Call Cashfree API
$ch = curl_init("https://sandbox.cashfree.com/pg/orders");
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CUSTOMREQUEST => "POST",
    CURLOPT_POSTFIELDS => json_encode($orderData),
    CURLOPT_HTTPHEADER => [
        "Content-Type: application/json",
        "x-api-version: $apiVersion",
        "x-client-id: $clientId",
        "x-client-secret: $clientSecret"
    ]
]);
$response = curl_exec($ch);
$error = curl_error($ch);
curl_close($ch);

if($error){
    echo json_encode([
        "ResponseCode"=>"500",
        "Result"=>"false",
        "ResponseMsg"=>"Payment API Error: ".$error
    ], JSON_PRETTY_PRINT);
    exit;
}

$res = json_decode($response,true);
if(!empty($res['payment_session_id'])){
    echo json_encode([
        "ResponseCode"=>"200",
        "Result"=>"true",
        "ResponseMsg"=>"Order created successfully!",
        "OrderId"=>$order_id,
        "PaymentSessionId"=>$res['payment_session_id'],
        "CashfreeRes"=>$res
    ], JSON_PRETTY_PRINT);
} else {
    echo json_encode([
        "ResponseCode"=>"500",
        "Result"=>"false",
        "ResponseMsg"=>$res['message'] ?? "Payment API Failed",
        "CashfreeRes"=>$res
    ], JSON_PRETTY_PRINT);
}
