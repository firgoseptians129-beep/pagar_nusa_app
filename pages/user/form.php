<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'user') {
    header("Location: ../../login.php");
    exit();
}

require_once '../../includes/db.php';

$user_id = $_SESSION['user_id'];
$message = '';
$message_type = '';

// Check if user already has anggota data
$existing_query = "SELECT * FROM anggota WHERE user_id = ?";
$stmt = $conn->prepare($existing_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$existing_result = $stmt->get_result();
$existing_data = $existing_result->num_rows > 0 ? $existing_result->fetch_assoc() : null;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama = $_POST['nama'];
    $nik = $_POST['nik'];
    $tempat_lahir = $_POST['tempat_lahir'];
    $tanggal_lahir = $_POST['tanggal_lahir'];
    $alamat = $_POST['alamat'];
    $desa = $_POST['desa'];
    $jenjang = $_POST['jenjang'];
    $sabuk = $_POST['sabuk'];
    $ranting = $_POST['ranting'];
    $no_hp = $_POST['no_hp'];

    // Handle file upload
    $foto = '';
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png'];
        $filename = $_FILES['foto']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        if (in_array($ext, $allowed)) {
            $new_filename = uniqid() . '.' . $ext;
            $upload_path = '../../uploads/' . $new_filename;

            if (move_uploaded_file($_FILES['foto']['tmp_name'], $upload_path)) {
                $foto = $new_filename;
            }
        }
    }

    if ($existing_data) {
        // Update existing data
        if ($foto) {
            $update_query = "UPDATE anggota SET nama=?, nik=?, tempat_lahir=?, tanggal_lahir=?, alamat=?, desa=?, jenjang=?, sabuk=?, ranting=?, no_hp=?, foto=? WHERE user_id=?";
            $stmt = $conn->prepare($update_query);
            $stmt->bind_param("sssssssssssi", $nama, $nik, $tempat_lahir, $tanggal_lahir, $alamat, $desa, $jenjang, $sabuk, $ranting, $no_hp, $foto, $user_id);
        } else {
            $update_query = "UPDATE anggota SET nama=?, nik=?, tempat_lahir=?, tanggal_lahir=?, alamat=?, desa=?, jenjang=?, sabuk=?, ranting=?, no_hp=? WHERE user_id=?";
            $stmt = $conn->prepare($update_query);
            $stmt->bind_param("ssssssssssi", $nama, $nik, $tempat_lahir, $tanggal_lahir, $alamat, $desa, $jenjang, $sabuk, $ranting, $no_hp, $user_id);
        }
        $message = "Data berhasil diperbarui!";
    } else {
        // Insert new data
        $insert_query = "INSERT INTO anggota (user_id, nama, nik, tempat_lahir, tanggal_lahir, alamat, desa, jenjang, sabuk, ranting, no_hp, foto) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($insert_query);
        $stmt->bind_param("isssssssssss", $user_id, $nama, $nik, $tempat_lahir, $tanggal_lahir, $alamat, $desa, $jenjang, $sabuk, $ranting, $no_hp, $foto);
        $message = "Data berhasil disimpan!";
    }

    if ($stmt->execute()) {
        $message_type = 'success';
        // Refresh existing data
        if ($existing_data) {
            $stmt = $conn->prepare($existing_query);
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $existing_data = $stmt->get_result()->fetch_assoc();
        } else {
            $existing_data = [
                'nama' => $nama,
                'nik' => $nik,
                'tempat_lahir' => $tempat_lahir,
                'tanggal_lahir' => $tanggal_lahir,
                'alamat' => $alamat,
                'desa' => $desa,
                'jenjang' => $jenjang,
                'sabuk' => $sabuk,
                'ranting' => $ranting,
                'no_hp' => $no_hp,
                'foto' => $foto
            ];
        }
    } else {
        $message = "Terjadi kesalahan: " . $conn->error;
        $message_type = 'danger';
    }
}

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
    <title>Form Pendataan - Pagar Nusa Temayang</title>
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

        .form-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
            margin-bottom: 30px;
        }

        .form-label {
            font-weight: 600;
            color: var(--dark-text);
            margin-bottom: 8px;
        }

        .form-control, .form-select {
            border-radius: 10px;
            border: 2px solid #e9ecef;
            padding: 12px 15px;
            font-size: 14px;
            transition: all 0.3s ease;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(26, 77, 58, 0.25);
        }

        .btn-custom {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--accent-color) 100%);
            border: none;
            border-radius: 10px;
            padding: 12px 30px;
            color: white;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-custom:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(26, 77, 58, 0.3);
        }

        .photo-preview {
            border: 2px dashed #dee2e6;
            border-radius: 10px;
            padding: 20px;
            text-align: center;
            background-color: #f8f9fa;
            transition: all 0.3s ease;
        }

        .photo-preview:hover {
            border-color: var(--primary-color);
            background-color: rgba(26, 77, 58, 0.05);
        }

        .photo-preview img {
            max-width: 150px;
            max-height: 150px;
            border-radius: 10px;
            object-fit: cover;
            margin-bottom: 10px;
        }

        .alert {
            border-radius: 10px;
            border: none;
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
            <a class="nav-link" href="dashboard.php">
                <i class="fas fa-tachometer-alt"></i> Dashboard
            </a>
            <a class="nav-link active" href="form.php">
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
                    <h4 class="mb-0">Form Pendataan Anggota</h4>
                    <small class="text-muted">Lengkapi data keanggotaan Anda</small>
                </div>
                <div>
                    <span class="badge bg-success">Online</span>
                </div>
            </div>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show">
                <i class="fas fa-info-circle me-2"></i><?php echo $message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">
            <div class="form-card">
                <h5 class="mb-4"><i class="fas fa-user me-2"></i>Informasi Pribadi</h5>
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="nama" class="form-label">Nama Lengkap *</label>
                            <input type="text" class="form-control" id="nama" name="nama" required
                                   value="<?php echo htmlspecialchars($existing_data['nama'] ?? ''); ?>">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="nik" class="form-label">NIK *</label>
                            <input type="text" class="form-control" id="nik" name="nik" required
                                   value="<?php echo htmlspecialchars($existing_data['nik'] ?? ''); ?>">
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="tempat_lahir" class="form-label">Tempat Lahir *</label>
                            <input type="text" class="form-control" id="tempat_lahir" name="tempat_lahir" required
                                   value="<?php echo htmlspecialchars($existing_data['tempat_lahir'] ?? ''); ?>">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="tanggal_lahir" class="form-label">Tanggal Lahir *</label>
                            <input type="date" class="form-control" id="tanggal_lahir" name="tanggal_lahir" required
                                   value="<?php echo htmlspecialchars($existing_data['tanggal_lahir'] ?? ''); ?>">
                        </div>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="alamat" class="form-label">Alamat *</label>
                    <textarea class="form-control" id="alamat" name="alamat" rows="3" required><?php echo htmlspecialchars($existing_data['alamat'] ?? ''); ?></textarea>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="desa" class="form-label">Desa *</label>
                            <input type="text" class="form-control" id="desa" name="desa" required
                                   value="<?php echo htmlspecialchars($existing_data['desa'] ?? ''); ?>">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="no_hp" class="form-label">No. HP/WhatsApp *</label>
                            <input type="text" class="form-control" id="no_hp" name="no_hp" required
                                   value="<?php echo htmlspecialchars($existing_data['no_hp'] ?? ''); ?>">
                        </div>
                    </div>
                </div>
            </div>

            <div class="form-card">
                <h5 class="mb-4"><i class="fas fa-graduation-cap me-2"></i>Informasi Keanggotaan</h5>
                <div class="row">
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label for="jenjang" class="form-label">Jenjang *</label>
                            <select class="form-select" id="jenjang" name="jenjang" required>
                                <option value="">Pilih Jenjang</option>
                                <option value="Dini" <?php echo ($existing_data['jenjang'] ?? '') == 'Dini' ? 'selected' : ''; ?>>Dini</option>
                                <option value="Pra Remaja" <?php echo ($existing_data['jenjang'] ?? '') == 'Pra Remaja' ? 'selected' : ''; ?>>Pra Remaja</option>
                                <option value="Remaja" <?php echo ($existing_data['jenjang'] ?? '') == 'Remaja' ? 'selected' : ''; ?>>Remaja</option>
                                <option value="Dewasa" <?php echo ($existing_data['jenjang'] ?? '') == 'Dewasa' ? 'selected' : ''; ?>>Dewasa</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label for="sabuk" class="form-label">Tingkatan Sabuk *</label>
                            <input type="text" class="form-control" id="sabuk" name="sabuk" required
                                   value="<?php echo htmlspecialchars($existing_data['sabuk'] ?? ''); ?>">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label for="ranting" class="form-label">Ranting / Rayon *</label>
                            <input type="text" class="form-control" id="ranting" name="ranting" required
                                   value="<?php echo htmlspecialchars($existing_data['ranting'] ?? ''); ?>">
                        </div>
                    </div>
                </div>
            </div>

            <div class="form-card">
                <h5 class="mb-4"><i class="fas fa-camera me-2"></i>Foto Anggota</h5>
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="foto" class="form-label">Upload Foto *</label>
                            <input type="file" class="form-control" id="foto" name="foto" accept="image/*" <?php echo $existing_data ? '' : 'required'; ?>>
                            <small class="text-muted">Format: JPG, JPEG, PNG. Maksimal 2MB</small>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="photo-preview" id="photoPreview">
                            <?php if ($existing_data && $existing_data['foto']): ?>
                                <img src="../../uploads/<?php echo htmlspecialchars($existing_data['foto']); ?>" alt="Foto Anggota">
                                <p class="mb-0">Foto saat ini</p>
                            <?php else: ?>
                                <i class="fas fa-camera fa-3x text-muted mb-3"></i>
                                <p class="mb-0">Preview foto akan muncul di sini</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <div class="text-center">
                <button type="submit" class="btn btn-custom">
                    <i class="fas fa-save me-2"></i><?php echo $existing_data ? 'Perbarui Data' : 'Simpan Data'; ?>
                </button>
                <a href="dashboard.php" class="btn btn-secondary ms-2">
                    <i class="fas fa-arrow-left me-2"></i>Kembali
                </a>
            </div>
        </form>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Photo preview
        document.getElementById('foto').addEventListener('change', function(e) {
            const file = e.target.files[0];
            const preview = document.getElementById('photoPreview');

            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.innerHTML = `
                        <img src="${e.target.result}" alt="Preview">
                        <p class="mb-0">Preview foto</p>
                    `;
                };
                reader.readAsDataURL(file);
            }
        });
    </script>
</body>
</html>
