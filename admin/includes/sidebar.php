<div class="sidebar">
    <div class="sidebar-header">
        <i class="fas fa-clinic-medical"></i>
        <span>well fresh Pharma</span>
    </div>

    <nav>
        <a href="dashboard.php" class="<?= basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : '' ?>">
            <i class="fas fa-tachometer-alt"></i> Dashboard
        </a>
        <!-- ✅ POS SYSTEM -->
        <a href="pos.php" class="<?= basename($_SERVER['PHP_SELF']) == 'pos.php' ? 'active' : '' ?>">
            <i class="fas fa-cash-register"></i> Sales Counter (POS)
        </a>

        <a href="medicines.php" class="<?= basename($_SERVER['PHP_SELF']) == 'medicines.php' ? 'active' : '' ?>">
            <i class="fas fa-pills"></i> Medicines
        </a>

        <a href="categories.php" class="<?= basename($_SERVER['PHP_SELF']) == 'categories.php' ? 'active' : '' ?>">
            <i class="fas fa-tags"></i> Categories
        </a>

        <a href="orders.php" class="<?= basename($_SERVER['PHP_SELF']) == 'orders.php' ? 'active' : '' ?>">
            <i class="fas fa-shopping-cart"></i> Orders
        </a>

        

        <a href="customers.php">
            <i class="fas fa-user-friends"></i> Customers
        </a>

        <a href="../auth/logout.php">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a>
    </nav>
</div>