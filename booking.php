<?php
// booking.php - Process bookings with M-Pesa STK Push
require_once 'config.php';

// Redirect if accessed directly without POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: booking_page.php');
    exit;
}

// =============================================
// CORS Headers
// =============================================
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

// =============================================
// Save booking to database
// =============================================
function saveBookingToDB($bookingData) {
    $conn = getDBConnection();
    if (!$conn) return ['success' => false, 'message' => 'Database connection failed'];

    $sql = "INSERT INTO bookings 
            (booking_ref, name, phone, email, service_type, amount, amount_paid, balance, booking_date, booking_time, notes, document_path, status, created_at) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param(
        "ssssdddssssss",
        $bookingData['booking_ref'],
        $bookingData['name'],
        $bookingData['phone'],
        $bookingData['email'],
        $bookingData['service_type'],
        $bookingData['service_price'],
        $bookingData['amount_paid'],
        $bookingData['balance'],
        $bookingData['booking_date'],
        $bookingData['booking_time'],
        $bookingData['notes'],
        $bookingData['document'],
        $bookingData['status']
    );

    if ($stmt->execute()) {
        $id = $conn->insert_id;
        $stmt->close();
        $conn->close();
        return ['success' => true, 'booking_id' => $id];
    } else {
        $error = $stmt->error;
        $stmt->close();
        $conn->close();
        return ['success' => false, 'message' => 'DB Error: ' . $error];
    }
}

// ✅ FIX: Save checkout_request_id so callback can match the booking
function saveCheckoutRequestId($bookingRef, $checkoutRequestId) {
    $conn = getDBConnection();
    if (!$conn) return;
    $sql = "UPDATE bookings SET checkout_request_id = ? WHERE booking_ref = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $checkoutRequestId, $bookingRef);
    $stmt->execute();
    $stmt->close();
    $conn->close();
}

// =============================================
// Get M-Pesa Access Token
// =============================================
function getAccessToken() {
    $credentials = base64_encode(CONSUMER_KEY . ':' . CONSUMER_SECRET);
    $ch = curl_init(AUTH_URL);
    curl_setopt_array($ch, [
        CURLOPT_HTTPHEADER => ['Authorization: Basic ' . $credentials],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_TIMEOUT => 30,
    ]);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($curlError) {
        logTransaction('cURL Error getting token', ['error' => $curlError]);
        return null;
    }
    if ($httpCode !== 200) {
        logTransaction('Failed to get access token', ['http_code' => $httpCode, 'response' => $response]);
        return null;
    }

    $result = json_decode($response, true);
    return $result['access_token'] ?? null;
}

// =============================================
// Initiate STK Push
// =============================================
function stkPush($phone, $amount, $accountRef, $transactionDesc) {
    $token = getAccessToken();
    if (!$token) return ['success' => false, 'message' => 'Could not get M-Pesa access token. Check your credentials.'];

    // Format phone: 0712345678 → 254712345678
    $phone = preg_replace('/[^0-9]/', '', $phone);
    if (substr($phone, 0, 1) === '0') {
        $phone = '254' . substr($phone, 1);
    } elseif (substr($phone, 0, 3) !== '254') {
        $phone = '254' . $phone;
    }

    $timestamp = date('YmdHis');
    $password = base64_encode(BUSINESS_SHORTCODE . PASSKEY . $timestamp);

    $payload = [
        'BusinessShortCode' => BUSINESS_SHORTCODE,
        'Password'          => $password,
        'Timestamp'         => $timestamp,
        'TransactionType'   => TRANSACTION_TYPE,
        'Amount'            => (int) round($amount),
        'PartyA'            => $phone,
        'PartyB'            => BUSINESS_SHORTCODE,
        'PhoneNumber'       => $phone,
        'CallBackURL'       => CALLBACK_URL,
        'AccountReference'  => substr($accountRef, 0, 12),
        'TransactionDesc'   => substr($transactionDesc, 0, 13),
    ];

    logTransaction('STK Push Request', $payload);

    $ch = curl_init(STK_PUSH_URL);
    curl_setopt_array($ch, [
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . $token,
            'Content-Type: application/json',
        ],
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_TIMEOUT => 30,
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    logTransaction('STK Push Response', ['http_code' => $httpCode, 'response' => $response]);

    if ($curlError) return ['success' => false, 'message' => 'Network error: ' . $curlError];
    if ($httpCode !== 200) return ['success' => false, 'message' => 'STK Push failed (HTTP ' . $httpCode . '). Response: ' . $response];

    $result = json_decode($response, true);

    if (isset($result['ResponseCode']) && $result['ResponseCode'] === '0') {
        return [
            'success' => true,
            'checkout_request_id' => $result['CheckoutRequestID'] ?? ''
        ];
    }

    return [
        'success' => false,
        'message' => $result['errorMessage'] ?? ($result['ResultDesc'] ?? 'Failed to initiate payment. Please try again.')
    ];
}

// =============================================
// Handle File Upload
// =============================================
function handleFileUpload($file) {
    if ($file['error'] !== UPLOAD_ERR_OK) return ['success' => false, 'message' => 'File upload error'];
    if ($file['size'] > MAX_FILE_SIZE) return ['success' => false, 'message' => 'File too large (max 10MB)'];

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ALLOWED_EXTENSIONS)) return ['success' => false, 'message' => 'Invalid file type'];

    $filename = uniqid() . '_' . preg_replace('/[^a-zA-Z0-9.]/', '_', basename($file['name']));
    $uploadPath = 'uploads/' . $filename;

    if (move_uploaded_file($file['tmp_name'], $uploadPath)) return ['success' => true, 'path' => $uploadPath];
    return ['success' => false, 'message' => 'Failed to save file'];
}

// =============================================
// Main Handler
// =============================================
$input = $_POST;

// Validate required fields
$required = ['name', 'phone', 'email', 'service_type', 'booking_date', 'booking_time', 'payment_amount'];
foreach ($required as $field) {
    if (empty(trim($input[$field] ?? ''))) {
        echo json_encode(['success' => false, 'message' => "Missing required field: $field"]);
        exit;
    }
}

// Sanitize inputs
$name        = htmlspecialchars(trim($input['name']));
$phone       = trim($input['phone']);
$email       = filter_var(trim($input['email']), FILTER_VALIDATE_EMAIL);
$serviceType = trim($input['service_type']);
$date        = trim($input['booking_date']);
$time        = trim($input['booking_time']);
$notes       = htmlspecialchars(trim($input['notes'] ?? ''));
$paymentAmount = floatval($input['payment_amount']);

if (!$email) {
    echo json_encode(['success' => false, 'message' => 'Invalid email address']);
    exit;
}

if ($paymentAmount <= 0) {
    echo json_encode(['success' => false, 'message' => 'Payment amount must be greater than 0']);
    exit;
}

// Set amount based on service
// Get price from services table in database
$servicePrice = 0;
$conn = getDBConnection();

if ($conn) {
    // Try to get price from services table first
    $stmt = $conn->prepare("SELECT price FROM services WHERE service_key = ? AND is_active = 1");
    $stmt->bind_param("s", $serviceType);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $service = $result->fetch_assoc();
        $servicePrice = floatval($service['price']);
        logTransaction('Price from database', ['service' => $serviceType, 'price' => $servicePrice]);
    } else {
        // Fallback to hardcoded prices if service not found in database
        logTransaction('Service not found in database, using fallback', ['service' => $serviceType]);
        $amountMap = [
            'discovery'    => DISCOVERY_CALL_PRICE,
            'consultation' => FULL_CONSULTATION_PRICE,
            'transactional' => 0,
            'brs' => 0,
        ];
        $servicePrice = $amountMap[$serviceType] ?? 0;
    }
    
    $stmt->close();
    $conn->close();
}

// Calculate balance
$balance = max(0, $servicePrice - $paymentAmount);
$amount = $paymentAmount; // Amount to charge via M-Pesa

logTransaction('Payment calculation', [
    'service' => $serviceType, 
    'service_price' => $servicePrice,
    'payment_amount' => $paymentAmount,
    'balance' => $balance
]);

// Generate booking reference
$bookingRef = 'VTA' . date('Ymd') . strtoupper(substr(uniqid(), -4));

// Handle file upload
$documentPath = null;
if (!empty($_FILES['document']) && $_FILES['document']['error'] !== UPLOAD_ERR_NO_FILE) {
    $upload = handleFileUpload($_FILES['document']);
    if (!$upload['success']) {
        echo json_encode($upload);
        exit;
    }
    $documentPath = $upload['path'];
}

// Save booking to DB
$bookingData = [
    'booking_ref'   => $bookingRef,
    'name'          => $name,
    'phone'         => $phone,
    'email'         => $email,
    'service_type'  => $serviceType,
    'service_price' => $servicePrice,
    'amount_paid'   => $amount,
    'balance'       => $balance,
    'booking_date'  => $date,
    'booking_time'  => $time,
    'notes'         => $notes,
    'document'      => $documentPath,
    'status'        => ($amount > 0) ? (($balance > 0) ? 'partial_payment' : 'pending_payment') : 'pending_confirmation',
];

$dbResult = saveBookingToDB($bookingData);
if (!$dbResult['success']) {
    echo json_encode(['success' => false, 'message' => 'Failed to save booking: ' . $dbResult['message']]);
    exit;
}

logTransaction('Booking Saved', ['ref' => $bookingRef, 'service' => $serviceType]);

// Custom quote services — no payment needed
if ($amount == 0) {
    logTransaction('Custom quote service - no payment', ['service' => $serviceType, 'amount' => $amount]);
    echo json_encode([
        'success'     => true,
        'message'     => 'Booking received! We will contact you shortly with a custom quote.',
        'booking_ref' => $bookingRef,
    ]);
    exit;
}

logTransaction('Initiating STK Push', ['service' => $serviceType, 'amount' => $amount, 'phone' => $phone]);

// Initiate M-Pesa STK Push
$serviceName  = $serviceType === 'discovery' ? 'DiscovCall' : 'Consult';
$payResult    = stkPush($phone, $amount, $bookingRef, $serviceName);

if ($payResult['success']) {
    // ✅ FIX: Store checkout_request_id so callback can update the right booking
    saveCheckoutRequestId($bookingRef, $payResult['checkout_request_id']);

    echo json_encode([
        'success'             => true,
        'message'             => 'M-Pesa prompt sent to ' . $phone . '. Enter your PIN to complete payment.',
        'booking_ref'         => $bookingRef,
        'checkout_request_id' => $payResult['checkout_request_id'],
        'receipt_url'         => 'receipt.php?ref=' . urlencode($bookingRef),
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => $payResult['message'],
    ]);
}
?>