<?php
require('razorpay-php/Razorpay.php');
use Razorpay\Api\Api;

$input = file_get_contents('php://input');
$event = json_decode($input, true);

$webhookSecret = "YOUR_WEBHOOK_SECRET"; // same as in Razorpay Dashboard
$razorpaySignature = $_SERVER['HTTP_X_RAZORPAY_SIGNATURE'];

// Verify Razorpay signature
$expectedSignature = hash_hmac('sha256', $input, $webhookSecret);

if (hash_equals($expectedSignature, $razorpaySignature)) {

    $eventType = $event['event'];

    if ($eventType == 'payment.captured') {
        $payment = $event['payload']['payment']['entity'];
        $paymentId = $payment['id'];
        $orderId = $payment['order_id'];
        $amount = $payment['amount'];
        $email = $payment['email'];
        $status = $payment['status'];

        // ✅ Connect to database
        $conn = new mysqli("localhost", "db_user", "db_pass", "db_name");

        if ($conn->connect_error) {
            error_log("DB Connection Failed: " . $conn->connect_error);
            http_response_code(500);
            exit;
        }

        // ✅ Update payment status in your orders table
        $stmt = $conn->prepare("UPDATE orders SET payment_status=?, payment_id=? WHERE razorpay_order_id=?");
        $stmt->bind_param("sss", $status, $paymentId, $orderId);
        $stmt->execute();

        $stmt->close();
        $conn->close();

        http_response_code(200);
    } else if ($eventType == 'payment.failed') {
        // Optional: handle failed payments
        error_log("Payment failed: " . json_encode($event));
    }

} else {
    // Signature verification failed
    http_response_code(400);
    error_log("Invalid Razorpay signature");
}
?>
