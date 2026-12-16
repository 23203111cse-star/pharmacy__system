<?php
include '../auth/auth_check.php';
checkAdmin();
include '../config/database.php';

if(!isset($_SESSION)) session_start();

if(empty($_SESSION['pos_cart'])) {
    header("Location: pos.php");
    exit();
}

$customer = $_POST['customer_name'];
$payment = $_POST['payment_method'];
$paid = floatval($_POST['paid_amount']);
$total = floatval($_POST['total']);
$change = $paid - $total;

/* =========================
INSERT SALE
========================= */
mysqli_query($conn, "
INSERT INTO pos_sales(customer_name,total_amount,paid_amount,change_amount,payment_method)
VALUES('$customer','$total','$paid','$change','$payment')
");

$sale_id = mysqli_insert_id($conn);

/* =========================
INSERT ITEMS + REDUCE STOCK
========================= */
foreach($_SESSION['pos_cart'] as $id => $item) {

    $qty = $item['qty'];
    $price = $item['price'];
    $sub = $qty * $price;

    mysqli_query($conn,"
        INSERT INTO pos_sale_items
        (sale_id,medicine_id,quantity,price,subtotal)
        VALUES('$sale_id','$id','$qty','$price','$sub')
    ");

    mysqli_query($conn,"
        UPDATE medicines
        SET quantity = quantity - $qty
        WHERE id = $id
    ");
}

/* =========================
CLEAR CART
========================= */
unset($_SESSION['pos_cart']);

/* =========================
REDIRECT TO INVOICE
========================= */
header("Location: pos_invoice.php?id=$sale_id");
exit();