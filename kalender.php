<?php
// kalender.php
require_once __DIR__ . '/includes/auth.php';
requireKepsek();

// --- PROSES SIMPAN (TAMBAH / EDIT) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mode = $_POST['mode'] ?? 'add';
    $id = (int)($_POST['id'] ?? 0);
    $km_id = (int)$_POST['kelas_mapel_id'];
    $jenis = $_POST['jenis'];
    $judul = trim($_POST['judul']);
    $deskripsi = trim($_POST['deskripsi']);
    $tanggal_mulai = $_POST['tanggal_mulai'] ? date('Y-m-d H:i:s', strtotime($_POST['tanggal_mulai'])) : null;
    $deadline = $_POST['deadline'] ? date('Y-m-d H:i:s', strtotime($_POST['deadline'])) : null;
    $status = 'aktif';
    
    try {
        $stmt_km = $pdo->prepare("SELECT pengajar_id FROM kelas_mapel WHERE id = ?");
        $stmt_km->execute([$km_id]);
        $pengajar_id = $stmt_km->fetchColumn();

        if ($mode === 'edit' && $id) {
            $pdo->prepare("UPDATE penilaian SET kelas_mapel_id=?, pengajar_id=?, jenis=?, judul=?, deskripsi=?, tanggal_mulai=?, deadline=?, status=? WHERE id=?")
                ->execute([$km_id, $pengajar_id, $jenis, $judul, $deskripsi, $tanggal_mulai, $deadline, $status, $id]);
            flash('success', 'Jadwal berhasil diperbarui.');
        } else {
            $pdo->prepare("INSERT INTO penilaian (kelas_mapel_id, pengajar_id, jenis, judul, deskripsi, tanggal_mulai, deadline, status) VALUES (?,?,?,?,?,?,?,?)")
                ->execute([$km_id, $pengajar_id, $jenis, $judul, $deskripsi, $tanggal_mulai, $deadline, $status]);
            flash('success', 'Jadwal berhasil ditambahkan ke kalender.');
        }
    } catch (Exception $e) {
        flash('error', 'Gagal: ' . $e->getMessage());
    }
    redirect('kalender.php');
}

// --- PROSES HAPUS ---
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    try {
        $pdo->prepare("DELETE FROM penilaian WHERE id = ?")->execute([$id]);
        flash('success', 'Jadwal berhasil dihapus dari kalender.');
    } catch (Exception $e) {
        flash('error', 'Gagal menghapus: ' . $e->getMessage());
    }
    redirect('kalender.php');
}

// --- AMBIL DATA UNTUK KALENDER ---
$events = [];

// 1. Ambil Jadwal UTS/UAS/Tugas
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
        'id' => $row['id'],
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

// 2. Ambil Izin Siswa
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

// 3. Ambil Izin Pengajar
$stmt_izin_pengajar = $pdo->query("
    SELECT i.*, u.nama AS nama_pengajar 
    FROM izin_pengajar i 
    JOIN pengajar t ON t.id = i.pengajar_id 
    JOIN users u ON u.id = t.user_id
    WHERE i.status = 'disetujui'
");
while ($row = $stmt_izin_pengajar->fetch()) {
    $events[] = [
        'title' => "[Izin Pengajar] " . $row['nama_pengajar'] . " (" . $row['jenis'] . ")",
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

// Ambil List Kelas Mapel
$kmList = $pdo->query("
    SELECT km.id, k.nama_kelas, k.tingkat, mp.nama_mapel, u.nama AS pengajar
    FROM kelas_mapel km 
    JOIN kelas k ON k.id = km.kelas_id 
    JOIN mata_pelajaran mp ON mp.id = km.mapel_id 
    JOIN pengajar t ON t.id = km.pengajar_id
    JOIN users u ON u.id = t.user_id
    ORDER BY k.nama_kelas, mp.nama_mapel
")->fetchAll();

$pageTitle = 'Kalender Akademik';

// BARU MASUKKAN HEADER SETELAH SEMUA PROSES PHP DI ATAS SELESAI
require_once __DIR__ . '/includes/header.php';
?>

<!-- HTML KALENDER -->
<link href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.js"></script>

<h4 class="mb-3">Kalender Akademik & Riwayat</h4>

<div class="row">
    <div class="col-md-9">
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-body">
                <div id="calendar"></div>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-white fw-bold">Keterangan Warna</div>
            <div class="card-body p-2">
                <div class="d-flex align-items-center mb-2"><span class="badge me-2" style="background-color:#0d6efd;">&nbsp;&nbsp;&nbsp;&nbsp;</span> UTS / UAS</div>
                <div class="d-flex align-items-center mb-2"><span class="badge me-2" style="background-color:#198754;">&nbsp;&nbsp;&nbsp;&nbsp;</span> Tugas Harian</div>
                <div class="d-flex align-items-center mb-2"><span class="badge bg-warning text-dark me-2">&nbsp;&nbsp;&nbsp;&nbsp;</span> Izin Siswa</div>
                <div class="d-flex align-items-center"><span class="badge bg-danger me-2">&nbsp;&nbsp;&nbsp;&nbsp;</span> Izin Pengajar</div>
            </div>
        </div>

        <div class="card shadow-sm border-0">
            <div class="card-header bg-white fw-bold">Tambah Jadwal Baru</div>
            <div class="card-body">
                <form method="post">
                    <input type="hidden" name="mode" value="add">
                    <div class="mb-2">
                        <label class="form-label small">Kelas & Mapel</label>
                        <select name="kelas_mapel_id" class="form-select form-select-sm" required>
                            <option value="">-- Pilih --</option>
                            <?php foreach ($kmList as $km): ?>
                                <option value="<?= $km['id'] ?>"><?= sanitize($km['tingkat'].' '.$km['nama_kelas'].' - '.$km['nama_mapel']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small">Jenis</label>
                        <select name="jenis" class="form-select form-select-sm" required>
                            <option value="UTS">UTS</option>
                            <option value="UAS">UAS</option>
                            <option value="tugas">Tugas</option>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small">Judul</label>
                        <input type="text" name="judul" class="form-control form-control-sm" required placeholder="Cth: UTS Ganjil">
                    </div>
                    <div class="mb-2">
                        <label class="form-label small">Mulai</label>
                        <input type="datetime-local" name="tanggal_mulai" class="form-control form-control-sm" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small">Selesai (Deadline)</label>
                        <input type="datetime-local" name="deadline" class="form-control form-control-sm" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small">Deskripsi</label>
                        <textarea name="deskripsi" class="form-control form-control-sm" rows="2"></textarea>
                    </div>
                    <button class="btn btn-primary btn-sm w-100">Simpan ke Kalender</button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Modal Edit -->
<div class="modal fade" id="modalEditJadwal" tabindex="-1">
    <div class="modal-dialog">
        <form method="post" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Jadwal</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="mode" value="edit">
                <input type="hidden" name="id" id="edit_id">
                <div class="mb-2">
                    <label class="form-label">Kelas & Mapel</label>
                    <select name="kelas_mapel_id" id="edit_kelas_mapel_id" class="form-select" required>
                        <?php foreach ($kmList as $km): ?>
                            <option value="<?= $km['id'] ?>"><?= sanitize($km['tingkat'].' '.$km['nama_kelas'].' - '.$km['nama_mapel']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label">Jenis</label>
                    <select name="jenis" id="edit_jenis" class="form-select" required>
                        <option value="UTS">UTS</option>
                        <option value="UAS">UAS</option>
                        <option value="tugas">Tugas</option>
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label">Judul</label>
                    <input type="text" name="judul" id="edit_judul" class="form-control" required>
                </div>
                <div class="mb-2">
                    <label class="form-label">Mulai</label>
                    <input type="datetime-local" name="tanggal_mulai" id="edit_tanggal_mulai" class="form-control" required>
                </div>
                <div class="mb-2">
                    <label class="form-label">Selesai (Deadline)</label>
                    <input type="datetime-local" name="deadline" id="edit_deadline" class="form-control" required>
                </div>
                <div class="mb-2">
                    <label class="form-label">Deskripsi</label>
                    <textarea name="deskripsi" id="edit_deskripsi" class="form-control" rows="2"></textarea>
                </div>
            </div>
            <div class="modal-footer d-flex justify-content-between">
                <button type="button" class="btn btn-danger" id="btnHapus">Hapus</button>
                <div>
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                </div>
            </div>
        </form>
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
                document.getElementById('edit_id').value = info.event.id;
                document.getElementById('edit_judul').value = info.event.title.split('] ')[1].split(' - ')[0];
                
                let start = info.event.startStr.substring(0, 16);
                let end = info.event.endStr ? info.event.endStr.substring(0, 16) : start;
                
                document.getElementById('edit_tanggal_mulai').value = start;
                document.getElementById('edit_deadline').value = end;
                
                let hapusBtn = document.getElementById('btnHapus');
                hapusBtn.onclick = function() {
                    if(confirm('Yakin ingin menghapus jadwal ini?')) {
                        window.location.href = 'kalender.php?action=delete&id=' + info.event.id;
                    }
                };

                var modal = new bootstrap.Modal(document.getElementById('modalEditJadwal'));
                modal.show();
            } else {
                let desc = props.description || '';
                alert(info.event.title + '\n\n' + desc);
            }
        }
    });
    calendar.render();
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>