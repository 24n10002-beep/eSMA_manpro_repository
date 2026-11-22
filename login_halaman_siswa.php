<?php
// auth/login_halaman_siswa.php
require_once __DIR__ . '/../config/database_halaman_siswa.php';
require_once __DIR__ . '/../includes/functions_halaman_siswa.php';

if (isset($_SESSION['siswa_id']) && isset($_SESSION['siswa_role']) && $_SESSION['siswa_role'] === 'siswa') {
    redirect(baseUrl('dashboard_halaman_siswa.php'));
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifier = trim($_POST['identifier'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($identifier === '' || $password === '') {
        $error = 'Silakan isi No HP / NIS dan password.';
    } else {
        $stmt = $pdo->prepare("
            SELECT u.*, s.id AS siswa_id, s.nis, s.nisn, s.jenis_kelamin
            FROM users u
            JOIN siswa s ON s.user_id = u.id
            WHERE (u.no_hp = ? OR s.nis = ?) AND u.role = 'siswa' AND u.status = 'aktif'
            LIMIT 1
        ");
        $stmt->execute([$identifier, $identifier]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['siswa_id'] = $user['siswa_id'];
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['siswa_nama'] = $user['nama'];
            $_SESSION['siswa_nis'] = $user['nis'];
            $_SESSION['siswa_role'] = 'siswa';

            flash('success', 'Selamat datang, ' . $user['nama'] . '!');
            redirect(baseUrl('dashboard_halaman_siswa.php'));
        } else {
            $error = 'No HP / NIS atau password salah, atau akun belum aktif.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Siswa - eSMA</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="<?= baseUrl('assets/css/style.css') ?>" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center min-vh-100">
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-5 col-lg-4">
            <div class="card shadow-sm border-0">
                <div class="card-body p-4">
                    <div class="text-center mb-4">
                        <div class="display-6 text-primary mb-2">
                            <i class="bi bi-mortarboard-fill"></i>
                        </div>
                        <h4 class="fw-bold mb-1">Siswa eSMA</h4>
                        <p class="text-muted small">Masuk ke Portal Pembelajaran Siswa</p>
                    </div>

                    <?php if ($m = flash('success')): ?>
                        <div class="alert alert-success alert-dismissible fade show small">
                            <?= sanitize($m) ?>
                            <button class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <?php if ($error): ?>
                        <div class="alert alert-danger alert-dismissible fade show small">
                            <i class="bi bi-exclamation-triangle-fill me-1"></i><?= sanitize($error) ?>
                            <button class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <form method="post" action="">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">No. HP atau NIS</label>
                            <div class="input-group">
                                <span class="input-group-text bg-white"><i class="bi bi-person"></i></span>
                                <input type="text" name="identifier" class="form-control" placeholder="Contoh: 0898... atau 26010001" required autofocus value="<?= sanitize($_POST['identifier'] ?? '') ?>">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Password</label>
                            <div class="input-group">
                                <span class="input-group-text bg-white"><i class="bi bi-lock"></i></span>
                                <input type="password" name="password" class="form-control" placeholder="Masukkan password" required>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
                            <i class="bi bi-box-arrow-in-right me-1"></i> Masuk
                        </button>
                    </form>

                    <p class="text-center mt-4 mb-0 small text-muted">
                        Belum punya akun? <a href="<?= baseUrl('auth/register_halaman_siswa.php') ?>" class="text-decoration-none fw-semibold">Daftar Akun Baru</a>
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
