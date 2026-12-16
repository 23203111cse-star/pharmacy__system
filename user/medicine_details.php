<?php
session_start();
include '../config/database.php';

// Check medicine ID
if (!isset($_GET['id'])) {
    header("Location: index.php");
    exit();
}

$id = intval($_GET['id']);

// Fetch medicine
$query = mysqli_query($conn, "
    SELECT m.*, c.name as category_name
    FROM medicines m
    LEFT JOIN categories c ON m.category_id = c.id
    WHERE m.id = '$id'
");

if (mysqli_num_rows($query) == 0) {
    header("Location: index.php");
    exit();
}

$medicine = mysqli_fetch_assoc($query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $medicine['name'] ?> - Details</title>

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- FontAwesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

    <style>

        body{
            background: #f4f7fb;
        }

        .details-card{
            border: none;
            border-radius: 18px;
            overflow: hidden;
        }

        .medicine-image{
            width: 100%;
            height: 400px;
            object-fit: cover;
        }

        .badge-category{
            background: #e8f5e9;
            color: #2e7d32;
            padding: 8px 15px;
            border-radius: 20px;
            font-size: 14px;
        }

        .btn-cart{
            background: #0f9b8e;
            color: white;
            border: none;
        }

        .btn-cart:hover{
            background: #0c7d73;
            color: white;
        }

    </style>
</head>
<body>

<?php include 'includes/navbar.php'; ?>

<div class="container py-5">

    <div class="card shadow details-card">

        <div class="row g-0">

            <!-- Image -->
            <div class="col-md-5">
                <img 
                    src="../assets/images/<?= $medicine['image'] ?: 'default.png' ?>" 
                    class="medicine-image"
                    alt="<?= $medicine['name'] ?>"
                >
            </div>

            <!-- Details -->
            <div class="col-md-7">

                <div class="card-body p-4">

                    <span class="badge-category">
                        <?= $medicine['category_name'] ?>
                    </span>

                    <h2 class="mt-3 mb-3">
                        <?= $medicine['name'] ?>
                    </h2>

                    <h3 class="text-success mb-4">
                        <?= number_format($medicine['price'], 2) ?> ৳
                    </h3>

                    <?php if($medicine['requires_prescription']): ?>
                        <div class="alert alert-warning">
                            <i class="fas fa-prescription"></i>
                            Prescription Required
                        </div>
                    <?php endif; ?>

                    <div class="mb-3">
                        <strong>Available Stock:</strong>

                        <span class="badge bg-<?= $medicine['quantity'] > 10 ? 'success' : ($medicine['quantity'] > 0 ? 'warning' : 'danger') ?>">
                            <?= $medicine['quantity'] ?>
                        </span>
                    </div>

                    <div class="mb-3">
                        <strong>Expiry Date:</strong>
                        <?= date('d M Y', strtotime($medicine['expiry_date'])) ?>
                    </div>

                    <div class="mb-4">
                        <strong>Description:</strong>

                        <p class="text-muted mt-2">
                            <?= nl2br(htmlspecialchars($medicine['description'])) ?>
                        </p>
                    </div>

                    <div class="d-flex gap-2">

                        <a href="cart.php?add=<?= $medicine['id'] ?>" 
                           class="btn btn-cart btn-lg">

                            <i class="fas fa-cart-plus"></i>
                            Add to Cart
                        </a>

                        <a href="index.php" class="btn btn-outline-secondary btn-lg">
                            <i class="fas fa-arrow-left"></i>
                            Back
                        </a>

                    </div>

                </div>

            </div>

        </div>

    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>