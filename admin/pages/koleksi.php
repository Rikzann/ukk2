<?php
$pageTitle = 'Koleksi Pribadi';
require_once '../../admin/includes/header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kid = intval($_POST['koleksi_id'] ?? 0);
    if ($_POST['action'] === 'hapus' && $kid) {
        $conn->query("DELETE FROM koleksipribadi WHERE KoleksiID=$kid");
        alert('success', 'Data koleksi dihapus!');
    }
    header("Location: koleksi.php");
    exit();
}

$search = sanitize($_GET['q'] ?? '');
$where  = $search ? "WHERE (u.NamaLengkap LIKE '%$search%' OR b.Judul LIKE '%$search%')" : '';

$result = $conn->query("SELECT k.*, u.NamaLengkap, u.Email, b.Judul, b.Penulis FROM koleksipribadi k JOIN user u ON k.UserID=u.UserID JOIN buku b ON k.BukuID=b.BukuID $where ORDER BY k.TanggalDitambah DESC");

// Stats
$total_koleksi = $conn->query("SELECT COUNT(*) as c FROM koleksipribadi")->fetch_assoc()['c'];
$popular = $conn->query("SELECT b.Judul, COUNT(k.KoleksiID) as total FROM koleksipribadi k JOIN buku b ON k.BukuID=b.BukuID GROUP BY k.BukuID ORDER BY total DESC LIMIT 3");
?>

<div class="page-header">
    <h2>Koleksi Pribadi Member</h2>
    <span class="badge badge-info">Total: <?= $total_koleksi ?> koleksi</span>
</div>

<!-- Popular Books -->
<div class="card mb-3" style="padding:1.5rem">
    <h3 style="font-family:'Playfair Display',serif;color:var(--brown-deep);margin-bottom:1rem">🔥 Buku Paling Banyak Dikoleksi</h3>
    <div style="display:flex;gap:1rem;flex-wrap:wrap">
        <?php while ($p = $popular->fetch_assoc()): ?>
        <div style="background:var(--cream);border-radius:8px;padding:.75rem 1rem;border:2px solid var(--border)">
            <strong style="color:var(--brown-deep)"><?= htmlspecialchars($p['Judul']) ?></strong>
            <span class="badge badge-warning" style="margin-left:.5rem"><?= $p['total'] ?>x</span>
        </div>
        <?php endwhile; ?>
    </div>
</div>

<form method="GET" class="search-wrap" style="max-width:360px;margin-bottom:1.5rem">
    <input type="text" name="q" placeholder="Cari nama member atau buku..." value="<?= htmlspecialchars($search) ?>">
    <button type="submit">🔍</button>
</form>

<div class="table-wrap">
    <table>
        <thead>
            <tr><th>#</th><th>Member</th><th>Buku</th><th>Penulis</th><th>Tgl Ditambah</th><th>Aksi</th></tr>
        </thead>
        <tbody>
        <?php $no=1; while ($k = $result->fetch_assoc()): ?>
            <tr>
                <td><?= $no++ ?></td>
                <td>
                    <strong><?= htmlspecialchars($k['NamaLengkap']) ?></strong><br>
                    <small style="color:var(--text-light)"><?= htmlspecialchars($k['Email']) ?></small>
                </td>
                <td><?= htmlspecialchars($k['Judul']) ?></td>
                <td><?= htmlspecialchars($k['Penulis']) ?></td>
                <td><small><?= formatDate($k['TanggalDitambah']) ?></small></td>
                <td>
                    <form method="POST" onsubmit="return confirm('Hapus koleksi ini?')">
                        <input type="hidden" name="action" value="hapus">
                        <input type="hidden" name="koleksi_id" value="<?= $k['KoleksiID'] ?>">
                        <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                    </form>
                </td>
            </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
</div>

<?php require_once '../../admin/includes/footer.php'; ?>
