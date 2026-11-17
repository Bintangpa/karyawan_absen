<?php
// Salin file ini menjadi config.php lalu isi nilainya.
// config.php sudah masuk .gitignore, jadi tidak ikut terunggah ke GitHub.

define('APP_NAME', 'Sistem Karyawan');
define('BASE_URL', '/karyawan_register');      // sesuaikan dengan nama folder di htdocs

define('FONNTE_TOKEN', 'ISI_TOKEN_FONNTE_ANDA');
define('FONNTE_URL',   'https://api.fonnte.com/send');
define('ADMIN_WA',     '08xxxxxxxxxx');         // nomor WhatsApp admin penerima notifikasi

define('JAM_BATAS_TERLAMBAT', '08:00:00');      // masuk setelah jam ini = Terlambat
