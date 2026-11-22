<?php
// dashboard_halaman_siswa.php
require_once __DIR__ . '/includes/auth_halaman_siswa.php';
requireSiswa();

$siswa = getLoggedInSiswaData($pdo);
$siswaId = (int)$_SESSION['siswa_id'];
$kelasId = $siswa['kelas_id'] ?? null;

// Statistik Siswa
$stats = [
    'mapel'     => 0,
    'tugas_pending' => 0,
    'tugas_selesai' => 0,
    'presensi_hadir' => 0,
    'presensi_total' => 0,
    'izin_pending'  => 0,
];

// Jumlah Mapel Siswa
if ($kelasId) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM kelas_mapel WHERE kelas_id = ?");
    $stmt->execute([$kelasId]);
    $stats['mapel'] = (int)$stmt->fetchColumn();
}

// Data Tugas/Ujian Aktif & Status Pengumpulan
if ($kelasId) {
    // Total tugas/penilaian aktif di kelas siswa
    $stmtPenilaian = $pdo->prepare("
        SELECT p.id, p.jenis, p.judul, p.deadline, mp.nama_mapel, u.nama AS guru_nama,
               pg.id AS pengumpulan_id, pg.status AS status_kumpul, pg.nilai
        FROM penilaian p
        JOIN kelas_mapel km ON km.id = p.kelas_mapel_id
        JOIN mata_pelajaran mp ON mp.id = km.mapel_id
        JOIN tendik t ON t.id = km.tendik_id
        JOIN users u ON u.id = t.user_id
        LEFT JOIN pengumpulan pg ON pg.penilaian_id = p.id AND pg.siswa_id = ?
        WHERE km.kelas_id = ? AND p.status = 'aktif'
        ORDER BY (p.deadline IS NULL), p.deadline ASC, p.id DESC
    ");
    $stmtPenilaian->execute([$siswaId, $kelasId]);
    $upcomingPenilaian = $stmtPenilaian->fetchAll();

    foreach ($upcomingPenilaian as $p) {
        if (!empty($p['pengumpulan_id'])) {
            $stats['tugas_selesai']++;
        } else {
            $stats['tugas_pending']++;
        }
    }
} else {
    $upcomingPenilaian = [];
}

// Rekap Presensi Siswa
$stmtPresensi = $pdo->prepare("
    SELECT status, COUNT(*) AS jml
    FROM presensi_siswa
    WHERE siswa_id = ?
    GROUP BY status
");
$stmtPresensi->execute([$siswaId]);
$presensiCounts = ['hadir' => 0, 'izin' => 0, 'sakit' => 0, 'alpa' => 0];
while ($row = $stmtPresensi->fetch()) {
    $presensiCounts[$row['status']] = (int)$row['jml'];
    $stats['presensi_total'] += (int)$row['jml'];
}
$stats['presensi_hadir'] = $presensiCounts['hadir'];
$persenHadir = $stats['presensi_total'] > 0 ? round(($stats['presensi_hadir'] / $stats['presensi_total']) * 100) : 100;

// Izin Siswa yang Sedang Menunggu
$stmtIzin = $pdo->prepare("SELECT COUNT(*) FROM izin_siswa WHERE siswa_id = ? AND status = 'menunggu'");
$stmtIzin->execute([$siswaId]);
$stats['izin_pending'] = (int)$stmtIzin->fetchColumn();

// Materi Terbaru
$materiTerbaru = [];
if ($kelasId) {
    $stmtMateri = $pdo->prepare("
        SELECT m.*, mp.nama_mapel, u.nama AS guru_nama
        FROM materi m
        JOIN kelas_mapel km ON km.id = m.kelas_mapel_id
        JOIN mata_pelajaran mp ON mp.id = km.mapel_id
        JOIN tendik t ON t.id = km.tendik_id
        JOIN users u ON u.id = t.user_id
        WHERE km.kelas_id = ?
        ORDER BY m.tanggal_upload DESC
        LIMIT 4
    ");
    $stmtMateri->execute([$kelasId]);
    $materiTerbaru = $stmtMateri->fetchAll();
}

// Pengajuan Izin Terakhir
$stmtRiwayatIzin = $pdo->prepare("
    SELECT i.*, mp.nama_mapel
    FROM izin_siswa i
    LEFT JOIN kelas_mapel km ON km.id = i.kelas_mapel_id
    LEFT JOIN mata_pelajaran mp ON mp.id = km.mapel_id
    WHERE i.siswa_id = ?
    ORDER BY i.id DESC
    LIMIT 3
");
$stmtRiwayatIzin->execute([$siswaId]);
$riwayatIzin = $stmtRiwayatIzin->fetchAll();

$pageTitle = 'Dashboard Siswa';
include __DIR__ . '/includes/header_halaman_siswa.php';
?>

<!-- Banner Sambutan -->
<div class="card shadow-sm border-0 mb-4 bg-primary text-white">
    <div class="card-body p-4">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center">
            <div>
                <h4 class="fw-bold mb-1">
                    <i class="bi bi-person-fill-check me-2"></i>Halo, <?= sanitize($siswa['nama']) ?>!
                </h4>
                <p class="mb-0 text-white-50">
                    Selamat datang di Portal Siswa eSMA. Pantau materi, jadwal tugas, kehadiran, dan prestasimu di sini.
                </p>
            </div>
            <div class="mt-3 mt-md-0 text-md-end">
                <span class="badge bg-light text-primary fs-6 px-3 py-2 me-1">
                    <i class="bi bi-card-text me-1"></i> NIS: <?= sanitize($siswa['nis']) ?>
                </span>
                <span class="badge bg-warning text-dark fs-6 px-3 py-2">
                    <i class="bi bi-door-open me-1"></i>
                    <?= $kelasId ? sanitize($siswa['tingkat'] . ' ' . $siswa['nama_kelas'] . ' (' . $siswa['nama_jurusan'] . ')') : 'Belum Ada Kelas' ?>
                </span>
            </div>
        </div>
    </div>
</div>

<?php if (!$kelasId): ?>
    <div class="alert alert-warning border-0 shadow-sm d-flex align-items-center mb-4">
        <i class="bi bi-info-circle-fill fs-3 me-3"></i>
        <div>
            <strong>Pemberitahuan:</strong> Akun Anda belum terdaftar dalam kelas aktif tahun ajaran ini. Silakan hubungi Wali Kelas atau Admin/Kepala Sekolah untuk penempatan kelas Anda agar materi dan tugas dapat diakses secara penuh.
        </div>
    </div>
<?php endif; ?>

<!-- Kartu Statistik -->
<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="card shadow-sm h-100 border-start border-primary border-4">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small">Mata Pelajaran</div>
                        <div class="fs-3 fw-bold text-primary"><?= $stats['mapel'] ?></div>
                    </div>
                    <i class="bi bi-book fs-1 text-primary opacity-25"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-6 col-lg-3">
        <div class="card shadow-sm h-100 border-start border-warning border-4">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small">Tugas Belum Selesai</div>
                        <div class="fs-3 fw-bold text-warning"><?= $stats['tugas_pending'] ?></div>
                    </div>
                    <i class="bi bi-clock-history fs-1 text-warning opacity-25"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-6 col-lg-3">
        <div class="card shadow-sm h-100 border-start border-success border-4">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small">Tingkat Kehadiran</div>
                        <div class="fs-3 fw-bold text-success"><?= $persenHadir ?>%</div>
                    </div>
                    <i class="bi bi-person-check fs-1 text-success opacity-25"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-6 col-lg-3">
        <div class="card shadow-sm h-100 border-start border-info border-4">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small">Izin / Cuti Menunggu</div>
                        <div class="fs-3 fw-bold text-info"><?= $stats['izin_pending'] ?></div>
                    </div>
                    <i class="bi bi-envelope-paper fs-1 text-info opacity-25"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Kolom Kiri: Tugas & Ujian Mendatang -->
    <div class="col-lg-8">
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
                <h6 class="fw-bold mb-0 text-primary">
                    <i class="bi bi-clipboard-check me-1"></i> Tugas & Ujian Terbaru
                </h6>
                <a href="<?= baseUrl('tugas_halaman_siswa.php') ?>" class="btn btn-sm btn-outline-primary">Lihat Semua</a>
            </div>
            <div class="card-body p-0">
                <?php if (empty($upcomingPenilaian)): ?>
                    <div class="p-4 text-center text-muted">
                        <i class="bi bi-check-circle fs-2 text-success d-block mb-2"></i>
                        Tidak ada tugas atau ujian yang sedang aktif saat ini.
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Jenis</th>
                                    <th>Judul & Mapel</th>
                                    <th>Deadline</th>
                                    <th>Status</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach (array_slice($upcomingPenilaian, 0, 5) as $pen): ?>
                                    <tr>
                                        <td>
                                            <span class="badge bg-<?= $pen['jenis'] === 'UAS' ? 'danger' : ($pen['jenis'] === 'UTS' ? 'warning text-dark' : 'primary') ?>">
                                                <?= $pen['jenis'] ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="fw-semibold"><?= sanitize($pen['judul']) ?></div>
                                            <small class="text-muted"><?= sanitize($pen['nama_mapel']) ?> &bull; <?= sanitize($pen['guru_nama']) ?></small>
                                        </td>
                                        <td>
                                            <?php if ($pen['deadline']): ?>
                                                <small class="<?= strtotime($pen['deadline']) < time() ? 'text-danger fw-bold' : 'text-muted' ?>">
                                                    <?= formatDatetime($pen['deadline']) ?>
                                                </small>
                                            <?php else: ?>
                                                <small class="text-muted">-</small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if (!empty($pen['pengumpulan_id'])): ?>
                                                <?php if ($pen['status_kumpul'] === 'dinilai'): ?>
                                                    <span class="badge bg-success">Dinilai (<?= $pen['nilai'] ?>)</span>
                                                <?php else: ?>
                                                    <span class="badge bg-info text-dark">Terkirim</span>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <?php if ($pen['deadline'] && strtotime($pen['deadline']) < time()): ?>
                                                    <span class="badge bg-secondary">Terlewat</span>
                                                <?php else: ?>
                                                    <span class="badge bg-warning text-dark">Belum Dikumpul</span>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end">
                                            <a href="<?= baseUrl('tugas_detail_halaman_siswa.php?id=' . $pen['id']) ?>" class="btn btn-sm btn-outline-primary">
                                                Detail
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Materi Terbaru -->
        <div class="card shadow-sm">
            <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
                <h6 class="fw-bold mb-0 text-primary">
                    <i class="bi bi-book me-1"></i> Materi Pelajaran Terbaru
                </h6>
                <a href="<?= baseUrl('materi_halaman_siswa.php') ?>" class="btn btn-sm btn-outline-primary">Lihat Semua</a>
            </div>
            <div class="card-body">
                <?php if (empty($materiTerbaru)): ?>
                    <div class="text-center text-muted py-3">
                        <i class="bi bi-journal-x fs-2 d-block mb-2"></i>
                        Belum ada materi pembelajaran yang diunggah.
                    </div>
                <?php else: ?>
                    <div class="row g-3">
                        <?php foreach ($materiTerbaru as $mat): ?>
                            <div class="col-md-6">
                                <div class="card h-100 border">
                                    <div class="card-body">
                                        <span class="badge bg-primary-subtle text-primary mb-2">
                                            <?= sanitize($mat['nama_mapel']) ?>
                                        </span>
                                        <h6 class="fw-bold mb-1"><?= sanitize($mat['judul']) ?></h6>
                                        <p class="text-muted small mb-3">
                                            <?= sanitize(mb_strimwidth($mat['deskripsi'] ?? 'Tidak ada deskripsi.', 0, 80, '...')) ?>
                                        </p>
                                        <div class="d-flex justify-content-between align-items-center small text-muted">
                                            <span><i class="bi bi-person me-1"></i><?= sanitize($mat['guru_nama']) ?></span>
                                            <a href="<?= baseUrl('materi_halaman_siswa.php') ?>" class="text-decoration-none">Buka &rarr;</a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Kolom Kanan: Rekap Presensi & Pengajuan Izin -->
    <div class="col-lg-4">
        <!-- Rekap Presensi -->
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white py-3">
                <h6 class="fw-bold mb-0 text-primary">
                    <i class="bi bi-calendar-check me-1"></i> Ringkasan Kehadiran
                </h6>
            </div>
            <div class="card-body">
                <div class="mb-3 text-center">
                    <div class="display-6 fw-bold text-success"><?= $persenHadir ?>%</div>
                    <div class="text-muted small">Persentase Kehadiran Anda</div>
                </div>

                <div class="progress mb-4" style="height: 10px;">
                    <?php if ($stats['presensi_total'] > 0): ?>
                        <div class="progress-bar bg-success" style="width: <?= ($presensiCounts['hadir'] / $stats['presensi_total']) * 100 ?>%" title="Hadir"></div>
                        <div class="progress-bar bg-info" style="width: <?= ($presensiCounts['izin'] / $stats['presensi_total']) * 100 ?>%" title="Izin"></div>
                        <div class="progress-bar bg-warning" style="width: <?= ($presensiCounts['sakit'] / $stats['presensi_total']) * 100 ?>%" title="Sakit"></div>
                        <div class="progress-bar bg-danger" style="width: <?= ($presensiCounts['alpa'] / $stats['presensi_total']) * 100 ?>%" title="Alpa"></div>
                    <?php else: ?>
                        <div class="progress-bar bg-secondary" style="width: 100%"></div>
                    <?php endif; ?>
                </div>

                <div class="row g-2 text-center small">
                    <div class="col-3">
                        <div class="p-2 border rounded bg-light">
                            <div class="fw-bold text-success"><?= $presensiCounts['hadir'] ?></div>
                            <div class="text-muted">Hadir</div>
                        </div>
                    </div>
                    <div class="col-3">
                        <div class="p-2 border rounded bg-light">
                            <div class="fw-bold text-info"><?= $presensiCounts['izin'] ?></div>
                            <div class="text-muted">Izin</div>
                        </div>
                    </div>
                    <div class="col-3">
                        <div class="p-2 border rounded bg-light">
                            <div class="fw-bold text-warning"><?= $presensiCounts['sakit'] ?></div>
                            <div class="text-muted">Sakit</div>
                        </div>
                    </div>
                    <div class="col-3">
                        <div class="p-2 border rounded bg-light">
                            <div class="fw-bold text-danger"><?= $presensiCounts['alpa'] ?></div>
                            <div class="text-muted">Alpa</div>
                        </div>
                    </div>
                </div>

                <div class="mt-3 text-center">
                    <a href="<?= baseUrl('presensi_halaman_siswa.php') ?>" class="btn btn-sm btn-outline-primary w-100">
                        Lihat Riwayat Presensi Lengkap
                    </a>
                </div>
            </div>
        </div>

        <!-- Status Izin / Cuti Terakhir -->
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
                <h6 class="fw-bold mb-0 text-primary">
                    <i class="bi bi-envelope-paper me-1"></i> Izin / Cuti Terakhir
                </h6>
                <a href="<?= baseUrl('izin_halaman_siswa.php') ?>" class="btn btn-sm btn-outline-primary">Ajukan Izin</a>
            </div>
            <div class="card-body p-0">
                <?php if (empty($riwayatIzin)): ?>
                    <div class="p-3 text-center text-muted small">
                        Belum pernah mengajukan izin atau surat cuti.
                    </div>
                <?php else: ?>
                    <ul class="list-group list-group-flush small">
                        <?php foreach ($riwayatIzin as $iz): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center py-3">
                                <div>
                                    <div class="fw-semibold text-capitalize">
                                        <?= $iz['jenis'] ?> (<?= formatTanggal($iz['tanggal_mulai']) ?> s/d <?= formatTanggal($iz['tanggal_selesai']) ?>)
                                    </div>
                                    <div class="text-muted small"><?= sanitize(mb_strimwidth($iz['alasan'], 0, 40, '...')) ?></div>
                                </div>
                                <span class="badge bg-<?= $iz['status'] === 'disetujui' ? 'success' : ($iz['status'] === 'ditolak' ? 'danger' : 'warning text-dark') ?>">
                                    <?= ucfirst($iz['status']) ?>
                                </span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>

        <!-- Menu Cepat -->
        <div class="card shadow-sm">
            <div class="card-header bg-white py-3">
                <h6 class="fw-bold mb-0 text-primary"><i class="bi bi-grid me-1"></i> Akses Cepat</h6>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <a href="<?= baseUrl('mapel_halaman_siswa.php') ?>" class="btn btn-outline-secondary text-start">
                        <i class="bi bi-journal-bookmark me-2 text-primary"></i> Daftar Mata Pelajaran
                    </a>
                    <a href="<?= baseUrl('nilai_halaman_siswa.php') ?>" class="btn btn-outline-secondary text-start">
                        <i class="bi bi-award me-2 text-warning"></i> Lihat Nilai & Transkrip
                    </a>
                    <a href="<?= baseUrl('profil_halaman_siswa.php') ?>" class="btn btn-outline-secondary text-start">
                        <i class="bi bi-person-gear me-2 text-info"></i> Edit Profil & Ganti Password
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer_halaman_siswa.php'; ?>
