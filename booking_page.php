<?php
// booking_page.php - Dynamic booking page loading services from database
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// Prevent caching
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

require_once 'config.php';

// Load active services
$services = [];
$conn = getDBConnection();
if ($conn) {
    $result = $conn->query("SELECT * FROM services WHERE is_active = 1 ORDER BY display_order ASC, id ASC");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $services[] = $row;
        }
    }
    $conn->close();
}

// If no services in database, use defaults
if (empty($services)) {
    $services = [
        ['service_key' => 'discovery', 'service_name' => '15-min Discovery Call', 'price' => 500, 'price_label' => 'KES 500'],
        ['service_key' => 'consultation', 'service_name' => 'Full Consultation', 'price' => 3000, 'price_label' => 'KES 3,000/hour'],
        ['service_key' => 'transactional', 'service_name' => 'Transactional Advisory', 'price' => 0, 'price_label' => 'Custom Quote'],
        ['service_key' => 'brs', 'service_name' => 'BRS Services', 'price' => 0, 'price_label' => 'Custom Quote']
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Consultation - Virtual Tax Consultants</title>
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- FullCalendar -->
    <link href="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.css" rel="stylesheet">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="header-footer.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <!-- Header will be injected by JavaScript -->

    <!-- Page Header -->
    <section class="page-header" style="background: linear-gradient(135deg, #003366, #004d99);">
        <div class="container">
            <h1>Book a Consultation</h1>
            <p>Schedule your session with our tax experts</p>
        </div>
    </section>

    <!-- Booking Section -->
    <section class="booking" style="padding: 60px 0;">
        <div class="container">
            <div class="booking-container">
                <div class="calendar-container">
                    <div id="calendar"></div>
                </div>
                
                <div class="booking-form-container">
                  <form id="bookingForm" enctype="multipart/form-data" method="POST">
                        <h3>Your Details</h3>
                        
                        <div class="form-group">
                            <label for="name">Full Name *</label>
                            <input type="text" id="name" name="name" required placeholder="Wanjiku Kamau">
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="phone">Phone Number *</label>
                                <input type="tel" id="phone" name="phone" required placeholder="0712345678">
                                <small>M-Pesa registered number</small>
                            </div>
                            
                            <div class="form-group">
                                <label for="email">Email *</label>
                                <input type="email" id="email" name="email" required placeholder="wanjiku@example.com">
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="service_type">Service Type *</label>
                            <select id="service_type" name="service_type" required>
                                <option value="">Select a service</option>
                                <?php foreach ($services as $service): ?>
                                    <option value="<?= htmlspecialchars($service['service_key']) ?>" data-price="<?= $service['price'] ?>">
                                        <?= htmlspecialchars($service['service_name']) ?> (<?= htmlspecialchars($service['price_label']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="payment_amount">Amount to Pay (KES) *</label>
                            <input type="number" id="payment_amount" name="payment_amount" min="1" step="0.01" placeholder="Enter amount" required>
                            <small id="amountHelper" style="color: #666;">Full service price will be shown after selecting service</small>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="booking_date">Preferred Date *</label>
                                <input type="date" id="booking_date" name="booking_date" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="booking_time">Preferred Time *</label>
                                <input type="time" id="booking_time" name="booking_time" required>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="notes">Additional Notes</label>
                            <textarea id="notes" name="notes" rows="3" placeholder="Brief description of your inquiry..."></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label for="document">Upload Supporting Documents (optional)</label>
                            <input type="file" id="document" name="document" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png">
                            <small>Max 10MB (PDF, DOC, JPG, PNG)</small>
                        </div>
                        
                        <div class="payment-summary">
                            <h4>Payment Summary</h4>
                            <div class="summary-row">
                                <span>Service:</span>
                                <span id="selectedService">-</span>
                            </div>
                            <div class="summary-row">
                                <span>Service Price:</span>
                                <span id="servicePriceDisplay">-</span>
                            </div>
                            <div class="summary-row" style="border-top: 2px solid #ddd; padding-top: 10px; margin-top: 10px;">
                                <span><strong>Amount to Pay:</strong></span>
                                <span id="amountDisplay" style="color: #28a745; font-weight: 700; font-size: 1.2rem;">-</span>
                            </div>
                            <div class="summary-row" id="balanceRow" style="display: none; color: #ff6600;">
                                <span>Balance Remaining:</span>
                                <span id="balanceDisplay">-</span>
                            </div>
                            <div class="summary-row">
                                <span>Payment Method:</span>
                                <span><i class="fas fa-mobile-alt"></i> M-Pesa</span>
                            </div>
                        </div>
                        
                        <button type="submit" class="btn btn-primary btn-block" id="submitBtn">
                            <i class="fas fa-lock"></i> Book & Pay with M-Pesa
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </section>

    <!-- Modal -->
    <div id="paymentModal" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <div id="modalContent"></div>
        </div>
    </div>

    <!-- Scripts -->
    <script>
        // Service pricing data from database
        const servicePricing = {
            <?php foreach ($services as $service): ?>
            '<?= $service['service_key'] ?>': {
                name: '<?= addslashes($service['service_name']) ?>',
                amount: '<?= $service['price_label'] ?>',
                price: <?= $service['price'] ?>
            },
            <?php endforeach; ?>
        };
        console.log('[BOOKING] Service pricing loaded:', servicePricing);
    </script>
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.js"></script>
    <script src="header-footer.js?v=<?= time() ?>"></script>
    <script src="script.js?v=<?= time() ?>"></script>
    <script>
        // Ensure script.js loaded
        console.log('[BOOKING] All scripts loaded');
    </script>
</body>
</html>
