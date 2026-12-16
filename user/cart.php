<?php
include '../auth/auth_check.php';
checkUser();
include '../config/database.php';

// Add to cart
if (isset($_GET['add'])) {
    $med_id = intval($_GET['add']);
    $user_id = $_SESSION['user_id'];

    $check = mysqli_query($conn, "SELECT * FROM cart WHERE user_id=$user_id AND medicine_id=$med_id");

    if (mysqli_num_rows($check) > 0) {
        mysqli_query($conn, "UPDATE cart SET quantity = quantity + 1 WHERE user_id=$user_id AND medicine_id=$med_id");
    } else {
        mysqli_query($conn, "INSERT INTO cart (user_id, medicine_id, quantity) VALUES ($user_id, $med_id, 1)");
    }

    header("Location: cart.php");
    exit();
}

// Remove from cart
if (isset($_GET['remove'])) {
    $cart_id = intval($_GET['remove']);

    mysqli_query($conn, "DELETE FROM cart 
                         WHERE id=$cart_id 
                         AND user_id={$_SESSION['user_id']}");

    header("Location: cart.php");
    exit();
}

// Update quantity
if (isset($_GET['action']) && isset($_GET['id'])) {

    $cart_id = intval($_GET['id']);
    $action = $_GET['action'];

    // Increase quantity
    if ($action == 'increase') {

        mysqli_query($conn, "UPDATE cart 
                             SET quantity = quantity + 1 
                             WHERE id=$cart_id 
                             AND user_id={$_SESSION['user_id']}");
    }

    // Decrease quantity
    if ($action == 'decrease') {

        $check_qty = mysqli_query($conn, "SELECT quantity 
                                          FROM cart 
                                          WHERE id=$cart_id 
                                          AND user_id={$_SESSION['user_id']}");

        $row = mysqli_fetch_assoc($check_qty);

        if ($row['quantity'] > 1) {

            mysqli_query($conn, "UPDATE cart 
                                 SET quantity = quantity - 1 
                                 WHERE id=$cart_id 
                                 AND user_id={$_SESSION['user_id']}");
        }
    }

    header("Location: cart.php");
    exit();
}

// Get cart items
$cart_items = mysqli_query($conn, "
    SELECT c.*, m.name, m.price, m.image 
    FROM cart c 
    JOIN medicines m ON c.medicine_id = m.id 
    WHERE c.user_id = {$_SESSION['user_id']}
");

$total = 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cart - PharmaCare</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
</head>

<body>

<?php include 'includes/navbar.php'; ?>

<div class="container py-5">

    <h3 class="mb-4">
        <i class="fas fa-shopping-cart"></i> My Cart
    </h3>

    <?php if (mysqli_num_rows($cart_items) > 0): ?>

    <div class="row">

        <div class="col-md-8">

            <div class="card border-0 shadow-sm">

                <div class="card-body">

                    <table class="table align-middle">

                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Price</th>
                                <th>Qty</th>
                                <th>Subtotal</th>
                                <th></th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php 
                            while ($item = mysqli_fetch_assoc($cart_items)): 

                                $subtotal = $item['price'] * $item['quantity'];
                                $total += $subtotal;
                            ?>

                            <tr>

                                <td>
                                    <img src="../assets/images/<?= $item['image'] ?: 'default.png' ?>" 
                                         width="50" 
                                         class="rounded me-2">

                                    <?= $item['name'] ?>
                                </td>

                                <td>
                                    <?= number_format($item['price'], 2) ?>৳
                                </td>

                                <td>

                                    <div class="d-flex align-items-center">

                                        <!-- Decrease Button -->
                                        <a href="cart.php?action=decrease&id=<?= $item['id'] ?>" 
                                           class="btn btn-sm btn-outline-secondary">
                                            -
                                        </a>

                                        <!-- Quantity -->
                                        <span class="mx-3 fw-bold">
                                            <?= $item['quantity'] ?>
                                        </span>

                                        <!-- Increase Button -->
                                        <a href="cart.php?action=increase&id=<?= $item['id'] ?>" 
                                           class="btn btn-sm btn-outline-success">
                                            +
                                        </a>

                                    </div>

                                </td>

                                <td>
                                    <?= number_format($subtotal, 2) ?>৳
                                </td>

                                <td>
                                    <a href="cart.php?remove=<?= $item['id'] ?>" 
                                       class="btn btn-sm btn-outline-danger">

                                        <i class="fas fa-trash"></i>

                                    </a>
                                </td>

                            </tr>

                            <?php endwhile; ?>

                        </tbody>

                    </table>

                </div>

            </div>

        </div>

        <div class="col-md-4">

            <div class="card border-0 shadow-sm">

                <div class="card-body">

                    <h5>Order Summary</h5>

                    <hr>

                    <div class="d-flex justify-content-between mb-2">
                        <span>Subtotal</span>
                        <strong><?= number_format($total, 2) ?>৳</strong>
                    </div>

                    <div class="d-flex justify-content-between mb-2">
                        <span>Shipping</span>
                        <strong>5.00৳</strong>
                    </div>

                    <hr>

                    <div class="d-flex justify-content-between mb-3">
                        <span class="fw-bold">Total</span>

                        <strong class="text-success fs-5">
                            <?= number_format($total + 5, 2) ?>৳
                        </strong>
                    </div>

                    <a href="checkout.php" 
                       class="btn w-100 text-white" 
                       style="background: #0f9b8e;">

                        Proceed to Checkout 
                        <i class="fas fa-arrow-right"></i>

                    </a>

                </div>

            </div>

        </div>

    </div>

    <?php else: ?>

    <div class="text-center py-5">

        <i class="fas fa-shopping-cart fa-3x text-muted mb-3"></i>

        <h5 class="text-muted">
            Your cart is empty
        </h5>

        <a href="index.php" 
           class="btn mt-3" 
           style="background: #0f9b8e; color: white;">

            Continue Shopping

        </a>

    </div>

    <?php endif; ?>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>