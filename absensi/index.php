<?php
require_once __DIR__ . '/../includes/helpers.php';
require_login();

$uid = (int)$_SESSION['user']['id'];
$today = date('Y-m-d');
$s = $pdo->prepare('SELECT * FROM absensi WHERE id_karyawan = ? AND tanggal = ?');
$s->execute([$uid, $today]);
$a = $s->fetch();

if (!$a)                          { $label = 'BELUM ABSEN'; $label_class = 'text-bg-warning'; }
elseif (empty($a['jam_pulang']))  { $label = 'SUDAH ABSEN MASUK'; $label_class = 'text-bg-info'; }
else                              { $label = 'SELESAI'; $label_class = 'text-bg-success'; }

$jam_sekarang = date('H:i:s');
$batas_masuk = jam_batas_masuk();
$jam_pulang_min = jam_mulai_pulang();
$sudah_waktu_pulang = ($jam_sekarang >= $jam_pulang_min);
$bisa_pulang = ($a && empty($a['jam_pulang']));
$kurang_waktu_sekarang = (!$sudah_waktu_pulang) ? durasi_pulang_cepat($jam_sekarang, $jam_pulang_min) : '';

$s = $pdo->prepare('SELECT * FROM absensi WHERE id_karyawan = ? ORDER BY tanggal DESC LIMIT 10');
$s->execute([$uid]);
$riwayat = $s->fetchAll();

$judul = 'Absensi';
require __DIR__ . '/../includes/header.php';
?>

<div class="hero-section mb-5">
  <div class="hero-badge-wrap d-flex flex-wrap align-items-center justify-content-between gap-3">
    <span class="pill-badge pill-badge-lime">PRESENSI REALTIME</span>
    <span class="pill-badge pill-badge-outline-lime"><?= e(tanggal_indo($today)) ?></span>
  </div>
  <h1 class="hero-title">
    PRESENSI <span class="title-pill">KERJA</span> KARYAWAN
  </h1>
  <p class="hero-subtitle">
    Halo, <strong><?= e($_SESSION['user']['nama']) ?></strong>! Jam masuk maksimal <strong><?= substr($batas_masuk, 0, 5) ?></strong> dan jam pulang dibuka mulai <strong><?= substr($jam_pulang_min, 0, 5) ?></strong>.
  </p>
</div>


<div class="row g-4 mb-5">
  <!-- Kartu Aksi Absensi -->
  <div class="col-lg-5">
    <div class="card h-100">
      <div class="card-body d-flex flex-column justify-content-between">
        <div>
          <div class="d-flex align-items-center justify-content-between mb-4">
            <h2 class="h5 mb-0">Status Hari Ini</h2>
            <span class="badge <?= $label_class ?>"><?= e($label) ?></span>
          </div>

          <div class="p-3 bg-light rounded-4 mb-4 border">
            <div class="row g-3 small">
              <div class="col-4 text-muted fw-bold text-uppercase" style="font-size: 0.75rem; letter-spacing: +0.05em;">Nama</div>
              <div class="col-8 fw-semibold text-end text-truncate"><?= e($_SESSION['user']['nama']) ?></div>
              <div class="col-4 text-muted fw-bold text-uppercase" style="font-size: 0.75rem; letter-spacing: +0.05em;">NIK</div>
              <div class="col-8 fw-semibold text-end font-monospace"><?= e($_SESSION['user']['nik']) ?></div>
              <div class="col-4 text-muted fw-bold text-uppercase" style="font-size: 0.75rem; letter-spacing: +0.05em;">Tanggal</div>
              <div class="col-8 fw-semibold text-end"><?= e(tanggal_indo($today)) ?></div>
            </div>
          </div>

          <div class="text-center mb-4">
            <div class="text-muted fw-semibold text-uppercase mb-2" style="font-size: 0.78rem; letter-spacing: +0.05em;">Waktu Server Sekarang</div>
            <div class="clock-display" id="clock"><?= date('H:i:s') ?></div>
          </div>

          <div class="row g-3 mb-4 text-center">
            <div class="col-6">
              <div class="p-3 rounded-4 bg-light border h-100 d-flex flex-column justify-content-center text-center">
                <div class="text-muted fw-semibold text-uppercase mb-1" style="font-size: 0.72rem; letter-spacing: +0.05em;">Jam Masuk</div>
                <div class="h4 mb-2 fw-bold font-monospace <?= ($a && $a['status'] === 'Terlambat') ? 'text-danger' : 'text-blue' ?>">
                  <?= e($a && !empty($a['jam_masuk']) ? jam_detik($a['jam_masuk']) : '-') ?>
                </div>
                <?php if (!empty($a['jam_masuk'])): ?>
                  <?php if ($a['status'] === 'Terlambat'): ?>
                    <?php $durasi_telat = durasi_keterlambatan($a['jam_masuk'], $batas_masuk); ?>
                    <div>
                      <span class="badge text-bg-warning">
                        <?= icon('warning', '', 12) ?>
                        <span>Terlambat</span>
                      </span>
                    </div>
                    <div class="text-danger fw-bold mt-2" style="font-size: 0.78rem; line-height: 1.35;">
                      Telat <?= e($durasi_telat) ?>
                    </div>
                    <div class="text-muted mt-1 small" style="font-size: 0.72rem; line-height: 1.3;">
                      (Batas: <?= substr($batas_masuk, 0, 5) ?> WIB)
                    </div>
                  <?php else: ?>
                    <div>
                      <span class="badge text-bg-success">
                        <?= icon('check-circle', '', 12) ?>
                        <span>Tepat Waktu</span>
                      </span>
                    </div>
                    <div class="text-muted mt-2 small" style="font-size: 0.72rem; line-height: 1.3;">
                      (Batas: <?= substr($batas_masuk, 0, 5) ?> WIB)
                    </div>
                  <?php endif; ?>
                <?php else: ?>
                  <div>
                    <span class="badge text-bg-secondary">
                      <span>Belum Absen</span>
                    </span>
                  </div>
                  <div class="text-muted mt-2 small" style="font-size: 0.72rem;">
                    Batas: <?= substr($batas_masuk, 0, 5) ?> WIB
                  </div>
                <?php endif; ?>
              </div>
            </div>
            <div class="col-6">
              <div class="p-3 rounded-4 bg-light border h-100 d-flex flex-column justify-content-center text-center">
                <div class="text-muted fw-semibold text-uppercase mb-1" style="font-size: 0.72rem; letter-spacing: +0.05em;">Jam Pulang</div>
                <div class="h4 mb-2 fw-bold font-monospace <?= ($a && !empty($a['jam_pulang']) && durasi_pulang_cepat($a['jam_pulang'], $jam_pulang_min) !== '') ? 'text-warning' : 'text-blue' ?>">
                  <?= e($a && !empty($a['jam_pulang']) ? jam_detik($a['jam_pulang']) : '-') ?>
                </div>
                <?php if (!empty($a['jam_pulang'])): ?>
                  <?php $dur_pulang = durasi_pulang_cepat($a['jam_pulang'], $jam_pulang_min); ?>
                  <?php if ($dur_pulang !== ''): ?>
                    <div>
                      <span class="badge text-bg-warning">
                        <?= icon('warning', '', 12) ?>
                        <span>Pulang Lebih Awal</span>
                      </span>
                    </div>
                    <div class="text-danger fw-bold mt-2" style="font-size: 0.78rem; line-height: 1.35;">
                      Kurang <?= e($dur_pulang) ?>
                    </div>
                    <div class="text-muted mt-1 small" style="font-size: 0.72rem; line-height: 1.3;">
                      (Jam resmi: <?= substr($jam_pulang_min, 0, 5) ?> WIB)
                    </div>
                  <?php else: ?>
                    <div>
                      <span class="badge text-bg-success">
                        <?= icon('check-circle', '', 12) ?>
                        <span>Selesai Bekerja</span>
                      </span>
                    </div>
                    <div class="text-muted mt-2 small" style="font-size: 0.72rem; line-height: 1.3;">
                      Pulang pukul <?= e(jam_detik($a['jam_pulang'])) ?> WIB
                    </div>
                  <?php endif; ?>
                <?php elseif ($a): ?>
                  <div>
                    <span class="badge text-bg-secondary">
                      <span>Belum Pulang</span>
                    </span>
                  </div>
                  <div class="text-muted mt-2 small" style="font-size: 0.72rem; line-height: 1.3;">
                    Jam resmi: <strong><?= substr($jam_pulang_min, 0, 5) ?> WIB</strong>
                  </div>
                <?php else: ?>
                  <div>
                    <span class="badge text-bg-secondary">
                      <span>Belum Absen</span>
                    </span>
                  </div>
                  <div class="text-muted mt-2 small" style="font-size: 0.72rem;">
                    Belum Absen Masuk
                  </div>
                <?php endif; ?>
              </div>
            </div>
          </div>
        </div>

        <div class="d-flex flex-column gap-3 mt-2">
          <form method="post" action="<?= url('absensi/masuk.php') ?>" class="w-100">
            <?= csrf_field() ?>
            <button class="btn btn-primary w-100 py-3" <?= $a ? 'disabled' : '' ?>>
              <?= icon('check', '', 18) ?>
              <span>Absen Masuk</span>
            </button>
          </form>
          <form method="post" action="<?= url('absensi/pulang.php') ?>" class="w-100" id="form-pulang">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-dark w-100 py-3 d-inline-flex align-items-center justify-content-center gap-2" id="btn-pulang" <?= !$bisa_pulang ? 'disabled' : '' ?>>
              <?= icon('arrow-right', '', 18) ?>
              <span>Absen Pulang</span>
            </button>
            <?php if ($a && empty($a['jam_pulang'])): ?>
              <?php if (!$sudah_waktu_pulang): ?>
                <div class="absen-notice-box d-flex flex-column text-center p-3 mt-2" style="border-radius: 16px !important;">
                  <div class="d-flex align-items-center justify-content-center gap-2 mb-1">
                    <?= icon('hourglass', 'text-warning flex-shrink-0', 16) ?>
                    <span class="fw-semibold text-dark">Belum Jam Pulang Resmi (<?= substr($jam_pulang_min, 0, 5) ?> WIB)</span>
                  </div>
                  <div class="small text-danger fw-bold">
                    Kekurangan waktu: <span id="live-kurang"><?= e($kurang_waktu_sekarang) ?></span>
                  </div>
                  <div class="small text-muted mt-1" style="font-size: 0.72rem;">
                    Anda tetap dapat menekan tombol <strong>Absen Pulang</strong> sekarang dengan catatan pulang lebih awal.
                  </div>
                </div>
              <?php else: ?>
                <div class="text-center mt-2 small text-success fw-semibold">
                  <?= icon('check-circle', 'text-success me-1', 14) ?> Jam kerja resmi telah selesai (<?= substr($jam_pulang_min, 0, 5) ?> WIB). Silakan absen pulang.
                </div>
              <?php endif; ?>
            <?php endif; ?>
          </form>
        </div>
      </div>
    </div>
  </div>

  <!-- Kartu Riwayat Absensi -->
  <div class="col-lg-7">
    <div class="card h-100">
      <div class="card-body">
        <div class="d-flex align-items-center justify-content-between mb-4">
          <div>
            <span class="badge text-bg-warning mb-3">LOG KEHADIRAN</span>
            <h2 class="h5 mb-0">Riwayat 10 Hari Terakhir</h2>
          </div>
          <span class="pill-badge pill-badge-outline-blue d-none d-sm-inline-flex">Terverifikasi</span>
        </div>

        <div class="table-custom-wrapper">
          <div class="table-responsive">
            <table class="table align-middle">
              <thead>
                <tr>
                  <th>Tanggal</th>
                  <th>Jam Masuk</th>
                  <th>Jam Pulang</th>
                  <th class="text-center">Status</th>
                </tr>
              </thead>
              <tbody>
                <?php if (!$riwayat): ?>
                  <tr>
                    <td colspan="4" class="text-center text-muted py-5">Belum ada riwayat absensi tercatat.</td>
                  </tr>
                <?php endif; ?>
                <?php foreach ($riwayat as $r): ?>
                  <tr>
                    <td class="fw-semibold"><?= e(tanggal_indo($r['tanggal'])) ?></td>
                    <td class="font-monospace fw-bold <?= ($r['status'] === 'Terlambat') ? 'text-danger' : 'text-blue' ?>">
                      <div><?= e(jam_detik($r['jam_masuk'])) ?></div>
                      <?php if ($r['status'] === 'Terlambat'): ?>
                        <?php $dur_telat = durasi_keterlambatan($r['jam_masuk'], $batas_masuk); ?>
                        <div class="small text-danger fw-semibold mt-1" style="font-size: 0.72rem; line-height: 1.2;">
                          <?= icon('warning', 'text-warning me-1', 11) ?> Telat <?= e($dur_telat) ?>
                        </div>
                      <?php endif; ?>
                    </td>
                    <td class="font-monospace fw-bold text-blue">
                      <div><?= e(jam_detik($r['jam_pulang'])) ?></div>
                      <?php if (!empty($r['jam_pulang'])): ?>
                        <?php $dur_pulang = durasi_pulang_cepat($r['jam_pulang'], $jam_pulang_min); ?>
                        <?php if ($dur_pulang !== ''): ?>
                          <div class="small text-warning fw-semibold mt-1" style="font-size: 0.72rem; line-height: 1.2;">
                            <?= icon('warning', 'text-warning me-1', 11) ?> Kurang <?= e($dur_pulang) ?>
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
  </div>
</div>

<script>
// Jam berjalan & live ticker kekurangan waktu
(function(){
  var el = document.getElementById('clock');
  var liveKurang = document.getElementById('live-kurang');
  var targetTime = '<?= substr($jam_pulang_min, 0, 8) ?>';
  var targetParts = targetTime.split(':').map(Number);
  var targetSecs = targetParts[0]*3600 + (targetParts[1]||0)*60 + (targetParts[2]||0);

  if (el) {
    var p = el.textContent.split(':').map(Number);
    var t = p[0]*3600 + p[1]*60 + p[2];
    setInterval(function(){
      t = (t+1) % 86400;
      var h = Math.floor(t/3600), m = Math.floor(t%3600/60), s = t%60;
      el.textContent = [h,m,s].map(function(n){ return String(n).padStart(2,'0'); }).join(':');

      if (liveKurang) {
        var diff = targetSecs - t;
        if (diff > 0) {
          var jh = Math.floor(diff/3600);
          var jm = Math.floor((diff%3600)/60);
          var js = diff%60;
          var str = [];
          if (jh > 0) str.push(jh + ' jam');
          if (jm > 0) str.push(jm + ' menit');
          if (js > 0 || str.length === 0) str.push(js + ' detik');
          liveKurang.textContent = str.join(' ');
        } else {
          liveKurang.textContent = '0 detik (Waktu kerja selesai)';
        }
      }
    }, 1000);
  }

  var formPulang = document.getElementById('form-pulang');
  if (formPulang) {
    formPulang.addEventListener('submit', function(e){
      var isEarly = <?= (!$sudah_waktu_pulang && $a && empty($a['jam_pulang'])) ? 'true' : 'false' ?>;
      if (isEarly) {
        var strKurang = liveKurang ? liveKurang.textContent : 'beberapa saat';
        var ok = confirm(
          "PERHATIAN: PULANG LEBIH AWAL\n\n" +
          "Jam pulang kerja resmi adalah pukul <?= substr($jam_pulang_min, 0, 5) ?> WIB.\n" +
          "Jika Anda absen pulang saat ini, terdapat kekurangan waktu:\n" +
          "⏱️ " + strKurang + "\n\n" +
          "Apakah Anda yakin ingin tetap melakukan absen pulang sekarang?"
        );
        if (!ok) {
          e.preventDefault();
          return false;
        }
      }
    });
  }
})();
</script>

<?php require __DIR__ . '/../includes/footer.php'; ?>
