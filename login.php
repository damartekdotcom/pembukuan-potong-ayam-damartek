<?php
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/layout.php';

if (pengguna()) ke('index.php');

$salah = '';
if (is_post()) {
    cek_token();
    $username = trim((string) ($_POST['username'] ?? ''));
    $sandi = (string) ($_POST['sandi'] ?? '');
    // Batasi percobaan: tunggu 30 detik setelah 5 kali salah
    $gagal = $_SESSION['gagal_login'] ?? ['n' => 0, 't' => 0];
    if ($gagal['n'] >= 5 && time() - $gagal['t'] < 30) {
        $salah = 'Terlalu banyak percobaan. Tunggu 30 detik lalu coba lagi.';
    } else {
        $u = satu('SELECT * FROM pengguna WHERE username = ? AND aktif = 1', [$username]);
        if ($u && password_verify($sandi, $u['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['uid'] = (int) $u['id'];
            unset($_SESSION['gagal_login']);
            q('UPDATE pengguna SET terakhir_login = ? WHERE id = ?', [date('Y-m-d H:i:s'), $u['id']]);
            ke('index.php');
        }
        $_SESSION['gagal_login'] = ['n' => $gagal['n'] + 1, 't' => time()];
        $salah = 'Username atau sandi salah.';
    }
}

kepala('Masuk');
?>
<div class="row justify-content-center align-items-center halaman-login">
  <div class="col-12 col-sm-8 col-md-5 col-lg-4">
    <div class="text-center mb-3">
      <i class="bi bi-egg-fried display-4 text-utama"></i>
      <h1 class="h4 mt-2"><?= e(cfg('nama_usaha')) ?></h1>
      <p class="text-secondary small">Pembukuan kulakan, potong, jual, busuk/susut, untung rugi</p>
    </div>
    <div class="card kartu"><div class="card-body p-4">
      <?php if ($salah): ?><div class="alert alert-danger py-2"><?= e($salah) ?></div><?php endif; ?>
      <form method="post" autocomplete="on">
        <?= field_token() ?>
        <label class="form-label">Username</label>
        <input class="form-control form-control-lg mb-3" name="username" autocomplete="username" required autofocus value="<?= e($_POST['username'] ?? '') ?>">
        <label class="form-label">Sandi</label>
        <input class="form-control form-control-lg mb-4" type="password" name="sandi" autocomplete="current-password" required>
        <button class="btn btn-utama btn-lg w-100"><i class="bi bi-box-arrow-in-right me-1"></i>Masuk</button>
      </form>
    </div></div>
  </div>
</div>
<?php kaki();
