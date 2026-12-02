<?php
// materi/materi_halaman_pengajar.php
require_once __DIR__ . '/../includes/header_halaman_pengajar.php';
requirepengajar();

$pengajar_id = $_SESSION['pengajar_id'];
$action = $_GET['action'] ?? 'list';
$id = (int)($_GET['id'] ?? 0);

// --- PROSES HAPUS MATERI ---
if ($action === 'delete' && $id) {
    try {
        // 1. Cek apakah materi ini benar-benar milik pengajar yang login
        $stmt = $pdo->prepare("
            SELECT m.file_materi 
            FROM materi m 
            JOIN kelas_mapel km ON km.id = m.kelas_mapel_id 
            WHERE m.id = ? AND km.pengajar_id = ?
        ");
        $stmt->execute([$id, $pengajar_id]);
        $materi = $stmt->fetch();

        if ($materi) {
            // 2. Hapus file fisik jika ada (pastikan folder uploads ada)
            if (!empty($materi['file_materi']) && file_exists(__DIR__ . '/../uploads/' . $materi['file_materi'])) {
                unlink(__DIR__ . '/../uploads/' . $materi['file_materi']);
            }
            // 3. Hapus dari database
            $pdo->prepare("DELETE FROM materi WHERE id = ?")->execute([$id]);
            flash('success', 'Materi berhasil dihapus.');
        } else {
            flash('error', 'Data tidak ditemukan atau Anda tidak berhak menghapusnya.');
        }
    } catch (Exception $e) { flash('error', 'Gagal hapus: '.$e->getMessage()); }
    redirect('materi_halaman_pengajar.php');
}

// --- AMBIL DATA UNTUK EDIT ---
$edit = null;
if ($action === 'edit' && $id) {
    $stmt = $pdo->prepare("
        SELECT m.* 
        FROM materi m 
        JOIN kelas_mapel km ON km.id = m.kelas_mapel_id 
        WHERE m.id = ? AND km.pengajar_id = ?
    ");
    $stmt->execute([$id, $pengajar_id]);
    $edit = $stmt->fetch();
    if (!$edit) {
        flash('error', 'Data tidak ditemukan.');
        redirect('materi_halaman_pengajar.php');
    }
}

// --- PROSES SIMPAN (TAMBAH / EDIT) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mode = $_POST['mode'] ?? 'add';
    $km_id = (int)$_POST['kelas_mapel_id'];
    $judul = trim($_POST['judul']);
    $desk = trim($_POST['deskripsi']);
    $link = trim($_POST['link_video']);
    
    // Logika Upload File
    $file_materi = $_POST['file_materi_lama'] ?? null;
    if (isset($_FILES['file_materi']) && $_FILES['file_materi']['error'] == 0) {
        $file_materi = time() . '_' . $_FILES['file_materi']['name'];
        $upload_dir = __DIR__ . '/../uploads/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true); // Buat folder jika belum ada
        
        // Hapus file lama jika sedang edit dan file baru diunggah
        if ($mode === 'edit' && !empty($_POST['file_materi_lama']) && file_exists($upload_dir . $_POST['file_materi_lama'])) {
            unlink($upload_dir . $_POST['file_materi_lama']);
        }
        
        move_uploaded_file($_FILES['file_materi']['tmp_name'], $upload_dir . $file_materi);
    }

    try {
        if ($mode === 'edit' && $id) {
            // Validasi kelas tetap milik pengajar ini
            $cek = $pdo->prepare("SELECT id FROM kelas_mapel WHERE id = ? AND pengajar_id = ?");
            $cek->execute([$km_id, $pengajar_id]);
            if (!$cek->fetch()) throw new Exception("Anda tidak berhak mengubah materi untuk kelas ini.");

            $pdo->prepare("UPDATE materi SET kelas_mapel_id=?, judul=?, deskripsi=?, file_materi=?, link_video=? WHERE id=?")
                ->execute([$km_id, $judul, $desk, $file_materi, $link, $id]);
            flash('success', 'Materi berhasil diperbarui.');
        } else {
            // Validasi kelas milik pengajar ini
            $cek = $pdo->prepare("SELECT id FROM kelas_mapel WHERE id = ? AND pengajar_id = ?");
            $cek->execute([$km_id, $pengajar_id]);
            if (!$cek->fetch()) throw new Exception("Anda tidak berhak mengunggah materi untuk kelas ini.");

            $pdo->prepare("INSERT INTO materi (kelas_mapel_id, judul, deskripsi, file_materi, link_video) VALUES (?,?,?,?,?)")
                ->execute([$km_id, $judul, $desk, $file_materi, $link]);
            flash('success', 'Materi berhasil diunggah.');
        }
        redirect('materi_halaman_pengajar.php');
    } catch (Exception $e) { 
        flash('error', 'Gagal: '.$e->getMessage()); 
    }
}

// Ambil daftar kelas_mapel milik pengajar ini
$stmt_km = $pdo->prepare("
    SELECT km.id, k.nama_kelas, k.tingkat, mp.nama_mapel 
    FROM kelas_mapel km 
    JOIN kelas k ON k.id = km.kelas_id 
    JOIN mata_pelajaran mp ON mp.id = km.mapel_id 
    WHERE km.pengajar_id = ?
");
$stmt_km->execute([$pengajar_id]);
$km_list = $stmt_km->fetchAll();

// Ambil daftar materi (Query yang sudah diperbaiki dari error kemarin)
$stmt_materi = $pdo->prepare("
    SELECT m.*, mp.nama_mapel, k.nama_kelas, k.tingkat 
    FROM materi m 
    JOIN kelas_mapel km ON km.id = m.kelas_mapel_id 
    JOIN kelas k ON k.id = km.kelas_id 
    JOIN mata_pelajaran mp ON mp.id = km.mapel_id 
    WHERE km.pengajar_id = ?
    ORDER BY m.id DESC
");
$stmt_materi->execute([$pengajar_id]);
$materi_list = $stmt_materi->fetchAll();
?>

<h4 class="mb-3">Materi Pembelajaran</h4>

<div class="row">
    <!-- Form Upload/Edit -->
    <div class="col-md-4">
        <div class="card shadow-sm mb-3">
            <div class="card-header bg-white fw-bold"><?= $edit ? 'Edit' : 'Unggah' ?> Materi</div>
            <div class="card-body">
                <form method="post" enctype="multipart/form-data">
                    <input type="hidden" name="mode" value="<?= $edit ? 'edit' : 'add' ?>">
                    <input type="hidden" name="file_materi_lama" value="<?= $edit['file_materi'] ?? '' ?>">
                    
                    <div class="mb-2">
                        <label>Pilih Kelas & Mapel</label>
                        <select name="kelas_mapel_id" class="form-select" required>
                            <option value="">-- Pilih --</option>
                            <?php foreach ($km_list as $km): ?>
                                <option value="<?= $km['id'] ?>" <?= ($edit['kelas_mapel_id']??0)==$km['id']?'selected':'' ?>>
                                    <?= sanitize($km['tingkat'].' '.$km['nama_kelas'].' - '.$km['nama_mapel']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-2">
                        <label>Judul Materi</label>
                        <input type="text" name="judul" class="form-control" required value="<?= sanitize($edit['judul'] ?? '') ?>">
                    </div>
                    
                    <div class="mb-2">
                        <label>Deskripsi</label>
                        <textarea name="deskripsi" class="form-control" rows="2"><?= sanitize($edit['deskripsi'] ?? '') ?></textarea>
                    </div>
                    
                    <div class="mb-2">
                        <label>Link Video (Opsional)</label>
                        <input type="url" name="link_video" class="form-control" value="<?= sanitize($edit['link_video'] ?? '') ?>">
                    </div>
                    
                    <div class="mb-2">
                        <label>File Materi (Opsional)</label>
                        <input type="file" name="file_materi" class="form-control">
                        <?php if ($edit && $edit['file_materi']): ?>
                            <small class="text-muted">File saat ini: <?= sanitize($edit['file_materi']) ?></small>
                        <?php endif; ?>
                    </div>
                    
                    <button class="btn btn-primary w-100"><?= $edit ? 'Simpan Perubahan' : 'Unggah Materi' ?></button>
                    <?php if ($edit): ?>
                        <a href="materi_halaman_pengajar.php" class="btn btn-secondary w-100 mt-2">Batal Edit</a>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    </div>

    <!-- Tabel Materi -->
    <div class="col-md-8">
        <div class="card shadow-sm">
            <div class="card-header bg-white fw-bold">Daftar Materi (Kelas yang Anda Ajar)</div>
            <div class="table-responsive">
                <table class="table table-sm table-striped mb-0 align-middle">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Kelas & Mapel</th>
                            <th>Judul</th>
                            <th>Tgl Upload</th>
                            <th>Aksi</th> <!-- Kolom Aksi Ditambahkan -->
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($materi_list as $i => $r): ?>
                        <tr>
                            <td><?= $i+1 ?></td>
                            <td><?= sanitize($r['tingkat'].' '.$r['nama_kelas'].' - '.$r['nama_mapel']) ?></td>
                            <td>
                                <?= sanitize($r['judul']) ?>
                                <?php if ($r['file_materi']): ?>
                                    <br><a href="<?= baseUrlpengajar('uploads/'.$r['file_materi']) ?>" target="_blank" class="badge bg-success text-decoration-none">Lihat File</a>
                                <?php endif; ?>
                                <?php if ($r['link_video']): ?>
                                    <br><a href="<?= sanitize($r['link_video']) ?>" target="_blank" class="badge bg-danger text-decoration-none">Lihat Video</a>
                                <?php endif; ?>
                            </td>
                            <td><?= date('d/m/Y', strtotime($r['tanggal_upload'])) ?></td>
                            <td>
                                <a href="?action=edit&id=<?= $r['id'] ?>" class="btn btn-sm btn-warning">Edit</a>
                                <a href="?action=delete&id=<?= $r['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Hapus materi ini?')">Hapus</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (!$materi_list): ?>
                            <tr><td colspan="5" class="text-center text-muted py-3">Belum ada materi yang diunggah.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer_halaman_pengajar.php'; ?>