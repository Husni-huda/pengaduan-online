
<?php
session_start();
require_once '../config/koneksi.php';

// Cek hak akses
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'pelapor') {
    header("Location: ../login.php");
    exit;
}

function e($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$user_id = (int) $_SESSION['id'];

// Menghitung statistik pengaduan milik pelapor
$stmt = mysqli_prepare(
    $conn,
    "SELECT
        COUNT(*) AS total,
        SUM(status = 'menunggu') AS menunggu,
        SUM(status = 'diproses') AS diproses,
        SUM(status = 'selesai') AS selesai
     FROM pengaduan
     WHERE user_id = ?"
);

mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);

$statistik = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

$total = (int) ($statistik['total'] ?? 0);
$menunggu = (int) ($statistik['menunggu'] ?? 0);
$diproses = (int) ($statistik['diproses'] ?? 0);
$selesai = (int) ($statistik['selesai'] ?? 0);

// Mengambil 5 pengaduan terbaru milik pelapor
$stmt = mysqli_prepare(
    $conn,
    "SELECT * FROM pengaduan
     WHERE user_id = ?
     ORDER BY created_at DESC
     LIMIT 5"
);

mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);

$query = mysqli_stmt_get_result($stmt);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Pelapor - Pengaduan Online</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>

<div class="sidebar">
    <h4>Pengaduan Online</h4>

    <p class="text-white-50 small mb-3">
        Halo, <?= e($_SESSION['nama']) ?>
    </p>

    <a href="dashboard.php" class="active">Dashboard</a>
    <a href="buat_pengaduan.php">Buat Pengaduan</a>
    <a href="riwayat.php">Riwayat Pengaduan</a>

    <a href="../logout.php" onclick="return konfirmasiLogout()">
        Logout
    </a>
</div>

<div class="main-content">

    <div class="mb-4">
        <h2 class="page-title">Dashboard Pelapor</h2>
        <p class="text-muted">
            Selamat datang, <?= e($_SESSION['nama']) ?>.
            Pantau perkembangan pengaduan Anda di sini.
        </p>
    </div>

    <!-- Statistik pengaduan -->
    <div class="row g-3 mb-4">

        <div class="col-md-3">
            <div class="stat-card">
                <p class="text-muted mb-2">Total Pengaduan</p>
                <h3><?= $total ?></h3>
            </div>
        </div>

        <div class="col-md-3">
            <div class="stat-card">
                <p class="text-muted mb-2">Menunggu</p>
                <h3 class="text-warning"><?= $menunggu ?></h3>
            </div>
        </div>

        <div class="col-md-3">
            <div class="stat-card">
                <p class="text-muted mb-2">Diproses</p>
                <h3 class="text-primary"><?= $diproses ?></h3>
            </div>
        </div>

        <div class="col-md-3">
            <div class="stat-card">
                <p class="text-muted mb-2">Selesai</p>
                <h3 class="text-success"><?= $selesai ?></h3>
            </div>
        </div>

    </div>

    <!-- Tombol buat pengaduan -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body d-flex justify-content-between align-items-center flex-wrap gap-3">

            <div>
                <h5 class="mb-1">Ada masalah yang ingin dilaporkan?</h5>
                <p class="text-muted mb-0">
                    Sampaikan pengaduan Anda melalui sistem ini.
                </p>
            </div>

            <a href="buat_pengaduan.php" class="btn btn-primary">
                + Buat Pengaduan
            </a>

        </div>
    </div>

    <!-- Pengaduan terbaru -->
    <div class="card border-0 shadow-sm">
        <div class="card-body">

            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="mb-0">Pengaduan Terbaru</h5>

                <a href="riwayat.php" class="btn btn-sm btn-outline-primary">
                    Lihat Semua
                </a>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle">

                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Kode Tiket</th>
                            <th>Judul Pengaduan</th>
                            <th>Kategori</th>
                            <th>Tanggal</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if (mysqli_num_rows($query) > 0): ?>

                            <?php $no = 1; ?>

                            <?php while ($data = mysqli_fetch_assoc($query)): ?>

                                <?php
                                $warna = [
                                    'menunggu' => 'warning',
                                    'diproses' => 'primary',
                                    'selesai' => 'success'
                                ][$data['status']] ?? 'secondary';
                                ?>

                                <tr>
                                    <td><?= $no++ ?></td>

                                    <td><?= e($data['kode_tiket']) ?></td>

                                    <td><?= e($data['judul']) ?></td>

                                    <td><?= e($data['kategori']) ?></td>

                                    <td>
                                        <?= date('d-m-Y', strtotime($data['created_at'])) ?>
                                    </td>

                                    <td>
                                        <span class="badge bg-<?= $warna ?>">
                                            <?= e(ucfirst($data['status'])) ?>
                                        </span>
                                    </td>

                                    <td>
                                        <a
                                            href="detail.php?id=<?= (int) $data['id'] ?>"
                                            class="btn btn-sm btn-primary"
                                        >
                                            Detail
                                        </a>
                                    </td>
                                </tr>

                            <?php endwhile; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">
                                    Anda belum memiliki pengaduan.
                                </td>
                            </tr>

                        <?php endif; ?>

                    </tbody>
                </table>
            </div>

        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/script.js"></script>

</body>
</html>
