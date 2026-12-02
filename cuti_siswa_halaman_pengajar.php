<?php
require_once __DIR__ . '/../includes/header_halaman_pengajar.php';
requirepengajar();

$id = (int)($_GET['id'] ?? 0);
$action = $_GET['action'] ?? 'list';

if ($action === 'approve' && $id) {
    try {
        // pengajar ID disimpan di disetujui_oleh
        $pdo->prepare("UPDATE izin_siswa SET status='disetujui', disetujui_oleh=? WHERE id=?")
            ->execute([$_SESSION['pengajar_id'], $id]);
        flash('success', 'Izin siswa disetujui.');
    } catch (Exception $e) { flash('error', 'Gagal: '.$e->getMessage()); }
    redirect('cuti_siswa_halaman_pengajar.php');
}

if ($action === 'reject' && $id) {
    try {
        $pdo->prepare("UPDATE izin_siswa SET status='ditolak', disetujui_oleh=? WHERE id=?")
            ->execute([$_SESSION['pengajar_id'], $id]);
        flash('success', 'Izin siswa ditolak.');
    } catch (Exception $e) { flash('error', 'Gagal: '.$e->getMessage()); }
    redirect('cuti_siswa_halaman_pengajar.php');
}

$list = $pdo->query("
    SELECT i.*, u.nama AS siswa_nama, s.nis
    FROM izin_siswa i
    JOIN siswa s ON s.id=i.siswa_id
    JOIN users u ON u.id=s.user_id
    ORDER BY i.id DESC
")->fetchAll();
?>
<h4>Persetujuan Izin / Cuti Siswa</h4>
<div class="table-responsive mt-3">
    <table class="table table-bordered table-striped">
        <thead>
            <tr><th>#</th><th>Siswa</th><th>Mulai</th><th>Selesai</th><th>Jenis</th><th>Alasan</th><th>Status</th><th>Aksi</th></tr>
        </thead>
        <tbody>
            <?php foreach ($list as $i => $r): ?>
            <tr>
                <td><?= $i+1 ?></td>
                <td><?= sanitize($r['siswa_nama']) ?></td>
                <td><?= formatTanggal($r['tanggal_mulai']) ?></td>
                <td><?= formatTanggal($r['tanggal_selesai']) ?></td>
                <td><?= $r['jenis'] ?></td>
                <td><?= sanitize($r['alasan']) ?></td>
                <td><span class="badge bg-<?= $r['status']=='disetujui'?'success':($r['status']=='ditolak'?'danger':'warning') ?>"><?= $r['status'] ?></span></td>
                <td>
                    <?php if ($r['status'] === 'menunggu'): ?>
                        <a href="?action=approve&id=<?= $r['id'] ?>" class="btn btn-sm btn-success">Setujui</a>
                        <a href="?action=reject&id=<?= $r['id'] ?>" class="btn btn-sm btn-danger">Tolak</a>
                    <?php else: ?>
                        <span class="text-muted">Selesai</span>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php include __DIR__ . '/../includes/footer_halaman_pengajar.php'; ?>