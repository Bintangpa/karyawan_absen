<?php
require_once __DIR__ . '/../includes/helpers.php';
require_admin();

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$s = $pdo->prepare('SELECT * FROM karyawan WHERE id = ?'); $s->execute([$id]);
$k = $s->fetch();
if (!$k) { flash('danger', 'Data karyawan tidak ditemukan.'); redirect('karyawan/index.php'); }

$err = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $new = [];
    foreach (['nik','nama','jabatan','no_hp','email','alamat'] as $f) $new[$f] = trim($_POST[$f] ?? '');
    $role = in_array($_POST['role'] ?? '', ['admin','karyawan'], true) ? $_POST['role'] : $k['role'];
    $pass = $_POST['password'] ?? '';

    foreach (['nik'=>'NIK','nama'=>'Nama','jabatan'=>'Jabatan','no_hp'=>'Nomor WhatsApp','email'=>'Email'] as $f => $l)
        if ($new[$f] === '') $err[] = "$l wajib diisi.";
    $hp = normalisasiNomor($new['no_hp']);
    if ($new['no_hp'] !== '' && !preg_match('/^628\d{8,12}$/', $hp)) $err[] = 'Nomor WhatsApp tidak valid.';
    if ($new['email'] !== '' && !filter_var($new['email'], FILTER_VALIDATE_EMAIL)) $err[] = 'Format email tidak valid.';
    if ($pass !== '' && strlen($pass) < 6) $err[] = 'Password baru minimal 6 karakter.';
    if ($id == $_SESSION['user']['id'] && $role !== 'admin') $err[] = 'Anda tidak bisa menurunkan role akun sendiri.';

    if (!$err) {
        $s = $pdo->prepare('SELECT COUNT(*) FROM karyawan WHERE (nik = ? OR email = ? OR no_hp = ?) AND id <> ?');
        $s->execute([$new['nik'], $new['email'], $hp, $id]);
        if ($s->fetchColumn() > 0) $err[] = 'NIK, email, atau nomor WhatsApp sudah dipakai karyawan lain.';
    }
    if (!$err) {
        $sql = 'UPDATE karyawan SET nik=?, nama=?, jabatan=?, no_hp=?, email=?, alamat=?, role=?';
        $par = [$new['nik'], $new['nama'], $new['jabatan'], $hp, $new['email'], $new['alamat'] ?: null, $role];
        if ($pass !== '') { $sql .= ', password=?'; $par[] = password_hash($pass, PASSWORD_DEFAULT); }
        $sql .= ' WHERE id=?'; $par[] = $id;
        $pdo->prepare($sql)->execute($par);

        $wa = kirimWA($hp,
            "PEMBARUAN DATA\n\nHalo {$new['nama']},\nData karyawan Anda telah diperbarui oleh administrator.\n\nData terbaru:\n".
            "Jabatan : {$new['jabatan']}\nNo. HP : $hp\nEmail : {$new['email']}\n\n".
            "Jika perubahan ini tidak Anda lakukan,\nsilakan hubungi administrator.");
        flash($wa['status'] ? 'success' : 'warning',
              'Data berhasil diperbarui.' . ($wa['status'] ? ' Notifikasi WA terkirim.' : ' Notifikasi WA gagal: ' . $wa['reason']));
        redirect('karyawan/index.php');
    }
    $k = array_merge($k, $new, ['role' => $role]);
}
$judul = 'Edit Karyawan';
require __DIR__ . '/../includes/header.php';
?>

<div class="hero-section mb-5">
  <div class="hero-badge-wrap d-flex flex-wrap align-items-center justify-content-between gap-3">
    <span class="pill-badge pill-badge-lime">PERBARUI PROFIL</span>
    <a href="<?= url('karyawan/index.php') ?>" class="btn btn-sm btn-outline-light d-inline-flex align-items-center gap-1">
      <?= icon('arrow-left', '', 14) ?>
      <span>Kembali ke Data</span>
    </a>
  </div>
  <h1 class="hero-title">
    EDIT DATA <span class="title-pill">KARYAWAN</span>
  </h1>
  <p class="hero-subtitle">
    Perbarui data diri, nomor WhatsApp, jabatan, dan kredensial karyawan.
  </p>
</div>

<div class="form-narrow">
  <div class="card">
    <div class="card-body">
      <div class="mb-4">
        <span class="badge text-bg-warning mb-3">Karyawan #<?= (int)$k['id'] ?></span>
        <h2 class="h4 mb-0"><?= e($k['nama']) ?></h2>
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
        <input type="hidden" name="id" value="<?= (int)$k['id'] ?>">

        <div class="row g-4">
          <div class="col-md-6">
            <label class="form-label" for="edit-nik">NIK</label>
            <input type="text" id="edit-nik" class="form-control" name="nik" value="<?= e($k['nik']) ?>" required>
          </div>
          <div class="col-md-6">
            <label class="form-label" for="edit-nama">Nama Lengkap</label>
            <input type="text" id="edit-nama" class="form-control" name="nama" value="<?= e($k['nama']) ?>" required>
          </div>
          <div class="col-md-6">
            <label class="form-label" for="edit-jabatan">Jabatan</label>
            <input type="text" id="edit-jabatan" class="form-control" name="jabatan" value="<?= e($k['jabatan']) ?>" required>
          </div>
          <div class="col-md-6">
            <label class="form-label" for="edit-hp">Nomor WhatsApp</label>
            <input type="tel" id="edit-hp" class="form-control" name="no_hp" value="<?= e($k['no_hp']) ?>" required>
          </div>
          <div class="col-12">
            <label class="form-label" for="edit-email">Email</label>
            <input type="email" id="edit-email" class="form-control" name="email" value="<?= e($k['email']) ?>" required>
          </div>
          <div class="col-12">
            <label class="form-label" for="edit-alamat">Alamat Lengkap (opsional)</label>
            <input type="text" id="edit-alamat" class="form-control" name="alamat" value="<?= e($k['alamat']) ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label" for="edit-role">Hak Akses (Role)</label>
            <select id="edit-role" class="form-select" name="role">
              <option value="karyawan" <?= $k['role']==='karyawan'?'selected':'' ?>>Karyawan</option>
              <option value="admin" <?= $k['role']==='admin'?'selected':'' ?>>Admin</option>
            </select>
          </div>
          <div class="col-md-6">
            <label class="form-label" for="edit-pass">Password Baru</label>
            <input type="password" id="edit-pass" class="form-control" name="password" placeholder="Kosongkan jika tidak diubah">
          </div>
        </div>

        <div class="d-flex flex-wrap gap-3 mt-4 pt-3">
          <button type="submit" class="btn btn-primary flex-grow-1 py-3 d-inline-flex align-items-center justify-content-center gap-2">
            <?= icon('check', '', 18) ?>
            <span>Simpan Perubahan</span>
          </button>
          <a class="btn btn-outline-secondary py-3 px-4" href="<?= url('karyawan/index.php') ?>">Batal</a>
        </div>
      </form>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
