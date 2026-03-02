<?php
// admin_settings_enhanced.php - Enhanced Admin Settings with Services Management
require_once 'config.php';
session_name(ADMIN_SESSION_NAME);
session_start();

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: admin_dashboard.php');
    exit;
}

// Handle logout
if (isset($_POST['logout'])) {
    $_SESSION = array();
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    session_destroy();
    header('Location: admin_dashboard.php');
    exit;
}

$message = '';
$messageType = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $conn = getDBConnection();
    if (!$conn) {
        $message = 'Database connection failed';
        $messageType = 'error';
    } else {
        // Save General Settings
        if (isset($_POST['save_general'])) {
            $settings = [
                'business_name' => trim($_POST['business_name'] ?? ''),
                'business_phone' => trim($_POST['business_phone'] ?? ''),
                'business_email' => trim($_POST['business_email'] ?? ''),
                'till_number' => trim($_POST['till_number'] ?? ''),
                'hero_title' => trim($_POST['hero_title'] ?? ''),
                'hero_subtitle' => trim($_POST['hero_subtitle'] ?? ''),
                'stat_clients' => trim($_POST['stat_clients'] ?? ''),
                'stat_clients_label' => trim($_POST['stat_clients_label'] ?? ''),
                'stat_cert' => trim($_POST['stat_cert'] ?? ''),
                'stat_cert_label' => trim($_POST['stat_cert_label'] ?? ''),
                'stat_support' => trim($_POST['stat_support'] ?? ''),
                'stat_support_label' => trim($_POST['stat_support_label'] ?? '')
            ];
            
            foreach ($settings as $key => $value) {
                $stmt = $conn->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?");
                $stmt->bind_param("sss", $key, $value, $value);
                $stmt->execute();
                $stmt->close();
            }
            $message = 'General settings saved successfully!';
            $messageType = 'success';
        }
        
        // Save Service
        if (isset($_POST['save_service'])) {
            $id = intval($_POST['service_id'] ?? 0);
            $service_name = trim($_POST['service_name'] ?? '');
            $description = trim($_POST['description'] ?? '');
            $icon = trim($_POST['icon'] ?? 'fas fa-briefcase');
            $price = floatval($_POST['price'] ?? 0);
            $price_label = trim($_POST['price_label'] ?? '');
            $is_active = isset($_POST['is_active']) ? 1 : 0;
            
            if ($id > 0) {
                $stmt = $conn->prepare("UPDATE services SET service_name=?, description=?, icon=?, price=?, price_label=?, is_active=? WHERE id=?");
                $stmt->bind_param("sssdsii", $service_name, $description, $icon, $price, $price_label, $is_active, $id);
            }
            
            if ($stmt->execute()) {
                $message = 'Service updated successfully!';
                $messageType = 'success';
            }
            $stmt->close();
        }
        
        // Add New Service
        if (isset($_POST['add_service'])) {
            $service_key = trim($_POST['new_service_key'] ?? '');
            $service_name = trim($_POST['new_service_name'] ?? '');
            $description = trim($_POST['new_description'] ?? '');
            $icon = trim($_POST['new_icon'] ?? 'fas fa-briefcase');
            $price = floatval($_POST['new_price'] ?? 0);
            $price_label = trim($_POST['new_price_label'] ?? 'Custom Quote');
            
            $stmt = $conn->prepare("INSERT INTO services (service_key, service_name, description, icon, price, price_label) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssssds", $service_key, $service_name, $description, $icon, $price, $price_label);
            
            if ($stmt->execute()) {
                $message = 'New service added successfully!';
                $messageType = 'success';
            } else {
                $message = 'Error adding service: ' . $stmt->error;
                $messageType = 'error';
            }
            $stmt->close();
        }
        
        $conn->close();
    }
}

// Load settings
$settings = [];
$conn = getDBConnection();
if ($conn) {
    $result = $conn->query("SELECT setting_key, setting_value FROM settings");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
    }
    $conn->close();
}

// Load services
$services = [];
$conn = getDBConnection();
if ($conn) {
    $result = $conn->query("SELECT * FROM services ORDER BY display_order ASC, id ASC");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $services[] = $row;
        }
    }
    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - VTA Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary: #003366;
            --secondary: #ff6600;
            --success: #28a745;
            --light: #f8f9fa;
            --gray: #6c757d;
            --dark: #1a1a1a;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Poppins', sans-serif; background: var(--light); color: var(--dark); }
        
        .admin-header {
            background: var(--primary);
            color: white;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.2);
            position: sticky;
            top: 0;
            z-index: 100;
        }
        .admin-header h1 { font-size: 1.3rem; }
        .admin-header h1 span { color: var(--secondary); }
        .btn-back {
            background: rgba(255,255,255,0.15);
            color: white;
            padding: 8px 20px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 0.85rem;
            transition: background 0.3s;
        }
        .btn-back:hover { background: rgba(255,255,255,0.25); }
        
        .container {
            max-width: 1200px;
            margin: 30px auto;
            padding: 0 20px;
        }
        
        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            animation: slideIn 0.3s ease;
        }
        @keyframes slideIn {
            from { transform: translateY(-20px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
        .alert.success { background: #d4edda; color: #155724; border-left: 4px solid var(--success); }
        .alert.error { background: #f8d7da; color: #721c24; border-left: 4px solid #dc3545; }
        
        .tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            border-bottom: 2px solid #ddd;
        }
        .tab {
            padding: 12px 24px;
            background: white;
            border: none;
            border-radius: 8px 8px 0 0;
            cursor: pointer;
            font-family: inherit;
            font-size: 0.95rem;
            font-weight: 500;
            color: var(--gray);
            transition: all 0.3s;
        }
        .tab:hover { background: var(--light); }
        .tab.active {
            background: var(--primary);
            color: white;
            font-weight: 600;
        }
        
        .tab-content {
            display: none;
        }
        .tab-content.active {
            display: block;
            animation: fadeIn 0.3s ease;
        }
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        .settings-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 3px 15px rgba(0,0,0,0.07);
            overflow: hidden;
            margin-bottom: 20px;
        }
        .card-header {
            background: linear-gradient(135deg, var(--primary), #004d99);
            color: white;
            padding: 20px 25px;
            font-size: 1.1rem;
            font-weight: 600;
        }
        .card-body {
            padding: 30px 25px;
        }
        
        .form-section {
            margin-bottom: 30px;
        }
        .form-section h3 {
            color: var(--primary);
            font-size: 1rem;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--light);
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            color: var(--primary);
            font-weight: 600;
            margin-bottom: 8px;
            font-size: 0.9rem;
        }
        .form-group input, .form-group textarea {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 1rem;
            font-family: inherit;
            transition: border-color 0.3s;
        }
        .form-group input:focus, .form-group textarea:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(0,51,102,0.1);
        }
        .form-group small {
            display: block;
            color: var(--gray);
            font-size: 0.8rem;
            margin-top: 5px;
        }
        
        .service-item {
            background: var(--light);
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 15px;
            border-left: 4px solid var(--primary);
        }
        .service-item.inactive {
            opacity: 0.6;
            border-left-color: var(--gray);
        }
        .service-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }
        .service-title {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--primary);
        }
        .service-title i {
            font-size: 1.5rem;
        }
        
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            font-size: 0.9rem;
            font-weight: 600;
            cursor: pointer;
            font-family: inherit;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .btn-primary {
            background: var(--secondary);
            color: white;
        }
        .btn-primary:hover {
            background: #e65c00;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(255,102,0,0.3);
        }
        .btn-secondary {
            background: var(--primary);
            color: white;
        }
        .btn-secondary:hover {
            background: #004d99;
        }
        .btn-small {
            padding: 6px 12px;
            font-size: 0.85rem;
        }
        
        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .checkbox-group input[type="checkbox"] {
            width: 20px;
            height: 20px;
            cursor: pointer;
        }
        
        .info-box {
            background: #e3f0ff;
            border-left: 4px solid var(--primary);
            padding: 15px;
            border-radius: 8px;
            margin-top: 20px;
        }
        .info-box p {
            margin: 5px 0;
            font-size: 0.9rem;
        }
    </style>
</head>
<body>

<header class="admin-header">
    <h1><i class="fas fa-cog"></i> VTA <span>Settings</span></h1>
    <div style="display: flex; align-items: center; gap: 15px;">
        <a href="admin_dashboard.php" class="btn-back">
            <i class="fas fa-arrow-left"></i> Back to Dashboard
        </a>
        <form method="POST" style="display:inline;">
            <button type="submit" name="logout" style="background: var(--secondary); color: white; border: none; padding: 8px 20px; border-radius: 8px; cursor: pointer; font-family: inherit; font-size: 0.85rem; font-weight: 600; transition: background 0.3s;">
                <i class="fas fa-sign-out-alt"></i> Logout
            </button>
        </form>
    </div>
</header>

<div class="container">
    <?php if ($message): ?>
        <div class="alert <?= $messageType ?>">
            <i class="fas fa-<?= $messageType === 'success' ? 'check-circle' : 'exclamation-circle' ?>"></i>
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>
    
    <div class="tabs">
        <button class="tab active" onclick="switchTab('general')">
            <i class="fas fa-building"></i> General Settings
        </button>
        <button class="tab" onclick="switchTab('services')">
            <i class="fas fa-briefcase"></i> Services Management
        </button>
        <button class="tab" onclick="switchTab('homepage')">
            <i class="fas fa-home"></i> Homepage Content
        </button>
    </div>
    
    <!-- General Settings Tab -->
    <div id="general" class="tab-content active">
        <div class="settings-card">
            <div class="card-header">
                <i class="fas fa-building"></i> Business Information
            </div>
            <div class="card-body">
                <form method="POST">
                    <div class="form-group">
                        <label for="business_name">Business Name</label>
                        <input type="text" id="business_name" name="business_name" 
                               value="<?= htmlspecialchars($settings['business_name'] ?? 'Virtual Tax Consultants') ?>" required>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="business_phone">Business Phone</label>
                            <input type="text" id="business_phone" name="business_phone" 
                                   value="<?= htmlspecialchars($settings['business_phone'] ?? '254117179045') ?>" required>
                            <small>Format: 254XXXXXXXXX</small>
                        </div>
                        
                        <div class="form-group">
                            <label for="business_email">Business Email</label>
                            <input type="email" id="business_email" name="business_email" 
                                   value="<?= htmlspecialchars($settings['business_email'] ?? '') ?>" required>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="till_number">M-Pesa Till Number</label>
                        <input type="text" id="till_number" name="till_number" 
                               value="<?= htmlspecialchars($settings['till_number'] ?? '9584614') ?>" required>
                        <small>Your M-Pesa Buy Goods till number</small>
                    </div>
                    
                    <button type="submit" name="save_general" class="btn btn-primary">
                        <i class="fas fa-save"></i> Save General Settings
                    </button>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Services Management Tab -->
    <div id="services" class="tab-content">
        <div class="settings-card">
            <div class="card-header">
                <i class="fas fa-briefcase"></i> Manage Services
            </div>
            <div class="card-body">
                <?php foreach ($services as $service): ?>
                <div class="service-item <?= $service['is_active'] ? '' : 'inactive' ?>">
                    <form method="POST">
                        <input type="hidden" name="service_id" value="<?= $service['id'] ?>">
                        <div class="service-header">
                            <div class="service-title">
                                <i class="<?= htmlspecialchars($service['icon']) ?>"></i>
                                <span><?= htmlspecialchars($service['service_name']) ?></span>
                            </div>
                            <div class="checkbox-group">
                                <input type="checkbox" name="is_active" id="active_<?= $service['id'] ?>" 
                                       <?= $service['is_active'] ? 'checked' : '' ?>>
                                <label for="active_<?= $service['id'] ?>">Active</label>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label>Service Name</label>
                                <input type="text" name="service_name" value="<?= htmlspecialchars($service['service_name']) ?>" required>
                            </div>
                            <div class="form-group">
                                <label>Icon Class</label>
                                <input type="text" name="icon" value="<?= htmlspecialchars($service['icon']) ?>" required>
                                <small>Font Awesome class (e.g., fas fa-calculator)</small>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label>Description</label>
                            <textarea name="description" rows="2" required><?= htmlspecialchars($service['description']) ?></textarea>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label>Price (KES)</label>
                                <input type="number" name="price" value="<?= $service['price'] ?>" min="0" step="0.01">
                                <small>Set to 0 for custom quote</small>
                            </div>
                            <div class="form-group">
                                <label>Price Label</label>
                                <input type="text" name="price_label" value="<?= htmlspecialchars($service['price_label']) ?>" required>
                                <small>Display text (e.g., "From KES 3,000")</small>
                            </div>
                        </div>
                        
                        <button type="submit" name="save_service" class="btn btn-secondary btn-small">
                            <i class="fas fa-save"></i> Update Service
                        </button>
                    </form>
                </div>
                <?php endforeach; ?>
                
                <div class="info-box">
                    <p><i class="fas fa-info-circle"></i> <strong>Note:</strong> Changes to services will update the homepage and booking form automatically.</p>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Homepage Content Tab -->
    <div id="homepage" class="tab-content">
        <div class="settings-card">
            <div class="card-header">
                <i class="fas fa-home"></i> Homepage Content
            </div>
            <div class="card-body">
                <form method="POST">
                    <div class="form-section">
                        <h3><i class="fas fa-star"></i> Hero Section</h3>
                        <div class="form-group">
                            <label for="hero_title">Hero Title</label>
                            <input type="text" id="hero_title" name="hero_title" 
                                   value="<?= htmlspecialchars($settings['hero_title'] ?? 'Expert Tax Consultation in Kenya') ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="hero_subtitle">Hero Subtitle</label>
                            <textarea id="hero_subtitle" name="hero_subtitle" rows="2" required><?= htmlspecialchars($settings['hero_subtitle'] ?? 'Professional tax advisory, transactional services, and BRS solutions tailored for your business') ?></textarea>
                        </div>
                    </div>
                    
                    <div class="form-section">
                        <h3><i class="fas fa-chart-line"></i> Statistics</h3>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="stat_clients">Stat 1 Value</label>
                                <input type="text" id="stat_clients" name="stat_clients" 
                                       value="<?= htmlspecialchars($settings['stat_clients'] ?? '100+') ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="stat_clients_label">Stat 1 Label</label>
                                <input type="text" id="stat_clients_label" name="stat_clients_label" 
                                       value="<?= htmlspecialchars($settings['stat_clients_label'] ?? 'Happy Clients') ?>" required>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="stat_cert">Stat 2 Value</label>
                                <input type="text" id="stat_cert" name="stat_cert" 
                                       value="<?= htmlspecialchars($settings['stat_cert'] ?? 'CPA-K') ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="stat_cert_label">Stat 2 Label</label>
                                <input type="text" id="stat_cert_label" name="stat_cert_label" 
                                       value="<?= htmlspecialchars($settings['stat_cert_label'] ?? 'Certified Professionals') ?>" required>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="stat_support">Stat 3 Value</label>
                                <input type="text" id="stat_support" name="stat_support" 
                                       value="<?= htmlspecialchars($settings['stat_support'] ?? '24/7') ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="stat_support_label">Stat 3 Label</label>
                                <input type="text" id="stat_support_label" name="stat_support_label" 
                                       value="<?= htmlspecialchars($settings['stat_support_label'] ?? 'Support Available') ?>" required>
                            </div>
                        </div>
                    </div>
                    
                    <button type="submit" name="save_general" class="btn btn-primary">
                        <i class="fas fa-save"></i> Save Homepage Content
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function switchTab(tabName) {
    // Hide all tabs
    document.querySelectorAll('.tab-content').forEach(content => {
        content.classList.remove('active');
    });
    document.querySelectorAll('.tab').forEach(tab => {
        tab.classList.remove('active');
    });
    
    // Show selected tab
    document.getElementById(tabName).classList.add('active');
    event.target.classList.add('active');
}
</script>

</body>
</html>
