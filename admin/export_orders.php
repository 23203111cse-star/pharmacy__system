<?php
include '../auth/auth_check.php';
checkAdmin();
include '../config/database.php';

// Set headers for CSV download
header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="orders_export_' . date('Y-m-d') . '.csv"');

$output = fopen('php://output', 'w');

// CSV Header
fputcsv($output, [
    'Order ID',
    'Customer Name',
    'Email',
    'Phone',
    'Items Count',
    'Total Amount',
    'Payment Method',
    'Status',
    'Shipping Address',
    'Order Date'
]);

// Get all orders
$orders = mysqli_query($conn, "SELECT o.*, u.full_name, u.email, u.phone 
                                FROM orders o JOIN users u ON o.user_id = u.id 
                                ORDER BY o.created_at DESC");

while ($order = mysqli_fetch_assoc($orders)) {
    $item_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as cnt FROM order_items WHERE order_id = {$order['id']}"))['cnt'];

    fputcsv($output, [
        '#' . str_pad($order['id'], 6, '0', STR_PAD_LEFT),
        $order['full_name'],
        $order['email'],
        $order['phone'],
        $item_count,
        '$' . number_format($order['total_amount'], 2),
        $order['payment_method'],
        ucfirst($order['status']),
        str_replace("\n", ", ", $order['shipping_address']),
        date('Y-m-d H:i', strtotime($order['created_at']))
    ]);
}

fclose($output);
exit();
?>