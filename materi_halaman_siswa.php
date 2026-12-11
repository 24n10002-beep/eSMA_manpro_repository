<?php
// materi_halaman_siswa.php - Materi Pembelajaran Siswa
require_once __DIR__ . '/includes/auth_halaman_siswa.php';
requireSiswa();

$siswa = getLoggedInSiswaData($pdo);
$siswaId = (int)$_SESSION['siswa_id'];
$kelasId = $siswa['kelas_id'] ?? null;

$filterMapelId = isset($_GET['mapel_id']) ? (int)$_GET['mapel_id'] : 0;

$materiList = [];
$filterMapelOptions = [];

if ($kelasId) {
    // Ambil daftar mapel untuk dropdown filter
    $stmtOpt = $pdo->prepare("
        SELECT DISTINCT mp.id, mp.nama_mapel, mp.kode_mapel
        FROM kelas_mapel km
        JOIN mata_pelajaran mp ON mp.id = km.mapel_id
        WHERE km.kelas_id = ?
        ORDER BY mp.nama_mapel ASC
    ");
    $stmtOpt->execute([$kelasId]);
    $filterMapelOptions = $stmtOpt->fetchAll();

    // Query materi sesuai kelas dan filter jika ada
    $sql = "
        SELECT m.*, mp.id AS mapel_id, mp.nama_mapel, mp.kode_mapel,
               u.nama AS guru_nama
        FROM materi m
        JOIN kelas_mapel km ON km.id = m.kelas_mapel_id
        JOIN mata_pelajaran mp ON mp.id = km.mapel_id
        JOIN pengajar t ON t.id = km.pengajar_id
        JOIN users u ON u.id = t.user_id
        WHERE km.kelas_id = ?
    ";
    $params = [$kelasId];

    if ($filterMapelId > 0) {
        $sql .= " AND mp.id = ?";
        $params[] = $filterMapelId;
    }

    $sql .= " ORDER BY m.tanggal_upload DESC, m.id DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $materiList = $stmt->fetchAll();
}

$pageTitle = 'Materi Pembelajaran';
include __DIR__ . '/includes/header_halaman_siswa.php';
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4">
    <div>
        <h4 class="fw-bold mb-1"><i class="bi bi-book me-2 text-primary"></i>Materi Pembelajaran</h4>
        <p class="text-muted small mb-0">Akses dokumen, modul, slide, dan video materi dari bapak/ibu guru pengampu</p>
    </div>
    <div class="mt-3 mt-md-0">
        <form method="get" class="d-flex align-items-center gap-2">
            <label class="small text-muted text-nowrap">Filter Mapel:</label>
            <select name="mapel_id" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="0">-- Semua Mata Pelajaran --</option>
                <?php foreach ($filterMapelOptions as $opt): ?>
                    <option value="<?= $opt['id'] ?>" <?= $filterMapelId === (int)$opt['id'] ? 'selected' : '' ?>>
                        <?= sanitize($opt['nama_mapel']) ?> (<?= sanitize($opt['kode_mapel']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if ($filterMapelId > 0): ?>
                <a href="<?= baseUrl('materi_halaman_siswa.php') ?>" class="btn btn-sm btn-outline-secondary">Reset</a>
            <?php endif; ?>
        </form>
    </div>
</div>

<?php if (!$kelasId): ?>
    <div class="alert alert-warning shadow-sm border-0">
        <i class="bi bi-exclamation-triangle-fill me-2"></i>
        Anda belum terdaftar dalam kelas aktif. Silakan hubungi admin sekolah untuk melihat materi kelas Anda.
    </div>
<?php elseif (empty($materiList)): ?>
    <div class="card shadow-sm text-center py-5">
        <div class="card-body">
            <i class="bi bi-journal-x fs-1 text-muted d-block mb-3"></i>
            <h5 class="fw-bold text-muted">Belum Ada Materi</h5>
            <p class="text-muted small mb-0">
                <?= $filterMapelId > 0 ? 'Belum ada materi untuk mata pelajaran yang dipilih.' : 'Belum ada materi pelajaran yang diunggah oleh guru di kelas Anda.' ?>
            </p>
        </div>
    </div>
<?php else: ?>
    <div class="row g-4">
        <?php foreach ($materiList as $mat): ?>
            <div class="col-md-6 col-lg-4">
                <div class="card shadow-sm h-100">
                    <div class="card-body d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="badge bg-primary-subtle text-primary"><?= sanitize($mat['nama_mapel']) ?></span>
                            <small class="text-muted"><?= formatTanggal($mat['tanggal_upload']) ?></small>
                        </div>

                        <h5 class="fw-bold text-dark mb-2"><?= sanitize($mat['judul']) ?></h5>

                        <div class="text-muted small mb-3 flex-grow-1">
                            <?= nl2br(sanitize($mat['deskripsi'] ?: 'Tidak ada deskripsi tambahan.')) ?>
                        </div>

                        <div class="border-top pt-2 mb-3 small text-muted">
                            <i class="bi bi-person me-1"></i> Pengajar: <span class="fw-semibold text-dark"><?= sanitize($mat['guru_nama']) ?></span>
                        </div>

                        <div class="d-flex flex-column gap-2 mt-auto">
                            <?php if (!empty($mat['file_materi'])): ?>
                                <?php
                                $fileUrl = str_starts_with($mat['file_materi'], 'http')
                                    ? $mat['file_materi']
                                    : (str_starts_with($mat['file_materi'], '/') ? $mat['file_materi'] : baseUrl($mat['file_materi']));
                                ?>
                                <a href="<?= $fileUrl ?>" target="_blank" class="btn btn-sm btn-outline-primary d-flex align-items-center justify-content-center">
                                    <i class="bi bi-download me-2"></i> Unduh File Materi
                                </a>
                            <?php endif; ?>

                            <?php if (!empty($mat['link_video'])): ?>
                                <a href="<?= sanitize($mat['link_video']) ?>" target="_blank" class="btn btn-sm btn-danger d-flex align-items-center justify-content-center">
                                    <i class="bi bi-play-circle me-2"></i> Tonton Video Pembelajaran
                                </a>
                            <?php endif; ?>

                            <?php if (empty($mat['file_materi']) && empty($mat['link_video'])): ?>
                                <span class="text-muted small text-center fst-italic">Materi berbentuk teks/catatan</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer_halaman_siswa.php'; ?>
