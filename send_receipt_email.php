<?php
// send_receipt_email.php - Send receipt email to customer
require_once 'config.php';

function sendReceiptEmail($email, $name, $bookingRef, $mpesaReceipt = '') {
    $receiptUrl = 'https://' . $_SERVER['HTTP_HOST'] . '/receipt.php?ref=' . urlencode($bookingRef);
    $pdfUrl = 'https://' . $_SERVER['HTTP_HOST'] . '/generate_pdf.php?ref=' . urlencode($bookingRef);
    
    $subject = 'Payment Receipt - Virtual Tax Consultants';
    
    $message = '
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: #003366; color: white; padding: 20px; text-align: center; }
            .content { background: #f8f9fa; padding: 30px; }
            .success-box { background: #d4edda; border-left: 4px solid #28a745; padding: 15px; margin: 20px 0; }
            .button { display: inline-block; padding: 12px 30px; background: #ff6600; color: white; text-decoration: none; border-radius: 5px; margin: 10px 5px; }
            .footer { text-align: center; padding: 20px; color: #666; font-size: 12px; }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="header">
                <h1>Virtual Tax Consultants</h1>
                <p>Payment Confirmation</p>
            </div>
            
            <div class="content">
                <h2>Dear ' . htmlspecialchars($name) . ',</h2>
                
                <div class="success-box">
                    <strong>✓ Payment Successful!</strong><br>
                    Your booking has been confirmed.
                </div>
                
                <p><strong>Booking Reference:</strong> ' . htmlspecialchars($bookingRef) . '</p>
                ' . (!empty($mpesaReceipt) ? '<p><strong>M-Pesa Receipt:</strong> ' . htmlspecialchars($mpesaReceipt) . '</p>' : '') . '
                
                <p>Thank you for choosing Virtual Tax Consultants. Your payment has been received and your consultation is confirmed.</p>
                
                <div style="text-align: center; margin: 30px 0;">
                    <a href="' . $receiptUrl . '" class="button">View Receipt</a>
                    <a href="' . $pdfUrl . '" class="button">Download PDF</a>
                </div>
                
                <p><strong>What\'s Next?</strong></p>
                <ul>
                    <li>You will receive a confirmation call/email 24 hours before your appointment</li>
                    <li>Please arrive 5 minutes early for your consultation</li>
                    <li>Bring any relevant documents mentioned in your booking notes</li>
                </ul>
                
                <p>If you have any questions, please contact us:</p>
                <ul>
                    <li>Phone: +254 117 179 045</li>
                    <li>Email: vta4virtualtaxconsultant@gmail.com</li>
                </ul>
            </div>
            
            <div class="footer">
                <p>Virtual Tax Consultants - Professional Tax Advisory Services</p>
                <p>Nairobi, Kenya | Till Number: ' . TILL_NUMBER . '</p>
                <p>This is an automated email. Please do not reply directly to this message.</p>
            </div>
        </div>
    </body>
    </html>
    ';
    
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= "From: Virtual Tax Consultants <" . BUSINESS_EMAIL . ">" . "\r\n";
    $headers .= "Reply-To: " . BUSINESS_EMAIL . "\r\n";
    
    return mail($email, $subject, $message, $headers);
}

// If called directly with parameters
if (php_sapi_name() !== 'cli' && isset($_GET['ref'])) {
    $bookingRef = $_GET['ref'];
    
    $conn = getDBConnection();
    if ($conn) {
        $stmt = $conn->prepare("SELECT name, email, mpesa_receipt FROM bookings WHERE booking_ref = ? AND status = 'completed'");
        $stmt->bind_param("s", $bookingRef);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $booking = $result->fetch_assoc();
            
            if (sendReceiptEmail($booking['email'], $booking['name'], $bookingRef, $booking['mpesa_receipt'])) {
                echo json_encode(['success' => true, 'message' => 'Receipt email sent successfully']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to send email']);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'Booking not found or not completed']);
        }
        
        $stmt->close();
        $conn->close();
    }
}
?>
