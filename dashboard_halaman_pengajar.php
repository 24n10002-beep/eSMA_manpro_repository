<?php
// dashboard_halaman_pengajar.php
require_once __DIR__ . '/includes/header_halaman_pengajar.php';
requirepengajar();

$pengajar_id = $_SESSION['pengajar_id'];

// 1. Hitung Kelas & Mapel yang diajar
$stmt = $pdo->prepare("SELECT COUNT(*) FROM kelas_mapel WHERE pengajar_id = ?");
$stmt->execute([$pengajar_id]);
$jml_kelas_mapel = $stmt->fetchColumn();

// 2. Hitung Tugas/UTS/UAS yang belum dinilai (status != dinilai)
$stmt = $pdo->prepare("
    SELECT COUNT(*) FROM pengumpulan pg
    JOIN penilaian p ON p.id = pg.penilaian_id
    WHERE p.pengajar_id = ? AND pg.status != 'dinilai'
");
$stmt->execute([$pengajar_id]);
$jml_belum_dinilai = $stmt->fetchColumn();

// 3. Hitung Izin Siswa yang menunggu persetujuan
// (pengajar bisa menyetujui izin siswa)
$stmt = $pdo->query("SELECT COUNT(*) FROM izin_siswa WHERE status = 'menunggu'");
$jml_izin_siswa = $stmt->fetchColumn();

// 4. Cek status cuti pengajar sendiri
$stmt = $pdo->prepare("SELECT status FROM izin_pengajar WHERE pengajar_id = ? ORDER BY id DESC LIMIT 1");
$stmt->execute([$pengajar_id]);
$status_cuti_saya = $stmt->fetchColumn() ?: 'Belum ada pengajuan';
?>

<h4 class="mb-4">Dashboard pengajar</h4>

<div class="row g-4 mb-4">
    <div class="col-md-3">
        <div class="card bg-primary text-white h-100">
            <div class="card-body">
                <h6 class="card-title">Kelas & Mapel Diajar</h6>
                <h2 class="display-5 mt-2"><?= $jml_kelas_mapel ?></h2>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-warning text-dark h-100">
            <div class="card-body">
                <h6 class="card-title">Tugas Belum Dinilai</h6>
                <h2 class="display-5 mt-2"><?= $jml_belum_dinilai ?></h2>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-info text-white h-100">
            <div class="card-body">
                <h6 class="card-title">Izin Siswa (Menunggu)</h6>
                <h2 class="display-5 mt-2"><?= $jml_izin_siswa ?></h2>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card bg-success text-white h-100">
            <div class="card-body">
                <h6 class="card-title">Status Cuti Terakhir</h6>
                <h4 class="mt-3 text-capitalize"><?= $status_cuti_saya ?></h4>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header bg-white fw-bold">Aksi Cepat</div>
            <div class="card-body">
                <a href="<?= baseUrlpengajar('presensi/presensi_siswa_halaman_pengajar.php') ?>" class="btn btn-outline-primary w-100 mb-2">
                    <i class="bi bi-check-square"></i> Isi Presensi Siswa
                </a>
                <a href="<?= baseUrlpengajar('tugas/pengumpulan_halaman_pengajar.php') ?>" class="btn btn-outline-warning w-100 mb-2">
                    <i class="bi bi-pencil-square"></i> Periksa Tugas Siswa
                </a>
                <a href="<?= baseUrlpengajar('cuti/cuti_pengajar_halaman_pengajar.php') ?>" class="btn btn-outline-success w-100">
                    <i class="bi bi-calendar-event"></i> Ajukan Cuti Saya
                </a>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer_halaman_pengajar.php'; ?>