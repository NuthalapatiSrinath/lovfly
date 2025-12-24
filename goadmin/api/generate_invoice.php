<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require __DIR__ . '/../../vendor/autoload.php';
use Dompdf\Dompdf;
use Dompdf\Options;

// -----------------------------
// Dompdf Options
// -----------------------------
$options = new Options();
$options->set('isHtml5ParserEnabled', true);
$options->set('isRemoteEnabled', true); // Needed if using external images
$dompdf = new Dompdf($options);

// -----------------------------
// Path to HTML template
// -----------------------------
$htmlPath = '/home/lovfly/public_html/invoice12.html';
if (!file_exists($htmlPath)) {
    die("Invoice template not found at $htmlPath");
}
$html = file_get_contents($htmlPath);

// -----------------------------
// Read JSON POST data
// -----------------------------
$input = json_decode(file_get_contents("php://input"), true);

// Required fields with fallback defaults
$recipientName  = $input['name'] ?? 'Default Name';
$recipientEmail = $input['email'] ?? '';
$recipientPhone = $input['phone'] ?? '+91 0000000000';
$itemAmount     = $input['item_amount'] ?? 0;
$discount       = $input['discount'] ?? 0;
$paymentMode    = $input['payment_mode'] ?? 'Unknown';
$placeSupply    = $input['place_supply'] ?? 'Telangana, India';

// -----------------------------
// Calculations
// -----------------------------
$netAmount    = $itemAmount - $discount;
$taxableValue = round($netAmount / 1.18, 2);
$gstTotal     = round($netAmount - $taxableValue, 2);
$sgst = $cgst = $igst = 0;

if (stripos($placeSupply, "India") !== false) {
    $sgst = round($gstTotal / 2, 2);
    $cgst = round($gstTotal / 2, 2);
} else {
    $igst = $gstTotal;
}

$invoiceNo = 'INV-' . rand(1000, 9999);
$date      = date("d-M-Y");

// -----------------------------
// Replace placeholders in HTML
// -----------------------------
$dataForTemplate = [
    'name'            => $recipientName,
    'user_id'         => $input['user_id'] ?? 'N/A',
    'invoice_date'    => date("F j, Y"),
    'transaction_id'  => $input['transaction_id'] ?? 'N/A',
    'transaction_dt'  => date("F j, Y, g:i:s a"),
    'payment_mode'    => $paymentMode,
    'item_description'=> $input['item_description'] ?? 'Purchase',
    'item_amount'     => number_format($itemAmount, 2),
    'discount'        => number_format($discount, 2),
    'net_amount'      => number_format($netAmount, 2),
    'taxable_value'   => number_format($taxableValue, 2),
    'sgst'            => number_format($sgst, 2),
    'cgst'            => number_format($cgst, 2),
    'igst'            => number_format($igst, 2),
    'total_amount'    => number_format($netAmount, 2),
    'amount_words'    => convertNumberToWords($netAmount) . " Rupees Only",
    'place_supply'    => $placeSupply,
    'invoice_no'      => $invoiceNo
];

// Replace all placeholders
foreach ($dataForTemplate as $key => $value) {
    $html = str_replace('{{'.$key.'}}', $value, $html);
}

// -----------------------------
// Generate PDF
// -----------------------------
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();
$pdfContent = $dompdf->output();
$filename = "invoice_{$invoiceNo}.pdf";

// -----------------------------
// Send Email
// -----------------------------
$to = $recipientEmail;
$subject = "Invoice {$invoiceNo}";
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
if(mail($to, $subject, $body, $headers)) {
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

// -----------------------------
// Convert Number to Words
// -----------------------------
function convertNumberToWords($number) {
    $dictionary = [
        0=>'zero',1=>'one',2=>'two',3=>'three',4=>'four',5=>'five',6=>'six',7=>'seven',8=>'eight',9=>'nine',
        10=>'ten',11=>'eleven',12=>'twelve',13=>'thirteen',14=>'fourteen',15=>'fifteen',16=>'sixteen',17=>'seventeen',
        18=>'eighteen',19=>'nineteen',20=>'twenty',30=>'thirty',40=>'forty',50=>'fifty',60=>'sixty',70=>'seventy',
        80=>'eighty',90=>'ninety',100=>'hundred',1000=>'thousand',1000000=>'million',1000000000=>'billion'
    ];
    if (!is_numeric($number)) return false;
    if ($number<0) return 'negative '.convertNumberToWords(abs($number));
    if ($number<21) return $dictionary[$number];
    if ($number<100) { $t=(int)($number/10)*10; $u=$number%10; return $dictionary[$t].($u?'-'.$dictionary[$u]:''); }
    if ($number<1000) { $h=(int)($number/100); $r=$number%100; return $dictionary[$h].' hundred'.($r?' and '.convertNumberToWords($r):''); }
    $baseUnit = pow(1000,floor(log($number,1000))); $numBaseUnits=(int)($number/$baseUnit); $remainder=$number%$baseUnit;
    return convertNumberToWords($numBaseUnits).' '.$dictionary[$baseUnit].($remainder<100?' and ':' , ').($remainder?convertNumberToWords($remainder):'');
}
?>
