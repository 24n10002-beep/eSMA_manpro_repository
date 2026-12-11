<?php
// includes/header_halaman_pengajar.php
require_once __DIR__ . '/auth_halaman_pengajar.php';
require_once __DIR__ . '/functions_halaman_pengajar.php';

// TAMBAHKAN BARIS INI UNTUK MENGHILANGKAN ERROR MERAH
$currentPage = basename($_SERVER['PHP_SELF']); 
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title><?= $pageTitle ?? 'pengajar eSMA' ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="<?= baseUrlpengajar('assets/css/style_halaman_pengajar.css') ?>" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-success">
    <div class="container-fluid">
        <a class="navbar-brand" href="<?= baseUrlpengajar('dashboard_halaman_pengajar.php') ?>"><i class="bi bi-person-badge"></i> pengajar eSMA</a>
        <div class="collapse navbar-collapse">
            <ul class="navbar-nav me-auto">
                <li class="nav-item"><a class="nav-link" href="<?= baseUrlpengajar('dashboard_halaman_pengajar.php') ?>">Dashboard</a></li>
                <li class="nav-item">
    <a class="nav-link <?= $currentPage=='kalender_halaman_pengajar.php'?'active':'' ?>" href="<?= baseUrlPengajar('kalender_halaman_pengajar.php') ?>">
        <i class="bi bi-calendar3"></i> Kalender
    </a>
</li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" data-bs-toggle="dropdown">Manajemen Kelas</a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="<?= baseUrlpengajar('materi/materi_halaman_pengajar.php') ?>">Materi Pembelajaran</a></li>
                        <li><a class="dropdown-item" href="<?= baseUrlpengajar('tugas/penilaian_halaman_pengajar.php') ?>">Buat UTS/UAS</a></li>
                        <li><a class="dropdown-item" href="<?= baseUrlpengajar('tugas/pengumpulan_halaman_pengajar.php') ?>">Periksa Tugas Siswa</a></li>
                    </ul>
                </li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" data-bs-toggle="dropdown">Presensi & Cuti</a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="<?= baseUrlpengajar('presensi/presensi_siswa_halaman_pengajar.php') ?>">Presensi Siswa</a></li>
                        <li><a class="dropdown-item" href="<?= baseUrlpengajar('cuti/cuti_siswa_halaman_pengajar.php') ?>">Persetujuan Izin Siswa</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="<?= baseUrlpengajar('presensi/presensi_pengajar_halaman_pengajar.php') ?>">Presensi Saya</a></li>
                        <li><a class="dropdown-item" href="<?= baseUrlpengajar('cuti/cuti_pengajar_halaman_pengajar.php') ?>">Ajukan Cuti Saya</a></li>
                    </ul>
                </li>
            </ul>
            <ul class="navbar-nav">
                <li class="nav-item"><span class="navbar-text text-white me-3"><?= sanitize($_SESSION['pengajar_nama'] ?? '') ?></span></li>
                <li class="nav-item"><a class="nav-link" href="<?= baseUrlpengajar('auth/logout_halaman_pengajar.php') ?>">Logout</a></li>
            </ul>
        </div>
    </div>
</nav>
<main class="container-fluid py-4">
<?php if ($m = flash('success')): ?><div class="alert alert-success"><?= sanitize($m) ?></div><?php endif; ?>
<?php if ($m = flash('error')): ?><div class="alert alert-danger"><?= sanitize($m) ?></div><?php endif; ?>
