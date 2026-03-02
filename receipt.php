<?php
// receipt.php - Display and download payment receipt
require_once 'config.php';

// Get booking reference from URL
$bookingRef = $_GET['ref'] ?? '';

if (empty($bookingRef)) {
    die('Invalid receipt request. No booking reference provided.');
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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Receipt - <?= htmlspecialchars($booking['booking_ref']) ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #003366;
            --secondary: #ff6600;
            --success: #28a745;
            --light: #f8f9fa;
            --dark: #1a1a1a;
        }
        
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, var(--primary), #004d99);
            min-height: 100vh;
            padding: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .receipt-container {
            background: white;
            max-width: 800px;
            width: 100%;
            border-radius: 15px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            overflow: hidden;
        }
        
        .receipt-header {
            background: var(--primary);
            color: white;
            padding: 30px;
            text-align: center;
            position: relative;
        }
        
        .success-badge {
            background: var(--success);
            width: 80px;
            height: 80px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            font-size: 2.5rem;
        }
        
        .receipt-header h1 {
            font-size: 1.8rem;
            margin-bottom: 10px;
        }
        
        .receipt-header p {
            opacity: 0.9;
            font-size: 1rem;
        }
        
        .receipt-body {
            padding: 40px;
        }
        
        .company-info {
            text-align: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid var(--light);
        }
        
        .company-logo {
            font-size: 2rem;
            color: var(--primary);
            font-weight: 700;
            margin-bottom: 5px;
        }
        
        .company-logo span {
            color: var(--secondary);
        }
        
        .company-details {
            color: #666;
            font-size: 0.9rem;
            line-height: 1.6;
        }
        
        .receipt-details {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .detail-section h3 {
            color: var(--primary);
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 15px;
            font-weight: 600;
        }
        
        .detail-row {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .detail-label {
            color: #666;
            font-size: 0.9rem;
        }
        
        .detail-value {
            color: var(--dark);
            font-weight: 500;
            text-align: right;
        }
        
        .payment-summary {
            background: var(--light);
            padding: 25px;
            border-radius: 10px;
            margin-bottom: 30px;
        }
        
        .payment-summary h3 {
            color: var(--primary);
            margin-bottom: 15px;
            font-size: 1.1rem;
        }
        
        .summary-row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            font-size: 0.95rem;
        }
        
        .summary-row.total {
            border-top: 2px solid var(--primary);
            margin-top: 10px;
            padding-top: 15px;
            font-size: 1.3rem;
            font-weight: 700;
            color: var(--primary);
        }
        
        .mpesa-info {
            background: #e8f8ee;
            border-left: 4px solid var(--success);
            padding: 20px;
            border-radius: 5px;
            margin-bottom: 30px;
        }
        
        .mpesa-info h4 {
            color: var(--success);
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .mpesa-receipt {
            font-family: monospace;
            font-size: 1.1rem;
            font-weight: 700;
            color: var(--dark);
            letter-spacing: 1px;
        }
        
        .action-buttons {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin-top: 30px;
        }
        
        .btn {
            padding: 12px 30px;
            border: none;
            border-radius: 8px;
            font-family: inherit;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            transition: all 0.3s;
        }
        
        .btn-primary {
            background: var(--secondary);
            color: white;
        }
        
        .btn-primary:hover {
            background: #e65c00;
            transform: translateY(-2px);
        }
        
        .btn-secondary {
            background: white;
            color: var(--primary);
            border: 2px solid var(--primary);
        }
        
        .btn-secondary:hover {
            background: var(--primary);
            color: white;
        }
        
        .receipt-footer {
            text-align: center;
            padding: 20px;
            background: var(--light);
            color: #666;
            font-size: 0.85rem;
        }
        
        .receipt-footer p {
            margin: 5px 0;
        }
        
        @media print {
            body {
                background: white;
                padding: 0;
            }
            
            .receipt-container {
                box-shadow: none;
                max-width: 100%;
            }
            
            .action-buttons {
                display: none;
            }
        }
        
        @media (max-width: 768px) {
            .receipt-details {
                grid-template-columns: 1fr;
            }
            
            .action-buttons {
                flex-direction: column;
            }
            
            .btn {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <div class="receipt-container">
        <!-- Header -->
        <div class="receipt-header">
            <div class="success-badge">
                <i class="fas fa-check"></i>
            </div>
            <h1>Payment Successful!</h1>
            <p>Your booking has been confirmed</p>
        </div>
        
        <!-- Body -->
        <div class="receipt-body">
            <!-- Company Info -->
            <div class="company-info">
                <div class="company-logo">V<span>TA</span></div>
                <div class="company-details">
                    <strong>Virtual Tax Consultants</strong><br>
                    Professional Tax Advisory Services<br>
                    Nairobi, Kenya<br>
                    Phone: +254 117 179 045<br>
                    Email: vta4virtualtaxconsultant@gmail.com<br>
                    Till Number: <?= TILL_NUMBER ?>
                </div>
            </div>
            
            <!-- Receipt Details -->
            <div class="receipt-details">
                <!-- Client Information -->
                <div class="detail-section">
                    <h3>Client Information</h3>
                    <div class="detail-row">
                        <span class="detail-label">Name:</span>
                        <span class="detail-value"><?= htmlspecialchars($booking['name']) ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Email:</span>
                        <span class="detail-value"><?= htmlspecialchars($booking['email']) ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Phone:</span>
                        <span class="detail-value"><?= htmlspecialchars($booking['phone']) ?></span>
                    </div>
                </div>
                
                <!-- Booking Information -->
                <div class="detail-section">
                    <h3>Booking Information</h3>
                    <div class="detail-row">
                        <span class="detail-label">Booking Ref:</span>
                        <span class="detail-value"><?= htmlspecialchars($booking['booking_ref']) ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Date:</span>
                        <span class="detail-value"><?= date('d M Y', strtotime($booking['booking_date'])) ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Time:</span>
                        <span class="detail-value"><?= date('h:i A', strtotime($booking['booking_time'])) ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Booked On:</span>
                        <span class="detail-value"><?= date('d M Y, h:i A', strtotime($booking['created_at'])) ?></span>
                    </div>
                </div>
            </div>
            
            <!-- M-Pesa Payment Info -->
            <?php if (!empty($booking['mpesa_receipt'])): ?>
            <div class="mpesa-info">
                <h4>
                    <i class="fas fa-mobile-alt"></i>
                    M-Pesa Payment Confirmation
                </h4>
                <div class="detail-row">
                    <span class="detail-label">Receipt Number:</span>
                    <span class="mpesa-receipt"><?= htmlspecialchars($booking['mpesa_receipt']) ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Payment Date:</span>
                    <span class="detail-value"><?= date('d M Y, h:i A', strtotime($booking['updated_at'])) ?></span>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Payment Summary -->
            <div class="payment-summary">
                <h3>Payment Summary</h3>
                <div class="summary-row">
                    <span>Service:</span>
                    <span><?= htmlspecialchars($serviceName) ?></span>
                </div>
                <?php if (!empty($booking['notes'])): ?>
                <div class="summary-row">
                    <span>Notes:</span>
                    <span style="text-align: right; max-width: 60%;"><?= htmlspecialchars($booking['notes']) ?></span>
                </div>
                <?php endif; ?>
                <div class="summary-row total">
                    <span>Total Paid:</span>
                    <span>KES <?= number_format($booking['amount'], 2) ?></span>
                </div>
            </div>
            
            <!-- Action Buttons -->
            <div class="action-buttons">
                <a href="generate_pdf.php?ref=<?= urlencode($booking['booking_ref']) ?>" class="btn btn-primary">
                    <i class="fas fa-download"></i> Download PDF
                </a>
                <button onclick="window.print()" class="btn btn-secondary">
                    <i class="fas fa-print"></i> Print Receipt
                </button>
                <a href="index.php" class="btn btn-secondary">
                    <i class="fas fa-home"></i> Back to Home
                </a>
            </div>
        </div>
        
        <!-- Footer -->
        <div class="receipt-footer">
            <p><strong>Thank you for choosing Virtual Tax Consultants!</strong></p>
            <p>This is an official receipt for your payment. Please keep it for your records.</p>
            <p>For any queries, contact us at +254 117 179 045 or vta4virtualtaxconsultant@gmail.com</p>
        </div>
    </div>
</body>
</html>
