<?php
include '../auth/auth_check.php';
checkAdmin();
include '../config/database.php';

// Delete Medicine
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    mysqli_query($conn, "DELETE FROM medicines WHERE id = $id");
    header("Location: medicines.php");
    exit();
}

// Search Filter
$search = '';

if (isset($_GET['search'])) {
    $search = mysqli_real_escape_string($conn, $_GET['search']);

    $query = "
        SELECT m.*, c.name as category_name 
        FROM medicines m 
        LEFT JOIN categories c ON m.category_id = c.id
        WHERE m.name LIKE '%$search%' 
        OR c.name LIKE '%$search%'
        ORDER BY m.id DESC
    ";
} else {
    $query = "
        SELECT m.*, c.name as category_name 
        FROM medicines m 
        LEFT JOIN categories c ON m.category_id = c.id 
        ORDER BY m.id DESC
    ";
}

$medicines = mysqli_query($conn, $query);

include 'includes/header.php';
include 'includes/sidebar.php';
?>

<div class="main-content">

    <div class="top-bar">
        <h4><i class="fas fa-pills"></i> Manage Medicines</h4>

        <a href="add_medicine.php" class="btn btn-success">
            <i class="fas fa-plus"></i> Add Medicine
        </a>
    </div>

    <!-- Search Section -->
    <div class="table-container mb-4">
        <form method="GET" class="d-flex align-items-center">

            <input 
                type="text" 
                name="search" 
                class="form-control me-2 py-2"
                style="height: 50px; font-size: 16px;"
                placeholder="Search medicine or category..."
                value="<?= htmlspecialchars($search) ?>"
            >

            <button 
                type="submit" 
                class="btn btn-primary px-4"
                style="height: 50px;"
            >
                <i class="fas fa-search"></i> 
            </button>

            <?php if (!empty($search)): ?>
                <a 
                    href="medicines.php" 
                    class="btn btn-secondary ms-2 px-4"
                    style="height: 50px; line-height: 35px;"
                >
                    Reset
                </a>
            <?php endif; ?>

        </form>
    </div>

    <!-- Medicine Table -->
    <div class="table-container">

        <table class="table table-hover">

            <thead>
                <tr>
                    <th>#</th>
                    <th>Image</th>
                    <th>Name</th>
                    <th>Category</th>
                    <th>Price</th>
                    <th>Stock</th>
                    <th>Expiry</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>

                <?php if (mysqli_num_rows($medicines) > 0): ?>

                    <?php $i = 1; while ($med = mysqli_fetch_assoc($medicines)): ?>

                    <tr>

                        <td><?= $i++ ?></td>

                        <td>
                            <img 
                                src="../assets/images/<?= $med['image'] ?: 'default.png' ?>" 
                                width="50" 
                                height="50" 
                                class="rounded"
                                style="object-fit: cover;"
                            >
                        </td>

                        <td><?= $med['name'] ?></td>

                        <td><?= $med['category_name'] ?></td>

                        <td>
                            <?= number_format($med['price'], 2) ?> ৳
                        </td>

                        <td>
                            <span class="badge bg-<?= $med['quantity'] > 10 ? 'success' : ($med['quantity'] > 0 ? 'warning' : 'danger') ?>">
                                <?= $med['quantity'] ?>
                            </span>
                        </td>

                        <td>
                            <?= date('M Y', strtotime($med['expiry_date'])) ?>
                        </td>

                        <td>

                            <a 
                                href="edit_medicine.php?id=<?= $med['id'] ?>" 
                                class="btn btn-sm btn-outline-primary"
                            >
                                <i class="fas fa-edit"></i>
                            </a>

                            <a 
                                href="medicines.php?delete=<?= $med['id'] ?>" 
                                class="btn btn-sm btn-outline-danger"
                                onclick="return confirm('Are you sure?')"
                            >
                                <i class="fas fa-trash"></i>
                            </a>

                        </td>

                    </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="8" class="text-center">
                            No medicines found
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>

<?php include 'includes/footer.php'; ?>