<?php
$pageTitle = 'Katalog Buku';
require_once '../../customer/includes/header.php';

$search   = sanitize($_GET['q'] ?? '');
$kategori = intval($_GET['kategori'] ?? 0);
$page     = max(1, intval($_GET['page'] ?? 1));
$per_page = 12;
$offset   = ($page - 1) * $per_page;

// Build query
$where = "WHERE 1=1";
$params = [];
$types  = '';

if ($search) {
    $where .= " AND (b.Judul LIKE ? OR b.Penulis LIKE ? OR b.Penerbit LIKE ?)";
    $s = "%$search%";
    $params = array_merge($params, [$s, $s, $s]);
    $types .= 'sss';
}
if ($kategori) {
    $where .= " AND kr.KategoriID = ?";
    $params[] = $kategori;
    $types .= 'i';
}

$count_sql = "SELECT COUNT(DISTINCT b.BukuID) as total FROM buku b LEFT JOIN kategoribuku_relasi kr ON b.BukuID = kr.BukuID $where";
$stmt_c = $conn->prepare($count_sql);
if ($types) $stmt_c->bind_param($types, ...$params);
$stmt_c->execute();
$total_rows = $stmt_c->get_result()->fetch_assoc()['total'];
$total_pages = ceil($total_rows / $per_page);

$sql = "SELECT b.*, 
        GROUP_CONCAT(DISTINCT k.NamaKategori SEPARATOR ', ') as Kategori,
        COALESCE(AVG(u.Rating), 0) as AvgRating,
        COUNT(DISTINCT u.UlasanID) as JumlahUlasan
        FROM buku b
        LEFT JOIN kategoribuku_relasi kr ON b.BukuID = kr.BukuID
        LEFT JOIN kategoribuku k ON kr.KategoriID = k.KategoriID
        LEFT JOIN ulasanbuku u ON b.BukuID = u.BukuID
        $where
        GROUP BY b.BukuID
        ORDER BY b.BukuID DESC
        LIMIT ? OFFSET ?";

$params[] = $per_page;
$params[] = $offset;
$types .= 'ii';
$stmt = $conn->prepare($sql);
if ($types) $stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();

// Kategori list
$result_kat = $conn->query("SELECT * FROM kategoribuku ORDER BY NamaKategori");
?>

<section class="section">
<div class="container">
    <h2 class="section-title">Katalog Buku</h2>
    <p class="section-sub">Temukan buku yang ingin Anda baca</p>

    <!-- Search -->
    <form method="GET" class="search-wrap">
        <input type="text" name="q" placeholder="Cari judul, penulis, penerbit..." value="<?= htmlspecialchars($search) ?>">
        <?php if ($kategori): ?><input type="hidden" name="kategori" value="<?= $kategori ?>"><?php endif; ?>
        <button type="submit">🔍</button>
    </form>

    <!-- Kategori Filter -->
    <div class="categories-bar">
        <a href="katalog.php<?= $search ? '?q='.urlencode($search) : '' ?>" 
           class="cat-chip <?= !$kategori ? 'active' : '' ?>">Semua</a>
        <?php while ($kat = $result_kat->fetch_assoc()): ?>
        <a href="katalog.php?kategori=<?= $kat['KategoriID'] ?><?= $search ? '&q='.urlencode($search) : '' ?>" 
           class="cat-chip <?= $kategori == $kat['KategoriID'] ? 'active' : '' ?>">
            <?= htmlspecialchars($kat['NamaKategori']) ?>
        </a>
        <?php endwhile; ?>
    </div>

    <p style="color:var(--text-light);margin-bottom:1.5rem;font-size:.9rem">
        Menampilkan <?= $total_rows ?> buku <?= $search ? "untuk \"$search\"" : '' ?> <?= $kategori ? '(difilter)' : '' ?>
    </p>

    <!-- Grid -->
    <?php if ($result->num_rows > 0): ?>
    <div class="books-grid">
        <?php while ($buku = $result->fetch_assoc()): ?>
        <div class="book-card">
            <div class="book-cover-placeholder" onclick="window.location='detail_buku.php?id=<?= $buku['BukuID'] ?>'" style="cursor:pointer">
                <?= bookCover($buku['CoverBuku'] ?? '', $buku['Judul'], 'small') ?>
            </div>
            <div class="book-info">
                <h3><?= htmlspecialchars($buku['Judul']) ?></h3>
                <div class="book-author">oleh <?= htmlspecialchars($buku['Penulis']) ?></div>
                <?php if ($buku['Kategori']): ?>
                    <span class="book-category"><?= htmlspecialchars(explode(', ', $buku['Kategori'])[0]) ?></span>
                <?php endif; ?>
                <div class="book-rating">
                    <?= starRating(round($buku['AvgRating'])) ?>
                    <small style="color:var(--text-light)">(<?= $buku['JumlahUlasan'] ?> ulasan)</small>
                </div>
                <div class="book-stok <?= $buku['Stok'] <= 0 ? 'habis' : '' ?>">
                    <?= $buku['Stok'] > 0 ? '✔ Tersedia (' . $buku['Stok'] . ')' : '✘ Stok Habis' ?>
                </div>
            </div>
            <div class="book-actions">
                <a href="detail_buku.php?id=<?= $buku['BukuID'] ?>" class="btn btn-primary btn-sm" style="flex:1;justify-content:center">Detail</a>
                <?php if (isLoggedIn()): ?>
                <form method="POST" action="koleksi.php">
                    <input type="hidden" name="buku_id" value="<?= $buku['BukuID'] ?>">
                    <input type="hidden" name="action" value="add">
                    <button type="submit" class="btn btn-sm" style="border:2px solid var(--border);background:#fff;color:var(--text-mid);cursor:pointer" title="Tambah ke Koleksi">♡</button>
                </form>
                <?php endif; ?>
            </div>
        </div>
        <?php endwhile; ?>
    </div>

    <!-- Pagination -->
    <?php if ($total_pages > 1): ?>
    <div class="pagination">
        <?php for ($p = 1; $p <= $total_pages; $p++): ?>
        <a href="?page=<?= $p ?><?= $search ? '&q='.urlencode($search) : '' ?><?= $kategori ? '&kategori='.$kategori : '' ?>" 
           class="<?= $p == $page ? 'active' : '' ?>"><?= $p ?></a>
        <?php endfor; ?>
    </div>
    <?php endif; ?>

    <?php else: ?>
    <div class="empty-state">
        <div class="icon">📭</div>
        <h3>Buku tidak ditemukan</h3>
        <p>Coba kata kunci lain atau pilih kategori yang berbeda.</p>
        <a href="katalog.php" class="btn btn-dark mt-2">Reset Filter</a>
    </div>
    <?php endif; ?>
</div>
</section>

<?php require_once '../../customer/includes/footer.php'; ?>
