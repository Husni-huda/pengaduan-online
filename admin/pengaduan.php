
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

$cari = trim($_GET['cari'] ?? '');
$status = $_GET['status'] ?? '';

$sql = "
    SELECT pengaduan.*, users.nama
    FROM pengaduan
    JOIN users ON pengaduan.user_id = users.id
    WHERE 1=1
";

$types = "";
$params = [];

if ($cari !== '') {
    $sql .= " AND (
        pengaduan.kode_tiket LIKE ?
        OR pengaduan.judul LIKE ?
        OR users.nama LIKE ?
    )";

    $keyword = "%$cari%";
    $types .= "sss";
    $params[] = $keyword;
    $params[] = $keyword;
    $params[] = $keyword;
}

if (in_array($status, ['menunggu', 'diproses', 'selesai'], true)) {
    $sql .= " AND pengaduan.status = ?";
    $types .= "s";
    $params[] = $status;
}

$sql .= " ORDER BY pengaduan.created_at DESC";

$stmt = mysqli_prepare($conn, $sql);

if (!empty($params)) {
    $bind_params = [$stmt, $types];

    foreach ($params as $key => $value) {
        $bind_params[] = &$params[$key];
    }

    call_user_func_array('mysqli_stmt_bind_param', $bind_params);
}

mysqli_stmt_execute($stmt);
$query = mysqli_stmt_get_result($stmt);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Pengaduan - Pengaduan Online</title>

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

    <div class="mb-4">
        <h2 class="page-title">Data Pengaduan</h2>
        <p class="text-muted">
            Kelola dan pantau seluruh pengaduan yang masuk.
        </p>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body">

            <form method="GET" class="row g-2 mb-4">

                <div class="col-md-6">
                    <input
                        type="text"
                        name="cari"
                        class="form-control"
                        placeholder="Cari kode tiket, judul, atau nama pelapor..."
                        value="<?= e($cari) ?>"
                    >
                </div>

                <div class="col-md-3">
                    <select name="status" class="form-select">
                        <option value="">Semua Status</option>
                        <option value="menunggu" <?= $status === 'menunggu' ? 'selected' : '' ?>>
                            Menunggu
                        </option>
                        <option value="diproses" <?= $status === 'diproses' ? 'selected' : '' ?>>
                            Diproses
                        </option>
                        <option value="selesai" <?= $status === 'selesai' ? 'selected' : '' ?>>
                            Selesai
                        </option>
                    </select>
                </div>

                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        Cari
                    </button>

                    <a href="pengaduan.php" class="btn btn-secondary">
                        Reset
                    </a>
                </div>

            </form>

            <div class="table-responsive">
                <table class="table table-hover align-middle">

                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Kode Tiket</th>
                            <th>Pelapor</th>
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
                                    <td><?= e($data['nama']) ?></td>
                                    <td><?= e($data['judul']) ?></td>
                                    <td><?= e($data['kategori']) ?></td>
                                    <td><?= date('d-m-Y', strtotime($data['created_at'])) ?></td>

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
                                <td colspan="8" class="text-center text-muted py-4">
                                    Data pengaduan tidak ditemukan.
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
