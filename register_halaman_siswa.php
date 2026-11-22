<?php
// auth/register_halaman_siswa.php
require_once __DIR__ . '/../config/database_halaman_siswa.php';
require_once __DIR__ . '/../includes/functions_halaman_siswa.php';

if (isset($_SESSION['siswa_id'])) {
    redirect(baseUrl('dashboard_halaman_siswa.php'));
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama           = trim($_POST['nama'] ?? '');
    $nis            = trim($_POST['nis'] ?? '');
    $nisn           = trim($_POST['nisn'] ?? '');
    $no_hp          = trim($_POST['no_hp'] ?? '');
    $jenis_kelamin  = $_POST['jenis_kelamin'] ?? null;
    $tempat_lahir   = trim($_POST['tempat_lahir'] ?? '');
    $tanggal_lahir  = !empty($_POST['tanggal_lahir']) ? $_POST['tanggal_lahir'] : null;
    $alamat         = trim($_POST['alamat'] ?? '');
    $nama_ortu      = trim($_POST['nama_ortu'] ?? '');
    $no_hp_ortu     = trim($_POST['no_hp_ortu'] ?? '');
    $password       = $_POST['password'] ?? '';
    $password2      = $_POST['password2'] ?? '';

    if ($nama === '' || $nis === '' || $no_hp === '' || $password === '') {
        $error = 'Nama, NIS, No. HP, dan Password wajib diisi.';
    } elseif ($password !== $password2) {
        $error = 'Konfirmasi password tidak cocok.';
    } elseif (strlen($password) < 6) {
        $error = 'Password minimal 6 karakter.';
    } else {
        // Cek apakah No HP atau NIS sudah digunakan
        $cekHp = $pdo->prepare("SELECT id FROM users WHERE no_hp = ?");
        $cekHp->execute([$no_hp]);
        if ($cekHp->fetch()) {
            $error = 'No. HP sudah digunakan oleh akun lain.';
        } else {
            $cekNis = $pdo->prepare("SELECT id FROM siswa WHERE nis = ?");
            $cekNis->execute([$nis]);
            if ($cekNis->fetch()) {
                $error = 'NIS sudah terdaftar dalam sistem.';
            } else {
                try {
                    $pdo->beginTransaction();
                    $hash = password_hash($password, PASSWORD_DEFAULT);

                    // Buat akun di tabel users
                    $stmtUser = $pdo->prepare("
                        INSERT INTO users (nama, no_hp, password, role, status)
                        VALUES (?, ?, ?, 'siswa', 'aktif')
                    ");
                    $stmtUser->execute([$nama, $no_hp, $hash]);
                    $userId = $pdo->lastInsertId();

                    // Buat data siswa di tabel siswa
                    $stmtSiswa = $pdo->prepare("
                        INSERT INTO siswa (user_id, nis, nisn, jenis_kelamin, tempat_lahir, tanggal_lahir, alamat, nama_ortu, no_hp_ortu)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ");
                    $stmtSiswa->execute([
                        $userId,
                        $nis,
                        $nisn ?: null,
                        $jenis_kelamin,
                        $tempat_lahir ?: null,
                        $tanggal_lahir,
                        $alamat ?: null,
                        $nama_ortu ?: null,
                        $no_hp_ortu ?: null
                    ]);

                    $pdo->commit();
                    flash('success', 'Pendaftaran akun siswa berhasil! Silakan masuk dengan No. HP atau NIS Anda.');
                    redirect(baseUrl('auth/login_halaman_siswa.php'));
                } catch (Exception $e) {
                    $pdo->rollBack();
                    $error = 'Gagal mendaftar: ' . $e->getMessage();
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pendaftaran Siswa - eSMA</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="<?= baseUrl('assets/css/style.css') ?>" rel="stylesheet">
</head>
<body class="bg-light py-5">
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-7">
            <div class="card shadow-sm border-0">
                <div class="card-body p-4 p-md-5">
                    <div class="text-center mb-4">
                        <div class="display-6 text-primary mb-2">
                            <i class="bi bi-mortarboard-fill"></i>
                        </div>
                        <h4 class="fw-bold mb-1">Pendaftaran Siswa Baru</h4>
                        <p class="text-muted small">Buat akun untuk mengakses materi, tugas, absensi, dan nilai</p>
                    </div>

                    <?php if ($error): ?>
                        <div class="alert alert-danger alert-dismissible fade show small">
                            <i class="bi bi-exclamation-triangle-fill me-1"></i><?= sanitize($error) ?>
                            <button class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <form method="post" action="">
                        <h6 class="fw-bold text-primary mb-3"><i class="bi bi-person-lines-fill me-1"></i> Data Identitas</h6>
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
                                <input type="text" name="nama" class="form-control" required value="<?= sanitize($_POST['nama'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">No. HP Siswa <span class="text-danger">*</span></label>
                                <input type="text" name="no_hp" class="form-control" placeholder="08..." required value="<?= sanitize($_POST['no_hp'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">NIS (Nomor Induk Siswa) <span class="text-danger">*</span></label>
                                <input type="text" name="nis" class="form-control" required value="<?= sanitize($_POST['nis'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">NISN (Opsional)</label>
                                <input type="text" name="nisn" class="form-control" value="<?= sanitize($_POST['nisn'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Jenis Kelamin</label>
                                <select name="jenis_kelamin" class="form-select">
                                    <option value="L" <?= ($_POST['jenis_kelamin'] ?? '') === 'L' ? 'selected' : '' ?>>Laki-laki (L)</option>
                                    <option value="P" <?= ($_POST['jenis_kelamin'] ?? '') === 'P' ? 'selected' : '' ?>>Perempuan (P)</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Tempat Lahir</label>
                                <input type="text" name="tempat_lahir" class="form-control" value="<?= sanitize($_POST['tempat_lahir'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Tanggal Lahir</label>
                                <input type="date" name="tanggal_lahir" class="form-control" value="<?= sanitize($_POST['tanggal_lahir'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Alamat Tempat Tinggal</label>
                                <input type="text" name="alamat" class="form-control" value="<?= sanitize($_POST['alamat'] ?? '') ?>">
                            </div>
                        </div>

                        <h6 class="fw-bold text-primary mb-3 mt-4"><i class="bi bi-people-fill me-1"></i> Data Orang Tua / Wali</h6>
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Nama Orang Tua / Wali</label>
                                <input type="text" name="nama_ortu" class="form-control" value="<?= sanitize($_POST['nama_ortu'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">No. HP Orang Tua / Wali</label>
                                <input type="text" name="no_hp_ortu" class="form-control" placeholder="08..." value="<?= sanitize($_POST['no_hp_ortu'] ?? '') ?>">
                            </div>
                        </div>

                        <h6 class="fw-bold text-primary mb-3 mt-4"><i class="bi bi-shield-lock me-1"></i> Keamanan Akun</h6>
                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Password <span class="text-danger">*</span></label>
                                <input type="password" name="password" class="form-control" minlength="6" placeholder="Minimal 6 karakter" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Konfirmasi Password <span class="text-danger">*</span></label>
                                <input type="password" name="password2" class="form-control" minlength="6" placeholder="Ulangi password" required>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
                            <i class="bi bi-check-circle me-1"></i> Daftar Sekarang
                        </button>
                    </form>

                    <p class="text-center mt-4 mb-0 small text-muted">
                        Sudah memiliki akun? <a href="<?= baseUrl('auth/login_halaman_siswa.php') ?>" class="text-decoration-none fw-semibold">Login Di Sini</a>
                    </p>
                </div>
            </div>
            <div class="text-center mt-3 text-muted small">
                &copy; <?= date('Y') ?> eSMA Sistem Pembelajaran
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
