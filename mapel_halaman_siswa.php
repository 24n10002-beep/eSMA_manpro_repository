<?php
// mapel_halaman_siswa.php - Daftar Mata Pelajaran Siswa
require_once __DIR__ . '/includes/auth_halaman_siswa.php';
requireSiswa();

$siswa = getLoggedInSiswaData($pdo);
$siswaId = (int)$_SESSION['siswa_id'];
$kelasId = $siswa['kelas_id'] ?? null;

$mapelList = [];
if ($kelasId) {
    $stmt = $pdo->prepare("
        SELECT km.id AS kelas_mapel_id,
               mp.id AS mapel_id, mp.kode_mapel, mp.nama_mapel, mp.deskripsi,
               u.nama AS guru_nama, u.no_hp AS guru_nohp, t.nip AS guru_nip,
               k.nama_kelas, k.tingkat, j.nama_jurusan, ta.nama AS tahun_ajaran,
               (SELECT COUNT(*) FROM materi m WHERE m.kelas_mapel_id = km.id) AS jml_materi,
               (SELECT COUNT(*) FROM penilaian p WHERE p.kelas_mapel_id = km.id AND p.status = 'aktif') AS jml_tugas
        FROM kelas_mapel km
        JOIN mata_pelajaran mp ON mp.id = km.mapel_id
        JOIN pengajar t ON t.id = km.pengajar_id
        JOIN users u ON u.id = t.user_id
        JOIN kelas k ON k.id = km.kelas_id
        JOIN jurusan j ON j.id = k.jurusan_id
        JOIN tahun_ajaran ta ON ta.id = km.tahun_ajaran_id
        WHERE km.kelas_id = ?
        ORDER BY mp.nama_mapel ASC
    ");
    $stmt->execute([$kelasId]);
    $mapelList = $stmt->fetchAll();
} else {
    // Jika belum ada kelas, tampilkan katalog mata pelajaran yang ada di sekolah
    $stmt = $pdo->query("
        SELECT mp.*, j.nama_jurusan
        FROM mata_pelajaran mp
        JOIN jurusan j ON j.id = mp.jurusan_id
        ORDER BY j.nama_jurusan, mp.nama_mapel
    ");
    $allMapel = $stmt->fetchAll();
}

$pageTitle = 'Mata Pelajaran Siswa';
include __DIR__ . '/includes/header_halaman_siswa.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1"><i class="bi bi-journal-bookmark me-2 text-primary"></i>Mata Pelajaran</h4>
        <p class="text-muted small mb-0">Daftar mata pelajaran yang Anda ikuti pada kelas saat ini</p>
    </div>
    <?php if ($kelasId): ?>
        <span class="badge bg-primary px-3 py-2 fs-6">
            <i class="bi bi-door-open me-1"></i> Kelas <?= sanitize($siswa['tingkat'] . ' ' . $siswa['nama_kelas']) ?>
        </span>
    <?php endif; ?>
</div>

<?php if (!$kelasId): ?>
    <div class="alert alert-warning shadow-sm border-0 mb-4">
        <h6 class="fw-bold"><i class="bi bi-exclamation-circle-fill me-1"></i> Kelas Belum Ditetapkan</h6>
        <p class="small mb-2">
            Anda belum ditempatkan dalam kelas aktif oleh administrator. Berikut adalah daftar katalog mata pelajaran umum yang diajarkan di sekolah:
        </p>
    </div>

    <div class="row g-3">
        <?php foreach ($allMapel as $m): ?>
            <div class="col-md-6 col-lg-4">
                <div class="card shadow-sm h-100">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="badge bg-secondary"><?= sanitize($m['kode_mapel']) ?></span>
                            <span class="badge bg-light text-dark border"><?= sanitize($m['nama_jurusan']) ?></span>
                        </div>
                        <h5 class="fw-bold text-primary mb-2"><?= sanitize($m['nama_mapel']) ?></h5>
                        <p class="text-muted small mb-0">
                            <?= sanitize($m['deskripsi'] ?: 'Tidak ada deskripsi mata pelajaran.') ?>
                        </p>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <?php if (empty($mapelList)): ?>
        <div class="card shadow-sm text-center py-5">
            <div class="card-body">
                <i class="bi bi-journal-x fs-1 text-muted d-block mb-3"></i>
                <h5 class="fw-bold text-muted">Belum Ada Mata Pelajaran</h5>
                <p class="text-muted small mb-0">Belum ada mata pelajaran dan guru yang ditugaskan di kelas Anda.</p>
            </div>
        </div>
    <?php else: ?>
        <div class="row g-4">
            <?php foreach ($mapelList as $mp): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card shadow-sm h-100 border-top border-primary border-3">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="badge bg-primary-subtle text-primary fw-bold"><?= sanitize($mp['kode_mapel']) ?></span>
                                <span class="small text-muted"><i class="bi bi-people me-1"></i><?= sanitize($mp['nama_jurusan']) ?></span>
                            </div>

                            <h5 class="fw-bold mb-2 text-dark"><?= sanitize($mp['nama_mapel']) ?></h5>
                            <p class="text-muted small mb-3">
                                <?= sanitize(mb_strimwidth($mp['deskripsi'] ?: 'Pembelajaran mata pelajaran ' . $mp['nama_mapel'], 0, 90, '...')) ?>
                            </p>

                            <div class="p-2 bg-light rounded small mb-3">
                                <div class="d-flex align-items-center mb-1">
                                    <i class="bi bi-person-badge text-primary me-2"></i>
                                    <div>
                                        <div class="fw-semibold"><?= sanitize($mp['guru_nama']) ?></div>
                                        <div class="text-muted" style="font-size: 0.8rem;">NIP: <?= sanitize($mp['guru_nip'] ?: '-') ?></div>
                                    </div>
                                </div>
                            </div>

                            <div class="d-flex justify-content-between text-muted small border-top pt-2 mb-3">
                                <span><i class="bi bi-file-earmark-text me-1 text-info"></i><?= $mp['jml_materi'] ?> Materi</span>
                                <span><i class="bi bi-clipboard-check me-1 text-warning"></i><?= $mp['jml_tugas'] ?> Tugas Aktif</span>
                            </div>

                            <div class="d-flex gap-2">
                                <a href="<?= baseUrl('materi_halaman_siswa.php?mapel_id=' . $mp['mapel_id']) ?>" class="btn btn-sm btn-outline-primary flex-fill">
                                    <i class="bi bi-book me-1"></i> Materi
                                </a>
                                <a href="<?= baseUrl('tugas_halaman_siswa.php?mapel_id=' . $mp['mapel_id']) ?>" class="btn btn-sm btn-outline-secondary flex-fill">
                                    <i class="bi bi-clipboard me-1"></i> Tugas
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer_halaman_siswa.php'; ?>
