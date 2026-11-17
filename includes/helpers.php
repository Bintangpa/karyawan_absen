<?php
date_default_timezone_set('Asia/Jakarta');
if (session_status() === PHP_SESSION_NONE) session_start();

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../api/fonnte.php';

if (!defined('JAM_BATAS_TERLAMBAT')) define('JAM_BATAS_TERLAMBAT', '08:00:00');
if (!defined('JAM_MULAI_PULANG'))    define('JAM_MULAI_PULANG', '17:00:00');


function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function url(string $p = ''): string { return BASE_URL . '/' . ltrim($p, '/'); }
function redirect(string $p): void { header('Location: ' . url($p)); exit; }
function flash(string $type, string $msg): void { $_SESSION['flash'] = [$type, $msg]; }

function init_pengaturan_table(): void {
    global $pdo;
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS pengaturan (
            kunci VARCHAR(50) PRIMARY KEY,
            nilai VARCHAR(255) NOT NULL,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB");
    } catch (Exception $e) {
        // Abaikan jika database belum siap
    }
}

function get_setting(string $kunci, string $default = ''): string {
    global $pdo;
    try {
        $s = $pdo->prepare('SELECT nilai FROM pengaturan WHERE kunci = ? LIMIT 1');
        $s->execute([$kunci]);
        $val = $s->fetchColumn();
        return ($val !== false && $val !== null) ? (string)$val : $default;
    } catch (Exception $e) {
        init_pengaturan_table();
        try {
            $s = $pdo->prepare('SELECT nilai FROM pengaturan WHERE kunci = ? LIMIT 1');
            $s->execute([$kunci]);
            $val = $s->fetchColumn();
            return ($val !== false && $val !== null) ? (string)$val : $default;
        } catch (Exception $e2) {
            return $default;
        }
    }
}

function set_setting(string $kunci, string $value): void {
    global $pdo;
    try {
        $s = $pdo->prepare('INSERT INTO pengaturan (kunci, nilai) VALUES (?, ?) ON DUPLICATE KEY UPDATE nilai = ?');
        $s->execute([$kunci, $value, $value]);
    } catch (Exception $e) {
        init_pengaturan_table();
        $s = $pdo->prepare('INSERT INTO pengaturan (kunci, nilai) VALUES (?, ?) ON DUPLICATE KEY UPDATE nilai = ?');
        $s->execute([$kunci, $value, $value]);
    }
}

function jam_batas_masuk(): string {
    return get_setting('jam_masuk', defined('JAM_BATAS_TERLAMBAT') ? JAM_BATAS_TERLAMBAT : '08:00:00');
}

function jam_mulai_pulang(): string {
    return get_setting('jam_pulang', defined('JAM_MULAI_PULANG') ? JAM_MULAI_PULANG : '17:00:00');
}


function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . csrf_token() . '">'; }
function csrf_check(): void {
    if (empty($_POST['csrf']) || !hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'])) {
        http_response_code(419);
        die('Token keamanan tidak valid. Muat ulang halaman lalu coba lagi.');
    }
}

function is_login(): bool { return !empty($_SESSION['user']); }
function require_login(): void {
    if (!is_login()) { flash('warning', 'Silakan login terlebih dahulu.'); redirect('auth/login.php'); }
}
function require_admin(): void {
    require_login();
    if ($_SESSION['user']['role'] !== 'admin') { http_response_code(403); die('Akses ditolak. Halaman ini khusus admin.'); }
}
function require_post(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); die('Metode tidak diizinkan.'); }
}

function tanggal_indo(string $ymd): string {
    $bln = ['', 'Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    [$y, $m, $d] = explode('-', $ymd);
    return $d . ' ' . $bln[(int)$m] . ' ' . $y;
}
function jam(?string $t): string { return $t ? substr($t, 0, 5) : '-'; }
function jam_detik(?string $t): string { return $t ? substr($t, 0, 8) : '-'; }

/**
 * Hitung selisih waktu keterlambatan dalam format bahasa Indonesia (jam, menit, detik).
 */
function durasi_keterlambatan(?string $jam_masuk, ?string $batas_masuk = null): string {
    if (!$jam_masuk) return '';
    if ($batas_masuk === null) {
        $batas_masuk = jam_batas_masuk();
    }

    $t_masuk = strtotime('1970-01-01 ' . $jam_masuk);
    $t_batas = strtotime('1970-01-01 ' . $batas_masuk);

    if ($t_masuk === false || $t_batas === false) return '';
    $selisih = $t_masuk - $t_batas;
    if ($selisih <= 0) return '';

    $jam   = (int)floor($selisih / 3600);
    $sisa  = $selisih % 3600;
    $menit = (int)floor($sisa / 60);
    $detik = (int)($sisa % 60);

    $parts = [];
    if ($jam > 0)   $parts[] = $jam . ' jam';
    if ($menit > 0) $parts[] = $menit . ' menit';
    if ($detik > 0) $parts[] = $detik . ' detik';

    return !empty($parts) ? implode(' ', $parts) : '0 detik';
}

/**
 * Hitung kekurangan waktu jika karyawan absen pulang lebih awal sebelum jam pulang resmi.
 */
function durasi_pulang_cepat(?string $jam_pulang_aktual, ?string $jam_pulang_resmi = null): string {
    if (!$jam_pulang_aktual) return '';
    if ($jam_pulang_resmi === null) {
        $jam_pulang_resmi = jam_mulai_pulang();
    }

    $t_resmi  = strtotime('1970-01-01 ' . $jam_pulang_resmi);
    $t_aktual = strtotime('1970-01-01 ' . $jam_pulang_aktual);

    if ($t_resmi === false || $t_aktual === false) return '';
    $selisih = $t_resmi - $t_aktual;
    if ($selisih <= 0) return ''; // Pulang tepat waktu atau lembur (tidak kurang waktu)

    $jam   = (int)floor($selisih / 3600);
    $sisa  = $selisih % 3600;
    $menit = (int)floor($sisa / 60);
    $detik = (int)($sisa % 60);

    $parts = [];
    if ($jam > 0)   $parts[] = $jam . ' jam';
    if ($menit > 0) $parts[] = $menit . ' menit';
    if ($detik > 0) $parts[] = $detik . ' detik';

    return !empty($parts) ? implode(' ', $parts) : '0 detik';
}

/**
 * Render icon SVG proporsional & konsisten (menggunakan vector path standar Bootstrap Icons).
 * Mandiri (self-contained), tajam di semua resolusi, dan tidak bergantung pada font emoji OS.
 */
function icon(string $name, string $extraClass = '', int $size = 16): string {
    static $svgs = [
        'warning'      => '<path d="M8.982 1.566a1.13 1.13 0 0 0-1.96 0L.165 13.233c-.457.778.091 1.767.98 1.767h13.713c.889 0 1.438-.99.98-1.767zM8 5c.535 0 .954.462.9.995l-.35 3.507a.552.552 0 0 1-1.1 0L7.1 5.995A.905.905 0 0 1 8 5m.002 6a1 1 0 1 1 0 2 1 1 0 0 1 0-2"/>',
        'hourglass'    => '<path d="M2.5 15a.5.5 0 1 1 0-1h1v-1a4.5 4.5 0 0 1 2.557-4.06c.29-.139.443-.377.443-.59v-.7c0-.213-.154-.451-.443-.59A4.5 4.5 0 0 1 3.5 4V3h-1a.5.5 0 0 1 0-1h11a.5.5 0 0 1 0 1h-1v1a4.5 4.5 0 0 1-2.557 4.06c-.29.139-.443.377-.443.59v.7c0 .213.154.451.443.59A4.5 4.5 0 0 1 12.5 13v1h1a.5.5 0 0 1 0 1zm2-13v1c0 .537.12 1.045.337 1.5h6.326c.216-.455.337-.963.337-1.5V2zm3 6.35c0 .701-.478 1.236-1.011 1.492A3.5 3.5 0 0 0 4.5 13s.866-1.299 3-1.48zm1-1.7c0-.701.478-1.236 1.011-1.492A3.5 3.5 0 0 0 11.5 3s-.866 1.299-3 1.48z"/>',
        'check-circle' => '<path d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0m-3.97-3.03a.75.75 0 0 0-1.08.022L7.477 9.417 5.384 7.323a.75.75 0 0 0-1.06 1.06L6.97 11.03a.75.75 0 0 0 1.079-.02l3.992-4.99a.75.75 0 0 0-.01-1.05z"/>',
        'check'        => '<path d="M12.736 3.97a.733.733 0 0 1 1.047 0c.286.289.29.756.01 1.05L7.88 12.01a.733.733 0 0 1-1.065.02L3.217 8.384a.757.757 0 0 1 0-1.06.733.733 0 0 1 1.047 0l3.052 3.093 5.4-6.425z"/>',
        'arrow-right'  => '<path fill-rule="evenodd" d="M1 8a.5.5 0 0 1 .5-.5h11.793l-3.147-3.146a.5.5 0 0 1 .708-.708l4 4a.5.5 0 0 1 0 .708l-4 4a.5.5 0 0 1-.708-.708L13.293 8.5H1.5A.5.5 0 0 1 1 8"/>',
        'arrow-left'   => '<path fill-rule="evenodd" d="M15 8a.5.5 0 0 0-.5-.5H2.707l3.147-3.146a.5.5 0 1 0-.708-.708l-4 4a.5.5 0 0 0 0 .708l4 4a.5.5 0 0 0 .708-.708L2.707 8.5H14.5A.5.5 0 0 0 15 8"/>',
        'info-circle'  => '<path d="M8 16A8 8 0 1 0 8 0a8 8 0 0 0 0 16m.93-9.412-1 4.705c-.07.34.029.533.304.533.194 0 .487-.07.686-.246l-.088.416c-.287.346-.92.598-1.465.598-.703 0-1.002-.422-.808-1.319l.738-3.468c.064-.293.006-.399-.287-.47l-.451-.081.082-.381 2.29-.287zM8 5.5a1 1 0 1 1 0-2 1 1 0 0 1 0 2"/>',
        'x-circle'     => '<path d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0M5.354 4.646a.5.5 0 1 0-.708.708L7.293 8l-2.647 2.646a.5.5 0 0 0 .708.708L8 8.707l2.646 2.647a.5.5 0 0 0 .708-.708L8.707 8l2.647-2.646a.5.5 0 0 0-.708-.708L8 7.293z"/>',
        'clock'        => '<path d="M8 3.5a.5.5 0 0 0-1 0V9a.5.5 0 0 0 .252.434l3.5 2a.5.5 0 0 0 .496-.868L8 8.71z"/><path d="M8 16A8 8 0 1 0 8 0a8 8 0 0 0 0 16m7-8A7 7 0 1 1 1 8a7 7 0 0 1 14 0"/>',
        'whatsapp'     => '<path d="M13.601 2.326A7.85 7.85 0 0 0 7.994 0C3.627 0 .068 3.558.064 7.926c0 1.399.366 2.76 1.057 3.965L0 16l4.204-1.102a7.9 7.9 0 0 0 3.79.965h.004c4.368 0 7.926-3.558 7.93-7.93A7.9 7.9 0 0 0 13.6 2.326zM7.994 14.521a6.6 6.6 0 0 1-3.356-.92l-.24-.144-2.494.654.666-2.433-.156-.251a6.56 6.56 0 0 1-1.007-3.505c0-3.626 2.957-6.584 6.591-6.584a6.56 6.56 0 0 1 4.66 1.931 6.56 6.56 0 0 1 1.928 4.66c-.004 3.639-2.961 6.592-6.592 6.592m3.615-4.934c-.197-.099-1.17-.578-1.353-.646-.182-.065-.315-.099-.445.099-.133.197-.513.646-.627.775-.114.133-.232.148-.43.05-.197-.1-.836-.308-1.592-.985-.59-.525-.985-1.175-1.103-1.372-.114-.198-.011-.304.088-.403.087-.088.197-.232.296-.346.1-.114.133-.198.198-.33.065-.134.034-.248-.016-.347-.05-.099-.445-1.076-.612-1.47-.16-.389-.323-.335-.445-.34-.114-.007-.247-.007-.38-.007a.73.73 0 0 0-.529.247c-.182.198-.691.677-.691 1.654s.707 1.916.807 2.049c.099.133 1.39 2.12 3.368 2.975.47.204.837.324 1.123.415.473.151.903.13 1.243.079.38-.058 1.17-.477 1.334-.94.166-.464.166-.862.116-.94-.048-.08-.182-.133-.38-.232"/>',
        'lock'         => '<path d="M8 1a2 2 0 0 0-2 2v4H5a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-1V3a2 2 0 0 0-2-2m0 1a1 1 0 0 1 1 1v4H7V3a1 1 0 0 1 1-1m2 8a1 1 0 1 1-2 0 1 1 0 0 1 2 0"/>',
        'heart-pulse'  => '<path d="M1.475 9C2.702 10.84 4.779 12.871 8 15c3.221-2.129 5.298-4.16 6.525-6H12a.5.5 0 0 1-.464-.314l-1.457-3.642-1.598 5.593a.5.5 0 0 1-.945.049L5.922 6.472l-1.01 2.22A.5.5 0 0 1 4.456 9zM0 4a4 4 0 0 1 4-4c1.17 0 2.235.503 3 1.306A4 4 0 0 1 12 0a4 4 0 0 1 4 4 6 6 0 0 1-.225 1.616l-.887 2.217a.5.5 0 0 1-.926-.062l-.768-1.92-1.637 5.73a.5.5 0 0 1-.945-.05L6.993 7.848 5.48 11.176a.5.5 0 0 1-.926-.024L3.067 7.79 1.488 9.763A.5.5 0 0 1 .71 10.02 6 6 0 0 1 0 4"/>',
        'login'        => '<path fill-rule="evenodd" d="M6 3.5a.5.5 0 0 1 .5-.5h8a.5.5 0 0 1 .5.5v9a.5.5 0 0 1-.5.5h-8a.5.5 0 0 1-.5-.5v-2a.5.5 0 0 0-1 0v2A1.5 1.5 0 0 0 6 14h8a1.5 1.5 0 0 0 1.5-1.5v-9A1.5 1.5 0 0 0 14 2H6a1.5 1.5 0 0 0-1.5 1.5v2a.5.5 0 0 0 1 0z"/><path fill-rule="evenodd" d="M11.854 8.354a.5.5 0 0 0 0-.708l-3-3a.5.5 0 1 0-.708.708L10.293 7.5H1.5a.5.5 0 0 0 0 1h8.793l-2.147 2.146a.5.5 0 0 0 .708.708z"/>',
        'logout'       => '<path fill-rule="evenodd" d="M10 12.5a.5.5 0 0 1-.5.5h-8a.5.5 0 0 1-.5-.5v-9a.5.5 0 0 1 .5-.5h8a.5.5 0 0 1 .5.5v2a.5.5 0 0 0 1 0v-2A1.5 1.5 0 0 0 10 1H2A1.5 1.5 0 0 0 .5 2.5v9A1.5 1.5 0 0 0 2 13h8a1.5 1.5 0 0 0 1.5-1.5v-2a.5.5 0 0 0-1 0z"/><path fill-rule="evenodd" d="M15.854 8.354a.5.5 0 0 0 0-.708l-3-3a.5.5 0 0 0-.708.708L14.293 7.5H5.5a.5.5 0 0 0 0 1h8.793l-2.147 2.146a.5.5 0 0 0 .708.708z"/>',
        'funnel'       => '<path d="M1.5 1.5A.5.5 0 0 1 2 1h12a.5.5 0 0 1 .5.5v2a.5.5 0 0 1-.128.334L10 8.692V13.5a.5.5 0 0 1-.342.474l-3 1A.5.5 0 0 1 6 14.5V8.692L1.628 3.834A.5.5 0 0 1 1.5 3.5z"/>',
        'printer'      => '<path d="M5 1a2 2 0 0 0-2 2v1h10V3a2 2 0 0 0-2-2zm6 8H5a1 1 0 0 0-1 1v3a1 1 0 0 0 1 1h6a1 1 0 0 0 1-1v-3a1 1 0 0 0-1-1"/><path d="M0 7a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2h-1v-2a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v2H2a2 2 0 0 1-2-2zm2.5 1a.5.5 0 1 0 0-1 .5.5 0 0 0 0 1"/>',
        'edit'         => '<path d="M15.502 1.94a.5.5 0 0 1 0 .706L14.459 3.69l-2-2L13.502.646a.5.5 0 0 1 .707 0l1.293 1.293zm-1.75 2.456-2-2L4.939 9.21a.5.5 0 0 0-.121.196l-.805 2.414a.25.25 0 0 0 .316.316l2.414-.805a.5.5 0 0 0 .196-.12l6.813-6.814z"/><path fill-rule="evenodd" d="M1 13.5A1.5 1.5 0 0 0 2.5 15h11a1.5 1.5 0 0 0 1.5-1.5v-6a.5.5 0 0 0-1 0v6a.5.5 0 0 1-.5.5h-11a.5.5 0 0 1-.5-.5v-11a.5.5 0 0 1 .5-.5H9a.5.5 0 0 0 0-1H2.5A1.5 1.5 0 0 0 1 2.5z"/>',
        'trash'        => '<path d="M2.5 1a1 1 0 0 0-1 1v1a1 1 0 0 0 1 1H3v9a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2V4h.5a1 1 0 0 0 1-1V2a1 1 0 0 0-1-1H10a1 1 0 0 0-1-1H7a1 1 0 0 0-1 1zm3 4a.5.5 0 0 1 .5.5v7a.5.5 0 0 1-1 0v-7a.5.5 0 0 1 .5-.5M8 5a.5.5 0 0 1 .5.5v7a.5.5 0 0 1-1 0v-7A.5.5 0 0 1 8 5m3 .5v7a.5.5 0 0 1-1 0v-7a.5.5 0 0 1 1 0"/>',
        'plus'         => '<path fill-rule="evenodd" d="M8 2a.5.5 0 0 1 .5.5v5h5a.5.5 0 0 1 0 1h-5v5a.5.5 0 0 1-1 0v-5h-5a.5.5 0 0 1 0-1h5v-5A.5.5 0 0 1 8 2"/>',
        'search'       => '<path d="M11.742 10.344a6.5 6.5 0 1 0-1.397 1.398h-.001q.044.06.098.115l3.85 3.85a1 1 0 0 0 1.415-1.414l-3.85-3.85a1 1 0 0 0-.115-.1zM12 6.5a5.5 5.5 0 1 1-11 0 5.5 5.5 0 0 1 11 0"/>',
        'send'         => '<path d="M15.854.146a.5.5 0 0 1 .11.54l-5.8 14.5a.5.5 0 0 1-.928-.028l-2.85-6.65-6.65-2.85a.5.5 0 0 1-.028-.928l14.5-5.8a.5.5 0 0 1 .646.216z"/>',
    ];
    $inner = $svgs[$name] ?? '';
    if (!$inner) return '';
    $cls = 'app-icon app-icon-' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
    if ($extraClass !== '') $cls .= ' ' . htmlspecialchars($extraClass, ENT_QUOTES, 'UTF-8');
    return '<svg class="' . $cls . '" width="' . $size . '" height="' . $size . '" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true">' . $inner . '</svg>';
}

function badge_status(string $s): string {
    $map = [
        'Hadir'     => ['success', 'check-circle'],
        'Terlambat' => ['warning', 'warning'],
        'Izin'      => ['info', 'info-circle'],
        'Sakit'     => ['secondary', 'heart-pulse'],
        'Pulang'    => ['dark', 'logout'],
    ];
    $conf = $map[$s] ?? ['secondary', 'info-circle'];
    return '<span class="badge text-bg-' . $conf[0] . ' d-inline-flex align-items-center gap-1">' . 
           icon($conf[1], '', 12) . ' ' . e($s) . '</span>';
}
