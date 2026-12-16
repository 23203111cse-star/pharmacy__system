<?php
include '../auth/auth_check.php';
checkAdmin();
include '../config/database.php';

if (!isset($_GET['id'])) {
    header("Location: orders.php");
    exit();
}

$order_id = intval($_GET['id']);
$order = mysqli_fetch_assoc(mysqli_query($conn, "SELECT o.*, u.full_name, u.email, u.phone 
                                                  FROM orders o JOIN users u ON o.user_id = u.id 
                                                  WHERE o.id = $order_id"));

if (!$order) {
    header("Location: orders.php");
    exit();
}

$order_items = mysqli_query($conn, "SELECT oi.*, m.name, m.manufacturer FROM order_items oi 
                                     JOIN medicines m ON oi.medicine_id = m.id 
                                     WHERE oi.order_id = $order_id");
$subtotal = 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Invoice #<?= str_pad($order['id'], 6, '0', STR_PAD_LEFT) ?> -well fresh Pharma</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: 'Segoe UI', Arial, sans-serif; 
            color: #333; 
            background: #f0f0f0;
            padding: 20px;
        }
        .invoice {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 5px 30px rgba(0,0,0,0.1);
        }
        .invoice-header {
            background: linear-gradient(135deg, #1a5276, #0f9b8e);
            color: white;
            padding: 40px;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
        }
        .invoice-header h1 { font-size: 32px; margin-bottom: 5px; }
        .invoice-header .logo { font-size: 28px; font-weight: bold; }
        .invoice-body { padding: 40px; }
        .info-section {
            display: flex;
            justify-content: space-between;
            margin-bottom: 30px;
        }
        .info-box h4 {
            color: #0f9b8e;
            margin-bottom: 10px;
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .info-box p {
            margin: 4px 0;
            font-size: 14px;
            color: #555;
        }
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
        }
        .items-table thead th {
            background: #f8f9fa;
            padding: 12px 15px;
            text-align: left;
            font-size: 12px;
            text-transform: uppercase;
            color: #666;
            letter-spacing: 0.5px;
            border-bottom: 2px solid #0f9b8e;
        }
        .items-table tbody td {
            padding: 12px 15px;
            border-bottom: 1px solid #eee;
            font-size: 14px;
        }
        .items-table tbody tr:last-child td { border-bottom: none; }
        .totals {
            width: 300px;
            margin-left: auto;
        }
        .totals .row {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            font-size: 14px;
        }
        .totals .row.grand-total {
            border-top: 3px solid #0f9b8e;
            margin-top: 8px;
            padding-top: 15px;
            font-size: 20px;
            font-weight: bold;
            color: #0f9b8e;
        }
        .invoice-footer {
            text-align: center;
            padding: 30px 40px;
            background: #f8f9fa;
            color: #888;
            font-size: 13px;
        }
        .invoice-footer strong { color: #0f9b8e; }
        .status-badge {
            display: inline-block;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
            text-transform: uppercase;
        }
        .print-btn {
            display: block;
            max-width: 800px;
            margin: 20px auto;
            text-align: center;
        }
        .print-btn button {
            background: #0f9b8e;
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 8px;
            font-size: 16px;
            cursor: pointer;
            margin: 0 5px;
        }
        .print-btn button:hover { opacity: 0.9; }
        .print-btn button.secondary {
            background: #6c757d;
        }

        @media print {
            body { background: white; padding: 0; }
            .invoice { box-shadow: none; border-radius: 0; }
            .print-btn { display: none; }
        }
    </style>
</head>
<body>

<div class="print-btn">
    <button onclick="window.print()">🖨️ Print Invoice</button>
    <button class="secondary" onclick="window.close()">✕ Close</button>
</div>

<div class="invoice">
    <!-- Header -->
    <div class="invoice-header">
        <div>
            <div class="logo">💊 well fresh Pharma</div>
            <p>Your Trusted Online Pharmacy</p>
        </div>
        <div style="text-align: right;">
            <h1>INVOICE</h1>
            <p>#<?= str_pad($order['id'], 6, '0', STR_PAD_LEFT) ?></p>
            <p><?= date('F d, Y', strtotime($order['created_at'])) ?></p>
        </div>
    </div>

    <!-- Body -->
    <div class="invoice-body">
        <!-- Info Section -->
        <div class="info-section">
            <div class="info-box">
                <h4>Billed To</h4>
                <p><strong><?= $order['full_name'] ?></strong></p>
                <p><?= $order['email'] ?></p>
                <p><?= $order['phone'] ?></p>
            </div>
            <div class="info-box">
                <h4>Ship To</h4>
                <p><?= nl2br(htmlspecialchars($order['shipping_address'])) ?></p>
            </div>
            <div class="info-box" style="text-align: right;">
                <h4>Order Details</h4>
                <p><strong>Order ID:</strong> #<?= str_pad($order['id'], 6, '0', STR_PAD_LEFT) ?></p>
                <p><strong>Date:</strong> <?= date('M d, Y', strtotime($order['created_at'])) ?></p>
                <p><strong>Payment:</strong> <?= $order['payment_method'] ?></p>
                <p>
                    <strong>Status:</strong>
                    <?php
                    $sc = [
                        'pending' => ['bg' => '#fff3cd', 'color' => '#856404'],
                        'processing' => ['bg' => '#d1ecf1', 'color' => '#0c5460'],
                        'shipped' => ['bg' => '#d4edda', 'color' => '#155724'],
                        'delivered' => ['bg' => '#d4edda', 'color' => '#155724'],
                        'cancelled' => ['bg' => '#f8d7da', 'color' => '#721c24']
                    ];
                    $c = $sc[$order['status']] ?? $sc['pending'];
                    ?>
                    <span class="status-badge" style="background: <?= $c['bg'] ?>; color: <?= $c['color'] ?>;">
                        <?= ucfirst($order['status']) ?>
                    </span>
                </p>
            </div>
        </div>

        <!-- Items Table -->
        <table class="items-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Medicine</th>
                    <th>Manufacturer</th>
                    <th style="text-align: center;">Qty</th>
                    <th style="text-align: right;">Unit Price</th>
                    <th style="text-align: right;">Total</th>
                </tr>
            </thead>
            <tbody>
                <?php $i = 1; while ($item = mysqli_fetch_assoc($order_items)):
                    $item_total = $item['price'] * $item['quantity'];
                    $subtotal += $item_total;
                ?>
                <tr>
                    <td><?= $i++ ?></td>
                    <td><strong><?= $item['name'] ?></strong></td>
                    <td><?= $item['manufacturer'] ?: '-' ?></td>
                    <td style="text-align: center;"><?= $item['quantity'] ?></td>
                    <td style="text-align: right;"><?= number_format($item['price'], 2) ?>৳</td>
                    <td style="text-align: right;"><?= number_format($item_total, 2) ?>৳</td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>

        <!-- Totals -->
        <?php
        $shipping = 5.00;
        $tax = $subtotal * 0.05;
        ?>
        <div class="totals">
            <div class="row">
                <span>Subtotal</span>
                <span><?= number_format($subtotal, 2) ?>৳</span>
            </div>
            <div class="row">
                <span>Shipping</span>
                <span><?= number_format($shipping, 2) ?> ৳</span>
            </div>
            <div class="row">
                <span>Tax (5%)</span>
                <span><?= number_format($tax, 2) ?> ৳</span>
            </div>
            <div class="row grand-total">
                <span>Total</span>
                <span><?= number_format($order['total_amount'], 2) ?> ৳</span>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <div class="invoice-footer">
        <p><strong>Thank you for shopping with PharmaCare!</strong></p>
        <p>For questions about this invoice, please contact support@pharmacare.com</p>
        <p style="margin-top: 10px;">💊 well fresh Pharma — Your Health, Our Priority</p>
    </div>
</div>

</body>
</html>