<?php
// dashboard_halaman_pengajar.php
require_once __DIR__ . '/includes/header_halaman_pengajar.php';
requirePengajar();

$pengajar_id = $_SESSION['pengajar_id'];

// --- 1. STATISTIK ---
// Hitung Kelas & Mapel yang diajar
$stmt = $pdo->prepare("SELECT COUNT(*) FROM kelas_mapel WHERE pengajar_id = ?");
$stmt->execute([$pengajar_id]);
$jml_kelas_mapel = $stmt->fetchColumn();

// Hitung Tugas/UTS/UAS yang belum dinilai
$stmt = $pdo->prepare("
    SELECT COUNT(*) FROM pengumpulan pg
    JOIN penilaian p ON p.id = pg.penilaian_id
    WHERE p.pengajar_id = ? AND pg.status != 'dinilai'
");
$stmt->execute([$pengajar_id]);
$jml_belum_dinilai = $stmt->fetchColumn();

// Hitung Izin Siswa yang menunggu persetujuan
$stmt = $pdo->query("SELECT COUNT(*) FROM izin_siswa WHERE status = 'menunggu'");
$jml_izin_siswa = $stmt->fetchColumn();

// Cek status cuti pengajar sendiri
$stmt = $pdo->prepare("SELECT status FROM izin_pengajar WHERE pengajar_id = ? ORDER BY id DESC LIMIT 1");
$stmt->execute([$pengajar_id]);
$status_cuti_saya = $stmt->fetchColumn() ?: 'Belum ada pengajuan';

// --- 2. AMBIL DATA UNTUK TABEL DASHBOARD ---
// A. Daftar Mapel yang Diajar
$stmt_mapel = $pdo->prepare("
    SELECT km.id, k.nama_kelas, k.tingkat, mp.nama_mapel 
    FROM kelas_mapel km 
    JOIN kelas k ON k.id = km.kelas_id 
    JOIN mata_pelajaran mp ON mp.id = km.mapel_id 
    WHERE km.pengajar_id = ?
    ORDER BY k.tingkat, k.nama_kelas, mp.nama_mapel
");
$stmt_mapel->execute([$pengajar_id]);
$mapel_diajar = $stmt_mapel->fetchAll();

// B. Daftar Tugas Terbaru
$stmt_tugas = $pdo->prepare("
    SELECT p.jenis, p.judul, p.deadline, p.status, mp.nama_mapel, k.nama_kelas, k.tingkat
    FROM penilaian p
    JOIN kelas_mapel km ON km.id = p.kelas_mapel_id
    JOIN kelas k ON k.id = km.kelas_id
    JOIN mata_pelajaran mp ON mp.id = km.mapel_id
    WHERE p.pengajar_id = ?
    ORDER BY p.id DESC LIMIT 5
");
$stmt_tugas->execute([$pengajar_id]);
$tugas_terbaru = $stmt_tugas->fetchAll();

// C. Daftar Cuti/Izin Siswa Terbaru
$stmt_izin_siswa = $pdo->query("
    SELECT i.*, u.nama AS siswa_nama, s.nis
    FROM izin_siswa i
    JOIN siswa s ON s.id = i.siswa_id
    JOIN users u ON u.id = s.user_id
    ORDER BY i.id DESC LIMIT 5
");
$izin_siswa_terbaru = $stmt_izin_siswa->fetchAll();

// D. Daftar Cuti/Izin Pengajar Sendiri
$stmt_izin_pengajar = $pdo->prepare("
    SELECT * FROM izin_pengajar 
    WHERE pengajar_id = ? 
    ORDER BY id DESC LIMIT 5
");
$stmt_izin_pengajar->execute([$pengajar_id]);
$izin_pengajar_terbaru = $stmt_izin_pengajar->fetchAll();
?>

<h4 class="mb-4">Dashboard Pengajar</h4>

<!-- BARIS 1: STATISTIK -->
<div class="row g-4 mb-4">
    <div class="col-md-3">
        <div class="card bg-primary text-white h-100 shadow-sm border-0">
            <div class="card-body">
                <h6 class="card-title">Kelas & Mapel Diajar</h6>
                <h2 class="display-5 mt-2"><?= $jml_kelas_mapel ?></h2>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-warning text-dark h-100 shadow-sm border-0">
            <div class="card-body">
                <h6 class="card-title">Tugas Belum Dinilai</h6>
                <h2 class="display-5 mt-2"><?= $jml_belum_dinilai ?></h2>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-info text-white h-100 shadow-sm border-0">
            <div class="card-body">
                <h6 class="card-title">Izin Siswa (Menunggu)</h6>
                <h2 class="display-5 mt-2"><?= $jml_izin_siswa ?></h2>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-success text-white h-100 shadow-sm border-0">
            <div class="card-body">
                <h6 class="card-title">Status Cuti Terakhir</h6>
                <h4 class="mt-3 text-capitalize"><?= $status_cuti_saya ?></h4>
            </div>
        </div>
    </div>
</div>

<!-- BARIS 2: AKSI CEPAT -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white fw-bold">Aksi Cepat</div>
            <div class="card-body d-flex flex-wrap gap-2">
                <a href="<?= baseUrlPengajar('presensi/presensi_siswa_halaman_pengajar.php') ?>" class="btn btn-outline-primary">
                    <i class="bi bi-check-square"></i> Isi Presensi Siswa
                </a>
                <a href="<?= baseUrlPengajar('tugas/penilaian_halaman_pengajar.php') ?>" class="btn btn-outline-info">
                    <i class="bi bi-file-earmark-plus"></i> Buat Tugas/UTS/UAS
                </a>
                <a href="<?= baseUrlPengajar('tugas/pengumpulan_halaman_pengajar.php') ?>" class="btn btn-outline-warning">
                    <i class="bi bi-pencil-square"></i> Periksa Tugas Siswa
                </a>
                <a href="<?= baseUrlPengajar('cuti/cuti_pengajar_halaman_pengajar.php') ?>" class="btn btn-outline-success">
                    <i class="bi bi-calendar-event"></i> Ajukan Cuti Saya
                </a>
            </div>
        </div>
    </div>
</div>

<!-- BARIS 3: DAFTAR-DAFTAR -->
<div class="row g-4">
    <!-- KIRI -->
    <div class="col-md-6">
        <!-- A. Daftar Mapel yang Diajar -->
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-white fw-bold d-flex justify-content-between align-items-center">
                <span>Mata Pelajaran yang Diajar</span>
                <a href="<?= baseUrlPengajar('mapel/mapel_halaman_pengajar.php') ?>" class="btn btn-sm btn-outline-secondary">Lihat Semua</a>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-striped mb-0">
                    <thead>
                        <tr><th>Kelas</th><th>Mata Pelajaran</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($mapel_diajar as $r): ?>
                        <tr>
                            <td><?= sanitize($r['tingkat'].' '.$r['nama_kelas']) ?></td>
                            <td><?= sanitize($r['nama_mapel']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (!$mapel_diajar): ?>
                            <tr><td colspan="2" class="text-center text-muted">Belum ada mapel yang diajar.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- C. Daftar Cuti/Izin Siswa Terbaru -->
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-white fw-bold d-flex justify-content-between align-items-center">
                <span>Permohonan Izin/Cuti Siswa Terbaru</span>
                <a href="<?= baseUrlPengajar('cuti/cuti_siswa_halaman_pengajar.php') ?>" class="btn btn-sm btn-outline-secondary">Lihat Semua</a>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-striped mb-0">
                    <thead>
                        <tr><th>Siswa</th><th>Jenis</th><th>Status</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($izin_siswa_terbaru as $r): ?>
                        <tr>
                            <td><?= sanitize($r['siswa_nama']) ?></td>
                            <td><?= ucfirst($r['jenis']) ?></td>
                            <td>
                                <span class="badge bg-<?= $r['status']=='disetujui'?'success':($r['status']=='ditolak'?'danger':'warning') ?>">
                                    <?= $r['status'] ?>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (!$izin_siswa_terbaru): ?>
                            <tr><td colspan="3" class="text-center text-muted">Belum ada permohonan izin siswa.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- KANAN -->
    <div class="col-md-6">
        <!-- B. Daftar Tugas Terbaru -->
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-white fw-bold d-flex justify-content-between align-items-center">
                <span>Tugas/UTS/UAS Terbaru Dibuat</span>
                <a href="<?= baseUrlPengajar('tugas/penilaian_halaman_pengajar.php') ?>" class="btn btn-sm btn-outline-secondary">Lihat Semua</a>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-striped mb-0">
                    <thead>
                        <tr><th>Judul</th><th>Kelas & Mapel</th><th>Status</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($tugas_terbaru as $r): ?>
                        <tr>
                            <td><?= sanitize($r['judul']) ?> <br><small class="text-muted"><?= $r['jenis'] ?></small></td>
                            <td><?= sanitize($r['tingkat'].' '.$r['nama_kelas'].' - '.$r['nama_mapel']) ?></td>
                            <td>
                                <span class="badge bg-<?= $r['status']=='aktif'?'success':($r['status']=='ditutup'?'danger':'secondary') ?>">
                                    <?= $r['status'] ?>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (!$tugas_terbaru): ?>
                            <tr><td colspan="3" class="text-center text-muted">Belum ada tugas yang dibuat.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- D. Daftar Cuti/Izin Pengajar Sendiri -->
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white fw-bold d-flex justify-content-between align-items-center">
                <span>Riwayat Cuti/Izin Saya</span>
                <a href="<?= baseUrlPengajar('cuti/cuti_pengajar_halaman_pengajar.php') ?>" class="btn btn-sm btn-outline-secondary">Lihat Semua</a>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-striped mb-0">
                    <thead>
                        <tr><th>Tanggal</th><th>Jenis</th><th>Status</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($izin_pengajar_terbaru as $r): ?>
                        <tr>
                            <td><?= formatTanggal($r['tanggal_mulai']) ?> s.d <?= formatTanggal($r['tanggal_selesai']) ?></td>
                            <td><?= ucfirst($r['jenis']) ?></td>
                            <td>
                                <span class="badge bg-<?= $r['status']=='disetujui'?'success':($r['status']=='ditolak'?'danger':'warning') ?>">
                                    <?= $r['status'] ?>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (!$izin_pengajar_terbaru): ?>
                            <tr><td colspan="3" class="text-center text-muted">Belum ada pengajuan cuti.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer_halaman_pengajar.php'; ?>