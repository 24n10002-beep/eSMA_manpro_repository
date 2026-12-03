<?php
// presensi_halaman_siswa.php - Rekap dan Riwayat Kehadiran Siswa
require_once __DIR__ . '/includes/auth_halaman_siswa.php';
requireSiswa();

$siswa = getLoggedInSiswaData($pdo);
$siswaId = (int)$_SESSION['siswa_id'];
$kelasId = $siswa['kelas_id'] ?? null;

$filterMapel = (int)($_GET['mapel_id'] ?? 0);
$filterBulan = $_GET['bulan'] ?? ''; // Format: YYYY-MM

$mapelOptions = [];
if ($kelasId) {
    $stmtOpt = $pdo->prepare("
        SELECT DISTINCT mp.id, mp.nama_mapel
        FROM kelas_mapel km
        JOIN mata_pelajaran mp ON mp.id = km.mapel_id
        WHERE km.kelas_id = ?
        ORDER BY mp.nama_mapel
    ");
    $stmtOpt->execute([$kelasId]);
    $mapelOptions = $stmtOpt->fetchAll();
}

// PROSES PRESENSI MANDIRI HARI INI
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'absen_mandiri') {
    $kmId = (int)($_POST['kelas_mapel_id'] ?? 0);
    $statusInput = in_array($_POST['status'] ?? '', ['hadir', 'izin', 'sakit']) ? $_POST['status'] : 'hadir';
    $keterangan = trim($_POST['keterangan'] ?? '');
    $today = date('Y-m-d');
    $currentTime = date('H:i:s');

    if ($kmId && $kelasId) {
        // Cek apakah sudah absen hari ini untuk mapel ini
        $cek = $pdo->prepare("SELECT id FROM presensi_siswa WHERE kelas_mapel_id = ? AND siswa_id = ? AND tanggal = ?");
        $cek->execute([$kmId, $siswaId, $today]);
        if ($cek->fetch()) {
            flash('warning', 'Anda sudah melakukan presensi untuk mata pelajaran ini hari ini.');
        } else {
            try {
                $ins = $pdo->prepare("
                    INSERT INTO presensi_siswa (kelas_mapel_id, siswa_id, tanggal, jam_mulai, status, keterangan)
                    VALUES (?, ?, ?, ?, ?, ?)
                ");
                $ins->execute([$kmId, $siswaId, $today, $currentTime, $statusInput, $keterangan ?: 'Presensi Mandiri Siswa']);
                flash('success', 'Presensi hari ini berhasil dicatat!');
                redirect(baseUrl('presensi_halaman_siswa.php'));
            } catch (Exception $e) {
                flash('error', 'Gagal mencatat presensi: ' . $e->getMessage());
            }
        }
    }
}

// Statistik Kehadiran Siswa
$stmtRekap = $pdo->prepare("
    SELECT status, COUNT(*) AS jml
    FROM presensi_siswa
    WHERE siswa_id = ?
    GROUP BY status
");
$stmtRekap->execute([$siswaId]);
$rekap = ['hadir' => 0, 'izin' => 0, 'sakit' => 0, 'alpa' => 0];
$totalPresensi = 0;
while ($r = $stmtRekap->fetch()) {
    $rekap[$r['status']] = (int)$r['jml'];
    $totalPresensi += (int)$r['jml'];
}
$persen = $totalPresensi > 0 ? round(($rekap['hadir'] / $totalPresensi) * 100, 1) : 0;

// Daftar Riwayat Presensi
$sql = "
    SELECT ps.*, mp.nama_mapel, mp.kode_mapel, u.nama AS guru_nama
    FROM presensi_siswa ps
    JOIN kelas_mapel km ON km.id = ps.kelas_mapel_id
    JOIN mata_pelajaran mp ON mp.id = km.mapel_id
    LEFT JOIN pengajar t ON t.id = km.pengajar_id
    LEFT JOIN users u ON u.id = t.user_id
    WHERE ps.siswa_id = ?
";
$params = [$siswaId];

if ($filterMapel > 0) {
    $sql .= " AND mp.id = ?";
    $params[] = $filterMapel;
}

if (!empty($filterBulan)) {
    $sql .= " AND DATE_FORMAT(ps.tanggal, '%Y-%m') = ?";
    $params[] = $filterBulan;
}

$sql .= " ORDER BY ps.tanggal DESC, ps.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$riwayatPresensi = $stmt->fetchAll();

// Cek jadwal hari ini untuk presensi mandiri (jika ada mapel aktif)
$jadwalHariIni = [];
if ($kelasId) {
    $stmtJadwal = $pdo->prepare("
        SELECT km.id AS kelas_mapel_id, mp.nama_mapel, u.nama AS guru_nama,
               (SELECT ps.status FROM presensi_siswa ps WHERE ps.kelas_mapel_id = km.id AND ps.siswa_id = ? AND ps.tanggal = CURDATE() LIMIT 1) AS status_today
        FROM kelas_mapel km
        JOIN mata_pelajaran mp ON mp.id = km.mapel_id
        JOIN pengajar t ON t.id = km.pengajar_id
        JOIN users u ON u.id = t.user_id
        WHERE km.kelas_id = ?
    ");
    $stmtJadwal->execute([$siswaId, $kelasId]);
    $jadwalHariIni = $stmtJadwal->fetchAll();
}

$pageTitle = 'Presensi Siswa';
include __DIR__ . '/includes/header_halaman_siswa.php';
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4">
    <div>
        <h4 class="fw-bold mb-1"><i class="bi bi-calendar-check me-2 text-primary"></i>Presensi & Kehadiran</h4>
        <p class="text-muted small mb-0">Catatan kehadiran belajar dan kehadiran harian mata pelajaran</p>
    </div>
</div>

<!-- Kartu Ringkasan Statistik -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="card shadow-sm border-0 border-start border-success border-4 h-100">
            <div class="card-body">
                <div class="text-muted small">Hadir</div>
                <div class="fs-3 fw-bold text-success"><?= $rekap['hadir'] ?> <span class="small fs-6 text-muted">hari</span></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card shadow-sm border-0 border-start border-info border-4 h-100">
            <div class="card-body">
                <div class="text-muted small">Izin</div>
                <div class="fs-3 fw-bold text-info"><?= $rekap['izin'] ?> <span class="small fs-6 text-muted">hari</span></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card shadow-sm border-0 border-start border-warning border-4 h-100">
            <div class="card-body">
                <div class="text-muted small">Sakit</div>
                <div class="fs-3 fw-bold text-warning"><?= $rekap['sakit'] ?> <span class="small fs-6 text-muted">hari</span></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card shadow-sm border-0 border-start border-danger border-4 h-100">
            <div class="card-body">
                <div class="text-muted small">Alpa / Tanpa Keterangan</div>
                <div class="fs-3 fw-bold text-danger"><?= $rekap['alpa'] ?> <span class="small fs-6 text-muted">hari</span></div>
            </div>
        </div>
    </div>
</div>

<!-- Modal / Section Presensi Mandiri Hari Ini -->
<?php if (!empty($jadwalHariIni)): ?>
    <div class="card shadow-sm border-0 mb-4 bg-light">
        <div class="card-body p-3 p-md-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-bold text-primary mb-0">
                    <i class="bi bi-clock-history me-1"></i> Presensi Hari Ini (<?= formatTanggal(date('Y-m-d')) ?>)
                </h6>
                <span class="badge bg-primary"><?= count($jadwalHariIni) ?> Mata Pelajaran</span>
            </div>
            <div class="row g-2">
                <?php foreach ($jadwalHariIni as $jdw): ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="p-3 bg-white rounded border d-flex justify-content-between align-items-center">
                            <div>
                                <div class="fw-bold text-dark"><?= sanitize($jdw['nama_mapel']) ?></div>
                                <small class="text-muted"><?= sanitize($jdw['guru_nama']) ?></small>
                            </div>
                            <div>
                                <?php if ($jdw['status_today']): ?>
                                    <span class="badge bg-<?= $jdw['status_today'] === 'hadir' ? 'success' : ($jdw['status_today'] === 'alpa' ? 'danger' : 'info') ?> px-2 py-1">
                                        <?= ucfirst($jdw['status_today']) ?>
                                    </span>
                                <?php else: ?>
                                    <form method="post" class="d-inline">
                                        <input type="hidden" name="action" value="absen_mandiri">
                                        <input type="hidden" name="kelas_mapel_id" value="<?= $jdw['kelas_mapel_id'] ?>">
                                        <input type="hidden" name="status" value="hadir">
                                        <button type="submit" class="btn btn-sm btn-success">
                                            <i class="bi bi-check2 me-1"></i> Hadir
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
<?php endif; ?>

<!-- Filter & Tabel Riwayat Presensi -->
<div class="card shadow-sm">
    <div class="card-header bg-white py-3">
        <form method="get" class="row g-2 align-items-center">
            <div class="col-md-4">
                <select name="mapel_id" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="0">-- Semua Mata Pelajaran --</option>
                    <?php foreach ($mapelOptions as $mo): ?>
                        <option value="<?= $mo['id'] ?>" <?= $filterMapel === (int)$mo['id'] ? 'selected' : '' ?>>
                            <?= sanitize($mo['nama_mapel']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <input type="month" name="bulan" class="form-control form-control-sm" value="<?= sanitize($filterBulan) ?>" onchange="this.form.submit()">
            </div>
            <div class="col-md-2">
                <?php if ($filterMapel > 0 || !empty($filterBulan)): ?>
                    <a href="<?= baseUrl('presensi_halaman_siswa.php') ?>" class="btn btn-sm btn-outline-secondary w-100">Reset</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
    <div class="card-body p-0">
        <?php if (empty($riwayatPresensi)): ?>
            <div class="text-center py-5 text-muted">
                <i class="bi bi-calendar-x fs-1 d-block mb-2"></i>
                Belum ada data riwayat presensi yang tercatat.
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 5%;">#</th>
                            <th>Tanggal</th>
                            <th>Mata Pelajaran</th>
                            <th>Pertemuan Ke-</th>
                            <th>Jam</th>
                            <th>Status Kehadiran</th>
                            <th>Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($riwayatPresensi as $i => $row): ?>
                            <tr>
                                <td><?= $i + 1 ?></td>
                                <td class="fw-semibold"><?= formatTanggal($row['tanggal']) ?></td>
                                <td>
                                    <span class="badge bg-light text-primary border"><?= sanitize($row['kode_mapel']) ?></span>
                                    <?= sanitize($row['nama_mapel']) ?>
                                </td>
                                <td><?= $row['pertemuan'] ? 'Ke-' . $row['pertemuan'] : '-' ?></td>
                                <td>
                                    <?= $row['jam_mulai'] ? formatJam($row['jam_mulai']) : '-' ?>
                                    <?= $row['jam_selesai'] ? ' s/d ' . formatJam($row['jam_selesai']) : '' ?>
                                </td>
                                <td>
                                    <?php
                                    $st = $row['status'];
                                    $badge = 'secondary';
                                    if ($st === 'hadir') $badge = 'success';
                                    elseif ($st === 'izin') $badge = 'info';
                                    elseif ($st === 'sakit') $badge = 'warning text-dark';
                                    elseif ($st === 'alpa') $badge = 'danger';
                                    ?>
                                    <span class="badge bg-<?= $badge ?> px-2 py-1">
                                        <?= ucfirst($st) ?>
                                    </span>
                                </td>
                                <td class="text-muted small"><?= sanitize($row['keterangan'] ?: '-') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/includes/footer_halaman_siswa.php'; ?>
