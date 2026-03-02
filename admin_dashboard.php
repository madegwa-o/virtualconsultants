<?php
// admin.php - VTA Admin Dashboard
// Access: yourdomain.com/admin.php
require_once 'config.php';
session_name(ADMIN_SESSION_NAME);
session_start();

// =============================================
// Authentication
// =============================================
$loginError = '';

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

if (isset($_POST['login'])) {
    $user = trim($_POST['username'] ?? '');
    $pass = $_POST['password'] ?? '';

    if (!empty($user) && !empty($pass)) {
        $conn = getDBConnection();
        if ($conn) {
            $stmt = $conn->prepare("SELECT id, username, password, full_name, role FROM admin_users WHERE username = ? AND is_active = 1");
            $stmt->bind_param("s", $user);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows === 1) {
                $admin = $result->fetch_assoc();
                
                if (password_verify($pass, $admin['password'])) {
                    $_SESSION['admin_logged_in'] = true;
                    $_SESSION['admin_user']      = $admin['username'];
                    $_SESSION['admin_id']        = $admin['id'];
                    $_SESSION['admin_role']      = $admin['role'];
                    $_SESSION['admin_name']      = $admin['full_name'];
                    
                    // Update last login
                    $updateStmt = $conn->prepare("UPDATE admin_users SET last_login = NOW() WHERE id = ?");
                    $updateStmt->bind_param("i", $admin['id']);
                    $updateStmt->execute();
                    $updateStmt->close();
                    
                    $stmt->close();
                    $conn->close();
                    header('Location: admin_dashboard.php');
                    exit;
                } else {
                    $loginError = 'Invalid username or password.';
                }
            } else {
                $loginError = 'Invalid username or password.';
            }
            
            $stmt->close();
            $conn->close();
        } else {
            $loginError = 'Database connection failed. Please try again.';
        }
    } else {
        $loginError = 'Please enter both username and password.';
    }
}

$isLoggedIn = isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;

// =============================================
// Handle Actions (Delete, Mark Completed)
// =============================================
if ($isLoggedIn && isset($_POST['action'])) {
    $conn = getDBConnection();
    if ($conn) {
        $action = $_POST['action'];
        $bookingId = intval($_POST['booking_id'] ?? 0);
        
        if ($action === 'delete' && $bookingId > 0) {
            $stmt = $conn->prepare("DELETE FROM bookings WHERE id = ?");
            $stmt->bind_param("i", $bookingId);
            $stmt->execute();
            $stmt->close();
            header('Location: admin_dashboard.php?msg=deleted');
            exit;
        }
        
        if ($action === 'mark_completed' && $bookingId > 0) {
            $stmt = $conn->prepare("UPDATE bookings SET status = 'completed', updated_at = NOW() WHERE id = ?");
            $stmt->bind_param("i", $bookingId);
            $stmt->execute();
            $stmt->close();
            header('Location: admin_dashboard.php?msg=completed');
            exit;
        }
        
        $conn->close();
    }
}

// =============================================
// Data Fetching (only when logged in)
// =============================================
$bookings   = [];
$stats      = ['total' => 0, 'completed' => 0, 'pending' => 0, 'revenue' => 0];
$dbError    = '';

if ($isLoggedIn) {
    $conn = getDBConnection();
    if ($conn) {
        // Stats
        $statsResult = $conn->query("SELECT 
            COUNT(*) as total,
            SUM(status = 'completed') as completed,
            SUM(status IN ('pending_payment','pending_confirmation')) as pending,
            SUM(CASE WHEN status = 'completed' THEN amount ELSE 0 END) as revenue
            FROM bookings");
        if ($statsResult) $stats = $statsResult->fetch_assoc();

        // Filter
        $filter   = $_GET['filter'] ?? 'all';
        $search   = $_GET['search'] ?? '';
        $where    = '1=1';
        $params   = [];
        $types    = '';

        if ($filter !== 'all') {
            $where   .= ' AND status = ?';
            $params[] = $filter;
            $types   .= 's';
        }
        if (!empty($search)) {
            $where   .= ' AND (name LIKE ? OR email LIKE ? OR phone LIKE ? OR booking_ref LIKE ?)';
            $s = '%' . $search . '%';
            $params = array_merge($params, [$s, $s, $s, $s]);
            $types .= 'ssss';
        }

        $sql  = "SELECT * FROM bookings WHERE $where ORDER BY created_at DESC LIMIT 100";
        $stmt = $conn->prepare($sql);
        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) $bookings[] = $row;
        $stmt->close();
        $conn->close();
    } else {
        $dbError = 'Could not connect to database.';
    }
}

// =============================================
// Status badge helper
// =============================================
function statusBadge($status) {
    $map = [
        'completed'            => ['✅', '#28a745', 'Completed'],
        'pending_payment'      => ['⏳', '#ff6600', 'Pending Payment'],
        'pending_confirmation' => ['📋', '#00aaff', 'Pending Confirm'],
        'cancelled'            => ['❌', '#dc3545', 'Cancelled'],
    ];
    $s = $map[$status] ?? ['❓', '#6c757d', ucfirst($status)];
    return "<span style='background:{$s[1]}20;color:{$s[1]};padding:3px 10px;border-radius:20px;font-size:0.8rem;font-weight:600;'>{$s[0]} {$s[2]}</span>";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Virtual Tax Consultants</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary: #003366;
            --secondary: #ff6600;
            --accent: #00aaff;
            --success: #28a745;
            --light: #f8f9fa;
            --gray: #6c757d;
            --dark: #1a1a1a;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Poppins', sans-serif; background: var(--light); color: var(--dark); }

        /* ====== LOGIN SCREEN ====== */
        .login-wrapper {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, var(--primary), #004d99);
        }
        .login-box {
            background: white;
            padding: 40px;
            border-radius: 15px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            width: 100%;
            max-width: 400px;
        }
        .login-box h2 { color: var(--primary); margin-bottom: 5px; font-size: 1.8rem; }
        .login-box p  { color: var(--gray); margin-bottom: 30px; font-size: 0.9rem; }
        .login-box label { display:block; color:var(--primary); font-weight:600; margin-bottom:5px; font-size:0.9rem; }
        .login-box input {
            width:100%; padding:12px; border:1px solid #ddd; border-radius:8px;
            font-size:1rem; margin-bottom:20px; font-family:inherit;
        }
        .login-box input:focus { outline:none; border-color:var(--accent); }
        .btn-login {
            width:100%; padding:14px; background:var(--secondary); color:white;
            border:none; border-radius:8px; font-size:1rem; font-weight:600;
            cursor:pointer; font-family:inherit; transition:background 0.3s;
        }
        .btn-login:hover { background:#e65c00; }
        .login-error { background:#fde8e8; color:#dc3545; padding:10px 15px; border-radius:8px; margin-bottom:20px; font-size:0.9rem; }

        /* ====== ADMIN LAYOUT ====== */
        .admin-header {
            background: var(--primary);
            color: white;
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 100;
            box-shadow: 0 2px 10px rgba(0,0,0,0.2);
        }
        .admin-header h1 { font-size: 1.3rem; font-weight: 700; }
        .admin-header h1 span { color: var(--secondary); }
        .header-right { display: flex; align-items: center; gap: 20px; }
        .admin-badge { background: rgba(255,255,255,0.15); padding: 5px 15px; border-radius: 20px; font-size: 0.85rem; }
        .btn-logout {
            background: var(--secondary); color: white; border: none; padding: 8px 20px;
            border-radius: 8px; cursor: pointer; font-family: inherit; font-size: 0.85rem;
            font-weight: 600; transition: background 0.3s;
        }
        .btn-logout:hover { background: #e65c00; }

        .admin-body { padding: 30px; max-width: 1400px; margin: 0 auto; }

        /* ====== STATS CARDS ====== */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 3px 15px rgba(0,0,0,0.07);
            display: flex;
            align-items: center;
            gap: 20px;
            transition: transform 0.2s;
        }
        .stat-card:hover { transform: translateY(-3px); }
        .stat-icon {
            width: 55px; height: 55px;
            border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.5rem;
            flex-shrink: 0;
        }
        .stat-icon.blue   { background: #e3f0ff; color: var(--primary); }
        .stat-icon.orange { background: #fff0e5; color: var(--secondary); }
        .stat-icon.green  { background: #e8f8ee; color: var(--success); }
        .stat-icon.teal   { background: #e5f7ff; color: var(--accent); }
        .stat-info h3 { font-size: 1.8rem; font-weight: 700; color: var(--dark); }
        .stat-info p  { font-size: 0.85rem; color: var(--gray); margin-top: 2px; }

        /* ====== CONTROLS ====== */
        .controls {
            display: flex;
            gap: 15px;
            align-items: center;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        .search-box {
            display: flex; align-items: center; gap: 10px;
            background: white; border: 1px solid #ddd; border-radius: 8px;
            padding: 8px 15px; flex: 1; min-width: 200px;
        }
        .search-box i { color: var(--gray); }
        .search-box input { border: none; outline: none; font-family: inherit; font-size: 0.95rem; width: 100%; }
        .filter-tabs { display: flex; gap: 8px; flex-wrap: wrap; }
        .filter-tab {
            padding: 8px 16px; border: 2px solid #ddd; border-radius: 8px;
            background: white; cursor: pointer; font-family: inherit; font-size: 0.85rem;
            font-weight: 500; transition: all 0.2s; text-decoration: none; color: var(--dark);
        }
        .filter-tab:hover, .filter-tab.active {
            border-color: var(--primary); background: var(--primary); color: white;
        }
        .export-btn {
            background: var(--success); color: white; border: none; padding: 9px 18px;
            border-radius: 8px; cursor: pointer; font-family: inherit; font-size: 0.85rem;
            font-weight: 600; display: flex; align-items: center; gap: 8px;
            text-decoration: none; transition: background 0.3s;
        }
        .export-btn:hover { background: #218838; }

        /* ====== TABLE ====== */
        .table-container {
            background: white;
            border-radius: 12px;
            box-shadow: 0 3px 15px rgba(0,0,0,0.07);
            overflow: hidden;
        }
        .table-header {
            padding: 20px 25px;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .table-header h3 { color: var(--primary); font-size: 1.1rem; }
        .booking-count { color: var(--gray); font-size: 0.85rem; }

        table { width: 100%; border-collapse: collapse; }
        th {
            background: var(--light); padding: 12px 15px;
            text-align: left; font-size: 0.8rem; font-weight: 600;
            color: var(--gray); text-transform: uppercase; letter-spacing: 0.5px;
        }
        td { padding: 14px 15px; border-bottom: 1px solid #f0f0f0; font-size: 0.9rem; vertical-align: middle; }
        tr:last-child td { border-bottom: none; }
        tr:hover td { background: #fafafa; }

        .client-name { font-weight: 600; color: var(--dark); }
        .client-email { color: var(--gray); font-size: 0.8rem; }
        .booking-ref { font-family: monospace; font-size: 0.85rem; color: var(--accent); }
        .amount { font-weight: 700; color: var(--success); }
        .amount.custom { color: var(--gray); font-weight: 500; font-style: italic; }
        .receipt { font-family: monospace; font-size: 0.8rem; color: var(--gray); }

        .empty-state { text-align: center; padding: 60px 20px; color: var(--gray); }
        .empty-state i { font-size: 3rem; margin-bottom: 15px; display: block; color: #ddd; }

        /* ====== ACTION BUTTONS ====== */
        .action-btn {
            padding: 6px 12px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 0.8rem;
            font-weight: 600;
            transition: all 0.2s;
            text-decoration: none;
            display: inline-block;
            margin: 2px;
        }
        .btn-view { background: #e3f0ff; color: var(--primary); }
        .btn-view:hover { background: var(--primary); color: white; }
        .btn-complete { background: #e8f8ee; color: var(--success); }
        .btn-complete:hover { background: var(--success); color: white; }
        .btn-delete { background: #fde8e8; color: #dc3545; }
        .btn-delete:hover { background: #dc3545; color: white; }

        /* ====== MODAL ====== */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            backdrop-filter: blur(5px);
        }
        .modal-content {
            background: white;
            margin: 5% auto;
            padding: 30px;
            border-radius: 15px;
            width: 90%;
            max-width: 600px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            max-height: 80vh;
            overflow-y: auto;
        }
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--light);
        }
        .modal-header h3 { color: var(--primary); font-size: 1.3rem; }
        .close-modal {
            font-size: 2rem;
            color: var(--gray);
            cursor: pointer;
            line-height: 1;
            transition: color 0.2s;
        }
        .close-modal:hover { color: var(--dark); }
        .detail-row {
            display: flex;
            padding: 12px 0;
            border-bottom: 1px solid #f0f0f0;
        }
        .detail-label {
            font-weight: 600;
            color: var(--gray);
            width: 150px;
            flex-shrink: 0;
        }
        .detail-value { color: var(--dark); flex: 1; }

        /* ====== SUCCESS MESSAGE ====== */
        .success-msg {
            background: #e8f8ee;
            color: var(--success);
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        /* ====== DB ERROR ====== */
        .db-error {
            background: #fde8e8; color: #dc3545; padding: 15px 20px;
            border-radius: 8px; margin-bottom: 20px;
        }

        /* ====== RESPONSIVE ====== */
        @media (max-width: 768px) {
            .admin-body { padding: 15px; }
            .controls { flex-direction: column; align-items: stretch; }
            table { display: block; overflow-x: auto; }
            th:nth-child(n+5), td:nth-child(n+5) { display: none; }
        }
    </style>
</head>
<body>

<?php if (!$isLoggedIn): ?>
<!-- ====== LOGIN PAGE ====== -->
<div class="login-wrapper">
    <div class="login-box">
        <h2>VTA Admin</h2>
        <p>Virtual Tax Consultants — Bookings Dashboard</p>

        <?php if ($loginError): ?>
            <div class="login-error"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($loginError) ?></div>
        <?php endif; ?>

        <form method="POST">
            <label for="username">Username</label>
            <input type="text" id="username" name="username" required autocomplete="username" placeholder="admin">

            <label for="password">Password</label>
            <input type="password" id="password" name="password" required autocomplete="current-password" placeholder="••••••••">

            <button type="submit" name="login" class="btn-login"><i class="fas fa-lock"></i> Login</button>
        </form>
    </div>
</div>

<?php else: ?>
<!-- ====== ADMIN DASHBOARD ====== -->

<!-- Header -->
<header class="admin-header">
    <h1>VTA <span>Admin</span></h1>
    <div class="header-right">
        <a href="admin_transactions.php" style="background: rgba(255,255,255,0.15); color: white; padding: 8px 20px; border-radius: 8px; text-decoration: none; font-size: 0.85rem; margin-right: 10px;">
            <i class="fas fa-money-bill-wave"></i> Transactions
        </a>
        <a href="admin_settings_enhanced.php" style="background: rgba(255,255,255,0.15); color: white; padding: 8px 20px; border-radius: 8px; text-decoration: none; font-size: 0.85rem; margin-right: 10px;">
            <i class="fas fa-cog"></i> Settings
        </a>
        <span class="admin-badge"><i class="fas fa-user-shield"></i> <?= htmlspecialchars($_SESSION['admin_user']) ?></span>
        <form method="POST" style="display:inline;">
            <button type="submit" name="logout" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Logout</button>
        </form>
    </div>
</header>

<div class="admin-body">

    <?php if (isset($_GET['msg'])): ?>
        <?php if ($_GET['msg'] === 'deleted'): ?>
            <div class="success-msg">
                <i class="fas fa-check-circle"></i> Booking deleted successfully.
            </div>
        <?php elseif ($_GET['msg'] === 'completed'): ?>
            <div class="success-msg">
                <i class="fas fa-check-circle"></i> Booking marked as completed.
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <?php if ($dbError): ?>
        <div class="db-error"><i class="fas fa-exclamation-triangle"></i> <?= htmlspecialchars($dbError) ?></div>
    <?php endif; ?>

    <!-- Stats Cards -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon blue"><i class="fas fa-calendar-check"></i></div>
            <div class="stat-info">
                <h3><?= number_format($stats['total'] ?? 0) ?></h3>
                <p>Total Bookings</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon green"><i class="fas fa-check-circle"></i></div>
            <div class="stat-info">
                <h3><?= number_format($stats['completed'] ?? 0) ?></h3>
                <p>Completed</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon orange"><i class="fas fa-clock"></i></div>
            <div class="stat-info">
                <h3><?= number_format($stats['pending'] ?? 0) ?></h3>
                <p>Pending</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon teal"><i class="fas fa-coins"></i></div>
            <div class="stat-info">
                <h3>KES <?= number_format($stats['revenue'] ?? 0) ?></h3>
                <p>Total Revenue</p>
            </div>
        </div>
    </div>

    <!-- Controls -->
    <div class="controls">
        <form method="GET" style="display:flex;gap:10px;flex:1;min-width:200px;">
            <div class="search-box">
                <i class="fas fa-search"></i>
                <input type="text" name="search" value="<?= htmlspecialchars($_GET['search'] ?? '') ?>" placeholder="Search by name, email, phone, or ref...">
            </div>
            <input type="hidden" name="filter" value="<?= htmlspecialchars($_GET['filter'] ?? 'all') ?>">
            <button type="submit" style="padding:8px 16px;background:var(--primary);color:white;border:none;border-radius:8px;cursor:pointer;font-family:inherit;">Search</button>
        </form>

        <div class="filter-tabs">
            <?php
            $filters = ['all' => 'All', 'completed' => '✅ Paid', 'pending_payment' => '⏳ Pending', 'pending_confirmation' => '📋 Confirm'];
            $currentFilter = $_GET['filter'] ?? 'all';
            $currentSearch = htmlspecialchars($_GET['search'] ?? '');
            foreach ($filters as $val => $label): ?>
                <a href="?filter=<?= $val ?>&search=<?= $currentSearch ?>"
                   class="filter-tab <?= $currentFilter === $val ? 'active' : '' ?>">
                    <?= $label ?>
                </a>
            <?php endforeach; ?>
        </div>

        <a href="?export=csv&filter=<?= htmlspecialchars($currentFilter) ?>" class="export-btn">
            <i class="fas fa-download"></i> Export CSV
        </a>
    </div>

    <!-- Bookings Table -->
    <div class="table-container">
        <div class="table-header">
            <h3><i class="fas fa-list"></i> Bookings</h3>
            <span class="booking-count"><?= count($bookings) ?> record<?= count($bookings) !== 1 ? 's' : '' ?></span>
        </div>

        <?php if (empty($bookings)): ?>
            <div class="empty-state">
                <i class="fas fa-inbox"></i>
                <p>No bookings found<?= !empty($_GET['search']) ? ' for "' . htmlspecialchars($_GET['search']) . '"' : '' ?>.</p>
            </div>
        <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Ref</th>
                    <th>Client</th>
                    <th>Service</th>
                    <th>Date & Time</th>
                    <th>Notes</th>
                    <th>Amount</th>
                    <th>Paid</th>
                    <th>Balance</th>
                    <th>M-Pesa Receipt</th>
                    <th>Document</th>
                    <th>Status</th>
                    <th>Booked On</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($bookings as $b): ?>
                <tr>
                    <td><span class="booking-ref"><?= htmlspecialchars($b['booking_ref']) ?></span></td>
                    <td>
                        <div class="client-name"><?= htmlspecialchars($b['name']) ?></div>
                        <div class="client-email"><?= htmlspecialchars($b['email']) ?></div>
                        <div class="client-email"><i class="fas fa-phone" style="font-size:0.7rem"></i> <?= htmlspecialchars($b['phone']) ?></div>
                    </td>
                    <td><?= htmlspecialchars(ucfirst($b['service_type'])) ?></td>
                    <td>
                        <?= htmlspecialchars($b['booking_date']) ?><br>
                        <small style="color:var(--gray)"><?= htmlspecialchars($b['booking_time']) ?></small>
                    </td>
                    <td style="max-width:200px;font-size:0.85rem;color:var(--gray)">
                        <?php if (!empty($b['notes'])): ?>
                            <?= htmlspecialchars(substr($b['notes'], 0, 100)) ?><?= strlen($b['notes']) > 100 ? '...' : '' ?>
                        <?php else: ?>
                            <span style="color:#ddd">—</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($b['amount'] > 0): ?>
                            <span class="amount">KES <?= number_format($b['amount']) ?></span>
                        <?php else: ?>
                            <span class="amount custom">Custom</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span style="color: #28a745; font-weight: 600;">KES <?= number_format($b['amount_paid'] ?? 0) ?></span>
                    </td>
                    <td>
                        <?php if (($b['balance'] ?? 0) > 0): ?>
                            <span style="color: #ff6600; font-weight: 600;">KES <?= number_format($b['balance']) ?></span>
                        <?php else: ?>
                            <span style="color: #28a745;">Paid</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span class="amount" style="color: #28a745;">KES <?= number_format($b['amount_paid'] ?? 0) ?></span>
                    </td>
                    <td>
                        <?php if (($b['balance'] ?? 0) > 0): ?>
                            <span style="color: #ff6600; font-weight: 600;">KES <?= number_format($b['balance']) ?></span>
                        <?php else: ?>
                            <span style="color: #28a745;">Paid</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if (!empty($b['mpesa_receipt'])): ?>
                            <span class="receipt" title="M-Pesa Transaction ID"><?= htmlspecialchars($b['mpesa_receipt']) ?></span>
                        <?php else: ?>
                            <span style="color:#ddd">—</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if (!empty($b['document_path'])): ?>
                            <a href="<?= htmlspecialchars($b['document_path']) ?>" 
                               target="_blank" 
                               style="color:var(--accent);text-decoration:none;font-size:0.85rem;"
                               title="View Document">
                                <i class="fas fa-file-alt"></i> View
                            </a>
                        <?php else: ?>
                            <span style="color:#ddd;font-size:0.85rem;">—</span>
                        <?php endif; ?>
                    </td>
                    <td><?= statusBadge($b['status']) ?></td>
                    <td style="font-size:0.8rem;color:var(--gray)"><?= date('d M Y, H:i', strtotime($b['created_at'])) ?></td>
                    <td>
                        <?php if ($b['status'] === 'completed'): ?>
                            <a href="receipt.php?ref=<?= urlencode($b['booking_ref']) ?>" 
                               target="_blank" 
                               class="action-btn btn-view"
                               title="View Receipt">
                                <i class="fas fa-receipt"></i> Receipt
                            </a>
                            <br>
                            <a href="generate_pdf.php?ref=<?= urlencode($b['booking_ref']) ?>" 
                               class="action-btn btn-view"
                               title="Download PDF">
                                <i class="fas fa-download"></i> PDF
                            </a>
                        <?php else: ?>
                            <form method="POST" style="display:inline;" onsubmit="return confirm('Mark this booking as completed?');">
                                <input type="hidden" name="action" value="mark_completed">
                                <input type="hidden" name="booking_id" value="<?= $b['id'] ?>">
                                <button type="submit" class="action-btn btn-complete" title="Mark as Completed">
                                    <i class="fas fa-check"></i> Complete
                                </button>
                            </form>
                        <?php endif; ?>
                        <br>
                        <button onclick="viewDetails(<?= htmlspecialchars(json_encode($b)) ?>)" 
                                class="action-btn btn-view" 
                                title="View Details">
                            <i class="fas fa-eye"></i> Details
                        </button>
                        <br>
                        <form method="POST" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this booking? This cannot be undone.');">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="booking_id" value="<?= $b['id'] ?>">
                            <button type="submit" class="action-btn btn-delete" title="Delete Booking">
                                <i class="fas fa-trash"></i> Delete
                            </button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>

</div><!-- /admin-body -->

<!-- Client Details Modal -->
<div id="detailsModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-user"></i> Booking Details</h3>
            <span class="close-modal" onclick="closeModal()">&times;</span>
        </div>
        <div id="modalBody"></div>
    </div>
</div>

<script>
function viewDetails(booking) {
    const modal = document.getElementById('detailsModal');
    const modalBody = document.getElementById('modalBody');
    
    const statusMap = {
        'completed': '<span style="background:#e8f8ee;color:#28a745;padding:5px 15px;border-radius:20px;font-weight:600;">✅ Completed</span>',
        'pending_payment': '<span style="background:#fff0e5;color:#ff6600;padding:5px 15px;border-radius:20px;font-weight:600;">⏳ Pending Payment</span>',
        'pending_confirmation': '<span style="background:#e5f7ff;color:#00aaff;padding:5px 15px;border-radius:20px;font-weight:600;">📋 Pending Confirmation</span>',
        'cancelled': '<span style="background:#fde8e8;color:#dc3545;padding:5px 15px;border-radius:20px;font-weight:600;">❌ Cancelled</span>'
    };
    
    let html = `
        <div class="detail-row">
            <div class="detail-label">Booking Reference:</div>
            <div class="detail-value"><strong>${booking.booking_ref}</strong></div>
        </div>
        <div class="detail-row">
            <div class="detail-label">Status:</div>
            <div class="detail-value">${statusMap[booking.status] || booking.status}</div>
        </div>
        <div class="detail-row">
            <div class="detail-label">Client Name:</div>
            <div class="detail-value">${booking.name}</div>
        </div>
        <div class="detail-row">
            <div class="detail-label">Email:</div>
            <div class="detail-value"><a href="mailto:${booking.email}">${booking.email}</a></div>
        </div>
        <div class="detail-row">
            <div class="detail-label">Phone:</div>
            <div class="detail-value"><a href="tel:${booking.phone}">${booking.phone}</a></div>
        </div>
        <div class="detail-row">
            <div class="detail-label">Service Type:</div>
            <div class="detail-value">${booking.service_type.charAt(0).toUpperCase() + booking.service_type.slice(1)}</div>
        </div>
        <div class="detail-row">
            <div class="detail-label">Amount:</div>
            <div class="detail-value"><strong style="color:#28a745;">KES ${parseFloat(booking.amount).toLocaleString()}</strong></div>
        </div>
        <div class="detail-row">
            <div class="detail-label">Booking Date:</div>
            <div class="detail-value">${booking.booking_date}</div>
        </div>
        <div class="detail-row">
            <div class="detail-label">Booking Time:</div>
            <div class="detail-value">${booking.booking_time}</div>
        </div>
    `;
    
    if (booking.notes) {
        html += `
            <div class="detail-row">
                <div class="detail-label">Notes:</div>
                <div class="detail-value">${booking.notes}</div>
            </div>
        `;
    }
    
    if (booking.document_path) {
        html += `
            <div class="detail-row">
                <div class="detail-label">Document:</div>
                <div class="detail-value">
                    <a href="${booking.document_path}" target="_blank" style="color:#003366;text-decoration:none;">
                        <i class="fas fa-file-alt"></i> View Uploaded Document
                    </a>
                </div>
            </div>
        `;
    }
    
    if (booking.mpesa_receipt) {
        html += `
            <div class="detail-row">
                <div class="detail-label">M-Pesa Receipt:</div>
                <div class="detail-value"><code style="background:#f0f0f0;padding:5px 10px;border-radius:5px;">${booking.mpesa_receipt}</code></div>
            </div>
        `;
    }
    
    html += `
        <div class="detail-row">
            <div class="detail-label">Created At:</div>
            <div class="detail-value">${new Date(booking.created_at).toLocaleString()}</div>
        </div>
        <div class="detail-row">
            <div class="detail-label">Last Updated:</div>
            <div class="detail-value">${new Date(booking.updated_at).toLocaleString()}</div>
        </div>
    `;
    
    modalBody.innerHTML = html;
    modal.style.display = 'block';
}

function closeModal() {
    document.getElementById('detailsModal').style.display = 'none';
}

// Close modal when clicking outside
window.onclick = function(event) {
    const modal = document.getElementById('detailsModal');
    if (event.target === modal) {
        closeModal();
    }
}
</script>

<?php endif; ?>

<?php
// ====== CSV Export ======
if ($isLoggedIn && isset($_GET['export']) && $_GET['export'] === 'csv') {
    $conn = getDBConnection();
    if ($conn) {
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="VTA_Bookings_' . date('Y-m-d') . '.csv"');
        $out = fopen('php://output', 'w');
        fputcsv($out, ['Ref', 'Name', 'Email', 'Phone', 'Service', 'Amount', 'Date', 'Time', 'Status', 'M-Pesa Receipt', 'Document', 'Booked On']);
        $res = $conn->query("SELECT * FROM bookings ORDER BY created_at DESC");
        while ($row = $res->fetch_assoc()) {
            fputcsv($out, [
                $row['booking_ref'], $row['name'], $row['email'], $row['phone'],
                $row['service_type'], $row['amount'], $row['booking_date'], $row['booking_time'],
                $row['status'], $row['mpesa_receipt'] ?? '', $row['document_path'] ?? '', $row['created_at']
            ]);
        }
        fclose($out);
        $conn->close();
        exit;
    }
}
?>
</body>
</html>