<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'user') {
    header("Location: ../../login.php");
    exit();
}

require_once '../../includes/db.php';

$user_id = $_SESSION['user_id'];

// Get user data
$user_query = "SELECT * FROM users WHERE id = ?";
$stmt = $conn->prepare($user_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

// Get anggota data
$anggota_query = "SELECT * FROM anggota WHERE user_id = ?";
$stmt = $conn->prepare($anggota_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$anggota_result = $stmt->get_result();
$anggota = $anggota_result->num_rows > 0 ? $anggota_result->fetch_assoc() : null;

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
    <title>Data Saya - Pagar Nusa Temayang</title>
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

        .data-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
            margin-bottom: 30px;
        }

        .profile-photo {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
            border: 5px solid var(--primary-color);
            box-shadow: 0 5px 15px rgba(26, 77, 58, 0.3);
        }

        .info-row {
            margin-bottom: 15px;
            padding: 15px 0;
            border-bottom: 1px solid #f1f3f4;
        }

        .info-label {
            font-weight: 600;
            color: var(--dark-text);
            min-width: 150px;
        }

        .info-value {
            color: #495057;
        }

        .status-card {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--accent-color) 100%);
            color: white;
            border-radius: 15px;
            padding: 25px;
            text-align: center;
            margin-bottom: 30px;
        }

        .status-badge {
            display: inline-block;
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: 500;
            font-size: 14px;
            margin-top: 10px;
        }

        .status-pending {
            background-color: rgba(255, 255, 255, 0.2);
            color: white;
        }

        .status-verified {
            background-color: rgba(255, 255, 255, 0.3);
            color: white;
        }

        .status-rejected {
            background-color: rgba(255, 193, 193, 0.3);
            color: white;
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

        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                position: relative;
                min-height: auto;
            }
            .main-content {
                margin-left: 0;
            }
            .info-row {
                flex-direction: column;
                text-align: center;
            }
            .info-label {
                min-width: auto;
                margin-bottom: 5px;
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
            <a class="nav-link" href="form.php">
                <i class="fas fa-edit"></i> Form Pendataan
            </a>
            <a class="nav-link active" href="data.php">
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
                    <h4 class="mb-0">Data Saya</h4>
                    <small class="text-muted">Informasi lengkap keanggotaan Anda</small>
                </div>
                <div>
                    <span class="badge bg-success">Online</span>
                </div>
            </div>
        </div>

        <?php if (!$anggota): ?>
            <div class="data-card">
                <div class="text-center py-5">
                    <i class="fas fa-user-times fa-4x text-muted mb-4"></i>
                    <h4 class="text-muted mb-3">Data Belum Lengkap</h4>
                    <p class="text-muted mb-4">Anda belum mengisi form pendaftaran anggota. Silakan lengkapi data Anda terlebih dahulu.</p>
                    <a href="form.php" class="btn btn-custom">
                        <i class="fas fa-plus me-2"></i>Isi Form Pendataan
                    </a>
                </div>
            </div>
        <?php else: ?>
            <!-- Status Card -->
            <div class="status-card">
                <h5 class="mb-3">Status Verifikasi</h5>
                <div class="d-flex justify-content-center align-items-center">
                    <div>
                        <?php
                        $status_class = '';
                        $status_text = '';
                        $status_icon = '';
                        switch ($anggota['status_verifikasi']) {
                            case 'pending':
                                $status_class = 'status-pending';
                                $status_text = 'Menunggu Verifikasi';
                                $status_icon = 'fas fa-clock';
                                break;
                            case 'verified':
                                $status_class = 'status-verified';
                                $status_text = 'Terverifikasi';
                                $status_icon = 'fas fa-check-circle';
                                break;
                            case 'rejected':
                                $status_class = 'status-rejected';
                                $status_text = 'Ditolak';
                                $status_icon = 'fas fa-times-circle';
                                break;
                        }
                        ?>
                        <i class="<?php echo $status_icon; ?> fa-2x mb-2"></i>
                        <div class="status-badge <?php echo $status_class; ?>">
                            <?php echo $status_text; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Profile Photo and Basic Info -->
            <div class="data-card">
                <div class="row">
                    <div class="col-md-4 text-center mb-4">
                        <?php if ($anggota['foto']): ?>
                            <img src="../../uploads/<?php echo htmlspecialchars($anggota['foto']); ?>" alt="Foto Profil" class="profile-photo">
                        <?php else: ?>
                            <div class="profile-photo bg-light d-flex align-items-center justify-content-center">
                                <i class="fas fa-user fa-3x text-muted"></i>
                            </div>
                        <?php endif; ?>
                        <h5 class="mt-3"><?php echo htmlspecialchars($anggota['nama']); ?></h5>
                        <p class="text-muted"><?php echo htmlspecialchars($anggota['jenjang']); ?> - <?php echo htmlspecialchars($anggota['sabuk']); ?></p>
                    </div>
                    <div class="col-md-8">
                        <h5 class="mb-4"><i class="fas fa-id-card me-2"></i>Informasi Pribadi</h5>
                        <div class="info-row d-flex">
                            <div class="info-label">Nama Lengkap</div>
                            <div class="info-value">: <?php echo htmlspecialchars($anggota['nama']); ?></div>
                        </div>
                        <div class="info-row d-flex">
                            <div class="info-label">NIK</div>
                            <div class="info-value">: <?php echo htmlspecialchars($anggota['nik']); ?></div>
                        </div>
                        <div class="info-row d-flex">
                            <div class="info-row d-flex">
                            <div class="info-label">Tempat, Tanggal Lahir</div>
                            <div class="info-value">: <?php echo htmlspecialchars($anggota['tempat_lahir']); ?>, <?php echo date('d F Y', strtotime($anggota['tanggal_lahir'])); ?></div>
                        </div>
                        <div class="info-row d-flex">
                            <div class="info-label">Alamat</div>
                            <div class="info-value">: <?php echo htmlspecialchars($anggota['alamat']); ?></div>
                        </div>
                        <div class="info-row d-flex">
                            <div class="info-label">Desa</div>
                            <div class="info-value">: <?php echo htmlspecialchars($anggota['desa']); ?></div>
                        </div>
                        <div class="info-row d-flex">
                            <div class="info-label">No. HP/WhatsApp</div>
                            <div class="info-value">: <?php echo htmlspecialchars($anggota['no_hp']); ?></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Membership Info -->
            <div class="data-card">
                <h5 class="mb-4"><i class="fas fa-graduation-cap me-2"></i>Informasi Keanggotaan</h5>
                <div class="row">
                    <div class="col-md-6">
                        <div class="info-row d-flex">
                            <div class="info-label">Jenjang</div>
                            <div class="info-value">: <?php echo htmlspecialchars($anggota['jenjang']); ?></div>
                        </div>
                        <div class="info-row d-flex">
                            <div class="info-label">Tingkatan Sabuk</div>
                            <div class="info-value">: <?php echo htmlspecialchars($anggota['sabuk']); ?></div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="info-row d-flex">
                            <div class="info-label">Ranting / Rayon</div>
                            <div class="info-value">: <?php echo htmlspecialchars($anggota['ranting']); ?></div>
                        </div>
                        <div class="info-row d-flex">
                            <div class="info-label">Tanggal Pendaftaran</div>
                            <div class="info-value">: <?php echo date('d F Y H:i', strtotime($anggota['created_at'])); ?></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="data-card">
                <h5 class="mb-4"><i class="fas fa-cogs me-2"></i>Aksi</h5>
                <div class="row">
                    <div class="col-md-6">
                        <a href="form.php" class="btn btn-custom w-100 mb-2">
                            <i class="fas fa-edit me-2"></i>Edit Data
                        </a>
                    </div>
                    <div class="col-md-6">
                        <button class="btn btn-outline-primary w-100 mb-2" onclick="window.print()">
                            <i class="fas fa-print me-2"></i>Cetak Data
                        </button>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
