<?php
require_once __DIR__ . '/../config/database_halaman_pengajar.php';
require_once __DIR__ . '/../includes/functions_halaman_pengajar.php';

if (isset($_SESSION['pengajar_id'])) redirect(baseUrlpengajar('dashboard_halaman_pengajar.php'));

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $no_hp = trim($_POST['no_hp'] ?? '');
    $password = $_POST['password'] ?? '';

    // Login KHUSUS role = pengajar
    $stmt = $pdo->prepare("SELECT u.*, t.id AS id_pengajar FROM users u 
                           INNER JOIN pengajar t ON t.user_id = u.id 
                           WHERE u.no_hp = ? AND u.role = 'pengajar' AND u.status = 'aktif'");
    $stmt->execute([$no_hp]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['pengajar_id'] = $user['id_pengajar']; // Menyimpan ID dari tabel pengajar
        $_SESSION['pengajar_user_id'] = $user['id'];
        $_SESSION['pengajar_nama'] = $user['nama'];
        $_SESSION['pengajar_role'] = 'pengajar';
        redirect(baseUrlpengajar('dashboard_halaman_pengajar.php'));
    } else {
        $error = 'No HP atau password salah, atau Anda bukan pengajar.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <title>Login pengajar</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= baseUrlpengajar('assets/css/style_halaman_pengajar.css') ?>" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-4">
            <div class="card shadow">
                <div class="card-body p-4">
                    <h4 class="text-center mb-3">Login pengajar</h4>
                    <?php if ($error): ?><div class="alert alert-danger"><?= sanitize($error) ?></div><?php endif; ?>
                    <form method="post">
                        <div class="mb-3"><label>No HP</label><input type="text" name="no_hp" class="form-control" required></div>
                        <div class="mb-3"><label>Password</label><input type="password" name="password" class="form-control" required></div>
                        <button class="btn btn-success w-100">Login</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>