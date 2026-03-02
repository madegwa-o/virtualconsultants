<?php
// services.php - Dedicated services page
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

// Default services if database is empty
if (empty($services)) {
    $services = [
        ['service_key' => 'consultation', 'service_name' => 'Tax Consultation', 'description' => 'Personal and corporate tax planning, compliance, and advisory', 'icon' => 'fas fa-calculator', 'price' => 3000, 'price_label' => 'From KES 3,000'],
        ['service_key' => 'transactional', 'service_name' => 'Transactional Advisory', 'description' => 'M&A support, due diligence, and transaction structuring', 'icon' => 'fas fa-handshake', 'price' => 0, 'price_label' => 'Custom Quote'],
        ['service_key' => 'brs', 'service_name' => 'BRS Services', 'description' => 'Business Registration Services - company registration, compliance', 'icon' => 'fas fa-file-signature', 'price' => 5000, 'price_label' => 'From KES 5,000'],
        ['service_key' => 'discovery', 'service_name' => 'Discovery Call', 'description' => '15-minute initial consultation to discuss your needs', 'icon' => 'fas fa-clock', 'price' => 500, 'price_label' => 'KES 500']
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Our Services - Virtual Tax Consultants</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="header-footer.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <!-- Header will be injected by JavaScript -->
    
    <!-- Page Header -->
    <section class="page-header" style="background: linear-gradient(135deg, #003366, #004d99); padding: 80px 0; text-align: center; color: white;">
        <div class="container">
            <h1 style="font-size: 2.5rem; margin-bottom: 15px;">Our Professional Services</h1>
            <p style="font-size: 1.2rem; opacity: 0.9;">Comprehensive tax and business solutions tailored for you</p>
        </div>
    </section>

    <!-- Services Section -->
    <section id="services" class="services" style="padding: 80px 0;">
        <div class="container">
            <div class="services-grid">
                <?php foreach ($services as $service): ?>
                <div class="service-card">
                    <i class="<?= htmlspecialchars($service['icon']) ?>"></i>
                    <h3><?= htmlspecialchars($service['service_name']) ?></h3>
                    <p><?= htmlspecialchars($service['description']) ?></p>
                    <span class="price"><?= htmlspecialchars($service['price_label']) ?></span>
                    <a href="booking_page.php" class="btn btn-primary" style="margin-top: 20px; display: inline-block; text-decoration: none;">
                        Book Now
                    </a>
                </div>
                <?php endforeach; ?>
            </div>
            
            <div style="text-align: center; margin-top: 60px;">
                <h2 style="color: #003366; margin-bottom: 20px;">Ready to Get Started?</h2>
                <p style="font-size: 1.1rem; color: #6c757d; margin-bottom: 30px;">Book a consultation with our expert tax advisors today</p>
                <a href="booking_page.php" class="btn btn-primary" style="text-decoration: none; padding: 15px 40px; font-size: 1.1rem;">
                    <i class="fas fa-calendar-check"></i> Book Consultation
                </a>
            </div>
        </div>
    </section>

    <script src="header-footer.js?v=<?= time() ?>"></script>
</body>
</html>
