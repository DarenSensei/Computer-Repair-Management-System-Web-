<?php
require_once 'config.php';

// Process form data
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = isset($_POST['fullName']) ? htmlspecialchars($_POST['fullName']) : 'N/A';
    $paymentMethod = isset($_POST['paymentMethod']) ? htmlspecialchars($_POST['paymentMethod']) : 'N/A';
    $comments = isset($_POST['comments']) ? htmlspecialchars($_POST['comments']) : 'N/A';
    $services = isset($_POST['services']) ? $_POST['services'] : [];

    $servicePrices = [
        "Board Repair - ₱3500" => 3500,
        "Hardware Upgrade - ₱500" => 500,
        "Screen Replacement - ₱2500" => 2500,
        "Data Recovery - ₱1000" => 1000,
        "Operating System Installation - ₱850" => 850
    ];

    $servicesList = [];
    $grandTotal = 0;

    // Process each service
    foreach ($services as $service) {
        $serviceType = isset($service['type']) ? htmlspecialchars($service['type']) : '';
        $quantity = isset($service['quantity']) ? intval($service['quantity']) : 0;
        
        if (empty($serviceType) || $quantity <= 0) {
            continue; // Skip invalid services
        }
        
        if ($serviceType === 'Custom Service') {
            $customName = isset($service['customName']) ? trim(htmlspecialchars($service['customName'])) : '';
            $customAmount = isset($service['customAmount']) ? floatval($service['customAmount']) : 0;
            
            if (empty($customName) || $customAmount <= 0) {
                continue; // Skip invalid custom service
            }
            
            $serviceName = $customName;
            $basePrice = $customAmount;
        } else {
            // Extract just the service name without price
            $serviceName = preg_replace('/ - ₱[\d,]+$/', '', $serviceType);
            $basePrice = isset($servicePrices[$serviceType]) ? $servicePrices[$serviceType] : 0;
        }
        
        $subtotal = $basePrice * $quantity;
        $grandTotal += $subtotal;
        
        $servicesList[] = [
            'name' => $serviceName,
            'price' => floatval($basePrice),
            'quantity' => intval($quantity),
            'subtotal' => floatval($subtotal)
        ];
    }

    // Validate we have at least one service
    if (empty($servicesList)) {
        die("Error: No valid services provided");
    }

    // Generate invoice number
    $invoiceNumber = 'INV-' . date('Ymd') . '-' . rand(1000, 9999);

    // Save to database
    $conn = getConnection();
    $servicesJson = json_encode($servicesList, JSON_UNESCAPED_UNICODE);
    $stmt = $conn->prepare("INSERT INTO invoices (invoice_number, full_name, service, quantity, price_per_unit, total_amount, payment_method, comments, invoice_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $invoiceDate = date('Y-m-d');
    $totalQty = array_sum(array_column($servicesList, 'quantity'));
    $avgPrice = $grandTotal / max($totalQty, 1);
    
    $stmt->bind_param("sssiddsss", $invoiceNumber, $name, $servicesJson, $totalQty, $avgPrice, $grandTotal, $paymentMethod, $comments, $invoiceDate);
    
    if ($stmt->execute()) {
        $invoiceId = $stmt->insert_id;
    } else {
        die("Error saving invoice: " . $stmt->error);
    }
    
    $stmt->close();

    // Get current date and time
    $currentDate = date('F d, Y');
    $currentTime = date('h:i A');
} else {
    header('Location: index.html');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice Receipt - Computer Repair</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 50%, #7e22ce 100%);
            min-height: 100vh;
            padding: 2rem;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .receipt-wrapper {
            max-width: 450px;
            width: 100%;
        }

        .receipt-container {
            background-color: white;
            border-radius: 12px;
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.3);
            overflow: hidden;
        }

        .receipt-header {
            background: linear-gradient(135deg, #1e293b 0%, #334155 100%);
            color: white;
            padding: 1.5rem;
            text-align: center;
        }

        .receipt-header h1 {
            font-size: 1.3rem;
            margin-bottom: 0.3rem;
        }

        .receipt-header p {
            opacity: 0.9;
            font-size: 0.9rem;
        }

        .invoice-number {
            font-size: 0.85rem;
            color: #cbd5e1;
            margin-top: 0.5rem;
        }

        .receipt-body {
            padding: 1.5rem;
        }

        .success-badge {
            background-color: #10b981;
            color: white;
            padding: 0.7rem;
            border-radius: 8px;
            text-align: center;
            margin-bottom: 1.2rem;
            font-size: 0.95rem;
            font-weight: 600;
        }

        .customer-info {
            background-color: #f8fafc;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
        }

        .info-row {
            display: flex;
            justify-content: space-between;
            padding: 0.5rem 0;
            font-size: 0.85rem;
            border-bottom: 1px solid #e2e8f0;
        }

        .info-row:last-child {
            border-bottom: none;
        }

        .info-label {
            font-weight: 600;
            color: #1e293b;
        }

        .info-value {
            color: #475569;
        }

        .services-section {
            margin: 1rem 0;
        }

        .services-title {
            font-size: 1rem;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 0.8rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid #e2e8f0;
        }

        .service-item {
            background-color: #f8fafc;
            padding: 0.8rem;
            border-radius: 6px;
            margin-bottom: 0.6rem;
            border-left: 3px solid #8b5cf6;
        }

        .service-name {
            font-weight: 600;
            color: #1e293b;
            font-size: 0.9rem;
            margin-bottom: 0.3rem;
        }

        .service-details {
            display: flex;
            justify-content: space-between;
            font-size: 0.8rem;
            color: #64748b;
        }

        .service-subtotal {
            font-weight: 600;
            color: #8b5cf6;
        }

        .total-section {
            background: linear-gradient(135deg, #8b5cf6 0%, #6366f1 100%);
            color: white;
            padding: 1.2rem;
            border-radius: 8px;
            text-align: center;
            margin: 1rem 0;
        }

        .total-section h2 {
            font-size: 1.1rem;
            margin-bottom: 0.4rem;
            font-weight: 600;
        }

        .total-amount {
            font-size: 2rem;
            font-weight: 700;
        }

        .receipt-footer {
            text-align: center;
            padding: 1.5rem;
            background-color: #f8fafc;
        }

        .receipt-footer p {
            font-size: 0.85rem;
            color: #475569;
            margin: 0.2rem 0;
        }

        .btn-container {
            display: flex;
            gap: 0.7rem;
            justify-content: center;
            flex-wrap: wrap;
            margin-top: 1rem;
        }

        .btn {
            display: inline-block;
            padding: 10px 20px;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            border: none;
            cursor: pointer;
            font-size: 0.9rem;
            transition: all 0.2s ease;
        }

        .btn-print {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
        }

        .btn-back {
            background: linear-gradient(135deg, #8b5cf6 0%, #6366f1 100%);
        }

        .btn-dashboard {
            background: linear-gradient(135deg, #1e293b 0%, #334155 100%);
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
        }

        .notes-box {
            background-color: #fef3c7;
            padding: 0.9rem;
            border-radius: 6px;
            border-left: 3px solid #f59e0b;
            margin-top: 1rem;
            font-size: 0.85rem;
            line-height: 1.5;
        }

        .notes-box strong {
            color: #92400e;
        }

        /* Print Styles */
        @media print {
            body {
                background: white;
                padding: 0;
            }
            
            .receipt-container {
                box-shadow: none;
                border-radius: 0;
                max-width: 100%;
            }
            
            .btn, .btn-container, .success-badge {
                display: none !important;
            }

            .receipt-body {
                padding: 1rem;
            }
        }

        @media (max-width: 600px) {
            body {
                padding: 1rem;
            }

            .receipt-wrapper {
                max-width: 100%;
            }

            .btn-container {
                flex-direction: column;
            }

            .btn {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="receipt-wrapper">
        <div class="receipt-container">
            <div class="receipt-header">
                <h1>🔧 Daren's Computer Repair</h1>
                <p>Service Receipt</p>
                <p class="invoice-number">Invoice #<?php echo $invoiceNumber; ?></p>
            </div>

            <div class="receipt-body">
                <div class="success-badge">
                    ✓ Invoice Generated Successfully!
                </div>

                <div class="customer-info">
                    <div class="info-row">
                        <span class="info-label">Customer:</span>
                        <span class="info-value"><?php echo $name; ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Payment:</span>
                        <span class="info-value"><?php echo $paymentMethod; ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Date:</span>
                        <span class="info-value"><?php echo $currentDate; ?> at <?php echo $currentTime; ?></span>
                    </div>
                </div>

                <div class="services-section">
                    <div class="services-title">Services (<?php echo count($servicesList); ?>)</div>
                    <?php foreach ($servicesList as $service): ?>
                        <div class="service-item">
                            <div class="service-name"><?php echo htmlspecialchars($service['name']); ?></div>
                            <div class="service-details">
                                <span>₱<?php echo number_format($service['price'], 2); ?> × <?php echo $service['quantity']; ?></span>
                                <span class="service-subtotal">₱<?php echo number_format($service['subtotal'], 2); ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="total-section">
                    <h2>Total Amount</h2>
                    <div class="total-amount">₱<?php echo number_format($grandTotal, 2); ?></div>
                </div>

                <div class="notes-box">
                    <strong>📋 Notes:</strong> <?php echo $comments; ?>
                </div>
            </div>

            <div class="receipt-footer">
                <p><strong>Thank you for your business!</strong></p>
                <p style="font-size: 0.8rem; margin-top: 0.4rem;">
                    Zone 2 Tapas Compound, Balatas, Naga City<br>
                    📱 0907-139-5872 | 💬 facebook.com/darensensei
                </p>
                <div class="btn-container">
                    <button onclick="window.print()" class="btn btn-print">🖨️ Print</button>
                    <a href="index.html" class="btn btn-back">← New Invoice</a>
                    <?php if (isLoggedIn()): ?>
                        <a href="dashboard.php" class="btn btn-dashboard">📊 Dashboard</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>

<?php
$conn->close();
?>