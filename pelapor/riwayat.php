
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
$pesan = '';
$jenis_pesan = 'success';

// Token keamanan untuk proses hapus
if (empty($_SESSION['csrf_riwayat'])) {
    $_SESSION['csrf_riwayat'] = bin2hex(random_bytes(32));
}

// Proses hapus pengaduan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['hapus_pengaduan'])) {

    $id_pengaduan = (int) ($_POST['id_pengaduan'] ?? 0);
    $token = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_riwayat'], $token)) {
        $pesan = "Permintaan tidak valid. Silakan coba kembali.";
        $jenis_pesan = 'danger';
    } else {
        // Pastikan pengaduan milik pelapor dan status masih menunggu
        $cek = mysqli_prepare(
            $conn,
            "SELECT id, foto, status
             FROM pengaduan
             WHERE id = ? AND user_id = ?
             LIMIT 1"
        );

        mysqli_stmt_bind_param($cek, "ii", $id_pengaduan, $user_id);
        mysqli_stmt_execute($cek);

        $hasil = mysqli_stmt_get_result($cek);
        $data_hapus = mysqli_fetch_assoc($hasil);

        if (!$data_hapus) {
            $pesan = "Pengaduan tidak ditemukan atau bukan milik Anda.";
            $jenis_pesan = 'danger';

        } elseif ($data_hapus['status'] !== 'menunggu') {
            $pesan = "Pengaduan yang sudah diproses atau selesai tidak dapat dihapus.";
            $jenis_pesan = 'danger';

        } else {
            // Pastikan belum ada tanggapan dari petugas
            $cek_tanggapan = mysqli_prepare(
                $conn,
                "SELECT id FROM tanggapan
                 WHERE pengaduan_id = ?
                 LIMIT 1"
            );

            mysqli_stmt_bind_param($cek_tanggapan, "i", $id_pengaduan);
            mysqli_stmt_execute($cek_tanggapan);

            $hasil_tanggapan = mysqli_stmt_get_result($cek_tanggapan);

            if (mysqli_num_rows($hasil_tanggapan) > 0) {
                $pesan = "Pengaduan sudah memiliki tanggapan sehingga tidak dapat dihapus.";
                $jenis_pesan = 'danger';
            } else {
                // Hapus pengaduan milik pelapor
                $hapus = mysqli_prepare(
                    $conn,
                    "DELETE FROM pengaduan
                     WHERE id = ? AND user_id = ? AND status = 'menunggu'"
                );

                mysqli_stmt_bind_param($hapus, "ii", $id_pengaduan, $user_id);

                if (mysqli_stmt_execute($hapus) && mysqli_stmt_affected_rows($hapus) > 0) {

                    // Hapus foto jika ada
                    if (!empty($data_hapus['foto'])) {
                        $nama_foto = basename($data_hapus['foto']);
                        $lokasi_foto = '../uploads/' . $nama_foto;

                        if (is_file($lokasi_foto)) {
                            unlink($lokasi_foto);
                        }
                    }

                    header("Location: riwayat.php?hapus=berhasil");
                    exit;

                } else {
                    $pesan = "Pengaduan gagal dihapus. Silakan coba kembali.";
                    $jenis_pesan = 'danger';
                }
            }
        }
    }
}

// Notifikasi
if (isset($_GET['hapus']) && $_GET['hapus'] === 'berhasil') {
    $pesan = "Pengaduan berhasil dihapus!";
}

if (isset($_GET['pengaduan']) && $_GET['pengaduan'] === 'berhasil') {
    $pesan = "Pengaduan berhasil dikirim. Silakan pantau statusnya di halaman ini.";
}

// Mengambil seluruh pengaduan milik pelapor
$stmt = mysqli_prepare(
    $conn,
    "SELECT * FROM pengaduan
     WHERE user_id = ?
     ORDER BY created_at DESC"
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

    <title>Riwayat Pengaduan - Pengaduan Online</title>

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

    <div class="mb-4">
        <h2 class="page-title">Riwayat Pengaduan</h2>
        <p class="text-muted">
            Lihat semua pengaduan yang pernah Anda kirim.
        </p>
    </div>

    <?php if ($pesan !== ''): ?>
        <div class="alert alert-<?= e($jenis_pesan) ?> alert-dismissible fade show">
            <?= e($pesan) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="card border-0 shadow-sm">
        <div class="card-body">

            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                <h5 class="mb-0">Daftar Pengaduan Saya</h5>

                <a href="buat_pengaduan.php" class="btn btn-primary">
                    + Buat Pengaduan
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
                                        <div class="d-flex gap-1 flex-wrap">

                                            <a
                                                href="detail.php?id=<?= (int) $data['id'] ?>"
                                                class="btn btn-sm btn-primary"
                                            >
                                                Detail
                                            </a>

                                            <?php if ($data['status'] === 'menunggu'): ?>

                                                <form method="POST"
                                                      onsubmit="return confirm('Yakin ingin menghapus pengaduan ini? Data yang dihapus tidak dapat dikembalikan.');">

                                                    <input
                                                        type="hidden"
                                                        name="id_pengaduan"
                                                        value="<?= (int) $data['id'] ?>"
                                                    >

                                                    <input
                                                        type="hidden"
                                                        name="csrf_token"
                                                        value="<?= e($_SESSION['csrf_riwayat']) ?>"
                                                    >

                                                    <button
                                                        type="submit"
                                                        name="hapus_pengaduan"
                                                        class="btn btn-sm btn-danger"
                                                    >
                                                        Hapus
                                                    </button>

                                                </form>

                                            <?php endif; ?>

                                        </div>
                                    </td>
                                </tr>

                            <?php endwhile; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">
                                    Anda belum memiliki riwayat pengaduan.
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
