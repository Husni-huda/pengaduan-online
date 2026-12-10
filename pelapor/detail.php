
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
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id) {
    die("ID pengaduan tidak valid.");
}

// Mengambil detail pengaduan milik pelapor yang sedang login
$stmt = mysqli_prepare(
    $conn,
    "SELECT * FROM pengaduan
     WHERE id = ? AND user_id = ?"
);

mysqli_stmt_bind_param($stmt, "ii", $id, $user_id);
mysqli_stmt_execute($stmt);

$hasil = mysqli_stmt_get_result($stmt);
$data = mysqli_fetch_assoc($hasil);

if (!$data) {
    die("Pengaduan tidak ditemukan atau Anda tidak memiliki akses.");
}

// Mengambil riwayat tanggapan
$stmt_tanggapan = mysqli_prepare(
    $conn,
    "SELECT tanggapan.*, users.nama, users.role
     FROM tanggapan
     JOIN users ON tanggapan.user_id = users.id
     WHERE tanggapan.pengaduan_id = ?
     ORDER BY tanggapan.created_at ASC"
);

mysqli_stmt_bind_param($stmt_tanggapan, "i", $id);
mysqli_stmt_execute($stmt_tanggapan);

$riwayat = mysqli_stmt_get_result($stmt_tanggapan);

$warna = [
    'menunggu' => 'warning',
    'diproses' => 'primary',
    'selesai' => 'success'
][$data['status']] ?? 'secondary';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Pengaduan - Pengaduan Online</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>

<div class="sidebar">
    <h4>Pengaduan Online</h4>

    <p class="text-white-50 small mb-3">
        Halo, <?= e($_SESSION['nama']) ?>
    </p>

    <a href="dashboard.php">Dashboard</a>
    <a href="buat_pengaduan.php">Buat Pengaduan</a>
    <a href="riwayat.php" class="active">Riwayat Pengaduan</a>

    <a href="../logout.php" onclick="return konfirmasiLogout()">
        Logout
    </a>
</div>

<div class="main-content">

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <div>
            <h2 class="page-title">Detail Pengaduan</h2>
            <p class="text-muted mb-0">
                Informasi dan perkembangan pengaduan Anda.
            </p>
        </div>

        <a href="riwayat.php" class="btn btn-secondary">
            Kembali
        </a>
    </div>

    <!-- Informasi Pengaduan -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4">

            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
                <h5 class="mb-0">Informasi Pengaduan</h5>

                <span class="badge bg-<?= $warna ?>">
                    <?= e(ucfirst($data['status'])) ?>
                </span>
            </div>

            <div class="row mb-3">
                <div class="col-md-3 text-muted">Kode Tiket</div>
                <div class="col-md-9 fw-bold">
                    <?= e($data['kode_tiket']) ?>
                </div>
            </div>

            <div class="row mb-3">
                <div class="col-md-3 text-muted">Judul Pengaduan</div>
                <div class="col-md-9">
                    <?= e($data['judul']) ?>
                </div>
            </div>

            <div class="row mb-3">
                <div class="col-md-3 text-muted">Kategori</div>
                <div class="col-md-9">
                    <?= e($data['kategori']) ?>
                </div>
            </div>

            <div class="row mb-3">
                <div class="col-md-3 text-muted">Tanggal Pengaduan</div>
                <div class="col-md-9">
                    <?= date('d-m-Y H:i', strtotime($data['created_at'])) ?>
                </div>
            </div>

            <div class="row mb-3">
                <div class="col-md-3 text-muted">Isi Pengaduan</div>
                <div class="col-md-9">
                    <?= nl2br(e($data['isi_pengaduan'])) ?>
                </div>
            </div>

            <?php if (!empty($data['foto'])): ?>
                <div class="row mb-3">
                    <div class="col-md-3 text-muted">Foto Bukti</div>

                    <div class="col-md-9">
                        <a
                            href="../uploads/<?= rawurlencode(basename($data['foto'])) ?>"
                            target="_blank"
                        >
                            <img
                                src="../uploads/<?= rawurlencode(basename($data['foto'])) ?>"
                                alt="Foto bukti pengaduan"
                                class="img-thumbnail"
                                style="max-width: 300px;"
                            >
                        </a>
                    </div>
                </div>
            <?php endif; ?>

        </div>
    </div>

    <!-- Riwayat Tanggapan -->
    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">

            <h5 class="mb-4">Tanggapan Admin / Petugas</h5>

            <?php if (mysqli_num_rows($riwayat) > 0): ?>

                <?php while ($t = mysqli_fetch_assoc($riwayat)): ?>

                    <div class="border rounded p-3 mb-3">

                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">

                            <div>
                                <strong><?= e($t['nama']) ?></strong>

                                <span class="badge bg-secondary ms-1">
                                    <?= e(ucfirst($t['role'])) ?>
                                </span>
                            </div>

                            <small class="text-muted">
                                <?= date('d-m-Y H:i', strtotime($t['created_at'])) ?>
                            </small>

                        </div>

                        <p class="mb-0 mt-3">
                            <?= nl2br(e($t['isi_tanggapan'])) ?>
                        </p>

                    </div>

                <?php endwhile; ?>

            <?php else: ?>

                <div class="text-center text-muted py-4">
                    <p class="mb-0">
                        Belum ada tanggapan dari Admin atau Petugas.
                    </p>
                </div>

            <?php endif; ?>

        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/script.js"></script>

</body>
</html>
