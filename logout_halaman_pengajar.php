<?php
// auth/logout_halaman_pengajar.php
require_once __DIR__ . '/../config/database_halaman_pengajar.php';
require_once __DIR__ . '/../includes/functions_halaman_pengajar.php';

// Hapus semua session pengajar
$_SESSION = [];
session_destroy();

// Redirect ke halaman login pengajar
header('Location: ' . baseUrlpengajar('auth/login_halaman_pengajar.php'));
exit;