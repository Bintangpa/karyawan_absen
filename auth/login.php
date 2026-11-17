<?php
require_once __DIR__ . '/../includes/helpers.php';
if (is_login()) redirect('index.php');

$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id   = trim($_POST['identitas'] ?? '');
    $pass = $_POST['password'] ?? '';

    $s = $pdo->prepare('SELECT * FROM karyawan WHERE email = ? OR nik = ? LIMIT 1');
    $s->execute([$id, $id]);
    $user = $s->fetch();

    if ($user && password_verify($pass, $user['password'])) {
        session_regenerate_id(true);
        $_SESSION['user'] = ['id' => $user['id'], 'nama' => $user['nama'], 'nik' => $user['nik'],
                             'no_hp' => $user['no_hp'], 'role' => $user['role']];
        redirect('index.php');
    }
    $err = 'Email/NIK atau password salah.';
}

$judul = 'Login';
require __DIR__ . '/../includes/header.php';
?>

<div class="form-narrow">
  <!-- Box Biru Hero (Lebar 920px, 1 Baris Kalimat, Lebar Sama Persis dengan Form di Bawah) -->
  <div class="hero-section hero-login-box text-center mb-4">
    <div class="hero-badge-wrap mb-3">
      <span class="pill-badge pill-badge-lime">AUTHENTICATION</span>
    </div>
    <h1 class="hero-title mb-3">
      MASUK <span class="title-pill">PORTAL</span> KARYAWAN
    </h1>
    <p class="hero-subtitle mx-auto">
      Kelola kehadiran harian dan administrasi karyawan dengan cepat dan terintegrasi WhatsApp.
    </p>

    <!-- Teks Berjalan Hijau Lemon (Di DALAM Box Biru, Miring, Posisi Naik Di Atas Dasar Box) -->
    <div class="hero-ticker-slanted-wrap">
      <div class="hero-ticker-slanted">
        <div class="ticker-track">
          <span>SISTEM KARYAWAN</span><span class="sep">|</span>
          <span>ABSENSI CEPAT</span><span class="sep">|</span>
          <span>NOTIFIKASI WHATSAPP</span><span class="sep">|</span>
          <span>REKAP LAPORAN</span><span class="sep">|</span>
          <span>SISTEM KARYAWAN</span><span class="sep">|</span>
          <span>ABSENSI CEPAT</span><span class="sep">|</span>
          <span>NOTIFIKASI WHATSAPP</span><span class="sep">|</span>
          <span>REKAP LAPORAN</span><span class="sep">|</span>
          <span>SISTEM KARYAWAN</span><span class="sep">|</span>
          <span>ABSENSI CEPAT</span><span class="sep">|</span>
          <span>NOTIFIKASI WHATSAPP</span><span class="sep">|</span>
          <span>REKAP LAPORAN</span>
        </div>
      </div>
    </div>
  </div>

  <!-- Box Putih Form Login (Lebar Sama Persis dengan Box Biru) -->
  <div class="card">
    <div class="card-body p-4 p-md-5">
      <div class="mb-4">
        <span class="badge text-bg-warning mb-3">LOGIN AKUN</span>
        <h2 class="h4 mb-0">Masuk ke Sistem</h2>
      </div>

      <?php if ($err): ?>
        <div class="alert alert-danger mb-4 d-flex align-items-center gap-3">
          <?= icon('warning', 'text-danger flex-shrink-0', 20) ?>
          <div><?= e($err) ?></div>
        </div>
      <?php endif; ?>

      <form method="post" autocomplete="on">
        <?= csrf_field() ?>
        <div class="mb-4">
          <label class="form-label" for="login-identitas">Email atau NIK</label>
          <input type="text" id="login-identitas" class="form-control" name="identitas" placeholder="Masukkan Email atau NIK terdaftar" required autofocus>
        </div>
        <div class="mb-4 pb-2">
          <label class="form-label" for="login-password">Password</label>
          <input type="password" id="login-password" class="form-control" name="password" placeholder="••••••••" required>
        </div>
        
        <!-- Tombol Aksi Menarik (Gradient Lime, 3D Shadow, Arrow Pill) -->
        <button type="submit" class="btn btn-auth-action w-100 mb-4">
          <span class="btn-auth-tag">MASUK</span>
          <span class="btn-auth-text">Masuk ke Sistem Sekarang</span>
          <span class="btn-auth-arrow">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
              <line x1="5" y1="12" x2="19" y2="12"></line>
              <polyline points="12 5 19 12 12 19"></polyline>
            </svg>
          </span>
        </button>
      </form>

      <div class="pt-4 border-top text-center d-flex flex-wrap align-items-center justify-content-center gap-2">
        <span class="text-muted small">Belum punya akun karyawan?</span>
        <a href="<?= url('auth/register.php') ?>" class="auth-switch-pill d-inline-flex align-items-center gap-2">
          <span>Daftar Karyawan Baru</span>
          <?= icon('arrow-right', '', 14) ?>
        </a>
      </div>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
