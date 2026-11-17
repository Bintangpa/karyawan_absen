<?php
// Halaman uji Fonnte (khusus admin): kirim 1 pesan dan lihat response API.
require_once __DIR__ . '/../includes/helpers.php';
require_admin();

$hasil = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $hasil = kirimWA(trim($_POST['nomor'] ?? ''), trim($_POST['pesan'] ?? ''));
}
$judul = 'Uji WhatsApp';
require __DIR__ . '/../includes/header.php';
?>

<div class="hero-section mb-5">
  <div class="hero-badge-wrap d-flex flex-wrap align-items-center justify-content-between gap-3">
    <span class="pill-badge pill-badge-lime">GATEWAY TESTING</span>
    <span class="pill-badge pill-badge-outline-lime">FONNTE API</span>
  </div>
  <h1 class="hero-title">
    UJI KIRIM <span class="title-pill">WHATSAPP</span>
  </h1>
  <p class="hero-subtitle">
    Validasi koneksi WhatsApp Gateway Fonnte dan periksa format response server.
  </p>
</div>

<div class="form-narrow">
  <div class="card">
    <div class="card-body">
      <div class="mb-4">
        <span class="badge text-bg-warning mb-3">TESTING TOOL</span>
        <h2 class="h4 mb-0">Kirim Pesan Uji Coba</h2>
      </div>

      <form method="post">
        <?= csrf_field() ?>
        <div class="mb-4">
          <label class="form-label" for="test-nomor">Nomor Tujuan WhatsApp</label>
          <input type="tel" id="test-nomor" class="form-control" name="nomor" placeholder="Contoh: 08123456789" required>
        </div>
        <div class="mb-4 pb-2">
          <label class="form-label" for="test-pesan">Isi Pesan</label>
          <textarea id="test-pesan" class="form-control" name="pesan" rows="4" style="line-height: 1.6;" required>Test API WhatsApp Gateway dari Sistem Karyawan</textarea>
        </div>
        <button type="submit" class="btn btn-primary w-100 py-3 mb-4 d-inline-flex align-items-center justify-content-center gap-2">
          <?= icon('send', '', 16) ?>
          <span>Kirim Pesan Test</span>
        </button>
      </form>

      <?php if ($hasil): ?>
        <hr class="my-4">
        <div class="alert alert-<?= $hasil['status'] ? 'success' : 'danger' ?> mb-4 d-flex align-items-center gap-3">
          <?= icon($hasil['status'] ? 'check-circle' : 'x-circle', 'flex-shrink-0', 22) ?>
          <div>
            <div class="fw-bold mb-1">Status Pengiriman: <?= $hasil['status'] ? 'BERHASIL' : 'GAGAL' ?></div>
            <div>Keterangan: <?= e($hasil['reason']) ?></div>
          </div>
        </div>

        <div>
          <div class="form-label mb-2">Raw API Response (JSON):</div>
          <pre class="p-3 rounded-4 bg-light border font-monospace small mb-0" style="max-height: 250px; overflow-y: auto; line-height: 1.5;"><?= e(json_encode($hasil['raw'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) ?></pre>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
