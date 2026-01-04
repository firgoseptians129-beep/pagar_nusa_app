<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'admin') {
    header("Location: ../../login.php");
    exit();
}

require_once '../../includes/db.php';

// Handle status update
if (isset($_POST['update_status'])) {
    $anggota_id = $_POST['anggota_id'];
    $status = $_POST['status'];

    $update_query = "UPDATE anggota SET status_verifikasi = ? WHERE id = ?";
    $stmt = $conn->prepare($update_query);
    $stmt->bind_param("si", $status, $anggota_id);
    $stmt->execute();
    header("Location: anggota.php");
    exit();
}

// Handle delete
if (isset($_POST['delete'])) {
    $anggota_id = $_POST['anggota_id'];

    // Get photo filename before deleting
    $photo_query = "SELECT foto FROM anggota WHERE id = ?";
    $stmt = $conn->prepare($photo_query);
    $stmt->bind_param("i", $anggota_id);
    $stmt->execute();
    $photo_result = $stmt->get_result();
    $photo = $photo_result->fetch_assoc()['foto'];

    // Delete record
    $delete_query = "DELETE FROM anggota WHERE id = ?";
    $stmt = $conn->prepare($delete_query);
    $stmt->bind_param("i", $anggota_id);
    $stmt->execute();

    // Delete photo file if exists
    if ($photo && file_exists("../../uploads/$photo")) {
        unlink("../../uploads/$photo");
    }

    header("Location: anggota.php");
    exit();
}

// Get filter parameters
$search = $_GET['search'] ?? '';
$jenjang_filter = $_GET['jenjang'] ?? '';
$desa_filter = $_GET['desa'] ?? '';
$status_filter = $_GET['status'] ?? '';

// Build query
$query = "SELECT a.*, u.name as user_name FROM anggota a JOIN users u ON a.user_id = u.id WHERE 1=1";
$params = [];
$types = '';

if ($search) {
    $query .= " AND (a.nama LIKE ? OR a.nik LIKE ? OR a.desa LIKE ? OR a.ranting LIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, [$search_param, $search_param, $search_param, $search_param]);
    $types .= 'ssss';
}

if ($jenjang_filter) {
    $query .= " AND a.jenjang = ?";
    $params[] = $jenjang_filter;
    $types .= 's';
}

if ($desa_filter) {
    $query .= " AND a.desa = ?";
    $params[] = $desa_filter;
    $types .= 's';
}

if ($status_filter) {
    $query .= " AND a.status_verifikasi = ?";
    $params[] = $status_filter;
    $types .= 's';
}

$query .= " ORDER BY a.created_at DESC";

$stmt = $conn->prepare($query);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

// Get filter options
$jenjang_options = $conn->query("SELECT DISTINCT jenjang FROM anggota ORDER BY jenjang");
$desa_options = $conn->query("SELECT DISTINCT desa FROM anggota ORDER BY desa");

// Get logo
$logo_query = "SELECT logo FROM settings LIMIT 1";
$logo_result = $conn->query($logo_query);
$logo = $logo_result->fetch_assoc()['logo'] ?? 'default-logo.png';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Anggota - Pagar Nusa Temayang</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #1a4d3a;
            --secondary-color: #2d5a47;
            --accent-color: #3d7c5f;
            --light-bg: #f8f9fa;
            --dark-text: #212529;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--light-bg);
        }

        .sidebar {
            background: linear-gradient(180deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            min-height: 100vh;
            color: white;
            position: fixed;
            width: 250px;
            z-index: 1000;
        }

        .sidebar .logo {
            padding: 20px;
            text-align: center;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .sidebar .logo img {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid white;
        }

        .sidebar .nav-link {
            color: rgba(255, 255, 255, 0.8);
            padding: 12px 20px;
            transition: all 0.3s ease;
        }

        .sidebar .nav-link:hover,
        .sidebar .nav-link.active {
            color: white;
            background-color: rgba(255, 255, 255, 0.1);
        }

        .sidebar .nav-link i {
            margin-right: 10px;
            width: 20px;
        }

        .main-content {
            margin-left: 250px;
            padding: 20px;
        }

        .topbar {
            background: white;
            padding: 15px 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            margin-bottom: 30px;
        }

        .filter-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
            margin-bottom: 30px;
        }

        .table-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
            margin-bottom: 30px;
        }

        .table {
            margin-bottom: 0;
        }

        .table th {
            background-color: var(--primary-color);
            color: white;
            border: none;
            font-weight: 600;
            padding: 15px;
        }

        .table td {
            padding: 15px;
            vertical-align: middle;
            border-bottom: 1px solid #f1f3f4;
        }

        .table tbody tr:hover {
            background-color: #f8f9fa;
        }

        .status-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-weight: 500;
            font-size: 12px;
        }

        .status-pending {
            background-color: #fff3cd;
            color: #856404;
        }

        .status-verified {
            background-color: #d1edff;
            color: #0d6efd;
        }

        .status-rejected {
            background-color: #f8d7da;
            color: #721c24;
        }

        .btn-custom {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--accent-color) 100%);
            border: none;
            border-radius: 8px;
            padding: 8px 15px;
            color: white;
            font-weight: 500;
            font-size: 14px;
            transition: all 0.3s ease;
        }

        .btn-custom:hover {
            transform: translateY(-1px);
            box-shadow: 0 3px 10px rgba(26, 77, 58, 0.3);
        }

        .btn-sm-custom {
            padding: 5px 10px;
            font-size: 12px;
        }

        .photo-thumb {
            width: 50px;
            height: 50px;
            border-radius: 8px;
            object-fit: cover;
        }

        .form-control, .form-select {
            border-radius: 8px;
            border: 2px solid #e9ecef;
            padding: 8px 12px;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(26, 77, 58, 0.25);
        }

        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                position: relative;
                min-height: auto;
            }
            .main-content {
                margin-left: 0;
            }
            .table-responsive {
                font-size: 14px;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="logo">
            <img src="../../uploads/<?php echo htmlspecialchars($logo); ?>" alt="Logo">
            <h5 class="mt-2 mb-0">PAGAR NUSA</h5>
            <small>Temayang</small>
        </div>
        <nav class="nav flex-column py-3">
            <a class="nav-link" href="dashboard.php">
                <i class="fas fa-tachometer-alt"></i> Dashboard
            </a>
            <a class="nav-link active" href="anggota.php">
                <i class="fas fa-users"></i> Data Anggota
            </a>
            <a class="nav-link" href="laporan.php">
                <i class="fas fa-chart-bar"></i> Laporan
            </a>
            <a class="nav-link" href="users.php">
                <i class="fas fa-user-cog"></i> Kelola User
            </a>
            <a class="nav-link" href="settings.php">
                <i class="fas fa-cog"></i> Pengaturan
            </a>
            <a class="nav-link" href="../../logout.php">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </nav>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="topbar">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h4 class="mb-0">Data Anggota</h4>
                    <small class="text-muted">Kelola data anggota Pagar Nusa</small>
                </div>
                <div>
                    <span class="badge bg-success">Online</span>
                </div>
            </div>
        </div>

        <!-- Filters -->
        <div class="filter-card">
            <h5 class="mb-4"><i class="fas fa-filter me-2"></i>Filter Data</h5>
            <form method="GET" class="row g-3">
                <div class="col-md-3">
                    <input type="text" class="form-control" name="search" placeholder="Cari nama, NIK, desa, ranting..."
                           value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div class="col-md-2">
                    <select class="form-select" name="jenjang">
                        <option value="">Semua Jenjang</option>
                        <?php while ($row = $jenjang_options->fetch_assoc()): ?>
                            <option value="<?php echo $row['jenjang']; ?>" <?php echo $jenjang_filter == $row['jenjang'] ? 'selected' : ''; ?>>
                                <?php echo $row['jenjang']; ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <select class="form-select" name="desa">
                        <option value="">Semua Desa</option>
                        <?php while ($row = $desa_options->fetch_assoc()): ?>
                            <option value="<?php echo $row['desa']; ?>" <?php echo $desa_filter == $row['desa'] ? 'selected' : ''; ?>>
                                <?php echo $row['desa']; ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <select class="form-select" name="status">
                        <option value="">Semua Status</option>
                        <option value="pending" <?php echo $status_filter == 'pending' ? 'selected' : ''; ?>>Menunggu</option>
                        <option value="verified" <?php echo $status_filter == 'verified' ? 'selected' : ''; ?>>Terverifikasi</option>
                        <option value="rejected" <?php echo $status_filter == 'rejected' ? 'selected' : ''; ?>>Ditolak</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-custom me-2">
                        <i class="fas fa-search me-1"></i>Filter
                    </button>
                    <a href="anggota.php" class="btn btn-secondary">
                        <i class="fas fa-times me-1"></i>Reset
                    </a>
                </div>
            </form>
        </div>

        <!-- Data Table -->
        <div class="table-card">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h5 class="mb-0"><i class="fas fa-table me-2"></i>Data Anggota (<?php echo $result->num_rows; ?>)</h5>
            </div>

            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Foto</th>
                            <th>Nama</th>
                            <th>NIK</th>
                            <th>Jenjang</th>
                            <th>Desa</th>
                            <th>Ranting</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = $result->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <?php if ($row['foto']): ?>
                                        <img src="../../uploads/<?php echo htmlspecialchars($row['foto']); ?>" alt="Foto" class="photo-thumb">
                                    <?php else: ?>
                                        <div class="photo-thumb bg-light d-flex align-items-center justify-content-center">
                                            <i class="fas fa-user text-muted"></i>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($row['nama']); ?></td>
                                <td><?php echo htmlspecialchars($row['nik']); ?></td>
                                <td><?php echo htmlspecialchars($row['jenjang']); ?></td>
                                <td><?php echo htmlspecialchars($row['desa']); ?></td>
                                <td><?php echo htmlspecialchars($row['ranting']); ?></td>
                                <td>
                                    <?php
                                    $status_class = '';
                                    $status_text = '';
                                    switch ($row['status_verifikasi']) {
                                        case 'pending':
                                            $status_class = 'status-pending';
                                            $status_text = 'Menunggu';
                                            break;
                                        case 'verified':
                                            $status_class = 'status-verified';
                                            $status_text = 'Terverifikasi';
                                            break;
                                        case 'rejected':
                                            $status_class = 'status-rejected';
                                            $status_text = 'Ditolak';
                                            break;
                                    }
                                    ?>
                                    <span class="status-badge <?php echo $status_class; ?>">
                                        <?php echo $status_text; ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="btn-group">
                                        <button class="btn btn-sm btn-outline-primary btn-sm-custom" data-bs-toggle="modal" data-bs-target="#detailModal<?php echo $row['id']; ?>">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <div class="dropdown">
                                            <button class="btn btn-sm btn-outline-secondary btn-sm-custom dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                                <i class="fas fa-cog"></i>
                                            </button>
                                            <ul class="dropdown-menu">
                                                <li>
                                                    <form method="POST" class="d-inline">
                                                        <input type="hidden" name="anggota_id" value="<?php echo $row['id']; ?>">
                                                        <input type="hidden" name="status" value="verified">
                                                        <button type="submit" name="update_status" class="dropdown-item">
                                                            <i class="fas fa-check text-success me-2"></i>Verifikasi
                                                        </button>
                                                    </form>
                                                </li>
                                                <li>
                                                    <form method="POST" class="d-inline">
                                                        <input type="hidden" name="anggota_id" value="<?php echo $row['id']; ?>">
                                                        <input type="hidden" name="status" value="rejected">
                                                        <button type="submit" name="update_status" class="dropdown-item">
                                                            <i class="fas fa-times text-danger me-2"></i>Tolak
                                                        </button>
                                                    </form>
                                                </li>
                                                <li><hr class="dropdown-divider"></li>
                                                <li>
                                                    <button class="dropdown-item text-danger" data-bs-toggle="modal" data-bs-target="#deleteModal<?php echo $row['id']; ?>">
                                                        <i class="fas fa-trash me-2"></i>Hapus
                                                    </button>
                                                </li>
                                            </ul>
                                        </div>
                                    </div>
                                </td>
                            </tr>

                            <!-- Detail Modal -->
                            <div class="modal fade" id="detailModal<?php echo $row['id']; ?>" tabindex="-1">
                                <div class="modal-dialog modal-lg">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title">Detail Anggota - <?php echo htmlspecialchars($row['nama']); ?></h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            <div class="row">
                                                <div class="col-md-4 text-center">
                                                    <?php if ($row['foto']): ?>
                                                        <img src="../../uploads/<?php echo htmlspecialchars($row['foto']); ?>" alt="Foto" class="img-fluid rounded mb-3">
                                                    <?php else: ?>
                                                        <div class="bg-light rounded p-4 mb-3">
                                                            <i class="fas fa-user fa-3x text-muted"></i>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="col-md-8">
                                                    <div class="row">
                                                        <div class="col-sm-6"><strong>Nama:</strong> <?php echo htmlspecialchars($row['nama']); ?></div>
                                                        <div class="col-sm-6"><strong>NIK:</strong> <?php echo htmlspecialchars($row['nik']); ?></div>
                                                        <div class="col-sm-6"><strong>Tempat Lahir:</strong> <?php echo htmlspecialchars($row['tempat_lahir']); ?></div>
                                                        <div class="col-sm-6"><strong>Tanggal Lahir:</strong> <?php echo date('d/m/Y', strtotime($row['tanggal_lahir'])); ?></div>
                                                        <div class="col-12"><strong>Alamat:</strong> <?php echo htmlspecialchars($row['alamat']); ?></div>
                                                        <div class="col-sm-6"><strong>Desa:</strong> <?php echo htmlspecialchars($row['desa']); ?></div>
                                                        <div class="col-sm-6"><strong>Jenjang:</strong> <?php echo htmlspecialchars($row['jenjang']); ?></div>
                                                        <div class="col-sm-6"><strong>Sabuk:</strong> <?php echo htmlspecialchars($row['sabuk']); ?></div>
                                                        <div class="col-sm-6"><strong>Ranting:</strong> <?php echo htmlspecialchars($row['ranting']); ?></div>
                                                        <div class="col-sm-6"><strong>No. HP:</strong> <?php echo htmlspecialchars($row['no_hp']); ?></div>
                                                        <div class="col-sm-6"><strong>User:</strong> <?php echo htmlspecialchars($row['user_name']); ?></div>
                                                        <div class="col-12"><strong>Tanggal Daftar:</strong> <?php echo date('d/m/Y H:i', strtotime($row['created_at'])); ?></div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Delete Modal -->
                            <div class="modal fade" id="deleteModal<?php echo $row['id']; ?>" tabindex="-1">
                                <div class="modal-dialog">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title">Konfirmasi Hapus</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            <p>Apakah Anda yakin ingin menghapus data anggota <strong><?php echo htmlspecialchars($row['nama']); ?></strong>?</p>
                                            <p class="text-danger small">Data yang dihapus tidak dapat dikembalikan.</p>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                            <form method="POST" class="d-inline">
                                                <input type="hidden" name="anggota_id" value="<?php echo $row['id']; ?>">
                                                <button type="submit" name="delete" class="btn btn-danger">Hapus</button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($result->num_rows == 0): ?>
                <div class="text-center py-5">
                    <i class="fas fa-users fa-3x text-muted mb-3"></i>
                    <h5 class="text-muted">Tidak ada data anggota ditemukan</h5>
                    <p class="text-muted">Coba ubah filter pencarian atau tambahkan data baru.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
