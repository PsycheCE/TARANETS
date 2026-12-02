<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function require_login() {
    if (!isset($_SESSION['account_id'])) {
        header("Location: login.php");
        exit;
    }
}

function require_role($expectedRole) {
    require_login();
    $role = '';
    if (isset($_SESSION['role'])) {
        $role = $_SESSION['role'];
    }
    if ($role !== $expectedRole) {
        if ($role === 'manager') {
            header("Location: admin.php");
        } else {
            header("Location: player_home.php");
        }
        exit;
    }
}
?>
