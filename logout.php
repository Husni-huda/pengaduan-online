
<?php
session_start();

// Hapus session khusus Pelapor
unset($_SESSION['id']);
unset($_SESSION['nama']);
unset($_SESSION['email']);
unset($_SESSION['role']);

// Kembali ke halaman login Pelapor
header("Location: login.php");
exit;
