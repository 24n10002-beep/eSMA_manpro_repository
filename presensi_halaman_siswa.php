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

// Data Kalender Kehadiran Bulanan
$rawCalBulan = $_GET['cal_bulan'] ?? $filterBulan;
$calBulan = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $rawCalBulan) ? $rawCalBulan : date('Y-m');
$calDateObj = DateTime::createFromFormat('Y-m-d', $calBulan . '-01');
$prevBulan = (clone $calDateObj)->modify('-1 month')->format('Y-m');
$nextBulan = (clone $calDateObj)->modify('+1 month')->format('Y-m');
$daysInMonth = (int)$calDateObj->format('t');
$firstWeekday = (int)$calDateObj->format('N'); // 1 (Senin) s/d 7 (Minggu)

$namaBulanIndo = [
    '01' => 'Januari', '02' => 'Februari', '03' => 'Maret', '04' => 'April',
    '05' => 'Mei', '06' => 'Juni', '07' => 'Juli', '08' => 'Agustus',
    '09' => 'September', '10' => 'Oktober', '11' => 'November', '12' => 'Desember',
];
$calTitle = $namaBulanIndo[$calDateObj->format('m')] . ' ' . $calDateObj->format('Y');

$buildCalUrl = function ($targetCalBulan) use ($filterMapel, $filterBulan) {
    $q = ['cal_bulan' => $targetCalBulan];
    if ($filterMapel > 0) {
        $q['mapel_id'] = $filterMapel;
    }
    if (!empty($filterBulan)) {
        $q['bulan'] = $filterBulan;
    }
    return baseUrl('presensi_halaman_siswa.php?' . http_build_query($q));
};

$sqlCal = "
    SELECT ps.tanggal, ps.status, ps.jam_mulai, ps.jam_selesai, ps.pertemuan, ps.keterangan,
           mp.nama_mapel, mp.kode_mapel, u.nama AS guru_nama
    FROM presensi_siswa ps
    JOIN kelas_mapel km ON km.id = ps.kelas_mapel_id
    JOIN mata_pelajaran mp ON mp.id = km.mapel_id
    LEFT JOIN pengajar t ON t.id = km.pengajar_id
    LEFT JOIN users u ON u.id = t.user_id
    WHERE ps.siswa_id = ? AND DATE_FORMAT(ps.tanggal, '%Y-%m') = ?
";
$paramsCal = [$siswaId, $calBulan];
if ($filterMapel > 0) {
    $sqlCal .= " AND mp.id = ?";
    $paramsCal[] = $filterMapel;
}
$sqlCal .= " ORDER BY ps.tanggal ASC, ps.jam_mulai ASC, ps.id ASC";

$stmtCal = $pdo->prepare($sqlCal);
$stmtCal->execute($paramsCal);
$calRecords = $stmtCal->fetchAll();

$presensiByDate = [];
$calRekap = ['hadir' => 0, 'izin' => 0, 'sakit' => 0, 'alpa' => 0];
foreach ($calRecords as $rec) {
    $tgl = $rec['tanggal'];
    $presensiByDate[$tgl][] = [
        'tanggal_fmt' => formatTanggal($tgl),
        'status'      => $rec['status'],
        'kode_mapel'  => $rec['kode_mapel'],
        'nama_mapel'  => $rec['nama_mapel'],
        'guru_nama'   => $rec['guru_nama'] ?: '-',
        'pertemuan'   => $rec['pertemuan'] ? 'Ke-' . $rec['pertemuan'] : '-',
        'jam'         => $rec['jam_mulai']
            ? formatJam($rec['jam_mulai']) . ($rec['jam_selesai'] ? ' s/d ' . formatJam($rec['jam_selesai']) : '')
            : '-',
        'keterangan'  => $rec['keterangan'] ?: '-',
    ];
    if (isset($calRekap[$rec['status']])) {
        $calRekap[$rec['status']]++;
    }
}

$todayStr = date('Y-m-d');
$defaultSelectedDate = (substr($todayStr, 0, 7) === $calBulan)
    ? $todayStr
    : (!empty($presensiByDate) ? array_key_first($presensiByDate) : $calBulan . '-01');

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

<!-- Kalender Kehadiran Bulanan -->
<div class="card shadow-sm mb-4">
    <div class="card-header bg-white py-3 d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
        <div>
            <h6 class="fw-bold text-primary mb-0">
                <i class="bi bi-calendar3 me-1"></i> Kalender Kehadiran — <?= sanitize($calTitle) ?>
            </h6>
            <small class="text-muted">Klik tanggal pada kalender untuk melihat detail presensi harian</small>
        </div>
        <div class="btn-group btn-group-sm" role="group" aria-label="Navigasi Bulan Kalender">
            <a href="<?= $buildCalUrl($prevBulan) ?>" class="btn btn-outline-secondary" title="Bulan Sebelumnya">
                <i class="bi bi-chevron-left"></i>
            </a>
            <a href="<?= $buildCalUrl(date('Y-m')) ?>" class="btn btn-outline-primary">
                Bulan Ini
            </a>
            <a href="<?= $buildCalUrl($nextBulan) ?>" class="btn btn-outline-secondary" title="Bulan Berikutnya">
                <i class="bi bi-chevron-right"></i>
            </a>
        </div>
    </div>
    <div class="card-body">
        <div class="row g-4">
            <!-- Grid Kalender -->
            <div class="col-lg-8">
                <div class="d-flex flex-wrap gap-3 mb-3 small text-muted">
                    <span class="d-inline-flex align-items-center gap-1">
                        <span class="attendance-dot bg-success"></span> Hadir (<?= $calRekap['hadir'] ?>)
                    </span>
                    <span class="d-inline-flex align-items-center gap-1">
                        <span class="attendance-dot bg-info"></span> Izin (<?= $calRekap['izin'] ?>)
                    </span>
                    <span class="d-inline-flex align-items-center gap-1">
                        <span class="attendance-dot bg-warning"></span> Sakit (<?= $calRekap['sakit'] ?>)
                    </span>
                    <span class="d-inline-flex align-items-center gap-1">
                        <span class="attendance-dot bg-danger"></span> Alpa (<?= $calRekap['alpa'] ?>)
                    </span>
                </div>

                <div class="attendance-calendar-grid mb-1">
                    <div class="attendance-calendar-weekday">Sen</div>
                    <div class="attendance-calendar-weekday">Sel</div>
                    <div class="attendance-calendar-weekday">Rab</div>
                    <div class="attendance-calendar-weekday">Kam</div>
                    <div class="attendance-calendar-weekday">Jum</div>
                    <div class="attendance-calendar-weekday">Sab</div>
                    <div class="attendance-calendar-weekday is-sunday">Min</div>
                </div>

                <div class="attendance-calendar-grid">
                    <?php for ($e = 1; $e < $firstWeekday; $e++): ?>
                        <div class="attendance-calendar-day is-empty"></div>
                    <?php endfor; ?>

                    <?php for ($day = 1; $day <= $daysInMonth; $day++): ?>
                        <?php
                        $dateStr = sprintf('%s-%02d', $calBulan, $day);
                        $dayOfWeek = ($firstWeekday + $day - 2) % 7 + 1;
                        $isSunday = ($dayOfWeek === 7);
                        $isToday = ($dateStr === $todayStr);
                        $isSelected = ($dateStr === $defaultSelectedDate);
                        $dayItems = $presensiByDate[$dateStr] ?? [];

                        $classes = ['attendance-calendar-day'];
                        if ($isSunday) $classes[] = 'is-sunday';
                        if ($isToday) $classes[] = 'is-today';
                        if ($isSelected) $classes[] = 'is-selected';
                        ?>
                        <div class="<?= implode(' ', $classes) ?>"
                             role="button"
                             tabindex="0"
                             data-date="<?= $dateStr ?>"
                             aria-label="Tanggal <?= $day ?> <?= sanitize($calTitle) ?>">
                            <div class="d-flex justify-content-between align-items-start">
                                <span class="attendance-calendar-day-num"><?= $day ?></span>
                                <?php if ($isToday): ?>
                                    <span class="badge bg-primary" style="font-size: 0.6rem;">Hari Ini</span>
                                <?php endif; ?>
                            </div>

                            <?php if (!empty($dayItems)): ?>
                                <div class="mt-1">
                                    <div class="d-none d-sm-flex flex-column gap-1">
                                        <?php foreach (array_slice($dayItems, 0, 2) as $item): ?>
                                            <?php
                                            $pillClass = 'bg-secondary text-white';
                                            if ($item['status'] === 'hadir') $pillClass = 'bg-success-subtle text-success';
                                            elseif ($item['status'] === 'izin') $pillClass = 'bg-info-subtle text-info';
                                            elseif ($item['status'] === 'sakit') $pillClass = 'bg-warning-subtle text-dark';
                                            elseif ($item['status'] === 'alpa') $pillClass = 'bg-danger-subtle text-danger';
                                            ?>
                                            <span class="attendance-pill <?= $pillClass ?>" title="<?= sanitize($item['nama_mapel'] . ' - ' . ucfirst($item['status'])) ?>">
                                                <?= sanitize($item['kode_mapel']) ?>
                                            </span>
                                        <?php endforeach; ?>
                                        <?php if (count($dayItems) > 2): ?>
                                            <span class="text-muted" style="font-size: 0.65rem;">+<?= count($dayItems) - 2 ?> lagi</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="attendance-calendar-dots d-sm-none">
                                        <?php foreach ($dayItems as $item): ?>
                                            <?php
                                            $dotClass = 'bg-secondary';
                                            if ($item['status'] === 'hadir') $dotClass = 'bg-success';
                                            elseif ($item['status'] === 'izin') $dotClass = 'bg-info';
                                            elseif ($item['status'] === 'sakit') $dotClass = 'bg-warning';
                                            elseif ($item['status'] === 'alpa') $dotClass = 'bg-danger';
                                            ?>
                                            <span class="attendance-dot <?= $dotClass ?>"></span>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endfor; ?>

                    <?php
                    $totalCells = ($firstWeekday - 1) + $daysInMonth;
                    $trailingEmpty = (7 - ($totalCells % 7)) % 7;
                    for ($e = 0; $e < $trailingEmpty; $e++):
                    ?>
                        <div class="attendance-calendar-day is-empty"></div>
                    <?php endfor; ?>
                </div>
            </div>

            <!-- Panel Detail Tanggal Terpilih -->
            <div class="col-lg-4">
                <div class="border rounded p-3 bg-light h-100 d-flex flex-column">
                    <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                        <div>
                            <div class="text-muted small">Detail Kehadiran</div>
                            <h6 class="fw-bold mb-0 text-dark" id="calSelectedDateLabel"><?= formatTanggal($defaultSelectedDate) ?></h6>
                        </div>
                        <i class="bi bi-calendar-event fs-4 text-primary"></i>
                    </div>
                    <div id="calDetailContainer" class="flex-grow-1">
                        <!-- Diisi oleh JavaScript -->
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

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

<script>
document.addEventListener('DOMContentLoaded', function () {
    const presensiByDate = <?= json_encode($presensiByDate, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
    const defaultDate = <?= json_encode($defaultSelectedDate) ?>;
    const dayCells = document.querySelectorAll('.attendance-calendar-day[data-date]');
    const dateLabelEl = document.getElementById('calSelectedDateLabel');
    const detailContainerEl = document.getElementById('calDetailContainer');

    const statusMeta = {
        hadir: { label: 'Hadir', badge: 'bg-success' },
        izin:  { label: 'Izin',  badge: 'bg-info text-dark' },
        sakit: { label: 'Sakit', badge: 'bg-warning text-dark' },
        alpa:  { label: 'Alpa',  badge: 'bg-danger' }
    };

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function formatDisplayDate(isoDate) {
        const parts = isoDate.split('-');
        if (parts.length !== 3) return isoDate;
        const bulanIndo = [
            'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
        ];
        const mIdx = parseInt(parts[1], 10) - 1;
        const day = parseInt(parts[2], 10);
        return day + ' ' + (bulanIndo[mIdx] || parts[1]) + ' ' + parts[0];
    }

    function renderDayDetail(dateStr) {
        dateLabelEl.textContent = formatDisplayDate(dateStr);
        const items = presensiByDate[dateStr] || [];

        if (!items.length) {
            detailContainerEl.innerHTML =
                '<div class="text-center text-muted py-4">' +
                    '<i class="bi bi-calendar2-minus fs-2 d-block mb-2 opacity-50"></i>' +
                    '<div class="small">Tidak ada catatan presensi pada tanggal ini.</div>' +
                '</div>';
            return;
        }

        detailContainerEl.innerHTML = items.map(function (item) {
            const meta = statusMeta[item.status] || { label: item.status, badge: 'bg-secondary' };
            return (
                '<div class="p-2 mb-2 bg-white border rounded">' +
                    '<div class="d-flex justify-content-between align-items-start gap-2 mb-1">' +
                        '<div class="fw-semibold small text-dark">' +
                            '<span class="badge bg-light text-primary border me-1">' + escapeHtml(item.kode_mapel) + '</span>' +
                            escapeHtml(item.nama_mapel) +
                        '</div>' +
                        '<span class="badge ' + meta.badge + '">' + escapeHtml(meta.label) + '</span>' +
                    '</div>' +
                    '<div class="text-muted" style="font-size: 0.78rem;">' +
                        '<div><i class="bi bi-person me-1"></i>' + escapeHtml(item.guru_nama) + '</div>' +
                        '<div><i class="bi bi-clock me-1"></i>' + escapeHtml(item.jam) + ' &bull; Pertemuan ' + escapeHtml(item.pertemuan) + '</div>' +
                        (item.keterangan && item.keterangan !== '-' ? '<div class="mt-1 fst-italic">' + escapeHtml(item.keterangan) + '</div>' : '') +
                    '</div>' +
                '</div>'
            );
        }).join('');
    }

    dayCells.forEach(function (cell) {
        function selectCell() {
            dayCells.forEach(function (c) { c.classList.remove('is-selected'); });
            cell.classList.add('is-selected');
            renderDayDetail(cell.getAttribute('data-date'));
        }
        cell.addEventListener('click', selectCell);
        cell.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                selectCell();
            }
        });
    });

    if (defaultDate) {
        renderDayDetail(defaultDate);
    }
});
</script>

<?php include __DIR__ . '/includes/footer_halaman_siswa.php'; ?>
