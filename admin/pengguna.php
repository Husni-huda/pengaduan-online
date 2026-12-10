
<?php
session_start();
require_once '../config/koneksi.php';

// Pastikan hanya Admin yang bisa mengakses halaman ini
if (!isset($_SESSION['admin_role']) || $_SESSION['admin_role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$admin_id = $_SESSION['admin_id'];
$admin_nama = $_SESSION['admin_nama'];
$admin_role = $_SESSION['admin_role'];

$pesan = '';
$jenis_pesan = 'success';

// Tambah pengguna
if (isset($_POST['tambah'])) {
    $nama = trim($_POST['nama']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $role = $_POST['role'];

    if ($nama === '' || $email === '' || $password === '') {
        $pesan = "Semua data wajib diisi!";
        $jenis_pesan = 'danger';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $pesan = "Format email tidak valid!";
        $jenis_pesan = 'danger';
    } elseif (!in_array($role, ['admin', 'petugas', 'pelapor'], true)) {
        $pesan = "Role tidak valid!";
        $jenis_pesan = 'danger';
    } else {
        $cek = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ?");
        mysqli_stmt_bind_param($cek, "s", $email);
        mysqli_stmt_execute($cek);
        $hasil_cek = mysqli_stmt_get_result($cek);

        if (mysqli_num_rows($hasil_cek) > 0) {
            $pesan = "Email sudah digunakan!";
            $jenis_pesan = 'danger';
        } else {
            $password_hash = password_hash($password, PASSWORD_DEFAULT);

            $stmt = mysqli_prepare(
                $conn,
                "INSERT INTO users (nama, email, password, role) VALUES (?, ?, ?, ?)"
            );
            mysqli_stmt_bind_param($stmt, "ssss", $nama, $email, $password_hash, $role);

            if (mysqli_stmt_execute($stmt)) {
                header("Location: pengguna.php?status=tambah");
                exit;
            } else {
                $pesan = "Gagal menambahkan pengguna!";
                $jenis_pesan = 'danger';
            }
        }
    }
}

// Edit pengguna
if (isset($_POST['edit'])) {
    $id = (int) $_POST['id'];
    $nama = trim($_POST['nama']);
    $email = trim($_POST['email']);
    $role = $_POST['role'];
    $password = $_POST['password'];

    if ($id === $admin_id && $role !== 'admin') {
        $pesan = "Role akun Admin yang sedang digunakan tidak dapat diubah!";
        $jenis_pesan = 'danger';
    } elseif (!in_array($role, ['admin', 'petugas', 'pelapor'], true)) {
        $pesan = "Role tidak valid!";
        $jenis_pesan = 'danger';
    } else {
        $cek = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ? AND id != ?");
        mysqli_stmt_bind_param($cek, "si", $email, $id);
        mysqli_stmt_execute($cek);

        if (mysqli_num_rows(mysqli_stmt_get_result($cek)) > 0) {
            $pesan = "Email sudah digunakan pengguna lain!";
            $jenis_pesan = 'danger';
        } else {
            if ($password !== '') {
                $password_hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = mysqli_prepare(
                    $conn,
                    "UPDATE users SET nama = ?, email = ?, password = ?, role = ? WHERE id = ?"
                );
                mysqli_stmt_bind_param($stmt, "ssssi", $nama, $email, $password_hash, $role, $id);
            } else {
                $stmt = mysqli_prepare(
                    $conn,
                    "UPDATE users SET nama = ?, email = ?, role = ? WHERE id = ?"
                );
                mysqli_stmt_bind_param($stmt, "sssi", $nama, $email, $role, $id);
            }

            if (mysqli_stmt_execute($stmt)) {
                header("Location: pengguna.php?status=edit");
                exit;
            } else {
                $pesan = "Gagal memperbarui pengguna!";
                $jenis_pesan = 'danger';
            }
        }
    }
}


// =====================================
// HAPUS PENGGUNA
// =====================================

if (isset($_GET['hapus'])) {

    $id = (int) $_GET['hapus'];

    if ($id <= 0) {
        $pesan = "ID pengguna tidak valid!";
        $jenis_pesan = 'danger';

    } elseif ($id === (int) $admin_id) {
        $pesan = "Akun yang sedang digunakan tidak dapat dihapus!";
        $jenis_pesan = 'danger';

    } else {

        // Periksa apakah pengguna memiliki riwayat
        $cek = mysqli_prepare(
            $conn,
            "SELECT
                EXISTS(
                    SELECT 1 FROM pengaduan
                    WHERE user_id = ?
                ) AS punya_pengaduan,

                EXISTS(
                    SELECT 1 FROM tanggapan
                    WHERE user_id = ?
                ) AS punya_tanggapan"
        );

        mysqli_stmt_bind_param($cek, "ii", $id, $id);

        if (mysqli_stmt_execute($cek)) {

            mysqli_stmt_bind_result(
                $cek,
                $punya_pengaduan,
                $punya_tanggapan
            );

            mysqli_stmt_fetch($cek);
            mysqli_stmt_close($cek);

            if ($punya_pengaduan || $punya_tanggapan) {

                $pesan = "Pengguna tidak dapat dihapus karena masih memiliki riwayat pengaduan atau tanggapan!";
                $jenis_pesan = 'danger';

            } else {

                // Hapus akun pengguna
                $hapus = mysqli_prepare(
                    $conn,
                    "DELETE FROM users WHERE id = ?"
                );

                mysqli_stmt_bind_param($hapus, "i", $id);

                if (
                    mysqli_stmt_execute($hapus) &&
                    mysqli_stmt_affected_rows($hapus) > 0
                ) {
                    mysqli_stmt_close($hapus);

                    header("Location: pengguna.php?status=hapus");
                    exit;

                } else {
                    mysqli_stmt_close($hapus);

                    $pesan = "Gagal menghapus pengguna!";
                    $jenis_pesan = 'danger';
                }
            }

        } else {
            mysqli_stmt_close($cek);

            $pesan = "Gagal memeriksa data pengguna!";
            $jenis_pesan = 'danger';
        }
    }
}

// Notifikasi
if (isset($_GET['status'])) {
    if ($_GET['status'] === 'tambah') $pesan = "Pengguna berhasil ditambahkan!";
    if ($_GET['status'] === 'edit') $pesan = "Data pengguna berhasil diperbarui!";
    if ($_GET['status'] === 'hapus') $pesan = "Pengguna berhasil dihapus!";
}

// Statistik pengguna
$total_pengguna = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM users"))['total'];
$total_admin = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM users WHERE role='admin'"))['total'];
$total_petugas = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM users WHERE role='petugas'"))['total'];
$total_pelapor = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM users WHERE role='pelapor'"))['total'];

// Pencarian dan filter
$cari = trim($_GET['cari'] ?? '');
$filter_role = $_GET['role'] ?? '';

$sql = "SELECT * FROM users WHERE 1=1";
$params = [];
$types = "";

if ($cari !== '') {
    $sql .= " AND (nama LIKE ? OR email LIKE ?)";
    $keyword = "%$cari%";
    $params[] = $keyword;
    $params[] = $keyword;
    $types .= "ss";
}

if (in_array($filter_role, ['admin', 'petugas', 'pelapor'], true)) {
    $sql .= " AND role = ?";
    $params[] = $filter_role;
    $types .= "s";
}

$sql .= " ORDER BY created_at DESC";

$stmt = mysqli_prepare($conn, $sql);

if (!empty($params)) {
    $bind_params = [$stmt, $types];
    foreach ($params as $key => $value) {
        $bind_params[] = &$params[$key];
    }
    call_user_func_array('mysqli_stmt_bind_param', $bind_params);
}

mysqli_stmt_execute($stmt);
$pengguna = mysqli_stmt_get_result($stmt);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Pengguna - Pengaduan Online</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>

<div class="d-flex">
    <aside class="sidebar p-3">
        <h4 class="text-white mb-4">Pengaduan Online</h4>

        <div class="text-white mb-4">
            <small>Login sebagai</small>
            <div class="fw-bold"><?= htmlspecialchars($admin_nama) ?></div>
            <small><?= htmlspecialchars($admin_role) ?></small>
        </div>

        <nav class="nav flex-column gap-2">
            <a class="nav-link text-white" href="dashboard.php">Dashboard</a>
            <a class="nav-link text-white" href="pengaduan.php">Data Pengaduan</a>
            <a class="nav-link text-white" href="laporan.php">Laporan</a>
            <a class="nav-link active text-white" href="pengguna.php">Manajemen Pengguna</a>
            <a class="nav-link text-white" href="logout.php">Logout</a>
        </nav>
    </aside>

    <main class="flex-grow-1 p-4">
        <h3 class="fw-bold mb-1">Manajemen Pengguna</h3>
        <p class="text-muted mb-4">Kelola akun Admin, Petugas, dan Pelapor.</p>

        <?php if ($pesan !== ''): ?>
            <div class="alert alert-<?= $jenis_pesan ?> alert-dismissible fade show">
                <?= htmlspecialchars($pesan) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <div class="card p-3 shadow-sm">
                    <small>Total Pengguna</small>
                    <h3><?= $total_pengguna ?></h3>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card p-3 shadow-sm">
                    <small>Total Admin</small>
                    <h3><?= $total_admin ?></h3>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card p-3 shadow-sm">
                    <small>Total Petugas</small>
                    <h3><?= $total_petugas ?></h3>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card p-3 shadow-sm">
                    <small>Total Pelapor</small>
                    <h3><?= $total_pelapor ?></h3>
                </div>
            </div>
        </div>

        <div class="card shadow-sm p-3 mb-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="mb-0">Daftar Pengguna</h5>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambah">
                    + Tambah Pengguna
                </button>
            </div>

            <form method="GET" class="row g-2 mb-3">
                <div class="col-md-5">
                    <input type="text" name="cari" class="form-control"
                           placeholder="Cari nama atau email..."
                           value="<?= htmlspecialchars($cari) ?>">
                </div>
                <div class="col-md-3">
                    <select name="role" class="form-select">
                        <option value="">Semua Role</option>
                        <option value="admin" <?= $filter_role === 'admin' ? 'selected' : '' ?>>Admin</option>
                        <option value="petugas" <?= $filter_role === 'petugas' ? 'selected' : '' ?>>Petugas</option>
                        <option value="pelapor" <?= $filter_role === 'pelapor' ? 'selected' : '' ?>>Pelapor</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <button class="btn btn-dark">Cari</button>
                    <a href="pengguna.php" class="btn btn-secondary">Reset</a>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>No</th>
                            <th>Nama</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Tanggal Daftar</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (mysqli_num_rows($pengguna) > 0): ?>
                        <?php $no = 1; while ($user = mysqli_fetch_assoc($pengguna)): ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td><?= htmlspecialchars($user['nama']) ?></td>
                                <td><?= htmlspecialchars($user['email']) ?></td>
                                <td>
                                    <?php
                                    $warna = [
                                        'admin' => 'danger',
                                        'petugas' => 'warning',
                                        'pelapor' => 'primary'
                                    ][$user['role']];
                                    ?>
                                    <span class="badge bg-<?= $warna ?>">
                                        <?= htmlspecialchars(ucfirst($user['role'])) ?>
                                    </span>
                                </td>
                                <td><?= date('d-m-Y', strtotime($user['created_at'])) ?></td>
                                <td>
                                    <button class="btn btn-sm btn-warning"
                                        data-bs-toggle="modal"
                                        data-bs-target="#edit<?= $user['id'] ?>">
                                        Edit
                                    </button>

                                    <?php if ((int)$user['id'] !== (int)$admin_id): ?>
                                        <a href="pengguna.php?hapus=<?= $user['id'] ?>"
                                           class="btn btn-sm btn-danger"
                                           onclick="return confirm('Yakin ingin menghapus pengguna ini?')">
                                            Hapus
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>

                            <!-- Modal Edit -->
                            <div class="modal fade" id="edit<?= $user['id'] ?>" tabindex="-1">
                                <div class="modal-dialog">
                                    <div class="modal-content">
                                        <form method="POST">
                                            <div class="modal-header">
                                                <h5 class="modal-title">Edit Pengguna</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body">
                                                <input type="hidden" name="id" value="<?= $user['id'] ?>">

                                                <div class="mb-3">
                                                    <label class="form-label">Nama</label>
                                                    <input type="text" name="nama" class="form-control"
                                                           value="<?= htmlspecialchars($user['nama']) ?>" required>
                                                </div>

                                                <div class="mb-3">
                                                    <label class="form-label">Email</label>
                                                    <input type="email" name="email" class="form-control"
                                                           value="<?= htmlspecialchars($user['email']) ?>" required>
                                                </div>

                                                <div class="mb-3">
                                                    <label class="form-label">Password Baru</label>
                                                    <input type="password" name="password" class="form-control"
                                                           placeholder="Kosongkan jika tidak diubah">
                                                </div>

                                                <div class="mb-3">
                                                    <label class="form-label">Role</label>
                                                    <select name="role" class="form-select">
                                                        <option value="admin" <?= $user['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                                                        <option value="petugas" <?= $user['role'] === 'petugas' ? 'selected' : '' ?>>Petugas</option>
                                                        <option value="pelapor" <?= $user['role'] === 'pelapor' ? 'selected' : '' ?>>Pelapor</option>
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                                <button type="submit" name="edit" class="btn btn-primary">Simpan Perubahan</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted">Data pengguna tidak ditemukan.</td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>

<!-- Modal Tambah -->
<div class="modal fade" id="modalTambah" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">Tambah Pengguna</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nama</label>
                        <input type="text" name="nama" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password</label>
                        <input type="password" name="password" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Role</label>
                        <select name="role" class="form-select" required>
                            <option value="pelapor">Pelapor</option>
                            <option value="petugas">Petugas</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="tambah" class="btn btn-primary">Tambah Pengguna</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="../assets/script.js"></script>
</body>
</html>
