<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require __DIR__ . '/../../vendor/autoload.php';
use Dompdf\Dompdf;

// -----------------------------
// READ JSON INPUT
// -----------------------------
$data = json_decode(file_get_contents("php://input"), true);

$recipientName   = $data['name'] ?? 'Default Name';
$recipientEmail  = $data['email'] ?? '';
$recipientPhone  = $data['phone'] ?? '+91 0000000000';
$invoiceId  = $data['invoice_Id'] ?? '';
$date            = date('d-M-Y');
$paymentMethod   = $data['payment_method'] ?? 'Unknown';


// Items from JSON
$itemsData = $data['items'] ?? [];

// -----------------------------
// GENERATE TABLE ROWS
// -----------------------------
$itemRows = '';
$grandTotal = 0;

foreach ($itemsData as $item) {
    $desc  = $item['desc'] ?? '';
    $qty   = $item['qty'] ?? '';
    $unit  = $item['unit'] ?? '';
    $total = $item['total'] ?? (($qty && $unit) ? $qty * $unit : 0);

    // Running total
    $grandTotal += is_numeric($total) ? $total : 0;


    $qtyFormatted   = ($qty !== '') ? $qty : '';
    $unitFormatted  = (is_numeric($unit)) ? number_format($unit, 2) : '';
    $totalFormatted = (is_numeric($total)) ? number_format($total, 2) : '';

    $itemRows .= "<tr>
        <td>{$desc}</td>
        <td class='text-right'>{$qtyFormatted}</td>
        <td class='text-right'>{$unitFormatted}</td>
        <td class='text-right'>{$totalFormatted}</td>
    </tr>";
}

// -----------------------------
// LOAD HTML TEMPLATE
// -----------------------------
$htmlPath = '/home/lovfly/public_html/invoice.html';
if (!file_exists($htmlPath)) {
    die("Invoice template not found at $htmlPath");
}
$html = file_get_contents($htmlPath);

$placeholders = [
    '{{recipientName}}' => $recipientName,
    '{{recipientEmail}}' => $recipientEmail,
    '{{recipientPhone}}' => $recipientPhone,
    '{{invoiceId}}' => $invoiceId,
    '{{date}}' => $date,
    '{{paymentMethod}}' => $paymentMethod,
    '{{items}}' => $itemRows,
    '{{grandTotal}}' => number_format($grandTotal, 2),

];
$html = str_replace(array_keys($placeholders), array_values($placeholders), $html);

// -----------------------------
// GENERATE PDF
// -----------------------------
$dompdf = new Dompdf();
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();
$pdfContent = $dompdf->output();
$filename = "invoice_{$invoiceId}.pdf";

// -----------------------------
// SEND EMAIL
// -----------------------------
$to = $recipientEmail;
$subject = "Invoice {$invoiceId}";
$message = "Dear {$recipientName},\n\nPlease find attached your invoice.\n\nRegards,\nLovfly Team";

$separator = md5(time());
$eol = "\r\n";

// Headers
$headers  = "From: Lovfly <info@lovfly.com>" . $eol;
$headers .= "Reply-To: info@lovfly.com" . $eol;
$headers .= "MIME-Version: 1.0" . $eol;
$headers .= "Content-Type: multipart/mixed; boundary=\"" . $separator . "\"" . $eol;

// Body
$body  = "--" . $separator . $eol;
$body .= "Content-Type: text/plain; charset=\"UTF-8\"" . $eol . $eol;
$body .= $message . $eol . $eol;

$body .= "--" . $separator . $eol;
$body .= "Content-Type: application/pdf; name=\"" . $filename . "\"" . $eol;
$body .= "Content-Transfer-Encoding: base64" . $eol;
$body .= "Content-Disposition: attachment; filename=\"" . $filename . "\"" . $eol . $eol;
$body .= chunk_split(base64_encode($pdfContent)) . $eol;
$body .= "--" . $separator . "--";

// Send mail
if (mail($to, $subject, $body, $headers)) {
    echo json_encode([
        "status" => "success",
        "message" => "Invoice sent successfully",
        "email" => $recipientEmail
    ]);
} else {
    echo json_encode([
        "status" => "error",
        "message" => "Failed to send invoice",
        "email" => $recipientEmail
    ]);
}

