<?php
require_once 'config.php';
requireLogin();

$conn = getConnection();

// Get filter parameters
$filterService = $_GET['service'] ?? '';
$filterPayment = $_GET['payment'] ?? '';
$filterDate = $_GET['date'] ?? '';

// Build query with filters
$query = "SELECT * FROM invoices WHERE 1=1";
$params = [];
$types = "";

if (!empty($filterService)) {
    $query .= " AND service = ?";
    $params[] = $filterService;
    $types .= "s";
}

if (!empty($filterPayment)) {
    $query .= " AND payment_method = ?";
    $params[] = $filterPayment;
    $types .= "s";
}

if (!empty($filterDate)) {
    $query .= " AND DATE(created_at) = ?";
    $params[] = $filterDate;
    $types .= "s";
}

$query .= " ORDER BY created_at DESC";

$stmt = $conn->prepare($query);

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();

// Get unique services for filter
$servicesQuery = $conn->query("SELECT DISTINCT service FROM invoices ORDER BY service");
$services = [];
while ($row = $servicesQuery->fetch_assoc()) {
    $services[] = $row['service'];
}

$stmt->close();
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Invoices - Daren's Computer Repair</title>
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

        .nav-links {
            display: flex;
            gap: 1rem;
        }

        .nav-links a {
            padding: 8px 16px;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            transition: background-color 0.3s;
        }

        .nav-links a:hover {
            background-color: rgba(255, 255, 255, 0.1);
        }

        .container {
            max-width: 1400px;
            margin: 2rem auto;
            padding: 0 20px;
        }

        .page-header {
            background: white;
            padding: 2rem;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            margin-bottom: 2rem;
        }

        .page-header h1 {
            color: #2C3E50;
            margin-bottom: 0.5rem;
        }

        .filter-section {
            background: white;
            padding: 1.5rem;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            margin-bottom: 2rem;
        }

        .filter-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            align-items: end;
        }

        .filter-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: #2C3E50;
            font-weight: 600;
            font-size: 0.9rem;
        }

        .filter-group select,
        .filter-group input {
            width: 100%;
            padding: 10px;
            border: 2px solid #e0e0e0;
            border-radius: 5px;
            font-size: 0.95rem;
        }

        .filter-btn {
            padding: 10px 20px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 600;
        }

        .filter-btn:hover {
            opacity: 0.9;
        }

        .clear-btn {
            padding: 10px 20px;
            background-color: #95a5a6;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
        }

        .invoices-table {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            overflow: hidden;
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

        .no-results {
            padding: 3rem;
            text-align: center;
            color: #7f8c8d;
        }

        @media (max-width: 768px) {
            .filter-form {
                grid-template-columns: 1fr;
            }

            table {
                font-size: 0.9rem;
            }

            th, td {
                padding: 0.75rem 0.5rem;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <div class="nav-brand">📋 All Invoices</div>
            <div class="nav-links">
                <a href="dashboard.php">← Back to Dashboard</a>
                <a href="logout.php">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="page-header">
            <h1>Invoice Records</h1>
            <p>View and filter all invoice transactions</p>
        </div>

        <div class="filter-section">
            <form method="GET" class="filter-form">
                <div class="filter-group">
                    <label>Service Type</label>
                    <select name="service">
                        <option value="">All Services</option>
                        <?php foreach ($services as $svc): ?>
                            <option value="<?php echo htmlspecialchars($svc); ?>" 
                                <?php echo ($filterService === $svc) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($svc); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="filter-group">
                    <label>Payment Method</label>
                    <select name="payment">
                        <option value="">All Methods</option>
                        <option value="Cash" <?php echo ($filterPayment === 'Cash') ? 'selected' : ''; ?>>Cash</option>
                        <option value="GCash" <?php echo ($filterPayment === 'GCash') ? 'selected' : ''; ?>>GCash</option>
                        <option value="Credit Card" <?php echo ($filterPayment === 'Credit Card') ? 'selected' : ''; ?>>Credit Card</option>
                    </select>
                </div>

                <div class="filter-group">
                    <label>Date</label>
                    <input type="date" name="date" value="<?php echo htmlspecialchars($filterDate); ?>">
                </div>

                <div class="filter-group">
                    <button type="submit" class="filter-btn">Apply Filters</button>
                </div>

                <div class="filter-group">
                    <a href="view_all_invoices.php" class="clear-btn">Clear Filters</a>
                </div>
            </form>
        </div>

        <div class="invoices-table">
            <div class="table-container">
                <?php if ($result->num_rows > 0): ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Invoice #</th>
                                <th>Customer Name</th>
                                <th>Service</th>
                                <th>Qty</th>
                                <th>Total Amount</th>
                                <th>Payment Method</th>
                                <th>Date & Time</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($invoice = $result->fetch_assoc()): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($invoice['invoice_number']); ?></strong></td>
                                <td><?php echo htmlspecialchars($invoice['full_name']); ?></td>
                                <td><?php echo htmlspecialchars($invoice['service']); ?></td>
                                <td><?php echo $invoice['quantity']; ?></td>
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
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="no-results">
                        <h3>No invoices found</h3>
                        <p>Try adjusting your filters or create a new invoice</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>