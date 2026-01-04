<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'user') {
    header("Location: ../../login.php");
    exit();
}

require_once '../../includes/db.php';

// Get user data
$user_id = $_SESSION['user_id'];
$user_query = "SELECT * FROM users WHERE id = ?";
$stmt = $conn->prepare($user_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

// Check if user has anggota data
$anggota_query = "SELECT * FROM anggota WHERE user_id = ?";
$stmt = $conn->prepare($anggota_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$anggota_result = $stmt->get_result();
$has_anggota = $anggota_result->num_rows > 0;
$anggota = $has_anggota ? $anggota_result->fetch_assoc() : null;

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
    <title>Dashboard User - Pagar Nusa Temayang</title>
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

        .welcome-card {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--accent-color) 100%);
            color: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 5px 20px rgba(26, 77, 58, 0.3);
        }

        .status-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
            border: none;
            margin-bottom: 30px;
        }

        .btn-custom {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--accent-color) 100%);
            border: none;
            border-radius: 10px;
            padding: 12px 25px;
            color: white;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .btn-custom:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(26, 77, 58, 0.3);
        }

        .status-badge {
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: 500;
            font-size: 14px;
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

        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                position: relative;
                min-height: auto;
            }
            .main-content {
                margin-left: 0;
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
            <a class="nav-link active" href="dashboard.php">
                <i class="fas fa-tachometer-alt"></i> Dashboard
            </a>
            <a class="nav-link" href="form.php">
                <i class="fas fa-edit"></i> Form Pendataan
            </a>
            <a class="nav-link" href="data.php">
                <i class="fas fa-user"></i> Data Saya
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
                    <h4 class="mb-0">Dashboard User</h4>
                    <small class="text-muted">Selamat datang, <?php echo htmlspecialchars($_SESSION['user_name']); ?></small>
                </div>
                <div>
                    <span class="badge bg-success">Online</span>
                </div>
            </div>
        </div>

        <!-- Welcome Card -->
        <div class="welcome-card">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h3 class="mb-2">Selamat Datang di Sistem Pagar Nusa</h3>
                    <p class="mb-0 opacity-75">Kelola data keanggotaan Anda dengan mudah dan aman</p>
                </div>
                <div class="col-md-4 text-end">
                    <i class="fas fa-users fa-3x opacity-50"></i>
                </div>
            </div>
        </div>

        <!-- Status Card -->
        <div class="status-card">
            <h5 class="mb-4"><i class="fas fa-info-circle me-2"></i>Status Pendaftaran</h5>
            <?php if (!$has_anggota): ?>
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    Anda belum mengisi form pendaftaran anggota. Silakan lengkapi data Anda.
                </div>
                <a href="form.php" class="btn btn-custom">
                    <i class="fas fa-plus me-2"></i>Isi Form Pendataan
                </a>
            <?php else: ?>
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <strong>Nama:</strong> <?php echo htmlspecialchars($anggota['nama']); ?>
                        </div>
                        <div class="mb-3">
                            <strong>NIK:</strong> <?php echo htmlspecialchars($anggota['nik']); ?>
                        </div>
                        <div class="mb-3">
                            <strong>Jenjang:</strong> <?php echo htmlspecialchars($anggota['jenjang']); ?>
                        </div>
                        <div class="mb-3">
                            <strong>Sabuk:</strong> <?php echo htmlspecialchars($anggota['sabuk']); ?>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <strong>Desa:</strong> <?php echo htmlspecialchars($anggota['desa']); ?>
                        </div>
                        <div class="mb-3">
                            <strong>Ranting:</strong> <?php echo htmlspecialchars($anggota['ranting']); ?>
                        </div>
                        <div class="mb-3">
                            <strong>No. HP:</strong> <?php echo htmlspecialchars($anggota['no_hp']); ?>
                        </div>
                        <div class="mb-3">
                            <strong>Status:</strong>
                            <?php
                            $status_class = '';
                            $status_text = '';
                            switch ($anggota['status_verifikasi']) {
                                case 'pending':
                                    $status_class = 'status-pending';
                                    $status_text = 'Menunggu Verifikasi';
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
                        </div>
                    </div>
                </div>
                <div class="mt-4">
                    <a href="data.php" class="btn btn-custom me-2">
                        <i class="fas fa-eye me-2"></i>Lihat Detail
                    </a>
                    <a href="form.php" class="btn btn-outline-primary">
                        <i class="fas fa-edit me-2"></i>Edit Data
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
