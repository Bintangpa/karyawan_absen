<?php
require_once __DIR__ . '/../includes/helpers.php';
require_login();
require_post();
csrf_check();

$u = $_SESSION['user'];
$tanggal = date('Y-m-d');
$jam     = date('H:i:s');

// Cek absensi hari ini
$s = $pdo->prepare('SELECT id FROM absensi WHERE id_karyawan = ? AND tanggal = ?');
$s->execute([$u['id'], $tanggal]);
if ($s->fetch()) { flash('danger', 'Anda sudah absen masuk hari ini.'); redirect('absensi/index.php'); }

$batas_masuk = jam_batas_masuk();
$status = ($jam <= $batas_masuk) ? 'Hadir' : 'Terlambat';
$durasi_telat = ($status === 'Terlambat') ? durasi_keterlambatan($jam, $batas_masuk) : '';

try {
    $pdo->prepare('INSERT INTO absensi (id_karyawan, tanggal, jam_masuk, status) VALUES (?,?,?,?)')
        ->execute([$u['id'], $tanggal, $jam, $status]);
} catch (PDOException $ex) {
    // Dijaga juga oleh UNIQUE KEY (id_karyawan, tanggal)
    flash('danger', 'Anda sudah absen masuk hari ini.'); redirect('absensi/index.php');
}

$status_wa = strtoupper($status);
if ($status === 'Terlambat' && $durasi_telat !== '') {
    $status_wa .= " (Terlambat $durasi_telat)";
}

$wa = kirimWA($u['no_hp'],
    "ABSENSI MASUK\n\nNama : {$u['nama']}\nNIK : {$u['nik']}\nTanggal : " . tanggal_indo($tanggal) .
    "\nJam Masuk : " . $jam . " WIB\nStatus : " . $status_wa . "\n\nAbsensi masuk Anda telah berhasil dicatat.");

$pesan_flash = 'Absen masuk berhasil pukul ' . $jam . ' WIB.';
if ($status === 'Terlambat' && $durasi_telat !== '') {
    $pesan_flash .= ' Anda tercatat terlambat ' . $durasi_telat . ' (batas: ' . substr($batas_masuk, 0, 5) . ' WIB).';
}
$pesan_flash .= ($wa['status'] ? ' Notifikasi WA terkirim.' : ' Notifikasi WA gagal: ' . $wa['reason']);

flash($status === 'Terlambat' ? 'warning' : ($wa['status'] ? 'success' : 'warning'), $pesan_flash);
redirect('absensi/index.php');
