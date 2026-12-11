<?php
// kalender_halaman_pengajar.php
require_once __DIR__ . '/includes/auth_halaman_pengajar.php';
requirePengajar();

$pengajar_id = $_SESSION['pengajar_id'];

// --- AMBIL DATA UNTUK KALENDER ---
$events = [];

// 1. Ambil Jadwal UTS/UAS/Tugas (Global, agar pengajar tahu jadwal kelas lain juga)
$stmt_penilaian = $pdo->query("
    SELECT p.id, p.jenis, p.judul, p.tanggal_mulai, p.deadline, k.nama_kelas, k.tingkat, mp.nama_mapel, u.nama AS pengajar_nama
    FROM penilaian p
    JOIN kelas_mapel km ON km.id = p.kelas_mapel_id
    JOIN kelas k ON k.id = km.kelas_id
    JOIN mata_pelajaran mp ON mp.id = km.mapel_id
    JOIN pengajar t ON t.id = p.pengajar_id
    JOIN users u ON u.id = t.user_id
    WHERE p.tanggal_mulai IS NOT NULL
");
while ($row = $stmt_penilaian->fetch()) {
    $color = in_array($row['jenis'], ['UTS', 'UAS']) ? '#0d6efd' : '#198754'; 
    $events[] = [
        'title' => "[".$row['jenis']."] ".$row['judul']." - ".$row['tingkat'].' '.$row['nama_kelas'],
        'start' => $row['tanggal_mulai'],
        'end' => $row['deadline'],
        'backgroundColor' => $color,
        'borderColor' => $color,
        'extendedProps' => [
            'type' => 'penilaian',
            'mapel' => $row['nama_mapel'],
            'pengajar' => $row['pengajar_nama']
        ]
    ];
}

// 2. Ambil Izin Siswa (Global atau hanya yang diajar? Di sini kita tampilkan yang disetujui secara global)
$stmt_izin_siswa = $pdo->query("
    SELECT i.*, u.nama AS nama_siswa 
    FROM izin_siswa i 
    JOIN siswa s ON s.id = i.siswa_id 
    JOIN users u ON u.id = s.user_id
    WHERE i.status = 'disetujui'
");
while ($row = $stmt_izin_siswa->fetch()) {
    $events[] = [
        'title' => "[Izin Siswa] " . $row['nama_siswa'] . " (" . $row['jenis'] . ")",
        'start' => $row['tanggal_mulai'],
        'end' => date('Y-m-d', strtotime($row['tanggal_selesai'] . ' +1 day')),
        'backgroundColor' => '#ffc107',
        'borderColor' => '#ffc107',
        'textColor' => '#000',
        'extendedProps' => [
            'type' => 'izin_siswa',
            'description' => "Alasan: " . $row['alasan']
        ]
    ];
}

// 3. Ambil Izin Pengajar (Hanya Izin Pengajar yang login ini)
$stmt_izin_pengajar = $pdo->prepare("
    SELECT i.*, u.nama AS nama_pengajar 
    FROM izin_pengajar i 
    JOIN pengajar t ON t.id = i.pengajar_id 
    JOIN users u ON u.id = t.user_id
    WHERE i.status = 'disetujui' AND i.pengajar_id = ?
");
$stmt_izin_pengajar->execute([$pengajar_id]);
while ($row = $stmt_izin_pengajar->fetch()) {
    $events[] = [
        'title' => "[Izin Saya] (" . $row['jenis'] . ")",
        'start' => $row['tanggal_mulai'],
        'end' => date('Y-m-d', strtotime($row['tanggal_selesai'] . ' +1 day')),
        'backgroundColor' => '#dc3545',
        'borderColor' => '#dc3545',
        'extendedProps' => [
            'type' => 'izin_pengajar',
            'description' => "Alasan: " . $row['alasan']
        ]
    ];
}

$pageTitle = 'Kalender Akademik';
require_once __DIR__ . '/includes/header_halaman_pengajar.php';
?>

<!-- Panggil library FullCalendar -->
<link href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.js"></script>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4>Kalender Akademik & Riwayat</h4>
    <div class="text-muted small">
        <i class="bi bi-info-circle"></i> Halaman ini bersifat *Read-Only*. Untuk mengelola tugas atau izin, silakan gunakan menu di navigasi.
    </div>
</div>

<div class="row">
    <!-- Kalender (Full Width karena tidak ada form) -->
    <div class="col-md-9">
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-body">
                <div id="calendar"></div>
            </div>
        </div>
    </div>

    <!-- Legenda & Aksi Cepat -->
    <div class="col-md-3">
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-white fw-bold">Keterangan Warna</div>
            <div class="card-body p-2">
                <div class="d-flex align-items-center mb-2"><span class="badge me-2" style="background-color:#0d6efd;">&nbsp;&nbsp;&nbsp;&nbsp;</span> UTS / UAS</div>
                <div class="d-flex align-items-center mb-2"><span class="badge me-2" style="background-color:#198754;">&nbsp;&nbsp;&nbsp;&nbsp;</span> Tugas Harian</div>
                <div class="d-flex align-items-center mb-2"><span class="badge bg-warning text-dark me-2">&nbsp;&nbsp;&nbsp;&nbsp;</span> Izin Siswa</div>
                <div class="d-flex align-items-center"><span class="badge bg-danger me-2">&nbsp;&nbsp;&nbsp;&nbsp;</span> Izin Saya (Pengajar)</div>
            </div>
        </div>

        <div class="card shadow-sm border-0">
            <div class="card-header bg-white fw-bold">Aksi Cepat</div>
            <div class="card-body">
                <a href="<?= baseUrlPengajar('tugas/penilaian_halaman_pengajar.php') ?>" class="btn btn-outline-primary w-100 mb-2">
                    <i class="bi bi-file-earmark-plus"></i> Buat Tugas / UAS
                </a>
                <a href="<?= baseUrlPengajar('cuti/cuti_siswa_halaman_pengajar.php') ?>" class="btn btn-outline-warning w-100 mb-2">
                    <i class="bi bi-person-check"></i> Persetujuan Izin Siswa
                </a>
                <a href="<?= baseUrlPengajar('cuti/cuti_pengajar_halaman_pengajar.php') ?>" class="btn btn-outline-success w-100">
                    <i class="bi bi-calendar-event"></i> Ajukan Izin Saya
                </a>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var calendarEl = document.getElementById('calendar');
    var calendar = new FullCalendar.Calendar(calendarEl, {
        initialView: 'dayGridMonth',
        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: 'dayGridMonth,timeGridWeek,listMonth'
        },
        events: <?= json_encode($events) ?>,
        eventClick: function(info) {
            info.jsEvent.preventDefault();
            let props = info.event.extendedProps;

            if (props.type === 'penilaian') {
                alert("Detail Jadwal:\n\n" + info.event.title + "\nMapel: " + props.mapel + "\nPengajar: " + props.pengajar);
            } else {
                let desc = props.description || '';
                alert(info.event.title + '\n\n' + desc);
            }
        }
    });
    calendar.render();
});
</script>

<?php require_once __DIR__ . '/includes/footer_halaman_pengajar.php'; ?>