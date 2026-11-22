<?php
// includes/header_halaman_siswa.php
require_once __DIR__ . '/auth_halaman_siswa.php';
require_once __DIR__ . '/functions_halaman_siswa.php';
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?? 'Portal Siswa - eSMA' ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="<?= baseUrl('assets/css/style.css') ?>" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm">
    <div class="container-fluid">
        <a class="navbar-brand" href="<?= baseUrl('dashboard_halaman_siswa.php') ?>">
            <i class="bi bi-mortarboard-fill me-1"></i> Siswa eSMA
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMain">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navMain">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item">
                    <a class="nav-link <?= $currentPage == 'dashboard_halaman_siswa.php' ? 'active' : '' ?>" href="<?= baseUrl('dashboard_halaman_siswa.php') ?>">
                        <i class="bi bi-speedometer2"></i> Dashboard
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $currentPage == 'mapel_halaman_siswa.php' ? 'active' : '' ?>" href="<?= baseUrl('mapel_halaman_siswa.php') ?>">
                        <i class="bi bi-journal-bookmark"></i> Mata Pelajaran
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $currentPage == 'materi_halaman_siswa.php' ? 'active' : '' ?>" href="<?= baseUrl('materi_halaman_siswa.php') ?>">
                        <i class="bi bi-book"></i> Materi
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= in_array($currentPage, ['tugas_halaman_siswa.php', 'tugas_detail_halaman_siswa.php']) ? 'active' : '' ?>" href="<?= baseUrl('tugas_halaman_siswa.php') ?>">
                        <i class="bi bi-clipboard-check"></i> Tugas & Ujian
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $currentPage == 'presensi_halaman_siswa.php' ? 'active' : '' ?>" href="<?= baseUrl('presensi_halaman_siswa.php') ?>">
                        <i class="bi bi-calendar-check"></i> Presensi
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $currentPage == 'izin_halaman_siswa.php' ? 'active' : '' ?>" href="<?= baseUrl('izin_halaman_siswa.php') ?>">
                        <i class="bi bi-envelope-paper"></i> Izin / Cuti
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $currentPage == 'nilai_halaman_siswa.php' ? 'active' : '' ?>" href="<?= baseUrl('nilai_halaman_siswa.php') ?>">
                        <i class="bi bi-award"></i> Nilai
                    </a>
                </li>
            </ul>
            <ul class="navbar-nav align-items-center">
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle text-white d-flex align-items-center" href="#" role="button" data-bs-toggle="dropdown">
                        <i class="bi bi-person-circle fs-5 me-1"></i>
                        <span><?= sanitize($_SESSION['siswa_nama'] ?? 'Siswa') ?></span>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                        <li>
                            <div class="dropdown-header small text-muted">
                                NIS: <?= sanitize($_SESSION['siswa_nis'] ?? '-') ?>
                            </div>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <a class="dropdown-item <?= $currentPage == 'profil_halaman_siswa.php' ? 'active' : '' ?>" href="<?= baseUrl('profil_halaman_siswa.php') ?>">
                                <i class="bi bi-person me-2"></i> Profil Saya
                            </a>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <a class="dropdown-item text-danger" href="<?= baseUrl('auth/logout_halaman_siswa.php') ?>">
                                <i class="bi bi-box-arrow-right me-2"></i> Logout
                            </a>
                        </li>
                    </ul>
                </li>
            </ul>
        </div>
    </div>
</nav>

<main class="container-fluid py-4">
<?php if ($m = flash('success')): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="bi bi-check-circle-fill me-2"></i><?= sanitize($m) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>
<?php if ($m = flash('error')): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="bi bi-exclamation-triangle-fill me-2"></i><?= sanitize($m) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>
<?php if ($m = flash('warning')): ?>
    <div class="alert alert-warning alert-dismissible fade show" role="alert">
        <i class="bi bi-exclamation-circle-fill me-2"></i><?= sanitize($m) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>
<?php if ($m = flash('info')): ?>
    <div class="alert alert-info alert-dismissible fade show" role="alert">
        <i class="bi bi-info-circle-fill me-2"></i><?= sanitize($m) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>
