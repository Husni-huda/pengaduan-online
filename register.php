
<?php
session_start();
require_once 'config/koneksi.php';

// Jika Pelapor sudah login, arahkan ke dashboard
if (isset($_SESSION['role']) && $_SESSION['role'] === 'pelapor') {
    header("Location: pelapor/dashboard.php");
    exit;
}

$pesan = '';
$jenis_pesan = 'danger';

if (isset($_POST['daftar'])) {
    $nama = trim($_POST['nama']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $konfirmasi_password = $_POST['konfirmasi_password'];

    if ($nama === '' || $email === '' || $password === '') {
        $pesan = "Semua kolom wajib diisi!";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $pesan = "Format email tidak valid!";
    } elseif (strlen($password) < 6) {
        $pesan = "Password minimal 6 karakter!";
    } elseif ($password !== $konfirmasi_password) {
        $pesan = "Konfirmasi password tidak sama!";
    } else {
        // Periksa apakah email sudah digunakan
        $cek = mysqli_prepare(
            $conn,
            "SELECT id FROM users WHERE email = ?"
        );

        mysqli_stmt_bind_param($cek, "s", $email);
        mysqli_stmt_execute($cek);

        $hasil_cek = mysqli_stmt_get_result($cek);

        if (mysqli_num_rows($hasil_cek) > 0) {
            $pesan = "Email sudah terdaftar!";
        } else {
            // Password di-hash sebelum disimpan
            $password_hash = password_hash($password, PASSWORD_DEFAULT);

            // Pendaftaran hanya untuk role pelapor
            $role = 'pelapor';

            $stmt = mysqli_prepare(
                $conn,
                "INSERT INTO users (nama, email, password, role)
                 VALUES (?, ?, ?, ?)"
            );

            mysqli_stmt_bind_param(
                $stmt,
                "ssss",
                $nama,
                $email,
                $password_hash,
                $role
            );

            if (mysqli_stmt_execute($stmt)) {
                header("Location: login.php?daftar=berhasil");
                exit;
            } else {
                $pesan = "Pendaftaran gagal. Silakan coba kembali!";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Daftar Pelapor - Pengaduan Online</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/style.css">

    <style>
        body {
            background: #f1f5f9;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .register-card {
            width: 100%;
            max-width: 450px;
            background: white;
            padding: 35px;
            border-radius: 15px;
            box-shadow: 0 5px 25px rgba(0,0,0,0.08);
        }

        .register-icon {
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

        .btn-register {
            padding: 11px;
            font-weight: 600;
        }
    </style>
</head>

<body>

<div class="register-card">

    <div class="text-center mb-4">
        <div class="register-icon">👤</div>

        <h3 class="fw-bold mb-1">Daftar Akun</h3>

        <p class="text-muted">
            Buat akun untuk menyampaikan pengaduan
        </p>
    </div>

    <?php if ($pesan !== ''): ?>
        <div class="alert alert-<?= $jenis_pesan ?>">
            <?= htmlspecialchars($pesan) ?>
        </div>
    <?php endif; ?>

    <form method="POST">

        <div class="mb-3">
            <label class="form-label fw-semibold">Nama Lengkap</label>
            <input
                type="text"
                name="nama"
                class="form-control"
                placeholder="Masukkan nama lengkap"
                value="<?= htmlspecialchars($_POST['nama'] ?? '') ?>"
                required
            >
        </div>

        <div class="mb-3">
            <label class="form-label fw-semibold">Email</label>
            <input
                type="email"
                name="email"
                class="form-control"
                placeholder="Masukkan email"
                value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                required
            >
        </div>

        <div class="mb-3">
            <label class="form-label fw-semibold">Password</label>
            <input
                type="password"
                name="password"
                class="form-control"
                placeholder="Minimal 6 karakter"
                required
            >
        </div>

        <div class="mb-4">
            <label class="form-label fw-semibold">Konfirmasi Password</label>
            <input
                type="password"
                name="konfirmasi_password"
                class="form-control"
                placeholder="Masukkan ulang password"
                required
            >
        </div>

        <button
            type="submit"
            name="daftar"
            class="btn btn-primary w-100 btn-register"
        >
            Daftar Sekarang
        </button>

    </form>

    <div class="text-center mt-4">
        Sudah punya akun?
        <a href="login.php" class="text-decoration-none fw-semibold">
            Login di sini
        </a>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
