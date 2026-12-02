<?php
// presensi/presensi_pengajar_halaman_pengajar.php
require_once __DIR__ . '/../includes/header_halaman_pengajar.php';
requirepengajar();

$pengajar_id = $_SESSION['pengajar_id'];
$tanggal_hari_ini = date('Y-m-d');
$jam_sekarang = date('H:i:s');

// --- PROSES INPUT PRESENSI (CLOCK IN / CLOCK OUT) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $km_id = !empty($_POST['kelas_mapel_id']) ? (int)$_POST['kelas_mapel_id'] : null;
    
    try {
        // Cek apakah hari ini sudah absen (jika tanpa kelas_mapel_id)
        // Atau cek apakah sudah absen untuk kelas_mapel_id ini
        $cek = $pdo->prepare("SELECT id, jam_masuk, jam_keluar FROM presensi_pengajar 
                              WHERE pengajar_id = ? AND tanggal = ? AND (kelas_mapel_id = ? OR (kelas_mapel_id IS NULL AND ? IS NULL))");
        $cek->execute([$pengajar_id, $tanggal_hari_ini, $km_id, $km_id]);
        $presensi = $cek->fetch();

        if ($presensi) {
            // Jika sudah ada, dan jam keluar kosong -> Lakukan Clock Out
            if (empty($presensi['jam_keluar'])) {
                $pdo->prepare("UPDATE presensi_pengajar SET jam_keluar = ?, status = 'hadir' WHERE id = ?")
                    ->execute([$jam_sekarang, $presensi['id']]);
                flash('success', 'Berhasil Absen Pulang (Clock Out) pada ' . $jam_sekarang);
            } else {
                flash('error', 'Anda sudah menyelesaikan presensi hari ini untuk kelas ini.');
            }
        } else {
            // Jika belum ada -> Lakukan Clock In
            $pdo->prepare("INSERT INTO presensi_pengajar (pengajar_id, kelas_mapel_id, tanggal, jam_masuk, status, keterangan) VALUES (?, ?, ?, ?, 'hadir', 'Absen Mandiri')")
                ->execute([$pengajar_id, $km_id, $tanggal_hari_ini, $jam_sekarang]);
            flash('success', 'Berhasil Absen Masuk (Clock In) pada ' . $jam_sekarang);
        }
        
    } catch (Exception $e) {
        flash('error', 'Gagal memproses presensi: ' . $e->getMessage());
    }
    redirect('presensi_pengajar_halaman_pengajar.php');
}

// --- AMBIL DATA KELAS & MAPEL YANG DIAJAR HARI INI ---
$stmt_km = $pdo->prepare("
    SELECT km.id, k.nama_kelas, k.tingkat, mp.nama_mapel 
    FROM kelas_mapel km 
    JOIN kelas k ON k.id = km.kelas_id 
    JOIN mata_pelajaran mp ON mp.id = km.mapel_id 
    WHERE km.pengajar_id = ?
");
$stmt_km->execute([$pengajar_id]);
$km_list = $stmt_km->fetchAll();

// --- CEK STATUS PRESENSI HARI INI ---
$stmt_absen = $pdo->prepare("SELECT * FROM presensi_pengajar WHERE pengajar_id = ? AND tanggal = ?");
$stmt_absen->execute([$pengajar_id, $tanggal_hari_ini]);
$absen_hari_ini = $stmt_absen->fetchAll();

// --- AMBIL RIWAYAT PRESENSI (READ-ONLY) ---
$stmt_riwayat = $pdo->prepare("
    SELECT p.*, k.nama_kelas, k.tingkat, mp.nama_mapel 
    FROM presensi_pengajar p
    LEFT JOIN kelas_mapel km ON km.id = p.kelas_mapel_id
    LEFT JOIN kelas k ON k.id = km.kelas_id
    LEFT JOIN mata_pelajaran mp ON mp.id = km.mapel_id
    WHERE p.pengajar_id = ?
    ORDER BY p.tanggal DESC, p.jam_masuk DESC
");
$stmt_riwayat->execute([$pengajar_id]);
$list = $stmt_riwayat->fetchAll();
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4>Presensi Saya (Clock In / Clock Out)</h4>
    <h5><span class="badge bg-dark"><i class="bi bi-clock"></i> <?= date('d/m/Y H:i') ?></span></h5>
</div>

<div class="row mb-4">
    <!-- Form Absen -->
    <div class="col-md-5">
        <div class="card shadow-sm border-success">
            <div class="card-header bg-success text-white fw-bold">Form Absensi Mandiri Hari Ini</div>
            <div class="card-body">
                <form method="post">
                    <div class="mb-3">
                        <label>Pilih Jadwal Kelas & Mapel (Opsional)</label>
                        <select name="kelas_mapel_id" class="form-select">
                            <option value="">-- Absen Umum (Tanpa Kelas) --</option>
                            <?php foreach ($km_list as $km): ?>
                                <option value="<?= $km['id'] ?>">
                                    <?= sanitize($km['tingkat'].' '.$km['nama_kelas'].' - '.$km['nama_mapel']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small class="text-muted">Pilih mapel jika Anda akan mengajar.</small>
                    </div>
                    <button type="submit" class="btn btn-success w-100 py-2">
                        <i class="bi bi-box-arrow-in-right"></i> Absen Masuk / Pulang
                    </button>
                    <small class="d-block text-center text-muted mt-2">*Tombol ini otomatis mendeteksi apakah Anda sedang Clock In atau Clock Out.</small>
                </form>
            </div>
        </div>
    </div>

    <!-- Status Hari Ini -->
    <div class="col-md-7">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white fw-bold">Status Kehadiran Anda Hari Ini</div>
            <div class="card-body">
                <?php if (empty($absen_hari_ini)): ?>
                    <div class="alert alert-warning mb-0">Anda belum melakukan absensi hari ini.</div>
                <?php else: ?>
                    <ul class="list-group">
                        <?php foreach ($absen_hari_ini as $a): ?>
                            <?php 
                                // Ambil nama mapel dari list
                                $nama_mapel = 'Umum';
                                foreach($km_list as $k) { if($k['id'] == $a['kelas_mapel_id']) $nama_mapel = $k['tingkat'].' '.$k['nama_kelas'].' - '.$k['nama_mapel']; }
                            ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <div>
                                    <strong><?= $nama_mapel ?></strong><br>
                                    <small>Masuk: <span class="text-success"><?= $a['jam_masuk'] ?? '-' ?></span> | Keluar: <span class="text-danger"><?= $a['jam_keluar'] ?? 'Belum Absen Pulang' ?></span></small>
                                </div>
                                <span class="badge bg-<?= $a['status']=='hadir'?'success':'warning' ?> fs-6"><?= $a['status'] ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Tabel Riwayat -->
<h5 class="mt-4 mb-3">Riwayat Presensi Anda</h5>
<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-striped mb-0 text-nowrap">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Tanggal</th>
                    <th>Kelas & Mapel</th>
                    <th>Jam Masuk</th>
                    <th>Jam Keluar</th>
                    <th>Status</th>
                    <th>Keterangan</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($list as $i => $r): ?>
                <tr>
                    <td><?= $i+1 ?></td>
                    <td><?= formatTanggal($r['tanggal']) ?></td>
                    <td><?= $r['nama_kelas'] ? sanitize($r['tingkat'].' '.$r['nama_kelas'].' - '.$r['nama_mapel']) : 'Umum' ?></td>
                    <td><?= $r['jam_masuk'] ?? '-' ?></td>
                    <td><?= $r['jam_keluar'] ?? '-' ?></td>
                    <td><span class="badge bg-<?= $r['status']=='hadir'?'success':($r['status']=='alpa'?'danger':'warning') ?>"><?= $r['status'] ?></span></td>
                    <td><?= sanitize($r['keterangan']) ?></td>
                </tr>
                <?php endforeach; ?>
                <?php if (!$list): ?>
                    <tr><td colspan="7" class="text-center text-muted py-3">Belum ada riwayat presensi.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer_halaman_pengajar.php'; ?>