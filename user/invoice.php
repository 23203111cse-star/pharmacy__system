<?php
include '../auth/auth_check.php';
checkUser();
include '../config/database.php';

$user_id = $_SESSION['user_id'];

if (!isset($_GET['id'])) {
    header("Location: my_orders.php");
    exit();
}

$order_id = intval($_GET['id']);

// 🔒 user restricted invoice access
$order = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT o.*, u.full_name, u.email, u.phone
    FROM orders o
    JOIN users u ON o.user_id = u.id
    WHERE o.id = $order_id
    AND o.user_id = $user_id
"));

if (!$order) {
    die("Invalid Invoice Access");
}

$order_items = mysqli_query($conn, "
    SELECT oi.*, m.name, m.manufacturer
    FROM order_items oi
    JOIN medicines m ON oi.medicine_id = m.id
    WHERE oi.order_id = $order_id
");

$subtotal = 0;
$shipping = 5.00;
?>

<!DOCTYPE html>
<html>
<head>
    <title>Invoice #<?= str_pad($order['id'], 6, '0', STR_PAD_LEFT) ?></title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body { background:#f4f6f9; }

        .invoice-box {
            max-width: 850px;
            margin: 30px auto;
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 3px 15px rgba(0,0,0,0.1);
        }
    </style>
</head>

<body>

<div class="invoice-box">

    <!-- HEADER -->
    <div class="d-flex justify-content-between align-items-center mb-3">

        <!-- 🔙 Back Button -->
        <a href="my_orders.php" class="btn btn-outline-secondary btn-sm">
            ← Back to Orders
        </a>

        <h3 class="mb-0">Invoice</h3>

        <!-- 🖨️ Print -->
        <button onclick="window.print()" class="btn btn-primary btn-sm">
            Print
        </button>

    </div>

    <hr>

    <p><strong>Order ID:</strong> #<?= str_pad($order['id'], 6, '0', STR_PAD_LEFT) ?></p>
    <p><strong>Date:</strong> <?= $order['created_at'] ?></p>

    <hr>

    <h5>Customer Info</h5>
    <p>
        <?= $order['full_name'] ?><br>
        <?= $order['email'] ?><br>
        <?= $order['phone'] ?>
    </p>

    <hr>

    <h5>Items</h5>

    <table class="table table-bordered">
        <tr>
            <th>Medicine</th>
            <th>Qty</th>
            <th>Price</th>
            <th>Total</th>
        </tr>

        <?php while ($item = mysqli_fetch_assoc($order_items)):
            $total = $item['price'] * $item['quantity'];
            $subtotal += $total;
        ?>
        <tr>
            <td><?= $item['name'] ?></td>
            <td><?= $item['quantity'] ?></td>
            <td><?= number_format($item['price'],2) ?> ৳</td>
            <td><?= number_format($total,2) ?> ৳</td>
        </tr>
        <?php endwhile; ?>
    </table>

    <?php
    $tax = $subtotal * 0.05;
    $grand = $subtotal + $shipping + $tax;
    ?>

    <div class="text-end">
        <p>Subtotal: <?= number_format($subtotal,2) ?> ৳</p>
        <p>Shipping: <?= number_format($shipping,2) ?> ৳</p>
        <p>Tax: <?= number_format($tax,2) ?> ৳</p>

        <h4>Total: <?= number_format($grand,2) ?> ৳</h4>
    </div>

</div>

</body>
</html>