<?php
include '../auth/auth_check.php';
checkAdmin();
include '../config/database.php';

$categories = mysqli_query($conn, "SELECT * FROM categories ORDER BY name");
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $description = mysqli_real_escape_string($conn, $_POST['description']);
    $category_id = intval($_POST['category_id']);
    $price = floatval($_POST['price']);
    $quantity = intval($_POST['quantity']);
    $manufacturer = mysqli_real_escape_string($conn, $_POST['manufacturer']);
    $expiry_date = $_POST['expiry_date'];
    $requires_prescription = isset($_POST['requires_prescription']) ? 1 : 0;

    // ❗ Expiry date validation (NEW)
    if ($expiry_date < date('Y-m-d')) {
        $error = "Expiry date cannot be in the past!";
    }

    // Handle image upload
    $image = '';
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, $allowed)) {
            $image = 'medicine_' . time() . '.' . $ext;
            move_uploaded_file($_FILES['image']['tmp_name'], '../assets/images/' . $image);
        }
    }

    // ❗ Insert only if no error (UPDATED)
    if (!$error) {
        $query = "INSERT INTO medicines (name, description, category_id, price, quantity, manufacturer, expiry_date, image, requires_prescription) 
                  VALUES ('$name', '$description', $category_id, $price, $quantity, '$manufacturer', '$expiry_date', '$image', $requires_prescription)";

        if (mysqli_query($conn, $query)) {
            $success = "Medicine added successfully!";
        } else {
            $error = "Failed to add medicine.";
        }
    }
}

include 'includes/header.php';
include 'includes/sidebar.php';
?>

<div class="main-content">
    <div class="top-bar">
        <h4><i class="fas fa-plus"></i> Add Medicine</h4>
        <a href="medicines.php" class="btn btn-outline-secondary"><i class="fas fa-arrow-left"></i> Back</a>
    </div>

    <div class="table-container">
        <?php if ($error): ?>
            <div class="alert alert-danger"><?= $error ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert alert-success"><?= $success ?></div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Medicine Name *</label>
                    <input type="text" name="name" class="form-control" required>
                </div>

                <div class="col-md-6 mb-3">
                    <label class="form-label">Category *</label>
                    <select name="category_id" class="form-select" required>
                        <option value="">Select Category</option>
                        <?php while ($cat = mysqli_fetch_assoc($categories)): ?>
                            <option value="<?= $cat['id'] ?>"><?= $cat['name'] ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="col-md-4 mb-3">
                    <label class="form-label">Price ($) *</label>
                    <input type="number" name="price" step="0.01" class="form-control" required>
                </div>

                <div class="col-md-4 mb-3">
                    <label class="form-label">Quantity *</label>
                    <input type="number" name="quantity" class="form-control" required>
                </div>

                <!-- ✅ FIXED: prevent past date in UI -->
                <div class="col-md-4 mb-3">
                    <label class="form-label">Expiry Date *</label>
                    <input type="date" name="expiry_date" class="form-control" min="<?= date('Y-m-d') ?>" required>
                </div>

                <div class="col-md-6 mb-3">
                    <label class="form-label">Manufacturer</label>
                    <input type="text" name="manufacturer" class="form-control">
                </div>

                <div class="col-md-6 mb-3">
                    <label class="form-label">Image</label>
                    <input type="file" name="image" class="form-control" accept="image/*">
                </div>

                <div class="col-md-12 mb-3">
                    <label class="form-label">Description</label>
                    <textarea name="description" class="form-control" rows="3"></textarea>
                </div>

                <div class="col-md-12 mb-3">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="requires_prescription" id="prescription">
                        <label class="form-check-label" for="prescription">Requires Prescription</label>
                    </div>
                </div>

                <div class="col-md-12">
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-save"></i> Save Medicine
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<?php include 'includes/footer.php'; ?>