<?php
require_once 'includes/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = trim($_POST['name']);
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    // Cek username
    $cek = $conn->prepare("SELECT id FROM users WHERE username=?");
    $cek->bind_param("s", $username);
    $cek->execute();
    $cek->store_result();

    if ($cek->num_rows > 0) {
        $error = "Username sudah digunakan.";
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $conn->prepare(
            "INSERT INTO users (name, username, password, role) VALUES (?, ?, ?, 'user')"
        );
        $stmt->bind_param("sss", $name, $username, $hash);

        if ($stmt->execute()) {
            header("Location: login.php?register=success");
            exit;
        } else {
            $error = "Gagal mendaftar.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Daftar Akun</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container mt-5">
<div class="card mx-auto" style="max-width:400px">
<div class="card-body">
<h4 class="text-center mb-4">Daftar Akun</h4>

<?php if (isset($error)): ?>
<div class="alert alert-danger"><?= $error ?></div>
<?php endif; ?>

<form method="post">
<input type="text" name="name" class="form-control mb-3" placeholder="Nama Lengkap" required>
<input type="text" name="username" class="form-control mb-3" placeholder="Username" required>
<input type="password" name="password" class="form-control mb-3" placeholder="Password" required>

<button class="btn btn-success w-100">Daftar</button>
</form>

<p class="text-center mt-3">
Sudah punya akun? <a href="login.php">Login</a>
</p>

</div>
</div>
</div>

</body>
</html>
