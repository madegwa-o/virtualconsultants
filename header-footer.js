// header-footer.js - Unified Header Functionality for Virtual Tax Consultants

document.addEventListener('DOMContentLoaded', function() {
    // Get current page filename (handle both .html and .php)
    const currentPage = window.location.pathname.split('/').pop() || 'index.php';
    
    // ========== HEADER INITIALIZATION ==========
    initializeHeader();
    
    // ========== SET ACTIVE NAV LINK ==========
    setActiveLinks(currentPage);
    
    // ========== MOBILE MENU ==========
    setupMobileMenu();
    
    // ========== SMOOTH SCROLL ==========
    setupSmoothScroll();
});

function initializeHeader() {
    // Check if header exists, if not inject it
    if (!document.querySelector('.main-header')) {
        injectHeader();
    }
    
    // Check if footer exists, if not inject it
    if (!document.querySelector('.main-footer')) {
        injectFooter();
    }
}

function setActiveLinks(currentPage) {
    // Desktop navigation
    document.querySelectorAll('.desktop-nav a, .mobile-link').forEach(link => {
        const href = link.getAttribute('href');
        
        // Handle different page scenarios
        if (href === currentPage || 
            (currentPage === 'index.php' && href === '#home') ||
            (currentPage === '' && href === 'index.php') ||
            (href === 'index.php' && (currentPage === '' || currentPage === 'index.php'))) {
            link.classList.add('active');
        }
        
        // Handle hash links on same page
        if (href.startsWith('#') && (currentPage === 'index.php' || currentPage === '')) {
            link.classList.add('active');
        }
    });
}

function setupMobileMenu() {
    const mobileBtn = document.querySelector('.mobile-menu-btn');
    const closeBtn = document.querySelector('.close-mobile');
    const overlay = document.querySelector('.mobile-overlay');
    
    if (mobileBtn && overlay) {
        mobileBtn.addEventListener('click', function() {
            overlay.style.display = 'block';
            document.body.style.overflow = 'hidden';
        });
    }
    
    if (closeBtn && overlay) {
        closeBtn.addEventListener('click', function() {
            overlay.style.display = 'none';
            document.body.style.overflow = 'auto';
        });
    }
    
    // Close when clicking a link
    document.querySelectorAll('.mobile-link').forEach(link => {
        link.addEventListener('click', function() {
            if (overlay) {
                overlay.style.display = 'none';
                document.body.style.overflow = 'auto';
            }
        });
    });
    
    // Close on outside click
    window.addEventListener('click', function(e) {
        if (e.target === overlay) {
            overlay.style.display = 'none';
            document.body.style.overflow = 'auto';
        }
    });
}

function setupSmoothScroll() {
    // Handle all anchor links
    document.addEventListener('click', function(e) {
        const link = e.target.closest('a');
        if (!link) return;
        
        const href = link.getAttribute('href');
        if (!href) return;
        
        // Only handle hash links
        if (href.startsWith('#')) {
            e.preventDefault();
            const targetId = href.substring(1);
            const target = document.getElementById(targetId);
            if (target) {
                target.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
                // Update URL
                window.history.pushState(null, null, href);
            }
        }
        // Handle same-page hash links like ./#services
        else if (href.includes('#')) {
            const parts = href.split('#');
            const path = parts[0];
            const hash = parts[1];
            
            // Check if it's pointing to current page
            if (path === './' || path === '' || path === window.location.pathname.split('/').pop()) {
                e.preventDefault();
                const target = document.getElementById(hash);
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                    // Update URL
                    window.history.pushState(null, null, '#' + hash);
                }
            }
        }
    });
}

function injectHeader() {
    const headerHTML = `
        <header class="main-header">
            <div class="header-inner">
                <div class="logo-container">
                    <img src="vta-logo.png" alt="Virtual Tax Consultants" class="logo-img">
                    <span class="logo-text">V<span>TA</span></span>
                </div>
                
                <nav class="desktop-nav">
                    <ul>
                        <li><a href="./">Home</a></li>
                        <li><a href="services.php">Services</a></li>
                        <li><a href="booking_page.php">Book Consultation</a></li>
                        <li><a href="contact.php">Contact</a></li>
                    </ul>
                </nav>
                
                <div class="header-contact">
                    <a href="tel:+254117179045" class="header-phone">
                        <i class="fas fa-phone-alt"></i>
                        <span>+254 117 179 045</span>
                    </a>
                </div>
                
                <button class="mobile-menu-btn" aria-label="Menu">
                    <i class="fas fa-bars"></i>
                </button>
            </div>
            
            <!-- Mobile Menu Overlay -->
            <div class="mobile-overlay">
                <div class="mobile-header">
                    <span>Menu</span>
                    <button class="close-mobile">&times;</button>
                </div>
                
                <div class="mobile-menu">
                    <a href="./" class="mobile-link">Home</a>
                    <a href="services.php" class="mobile-link">Services</a>
                    <a href="booking_page.php" class="mobile-link">Book Consultation</a>
                    <a href="contact.php" class="mobile-link">Contact</a>
                </div>
                
                <div class="mobile-contact">
                    <p><i class="fas fa-phone"></i> <a href="tel:+254117179045" style="color: var(--primary-color); text-decoration: none;">+254 117 179 045</a></p>
                    <p><i class="fas fa-envelope"></i> vta4virtualtaxconsultant@gmail.com</p>
                    <p><i class="fas fa-map-marker-alt"></i> Nairobi, Kenya</p>
                    
                    <div class="mobile-social">
                        <a href="https://www.instagram.com/vta_ke" target="_blank"><i class="fab fa-instagram"></i></a>
                        <a href="https://wa.me/254117179045" target="_blank"><i class="fab fa-whatsapp"></i></a>
                        <a href="#"><i class="fab fa-facebook-f"></i></a>
                        <a href="#"><i class="fab fa-twitter"></i></a>
                    </div>
                </div>
            </div>
        </header>
    `;
    
    document.body.insertAdjacentHTML('afterbegin', headerHTML);
}

function injectFooter() {
    const footerHTML = `
        <footer class="main-footer">
            <div class="container">
                <div class="footer-content">
                    <!-- Column 1: About -->
                    <div class="footer-column">
                        <div class="footer-logo">
                            <img src="vta-logo.png" alt="Virtual Tax Consultants">
                            <span>VTA</span>
                        </div>
                        <p>Professional tax advisory, transactional services, and BRS solutions tailored for your business. CPA-K certified consultants with over 100+ happy clients.</p>
                        <div class="footer-social">
                            <a href="https://www.instagram.com/vta_ke" target="_blank"><i class="fab fa-instagram"></i></a>
                            <a href="https://wa.me/254117179045" target="_blank"><i class="fab fa-whatsapp"></i></a>
                            <a href="#"><i class="fab fa-facebook-f"></i></a>
                            <a href="#"><i class="fab fa-twitter"></i></a>
                            <a href="mailto:vta4virtualtaxconsultant@gmail.com"><i class="fas fa-envelope"></i></a>
                        </div>
                    </div>
                    
                    <!-- Column 2: Quick Links -->
                    <div class="footer-column">
                        <h3>Quick Links</h3>
                        <ul class="footer-links">
                            <li><a href="./">Home</a></li>
                            <li><a href="services.php">Our Services</a></li>
                            <li><a href="booking_page.php">Book Consultation</a></li>
                            <li><a href="contact.php">Contact Us</a></li>
                            <li><a href="admin_dashboard.php" style="color: #ff6600;"><i class="fas fa-lock"></i> Admin Login</a></li>
                            <li><a href="#">Privacy Policy</a></li>
                            <li><a href="#">Terms & Conditions</a></li>
                        </ul>
                    </div>
                    
                    <!-- Column 3: Services -->
                    <div class="footer-column">
                        <h3>Our Services</h3>
                        <ul class="footer-links">
                            <li><a href="#">Tax Consultation</a></li>
                            <li><a href="#">Transactional Advisory</a></li>
                            <li><a href="#">BRS Services</a></li>
                            <li><a href="#">Discovery Call</a></li>
                            <li><a href="#">Corporate Tax</a></li>
                            <li><a href="#">Personal Tax</a></li>
                        </ul>
                    </div>
                    
                    <!-- Column 4: Contact Info -->
                    <div class="footer-column">
                        <h3>Contact Info</h3>
                        <div class="footer-contact-item">
                            <i class="fas fa-phone-alt"></i>
                            <div>
                                <a href="tel:+254117179045">+254 117 179 045</a>
                            </div>
                        </div>
                        
                        <div class="footer-contact-item">
                            <i class="fas fa-envelope"></i>
                            <div>
                                <a href="mailto:vta4virtualtaxconsultant@gmail.com">vta4virtualtaxconsultant@gmail.com</a>
                            </div>
                        </div>
                        
                        <div class="footer-contact-item">
                            <i class="fas fa-map-marker-alt"></i>
                            <div>Nairobi, Kenya</div>
                        </div>
                        
                        <div class="footer-contact-item">
                            <i class="far fa-clock"></i>
                            <div>Mon-Fri: 8am - 6pm<br>Sat: 9am - 1pm</div>
                        </div>
                        
                        <!-- Till Number Box -->
                        <div class="till-box">
                            <strong>6133429</strong>
                            <p>M-Pesa Till Number</p>
                        </div>
                    </div>
                </div>
                
                <div class="footer-bottom">
                    <p>&copy; 2026 Virtual Tax Consultants. All rights reserved. CPA-K Certified.</p>
                </div>
            </div>
        </footer>
        
        <!-- Floating Action Buttons -->
        <div class="floating-buttons">
            <a href="tel:+254117179045" class="float-btn call" title="Call Now">
                <i class="fas fa-phone"></i>
            </a>
            <a href="https://wa.me/254117179045" target="_blank" class="float-btn whatsapp" title="WhatsApp">
                <i class="fab fa-whatsapp"></i>
            </a>
            <a href="https://www.instagram.com/vta_ke" target="_blank" class="float-btn instagram" title="Instagram">
                <i class="fab fa-instagram"></i>
            </a>
        </div>
    `;
    
    document.body.insertAdjacentHTML('beforeend', footerHTML);
}