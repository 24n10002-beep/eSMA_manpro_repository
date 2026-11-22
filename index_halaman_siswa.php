<?php
// index_halaman_siswa.php
require_once __DIR__ . '/includes/functions_halaman_siswa.php';
require_once __DIR__ . '/includes/auth_halaman_siswa.php';

if (isSiswaLoggedIn()) {
    redirect(baseUrl('dashboard_halaman_siswa.php'));
}
redirect(baseUrl('auth/login_halaman_siswa.php'));
