<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'admin') {
    header("Location: ../../login.php");
    exit();
}

require_once '../../includes/db.php';

// Handle logo upload (FIX FINAL)
if (isset($_POST['upload_logo'])) {

    // Ambil logo lama SEBELUM update
    $oldLogoQuery = $conn->query("SELECT logo FROM settings WHERE id = 1");
    $oldLogo = $oldLogoQuery->fetch_assoc()['logo'] ?? 'default-logo.png';

    if (isset($_FILES['logo']) && $_FILES['logo']['error'] === 0) {

        $allowed = ['jpg', 'jpeg', 'png'];
        $filename = $_FILES['logo']['name'];
        $tmp = $_FILES['logo']['tmp_name'];
        $size = $_FILES['logo']['size'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        if (!in_array($ext, $allowed)) {
            $error = "Format file tidak didukung! Gunakan JPG, JPEG, atau PNG.";
        } elseif ($size > 2 * 1024 * 1024) {
            $error = "Ukuran file maksimal 2MB.";
        } else {

            $new_filename = 'logo_' . time() . '.' . $ext;
            $upload_path = '../../uploads/' . $new_filename;

            if (move_uploaded_file($tmp, $upload_path)) {

                // Update database
                $stmt = $conn->prepare("UPDATE settings SET logo = ? WHERE id = 1");
                $stmt->bind_param("s", $new_filename);
                $stmt->execute();

                // Hapus logo lama (jika bukan default)
                if ($oldLogo !== 'default-logo.png' && file_exists("../../uploads/$oldLogo")) {
                    unlink("../../uploads/$oldLogo");
                }

                $success = "Logo berhasil diperbarui!";
            } else {
                $error = "Gagal mengupload file!";
            }
        }
    } else {
        $error = "Pilih file logo terlebih dahulu!";
    }
}


// Get current logo
$logo_query = "SELECT logo FROM settings LIMIT 1";
$logo_result = $conn->query($logo_query);
$current_logo = $logo_result->fetch_assoc()['logo'] ?? 'default-logo.png';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengaturan - Pagar Nusa Temayang</title>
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

        .settings-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
            margin-bottom: 30px;
        }

        .logo-preview {
            border: 3px dashed #dee2e6;
            border-radius: 15px;
            padding: 30px;
            text-align: center;
            background-color: #f8f9fa;
            transition: all 0.3s ease;
        }

        .logo-preview:hover {
            border-color: var(--primary-color);
            background-color: rgba(26, 77, 58, 0.05);
        }

        .logo-preview img {
            max-width: 150px;
            max-height: 150px;
            border-radius: 10px;
            object-fit: cover;
            border: 3px solid white;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }

        .btn-custom {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--accent-color) 100%);
            border: none;
            border-radius: 10px;
            padding: 12px 25px;
            color: white;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-custom:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(26, 77, 58, 0.3);
        }

        .form-control {
            border-radius: 10px;
            border: 2px solid #e9ecef;
            padding: 12px 15px;
            font-size: 14px;
            transition: all 0.3s ease;
        }

        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(26, 77, 58, 0.25);
        }

        .alert {
            border-radius: 10px;
            border: none;
        }

        .upload-area {
            border: 2px dashed #dee2e6;
            border-radius: 10px;
            padding: 20px;
            text-align: center;
            background-color: #f8f9fa;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .upload-area:hover {
            border-color: var(--primary-color);
            background-color: rgba(26, 77, 58, 0.05);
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
            <img src="../../uploads/<?php echo htmlspecialchars($current_logo); ?>" alt="Logo">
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
            <a class="nav-link" href="laporan.php">
                <i class="fas fa-chart-bar"></i> Laporan
            </a>
            <a class="nav-link" href="users.php">
                <i class="fas fa-user-cog"></i> Kelola User
            </a>
            <a class="nav-link active" href="settings.php">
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
                    <h4 class="mb-0">Pengaturan Sistem</h4>
                    <small class="text-muted">Kelola pengaturan aplikasi</small>
                </div>
                <div>
                    <span class="badge bg-success">Online</span>
                </div>
            </div>
        </div>

        <?php if (isset($success)): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (isset($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="fas fa-exclamation-triangle me-2"></i><?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Logo Settings -->
        <div class="settings-card">
            <h5 class="mb-4"><i class="fas fa-image me-2"></i>Pengaturan Logo Organisasi</h5>

            <div class="row">
                <div class="col-md-6">
                    <div class="logo-preview mb-4">
                        <img src="../../uploads/<?php echo htmlspecialchars($current_logo); ?>" alt="Logo Saat Ini">
                        <h6 class="mt-3 mb-0">Logo Saat Ini</h6>
                        <small class="text-muted">Logo akan tampil di navbar, login, dan footer</small>
                    </div>
                </div>

                <div class="col-md-6">
                    <form method="POST" enctype="multipart/form-data">
                        <div class="mb-3">
                            <label for="logo" class="form-label">
                                <i class="fas fa-upload me-2"></i>Upload Logo Baru
                            </label>
                            <div class="upload-area" onclick="document.getElementById('logo').click()">
                                <i class="fas fa-cloud-upload-alt fa-2x text-muted mb-2"></i>
                                <p class="mb-1">Klik untuk memilih file atau drag & drop</p>
                                <small class="text-muted">Format: JPG, JPEG, PNG. Maksimal 2MB</small>
                                <input type="file" id="logo" name="logo" accept="image/*" style="display: none;">
                            </div>
                        </div>

                        <div class="mb-3">
                            <small class="text-muted">
                                <i class="fas fa-info-circle me-1"></i>
                                Logo akan otomatis menggantikan logo lama di seluruh halaman website.
                                Pastikan logo memiliki background transparan atau sesuai dengan desain.
                            </small>
                        </div>

                        <button type="submit" name="upload_logo" class="btn btn-custom">
                            <i class="fas fa-save me-2"></i>Perbarui Logo
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- System Information -->
        <div class="settings-card">
            <h5 class="mb-4"><i class="fas fa-info-circle me-2"></i>Informasi Sistem</h5>

            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <strong>Nama Organisasi:</strong><br>
                        Pagar Nusa Kecamatan Temayang
                    </div>
                    <div class="mb-3">
                        <strong>Versi Aplikasi:</strong><br>
                        1.0.0
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-3">
                        <strong>Tanggal Pembuatan:</strong><br>
                        <?php echo date('d F Y'); ?>
                    </div>
                    <div class="mb-3">
                        <strong>Teknologi:</strong><br>
                        PHP Native + MySQL + Bootstrap 5
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="settings-card">
            <h5 class="mb-4"><i class="fas fa-bolt me-2"></i>Aksi Cepat</h5>

            <div class="row">
                <div class="col-md-4">
                    <a href="dashboard.php" class="btn btn-custom w-100 mb-2">
                        <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                    </a>
                </div>
                <div class="col-md-4">
                    <a href="anggota.php" class="btn btn-custom w-100 mb-2">
                        <i class="fas fa-users me-2"></i>Data Anggota
                    </a>
                </div>
                <div class="col-md-4">
                    <a href="laporan.php" class="btn btn-custom w-100 mb-2">
                        <i class="fas fa-chart-bar me-2"></i>Laporan
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // File upload preview
        document.getElementById('logo').addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    // You could add a preview here if needed
                    console.log('File selected:', file.name);
                };
                reader.readAsDataURL(file);
            }
        });

        // Drag and drop functionality
        const uploadArea = document.querySelector('.upload-area');
        const fileInput = document.getElementById('logo');

        ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
            uploadArea.addEventListener(eventName, preventDefaults, false);
        });

        function preventDefaults(e) {
            e.preventDefault();
            e.stopPropagation();
        }

        ['dragenter', 'dragover'].forEach(eventName => {
            uploadArea.addEventListener(eventName, highlight, false);
        });

        ['dragleave', 'drop'].forEach(eventName => {
            uploadArea.addEventListener(eventName, unhighlight, false);
        });

        function highlight(e) {
            uploadArea.classList.add('dragover');
        }

        function unhighlight(e) {
            uploadArea.classList.remove('dragover');
        }

        uploadArea.addEventListener('drop', handleDrop, false);

        function handleDrop(e) {
            const dt = e.dataTransfer;
            const files = dt.files;

            if (files.length > 0) {
                fileInput.files = files;
                // Trigger change event
                const event = new Event('change');
                fileInput.dispatchEvent(event);
            }
        }
    </script>
</body>
</html>
