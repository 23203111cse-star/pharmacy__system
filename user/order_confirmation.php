<?php
include '../auth/auth_check.php';
checkUser();
include '../config/database.php';

$user_id = $_SESSION['user_id'];

if (!isset($_GET['order_id'])) {
    header("Location: index.php");
    exit();
}

$order_id = intval($_GET['order_id']);

// Get order details (ensure it belongs to the logged-in user)
$order = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM orders WHERE id = $order_id AND user_id = $user_id"));

if (!$order) {
    header("Location: index.php");
    exit();
}

// Get order items
$order_items = mysqli_query($conn, "SELECT oi.*, m.name, m.image FROM order_items oi JOIN medicines m ON oi.medicine_id = m.id WHERE oi.order_id = $order_id");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Confirmed - PharmaCare</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body { background: #f4f6f9; }
        .confirmation-card {
            background: white;
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 5px 25px rgba(0,0,0,0.08);
            text-align: center;
            max-width: 700px;
            margin: 0 auto;
        }
        .success-icon {
            width: 100px;
            height: 100px;
            background: linear-gradient(135deg, #43e97b, #38f9d7);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            animation: scaleIn 0.5s ease;
        }
        .success-icon i {
            font-size: 50px;
            color: white;
        }
        @keyframes scaleIn {
            0% { transform: scale(0); }
            50% { transform: scale(1.2); }
            100% { transform: scale(1); }
        }
        .order-id {
            background: #e8f8f5;
            color: #0f9b8e;
            padding: 10px 25px;
            border-radius: 50px;
            font-size: 18px;
            font-weight: bold;
            display: inline-block;
            margin: 15px 0;
        }
        .detail-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 3px 15px rgba(0,0,0,0.05);
            margin-bottom: 20px;
        }
        .detail-card h6 {
            color: #1a5276;
            border-bottom: 2px solid #0f9b8e;
            padding-bottom: 8px;
            margin-bottom: 15px;
        }
        .item-row {
            display: flex;
            align-items: center;
            padding: 10px 0;
            border-bottom: 1px solid #f0f0f0;
        }
        .item-row:last-child { border-bottom: none; }
        .item-row img {
            width: 50px;
            height: 50px;
            border-radius: 8px;
            object-fit: cover;
            margin-right: 12px;
        }
        .timeline {
            display: flex;
            justify-content: space-between;
            position: relative;
            margin: 30px 0;
        }
        .timeline::before {
            content: '';
            position: absolute;
            top: 20px;
            left: 15%;
            right: 15%;
            height: 3px;
            background: #dee2e6;
        }
        .timeline-step {
            text-align: center;
            position: relative;
            z-index: 1;
        }
        .timeline-step .dot {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #dee2e6;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 8px;
            color: white;
            font-size: 16px;
        }
        .timeline-step.active .dot {
            background: #0f9b8e;
            box-shadow: 0 0 0 5px rgba(15, 155, 142, 0.2);
        }
        .timeline-step.active span {
            color: #0f9b8e;
            font-weight: bold;
        }
        .timeline-step span {
            font-size: 12px;
            color: #adb5bd;
        }
        .btn-continue {
            background: linear-gradient(135deg, #0f9b8e, #1a5276);
            border: none;
            color: white;
            padding: 12px 30px;
            border-radius: 10px;
        }
        .btn-continue:hover {
            background: linear-gradient(135deg, #1a5276, #0f9b8e);
            color: white;
        }

        /* Confetti animation */
        .confetti {
            position: fixed;
            width: 10px;
            height: 10px;
            top: -10px;
            animation: fall 3s linear forwards;
        }
        @keyframes fall {
            to { top: 100vh; transform: rotate(720deg); }
        }
    </style>
</head>
<body>

<?php include 'includes/navbar.php'; ?>

<div class="container py-5">

    <!-- Step Indicator -->
    <div class="d-flex justify-content-center mb-4">
        <div class="step-indicator" style="display:flex; gap: 10px; align-items: center;">
            <span class="badge bg-success rounded-pill px-3 py-2"><i class="fas fa-check"></i> Cart</span>
            <i class="fas fa-chevron-right text-muted"></i>
            <span class="badge bg-success rounded-pill px-3 py-2"><i class="fas fa-check"></i> Checkout</span>
            <i class="fas fa-chevron-right text-muted"></i>
            <span class="badge rounded-pill px-3 py-2" style="background: #0f9b8e;"><i class="fas fa-flag-checkered"></i> Confirmation</span>
        </div>
    </div>

    <!-- Success Card -->
    <div class="confirmation-card mb-4">
        <div class="success-icon">
            <i class="fas fa-check"></i>
        </div>
        <h2 class="fw-bold">Order Placed Successfully! 🎉</h2>
        <p class="text-muted">Thank you for your purchase. Your order has been received and is being processed.</p>
        <div class="order-id">
            Order #<?= str_pad($order['id'], 6, '0', STR_PAD_LEFT) ?>
        </div>
        <p class="text-muted mt-2">
            <i class="fas fa-calendar"></i> <?= date('F d, Y \a\t h:i A', strtotime($order['created_at'])) ?>
        </p>
    </div>

    <!-- Order Tracking Timeline -->
    <div class="detail-card">
        <h6><i class="fas fa-route"></i> Order Status</h6>
        <div class="timeline">
            <div class="timeline-step active">
                <div class="dot"><i class="fas fa-check"></i></div>
                <span>Order Placed</span>
            </div>
            <div class="timeline-step">
                <div class="dot"><i class="fas fa-cog"></i></div>
                <span>Processing</span>
            </div>
            <div class="timeline-step">
                <div class="dot"><i class="fas fa-shipping-fast"></i></div>
                <span>Shipped</span>
            </div>
            <div class="timeline-step">
                <div class="dot"><i class="fas fa-home"></i></div>
                <span>Delivered</span>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Order Items -->
        <div class="col-md-7">
            <div class="detail-card">
                <h6><i class="fas fa-pills"></i> Order Items</h6>
                <?php while ($item = mysqli_fetch_assoc($order_items)): ?>
                <div class="item-row">
                    <img src="../assets/images/<?= $item['image'] ?: 'default.png' ?>" alt="<?= $item['name'] ?>">
                    <div class="flex-grow-1">
                        <strong><?= $item['name'] ?></strong>
                        <p class="mb-0 text-muted small">Qty: <?= $item['quantity'] ?> × <?= number_format($item['price'], 2) ?>৳</p>
                    </div>
                    <strong><?= number_format($item['price'] * $item['quantity'], 2) ?>৳</strong>
                </div>
                <?php endwhile; ?>

                <hr>
                <div class="d-flex justify-content-between">
                    <strong>Payment Method</strong>
                    <span>
                        <?php 
                            $icon = 'money-bill-wave';
                            if ($order['payment_method'] == 'Credit/Debit Card') $icon = 'credit-card';
                            if ($order['payment_method'] == 'bKash') $icon = 'mobile-alt';
                        ?>
                        <i class="fas fa-<?= $icon ?>"></i> <?= $order['payment_method'] ?>
                    </span>
                </div>
                <div class="d-flex justify-content-between mt-2">
                    <strong class="fs-5">Total Paid</strong>
                    <strong class="fs-5" style="color: #0f9b8e;"><?= number_format($order['total_amount'], 2) ?>৳</strong>
                </div>
            </div>
        </div>

        <!-- Shipping Address -->
        <div class="col-md-5">
            <div class="detail-card">
                <h6><i class="fas fa-map-marker-alt"></i> Shipping Address</h6>
                <p style="white-space: pre-line;"><?= nl2br(htmlspecialchars($order['shipping_address'])) ?></p>
            </div>

            <div class="detail-card">
                <h6><i class="fas fa-info-circle"></i> What's Next?</h6>
                <ul class="list-unstyled">
                    <li class="mb-2">
                        <i class="fas fa-envelope text-primary"></i> 
                        Order confirmation sent to your email
                    </li>
                    <li class="mb-2">
                        <i class="fas fa-box text-warning"></i> 
                        We'll notify you when your order ships
                    </li>
                    <li class="mb-2">
                        <i class="fas fa-truck text-info"></i> 
                        Expected delivery: <strong>3-5 business days</strong>
                    </li>
                </ul>
            </div>
        </div>
    </div>

    <!-- Action Buttons -->
    <div class="text-center mt-4">
        <a href="my_orders.php" class="btn btn-continue me-3">
            <i class="fas fa-list"></i> View My Orders
        </a>
        <a href="index.php" class="btn btn-outline-secondary px-4 py-2" style="border-radius: 10px;">
            <i class="fas fa-shopping-bag"></i> Continue Shopping
        </a>
    </div>
</div>

<!-- Footer -->
<footer class="bg-dark text-white text-center py-3 mt-5">
    <p class="mb-0">&copy; <?= date('Y') ?> PharmaCare. All rights reserved.</p>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<!-- Confetti Effect -->
<script>
    function createConfetti() {
        const colors = ['#0f9b8e', '#1a5276', '#43e97b', '#f5576c', '#4facfe', '#ffd700'];
        
        for (let i = 0; i < 50; i++) {
            setTimeout(() => {
                const confetti = document.createElement('div');
                confetti.className = 'confetti';
                confetti.style.left = Math.random() * 100 + 'vw';
                confetti.style.background = colors[Math.floor(Math.random() * colors.length)];
                confetti.style.borderRadius = Math.random() > 0.5 ? '50%' : '0';
                confetti.style.width = (Math.random() * 10 + 5) + 'px';
                confetti.style.height = (Math.random() * 10 + 5) + 'px';
                confetti.style.animationDuration = (Math.random() * 2 + 2) + 's';
                document.body.appendChild(confetti);

                setTimeout(() => confetti.remove(), 4000);
            }, i * 50);
        }
    }
    
    // Trigger confetti on page load
    createConfetti();
</script>
</body>
</html>