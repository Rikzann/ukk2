<?php
$pageTitle = 'Peminjaman Saya';
require_once '../../customer/includes/header.php';

if (!isLoggedIn()) redirect('login.php');

$uid = $_SESSION['user_id'];

// Handle return book
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pid = intval($_POST['pinjaman_id'] ?? 0);
    if ($pid) {
        // Get book id
        $gb = $conn->prepare("SELECT BukuID FROM peminjaman WHERE PeminjamanID=? AND UserID=?");
        $gb->bind_param("ii", $pid, $uid);
        $gb->execute();
        $row = $gb->get_result()->fetch_assoc();
        if ($row) {
            $st = $conn->prepare("UPDATE peminjaman SET StatusPeminjaman='Dikembalikan', TanggalPengembalian=? WHERE PeminjamanID=?");
            $tgl = date('Y-m-d');
            $st->bind_param("si", $tgl, $pid);
            $st->execute();
            $conn->query("UPDATE buku SET Stok = Stok + 1 WHERE BukuID = " . $row['BukuID']);
            alert('success', 'Buku berhasil dikembalikan. Terima kasih!');
        }
    }
    header("Location: peminjaman.php");
    exit();
}

// Get borrowing list
$result = $conn->prepare("SELECT p.*, b.Judul, b.Penulis, b.CoverBuku FROM peminjaman p JOIN buku b ON p.BukuID = b.BukuID WHERE p.UserID = ? ORDER BY p.PeminjamanID DESC");
$result->bind_param("i", $uid);
$result->execute();
$list = $result->get_result();
?>

<section class="section">
<div class="container">
    <h2 class="section-title">Riwayat Peminjaman</h2>
    <p class="section-sub">Kelola peminjaman buku Anda</p>

    <?php showAlert(); ?>

    <?php if ($list->num_rows > 0): ?>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Buku</th>
                    <th>Tgl Pinjam</th>
                    <th>Tgl Kembali</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php $no = 1; while ($item = $list->fetch_assoc()): 
                $overdue = $item['StatusPeminjaman'] === 'Dipinjam' && $item['TanggalPengembalian'] < date('Y-m-d');
            ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td>
                        <strong><?= htmlspecialchars($item['Judul']) ?></strong><br>
                        <small style="color:var(--text-light)"><?= htmlspecialchars($item['Penulis']) ?></small>
                    </td>
                    <td><?= formatDate($item['TanggalPeminjaman']) ?></td>
                    <td>
                        <?= formatDate($item['TanggalPengembalian']) ?>
                        <?php if ($overdue): ?><br><small style="color:var(--rust);font-weight:600">⚠ Terlambat!</small><?php endif; ?>
                    </td>
                    <td>
                        <?php if ($item['StatusPeminjaman'] === 'Dipinjam'): ?>
                            <span class="badge <?= $overdue ? 'badge-danger' : 'badge-warning' ?>">
                                <?= $overdue ? '⚠ Terlambat' : '📋 Dipinjam' ?>
                            </span>
                        <?php else: ?>
                            <span class="badge badge-success">✔ Dikembalikan</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($item['StatusPeminjaman'] === 'Dipinjam'): ?>
                        <form method="POST" onsubmit="return confirm('Kembalikan buku ini?')">
                            <input type="hidden" name="pinjaman_id" value="<?= $item['PeminjamanID'] ?>">
                            <button type="submit" class="btn btn-primary btn-sm">Kembalikan</button>
                        </form>
                        <?php else: ?>
                            <a href="detail_buku.php?id=<?= $item['BukuID'] ?>" class="btn btn-sm btn-dark">Pinjam Lagi</a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    <?php else: ?>
    <div class="empty-state">
        <div class="icon">📋</div>
        <h3>Belum ada peminjaman</h3>
        <p>Anda belum pernah meminjam buku. Kunjungi katalog untuk mulai membaca!</p>
        <a href="katalog.php" class="btn btn-primary mt-2">Jelajahi Katalog</a>
    </div>
    <?php endif; ?>
</div>
</section>

<?php require_once '../../customer/includes/footer.php'; ?>
