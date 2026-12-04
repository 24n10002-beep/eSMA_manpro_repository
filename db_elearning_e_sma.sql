-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 04, 2026 at 10:23 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_elearning_e_sma`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin`
--

CREATE TABLE `admin` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `jabatan` varchar(100) DEFAULT 'Administrator'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `admin`
--

INSERT INTO `admin` (`id`, `user_id`, `jabatan`) VALUES
(2, 3, 'Kepala Sekolah');

-- --------------------------------------------------------

--
-- Table structure for table `izin_pengajar`
--

CREATE TABLE `izin_pengajar` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `pengajar_id` bigint(20) UNSIGNED NOT NULL,
  `kelas_mapel_id` bigint(20) UNSIGNED DEFAULT NULL,
  `tanggal_mulai` date NOT NULL,
  `tanggal_selesai` date NOT NULL,
  `jenis` enum('izin','sakit','cuti') NOT NULL,
  `alasan` text NOT NULL,
  `file_bukti` varchar(255) DEFAULT NULL,
  `status` enum('menunggu','disetujui','ditolak') DEFAULT 'menunggu',
  `disetujui_oleh` bigint(20) UNSIGNED DEFAULT NULL,
  `tanggal_pengajuan` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `izin_pengajar`
--

INSERT INTO `izin_pengajar` (`id`, `pengajar_id`, `kelas_mapel_id`, `tanggal_mulai`, `tanggal_selesai`, `jenis`, `alasan`, `file_bukti`, `status`, `disetujui_oleh`, `tanggal_pengajuan`) VALUES
(1, 1, NULL, '2026-11-30', '2026-11-30', 'cuti', 'Pemeriksaan Kesehatan Puskesmas', NULL, 'disetujui', 2, '2026-11-29 06:04:24');

-- --------------------------------------------------------

--
-- Table structure for table `izin_siswa`
--

CREATE TABLE `izin_siswa` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `siswa_id` bigint(20) UNSIGNED NOT NULL,
  `kelas_mapel_id` bigint(20) UNSIGNED DEFAULT NULL,
  `tanggal_mulai` date NOT NULL,
  `tanggal_selesai` date NOT NULL,
  `jenis` enum('izin','sakit','cuti') NOT NULL,
  `alasan` text NOT NULL,
  `file_bukti` varchar(255) DEFAULT NULL,
  `status` enum('menunggu','disetujui','ditolak') DEFAULT 'menunggu',
  `disetujui_oleh` bigint(20) UNSIGNED DEFAULT NULL,
  `tanggal_pengajuan` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `izin_siswa`
--

INSERT INTO `izin_siswa` (`id`, `siswa_id`, `kelas_mapel_id`, `tanggal_mulai`, `tanggal_selesai`, `jenis`, `alasan`, `file_bukti`, `status`, `disetujui_oleh`, `tanggal_pengajuan`) VALUES
(1, 1, NULL, '2026-12-07', '2026-12-08', 'izin', 'Ada acara keluarga melayat di luar kota', NULL, 'disetujui', 1, '2026-12-04 06:03:43'),
(2, 1, 2, '2026-12-11', '2026-12-11', 'izin', 'Test izin', NULL, 'ditolak', 1, '2026-12-04 06:04:56');

-- --------------------------------------------------------

--
-- Table structure for table `jurusan`
--

CREATE TABLE `jurusan` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `kode_jurusan` varchar(20) NOT NULL,
  `nama_jurusan` varchar(100) NOT NULL,
  `keterangan` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `jurusan`
--

INSERT INTO `jurusan` (`id`, `kode_jurusan`, `nama_jurusan`, `keterangan`) VALUES
(1, '01', 'MIPA/IPA', 'Ilmu Alam (Matematika, Fisika, Kimia, Biologi)'),
(2, '02', 'IPS', 'Ilmu Sosial (Sejarah, Sosiologi, Geografi dan Bahasa)');

-- --------------------------------------------------------

--
-- Table structure for table `kelas`
--

CREATE TABLE `kelas` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `jurusan_id` bigint(20) UNSIGNED NOT NULL,
  `nama_kelas` varchar(30) NOT NULL,
  `tingkat` enum('X','XI','XII') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `kelas`
--

INSERT INTO `kelas` (`id`, `jurusan_id`, `nama_kelas`, `tingkat`) VALUES
(2, 1, 'X-MIPA-1', 'X'),
(3, 1, 'X-MIPA-2', 'X'),
(4, 1, 'X-MIPA-3', 'X'),
(9, 1, 'XI-MIPA-1', 'XI'),
(10, 1, 'XI-MIPA-2', 'XI'),
(11, 1, 'XI-MIPA-3', 'XI'),
(15, 1, 'XII-MIPA-1', 'XII'),
(16, 1, 'XII-MIPA-2', 'XII'),
(17, 1, 'XII-MIPA-3', 'XII'),
(5, 2, 'X-IPS-1', 'X'),
(6, 2, 'X-IPS-2', 'X'),
(8, 2, 'X-IPS-3', 'X'),
(12, 2, 'XI-IPS-1', 'XI'),
(13, 2, 'XI-IPS-2', 'XI'),
(14, 2, 'XI-IPS-3', 'XI'),
(18, 2, 'XII-IPS-1', 'XII'),
(19, 2, 'XII-IPS-2', 'XII'),
(20, 2, 'XII-IPS-3', 'XII');

-- --------------------------------------------------------

--
-- Table structure for table `kelas_mapel`
--

CREATE TABLE `kelas_mapel` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `kelas_id` bigint(20) UNSIGNED NOT NULL,
  `mapel_id` bigint(20) UNSIGNED NOT NULL,
  `pengajar_id` bigint(20) UNSIGNED NOT NULL,
  `tahun_ajaran_id` bigint(20) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `kelas_mapel`
--

INSERT INTO `kelas_mapel` (`id`, `kelas_id`, `mapel_id`, `pengajar_id`, `tahun_ajaran_id`) VALUES
(1, 2, 1, 1, 1),
(2, 2, 3, 1, 1),
(3, 2, 5, 1, 1),
(4, 2, 6, 1, 1);

-- --------------------------------------------------------

--
-- Table structure for table `mata_pelajaran`
--

CREATE TABLE `mata_pelajaran` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `jurusan_id` bigint(20) UNSIGNED NOT NULL,
  `kode_mapel` varchar(20) NOT NULL,
  `nama_mapel` varchar(100) NOT NULL,
  `deskripsi` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `mata_pelajaran`
--

INSERT INTO `mata_pelajaran` (`id`, `jurusan_id`, `kode_mapel`, `nama_mapel`, `deskripsi`) VALUES
(1, 1, 'FSK', 'Fisika', 'Mata Pelajaran Fisika - Mempelajari hukum alam'),
(2, 2, 'SOL', 'Sosiologi', 'Mata Pelajaran Ilmu Sosiologi - Mempelajari bagaimana manusia berinteraksi dan mengambil keputusan secara sosial dengan satu sama lain, serta gejala yang muncul'),
(3, 1, 'MTK', 'Matematika', 'Mata Pelajaran Ilmu Matematika - Ilmu Penghitungan dan pengukuran'),
(4, 2, 'MTS', 'Matematika untuk IPS', 'Mata Pelajaran Ilmu Matematika - Ilmu Penghitungan dan pengukuran Ilmu Sosial yang meliputi statistik, akuntansi dan sejenisnya'),
(5, 1, 'BLG', 'Biologi', 'Ilmu Biologi'),
(6, 1, 'PJS', 'Pendidikan Jasmani, Olahraga dan Kesehatan', 'Pendidikan Jasmani, Olahraga dan Kesehatan');

-- --------------------------------------------------------

--
-- Table structure for table `materi`
--

CREATE TABLE `materi` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `kelas_mapel_id` bigint(20) UNSIGNED NOT NULL,
  `judul` varchar(200) NOT NULL,
  `deskripsi` text DEFAULT NULL,
  `file_materi` varchar(255) DEFAULT NULL,
  `link_video` varchar(255) DEFAULT NULL,
  `tanggal_upload` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `materi`
--

INSERT INTO `materi` (`id`, `kelas_mapel_id`, `judul`, `deskripsi`, `file_materi`, `link_video`, `tanggal_upload`) VALUES
(1, 1, 'Relativitas Albert Einstein', 'E=MC2', '', 'https://youtu.be/WlHhYzqrM1E?si=Z1TTuFDhiG4JOWEx', '2026-11-26 14:14:21');

-- --------------------------------------------------------

--
-- Table structure for table `nilai`
--

CREATE TABLE `nilai` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `siswa_id` bigint(20) UNSIGNED NOT NULL,
  `kelas_mapel_id` bigint(20) UNSIGNED NOT NULL,
  `nilai_tugas` decimal(5,2) DEFAULT 0.00,
  `nilai_uts` decimal(5,2) DEFAULT 0.00,
  `nilai_uas` decimal(5,2) DEFAULT 0.00,
  `nilai_akhir` decimal(5,2) DEFAULT 0.00,
  `semester` enum('ganjil','genap') NOT NULL,
  `tahun_ajaran_id` bigint(20) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pengajar`
--

CREATE TABLE `pengajar` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `nip` varchar(30) DEFAULT NULL,
  `jabatan` varchar(100) DEFAULT NULL,
  `jenis_kelamin` enum('L','P') DEFAULT NULL,
  `alamat` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pengajar`
--

INSERT INTO `pengajar` (`id`, `user_id`, `nip`, `jabatan`, `jenis_kelamin`, `alamat`) VALUES
(1, 5, '0021234564', 'Pengajar', 'L', 'AYAM X/NO. 17');

-- --------------------------------------------------------

--
-- Table structure for table `pengumpulan`
--

CREATE TABLE `pengumpulan` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `penilaian_id` bigint(20) UNSIGNED NOT NULL,
  `siswa_id` bigint(20) UNSIGNED NOT NULL,
  `file_jawaban` varchar(255) DEFAULT NULL,
  `jawaban` text DEFAULT NULL,
  `tanggal_kumpul` datetime DEFAULT current_timestamp(),
  `status` enum('terkirim','terlambat','dinilai','revisi') DEFAULT 'terkirim',
  `nilai` decimal(5,2) DEFAULT NULL,
  `catatan_guru` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pengumpulan`
--

INSERT INTO `pengumpulan` (`id`, `penilaian_id`, `siswa_id`, `file_jawaban`, `jawaban`, `tanggal_kumpul`, `status`, `nilai`, `catatan_guru`) VALUES
(1, 2, 1, NULL, '1. 2026 - 53 = 1973\r\n2. 2026-2013 = 13', '2026-12-04 13:17:48', 'dinilai', 96.00, '');

-- --------------------------------------------------------

--
-- Table structure for table `penilaian`
--

CREATE TABLE `penilaian` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `kelas_mapel_id` bigint(20) UNSIGNED NOT NULL,
  `pengajar_id` bigint(20) UNSIGNED NOT NULL,
  `jenis` enum('tugas','UTS','UAS') NOT NULL,
  `judul` varchar(200) NOT NULL,
  `deskripsi` text DEFAULT NULL,
  `file_soal` varchar(255) DEFAULT NULL,
  `tanggal_mulai` datetime DEFAULT NULL,
  `deadline` datetime DEFAULT NULL,
  `bobot` decimal(5,2) DEFAULT 0.00,
  `status` enum('draft','aktif','ditutup') DEFAULT 'draft'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `penilaian`
--

INSERT INTO `penilaian` (`id`, `kelas_mapel_id`, `pengajar_id`, `jenis`, `judul`, `deskripsi`, `file_soal`, `tanggal_mulai`, `deadline`, `bobot`, `status`) VALUES
(1, 2, 1, 'tugas', 'Tugas Matematika', 'Tahun 2026, Umur A adalah 53. B lahir sejak tahun 2013. \r\n1. Tahun berapakah A lahir?\r\n2. Umur berapakah B di tahun 2026?', '', '2026-11-27 08:00:00', '2026-11-27 20:00:00', 0.00, 'aktif'),
(2, 2, 1, 'tugas', 'Tugas Matematika 2', 'Tahun 2026, Umur A adalah 53. B lahir sejak tahun 2013.\r\n1. Tahun berapakah A lahir?\r\n2. Umur berapakah B di tahun 2026?', '', '2026-12-04 00:10:00', '2026-12-04 23:10:00', 0.00, 'aktif'),
(3, 3, 1, 'UAS', 'UAS Biologi', '', NULL, '2026-12-14 20:00:00', '2026-12-14 12:00:00', 0.00, 'aktif'),
(5, 4, 1, 'UAS', 'UAS Penjas', 'UAS Penjas', NULL, '2026-12-15 08:00:00', '2026-12-15 12:00:00', 0.00, 'aktif'),
(6, 2, 1, 'UAS', 'UAS Matematika', 'UAS Matematika', NULL, '2026-12-18 13:00:00', '2026-12-18 15:00:00', 0.00, 'aktif');

-- --------------------------------------------------------

--
-- Table structure for table `permissions`
--

CREATE TABLE `permissions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `nama_modul` varchar(100) NOT NULL,
  `can_create` tinyint(1) DEFAULT 0,
  `can_read` tinyint(1) DEFAULT 0,
  `can_update` tinyint(1) DEFAULT 0,
  `can_delete` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `permissions`
--

INSERT INTO `permissions` (`id`, `nama_modul`, `can_create`, `can_read`, `can_update`, `can_delete`) VALUES
(1, 'admin', 0, 0, 0, 0),
(2, 'pengajar', 0, 0, 0, 0),
(3, 'siswa', 0, 0, 0, 0),
(4, 'jurusan', 0, 0, 0, 0),
(5, 'kelas', 0, 0, 0, 0),
(6, 'mata_pelajaran', 0, 0, 0, 0),
(7, 'tahun_ajaran', 0, 0, 0, 0),
(8, 'siswa_kelas', 0, 0, 0, 0),
(9, 'kelas_mapel', 0, 0, 0, 0),
(10, 'materi', 0, 0, 0, 0),
(11, 'penilaian', 0, 0, 0, 0),
(12, 'pengumpulan', 0, 0, 0, 0),
(13, 'nilai', 0, 0, 0, 0),
(14, 'presensi_siswa', 0, 0, 0, 0),
(15, 'izin_siswa', 0, 0, 0, 0),
(16, 'presensi_pengajar', 0, 0, 0, 0),
(17, 'izin_pengajar', 0, 0, 0, 0),
(18, 'laporan', 0, 0, 0, 0);

-- --------------------------------------------------------

--
-- Table structure for table `presensi_pengajar`
--

CREATE TABLE `presensi_pengajar` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `pengajar_id` bigint(20) UNSIGNED NOT NULL,
  `kelas_mapel_id` bigint(20) UNSIGNED DEFAULT NULL,
  `tanggal` date NOT NULL,
  `jam_masuk` time DEFAULT NULL,
  `jam_keluar` time DEFAULT NULL,
  `status` enum('hadir','izin','sakit','alpa') NOT NULL,
  `keterangan` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `presensi_pengajar`
--

INSERT INTO `presensi_pengajar` (`id`, `pengajar_id`, `kelas_mapel_id`, `tanggal`, `jam_masuk`, `jam_keluar`, `status`, `keterangan`) VALUES
(1, 1, 1, '2026-11-26', '10:28:48', '17:41:00', 'hadir', 'Absen Mandiri'),
(2, 1, 2, '2026-11-27', '07:03:39', '17:00:00', 'hadir', 'Absen Mandiri'),
(3, 1, 2, '2026-12-04', '07:18:12', NULL, 'hadir', 'Absen Mandiri');

-- --------------------------------------------------------

--
-- Table structure for table `presensi_siswa`
--

CREATE TABLE `presensi_siswa` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `kelas_mapel_id` bigint(20) UNSIGNED NOT NULL,
  `siswa_id` bigint(20) UNSIGNED NOT NULL,
  `tanggal` date NOT NULL,
  `pertemuan` int(11) DEFAULT NULL,
  `jam_mulai` time DEFAULT NULL,
  `jam_selesai` time DEFAULT NULL,
  `status` enum('hadir','izin','sakit','alpa') NOT NULL,
  `keterangan` text DEFAULT NULL,
  `dicatat_oleh` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `presensi_siswa`
--

INSERT INTO `presensi_siswa` (`id`, `kelas_mapel_id`, `siswa_id`, `tanggal`, `pertemuan`, `jam_mulai`, `jam_selesai`, `status`, `keterangan`, `dicatat_oleh`, `created_at`) VALUES
(1, 1, 1, '2026-11-26', 1, '08:25:07', NULL, 'hadir', 'Presensi Mandiri Siswa', 1, '2026-11-26 07:25:07'),
(2, 2, 1, '2026-11-27', 1, '07:04:03', NULL, 'hadir', 'Presensi Mandiri Siswa', 1, '2026-11-27 06:04:03'),
(3, 2, 1, '2026-12-04', 2, '07:18:56', NULL, 'hadir', 'Presensi Mandiri Siswa', NULL, '2026-12-04 06:18:56');

-- --------------------------------------------------------

--
-- Table structure for table `role_permissions`
--

CREATE TABLE `role_permissions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `role` enum('admin','pengajar','siswa') NOT NULL,
  `permission_id` bigint(20) UNSIGNED NOT NULL,
  `can_create` tinyint(1) DEFAULT 0,
  `can_read` tinyint(1) DEFAULT 0,
  `can_update` tinyint(1) DEFAULT 0,
  `can_delete` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `role_permissions`
--

INSERT INTO `role_permissions` (`id`, `role`, `permission_id`, `can_create`, `can_read`, `can_update`, `can_delete`) VALUES
(1, 'admin', 1, 1, 1, 1, 1),
(2, 'admin', 15, 1, 1, 1, 1),
(3, 'admin', 17, 1, 1, 1, 1),
(4, 'admin', 4, 1, 1, 1, 1),
(5, 'admin', 5, 1, 1, 1, 1),
(6, 'admin', 9, 1, 1, 1, 1),
(7, 'admin', 18, 1, 1, 1, 1),
(8, 'admin', 6, 1, 1, 1, 1),
(9, 'admin', 10, 1, 1, 1, 1),
(10, 'admin', 13, 1, 1, 1, 1),
(11, 'admin', 12, 1, 1, 1, 1),
(12, 'admin', 11, 1, 1, 1, 1),
(13, 'admin', 14, 1, 1, 1, 1),
(14, 'admin', 16, 1, 1, 1, 1),
(15, 'admin', 3, 1, 1, 1, 1),
(16, 'admin', 8, 1, 1, 1, 1),
(17, 'admin', 7, 1, 1, 1, 1),
(18, 'admin', 2, 1, 1, 1, 1),
(33, 'pengajar', 15, 1, 1, 1, 0),
(34, 'pengajar', 10, 1, 1, 1, 0),
(35, 'pengajar', 13, 1, 1, 1, 0),
(36, 'pengajar', 12, 1, 1, 1, 0),
(37, 'pengajar', 11, 1, 1, 1, 0),
(38, 'pengajar', 14, 1, 1, 1, 0),
(40, 'siswa', 10, 0, 1, 0, 0),
(41, 'siswa', 13, 0, 1, 0, 0),
(42, 'siswa', 11, 0, 1, 0, 0),
(43, 'siswa', 14, 0, 1, 0, 0);

-- --------------------------------------------------------

--
-- Table structure for table `siswa`
--

CREATE TABLE `siswa` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `nis` varchar(30) NOT NULL,
  `nisn` varchar(30) DEFAULT NULL,
  `jenis_kelamin` enum('L','P') DEFAULT NULL,
  `tempat_lahir` varchar(100) DEFAULT NULL,
  `tanggal_lahir` date DEFAULT NULL,
  `alamat` text DEFAULT NULL,
  `nama_ortu` varchar(150) DEFAULT NULL,
  `no_hp_ortu` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `siswa`
--

INSERT INTO `siswa` (`id`, `user_id`, `nis`, `nisn`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `alamat`, `nama_ortu`, `no_hp_ortu`) VALUES
(1, 4, '26010001', '0010121234', 'L', 'Semarang', '2010-01-05', 'NAUVAL IV/NO.67', 'Daniel Liem', '0989898989898');

-- --------------------------------------------------------

--
-- Table structure for table `siswa_kelas`
--

CREATE TABLE `siswa_kelas` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `siswa_id` bigint(20) UNSIGNED NOT NULL,
  `kelas_id` bigint(20) UNSIGNED NOT NULL,
  `tahun_ajaran_id` bigint(20) UNSIGNED NOT NULL,
  `tanggal_masuk` date DEFAULT NULL,
  `status` enum('aktif','pindah','lulus') DEFAULT 'aktif'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `siswa_kelas`
--

INSERT INTO `siswa_kelas` (`id`, `siswa_id`, `kelas_id`, `tahun_ajaran_id`, `tanggal_masuk`, `status`) VALUES
(2, 1, 2, 1, '2026-07-20', 'aktif');

-- --------------------------------------------------------

--
-- Table structure for table `tahun_ajaran`
--

CREATE TABLE `tahun_ajaran` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `nama` varchar(20) NOT NULL,
  `tanggal_mulai` date DEFAULT NULL,
  `tanggal_selesai` date DEFAULT NULL,
  `status` enum('aktif','selesai') DEFAULT 'aktif'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `tahun_ajaran`
--

INSERT INTO `tahun_ajaran` (`id`, `nama`, `tanggal_mulai`, `tanggal_selesai`, `status`) VALUES
(1, '2026-2027', '2026-07-20', '2027-06-25', 'aktif');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `nama` varchar(150) NOT NULL,
  `no_hp` varchar(20) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','pengajar','siswa') NOT NULL,
  `status` enum('aktif','nonaktif') DEFAULT 'aktif',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `nama`, `no_hp`, `password`, `role`, `status`, `created_at`, `updated_at`) VALUES
(3, 'Kepala Sekolah SMA', '01234567891', '$2y$10$BGlWQUf0mXq/1NtIhPrBzOsqjBfDFOGYILSo2fbDMxj0CiTJdyM56', 'admin', 'aktif', '2026-11-17 11:26:10', '2026-11-17 11:26:10'),
(4, 'Nauval Liem', '0898989898989', '$2y$10$H.G70pbBTCnXSHV1x35nSukQEVxnFWc/JuOjO/8F8ytozNuzQ.qzi', 'siswa', 'aktif', '2026-11-17 11:41:24', '2026-11-17 11:42:28'),
(5, 'Daniel Rahmantoro', '054321987654', '$2y$10$izWFl78mXvGcaeCG4r/si.QXNwCAEKz0uJEc2o8McqZtULYWtCz4a', 'pengajar', 'aktif', '2026-11-17 11:52:42', '2026-11-27 09:44:58');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin`
--
ALTER TABLE `admin`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`);

--
-- Indexes for table `izin_pengajar`
--
ALTER TABLE `izin_pengajar`
  ADD PRIMARY KEY (`id`),
  ADD KEY `kelas_mapel_id` (`kelas_mapel_id`),
  ADD KEY `disetujui_oleh` (`disetujui_oleh`),
  ADD KEY `pengajar_id` (`pengajar_id`);

--
-- Indexes for table `izin_siswa`
--
ALTER TABLE `izin_siswa`
  ADD PRIMARY KEY (`id`),
  ADD KEY `siswa_id` (`siswa_id`),
  ADD KEY `kelas_mapel_id` (`kelas_mapel_id`),
  ADD KEY `disetujui_oleh` (`disetujui_oleh`);

--
-- Indexes for table `jurusan`
--
ALTER TABLE `jurusan`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `kode_jurusan` (`kode_jurusan`);

--
-- Indexes for table `kelas`
--
ALTER TABLE `kelas`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_kelas` (`jurusan_id`,`tingkat`,`nama_kelas`),
  ADD KEY `jurusan_id` (`jurusan_id`);

--
-- Indexes for table `kelas_mapel`
--
ALTER TABLE `kelas_mapel`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `kelas_id` (`kelas_id`,`mapel_id`,`tahun_ajaran_id`),
  ADD KEY `mapel_id` (`mapel_id`),
  ADD KEY `tahun_ajaran_id` (`tahun_ajaran_id`),
  ADD KEY `pengajar_id` (`pengajar_id`);

--
-- Indexes for table `mata_pelajaran`
--
ALTER TABLE `mata_pelajaran`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_kode_jurusan` (`kode_mapel`,`jurusan_id`),
  ADD KEY `jurusan_id` (`jurusan_id`);

--
-- Indexes for table `materi`
--
ALTER TABLE `materi`
  ADD PRIMARY KEY (`id`),
  ADD KEY `kelas_mapel_id` (`kelas_mapel_id`);

--
-- Indexes for table `nilai`
--
ALTER TABLE `nilai`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `siswa_id` (`siswa_id`,`kelas_mapel_id`,`semester`,`tahun_ajaran_id`),
  ADD KEY `kelas_mapel_id` (`kelas_mapel_id`),
  ADD KEY `tahun_ajaran_id` (`tahun_ajaran_id`);

--
-- Indexes for table `pengajar`
--
ALTER TABLE `pengajar`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`),
  ADD UNIQUE KEY `nip` (`nip`);

--
-- Indexes for table `pengumpulan`
--
ALTER TABLE `pengumpulan`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `penilaian_id` (`penilaian_id`,`siswa_id`),
  ADD KEY `siswa_id` (`siswa_id`);

--
-- Indexes for table `penilaian`
--
ALTER TABLE `penilaian`
  ADD PRIMARY KEY (`id`),
  ADD KEY `kelas_mapel_id` (`kelas_mapel_id`),
  ADD KEY `pengajar_id` (`pengajar_id`);

--
-- Indexes for table `permissions`
--
ALTER TABLE `permissions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nama_modul` (`nama_modul`);

--
-- Indexes for table `presensi_pengajar`
--
ALTER TABLE `presensi_pengajar`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `pengajar_id` (`pengajar_id`,`kelas_mapel_id`,`tanggal`),
  ADD KEY `kelas_mapel_id` (`kelas_mapel_id`);

--
-- Indexes for table `presensi_siswa`
--
ALTER TABLE `presensi_siswa`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `kelas_mapel_id` (`kelas_mapel_id`,`siswa_id`,`tanggal`,`pertemuan`),
  ADD KEY `siswa_id` (`siswa_id`),
  ADD KEY `dicatat_oleh` (`dicatat_oleh`);

--
-- Indexes for table `role_permissions`
--
ALTER TABLE `role_permissions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `role` (`role`,`permission_id`),
  ADD KEY `permission_id` (`permission_id`);

--
-- Indexes for table `siswa`
--
ALTER TABLE `siswa`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`),
  ADD UNIQUE KEY `nis` (`nis`),
  ADD UNIQUE KEY `nisn` (`nisn`);

--
-- Indexes for table `siswa_kelas`
--
ALTER TABLE `siswa_kelas`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `siswa_id` (`siswa_id`,`tahun_ajaran_id`),
  ADD KEY `kelas_id` (`kelas_id`),
  ADD KEY `tahun_ajaran_id` (`tahun_ajaran_id`);

--
-- Indexes for table `tahun_ajaran`
--
ALTER TABLE `tahun_ajaran`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `no_hp` (`no_hp`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admin`
--
ALTER TABLE `admin`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `izin_pengajar`
--
ALTER TABLE `izin_pengajar`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `izin_siswa`
--
ALTER TABLE `izin_siswa`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `jurusan`
--
ALTER TABLE `jurusan`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `kelas`
--
ALTER TABLE `kelas`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `kelas_mapel`
--
ALTER TABLE `kelas_mapel`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `mata_pelajaran`
--
ALTER TABLE `mata_pelajaran`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `materi`
--
ALTER TABLE `materi`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `nilai`
--
ALTER TABLE `nilai`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pengajar`
--
ALTER TABLE `pengajar`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `pengumpulan`
--
ALTER TABLE `pengumpulan`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `penilaian`
--
ALTER TABLE `penilaian`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `permissions`
--
ALTER TABLE `permissions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `presensi_pengajar`
--
ALTER TABLE `presensi_pengajar`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `presensi_siswa`
--
ALTER TABLE `presensi_siswa`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `role_permissions`
--
ALTER TABLE `role_permissions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=47;

--
-- AUTO_INCREMENT for table `siswa`
--
ALTER TABLE `siswa`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `siswa_kelas`
--
ALTER TABLE `siswa_kelas`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `tahun_ajaran`
--
ALTER TABLE `tahun_ajaran`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `admin`
--
ALTER TABLE `admin`
  ADD CONSTRAINT `admin_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `izin_pengajar`
--
ALTER TABLE `izin_pengajar`
  ADD CONSTRAINT `izin_pengajar_ibfk_1` FOREIGN KEY (`pengajar_id`) REFERENCES `pengajar` (`id`),
  ADD CONSTRAINT `izin_pengajar_ibfk_2` FOREIGN KEY (`kelas_mapel_id`) REFERENCES `kelas_mapel` (`id`),
  ADD CONSTRAINT `izin_pengajar_ibfk_3` FOREIGN KEY (`disetujui_oleh`) REFERENCES `admin` (`id`);

--
-- Constraints for table `izin_siswa`
--
ALTER TABLE `izin_siswa`
  ADD CONSTRAINT `izin_siswa_ibfk_1` FOREIGN KEY (`siswa_id`) REFERENCES `siswa` (`id`),
  ADD CONSTRAINT `izin_siswa_ibfk_2` FOREIGN KEY (`kelas_mapel_id`) REFERENCES `kelas_mapel` (`id`),
  ADD CONSTRAINT `izin_siswa_ibfk_3` FOREIGN KEY (`disetujui_oleh`) REFERENCES `pengajar` (`id`);

--
-- Constraints for table `kelas`
--
ALTER TABLE `kelas`
  ADD CONSTRAINT `kelas_ibfk_1` FOREIGN KEY (`jurusan_id`) REFERENCES `jurusan` (`id`);

--
-- Constraints for table `kelas_mapel`
--
ALTER TABLE `kelas_mapel`
  ADD CONSTRAINT `kelas_mapel_ibfk_1` FOREIGN KEY (`kelas_id`) REFERENCES `kelas` (`id`),
  ADD CONSTRAINT `kelas_mapel_ibfk_2` FOREIGN KEY (`mapel_id`) REFERENCES `mata_pelajaran` (`id`),
  ADD CONSTRAINT `kelas_mapel_ibfk_3` FOREIGN KEY (`pengajar_id`) REFERENCES `pengajar` (`id`),
  ADD CONSTRAINT `kelas_mapel_ibfk_4` FOREIGN KEY (`tahun_ajaran_id`) REFERENCES `tahun_ajaran` (`id`);

--
-- Constraints for table `mata_pelajaran`
--
ALTER TABLE `mata_pelajaran`
  ADD CONSTRAINT `mata_pelajaran_ibfk_1` FOREIGN KEY (`jurusan_id`) REFERENCES `jurusan` (`id`) ON UPDATE CASCADE;

--
-- Constraints for table `materi`
--
ALTER TABLE `materi`
  ADD CONSTRAINT `materi_ibfk_1` FOREIGN KEY (`kelas_mapel_id`) REFERENCES `kelas_mapel` (`id`);

--
-- Constraints for table `nilai`
--
ALTER TABLE `nilai`
  ADD CONSTRAINT `nilai_ibfk_1` FOREIGN KEY (`siswa_id`) REFERENCES `siswa` (`id`),
  ADD CONSTRAINT `nilai_ibfk_2` FOREIGN KEY (`kelas_mapel_id`) REFERENCES `kelas_mapel` (`id`),
  ADD CONSTRAINT `nilai_ibfk_3` FOREIGN KEY (`tahun_ajaran_id`) REFERENCES `tahun_ajaran` (`id`);

--
-- Constraints for table `pengajar`
--
ALTER TABLE `pengajar`
  ADD CONSTRAINT `pengajar_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `pengumpulan`
--
ALTER TABLE `pengumpulan`
  ADD CONSTRAINT `pengumpulan_ibfk_1` FOREIGN KEY (`penilaian_id`) REFERENCES `penilaian` (`id`),
  ADD CONSTRAINT `pengumpulan_ibfk_2` FOREIGN KEY (`siswa_id`) REFERENCES `siswa` (`id`);

--
-- Constraints for table `penilaian`
--
ALTER TABLE `penilaian`
  ADD CONSTRAINT `penilaian_ibfk_1` FOREIGN KEY (`kelas_mapel_id`) REFERENCES `kelas_mapel` (`id`),
  ADD CONSTRAINT `penilaian_ibfk_2` FOREIGN KEY (`pengajar_id`) REFERENCES `pengajar` (`id`);

--
-- Constraints for table `presensi_pengajar`
--
ALTER TABLE `presensi_pengajar`
  ADD CONSTRAINT `presensi_pengajar_ibfk_1` FOREIGN KEY (`pengajar_id`) REFERENCES `pengajar` (`id`),
  ADD CONSTRAINT `presensi_pengajar_ibfk_2` FOREIGN KEY (`kelas_mapel_id`) REFERENCES `kelas_mapel` (`id`);

--
-- Constraints for table `presensi_siswa`
--
ALTER TABLE `presensi_siswa`
  ADD CONSTRAINT `presensi_siswa_ibfk_1` FOREIGN KEY (`kelas_mapel_id`) REFERENCES `kelas_mapel` (`id`),
  ADD CONSTRAINT `presensi_siswa_ibfk_2` FOREIGN KEY (`siswa_id`) REFERENCES `siswa` (`id`),
  ADD CONSTRAINT `presensi_siswa_ibfk_3` FOREIGN KEY (`dicatat_oleh`) REFERENCES `pengajar` (`id`);

--
-- Constraints for table `role_permissions`
--
ALTER TABLE `role_permissions`
  ADD CONSTRAINT `role_permissions_ibfk_1` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `siswa`
--
ALTER TABLE `siswa`
  ADD CONSTRAINT `siswa_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `siswa_kelas`
--
ALTER TABLE `siswa_kelas`
  ADD CONSTRAINT `siswa_kelas_ibfk_1` FOREIGN KEY (`siswa_id`) REFERENCES `siswa` (`id`),
  ADD CONSTRAINT `siswa_kelas_ibfk_2` FOREIGN KEY (`kelas_id`) REFERENCES `kelas` (`id`),
  ADD CONSTRAINT `siswa_kelas_ibfk_3` FOREIGN KEY (`tahun_ajaran_id`) REFERENCES `tahun_ajaran` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
