<?php
$pageTitle = 'Detail Buku';
require_once '../../customer/includes/header.php';

$id = intval($_GET['id'] ?? 0);
if (!$id) redirect('customer/pages/katalog.php');

// Get book
$stmt = $conn->prepare("SELECT b.*, 
    GROUP_CONCAT(DISTINCT k.NamaKategori SEPARATOR ', ') as Kategori,
    GROUP_CONCAT(DISTINCT kr.KategoriID SEPARATOR ',') as KategoriIDs,
    COALESCE(AVG(u.Rating), 0) as AvgRating,
    COUNT(DISTINCT u.UlasanID) as JumlahUlasan
    FROM buku b
    LEFT JOIN kategoribuku_relasi kr ON b.BukuID = kr.BukuID
    LEFT JOIN kategoribuku k ON kr.KategoriID = k.KategoriID
    LEFT JOIN ulasanbuku u ON b.BukuID = u.BukuID
    WHERE b.BukuID = ?
    GROUP BY b.BukuID");
$stmt->bind_param("i", $id);
$stmt->execute();
$buku = $stmt->get_result()->fetch_assoc();

if (!$buku) {
    echo "<div class='container section'><div class='empty-state'><div class='icon'>📭</div><h3>Buku tidak ditemukan</h3><a href='katalog.php' class='btn btn-dark mt-2'>← Kembali</a></div></div>";
    require_once '../../customer/includes/footer.php';
    exit();
}

// Get reviews
$ulasan_result = $conn->prepare("SELECT u.*, us.NamaLengkap, us.Username FROM ulasanbuku u JOIN user us ON u.UserID = us.UserID WHERE u.BukuID = ? ORDER BY u.CreatedAt DESC");
$ulasan_result->bind_param("i", $id);
$ulasan_result->execute();
$ulasan_list = $ulasan_result->get_result();

// Check if user already reviewed
$sudah_ulasan = false;
$sudah_koleksi = false;
$sudah_pinjam = false;
if (isLoggedIn()) {
    $uid = $_SESSION['user_id'];
    $r = $conn->prepare("SELECT UlasanID FROM ulasanbuku WHERE BukuID=? AND UserID=?");
    $r->bind_param("ii", $id, $uid);
    $r->execute();
    $sudah_ulasan = $r->get_result()->num_rows > 0;

    $k = $conn->prepare("SELECT KoleksiID FROM koleksipribadi WHERE BukuID=? AND UserID=?");
    $k->bind_param("ii", $id, $uid);
    $k->execute();
    $sudah_koleksi = $k->get_result()->num_rows > 0;

    $p = $conn->prepare("SELECT PeminjamanID FROM peminjaman WHERE BukuID=? AND UserID=? AND StatusPeminjaman='Dipinjam'");
    $p->bind_param("ii", $id, $uid);
    $p->execute();
    $sudah_pinjam = $p->get_result()->num_rows > 0;
}

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isLoggedIn()) {
    $action = $_POST['action'] ?? '';
    $uid = $_SESSION['user_id'];

    if ($action === 'ulasan') {
        if (!$sudah_ulasan) {
            $teks = sanitize($_POST['ulasan'] ?? '');
            $rating = intval($_POST['rating'] ?? 0);
            if ($rating >= 1 && $rating <= 5 && $teks) {
                $st = $conn->prepare("INSERT INTO ulasanbuku (UserID, BukuID, Ulasan, Rating) VALUES (?,?,?,?)");
                $st->bind_param("iisi", $uid, $id, $teks, $rating);
                $st->execute();
                alert('success', 'Ulasan berhasil ditambahkan!');
            } else {
                alert('error', 'Rating dan ulasan wajib diisi!');
            }
        }
        header("Location: detail_buku.php?id=$id");
        exit();
    }

    if ($action === 'koleksi') {
        if (!$sudah_koleksi) {
            $st = $conn->prepare("INSERT INTO koleksipribadi (UserID, BukuID) VALUES (?,?)");
            $st->bind_param("ii", $uid, $id);
            $st->execute();
            alert('success', 'Buku ditambahkan ke koleksi!');
        } else {
            alert('error', 'Buku sudah ada di koleksi Anda!');
        }
        header("Location: detail_buku.php?id=$id");
        exit();
    }

    if ($action === 'pinjam') {
        if ($buku['Stok'] <= 0) {
            alert('error', 'Stok buku habis!');
        } elseif ($sudah_pinjam) {
            alert('error', 'Anda sudah meminjam buku ini!');
        } else {
            $tgl_pinjam = date('Y-m-d');
            $tgl_kembali = date('Y-m-d', strtotime('+14 days'));
            $st = $conn->prepare("INSERT INTO peminjaman (UserID, BukuID, TanggalPeminjaman, TanggalPengembalian, StatusPeminjaman) VALUES (?,?,?,?,'Dipinjam')");
            $st->bind_param("iiss", $uid, $id, $tgl_pinjam, $tgl_kembali);
            if ($st->execute()) {
                $conn->query("UPDATE buku SET Stok = Stok - 1 WHERE BukuID = $id");
                alert('success', 'Buku berhasil dipinjam! Harap dikembalikan sebelum ' . formatDate($tgl_kembali));
            }
        }
        header("Location: detail_buku.php?id=$id");
        exit();
    }
}

$pageTitle = htmlspecialchars($buku['Judul']);
?>

<section class="section">
<div class="container">
    <?php showAlert(); ?>
    
    <a href="katalog.php" style="color:var(--amber);text-decoration:none;font-weight:600">← Kembali ke Katalog</a>
    
    <div class="book-detail mt-3">
        <!-- Cover -->
        <div>
            <div class="book-detail-cover">
                <?= bookCover($buku['CoverBuku'] ?? '', $buku['Judul'], 'large') ?>
            </div>

            <?php if (isLoggedIn()): ?>
            <div style="margin-top:1rem;display:flex;flex-direction:column;gap:.75rem">
                <?php if ($buku['Stok'] > 0 && !$sudah_pinjam): ?>
                <form method="POST">
                    <input type="hidden" name="action" value="pinjam">
                    <button type="submit" class="btn btn-primary w-full" style="justify-content:center">📋 Pinjam Sekarang</button>
                </form>
                <?php elseif ($sudah_pinjam): ?>
                <div class="btn" style="background:#d4edda;color:#155724;justify-content:center;cursor:default">✔ Sedang Dipinjam</div>
                <?php else: ?>
                <div class="btn" style="background:#f8d7da;color:#721c24;justify-content:center;cursor:default">✘ Stok Habis</div>
                <?php endif; ?>

                <?php if (!$sudah_koleksi): ?>
                <form method="POST">
                    <input type="hidden" name="action" value="koleksi">
                    <button type="submit" class="btn btn-outline btn-dark w-full" style="justify-content:center">♡ Tambah ke Koleksi</button>
                </form>
                <?php else: ?>
                <div class="btn" style="background:#fff0cc;color:#856404;justify-content:center;cursor:default">♥ Sudah di Koleksi</div>
                <?php endif; ?>
            </div>
            <?php else: ?>
            <div style="margin-top:1rem">
                <a href="../../login.php" class="btn btn-primary w-full" style="justify-content:center">Masuk untuk Meminjam</a>
            </div>
            <?php endif; ?>
        </div>

        <!-- Info -->
        <div>
            <h1 style="font-family:'Playfair Display',serif;font-size:2rem;color:var(--brown-deep);margin-bottom:.5rem">
                <?= htmlspecialchars($buku['Judul']) ?>
            </h1>
            <p style="font-size:1.1rem;color:var(--text-mid);margin-bottom:1rem">oleh <strong><?= htmlspecialchars($buku['Penulis']) ?></strong></p>

            <div style="display:flex;align-items:center;gap:.75rem;margin-bottom:1.25rem;flex-wrap:wrap">
                <span style="font-size:1.3rem;color:var(--amber)"><?= starRating(round($buku['AvgRating'])) ?></span>
                <span style="color:var(--text-mid)"><?= number_format($buku['AvgRating'], 1) ?>/5.0 (<?= $buku['JumlahUlasan'] ?> ulasan)</span>
                <?php if ($buku['Stok'] > 0): ?>
                    <span class="badge badge-success">Tersedia (<?= $buku['Stok'] ?>)</span>
                <?php else: ?>
                    <span class="badge badge-danger">Stok Habis</span>
                <?php endif; ?>
            </div>

            <div class="book-meta">
                <?php if ($buku['Penerbit']): ?>
                <div class="book-meta-item"><strong>Penerbit:</strong> <?= htmlspecialchars($buku['Penerbit']) ?></div>
                <?php endif; ?>
                <?php if ($buku['TahunTerbit']): ?>
                <div class="book-meta-item"><strong>Tahun:</strong> <?= $buku['TahunTerbit'] ?></div>
                <?php endif; ?>
                <?php if ($buku['Kategori']): ?>
                <div class="book-meta-item"><strong>Kategori:</strong> <?= htmlspecialchars($buku['Kategori']) ?></div>
                <?php endif; ?>
            </div>

            <?php if ($buku['Deskripsi']): ?>
            <div style="margin-top:1.25rem">
                <h3 style="font-family:'Playfair Display',serif;color:var(--brown-deep);margin-bottom:.5rem">Deskripsi</h3>
                <p style="color:var(--text-mid);line-height:1.75;font-size:.95rem"><?= nl2br(htmlspecialchars($buku['Deskripsi'])) ?></p>
            </div>
            <?php endif; ?>

            <!-- ULASAN SECTION -->
            <div style="margin-top:2.5rem">
                <h3 style="font-family:'Playfair Display',serif;font-size:1.4rem;color:var(--brown-deep);margin-bottom:1.25rem">
                    Ulasan Pembaca (<?= $buku['JumlahUlasan'] ?>)
                </h3>

                <?php if (isLoggedIn() && !$sudah_ulasan): ?>
                <div class="card mb-3">
                    <h4 style="font-family:'Playfair Display',serif;color:var(--brown-mid);margin-bottom:1rem">Tulis Ulasan Anda</h4>
                    <form method="POST">
                        <input type="hidden" name="action" value="ulasan">
                        <div class="form-group">
                            <label>Rating</label>
                            <div class="star-select" id="starSelect">
                                <?php for ($s = 5; $s >= 1; $s--): ?>
                                <input type="radio" name="rating" id="star<?= $s ?>" value="<?= $s ?>">
                                <label for="star<?= $s ?>">★</label>
                                <?php endfor; ?>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Ulasan</label>
                            <textarea name="ulasan" class="form-control" placeholder="Bagaimana pendapat Anda tentang buku ini?" rows="4" required></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary">Kirim Ulasan</button>
                    </form>
                </div>
                <?php elseif (isLoggedIn() && $sudah_ulasan): ?>
                <div class="alert" style="background:var(--sage);margin-bottom:1rem">✔ Anda sudah memberikan ulasan untuk buku ini.</div>
                <?php endif; ?>

                <?php if ($ulasan_list->num_rows > 0): ?>
                <?php while ($ulasan = $ulasan_list->fetch_assoc()): ?>
                <div class="review-card">
                    <div class="review-header">
                        <div class="review-avatar"><?= strtoupper(substr($ulasan['NamaLengkap'] ?: $ulasan['Username'], 0, 1)) ?></div>
                        <div>
                            <strong style="color:var(--brown-deep)"><?= htmlspecialchars($ulasan['NamaLengkap'] ?: $ulasan['Username']) ?></strong>
                            <div class="review-stars"><?= starRating($ulasan['Rating']) ?> <small style="color:var(--text-light)"><?= formatDate($ulasan['CreatedAt']) ?></small></div>
                        </div>
                    </div>
                    <p class="review-text"><?= nl2br(htmlspecialchars($ulasan['Ulasan'])) ?></p>
                </div>
                <?php endwhile; ?>
                <?php else: ?>
                <div class="empty-state" style="padding:2rem 0">
                    <div class="icon">💬</div>
                    <p>Belum ada ulasan. Jadilah yang pertama!</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
</section>

<?php require_once '../../customer/includes/footer.php'; ?>
