<?php
include '../auth/auth_check.php';
checkUser();
include '../config/database.php';

$user_id = $_SESSION['user_id'];

if (!isset($_GET['item_id']) || !isset($_GET['order_id'])) {
    header("Location: my_orders.php");
    exit();
}

$item_id = intval($_GET['item_id']);
$order_id = intval($_GET['order_id']);

// Get order item details
$query = "
SELECT oi.*, o.user_id, o.created_at, o.total_amount, m.name
FROM order_items oi
JOIN orders o ON oi.order_id = o.id
JOIN medicines m ON oi.medicine_id = m.id
WHERE oi.id = $item_id
AND oi.order_id = $order_id
AND o.user_id = $user_id
";

$result = mysqli_query($conn, $query);

if (!$result || mysqli_num_rows($result) == 0) {
    die("Invalid request");
}

$item = mysqli_fetch_assoc($result);

// Already returned check
if ($item['returned'] == 1) {
    die("Medicine already returned.");
}

// Check 5 days limit
$order_date = strtotime($item['created_at']);
$current_date = time();

$days = ($current_date - $order_date) / (60 * 60 * 24);

if ($days > 5) {
    die("Return period expired.");
}

// Refund amount
$refund_amount = $item['price'] * $item['quantity'];

// New total
$new_total = $item['total_amount'] - $refund_amount;

if ($new_total < 0) {
    $new_total = 0;
}

mysqli_begin_transaction($conn);

try {

    // Mark item returned
    mysqli_query($conn, "
        UPDATE order_items
        SET returned = 1,
            returned_at = NOW()
        WHERE id = $item_id
    ");

    // Increase medicine stock
    mysqli_query($conn, "
        UPDATE medicines
        SET quantity = quantity + {$item['quantity']}
        WHERE id = {$item['medicine_id']}
    ");

    // Update order total
    mysqli_query($conn, "
        UPDATE orders
        SET total_amount = $new_total
        WHERE id = $order_id
    ");

    mysqli_commit($conn);

    header("Location: order_detail.php?id=$order_id&returned=success");
    exit();

} catch (Exception $e) {

    mysqli_rollback($conn);

    die("Something went wrong.");
}
?>