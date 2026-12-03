<?php
// nilai_halaman_siswa.php - Rekapitulasi Nilai & Hasil Belajar Siswa
require_once __DIR__ . '/includes/auth_halaman_siswa.php';
requireSiswa();

$siswa = getLoggedInSiswaData($pdo);
$siswaId = (int)$_SESSION['siswa_id'];
$kelasId = $siswa['kelas_id'] ?? null;

// Filter semester untuk nilai rapor
$filterSemester = $_GET['semester'] ?? '';

// Ambil nilai rapor dari tabel nilai
$sqlNilai = "
    SELECT n.*, mp.nama_mapel, mp.kode_mapel, ta.nama AS tahun_ajaran_nama
    FROM nilai n
    JOIN kelas_mapel km ON km.id = n.kelas_mapel_id
    JOIN mata_pelajaran mp ON mp.id = km.mapel_id
    JOIN tahun_ajaran ta ON ta.id = n.tahun_ajaran_id
    WHERE n.siswa_id = ?
";
$paramsNilai = [$siswaId];
if ($filterSemester !== '' && in_array($filterSemester, ['ganjil', 'genap'])) {
    $sqlNilai .= " AND n.semester = ?";
    $paramsNilai[] = $filterSemester;
}
$sqlNilai .= " ORDER BY n.id DESC";

$stmtNilai = $pdo->prepare($sqlNilai);
$stmtNilai->execute($paramsNilai);
$listNilaiRapor = $stmtNilai->fetchAll();

// Hitung rata-rata nilai akhir jika ada
$totalNilaiAkhir = 0;
$countNilaiAkhir = count($listNilaiRapor);
foreach ($listNilaiRapor as $nl) {
    $totalNilaiAkhir += (float)$nl['nilai_akhir'];
}
$rataRata = $countNilaiAkhir > 0 ? round($totalNilaiAkhir / $countNilaiAkhir, 2) : 0;

// Ambil juga riwayat nilai dari pengumpulan tugas/UTS/UAS yang sudah dinilai guru
$stmtTugas = $pdo->prepare("
    SELECT pg.id, pg.nilai, pg.catatan_guru, pg.tanggal_kumpul,
           p.judul AS judul_penilaian, p.jenis AS jenis_penilaian,
           mp.nama_mapel, mp.kode_mapel, u.nama AS guru_nama
    FROM pengumpulan pg
    JOIN penilaian p ON p.id = pg.penilaian_id
    JOIN kelas_mapel km ON km.id = p.kelas_mapel_id
    JOIN mata_pelajaran mp ON mp.id = km.mapel_id
    JOIN pengajar t ON t.id = km.pengajar_id
    JOIN users u ON u.id = t.user_id
    WHERE pg.siswa_id = ? AND pg.status = 'dinilai'
    ORDER BY pg.tanggal_kumpul DESC
");
$stmtTugas->execute([$siswaId]);
$listNilaiTugas = $stmtTugas->fetchAll();

$pageTitle = 'Nilai & Hasil Belajar Siswa';
include __DIR__ . '/includes/header_halaman_siswa.php';
?>

<!-- Header cetak rapor khusus mode cetak -->
<div class="d-none d-print-block mb-4 text-center border-bottom pb-3">
    <h3 class="fw-bold mb-1">SMA eSMA INDONESIA</h3>
    <h5 class="fw-normal mb-2">Laporan Hasil Belajar & Rekapitulasi Nilai Siswa</h5>
    <div class="row text-start mt-3 small">
        <div class="col-6">
            <div><strong>Nama Siswa:</strong> <?= sanitize($siswa['nama']) ?></div>
            <div><strong>NIS / NISN:</strong> <?= sanitize($siswa['nis']) ?> / <?= sanitize($siswa['nisn'] ?: '-') ?></div>
        </div>
        <div class="col-6 text-end">
            <div><strong>Kelas:</strong> <?= sanitize($siswa['tingkat'] . ' ' . $siswa['nama_kelas']) ?></div>
            <div><strong>Jurusan:</strong> <?= sanitize($siswa['nama_jurusan']) ?></div>
        </div>
    </div>
</div>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 no-print">
    <div>
        <h4 class="fw-bold mb-1"><i class="bi bi-award me-2 text-primary"></i>Nilai & Hasil Pembelajaran</h4>
        <p class="text-muted small mb-0">Lihat rekapitulasi nilai rapor akhir dan rincian nilai tugas/ujian Anda</p>
    </div>
    <div class="mt-3 mt-md-0 d-flex gap-2">
        <button onclick="window.print()" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-printer me-1"></i> Cetak Rekap Nilai
        </button>
    </div>
</div>

<!-- Tab Navigasi -->
<ul class="nav nav-pills mb-4 no-print" id="nilaiTab" role="tablist">
    <li class="nav-item">
        <button class="nav-link active" id="rapor-tab" data-bs-toggle="pill" data-bs-target="#rapor" type="button">
            <i class="bi bi-journal-check me-1"></i> Nilai Rapor Semester
        </button>
    </li>
    <li class="nav-item">
        <button class="nav-link" id="tugas-tab" data-bs-toggle="pill" data-bs-target="#tugas" type="button">
            <i class="bi bi-card-checklist me-1"></i> Riwayat Nilai Tugas & Ujian (<?= count($listNilaiTugas) ?>)
        </button>
    </li>
</ul>

<div class="tab-content" id="nilaiTabContent">
    <!-- TAB 1: NILAI RAPOR -->
    <div class="tab-pane fade show active" id="rapor" role="tabpanel">
        <?php if ($countNilaiAkhir > 0): ?>
            <!-- Card Rata-rata -->
            <div class="row g-3 mb-4 no-print">
                <div class="col-md-4">
                    <div class="card shadow-sm border-0 bg-primary text-white">
                        <div class="card-body">
                            <div class="text-white-50 small">Rata-rata Nilai Akhir</div>
                            <div class="display-6 fw-bold"><?= $rataRata ?></div>
                            <small class="text-white-50">Dari total <?= $countNilaiAkhir ?> mata pelajaran</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card shadow-sm border-0 bg-success text-white">
                        <div class="card-body">
                            <div class="text-white-50 small">Predikat Keseluruhan</div>
                            <div class="display-6 fw-bold"><?= getPredikatNilai($rataRata) ?></div>
                            <small class="text-white-50">Status: Sangat Baik</small>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <div class="card shadow-sm">
            <div class="card-header bg-white py-3 no-print">
                <form method="get" class="row g-2 align-items-center">
                    <div class="col-md-4">
                        <select name="semester" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">-- Semua Semester --</option>
                            <option value="ganjil" <?= $filterSemester === 'ganjil' ? 'selected' : '' ?>>Semester Ganjil</option>
                            <option value="genap" <?= $filterSemester === 'genap' ? 'selected' : '' ?>>Semester Genap</option>
                        </select>
                    </div>
                </form>
            </div>
            <div class="card-body p-0">
                <?php if (empty($listNilaiRapor)): ?>
                    <div class="text-center py-5 text-muted">
                        <i class="bi bi-file-earmark-x fs-1 d-block mb-2"></i>
                        Belum ada data nilai rapor yang diinput untuk Anda pada semester ini.
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover align-middle mb-0">
                            <thead class="table-light text-center">
                                <tr>
                                    <th style="width: 5%;">#</th>
                                    <th>Mata Pelajaran</th>
                                    <th>Semester / TA</th>
                                    <th>Nilai Tugas</th>
                                    <th>Nilai UTS</th>
                                    <th>Nilai UAS</th>
                                    <th>Nilai Akhir</th>
                                    <th>Predikat</th>
                                    <th>Keterangan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($listNilaiRapor as $i => $n): ?>
                                    <?php
                                    $predikat = getPredikatNilai($n['nilai_akhir']);
                                    $isTuntas = (float)$n['nilai_akhir'] >= 75;
                                    ?>
                                    <tr>
                                        <td class="text-center"><?= $i + 1 ?></td>
                                        <td class="fw-bold">
                                            <?= sanitize($n['nama_mapel']) ?>
                                            <span class="badge bg-light text-primary border ms-1"><?= sanitize($n['kode_mapel']) ?></span>
                                        </td>
                                        <td class="text-center small">
                                            <?= ucfirst($n['semester']) ?> (<?= sanitize($n['tahun_ajaran_nama']) ?>)
                                        </td>
                                        <td class="text-center"><?= $n['nilai_tugas'] ?? '-' ?></td>
                                        <td class="text-center"><?= $n['nilai_uts'] ?? '-' ?></td>
                                        <td class="text-center"><?= $n['nilai_uas'] ?? '-' ?></td>
                                        <td class="text-center fw-bold fs-6 text-primary"><?= $n['nilai_akhir'] ?></td>
                                        <td class="text-center fw-bold"><?= $predikat ?></td>
                                        <td class="text-center">
                                            <span class="badge bg-<?= $isTuntas ? 'success' : 'danger' ?>">
                                                <?= $isTuntas ? 'Tuntas' : 'Perlu Remedial' ?>
                                            </span>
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

    <!-- TAB 2: RIWAYAT PENILAIAN TUGAS & UJIAN -->
    <div class="tab-pane fade" id="tugas" role="tabpanel">
        <div class="card shadow-sm">
            <div class="card-header bg-white py-3">
                <h6 class="fw-bold mb-0 text-primary">
                    <i class="bi bi-clipboard-data me-1"></i> Rincian Nilai Tugas dan Ujian yang Telah Dinilai
                </h6>
            </div>
            <div class="card-body p-0">
                <?php if (empty($listNilaiTugas)): ?>
                    <div class="text-center py-5 text-muted">
                        <i class="bi bi-clipboard-x fs-1 d-block mb-2"></i>
                        Belum ada tugas atau ujian yang dinilai oleh pengajar.
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th style="width: 5%;">#</th>
                                    <th>Kategori</th>
                                    <th>Judul Tugas / Ujian</th>
                                    <th>Mata Pelajaran & Pengajar</th>
                                    <th>Tanggal Pengumpulan</th>
                                    <th>Nilai</th>
                                    <th>Catatan Pengajar</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($listNilaiTugas as $idx => $t): ?>
                                    <tr>
                                        <td><?= $idx + 1 ?></td>
                                        <td>
                                            <span class="badge bg-<?= $t['jenis_penilaian'] === 'UAS' ? 'danger' : ($t['jenis_penilaian'] === 'UTS' ? 'warning text-dark' : 'primary') ?>">
                                                <?= $t['jenis_penilaian'] ?>
                                            </span>
                                        </td>
                                        <td class="fw-semibold text-dark"><?= sanitize($t['judul_penilaian']) ?></td>
                                        <td>
                                            <div><?= sanitize($t['nama_mapel']) ?></div>
                                            <small class="text-muted"><?= sanitize($t['guru_nama']) ?></small>
                                        </td>
                                        <td class="small text-muted"><?= formatDatetime($t['tanggal_kumpul']) ?></td>
                                        <td>
                                            <span class="fs-6 fw-bold text-success"><?= $t['nilai'] ?></span>
                                        </td>
                                        <td class="small fst-italic text-muted">
                                            <?= sanitize($t['catatan_guru'] ?: 'Tidak ada catatan.') ?>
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
