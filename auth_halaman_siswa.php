<?php
// includes/auth_halaman_siswa.php
require_once __DIR__ . '/../config/database_halaman_siswa.php';
require_once __DIR__ . '/functions_halaman_siswa.php';

function isSiswaLoggedIn() {
    return isset($_SESSION['siswa_id']) && isset($_SESSION['siswa_role']) && $_SESSION['siswa_role'] === 'siswa';
}

function requireSiswa() {
    if (!isSiswaLoggedIn()) {
        redirect(baseUrl('auth/login_halaman_siswa.php'));
    }
}

/**
 * Mengambil informasi lengkap siswa yang sedang login (biodata, kelas aktif, jurusan)
 */
function getLoggedInSiswaData($pdo) {
    if (!isSiswaLoggedIn()) return null;

    $siswaId = (int)$_SESSION['siswa_id'];
    $sql = "
        SELECT s.*, u.nama, u.no_hp, u.status as status_user,
               k.id AS kelas_id, k.nama_kelas, k.tingkat,
               j.id AS jurusan_id, j.nama_jurusan, j.kode_jurusan,
               ta.id AS tahun_ajaran_id, ta.nama AS tahun_ajaran_nama
        FROM siswa s
        JOIN users u ON u.id = s.user_id
        LEFT JOIN siswa_kelas sk ON sk.siswa_id = s.id AND sk.status = 'aktif'
        LEFT JOIN kelas k ON k.id = sk.kelas_id
        LEFT JOIN jurusan j ON j.id = k.jurusan_id
        LEFT JOIN tahun_ajaran ta ON ta.id = sk.tahun_ajaran_id
        WHERE s.id = ?
        ORDER BY sk.id DESC
        LIMIT 1
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$siswaId]);
    return $stmt->fetch();
}
