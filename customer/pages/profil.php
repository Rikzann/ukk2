<?php
$pageTitle = 'Profil Saya';
require_once '../../customer/includes/header.php';

if (!isLoggedIn()) redirect('login.php');

$uid = $_SESSION['user_id'];
$user = $conn->query("SELECT * FROM user WHERE UserID=$uid")->fetch_assoc();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'update') {
        $nama   = sanitize($_POST['nama'] ?? '');
        $alamat = sanitize($_POST['alamat'] ?? '');
        $st = $conn->prepare("UPDATE user SET NamaLengkap=?, Alamat=? WHERE UserID=?");
        $st->bind_param("ssi", $nama, $alamat, $uid);
        $st->execute();
        $_SESSION['nama'] = $nama;
        alert('success', 'Profil berhasil diperbarui!');
    }

    if ($action === 'password') {
        $lama  = $_POST['password_lama'] ?? '';
        $baru  = $_POST['password_baru'] ?? '';
        $konf  = $_POST['password_konfirm'] ?? '';
        if (!password_verify($lama, $user['Password'])) {
            alert('error', 'Password lama salah!');
        } elseif (strlen($baru) < 4) {
            alert('error', 'Password baru minimal 4 karakter!');
        } elseif ($baru !== $konf) {
            alert('error', 'Konfirmasi password tidak cocok!');
        } else {
            $hash = password_hash($baru, PASSWORD_BCRYPT);
            $st = $conn->prepare("UPDATE user SET Password=? WHERE UserID=?");
            $st->bind_param("si", $hash, $uid);
            $st->execute();
            alert('success', 'Password berhasil diubah!');
        }
    }

    header("Location: profil.php");
    exit();
}

$total_koleksi = $conn->query("SELECT COUNT(*) as c FROM koleksipribadi WHERE UserID=$uid")->fetch_assoc()['c'];
$total_pinjam  = $conn->query("SELECT COUNT(*) as c FROM peminjaman WHERE UserID=$uid")->fetch_assoc()['c'];
$total_ulasan  = $conn->query("SELECT COUNT(*) as c FROM ulasanbuku WHERE UserID=$uid")->fetch_assoc()['c'];
?>

<section class="section">
<div class="container" style="max-width:800px">
    <h2 class="section-title">Profil Saya</h2>

    <?php showAlert(); ?>

    <!-- Stats -->
    <div class="stats-grid mb-3" style="grid-template-columns:repeat(3,1fr)">
        <div class="stat-card">
            <div class="stat-icon amber">📚</div>
            <div class="stat-info"><p>Koleksi</p><h3><?= $total_koleksi ?></h3></div>
        </div>
        <div class="stat-card">
            <div class="stat-icon brown">📋</div>
            <div class="stat-info"><p>Peminjaman</p><h3><?= $total_pinjam ?></h3></div>
        </div>
        <div class="stat-card">
            <div class="stat-icon sage">⭐</div>
            <div class="stat-info"><p>Ulasan</p><h3><?= $total_ulasan ?></h3></div>
        </div>
    </div>

    <div class="grid-2">
        <!-- Update Profil -->
        <div class="card">
            <h3 style="font-family:'Playfair Display',serif;color:var(--brown-deep);margin-bottom:1.5rem">Informasi Akun</h3>
            <form method="POST">
                <input type="hidden" name="action" value="update">
                <div class="form-group">
                    <label>Nama Lengkap</label>
                    <input type="text" name="nama" class="form-control" value="<?= htmlspecialchars($user['NamaLengkap']) ?>" required>
                </div>
                <div class="form-group">
                    <label>Email <small style="color:var(--text-light)">(tidak bisa diubah)</small></label>
                    <input type="email" class="form-control" value="<?= htmlspecialchars($user['Email']) ?>" disabled style="background:#f5f5f5">
                </div>
                <div class="form-group">
                    <label>Username <small style="color:var(--text-light)">(tidak bisa diubah)</small></label>
                    <input type="text" class="form-control" value="<?= htmlspecialchars($user['Username']) ?>" disabled style="background:#f5f5f5">
                </div>
                <div class="form-group">
                    <label>Alamat</label>
                    <textarea name="alamat" class="form-control" rows="3"><?= htmlspecialchars($user['Alamat']) ?></textarea>
                </div>
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </form>
        </div>

        <!-- Ganti Password -->
        <div class="card">
            <h3 style="font-family:'Playfair Display',serif;color:var(--brown-deep);margin-bottom:1.5rem">Ganti Password</h3>
            <form method="POST">
                <input type="hidden" name="action" value="password">
                <div class="form-group">
                    <label>Password Lama</label>
                    <input type="password" name="password_lama" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Password Baru</label>
                    <input type="password" name="password_baru" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Konfirmasi Password Baru</label>
                    <input type="password" name="password_konfirm" class="form-control" required>
                </div>
                <button type="submit" class="btn btn-dark">Ganti Password</button>
            </form>
        </div>
    </div>
</div>
</section>

<?php require_once '../../customer/includes/footer.php'; ?>
