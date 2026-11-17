<?php
require_once __DIR__ . '/../includes/helpers.php';
require_login();
require_post();
csrf_check();

$u = $_SESSION['user'];
$tanggal = date('Y-m-d');
$jam     = date('H:i:s');

$s = $pdo->prepare('SELECT * FROM absensi WHERE id_karyawan = ? AND tanggal = ?');
$s->execute([$u['id'], $tanggal]);
$a = $s->fetch();

if (!$a || empty($a['jam_masuk'])) { flash('danger', 'Anda belum absen masuk hari ini.'); redirect('absensi/index.php'); }
if (!empty($a['jam_pulang'])) { flash('warning', 'Anda sudah melakukan absen pulang hari ini.'); redirect('absensi/index.php'); }

$jam_pulang_min = jam_mulai_pulang();
$durasi_kurang = durasi_pulang_cepat($jam, $jam_pulang_min);
$is_pulang_awal = ($durasi_kurang !== '');

$pdo->prepare('UPDATE absensi SET jam_pulang = ? WHERE id = ?')->execute([$jam, $a['id']]);

$keterangan_pulang = $is_pulang_awal 
    ? "PULANG LEBIH AWAL (Kurang waktu: " . $durasi_kurang . " dari jam " . substr($jam_pulang_min, 0, 5) . " WIB)"
    : "SELESAI BEKERJA (Tepat Waktu)";

$wa = kirimWA($u['no_hp'],
    "ABSENSI PULANG\n\nNama : {$u['nama']}\nNIK : {$u['nik']}\nTanggal : " . tanggal_indo($tanggal) .
    "\nJam Masuk : " . jam_detik($a['jam_masuk']) . " WIB\nJam Pulang : " . $jam . " WIB" .
    "\nStatus : " . $keterangan_pulang . "\n\nTerima kasih.\nAbsensi pulang Anda telah berhasil dicatat.");

$pesan_flash = 'Absen pulang berhasil pukul ' . $jam . ' WIB.';
if ($is_pulang_awal) {
    $pesan_flash .= ' Anda pulang lebih awal dengan kekurangan waktu ' . $durasi_kurang . ' (jam pulang resmi: ' . substr($jam_pulang_min, 0, 5) . ' WIB).';
} else {
    $pesan_flash .= ' Terima kasih atas dedikasi kerja Anda hari ini!';
}
$pesan_flash .= ($wa['status'] ? ' Notifikasi WA terkirim.' : ' Notifikasi WA gagal: ' . $wa['reason']);

flash($is_pulang_awal ? 'warning' : ($wa['status'] ? 'success' : 'warning'), $pesan_flash);
redirect('absensi/index.php');
