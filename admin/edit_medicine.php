<?php
include '../auth/auth_check.php';
checkAdmin();

include '../config/database.php';

// Check ID
if (!isset($_GET['id'])) {
    header("Location: medicines.php");
    exit();
}

$id = intval($_GET['id']);

// Fetch medicine
$medicine_query = mysqli_query($conn, "SELECT * FROM medicines WHERE id = $id");

if (mysqli_num_rows($medicine_query) == 0) {
    header("Location: medicines.php");
    exit();
}

$medicine = mysqli_fetch_assoc($medicine_query);

// Categories
$categories = mysqli_query($conn, "SELECT * FROM categories ORDER BY name");

$success = "";
$error = "";

// Update medicine
if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $category_id = intval($_POST['category_id']);
    $price = floatval($_POST['price']);
    $quantity = intval($_POST['quantity']);
    $expiry_date = $_POST['expiry_date'];
    $description = mysqli_real_escape_string($conn, $_POST['description']);

    // Prevent past expiry date
    if ($expiry_date < date('Y-m-d')) {

        $error = "Expiry date must be future date.";

    } else {

        // Image Upload
        $image_name = $medicine['image'];

        if (!empty($_FILES['image']['name'])) {

            $tmp_name = $_FILES['image']['tmp_name'];
            $image_name = time() . '_' . $_FILES['image']['name'];

            move_uploaded_file(
                $tmp_name,
                "../assets/images/" . $image_name
            );
        }

        // Update query
        $update = mysqli_query($conn, "
            UPDATE medicines 
            SET
                name = '$name',
                category_id = '$category_id',
                price = '$price',
                quantity = '$quantity',
                expiry_date = '$expiry_date',
                description = '$description',
                image = '$image_name'
            WHERE id = '$id'
        ");

        if ($update) {

            $success = "Medicine updated successfully.";

            // Refresh data
            $medicine_query = mysqli_query($conn, "SELECT * FROM medicines WHERE id = $id");
            $medicine = mysqli_fetch_assoc($medicine_query);

        } else {

            $error = "Failed to update medicine.";
        }
    }
}

include 'includes/header.php';
include 'includes/sidebar.php';
?>

<div class="main-content">

    <div class="top-bar">
        <h4>
            <i class="fas fa-edit"></i>
            Edit Medicine
        </h4>

        <a href="medicines.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i>
            Back
        </a>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-body">

            <?php if($success): ?>
                <div class="alert alert-success">
                    <?= $success ?>
                </div>
            <?php endif; ?>

            <?php if($error): ?>
                <div class="alert alert-danger">
                    <?= $error ?>
                </div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data">

                <div class="row">

                    <!-- Name -->
                    <div class="col-md-6 mb-3">
                        <label class="form-label">
                            Medicine Name
                        </label>

                        <input 
                            type="text"
                            name="name"
                            class="form-control"
                            value="<?= htmlspecialchars($medicine['name']) ?>"
                            required
                        >
                    </div>

                    <!-- Category -->
                    <div class="col-md-6 mb-3">
                        <label class="form-label">
                            Category
                        </label>

                        <select name="category_id" class="form-select" required>

                            <option value="">
                                Select Category
                            </option>

                            <?php while($cat = mysqli_fetch_assoc($categories)): ?>

                                <option 
                                    value="<?= $cat['id'] ?>"
                                    <?= $medicine['category_id'] == $cat['id'] ? 'selected' : '' ?>
                                >
                                    <?= $cat['name'] ?>
                                </option>

                            <?php endwhile; ?>

                        </select>
                    </div>

                    <!-- Price -->
                    <div class="col-md-6 mb-3">
                        <label class="form-label">
                            Price
                        </label>

                        <input 
                            type="number"
                            step="0.01"
                            name="price"
                            class="form-control"
                            value="<?= $medicine['price'] ?>"
                            required
                        >
                    </div>

                    <!-- Quantity -->
                    <div class="col-md-6 mb-3">
                        <label class="form-label">
                            Quantity
                        </label>

                        <input 
                            type="number"
                            name="quantity"
                            class="form-control"
                            value="<?= $medicine['quantity'] ?>"
                            required
                        >
                    </div>

                    <!-- Expiry -->
                    <div class="col-md-6 mb-3">
                        <label class="form-label">
                            Expiry Date
                        </label>

                        <input 
                            type="date"
                            name="expiry_date"
                            class="form-control"
                            min="<?= date('Y-m-d') ?>"
                            value="<?= $medicine['expiry_date'] ?>"
                            required
                        >
                    </div>

                    <!-- Image -->
                    <div class="col-md-6 mb-3">
                        <label class="form-label">
                            Medicine Image
                        </label>

                        <input 
                            type="file"
                            name="image"
                            class="form-control"
                        >

                        <div class="mt-2">
                            <img 
                                src="../assets/images/<?= $medicine['image'] ?: 'default.png' ?>" 
                                width="80"
                                height="80"
                                class="rounded"
                                style="object-fit: cover;"
                            >
                        </div>
                    </div>

                    <!-- Description -->
                    <div class="col-12 mb-3">
                        <label class="form-label">
                            Description
                        </label>

                        <textarea 
                            name="description"
                            class="form-control"
                            rows="4"
                        ><?= htmlspecialchars($medicine['description']) ?></textarea>
                    </div>

                </div>

                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i>
                    Update Medicine
                </button>

            </form>

        </div>
    </div>

</div>

<?php include 'includes/footer.php'; ?>