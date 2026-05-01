<?php
require_once 'config.php';
requireLogin();

$conn = getConnection();

// Get today's sales - Fixed query
$todayDate = date('Y-m-d');
$stmtToday = $conn->prepare("SELECT COUNT(*) as count, COALESCE(SUM(total_amount), 0) as total FROM invoices WHERE DATE(created_at) = ?");
$stmtToday->bind_param("s", $todayDate);
$stmtToday->execute();
$todayData = $stmtToday->get_result()->fetch_assoc();
$stmtToday->close();

// Get monthly sales
$currentMonth = date('Y-m');
$stmtMonth = $conn->prepare("SELECT COUNT(*) as count, COALESCE(SUM(total_amount), 0) as total FROM invoices WHERE DATE_FORMAT(created_at, '%Y-%m') = ?");
$stmtMonth->bind_param("s", $currentMonth);
$stmtMonth->execute();
$monthData = $stmtMonth->get_result()->fetch_assoc();
$stmtMonth->close();

// Get yearly sales
$currentYear = date('Y');
$stmtYear = $conn->prepare("SELECT COUNT(*) as count, COALESCE(SUM(total_amount), 0) as total FROM invoices WHERE YEAR(created_at) = ?");
$stmtYear->bind_param("s", $currentYear);
$stmtYear->execute();
$yearData = $stmtYear->get_result()->fetch_assoc();
$stmtYear->close();

// Get recent invoices
$stmtRecent = $conn->prepare("SELECT * FROM invoices ORDER BY created_at DESC LIMIT 10");
$stmtRecent->execute();
$recentInvoices = $stmtRecent->get_result();
$stmtRecent->close();

// Get service breakdown
$stmtServices = $conn->prepare("SELECT service, COUNT(*) as count, SUM(total_amount) as total FROM invoices GROUP BY service ORDER BY total DESC");
$stmtServices->execute();
$serviceData = $stmtServices->get_result();
$stmtServices->close();

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Daren's Computer Repair</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f6fa;
            min-height: 100vh;
        }

        .navbar {
            background: linear-gradient(135deg, #2C3E50 0%, #34495e 100%);
            padding: 1rem 0;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        .nav-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .nav-brand {
            color: white;
            font-size: 1.5rem;
            font-weight: bold;
        }

        .nav-user {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .nav-user span {
            color: white;
        }

        .logout-btn {
            padding: 8px 20px;
            background-color: #e74c3c;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            transition: background-color 0.3s;
        }

        .logout-btn:hover {
            background-color: #c0392b;
        }

        .dashboard-container {
            max-width: 1400px;
            margin: 2rem auto;
            padding: 0 20px;
        }

        .dashboard-header {
            margin-bottom: 2rem;
        }

        .dashboard-header h1 {
            color: #2C3E50;
            font-size: 2rem;
            margin-bottom: 0.5rem;
        }

        .dashboard-header p {
            color: #7f8c8d;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: white;
            padding: 2rem;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            transition: transform 0.2s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-card.today {
            border-left: 5px solid #3498db;
        }

        .stat-card.monthly {
            border-left: 5px solid #2ecc71;
        }

        .stat-card.yearly {
            border-left: 5px solid #9b59b6;
        }

        .stat-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }

        .stat-title {
            color: #7f8c8d;
            font-size: 0.9rem;
            font-weight: 600;
            text-transform: uppercase;
        }

        .stat-icon {
            font-size: 2rem;
        }

        .stat-value {
            font-size: 2.5rem;
            font-weight: bold;
            color: #2C3E50;
            margin-bottom: 0.5rem;
        }

        .stat-subtitle {
            color: #7f8c8d;
            font-size: 0.9rem;
        }

        .content-section {
            background: white;
            padding: 2rem;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            margin-bottom: 2rem;
        }

        .section-title {
            color: #2C3E50;
            font-size: 1.5rem;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid #e0e0e0;
        }

        .table-container {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            background-color: #f8f9fa;
            color: #2C3E50;
            font-weight: 600;
            padding: 1rem;
            text-align: left;
            border-bottom: 2px solid #e0e0e0;
        }

        td {
            padding: 1rem;
            border-bottom: 1px solid #e0e0e0;
            color: #555;
        }

        tr:hover {
            background-color: #f8f9fa;
        }

        .badge {
            padding: 5px 10px;
            border-radius: 5px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .badge-cash {
            background-color: #d4edda;
            color: #155724;
        }

        .badge-gcash {
            background-color: #cce5ff;
            color: #004085;
        }

        .badge-card {
            background-color: #f8d7da;
            color: #721c24;
        }

        .quick-actions {
            display: flex;
            gap: 1rem;
            margin-bottom: 2rem;
            flex-wrap: wrap;
        }

        .action-btn {
            padding: 12px 24px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            transition: transform 0.2s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .action-btn:hover {
            transform: translateY(-2px);
        }

        .action-btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .action-btn-secondary {
            background-color: #3498db;
            color: white;
        }

        .print-btn {
            padding: 8px 16px;
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
            border: none;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
            font-size: 0.85rem;
            transition: all 0.2s ease;
            text-decoration: none;
            display: inline-block;
        }

        .print-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
        }

        .debug-info {
            background: #fff3cd;
            border: 1px solid #ffc107;
            padding: 1rem;
            border-radius: 5px;
            margin-bottom: 1rem;
            font-size: 0.9rem;
        }

        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }

            .stat-value {
                font-size: 2rem;
            }

            .table-container {
                font-size: 0.9rem;
            }

            .print-btn {
                font-size: 0.8rem;
                padding: 6px 12px;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <div class="nav-brand">📊 Admin Dashboard</div>
            <div class="nav-user">
                <span>Welcome, <?php echo htmlspecialchars($_SESSION['admin_name']); ?>!</span>
                <a href="logout.php" class="logout-btn">Logout</a>
            </div>
        </div>
    </nav>

    <div class="dashboard-container">
        <div class="dashboard-header">
            <h1>Sales Dashboard</h1>
            <p>Monitor your repair shop's performance and revenue</p>
        </div>

        <!-- Debug Info -->
        <div class="debug-info">
            <strong>📅 Current Date:</strong> <?php echo date('Y-m-d (l)'); ?><br>
            <strong>Today's Query Date:</strong> <?php echo $todayDate; ?><br>
            <strong>Current Month:</strong> <?php echo $currentMonth; ?><br>
            <strong>Current Year:</strong> <?php echo $currentYear; ?>
        </div>

        <div class="quick-actions">
            <a href="index.html" class="action-btn action-btn-primary">
                ➕ Create New Invoice
            </a>
            <a href="view_all_invoices.php" class="action-btn action-btn-secondary">
                📋 View All Invoices
            </a>
        </div>

        <div class="stats-grid">
            <div class="stat-card today">
                <div class="stat-header">
                    <span class="stat-title">Today's Sales</span>
                    <span class="stat-icon">📅</span>
                </div>
                <div class="stat-value">₱<?php echo number_format($todayData['total'], 2); ?></div>
                <div class="stat-subtitle"><?php echo $todayData['count']; ?> transactions today</div>
            </div>

            <div class="stat-card monthly">
                <div class="stat-header">
                    <span class="stat-title">Monthly Sales</span>
                    <span class="stat-icon">📊</span>
                </div>
                <div class="stat-value">₱<?php echo number_format($monthData['total'], 2); ?></div>
                <div class="stat-subtitle"><?php echo $monthData['count']; ?> transactions this month</div>
            </div>

            <div class="stat-card yearly">
                <div class="stat-header">
                    <span class="stat-title">Yearly Sales</span>
                    <span class="stat-icon">💰</span>
                </div>
                <div class="stat-value">₱<?php echo number_format($yearData['total'], 2); ?></div>
                <div class="stat-subtitle"><?php echo $yearData['count']; ?> transactions this year</div>
            </div>
        </div>

        <div class="content-section">
            <h2 class="section-title">Service Performance</h2>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Service</th>
                            <th>Orders</th>
                            <th>Total Revenue</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($serviceData->num_rows > 0): ?>
                            <?php while ($service = $serviceData->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($service['service']); ?></td>
                                <td><?php echo $service['count']; ?></td>
                                <td><strong>₱<?php echo number_format($service['total'], 2); ?></strong></td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="3" style="text-align: center; color: #7f8c8d;">No service data available</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="content-section">
            <h2 class="section-title">Recent Invoices</h2>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Invoice #</th>
                            <th>Customer</th>
                            <th>Service</th>
                            <th>Amount</th>
                            <th>Payment</th>
                            <th>Date</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($recentInvoices->num_rows > 0): ?>
                            <?php while ($invoice = $recentInvoices->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($invoice['invoice_number']); ?></td>
                                <td><?php echo htmlspecialchars($invoice['full_name']); ?></td>
                                <td><?php echo htmlspecialchars(substr($invoice['service'], 0, 30)); ?>...</td>
                                <td><strong>₱<?php echo number_format($invoice['total_amount'], 2); ?></strong></td>
                                <td>
                                    <?php 
                                    $paymentClass = '';
                                    if ($invoice['payment_method'] === 'Cash') $paymentClass = 'badge-cash';
                                    elseif ($invoice['payment_method'] === 'GCash') $paymentClass = 'badge-gcash';
                                    else $paymentClass = 'badge-card';
                                    ?>
                                    <span class="badge <?php echo $paymentClass; ?>">
                                        <?php echo htmlspecialchars($invoice['payment_method']); ?>
                                    </span>
                                </td>
                                <td><?php echo date('M d, Y h:i A', strtotime($invoice['created_at'])); ?></td>
                                <td>
                                    <a href="print_receipt.php?id=<?php echo $invoice['id']; ?>" class="print-btn" target="_blank">
                                        🖨️ Print
                                    </a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" style="text-align: center; color: #7f8c8d;">No invoices found</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>