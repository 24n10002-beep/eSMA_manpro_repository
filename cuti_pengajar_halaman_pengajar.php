<?php
require_once __DIR__ . '/../includes/header_halaman_pengajar.php';
requirepengajar();

$pengajar_id = $_SESSION['pengajar_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mulai = $_POST['tanggal_mulai'];
    $selesai = $_POST['tanggal_selesai'];
    $jenis = $_POST['jenis'];
    $alasan = trim($_POST['alasan']);
    try {
        // Insert dengan status default 'menunggu' dan disetujui_oleh NULL
        $pdo->prepare("INSERT INTO izin_pengajar (pengajar_id, tanggal_mulai, tanggal_selesai, jenis, alasan, status) VALUES (?,?,?,?,?, 'menunggu')")
            ->execute([$pengajar_id, $mulai, $selesai, $jenis, $alasan]);
        flash('success', 'Pengajuan cuti berhasil dikirim ke Kepala Sekolah.');
    } catch (Exception $e) { flash('error', 'Gagal: '.$e->getMessage()); }
    redirect('cuti_pengajar_halaman_pengajar.php');
}

// Hanya tampilkan riwayat milik pengajar yang login
$stmt = $pdo->prepare("SELECT * FROM izin_pengajar WHERE pengajar_id = ? ORDER BY id DESC");
$stmt->execute([$pengajar_id]);
$riwayat = $stmt->fetchAll();
?>
<h4>Pengajuan Cuti / Izin Saya</h4>
<div class="row mt-3">
    <div class="col-md-4">
        <div class="card shadow-sm">
            <div class="card-header bg-white fw-bold">Buat Pengajuan Baru</div>
            <div class="card-body">
                <form method="post">
                    <div class="mb-2"><label>Mulai</label><input type="date" name="tanggal_mulai" class="form-control" required></div>
                    <div class="mb-2"><label>Selesai</label><input type="date" name="tanggal_selesai" class="form-control" required></div>
                    <div class="mb-2"><label>Jenis</label>
                        <select name="jenis" class="form-select">
                            <option value="izin">Izin</option><option value="sakit">Sakit</option><option value="cuti">Cuti</option>
                        </select>
                    </div>
                    <div class="mb-2"><label>Alasan</label><textarea name="alasan" class="form-control" required></textarea></div>
                    <button class="btn btn-primary w-100">Ajukan</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-md-8">
        <div class="card shadow-sm">
            <div class="card-header bg-white fw-bold">Riwayat Pengajuan (Hanya Lihat)</div>
            <div class="table-responsive">
                <table class="table table-sm table-striped mb-0">
                    <thead><tr><th>#</th><th>Mulai</th><th>Selesai</th><th>Jenis</th><th>Status</th></tr></thead>
                    <tbody>
                        <?php foreach ($riwayat as $i => $r): ?>
                        <tr>
                            <td><?= $i+1 ?></td>
                            <td><?= formatTanggal($r['tanggal_mulai']) ?></td>
                            <td><?= formatTanggal($r['tanggal_selesai']) ?></td>
                            <td><?= $r['jenis'] ?></td>
                            <td><span class="badge bg-<?= $r['status']=='disetujui'?'success':($r['status']=='ditolak'?'danger':'warning') ?>"><?= $r['status'] ?></span></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer_halaman_pengajar.php'; ?>