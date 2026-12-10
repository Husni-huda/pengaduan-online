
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

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id) {
    die("ID pengaduan tidak valid.");
}

$pesan = "";
$jenis_pesan = "";

// Proses perubahan status
if (isset($_POST['ubah_status'])) {
    $status = $_POST['status'] ?? '';

    if (in_array($status, ['menunggu', 'diproses', 'selesai'], true)) {
        $update = mysqli_prepare(
            $conn,
            "UPDATE pengaduan SET status = ? WHERE id = ?"
        );

        mysqli_stmt_bind_param($update, "si", $status, $id);

        if (mysqli_stmt_execute($update)) {
            $pesan = "Status pengaduan berhasil diperbarui.";
            $jenis_pesan = "success";
        } else {
            $pesan = "Gagal memperbarui status pengaduan.";
            $jenis_pesan = "danger";
        }
    } else {
        $pesan = "Status tidak valid.";
        $jenis_pesan = "danger";
    }
}

// Proses mengirim tanggapan
if (isset($_POST['kirim_tanggapan'])) {
    $isi_tanggapan = trim($_POST['isi_tanggapan'] ?? '');

    if ($isi_tanggapan === '') {
        $pesan = "Tanggapan tidak boleh kosong.";
        $jenis_pesan = "danger";
    } else {
        $user_id = (int) $_SESSION['admin_id'];

        $insert = mysqli_prepare(
            $conn,
            "INSERT INTO tanggapan (pengaduan_id, user_id, isi_tanggapan)
             VALUES (?, ?, ?)"
        );

        mysqli_stmt_bind_param(
            $insert,
            "iis",
            $id,
            $user_id,
            $isi_tanggapan
        );

        if (mysqli_stmt_execute($insert)) {
            $pesan = "Tanggapan berhasil dikirim.";
            $jenis_pesan = "success";
        } else {
            $pesan = "Gagal mengirim tanggapan.";
            $jenis_pesan = "danger";
        }
    }
}

// Mengambil detail pengaduan
$stmt = mysqli_prepare(
    $conn,
    "SELECT pengaduan.*, users.nama, users.email
     FROM pengaduan
     JOIN users ON pengaduan.user_id = users.id
     WHERE pengaduan.id = ?"
);

mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$hasil = mysqli_stmt_get_result($stmt);
$data = mysqli_fetch_assoc($hasil);

if (!$data) {
    die("Data pengaduan tidak ditemukan.");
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
        Halo, <?= e($_SESSION['admin_nama']) ?>
        <br>
        Role: <?= e(ucfirst($_SESSION['admin_role'])) ?>
    </p>

    <a href="dashboard.php">Dashboard</a>
    <a href="pengaduan.php" class="active">Data Pengaduan</a>
    <a href="laporan.php">Laporan</a>

    <?php if ($_SESSION['admin_role'] === 'admin'): ?>
        <a href="pengguna.php">Kelola Pengguna</a>
    <?php endif; ?>

    <a href="logout.php" onclick="return konfirmasiLogout()">Logout</a>
</div>

<div class="main-content">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="page-title">Detail Pengaduan</h2>
            <p class="text-muted mb-0">
                Informasi lengkap pengaduan dari pelapor.
            </p>
        </div>

        <a href="pengaduan.php" class="btn btn-secondary">
            Kembali
        </a>
    </div>

    <?php if ($pesan !== ''): ?>
        <div class="alert alert-<?= e($jenis_pesan) ?>">
            <?= e($pesan) ?>
        </div>
    <?php endif; ?>

    <!-- Informasi pengaduan -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">

            <h5 class="mb-4">Informasi Pengaduan</h5>

            <div class="row mb-3">
                <div class="col-md-3 text-muted">Kode Tiket</div>
                <div class="col-md-9 fw-bold">
                    <?= e($data['kode_tiket']) ?>
                </div>
            </div>

            <div class="row mb-3">
                <div class="col-md-3 text-muted">Nama Pelapor</div>
                <div class="col-md-9">
                    <?= e($data['nama']) ?>
                </div>
            </div>

            <div class="row mb-3">
                <div class="col-md-3 text-muted">Email</div>
                <div class="col-md-9">
                    <?= e($data['email']) ?>
                </div>
            </div>

            <div class="row mb-3">
                <div class="col-md-3 text-muted">Judul</div>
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
                <div class="col-md-3 text-muted">Tanggal</div>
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
                        <a href="../uploads/<?= rawurlencode(basename($data['foto'])) ?>" target="_blank">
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

    <!-- Ubah status -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">

            <h5 class="mb-3">Ubah Status Pengaduan</h5>

            <form method="POST">
                <div class="row g-3 align-items-end">

                    <div class="col-md-8">
                        <label class="form-label">Status Pengaduan</label>

                        <select name="status" class="form-select" required>
                            <option value="menunggu" <?= $data['status'] === 'menunggu' ? 'selected' : '' ?>>
                                Menunggu
                            </option>

                            <option value="diproses" <?= $data['status'] === 'diproses' ? 'selected' : '' ?>>
                                Diproses
                            </option>

                            <option value="selesai" <?= $data['status'] === 'selesai' ? 'selected' : '' ?>>
                                Selesai
                            </option>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <button type="submit" name="ubah_status" class="btn btn-primary w-100">
                            Simpan Status
                        </button>
                    </div>

                </div>
            </form>

        </div>
    </div>

    <!-- Kirim tanggapan -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">

            <h5 class="mb-3">Berikan Tanggapan</h5>

            <form method="POST">
                <div class="mb-3">
                    <label class="form-label">Isi Tanggapan</label>

                    <textarea
                        name="isi_tanggapan"
                        class="form-control"
                        rows="4"
                        placeholder="Tuliskan tanggapan untuk pelapor..."
                        required
                    ></textarea>
                </div>

                <button type="submit" name="kirim_tanggapan" class="btn btn-primary">
                    Kirim Tanggapan
                </button>
            </form>

        </div>
    </div>

    <!-- Riwayat tanggapan -->
    <div class="card border-0 shadow-sm">
        <div class="card-body">

            <h5 class="mb-3">Riwayat Tanggapan</h5>

            <?php if (mysqli_num_rows($riwayat) > 0): ?>

                <?php while ($t = mysqli_fetch_assoc($riwayat)): ?>

                    <div class="border rounded p-3 mb-3">
                        <div class="d-flex justify-content-between flex-wrap gap-2">
                            <div>
                                <strong><?= e($t['nama']) ?></strong>
                                <span class="badge bg-secondary">
                                    <?= e(ucfirst($t['role'])) ?>
                                </span>
                            </div>

                            <small class="text-muted">
                                <?= date('d-m-Y H:i', strtotime($t['created_at'])) ?>
                            </small>
                        </div>

                        <p class="mb-0 mt-2">
                            <?= nl2br(e($t['isi_tanggapan'])) ?>
                        </p>
                    </div>

                <?php endwhile; ?>

            <?php else: ?>

                <p class="text-muted mb-0">
                    Belum ada tanggapan untuk pengaduan ini.
                </p>

            <?php endif; ?>

        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/script.js"></script>

</body>
</html>
