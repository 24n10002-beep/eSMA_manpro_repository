<?php
// auth/logout_halaman_siswa.php
require_once __DIR__ . '/../config/database_halaman_siswa.php';
require_once __DIR__ . '/../includes/functions_halaman_siswa.php';

unset($_SESSION['siswa_id']);
unset($_SESSION['user_id']);
unset($_SESSION['siswa_nama']);
unset($_SESSION['siswa_nis']);
unset($_SESSION['siswa_role']);

flash('success', 'Anda telah berhasil logout.');
redirect(baseUrl('auth/login_halaman_siswa.php'));
