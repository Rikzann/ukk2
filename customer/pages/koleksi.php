<?php
$pageTitle = 'Koleksi Pribadi';
require_once '../../customer/includes/header.php';

if (!isLoggedIn()) redirect('login.php');

$uid = $_SESSION['user_id'];

// Handle add/remove
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $buku_id = intval($_POST['buku_id'] ?? 0);
    $action  = $_POST['action'] ?? '';
    
    if ($action === 'add' && $buku_id) {
        $chk = $conn->prepare("SELECT KoleksiID FROM koleksipribadi WHERE UserID=? AND BukuID=?");
        $chk->bind_param("ii", $uid, $buku_id);
        $chk->execute();
        if ($chk->get_result()->num_rows === 0) {
            $st = $conn->prepare("INSERT INTO koleksipribadi (UserID, BukuID) VALUES (?,?)");
            $st->bind_param("ii", $uid, $buku_id);
            $st->execute();
            alert('success', 'Buku ditambahkan ke koleksi!');
        } else {
            alert('error', 'Buku sudah ada di koleksi!');
        }
    } elseif ($action === 'remove' && $buku_id) {
        $st = $conn->prepare("DELETE FROM koleksipribadi WHERE UserID=? AND BukuID=?");
        $st->bind_param("ii", $uid, $buku_id);
        $st->execute();
        alert('success', 'Buku dihapus dari koleksi!');
    }
    header("Location: koleksi.php");
    exit();
}

// Get collection
$result = $conn->prepare("SELECT k.*, b.Judul, b.Penulis, b.TahunTerbit, b.Stok, b.CoverBuku,
    GROUP_CONCAT(DISTINCT kat.NamaKategori SEPARATOR ', ') as Kategori,
    COALESCE(AVG(u.Rating), 0) as AvgRating
    FROM koleksipribadi k
    JOIN buku b ON k.BukuID = b.BukuID
    LEFT JOIN kategoribuku_relasi kr ON b.BukuID = kr.BukuID
    LEFT JOIN kategoribuku kat ON kr.KategoriID = kat.KategoriID
    LEFT JOIN ulasanbuku u ON b.BukuID = u.BukuID
    WHERE k.UserID = ?
    GROUP BY k.KoleksiID
    ORDER BY k.TanggalDitambah DESC");
$result->bind_param("i", $uid);
$result->execute();
$koleksi = $result->get_result();
?>

<section class="section">
<div class="container">
    <div class="page-header">
        <div>
            <h2 class="section-title">Koleksi Pribadi Saya</h2>
            <p class="section-sub">Buku-buku yang sudah Anda simpan</p>
        </div>
        <a href="katalog.php" class="btn btn-dark">+ Tambah dari Katalog</a>
    </div>

    <?php showAlert(); ?>

    <?php if ($koleksi->num_rows > 0): ?>
    <div class="books-grid">
        <?php while ($item = $koleksi->fetch_assoc()): ?>
        <div class="book-card">
            <div class="book-cover-placeholder" onclick="window.location='detail_buku.php?id=<?= $item['BukuID'] ?>'" style="cursor:pointer">
                <?= bookCover($item['CoverBuku'] ?? '', $item['Judul'], 'small') ?>
            </div>
            <div class="book-info">
                <h3><?= htmlspecialchars($item['Judul']) ?></h3>
                <div class="book-author">oleh <?= htmlspecialchars($item['Penulis']) ?></div>
                <?php if ($item['Kategori']): ?>
                <span class="book-category"><?= htmlspecialchars(explode(', ', $item['Kategori'])[0]) ?></span>
                <?php endif; ?>
                <div class="book-rating"><?= starRating(round($item['AvgRating'])) ?></div>
                <div style="color:var(--text-light);font-size:.78rem;margin-top:.25rem">
                    Ditambahkan <?= formatDate($item['TanggalDitambah']) ?>
                </div>
            </div>
            <div class="book-actions">
                <a href="detail_buku.php?id=<?= $item['BukuID'] ?>" class="btn btn-primary btn-sm" style="flex:1;justify-content:center">Detail</a>
                <form method="POST" onsubmit="return confirm('Hapus dari koleksi?')">
                    <input type="hidden" name="buku_id" value="<?= $item['BukuID'] ?>">
                    <input type="hidden" name="action" value="remove">
                    <button type="submit" class="btn btn-danger btn-sm">✕</button>
                </form>
            </div>
        </div>
        <?php endwhile; ?>
    </div>
    <?php else: ?>
    <div class="empty-state">
        <div class="icon">🔖</div>
        <h3>Koleksi kosong</h3>
        <p>Anda belum menyimpan buku apapun. Jelajahi katalog dan tambahkan buku favorit Anda!</p>
        <a href="katalog.php" class="btn btn-primary mt-2">Jelajahi Katalog</a>
    </div>
    <?php endif; ?>
</div>
</section>

<?php require_once '../../customer/includes/footer.php'; ?>
