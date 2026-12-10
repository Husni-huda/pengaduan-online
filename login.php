
<?php
session_start();
require_once 'config/koneksi.php';

// Jika Pelapor sudah login, langsung ke dashboard
if (isset($_SESSION['role']) && $_SESSION['role'] === 'pelapor') {
    header("Location: pelapor/dashboard.php");
    exit;
}

$pesan = '';

// Proses login Pelapor
if (isset($_POST['login'])) {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    // Hanya mengambil akun dengan role Pelapor
    $stmt = mysqli_prepare(
        $conn,
        "SELECT * FROM users WHERE email = ? AND role = 'pelapor'"
    );

    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);

    $hasil = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($hasil);

    if ($user && password_verify($password, $user['password'])) {

        // Session khusus Pelapor
        session_regenerate_id(true);

        $_SESSION['id'] = $user['id'];
        $_SESSION['nama'] = $user['nama'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['role'] = $user['role'];

        header("Location: pelapor/dashboard.php");
        exit;

    } else {
        $pesan = "Email atau password Pelapor tidak sesuai!";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login Pelapor - Pengaduan Online</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/style.css">

    <style>
        body {
            background: #f1f5f9;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .login-card {
            width: 100%;
            max-width: 420px;
            background: white;
            padding: 35px;
            border-radius: 15px;
            box-shadow: 0 5px 25px rgba(0,0,0,0.08);
        }

        .login-icon {
            width: 65px;
            height: 65px;
            background: #e0e7ff;
            color: #1e40af;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            margin: 0 auto 15px;
        }

        .form-control {
            padding: 11px;
        }

        .btn-login {
            padding: 11px;
            font-weight: 600;
        }
    </style>
</head>

<body>

<div class="login-card">

    <div class="text-center mb-4">
        <div class="login-icon">👤</div>

        <h3 class="fw-bold mb-1">Login Pelapor</h3>

        <p class="text-muted">
            Masuk untuk menyampaikan pengaduan
        </p>
    </div>

    <?php if ($pesan !== ''): ?>
        <div class="alert alert-danger">
            <?= htmlspecialchars($pesan) ?>
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['daftar']) && $_GET['daftar'] === 'berhasil'): ?>
        <div class="alert alert-success">
            Pendaftaran berhasil! Silakan login menggunakan akun Anda.
        </div>
    <?php endif; ?>

    <form method="POST">

        <div class="mb-3">
            <label class="form-label fw-semibold">Email</label>

            <input
                type="email"
                name="email"
                class="form-control"
                placeholder="Masukkan email"
                required
                autofocus
            >
        </div>

        <div class="mb-4">
            <label class="form-label fw-semibold">Password</label>

            <input
                type="password"
                name="password"
                class="form-control"
                placeholder="Masukkan password"
                required
            >
        </div>

        <button
            type="submit"
            name="login"
            class="btn btn-primary w-100 btn-login"
        >
            Login
        </button>

    </form>

    <div class="text-center mt-3">
        Belum punya akun?
        <a href="register.php" class="text-decoration-none fw-semibold">
            Daftar sekarang
        </a>
    </div>

    <hr>

    <div class="text-center">
        <small class="text-muted">Login khusus petugas pengelola?</small>
        <br>
        <a href="admin/login.php" class="text-decoration-none">
            Login Admin / Petugas
        </a>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
