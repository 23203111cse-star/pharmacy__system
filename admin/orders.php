<?php
include '../auth/auth_check.php';
checkAdmin();
include '../config/database.php';

// Handle status update via AJAX
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'update_status') {
    $order_id = intval($_POST['order_id']);
    $new_status = mysqli_real_escape_string($conn, $_POST['status']);
    $allowed = ['pending', 'processing', 'shipped', 'delivered', 'cancelled'];

    if (in_array($new_status, $allowed)) {
        // If cancelling, restore stock
        if ($new_status == 'cancelled') {
            $current = mysqli_fetch_assoc(mysqli_query($conn, "SELECT status FROM orders WHERE id = $order_id"));
            if ($current['status'] != 'cancelled') {
                $items = mysqli_query($conn, "SELECT * FROM order_items WHERE order_id = $order_id");
                while ($item = mysqli_fetch_assoc($items)) {
                    mysqli_query($conn, "UPDATE medicines SET quantity = quantity + {$item['quantity']} WHERE id = {$item['medicine_id']}");
                }
            }
        }

        mysqli_query($conn, "UPDATE orders SET status = '$new_status' WHERE id = $order_id");

        if (isset($_POST['ajax'])) {
            echo json_encode(['success' => true, 'message' => 'Status updated successfully']);
            exit();
        }
    }
    header("Location: orders.php");
    exit();
}

// Handle bulk actions
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['bulk_action'])) {
    $bulk_action = mysqli_real_escape_string($conn, $_POST['bulk_action']);
    $order_ids = isset($_POST['order_ids']) ? $_POST['order_ids'] : [];

    if (!empty($order_ids) && in_array($bulk_action, ['processing', 'shipped', 'delivered', 'cancelled'])) {
        foreach ($order_ids as $oid) {
            $oid = intval($oid);

            if ($bulk_action == 'cancelled') {
                $current = mysqli_fetch_assoc(mysqli_query($conn, "SELECT status FROM orders WHERE id = $oid"));
                if ($current['status'] != 'cancelled') {
                    $items = mysqli_query($conn, "SELECT * FROM order_items WHERE order_id = $oid");
                    while ($item = mysqli_fetch_assoc($items)) {
                        mysqli_query($conn, "UPDATE medicines SET quantity = quantity + {$item['quantity']} WHERE id = {$item['medicine_id']}");
                    }
                }
            }

            mysqli_query($conn, "UPDATE orders SET status = '$bulk_action' WHERE id = $oid");
        }
        $_SESSION['flash_msg'] = count($order_ids) . " order(s) updated to " . ucfirst($bulk_action);
        $_SESSION['flash_type'] = "success";
    }
    header("Location: orders.php");
    exit();
}

// Filters
$status_filter = isset($_GET['status']) ? mysqli_real_escape_string($conn, $_GET['status']) : '';
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'newest';

$where = "WHERE 1=1";
if ($status_filter) $where .= " AND o.status = '$status_filter'";
if ($search) $where .= " AND (u.full_name LIKE '%$search%' OR u.email LIKE '%$search%' OR o.id LIKE '%$search%')";
if ($date_from) $where .= " AND DATE(o.created_at) >= '$date_from'";
if ($date_to) $where .= " AND DATE(o.created_at) <= '$date_to'";

$order_by = ($sort == 'oldest') ? 'o.created_at ASC' : (($sort == 'amount_high') ? 'o.total_amount DESC' : (($sort == 'amount_low') ? 'o.total_amount ASC' : 'o.created_at DESC'));

// Pagination
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$per_page = 10;
$offset = ($page - 1) * $per_page;

$total_result = mysqli_query($conn, "SELECT COUNT(*) as total FROM orders o JOIN users u ON o.user_id = u.id $where");
$total_orders = mysqli_fetch_assoc($total_result)['total'];
$total_pages = ceil($total_orders / $per_page);

// Get orders
$orders = mysqli_query($conn, "
    SELECT o.*, u.full_name, u.email, u.phone,
           (SELECT COUNT(*) FROM order_items WHERE order_id = o.id) as item_count
    FROM orders o 
    JOIN users u ON o.user_id = u.id 
    $where 
    ORDER BY $order_by 
    LIMIT $offset, $per_page
");

// Stats
$stats = [];
$stat_query = mysqli_query($conn, "SELECT status, COUNT(*) as count, SUM(total_amount) as total FROM orders GROUP BY status");
while ($s = mysqli_fetch_assoc($stat_query)) {
    $stats[$s['status']] = $s;
}
$total_revenue = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COALESCE(SUM(total_amount), 0) as total FROM orders WHERE status != 'cancelled'"))['total'];

include 'includes/header.php';
include 'includes/sidebar.php';
?>

<div class="main-content">
    <!-- Top Bar -->
    <div class="top-bar">
        <h4><i class="fas fa-shopping-cart"></i> Order Management</h4>
        <div>
            <span class="me-3">Welcome, <strong><?= $_SESSION['user_name'] ?></strong></span>
            <img src="https://ui-avatars.com/api/?name=<?= urlencode($_SESSION['user_name']) ?>&background=0f9b8e&color=fff" 
                 class="rounded-circle" width="40">
        </div>
    </div>

    <!-- Flash Message -->
    <?php if (isset($_SESSION['flash_msg'])): ?>
        <div class="alert alert-<?= $_SESSION['flash_type'] ?> alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle"></i> <?= $_SESSION['flash_msg'] ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php unset($_SESSION['flash_msg'], $_SESSION['flash_type']); ?>
    <?php endif; ?>

    <!-- Order Stats Cards -->
    <div class="row mb-4">
        <div class="col-md-2">
            <div class="stat-card text-center">
                <div class="icon mx-auto mb-2" style="background: linear-gradient(135deg, #667eea, #764ba2); width:45px; height:45px; border-radius:12px; display:flex; align-items:center; justify-content:center;">
                    <i class="fas fa-box" style="color:white;"></i>
                </div>
                <h4 class="mb-0"><?= $total_orders ?></h4>
                <small class="text-muted">All Orders</small>
            </div>
        </div>
        <div class="col-md-2">
            <div class="stat-card text-center">
                <div class="icon mx-auto mb-2" style="background: linear-gradient(135deg, #ffc107, #ff9800); width:45px; height:45px; border-radius:12px; display:flex; align-items:center; justify-content:center;">
                    <i class="fas fa-clock" style="color:white;"></i>
                </div>
                <h4 class="mb-0"><?= $stats['pending']['count'] ?? 0 ?></h4>
                <small class="text-muted">Pending</small>
            </div>
        </div>
        <div class="col-md-2">
            <div class="stat-card text-center">
                <div class="icon mx-auto mb-2" style="background: linear-gradient(135deg, #17a2b8, #138496); width:45px; height:45px; border-radius:12px; display:flex; align-items:center; justify-content:center;">
                    <i class="fas fa-cog" style="color:white;"></i>
                </div>
                <h4 class="mb-0"><?= $stats['processing']['count'] ?? 0 ?></h4>
                <small class="text-muted">Processing</small>
            </div>
        </div>
        <div class="col-md-2">
            <div class="stat-card text-center">
                <div class="icon mx-auto mb-2" style="background: linear-gradient(135deg, #6f42c1, #5a32a3); width:45px; height:45px; border-radius:12px; display:flex; align-items:center; justify-content:center;">
                    <i class="fas fa-truck" style="color:white;"></i>
                </div>
                <h4 class="mb-0"><?= $stats['shipped']['count'] ?? 0 ?></h4>
                <small class="text-muted">Shipped</small>
            </div>
        </div>
        <div class="col-md-2">
            <div class="stat-card text-center">
                <div class="icon mx-auto mb-2" style="background: linear-gradient(135deg, #28a745, #20c997); width:45px; height:45px; border-radius:12px; display:flex; align-items:center; justify-content:center;">
                    <i class="fas fa-check-double" style="color:white;"></i>
                </div>
                <h4 class="mb-0"><?= $stats['delivered']['count'] ?? 0 ?></h4>
                <small class="text-muted">Delivered</small>
            </div>
        </div>
        <div class="col-md-2">
            <div class="stat-card text-center">
                <div class="icon mx-auto mb-2" style="background: linear-gradient(135deg, #43e97b, #38f9d7); width:45px; height:45px; border-radius:12px; display:flex; align-items:center; justify-content:center;">
                    <i class="fas fa-dollar-sign" style="color:white;"></i>
                </div>
                <h4 class="mb-0"><?= number_format($total_revenue, 0) ?> ৳</h4>
                <small class="text-muted">Revenue</small>
            </div>
        </div>
    </div>

    <!-- Filters & Search -->
    <div class="table-container mb-4">
        <form method="GET" class="row g-3 align-items-end">
            <!-- Search -->
            <div class="col-md-3">
                <label class="form-label small text-muted">Search</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-search"></i></span>
                    <input type="text" name="search" class="form-control" placeholder="Order ID, name, email..." value="<?= htmlspecialchars($search) ?>">
                </div>
            </div>
            <!-- Status Filter -->
            <div class="col-md-2">
                <label class="form-label small text-muted">Status</label>
                <select name="status" class="form-select">
                    <option value="">All Status</option>
                    <option value="pending" <?= $status_filter == 'pending' ? 'selected' : '' ?>>Pending</option>
                    <option value="processing" <?= $status_filter == 'processing' ? 'selected' : '' ?>>Processing</option>
                    <option value="shipped" <?= $status_filter == 'shipped' ? 'selected' : '' ?>>Shipped</option>
                    <option value="delivered" <?= $status_filter == 'delivered' ? 'selected' : '' ?>>Delivered</option>
                    <option value="cancelled" <?= $status_filter == 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                </select>
            </div>
            <!-- Date From -->
            <div class="col-md-2">
                <label class="form-label small text-muted">From Date</label>
                <input type="date" name="date_from" class="form-control" value="<?= $date_from ?>">
            </div>
            <!-- Date To -->
            <div class="col-md-2">
                <label class="form-label small text-muted">To Date</label>
                <input type="date" name="date_to" class="form-control" value="<?= $date_to ?>">
            </div>
            <!-- Sort -->
            <div class="col-md-2">
                <label class="form-label small text-muted">Sort By</label>
                <select name="sort" class="form-select">
                    <option value="newest" <?= $sort == 'newest' ? 'selected' : '' ?>>Newest First</option>
                    <option value="oldest" <?= $sort == 'oldest' ? 'selected' : '' ?>>Oldest First</option>
                    <option value="amount_high" <?= $sort == 'amount_high' ? 'selected' : '' ?>>Amount (High)</option>
                    <option value="amount_low" <?= $sort == 'amount_low' ? 'selected' : '' ?>>Amount (Low)</option>
                </select>
            </div>
            <!-- Buttons -->
            <div class="col-md-1">
                <button type="submit" class="btn btn-primary w-100"><i class="fas fa-filter"></i></button>
            </div>
        </form>
        <?php if ($search || $status_filter || $date_from || $date_to): ?>
            <div class="mt-2">
                <a href="orders.php" class="btn btn-sm btn-outline-secondary"><i class="fas fa-times"></i> Clear Filters</a>
                <small class="text-muted ms-2">Showing <?= $total_orders ?> result(s)</small>
            </div>
        <?php endif; ?>
    </div>

    <!-- Orders Table -->
    <div class="table-container">
        <form method="POST" id="bulkForm">
            <!-- Bulk Actions Bar -->
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div class="d-flex align-items-center gap-2">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="selectAll">
                        <label class="form-check-label small" for="selectAll">Select All</label>
                    </div>
                    <select name="bulk_action" class="form-select form-select-sm" style="width: auto;" id="bulkAction">
                        <option value="">Bulk Actions</option>
                        <option value="processing">Mark Processing</option>
                        <option value="shipped">Mark Shipped</option>
                        <option value="delivered">Mark Delivered</option>
                        <option value="cancelled">Cancel Orders</option>
                    </select>
                    <button type="submit" class="btn btn-sm btn-outline-primary" id="bulkApply" disabled>
                        <i class="fas fa-check"></i> Apply
                    </button>
                </div>
                <div>
                    <span class="text-muted small">
                        Page <?= $page ?> of <?= $total_pages ?> | Total: <?= $total_orders ?> orders
                    </span>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th width="30"><input type="checkbox" class="form-check-input" id="headCheck"></th>
                            <th>Order ID</th>
                            <th>Customer</th>
                            <th>Items</th>
                            <th>Amount</th>
                            <th>Payment</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th width="160">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($orders) > 0): ?>
                            <?php while ($order = mysqli_fetch_assoc($orders)): 
                                $status_colors = [
                                    'pending'    => ['bg' => 'warning', 'icon' => 'clock'],
                                    'processing' => ['bg' => 'info',    'icon' => 'cog fa-spin'],
                                    'shipped'    => ['bg' => 'primary', 'icon' => 'truck'],
                                    'delivered'  => ['bg' => 'success', 'icon' => 'check-double'],
                                    'cancelled'  => ['bg' => 'danger',  'icon' => 'times-circle']
                                ];
                                $sc = $status_colors[$order['status']] ?? ['bg' => 'secondary', 'icon' => 'question'];
                            ?>
                            <tr id="order-row-<?= $order['id'] ?>">
                                <td>
                                    <input type="checkbox" class="form-check-input order-checkbox" name="order_ids[]" value="<?= $order['id'] ?>">
                                </td>
                                <td>
                                    <strong>#<?= str_pad($order['id'], 6, '0', STR_PAD_LEFT) ?></strong>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <img src="https://ui-avatars.com/api/?name=<?= urlencode($order['full_name']) ?>&background=random&color=fff&size=36" 
                                             class="rounded-circle me-2" width="36">
                                        <div>
                                            <strong class="d-block" style="font-size:14px;"><?= $order['full_name'] ?></strong>
                                            <small class="text-muted"><?= $order['email'] ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark"><?= $order['item_count'] ?> item(s)</span>
                                </td>
                                <td>
                                    <strong class="text-success"><?= number_format($order['total_amount'], 2) ?> ৳</strong>
                                </td>
                                <td>
                                    <small>
                                        <?php
                                            $pay_icons = [
                                                'Cash on Delivery' => 'money-bill-wave text-success',
                                                'Credit/Debit Card' => 'credit-card text-primary',
                                                'bKash' => 'mobile-alt text-danger'
                                            ];
                                            $pi = $pay_icons[$order['payment_method']] ?? 'wallet text-secondary';
                                        ?>
                                        <i class="fas fa-<?= $pi ?>"></i> <?= $order['payment_method'] ?>
                                    </small>
                                </td>
                                <td>
                                    <!-- Inline Status Dropdown -->
                                    <div class="dropdown">
                                        <button class="btn btn-sm btn-<?= $sc['bg'] ?> dropdown-toggle status-btn" 
                                                type="button" data-bs-toggle="dropdown" 
                                                id="statusBtn-<?= $order['id'] ?>"
                                                style="min-width: 120px;">
                                            <i class="fas fa-<?= $sc['icon'] ?>"></i> 
                                            <span id="statusText-<?= $order['id'] ?>"><?= ucfirst($order['status']) ?></span>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end shadow">
                                            <li><h6 class="dropdown-header">Update Status</h6></li>
                                            <li>
                                                <a class="dropdown-item status-option <?= $order['status'] == 'pending' ? 'active' : '' ?>" 
                                                   href="#" data-order="<?= $order['id'] ?>" data-status="pending">
                                                    <i class="fas fa-clock text-warning me-2"></i> Pending
                                                </a>
                                            </li>
                                            <li>
                                                <a class="dropdown-item status-option <?= $order['status'] == 'processing' ? 'active' : '' ?>" 
                                                   href="#" data-order="<?= $order['id'] ?>" data-status="processing">
                                                    <i class="fas fa-cog text-info me-2"></i> Processing
                                                </a>
                                            </li>
                                            <li>
                                                <a class="dropdown-item status-option <?= $order['status'] == 'shipped' ? 'active' : '' ?>" 
                                                   href="#" data-order="<?= $order['id'] ?>" data-status="shipped">
                                                    <i class="fas fa-truck text-primary me-2"></i> Shipped
                                                </a>
                                            </li>
                                            <li>
                                                <a class="dropdown-item status-option <?= $order['status'] == 'delivered' ? 'active' : '' ?>" 
                                                   href="#" data-order="<?= $order['id'] ?>" data-status="delivered">
                                                    <i class="fas fa-check-double text-success me-2"></i> Delivered
                                                </a>
                                            </li>
                                            <li><hr class="dropdown-divider"></li>
                                            <li>
                                                <a class="dropdown-item status-option text-danger <?= $order['status'] == 'cancelled' ? 'active' : '' ?>" 
                                                   href="#" data-order="<?= $order['id'] ?>" data-status="cancelled">
                                                    <i class="fas fa-times-circle me-2"></i> Cancelled
                                                </a>
                                            </li>
                                        </ul>
                                    </div>
                                </td>
                                <td>
                                    <small class="text-muted">
                                        <?= date('M d, Y', strtotime($order['created_at'])) ?><br>
                                        <?= date('h:i A', strtotime($order['created_at'])) ?>
                                    </small>
                                </td>
                                <td>
                                    <a href="order_detail.php?id=<?= $order['id'] ?>" class="btn btn-sm btn-outline-primary" title="View Details">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="print_invoice.php?id=<?= $order['id'] ?>" class="btn btn-sm btn-outline-secondary" title="Print Invoice" target="_blank">
                                        <i class="fas fa-print"></i>
                                    </a>
                                    <a href="order_detail.php?id=<?= $order['id'] ?>#timeline" class="btn btn-sm btn-outline-info" title="Track Order">
                                        <i class="fas fa-route"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="9" class="text-center py-5">
                                    <i class="fas fa-inbox fa-3x text-muted mb-3 d-block"></i>
                                    <h5 class="text-muted">No orders found</h5>
                                    <p class="text-muted">Try adjusting your filters</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </form>

        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
        <nav class="mt-3">
            <ul class="pagination justify-content-center mb-0">
                <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                    <a class="page-link" href="?page=<?= $page - 1 ?>&status=<?= $status_filter ?>&search=<?= urlencode($search) ?>&sort=<?= $sort ?>&date_from=<?= $date_from ?>&date_to=<?= $date_to ?>">
                        <i class="fas fa-chevron-left"></i>
                    </a>
                </li>
                <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                    <a class="page-link" href="?page=<?= $i ?>&status=<?= $status_filter ?>&search=<?= urlencode($search) ?>&sort=<?= $sort ?>&date_from=<?= $date_from ?>&date_to=<?= $date_to ?>">
                        <?= $i ?>
                    </a>
                </li>
                <?php endfor; ?>
                <li class="page-item <?= $page >= $total_pages ? 'disabled' : '' ?>">
                    <a class="page-link" href="?page=<?= $page + 1 ?>&status=<?= $status_filter ?>&search=<?= urlencode($search) ?>&sort=<?= $sort ?>&date_from=<?= $date_from ?>&date_to=<?= $date_to ?>">
                        <i class="fas fa-chevron-right"></i>
                    </a>
                </li>
            </ul>
        </nav>
        <?php endif; ?>
    </div>
</div>

<!-- Toast Notification -->
<div class="position-fixed bottom-0 end-0 p-3" style="z-index: 11">
    <div id="statusToast" class="toast align-items-center text-white border-0" role="alert">
        <div class="d-flex">
            <div class="toast-body" id="toastMessage"></div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
        </div>
    </div>
</div>

<style>
    .status-btn { font-size: 12px; font-weight: 600; }
    .dropdown-item.active { background: #e8f8f5; color: #0f9b8e !important; font-weight: bold; }
    .dropdown-item.active i { color: #0f9b8e !important; }
    .status-option:hover { background: #f0f0f0; }
    .order-checkbox:checked + td { background: #f0f9ff; }
    tr:has(.order-checkbox:checked) { background: #f0f9ff !important; }
    .table-container { overflow: visible; }
    
    /* Smooth status transition */
    .status-updating { opacity: 0.5; pointer-events: none; }
    .status-updated { animation: statusFlash 0.5s ease; }
    @keyframes statusFlash {
        0%, 100% { background: transparent; }
        50% { background: #d4edda; }
    }
</style>

<script>
// ============================================
// AJAX Status Update (Inline Dropdown)
// ============================================
document.querySelectorAll('.status-option').forEach(item => {
    item.addEventListener('click', function(e) {
        e.preventDefault();
        
        const orderId = this.dataset.order;
        const newStatus = this.dataset.status;
        const row = document.getElementById('order-row-' + orderId);
        const btn = document.getElementById('statusBtn-' + orderId);
        const textSpan = document.getElementById('statusText-' + orderId);

        // Confirm cancellation
        if (newStatus === 'cancelled' && !confirm('Are you sure you want to cancel this order? Stock will be restored.')) {
            return;
        }

        // Show loading
        row.classList.add('status-updating');
        const originalText = textSpan.textContent;
        textSpan.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';

        // Send AJAX request
        const formData = new FormData();
        formData.append('action', 'update_status');
        formData.append('order_id', orderId);
        formData.append('status', newStatus);
        formData.append('ajax', '1');

        fetch('orders.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Update button appearance
                const statusMap = {
                    'pending':    { bg: 'warning', icon: 'clock' },
                    'processing': { bg: 'info',    icon: 'cog' },
                    'shipped':    { bg: 'primary',  icon: 'truck' },
                    'delivered':  { bg: 'success',  icon: 'check-double' },
                    'cancelled':  { bg: 'danger',   icon: 'times-circle' }
                };

                const s = statusMap[newStatus];
                btn.className = `btn btn-sm btn-${s.bg} dropdown-toggle status-btn`;
                textSpan.textContent = newStatus.charAt(0).toUpperCase() + newStatus.slice(1);
                btn.querySelector('i')?.remove();
                const icon = document.createElement('i');
                icon.className = `fas fa-${s.icon} me-1`;
                btn.insertBefore(icon, textSpan);

                // Update active state in dropdown
                const dropdown = btn.closest('.dropdown');
                dropdown.querySelectorAll('.status-option').forEach(opt => opt.classList.remove('active'));
                dropdown.querySelector(`[data-status="${newStatus}"]`).classList.add('active');

                // Update row border color
                row.className = '';

                // Flash effect
                row.classList.add('status-updated');
                setTimeout(() => row.classList.remove('status-updated'), 500);

                // Show toast
                showToast(`Order #${orderId.toString().padStart(6, '0')} updated to ${newStatus.charAt(0).toUpperCase() + newStatus.slice(1)}`, 'bg-success');
            }
        })
        .catch(error => {
            textSpan.textContent = originalText;
            showToast('Failed to update status. Please try again.', 'bg-danger');
        })
        .finally(() => {
            row.classList.remove('status-updating');
        });
    });
});

// ============================================
// Select All Checkboxes
// ============================================
const selectAll = document.getElementById('selectAll');
const headCheck = document.getElementById('headCheck');
const checkboxes = document.querySelectorAll('.order-checkbox');
const bulkAction = document.getElementById('bulkAction');
const bulkApply = document.getElementById('bulkApply');

function toggleBulkButton() {
    const anyChecked = document.querySelectorAll('.order-checkbox:checked').length > 0;
    const hasAction = bulkAction.value !== '';
    bulkApply.disabled = !(anyChecked && hasAction);
}

[selectAll, headCheck].forEach(el => {
    el?.addEventListener('change', function() {
        checkboxes.forEach(cb => cb.checked = this.checked);
        selectAll.checked = this.checked;
        headCheck.checked = this.checked;
        toggleBulkButton();
    });
});

checkboxes.forEach(cb => {
    cb.addEventListener('change', toggleBulkButton);
});

bulkAction.addEventListener('change', toggleBulkButton);

// Confirm bulk action
document.getElementById('bulkForm').addEventListener('submit', function(e) {
    const action = bulkAction.value;
    const count = document.querySelectorAll('.order-checkbox:checked').length;
    
    if (!action || count === 0) {
        e.preventDefault();
        return;
    }

    if (!confirm(`Are you sure you want to mark ${count} order(s) as "${action}"?`)) {
        e.preventDefault();
    }
});

// ============================================
// Toast Notification
// ============================================
function showToast(message, bgClass) {
    const toast = document.getElementById('statusToast');
    const toastMessage = document.getElementById('toastMessage');
    toast.className = `toast align-items-center text-white border-0 ${bgClass}`;
    toastMessage.textContent = message;
    const bsToast = new bootstrap.Toast(toast, { delay: 3000 });
    bsToast.show();
}
</script>

<?php include 'includes/footer.php'; ?>