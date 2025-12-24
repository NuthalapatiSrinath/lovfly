<?php
// === CONFIGURATION ===
$toEmail = 'chara2663n@gmail.com'; // Recipient
$invoiceData = [
    'invoice_id'     => 'INV-2025-009',
    'customer_name'  => 'Charan',
    'plan_name'      => 'Lovfly Premium Bundle',
    'amount'         => '4,999',
    'purchase_date'  => date('M d, Y')
];

// === HTML TEMPLATE ===
$invoiceHTML = '
<!DOCTYPE html>
<html>
<head>
  <meta charset="UTF-8">
  <title>Lovfly Invitation</title>
  <style>
    body {
      font-family: "Segoe UI", sans-serif;
      background-color: #f2f6fc;
      padding: 40px;
    }
    .card {
      max-width: 600px;
      margin: auto;
      background: #ffffff;
      padding: 40px;
      border-radius: 16px;
      box-shadow: 0 8px 20px rgba(0, 0, 0, 0.08);
      text-align: center;
      color: #333;
    }
    .logo {
      font-size: 28px;
      font-weight: bold;
      color: #4A90E2;
      margin-bottom: 20px;
    }
    .greeting {
      font-size: 20px;
      margin-bottom: 10px;
    }
    .message {
      font-size: 16px;
      margin-bottom: 30px;
    }
    .invoice-details {
      background-color: #f9f9f9;
      padding: 20px;
      border-radius: 10px;
      text-align: left;
      font-size: 15px;
      margin-bottom: 30px;
    }
    .footer {
      font-size: 12px;
      color: #888;
    }
  </style>
</head>
<body>
  <div class="card">
    <div class="logo">💙 Lovfly</div>
    <div class="greeting">Welcome aboard, {{customer_name}}!</div>
    <div class="message">
      You’ve just unlocked the <strong>{{plan_name}}</strong>.<br>
      We’re thrilled to have you with us.
    </div>
    <div class="invoice-details">
      <strong>Invoice ID:</strong> {{invoice_id}}<br>
      <strong>Amount Paid:</strong> ₹{{amount}}<br>
      <strong>Purchase Date:</strong> {{purchase_date}}
    </div>
    <div class="footer">
      Need help? Reach out to us at support@lovfly.com<br>
      Thank you for choosing Lovfly ✨
    </div>
  </div>
</body>
</html>';

// === REPLACE PLACEHOLDERS ===
foreach ($invoiceData as $key => $value) {
    $invoiceHTML = str_replace("{{{$key}}}", htmlspecialchars($value), $invoiceHTML);
}

// === EMAIL HEADERS ===
$subject = "🎉 Your Lovfly Premium Invitation";
$headers  = "MIME-Version: 1.0\r\n";
$headers .= "Content-type: text/html; charset=UTF-8\r\n";
$headers .= "From: support@lovfly.com\r\n";

// === SEND EMAIL ===
if (mail($toEmail, $subject, $invoiceHTML, $headers)) {
    echo "✅ Invitation-style invoice sent successfully.";
} else {
    echo "❌ Failed to send invoice email.";
}
?>