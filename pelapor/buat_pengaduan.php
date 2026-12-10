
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

$pesan = "";
$jenis_pesan = "";

$daftar_kategori = [
    'Fasilitas',
    'Pelayanan',
    'Kebersihan',
    'Keamanan',
    'Infrastruktur',
    'Lainnya'
];

if (isset($_POST['kirim_pengaduan'])) {
    $judul = trim($_POST['judul'] ?? '');
    $kategori = $_POST['kategori'] ?? '';
    $isi_pengaduan = trim($_POST['isi_pengaduan'] ?? '');
    $foto = null;

    if ($judul === '' || $isi_pengaduan === '' ||
        !in_array($kategori, $daftar_kategori, true)) {
        $pesan = "Semua kolom wajib diisi dengan benar.";
        $jenis_pesan = "danger";
    } else {
        // Proses upload foto jika ada
        if (isset($_FILES['foto']) && $_FILES['foto']['error'] !== UPLOAD_ERR_NO_FILE) {
            if ($_FILES['foto']['error'] !== UPLOAD_ERR_OK) {
                $pesan = "Terjadi kesalahan saat mengunggah foto.";
                $jenis_pesan = "danger";
            } elseif ($_FILES['foto']['size'] > 2 * 1024 * 1024) {
                $pesan = "Ukuran foto maksimal 2 MB.";
                $jenis_pesan = "danger";
            } else {
                $nama_asli = $_FILES['foto']['name'];
                $ekstensi = strtolower(pathinfo($nama_asli, PATHINFO_EXTENSION));

                $ekstensi_diizinkan = ['jpg', 'jpeg', 'png'];

                // Periksa ekstensi dan MIME type file
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $mime = finfo_file($finfo, $_FILES['foto']['tmp_name']);
                finfo_close($finfo);

                $mime_diizinkan = [
                    'jpg' => 'image/jpeg',
                    'jpeg' => 'image/jpeg',
                    'png' => 'image/png'
                ];

                if (
                    !in_array($ekstensi, $ekstensi_diizinkan, true) ||
                    !isset($mime_diizinkan[$ekstensi]) ||
                    $mime !== $mime_diizinkan[$ekstensi] ||
                    getimagesize($_FILES['foto']['tmp_name']) === false
                ) {
                    $pesan = "Foto harus berformat JPG, JPEG, atau PNG.";
                    $jenis_pesan = "danger";
                } else {
                    $folder_upload = '../uploads/';

                    if (!is_dir($folder_upload)) {
                        $pesan = "Folder uploads belum tersedia.";
                        $jenis_pesan = "danger";
                    } elseif (!is_writable($folder_upload)) {
                        $pesan = "Folder uploads tidak dapat digunakan.";
                        $jenis_pesan = "danger";
                    } else {
                        $nama_file = bin2hex(random_bytes(16)) . '.' . $ekstensi;

                        if (move_uploaded_file(
                            $_FILES['foto']['tmp_name'],
                            $folder_upload . $nama_file
                        )) {
                            $foto = $nama_file;
                        } else {
                            $pesan = "Foto gagal diunggah.";
                            $jenis_pesan = "danger";
                        }
                    }
                }
            }
        }

        // Simpan pengaduan jika tidak ada kesalahan
        if ($jenis_pesan === '') {
            $user_id = (int) $_SESSION['id'];
            $kode_tiket = 'ADU-' . date('YmdHis') . '-' . $user_id;

            $stmt = mysqli_prepare(
                $conn,
                "INSERT INTO pengaduan
                (kode_tiket, user_id, judul, kategori, isi_pengaduan, foto)
                VALUES (?, ?, ?, ?, ?, ?)"
            );

            mysqli_stmt_bind_param(
                $stmt,
                "sissss",
                $kode_tiket,
                $user_id,
                $judul,
                $kategori,
                $isi_pengaduan,
                $foto
            );

            if (mysqli_stmt_execute($stmt)) {
                header("Location: riwayat.php?pengaduan=berhasil");
                exit;
            } else {
                // Hapus foto jika penyimpanan database gagal
                if ($foto !== null && is_file('../uploads/' . $foto)) {
                    unlink('../uploads/' . $foto);
                }

                $pesan = "Pengaduan gagal dikirim. Silakan coba lagi.";
                $jenis_pesan = "danger";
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
    <title>Buat Pengaduan - Pengaduan Online</title>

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
    <a href="buat_pengaduan.php" class="active">Buat Pengaduan</a>
    <a href="riwayat.php">Riwayat Pengaduan</a>
    <a href="../logout.php" onclick="return konfirmasiLogout()">Logout</a>
</div>

<div class="main-content">

    <div class="mb-4">
        <h2 class="page-title">Buat Pengaduan</h2>
        <p class="text-muted">
            Silakan isi formulir berikut untuk menyampaikan pengaduan.
        </p>
    </div>

    <?php if ($pesan !== ''): ?>
        <div class="alert alert-<?= e($jenis_pesan) ?>">
            <?= e($pesan) ?>
        </div>
    <?php endif; ?>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">

            <form method="POST" enctype="multipart/form-data">

                <div class="mb-3">
                    <label class="form-label">Judul Pengaduan</label>
                    <input
                        type="text"
                        name="judul"
                        class="form-control"
                        placeholder="Masukkan judul pengaduan"
                        value="<?= e($_POST['judul'] ?? '') ?>"
                        maxlength="150"
                        required
                    >
                </div>

                <div class="mb-3">
                    <label class="form-label">Kategori Pengaduan</label>

                    <select name="kategori" class="form-select" required>
                        <option value="">Pilih Kategori</option>

                        <?php foreach ($daftar_kategori as $item): ?>
                            <option
                                value="<?= e($item) ?>"
                                <?= ($_POST['kategori'] ?? '') === $item ? 'selected' : '' ?>
                            >
                                <?= e($item) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label">Isi Pengaduan</label>

                    <textarea
                        name="isi_pengaduan"
                        class="form-control"
                        rows="6"
                        placeholder="Jelaskan masalah atau pengaduan Anda secara lengkap..."
                        required
                    ><?= e($_POST['isi_pengaduan'] ?? '') ?></textarea>
                </div>

                <div class="mb-4">
                    <label class="form-label">Foto Bukti (Opsional)</label>

                    <input
                        type="file"
                        name="foto"
                        class="form-control"
                        accept=".jpg,.jpeg,.png,image/jpeg,image/png"
                        onchange="tampilkanNamaFile(this)"
                    >

                    <small class="text-muted">
                        Format JPG, JPEG, atau PNG. Maksimal 2 MB.
                    </small>

                    <div id="nama-file" class="small mt-2 text-primary"></div>
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" name="kirim_pengaduan" class="btn btn-primary">
                        Kirim Pengaduan
                    </button>

                    <a href="dashboard.php" class="btn btn-secondary">
                        Batal
                    </a>
                </div>

            </form>

        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/script.js"></script>

</body>
</html>
