<?php
$pageTitle = 'Kategori Buku';
require_once '../../admin/includes/header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['action'] ?? '';
    $nama = sanitize($_POST['nama'] ?? '');
    $kid = intval($_POST['kategori_id'] ?? 0);

    if ($act === 'tambah' && $nama) {
        $st = $conn->prepare("INSERT INTO kategoribuku (NamaKategori) VALUES (?)");
        $st->bind_param("s", $nama);
        $st->execute();
        alert('success', 'Kategori berhasil ditambahkan!');
    } elseif ($act === 'edit' && $kid && $nama) {
        $st = $conn->prepare("UPDATE kategoribuku SET NamaKategori=? WHERE KategoriID=?");
        $st->bind_param("si", $nama, $kid);
        $st->execute();
        alert('success', 'Kategori berhasil diperbarui!');
    } elseif ($act === 'hapus' && $kid) {
        $conn->query("DELETE FROM kategoribuku WHERE KategoriID=$kid");
        alert('success', 'Kategori dihapus!');
    }
    header("Location: kategori.php");
    exit();
}

$result = $conn->query("SELECT k.*, COUNT(kr.BukuID) as JumlahBuku FROM kategoribuku k LEFT JOIN kategoribuku_relasi kr ON k.KategoriID=kr.KategoriID GROUP BY k.KategoriID ORDER BY k.NamaKategori");
?>

<div class="page-header">
    <h2>Manajemen Kategori Buku</h2>
    <button onclick="openModal('modalTambah')" class="btn btn-primary">+ Tambah Kategori</button>
</div>

<div class="table-wrap">
    <table>
        <thead>
            <tr><th>#</th><th>Nama Kategori</th><th>Jumlah Buku</th><th>Aksi</th></tr>
        </thead>
        <tbody>
        <?php $no=1; while ($k = $result->fetch_assoc()): ?>
        <tr>
            <td><?= $no++ ?></td>
            <td><strong><?= htmlspecialchars($k['NamaKategori']) ?></strong></td>
            <td><span class="badge badge-info"><?= $k['JumlahBuku'] ?> buku</span></td>
            <td>
                <div style="display:flex;gap:.4rem">
                    <button onclick="editKategori(<?= $k['KategoriID'] ?>, '<?= addslashes($k['NamaKategori']) ?>')" class="btn btn-sm btn-dark">Edit</button>
                    <?php if ($k['JumlahBuku'] == 0): ?>
                    <form method="POST" onsubmit="return confirm('Hapus kategori ini?')">
                        <input type="hidden" name="action" value="hapus">
                        <input type="hidden" name="kategori_id" value="<?= $k['KategoriID'] ?>">
                        <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                    </form>
                    <?php else: ?>
                    <span style="color:var(--text-light);font-size:.78rem;padding:.4rem .5rem">Tidak bisa hapus</span>
                    <?php endif; ?>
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
            <h3>Tambah Kategori</h3>
            <button class="modal-close" onclick="closeModal('modalTambah')">×</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="tambah">
            <div class="form-group">
                <label>Nama Kategori</label>
                <input type="text" name="nama" class="form-control" placeholder="cth: Fiksi Ilmiah" required autofocus>
            </div>
            <button type="submit" class="btn btn-primary">Simpan</button>
        </form>
    </div>
</div>

<!-- Modal Edit -->
<div class="modal-overlay" id="modalEdit">
    <div class="modal">
        <div class="modal-header">
            <h3>Edit Kategori</h3>
            <button class="modal-close" onclick="closeModal('modalEdit')">×</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="kategori_id" id="editId">
            <div class="form-group">
                <label>Nama Kategori</label>
                <input type="text" name="nama" class="form-control" id="editNama" required>
            </div>
            <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
        </form>
    </div>
</div>

<script>
function editKategori(id, nama) {
    document.getElementById('editId').value = id;
    document.getElementById('editNama').value = nama;
    openModal('modalEdit');
}
</script>

<?php require_once '../../admin/includes/footer.php'; ?>
