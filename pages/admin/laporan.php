<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'admin') {
    header("Location: ../../login.php");
    exit();
}

require_once '../../includes/db.php';

// Get filter parameters
$jenjang_filter = $_GET['jenjang'] ?? '';
$desa_filter = $_GET['desa'] ?? '';
$status_filter = $_GET['status'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';

// Build query for reports
$query = "SELECT a.*, u.name as user_name FROM anggota a JOIN users u ON a.user_id = u.id WHERE 1=1";
$params = [];
$types = '';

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

if ($date_from && $date_to) {
    $query .= " AND DATE(a.created_at) BETWEEN ? AND ?";
    $params[] = $date_from;
    $params[] = $date_to;
    $types .= 'ss';
}

$query .= " ORDER BY a.created_at DESC";

$stmt = $conn->prepare($query);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

// Get summary statistics
$total_query = "SELECT COUNT(*) as total FROM anggota WHERE 1=1";
$total_params = [];
$total_types = '';

if ($jenjang_filter) {
    $total_query .= " AND jenjang = ?";
    $total_params[] = $jenjang_filter;
    $total_types .= 's';
}

if ($desa_filter) {
    $total_query .= " AND desa = ?";
    $total_params[] = $desa_filter;
    $total_types .= 's';
}

if ($status_filter) {
    $total_query .= " AND status_verifikasi = ?";
    $total_params[] = $status_filter;
    $total_types .= 's';
}

if ($date_from && $date_to) {
    $total_query .= " AND DATE(created_at) BETWEEN ? AND ?";
    $total_params[] = $date_from;
    $total_params[] = $date_to;
    $total_types .= 'ss';
}

$total_stmt = $conn->prepare($total_query);
if ($total_params) {
    $total_stmt->bind_param($total_types, ...$total_params);
}
$total_stmt->execute();
$total_count = $total_stmt->get_result()->fetch_assoc()['total'];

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
    <title>Laporan - Pagar Nusa Temayang</title>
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

        .summary-card {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--accent-color) 100%);
            color: white;
            border-radius: 15px;
            padding: 25px;
            text-align: center;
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
            padding: 10px 20px;
            color: white;
            font-weight: 500;
            font-size: 14px;
            transition: all 0.3s ease;
        }

        .btn-custom:hover {
            transform: translateY(-1px);
            box-shadow: 0 3px 10px rgba(26, 77, 58, 0.3);
        }

        .btn-export {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            border: none;
            border-radius: 8px;
            padding: 10px 20px;
            color: white;
            font-weight: 500;
            font-size: 14px;
            transition: all 0.3s ease;
        }

        .btn-export:hover {
            transform: translateY(-1px);
            box-shadow: 0 3px 10px rgba(40, 167, 69, 0.3);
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

        @media print {
            .sidebar, .topbar, .filter-card, .no-print {
                display: none !important;
            }
            .main-content {
                margin-left: 0 !important;
            }
            .table-card {
                box-shadow: none;
                border: 1px solid #dee2e6;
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
            <a class="nav-link" href="anggota.php">
                <i class="fas fa-users"></i> Data Anggota
            </a>
            <a class="nav-link active" href="laporan.php">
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
                    <h4 class="mb-0">Laporan Data Anggota</h4>
                    <small class="text-muted">Laporan lengkap Pagar Nusa Kecamatan Temayang</small>
                </div>
                <div>
                    <span class="badge bg-success">Online</span>
                </div>
            </div>
        </div>

        <!-- Summary Card -->
        <div class="summary-card">
            <h5 class="mb-3">Ringkasan Laporan</h5>
            <div class="row text-center">
                <div class="col-md-4">
                    <div class="display-4 fw-bold"><?php echo $total_count; ?></div>
                    <div>Total Anggota</div>
                </div>
                <div class="col-md-4">
                    <div class="display-4 fw-bold">
                        <?php
                        $verified_count = 0;
                        $result->data_seek(0);
                        while ($row = $result->fetch_assoc()) {
                            if ($row['status_verifikasi'] == 'verified') $verified_count++;
                        }
                        $result->data_seek(0);
                        echo $verified_count;
                        ?>
                    </div>
                    <div>Terverifikasi</div>
                </div>
                <div class="col-md-4">
                    <div class="display-4 fw-bold">
                        <?php
                        $pending_count = 0;
                        $result->data_seek(0);
                        while ($row = $result->fetch_assoc()) {
                            if ($row['status_verifikasi'] == 'pending') $pending_count++;
                        }
                        $result->data_seek(0);
                        echo $pending_count;
                        ?>
                    </div>
                    <div>Menunggu Verifikasi</div>
                </div>
            </div>
        </div>

        <!-- Filters -->
        <div class="filter-card">
            <h5 class="mb-4"><i class="fas fa-filter me-2"></i>Filter Laporan</h5>
            <form method="GET" class="row g-3">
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
                <div class="col-md-2">
                    <input type="date" class="form-control" name="date_from" value="<?php echo $date_from; ?>">
                </div>
                <div class="col-md-2">
                    <input type="date" class="form-control" name="date_to" value="<?php echo $date_to; ?>">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-custom w-100">
                        <i class="fas fa-search me-1"></i>Filter
                    </button>
                </div>
            </form>

            <div class="mt-3 d-flex gap-2">
                <a href="laporan.php" class="btn btn-secondary">
                    <i class="fas fa-times me-1"></i>Reset
                </a>
                <button onclick="window.print()" class="btn btn-export">
                    <i class="fas fa-print me-1"></i>Cetak
                </button>
                <a href="?<?php echo http_build_query(array_merge($_GET, ['export' => 'excel'])); ?>" class="btn btn-export">
                    <i class="fas fa-file-excel me-1"></i>Export Excel
                </a>
                <a href="?<?php echo http_build_query(array_merge($_GET, ['export' => 'pdf'])); ?>" class="btn btn-export">
                    <i class="fas fa-file-pdf me-1"></i>Export PDF
                </a>
            </div>
        </div>

        <!-- Data Table -->
        <div class="table-card">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h5 class="mb-0"><i class="fas fa-table me-2"></i>Data Laporan (<?php echo $result->num_rows; ?>)</h5>
            </div>

            <div class="table-responsive">
                <table class="table" id="reportTable">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama</th>
                            <th>NIK</th>
                            <th>Jenjang</th>
                            <th>Desa</th>
                            <th>Ranting</th>
                            <th>Status</th>
                            <th>Tanggal Daftar</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $no = 1;
                        while ($row = $result->fetch_assoc()):
                        ?>
                            <tr>
                                <td><?php echo $no++; ?></td>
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
                                <td><?php echo date('d/m/Y', strtotime($row['created_at'])); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($result->num_rows == 0): ?>
                <div class="text-center py-5">
                    <i class="fas fa-chart-bar fa-3x text-muted mb-3"></i>
                    <h5 class="text-muted">Tidak ada data laporan ditemukan</h5>
                    <p class="text-muted">Coba ubah filter pencarian atau tambahkan data baru.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
