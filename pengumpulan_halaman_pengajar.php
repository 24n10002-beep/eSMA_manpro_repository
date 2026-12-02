<?php
require_once __DIR__ . '/../includes/header_halaman_pengajar.php';
requirepengajar();

$pengajar_id = $_SESSION['pengajar_id'];

// Beri Nilai
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['beri_nilai'])) {
    $id_pengumpulan = (int)$_POST['id_pengumpulan'];
    $nilai = $_POST['nilai'];
    $catatan = trim($_POST['catatan_guru']);
    
    try {
        $pdo->prepare("UPDATE pengumpulan SET status='dinilai', nilai=?, catatan_guru=? WHERE id=?")
            ->execute([$nilai, $catatan, $id_pengumpulan]);
        flash('success', 'Nilai berhasil disimpan.');
    } catch (Exception $e) { flash('error', 'Gagal: '.$e->getMessage()); }
    redirect('pengumpulan_halaman_pengajar.php');
}

// Hanya ambil pengumpulan dari penilaian yang dibuat oleh pengajar ini
$sql = "
    SELECT pg.*, p.jenis, p.judul, u.nama AS siswa_nama, s.nis
    FROM pengumpulan pg
    JOIN penilaian p ON p.id = pg.penilaian_id
    JOIN siswa s ON s.id = pg.siswa_id
    JOIN users u ON u.id = s.user_id
    WHERE p.pengajar_id = ?
    ORDER BY pg.id DESC
";
$stmt = $pdo->prepare($sql);
$stmt->execute([$pengajar_id]);
$list = $stmt->fetchAll();
?>
<h4>Periksa & Beri Nilai Tugas Siswa (UTS/UAS)</h4>
<div class="table-responsive mt-3">
    <table class="table table-bordered">
        <thead><tr><th>#</th><th>Jenis</th><th>Judul Penilaian</th><th>Siswa</th><th>Jawaban</th><th>Status</th><th>Nilai</th><th>Aksi</th></tr></thead>
        <tbody>
            <?php foreach ($list as $i => $r): ?>
            <tr>
                <td><?= $i+1 ?></td>
                <td><?= $r['jenis'] ?></td>
                <td><?= sanitize($r['judul']) ?></td>
                <td><?= sanitize($r['siswa_nama']) ?> (<?= $r['nis'] ?>)</td>
                <td><?= nl2br(sanitize($r['jawaban'])) ?></td>
                <td><span class="badge bg-secondary"><?= $r['status'] ?></span></td>
                <td><?= $r['nilai'] ?? '-' ?></td>
                <td>
                    <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#modalNilai<?= $r['id'] ?>">Beri Nilai</button>
                    
                    <!-- Modal Nilai -->
                    <div class="modal fade" id="modalNilai<?= $r['id'] ?>" tabindex="-1">
                        <div class="modal-dialog">
                            <form method="post" class="modal-content">
                                <div class="modal-header"><h5 class="modal-title">Beri Nilai - <?= sanitize($r['siswa_nama']) ?></h5></div>
                                <div class="modal-body">
                                    <input type="hidden" name="id_pengumpulan" value="<?= $r['id'] ?>">
                                    <div class="mb-2"><label>Nilai (0-100)</label><input type="number" step="0.01" name="nilai" class="form-control" required value="<?= $r['nilai'] ?>"></div>
                                    <div class="mb-2"><label>Catatan</label><textarea name="catatan_guru" class="form-control"><?= sanitize($r['catatan_guru']) ?></textarea></div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                                    <button type="submit" name="beri_nilai" class="btn btn-primary">Simpan Nilai</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php include __DIR__ . '/../includes/footer_halaman_pengajar.php'; ?>