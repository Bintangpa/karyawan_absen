<?php
require_once __DIR__ . '/../includes/helpers.php';
require_admin();

$err = [];
$old = ['nik'=>'','nama'=>'','jabatan'=>'','no_hp'=>'','email'=>'','alamat'=>'','role'=>'karyawan'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach ($old as $k => $_) $old[$k] = trim($_POST[$k] ?? '');
    $pass = $_POST['password'] ?? '';
    if (!in_array($old['role'], ['admin','karyawan'], true)) $old['role'] = 'karyawan';

    foreach (['nik'=>'NIK','nama'=>'Nama','jabatan'=>'Jabatan','no_hp'=>'Nomor WhatsApp','email'=>'Email'] as $k => $l)
        if ($old[$k] === '') $err[] = "$l wajib diisi.";
    if (strlen($pass) < 6) $err[] = 'Password minimal 6 karakter.';
    $hp = normalisasiNomor($old['no_hp']);
    if ($old['no_hp'] !== '' && !preg_match('/^628\d{8,12}$/', $hp)) $err[] = 'Nomor WhatsApp tidak valid.';
    if ($old['email'] !== '' && !filter_var($old['email'], FILTER_VALIDATE_EMAIL)) $err[] = 'Format email tidak valid.';

    if (!$err) {
        $s = $pdo->prepare('SELECT COUNT(*) FROM karyawan WHERE nik = ?'); $s->execute([$old['nik']]);
        if ($s->fetchColumn() > 0) $err[] = 'NIK sudah terdaftar.';
        $s = $pdo->prepare('SELECT COUNT(*) FROM karyawan WHERE email = ?'); $s->execute([$old['email']]);
        if ($s->fetchColumn() > 0) $err[] = 'Email sudah terdaftar.';
        $s = $pdo->prepare('SELECT COUNT(*) FROM karyawan WHERE no_hp = ?'); $s->execute([$hp]);
        if ($s->fetchColumn() > 0) $err[] = 'Nomor WhatsApp sudah terdaftar.';
    }
    if (!$err) {
        $s = $pdo->prepare('INSERT INTO karyawan (nik,nama,jabatan,no_hp,email,password,alamat,role) VALUES (?,?,?,?,?,?,?,?)');
        $s->execute([$old['nik'], $old['nama'], $old['jabatan'], $hp, $old['email'],
                     password_hash($pass, PASSWORD_DEFAULT), $old['alamat'] ?: null, $old['role']]);
        kirimWA($hp, "REGISTRASI BERHASIL\n\nHalo {$old['nama']},\nAkun karyawan Anda telah dibuat oleh administrator.\n\nNIK : {$old['nik']}\nJabatan : {$old['jabatan']}\n\nSilakan login ke sistem. Terima kasih.");
        flash('success', 'Karyawan berhasil ditambahkan.');
        redirect('karyawan/index.php');
    }
}
$judul = 'Tambah Karyawan';
require __DIR__ . '/../includes/header.php';
?>

<div class="hero-section mb-5">
  <div class="hero-badge-wrap d-flex flex-wrap align-items-center justify-content-between gap-3">
    <span class="pill-badge pill-badge-lime">ADMINISTRASI</span>
    <a href="<?= url('karyawan/index.php') ?>" class="btn btn-sm btn-outline-light d-inline-flex align-items-center gap-1">
      <?= icon('arrow-left', '', 14) ?>
      <span>Kembali ke Data</span>
    </a>
  </div>
  <h1 class="hero-title">
    TAMBAH <span class="title-pill">KARYAWAN</span> BARU
  </h1>
  <p class="hero-subtitle">
    Input data lengkap karyawan untuk menambahkan akun ke sistem.
  </p>
</div>

<div class="form-narrow">
  <div class="card">
    <div class="card-body">
      <div class="mb-4">
        <span class="badge text-bg-warning mb-3">DATA BARU</span>
        <h2 class="h4 mb-0">Formulir Karyawan</h2>
      </div>

      <?php if ($err): ?>
        <div class="alert alert-danger mb-4 d-flex align-items-start gap-3">
          <?= icon('warning', 'text-danger flex-shrink-0 mt-1', 20) ?>
          <div>
            <div class="fw-bold mb-2">Mohon perbaiki data berikut:</div>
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
            <label class="form-label" for="add-nik">NIK</label>
            <input type="text" id="add-nik" class="form-control" name="nik" placeholder="KRY-001" value="<?= e($old['nik']) ?>" required>
          </div>
          <div class="col-md-6">
            <label class="form-label" for="add-nama">Nama Lengkap</label>
            <input type="text" id="add-nama" class="form-control" name="nama" placeholder="Nama lengkap" value="<?= e($old['nama']) ?>" required>
          </div>
          <div class="col-md-6">
            <label class="form-label" for="add-jabatan">Jabatan</label>
            <input type="text" id="add-jabatan" class="form-control" name="jabatan" placeholder="Posisi jabatan" value="<?= e($old['jabatan']) ?>" required>
          </div>
          <div class="col-md-6">
            <label class="form-label" for="add-hp">Nomor WhatsApp</label>
            <input type="tel" id="add-hp" class="form-control" name="no_hp" placeholder="08123456789" value="<?= e($old['no_hp']) ?>" required>
          </div>
          <div class="col-12">
            <label class="form-label" for="add-email">Email</label>
            <input type="email" id="add-email" class="form-control" name="email" placeholder="nama@email.com" value="<?= e($old['email']) ?>" required>
          </div>
          <div class="col-12">
            <label class="form-label" for="add-alamat">Alamat Lengkap (opsional)</label>
            <input type="text" id="add-alamat" class="form-control" name="alamat" placeholder="Alamat domisili" value="<?= e($old['alamat']) ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label" for="add-role">Hak Akses (Role)</label>
            <select id="add-role" class="form-select" name="role">
              <option value="karyawan" <?= $old['role']==='karyawan'?'selected':'' ?>>Karyawan</option>
              <option value="admin" <?= $old['role']==='admin'?'selected':'' ?>>Admin</option>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label" for="add-pass">Password</label>
            <input type="password" id="add-pass" class="form-control" name="password" placeholder="Minimal 6 karakter" required>
          </div>
        </div>

        <div class="d-flex flex-wrap gap-3 mt-4 pt-3">
          <button type="submit" class="btn btn-primary flex-grow-1 py-3 d-inline-flex align-items-center justify-content-center gap-2">
            <?= icon('check', '', 18) ?>
            <span>Simpan Karyawan</span>
          </button>
          <a class="btn btn-outline-secondary py-3 px-4" href="<?= url('karyawan/index.php') ?>">Batal</a>
        </div>
      </form>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
