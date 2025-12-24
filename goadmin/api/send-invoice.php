<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require '/home/lovfly/public_html/fpdf/fpdf.php';

// Get dynamic data
$recipientName  = $_POST['name'] ?? 'John Doe';
$recipientEmail = $_POST['email'] ?? 'recipient@example.com';
$planName       = $_POST['plan'] ?? 'Premium Plan';
$planCost       = $_POST['cost'] ?? 100;
$invoiceId      = rand(1000,9999);

// Generate PDF
$pdf = new FPDF();
$pdf->AddPage();

// --- Header ---
$pdf->SetFont('Arial','B',20);
$pdf->Cell(0,10,"Invoice #$invoiceId",0,1,'C');
$pdf->Ln(5);

// --- Recipient Info ---
$pdf->SetFont('Arial','',12);
$pdf->Cell(0,10,"Dear $recipientName,",0,1);
$pdf->Cell(0,10,"Thank you for your purchase. Here is your invoice:",0,1);
$pdf->Ln(10);

// --- Table for Plan ---
$tableWidth = 120; // Total width of table
$startX = ($pdf->GetPageWidth() - $tableWidth) / 2; // Center table

$pdf->SetFont('Arial','B',12);
$pdf->SetFillColor(200,200,200); // Light grey
$pdf->SetX($startX);
$pdf->Cell(80,10,'Plan Name',1,0,'C',true);
$pdf->Cell(40,10,'Cost',1,1,'C',true);

$pdf->SetFont('Arial','',12);
$pdf->SetX($startX);
$pdf->Cell(80,10,$planName,1,0,'C');
$pdf->Cell(40,10,"RS".$planCost,1,1,'C');

$pdf->Ln(10);
$pdf->Cell(0,10,"Email: $recipientEmail",0,1);

// PDF as string
$pdfContent = $pdf->Output('', 'S');
$filename = "invoice_$invoiceId.pdf";

// --- Send Email ---
$to = $recipientEmail;
$subject = "Invoice #$invoiceId";
$message = "Dear $recipientName,\n\nPlease find your invoice attached.";

$separator = md5(time());
$headers = "From: charanbasani20@gmail.com\r\n";
$headers .= "MIME-Version: 1.0\r\n";
$headers .= "Content-Type: multipart/mixed; boundary=\"$separator\"\r\n";

$body = "--$separator\r\n";
$body .= "Content-Type: text/plain; charset=\"UTF-8\"\r\n\r\n";
$body .= $message . "\r\n";
$body .= "--$separator\r\n";
$body .= "Content-Type: application/pdf; name=\"$filename\"\r\n";
$body .= "Content-Transfer-Encoding: base64\r\n";
$body .= "Content-Disposition: attachment; filename=\"$filename\"\r\n\r\n";
$body .= chunk_split(base64_encode($pdfContent));
$body .= "--$separator--";

// Send the email
if(mail($to, $subject, $body, $headers)){
    echo "✅ Invoice sent successfully!";
}else{
    echo "❌ Failed to send invoice!";
}
?>
