<?php
require_once 'includes/config.php';

if (isLoggedIn()) {
    redirect(isAdmin() ? 'admin/' : '');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Email dan password wajib diisi!';
    } else {
        $stmt = $conn->prepare("SELECT * FROM user WHERE Email = ? LIMIT 1");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        if ($user && password_verify($password, $user['Password'])) {
            $_SESSION['user_id'] = $user['UserID'];
            $_SESSION['nama']    = $user['NamaLengkap'] ?: $user['Username'];
            $_SESSION['email']   = $user['Email'];
            $_SESSION['role']    = $user['Role'];

            if ($user['Role'] === 'admin') {
                redirect('admin/');
            } else {
                redirect('');
            }
        } else {
            $error = 'Email atau password salah!';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk - MyBooks</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css">
</head>
<body>
<div class="login-page">
    <div class="login-card">
        <div class="login-logo">📚 MyBooks</div>
        <p class="login-sub">Selamat datang kembali! Silakan masuk.</p>

        <?php if ($error): ?>
        <div class="alert" style="background:var(--rust)"><?= $error ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label>Alamat Email</label>
                <input type="email" name="email" class="form-control" placeholder="nama@email.com" 
                       value="<?= sanitize($_POST['email'] ?? '') ?>" required autofocus>
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" class="form-control" placeholder="Masukkan password" required>
            </div>
            <button type="submit" class="btn btn-primary w-full" style="justify-content:center;margin-top:.5rem">
                Masuk →
            </button>
        </form>

        <p style="text-align:center;margin-top:1.5rem;color:var(--text-light);font-size:.9rem">
            Belum punya akun? <a href="register.php" style="color:var(--amber);font-weight:600">Daftar sekarang</a>
        </p>
        <p style="text-align:center;margin-top:.75rem">
            <a href="index.php" style="color:var(--text-light);font-size:.85rem">← Kembali ke Beranda</a>
        </p>
    </div>
</div>
<script src="<?= BASE_URL ?>assets/js/main.js"></script>
</body>
</html>
