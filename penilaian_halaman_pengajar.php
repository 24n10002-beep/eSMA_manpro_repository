<?php
// tugas/penilaian_halaman_pengajar.php
require_once __DIR__ . '/../includes/header_halaman_pengajar.php';
requirepengajar();

$pengajar_id = $_SESSION['pengajar_id'];
$action = $_GET['action'] ?? 'list';
$id = (int)($_GET['id'] ?? 0);

// --- PROSES SIMPAN (TAMBAH / EDIT) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mode = $_POST['mode'] ?? 'add';
    $km_id = (int)$_POST['kelas_mapel_id'];
    $jenis = $_POST['jenis'];
    $judul = trim($_POST['judul']);
    $deskripsi = trim($_POST['deskripsi']);
    $tgl_mulai = $_POST['tanggal_mulai'] ?: null;
    $deadline = $_POST['deadline'] ?: null;
    $bobot = (float)$_POST['bobot'];
    $status = $_POST['status'];
    
    // Upload File Soal (Simulasi)
    $file_soal = $_POST['file_soal_lama'] ?? null;
    if (isset($_FILES['file_soal']) && $_FILES['file_soal']['error'] == 0) {
        $file_soal = time() . '_' . $_FILES['file_soal']['name'];
        // move_uploaded_file($_FILES['file_soal']['tmp_name'], '../uploads/' . $file_soal);
    }

    try {
        // Validasi keamanan: pastikan km_id benar-benar milik pengajar ini
        $cek = $pdo->prepare("SELECT id FROM kelas_mapel WHERE id = ? AND pengajar_id = ?");
        $cek->execute([$km_id, $pengajar_id]);
        if (!$cek->fetch()) {
            throw new Exception("Anda tidak berhak membuat penilaian untuk kelas ini.");
        }

        if ($mode === 'edit' && $id) {
            $pdo->prepare("UPDATE penilaian SET kelas_mapel_id=?, jenis=?, judul=?, deskripsi=?, file_soal=?, tanggal_mulai=?, deadline=?, bobot=?, status=? WHERE id=? AND pengajar_id=?")
                ->execute([$km_id, $jenis, $judul, $deskripsi, $file_soal, $tgl_mulai, $deadline, $bobot, $status, $id, $pengajar_id]);
            flash('success', 'Data penilaian diperbarui.');
        } else {
            $pdo->prepare("INSERT INTO penilaian (kelas_mapel_id, pengajar_id, jenis, judul, deskripsi, file_soal, tanggal_mulai, deadline, bobot, status) VALUES (?,?,?,?,?,?,?,?,?,?)")
                ->execute([$km_id, $pengajar_id, $jenis, $judul, $deskripsi, $file_soal, $tgl_mulai, $deadline, $bobot, $status]);
            flash('success', 'Penilaian baru berhasil dibuat.');
        }
        redirect('penilaian_halaman_pengajar.php');
    } catch (Exception $e) {
        flash('error', 'Gagal: ' . $e->getMessage());
    }
}

// --- PROSES HAPUS ---
if ($action === 'delete' && $id) {
    try {
        $pdo->prepare("DELETE FROM penilaian WHERE id=? AND pengajar_id=?")->execute([$id, $pengajar_id]);
        flash('success', 'Penilaian dihapus.');
    } catch (Exception $e) { flash('error', 'Gagal hapus: '.$e->getMessage()); }
    redirect('penilaian_halaman_pengajar.php');
}

// --- AMBIL DATA UNTUK EDIT ---
$edit = null;
if ($action === 'edit' && $id) {
    $stmt = $pdo->prepare("SELECT * FROM penilaian WHERE id=? AND pengajar_id=?");
    $stmt->execute([$id, $pengajar_id]);
    $edit = $stmt->fetch();
    if (!$edit) {
        flash('error', 'Data tidak ditemukan atau bukan milik Anda.');
        redirect('penilaian_halaman_pengajar.php');
    }
}

// --- AMBIL LIST KELAS & MAPEL MILIK pengajar ---
$stmt_km = $pdo->prepare("
    SELECT km.id, k.nama_kelas, k.tingkat, mp.nama_mapel 
    FROM kelas_mapel km 
    JOIN kelas k ON k.id = km.kelas_id 
    JOIN mata_pelajaran mp ON mp.id = km.mapel_id 
    WHERE km.pengajar_id = ?
");
$stmt_km->execute([$pengajar_id]);
$km_list = $stmt_km->fetchAll();

// --- AMBIL LIST PENILAIAN (HANYA MILIK pengajar INI) ---
$stmt_list = $pdo->prepare("
    SELECT p.*, k.nama_kelas, k.tingkat, mp.nama_mapel 
    FROM penilaian p
    JOIN kelas_mapel km ON km.id = p.kelas_mapel_id
    JOIN kelas k ON k.id = km.kelas_id
    JOIN mata_pelajaran mp ON mp.id = km.mapel_id
    WHERE p.pengajar_id = ?
    ORDER BY p.id DESC
");
$stmt_list->execute([$pengajar_id]);
$list = $stmt_list->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4>Manajemen Penilaian (Tugas / UTS / UAS)</h4>
</div>

<div class="row">
    <!-- Kolom Form -->
    <div class="col-md-4">
        <div class="card shadow-sm mb-3">
            <div class="card-header bg-white fw-bold"><?= $edit ? 'Edit' : 'Buat' ?> Penilaian</div>
            <div class="card-body">
                <form method="post" enctype="multipart/form-data">
                    <input type="hidden" name="mode" value="<?= $edit?'edit':'add' ?>">
                    <input type="hidden" name="file_soal_lama" value="<?= $edit['file_soal'] ?? '' ?>">
                    
                    <div class="mb-2">
                        <label class="form-label">Kelas & Mapel</label>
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
                        <label class="form-label">Jenis Penilaian</label>
                        <select name="jenis" class="form-select" required>
                            <option value="tugas" <?= ($edit['jenis']??'')=='tugas'?'selected':'' ?>>Tugas Harian</option>
                            <option value="UTS" <?= ($edit['jenis']??'')=='UTS'?'selected':'' ?>>UTS</option>
                            <option value="UAS" <?= ($edit['jenis']??'')=='UAS'?'selected':'' ?>>UAS</option>
                        </select>
                    </div>

                    <div class="mb-2">
                        <label class="form-label">Judul</label>
                        <input type="text" name="judul" class="form-control" required value="<?= sanitize($edit['judul'] ?? '') ?>">
                    </div>

                    <div class="mb-2">
                        <label class="form-label">Deskripsi / Instruksi</label>
                        <textarea name="deskripsi" class="form-control" rows="3"><?= sanitize($edit['deskripsi'] ?? '') ?></textarea>
                    </div>

                    <div class="mb-2">
                        <label class="form-label">File Soal (Opsional)</label>
                        <input type="file" name="file_soal" class="form-control">
                        <?php if (!empty($edit['file_soal'])): ?>
                            <small class="text-muted">File saat ini: <?= sanitize($edit['file_soal']) ?></small>
                        <?php endif; ?>
                    </div>

                    <div class="row">
                        <div class="col-6 mb-2">
                            <label class="form-label">Tanggal Mulai</label>
                            <input type="datetime-local" name="tanggal_mulai" class="form-control" value="<?= $edit['tanggal_mulai'] ? date('Y-m-d\TH:i', strtotime($edit['tanggal_mulai'])) : '' ?>">
                        </div>
                        <div class="col-6 mb-2">
                            <label class="form-label">Deadline</label>
                            <input type="datetime-local" name="deadline" class="form-control" value="<?= $edit['deadline'] ? date('Y-m-d\TH:i', strtotime($edit['deadline'])) : '' ?>">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-6 mb-2">
                            <label class="form-label">Bobot (%)</label>
                            <input type="number" step="0.01" name="bobot" class="form-control" value="<?= $edit['bobot'] ?? 0 ?>">
                        </div>
                        <div class="col-6 mb-2">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-select">
                                <option value="draft" <?= ($edit['status']??'')=='draft'?'selected':'' ?>>Draft</option>
                                <option value="aktif" <?= ($edit['status']??'')=='aktif'?'selected':'' ?>>Aktif</option>
                                <option value="ditutup" <?= ($edit['status']??'')=='ditutup'?'selected':'' ?>>Ditutup</option>
                            </select>
                        </div>
                    </div>

                    <button class="btn btn-primary w-100 mt-2">Simpan Penilaian</button>
                    <?php if ($edit): ?>
                        <a href="penilaian_halaman_pengajar.php" class="btn btn-secondary w-100 mt-1">Batal Edit</a>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    </div>

    <!-- Kolom Tabel -->
    <div class="col-md-8">
        <div class="card shadow-sm">
            <div class="card-header bg-white fw-bold">Daftar Penilaian Saya</div>
            <div class="table-responsive">
                <table class="table table-sm table-striped table-hover mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Kelas & Mapel</th>
                            <th>Jenis</th>
                            <th>Judul</th>
                            <th>Deadline</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($list as $i => $r): ?>
                        <tr>
                            <td><?= $i+1 ?></td>
                            <td><?= sanitize($r['tingkat'].' '.$r['nama_kelas'].' - '.$r['nama_mapel']) ?></td>
                            <td><span class="badge bg-secondary"><?= $r['jenis'] ?></span></td>
                            <td><?= sanitize($r['judul']) ?></td>
                            <td><?= $r['deadline'] ? date('d/m/Y H:i', strtotime($r['deadline'])) : '-' ?></td>
                            <td>
                                <span class="badge bg-<?= $r['status']=='aktif'?'success':($r['status']=='ditutup'?'danger':'warning') ?>">
                                    <?= $r['status'] ?>
                                </span>
                            </td>
                            <td>
                                <a href="?action=edit&id=<?= $r['id'] ?>" class="btn btn-sm btn-warning">Edit</a>
                                <a href="?action=delete&id=<?= $r['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Hapus penilaian ini? Semua tugas siswa yang dikumpulkan mungkin akan terhapus.')">Hapus</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (!$list): ?>
                            <tr><td colspan="7" class="text-center text-muted py-3">Belum ada penilaian yang dibuat.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer_halaman_pengajar.php'; ?>