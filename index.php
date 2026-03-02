<?php
// index.php - Dynamic homepage loading content from database
error_reporting(E_ALL);
ini_set('display_errors', 0); // Don't display errors to users
ini_set('log_errors', 1);

// Prevent caching
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

require_once 'config.php';

// Load settings with defaults
$settings = [
    'hero_title' => 'Expert Tax Consultation in Kenya',
    'hero_subtitle' => 'Professional tax advisory, transactional services, and BRS solutions tailored for your business',
    'stat_clients' => '100+',
    'stat_clients_label' => 'Happy Clients',
    'stat_cert' => 'CPA-K',
    'stat_cert_label' => 'Certified Professionals',
    'stat_support' => '24/7',
    'stat_support_label' => 'Support Available'
];

$conn = getDBConnection();
if ($conn) {
    $result = $conn->query("SELECT setting_key, setting_value FROM settings");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
    }
}

// Load active services with defaults
$services = [];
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
        [
            'service_key' => 'consultation',
            'service_name' => 'Tax Consultation',
            'description' => 'Personal and corporate tax planning, compliance, and advisory',
            'icon' => 'fas fa-calculator',
            'price' => 3000,
            'price_label' => 'From KES 3,000'
        ],
        [
            'service_key' => 'transactional',
            'service_name' => 'Transactional Advisory',
            'description' => 'M&A support, due diligence, and transaction structuring',
            'icon' => 'fas fa-handshake',
            'price' => 0,
            'price_label' => 'Custom Quote'
        ],
        [
            'service_key' => 'brs',
            'service_name' => 'BRS Services',
            'description' => 'Business Registration Services - company registration, compliance',
            'icon' => 'fas fa-file-signature',
            'price' => 5000,
            'price_label' => 'From KES 5,000'
        ],
        [
            'service_key' => 'discovery',
            'service_name' => 'Discovery Call',
            'description' => '15-minute initial consultation to discuss your needs',
            'icon' => 'fas fa-clock',
            'price' => 500,
            'price_label' => 'KES 500'
        ]
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($settings['hero_title'] ?? 'Virtual Tax Consultants') ?> - Professional Tax Advisory Services</title>
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="header-footer.css">
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="homepage-enhancements.css?v=<?= time() ?>">
</head>
<body>
    <!-- Header will be injected by JavaScript -->
    
    <!-- Hero Section with Slider -->
    <section id="home" class="hero-slider" style="position: relative; min-height: 600px; overflow: hidden;">
        <!-- Slider Container -->
        <div class="slider-container" style="position: relative; width: 100%; height: 600px;">
            <!-- Slide 1 -->
            <div class="slide active" style="position: absolute; width: 100%; height: 100%; background: linear-gradient(135deg, rgba(0,51,102,0.85), rgba(0,77,153,0.75)), url('vat1.jpg') center/cover; opacity: 1; transition: opacity 1s ease-in-out;">
                <div class="container" style="height: 100%; display: flex; align-items: center;">
                    <div class="hero-content" style="max-width: 700px; z-index: 10;">
                        <h1 style="font-size: 3rem; color: white; margin-bottom: 20px; line-height: 1.2; animation: fadeInUp 1s ease-out;"><?= htmlspecialchars($settings['hero_title']) ?></h1>
                        <p style="font-size: 1.3rem; color: rgba(255,255,255,0.95); margin-bottom: 30px; animation: fadeInUp 1s ease-out 0.2s; animation-fill-mode: both;"><?= htmlspecialchars($settings['hero_subtitle']) ?></p>
                        <div class="hero-buttons" style="animation: fadeInUp 1s ease-out 0.4s; animation-fill-mode: both;">
                            <a href="booking_page.php" class="btn btn-primary" style="padding: 15px 35px; font-size: 1.1rem; text-decoration: none;">Book Discovery Call</a>
                            <a href="services.php" class="btn btn-secondary" style="padding: 15px 35px; font-size: 1.1rem; background: white; color: #003366; text-decoration: none;">Our Services</a>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Slide 2 -->
            <div class="slide" style="position: absolute; width: 100%; height: 100%; background: linear-gradient(135deg, rgba(0,51,102,0.85), rgba(0,77,153,0.75)), url('vat2.jpg') center/cover; opacity: 0; transition: opacity 1s ease-in-out;">
                <div class="container" style="height: 100%; display: flex; align-items: center;">
                    <div class="hero-content" style="max-width: 700px; z-index: 10;">
                        <h1 style="font-size: 3rem; color: white; margin-bottom: 20px; line-height: 1.2;">Professional Tax Advisory</h1>
                        <p style="font-size: 1.3rem; color: rgba(255,255,255,0.95); margin-bottom: 30px;">Comprehensive tax planning and compliance solutions for businesses and individuals</p>
                        <div class="hero-buttons">
                            <a href="booking_page.php" class="btn btn-primary" style="padding: 15px 35px; font-size: 1.1rem; text-decoration: none;">Get Started</a>
                            <a href="contact.php" class="btn btn-secondary" style="padding: 15px 35px; font-size: 1.1rem; background: white; color: #003366; text-decoration: none;">Contact Us</a>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Slide 3 -->
            <div class="slide" style="position: absolute; width: 100%; height: 100%; background: linear-gradient(135deg, rgba(0,51,102,0.85), rgba(0,77,153,0.75)), url('vat3.jpg') center/cover; opacity: 0; transition: opacity 1s ease-in-out;">
                <div class="container" style="height: 100%; display: flex; align-items: center;">
                    <div class="hero-content" style="max-width: 700px; z-index: 10;">
                        <h1 style="font-size: 3rem; color: white; margin-bottom: 20px; line-height: 1.2;">CPA-K Certified Experts</h1>
                        <p style="font-size: 1.3rem; color: rgba(255,255,255,0.95); margin-bottom: 30px;">Trusted by 100+ businesses across Kenya for expert tax consultation and advisory</p>
                        <div class="hero-buttons">
                            <a href="services.php" class="btn btn-primary" style="padding: 15px 35px; font-size: 1.1rem; text-decoration: none;">View Services</a>
                            <a href="booking_page.php" class="btn btn-secondary" style="padding: 15px 35px; font-size: 1.1rem; background: white; color: #003366; text-decoration: none;">Book Now</a>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Slider Navigation -->
            <div class="slider-nav" style="position: absolute; bottom: 30px; left: 50%; transform: translateX(-50%); z-index: 20; display: flex; gap: 15px;">
                <button class="slider-dot active" onclick="goToSlide(0)" style="width: 12px; height: 12px; border-radius: 50%; background: white; border: none; cursor: pointer; transition: all 0.3s;"></button>
                <button class="slider-dot" onclick="goToSlide(1)" style="width: 12px; height: 12px; border-radius: 50%; background: rgba(255,255,255,0.5); border: none; cursor: pointer; transition: all 0.3s;"></button>
                <button class="slider-dot" onclick="goToSlide(2)" style="width: 12px; height: 12px; border-radius: 50%; background: rgba(255,255,255,0.5); border: none; cursor: pointer; transition: all 0.3s;"></button>
            </div>
            
            <!-- Slider Arrows -->
            <button class="slider-arrow prev" onclick="prevSlide()" style="position: absolute; left: 20px; top: 50%; transform: translateY(-50%); z-index: 20; background: rgba(255,255,255,0.2); border: none; color: white; font-size: 2rem; width: 50px; height: 50px; border-radius: 50%; cursor: pointer; backdrop-filter: blur(5px); transition: all 0.3s;">
                <i class="fas fa-chevron-left"></i>
            </button>
            <button class="slider-arrow next" onclick="nextSlide()" style="position: absolute; right: 20px; top: 50%; transform: translateY(-50%); z-index: 20; background: rgba(255,255,255,0.2); border: none; color: white; font-size: 2rem; width: 50px; height: 50px; border-radius: 50%; cursor: pointer; backdrop-filter: blur(5px); transition: all 0.3s;">
                <i class="fas fa-chevron-right"></i>
            </button>
        </div>
        
        <!-- Stats Section Below Slider -->
        <div class="container" style="position: relative; margin-top: -80px; z-index: 15;">
            <div class="hero-stats" style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 30px;">
                <div class="stat" style="background: rgba(255,255,255,0.95); backdrop-filter: blur(10px); padding: 30px; border-radius: 15px; text-align: center; box-shadow: 0 10px 30px rgba(0,0,0,0.2);">
                    <h3 style="font-size: 2.5rem; color: #003366; margin-bottom: 10px;"><?= htmlspecialchars($settings['stat_clients']) ?></h3>
                    <p style="color: #6c757d; font-size: 1rem;"><?= htmlspecialchars($settings['stat_clients_label']) ?></p>
                </div>
                <div class="stat" style="background: rgba(255,255,255,0.95); backdrop-filter: blur(10px); padding: 30px; border-radius: 15px; text-align: center; box-shadow: 0 10px 30px rgba(0,0,0,0.2);">
                    <h3 style="font-size: 2.5rem; color: #003366; margin-bottom: 10px;"><?= htmlspecialchars($settings['stat_cert']) ?></h3>
                    <p style="color: #6c757d; font-size: 1rem;"><?= htmlspecialchars($settings['stat_cert_label']) ?></p>
                </div>
                <div class="stat" style="background: rgba(255,255,255,0.95); backdrop-filter: blur(10px); padding: 30px; border-radius: 15px; text-align: center; box-shadow: 0 10px 30px rgba(0,0,0,0.2);">
                    <h3 style="font-size: 2.5rem; color: #003366; margin-bottom: 10px;"><?= htmlspecialchars($settings['stat_support']) ?></h3>
                    <p style="color: #6c757d; font-size: 1rem;"><?= htmlspecialchars($settings['stat_support_label']) ?></p>
                </div>
            </div>
        </div>
    </section>

    <!-- Services Section -->
    <section id="services" class="services" style="padding: 100px 0; background: linear-gradient(180deg, #f8f9fa 0%, #ffffff 100%);">
        <div class="container">
            <div style="text-align: center; margin-bottom: 60px;">
                <h2 class="section-title" style="font-size: 2.5rem; color: #003366; margin-bottom: 15px;">Our Professional Services</h2>
                <p style="font-size: 1.2rem; color: #6c757d; max-width: 600px; margin: 0 auto;">Comprehensive tax and business solutions tailored to your needs</p>
            </div>
            <div class="services-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 30px;">
                <?php foreach ($services as $service): ?>
                <div class="service-card" style="background: white; padding: 40px 30px; border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.08); transition: transform 0.3s, box-shadow 0.3s; text-align: center; border-top: 4px solid #ff6600;">
                    <div style="width: 80px; height: 80px; background: linear-gradient(135deg, #003366, #004d99); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 25px;">
                        <i class="<?= htmlspecialchars($service['icon']) ?>" style="font-size: 2rem; color: white;"></i>
                    </div>
                    <h3 style="font-size: 1.4rem; color: #003366; margin-bottom: 15px;"><?= htmlspecialchars($service['service_name']) ?></h3>
                    <p style="color: #6c757d; line-height: 1.6; margin-bottom: 20px;"><?= htmlspecialchars($service['description']) ?></p>
                    <span class="price" style="display: block; font-size: 1.3rem; font-weight: 700; color: #ff6600; margin-bottom: 20px;"><?= htmlspecialchars($service['price_label']) ?></span>
                    <a href="booking_page.php" style="display: inline-block; padding: 12px 30px; background: #003366; color: white; text-decoration: none; border-radius: 8px; font-weight: 600; transition: background 0.3s;">Learn More</a>
                </div>
                <?php endforeach; ?>
            </div>
            <div style="text-align: center; margin-top: 50px;">
                <a href="services.php" class="btn btn-primary" style="padding: 15px 40px; font-size: 1.1rem; text-decoration: none;">View All Services</a>
            </div>
        </div>
    </section>

    <!-- Why Choose Us Section -->
    <section style="padding: 100px 0; background: white;">
        <div class="container">
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 60px; align-items: center;">
                <div>
                    <img src="vat4.jpg" alt="Professional Team" style="width: 100%; border-radius: 15px; box-shadow: 0 20px 60px rgba(0,0,0,0.15);">
                </div>
                <div>
                    <h2 style="font-size: 2.5rem; color: #003366; margin-bottom: 20px;">Why Choose Virtual Tax Consultants?</h2>
                    <p style="font-size: 1.1rem; color: #6c757d; line-height: 1.8; margin-bottom: 30px;">We provide expert tax advisory services with a focus on compliance, efficiency, and strategic planning for businesses and individuals across Kenya.</p>
                    <div style="display: flex; flex-direction: column; gap: 20px;">
                        <div style="display: flex; gap: 15px; align-items: start;">
                            <div style="width: 50px; height: 50px; background: #e3f0ff; border-radius: 10px; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                <i class="fas fa-check" style="color: #003366; font-size: 1.5rem;"></i>
                            </div>
                            <div>
                                <h4 style="color: #003366; margin-bottom: 5px;">CPA-K Certified Professionals</h4>
                                <p style="color: #6c757d;">Qualified and experienced tax consultants</p>
                            </div>
                        </div>
                        <div style="display: flex; gap: 15px; align-items: start;">
                            <div style="width: 50px; height: 50px; background: #fff0e5; border-radius: 10px; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                <i class="fas fa-shield-alt" style="color: #ff6600; font-size: 1.5rem;"></i>
                            </div>
                            <div>
                                <h4 style="color: #003366; margin-bottom: 5px;">Confidential & Secure</h4>
                                <p style="color: #6c757d;">Your financial information is always protected</p>
                            </div>
                        </div>
                        <div style="display: flex; gap: 15px; align-items: start;">
                            <div style="width: 50px; height: 50px; background: #e8f8ee; border-radius: 10px; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                <i class="fas fa-clock" style="color: #28a745; font-size: 1.5rem;"></i>
                            </div>
                            <div>
                                <h4 style="color: #003366; margin-bottom: 5px;">24/7 Support Available</h4>
                                <p style="color: #6c757d;">Get help whenever you need it</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Call to Action Section -->
    <section id="booking" class="cta-section" style="padding: 100px 0; background: linear-gradient(135deg, rgba(0,51,102,0.97), rgba(0,77,153,0.95)), url('vat2.jpg') center/cover fixed;">
        <div class="container">
            <div style="max-width: 800px; margin: 0 auto; text-align: center;">
                <div style="background: rgba(255,255,255,0.1); backdrop-filter: blur(10px); padding: 60px 40px; border-radius: 20px; border: 1px solid rgba(255,255,255,0.2);">
                    <div style="width: 100px; height: 100px; background: linear-gradient(135deg, #ff6600, #ff8533); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 30px; box-shadow: 0 10px 30px rgba(255,102,0,0.3);">
                        <i class="fas fa-calendar-check" style="font-size: 3rem; color: white;"></i>
                    </div>
                    <h2 style="font-size: 2.8rem; color: white; margin-bottom: 20px; font-weight: 700;">Ready to Get Started?</h2>
                    <p style="font-size: 1.3rem; color: rgba(255,255,255,0.95); margin-bottom: 40px; line-height: 1.6;">Book your consultation today and let our expert tax consultants help you navigate your tax and business needs with confidence.</p>
                    <div style="display: flex; gap: 20px; justify-content: center; flex-wrap: wrap;">
                        <a href="booking_page.php" class="btn btn-primary" style="padding: 18px 45px; font-size: 1.2rem; background: #ff6600; border: none; box-shadow: 0 8px 25px rgba(255,102,0,0.4); text-decoration: none; display: inline-flex; align-items: center; gap: 10px;">
                            <i class="fas fa-calendar-alt"></i> Book Consultation Now
                        </a>
                        <a href="contact.php" class="btn btn-secondary" style="padding: 18px 45px; font-size: 1.2rem; background: white; color: #003366; border: none; text-decoration: none; display: inline-flex; align-items: center; gap: 10px;">
                            <i class="fas fa-envelope"></i> Contact Us
                        </a>
                    </div>
                    <div style="margin-top: 40px; padding-top: 30px; border-top: 1px solid rgba(255,255,255,0.2);">
                        <p style="color: rgba(255,255,255,0.9); font-size: 1rem; margin-bottom: 15px;">
                            <i class="fas fa-phone-alt"></i> Call us: <strong>+254 712 345 678</strong>
                        </p>
                        <p style="color: rgba(255,255,255,0.9); font-size: 1rem;">
                            <i class="fas fa-envelope"></i> Email: <strong>info@virtualtaxconsultants.co.ke</strong>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Scripts -->
    <script src="header-footer.js?v=<?= time() ?>"></script>
    
    <!-- Hero Slider Script -->
    <script>
        let currentSlide = 0;
        const slides = document.querySelectorAll('.slide');
        const dots = document.querySelectorAll('.slider-dot');
        const totalSlides = slides.length;
        let autoSlideInterval;

        function showSlide(index) {
            // Wrap around
            if (index >= totalSlides) currentSlide = 0;
            else if (index < 0) currentSlide = totalSlides - 1;
            else currentSlide = index;

            // Update slides
            slides.forEach((slide, i) => {
                slide.style.opacity = i === currentSlide ? '1' : '0';
                slide.style.zIndex = i === currentSlide ? '5' : '1';
            });

            // Update dots
            dots.forEach((dot, i) => {
                if (i === currentSlide) {
                    dot.style.background = 'white';
                    dot.style.transform = 'scale(1.2)';
                } else {
                    dot.style.background = 'rgba(255,255,255,0.5)';
                    dot.style.transform = 'scale(1)';
                }
            });
        }

        function nextSlide() {
            showSlide(currentSlide + 1);
            resetAutoSlide();
        }

        function prevSlide() {
            showSlide(currentSlide - 1);
            resetAutoSlide();
        }

        function goToSlide(index) {
            showSlide(index);
            resetAutoSlide();
        }

        function resetAutoSlide() {
            clearInterval(autoSlideInterval);
            startAutoSlide();
        }

        function startAutoSlide() {
            // Auto-advance every 4 seconds (fast)
            autoSlideInterval = setInterval(() => {
                nextSlide();
            }, 4000);
        }

        // Initialize slider
        showSlide(0);
        startAutoSlide();

        // Pause on hover
        const sliderContainer = document.querySelector('.slider-container');
        sliderContainer.addEventListener('mouseenter', () => {
            clearInterval(autoSlideInterval);
        });
        sliderContainer.addEventListener('mouseleave', () => {
            startAutoSlide();
        });

        // Keyboard navigation
        document.addEventListener('keydown', (e) => {
            if (e.key === 'ArrowLeft') prevSlide();
            if (e.key === 'ArrowRight') nextSlide();
        });

        // Touch swipe support
        let touchStartX = 0;
        let touchEndX = 0;

        sliderContainer.addEventListener('touchstart', (e) => {
            touchStartX = e.changedTouches[0].screenX;
        });

        sliderContainer.addEventListener('touchend', (e) => {
            touchEndX = e.changedTouches[0].screenX;
            handleSwipe();
        });

        function handleSwipe() {
            if (touchEndX < touchStartX - 50) nextSlide(); // Swipe left
            if (touchEndX > touchStartX + 50) prevSlide(); // Swipe right
        }
    </script>
    
    <!-- Slider Animations CSS -->
    <style>
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .slider-arrow:hover {
            background: rgba(255,255,255,0.4) !important;
            transform: translateY(-50%) scale(1.1) !important;
        }

        .slider-dot:hover {
            background: rgba(255,255,255,0.8) !important;
            transform: scale(1.3) !important;
        }

        /* Mobile responsive */
        @media (max-width: 768px) {
            .hero-slider .hero-content h1 {
                font-size: 2rem !important;
            }
            
            .hero-slider .hero-content p {
                font-size: 1rem !important;
            }
            
            .hero-buttons {
                flex-direction: column;
                gap: 10px;
            }
            
            .hero-buttons a {
                width: 100%;
                text-align: center;
            }
            
            .slider-arrow {
                width: 40px !important;
                height: 40px !important;
                font-size: 1.5rem !important;
            }
            
            .slider-arrow.prev {
                left: 10px !important;
            }
            
            .slider-arrow.next {
                right: 10px !important;
            }
            
            .hero-stats {
                grid-template-columns: 1fr !important;
                gap: 15px !important;
                margin-top: -60px !important;
            }
            
            .stat {
                padding: 20px !important;
            }
            
            .stat h3 {
                font-size: 2rem !important;
            }
        }
    </style>
</body>
</html>
