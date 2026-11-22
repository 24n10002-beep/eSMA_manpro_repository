# Portal Siswa eSMA

Web aplikasi portal pembelajaran mandiri untuk siswa SMA eSMA. Tampilan dan layout diselaraskan dengan portal `kepsek_eSMA` (menggunakan Bootstrap 5, Bootstrap Icons, skema warna biru primer dan cards modern), dengan pembatasan hak akses khusus untuk siswa sehingga siswa hanya dapat mengakses data dan fitur miliknya sendiri.

---

## 🚀 Fitur Utama Portal Siswa

1. **Dashboard Siswa (`dashboard_halaman_siswa.php`)**
   - Banner sambutan dengan nama siswa, NIS, kelas, dan jurusan.
   - Ringkasan statistik: Jumlah Mata Pelajaran, Tugas Belum Selesai, Persentase Kehadiran (%), dan Izin Menunggu.
   - Daftar tugas/UTS/UAS aktif dengan indikator deadline.
   - Rekap grafik kehadiran (Hadir, Izin, Sakit, Alpa).
   - Materi pelajaran terbaru dan status izin terakhir.

2. **Mata Pelajaran (`mapel_halaman_siswa.php`)**
   - Menampilkan daftar mata pelajaran yang diikuti siswa pada kelas aktif.
   - Informasi guru pengampu (Tendik) beserta NIP.
   - Akses langsung ke materi dan penugasan per mata pelajaran.

3. **Materi Pembelajaran (`materi_halaman_siswa.php`)**
   - Daftar materi dan modul belajar dari guru.
   - Filter berdasarkan mata pelajaran.
   - Unduh dokumen materi (`file_materi`) dan tautan video pembelajaran (`link_video`).

4. **Tugas & Ujian (UTS / UAS) (`tugas_halaman_siswa.php` & `tugas_detail_halaman_siswa.php`)**
   - Filter tugas: Kategori (Tugas, UTS, UAS), Mata Pelajaran, dan Status Pengerjaan.
   - Halaman detail tugas: Instruksi guru, unduh lampiran soal.
   - Formulir pengumpulan jawaban: Teks jawaban tertulis dan unggah file dokumen jawaban (PDF, Word, Excel, ZIP, Gambar maks 15MB).
   - Notifikasi otomatis status pengumpulan (Terkirim, Terlambat, Dinilai) dan melihat nilai serta catatan/evaluasi guru.

5. **Presensi & Kehadiran (`presensi_halaman_siswa.php`)**
   - Rekap statistik kehadiran: Total Hadir, Izin, Sakit, Alpa, dan Tingkat Kehadiran (%).
   - Fitur Presensi Mandiri harian per mata pelajaran.
   - Filter riwayat presensi berdasarkan mata pelajaran dan bulan.

6. **Pengajuan Izin / Cuti (`izin_halaman_siswa.php`)**
   - Formulir permohonan izin baru: Jenis (Izin, Sakit, Cuti), tanggal mulai s/d selesai, mapel, alasan, dan unggah foto surat bukti/surat dokter.
   - Riwayat pengajuan izin beserta status persetujuan (`menunggu`, `disetujui`, `ditolak`).

7. **Nilai & Rapor Belajar (`nilai_halaman_siswa.php`)**
   - Tab 1: Nilai Rapor Semester (Nilai Tugas, Nilai UTS, Nilai UAS, Nilai Akhir, Predikat, Keterangan Tuntas).
   - Tab 2: Rincian Nilai Tugas & Evaluasi yang telah diperiksa oleh guru.
   - Fitur Cetak Rekap Nilai yang ramah printer (`window.print()`).

8. **Profil Siswa (`profil_halaman_siswa.php`)**
   - Biodata lengkap siswa: NIS, NISN, Nama, Tempat/Tanggal Lahir, Alamat, Kelas & Jurusan.
   - Form ubah data kontak (No HP siswa, Alamat, No HP & Nama orang tua).
   - Form ganti password akun siswa.

9. **Autentikasi (`auth/`)**
   - `login_halaman_siswa.php`: Masuk menggunakan No. HP atau NIS dan Password.
   - `register_halaman_siswa.php`: Pendaftaran akun siswa baru.
   - `logout_halaman_siswa.php`: Keluar dari sistem.

---

## 🔑 Akun Uji Coba

- **No. HP**: `0898989898989`
- **NIS**: `26010001`
- **Password**: `nauval123`
- **Nama Siswa**: Nauval Liem
