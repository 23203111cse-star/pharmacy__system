<?php
include '../auth/auth_check.php';
checkOwner();
include '../config/database.php';

/* SALES DATA */
$online = mysqli_query($conn, "
    SELECT DATE(created_at) as date,
    SUM(total_amount) as total
    FROM orders
    WHERE status='delivered'
    GROUP BY DATE(created_at)
    ORDER BY date ASC
");

$offline = mysqli_query($conn, "
    SELECT DATE(created_at) as date,
    SUM(total_amount) as total
    FROM pos_sales
    GROUP BY DATE(created_at)
    ORDER BY date ASC
");

/* LOW STOCK */
$low_stock = mysqli_query($conn, "
    SELECT * FROM medicines
    WHERE quantity <= 10
    ORDER BY quantity ASC
");

/* EXPIRY ALERT (ONLY 15 DAYS + EXPIRED) */
$expiry_alert = mysqli_query($conn, "
    SELECT * FROM medicines
    WHERE expiry_date <= DATE_ADD(CURDATE(), INTERVAL 15 DAY)
    ORDER BY expiry_date ASC
");

include 'includes/sidebar.php';
?>

<!DOCTYPE html>
<html>
<head>
    <title>Owner Dashboard</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        body {
            background: #f4f6f9;
        }

        .main {
            margin-left: 250px;
            padding: 20px;
        }

        .section {
            background: white;
            padding: 20px;
            border-radius: 12px;
            margin-top: 20px;
            box-shadow: 0 3px 15px rgba(0,0,0,0.05);
        }

        canvas {
            max-height: 260px;
        }
    </style>
</head>

<body>

<div class="main">

    <h3>📊 Owner Dashboard</h3>

    <!-- CHARTS -->
    <div class="section">
        <div class="row">

            <div class="col-md-6">
                <h6>📊 Sales Comparison (Bar)</h6>
                <canvas id="barChart"></canvas>
            </div>

            <div class="col-md-6">
                <h6>📈 Sales Trend (Line)</h6>
                <canvas id="lineChart"></canvas>
            </div>

        </div>
    </div>

    <!-- LOW STOCK -->
    <div class="section">
        <h5>⚠ Low Stock Medicines</h5>

        <?php while($row = mysqli_fetch_assoc($low_stock)): ?>
            <div class="alert alert-warning">
                <?= $row['name'] ?> — <?= $row['quantity'] ?> left
            </div>
        <?php endwhile; ?>

    </div>

    <!-- SINGLE EXPIRY ALERT SECTION -->
    <div class="section">

        <h5>⚠ Expiry Alert </h5>

        <?php if (mysqli_num_rows($expiry_alert) > 0): ?>

            <?php while($row = mysqli_fetch_assoc($expiry_alert)): ?>

                <?php
                    $today = date('Y-m-d');
                    $expiry = $row['expiry_date'];

                    if ($expiry < $today) {
                        $badge = "danger";
                        $text = "Expired";
                    } else {
                        $badge = "warning";
                        $text = "Expiring Soon";
                    }
                ?>

                <div class="alert alert-<?= $badge ?>">
                    <?= $row['name'] ?> — <?= $text ?> (<?= $expiry ?>)
                </div>

            <?php endwhile; ?>

        <?php else: ?>

            <div class="alert alert-success">
                No expiry issues in next 15 days 🎉
            </div>

        <?php endif; ?>

    </div>

</div>

<script>

/* LABELS */
const labels = [
<?php
mysqli_data_seek($online, 0);
while($row = mysqli_fetch_assoc($online)) {
    echo "'" . $row['date'] . "',";
}
?>
];

/* ONLINE */
const onlineData = [
<?php
mysqli_data_seek($online, 0);
while($row = mysqli_fetch_assoc($online)) {
    echo $row['total'] . ",";
}
?>
];

/* OFFLINE */
const offlineData = [
<?php
mysqli_data_seek($offline, 0);
while($row = mysqli_fetch_assoc($offline)) {
    echo $row['total'] . ",";
}
?>
];

/* BAR CHART */
new Chart(document.getElementById('barChart'), {
    type: 'bar',
    data: {
        labels: labels,
        datasets: [
            {
                label: 'Online Sales',
                data: onlineData,
                backgroundColor: 'blue'
            },
            {
                label: 'Offline Sales',
                data: offlineData,
                backgroundColor: 'green'
            }
        ]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false
    }
});

/* LINE CHART */
new Chart(document.getElementById('lineChart'), {
    type: 'line',
    data: {
        labels: labels,
        datasets: [
            {
                label: 'Online Sales',
                data: onlineData,
                borderColor: 'blue',
                tension: 0.4,
                fill: false
            },
            {
                label: 'Offline Sales',
                data: offlineData,
                borderColor: 'green',
                tension: 0.4,
                fill: false
            }
        ]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false
    }
});

</script>

</body>
</html>