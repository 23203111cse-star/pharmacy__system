<?php
include '../auth/auth_check.php';
checkAdmin();
include '../config/database.php';

if(!isset($_SESSION)) session_start();

/* =========================
   INIT POS CART
========================= */
if(!isset($_SESSION['pos_cart'])) {
    $_SESSION['pos_cart'] = [];
}

/* =========================
   ADD TO CART
========================= */
if(isset($_GET['add'])) {
    $id = intval($_GET['add']);
    $med = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM medicines WHERE id=$id"));

    if($med) {
        if(isset($_SESSION['pos_cart'][$id])) {
            $_SESSION['pos_cart'][$id]['qty']++;
        } else {
            $_SESSION['pos_cart'][$id] = [
                'name' => $med['name'],
                'price' => $med['price'],
                'qty' => 1
            ];
        }
    }
    header("Location: pos.php");
    exit();
}

/* =========================
   REMOVE ITEM
========================= */
if(isset($_GET['remove'])) {
    unset($_SESSION['pos_cart'][$_GET['remove']]);
    header("Location: pos.php");
    exit();
}

/* =========================
   UPDATE QTY (+ / -)
========================= */
if(isset($_GET['update'])) {
    $id = intval($_GET['id']);
    $type = $_GET['type'];

    if(isset($_SESSION['pos_cart'][$id])) {
        if($type == 'inc') {
            $_SESSION['pos_cart'][$id]['qty']++;
        } elseif($type == 'dec') {
            $_SESSION['pos_cart'][$id]['qty']--;
            if($_SESSION['pos_cart'][$id]['qty'] <= 0) {
                unset($_SESSION['pos_cart'][$id]);
            }
        }
    }
    header("Location: pos.php");
    exit();
}

/* =========================
   SEARCH MEDICINE
========================= */
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$medicines = mysqli_query($conn, "SELECT * FROM medicines WHERE name LIKE '%$search%' LIMIT 10");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Independent POS System</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body { background:#f5f7fb; }

        .box {
            background:white;
            padding:12px;
            border-radius:10px;
            margin-bottom:10px;
            box-shadow:0 2px 10px rgba(0,0,0,0.05);
        }

        .qty-btn {
            padding:2px 8px;
            border:none;
            background:#0f9b8e;
            color:white;
            border-radius:5px;
        }

        .qty-btn:hover { background:#0c7d73; }

        .checkout-btn {
            width:100%;
            padding:12px;
            background:#1a5276;
            color:white;
            border:none;
            border-radius:10px;
            font-size:18px;
        }

        .checkout-btn:hover { opacity:0.9; }
    </style>
</head>
<body>

<div class="container py-4">

<!-- HEADER -->
<div class="d-flex justify-content-between align-items-center mb-3">

    <h3>💊 Offline sales POS System</h3>

    <a href="dashboard.php" class="btn btn-secondary">
        ⬅ Back
    </a>

</div>

<div class="row">

<!-- LEFT: SEARCH -->
<div class="col-md-5">

    <form method="GET">
        <input type="text" name="search" class="form-control" placeholder="Search medicine..." value="<?= $search ?>">
    </form>

    <hr>

    <?php while($m = mysqli_fetch_assoc($medicines)): ?>
        <div class="box">
            <b><?= $m['name'] ?></b><br>
            <?= $m['price'] ?> ৳
            <a href="?add=<?= $m['id'] ?>" class="btn btn-sm btn-success float-end">Add</a>
        </div>
    <?php endwhile; ?>

</div>

<!-- RIGHT: CART -->
<div class="col-md-7">

<table class="table bg-white shadow-sm">

<tr>
    <th>Medicine</th>
    <th>Price</th>
    <th>Qty</th>
    <th>Total</th>
    <th></th>
</tr>

<?php
$total = 0;

foreach($_SESSION['pos_cart'] as $id => $item):
    $sub = $item['price'] * $item['qty'];
    $total += $sub;
?>
<tr>
    <td><?= $item['name'] ?></td>
    <td><?= $item['price'] ?></td>

    <td>
        <a href="?update=1&type=dec&id=<?= $id ?>" class="qty-btn">-</a>
        <?= $item['qty'] ?>
        <a href="?update=1&type=inc&id=<?= $id ?>" class="qty-btn">+</a>
    </td>

    <td><?= $sub ?></td>

    <td>
        <a href="?remove=<?= $id ?>" class="btn btn-danger btn-sm">X</a>
    </td>
</tr>
<?php endforeach; ?>

</table>

<h4>Total: <?= $total ?> ৳</h4>

<!-- CHECKOUT BUTTON -->
<button class="checkout-btn" data-bs-toggle="modal" data-bs-target="#checkoutModal">
    💳 Checkout
</button>

</div>

</div>
</div>

<!-- =========================
CHECKOUT MODAL
========================= -->
<div class="modal fade" id="checkoutModal">
  <div class="modal-dialog">
    <div class="modal-content">

      <form action="pos_checkout.php" method="POST">

        <div class="modal-header">
            <h5>POS Checkout</h5>
        </div>

        <div class="modal-body">

            <input type="text" name="customer_name" class="form-control mb-2" placeholder="Customer Name">

            <select name="payment_method" class="form-control mb-2">
                <option>Cash</option>
                <option>Card</option>
            </select>

            <input type="number" name="paid_amount" class="form-control mb-2" placeholder="Paid Amount">

            <input type="hidden" name="total" value="<?= $total ?>">

        </div>

        <div class="modal-footer">
            <button class="btn btn-success w-100">Complete Sale</button>
        </div>

      </form>

    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>