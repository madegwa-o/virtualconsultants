<?php
// check_payment.php - Check payment status for a booking
require_once 'config.php';

header('Content-Type: application/json');

$bookingRef = $_GET['ref'] ?? '';

if (empty($bookingRef)) {
    echo json_encode(['success' => false, 'message' => 'No booking reference provided']);
    exit;
}

$conn = getDBConnection();
if (!$conn) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

$stmt = $conn->prepare("SELECT status, mpesa_receipt, amount FROM bookings WHERE booking_ref = ?");
$stmt->bind_param("s", $bookingRef);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Booking not found']);
    $stmt->close();
    $conn->close();
    exit;
}

$booking = $result->fetch_assoc();
$stmt->close();
$conn->close();

// Return consistent status format
echo json_encode([
    'success' => true,
    'status' => $booking['status'], // 'completed', 'pending_payment', etc.
    'mpesa_receipt' => $booking['mpesa_receipt'],
    'amount' => $booking['amount']
]);
