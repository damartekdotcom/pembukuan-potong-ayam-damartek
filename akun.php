<?php
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/layout.php';
$u = wajib_login();

if (is_post()) {
    cek_token();
    $lama = (string) ($_POST['lama'] ?? '');
    $baru = (string) ($_POST['baru'] ?? '');
    $ulang = (string) ($_POST['ulang'] ?? '');
    $hash = nilai('SELECT password_hash FROM pengguna WHERE id = ?', [$u['id']]);
    if (!password_verify($lama, (string) $hash)) {
        pesan('Sandi lama salah.', 'danger');
    } elseif (strlen($baru) < 8) {
        pesan('Sandi baru minimal 8 karakter.', 'danger');
    } elseif ($baru !== $ulang) {
        pesan('Ulangi sandi baru tidak sama.', 'danger');
    } elseif ($baru === $lama) {
        pesan('Sandi baru harus berbeda dari sandi lama.', 'danger');
    } else {
        q('UPDATE pengguna SET password_hash = ?, harus_ganti_sandi = 0 WHERE id = ?', [password_hash($baru, PASSWORD_DEFAULT), $u['id']]);
        pesan('Sandi sudah diganti.');
        ke('index.php');
    }
    ke('akun.php');
}

kepala('Ganti sandi');
?>
<div class="row justify-content-center"><div class="col-md-6 col-lg-5">
  <h1 class="h4 mb-3">Ganti sandi</h1>
  <div class="card kartu"><div class="card-body">
    <p class="small text-secondary">Masuk sebagai <b><?= e($u['username']) ?></b> (<?= e($u['peran']) ?>).</p>
    <form method="post">
      <?= field_token() ?>
      <label class="form-label">Sandi lama</label>
      <input class="form-control mb-3" type="password" name="lama" autocomplete="current-password" required>
      <label class="form-label">Sandi baru (minimal 8 karakter)</label>
      <input class="form-control mb-3" type="password" name="baru" autocomplete="new-password" minlength="8" required>
      <label class="form-label">Ulangi sandi baru</label>
      <input class="form-control mb-4" type="password" name="ulang" autocomplete="new-password" minlength="8" required>
      <button class="btn btn-utama w-100">Simpan sandi baru</button>
    </form>
  </div></div>
</div></div>
<?php kaki();
