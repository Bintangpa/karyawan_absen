<?php
require_once __DIR__ . '/../includes/helpers.php';
require_admin();

$valid = fn($d) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && strtotime($d) !== false;
$dari   = $_GET['dari']   ?? date('Y-m-d');
$sampai = $_GET['sampai'] ?? $dari;
if (!$valid($dari))   $dari = date('Y-m-d');
if (!$valid($sampai)) $sampai = $dari;
if ($sampai < $dari)  [$dari, $sampai] = [$sampai, $dari];

$s = $pdo->prepare('SELECT k.nama, k.nik, a.tanggal, a.jam_masuk, a.jam_pulang, a.status
                    FROM absensi a JOIN karyawan k ON k.id = a.id_karyawan
                    WHERE a.tanggal BETWEEN ? AND ? ORDER BY a.tanggal DESC, k.nama');
$s->execute([$dari, $sampai]);
$rows = $s->fetchAll();

$rekap = [];
foreach ($rows as $r) $rekap[$r['status']] = ($rekap[$r['status']] ?? 0) + 1;
$batas_masuk = jam_batas_masuk();
$jam_pulang_resmi = jam_mulai_pulang();

$judul = 'Laporan Absensi';
require __DIR__ . '/../includes/header.php';
?>

<div class="hero-section mb-5 no-print">
  <div class="hero-badge-wrap d-flex flex-wrap align-items-center justify-content-between gap-3">
    <span class="pill-badge pill-badge-lime">REKAPITULASI DATA</span>
    <span class="pill-badge pill-badge-outline-lime">Periode: <?= e(date('d/m/Y', strtotime($dari))) ?> - <?= e(date('d/m/Y', strtotime($sampai))) ?></span>
  </div>
  <h1 class="hero-title">
    LAPORAN <span class="title-pill">ABSENSI</span> KARYAWAN
  </h1>
  <p class="hero-subtitle">
    Filter dan cetak riwayat absensi seluruh karyawan berdasarkan rentang tanggal yang dipilih.
  </p>
</div>

<!-- Form Filter & Cetak -->
<div class="card mb-5 no-print">
  <div class="card-body">
    <form class="row g-4 align-items-end" method="get">
      <div class="col-md-4">
        <label class="form-label" for="filter-dari">Dari Tanggal</label>
        <input type="date" id="filter-dari" class="form-control" name="dari" value="<?= e($dari) ?>">
      </div>
      <div class="col-md-4">
        <label class="form-label" for="filter-sampai">Sampai Tanggal</label>
        <input type="date" id="filter-sampai" class="form-control" name="sampai" value="<?= e($sampai) ?>">
      </div>
      <div class="col-md-4 d-flex gap-3">
        <button type="submit" class="btn btn-primary flex-grow-1 d-inline-flex align-items-center justify-content-center gap-2">
          <?= icon('funnel', '', 16) ?>
          <span>Tampilkan</span>
        </button>
        <button type="button" class="btn btn-outline-secondary d-inline-flex align-items-center justify-content-center gap-2" onclick="window.print()">
          <?= icon('printer', '', 16) ?>
          <span>Cetak / PDF</span>
        </button>
      </div>
    </form>
  </div>
</div>

<!-- Header Cetak Khusus Print -->
<div class="d-none d-print-block mb-4 text-center">
  <h2 class="h3 fw-bold mb-1">LAPORAN ABSENSI KARYAWAN</h2>
  <p class="text-muted small">Periode: <?= e(tanggal_indo($dari)) ?> s/d <?= e(tanggal_indo($sampai)) ?></p>
  <hr>
</div>

<!-- Ringkasan Rekap Status -->
<?php if ($rekap): ?>
<div class="d-flex flex-wrap gap-3 mb-4 no-print">
  <?php foreach ($rekap as $st => $n): ?>
    <div class="pill-badge pill-badge-lime">
      <span class="me-2"><?= e($st) ?>:</span>
      <strong><?= $n ?></strong>
    </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<!-- Tabel Laporan -->
<div class="card">
  <div class="card-body p-0">
    <div class="table-custom-wrapper border-0">
      <div class="table-responsive">
        <table class="table align-middle">
          <thead>
            <tr>
              <th style="width: 70px;">No</th>
              <th>Nama Karyawan</th>
              <th>NIK</th>
              <th>Tanggal</th>
              <th>Jam Masuk</th>
              <th>Jam Pulang</th>
              <th class="text-center">Status</th>
            </tr>
          </thead>
          <tbody>
            <?php if (!$rows): ?>
              <tr>
                <td colspan="7" class="text-center text-muted py-5">Tidak ada data absensi pada rentang tanggal ini.</td>
              </tr>
            <?php endif; ?>
            <?php foreach ($rows as $i => $r): ?>
              <tr>
                <td class="text-muted fw-bold"><?= $i + 1 ?></td>
                <td class="fw-bold"><?= e($r['nama']) ?></td>
                <td class="font-monospace text-muted"><?= e($r['nik']) ?></td>
                <td class="fw-semibold"><?= e(date('d/m/Y', strtotime($r['tanggal']))) ?></td>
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
                    <?php $kurang_pulang = durasi_pulang_cepat($r['jam_pulang'], $jam_pulang_resmi); ?>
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
