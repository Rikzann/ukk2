<?php
$pageTitle = 'Beranda';
require_once 'customer/includes/header.php';

// Buku terbaru
$sql_buku = "SELECT b.*, 
    GROUP_CONCAT(k.NamaKategori SEPARATOR ', ') as Kategori,
    COALESCE(AVG(u.Rating), 0) as AvgRating
    FROM buku b
    LEFT JOIN kategoribuku_relasi kr ON b.BukuID = kr.BukuID
    LEFT JOIN kategoribuku k ON kr.KategoriID = k.KategoriID
    LEFT JOIN ulasanbuku u ON b.BukuID = u.BukuID
    GROUP BY b.BukuID
    ORDER BY b.BukuID DESC
    LIMIT 8";
$result_buku = $conn->query($sql_buku);

// Kategori
$sql_kat = "SELECT *, (SELECT COUNT(*) FROM kategoribuku_relasi WHERE KategoriID = kategoribuku.KategoriID) as jumlah FROM kategoribuku LIMIT 8";
$result_kat = $conn->query($sql_kat);

// Stats
$total_buku = $conn->query("SELECT COUNT(*) as c FROM buku")->fetch_assoc()['c'];
$total_user = $conn->query("SELECT COUNT(*) as c FROM user WHERE Role='customer'")->fetch_assoc()['c'];
$total_pinjam = $conn->query("SELECT COUNT(*) as c FROM peminjaman")->fetch_assoc()['c'];
?>

<!-- HERO -->
<section class="hero">
    <div class="hero-content">
        <h1>Temukan Dunia Baru<br>di Setiap <em>Halaman</em></h1>
        <p>MyBooks adalah perpustakaan digital Anda. Jelajahi ribuan judul buku, pinjam dengan mudah, dan bangun koleksi pribadi Anda sendiri.</p>
        <div class="hero-btns">
            <a href="customer/pages/katalog.php" class="btn btn-primary">📚 Jelajahi Katalog</a>
            <?php if (!isLoggedIn()): ?>
            <a href="register.php" class="btn btn-outline">✨ Daftar Gratis</a>
            <?php endif; ?>
        </div>
        <div style="display:flex;gap:2.5rem;margin-top:3rem;">
            <div>
                <div style="font-family:'Playfair Display',serif;font-size:2rem;color:var(--amber-light);font-weight:900"><?= $total_buku ?>+</div>
                <div style="color:rgba(255,255,255,.6);font-size:.85rem">Koleksi Buku</div>
            </div>
            <div>
                <div style="font-family:'Playfair Display',serif;font-size:2rem;color:var(--amber-light);font-weight:900"><?= $total_user ?>+</div>
                <div style="color:rgba(255,255,255,.6);font-size:.85rem">Pembaca Aktif</div>
            </div>
            <div>
                <div style="font-family:'Playfair Display',serif;font-size:2rem;color:var(--amber-light);font-weight:900"><?= $total_pinjam ?>+</div>
                <div style="color:rgba(255,255,255,.6);font-size:.85rem">Buku Dipinjam</div>
            </div>
        </div>
    </div>
</section>

<!-- KATEGORI -->
<section class="section" style="padding-bottom:0">
    <div class="container">
        <h2 class="section-title">Kategori Buku</h2>
        <p class="section-sub">Temukan buku berdasarkan genre favorit Anda</p>
        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(140px,1fr));gap:1rem">
            <?php
            $icons = ['📖','📝','🔬','⚔️','👤','💡','🌙','🎭'];
            $i = 0;
            if ($result_kat && $result_kat->num_rows > 0):
                while ($kat = $result_kat->fetch_assoc()):
            ?>
            <a href="customer/pages/katalog.php?kategori=<?= $kat['KategoriID'] ?>" 
               style="background:#fff;border-radius:12px;padding:1.25rem;text-align:center;text-decoration:none;box-shadow:0 2px 12px var(--shadow);transition:all .2s;display:block;border:2px solid var(--border)"
               onmouseover="this.style.borderColor='var(--amber)';this.style.transform='translateY(-4px)'"
               onmouseout="this.style.borderColor='var(--border)';this.style.transform='translateY(0)'">
                <div style="font-size:2rem;margin-bottom:.5rem"><?= $icons[$i % count($icons)] ?></div>
                <div style="font-weight:700;color:var(--brown-deep);font-size:.9rem"><?= htmlspecialchars($kat['NamaKategori']) ?></div>
                <div style="color:var(--text-light);font-size:.75rem;margin-top:.25rem"><?= $kat['jumlah'] ?> buku</div>
            </a>
            <?php $i++; endwhile; endif; ?>
        </div>
    </div>
</section>

<!-- BUKU TERBARU -->
<section class="section">
    <div class="container">
        <div class="page-header">
            <div>
                <h2 class="section-title">Buku Terbaru</h2>
                <p class="section-sub">Koleksi buku yang baru ditambahkan</p>
            </div>
            <a href="customer/pages/katalog.php" class="btn btn-dark">Lihat Semua →</a>
        </div>
        <div class="books-grid">
            <?php
            if ($result_buku && $result_buku->num_rows > 0):
                while ($buku = $result_buku->fetch_assoc()):
            ?>
            <div class="book-card" onclick="window.location='customer/pages/detail_buku.php?id=<?= $buku['BukuID'] ?>'">
                <?= bookCover($buku['CoverBuku'] ?? '', $buku['Judul'], 'small') ?>
                <div class="book-info">
                    <h3><?= htmlspecialchars($buku['Judul']) ?></h3>
                    <div class="book-author"><?= htmlspecialchars($buku['Penulis']) ?></div>
                    <?php if ($buku['Kategori']): ?>
                        <span class="book-category"><?= htmlspecialchars(explode(', ', $buku['Kategori'])[0]) ?></span>
                    <?php endif; ?>
                    <div class="book-rating"><?= starRating(round($buku['AvgRating'])) ?> <small style="color:var(--text-light)">(<?= number_format($buku['AvgRating'], 1) ?>)</small></div>
                    <div class="book-stok <?= $buku['Stok'] <= 0 ? 'habis' : '' ?>">
                        <?= $buku['Stok'] > 0 ? '✔ Tersedia (' . $buku['Stok'] . ')' : '✘ Stok Habis' ?>
                    </div>
                </div>
                <div class="book-actions">
                    <a href="customer/pages/detail_buku.php?id=<?= $buku['BukuID'] ?>" class="btn btn-primary btn-sm" style="flex:1;justify-content:center" onclick="event.stopPropagation()">Detail</a>
                    <?php if (isLoggedIn()): ?>
                    <form method="POST" action="customer/pages/koleksi.php" onclick="event.stopPropagation()">
                        <input type="hidden" name="buku_id" value="<?= $buku['BukuID'] ?>">
                        <input type="hidden" name="action" value="add">
                        <button type="submit" class="btn btn-outline btn-sm" style="border-color:var(--border);color:var(--text-mid)">♡</button>
                    </form>
                    <?php endif; ?>
                </div>
            </div>
            <?php endwhile; else: ?>
            <div class="empty-state" style="grid-column:1/-1">
                <div class="icon">📭</div>
                <h3>Belum ada buku</h3>
                <p>Admin belum menambahkan buku apapun.</p>
            </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- FITUR -->
<section class="section" style="background:var(--brown-deep);margin-top:0">
    <div class="container">
        <h2 class="section-title" style="color:var(--amber-light)">Mengapa MyBooks?</h2>
        <p class="section-sub" style="color:rgba(255,255,255,.6)">Semua yang Anda butuhkan dalam satu platform</p>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:1.5rem;margin-top:1rem">
            <?php 
            $fitur = [
                ['📚', 'Katalog Lengkap', 'Ribuan judul buku dari berbagai genre dan kategori'],
                ['🔖', 'Koleksi Pribadi', 'Simpan buku favorit di koleksi pribadi Anda'],
                ['📋', 'Peminjaman Mudah', 'Proses peminjaman cepat dan mudah, langsung online'],
                ['⭐', 'Ulasan & Rating', 'Bagikan pendapat Anda dan baca ulasan dari pembaca lain'],
            ];
            foreach ($fitur as $f): ?>
            <div style="background:rgba(255,255,255,.06);border-radius:12px;padding:1.75rem;border:1px solid rgba(255,255,255,.08)">
                <div style="font-size:2rem;margin-bottom:1rem"><?= $f[0] ?></div>
                <h3 style="font-family:'Playfair Display',serif;color:#fff;margin-bottom:.5rem"><?= $f[1] ?></h3>
                <p style="color:rgba(255,255,255,.55);font-size:.88rem;line-height:1.6"><?= $f[2] ?></p>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php require_once 'customer/includes/footer.php'; ?>
