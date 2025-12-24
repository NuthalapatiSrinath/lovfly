<?php
require __DIR__ . '/../../vendor/autoload.php';
use Dompdf\Dompdf;
use Dompdf\Options;

// Receive webhook
$input = file_get_contents("php://input");
$data = json_decode($input, true);

// Log for debug
file_put_contents("cashfree_webhook_log.txt", $input.PHP_EOL, FILE_APPEND);

if ($data['data']['order']['status'] === "PAID") {
    $orderId = $data['data']['order']['order_id'];
    $amount  = $data['data']['order']['order_amount'];
    $name    = $data['data']['customer_details']['customer_name'] ?? "Customer";

    // ✅ Generate PDF Invoice
    $options = new Options();
    $options->set('isHtml5ParserEnabled', true);
    $options->set('isRemoteEnabled', true);

    $dompdf = new Dompdf($options);
    $html = "<h1>Invoice for Order $orderId</h1>
             <p>Name: $name</p>
             <p>Amount: ₹$amount</p>";

    $dompdf->loadHtml($html);
    $dompdf->setPaper('A4', 'portrait');
    $dompdf->render();

    // Save invoice file
    $filePath = "/home/lovfly/public_html/invoices/invoice_$orderId.pdf";
    file_put_contents($filePath, $dompdf->output());

    // Optionally: email invoice
    // mail($customerEmail, "Invoice", "Here is your invoice", $headers);
}

http_response_code(200);
?>
