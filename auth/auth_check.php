<?php
session_start();

function checkAdmin() {
    if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'admin') {
        header("Location: ../auth/login.php");
        exit();
    }
}

function checkUser() {
    if (!isset($_SESSION['user_id'])) {
        header("Location: ../auth/login.php");
        exit();
    }
}
function checkOwner() {
    if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] != 'owner') {
        header("Location: ../login.php");
        exit();
    }
}
?>
