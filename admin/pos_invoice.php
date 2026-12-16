<?php
include '../auth/auth_check.php';
checkAdmin();
include '../config/database.php';

$id = intval($_GET['id']);

// Get sale
$sale = mysqli_fetch_assoc(mysqli_query($conn,"
    SELECT * FROM pos_sales WHERE id=$id
"));

// Get items
$items = mysqli_query($conn,"
    SELECT p.*, m.name 
    FROM pos_sale_items p
    JOIN medicines m ON p.medicine_id = m.id
    WHERE sale_id=$id
");
?>

<!DOCTYPE html>
<html>
<head>
    <title>POS Invoice</title>

    <style>
        body{
            font-family: Arial;
            background:#eee;
            padding:20px;
        }

        .invoice{
            background:white;
            padding:20px;
            max-width:700px;
            margin:auto;
            border-radius:10px;
            box-shadow:0 2px 10px rgba(0,0,0,0.1);
        }

        table{
            width:100%;
            border-collapse: collapse;
        }

        table th, table td{
            padding:8px;
            border-bottom:1px solid #ddd;
            text-align:left;
        }

        .btn{
            background:#0f9b8e;
            color:white;
            border:none;
            padding:10px 20px;
            border-radius:6px;
            cursor:pointer;
        }

        .btn:hover{
            opacity:0.9;
        }

        .header{
            text-align:center;
            margin-bottom:20px;
        }

        .total-box{
            text-align:right;
            margin-top:10px;
        }
    </style>
</head>

<body>

<div class="invoice">

    <!-- HEADER -->
    <div class="header">
        <h2>💊  INVOICE</h2>
        <p>Well Fresh Pharma</p>
    </div>

    <!-- CUSTOMER INFO -->
    <p><b>Customer:</b> <?= htmlspecialchars($sale['customer_name']) ?></p>
    <p><b>Payment Method:</b> <?= $sale['payment_method'] ?></p>
    <hr>

    <!-- ITEMS -->
    <table>
        <tr>
            <th>Medicine</th>
            <th>Qty</th>
            <th>Price</th>
            <th>Total</th>
        </tr>

        <?php while($i = mysqli_fetch_assoc($items)): ?>
        <tr>
            <td><?= htmlspecialchars($i['name']) ?></td>
            <td><?= $i['quantity'] ?></td>
            <td><?= number_format($i['price'],2) ?></td>
            <td><?= number_format($i['subtotal'],2) ?></td>
        </tr>
        <?php endwhile; ?>

    </table>

    <hr>

    <!-- TOTAL -->
    <div class="total-box">
        <h3>Total: <?= number_format($sale['total_amount'],2) ?>৳</h3>
        <h4>Paid: <?= number_format($sale['paid_amount'],2) ?>৳</h4>
        <h4>Change: <?= number_format($sale['change_amount'],2) ?>৳</h4>
    </div>

    <br>

    <!-- PRINT BUTTON -->
    <button class="btn" onclick="printInvoice()">🖨️ Print Invoice</button>

</div>

<!-- SCRIPT -->
<script>
function printInvoice() {
    window.print();
}

// After print OR cancel → go back to POS
window.onafterprint = function () {
    window.location.href = "pos.php";
};
</script>

</body>
</html>