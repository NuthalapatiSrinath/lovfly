<?php
require dirname(dirname(__FILE__)) . '/inc/Connection.php'; // your DB connection

header('Content-type: application/json');

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); 
    echo json_encode([
        "ResponseCode" => "405",
        "Result"       => "false",
        "ResponseMsg"  => "Only POST requests are allowed!"
    ]);
    exit;
}

// Get input JSON
$data = json_decode(file_get_contents('php://input'), true);

// Validate required fields
if (empty($data['name']) || empty($data['amount']) || empty($data['purpose']) || empty($data['phone']) || empty($data['id']) || empty($data['email'])) {
    echo json_encode([
        "ResponseCode" => "401",
        "Result"       => "false",
        "ResponseMsg"  => "Missing required fields!"
    ]);
    exit;
}

// Sanitize inputs
$customer_id  = (string) $data['id'];
$name         = strip_tags(mysqli_real_escape_string($dating, $data['name']));
$email        = filter_var($data['email'], FILTER_SANITIZE_EMAIL);
$amount       = floatval($data['amount']);
$purpose      = strip_tags(mysqli_real_escape_string($dating, $data['purpose']));

$rawPhone     = $data['phone'];
$cleanPhone   = preg_replace('/\D/', '', $rawPhone);
if (substr($cleanPhone, 0, 2) === '91' && strlen($cleanPhone) > 10) {
    $cleanPhone = substr($cleanPhone, 2);
}
$phone = mysqli_real_escape_string($dating, $cleanPhone);

// Razorpay API credentials
$keyId     = "rzp_live_RIG0sPZeoMaFNf";               //"rzp_test_RJj8CAcItRRhxE";
$keySecret = "0nbkaG6qc2BU6A7JfGNyRl7M";              //"jEeA5F5TXc6hZDy4MyR8Zmmm";
$url       = "https://api.razorpay.com/v1/orders";

// Convert amount to paise (Razorpay expects smallest currency unit)
$amount_in_paise = $amount * 100;

// Unique order_id for your system
$order_id = "order_" . $phone . "_" . time();

// Prepare order data
$orderData = [
    "amount"          => $amount_in_paise,
    "currency"        => "INR",
    "receipt"         => $order_id,
    "payment_capture" => 1, // auto capture
    "notes" => [
        "customer_id"    => $customer_id,
        "customer_name"  => $name,
        "customer_phone" => $phone,
        "customer_email" => $email,    // Added email
        "purpose"        => $purpose
    ]
];

// cURL request to Razorpay
$ch = curl_init();
curl_setopt_array($ch, [
    CURLOPT_URL            => $url,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => json_encode($orderData),
    CURLOPT_USERPWD        => $keyId . ":" . $keySecret, // Basic Auth
    CURLOPT_HTTPHEADER     => [
        "Content-Type: application/json"
    ],
]);

$response = curl_exec($ch);
$error    = curl_error($ch);
curl_close($ch);

// Handle response
if ($error) {
    $returnArr = [
        "ResponseCode" => "500",
        "Result"       => "false",
        "ResponseMsg"  => "Payment API Error: " . $error
    ];
} else {
    $res = json_decode($response, true);
    if (!empty($res['id'])) {
        $returnArr = [
            "ResponseCode"     => "200",
            "Result"           => "true",
            "ResponseMsg"      => "Order created successfully!",
            "OrderId"          => $order_id,
            "RazorpayOrderId"  => $res['id'],
            "RazorpayRes"      => $res
        ];
    } else {
        $returnArr = [
            "ResponseCode" => "500",
            "Result"       => "false",
            "ResponseMsg"  => isset($res['error']['description']) ? $res['error']['description'] : "Payment API Failed",
            "RazorpayRes"  => $res
        ];
    }
}

echo json_encode($returnArr, JSON_PRETTY_PRINT);
