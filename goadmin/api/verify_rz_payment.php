<?php
require dirname(dirname(__FILE__)) . '/inc/Connection.php';

header('Content-type: application/json');

$data = json_decode(file_get_contents('php://input'), true);

// Check required fields
if (empty($data['rz_payment_id']) || empty($data['rz_order_id']) || empty($data['rz_signature'])) {
    echo json_encode([
        "ResponseCode" => "401",
        "Result" => "false",
        "ResponseMsg" => "Missing required fields!"
    ]);
    exit;
}

// Razorpay secret
$keySecret = "0nbkaG6qc2BU6A7JfGNyRl7M";

// Correct mapping
$payment_id = $data['rz_payment_id'];
$order_id   = $data['rz_order_id'];
$signature  = $data['rz_signature'];

// Generate expected signature
$generated_signature = hash_hmac('sha256', $order_id . "|" . $payment_id, $keySecret);

// Compare signatures safely
if (hash_equals($generated_signature, $signature)) {
    $returnArr = [
        "ResponseCode" => "200",
        "Result" => "true",
        "ResponseMsg" => "Payment verified successfully!",
        "PaymentId" => $payment_id,
        "OrderId" => $order_id
    ];
} else {
    $returnArr = [
        "ResponseCode" => "400",
        "Result" => "false",
        "ResponseMsg" => "Invalid payment signature!"
    ];
}

echo json_encode($returnArr, JSON_PRETTY_PRINT);
