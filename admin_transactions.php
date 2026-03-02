<?php
// admin_transactions.php - View all M-Pesa transactions
require_once 'config.php';
session_name(ADMIN_SESSION_NAME);
session_start();

// Check authentication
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

// Handle delete action
if (isset($_POST['action']) && $_POST['action'] === 'delete_transaction') {
    $transId = intval($_POST['transaction_id'] ?? 0);
    if ($transId > 0) {
        $conn = getDBConnection();
        if ($conn) {
            $stmt = $conn->prepare("DELETE FROM mpesa_transactions WHERE id = ?");
            $stmt->bind_param("i", $transId);
            $stmt->execute();
            $stmt->close();
            $conn->close();
            header('Location: admin_transactions.php?msg=deleted');
            exit;
        }
    }
}

// Fetch transactions
$transactions = [];
$totalRevenue = 0;
$conn = getDBConnection();
if ($conn) {
    // Calculate total revenue from successful transactions
    $revenueResult = $conn->query("SELECT SUM(amount) as total FROM mpesa_transactions WHERE result_code = 0");
    if ($revenueResult) {
        $revenueRow = $revenueResult->fetch_assoc();
        $totalRevenue = $revenueRow['total'] ?? 0;
    }
    
    $sql = "SELECT t.*, b.name, b.email 
            FROM mpesa_transactions t 
            LEFT JOIN bookings b ON t.booking_ref = b.booking_ref 
            ORDER BY t.created_at DESC 
            LIMIT 200";
    $result = $conn->query($sql);
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $transactions[] = $row;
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
    <title>M-Pesa Transactions - VTA Admin</title>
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
        }
        .admin-header h1 { font-size: 1.3rem; font-weight: 700; }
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

        .admin-body { padding: 30px; max-width: 1400px; margin: 0 auto; }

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

        table { width: 100%; border-collapse: collapse; }
        th {
            background: var(--light);
            padding: 12px 15px;
            text-align: left;
            font-size: 0.8rem;
            font-weight: 600;
            color: var(--gray);
            text-transform: uppercase;
        }
        td {
            padding: 14px 15px;
            border-bottom: 1px solid #f0f0f0;
            font-size: 0.9rem;
        }
        tr:hover td { background: #fafafa; }

        .receipt-id { font-family: monospace; font-weight: 600; color: var(--success); }
        .booking-ref { font-family: monospace; font-size: 0.85rem; color: var(--primary); }
        .amount { font-weight: 700; color: var(--success); }
        .phone { color: var(--gray); font-size: 0.85rem; }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: var(--gray);
        }
        .empty-state i {
            font-size: 3rem;
            margin-bottom: 15px;
            display: block;
            color: #ddd;
        }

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

        .btn-delete {
            background: #fde8e8;
            color: #dc3545;
            border: none;
            padding: 6px 12px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 0.8rem;
            font-weight: 600;
            transition: all 0.2s;
        }
        .btn-delete:hover {
            background: #dc3545;
            color: white;
        }

        .revenue-card {
            background: linear-gradient(135deg, var(--success), #20c997);
            color: white;
            padding: 20px 25px;
            border-radius: 12px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 20px;
            box-shadow: 0 5px 20px rgba(40,167,69,0.3);
        }
        .revenue-icon {
            width: 60px;
            height: 60px;
            background: rgba(255,255,255,0.2);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
        }
        .revenue-info h3 {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 5px;
        }
        .revenue-info p {
            font-size: 0.9rem;
            opacity: 0.9;
        }
    </style>
</head>
<body>
    <header class="admin-header">
        <h1>VTA <span>Admin</span> - M-Pesa Transactions</h1>
        <div style="display: flex; align-items: center; gap: 15px;">
            <a href="admin_dashboard.php" class="btn-back">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>
            <form method="POST" style="display:inline;">
                <button type="submit" name="logout" style="background: var(--secondary); color: white; border: none; padding: 8px 20px; border-radius: 8px; cursor: pointer; font-family: inherit; font-size: 0.85rem; font-weight: 600;">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </button>
            </form>
        </div>
    </header>

    <div class="admin-body">
        <?php if (isset($_GET['msg']) && $_GET['msg'] === 'deleted'): ?>
            <div class="success-msg">
                <i class="fas fa-check-circle"></i> Transaction deleted successfully.
            </div>
        <?php endif; ?>

        <div class="revenue-card">
            <div class="revenue-icon">
                <i class="fas fa-coins"></i>
            </div>
            <div class="revenue-info">
                <h3>KES <?= number_format($totalRevenue) ?></h3>
                <p>Total M-Pesa Revenue (Successful Transactions)</p>
            </div>
        </div>

        <div class="table-container">
            <div class="table-header">
                <h3><i class="fas fa-money-bill-wave"></i> M-Pesa Transaction Log</h3>
                <span style="color:var(--gray);font-size:0.85rem;"><?= count($transactions) ?> transactions</span>
            </div>

            <?php if (empty($transactions)): ?>
                <div class="empty-state">
                    <i class="fas fa-receipt"></i>
                    <p>No M-Pesa transactions found.</p>
                </div>
            <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>M-Pesa Receipt</th>
                        <th>Booking Ref</th>
                        <th>Client</th>
                        <th>Phone</th>
                        <th>Amount</th>
                        <th>Transaction Date</th>
                        <th>Result</th>
                        <th>Recorded At</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($transactions as $t): ?>
                    <tr>
                        <td><span class="receipt-id"><?= htmlspecialchars($t['mpesa_receipt']) ?></span></td>
                        <td><span class="booking-ref"><?= htmlspecialchars($t['booking_ref']) ?></span></td>
                        <td>
                            <?php if (!empty($t['name'])): ?>
                                <div style="font-weight:600"><?= htmlspecialchars($t['name']) ?></div>
                                <div style="font-size:0.8rem;color:var(--gray)"><?= htmlspecialchars($t['email']) ?></div>
                            <?php else: ?>
                                <span style="color:#ddd">—</span>
                            <?php endif; ?>
                        </td>
                        <td><span class="phone"><?= htmlspecialchars($t['phone_number']) ?></span></td>
                        <td><span class="amount">KES <?= number_format($t['amount']) ?></span></td>
                        <td style="font-size:0.85rem">
                            <?= !empty($t['transaction_date']) ? date('d M Y, H:i', strtotime($t['transaction_date'])) : '—' ?>
                        </td>
                        <td>
                            <?php if ($t['result_code'] == 0): ?>
                                <span style="background:#e8f8ee;color:#28a745;padding:3px 10px;border-radius:20px;font-size:0.8rem;font-weight:600;">
                                    ✅ Success
                                </span>
                            <?php else: ?>
                                <span style="background:#fde8e8;color:#dc3545;padding:3px 10px;border-radius:20px;font-size:0.8rem;font-weight:600;">
                                    ❌ Failed
                                </span>
                            <?php endif; ?>
                        </td>
                        <td style="font-size:0.8rem;color:var(--gray)">
                            <?= date('d M Y, H:i', strtotime($t['created_at'])) ?>
                        </td>
                        <td>
                            <form method="POST" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this transaction? This cannot be undone.');">
                                <input type="hidden" name="action" value="delete_transaction">
                                <input type="hidden" name="transaction_id" value="<?= $t['id'] ?>">
                                <button type="submit" class="btn-delete" title="Delete Transaction">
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
    </div>
</body>
</html>
