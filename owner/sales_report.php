<?php
include '../auth/auth_check.php';
checkOwner();
include '../config/database.php';

/* ONLINE SALES */
$online = mysqli_fetch_assoc(mysqli_query($conn,"
    SELECT SUM(total_amount) as total
    FROM orders
    WHERE status='delivered'
"));

/* OFFLINE SALES */
$offline = mysqli_fetch_assoc(mysqli_query($conn,"
    SELECT SUM(total_amount) as total
    FROM pos_sales
"));

$total_online = $online['total'] ?? 0;
$total_offline = $offline['total'] ?? 0;

$total_revenue = $total_online + $total_offline;

/* DATE WISE DATA */
$data = mysqli_query($conn, "
    SELECT date, SUM(total) as total FROM (
        SELECT DATE(created_at) as date, total_amount as total
        FROM orders WHERE status='delivered'
        UNION ALL
        SELECT DATE(created_at) as date, total_amount as total
        FROM pos_sales
    ) as all_sales
    GROUP BY date
    ORDER BY date DESC
");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Sales Report - Owner</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body {
            background: #f4f6f9;
        }

        .invoice-box {
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 3px 15px rgba(0,0,0,0.05);
        }

        .header {
            text-align: center;
            margin-bottom: 30px;
        }

        .big {
            font-size: 28px;
            font-weight: bold;
            color: #0f9b8e;
        }

        table {
            width: 100%;
        }

        @media print {
            .no-print {
                display: none;
            }
        }
    </style>
</head>

<body>

<div class="container py-4">

    <!-- BACK BUTTON -->
    <a href="dashboard.php" class="btn btn-outline-secondary mb-3 no-print">
        <i class="fas fa-arrow-left"></i> Back to Dashboard
    </a>

    <div class="invoice-box">

        <!-- HEADER -->
        <div class="header">
            <h2>💊 Well Fresh Pharma Sales Report</h2>
            <p>Owner Financial Invoice Report</p>
        </div>

        <!-- SUMMARY -->
        <div class="row text-center mb-4">

            <div class="col-md-4">
                <h6>Online Sales</h6>
                <div class="big"><?= number_format($total_online,2) ?> ৳</div>
            </div>

            <div class="col-md-4">
                <h6>Offline Sales</h6>
                <div class="big"><?= number_format($total_offline,2) ?> ৳</div>
            </div>

            <div class="col-md-4">
                <h6>Total Revenue</h6>
                <div class="big"><?= number_format($total_revenue,2) ?> ৳</div>
            </div>

        </div>

        <!-- DATE WISE REPORT -->
        <h5>📅 Daily Revenue Breakdown</h5>

        <table class="table table-bordered mt-3">

            <tr>
                <th>Date</th>
                <th>Total Sales (৳)</th>
            </tr>

            <?php while($row = mysqli_fetch_assoc($data)): ?>
                <tr>
                    <td><?= $row['date'] ?></td>
                    <td><?= number_format($row['total'],2) ?></td>
                </tr>
            <?php endwhile; ?>

        </table>

        <!-- PRINT BUTTON -->
        <div class="text-end no-print mt-4">

            <button onclick="window.print()" class="btn btn-primary">
                🖨 Print Report
            </button>

        </div>

    </div>

</div>

</body>
</html>