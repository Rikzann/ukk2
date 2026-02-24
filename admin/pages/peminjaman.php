<?php
$pageTitle = 'Manajemen Peminjaman';
require_once '../../admin/includes/header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pid = intval($_POST['pinjaman_id'] ?? 0);
    $act = $_POST['action'] ?? '';

    if ($act === 'tambah') {
        $uid  = intval($_POST['user_id'] ?? 0);
        $bid  = intval($_POST['buku_id'] ?? 0);
        $tgl_pinjam = $_POST['tgl_pinjam'] ?? date('Y-m-d');
        $tgl_kembali = $_POST['tgl_kembali'] ?? date('Y-m-d', strtotime('+14 days'));
        $status = sanitize($_POST['status'] ?? 'Dipinjam');

        // Check stok
        $stok_row = $conn->query("SELECT Stok FROM buku WHERE BukuID=$bid")->fetch_assoc();
        if ($stok_row && $stok_row['Stok'] > 0) {
            $st = $conn->prepare("INSERT INTO peminjaman (UserID, BukuID, TanggalPeminjaman, TanggalPengembalian, StatusPeminjaman) VALUES (?,?,?,?,?)");
            $st->bind_param("iisss", $uid, $bid, $tgl_pinjam, $tgl_kembali, $status);
            $st->execute();
            $conn->query("UPDATE buku SET Stok=Stok-1 WHERE BukuID=$bid");
            alert('success', 'Data peminjaman berhasil ditambahkan!');
        } else {
            alert('error', 'Stok buku habis!');
        }
    } elseif ($act === 'update_status' && $pid) {
        $status = sanitize($_POST['status'] ?? '');
        $old = $conn->query("SELECT * FROM peminjaman WHERE PeminjamanID=$pid")->fetch_assoc();
        $st = $conn->prepare("UPDATE peminjaman SET StatusPeminjaman=? WHERE PeminjamanID=?");
        $st->bind_param("si", $status, $pid);
        $st->execute();
        // Jika dikembalikan, tambah stok
        if ($status === 'Dikembalikan' && $old['StatusPeminjaman'] === 'Dipinjam') {
            $conn->query("UPDATE buku SET Stok=Stok+1 WHERE BukuID=" . $old['BukuID']);
            $tgl = date('Y-m-d');
            $conn->query("UPDATE peminjaman SET TanggalPengembalian='$tgl' WHERE PeminjamanID=$pid");
        }
        alert('success', 'Status berhasil diperbarui!');
    } elseif ($act === 'hapus' && $pid) {
        $old = $conn->query("SELECT * FROM peminjaman WHERE PeminjamanID=$pid")->fetch_assoc();
        $conn->query("DELETE FROM peminjaman WHERE PeminjamanID=$pid");
        if ($old['StatusPeminjaman'] === 'Dipinjam') {
            $conn->query("UPDATE buku SET Stok=Stok+1 WHERE BukuID=" . $old['BukuID']);
        }
        alert('success', 'Data peminjaman dihapus!');
    }
    header("Location: peminjaman.php");
    exit();
}

$filter = sanitize($_GET['filter'] ?? '');
$where = '';
if ($filter === 'dipinjam') $where = "WHERE p.StatusPeminjaman='Dipinjam'";
elseif ($filter === 'dikembalikan') $where = "WHERE p.StatusPeminjaman='Dikembalikan'";
elseif ($filter === 'terlambat') $where = "WHERE p.StatusPeminjaman='Dipinjam' AND p.TanggalPengembalian < CURDATE()";

$result = $conn->query("SELECT p.*, u.NamaLengkap, u.Email, b.Judul, b.Penulis FROM peminjaman p JOIN user u ON p.UserID=u.UserID JOIN buku b ON p.BukuID=b.BukuID $where ORDER BY p.PeminjamanID DESC");

$all_users = $conn->query("SELECT UserID, NamaLengkap, Email FROM user WHERE Role='customer' ORDER BY NamaLengkap");
$all_buku  = $conn->query("SELECT BukuID, Judul, Stok FROM buku ORDER BY Judul");
?>

<div class="page-header">
    <h2>Manajemen Peminjaman</h2>
    <button onclick="openModal('modalTambah')" class="btn btn-primary">+ Tambah Peminjaman</button>
</div>

<!-- Filter -->
<div style="display:flex;gap:.5rem;margin-bottom:1.5rem;flex-wrap:wrap">
    <a href="peminjaman.php" class="cat-chip <?= !$filter ? 'active' : '' ?>">Semua</a>
    <a href="peminjaman.php?filter=dipinjam" class="cat-chip <?= $filter==='dipinjam' ? 'active' : '' ?>">Sedang Dipinjam</a>
    <a href="peminjaman.php?filter=terlambat" class="cat-chip <?= $filter==='terlambat' ? 'active' : '' ?>">Terlambat ⚠</a>
    <a href="peminjaman.php?filter=dikembalikan" class="cat-chip <?= $filter==='dikembalikan' ? 'active' : '' ?>">Dikembalikan</a>
</div>

<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Member</th>
                <th>Buku</th>
                <th>Tgl Pinjam</th>
                <th>Tgl Kembali</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
        <?php $no=1; while ($p = $result->fetch_assoc()):
            $terlambat = $p['StatusPeminjaman'] === 'Dipinjam' && $p['TanggalPengembalian'] < date('Y-m-d');
        ?>
            <tr>
                <td><?= $no++ ?></td>
                <td>
                    <strong><?= htmlspecialchars($p['NamaLengkap']) ?></strong><br>
                    <small style="color:var(--text-light)"><?= htmlspecialchars($p['Email']) ?></small>
                </td>
                <td>
                    <strong><?= htmlspecialchars($p['Judul']) ?></strong><br>
                    <small style="color:var(--text-light)"><?= htmlspecialchars($p['Penulis']) ?></small>
                </td>
                <td><?= formatDate($p['TanggalPeminjaman']) ?></td>
                <td>
                    <?= formatDate($p['TanggalPengembalian']) ?>
                    <?php if ($terlambat): ?><br><small style="color:var(--rust);font-weight:600">Terlambat!</small><?php endif; ?>
                </td>
                <td>
                    <span class="badge <?= $p['StatusPeminjaman']==='Dikembalikan' ? 'badge-success' : ($terlambat ? 'badge-danger' : 'badge-warning') ?>">
                        <?= $p['StatusPeminjaman'] ?>
                    </span>
                </td>
                <td>
                    <div style="display:flex;gap:.4rem;flex-wrap:wrap">
                        <?php if ($p['StatusPeminjaman'] === 'Dipinjam'): ?>
                        <form method="POST">
                            <input type="hidden" name="pinjaman_id" value="<?= $p['PeminjamanID'] ?>">
                            <input type="hidden" name="action" value="update_status">
                            <input type="hidden" name="status" value="Dikembalikan">
                            <button type="submit" class="btn btn-sm btn-primary" onclick="return confirm('Tandai sebagai dikembalikan?')">✔ Kembalikan</button>
                        </form>
                        <?php endif; ?>
                        <form method="POST" onsubmit="return confirm('Hapus data peminjaman ini?')">
                            <input type="hidden" name="pinjaman_id" value="<?= $p['PeminjamanID'] ?>">
                            <input type="hidden" name="action" value="hapus">
                            <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                        </form>
                    </div>
                </td>
            </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
</div>

<!-- Modal Tambah -->
<div class="modal-overlay" id="modalTambah">
    <div class="modal">
        <div class="modal-header">
            <h3>Tambah Peminjaman</h3>
            <button class="modal-close" onclick="closeModal('modalTambah')">×</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="tambah">
            <div class="form-group">
                <label>Member</label>
                <select name="user_id" class="form-control" required>
                    <option value="">-- Pilih Member --</option>
                    <?php 
                    $all_users->data_seek(0);
                    while ($u = $all_users->fetch_assoc()): ?>
                    <option value="<?= $u['UserID'] ?>"><?= htmlspecialchars($u['NamaLengkap']) ?> (<?= htmlspecialchars($u['Email']) ?>)</option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Buku</label>
                <select name="buku_id" class="form-control" required>
                    <option value="">-- Pilih Buku --</option>
                    <?php 
                    $all_buku->data_seek(0);
                    while ($b = $all_buku->fetch_assoc()): ?>
                    <option value="<?= $b['BukuID'] ?>" <?= $b['Stok']<=0 ? 'disabled' : '' ?>>
                        <?= htmlspecialchars($b['Judul']) ?> (Stok: <?= $b['Stok'] ?>)
                    </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="grid-2">
                <div class="form-group">
                    <label>Tgl Pinjam</label>
                    <input type="date" name="tgl_pinjam" class="form-control" value="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="form-group">
                    <label>Tgl Kembali</label>
                    <input type="date" name="tgl_kembali" class="form-control" value="<?= date('Y-m-d', strtotime('+14 days')) ?>" required>
                </div>
            </div>
            <div class="form-group">
                <label>Status</label>
                <select name="status" class="form-control">
                    <option value="Dipinjam">Dipinjam</option>
                    <option value="Dikembalikan">Dikembalikan</option>
                </select>
            </div>
            <button type="submit" class="btn btn-primary">Simpan</button>
        </form>
    </div>
</div>

<?php require_once '../../admin/includes/footer.php'; ?>
