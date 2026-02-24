<?php
$pageTitle = 'Manajemen Buku';
require_once '../../admin/includes/header.php';

$action = $_GET['action'] ?? '';
$edit_id = intval($_GET['id'] ?? 0);

// GET ALL KATEGORI
$all_kat = $conn->query("SELECT * FROM kategoribuku ORDER BY NamaKategori");
$kat_list = [];
while ($k = $all_kat->fetch_assoc()) $kat_list[] = $k;

// HANDLE FORM SUBMIT
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $judul        = sanitize($_POST['judul'] ?? '');
    $penulis      = sanitize($_POST['penulis'] ?? '');
    $penerbit     = sanitize($_POST['penerbit'] ?? '');
    $tahun        = intval($_POST['tahun'] ?? 0);
    $deskripsi    = sanitize($_POST['deskripsi'] ?? '');
    $stok         = intval($_POST['stok'] ?? 0);
    $kategori_ids = $_POST['kategori'] ?? [];
    $post_action  = $_POST['post_action'] ?? '';

    // Handle upload foto cover
    $cover_file = $_POST['cover_lama'] ?? 'default.jpg';
    if (!empty($_FILES['cover']['name'])) {
        $ext     = strtolower(pathinfo($_FILES['cover']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg','jpeg','png','webp','gif'];
        if (in_array($ext, $allowed)) {
            $upload_dir = $_SERVER['DOCUMENT_ROOT'] . '/MyBooks/uploads/books/';
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
            $new_name = 'buku_' . time() . '_' . rand(100,999) . '.' . $ext;
            if (move_uploaded_file($_FILES['cover']['tmp_name'], $upload_dir . $new_name)) {
                $cover_file = $new_name;
            }
        }
    }

    if (empty($judul) || empty($penulis)) {
        alert('error', 'Judul dan penulis wajib diisi!');
        header("Location: buku.php?action=" . ($post_action === 'tambah' ? 'tambah' : "edit&id=$edit_id"));
        exit();
    }

    if ($post_action === 'tambah') {
        $st = $conn->prepare("INSERT INTO buku (Judul, Penulis, Penerbit, TahunTerbit, Deskripsi, Stok, CoverBuku) VALUES (?,?,?,?,?,?,?)");
        $st->bind_param("sssisis", $judul, $penulis, $penerbit, $tahun, $deskripsi, $stok, $cover_file);
        $st->execute();
        $new_id = $conn->insert_id;
        foreach ($kategori_ids as $kid) {
            $kid = intval($kid);
            $sc = $conn->prepare("INSERT INTO kategoribuku_relasi (BukuID, KategoriID) VALUES (?,?)");
            $sc->bind_param("ii", $new_id, $kid);
            $sc->execute();
        }
        alert('success', 'Buku berhasil ditambahkan!');
        header("Location: buku.php");
    } elseif ($post_action === 'edit') {
        $bid = intval($_POST['buku_id']);
        $st = $conn->prepare("UPDATE buku SET Judul=?, Penulis=?, Penerbit=?, TahunTerbit=?, Deskripsi=?, Stok=?, CoverBuku=? WHERE BukuID=?");
        $st->bind_param("sssisisi", $judul, $penulis, $penerbit, $tahun, $deskripsi, $stok, $cover_file, $bid);
        $st->execute();
        $conn->query("DELETE FROM kategoribuku_relasi WHERE BukuID=$bid");
        foreach ($kategori_ids as $kid) {
            $kid = intval($kid);
            $sc = $conn->prepare("INSERT INTO kategoribuku_relasi (BukuID, KategoriID) VALUES (?,?)");
            $sc->bind_param("ii", $bid, $kid);
            $sc->execute();
        }
        alert('success', 'Buku berhasil diperbarui!');
        header("Location: buku.php");
    } elseif ($post_action === 'hapus') {
        $bid = intval($_POST['buku_id']);
        $conn->query("DELETE FROM buku WHERE BukuID=$bid");
        alert('success', 'Buku berhasil dihapus!');
        header("Location: buku.php");
    }
    exit();
}

// EDIT MODE
$edit_buku = null;
$edit_kat_ids = [];
if ($action === 'edit' && $edit_id) {
    $st = $conn->prepare("SELECT * FROM buku WHERE BukuID=?");
    $st->bind_param("i", $edit_id);
    $st->execute();
    $edit_buku = $st->get_result()->fetch_assoc();
    $kr = $conn->query("SELECT KategoriID FROM kategoribuku_relasi WHERE BukuID=$edit_id");
    while ($k = $kr->fetch_assoc()) $edit_kat_ids[] = $k['KategoriID'];
}

// GET ALL BOOKS
$search = sanitize($_GET['q'] ?? '');
$sql = "SELECT b.*, GROUP_CONCAT(k.NamaKategori SEPARATOR ', ') as Kategori
        FROM buku b
        LEFT JOIN kategoribuku_relasi kr ON b.BukuID = kr.BukuID
        LEFT JOIN kategoribuku k ON kr.KategoriID = k.KategoriID";
if ($search) $sql .= " WHERE b.Judul LIKE '%$search%' OR b.Penulis LIKE '%$search%'";
$sql .= " GROUP BY b.BukuID ORDER BY b.BukuID DESC";
$result = $conn->query($sql);
?>

<?php if ($action === 'tambah' || $action === 'edit'): ?>
<!-- FORM TAMBAH/EDIT -->
<div class="page-header">
    <h2><?= $action === 'edit' ? 'Edit Buku' : 'Tambah Buku Baru' ?></h2>
    <a href="buku.php" class="btn btn-dark btn-sm">← Kembali</a>
</div>

<div class="card" style="max-width:700px">
    <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="post_action" value="<?= $action === 'edit' ? 'edit' : 'tambah' ?>">
        <input type="hidden" name="cover_lama" value="<?= htmlspecialchars($edit_buku['CoverBuku'] ?? 'default.jpg') ?>">
        <?php if ($action === 'edit'): ?><input type="hidden" name="buku_id" value="<?= $edit_id ?>"><?php endif; ?>

        <div class="grid-2">
            <div class="form-group">
                <label>Judul Buku *</label>
                <input type="text" name="judul" class="form-control" value="<?= htmlspecialchars($edit_buku['Judul'] ?? '') ?>" required>
            </div>
            <div class="form-group">
                <label>Penulis *</label>
                <input type="text" name="penulis" class="form-control" value="<?= htmlspecialchars($edit_buku['Penulis'] ?? '') ?>" required>
            </div>
        </div>
        <div class="grid-2">
            <div class="form-group">
                <label>Penerbit</label>
                <input type="text" name="penerbit" class="form-control" value="<?= htmlspecialchars($edit_buku['Penerbit'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Tahun Terbit</label>
                <input type="number" name="tahun" class="form-control" value="<?= $edit_buku['TahunTerbit'] ?? date('Y') ?>" min="1000" max="<?= date('Y') ?>">
            </div>
        </div>
        <div class="form-group">
            <label>Stok</label>
            <input type="number" name="stok" class="form-control" value="<?= $edit_buku['Stok'] ?? 0 ?>" min="0">
        </div>
        <div class="form-group">
            <label>Deskripsi</label>
            <textarea name="deskripsi" class="form-control" rows="4"><?= htmlspecialchars($edit_buku['Deskripsi'] ?? '') ?></textarea>
        </div>

        <!-- UPLOAD FOTO -->
        <div class="form-group">
            <label>📷 Cover Buku (Foto)</label>
            <div style="display:flex;align-items:flex-start;gap:1rem;flex-wrap:wrap">
                <!-- Preview -->
                <div id="coverPreviewWrap" style="width:120px;height:160px;border-radius:8px;overflow:hidden;border:2px solid var(--border);flex-shrink:0">
                    <?php 
                    $existingCover = $edit_buku['CoverBuku'] ?? 'default.jpg';
                    $coverPath = $_SERVER['DOCUMENT_ROOT'] . '/MyBooks/uploads/books/' . $existingCover;
                    if ($existingCover && $existingCover !== 'default.jpg' && file_exists($coverPath)): ?>
                        <img id="coverPreview" src="<?= BASE_URL ?>uploads/books/<?= htmlspecialchars($existingCover) ?>" 
                             style="width:100%;height:100%;object-fit:cover">
                    <?php else: ?>
                        <div id="coverPreview" style="width:100%;height:100%;background:linear-gradient(135deg,#d4b896,#b8916d);display:flex;align-items:center;justify-content:center;font-size:2.5rem">📚</div>
                    <?php endif; ?>
                </div>
                <div style="flex:1">
                    <input type="file" name="cover" id="coverInput" accept="image/*" 
                           style="display:none"
                           onchange="previewCover(this)">
                    <button type="button" onclick="document.getElementById('coverInput').click()" 
                            class="btn btn-dark btn-sm" style="margin-bottom:.5rem">
                        📁 Pilih Foto
                    </button>
                    <p style="font-size:.8rem;color:var(--text-light);margin-top:.5rem">
                        Format: JPG, PNG, WEBP<br>
                        Ukuran ideal: 300×400 pixel
                    </p>
                    <?php if ($existingCover && $existingCover !== 'default.jpg'): ?>
                    <p style="font-size:.78rem;color:var(--sage)">✓ Foto saat ini: <?= htmlspecialchars($existingCover) ?></p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="form-group">
            <label>Kategori (bisa pilih lebih dari satu)</label>
            <div style="display:flex;flex-wrap:wrap;gap:.5rem;padding:.75rem;border:2px solid var(--border);border-radius:8px;background:#fff">
                <?php foreach ($kat_list as $kat): ?>
                <label style="display:flex;align-items:center;gap:.4rem;padding:.3rem .7rem;background:var(--cream);border-radius:20px;cursor:pointer;border:2px solid var(--border)">
                    <input type="checkbox" name="kategori[]" value="<?= $kat['KategoriID'] ?>"
                           <?= in_array($kat['KategoriID'], $edit_kat_ids) ? 'checked' : '' ?>
                           style="accent-color:var(--amber)">
                    <?= htmlspecialchars($kat['NamaKategori']) ?>
                </label>
                <?php endforeach; ?>
            </div>
        </div>
        <div style="display:flex;gap:1rem">
            <button type="submit" class="btn btn-primary"><?= $action === 'edit' ? '💾 Simpan Perubahan' : '+ Tambah Buku' ?></button>
            <a href="buku.php" class="btn btn-dark">Batal</a>
        </div>
    </form>
</div>

<script>
function previewCover(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const wrap = document.getElementById('coverPreviewWrap');
            wrap.innerHTML = '<img src="' + e.target.result + '" style="width:100%;height:100%;object-fit:cover">';
        };
        reader.readAsDataURL(input.files[0]);
    }
}
</script>

<?php else: ?>
<!-- LIST BUKU -->
<div class="page-header">
    <h2>Manajemen Buku</h2>
    <a href="buku.php?action=tambah" class="btn btn-primary">+ Tambah Buku</a>
</div>

<form method="GET" class="search-wrap" style="max-width:360px;margin-bottom:1.5rem">
    <input type="text" name="q" placeholder="Cari buku..." value="<?= htmlspecialchars($search) ?>">
    <button type="submit">🔍</button>
</form>

<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Cover</th>
                <th>Judul</th>
                <th>Penulis</th>
                <th>Penerbit</th>
                <th>Tahun</th>
                <th>Kategori</th>
                <th>Stok</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
        <?php if ($result && $result->num_rows > 0):
            $no = 1;
            while ($b = $result->fetch_assoc()):
                $coverPath = $_SERVER['DOCUMENT_ROOT'] . '/MyBooks/uploads/books/' . $b['CoverBuku'];
                $hasImg = $b['CoverBuku'] && $b['CoverBuku'] !== 'default.jpg' && file_exists($coverPath);
        ?>
            <tr>
                <td><?= $no++ ?></td>
                <td>
                    <div style="width:45px;height:60px;border-radius:6px;overflow:hidden;border:1px solid var(--border)">
                        <?php if ($hasImg): ?>
                        <img src="<?= BASE_URL ?>uploads/books/<?= htmlspecialchars($b['CoverBuku']) ?>" 
                             style="width:100%;height:100%;object-fit:cover"
                             onerror="this.outerHTML='<div style=\'width:100%;height:100%;background:#d4b896;display:flex;align-items:center;justify-content:center\'>📚</div>'">
                        <?php else: ?>
                        <div style="width:100%;height:100%;background:linear-gradient(135deg,#d4b896,#b8916d);display:flex;align-items:center;justify-content:center;font-size:1.2rem">📚</div>
                        <?php endif; ?>
                    </div>
                </td>
                <td><strong><?= htmlspecialchars($b['Judul']) ?></strong></td>
                <td><?= htmlspecialchars($b['Penulis']) ?></td>
                <td><?= htmlspecialchars($b['Penerbit'] ?: '-') ?></td>
                <td><?= $b['TahunTerbit'] ?: '-' ?></td>
                <td><small><?= htmlspecialchars($b['Kategori'] ?: '-') ?></small></td>
                <td><span class="badge <?= $b['Stok'] > 0 ? 'badge-success' : 'badge-danger' ?>"><?= $b['Stok'] ?></span></td>
                <td>
                    <div style="display:flex;gap:.4rem">
                        <a href="buku.php?action=edit&id=<?= $b['BukuID'] ?>" class="btn btn-sm btn-dark">Edit</a>
                        <form method="POST" onsubmit="return confirm('Hapus buku ini?')">
                            <input type="hidden" name="post_action" value="hapus">
                            <input type="hidden" name="buku_id" value="<?= $b['BukuID'] ?>">
                            <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                        </form>
                    </div>
                </td>
            </tr>
        <?php endwhile; else: ?>
            <tr><td colspan="9" style="text-align:center;padding:2rem;color:var(--text-light)">Tidak ada buku ditemukan</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<?php require_once '../../admin/includes/footer.php'; ?>
