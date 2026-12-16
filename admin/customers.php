<?php
include '../auth/auth_check.php';
checkAdmin();
include '../config/database.php';

$error = '';
$success = '';

// DELETE CUSTOMER
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);

    // Prevent deleting yourself (extra safety)
    if ($id == $_SESSION['user_id']) {
        $error = "You cannot delete your own account!";
    } else {
        mysqli_query($conn, "DELETE FROM users WHERE id=$id AND role='user'");
        $success = "Customer deleted successfully!";
    }
}

// TOGGLE STATUS (active/inactive)
if (isset($_GET['toggle'])) {
    $id = intval($_GET['toggle']);

    $user = mysqli_fetch_assoc(mysqli_query($conn, "SELECT status FROM users WHERE id=$id"));
    $new_status = ($user['status'] == 'active') ? 'inactive' : 'active';

    mysqli_query($conn, "UPDATE users SET status='$new_status' WHERE id=$id AND role='user'");
    $success = "Customer status updated!";
}

// FETCH CUSTOMERS WITH ORDER COUNT
$customers = mysqli_query($conn, "
    SELECT u.*, COUNT(o.id) as total_orders 
    FROM users u 
    LEFT JOIN orders o ON u.id = o.user_id
    WHERE u.role = 'user'
    GROUP BY u.id
    ORDER BY u.id DESC
");

include 'includes/header.php';
include 'includes/sidebar.php';
?>

<div class="main-content">
    <div class="top-bar">
        <h4><i class="fas fa-user-friends"></i> Customer Management</h4>
    </div>

    <div class="table-container">

        <!-- ALERTS -->
        <?php if ($error): ?>
            <div class="alert alert-danger"><?= $error ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert alert-success"><?= $success ?></div>
        <?php endif; ?>

        <table class="table table-hover">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Total Orders</th>
                    <th>Status</th>
                    <th width="200">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($cust = mysqli_fetch_assoc($customers)): ?>
                <tr>
                    <td><?= $cust['id'] ?></td>
                    <td><?= $cust['full_name'] ?></td>
                    <td><?= $cust['email'] ?></td>

                    <!-- ORDER COUNT -->
                    <td>
                        <span class="badge bg-info">
                            <?= $cust['total_orders'] ?>
                        </span>
                    </td>

                    <!-- STATUS -->
                    <td>
                        <span class="badge bg-<?= $cust['status'] == 'active' ? 'success' : 'secondary' ?>">
                            <?= ucfirst($cust['status']) ?>
                        </span>
                    </td>

                    <!-- ACTION -->
                    <td>
                        <!-- Toggle Status -->
                        <a href="?toggle=<?= $cust['id'] ?>" 
                           class="btn btn-sm btn-warning">
                            <i class="fas fa-sync"></i>
                        </a>

                        <!-- Delete -->
                        <a href="?delete=<?= $cust['id'] ?>" 
                           class="btn btn-sm btn-danger"
                           onclick="return confirm('Delete this customer?')">
                            <i class="fas fa-trash"></i>
                        </a>

                        <!-- View Orders (Optional if you have page) -->
                        <a href="orders.php?user_id=<?= $cust['id'] ?>" 
                           class="btn btn-sm btn-primary">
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