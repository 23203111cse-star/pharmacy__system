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

$order = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT * 
    FROM orders 
    WHERE id = $order_id 
    AND user_id = $user_id
"));

if (!$order) {
    header("Location: my_orders.php");
    exit();
}

$order_items = mysqli_query($conn, "
    SELECT oi.*, m.name, m.image, m.manufacturer 
    FROM order_items oi 
    JOIN medicines m ON oi.medicine_id = m.id 
    WHERE oi.order_id = $order_id
");

// Count returned items
$returned_items = mysqli_num_rows(mysqli_query($conn, "
    SELECT id 
    FROM order_items
    WHERE order_id = $order_id
    AND returned = 1
"));

// Timeline status
$statuses = ['pending', 'processing', 'shipped', 'delivered'];
$current_index = array_search($order['status'], $statuses);

if ($order['status'] == 'cancelled') {
    $current_index = -1;
}

$status_colors = [
    'pending' => 'warning',
    'processing' => 'info',
    'shipped' => 'primary',
    'delivered' => 'success',
    'cancelled' => 'danger'
];
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>
        Order #<?= str_pad($order['id'], 6, '0', STR_PAD_LEFT) ?> - PharmaCare
    </title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

    <style>
        body {
            background: #f4f6f9;
        }

        .detail-section {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 20px;
            box-shadow: 0 3px 15px rgba(0,0,0,0.05);
        }

        .detail-section h6 {
            color: #1a5276;
            border-bottom: 2px solid #0f9b8e;
            padding-bottom: 10px;
            margin-bottom: 20px;
        }

        .tracking-timeline {
            display: flex;
            justify-content: space-between;
            position: relative;
            padding: 20px 0;
        }

        .tracking-timeline::before {
            content: '';
            position: absolute;
            top: 40px;
            left: 10%;
            right: 10%;
            height: 4px;
            background: #dee2e6;
            border-radius: 2px;
        }

        .track-step {
            text-align: center;
            position: relative;
            z-index: 1;
            flex: 1;
        }

        .track-step .icon-circle {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: #dee2e6;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 10px;
            color: white;
            font-size: 20px;
            transition: 0.3s;
        }

        .track-step.completed .icon-circle {
            background: #28a745;
        }

        .track-step.active .icon-circle {
            background: #0f9b8e;
            box-shadow: 0 0 0 6px rgba(15, 155, 142, 0.2);
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0%, 100% {
                box-shadow: 0 0 0 6px rgba(15, 155, 142, 0.2);
            }

            50% {
                box-shadow: 0 0 0 12px rgba(15, 155, 142, 0.1);
            }
        }

        .track-step .label {
            font-size: 13px;
            color: #adb5bd;
        }

        .track-step.completed .label,
        .track-step.active .label {
            color: #333;
            font-weight: 600;
        }

        .item-row {
            display: flex;
            align-items: center;
            padding: 15px 0;
            border-bottom: 1px solid #f0f0f0;
        }

        .item-row:last-child {
            border-bottom: none;
        }

        .item-row img {
            width: 65px;
            height: 65px;
            border-radius: 10px;
            object-fit: cover;
            margin-right: 15px;
        }
    </style>
</head>

<body>

<?php include 'includes/navbar.php'; ?>

<div class="container py-4">

    <!-- Title -->
    <div class="d-flex justify-content-between align-items-center mb-4">

        <div>
            <a href="my_orders.php" class="text-decoration-none text-muted">
                <i class="fas fa-arrow-left"></i> Back to Orders
            </a>
            

            <h3 class="mt-2 mb-0">
                Order #<?= str_pad($order['id'], 6, '0', STR_PAD_LEFT) ?>

                <span class="badge bg-<?= $status_colors[$order['status']] ?> ms-2" style="font-size: 14px;">
                    <?= ucfirst($order['status']) ?>
                </span>
            </h3>

            <small class="text-muted">
                Placed on <?= date('F d, Y \a\t h:i A', strtotime($order['created_at'])) ?>
            </small>
        </div>

        <?php if ($order['status'] == 'pending'): ?>
            <a href="cancel_order.php?id=<?= $order['id'] ?>"
               class="btn btn-outline-danger rounded-pill"
               onclick="return confirm('Are you sure you want to cancel this order?')">

                <i class="fas fa-times"></i> Cancel Order
            </a>
        <?php endif; ?>

    </div>

    <!-- Success Alert -->
    <?php if (isset($_GET['returned'])): ?>
        <div class="alert alert-success">
            Medicine returned successfully. Your refund will be processed soon.
        </div>
    <?php endif; ?>

    <!-- Tracking -->
    <?php if ($order['status'] != 'cancelled'): ?>

    <div class="detail-section">

        <h6>
            <i class="fas fa-route"></i> Order Tracking
        </h6>

        <div class="tracking-timeline">

            <?php
            $steps = [
                ['icon' => 'fa-clipboard-check', 'label' => 'Order Placed'],
                ['icon' => 'fa-cog', 'label' => 'Processing'],
                ['icon' => 'fa-shipping-fast', 'label' => 'Shipped'],
                ['icon' => 'fa-check-double', 'label' => 'Delivered']
            ];

            foreach ($steps as $i => $step):

                $class = '';

                if ($i < $current_index) {
                    $class = 'completed';
                } elseif ($i == $current_index) {
                    $class = 'active';
                }
            ?>

            <div class="track-step <?= $class ?>">

                <div class="icon-circle">
                    <i class="fas <?= ($i <= $current_index) ? 'fa-check' : $step['icon'] ?>"></i>
                </div>

                <div class="label">
                    <?= $step['label'] ?>
                </div>

            </div>

            <?php endforeach; ?>

        </div>

    </div>

    <?php else: ?>

    <div class="detail-section">
        <div class="text-center py-3">
            <i class="fas fa-times-circle fa-3x text-danger mb-3"></i>
            <h5 class="text-danger">This order has been cancelled</h5>
        </div>
    </div>

    <?php endif; ?>

    <div class="row">

        <!-- Order Items -->
        <div class="col-md-8">

            <div class="detail-section">

                <h6>
                    <i class="fas fa-pills"></i> Order Items
                </h6>

                <?php
                $subtotal = 0;

                while ($item = mysqli_fetch_assoc($order_items)):

                    // Skip returned item from subtotal
                    if ($item['returned'] == 0) {
                        $item_total = $item['price'] * $item['quantity'];
                        $subtotal += $item_total;
                    } else {
                        $item_total = 0;
                    }
                ?>

                <div class="item-row">

                    <img src="../assets/images/<?= $item['image'] ?: 'default.png' ?>">

                    <div class="flex-grow-1">

                        <strong>
                            <?= $item['name'] ?>

                            <?php if ($item['returned'] == 1): ?>
                                <span class="badge bg-danger ms-2">
                                    Returned
                                </span>
                            <?php endif; ?>
                        </strong>

                        <p class="mb-0 text-muted small">
                            <?= $item['manufacturer'] ? 'By ' . $item['manufacturer'] : '' ?>
                        </p>

                        <small class="text-muted">
                            Qty: <?= $item['quantity'] ?>
                            ×
                            <?= number_format($item['price'], 2) ?> ৳
                        </small>

                    </div>

                    <div class="text-end">

                        <?php if ($item['returned'] == 1): ?>

                            <strong class="text-danger">
                                Refunded
                            </strong>

                        <?php else: ?>

                            <strong>
                                <?= number_format($item['price'] * $item['quantity'], 2) ?> ৳
                            </strong>

                        <?php endif; ?>

                        <?php
                        $order_time = strtotime($order['created_at']);
                        $current_time = time();

                        $days_passed = ($current_time - $order_time) / (60 * 60 * 24);

                        $can_return = (
                            $days_passed <= 5 &&
                            $order['status'] == 'delivered' &&
                            $item['returned'] == 0
                        );
                        ?>

                        <?php if ($can_return): ?>

                            <div class="mt-2">

                                <a href="return_medicine.php?item_id=<?= $item['id'] ?>&order_id=<?= $order_id ?>"
                                   class="btn btn-sm btn-outline-danger"
                                   onclick="return confirm('Are you sure you want to return this medicine?')">

                                    <i class="fas fa-undo"></i> Return
                                </a>

                            </div>

                        <?php endif; ?>

                    </div>

                </div>

                <?php endwhile; ?>

                <hr>

                <?php
                $shipping = 5.00;
                $tax = $subtotal * 0.05;

                $final_total = $subtotal + $shipping + $tax;
                ?>

                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">Subtotal</span>
                    <span><?= number_format($subtotal, 2) ?> ৳</span>
                </div>

                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">Shipping</span>
                    <span><?= number_format($shipping, 2) ?> ৳</span>
                </div>

                <div class="d-flex justify-content-between mb-2">
                    <span class="text-muted">Tax (5%)</span>
                    <span><?= number_format($tax, 2) ?> ৳</span>
                </div>

                <hr>

                <div class="d-flex justify-content-between">

                    <strong class="fs-5">Total</strong>

                    <strong class="fs-5" style="color: #0f9b8e;">
                        <?= number_format($order['total_amount'], 2) ?> ৳
                    </strong>

                </div>

            </div>

        </div>

        <!-- Sidebar -->
        <div class="col-md-4">
            <a href="invoice.php?id=<?= $order['id'] ?>" 
   target="_blank"
   class="btn btn-outline-primary rounded-pill">
    <i class="fas fa-file-invoice"></i> View Invoice
</a>

            <!-- Payment -->
            <div class="detail-section">

                <h6>
                    <i class="fas fa-credit-card"></i> Payment
                </h6>

                <p class="mb-1">
                    <strong>Method:</strong>
                    <?= $order['payment_method'] ?>
                </p>

                <p class="mb-0">
                    <strong>Status:</strong>

                    <?php if ($order['status'] == 'cancelled'): ?>

                        <span class="badge bg-danger">
                            Refunded
                        </span>

                    <?php elseif ($returned_items > 0): ?>

                        <span class="badge bg-warning text-dark">
                            Refund Processing
                        </span>

                        <div class="mt-2 text-success small">
                            <i class="fas fa-check-circle"></i>
                            You will receive your refund very soon based on returned medicines.
                        </div>

                    <?php else: ?>

                        <span class="badge bg-success">
                            Paid
                        </span>

                    <?php endif; ?>

                </p>

            </div>

            <!-- Address -->
            <div class="detail-section">

                <h6>
                    <i class="fas fa-map-marker-alt"></i> Shipping Address
                </h6>

                <p style="white-space: pre-line; margin-bottom: 0;">
                    <?= nl2br(htmlspecialchars($order['shipping_address'])) ?>
                </p>

            </div>

            <!-- Help -->
            <div class="detail-section text-center">

                <h6>
                    <i class="fas fa-headset"></i> Need Help?
                </h6>

                <p class="text-muted small">
                    If you have any questions about your order, contact our support team.
                </p>

                <a href="#" class="btn btn-outline-primary btn-sm rounded-pill">
                    <i class="fas fa-envelope"></i> Contact Support
                </a>

            </div>

        </div>

    </div>

</div>

<footer class="bg-dark text-white text-center py-3 mt-5">
    <p class="mb-0">
        &copy; <?= date('Y') ?> PharmaCare. All rights reserved.
    </p>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>