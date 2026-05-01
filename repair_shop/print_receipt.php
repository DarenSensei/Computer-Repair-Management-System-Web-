<?php
require_once 'config.php';
requireLogin();

// Get invoice ID from URL
$invoiceId = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($invoiceId <= 0) {
    die("Invalid invoice ID");
}

// Fetch invoice from database
$conn = getConnection();
$stmt = $conn->prepare("SELECT * FROM invoices WHERE id = ?");
$stmt->bind_param("i", $invoiceId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("Invoice not found");
}

$invoice = $result->fetch_assoc();
$stmt->close();
$conn->close();

// Parse services (could be JSON array or single service string)
$servicesData = $invoice['service'];
$servicesList = [];

// Try to decode as JSON (multiple services)
$decodedServices = json_decode($servicesData, true);
if (json_last_error() === JSON_ERROR_NONE && is_array($decodedServices)) {
    $servicesList = $decodedServices;
} else {
    // Single service (old format)
    $servicesList = [[
        'name' => $invoice['service'],
        'price' => $invoice['price_per_unit'],
        'quantity' => $invoice['quantity'],
        'subtotal' => $invoice['total_amount']
    ]];
}

$grandTotal = $invoice['total_amount'];
$currentDate = date('F d, Y', strtotime($invoice['created_at']));
$currentTime = date('h:i A', strtotime($invoice['created_at']));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt - <?php echo $invoice['invoice_number']; ?></title>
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
            
            .btn, .btn-container {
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
                <p class="invoice-number">Invoice #<?php echo htmlspecialchars($invoice['invoice_number']); ?></p>
            </div>

            <div class="receipt-body">
                <div class="customer-info">
                    <div class="info-row">
                        <span class="info-label">Customer:</span>
                        <span class="info-value"><?php echo htmlspecialchars($invoice['full_name']); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Payment:</span>
                        <span class="info-value"><?php echo htmlspecialchars($invoice['payment_method']); ?></span>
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

                <?php if (!empty($invoice['comments'])): ?>
                <div class="notes-box">
                    <strong>📋 Notes:</strong> <?php echo htmlspecialchars($invoice['comments']); ?>
                </div>
                <?php endif; ?>
            </div>

            <div class="receipt-footer">
                <p><strong>Thank you for your business!</strong></p>
                <p style="font-size: 0.8rem; margin-top: 0.4rem;">
                    Zone 2 Tapas Compound, Balatas, Naga City<br>
                    📱 0907-139-5872 | 💬 facebook.com/darensensei
                </p>
                <div class="btn-container">
                    <button onclick="window.print()" class="btn btn-print">🖨️ Print Receipt</button>
                    <a href="dashboard.php" class="btn btn-back">← Back to Dashboard</a>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Auto-print option (uncomment if you want)
        // window.onload = function() {
        //     window.print();
        // };
    </script>
</body>
</html>