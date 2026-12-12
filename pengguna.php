<?php
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/layout.php';
$saya = wajib_login(true); // hanya admin

if (is_post()) {
    cek_token();
    $aksi = $_POST['aksi'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);
    if ($aksi === 'tambah') {
        $nama = trim((string) ($_POST['nama'] ?? ''));
        $username = strtolower(trim((string) ($_POST['username'] ?? '')));
        $sandi = (string) ($_POST['sandi'] ?? '');
        $peran = ($_POST['peran'] ?? '') === 'admin' ? 'admin' : 'kasir';
        if ($nama === '' || !preg_match('/^[a-z0-9_.]{3,30}$/', $username)) pesan('Isi nama, dan username 3–30 huruf kecil/angka tanpa spasi.', 'danger');
        elseif (strlen($sandi) < 8) pesan('Sandi awal minimal 8 karakter.', 'danger');
        elseif (nilai('SELECT COUNT(*) FROM pengguna WHERE username = ?', [$username])) pesan('Username sudah dipakai.', 'danger');
        else {
            q('INSERT INTO pengguna (nama, username, password_hash, peran, aktif, harus_ganti_sandi) VALUES (?, ?, ?, ?, 1, 1)',
                [$nama, $username, password_hash($sandi, PASSWORD_DEFAULT), $peran]);
            pesan("Akun $username dibuat. Ia wajib mengganti sandi saat pertama masuk.");
        }
    } elseif ($aksi === 'reset' && $id !== (int) $saya['id']) {
        $sandi = (string) ($_POST['sandi'] ?? '');
        if (strlen($sandi) < 8) pesan('Sandi baru minimal 8 karakter.', 'danger');
        else { q('UPDATE pengguna SET password_hash = ?, harus_ganti_sandi = 1 WHERE id = ?', [password_hash($sandi, PASSWORD_DEFAULT), $id]); pesan('Sandi direset. Pengguna wajib menggantinya saat masuk.'); }
    } elseif ($aksi === 'aktif' && $id !== (int) $saya['id']) {
        q('UPDATE pengguna SET aktif = 1 - aktif WHERE id = ?', [$id]);
        pesan('Status akun diubah.');
    } elseif ($aksi === 'peran' && $id !== (int) $saya['id']) {
        q("UPDATE pengguna SET peran = CASE WHEN peran = 'admin' THEN 'kasir' ELSE 'admin' END WHERE id = ?", [$id]);
        pesan('Peran diubah.');
    }
    ke('pengguna.php');
}

$daftar = semua('SELECT * FROM pengguna ORDER BY peran, nama');
kepala('Pengguna', 'pengguna');
?>
<h1 class="h4 mb-1">Pengguna aplikasi</h1>
<p class="text-secondary small"><b>Admin</b> (pemilik): semua menu, laporan untung rugi, ubah dan hapus data, kelola pengguna.
<b>Kasir</b> (karyawan): catat kulakan, penjualan, busuk/susut dan biaya; tidak bisa melihat laba atau menghapus data.</p>
<div class="row g-3">
  <div class="col-lg-4">
    <form method="post" class="card kartu"><div class="card-body">
      <h2 class="h6">Tambah pengguna</h2>
      <?= field_token() ?><input type="hidden" name="aksi" value="tambah">
      <label class="form-label">Nama</label><input class="form-control mb-2" name="nama" required>
      <label class="form-label">Username</label><input class="form-control mb-2" name="username" pattern="[a-z0-9_.]{3,30}" autocapitalize="none" required>
      <label class="form-label">Sandi awal</label><input class="form-control mb-2" type="password" name="sandi" minlength="8" autocomplete="new-password" required>
      <label class="form-label">Peran</label><select class="form-select mb-3" name="peran"><option value="kasir">Kasir / karyawan</option><option value="admin">Admin / pemilik</option></select>
      <button class="btn btn-utama w-100"><i class="bi bi-person-plus me-1"></i>Buat akun</button>
    </div></form>
  </div>
  <div class="col-lg-8"><div class="card kartu"><div class="table-responsive"><table class="table mb-0">
    <thead><tr><th>Nama</th><th>Peran</th><th>Terakhir masuk</th><th></th></tr></thead>
    <tbody><?php foreach ($daftar as $p): $diri = (int) $p['id'] === (int) $saya['id']; ?>
      <tr class="<?= $p['aktif'] ? '' : 'text-secondary' ?>">
        <td class="fw-semibold"><?= e($p['nama']) ?><div class="small text-secondary fw-normal">@<?= e($p['username']) ?><?= $p['aktif'] ? '' : ' · nonaktif' ?><?= $p['harus_ganti_sandi'] ? ' · belum ganti sandi' : '' ?></div></td>
        <td><span class="badge <?= $p['peran'] === 'admin' ? 'text-bg-dark' : 'text-bg-secondary' ?>"><?= e($p['peran']) ?></span></td>
        <td class="small"><?= $p['terakhir_login'] ? e(date('d/m/Y H:i', strtotime($p['terakhir_login']))) : '-' ?></td>
        <td class="text-end">
          <?php if (!$diri): ?>
          <div class="d-flex flex-wrap gap-1 justify-content-end">
            <form method="post"><?= field_token() ?><input type="hidden" name="aksi" value="peran"><input type="hidden" name="id" value="<?= $p['id'] ?>"><button class="btn btn-sm btn-outline-secondary">Jadikan <?= $p['peran'] === 'admin' ? 'kasir' : 'admin' ?></button></form>
            <form method="post"><?= field_token() ?><input type="hidden" name="aksi" value="aktif"><input type="hidden" name="id" value="<?= $p['id'] ?>"><button class="btn btn-sm btn-outline-<?= $p['aktif'] ? 'danger' : 'success' ?>"><?= $p['aktif'] ? 'Nonaktifkan' : 'Aktifkan' ?></button></form>
            <form method="post" class="d-flex gap-1"><?= field_token() ?><input type="hidden" name="aksi" value="reset"><input type="hidden" name="id" value="<?= $p['id'] ?>"><input type="password" name="sandi" class="form-control form-control-sm" style="width:8rem" placeholder="sandi baru" minlength="8" autocomplete="new-password" required><button class="btn btn-sm btn-outline-secondary">Reset</button></form>
          </div>
          <?php else: ?><a href="akun.php" class="btn btn-sm btn-outline-secondary">Ganti sandi saya</a><?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?></tbody>
  </table></div></div></div>
</div>
<?php kaki();
