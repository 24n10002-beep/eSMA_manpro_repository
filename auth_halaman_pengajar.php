<?php
require_once __DIR__ . '/../config/database_halaman_pengajar.php';
require_once __DIR__ . '/functions_halaman_pengajar.php';

function ispengajarLoggedIn() {
    return isset($_SESSION['pengajar_id']) && isset($_SESSION['pengajar_role']) && $_SESSION['pengajar_role'] === 'pengajar';
}
function requirepengajar() {
    if (!ispengajarLoggedIn()) {
        redirect(baseUrlpengajar('auth/login_halaman_pengajar.php'));
    }
}