<?php
include '../auth/auth_check.php';
checkAdmin();
include '../config/database.php';

$error = '';
$success = '';

// ADD CATEGORY
if (isset($_POST['add_category'])) {
    $name = mysqli_real_escape_string($conn, $_POST['name']);

    if (!empty($name)) {
        $check = mysqli_query($conn, "SELECT * FROM categories WHERE name='$name'");
        if (mysqli_num_rows($check) > 0) {
            $error = "Category already exists!";
        } else {
            mysqli_query($conn, "INSERT INTO categories (name) VALUES ('$name')");
            $success = "Category added successfully!";
        }
    } else {
        $error = "Category name is required!";
    }
}

// DELETE CATEGORY
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);

    // optional: prevent delete if used
    $check = mysqli_query($conn, "SELECT * FROM medicines WHERE category_id=$id");
    if (mysqli_num_rows($check) > 0) {
        $error = "Cannot delete: Category is used in medicines!";
    } else {
        mysqli_query($conn, "DELETE FROM categories WHERE id=$id");
        $success = "Category deleted successfully!";
    }
}

// UPDATE CATEGORY
if (isset($_POST['update_category'])) {
    $id = intval($_POST['id']);
    $name = mysqli_real_escape_string($conn, $_POST['name']);

    if (!empty($name)) {
        mysqli_query($conn, "UPDATE categories SET name='$name' WHERE id=$id");
        $success = "Category updated successfully!";
    } else {
        $error = "Category name cannot be empty!";
    }
}

// FETCH ALL
$categories = mysqli_query($conn, "SELECT * FROM categories ORDER BY id DESC");

include 'includes/header.php';
include 'includes/sidebar.php';
?>

<div class="main-content">
    <div class="top-bar">
        <h4><i class="fas fa-list"></i> Category Management</h4>
    </div>

    <div class="table-container">

        <!-- ALERTS -->
        <?php if ($error): ?>
            <div class="alert alert-danger"><?= $error ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert alert-success"><?= $success ?></div>
        <?php endif; ?>

        <!-- ADD FORM -->
        <form method="POST" class="mb-4">
            <div class="row">
                <div class="col-md-10">
                    <input type="text" name="name" class="form-control" placeholder="Enter Category Name" required>
                </div>
                <div class="col-md-2">
                    <button type="submit" name="add_category" class="btn btn-success w-100">
                        <i class="fas fa-plus"></i> Add
                    </button>
                </div>
            </div>
        </form>

        <!-- CATEGORY TABLE -->
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th width="200">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($cat = mysqli_fetch_assoc($categories)): ?>
                <tr>
                    <td><?= $cat['id'] ?></td>

                    <!-- EDIT FORM INLINE -->
                    <td>
                        <form method="POST" class="d-flex">
                            <input type="hidden" name="id" value="<?= $cat['id'] ?>">
                            <input type="text" name="name" value="<?= $cat['name'] ?>" class="form-control me-2" required>
                    </td>

                    <td>
                            <button type="submit" name="update_category" class="btn btn-sm btn-primary me-1">
                                <i class="fas fa-edit"></i>
                            </button>
                        </form>

                        <a href="?delete=<?= $cat['id'] ?>" 
                           class="btn btn-sm btn-danger"
                           onclick="return confirm('Delete this category?')">
                            <i class="fas fa-trash"></i>
                        </a>
                    </td>

                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>

    </div>
</div>

<?php include 'includes/footer.php'; ?>