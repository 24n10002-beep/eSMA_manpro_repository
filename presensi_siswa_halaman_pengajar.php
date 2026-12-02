<?php
// presensi/presensi_siswa_halaman_pengajar.php
require_once __DIR__ . '/../includes/header_halaman_pengajar.php';
requirepengajar();

$pengajar_id = $_SESSION['pengajar_id'];
$km_id = (int)($_GET['kelas_mapel_id'] ?? 0);
$tanggal = $_GET['tanggal'] ?? date('Y-m-d');

// Ambil kelas_mapel milik pengajar ini
$stmt_km = $pdo->prepare("
    SELECT km.id, k.nama_kelas, k.tingkat, mp.nama_mapel 
    FROM kelas_mapel km 
    JOIN kelas k ON k.id = km.kelas_id 
    JOIN mata_pelajaran mp ON mp.id = km.mapel_id 
    WHERE km.pengajar_id = ?
");
$stmt_km->execute([$pengajar_id]);
$km_list = $stmt_km->fetchAll();

$siswa_list = [];
if ($km_id) {
    // Ambil siswa yang terdaftar di kelas ini (via tabel siswa_kelas)
    $stmt_siswa = $pdo->prepare("
        SELECT s.id AS siswa_id, u.nama, s.nis 
        FROM siswa_kelas sk
        JOIN siswa s ON s.id = sk.siswa_id
        JOIN users u ON u.id = s.user_id
        JOIN kelas_mapel km ON km.kelas_id = sk.kelas_id
        WHERE km.id = ?
    ");
    $stmt_siswa->execute([$km_id]);
    $siswa_list = $stmt_siswa->fetchAll();
}

// Proses Simpan Presensi
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_presensi'])) {
    $tgl = $_POST['tanggal'];
    $id_km = (int)$_POST['kelas_mapel_id'];
    $status_arr = $_POST['status'] ?? []; // array [siswa_id => status]
    
    try {
        $pdo->beginTransaction();
        foreach ($status_arr as $siswa_id => $status) {
            // Cek apakah sudah ada presensi di tanggal ini
            $cek = $pdo->prepare("SELECT id FROM presensi_siswa WHERE kelas_mapel_id=? AND siswa_id=? AND tanggal=?");
            $cek->execute([$id_km, $siswa_id, $tgl]);
            $id_presensi = $cek->fetchColumn();

            if ($id_presensi) {
                $pdo->prepare("UPDATE presensi_siswa SET status=?, dicatat_oleh=? WHERE id=?")
                    ->execute([$status, $pengajar_id, $id_presensi]);
            } else {
                $pdo->prepare("INSERT INTO presensi_siswa (kelas_mapel_id, siswa_id, tanggal, status, dicatat_oleh) VALUES (?,?,?,?,?)")
                    ->execute([$id_km, $siswa_id, $tgl, $status, $pengajar_id]);
            }
        }
        $pdo->commit();
        flash('success', 'Presensi berhasil disimpan.');
    } catch (Exception $e) {
        $pdo->rollBack();
        flash('error', 'Gagal simpan presensi: ' . $e->getMessage());
    }
    redirect("presensi_siswa_halaman_pengajar.php?kelas_mapel_id=$id_km&tanggal=$tgl");
}
?>

<h4>Presensi Siswa</h4>
<form method="get" class="row g-3 my-3 bg-white p-3 rounded shadow-sm">
    <div class="col-md-5">
        <label>Pilih Kelas & Mapel</label>
        <select name="kelas_mapel_id" class="form-select" onchange="this.form.submit()">
            <option value="">-- Pilih --</option>
            <?php foreach ($km_list as $km): ?>
                <option value="<?= $km['id'] ?>" <?= $km_id==$km['id']?'selected':'' ?>><?= sanitize($km['tingkat'].' '.$km['nama_kelas'].' - '.$km['nama_mapel']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-4">
        <label>Tanggal</label>
        <input type="date" name="tanggal" class="form-control" value="<?= $tanggal ?>" onchange="this.form.submit()">
    </div>
</form>

<?php if ($km_id && $siswa_list): ?>
<form method="post">
    <input type="hidden" name="kelas_mapel_id" value="<?= $km_id ?>">
    <input type="hidden" name="tanggal" value="<?= $tanggal ?>">
    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table table-bordered mb-0">
                <thead><tr><th>#</th><th>Nama Siswa</th><th>NIS</th><th>Status Kehadiran</th></tr></thead>
                <tbody>
                    <?php foreach ($siswa_list as $i => $s): ?>
                    <tr>
                        <td><?= $i+1 ?></td>
                        <td><?= sanitize($s['nama']) ?></td>
                        <td><?= $s['nis'] ?></td>
                        <td>
                            <select name="status[<?= $s['siswa_id'] ?>]" class="form-select form-select-sm" style="width:120px">
                                <option value="hadir">Hadir</option>
                                <option value="izin">Izin</option>
                                <option value="sakit">Sakit</option>
                                <option value="alpa">Alpa</option>
                            </select>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-white">
            <button type="submit" name="simpan_presensi" class="btn btn-success">Simpan Presensi</button>
        </div>
    </div>
</form>
<?php elseif ($km_id): ?>
    <div class="alert alert-info">Belum ada siswa di kelas ini, atau Anda belum memilih kelas.</div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer_halaman_pengajar.php'; ?>