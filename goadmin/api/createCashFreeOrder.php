<?php 
require dirname(dirname(__FILE__)) . '/inc/Connection.php';

header('Content-type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); 
    echo json_encode([
        "ResponseCode" => "405",
        "Result"       => "false",
        "ResponseMsg"  => "Only POST requests are allowed!"
    ]);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);



// Validate inputs
if (empty($data['name']) || empty($data['amount']) || empty($data['purpose']) || empty($data['phone']) || empty($data['id'])) {
    $returnArr = [
        "ResponseCode" => "401",
        "Result"       => "false",
        "ResponseMsg"  => "Missing required fields!"
        
    ];
    echo json_encode($returnArr);
    exit;
}

// Sanitize inputs
$customer_id  = (string) $data['id'];  // Force as string
$name    = strip_tags(mysqli_real_escape_string($dating, $data['name']));
$amount  = floatval($data['amount']);
$purpose = strip_tags(mysqli_real_escape_string($dating, $data['purpose']));
$rawPhone = $data['phone'];

// Remove all non-digit characters (keeps only numbers)
$cleanPhone = preg_replace('/\D/', '', $rawPhone);

// Optional: Remove country code if it starts with '91' and is longer than 10 digits
if (substr($cleanPhone, 0, 2) === '91' && strlen($cleanPhone) > 10) {
    $cleanPhone = substr($cleanPhone, 2);
}

// Final sanitization for SQL
$phone = mysqli_real_escape_string($dating, $cleanPhone);

// Cashfree API credentials
$clientId     = "101183094928124f17459282b090381101";   // TEST107018840fc6ad90d21d338bba4c48810701
$clientSecret = "cfsk_ma_prod_48709f3f18e58a3227396e326c50ed83_ad686ae7";  // cfsk_ma_test_f13c6b10bb4d1c86de875f5903077bee_edadb66f"
$apiVersion   = "2025-01-01"; // latest stable version
$url          = "https://api.cashfree.com/pg/orders";     // "https://sandbox.cashfree.com/pg/orders"; 

// Unique order_id
$order_id = "order_" . $phone . "_" . time();

// Build request payload
$orderData = [
    "order_id"       => $order_id,
    "order_currency" => "INR",
    "order_amount"   => $amount,
    "order_note"     => $purpose,
    "customer_details" => [
        "customer_id"    => $customer_id,   
        "customer_phone" => $phone,
        "customer_name"  => $name
    ],
    "order_meta" => [
        "return_url" => "https://lovfly.com/payment/thankyou?order_id={$order_id}",
        "notify_url" => "https://lovfly.com/webhook"
    ]
];

// cURL request
$ch = curl_init();
curl_setopt_array($ch, [
    CURLOPT_URL            => $url,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CUSTOMREQUEST  => "POST",
    CURLOPT_POSTFIELDS     => json_encode($orderData),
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

// Handle response
if ($error) {
    $returnArr = [
        "ResponseCode" => "500",
        "Result"       => "false",
        "ResponseMsg"  => "Payment API Error: " . $error
    ];
} else {
    $res = json_decode($response, true);

    if (!empty($res['payment_session_id'])) {
        // Success - frontend needs this ID for checkout
        $returnArr = [
            "ResponseCode"      => "200",
            "Result"            => "true",
            "ResponseMsg"       => "Order created successfully!",
            "OrderId"           => $order_id,
            "PaymentSessionId"  => $res['payment_session_id'],
            "CashfreeRes"       => $res
        ];
    } else {
        // API error
        $returnArr = [
            "ResponseCode" => "500",
            "Result"       => "false",
            "ResponseMsg"  => isset($res['message']) ? $res['message'] : "Payment API Failed",
            "CashfreeRes"  => $res
        ];
    }
}

echo json_encode($returnArr, JSON_PRETTY_PRINT);
