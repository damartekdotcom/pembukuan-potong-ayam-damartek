<?php
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/layout.php';
$u = wajib_login();
$admin = is_admin();
$kategori = ['Upah karyawan', 'Listrik & air', 'Plastik & kemasan', 'Gas / bahan bakar', 'Es batu', 'Sewa tempat', 'Perawatan alat', 'Lain-lain'];

if (is_post()) {
    cek_token();
    if (($_POST['aksi'] ?? '') === 'hapus' && $admin) {
        q('DELETE FROM biaya_operasional WHERE id = ?', [(int) $_POST['id']]);
        pesan('Biaya dihapus.');
    } elseif (($_POST['aksi'] ?? '') === 'simpan') {
        $jumlah = (int) round(angka($_POST['jumlah'] ?? ''));
        if ($jumlah <= 0) { pesan('Jumlah biaya harus diisi.', 'danger'); ke('biaya.php'); }
        q('INSERT INTO biaya_operasional (tanggal, kategori, jumlah, catatan, dibuat_oleh) VALUES (?, ?, ?, ?, ?)', [
            tanggal_valid($_POST['tanggal'] ?? ''),
            in_array($_POST['kategori'] ?? '', $kategori, true) ? $_POST['kategori'] : 'Lain-lain',
            $jumlah, trim((string) ($_POST['catatan'] ?? '')), $u['id']]);
        pesan('Biaya ' . rp($jumlah) . ' disimpan.');
    }
    ke('biaya.php');
}

$dari = tanggal_valid($_GET['dari'] ?? date('Y-m-01'));
$sampai = tanggal_valid($_GET['sampai'] ?? hari_ini());
$daftar = semua('SELECT * FROM biaya_operasional WHERE tanggal BETWEEN ? AND ? ORDER BY tanggal DESC, id DESC', [$dari, $sampai]);
$perKategori = [];
foreach ($daftar as $b) $perKategori[$b['kategori']] = ($perKategori[$b['kategori']] ?? 0) + $b['jumlah'];
arsort($perKategori);
$total = array_sum($perKategori);

kepala('Biaya operasional', 'biaya');
?>
<h1 class="h4 mb-1">Biaya operasional</h1>
<p class="text-secondary small">Biaya harian yang tidak menempel ke satu kulakan (upah, listrik, plastik, es). Biaya potong dan transport per kulakan dicatat di form kulakan.</p>
<div class="row g-3">
  <div class="col-lg-4">
    <form method="post" class="card kartu"><div class="card-body">
      <?= field_token() ?><input type="hidden" name="aksi" value="simpan">
      <label class="form-label">Tanggal</label><input type="date" class="form-control mb-2" name="tanggal" value="<?= hari_ini() ?>" required>
      <label class="form-label">Kategori</label><select class="form-select mb-2" name="kategori"><?php foreach ($kategori as $k): ?><option><?= e($k) ?></option><?php endforeach; ?></select>
      <label class="form-label">Jumlah (Rp)</label><input type="number" step="1" min="0" class="form-control mb-2" name="jumlah" required>
      <label class="form-label">Catatan</label><input class="form-control mb-3" name="catatan">
      <button class="btn btn-utama w-100"><i class="bi bi-save me-1"></i>Simpan biaya</button>
    </div></form>
  </div>
  <div class="col-lg-8">
    <form class="row g-2 align-items-end mb-2 no-print">
      <div class="col-5"><input type="date" class="form-control form-control-sm" name="dari" value="<?= e($dari) ?>"></div>
      <div class="col-5"><input type="date" class="form-control form-control-sm" name="sampai" value="<?= e($sampai) ?>"></div>
      <div class="col-2"><button class="btn btn-sm btn-outline-secondary w-100">OK</button></div>
    </form>
    <div class="card kartu mb-3"><div class="card-body">
      <div class="d-flex justify-content-between"><span class="text-secondary">Total <?= tgl($dari) ?> – <?= tgl($sampai) ?></span><b><?= rp($total) ?></b></div>
      <?php foreach ($perKategori as $k => $v): ?>
      <div class="d-flex align-items-center gap-2 small mt-2"><div style="width:9rem"><?= e($k) ?></div>
        <div class="flex-grow-1 batang-latar"><div class="batang" style="width:<?= $total ? round($v / $total * 100) : 0 ?>%"></div></div><div class="angka" style="width:6.5rem"><?= rp($v) ?></div></div>
      <?php endforeach; ?>
    </div></div>
    <div class="card kartu"><div class="table-responsive"><table class="table table-sm mb-0">
      <thead><tr><th>Tanggal</th><th>Kategori</th><th class="angka">Jumlah</th><th></th></tr></thead>
      <tbody><?php foreach ($daftar as $b): ?>
        <tr><td><?= tgl($b['tanggal']) ?></td><td><?= e($b['kategori']) ?><div class="small text-secondary"><?= e($b['catatan']) ?></div></td><td class="angka"><?= rp($b['jumlah']) ?></td><td class="text-end"><?= tombol_hapus('biaya.php', (int) $b['id']) ?></td></tr>
      <?php endforeach; if (!$daftar): ?><tr><td colspan="4" class="text-secondary">Belum ada biaya.</td></tr><?php endif; ?></tbody>
    </table></div></div>
  </div>
</div>
<?php kaki();
