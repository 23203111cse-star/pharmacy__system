<?php
include '../auth/auth_check.php';
checkUser();
include '../config/database.php';

$user_id = $_SESSION['user_id'];

// Filter by status
$status_filter = isset($_GET['status']) ? mysqli_real_escape_string($conn, $_GET['status']) : '';
$where = "WHERE o.user_id = $user_id";
if ($status_filter) $where .= " AND o.status = '$status_filter'";

$orders = mysqli_query($conn, "SELECT o.* FROM orders o $where ORDER BY o.created_at DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders - PharmaCare</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body { background: #f4f6f9; }
        .order-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 20px;
            box-shadow: 0 3px 15px rgba(0,0,0,0.05);
            transition: 0.3s;
            border-left: 4px solid;
        }
        .order-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        }
        .order-card.pending { border-left-color: #ffc107; }
        .order-card.processing { border-left-color: #17a2b8; }
        .order-card.shipped { border-left-color: #6f42c1; }
        .order-card.delivered { border-left-color: #28a745; }
        .order-card.cancelled { border-left-color: #dc3545; }
        
        .status-badge {
            padding: 6px 15px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
        }
        .filter-btn {
            border-radius: 20px;
            padding: 8px 20px;
            margin: 3px;
            border: 2px solid #dee2e6;
            background: white;
            color: #495057;
            text-decoration: none;
            display: inline-block;
            transition: 0.3s;
        }
        .filter-btn:hover, .filter-btn.active {
            background: #0f9b8e;
            border-color: #0f9b8e;
            color: white;
        }
        .order-items-preview {
            display: flex;
            gap: 8px;
            margin-top: 10px;
        }
        .order-items-preview img {
            width: 45px;
            height: 45px;
            border-radius: 8px;
            object-fit: cover;
            border: 2px solid #eee;
        }
        .order-items-preview .more-items {
            width: 45px;
            height: 45px;
            border-radius: 8px;
            background: #e8f8f5;
            color: #0f9b8e;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 13px;
        }
        .empty-state {
            text-align: center;
            padding: 60px 20px;
        }
        .empty-state i {
            font-size: 60px;
            color: #dee2e6;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>

<?php include 'includes/navbar.php'; ?>

<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3><i class="fas fa-shopping-bag"></i> My Orders</h3>
        <a href="index.php" class="btn btn-outline-secondary rounded-pill">
            <i class="fas fa-plus"></i> New Order
        </a>
    </div>

    <!-- Status Filters -->
    <div class="mb-4">
        <a href="my_orders.php" class="filter-btn <?= !$status_filter ? 'active' : '' ?>">
            <i class="fas fa-list"></i> All
        </a>
        <a href="my_orders.php?status=pending" class="filter-btn <?= $status_filter == 'pending' ? 'active' : '' ?>">
            <i class="fas fa-clock"></i> Pending
        </a>
        <a href="my_orders.php?status=processing" class="filter-btn <?= $status_filter == 'processing' ? 'active' : '' ?>">
            <i class="fas fa-cog"></i> Processing
        </a>
        <a href="my_orders.php?status=shipped" class="filter-btn <?= $status_filter == 'shipped' ? 'active' : '' ?>">
            <i class="fas fa-truck"></i> Shipped
        </a>
        <a href="my_orders.php?status=delivered" class="filter-btn <?= $status_filter == 'delivered' ? 'active' : '' ?>">
            <i class="fas fa-check-circle"></i> Delivered
        </a>
        <a href="my_orders.php?status=cancelled" class="filter-btn <?= $status_filter == 'cancelled' ? 'active' : '' ?>">
            <i class="fas fa-times-circle"></i> Cancelled
        </a>
    </div>

    <!-- Orders List -->
    <?php if (mysqli_num_rows($orders) > 0): ?>
        <?php while ($order = mysqli_fetch_assoc($orders)): 
            // Get order items preview
            $items = mysqli_query($conn, "SELECT oi.*, m.name, m.image FROM order_items oi JOIN medicines m ON oi.medicine_id = m.id WHERE oi.order_id = {$order['id']}");
            $item_count = mysqli_num_rows($items);
            
            // Status colors
            $status_colors = [
                'pending' => 'warning',
                'processing' => 'info',
                'shipped' => 'primary',
                'delivered' => 'success',
                'cancelled' => 'danger'
            ];
            $badge_color = $status_colors[$order['status']] ?? 'secondary';
        ?>
        <div class="order-card <?= $order['status'] ?>">
            <div class="row align-items-center">
                <div class="col-md-3">
                    <small class="text-muted">Order ID</small>
                    <h5 class="mb-0">#<?= str_pad($order['id'], 6, '0', STR_PAD_LEFT) ?></h5>
                    <small class="text-muted">
                        <i class="fas fa-calendar"></i> <?= date('M d, Y', strtotime($order['created_at'])) ?>
                    </small>
                </div>
                <div class="col-md-3">
                    <small class="text-muted">Items</small>
                    <div class="order-items-preview">
                        <?php 
                        $count = 0;
                        while ($item = mysqli_fetch_assoc($items)): 
                            $count++;
                            if ($count <= 3):
                        ?>
                            <img src="../assets/images/<?= $item['image'] ?: 'default.png' ?>" 
                                 alt="<?= $item['name'] ?>" title="<?= $item['name'] ?>">
                        <?php 
                            endif;
                        endwhile; 
                        if ($item_count > 3):
                        ?>
                            <div class="more-items">+<?= $item_count - 3 ?></div>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="col-md-2">
                    <small class="text-muted">Total</small>
                    <h5 class="mb-0 text-success"><?= number_format($order['total_amount'], 2) ?>৳</h5>
                </div>
                <div class="col-md-2">
                    <small class="text-muted">Status</small><br>
                    <span class="badge bg-<?= $badge_color ?> status-badge">
                        <?= ucfirst($order['status']) ?>
                    </span>
                </div>
                <div class="col-md-2 text-end">
                    <a href="order_detail.php?id=<?= $order['id'] ?>" class="btn btn-outline-primary btn-sm rounded-pill">
                        <i class="fas fa-eye"></i> View Details
                    </a>
                    <?php if ($order['status'] == 'pending'): ?>
                    <a href="cancel_order.php?id=<?= $order['id'] ?>" 
                       class="btn btn-outline-danger btn-sm rounded-pill mt-1"
                       onclick="return confirm('Are you sure you want to cancel this order?')">
                        <i class="fas fa-times"></i> Cancel
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endwhile; ?>

    <?php else: ?>
        <div class="empty-state">
            <i class="fas fa-shopping-bag d-block"></i>
            <h4 class="text-muted">No orders found</h4>
            <p class="text-muted">
                <?= $status_filter ? "You don't have any $status_filter orders." : "You haven't placed any orders yet." ?>
            </p>
            <a href="index.php" class="btn mt-3" style="background: #0f9b8e; color: white; border-radius: 10px; padding: 10px 30px;">
                <i class="fas fa-shopping-cart"></i> Start Shopping
            </a>
        </div>
    <?php endif; ?>
</div>

<footer class="bg-dark text-white text-center py-3 mt-5">
    <p class="mb-0">&copy; <?= date('Y') ?> well fresh Pharma. All rights reserved.</p>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>