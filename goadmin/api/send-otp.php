<?php
header('Content-Type: application/json');

// Read raw POST body
$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['email']) || !isset($input['otp'])) {
    echo json_encode(['status'=>'error','message'=>'Email or OTP missing']);
    exit;
}

$email = $input['email'];
$otp = $input['otp'];

$subject = "OTP Verification Code";
$message = "Hello,\nYour OTP is $otp.\nUse this code to complete your account verification.";
$headers = "From: Lovfly <info@lovfly.com>\r\n";
$headers .= "Reply-To: info@lovfly.com\r\n";
$headers .= "X-Mailer: PHP/" . phpversion();

if(mail($email, $subject, $message, $headers)) {
    echo json_encode(['status'=>'success','message'=>'OTP sent successfully']);
} else {
    echo json_encode(['status'=>'error','message'=>'Failed to send OTP']);
}
