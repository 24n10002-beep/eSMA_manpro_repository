<?php
// tugas_halaman_siswa.php - Daftar Tugas, UTS, dan UAS Siswa
require_once __DIR__ . '/includes/auth_halaman_siswa.php';
requireSiswa();

$siswa = getLoggedInSiswaData($pdo);
$siswaId = (int)$_SESSION['siswa_id'];
$kelasId = $siswa['kelas_id'] ?? null;

$filterJenis = $_GET['jenis'] ?? '';
$filterMapel = (int)($_GET['mapel_id'] ?? 0);
$filterStatus = $_GET['status'] ?? '';

$tugasList = [];
$mapelOptions = [];

if ($kelasId) {
    // Dropdown mapel
    $stmtOpt = $pdo->prepare("
        SELECT DISTINCT mp.id, mp.nama_mapel
        FROM kelas_mapel km
        JOIN mata_pelajaran mp ON mp.id = km.mapel_id
        WHERE km.kelas_id = ?
        ORDER BY mp.nama_mapel
    ");
    $stmtOpt->execute([$kelasId]);
    $mapelOptions = $stmtOpt->fetchAll();

    $sql = "
        SELECT p.*, mp.nama_mapel, mp.kode_mapel, u.nama AS guru_nama,
               pg.id AS pengumpulan_id, pg.status AS status_kumpul, pg.nilai, pg.tanggal_kumpul
        FROM penilaian p
        JOIN kelas_mapel km ON km.id = p.kelas_mapel_id
        JOIN mata_pelajaran mp ON mp.id = km.mapel_id
        JOIN tendik t ON t.id = km.tendik_id
        JOIN users u ON u.id = t.user_id
        LEFT JOIN pengumpulan pg ON pg.penilaian_id = p.id AND pg.siswa_id = ?
        WHERE km.kelas_id = ? AND p.status != 'draft'
    ";
    $params = [$siswaId, $kelasId];

    if ($filterJenis !== '' && in_array($filterJenis, ['tugas', 'UTS', 'UAS'])) {
        $sql .= " AND p.jenis = ?";
        $params[] = $filterJenis;
    }

    if ($filterMapel > 0) {
        $sql .= " AND mp.id = ?";
        $params[] = $filterMapel;
    }

    if ($filterStatus === 'belum') {
        $sql .= " AND pg.id IS NULL";
    } elseif ($filterStatus === 'sudah') {
        $sql .= " AND pg.id IS NOT NULL";
    } elseif ($filterStatus === 'dinilai') {
        $sql .= " AND pg.status = 'dinilai'";
    }

    $sql .= " ORDER BY (p.deadline IS NULL), p.deadline ASC, p.id DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $tugasList = $stmt->fetchAll();
}

$pageTitle = 'Tugas & Ujian Siswa';
include __DIR__ . '/includes/header_halaman_siswa.php';
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4">
    <div>
        <h4 class="fw-bold mb-1"><i class="bi bi-clipboard-check me-2 text-primary"></i>Tugas & Ujian</h4>
        <p class="text-muted small mb-0">Daftar penugasan, UTS, dan UAS yang perlu Anda kerjakan dan kumpulkan</p>
    </div>
</div>

<!-- Filter Bar -->
<div class="card shadow-sm border-0 mb-4">
    <div class="card-body">
        <form method="get" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small text-muted">Kategori / Jenis</label>
                <select name="jenis" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">-- Semua Jenis --</option>
                    <option value="tugas" <?= $filterJenis === 'tugas' ? 'selected' : '' ?>>Tugas Mandiri</option>
                    <option value="UTS" <?= $filterJenis === 'UTS' ? 'selected' : '' ?>>Ujian Tengah Semester (UTS)</option>
                    <option value="UAS" <?= $filterJenis === 'UAS' ? 'selected' : '' ?>>Ujian Akhir Semester (UAS)</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small text-muted">Mata Pelajaran</label>
                <select name="mapel_id" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="0">-- Semua Mapel --</option>
                    <?php foreach ($mapelOptions as $mo): ?>
                        <option value="<?= $mo['id'] ?>" <?= $filterMapel === (int)$mo['id'] ? 'selected' : '' ?>>
                            <?= sanitize($mo['nama_mapel']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small text-muted">Status Pengumpulan</label>
                <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">-- Semua Status --</option>
                    <option value="belum" <?= $filterStatus === 'belum' ? 'selected' : '' ?>>Belum Dikumpulkan</option>
                    <option value="sudah" <?= $filterStatus === 'sudah' ? 'selected' : '' ?>>Sudah Dikumpulkan</option>
                    <option value="dinilai" <?= $filterStatus === 'dinilai' ? 'selected' : '' ?>>Sudah Dinilai</option>
                </select>
            </div>
            <div class="col-md-2">
                <a href="<?= baseUrl('tugas_halaman_siswa.php') ?>" class="btn btn-sm btn-outline-secondary w-100">
                    <i class="bi bi-arrow-clockwise me-1"></i> Reset
                </a>
            </div>
        </form>
    </div>
</div>

<?php if (!$kelasId): ?>
    <div class="alert alert-warning shadow-sm border-0">
        <i class="bi bi-info-circle-fill me-2"></i>
        Anda belum terdaftar dalam kelas aktif. Tugas akan tampil setelah Anda dimasukkan ke dalam kelas.
    </div>
<?php elseif (empty($tugasList)): ?>
    <div class="card shadow-sm text-center py-5">
        <div class="card-body">
            <i class="bi bi-clipboard-x fs-1 text-muted d-block mb-3"></i>
            <h5 class="fw-bold text-muted">Tidak Ada Tugas atau Ujian</h5>
            <p class="text-muted small mb-0">Belum ada tugas atau ujian yang sesuai dengan kriteria pencarian Anda.</p>
        </div>
    </div>
<?php else: ?>
    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 5%;">#</th>
                        <th>Jenis</th>
                        <th>Judul & Mata Pelajaran</th>
                        <th>Guru Pengampu</th>
                        <th>Batas Waktu</th>
                        <th>Status Siswa</th>
                        <th>Nilai</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($tugasList as $idx => $t): ?>
                        <?php
                        $isExpired = $t['deadline'] && strtotime($t['deadline']) < time();
                        $hasSubmitted = !empty($t['pengumpulan_id']);
                        ?>
                        <tr>
                            <td><?= $idx + 1 ?></td>
                            <td>
                                <span class="badge bg-<?= $t['jenis'] === 'UAS' ? 'danger' : ($t['jenis'] === 'UTS' ? 'warning text-dark' : 'primary') ?>">
                                    <?= $t['jenis'] ?>
                                </span>
                            </td>
                            <td>
                                <div class="fw-bold text-dark"><?= sanitize($t['judul']) ?></div>
                                <span class="badge bg-light text-primary border"><?= sanitize($t['nama_mapel']) ?></span>
                            </td>
                            <td>
                                <div class="small fw-semibold"><?= sanitize($t['guru_nama']) ?></div>
                            </td>
                            <td>
                                <?php if ($t['deadline']): ?>
                                    <div class="small <?= $isExpired && !$hasSubmitted ? 'text-danger fw-bold' : 'text-muted' ?>">
                                        <i class="bi bi-clock me-1"></i><?= formatDatetime($t['deadline']) ?>
                                    </div>
                                    <?php if ($isExpired && !$hasSubmitted): ?>
                                        <span class="badge bg-danger-subtle text-danger" style="font-size: 0.75rem;">Lewat Batas</span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="text-muted small">Tanpa Batas</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($hasSubmitted): ?>
                                    <?php if ($t['status_kumpul'] === 'dinilai'): ?>
                                        <span class="badge bg-success"><i class="bi bi-check-all me-1"></i>Dinilai</span>
                                    <?php elseif ($t['status_kumpul'] === 'terlambat'): ?>
                                        <span class="badge bg-warning text-dark"><i class="bi bi-exclamation-circle me-1"></i>Terkumpul Terlambat</span>
                                    <?php elseif ($t['status_kumpul'] === 'revisi'): ?>
                                        <span class="badge bg-info text-dark"><i class="bi bi-arrow-repeat me-1"></i>Perlu Revisi</span>
                                    <?php else: ?>
                                        <span class="badge bg-primary"><i class="bi bi-check me-1"></i>Sudah Terkirim</span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <?php if ($isExpired): ?>
                                        <span class="badge bg-secondary">Tidak Mengumpulkan</span>
                                    <?php else: ?>
                                        <span class="badge bg-outline-warning text-dark border border-warning">
                                            <i class="bi bi-hourglass-split me-1"></i>Belum Dikumpulkan
                                        </span>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($hasSubmitted && $t['nilai'] !== null): ?>
                                    <span class="fs-6 fw-bold text-success"><?= $t['nilai'] ?></span>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <a href="<?= baseUrl('tugas_detail_halaman_siswa.php?id=' . $t['id']) ?>" class="btn btn-sm <?= $hasSubmitted ? 'btn-outline-primary' : 'btn-primary' ?>">
                                    <?= $hasSubmitted ? 'Lihat Jawaban' : 'Kerjakan' ?>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer_halaman_siswa.php'; ?>
