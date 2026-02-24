<?php
$pageTitle = 'Ulasan Buku';
require_once '../../admin/includes/header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $uid_r = intval($_POST['ulasan_id'] ?? 0);
    if ($_POST['action'] === 'hapus' && $uid_r) {
        $conn->query("DELETE FROM ulasanbuku WHERE UlasanID=$uid_r");
        alert('success', 'Ulasan dihapus!');
    }
    header("Location: ulasan.php");
    exit();
}

$filter_rating = intval($_GET['rating'] ?? 0);
$where = $filter_rating ? "WHERE u.Rating=$filter_rating" : '';

$result = $conn->query("SELECT u.*, us.NamaLengkap, us.Email, b.Judul FROM ulasanbuku u JOIN user us ON u.UserID=us.UserID JOIN buku b ON u.BukuID=b.BukuID $where ORDER BY u.CreatedAt DESC");

// Avg rating per book
$avg_result = $conn->query("SELECT b.Judul, AVG(u.Rating) as Avg, COUNT(u.UlasanID) as Total FROM ulasanbuku u JOIN buku b ON u.BukuID=b.BukuID GROUP BY u.BukuID ORDER BY Avg DESC LIMIT 5");
?>

<div class="page-header">
    <h2>Manajemen Ulasan Buku</h2>
</div>

<!-- Top Rated -->
<div class="card mb-3" style="padding:1.5rem">
    <h3 style="font-family:'Playfair Display',serif;color:var(--brown-deep);margin-bottom:1rem">📊 Top Buku Berdasarkan Rating</h3>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:1rem">
        <?php while ($avg = $avg_result->fetch_assoc()): ?>
        <div style="background:var(--cream);border-radius:8px;padding:1rem;border:2px solid var(--border)">
            <div style="font-size:.85rem;font-weight:700;color:var(--brown-deep);margin-bottom:.25rem"><?= htmlspecialchars($avg['Judul']) ?></div>
            <div style="color:var(--amber);font-size:1rem"><?= starRating(round($avg['Avg'])) ?></div>
            <div style="font-size:.78rem;color:var(--text-light)"><?= number_format($avg['Avg'], 1) ?>/5 · <?= $avg['Total'] ?> ulasan</div>
        </div>
        <?php endwhile; ?>
    </div>
</div>

<!-- Filter by rating -->
<div style="display:flex;gap:.5rem;margin-bottom:1.5rem;flex-wrap:wrap">
    <a href="ulasan.php" class="cat-chip <?= !$filter_rating ? 'active' : '' ?>">Semua</a>
    <?php for ($i=5;$i>=1;$i--): ?>
    <a href="ulasan.php?rating=<?= $i ?>" class="cat-chip <?= $filter_rating==$i ? 'active' : '' ?>"><?= str_repeat('★', $i) ?></a>
    <?php endfor; ?>
</div>

<div class="table-wrap">
    <table>
        <thead>
            <tr><th>#</th><th>Member</th><th>Buku</th><th>Rating</th><th>Ulasan</th><th>Tanggal</th><th>Aksi</th></tr>
        </thead>
        <tbody>
        <?php $no=1; while ($u = $result->fetch_assoc()): ?>
            <tr>
                <td><?= $no++ ?></td>
                <td>
                    <strong><?= htmlspecialchars($u['NamaLengkap']) ?></strong><br>
                    <small style="color:var(--text-light)"><?= htmlspecialchars($u['Email']) ?></small>
                </td>
                <td><?= htmlspecialchars($u['Judul']) ?></td>
                <td style="color:var(--amber);font-size:1rem"><?= starRating($u['Rating']) ?></td>
                <td style="max-width:200px;font-size:.85rem;color:var(--text-mid)"><?= htmlspecialchars(substr($u['Ulasan'], 0, 100)) . (strlen($u['Ulasan']) > 100 ? '...' : '') ?></td>
                <td><small><?= formatDate($u['CreatedAt']) ?></small></td>
                <td>
                    <form method="POST" onsubmit="return confirm('Hapus ulasan ini?')">
                        <input type="hidden" name="action" value="hapus">
                        <input type="hidden" name="ulasan_id" value="<?= $u['UlasanID'] ?>">
                        <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                    </form>
                </td>
            </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
</div>

<?php require_once '../../admin/includes/footer.php'; ?>
