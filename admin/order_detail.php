<?php
include '../auth/auth_check.php';
checkAdmin();
include '../config/database.php';

if (!isset($_GET['id'])) {
    header("Location: orders.php");
    exit();
}

$order_id = intval($_GET['id']);

// Handle status update from detail page
if (isset($_POST['update_status'])) {
    $new_status = mysqli_real_escape_string($conn, $_POST['new_status']);
    $admin_note = mysqli_real_escape_string($conn, $_POST['admin_note'] ?? '');
    $allowed = ['pending', 'processing', 'shipped', 'delivered', 'cancelled'];

    if (in_array($new_status, $allowed)) {
        if ($new_status == 'cancelled') {
            $current = mysqli_fetch_assoc(mysqli_query($conn, "SELECT status FROM orders WHERE id = $order_id"));
            if ($current && $current['status'] != 'cancelled') {
                $items = mysqli_query($conn, "SELECT * FROM order_items WHERE order_id = $order_id");
                while ($item = mysqli_fetch_assoc($items)) {
                    mysqli_query($conn, "UPDATE medicines SET quantity = quantity + {$item['quantity']} WHERE id = {$item['medicine_id']}");
                }
            }
        }
        mysqli_query($conn, "UPDATE orders SET status = '$new_status' WHERE id = $order_id");
        $_SESSION['flash'] = "Order status updated to " . ucfirst($new_status);
        $_SESSION['flash_type'] = "success";
    }
    header("Location: order_detail.php?id=$order_id");
    exit();
}

// Get order
$order = mysqli_fetch_assoc(mysqli_query($conn, "SELECT o.*, u.full_name, u.email, u.phone, u.address as user_address 
                                                  FROM orders o JOIN users u ON o.user_id = u.id WHERE o.id = $order_id"));
if (!$order) {
    header("Location: orders.php");
    exit();
}

// Get order items
$order_items = mysqli_query($conn, "SELECT oi.*, m.name, m.image, m.manufacturer, m.requires_prescription 
                                     FROM order_items oi JOIN medicines m ON oi.medicine_id = m.id 
                                     WHERE oi.order_id = $order_id");

// Timeline steps
$statuses = ['pending', 'processing', 'shipped', 'delivered'];
$current_index = array_search($order['status'], $statuses);
if ($order['status'] == 'cancelled') $current_index = -1;

$status_colors = [
    'pending' => ['bg' => 'warning', 'color' => '#ffc107'],
    'processing' => ['bg' => 'info', 'color' => '#17a2b8'],
    'shipped' => ['bg' => 'primary', 'color' => '#6f42c1'],
    'delivered' => ['bg' => 'success', 'color' => '#28a745'],
    'cancelled' => ['bg' => 'danger', 'color' => '#dc3545']
];

include 'includes/header.php';
include 'includes/sidebar.php';
?>

<style>
    .order-detail-header {
        background: linear-gradient(135deg, #1a5276, #0f9b8e);
        color: white;
        border-radius: 15px;
        padding: 30px;
        margin-bottom: 25px;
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
        padding-bottom: 10px;
        margin-bottom: 20px;
        font-weight: 600;
    }
    .detail-card h6 i { color: #0f9b8e; margin-right: 8px; }
    .item-row {
        display: flex;
        align-items: center;
        padding: 15px 0;
        border-bottom: 1px solid #f0f0f0;
    }
    .item-row:last-child { border-bottom: none; }
    .item-row img {
        width: 65px;
        height: 65px;
        border-radius: 10px;
        object-fit: cover;
        margin-right: 15px;
        border: 2px solid #eee;
    }
    .timeline-vertical {
        position: relative;
        padding-left: 40px;
    }
    .timeline-vertical::before {
        content: '';
        position: absolute;
        left: 15px;
        top: 0;
        bottom: 0;
        width: 3px;
        background: #dee2e6;
    }
    .timeline-item {
        position: relative;
        padding-bottom: 25px;
    }
    .timeline-item:last-child { padding-bottom: 0; }
    .timeline-item .dot {
        position: absolute;
        left: -32px;
        width: 28px;
        height: 28px;
        border-radius: 50%;
        background: #dee2e6;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 12px;
    }
    .timeline-item.completed .dot { background: #28a745; }
    .timeline-item.active .dot { 
        background: #0f9b8e; 
        box-shadow: 0 0 0 5px rgba(15, 155, 142, 0.2);
    }
    .timeline-item.cancelled .dot { background: #dc3545; }
    .status-update-card {
        border: 2px dashed #0f9b8e;
        border-radius: 15px;
        padding: 25px;
        background: #f0faf9;
    }
    .status-btn {
        padding: 10px 20px;
        border-radius: 10px;
        border: 2px solid;
        background: white;
        cursor: pointer;
        transition: 0.3s;
        text-align: center;
        flex: 1;
    }
    .status-btn:hover { transform: translateY(-2px); }
    .status-btn.active-status { color: white !important; }
    .status-btn input { display: none; }
    .info-item {
        display: flex;
        justify-content: space-between;
        padding: 8px 0;
        border-bottom: 1px solid #f5f5f5;
    }
    .info-item:last-child { border-bottom: none; }
    .info-item .label { color: #6c757d; }
</style>

<div class="main-content">
    <!-- Back Button -->
    <a href="orders.php" class="text-decoration-none text-muted mb-3 d-inline-block">
        <i class="fas fa-arrow-left"></i> Back to Orders
    </a>

    <!-- Flash Message -->
    <?php if (isset($_SESSION['flash'])): ?>
        <div class="alert alert-<?= $_SESSION['flash_type'] ?> alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle"></i> <?= $_SESSION['flash'] ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php unset($_SESSION['flash'], $_SESSION['flash_type']); ?>
    <?php endif; ?>

    <!-- Order Header -->
    <div class="order-detail-header">
        <div class="row align-items-center">
            <div class="col-md-6">
                <h3 class="mb-1">
                    <i class="fas fa-receipt"></i> Order #<?= str_pad($order['id'], 6, '0', STR_PAD_LEFT) ?>
                </h3>
                <p class="mb-0 opacity-75">
                    <i class="fas fa-calendar"></i> <?= date('F d, Y \a\t h:i A', strtotime($order['created_at'])) ?>
                </p>
            </div>
            <div class="col-md-6 text-md-end">
                <span class="badge bg-<?= $status_colors[$order['status']]['bg'] ?> px-4 py-2" style="font-size: 16px;">
                    <?= ucfirst($order['status']) ?>
                </span>
                <div class="mt-2">
                    <a href="invoice.php?id=<?= $order['id'] ?>" target="_blank" class="btn btn-sm btn-light">
                        <i class="fas fa-file-invoice"></i> Invoice
                    </a>
                    <button class="btn btn-sm btn-light" onclick="window.print()">
                        <i class="fas fa-print"></i> Print
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Left Column -->
        <div class="col-lg-8">

            <!-- Order Items -->
            <div class="detail-card">
                <h6><i class="fas fa-pills"></i> Order Items (<?= mysqli_num_rows($order_items) ?>)</h6>
                <?php
                $subtotal = 0;
                while ($item = mysqli_fetch_assoc($order_items)):
                    $item_total = $item['price'] * $item['quantity'];
                    $subtotal += $item_total;
                ?>
                <div class="item-row">
                    <img src="../assets/images/<?= $item['image'] ?: 'default.png' ?>" alt="<?= $item['name'] ?>">
                    <div class="flex-grow-1">
                        <strong><?= $item['name'] ?></strong>
                        <?php if ($item['requires_prescription']): ?>
                            <span class="badge bg-warning ms-1">Rx</span>
                        <?php endif; ?>
                        <p class="mb-0 text-muted small">
                            <?= $item['manufacturer'] ? 'By ' . $item['manufacturer'] : '' ?>
                        </p>
                        <small class="text-muted">
                            <?= number_format($item['price'], 2) ?> ৳ × <?= $item['quantity'] ?>
                        </small>
                    </div>
                    <strong><?= number_format($item_total, 2) ?> ৳</strong>
                </div>
                <?php endwhile; ?>

                <!-- Price Summary -->
                <hr>
                <?php
                $shipping = 5.00;
                $tax = $subtotal * 0.05;
                ?>
                <div class="info-item">
                    <span class="label">Subtotal</span>
                    <span><?= number_format($subtotal, 2) ?> ৳</span>
                </div>
                <div class="info-item">
                    <span class="label">Shipping</span>
                    <span><?= number_format($shipping, 2) ?> ৳</span>
                </div>
                <div class="info-item">
                    <span class="label">Tax (5%)</span>
                    <span><?= number_format($tax, 2) ?> ৳</span>
                </div>
                <div class="info-item" style="border-top: 2px solid #0f9b8e; padding-top: 12px; margin-top: 5px;">
                    <strong class="fs-5">Grand Total</strong>
                    <strong class="fs-5" style="color: #0f9b8e;"><?= number_format($order['total_amount'], 2) ?> ৳</strong>
                </div>
            </div>

            <!-- Update Status Section -->
            <div class="status-update-card mb-4">
                <h6 class="mb-3" style="color: #0f9b8e;">
                    <i class="fas fa-sync-alt"></i> Update Order Status
                </h6>
                <form method="POST">
                    <div class="d-flex gap-2 mb-3 flex-wrap">
                        <?php
                        $btn_config = [
                            'pending' => ['icon' => 'clock', 'color' => '#ffc107', 'text' => '#333'],
                            'processing' => ['icon' => 'cog', 'color' => '#17a2b8', 'text' => '#fff'],
                            'shipped' => ['icon' => 'truck', 'color' => '#6f42c1', 'text' => '#fff'],
                            'delivered' => ['icon' => 'check-double', 'color' => '#28a745', 'text' => '#fff'],
                            'cancelled' => ['icon' => 'times-circle', 'color' => '#dc3545', 'text' => '#fff']
                        ];
                        foreach ($btn_config as $status => $cfg):
                            $is_current = ($order['status'] == $status);
                        ?>
                        <label class="status-btn <?= $is_current ? 'active-status' : '' ?>" 
                               style="border-color: <?= $cfg['color'] ?>; 
                                      color: <?= $cfg['color'] ?>;
                                      <?= $is_current ? 'background:' . $cfg['color'] . ';color:' . $cfg['text'] . ';' : '' ?>">
                            <input type="radio" name="new_status" value="<?= $status ?>" <?= $is_current ? 'checked' : '' ?>>
                            <i class="fas fa-<?= $cfg['icon'] ?> me-1"></i>
                            <?= ucfirst($status) ?>
                            <?= $is_current ? ' ✓' : '' ?>
                        </label>
                        <?php endforeach; ?>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small text-muted">Admin Note (Optional)</label>
                        <textarea name="admin_note" class="form-control" rows="2" 
                                  placeholder="Add a note about this status change..." 
                                  style="border-radius: 10px;"></textarea>
                    </div>

                    <button type="submit" name="update_status" value="1" class="btn text-white px-4" 
                            style="background: #0f9b8e; border-radius: 10px;"
                            onclick="return confirm('Are you sure you want to update this order status?')">
                        <i class="fas fa-save"></i> Update Status
                    </button>
                </form>
            </div>
        </div>

        <!-- Right Column -->
        <div class="col-lg-4">

            <!-- Customer Info -->
            <div class="detail-card">
                <h6><i class="fas fa-user"></i> Customer Information</h6>
                <div class="text-center mb-3">
                    <img src="https://ui-avatars.com/api/?name=<?= urlencode($order['full_name']) ?>&background=0f9b8e&color=fff&size=80" 
                         class="rounded-circle" width="80">
                    <h5 class="mt-2 mb-0"><?= $order['full_name'] ?></h5>
                </div>
                <div class="info-item">
                    <span class="label"><i class="fas fa-envelope me-1"></i> Email</span>
                    <a href="mailto:<?= $order['email'] ?>"><?= $order['email'] ?></a>
                </div>
                <div class="info-item">
                    <span class="label"><i class="fas fa-phone me-1"></i> Phone</span>
                    <span><?= $order['phone'] ?: 'N/A' ?></span>
                </div>
                <div class="info-item">
                    <span class="label"><i class="fas fa-shopping-bag me-1"></i> Total Orders</span>
                    <?php 
                    $user_orders = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as cnt FROM orders WHERE user_id = {$order['user_id']}"));
                    ?>
                    <span class="badge bg-primary"><?= $user_orders['cnt'] ?></span>
                </div>
            </div>

            <!-- Shipping Address -->
            <div class="detail-card">
                <h6><i class="fas fa-map-marker-alt"></i> Shipping Address</h6>
                <p style="white-space: pre-line; margin-bottom: 0; line-height: 1.8;">
                    <?= nl2br(htmlspecialchars($order['shipping_address'])) ?>
                </p>
            </div>

            <!-- Payment Info -->
            <div class="detail-card">
                <h6><i class="fas fa-credit-card"></i> Payment Information</h6>
                <div class="info-item">
                    <span class="label">Method</span>
                    <span><?= $order['payment_method'] ?></span>
                </div>
                <div class="info-item">
                    <span class="label">Amount</span>
                    <strong class="text-success"><?= number_format($order['total_amount'], 2) ?> ৳</strong>
                </div>
                <div class="info-item">
                    <span class="label">Status</span>
                    <span class="badge bg-<?= $order['status'] == 'cancelled' ? 'danger' : 'success' ?>">
                        <?= $order['status'] == 'cancelled' ? 'Refunded' : 'Paid' ?>
                    </span>
                </div>
            </div>

            <!-- Order Timeline -->
            <div class="detail-card">
                <h6><i class="fas fa-history"></i> Order Timeline</h6>
                <div class="timeline-vertical">
                    <?php
                    $timeline = [
                        ['status' => 'pending', 'icon' => 'check', 'label' => 'Order Placed', 'desc' => 'Order received from customer'],
                        ['status' => 'processing', 'icon' => 'cog', 'label' => 'Processing', 'desc' => 'Order is being prepared'],
                        ['status' => 'shipped', 'icon' => 'truck', 'label' => 'Shipped', 'desc' => 'Package on the way'],
                        ['status' => 'delivered', 'icon' => 'check-double', 'label' => 'Delivered', 'desc' => 'Order delivered successfully']
                    ];

                    if ($order['status'] == 'cancelled'):
                    ?>
                        <div class="timeline-item cancelled">
                            <div class="dot"><i class="fas fa-times"></i></div>
                            <strong>Order Cancelled</strong>
                            <p class="text-muted small mb-0">This order was cancelled</p>
                        </div>
                    <?php else:
                        foreach ($timeline as $i => $t):
                            $class = '';
                            if ($i < $current_index) $class = 'completed';
                            elseif ($i == $current_index) $class = 'active';
                    ?>
                        <div class="timeline-item <?= $class ?>">
                            <div class="dot"><i class="fas fa-<?= ($i <= $current_index) ? 'check' : $t['icon'] ?>"></i></div>
                            <strong><?= $t['label'] ?></strong>
                            <p class="text-muted small mb-0"><?= $t['desc'] ?></p>
                        </div>
                    <?php 
                        endforeach;
                    endif; 
                    ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    // Status button toggle styling
    document.querySelectorAll('.status-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            // Remove active from all
            document.querySelectorAll('.status-btn').forEach(b => {
                b.classList.remove('active-status');
                b.style.color = b.style.borderColor;
                b.style.background = 'white';
            });
            // Activate this one
            this.classList.add('active-status');
            this.style.background = this.style.borderColor;
            this.style.color = 'white';
        });
    });
</script>

<?php include 'includes/footer.php'; ?>