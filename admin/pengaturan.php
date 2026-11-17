<?php
require_once __DIR__ . '/../includes/helpers.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $masuk  = trim($_POST['jam_masuk'] ?? '');
    $pulang = trim($_POST['jam_pulang'] ?? '');

    // Validasi format jam JJ:MM atau JJ:MM:DD
    if (preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $masuk) && 
        preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $pulang)) {
        
        if (strlen($masuk) === 5) $masuk .= ':00';
        if (strlen($pulang) === 5) $pulang .= ':00';

        set_setting('jam_masuk', $masuk);
        set_setting('jam_pulang', $pulang);

        flash('success', 'Pengaturan jam kerja berhasil disimpan! Batas Masuk: ' . substr($masuk, 0, 5) . ' WIB, Jam Pulang: ' . substr($pulang, 0, 5) . ' WIB.');
    } else {
        flash('danger', 'Format jam tidak valid. Harap gunakan format JJ:MM.');
    }
    redirect('admin/pengaturan.php');
}

$curr_jam_masuk  = jam_batas_masuk();
$curr_jam_pulang = jam_mulai_pulang();

$judul = 'Pengaturan Jam Kerja';
require __DIR__ . '/../includes/header.php';
?>

<div class="hero-section mb-5">
  <div class="hero-badge-wrap d-flex flex-wrap align-items-center justify-content-between gap-3">
    <span class="pill-badge pill-badge-lime">KONFIGURASI SISTEM</span>
    <span class="pill-badge pill-badge-outline-lime"><?= e(tanggal_indo(date('Y-m-d'))) ?></span>
  </div>
  <h1 class="hero-title">
    PENGATURAN <span class="title-pill">JAM KERJA</span> KARYAWAN
  </h1>
  <p class="hero-subtitle">
    Tentukan toleransi batas waktu absensi masuk dan waktu dibukanya absensi pulang untuk seluruh karyawan.
  </p>
</div>

<!-- Kartu Ringkasan Status Jam Aktif -->
<div class="row g-4 mb-5">
  <div class="col-md-6 col-lg-4">
    <div class="card h-100">
      <div class="card-body card-stat">
        <div class="stat text-blue"><?= e(substr($curr_jam_masuk, 0, 5)) ?> <span style="font-size: 1rem; font-weight: normal; color: var(--teks-muted);">WIB</span></div>
        <div class="stat-label">Batas Jam Masuk (Tepat Waktu)</div>
      </div>
    </div>
  </div>

  <div class="col-md-6 col-lg-4">
    <div class="card card-highlight-lime h-100">
      <div class="card-body card-stat">
        <div class="stat"><?= e(substr($curr_jam_pulang, 0, 5)) ?> <span style="font-size: 1rem; font-weight: normal; color: var(--teks-muted);">WIB</span></div>
        <div class="stat-label">Jam Buka Absen Pulang</div>
      </div>
    </div>
  </div>

  <div class="col-md-12 col-lg-4">
    <div class="card h-100">
      <div class="card-body d-flex flex-column justify-content-center text-center">
        <div class="text-muted fw-semibold text-uppercase mb-1" style="font-size: 0.75rem; letter-spacing: +0.05em;">Waktu Server Saat Ini</div>
        <div class="clock-display" id="clock" style="font-size: 2rem;"><?= date('H:i:s') ?></div>
        <div class="text-muted small mt-1">Zona Waktu: Asia/Jakarta (WIB)</div>
      </div>
    </div>
  </div>
</div>

<div class="row g-4">
  <!-- Form Ubah Jam Kerja -->
  <div class="col-lg-7">
    <div class="card h-100">
      <div class="card-body">
        <div class="d-flex align-items-center justify-content-between mb-4">
          <div>
            <span class="badge text-bg-warning mb-2">FORM PENGATURAN</span>
            <h2 class="h5 mb-0">Ubah Jam Operasional Presensi</h2>
          </div>
          <span class="pill-badge pill-badge-outline-blue">REALTIME</span>
        </div>

        <form method="post" action="<?= url('admin/pengaturan.php') ?>">
          <?= csrf_field() ?>

          <div class="mb-4">
            <label class="form-label fw-bold" for="jam_masuk">
              Batas Jam Masuk (Toleransi Keterlambatan)
            </label>
            <div class="input-group input-group-lg">
              <input type="time" id="jam_masuk" name="jam_masuk" class="form-control" value="<?= e(substr($curr_jam_masuk, 0, 5)) ?>" required>
              <span class="input-group-text bg-light fw-bold text-muted">WIB</span>
            </div>
            <div class="form-text mt-2 text-muted">
              Karyawan yang melakukan absensi masuk <strong>setelah</strong> jam ini akan otomatis berstatus <span class="badge text-bg-warning">Terlambat</span> di sistem dan rekap laporan.
            </div>
          </div>

          <div class="mb-4">
            <label class="form-label fw-bold" for="jam_pulang">
              Jam Mulai Dibuka Absensi Pulang
            </label>
            <div class="input-group input-group-lg">
              <input type="time" id="jam_pulang" name="jam_pulang" class="form-control" value="<?= e(substr($curr_jam_pulang, 0, 5)) ?>" required>
              <span class="input-group-text bg-light fw-bold text-muted">WIB</span>
            </div>
            <div class="form-text mt-2 text-muted">
              Waktu standar selesainya jam kerja. Karyawan yang absen sebelum jam ini akan tercatat memiliki <strong>kekurangan waktu kerja</strong>.
            </div>
          </div>

          <div class="d-flex flex-wrap gap-3 pt-3 border-top">
            <button type="submit" class="btn btn-primary px-4 py-3 d-inline-flex align-items-center justify-content-center gap-2">
              <?= icon('check', '', 18) ?>
              <span>Simpan Perubahan Jam</span>
            </button>
            <a href="<?= url('admin/index.php') ?>" class="btn btn-outline-secondary px-4 py-3 d-inline-flex align-items-center gap-2">
              <?= icon('arrow-left', '', 14) ?>
              <span>Kembali ke Dashboard</span>
            </a>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Panduan & Ketentuan Absensi -->
  <div class="col-lg-5">
    <div class="card h-100">
      <div class="card-body">
        <h2 class="h5 mb-4">Informasi Ketentuan Sistem</h2>

        <div class="d-flex gap-3 mb-4">
          <div class="flex-shrink-0">
            <span class="badge text-bg-primary rounded-circle p-2" style="width: 36px; height: 36px; display: inline-flex; align-items: center; justify-content: center;">
              <?= icon('login', '', 16) ?>
            </span>
          </div>
          <div>
            <h3 class="h6 mb-1">Status Absensi Masuk</h3>
            <p class="text-muted small mb-0">
              Jika absensi dicatat sebelum atau tepat pada batas jam masuk, status dicatat <strong>Hadir</strong>. Jika lewat dari batas tersebut, otomatis dicatat <strong>Terlambat</strong>.
            </p>
          </div>
        </div>

        <div class="d-flex gap-3 mb-4">
          <div class="flex-shrink-0">
            <span class="badge text-bg-primary rounded-circle p-2" style="width: 36px; height: 36px; display: inline-flex; align-items: center; justify-content: center;">
              <?= icon('lock', '', 16) ?>
            </span>
          </div>
          <div>
            <h3 class="h6 mb-1">Ketentuan Absensi Pulang</h3>
            <p class="text-muted small mb-0">
              Karyawan dapat melakukan absen pulang kapan saja setelah absen masuk. Jika absen pulang dilakukan sebelum jam resmi yang ditentukan, sistem otomatis mencatat dan menghitung kekurangan waktu kerja karyawan.
            </p>
          </div>
        </div>

        <div class="d-flex gap-3">
          <div class="flex-shrink-0">
            <span class="badge text-bg-primary rounded-circle p-2" style="width: 36px; height: 36px; display: inline-flex; align-items: center; justify-content: center;">
              <?= icon('whatsapp', '', 16) ?>
            </span>
          </div>
          <div>
            <h3 class="h6 mb-1">Notifikasi WhatsApp (Fonnte)</h3>
            <p class="text-muted small mb-0">
              Setiap kali karyawan melakukan absensi masuk atau pulang, pesan WhatsApp berisi informasi waktu dan status kehadiran langsung dikirimkan ke nomor karyawan.
            </p>
          </div>
        </div>

      </div>
    </div>
  </div>
</div>

<script>
// Live clock updater
setInterval(function() {
  const d = new Date();
  const pad = n => String(n).padStart(2, '0');
  const clockEl = document.getElementById('clock');
  if (clockEl) {
    clockEl.textContent = pad(d.getHours()) + ':' + pad(d.getMinutes()) + ':' + pad(d.getSeconds());
  }
}, 1000);
</script>

<?php require __DIR__ . '/../includes/footer.php'; ?>
