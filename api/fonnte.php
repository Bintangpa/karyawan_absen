<?php
/**
 * Pengirim WhatsApp via Fonnte.
 * Alur: PHP -> HTTP Request (cURL) -> Fonnte API -> WhatsApp
 */
require_once __DIR__ . '/../config/config.php';

function normalisasiNomor(string $no): string {
    $no = preg_replace('/\D/', '', $no);
    if ($no === '') return '';
    if (str_starts_with($no, '0'))  return '62' . substr($no, 1);
    if (str_starts_with($no, '62')) return $no;
    if (str_starts_with($no, '8'))  return '62' . $no;
    return $no;
}

/**
 * Kirim pesan. Selalu mengembalikan array ['status' => bool, 'reason' => string, 'raw' => array|null].
 * Kegagalan WA TIDAK melempar error agar proses utama (register/absen) tidak ikut batal.
 */
function kirimWA(string $nomor, string $pesan): array {
    $target = normalisasiNomor($nomor);
    if ($target === '') return ['status' => false, 'reason' => 'Nomor kosong', 'raw' => null];

    if (!defined('FONNTE_TOKEN') || FONNTE_TOKEN === '' || FONNTE_TOKEN === 'ISI_TOKEN_FONNTE_ANDA') {
        return ['status' => false, 'reason' => 'Token Fonnte belum diisi di config/config.php', 'raw' => null];
    }

    $ch = curl_init(FONNTE_URL);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_TIMEOUT        => 15,
        CURLOPT_HTTPHEADER     => ['Authorization: ' . FONNTE_TOKEN],
        CURLOPT_POSTFIELDS     => [
            'target'      => $target,
            'message'     => $pesan,
            'countryCode' => '62',
        ],
    ]);
    $res = curl_exec($ch);
    $err = curl_error($ch);
    curl_close($ch);

    if ($err) {
        error_log('[Fonnte] cURL error: ' . $err);
        return ['status' => false, 'reason' => $err, 'raw' => null];
    }

    $json = json_decode($res, true);
    if (!is_array($json)) return ['status' => false, 'reason' => 'Respons tidak valid', 'raw' => null];

    $ok = !empty($json['status']);
    if (!$ok) error_log('[Fonnte] Gagal: ' . $res);
    return ['status' => $ok, 'reason' => $json['reason'] ?? ($ok ? 'Terkirim' : 'Gagal'), 'raw' => $json];
}
