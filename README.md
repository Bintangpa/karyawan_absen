# Sistem Karyawan - Register, CRUD, Absensi + WhatsApp (Fonnte)

PHP 8 + MySQL (PDO) + Bootstrap 5. Notifikasi WhatsApp lewat Fonnte API.

## Instalasi (XAMPP)
1. Salin folder `karyawan_register` ke `C:\xampp\htdocs\`.
2. Nyalakan **Apache** dan **MySQL** di XAMPP.
3. Buka `http://localhost/phpmyadmin` -> tab **Import** -> pilih `database.sql`.
4. Edit `config/config.php`:
   - `FONNTE_TOKEN` : token dari dashboard Fonnte (RAHASIA)
   - `ADMIN_WA`     : nomor WhatsApp admin
   - `BASE_URL`     : `/karyawan_register` (sesuaikan nama folder)
5. Pastikan `extension=curl` aktif di `php.ini` (XAMPP biasanya sudah aktif).
6. Buka `http://localhost/karyawan_register/buat_admin.php` untuk membuat akun admin, lalu **hapus file tersebut**.
7. Login di `http://localhost/karyawan_register/`.

## Uji Fonnte lebih dulu
Login sebagai admin -> menu **Uji WhatsApp** -> kirim ke 1 nomor, catat response untuk dokumentasi.

## Struktur
```
config/   database.php, config.php (rahasia, di .gitignore), config.example.php
includes/ helpers.php, header.php, footer.php
api/      fonnte.php (fungsi kirimWA), test.php (halaman uji)
auth/     register.php, login.php, logout.php
karyawan/ index.php, tambah.php, edit.php, hapus.php
absensi/  index.php, masuk.php, pulang.php
admin/    index.php (dashboard), laporan.php, pengaturan.php (jam masuk & pulang)
assets/   style.css
```

## Keamanan
password_hash, prepared statement (PDO), escape output (`e()`), session + `session_regenerate_id`,
token CSRF di semua form POST, hapus lewat POST + konfirmasi, token Fonnte di file terpisah (.gitignore).

## Catatan
- Absen masuk setelah `JAM_BATAS_TERLAMBAT` (default 08:00) berstatus **Terlambat**.
- Kegagalan WhatsApp tidak membatalkan proses simpan data; pesan galat ditampilkan di layar.
- Menghapus karyawan ikut menghapus riwayat absensinya (`ON DELETE CASCADE`).
