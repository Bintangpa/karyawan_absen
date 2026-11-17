<?php
require_once __DIR__ . '/../includes/helpers.php';
if (is_login()) redirect('index.php');

$err = [];
$old = ['nik'=>'','nama'=>'','jabatan'=>'','no_hp'=>'','email'=>'','alamat'=>''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach ($old as $k => $_) $old[$k] = trim($_POST[$k] ?? '');
    $pass  = $_POST['password'] ?? '';
    $pass2 = $_POST['konfirmasi'] ?? '';
    $hp = normalisasiNomor($old['no_hp']);

    // Validasi
    foreach (['nik'=>'NIK','nama'=>'Nama lengkap','jabatan'=>'Jabatan','no_hp'=>'Nomor WhatsApp','email'=>'Email'] as $k => $label)
        if ($old[$k] === '') $err[] = "$label wajib diisi.";
    if ($pass === '' || $pass2 === '') $err[] = 'Password dan konfirmasi wajib diisi.';

    if (!$err) {
        if (!preg_match('/^[0-9A-Za-z\-]{3,30}$/', $old['nik'])) $err[] = 'NIK hanya boleh huruf, angka, dan tanda minus (3-30 karakter).';
        if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) $err[] = 'Format email tidak valid.';
        if (!preg_match('/^628\d{8,12}$/', $hp)) $err[] = 'Nomor WhatsApp tidak valid. Contoh: 08123456789.';
        if (strlen($pass) < 6) $err[] = 'Password minimal 6 karakter.';
        if ($pass !== $pass2) $err[] = 'Konfirmasi password tidak sama.';
    }

    if (!$err) {
        $s = $pdo->prepare('SELECT COUNT(*) FROM karyawan WHERE nik = ?'); $s->execute([$old['nik']]);
        if ($s->fetchColumn() > 0) $err[] = 'NIK sudah terdaftar.';
        $s = $pdo->prepare('SELECT COUNT(*) FROM karyawan WHERE email = ?'); $s->execute([$old['email']]);
        if ($s->fetchColumn() > 0) $err[] = 'Email sudah terdaftar.';
        $s = $pdo->prepare('SELECT COUNT(*) FROM karyawan WHERE no_hp = ?'); $s->execute([$hp]);
        if ($s->fetchColumn() > 0) $err[] = 'Nomor WhatsApp sudah terdaftar.';
    }

    if (!$err) {
        $s = $pdo->prepare("INSERT INTO karyawan (nik,nama,jabatan,no_hp,email,password,alamat,role) VALUES (?,?,?,?,?,?,?, 'karyawan')");
        $s->execute([$old['nik'], $old['nama'], $old['jabatan'], $hp, $old['email'],
                     password_hash($pass, PASSWORD_DEFAULT), $old['alamat'] ?: null]);

        // Notifikasi WA (kegagalan tidak membatalkan register)
        $r1 = kirimWA($hp,
            "REGISTRASI BERHASIL\n\nHalo {$old['nama']},\nData Anda telah berhasil terdaftar sebagai karyawan.\n\n".
            "NIK : {$old['nik']}\nJabatan : {$old['jabatan']}\n\nSilakan login menggunakan akun yang telah dibuat.\nTerima kasih.");
        kirimWA(ADMIN_WA,
            "NOTIFIKASI KARYAWAN BARU\n\nTelah terdaftar karyawan baru:\n".
            "Nama : {$old['nama']}\nNIK : {$old['nik']}\nJabatan : {$old['jabatan']}\nNo. HP : $hp\n\nSilakan cek sistem untuk melihat data lengkap.");

        $msg = 'Registrasi berhasil. Silakan login.';
        if (!$r1['status']) $msg .= ' (WA ke Anda gagal: ' . $r1['reason'] . ')';
        flash($r1['status'] ? 'success' : 'warning', $msg);
        redirect('auth/login.php');
    }
}

$judul = 'Register';
require __DIR__ . '/../includes/header.php';
?>

<div class="form-narrow">
  <!-- Box Biru Hero (Lebar 920px, Sama Persis dengan Halaman Login) -->
  <div class="hero-section hero-login-box text-center mb-4">
    <div class="hero-badge-wrap mb-3">
      <span class="pill-badge pill-badge-lime">JOIN OUR TEAM</span>
    </div>
    <h1 class="hero-title mb-3">
      DAFTAR <span class="title-pill">KARYAWAN</span> BARU
    </h1>
    <p class="hero-subtitle mx-auto">
      Daftarkan data diri Anda untuk memulai pencatatan absensi dan integrasi notifikasi sistem.
    </p>
  </div>

  <!-- Box Putih Form Registrasi (Lebar Sama Persis dengan Box Biru) -->
  <div class="card">
    <div class="card-body p-4 p-md-5">
      <div class="mb-4">
        <span class="badge text-bg-info mb-3">REGISTRASI</span>
        <h2 class="h4 mb-0">Formulir Karyawan</h2>
      </div>

      <?php if ($err): ?>
        <div class="alert alert-danger mb-4 d-flex align-items-start gap-3">
          <?= icon('warning', 'text-danger flex-shrink-0 mt-1', 20) ?>
          <div>
            <div class="fw-bold mb-2">Mohon perbaiki kendala berikut:</div>
            <ul class="mb-0 ps-3">
              <?php foreach ($err as $m): ?>
                <li class="py-1"><?= e($m) ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
        </div>
      <?php endif; ?>

      <form method="post" novalidate>
        <?= csrf_field() ?>
        <div class="row g-4">
          <div class="col-md-6">
            <label class="form-label" for="reg-nik">NIK</label>
            <input type="text" id="reg-nik" class="form-control" name="nik" placeholder="Contoh: KRY-001" value="<?= e($old['nik']) ?>" required>
          </div>
          <div class="col-md-6">
            <label class="form-label" for="reg-nama">Nama Lengkap</label>
            <input type="text" id="reg-nama" class="form-control" name="nama" placeholder="Nama lengkap Anda" value="<?= e($old['nama']) ?>" required>
          </div>
          <div class="col-md-6">
            <label class="form-label" for="reg-jabatan">Jabatan</label>
            <input type="text" id="reg-jabatan" class="form-control" name="jabatan" placeholder="Posisi jabatan" value="<?= e($old['jabatan']) ?>" required>
          </div>
          <div class="col-md-6">
            <label class="form-label" for="reg-hp">Nomor WhatsApp</label>
            <input type="tel" id="reg-hp" class="form-control" name="no_hp" placeholder="08123456789" value="<?= e($old['no_hp']) ?>" required>
          </div>
          <div class="col-12">
            <label class="form-label" for="reg-email">Email</label>
            <input type="email" id="reg-email" class="form-control" name="email" placeholder="nama@email.com" value="<?= e($old['email']) ?>" required>
          </div>
          <div class="col-12">
            <label class="form-label" for="reg-alamat">Alamat Lengkap (opsional)</label>
            <input type="text" id="reg-alamat" class="form-control" name="alamat" placeholder="Alamat domisili" value="<?= e($old['alamat']) ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label" for="reg-pass">Password</label>
            <input type="password" id="reg-pass" class="form-control" name="password" placeholder="Minimal 6 karakter" required>
          </div>
          <div class="col-md-6">
            <label class="form-label" for="reg-pass2">Konfirmasi Password</label>
            <input type="password" id="reg-pass2" class="form-control" name="konfirmasi" placeholder="Ulangi password" required>
          </div>
        </div>

        <!-- Tombol Aksi Menarik (Gradient Lime, 3D Shadow, Arrow Pill) -->
        <button type="submit" class="btn btn-auth-action w-100 mt-4 mb-4">
          <span class="btn-auth-tag">DAFTAR</span>
          <span class="btn-auth-text">Daftar Akun Karyawan Baru</span>
          <span class="btn-auth-arrow">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
              <line x1="5" y1="12" x2="19" y2="12"></line>
              <polyline points="12 5 19 12 12 19"></polyline>
            </svg>
          </span>
        </button>
      </form>

      <div class="pt-4 border-top text-center d-flex flex-wrap align-items-center justify-content-center gap-2">
        <span class="text-muted small">Sudah memiliki akun karyawan?</span>
        <a href="<?= url('auth/login.php') ?>" class="auth-switch-pill d-inline-flex align-items-center gap-2">
          <span>Masuk di Sini</span>
          <?= icon('arrow-right', '', 14) ?>
        </a>
      </div>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
