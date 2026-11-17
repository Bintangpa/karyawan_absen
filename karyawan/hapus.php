<?php
require_once __DIR__ . '/../includes/helpers.php';
require_admin();
require_post();
csrf_check();

$id = (int)($_POST['id'] ?? 0);
if ($id === (int)$_SESSION['user']['id']) { flash('danger', 'Anda tidak bisa menghapus akun sendiri.'); redirect('karyawan/index.php'); }

// 1. AMBIL DATA DULU (nama & nomor WA) sebelum dihapus
$s = $pdo->prepare('SELECT nama, no_hp FROM karyawan WHERE id = ?');
$s->execute([$id]);
$k = $s->fetch();
if (!$k) { flash('danger', 'Data karyawan tidak ditemukan.'); redirect('karyawan/index.php'); }

// 2. KIRIM WA
$wa = kirimWA($k['no_hp'],
    "NOTIFIKASI DATA KARYAWAN\n\nHalo {$k['nama']},\nData Anda pada sistem karyawan telah dihapus oleh administrator.\n\n".
    "Jika Anda merasa tidak melakukan permintaan tersebut, silakan hubungi administrator.");

// 3. BARU HAPUS DATA
$pdo->prepare('DELETE FROM karyawan WHERE id = ?')->execute([$id]);

flash($wa['status'] ? 'success' : 'warning',
      "Data {$k['nama']} dihapus." . ($wa['status'] ? ' Notifikasi WA terkirim.' : ' Notifikasi WA gagal: ' . $wa['reason']));
redirect('karyawan/index.php');
