<?php
require_once __DIR__ . '/helpers.php';
$u = $_SESSION['user'] ?? null;
$judul = $judul ?? APP_NAME;
$flash = $_SESSION['flash'] ?? null; unset($_SESSION['flash']);
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($judul) ?> | <?= e(APP_NAME) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="<?= url('assets/style.css') ?>" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg app-nav navbar-dark">
  <div class="container">
    <a class="navbar-brand" href="<?= url('index.php') ?>">
      <span><?= e(APP_NAME) ?></span>
      <span class="brand-badge">PRO</span>
    </a>
    <?php if ($u): ?>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menu" aria-label="Menu">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="menu">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0 ms-lg-4 gap-lg-2">
        <?php if ($u['role'] === 'admin'): ?>
          <li class="nav-item"><a class="nav-link <?= strpos($_SERVER['REQUEST_URI'] ?? '', '/admin/index.php') !== false ? 'active' : '' ?>" href="<?= url('admin/index.php') ?>">Dashboard</a></li>
          <li class="nav-item"><a class="nav-link <?= strpos($_SERVER['REQUEST_URI'] ?? '', '/karyawan/') !== false ? 'active' : '' ?>" href="<?= url('karyawan/index.php') ?>">Karyawan</a></li>
        <?php endif; ?>
        <li class="nav-item"><a class="nav-link <?= strpos($_SERVER['REQUEST_URI'] ?? '', '/absensi/') !== false ? 'active' : '' ?>" href="<?= url('absensi/index.php') ?>">Absensi</a></li>
        <?php if ($u['role'] === 'admin'): ?>
          <li class="nav-item"><a class="nav-link <?= strpos($_SERVER['REQUEST_URI'] ?? '', '/admin/laporan.php') !== false ? 'active' : '' ?>" href="<?= url('admin/laporan.php') ?>">Laporan</a></li>
          <li class="nav-item"><a class="nav-link <?= strpos($_SERVER['REQUEST_URI'] ?? '', '/admin/pengaturan.php') !== false ? 'active' : '' ?>" href="<?= url('admin/pengaturan.php') ?>">Pengaturan</a></li>
          <li class="nav-item"><a class="nav-link <?= strpos($_SERVER['REQUEST_URI'] ?? '', '/api/test.php') !== false ? 'active' : '' ?>" href="<?= url('api/test.php') ?>">Uji WA</a></li>
        <?php endif; ?>
      </ul>
      <div class="d-flex flex-wrap align-items-center gap-3 mt-3 mt-lg-0">
        <span class="nav-user-pill">
          <span><?= e($u['nama']) ?></span>
          <span class="nav-user-role"><?= e($u['role']) ?></span>
        </span>
        <a class="btn btn-sm btn-outline-light" href="<?= url('auth/logout.php') ?>">Logout</a>
      </div>
    </div>
    <?php endif; ?>
  </div>
</nav>
<main class="container py-4 py-md-5 flex-grow-1">
<?php if ($flash): ?>
  <?php
    $fmap = [
      'success' => 'check-circle',
      'danger'  => 'warning',
      'warning' => 'warning',
      'info'    => 'info-circle',
    ];
    $ficon = $fmap[$flash[0]] ?? 'info-circle';
  ?>
  <div class="alert alert-<?= e($flash[0]) ?> alert-dismissible fade show mb-4 d-flex align-items-center gap-3" role="alert">
    <?= icon($ficon, 'flex-shrink-0', 20) ?>
    <div class="flex-grow-1"><?= e($flash[1]) ?></div>
    <button type="button" class="btn-close ms-2" data-bs-dismiss="alert" aria-label="Tutup"></button>
  </div>
<?php endif; ?>
