<?php
// profil_halaman_siswa.php - Biodata dan Keamanan Akun Siswa
require_once __DIR__ . '/includes/auth_halaman_siswa.php';
requireSiswa();

$siswa = getLoggedInSiswaData($pdo);
$siswaId = (int)$_SESSION['siswa_id'];
$userId = (int)$_SESSION['user_id'];

// PROSES UPDATE BIODATA
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_profile') {
    $noHp       = trim($_POST['no_hp'] ?? '');
    $alamat     = trim($_POST['alamat'] ?? '');
    $namaOrtu   = trim($_POST['nama_ortu'] ?? '');
    $noHpOrtu   = trim($_POST['no_hp_ortu'] ?? '');

    if (empty($noHp)) {
        flash('error', 'Nomor HP Siswa wajib diisi.');
    } else {
        // Cek keunikan no hp di tabel users
        $cek = $pdo->prepare("SELECT id FROM users WHERE no_hp = ? AND id != ?");
        $cek->execute([$noHp, $userId]);
        if ($cek->fetch()) {
            flash('error', 'Nomor HP sudah digunakan oleh pengguna lain.');
        } else {
            try {
                $pdo->beginTransaction();

                // Update users
                $pdo->prepare("UPDATE users SET no_hp = ? WHERE id = ?")->execute([$noHp, $userId]);

                // Update siswa
                $updSiswa = $pdo->prepare("
                    UPDATE siswa
                    SET alamat = ?, nama_ortu = ?, no_hp_ortu = ?
                    WHERE id = ?
                ");
                $updSiswa->execute([$alamat, $namaOrtu, $noHpOrtu, $siswaId]);

                $pdo->commit();
                flash('success', 'Data profil Anda berhasil diperbarui.');
                redirect(baseUrl('profil_halaman_siswa.php'));
            } catch (Exception $e) {
                $pdo->rollBack();
                flash('error', 'Gagal memperbarui profil: ' . $e->getMessage());
            }
        }
    }
}

// PROSES GANTI PASSWORD
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'change_password') {
    $oldPassword = $_POST['old_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if (empty($oldPassword) || empty($newPassword) || empty($confirmPassword)) {
        flash('error', 'Semua kolom password wajib diisi.');
    } elseif ($newPassword !== $confirmPassword) {
        flash('error', 'Konfirmasi password baru tidak cocok.');
    } elseif (strlen($newPassword) < 6) {
        flash('error', 'Password baru minimal harus 6 karakter.');
    } else {
        // Cek password lama
        $userStmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
        $userStmt->execute([$userId]);
        $currentHash = $userStmt->fetchColumn();

        if ($currentHash && password_verify($oldPassword, $currentHash)) {
            $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
            $updPwd = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            $updPwd->execute([$newHash, $userId]);
            flash('success', 'Password akun Anda berhasil diganti!');
            redirect(baseUrl('profil_halaman_siswa.php'));
        } else {
            flash('error', 'Password lama Anda tidak tepat.');
        }
    }
}

$pageTitle = 'Profil Saya';
include __DIR__ . '/includes/header_halaman_siswa.php';
?>

<div class="mb-4">
    <h4 class="fw-bold mb-1"><i class="bi bi-person-circle me-2 text-primary"></i>Profil Saya</h4>
    <p class="text-muted small mb-0">Informasi identitas siswa, kelas aktif, dan pengelolaan keamanan akun</p>
</div>

<div class="row g-4">
    <!-- Kolom Kiri: Kartu Identitas Siswa -->
    <div class="col-lg-4">
        <div class="card shadow-sm mb-4">
            <div class="card-body text-center p-4">
                <div class="display-3 text-primary mb-3">
                    <i class="bi bi-person-circle"></i>
                </div>
                <h5 class="fw-bold text-dark mb-1"><?= sanitize($siswa['nama']) ?></h5>
                <p class="text-muted small mb-2">NIS: <?= sanitize($siswa['nis']) ?></p>
                <div class="d-flex justify-content-center gap-1 mb-3">
                    <span class="badge bg-primary">
                        <?= $siswa['kelas_id'] ? sanitize($siswa['tingkat'] . ' ' . $siswa['nama_kelas']) : 'Belum Ada Kelas' ?>
                    </span>
                    <span class="badge bg-info text-dark">
                        <?= sanitize($siswa['nama_jurusan'] ?? 'Jurusan -') ?>
                    </span>
                </div>
                <hr>
                <div class="text-start small">
                    <div class="mb-2">
                        <span class="text-muted d-block">NISN:</span>
                        <span class="fw-semibold"><?= sanitize($siswa['nisn'] ?: '-') ?></span>
                    </div>
                    <div class="mb-2">
                        <span class="text-muted d-block">Jenis Kelamin:</span>
                        <span class="fw-semibold"><?= $siswa['jenis_kelamin'] === 'L' ? 'Laki-laki' : ($siswa['jenis_kelamin'] === 'P' ? 'Perempuan' : '-') ?></span>
                    </div>
                    <div class="mb-2">
                        <span class="text-muted d-block">Tempat, Tanggal Lahir:</span>
                        <span class="fw-semibold">
                            <?= sanitize($siswa['tempat_lahir'] ?: '-') ?>, <?= formatTanggal($siswa['tanggal_lahir']) ?>
                        </span>
                    </div>
                    <div class="mb-2">
                        <span class="text-muted d-block">Status Akun:</span>
                        <span class="badge bg-success"><?= ucfirst($siswa['status_user']) ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Kolom Kanan: Form Edit Data & Ganti Password -->
    <div class="col-lg-8">
        <!-- Edit Biodata Kontak -->
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white py-3">
                <h6 class="fw-bold mb-0 text-primary">
                    <i class="bi bi-pencil-square me-1"></i> Edit Data Kontak & Alamat
                </h6>
            </div>
            <div class="card-body">
                <form method="post">
                    <input type="hidden" name="action" value="update_profile">
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">No. HP Siswa <span class="text-danger">*</span></label>
                            <input type="text" name="no_hp" class="form-control" required value="<?= sanitize($siswa['no_hp']) ?>">
                            <div class="form-text small">Digunakan untuk login ke sistem.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">No. HP Orang Tua / Wali</label>
                            <input type="text" name="no_hp_ortu" class="form-control" value="<?= sanitize($siswa['no_hp_ortu'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Nama Orang Tua / Wali</label>
                            <input type="text" name="nama_ortu" class="form-control" value="<?= sanitize($siswa['nama_ortu'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Alamat Tempat Tinggal</label>
                            <textarea name="alamat" class="form-control" rows="2"><?= sanitize($siswa['alamat'] ?? '') ?></textarea>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm px-3">
                        <i class="bi bi-save me-1"></i> Simpan Perubahan Profil
                    </button>
                </form>
            </div>
        </div>

        <!-- Ganti Password -->
        <div class="card shadow-sm">
            <div class="card-header bg-white py-3">
                <h6 class="fw-bold mb-0 text-primary">
                    <i class="bi bi-shield-lock me-1"></i> Ganti Password Akun
                </h6>
            </div>
            <div class="card-body">
                <form method="post">
                    <input type="hidden" name="action" value="change_password">
                    <div class="row g-3 mb-3">
                        <div class="col-md-12">
                            <label class="form-label small fw-semibold">Password Saat Ini (Lama) <span class="text-danger">*</span></label>
                            <input type="password" name="old_password" class="form-control" required placeholder="Masukkan password saat ini">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Password Baru <span class="text-danger">*</span></label>
                            <input type="password" name="new_password" class="form-control" minlength="6" required placeholder="Minimal 6 karakter">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Konfirmasi Password Baru <span class="text-danger">*</span></label>
                            <input type="password" name="confirm_password" class="form-control" minlength="6" required placeholder="Ulangi password baru">
                        </div>
                    </div>
                    <button type="submit" class="btn btn-warning btn-sm px-3 text-dark fw-semibold">
                        <i class="bi bi-key me-1"></i> Perbarui Password
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer_halaman_siswa.php'; ?>
