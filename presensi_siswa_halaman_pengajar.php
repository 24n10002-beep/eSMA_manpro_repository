<?php
// presensi/presensi_siswa_halaman_pengajar.php
require_once __DIR__ . '/../includes/header_halaman_pengajar.php';
requirePengajar();

$pengajar_id = $_SESSION['pengajar_id'];
$action = $_GET['action'] ?? 'list';
$id = (int)($_GET['id'] ?? 0);

// --- PROSES SIMPAN (TAMBAH / EDIT) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mode = $_POST['mode'] ?? 'add';
    $km_id = (int)$_POST['kelas_mapel_id'];
    $siswa_id = (int)$_POST['siswa_id'];
    $tanggal = $_POST['tanggal'];
    $pertemuan = $_POST['pertemuan'] !== '' ? (int)$_POST['pertemuan'] : null;
    $jam_mulai = $_POST['jam_mulai'] ?: null;
    $jam_selesai = $_POST['jam_selesai'] ?: null;
    $status = $_POST['status'];
    $keterangan = trim($_POST['keterangan']);

    try {
        // Validasi Keamanan: Pastikan kelas_mapel ini milik pengajar yang login
        $cek = $pdo->prepare("SELECT id FROM kelas_mapel WHERE id = ? AND pengajar_id = ?");
        $cek->execute([$km_id, $pengajar_id]);
        if (!$cek->fetch()) {
            throw new Exception("Anda tidak berhak menginput presensi untuk kelas ini.");
        }

        if ($mode === 'edit' && $id) {
            $pdo->prepare("UPDATE presensi_siswa SET kelas_mapel_id=?, siswa_id=?, tanggal=?, pertemuan=?, jam_mulai=?, jam_selesai=?, status=?, keterangan=? WHERE id=?")
                ->execute([$km_id, $siswa_id, $tanggal, $pertemuan, $jam_mulai, $jam_selesai, $status, $keterangan, $id]);
            flash('success', 'Data presensi diperbarui.');
        } else {
            $pdo->prepare("INSERT INTO presensi_siswa (kelas_mapel_id, siswa_id, tanggal, pertemuan, jam_mulai, jam_selesai, status, keterangan, dicatat_oleh) VALUES (?,?,?,?,?,?,?,?,?)")
                ->execute([$km_id, $siswa_id, $tanggal, $pertemuan, $jam_mulai, $jam_selesai, $status, $keterangan, $pengajar_id]);
            flash('success', 'Presensi baru berhasil ditambahkan.');
        }
        redirect('presensi_siswa_halaman_pengajar.php');
    } catch (Exception $e) {
        flash('error', 'Gagal: ' . $e->getMessage());
    }
}

// --- PROSES HAPUS ---
if ($action === 'delete' && $id) {
    try {
        // Hapus hanya jika presensi ini terkait dengan kelas yang diajar oleh pengajar ini
        $pdo->prepare("
            DELETE p FROM presensi_siswa p
            JOIN kelas_mapel km ON km.id = p.kelas_mapel_id
            WHERE p.id = ? AND km.pengajar_id = ?
        ")->execute([$id, $pengajar_id]);
        flash('success', 'Presensi dihapus.');
    } catch (Exception $e) { flash('error', 'Gagal hapus: '.$e->getMessage()); }
    redirect('presensi_siswa_halaman_pengajar.php');
}

// --- AMBIL DATA UNTUK EDIT ---
$edit = null;
if ($action === 'edit' && $id) {
    $stmt = $pdo->prepare("
        SELECT p.* FROM presensi_siswa p
        JOIN kelas_mapel km ON km.id = p.kelas_mapel_id
        WHERE p.id = ? AND km.pengajar_id = ?
    ");
    $stmt->execute([$id, $pengajar_id]);
    $edit = $stmt->fetch();
    if (!$edit) {
        flash('error', 'Data tidak ditemukan atau bukan hak akses Anda.');
        redirect('presensi_siswa_halaman_pengajar.php');
    }
}

// --- AMBIL LIST KELAS & MAPEL MILIK PENGAJAR ---
$stmt_km = $pdo->prepare("
    SELECT km.id, k.nama_kelas, k.tingkat, mp.nama_mapel 
    FROM kelas_mapel km 
    JOIN kelas k ON k.id = km.kelas_id 
    JOIN mata_pelajaran mp ON mp.id = km.mapel_id 
    WHERE km.pengajar_id = ?
");
$stmt_km->execute([$pengajar_id]);
$km_list = $stmt_km->fetchAll();

// --- AMBIL LIST SISWA (Hanya siswa yang terdaftar di kelas yang diajar) ---
// Untuk mempermudah, kita ambil semua siswa dan nanti di filter via JS (opsional) 
// atau pengajar memilih manual. Di sini kita ambil semua siswa.
$stmt_siswa = $pdo->query("SELECT s.id, u.nama, s.nis FROM siswa s JOIN users u ON u.id = s.user_id ORDER BY u.nama");
$siswa_list = $stmt_siswa->fetchAll();

// --- AMBIL LIST PRESENSI (Hanya yang dicatat oleh pengajar ini) ---
$stmt_list = $pdo->prepare("
    SELECT p.*, u.nama AS siswa_nama, s.nis, k.nama_kelas, k.tingkat, mp.nama_mapel 
    FROM presensi_siswa p
    JOIN siswa s ON s.id = p.siswa_id
    JOIN users u ON u.id = s.user_id
    JOIN kelas_mapel km ON km.id = p.kelas_mapel_id
    JOIN kelas k ON k.id = km.kelas_id
    JOIN mata_pelajaran mp ON mp.id = km.mapel_id
    WHERE km.pengajar_id = ?
    ORDER BY p.tanggal DESC, p.id DESC
");
$stmt_list->execute([$pengajar_id]);
$list = $stmt_list->fetchAll();
?>

<h4 class="mb-3">Presensi Siswa</h4>

<div class="row">
    <!-- Kolom Form -->
    <div class="col-md-4">
        <div class="card shadow-sm mb-3">
            <div class="card-header bg-white fw-bold"><?= $edit ? 'Edit' : 'Tambah' ?> Presensi</div>
            <div class="card-body">
                <form method="post">
                    <input type="hidden" name="mode" value="<?= $edit ? 'edit' : 'add' ?>">
                    
                    <div class="mb-2">
                        <label class="form-label">Kelas-Mapel</label>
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
                        <label class="form-label">Siswa</label>
                        <select name="siswa_id" class="form-select" required>
                            <option value="">-- Pilih Siswa --</option>
                            <?php foreach ($siswa_list as $s): ?>
                                <option value="<?= $s['id'] ?>" <?= ($edit['siswa_id']??0)==$s['id']?'selected':'' ?>>
                                    <?= sanitize($s['nama']).' ('.$s['nis'].')' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-2">
                        <label class="form-label">Tanggal</label>
                        <input type="date" name="tanggal" class="form-control" required value="<?= $edit['tanggal'] ?? date('Y-m-d') ?>">
                    </div>

                    <div class="mb-2">
                        <label class="form-label">Pertemuan</label>
                        <input type="number" name="pertemuan" class="form-control" value="<?= $edit['pertemuan'] ?? '' ?>">
                    </div>

                    <div class="row">
                        <div class="col-6 mb-2">
                            <label class="form-label">Jam Mulai</label>
                            <input type="time" name="jam_mulai" class="form-control" value="<?= $edit['jam_mulai'] ?? '' ?>">
                        </div>
                        <div class="col-6 mb-2">
                            <label class="form-label">Jam Selesai</label>
                            <input type="time" name="jam_selesai" class="form-control" value="<?= $edit['jam_selesai'] ?? '' ?>">
                        </div>
                    </div>

                    <div class="mb-2">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select" required>
                            <?php foreach (['hadir','izin','sakit','alpa'] as $st): ?>
                                <option value="<?= $st ?>" <?= ($edit['status']??'hadir')==$st?'selected':'' ?>><?= ucfirst($st) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-2">
                        <label class="form-label">Keterangan</label>
                        <textarea name="keterangan" class="form-control" rows="2"><?= sanitize($edit['keterangan'] ?? '') ?></textarea>
                    </div>

                    <button class="btn btn-primary w-100">Simpan</button>
                    <?php if ($edit): ?>
                        <a href="presensi_siswa_halaman_pengajar.php" class="btn btn-secondary w-100 mt-2">Batal Edit</a>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    </div>

    <!-- Kolom Tabel -->
    <div class="col-md-8">
        <div class="card shadow-sm">
            <div class="card-header bg-white fw-bold">Daftar Presensi Siswa</div>
            <div class="table-responsive">
                <table class="table table-sm table-striped table-hover mb-0 text-nowrap">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Tanggal</th>
                            <th>Siswa</th>
                            <th>Kelas</th>
                            <th>Mapel</th>
                            <th>Pertemuan</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($list as $i => $r): ?>
                        <tr>
                            <td><?= $i+1 ?></td>
                            <td><?= formatTanggal($r['tanggal']) ?></td>
                            <td><?= sanitize($r['siswa_nama']) ?></td>
                            <td><?= sanitize($r['tingkat'].' '.$r['nama_kelas']) ?></td>
                            <td><?= sanitize($r['nama_mapel']) ?></td>
                            <td><?= $r['pertemuan'] ?? '-' ?></td>
                            <td>
                                <span class="badge bg-<?= $r['status']=='hadir'?'success':($r['status']=='alpa'?'danger':'warning') ?>">
                                    <?= $r['status'] ?>
                                </span>
                            </td>
                            <td>
                                <a href="?action=edit&id=<?= $r['id'] ?>" class="btn btn-sm btn-warning">Edit</a>
                                <a href="?action=delete&id=<?= $r['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Hapus presensi ini?')">Hapus</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (!$list): ?>
                            <tr><td colspan="8" class="text-center text-muted py-3">Belum ada data presensi.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer_halaman_pengajar.php'; ?>