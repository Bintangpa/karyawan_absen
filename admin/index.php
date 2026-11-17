<?php
require_once __DIR__ . '/../includes/helpers.php';
require_admin();

$today = date('Y-m-d');
$total = (int)$pdo->query("SELECT COUNT(*) FROM karyawan WHERE role = 'karyawan'")->fetchColumn();

$s = $pdo->prepare("SELECT COUNT(*) FROM absensi a JOIN karyawan k ON k.id = a.id_karyawan
                    WHERE a.tanggal = ? AND k.role = 'karyawan'");
$s->execute([$today]); $sudah = (int)$s->fetchColumn();

$s = $pdo->prepare("SELECT COUNT(*) FROM absensi a JOIN karyawan k ON k.id = a.id_karyawan
                    WHERE a.tanggal = ? AND k.role = 'karyawan' AND a.jam_pulang IS NOT NULL");
$s->execute([$today]); $pulang = (int)$s->fetchColumn();
$belum = max(0, $total - $sudah);

$s = $pdo->prepare('SELECT k.nama, k.nik, a.jam_masuk, a.jam_pulang, a.status FROM absensi a
                    JOIN karyawan k ON k.id = a.id_karyawan WHERE a.tanggal = ? ORDER BY a.jam_masuk DESC LIMIT 10');
$s->execute([$today]);
$terbaru = $s->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_jam') {
    csrf_check();
    $masuk = trim($_POST['jam_masuk'] ?? '');
    $pulang = trim($_POST['jam_pulang'] ?? '');

    if (preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $masuk) && preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $pulang)) {
        if (strlen($masuk) === 5) $masuk .= ':00';
        if (strlen($pulang) === 5) $pulang .= ':00';

        set_setting('jam_masuk', $masuk);
        set_setting('jam_pulang', $pulang);
        flash('success', 'Pengaturan jam kerja berhasil diperbarui: Batas Masuk (' . substr($masuk, 0, 5) . ') & Jam Pulang (' . substr($pulang, 0, 5) . ').');
    } else {
        flash('danger', 'Format jam tidak valid. Harap gunakan format JJ:MM.');
    }
    redirect('admin/index.php');
}

$curr_jam_masuk = jam_batas_masuk();
$curr_jam_pulang = jam_mulai_pulang();

$judul = 'Dashboard';
require __DIR__ . '/../includes/header.php';
?>

<div class="hero-section mb-5">
  <div class="hero-badge-wrap d-flex flex-wrap align-items-center justify-content-between gap-3">
    <span class="pill-badge pill-badge-lime">PANEL KONTROL</span>
    <span class="pill-badge pill-badge-outline-lime"><?= e(tanggal_indo($today)) ?></span>
  </div>
  <h1 class="hero-title">
    DASHBOARD <span class="title-pill">ADMIN</span> UTAMA
  </h1>
  <p class="hero-subtitle">
    Pantau aktivitas presensi seluruh karyawan secara realtime hari ini dengan mudah.
  </p>
</div>


<!-- 4 Kartu Statistik (Tinggi Minimal 160px, Padding 32px, Angka Tegak & Tinggi) -->
<div class="row g-4 mb-5">
  <div class="col-6 col-lg-3">
    <div class="card h-100">
      <div class="card-body card-stat">
        <div class="stat text-blue"><?= $total ?></div>
        <div class="stat-label">Total Karyawan</div>
      </div>
    </div>
  </div>

  <div class="col-6 col-lg-3">
    <div class="card card-highlight-lime h-100">
      <div class="card-body card-stat">
        <div class="stat"><?= $sudah ?></div>
        <div class="stat-label">Sudah Absen Masuk</div>
      </div>
    </div>
  </div>

  <div class="col-6 col-lg-3">
    <div class="card h-100">
      <div class="card-body card-stat">
        <div class="stat text-danger"><?= $belum ?></div>
        <div class="stat-label">Belum Absen</div>
      </div>
    </div>
  </div>

  <div class="col-6 col-lg-3">
    <div class="card h-100">
      <div class="card-body card-stat">
        <div class="stat text-dark"><?= $pulang ?></div>
        <div class="stat-label">Sudah Pulang</div>
      </div>
    </div>
  </div>
</div>

<!-- Panel Pengaturan Jam Kerja -->
<div class="card mb-5">
  <div class="card-body">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
      <div>
        <span class="badge text-bg-warning mb-2">KONFIGURASI ABSENSI</span>
        <h2 class="h5 mb-0">Pengaturan Jam Masuk & Pulang</h2>
      </div>
      <div class="d-flex align-items-center gap-2">
        <span class="pill-badge pill-badge-outline-blue">AKTIF REALTIME</span>
        <a href="<?= url('admin/pengaturan.php') ?>" class="btn btn-sm btn-outline-primary d-inline-flex align-items-center gap-1">
          <span>Halaman Pengaturan</span>
          <?= icon('arrow-right', '', 14) ?>
        </a>
      </div>
    </div>

    <form method="post" class="row g-4 align-items-end">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="update_jam">

      <div class="col-md-5">
        <label class="form-label" for="setting-jam-masuk">
          Batas Jam Masuk (Toleransi Hadir)
        </label>
        <div class="input-group">
          <input type="time" id="setting-jam-masuk" class="form-control" name="jam_masuk" value="<?= e(substr($curr_jam_masuk, 0, 5)) ?>" required>
          <span class="input-group-text bg-light fw-bold text-muted">WIB</span>
        </div>
        <div class="form-text small mt-2 text-muted">
          Karyawan yang masuk setelah jam ini otomatis berstatus <span class="badge text-bg-warning d-inline-flex align-items-center gap-1" style="font-size:0.68rem;"><?= icon('warning', '', 11) ?> Terlambat</span>.
        </div>
      </div>

      <div class="col-md-5">
        <label class="form-label" for="setting-jam-pulang">
          Jam Buka Absen Pulang
        </label>
        <div class="input-group">
          <input type="time" id="setting-jam-pulang" class="form-control" name="jam_pulang" value="<?= e(substr($curr_jam_pulang, 0, 5)) ?>" required>
          <span class="input-group-text bg-light fw-bold text-muted">WIB</span>
        </div>
        <div class="form-text small mt-2 text-muted">
          Waktu standar pulang. Karyawan yang absen sebelum jam ini akan tercatat memiliki <strong>kekurangan waktu kerja</strong>.
        </div>
      </div>

      <div class="col-md-2">
        <button type="submit" class="btn btn-primary w-100 py-3 d-inline-flex align-items-center justify-content-center gap-2">
          <?= icon('check', '', 16) ?>
          <span>Simpan Jam</span>
        </button>
      </div>
    </form>
  </div>
</div>

<!-- Tabel Absensi Hari Ini -->
<div class="card">
  <div class="card-body">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
      <div>
        <span class="badge text-bg-warning mb-3">LIVE MONITORING</span>
        <h2 class="h5 mb-0">Absensi Terbaru Hari Ini</h2>
      </div>
      <a href="<?= url('admin/laporan.php') ?>" class="btn btn-sm btn-outline-primary d-inline-flex align-items-center gap-1">
        <span>Buka Laporan Lengkap</span>
        <?= icon('arrow-right', '', 14) ?>
      </a>
    </div>

    <div class="table-custom-wrapper">
      <div class="table-responsive">
        <table class="table align-middle">
          <thead>
            <tr>
              <th>Nama Karyawan</th>
              <th>NIK</th>
              <th>Jam Masuk</th>
              <th>Jam Pulang</th>
              <th class="text-center">Status</th>
            </tr>
          </thead>
          <tbody>
            <?php if (!$terbaru): ?>
              <tr>
                <td colspan="5" class="text-center text-muted py-5">Belum ada aktivitas absensi tercatat hari ini.</td>
              </tr>
            <?php endif; ?>
            <?php foreach ($terbaru as $r): ?>
              <tr>
                <td class="fw-bold"><?= e($r['nama']) ?></td>
                <td class="font-monospace text-muted"><?= e($r['nik']) ?></td>
                <td class="font-monospace fw-bold <?= ($r['status'] === 'Terlambat') ? 'text-danger' : 'text-blue' ?>">
                  <div><?= e(jam_detik($r['jam_masuk'])) ?></div>
                  <?php if ($r['status'] === 'Terlambat'): ?>
                    <?php $dur_telat = durasi_keterlambatan($r['jam_masuk'], $curr_jam_masuk); ?>
                    <div class="small text-danger fw-semibold mt-1" style="font-size: 0.72rem; line-height: 1.2;">
                      <?= icon('warning', 'text-warning me-1', 11) ?> Telat <?= e($dur_telat) ?>
                    </div>
                  <?php endif; ?>
                </td>
                <td class="font-monospace fw-bold text-blue">
                  <div><?= e(jam_detik($r['jam_pulang'])) ?></div>
                  <?php if (!empty($r['jam_pulang'])): ?>
                    <?php $kurang_pulang = durasi_pulang_cepat($r['jam_pulang'], $curr_jam_pulang); ?>
                    <?php if ($kurang_pulang !== ''): ?>
                      <div class="small text-warning fw-semibold mt-1" style="font-size: 0.72rem; line-height: 1.2;">
                        <?= icon('warning', 'text-warning me-1', 11) ?> Kurang <?= e($kurang_pulang) ?>
                      </div>
                    <?php endif; ?>
                  <?php endif; ?>
                </td>
                <td class="text-center"><?= badge_status($r['status']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
