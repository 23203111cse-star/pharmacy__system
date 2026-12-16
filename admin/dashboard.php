<?php
include '../auth/auth_check.php';   
checkAdmin();
include '../config/database.php';

/* =========================
   BASIC STATS
========================= */
$med_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM medicines"))['total'];

$order_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM orders"))['total'];

$pos_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM pos_sales"))['total'];

/* =========================
   TOTAL SALES (ONLINE + POS)
========================= */
$total_sales = $order_count + $pos_count;

/* =========================
   REVENUE CALCULATION
========================= */
$online_revenue = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT COALESCE(SUM(total_amount),0) as total 
    FROM orders 
    WHERE status='delivered'
"))['total'];

$pos_revenue = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT COALESCE(SUM(total_amount),0) as total 
    FROM pos_sales
"))['total'];

$revenue = $online_revenue + $pos_revenue;

/* =========================
   RECENT ORDERS
========================= */
$recent_orders = mysqli_query($conn, "
    SELECT o.*, u.full_name 
    FROM orders o 
    JOIN users u ON o.user_id = u.id 
    ORDER BY o.created_at DESC 
    LIMIT 5
");

include 'includes/header.php';
include 'includes/sidebar.php';
?>

<div class="main-content">

    <!-- TOP BAR -->
    <div class="top-bar">
        <h4><i class="fas fa-tachometer-alt"></i> Dashboard</h4>
        <div>
            <span class="me-3">
                Welcome, <strong><?= $_SESSION['user_name'] ?></strong>
            </span>

            <i class="fas fa-bell fa-lg text-muted me-3"></i>

            <img src="https://ui-avatars.com/api/?name=<?= urlencode($_SESSION['user_name']) ?>&background=0f9b8e&color=fff" 
                 class="rounded-circle" width="40">
        </div>
    </div>

    <!-- STATS CARDS -->
    <div class="row mb-4">

        <!-- Medicines -->
        <div class="col-md-3">
            <div class="stat-card">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <p class="text-muted mb-1">Total Medicines</p>
                        <h3><?= $med_count ?></h3>
                    </div>
                    <div class="icon" style="background: linear-gradient(135deg, #667eea, #764ba2);">
                        <i class="fas fa-pills"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Orders -->
        <div class="col-md-3">
            <div class="stat-card">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <p class="text-muted mb-1">Online Orders</p>
                        <h3><?= $order_count ?></h3>
                    </div>
                    <div class="icon" style="background: linear-gradient(135deg, #f093fb, #f5576c);">
                        <i class="fas fa-shopping-cart"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Total Sales (NEW) -->
        <div class="col-md-3">
            <div class="stat-card">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <p class="text-muted mb-1">Total Sales</p>
                        <h3><?= $total_sales ?></h3>
                    </div>
                    <div class="icon" style="background: linear-gradient(135deg, #ff9966, #ff5e62);">
                        <i class="fas fa-receipt"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Revenue (UPDATED) -->
        <div class="col-md-3">
            <div class="stat-card">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <p class="text-muted mb-1">Revenue</p>
                        <h3><?= number_format($revenue, 2) ?> ৳</h3>
                    </div>
                    <div class="icon" style="background: linear-gradient(135deg, #43e97b, #38f9d7);">
                        <i class="fas fa-dollar-sign"></i>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <!-- RECENT ORDERS -->
    <div class="table-container">

        <h5 class="mb-3">
            <i class="fas fa-clock"></i> Recent Orders
        </h5>

        <table class="table table-hover">

            <thead>
                <tr>
                    <th>Order ID</th>
                    <th>Customer</th>
                    <th>Amount</th>
                    <th>Status</th>
                    <th>Date</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>

                <?php while ($order = mysqli_fetch_assoc($recent_orders)): ?>
                <tr>

                    <td>#<?= $order['id'] ?></td>

                    <td><?= $order['full_name'] ?></td>

                    <td><?= number_format($order['total_amount'], 2) ?> ৳</td>

                    <td>
                        <span class="badge bg-<?= 
                            $order['status'] == 'delivered' ? 'success' : 
                            ($order['status'] == 'pending' ? 'warning' : 
                            ($order['status'] == 'cancelled' ? 'danger' : 'info')) 
                        ?>">
                            <?= ucfirst($order['status']) ?>
                        </span>
                    </td>

                    <td><?= date('M d, Y', strtotime($order['created_at'])) ?></td>

                    <td>
                        <a href="order_detail.php?id=<?= $order['id'] ?>" class="btn btn-sm btn-outline-primary">
                            <i class="fas fa-eye"></i>
                        </a>
                    </td>

                </tr>
                <?php endwhile; ?>

            </tbody>

        </table>

    </div>

</div>

<?php include 'includes/footer.php'; ?>