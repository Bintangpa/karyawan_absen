<?php
// SEKALI PAKAI: membuat akun admin pertama. HAPUS file ini setelah berhasil dipakai.
require_once __DIR__ . '/includes/helpers.php';

$ada = (int)$pdo->query("SELECT COUNT(*) FROM karyawan WHERE role = 'admin'")->fetchColumn();
if ($ada > 0) { http_response_code(403); die('Admin sudah ada. Hapus file buat_admin.php demi keamanan.'); }

$pesan = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $nik = trim($_POST['nik'] ?? ''); $nama = trim($_POST['nama'] ?? '');
    $email = trim($_POST['email'] ?? ''); $hp = normalisasiNomor($_POST['no_hp'] ?? ''); $pw = $_POST['password'] ?? '';
    if ($nik && $nama && filter_var($email, FILTER_VALIDATE_EMAIL) && $hp && strlen($pw) >= 6) {
        $pdo->prepare("INSERT INTO karyawan (nik,nama,jabatan,no_hp,email,password,role) VALUES (?,?,?,?,?,?, 'admin')")
            ->execute([$nik, $nama, 'Administrator', $hp, $email, password_hash($pw, PASSWORD_DEFAULT)]);
        die('Admin dibuat. <strong>Hapus file buat_admin.php sekarang</strong>, lalu <a href="auth/login.php">login</a>.');
    }
    $pesan = 'Lengkapi semua field dengan benar (password minimal 6 karakter).';
}
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><title>Buat Admin</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"></head>
<body class="bg-light"><div class="container py-5" style="max-width:480px">
<h1 class="h4">Buat akun admin pertama</h1>
<?php if ($pesan): ?><div class="alert alert-danger"><?= e($pesan) ?></div><?php endif; ?>
<form method="post"><?= csrf_field() ?>
<input class="form-control mb-2" name="nik" placeholder="NIK admin" required>
<input class="form-control mb-2" name="nama" placeholder="Nama" required>
<input class="form-control mb-2" name="email" type="email" placeholder="Email" required>
<input class="form-control mb-2" name="no_hp" placeholder="No. WhatsApp" required>
<input class="form-control mb-3" name="password" type="password" placeholder="Password (min. 6)" required>
<button class="btn btn-primary w-100">Buat admin</button></form></div></body></html>
