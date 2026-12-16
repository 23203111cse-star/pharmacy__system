<?php
session_start();
include '../config/database.php';

// Get categories
$categories = mysqli_query($conn, "SELECT * FROM categories ORDER BY name");

// Get medicines with search & filter
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$cat_filter = isset($_GET['category']) ? intval($_GET['category']) : 0;

$where = "WHERE m.quantity > 0";

if ($search) {
    $where .= " AND (m.name LIKE '%$search%' OR m.description LIKE '%$search%')";
}

if ($cat_filter) {
    $where .= " AND m.category_id = $cat_filter";
}

// Fetch medicines
$medicines = mysqli_query($conn, "
    SELECT 
        m.*, 
        c.name as category_name 
    FROM medicines m
    LEFT JOIN categories c 
    ON m.category_id = c.id
    $where
    ORDER BY m.id DESC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Well Fresh Pharma - Online Pharmacy</title>

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

    <style>

        .hero-section{
            background: linear-gradient(135deg, #0f9b8e, #1a5276);
            color: white;
            padding: 80px 0;
        }

        .medicine-card{
            border: none;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 3px 15px rgba(0,0,0,0.08);
            transition: 0.3s;
        }

        .medicine-card:hover{
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.15);
        }

        .medicine-card img{
            height: 220px;
            object-fit: cover;
        }

        .btn-cart{
            background: #0f9b8e;
            color: white;
            border: none;
            border-radius: 10px;
        }

        .btn-cart:hover{
            background: #1a5276;
            color: white;
        }

        .category-badge{
            background: #e8f5e9;
            color: #2e7d32;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
        }

        .medicine-title a{
            text-decoration: none;
            color: #222;
            transition: 0.3s;
        }

        .medicine-title a:hover{
            color: #0f9b8e;
        }

    </style>
</head>
<body>

<?php include 'includes/navbar.php'; ?>

<!-- Hero Section -->
<section class="hero-section text-center">

    <div class="container">

        <h1 class="display-4 fw-bold mb-3">
            Well Fresh Online Pharmacy
        </h1>

        <p class="lead mb-4">
            Get quality medicines delivered to your doorstep
        </p>

        <!-- Search -->
        <form method="GET" class="d-flex justify-content-center">

            <div class="input-group" style="max-width: 500px;">

                <input 
                    type="text"
                    name="search"
                    class="form-control form-control-lg"
                    placeholder="Search medicines..."
                    value="<?= htmlspecialchars($search) ?>"
                >

                <button class="btn btn-light btn-lg" type="submit">
                    <i class="fas fa-search"></i>
                </button>

            </div>

        </form>

    </div>

</section>

<!-- Shop Section -->
<section class="py-5" id="shop">

    <div class="container">

        <div class="row">

            <!-- Sidebar -->
            <div class="col-md-3">

                <div class="card border-0 shadow-sm p-3 mb-4">

                    <h5>
                        <i class="fas fa-filter"></i>
                        Categories
                    </h5>

                    <hr>

                    <a 
                        href="index.php"
                        class="d-block text-decoration-none mb-2 <?= !$cat_filter ? 'fw-bold text-success' : '' ?>"
                    >
                        All Medicines
                    </a>

                    <?php while ($cat = mysqli_fetch_assoc($categories)): ?>

                        <a 
                            href="index.php?category=<?= $cat['id'] ?>"
                            class="d-block text-decoration-none mb-2 <?= $cat_filter == $cat['id'] ? 'fw-bold text-success' : '' ?>"
                        >
                            <?= htmlspecialchars($cat['name']) ?>
                        </a>

                    <?php endwhile; ?>

                </div>

            </div>

            <!-- Medicines -->
            <div class="col-md-9">

                <div class="row">

                    <?php if(mysqli_num_rows($medicines) > 0): ?>

                        <?php while ($med = mysqli_fetch_assoc($medicines)): ?>

                        <div class="col-md-4 mb-4">

                            <div class="card medicine-card h-100">

                                <!-- Image -->
                                <img 
                                    src="../assets/images/<?= $med['image'] ?: 'default.png' ?>" 
                                    class="card-img-top"
                                    alt="<?= htmlspecialchars($med['name']) ?>"
                                >

                                <!-- Body -->
                                <div class="card-body">

                                    <!-- Category -->
                                    <span class="category-badge">
                                        <?= htmlspecialchars($med['category_name']) ?>
                                    </span>

                                    <!-- Name -->
                                    <h5 class="mt-3 medicine-title">

                                        <a href="medicine_details.php?id=<?= $med['id'] ?>">

                                            <?= htmlspecialchars($med['name']) ?>

                                        </a>

                                    </h5>

                                    <!-- Description -->
                                    <p class="text-muted small">

                                        <?= substr(strip_tags($med['description']), 0, 80) ?>...

                                    </p>

                                    <!-- Price -->
                                    <div class="d-flex justify-content-between align-items-center">

                                        <h4 class="text-success mb-0">

                                            <?= number_format($med['price'], 2) ?>৳

                                        </h4>

                                        <?php if(!empty($med['requires_prescription'])): ?>

                                            <span class="badge bg-warning">
                                                Rx Required
                                            </span>

                                        <?php endif; ?>

                                    </div>

                                </div>

                                <!-- Footer -->
                                <div class="card-footer bg-white border-0 pb-3">

                                    <div class="d-grid gap-2">

                                        <a 
                                            href="medicine_details.php?id=<?= $med['id'] ?>" 
                                            class="btn btn-outline-primary"
                                        >
                                            <i class="fas fa-eye"></i>
                                            View Details
                                        </a>

                                        <a 
                                            href="cart.php?add=<?= $med['id'] ?>" 
                                            class="btn btn-cart"
                                        >
                                            <i class="fas fa-cart-plus"></i>
                                            Add to Cart
                                        </a>

                                    </div>

                                </div>

                            </div>

                        </div>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <div class="col-12 text-center py-5">

                            <i class="fas fa-search fa-3x text-muted mb-3"></i>

                            <h5 class="text-muted">
                                No medicines found
                            </h5>

                        </div>

                    <?php endif; ?>

                </div>

            </div>

        </div>

    </div>

</section>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>