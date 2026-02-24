<?php
$pageTitle = 'Dashboard';
require_once '../admin/includes/header.php';

$total_buku    = $conn->query("SELECT COUNT(*) as c FROM buku")->fetch_assoc()['c'];
$total_user    = $conn->query("SELECT COUNT(*) as c FROM user WHERE Role='customer'")->fetch_assoc()['c'];
$total_pinjam  = $conn->query("SELECT COUNT(*) as c FROM peminjaman WHERE StatusPeminjaman='Dipinjam'")->fetch_assoc()['c'];
$total_kat     = $conn->query("SELECT COUNT(*) as c FROM kategoribuku")->fetch_assoc()['c'];
$total_ulasan  = $conn->query("SELECT COUNT(*) as c FROM ulasanbuku")->fetch_assoc()['c'];
$total_koleksi = $conn->query("SELECT COUNT(*) as c FROM koleksipribadi")->fetch_assoc()['c'];
$total_terlambat = $conn->query("SELECT COUNT(*) as c FROM peminjaman WHERE StatusPeminjaman='Dipinjam' AND TanggalPengembalian < CURDATE()")->fetch_assoc()['c'];

// Recent borrowings
$recent_pinjam = $conn->query("SELECT p.*, u.NamaLengkap, b.Judul FROM peminjaman p JOIN user u ON p.UserID=u.UserID JOIN buku b ON p.BukuID=b.BukuID ORDER BY p.PeminjamanID DESC LIMIT 5");

// Recent books
$recent_buku = $conn->query("SELECT * FROM buku ORDER BY BukuID DESC LIMIT 5");
?>

<div class="page-header">
    <h2>Dashboard</h2>
    <span style="color:var(--text-light);font-size:.9rem">Selamat datang, <?= htmlspecialchars($_SESSION['nama']) ?> 👋</span>
</div>

<!-- Stats -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon amber">📚</div>
        <div class="stat-info"><p>Total Buku</p><h3><?= $total_buku ?></h3></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon brown">👥</div>
        <div class="stat-info"><p>Member Aktif</p><h3><?= $total_user ?></h3></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon sage">📋</div>
        <div class="stat-info"><p>Sedang Dipinjam</p><h3><?= $total_pinjam ?></h3></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon rust">⚠️</div>
        <div class="stat-info"><p>Terlambat</p><h3><?= $total_terlambat ?></h3></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon amber">🏷️</div>
        <div class="stat-info"><p>Kategori</p><h3><?= $total_kat ?></h3></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon sage">⭐</div>
        <div class="stat-info"><p>Total Ulasan</p><h3><?= $total_ulasan ?></h3></div>
    </div>
</div>

<div class="grid-2">
    <!-- Recent Borrowings -->
    <div>
        <div class="page-header" style="margin-bottom:1rem">
            <h3 style="font-family:'Playfair Display',serif;color:var(--brown-deep)">Peminjaman Terbaru</h3>
            <a href="<?= BASE_URL ?>admin/pages/peminjaman.php" class="btn btn-sm btn-dark">Lihat Semua</a>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>Member</th><th>Buku</th><th>Status</th></tr>
                </thead>
                <tbody>
                    <?php while ($r = $recent_pinjam->fetch_assoc()): 
                        $terlambat = $r['StatusPeminjaman'] === 'Dipinjam' && $r['TanggalPengembalian'] < date('Y-m-d');
                    ?>
                    <tr>
                        <td><small><?= htmlspecialchars($r['NamaLengkap']) ?></small></td>
                        <td style="max-width:160px;overflow:hidden;white-space:nowrap;text-overflow:ellipsis"><small><?= htmlspecialchars($r['Judul']) ?></small></td>
                        <td>
                            <?php if ($r['StatusPeminjaman'] === 'Dipinjam'): ?>
                                <span class="badge <?= $terlambat ? 'badge-danger' : 'badge-warning' ?>" style="font-size:.7rem">
                                    <?= $terlambat ? 'Terlambat' : 'Dipinjam' ?>
                                </span>
                            <?php else: ?>
                                <span class="badge badge-success" style="font-size:.7rem">Kembali</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Recent Books -->
    <div>
        <div class="page-header" style="margin-bottom:1rem">
            <h3 style="font-family:'Playfair Display',serif;color:var(--brown-deep)">Buku Terbaru</h3>
            <a href="<?= BASE_URL ?>admin/pages/buku.php" class="btn btn-sm btn-dark">Kelola Buku</a>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>Judul</th><th>Penulis</th><th>Stok</th></tr>
                </thead>
                <tbody>
                    <?php while ($b = $recent_buku->fetch_assoc()): ?>
                    <tr>
                        <td style="max-width:160px;overflow:hidden;white-space:nowrap;text-overflow:ellipsis"><small><?= htmlspecialchars($b['Judul']) ?></small></td>
                        <td><small><?= htmlspecialchars($b['Penulis']) ?></small></td>
                        <td><span class="badge <?= $b['Stok'] > 0 ? 'badge-success' : 'badge-danger' ?>"><?= $b['Stok'] ?></span></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div style="margin-top:2rem">
    <h3 style="font-family:'Playfair Display',serif;color:var(--brown-deep);margin-bottom:1rem">Aksi Cepat</h3>
    <div style="display:flex;gap:1rem;flex-wrap:wrap">
        <a href="pages/buku.php?action=tambah" class="btn btn-primary">+ Tambah Buku</a>
        <a href="pages/kategori.php" class="btn btn-dark">+ Kelola Kategori</a>
        <a href="pages/peminjaman.php" class="btn btn-dark">📋 Lihat Peminjaman</a>
        <a href="pages/user.php" class="btn btn-dark">👥 Kelola User</a>
    </div>
</div>

<?php require_once '../admin/includes/footer.php'; ?>
