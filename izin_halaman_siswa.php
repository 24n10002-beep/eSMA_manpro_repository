<?php
// izin_halaman_siswa.php - Pengajuan Izin / Sakit / Cuti Siswa
require_once __DIR__ . '/includes/auth_halaman_siswa.php';
requireSiswa();

$siswa = getLoggedInSiswaData($pdo);
$siswaId = (int)$_SESSION['siswa_id'];
$kelasId = $siswa['kelas_id'] ?? null;

// PROSES PENGAJUAN IZIN
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $jenis = in_array($_POST['jenis'] ?? '', ['izin', 'sakit', 'cuti']) ? $_POST['jenis'] : 'izin';
    $tglMulai = $_POST['tanggal_mulai'] ?? '';
    $tglSelesai = $_POST['tanggal_selesai'] ?? '';
    $kelasMapelId = !empty($_POST['kelas_mapel_id']) ? (int)$_POST['kelas_mapel_id'] : null;
    $alasan = trim($_POST['alasan'] ?? '');

    if (empty($tglMulai) || empty($tglSelesai) || empty($alasan)) {
        flash('error', 'Tanggal mulai, tanggal selesai, dan alasan wajib diisi.');
    } elseif (strtotime($tglSelesai) < strtotime($tglMulai)) {
        flash('error', 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.');
    } else {
        try {
            $fileBukti = uploadFile('file_bukti', 'izin', ['jpg', 'jpeg', 'png', 'pdf', 'doc', 'docx']);

            $ins = $pdo->prepare("
                INSERT INTO izin_siswa (siswa_id, kelas_mapel_id, tanggal_mulai, tanggal_selesai, jenis, alasan, file_bukti, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, 'menunggu')
            ");
            $ins->execute([$siswaId, $kelasMapelId, $tglMulai, $tglSelesai, $jenis, $alasan, $fileBukti]);

            flash('success', 'Permohonan ' . $jenis . ' berhasil diajukan dan sedang menunggu persetujuan.');
            redirect(baseUrl('izin_halaman_siswa.php'));
        } catch (Exception $e) {
            flash('error', 'Gagal mengajukan izin: ' . $e->getMessage());
        }
    }
}

// Ambil riwayat izin siswa
$stmtIzin = $pdo->prepare("
    SELECT i.*, mp.nama_mapel, mp.kode_mapel, u.nama AS disetujui_nama
    FROM izin_siswa i
    LEFT JOIN kelas_mapel km ON km.id = i.kelas_mapel_id
    LEFT JOIN mata_pelajaran mp ON mp.id = km.mapel_id
    LEFT JOIN tendik t ON t.id = i.disetujui_oleh
    LEFT JOIN users u ON u.id = t.user_id
    WHERE i.siswa_id = ?
    ORDER BY i.id DESC
");
$stmtIzin->execute([$siswaId]);
$riwayatIzin = $stmtIzin->fetchAll();

// Pilihan mata pelajaran jika ingin izin spesifik mapel tertentu
$mapelOptions = [];
if ($kelasId) {
    $stmtOpt = $pdo->prepare("
        SELECT km.id AS kelas_mapel_id, mp.nama_mapel
        FROM kelas_mapel km
        JOIN mata_pelajaran mp ON mp.id = km.mapel_id
        WHERE km.kelas_id = ?
        ORDER BY mp.nama_mapel
    ");
    $stmtOpt->execute([$kelasId]);
    $mapelOptions = $stmtOpt->fetchAll();
}

$pageTitle = 'Pengajuan Izin / Cuti Siswa';
include __DIR__ . '/includes/header_halaman_siswa.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1"><i class="bi bi-envelope-paper me-2 text-primary"></i>Pengajuan Izin / Cuti</h4>
        <p class="text-muted small mb-0">Ajukan permohonan surat izin, sakit, atau cuti dan pantau status persetujuannya</p>
    </div>
</div>

<div class="row g-4">
    <!-- Formulir Pengajuan Izin Baru -->
    <div class="col-lg-5">
        <div class="card shadow-sm">
            <div class="card-header bg-white py-3">
                <h6 class="fw-bold mb-0 text-primary">
                    <i class="bi bi-pencil-square me-1"></i> Form Pengajuan Izin Baru
                </h6>
            </div>
            <div class="card-body">
                <form method="post" enctype="multipart/form-data">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Jenis Permohonan <span class="text-danger">*</span></label>
                        <select name="jenis" class="form-select" required>
                            <option value="izin">Izin (Keperluan Keluarga / Acara Pribadi)</option>
                            <option value="sakit">Sakit (Kondisi Kesehatan)</option>
                            <option value="cuti">Cuti Siswa</option>
                        </select>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Tanggal Mulai <span class="text-danger">*</span></label>
                            <input type="date" name="tanggal_mulai" class="form-control" required value="<?= date('Y-m-d') ?>">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Tanggal Selesai <span class="text-danger">*</span></label>
                            <input type="date" name="tanggal_selesai" class="form-control" required value="<?= date('Y-m-d') ?>">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Untuk Mata Pelajaran (Opsional):</label>
                        <select name="kelas_mapel_id" class="form-select">
                            <option value="">-- Semua Mata Pelajaran (Seharian Penuh) --</option>
                            <?php foreach ($mapelOptions as $mo): ?>
                                <option value="<?= $mo['kelas_mapel_id'] ?>">
                                    <?= sanitize($mo['nama_mapel']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Alasan Permohonan <span class="text-danger">*</span></label>
                        <textarea name="alasan" class="form-control" rows="3" placeholder="Jelaskan alasan izin Anda..." required></textarea>
                    </div>

                    <div class="mb-4">
                        <label class="form-label small fw-semibold">Lampiran Bukti (Surat Dokter / Surat Orang Tua):</label>
                        <input type="file" name="file_bukti" class="form-control" accept=".jpg,.jpeg,.png,.pdf,.doc,.docx">
                        <div class="form-text small">Dianjurkan melampirkan foto surat dokter jika sakit (Maks 15MB).</div>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
                        <i class="bi bi-send me-1"></i> Kirim Pengajuan Izin
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Riwayat Pengajuan Izin -->
    <div class="col-lg-7">
        <div class="card shadow-sm">
            <div class="card-header bg-white py-3">
                <h6 class="fw-bold mb-0 text-primary">
                    <i class="bi bi-clock-history me-1"></i> Riwayat Pengajuan Izin Anda
                </h6>
            </div>
            <div class="card-body p-0">
                <?php if (empty($riwayatIzin)): ?>
                    <div class="text-center py-5 text-muted">
                        <i class="bi bi-envelope-x fs-1 d-block mb-2"></i>
                        Belum ada permohonan izin atau sakit yang diajukan.
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Jenis</th>
                                    <th>Periode</th>
                                    <th>Keterangan / Mapel</th>
                                    <th>Bukti</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($riwayatIzin as $r): ?>
                                    <tr>
                                        <td>
                                            <span class="badge bg-<?= $r['jenis'] === 'sakit' ? 'warning text-dark' : ($r['jenis'] === 'izin' ? 'info text-dark' : 'secondary') ?>">
                                                <?= ucfirst($r['jenis']) ?>
                                            </span>
                                            <div class="text-muted" style="font-size: 0.75rem;">
                                                <?= formatTanggal($r['tanggal_pengajuan']) ?>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="small fw-semibold"><?= formatTanggal($r['tanggal_mulai']) ?></div>
                                            <div class="small text-muted">s/d <?= formatTanggal($r['tanggal_selesai']) ?></div>
                                        </td>
                                        <td>
                                            <div class="small"><?= sanitize($r['alasan']) ?></div>
                                            <?php if ($r['nama_mapel']): ?>
                                                <span class="badge bg-light text-muted border">Mapel: <?= sanitize($r['nama_mapel']) ?></span>
                                            <?php else: ?>
                                                <span class="badge bg-light text-muted border">Semua Mapel</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if (!empty($r['file_bukti'])): ?>
                                                <?php
                                                $buktiUrl = str_starts_with($r['file_bukti'], 'http')
                                                    ? $r['file_bukti']
                                                    : (str_starts_with($r['file_bukti'], '/') ? $r['file_bukti'] : baseUrl($r['file_bukti']));
                                                ?>
                                                <a href="<?= $buktiUrl ?>" target="_blank" class="btn btn-sm btn-outline-secondary" title="Lihat Bukti">
                                                    <i class="bi bi-paperclip"></i>
                                                </a>
                                            <?php else: ?>
                                                <span class="text-muted small">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($r['status'] === 'disetujui'): ?>
                                                <span class="badge bg-success"><i class="bi bi-check-circle me-1"></i>Disetujui</span>
                                                <?php if ($r['disetujui_nama']): ?>
                                                    <div class="text-muted" style="font-size: 0.72rem;">oleh <?= sanitize($r['disetujui_nama']) ?></div>
                                                <?php endif; ?>
                                            <?php elseif ($r['status'] === 'ditolak'): ?>
                                                <span class="badge bg-danger"><i class="bi bi-x-circle me-1"></i>Ditolak</span>
                                            <?php else: ?>
                                                <span class="badge bg-warning text-dark"><i class="bi bi-hourglass-split me-1"></i>Menunggu</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer_halaman_siswa.php'; ?>
