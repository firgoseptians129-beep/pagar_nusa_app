<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'admin') {
    header("Location: ../../login.php");
    exit();
}

require_once '../../includes/db.php';

// Get statistics
$total_anggota = $conn->query("SELECT COUNT(*) as count FROM anggota")->fetch_assoc()['count'];
$total_users = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'user'")->fetch_assoc()['count'];
$verified_anggota = $conn->query("SELECT COUNT(*) as count FROM anggota WHERE status_verifikasi = 'verified'")->fetch_assoc()['count'];
$pending_anggota = $conn->query("SELECT COUNT(*) as count FROM anggota WHERE status_verifikasi = 'pending'")->fetch_assoc()['count'];

// Get jenjang distribution
$jenjang_query = "SELECT jenjang, COUNT(*) as count FROM anggota GROUP BY jenjang";
$jenjang_result = $conn->query($jenjang_query);

// Get desa distribution
$desa_query = "SELECT desa, COUNT(*) as count FROM anggota GROUP BY desa ORDER BY count DESC LIMIT 5";
$desa_result = $conn->query($desa_query);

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
    <title>Dashboard Admin - Pagar Nusa Temayang</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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

        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
            border: none;
            transition: transform 0.3s ease;
            margin-bottom: 20px;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: white;
            margin-bottom: 15px;
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--dark-text);
            margin-bottom: 5px;
        }

        .stat-label {
            color: #6c757d;
            font-weight: 500;
        }

        .chart-container {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
            margin-bottom: 20px;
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
            <a class="nav-link" href="anggota.php">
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
                    <h4 class="mb-0">Dashboard Admin</h4>
                    <small class="text-muted">Selamat datang, <?php echo htmlspecialchars($_SESSION['user_name']); ?></small>
                </div>
                <div>
                    <span class="badge bg-success">Online</span>
                </div>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="row">
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-icon" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-number"><?php echo $total_anggota; ?></div>
                    <div class="stat-label">Total Anggota</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-icon" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stat-number"><?php echo $verified_anggota; ?></div>
                    <div class="stat-label">Terverifikasi</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-icon" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-number"><?php echo $pending_anggota; ?></div>
                    <div class="stat-label">Menunggu Verifikasi</div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-icon" style="background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);">
                        <i class="fas fa-user-friends"></i>
                    </div>
                    <div class="stat-number"><?php echo $total_users; ?></div>
                    <div class="stat-label">Total User</div>
                </div>
            </div>
        </div>

        <!-- Charts Row -->
        <div class="row">
            <div class="col-md-6">
                <div class="chart-container">
                    <h5 class="mb-4"><i class="fas fa-chart-pie me-2"></i>Distribusi Jenjang</h5>
                    <canvas id="jenjangChart"></canvas>
                </div>
            </div>
            <div class="col-md-6">
                <div class="chart-container">
                    <h5 class="mb-4"><i class="fas fa-chart-bar me-2"></i>Top 5 Desa</h5>
                    <canvas id="desaChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="chart-container">
            <h5 class="mb-4"><i class="fas fa-bolt me-2"></i>Aksi Cepat</h5>
            <div class="row">
                <div class="col-md-3">
                    <a href="anggota.php" class="btn btn-custom w-100 mb-2">
                        <i class="fas fa-users me-2"></i>Data Anggota
                    </a>
                </div>
                <div class="col-md-3">
                    <a href="laporan.php" class="btn btn-custom w-100 mb-2">
                        <i class="fas fa-chart-bar me-2"></i>Laporan
                    </a>
                </div>
                <div class="col-md-3">
                    <a href="users.php" class="btn btn-custom w-100 mb-2">
                        <i class="fas fa-user-cog me-2"></i>Kelola User
                    </a>
                </div>
                <div class="col-md-3">
                    <a href="settings.php" class="btn btn-custom w-100 mb-2">
                        <i class="fas fa-cog me-2"></i>Pengaturan
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Jenjang Chart
        const jenjangCtx = document.getElementById('jenjangChart').getContext('2d');
        const jenjangData = {
            labels: [
                <?php
                $jenjang_result->data_seek(0);
                while ($row = $jenjang_result->fetch_assoc()) {
                    echo "'" . $row['jenjang'] . "', ";
                }
                ?>
            ],
            datasets: [{
                data: [
                    <?php
                    $jenjang_result->data_seek(0);
                    while ($row = $jenjang_result->fetch_assoc()) {
                        echo $row['count'] . ", ";
                    }
                    ?>
                ],
                backgroundColor: [
                    '#667eea', '#764ba2', '#f093fb', '#f5576c', '#4facfe'
                ],
                borderWidth: 0
            }]
        };

        new Chart(jenjangCtx, {
            type: 'doughnut',
            data: jenjangData,
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'bottom',
                    }
                }
            }
        });

        // Desa Chart
        const desaCtx = document.getElementById('desaChart').getContext('2d');
        const desaData = {
            labels: [
                <?php
                $desa_result->data_seek(0);
                while ($row = $desa_result->fetch_assoc()) {
                    echo "'" . $row['desa'] . "', ";
                }
                ?>
            ],
            datasets: [{
                label: 'Jumlah Anggota',
                data: [
                    <?php
                    $desa_result->data_seek(0);
                    while ($row = $desa_result->fetch_assoc()) {
                        echo $row['count'] . ", ";
                    }
                    ?>
                ],
                backgroundColor: '#667eea',
                borderColor: '#5a67d8',
                borderWidth: 1
            }]
        };

        new Chart(desaCtx, {
            type: 'bar',
            data: desaData,
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
