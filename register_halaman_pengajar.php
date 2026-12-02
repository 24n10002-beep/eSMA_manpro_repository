<?php
require_once __DIR__ . '/../config/database_halaman_pengajar.php';
require_once __DIR__ . '/../includes/functions_halaman_pengajar.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama']);
    $no_hp = trim($_POST['no_hp']);
    $pass = $_POST['password'];
    $pass2 = $_POST['password2'];
    $nip = trim($_POST['nip']);
    
    if ($pass !== $pass2) {
        $error = 'Password tidak cocok.';
    } else {
        $cek = $pdo->prepare("SELECT id FROM users WHERE no_hp = ?");
        $cek->execute([$no_hp]);
        if ($cek->fetch()) {
            $error = 'No HP sudah terdaftar.';
        } else {
            try {
                $pdo->beginTransaction();
                $hash = password_hash($pass, PASSWORD_DEFAULT);
                $pdo->prepare("INSERT INTO users (nama, no_hp, password, role) VALUES (?, ?, ?, 'pengajar')")
                    ->execute([$nama, $no_hp, $hash]);
                $uid = $pdo->lastInsertId();
                $pdo->prepare("INSERT INTO pengajar (user_id, nip) VALUES (?, ?)")
                    ->execute([$uid, $nip]);
                $pdo->commit();
                flash('success', 'Pendaftaran berhasil. Silakan login.');
                redirect(baseUrlpengajar('auth/login_halaman_pengajar.php'));
            } catch (Exception $e) {
                $pdo->rollBack();
                $error = 'Gagal daftar: ' . $e->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <title>Daftar pengajar</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-5">
            <div class="card shadow">
                <div class="card-body p-4">
                    <h4 class="text-center mb-3">Pendaftaran pengajar</h4>
                    <?php if ($error): ?><div class="alert alert-danger"><?= sanitize($error) ?></div><?php endif; ?>
                    <form method="post">
                        <div class="mb-2"><label>Nama Lengkap</label><input type="text" name="nama" class="form-control" required></div>
                        <div class="mb-2"><label>NIP</label><input type="text" name="nip" class="form-control" required></div>
                        <div class="mb-2"><label>No HP</label><input type="text" name="no_hp" class="form-control" required></div>
                        <div class="mb-2"><label>Password</label><input type="password" name="password" class="form-control" required></div>
                        <div class="mb-2"><label>Ulangi Password</label><input type="password" name="password2" class="form-control" required></div>
                        <button class="btn btn-success w-100 mt-2">Daftar</button>
                    </form>
                    <p class="text-center mt-3 mb-0 small"><a href="login_halaman_pengajar.php">Sudah punya akun? Login</a></p>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>