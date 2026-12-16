<?php
include '../auth/auth_check.php';
checkUser();
include '../config/database.php';

$user_id = $_SESSION['user_id'];

if (!isset($_GET['id'])) {
    header("Location: my_orders.php");
    exit();
}

$order_id = intval($_GET['id']);

// Verify order belongs to user and is still pending
$order = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM orders WHERE id = $order_id AND user_id = $user_id AND status = 'pending'"));

if ($order) {
    // Start transaction
    mysqli_begin_transaction($conn);

    try {
        // 1. Restore stock for each item
        $items = mysqli_query($conn, "SELECT * FROM order_items WHERE order_id = $order_id");
        while ($item = mysqli_fetch_assoc($items)) {
            mysqli_query($conn, "UPDATE medicines SET quantity = quantity + {$item['quantity']} WHERE id = {$item['medicine_id']}");
        }

        // 2. Update order status to cancelled
        mysqli_query($conn, "UPDATE orders SET status = 'cancelled' WHERE id = $order_id");

        mysqli_commit($conn);

        $_SESSION['message'] = "Order #" . str_pad($order_id, 6, '0', STR_PAD_LEFT) . " has been cancelled successfully.";
        $_SESSION['message_type'] = "success";

    } catch (Exception $e) {
        mysqli_rollback($conn);
        $_SESSION['message'] = "Failed to cancel order. Please try again.";
        $_SESSION['message_type'] = "danger";
    }
} else {
    $_SESSION['message'] = "Order not found or cannot be cancelled.";
    $_SESSION['message_type'] = "danger";
}

header("Location: my_orders.php");
exit();
?>