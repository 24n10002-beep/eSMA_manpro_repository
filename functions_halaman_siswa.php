<?php
// includes/functions_halaman_siswa.php

function baseUrl($path = '') {
    return '/Git_repository/siswa_eSMA/' . ltrim($path, '/');
}

function sanitize($data) {
    return htmlspecialchars(trim((string)$data), ENT_QUOTES, 'UTF-8');
}

function redirect($url) {
    header("Location: $url");
    exit;
}

function flash($key, $message = null) {
    if ($message !== null) {
        $_SESSION['flash'][$key] = $message;
        return;
    }
    if (isset($_SESSION['flash'][$key])) {
        $msg = $_SESSION['flash'][$key];
        unset($_SESSION['flash'][$key]);
        return $msg;
    }
    return null;
}

function formatTanggal($date) {
    if (!$date) return '-';
    return date('d/m/Y', strtotime($date));
}

function formatDatetime($dt) {
    if (!$dt) return '-';
    return date('d/m/Y H:i', strtotime($dt));
}

function formatJam($jam) {
    if (!$jam) return '-';
    return date('H:i', strtotime($jam));
}

function getPredikatNilai($nilai) {
    if ($nilai === null || $nilai === '') return '-';
    $val = (float)$nilai;
    if ($val >= 88) return 'A';
    if ($val >= 75) return 'B';
    if ($val >= 60) return 'C';
    return 'D';
}

function uploadFile($fileKey, $destinationSubfolder = 'tugas', $allowedExts = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'zip', 'rar', 'jpg', 'jpeg', 'png']) {
    if (!isset($_FILES[$fileKey]) || $_FILES[$fileKey]['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    $file = $_FILES[$fileKey];
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new Exception("Terjadi error saat upload file (Kode: " . $file['error'] . ").");
    }

    $maxBytes = 15 * 1024 * 1024; // 15MB
    if ($file['size'] > $maxBytes) {
        throw new Exception("Ukuran file maksimal adalah 15MB.");
    }

    $filename = basename($file['name']);
    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

    if (!in_array($ext, $allowedExts)) {
        throw new Exception("Tipe file ." . $ext . " tidak diizinkan. Tipe yang diperbolehkan: " . implode(', ', $allowedExts));
    }

    $baseDir = __DIR__ . '/../uploads/' . trim($destinationSubfolder, '/');
    if (!is_dir($baseDir)) {
        mkdir($baseDir, 0777, true);
    }

    $safeName = time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $targetPath = $baseDir . '/' . $safeName;

    if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
        throw new Exception("Gagal menyimpan file upload ke server.");
    }

    return 'uploads/' . trim($destinationSubfolder, '/') . '/' . $safeName;
}