
<?php
session_start();

// Hapus session khusus Admin dan Petugas
unset($_SESSION['admin_id']);
unset($_SESSION['admin_nama']);
unset($_SESSION['admin_email']);
unset($_SESSION['admin_role']);

// Kembali ke halaman login Admin
header("Location: login.php");
exit;
