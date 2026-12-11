<?php
// tugas_detail_halaman_siswa.php - Detail dan Pengumpulan Tugas Siswa
require_once __DIR__ . '/includes/auth_halaman_siswa.php';
requireSiswa();

$siswa = getLoggedInSiswaData($pdo);
$siswaId = (int)$_SESSION['siswa_id'];
$kelasId = $siswa['kelas_id'] ?? null;
$penilaianId = (int)($_GET['id'] ?? 0);

if (!$penilaianId || !$kelasId) {
    flash('error', 'Tugas atau penilaian tidak ditemukan.');
    redirect(baseUrl('tugas_halaman_siswa.php'));
}

// Ambil detail penilaian untuk kelas siswa ini
$stmt = $pdo->prepare("
    SELECT p.*, mp.nama_mapel, mp.kode_mapel, u.nama AS guru_nama, t.nip AS guru_nip
    FROM penilaian p
    JOIN kelas_mapel km ON km.id = p.kelas_mapel_id
    JOIN mata_pelajaran mp ON mp.id = km.mapel_id
    JOIN pengajar t ON t.id = km.pengajar_id
    JOIN users u ON u.id = t.user_id
    WHERE p.id = ? AND km.kelas_id = ?
");
$stmt->execute([$penilaianId, $kelasId]);
$penilaian = $stmt->fetch();

if (!$penilaian) {
    flash('error', 'Anda tidak memiliki akses ke tugas ini atau tugas tidak tersedia.');
    redirect(baseUrl('tugas_halaman_siswa.php'));
}

// Ambil data pengumpulan siswa (jika sudah pernah submit)
$stmtKumpul = $pdo->prepare("SELECT * FROM pengumpulan WHERE penilaian_id = ? AND siswa_id = ?");
$stmtKumpul->execute([$penilaianId, $siswaId]);
$pengumpulan = $stmtKumpul->fetch();

$isExpired = $penilaian['deadline'] && strtotime($penilaian['deadline']) < time();

// PROSES PENGUMPULAN JAWABAN
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $jawaban = trim($_POST['jawaban'] ?? '');

    try {
        // Upload file jika ada
        $uploadedFilePath = uploadFile('file_jawaban', 'tugas');
        $filePathToSave = $uploadedFilePath ?: ($pengumpulan['file_jawaban'] ?? null);

        if (empty($jawaban) && empty($filePathToSave)) {
            throw new Exception("Silakan ketikkan jawaban atau lampirkan file jawaban tugas Anda.");
        }

        // Tentukan status pengumpulan
        $statusKumpul = 'terkirim';
        if ($isExpired) {
            $statusKumpul = 'terlambat';
        }

        if ($pengumpulan) {
            // Update submission yang sudah ada
            $upd = $pdo->prepare("
                UPDATE pengumpulan
                SET jawaban = ?, file_jawaban = ?, tanggal_kumpul = NOW(), status = ?
                WHERE id = ?
            ");
            $upd->execute([$jawaban, $filePathToSave, $statusKumpul, $pengumpulan['id']]);
            flash('success', 'Jawaban tugas Anda berhasil diperbarui.');
        } else {
            // Insert submission baru
            $ins = $pdo->prepare("
                INSERT INTO pengumpulan (penilaian_id, siswa_id, jawaban, file_jawaban, tanggal_kumpul, status)
                VALUES (?, ?, ?, ?, NOW(), ?)
            ");
            $ins->execute([$penilaianId, $siswaId, $jawaban, $filePathToSave, $statusKumpul]);
            flash('success', 'Tugas berhasil dikumpulkan!');
        }

        redirect(baseUrl('tugas_detail_halaman_siswa.php?id=' . $penilaianId));
    } catch (Exception $e) {
        flash('error', $e->getMessage());
    }
}

$pageTitle = 'Detail Tugas: ' . $penilaian['judul'];
include __DIR__ . '/includes/header_halaman_siswa.php';
?>

<div class="mb-3">
    <a href="<?= baseUrl('tugas_halaman_siswa.php') ?>" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar Tugas
    </a>
</div>

<div class="row g-4">
    <!-- Kolom Kiri: Informasi Tugas & Soal -->
    <div class="col-lg-7">
        <div class="card shadow-sm mb-4">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div>
                        <span class="badge bg-<?= $penilaian['jenis'] === 'UAS' ? 'danger' : ($penilaian['jenis'] === 'UTS' ? 'warning text-dark' : 'primary') ?> fs-6 mb-2">
                            <?= $penilaian['jenis'] ?>
                        </span>
                        <h4 class="fw-bold mb-1 text-dark"><?= sanitize($penilaian['judul']) ?></h4>
                        <div class="text-muted small">
                            <i class="bi bi-journal-bookmark me-1"></i><?= sanitize($penilaian['nama_mapel']) ?>
                            &bull; <i class="bi bi-person me-1"></i><?= sanitize($penilaian['guru_nama']) ?> (NIP: <?= sanitize($penilaian['guru_nip'] ?: '-') ?>)
                        </div>
                    </div>
                </div>

                <div class="row g-2 mb-4 p-3 bg-light rounded small">
                    <div class="col-sm-6">
                        <span class="text-muted d-block">Tanggal Mulai:</span>
                        <span class="fw-semibold"><?= formatDatetime($penilaian['tanggal_mulai']) ?></span>
                    </div>
                    <div class="col-sm-6">
                        <span class="text-muted d-block">Batas Waktu (Deadline):</span>
                        <span class="fw-semibold <?= $isExpired ? 'text-danger' : 'text-dark' ?>">
                            <?= formatDatetime($penilaian['deadline']) ?>
                            <?= $isExpired ? ' (Sudah Berakhir)' : '' ?>
                        </span>
                    </div>
                </div>

                <h6 class="fw-bold text-primary mb-2"><i class="bi bi-card-text me-1"></i> Instruksi / Deskripsi Soal</h6>
                <div class="p-3 border rounded bg-white mb-4">
                    <?= nl2br(sanitize($penilaian['deskripsi'] ?: 'Tidak ada deskripsi tertulis. Silakan unduh file soal jika tersedia.')) ?>
                </div>

                <?php if (!empty($penilaian['file_soal'])): ?>
                    <h6 class="fw-bold text-primary mb-2"><i class="bi bi-paperclip me-1"></i> Lampiran File Soal</h6>
                    <?php
                    $fileSoalUrl = str_starts_with($penilaian['file_soal'], 'http')
                        ? $penilaian['file_soal']
                        : (str_starts_with($penilaian['file_soal'], '/') ? $penilaian['file_soal'] : baseUrl($penilaian['file_soal']));
                    ?>
                    <div class="d-flex align-items-center justify-content-between p-3 border rounded bg-light mb-3">
                        <div class="d-flex align-items-center">
                            <i class="bi bi-file-earmark-arrow-down fs-2 text-primary me-3"></i>
                            <div>
                                <div class="fw-semibold"><?= basename($penilaian['file_soal']) ?></div>
                                <small class="text-muted">Unduh lembar soal atau panduan tugas</small>
                            </div>
                        </div>
                        <a href="<?= $fileSoalUrl ?>" target="_blank" class="btn btn-sm btn-primary">
                            <i class="bi bi-download me-1"></i> Unduh Soal
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Kolom Kanan: Lembar Jawaban & Status Pengumpulan -->
    <div class="col-lg-5">
        <!-- Status Penilaian jika sudah dinilai pengajar -->
        <?php if ($pengumpulan && $pengumpulan['status'] === 'dinilai'): ?>
            <div class="card shadow-sm border-success border-2 mb-4">
                <div class="card-header bg-success text-white fw-bold d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-award-fill me-1"></i> Hasil Penilaian Pengajar</span>
                    <span class="badge bg-white text-success fs-6"><?= $pengumpulan['nilai'] ?> / 100</span>
                </div>
                <div class="card-body">
                    <h6 class="fw-bold text-muted small mb-1">Catatan / Komentar Pengajar:</h6>
                    <div class="p-3 bg-light rounded fst-italic text-dark">
                        <?= nl2br(sanitize($pengumpulan['catatan_guru'] ?: 'Tugas dinilai dengan baik tanpa catatan tambahan.')) ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Form Pengumpulan / Jawaban -->
        <div class="card shadow-sm">
            <div class="card-header bg-white py-3">
                <h6 class="fw-bold mb-0 text-primary">
                    <i class="bi bi-upload me-1"></i> <?= $pengumpulan ? 'Jawaban Anda' : 'Kumpulkan Jawaban' ?>
                </h6>
            </div>
            <div class="card-body">
                <?php if ($pengumpulan): ?>
                    <div class="mb-3 p-3 bg-light rounded small">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">Status Pengumpulan:</span>
                            <span class="badge bg-<?= $pengumpulan['status'] === 'dinilai' ? 'success' : ($pengumpulan['status'] === 'terlambat' ? 'warning text-dark' : 'primary') ?>">
                                <?= ucfirst($pengumpulan['status']) ?>
                            </span>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">Waktu Kumpul:</span>
                            <span class="fw-semibold"><?= formatDatetime($pengumpulan['tanggal_kumpul']) ?></span>
                        </div>
                    </div>

                    <?php if (!empty($pengumpulan['file_jawaban'])): ?>
                        <?php
                        $fileJwbUrl = str_starts_with($pengumpulan['file_jawaban'], 'http')
                            ? $pengumpulan['file_jawaban']
                            : (str_starts_with($pengumpulan['file_jawaban'], '/') ? $pengumpulan['file_jawaban'] : baseUrl($pengumpulan['file_jawaban']));
                        ?>
                        <div class="p-3 border rounded mb-3 bg-white">
                            <div class="small text-muted mb-1">File Terlampir:</div>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="fw-semibold text-truncate me-2">
                                    <i class="bi bi-file-earmark-check text-success me-1"></i><?= basename($pengumpulan['file_jawaban']) ?>
                                </span>
                                <a href="<?= $fileJwbUrl ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-eye me-1"></i> Buka
                                </a>
                            </div>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>

                <?php if ($isExpired && !$pengumpulan): ?>
                    <div class="alert alert-danger small mb-0">
                        <i class="bi bi-exclamation-triangle-fill me-1"></i>
                        Batas waktu pengumpulan telah terlewat. Anda tidak dapat lagi mengirimkan jawaban untuk tugas ini.
                    </div>
                <?php else: ?>
                    <form method="post" enctype="multipart/form-data">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Jawaban Tertulis (Opsional / Penjelasan):</label>
                            <textarea name="jawaban" class="form-control" rows="4" placeholder="Ketik jawaban tugas atau catatan di sini..."><?= sanitize($pengumpulan['jawaban'] ?? '') ?></textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-semibold">
                                <?= $pengumpulan && !empty($pengumpulan['file_jawaban']) ? 'Ganti File Jawaban (Opsional)' : 'Unggah File Dokumen Jawaban' ?>:
                            </label>
                            <input type="file" name="file_jawaban" class="form-control" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.zip,.rar,.jpg,.jpeg,.png">
                            <div class="form-text small">
                                Format didukung: PDF, Word, Excel, PowerPoint, ZIP, Gambar (Maks 15MB).
                            </div>
                        </div>

                        <?php if ($isExpired): ?>
                            <div class="alert alert-warning small mb-3">
                                <i class="bi bi-exclamation-circle me-1"></i> Batas waktu sudah lewat. Pengumpulan Anda akan ditandai <strong>Terlambat</strong>.
                            </div>
                        <?php endif; ?>

                        <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
                            <i class="bi bi-cloud-arrow-up me-1"></i> <?= $pengumpulan ? 'Perbarui Jawaban' : 'Kirim Jawaban' ?>
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer_halaman_siswa.php'; ?>
