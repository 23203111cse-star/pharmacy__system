<style>
.sidebar {
    width: 240px;
    height: 100vh;
    position: fixed;
    background: #1a5276;
    color: white;
    padding: 20px;
}

.sidebar h4 {
    margin-bottom: 30px;
}

.sidebar a {
    display: block;
    color: white;
    padding: 12px;
    text-decoration: none;
    border-radius: 8px;
    margin-bottom: 10px;
}

.sidebar a:hover {
    background: rgba(255,255,255,0.2);
}

.main {
    margin-left: 260px;
    padding: 20px;
}
</style>

<div class="sidebar">

    <h4>Owner Panel</h4>

    <a href="sales_report.php">📊 Sales Report</a>

    <a href="#stock">
        ⚠ Low Stock Alert
    </a>

    <a href="../auth/logout.php">
        🚪 Logout
    </a>

</div>