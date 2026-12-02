# PresensiKu — Sistem Presensi & Pengajuan Izin Siswa
Stack: PHP Native, MySQL/MariaDB, HTML, CSS, JavaScript.
## Instalasi (XAMPP)
1. Ekstrak folder `presensiku` ke `C:\xampp\htdocs\`.
2. Buka phpMyAdmin, lalu impor file `database.sql`. Nama database yang digunakan adalah `presensiku`.
3. Periksa `config/database.php` (default XAMPP: user `root`, password kosong).
4. Buka `http://localhost/presensiku/`.
## Akun demo
Semua password demo: `password`
- Superadmin: `superadmin` — kelola seluruh user dan data.
- Admin/Kurikulum: `admin` — kelola presensi, user, kelas, dan laporan.
- Wali Kelas: `wali` — meninjau pengajuan izin dan presensi.
- Siswa: `siswa` — mengisi presensi dan mengajukan izin.
Untuk penggunaan nyata, segera ganti password akun demo. Password disimpan dengan `password_hash()`.
## Catatan
Register publik hanya membuat akun Siswa. Akun Superadmin tidak dapat dibuat dari halaman register; gunakan akun demo atau buat lewat database dengan hash password. Sistem ini adalah fondasi proyek sekolah, jadi sesuaikan data, aturan sekolah, dan uji sebelum digunakan sungguhan.
