<?php
require_once 'includes/config.php';

if (isLoggedIn()) redirect('');

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama     = sanitize($_POST['nama'] ?? '');
    $username = sanitize($_POST['username'] ?? '');
    $email    = sanitize($_POST['email'] ?? '');
    $alamat   = sanitize($_POST['alamat'] ?? '');
    $password = $_POST['password'] ?? '';
    $konfirm  = $_POST['konfirm'] ?? '';

    if (empty($nama) || empty($username) || empty($email) || empty($password)) {
        $error = 'Semua field wajib diisi!';
    } elseif (strlen($password) < 4) {
        $error = 'Password minimal 4 karakter!';
    } elseif ($password !== $konfirm) {
        $error = 'Konfirmasi password tidak cocok!';
    } else {
        // Cek email/username sudah ada
        $check = $conn->prepare("SELECT UserID FROM user WHERE Email=? OR Username=?");
        $check->bind_param("ss", $email, $username);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $error = 'Email atau username sudah terdaftar!';
        } else {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $conn->prepare("INSERT INTO user (Username, Password, Email, NamaLengkap, Alamat, Role) VALUES (?,?,?,?,?,'customer')");
            $stmt->bind_param("sssss", $username, $hash, $email, $nama, $alamat);
            if ($stmt->execute()) {
                $success = 'Akun berhasil dibuat! Silakan masuk.';
            } else {
                $error = 'Gagal membuat akun. Coba lagi.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar - MyBooks</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css">
</head>
<body>
<div class="login-page">
    <div class="login-card" style="max-width:500px">
        <div class="login-logo">📚 MyBooks</div>
        <p class="login-sub">Buat akun baru dan mulai membaca!</p>

        <?php if ($error): ?>
        <div class="alert" style="background:var(--rust)"><?= $error ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
        <div class="alert" style="background:var(--sage)"><?= $success ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="grid-2">
                <div class="form-group">
                    <label>Nama Lengkap</label>
                    <input type="text" name="nama" class="form-control" placeholder="Nama Anda" required>
                </div>
                <div class="form-group">
                    <label>Username</label>
                    <input type="text" name="username" class="form-control" placeholder="username" required>
                </div>
            </div>
            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" class="form-control" placeholder="nama@email.com" required>
            </div>
            <div class="form-group">
                <label>Alamat</label>
                <textarea name="alamat" class="form-control" placeholder="Alamat Anda (opsional)" rows="2"></textarea>
            </div>
            <div class="grid-2">
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" class="form-control" placeholder="Min. 4 karakter" required>
                </div>
                <div class="form-group">
                    <label>Konfirmasi Password</label>
                    <input type="password" name="konfirm" class="form-control" placeholder="Ulangi password" required>
                </div>
            </div>
            <button type="submit" class="btn btn-primary w-full" style="justify-content:center">
                Daftar Sekarang →
            </button>
        </form>

        <p style="text-align:center;margin-top:1.5rem;color:var(--text-light);font-size:.9rem">
            Sudah punya akun? <a href="login.php" style="color:var(--amber);font-weight:600">Masuk</a>
        </p>
    </div>
</div>
<script src="<?= BASE_URL ?>assets/js/main.js"></script>
</body>
</html>
