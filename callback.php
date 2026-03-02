<?php
// callback.php - Handle M-Pesa payment confirmation
require_once 'config.php';

// Log callback
$callbackData = file_get_contents('php://input');
$logFile = 'logs/callbacks_' . date('Y-m-d') . '.log';
file_put_contents($logFile, date('Y-m-d H:i:s') . ' - ' . $callbackData . PHP_EOL, FILE_APPEND);

// Parse callback
$data = json_decode($callbackData, true);

if (isset($data['Body']['stkCallback'])) {
    $callback = $data['Body']['stkCallback'];
    
    $resultCode = $callback['ResultCode'];
    $checkoutRequestID = $callback['CheckoutRequestID'];
    $resultDesc = $callback['ResultDesc'];
    
    if ($resultCode == 0) {
        // Payment successful
        $metadata = $callback['CallbackMetadata']['Item'];
        
        $amount = 0;
        $mpesaReceipt = '';
        $phoneNumber = '';
        $transactionDate = '';
        
        foreach ($metadata as $item) {
            switch ($item['Name']) {
                case 'Amount':
                    $amount = $item['Value'];
                    break;
                case 'MpesaReceiptNumber':
                    $mpesaReceipt = $item['Value'];
                    break;
                case 'PhoneNumber':
                    $phoneNumber = $item['Value'];
                    break;
                case 'TransactionDate':
                    $transactionDate = $item['Value'];
                    break;
            }
        }
        
        // Update database
        $conn = getDBConnection();
        if ($conn) {
            // Update bookings table
            $sql = "UPDATE bookings SET status = 'completed', mpesa_receipt = ?, 
                    updated_at = NOW() WHERE checkout_request_id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ss", $mpesaReceipt, $checkoutRequestID);
            
            if ($stmt->execute() && $stmt->affected_rows > 0) {
                // Get booking reference for receipt
                $getBooking = $conn->prepare("SELECT booking_ref, email, name FROM bookings WHERE checkout_request_id = ?");
                $getBooking->bind_param("s", $checkoutRequestID);
                $getBooking->execute();
                $result = $getBooking->get_result();
                
                if ($result->num_rows > 0) {
                    $booking = $result->fetch_assoc();
                    $bookingRef = $booking['booking_ref'];
                    
                    // Insert into mpesa_transactions table
                    $merchantRequestID = $callback['MerchantRequestID'] ?? '';
                    $transDateFormatted = null;
                    if (!empty($transactionDate)) {
                        // Convert M-Pesa date format (YYYYMMDDHHmmss) to MySQL datetime
                        $transDateFormatted = date('Y-m-d H:i:s', strtotime($transactionDate));
                    }
                    
                    $insertTrans = $conn->prepare("INSERT INTO mpesa_transactions 
                        (booking_ref, checkout_request_id, merchant_request_id, phone_number, amount, 
                         mpesa_receipt, transaction_date, result_code, result_desc, callback_data) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    
                    $insertTrans->bind_param("ssssdssiis", 
                        $bookingRef, 
                        $checkoutRequestID, 
                        $merchantRequestID,
                        $phoneNumber, 
                        $amount, 
                        $mpesaReceipt, 
                        $transDateFormatted,
                        $resultCode,
                        $resultDesc,
                        $callbackData
                    );
                    $insertTrans->execute();
                    $insertTrans->close();
                    
                    file_put_contents($logFile, 'SUCCESS: ' . $mpesaReceipt . ' | Booking: ' . $bookingRef . ' | Transaction ID: ' . $mpesaReceipt . PHP_EOL, FILE_APPEND);
                    
                    // Send receipt email (optional - uncomment to enable)
                    // require_once 'send_receipt_email.php';
                    // sendReceiptEmail($booking['email'], $booking['name'], $bookingRef, $mpesaReceipt);
                }
                $getBooking->close();
            }
            
            $stmt->close();
            $conn->close();
        }
        
        file_put_contents($logFile, 'Payment processed: ' . $mpesaReceipt . PHP_EOL, FILE_APPEND);
    }
}

// Always respond with success
header('Content-Type: application/json');
echo json_encode(['ResultCode' => 0, 'ResultDesc' => 'Success']);
?>