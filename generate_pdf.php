<?php
// generate_pdf.php - Generate PDF receipt using TCPDF
require_once 'config.php';

// Check if TCPDF is available, if not use simple HTML to PDF
$useTCPDF = file_exists('vendor/tecnickcom/tcpdf/tcpdf.php');

if ($useTCPDF) {
    require_once 'vendor/tecnickcom/tcpdf/tcpdf.php';
}

// Get booking reference
$bookingRef = $_GET['ref'] ?? '';

if (empty($bookingRef)) {
    die('Invalid request. No booking reference provided.');
}

// Fetch booking details
$conn = getDBConnection();
if (!$conn) {
    die('Database connection failed.');
}

$stmt = $conn->prepare("SELECT * FROM bookings WHERE booking_ref = ? AND status = 'completed'");
$stmt->bind_param("s", $bookingRef);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $stmt->close();
    $conn->close();
    die('Receipt not found or payment not completed.');
}

$booking = $result->fetch_assoc();
$stmt->close();
$conn->close();

// Service name mapping
$serviceNames = [
    'discovery'     => '15-Minute Discovery Call',
    'consultation'  => 'Full Tax Consultation (1 Hour)',
    'transactional' => 'Transactional Advisory Services',
    'brs'           => 'Business Registration Services (BRS)',
];

$serviceName = $serviceNames[$booking['service_type']] ?? ucfirst($booking['service_type']);

// Generate PDF using TCPDF if available
if ($useTCPDF) {
    generateTCPDF($booking, $serviceName);
} else {
    // Fallback: Use browser's print to PDF
    generateHTMLPDF($booking, $serviceName);
}

function generateTCPDF($booking, $serviceName) {
    // Create new PDF document
    $pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
    
    // Set document information
    $pdf->SetCreator('Virtual Tax Consultants');
    $pdf->SetAuthor('Virtual Tax Consultants');
    $pdf->SetTitle('Payment Receipt - ' . $booking['booking_ref']);
    $pdf->SetSubject('Payment Receipt');
    
    // Remove default header/footer
    $pdf->setPrintHeader(false);
    $pdf->setPrintFooter(false);
    
    // Set margins
    $pdf->SetMargins(15, 15, 15);
    $pdf->SetAutoPageBreak(TRUE, 15);
    
    // Add a page
    $pdf->AddPage();
    
    // Set font
    $pdf->SetFont('helvetica', '', 10);
    
    // Build HTML content
    $html = buildReceiptHTML($booking, $serviceName);
    
    // Output the HTML content
    $pdf->writeHTML($html, true, false, true, false, '');
    
    // Close and output PDF document
    $pdf->Output('VTA_Receipt_' . $booking['booking_ref'] . '.pdf', 'D');
}

function generateHTMLPDF($booking, $serviceName) {
    // Simple HTML to PDF conversion using browser
    header('Content-Type: text/html; charset=utf-8');
    
    echo '<!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <title>Receipt - ' . htmlspecialchars($booking['booking_ref']) . '</title>
        <style>
            body { font-family: Arial, sans-serif; margin: 20px; }
            .header { text-align: center; margin-bottom: 30px; border-bottom: 2px solid #003366; padding-bottom: 20px; }
            .company-name { font-size: 24px; font-weight: bold; color: #003366; }
            .success { color: #28a745; font-size: 18px; margin: 10px 0; }
            table { width: 100%; border-collapse: collapse; margin: 20px 0; }
            th { background: #f8f9fa; padding: 10px; text-align: left; border-bottom: 2px solid #003366; }
            td { padding: 10px; border-bottom: 1px solid #ddd; }
            .total { font-size: 18px; font-weight: bold; background: #f8f9fa; }
            .mpesa-box { background: #e8f8ee; padding: 15px; margin: 20px 0; border-left: 4px solid #28a745; }
            .footer { text-align: center; margin-top: 30px; padding-top: 20px; border-top: 1px solid #ddd; color: #666; font-size: 12px; }
        </style>
    </head>
    <body>
        ' . buildReceiptHTML($booking, $serviceName, false) . '
        <script>
            window.onload = function() {
                window.print();
                setTimeout(function() { window.close(); }, 100);
            }
        </script>
    </body>
    </html>';
}

function buildReceiptHTML($booking, $serviceName, $forPDF = true) {
    $html = '
    <div style="text-align: center; margin-bottom: 20px;">
        <h1 style="color: #003366; margin: 0;">Virtual Tax Consultants</h1>
        <p style="color: #666; margin: 5px 0;">Professional Tax Advisory Services</p>
        <p style="color: #666; margin: 5px 0;">Nairobi, Kenya | +254 117 179 045</p>
        <p style="color: #666; margin: 5px 0;">vta4virtualtaxconsultant@gmail.com</p>
        <p style="color: #28a745; font-size: 18px; font-weight: bold; margin-top: 15px;">✓ PAYMENT RECEIPT</p>
    </div>
    
    <table style="width: 100%; margin: 20px 0; border-collapse: collapse;">
        <tr style="background: #f8f9fa;">
            <th colspan="2" style="padding: 10px; text-align: left; border-bottom: 2px solid #003366;">CLIENT INFORMATION</th>
        </tr>
        <tr>
            <td style="padding: 8px; border-bottom: 1px solid #ddd; width: 40%;"><strong>Name:</strong></td>
            <td style="padding: 8px; border-bottom: 1px solid #ddd;">' . htmlspecialchars($booking['name']) . '</td>
        </tr>
        <tr>
            <td style="padding: 8px; border-bottom: 1px solid #ddd;"><strong>Email:</strong></td>
            <td style="padding: 8px; border-bottom: 1px solid #ddd;">' . htmlspecialchars($booking['email']) . '</td>
        </tr>
        <tr>
            <td style="padding: 8px; border-bottom: 1px solid #ddd;"><strong>Phone:</strong></td>
            <td style="padding: 8px; border-bottom: 1px solid #ddd;">' . htmlspecialchars($booking['phone']) . '</td>
        </tr>
    </table>
    
    <table style="width: 100%; margin: 20px 0; border-collapse: collapse;">
        <tr style="background: #f8f9fa;">
            <th colspan="2" style="padding: 10px; text-align: left; border-bottom: 2px solid #003366;">BOOKING DETAILS</th>
        </tr>
        <tr>
            <td style="padding: 8px; border-bottom: 1px solid #ddd; width: 40%;"><strong>Booking Reference:</strong></td>
            <td style="padding: 8px; border-bottom: 1px solid #ddd;">' . htmlspecialchars($booking['booking_ref']) . '</td>
        </tr>
        <tr>
            <td style="padding: 8px; border-bottom: 1px solid #ddd;"><strong>Service:</strong></td>
            <td style="padding: 8px; border-bottom: 1px solid #ddd;">' . htmlspecialchars($serviceName) . '</td>
        </tr>
        <tr>
            <td style="padding: 8px; border-bottom: 1px solid #ddd;"><strong>Appointment Date:</strong></td>
            <td style="padding: 8px; border-bottom: 1px solid #ddd;">' . date('d M Y', strtotime($booking['booking_date'])) . '</td>
        </tr>
        <tr>
            <td style="padding: 8px; border-bottom: 1px solid #ddd;"><strong>Appointment Time:</strong></td>
            <td style="padding: 8px; border-bottom: 1px solid #ddd;">' . date('h:i A', strtotime($booking['booking_time'])) . '</td>
        </tr>
        <tr>
            <td style="padding: 8px; border-bottom: 1px solid #ddd;"><strong>Booking Date:</strong></td>
            <td style="padding: 8px; border-bottom: 1px solid #ddd;">' . date('d M Y, h:i A', strtotime($booking['created_at'])) . '</td>
        </tr>
    </table>';
    
    if (!empty($booking['mpesa_receipt'])) {
        $html .= '
        <div style="background: #e8f8ee; padding: 15px; margin: 20px 0; border-left: 4px solid #28a745;">
            <h3 style="color: #28a745; margin: 0 0 10px 0;">M-Pesa Payment Confirmation</h3>
            <p style="margin: 5px 0;"><strong>Receipt Number:</strong> <span style="font-family: monospace; font-size: 14px;">' . htmlspecialchars($booking['mpesa_receipt']) . '</span></p>
            <p style="margin: 5px 0;"><strong>Payment Date:</strong> ' . date('d M Y, h:i A', strtotime($booking['updated_at'])) . '</p>
        </div>';
    }
    
    $html .= '
    <table style="width: 100%; margin: 20px 0; border-collapse: collapse;">
        <tr style="background: #f8f9fa;">
            <th colspan="2" style="padding: 10px; text-align: left; border-bottom: 2px solid #003366;">PAYMENT SUMMARY</th>
        </tr>
        <tr>
            <td style="padding: 8px; border-bottom: 1px solid #ddd;"><strong>Service Charge:</strong></td>
            <td style="padding: 8px; border-bottom: 1px solid #ddd; text-align: right;">KES ' . number_format($booking['amount'], 2) . '</td>
        </tr>
        <tr style="background: #f8f9fa;">
            <td style="padding: 12px; font-size: 16px;"><strong>TOTAL PAID:</strong></td>
            <td style="padding: 12px; text-align: right; font-size: 16px; font-weight: bold; color: #003366;">KES ' . number_format($booking['amount'], 2) . '</td>
        </tr>
    </table>
    
    <div style="text-align: center; margin-top: 40px; padding-top: 20px; border-top: 1px solid #ddd; color: #666; font-size: 12px;">
        <p><strong>Thank you for choosing Virtual Tax Consultants!</strong></p>
        <p>This is an official receipt for your payment. Please keep it for your records.</p>
        <p>For any queries, contact us at +254 117 179 045 or vta4virtualtaxconsultant@gmail.com</p>
        <p style="margin-top: 15px;">Generated on: ' . date('d M Y, h:i A') . '</p>
    </div>';
    
    return $html;
}
