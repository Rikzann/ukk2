<?php
$pageTitle = 'Manajemen Pengguna';
require_once '../../admin/includes/header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['action'] ?? '';
    $uid_p = intval($_POST['user_id'] ?? 0);

    if ($act === 'tambah') {
        $nama     = sanitize($_POST['nama'] ?? '');
        $username = sanitize($_POST['username'] ?? '');
        $email    = sanitize($_POST['email'] ?? '');
        $alamat   = sanitize($_POST['alamat'] ?? '');
        $role     = in_array($_POST['role'], ['admin','customer']) ? $_POST['role'] : 'customer';
        $pw       = $_POST['password'] ?? '';

        if (empty($nama) || empty($email) || empty($pw)) {
            alert('error', 'Nama, email, dan password wajib diisi!');
        } else {
            $chk = $conn->prepare("SELECT UserID FROM user WHERE Email=? OR Username=?");
            $chk->bind_param("ss", $email, $username);
            $chk->execute();
            if ($chk->get_result()->num_rows > 0) {
                alert('error', 'Email atau username sudah digunakan!');
            } else {
                $hash = password_hash($pw, PASSWORD_BCRYPT);
                $st = $conn->prepare("INSERT INTO user (Username,Password,Email,NamaLengkap,Alamat,Role) VALUES (?,?,?,?,?,?)");
                $st->bind_param("ssssss", $username, $hash, $email, $nama, $alamat, $role);
                $st->execute();
                alert('success', 'User berhasil ditambahkan!');
            }
        }
    } elseif ($act === 'hapus' && $uid_p) {
        if ($uid_p == $_SESSION['user_id']) {
            alert('error', 'Tidak bisa menghapus akun sendiri!');
        } else {
            $conn->query("DELETE FROM user WHERE UserID=$uid_p");
            alert('success', 'User berhasil dihapus!');
        }
    } elseif ($act === 'reset_pw' && $uid_p) {
        $new_pw = sanitize($_POST['new_password'] ?? '');
        if (strlen($new_pw) >= 4) {
            $hash = password_hash($new_pw, PASSWORD_BCRYPT);
            $st = $conn->prepare("UPDATE user SET Password=? WHERE UserID=?");
            $st->bind_param("si", $hash, $uid_p);
            $st->execute();
            alert('success', 'Password berhasil direset!');
        } else {
            alert('error', 'Password minimal 4 karakter!');
        }
    }
    header("Location: user.php");
    exit();
}

$search = sanitize($_GET['q'] ?? '');
$role_filter = sanitize($_GET['role'] ?? '');
$where_parts = [];
if ($search) $where_parts[] = "(u.NamaLengkap LIKE '%$search%' OR u.Email LIKE '%$search%' OR u.Username LIKE '%$search%')";
if ($role_filter) $where_parts[] = "u.Role='$role_filter'";
$where = $where_parts ? 'WHERE ' . implode(' AND ', $where_parts) : '';

$result = $conn->query("SELECT u.*,
    (SELECT COUNT(*) FROM peminjaman WHERE UserID=u.UserID) as TotalPinjam,
    (SELECT COUNT(*) FROM koleksipribadi WHERE UserID=u.UserID) as TotalKoleksi,
    (SELECT COUNT(*) FROM ulasanbuku WHERE UserID=u.UserID) as TotalUlasan
    FROM user u $where ORDER BY u.UserID DESC");
?>

<div class="page-header">
    <h2>Manajemen Pengguna</h2>
    <button onclick="openModal('modalTambah')" class="btn btn-primary">+ Tambah User</button>
</div>

<div style="display:flex;gap:.5rem;margin-bottom:1rem;flex-wrap:wrap;align-items:center">
    <form method="GET" class="search-wrap" style="max-width:300px;margin:0">
        <input type="text" name="q" placeholder="Cari nama / email..." value="<?= htmlspecialchars($search) ?>">
        <?php if ($role_filter): ?><input type="hidden" name="role" value="<?= $role_filter ?>"><?php endif; ?>
        <button type="submit">🔍</button>
    </form>
    <a href="user.php" class="cat-chip <?= !$role_filter ? 'active' : '' ?>">Semua</a>
    <a href="user.php?role=admin" class="cat-chip <?= $role_filter==='admin' ? 'active' : '' ?>">Admin</a>
    <a href="user.php?role=customer" class="cat-chip <?= $role_filter==='customer' ? 'active' : '' ?>">Customer</a>
</div>

<div class="table-wrap">
    <table>
        <thead>
            <tr><th>#</th><th>Nama</th><th>Username</th><th>Email</th><th>Role</th><th>Pinjam</th><th>Koleksi</th><th>Ulasan</th><th>Aksi</th></tr>
        </thead>
        <tbody>
        <?php $no=1; while ($u = $result->fetch_assoc()): ?>
            <tr>
                <td><?= $no++ ?></td>
                <td><strong><?= htmlspecialchars($u['NamaLengkap']) ?></strong></td>
                <td><?= htmlspecialchars($u['Username']) ?></td>
                <td><?= htmlspecialchars($u['Email']) ?></td>
                <td><span class="badge <?= $u['Role']==='admin' ? 'badge-danger' : 'badge-info' ?>"><?= ucfirst($u['Role']) ?></span></td>
                <td><?= $u['TotalPinjam'] ?></td>
                <td><?= $u['TotalKoleksi'] ?></td>
                <td><?= $u['TotalUlasan'] ?></td>
                <td>
                    <div style="display:flex;gap:.4rem">
                        <button onclick="resetPw(<?= $u['UserID'] ?>, '<?= addslashes($u['NamaLengkap']) ?>')" class="btn btn-sm btn-dark">Reset PW</button>
                        <?php if ($u['UserID'] != $_SESSION['user_id']): ?>
                        <form method="POST" onsubmit="return confirm('Hapus user <?= addslashes($u['NamaLengkap']) ?>? Semua data terkait akan dihapus!')">
                            <input type="hidden" name="action" value="hapus">
                            <input type="hidden" name="user_id" value="<?= $u['UserID'] ?>">
                            <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                        </form>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
</div>

<!-- Modal Tambah User -->
<div class="modal-overlay" id="modalTambah">
    <div class="modal">
        <div class="modal-header">
            <h3>Tambah User Baru</h3>
            <button class="modal-close" onclick="closeModal('modalTambah')">×</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="tambah">
            <div class="grid-2">
                <div class="form-group">
                    <label>Nama Lengkap *</label>
                    <input type="text" name="nama" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Username</label>
                    <input type="text" name="username" class="form-control">
                </div>
            </div>
            <div class="form-group">
                <label>Email *</label>
                <input type="email" name="email" class="form-control" required>
            </div>
            <div class="form-group">
                <label>Alamat</label>
                <textarea name="alamat" class="form-control" rows="2"></textarea>
            </div>
            <div class="grid-2">
                <div class="form-group">
                    <label>Password *</label>
                    <input type="password" name="password" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Role</label>
                    <select name="role" class="form-control">
                        <option value="customer">Customer</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
            </div>
            <button type="submit" class="btn btn-primary">Tambah User</button>
        </form>
    </div>
</div>

<!-- Modal Reset Password -->
<div class="modal-overlay" id="modalResetPw">
    <div class="modal">
        <div class="modal-header">
            <h3>Reset Password: <span id="resetNama"></span></h3>
            <button class="modal-close" onclick="closeModal('modalResetPw')">×</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="reset_pw">
            <input type="hidden" name="user_id" id="resetUid">
            <div class="form-group">
                <label>Password Baru</label>
                <input type="password" name="new_password" class="form-control" placeholder="Min. 4 karakter" required>
            </div>
            <button type="submit" class="btn btn-primary">Reset Password</button>
        </form>
    </div>
</div>

<script>
function resetPw(uid, nama) {
    document.getElementById('resetUid').value = uid;
    document.getElementById('resetNama').textContent = nama;
    openModal('modalResetPw');
}
</script>

<?php require_once '../../admin/includes/footer.php'; ?>
