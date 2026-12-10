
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

// Filter laporan
$tanggal_mulai = $_GET['tanggal_mulai'] ?? '';
$tanggal_akhir = $_GET['tanggal_akhir'] ?? '';
$kategori = $_GET['kategori'] ?? '';
$status = $_GET['status'] ?? '';

$daftar_kategori = [
    'Fasilitas',
    'Pelayanan',
    'Kebersihan',
    'Keamanan',
    'Infrastruktur',
    'Lainnya'
];

// Query laporan
$sql = "
    SELECT pengaduan.*, users.nama
    FROM pengaduan
    JOIN users ON pengaduan.user_id = users.id
    WHERE 1=1
";

$types = "";
$params = [];

if ($tanggal_mulai !== '') {
    $sql .= " AND DATE(pengaduan.created_at) >= ?";
    $types .= "s";
    $params[] = $tanggal_mulai;
}

if ($tanggal_akhir !== '') {
    $sql .= " AND DATE(pengaduan.created_at) <= ?";
    $types .= "s";
    $params[] = $tanggal_akhir;
}

if (in_array($kategori, $daftar_kategori, true)) {
    $sql .= " AND pengaduan.kategori = ?";
    $types .= "s";
    $params[] = $kategori;
}

if (in_array($status, ['menunggu', 'diproses', 'selesai'], true)) {
    $sql .= " AND pengaduan.status = ?";
    $types .= "s";
    $params[] = $status;
}

$sql .= " ORDER BY pengaduan.created_at DESC";

$stmt = mysqli_prepare($conn, $sql);

// Binding parameter
if (!empty($params)) {
    $bind_params = [$stmt, $types];

    foreach ($params as $key => $value) {
        $bind_params[] = &$params[$key];
    }

    call_user_func_array('mysqli_stmt_bind_param', $bind_params);
}

mysqli_stmt_execute($stmt);
$query = mysqli_stmt_get_result($stmt);

// Menyimpan hasil laporan
$data_laporan = [];

while ($row = mysqli_fetch_assoc($query)) {
    $data_laporan[] = $row;
}

// Statistik
$total = count($data_laporan);
$menunggu = 0;
$diproses = 0;
$selesai = 0;

foreach ($data_laporan as $item) {
    if ($item['status'] === 'menunggu') {
        $menunggu++;
    } elseif ($item['status'] === 'diproses') {
        $diproses++;
    } elseif ($item['status'] === 'selesai') {
        $selesai++;
    }
}

// Export CSV
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="laporan_pengaduan.csv"');

    $output = fopen('php://output', 'w');

    fwrite($output, "\xEF\xBB\xBF");

    fputcsv($output, [
        'No',
        'Kode Tiket',
        'Nama Pelapor',
        'Judul Pengaduan',
        'Kategori',
        'Isi Pengaduan',
        'Tanggal',
        'Status'
    ], ';');

    foreach ($data_laporan as $index => $item) {
        fputcsv($output, [
            $index + 1,
            $item['kode_tiket'],
            $item['nama'],
            $item['judul'],
            $item['kategori'],
            $item['isi_pengaduan'],
            $item['created_at'],
            ucfirst($item['status'])
        ], ';');
    }

    fclose($output);
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Pengaduan - Pengaduan Online</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/style.css">

    <style>
        @media print {
            .sidebar,
            .filter-form,
            .tombol-aksi {
                display: none !important;
            }

            .main-content {
                margin-left: 0 !important;
                padding: 0 !important;
            }

            body {
                background: white !important;
            }

            .card {
                box-shadow: none !important;
                border: 1px solid #ddd !important;
            }
        }
    </style>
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
    <a href="pengaduan.php">Data Pengaduan</a>
    <a href="laporan.php" class="active">Laporan</a>

    <?php if ($_SESSION['admin_role'] === 'admin'): ?>
        <a href="pengguna.php">Kelola Pengguna</a>
    <?php endif; ?>

    <a href="logout.php" onclick="return konfirmasiLogout()">Logout</a>
</div>

<div class="main-content">

    <div class="mb-4">
        <h2 class="page-title">Laporan Pengaduan</h2>
        <p class="text-muted">
            Rekap dan laporan seluruh pengaduan yang masuk.
        </p>
    </div>

    <!-- Statistik -->
    <div class="row g-3 mb-4">

        <div class="col-md-3">
            <div class="stat-card">
                <p>Total Pengaduan</p>
                <h3><?= $total ?></h3>
            </div>
        </div>

        <div class="col-md-3">
            <div class="stat-card">
                <p>Menunggu</p>
                <h3 class="text-warning"><?= $menunggu ?></h3>
            </div>
        </div>

        <div class="col-md-3">
            <div class="stat-card">
                <p>Diproses</p>
                <h3 class="text-primary"><?= $diproses ?></h3>
            </div>
        </div>

        <div class="col-md-3">
            <div class="stat-card">
                <p>Selesai</p>
                <h3 class="text-success"><?= $selesai ?></h3>
            </div>
        </div>

    </div>

    <!-- Filter laporan -->
    <div class="card border-0 shadow-sm mb-4 filter-form">
        <div class="card-body">

            <h5 class="mb-3">Filter Laporan</h5>

            <form method="GET" class="row g-3">

                <div class="col-md-3">
                    <label class="form-label">Tanggal Mulai</label>
                    <input
                        type="date"
                        name="tanggal_mulai"
                        class="form-control"
                        value="<?= e($tanggal_mulai) ?>"
                    >
                </div>

                <div class="col-md-3">
                    <label class="form-label">Tanggal Akhir</label>
                    <input
                        type="date"
                        name="tanggal_akhir"
                        class="form-control"
                        value="<?= e($tanggal_akhir) ?>"
                    >
                </div>

                <div class="col-md-3">
                    <label class="form-label">Kategori</label>
                    <select name="kategori" class="form-select">
                        <option value="">Semua Kategori</option>

                        <?php foreach ($daftar_kategori as $item): ?>
                            <option
                                value="<?= e($item) ?>"
                                <?= $kategori === $item ? 'selected' : '' ?>
                            >
                                <?= e($item) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-3">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <option value="">Semua Status</option>
                        <option value="menunggu" <?= $status === 'menunggu' ? 'selected' : '' ?>>Menunggu</option>
                        <option value="diproses" <?= $status === 'diproses' ? 'selected' : '' ?>>Diproses</option>
                        <option value="selesai" <?= $status === 'selesai' ? 'selected' : '' ?>>Selesai</option>
                    </select>
                </div>

                <div class="col-12 d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        Tampilkan Laporan
                    </button>

                    <a href="laporan.php" class="btn btn-secondary">
                        Reset
                    </a>
                </div>

            </form>

        </div>
    </div>

    <!-- Tabel laporan -->
    <div class="card border-0 shadow-sm">
        <div class="card-body">

            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                <h5 class="mb-0">Data Rekap Pengaduan</h5>

                <div class="d-flex gap-2 tombol-aksi">

                    <a
                        href="?<?= e(http_build_query(array_merge($_GET, ['export' => 'csv']))) ?>"
                        class="btn btn-success"
                    >
                        Export Excel (CSV)
                    </a>

                    <button onclick="window.print()" class="btn btn-primary">
                        Cetak Laporan
                    </button>

                </div>
            </div>

            <p class="text-muted small">
                Jumlah data ditemukan: <?= $total ?> pengaduan
            </p>

            <div class="table-responsive">
                <table class="table table-hover align-middle">

                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Kode Tiket</th>
                            <th>Nama Pelapor</th>
                            <th>Judul</th>
                            <th>Kategori</th>
                            <th>Tanggal</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if ($total > 0): ?>

                            <?php foreach ($data_laporan as $index => $data): ?>

                                <?php
                                $warna = [
                                    'menunggu' => 'warning',
                                    'diproses' => 'primary',
                                    'selesai' => 'success'
                                ][$data['status']] ?? 'secondary';
                                ?>

                                <tr>
                                    <td><?= $index + 1 ?></td>
                                    <td><?= e($data['kode_tiket']) ?></td>
                                    <td><?= e($data['nama']) ?></td>
                                    <td><?= e($data['judul']) ?></td>
                                    <td><?= e($data['kategori']) ?></td>
                                    <td><?= date('d-m-Y', strtotime($data['created_at'])) ?></td>
                                    <td>
                                        <span class="badge bg-<?= $warna ?>">
                                            <?= e(ucfirst($data['status'])) ?>
                                        </span>
                                    </td>
                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">
                                    Tidak ada data laporan.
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
