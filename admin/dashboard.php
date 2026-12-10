
<?php
session_start();
require_once '../config/koneksi.php';

// Cek sesi Admin dan Petugas
if (
    !isset($_SESSION['admin_role']) ||
    !in_array($_SESSION['admin_role'], ['admin', 'petugas'], true)
) {
    header("Location: login.php");
    exit;
}

function e($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// =====================================
// STATISTIK PENGADUAN
// =====================================

// Total seluruh pengaduan
$total = mysqli_fetch_assoc(mysqli_query(
    $conn,
    "SELECT COUNT(*) AS jumlah FROM pengaduan"
))['jumlah'];

// Pengaduan menunggu
$menunggu = mysqli_fetch_assoc(mysqli_query(
    $conn,
    "SELECT COUNT(*) AS jumlah FROM pengaduan WHERE status = 'menunggu'"
))['jumlah'];

// Pengaduan diproses
$diproses = mysqli_fetch_assoc(mysqli_query(
    $conn,
    "SELECT COUNT(*) AS jumlah FROM pengaduan WHERE status = 'diproses'"
))['jumlah'];

// Pengaduan selesai
$selesai = mysqli_fetch_assoc(mysqli_query(
    $conn,
    "SELECT COUNT(*) AS jumlah FROM pengaduan WHERE status = 'selesai'"
))['jumlah'];

// =====================================
// TOTAL PELAPOR AKTIF
// =====================================

// Menghitung langsung jumlah akun Pelapor
$total_pelapor = mysqli_fetch_assoc(mysqli_query(
    $conn,
    "SELECT COUNT(*) AS jumlah
     FROM users
     WHERE role = 'pelapor'"
))['jumlah'];

// =====================================
// PENGADUAN TERBARU
// =====================================

$query = mysqli_query($conn, "
    SELECT pengaduan.*, users.nama
    FROM pengaduan
    JOIN users ON pengaduan.user_id = users.id
    ORDER BY pengaduan.created_at DESC
    LIMIT 5
");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard Admin - Pengaduan Online</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/style.css">
</head>

<body>

<div class="sidebar">

    <h4>Pengaduan Online</h4>

    <p class="text-white-50 small mb-3">
        Halo, <?= e($_SESSION['admin_nama']) ?>
        <br>
        Role: <?= e(ucfirst($_SESSION['admin_role'])) ?>
    </p>

    <a href="dashboard.php" class="active">Dashboard</a>
    <a href="pengaduan.php">Data Pengaduan</a>
    <a href="laporan.php">Laporan</a>

    <?php if ($_SESSION['admin_role'] === 'admin'): ?>
        <a href="pengguna.php">Kelola Pengguna</a>
    <?php endif; ?>

    <a href="logout.php" onclick="return konfirmasiLogout()">Logout</a>

</div>

<div class="main-content">

    <!-- JUDUL DASHBOARD -->
    <div class="mb-4">
        <h2 class="page-title">Dashboard Admin</h2>

        <p class="text-muted">
            Selamat datang, <?= e($_SESSION['admin_nama']) ?>.
            Berikut ringkasan pengaduan yang masuk.
        </p>
    </div>

    <!-- STATISTIK -->
    <div class="row g-3 mb-4">

        <div class="col-md-4 col-lg">
            <div class="stat-card">
                <p class="text-muted mb-2">Total Pengaduan</p>
                <h3><?= (int) $total ?></h3>
            </div>
        </div>

        <div class="col-md-4 col-lg">
            <div class="stat-card">
                <p class="text-muted mb-2">Menunggu</p>
                <h3 class="text-warning"><?= (int) $menunggu ?></h3>
            </div>
        </div>

        <div class="col-md-4 col-lg">
            <div class="stat-card">
                <p class="text-muted mb-2">Diproses</p>
                <h3 class="text-primary"><?= (int) $diproses ?></h3>
            </div>
        </div>

        <div class="col-md-4 col-lg">
            <div class="stat-card">
                <p class="text-muted mb-2">Selesai</p>
                <h3 class="text-success"><?= (int) $selesai ?></h3>
            </div>
        </div>

        <div class="col-md-4 col-lg">
            <div class="stat-card">
                <p class="text-muted mb-2">Total Pelapor</p>
                <h3><?= (int) $total_pelapor ?></h3>
            </div>
        </div>

    </div>

    <!-- PENGADUAN TERBARU -->
    <div class="card border-0 shadow-sm">

        <div class="card-body">

            <h5 class="mb-3">Pengaduan Terbaru</h5>

            <div class="table-responsive">

                <table class="table table-hover align-middle">

                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Kode Tiket</th>
                            <th>Nama Pelapor</th>
                            <th>Judul</th>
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

                                    <td>
                                        <?= e($data['kode_tiket']) ?>
                                    </td>

                                    <td>
                                        <?= e($data['nama']) ?>
                                    </td>

                                    <td>
                                        <?= e($data['judul']) ?>
                                    </td>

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
                                    Belum ada pengaduan.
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
