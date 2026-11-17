<?php
require_once __DIR__ . '/../includes/helpers.php';
require_admin();

$q = trim($_GET['q'] ?? '');
if ($q !== '') {
    $s = $pdo->prepare('SELECT * FROM karyawan WHERE nama LIKE ? OR nik LIKE ? ORDER BY id DESC');
    $s->execute(["%$q%", "%$q%"]);
} else {
    $s = $pdo->query('SELECT * FROM karyawan ORDER BY id DESC');
}
$rows = $s->fetchAll();

$judul = 'Data Karyawan';
require __DIR__ . '/../includes/header.php';
?>

<div class="hero-section mb-5">
  <div class="hero-badge-wrap d-flex flex-wrap align-items-center justify-content-between gap-3">
    <span class="pill-badge pill-badge-lime">MANAJEMEN KARYAWAN</span>
    <a class="btn btn-lime d-inline-flex align-items-center gap-2" href="<?= url('karyawan/tambah.php') ?>">
      <?= icon('plus', '', 14) ?>
      <span>Tambah Karyawan</span>
    </a>
  </div>
  <h1 class="hero-title">
    DATA <span class="title-pill">KARYAWAN</span> PERUSAHAAN
  </h1>
  <p class="hero-subtitle">
    Kelola seluruh direktori karyawan, penempatan jabatan, nomor kontak WhatsApp, dan hak akses.
  </p>
</div>

<!-- Pencarian dan Filter -->
<div class="card mb-5">
  <div class="card-body">
    <form method="get" class="row g-3 align-items-center">
      <div class="col-md-6 col-lg-5">
        <div class="input-group">
          <input type="text" class="form-control" name="q" placeholder="Cari nama atau NIK..." value="<?= e($q) ?>">
          <button class="btn btn-electric d-inline-flex align-items-center gap-1" type="submit">
            <?= icon('search', '', 14) ?>
            <span>Cari</span>
          </button>
        </div>
      </div>
      <?php if ($q !== ''): ?>
        <div class="col-auto">
          <a href="<?= url('karyawan/index.php') ?>" class="btn btn-outline-secondary">Reset Pencarian</a>
        </div>
      <?php endif; ?>
    </form>
  </div>
</div>

<!-- Tabel Karyawan -->
<div class="card">
  <div class="card-body p-0">
    <div class="table-custom-wrapper border-0">
      <div class="table-responsive">
        <table class="table align-middle">
          <thead>
            <tr>
              <th style="width: 70px;">No</th>
              <th>NIK</th>
              <th>Nama Lengkap</th>
              <th>Jabatan</th>
              <th>No. WhatsApp</th>
              <th class="text-center">Role</th>
              <th class="text-end" style="min-width: 170px;">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if (!$rows): ?>
              <tr>
                <td colspan="7" class="text-center text-muted py-5">Belum ada data karyawan yang cocok.</td>
              </tr>
            <?php endif; ?>
            <?php foreach ($rows as $i => $r): ?>
              <tr>
                <td class="text-muted fw-bold"><?= $i + 1 ?></td>
                <td class="font-monospace fw-bold text-blue"><?= e($r['nik']) ?></td>
                <td class="fw-bold"><?= e($r['nama']) ?></td>
                <td><span class="badge text-bg-secondary"><?= e($r['jabatan']) ?></span></td>
                <td class="font-monospace"><?= e($r['no_hp']) ?></td>
                <td class="text-center">
                  <?php if ($r['role'] === 'admin'): ?>
                    <span class="badge text-bg-warning">Admin</span>
                  <?php else: ?>
                    <span class="badge text-bg-info">Karyawan</span>
                  <?php endif; ?>
                </td>
                <td class="text-end text-nowrap">
                  <a class="btn btn-sm btn-outline-primary me-2 d-inline-flex align-items-center gap-1" href="<?= url('karyawan/edit.php?id=' . $r['id']) ?>">
                    <?= icon('edit', '', 13) ?>
                    <span>Edit</span>
                  </a>
                  <?php if ($r['id'] != $_SESSION['user']['id']): ?>
                    <form class="d-inline" method="post" action="<?= url('karyawan/hapus.php') ?>"
                          onsubmit="return confirm('Hapus <?= e(addslashes($r['nama'])) ?>? Data absensinya juga akan terhapus.');">
                      <?= csrf_field() ?>
                      <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                      <button class="btn btn-sm btn-outline-danger d-inline-flex align-items-center gap-1">
                        <?= icon('trash', '', 13) ?>
                        <span>Hapus</span>
                      </button>
                    </form>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
