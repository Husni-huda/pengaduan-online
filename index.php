
<?php
session_start();

// Jika Admin atau Petugas sudah login
if (
    isset($_SESSION['admin_role']) &&
    in_array($_SESSION['admin_role'], ['admin', 'petugas'], true)
) {
    header("Location: admin/dashboard.php");
    exit;
}

// Jika Pelapor sudah login
if (
    isset($_SESSION['role']) &&
    $_SESSION['role'] === 'pelapor'
) {
    header("Location: pelapor/dashboard.php");
    exit;
}

// Jika belum login
header("Location: login.php");
exit;
