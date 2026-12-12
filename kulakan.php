<?php
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/layout.php';
$u = wajib_login();
$admin = is_admin();

// ---------- simpan / hapus / tutup ----------
if (is_post()) {
    cek_token();
    $aksi = $_POST['aksi'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);

    if ($aksi === 'hapus' && $admin) {
        $dipakai = (int) nilai('SELECT (SELECT COUNT(*) FROM penjualan WHERE kulakan_id = ?) + (SELECT COUNT(*) FROM kerugian WHERE kulakan_id = ?)', [$id, $id]);
        if ($dipakai > 0) pesan('Kulakan ini sudah punya penjualan atau catatan busuk/susut. Hapus itu dulu.', 'danger');
        else { q('DELETE FROM kulakan WHERE id = ?', [$id]); pesan('Kulakan dihapus.'); }
        ke('kulakan.php');
    }
    if ($aksi === 'status' && $admin) {
        $status = ($_POST['status'] ?? '') === 'selesai' ? 'selesai' : 'aktif';
        q('UPDATE kulakan SET status = ? WHERE id = ?', [$status, $id]);
        pesan($status === 'selesai' ? 'Kulakan ditandai selesai.' : 'Kulakan dibuka lagi.');
        ke('kulakan.php?id=' . $id);
    }
    if ($aksi === 'simpan') {
        if ($id && !$admin) { pesan('Hanya admin yang bisa mengubah kulakan.', 'warning'); ke('kulakan.php?id=' . $id); }
        $tanggal = tanggal_valid($_POST['tanggal'] ?? '');
        $beratBeli = angka($_POST['berat_beli_kg'] ?? '');
        $beratHasil = angka($_POST['berat_hasil_kg'] ?? '');
        if ($beratHasil <= 0) $beratHasil = $beratBeli;   // belum dipotong / dijual utuh
        $data = [
            'tanggal'           => $tanggal,
            'jenis'             => ($_POST['jenis'] ?? '') === 'bebek' ? 'bebek' : 'ayam',
            'kondisi'           => in_array($_POST['kondisi'] ?? '', ['hidup', 'karkas'], true) ? $_POST['kondisi'] : 'hidup',
            'pemasok_id'        => ((int) ($_POST['pemasok_id'] ?? 0)) ?: null,
            'jumlah_ekor'       => max(0, (int) ($_POST['jumlah_ekor'] ?? 0)),
            'berat_beli_kg'     => $beratBeli,
            'harga_beli_per_kg' => (int) round(angka($_POST['harga_beli_per_kg'] ?? '')),
            'biaya_potong'      => (int) round(angka($_POST['biaya_potong'] ?? '')),
            'biaya_transport'   => (int) round(angka($_POST['biaya_transport'] ?? '')),
            'biaya_lain'        => (int) round(angka($_POST['biaya_lain'] ?? '')),
            'berat_hasil_kg'    => $beratHasil,
            'catatan'           => trim((string) ($_POST['catatan'] ?? '')),
        ];
        $galat = [];
        if ($beratBeli <= 0) $galat[] = 'Berat beli harus lebih dari 0.';
        if ($data['harga_beli_per_kg'] <= 0) $galat[] = 'Harga beli per kg harus diisi.';
        if ($beratHasil > $beratBeli + 0.001) $galat[] = 'Berat hasil potong tidak boleh lebih dari berat beli.';
        if ($id) {
            $lama = satu_kulakan($id);
            if ($lama && $beratHasil + 0.001 < $lama['h']['terjual_kg'] + $lama['h']['rugi_kg'])
                $galat[] = 'Berat hasil lebih kecil dari yang sudah terjual + busuk (' . kg($lama['h']['terjual_kg'] + $lama['h']['rugi_kg']) . ').';
        }
        if ($galat) {
            foreach ($galat as $g) pesan($g, 'danger');
            $_SESSION['isian_kulakan'] = $_POST;
            ke('kulakan.php?' . ($id ? 'ubah=' . $id : 'baru=1'));
        }
        if ($id) {
            $set = implode(', ', array_map(fn($k) => "$k = ?", array_keys($data)));
            q("UPDATE kulakan SET $set WHERE id = ?", [...array_values($data), $id]);
            pesan('Kulakan diperbarui.');
        } else {
            $data['kode'] = kode_kulakan_baru($tanggal);
            $data['status'] = 'aktif';
            $data['dibuat_oleh'] = $u['id'];
            $kolom = implode(', ', array_keys($data));
            $tanda = implode(', ', array_fill(0, count($data), '?'));
            q("INSERT INTO kulakan ($kolom) VALUES ($tanda)", array_values($data));
            $id = (int) db()->lastInsertId();
            pesan('Kulakan ' . $data['kode'] . ' disimpan.');
        }
        ke('kulakan.php?id=' . $id);
    }
    ke('kulakan.php');
}

$pemasok = semua('SELECT id, nama FROM pemasok ORDER BY nama');

// ---------- form baru / ubah ----------
if (isset($_GET['baru']) || isset($_GET['ubah'])) {
    $id = (int) ($_GET['ubah'] ?? 0);
    if ($id && !$admin) ke('kulakan.php?id=' . $id);
    $k = $id ? satu('SELECT * FROM kulakan WHERE id = ?', [$id]) : null;
    $k = array_merge(['tanggal' => hari_ini(), 'jenis' => 'ayam', 'kondisi' => 'hidup', 'pemasok_id' => null, 'jumlah_ekor' => '',
        'berat_beli_kg' => '', 'harga_beli_per_kg' => '', 'biaya_potong' => 0, 'biaya_transport' => 0, 'biaya_lain' => 0,
        'berat_hasil_kg' => '', 'catatan' => ''], $k ?? [], $_SESSION['isian_kulakan'] ?? []);
    unset($_SESSION['isian_kulakan']);
    kepala($id ? 'Ubah kulakan' : 'Kulakan baru', 'kulakan');
    ?>
    <h1 class="h4 mb-3"><?= $id ? 'Ubah kulakan ' . e($k['kode'] ?? '') : 'Catat kulakan baru' ?></h1>
    <form method="post" class="card kartu" data-hitung-kulakan>
      <div class="card-body">
        <?= field_token() ?><input type="hidden" name="aksi" value="simpan"><input type="hidden" name="id" value="<?= $id ?>">
        <div class="row g-3">
          <div class="col-6 col-md-3"><label class="form-label">Tanggal</label><input type="date" class="form-control" name="tanggal" value="<?= e($k['tanggal']) ?>" required></div>
          <div class="col-6 col-md-3"><label class="form-label">Jenis</label>
            <select class="form-select" name="jenis"><option value="ayam"<?= $k['jenis'] === 'ayam' ? ' selected' : '' ?>>Ayam</option><option value="bebek"<?= $k['jenis'] === 'bebek' ? ' selected' : '' ?>>Bebek</option></select></div>
          <div class="col-6 col-md-3"><label class="form-label">Kondisi dibeli</label>
            <select class="form-select" name="kondisi"><option value="hidup"<?= $k['kondisi'] === 'hidup' ? ' selected' : '' ?>>Hidup</option><option value="karkas"<?= $k['kondisi'] === 'karkas' ? ' selected' : '' ?>>Sudah dipotong (karkas)</option></select></div>
          <div class="col-6 col-md-3"><label class="form-label">Jumlah ekor</label><input type="number" min="0" class="form-control" name="jumlah_ekor" value="<?= e($k['jumlah_ekor']) ?>"></div>
          <div class="col-md-6"><label class="form-label">Pemasok</label>
            <select class="form-select" name="pemasok_id"><option value="">(tanpa pemasok)</option>
            <?php foreach ($pemasok as $s): ?><option value="<?= $s['id'] ?>"<?= (int) $k['pemasok_id'] === (int) $s['id'] ? ' selected' : '' ?>><?= e($s['nama']) ?></option><?php endforeach; ?>
            </select><div class="form-text"><a href="pemasok.php">Tambah pemasok</a></div></div>
          <div class="col-6 col-md-3"><label class="form-label">Berat dibeli (kg)</label><input type="number" step="0.01" min="0" class="form-control" name="berat_beli_kg" value="<?= e($k['berat_beli_kg']) ?>" required></div>
          <div class="col-6 col-md-3"><label class="form-label">Harga beli per kg</label><input type="number" step="1" min="0" class="form-control" name="harga_beli_per_kg" value="<?= e($k['harga_beli_per_kg']) ?>" required></div>
          <div class="col-4 col-md-3"><label class="form-label">Biaya potong</label><input type="number" step="1" min="0" class="form-control" name="biaya_potong" value="<?= e($k['biaya_potong']) ?>"></div>
          <div class="col-4 col-md-3"><label class="form-label">Biaya transport</label><input type="number" step="1" min="0" class="form-control" name="biaya_transport" value="<?= e($k['biaya_transport']) ?>"></div>
          <div class="col-4 col-md-3"><label class="form-label">Biaya lain</label><input type="number" step="1" min="0" class="form-control" name="biaya_lain" value="<?= e($k['biaya_lain']) ?>"></div>
          <div class="col-md-3"><label class="form-label">Berat hasil potong (kg)</label><input type="number" step="0.01" min="0" class="form-control" name="berat_hasil_kg" value="<?= e($k['berat_hasil_kg']) ?>">
            <div class="form-text">Berat daging yang bisa dijual. Kosongkan bila belum dipotong atau dijual utuh.</div></div>
          <div class="col-12"><label class="form-label">Catatan</label><input class="form-control" name="catatan" value="<?= e($k['catatan']) ?>"></div>
        </div>
        <div class="alert alert-light border mt-3 mb-0 small" data-ringkas></div>
      </div>
      <div class="card-footer bg-white d-flex gap-2">
        <button class="btn btn-utama"><i class="bi bi-save me-1"></i>Simpan</button>
        <a class="btn btn-outline-secondary" href="<?= $id ? 'kulakan.php?id=' . $id : 'kulakan.php' ?>">Batal</a>
      </div>
    </form>
    <?php
    kaki();
    exit;
}

// ---------- detail satu kulakan ----------
if (isset($_GET['id'])) {
    $k = satu_kulakan((int) $_GET['id']);
    if (!$k) { pesan('Kulakan tidak ditemukan.', 'warning'); ke('kulakan.php'); }
    $h = $k['h'];
    $jual = semua('SELECT p.*, pl.nama AS nama_pelanggan FROM penjualan p LEFT JOIN pelanggan pl ON pl.id = p.pelanggan_id WHERE p.kulakan_id = ? ORDER BY p.tanggal, p.id', [$k['id']]);
    $rugi = semua('SELECT * FROM kerugian WHERE kulakan_id = ? ORDER BY tanggal, id', [$k['id']]);
    kepala('Kulakan ' . $k['kode'], 'kulakan');
    ?>
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
      <div>
        <h1 class="h4 mb-1"><?= e($k['kode']) ?> <span class="badge badge-<?= e($k['jenis']) ?>"><?= label_jenis($k['jenis']) ?></span>
          <span class="badge <?= $k['status'] === 'aktif' ? 'text-bg-success' : 'text-bg-secondary' ?>"><?= e($k['status']) ?></span></h1>
        <div class="text-secondary small"><?= tgl($k['tanggal']) ?> · <?= e($k['nama_pemasok'] ?? 'tanpa pemasok') ?> · dibeli <?= e($k['kondisi']) ?><?= $k['jumlah_ekor'] ? ', ' . (int) $k['jumlah_ekor'] . ' ekor' : '' ?></div>
        <?php if ($k['catatan']): ?><div class="small"><?= e($k['catatan']) ?></div><?php endif; ?>
      </div>
      <div class="d-flex flex-wrap gap-2 no-print">
        <?php if ($k['status'] === 'aktif'): ?>
        <a class="btn btn-utama btn-sm" href="penjualan.php?baru=1&amp;kulakan_id=<?= $k['id'] ?>"><i class="bi bi-cart-plus me-1"></i>Jual</a>
        <a class="btn btn-outline-warning btn-sm" href="kerugian.php?baru=1&amp;kulakan_id=<?= $k['id'] ?>"><i class="bi bi-exclamation-triangle me-1"></i>Catat busuk/susut</a>
        <?php endif; ?>
        <?php if ($admin): ?>
        <a class="btn btn-outline-secondary btn-sm" href="kulakan.php?ubah=<?= $k['id'] ?>"><i class="bi bi-pencil me-1"></i>Ubah</a>
        <form method="post" class="d-inline"><?= field_token() ?><input type="hidden" name="aksi" value="status"><input type="hidden" name="id" value="<?= $k['id'] ?>">
          <input type="hidden" name="status" value="<?= $k['status'] === 'aktif' ? 'selesai' : 'aktif' ?>">
          <button class="btn btn-outline-dark btn-sm"><?= $k['status'] === 'aktif' ? '<i class="bi bi-check2-all me-1"></i>Tandai selesai' : '<i class="bi bi-arrow-counterclockwise me-1"></i>Buka lagi' ?></button></form>
        <?= tombol_hapus('kulakan.php', (int) $k['id'], 'Hapus kulakan ' . $k['kode'] . '?') ?>
        <?php endif; ?>
      </div>
    </div>

    <div class="row g-3 mb-3">
      <?= kartu('Berat dibeli', kg($k['berat_beli_kg']), '@ ' . rp($k['harga_beli_per_kg']) . '/kg', 'basket') ?>
      <?= kartu('Hasil potong', kg($k['berat_hasil_kg']), 'Susut potong ' . kg($h['susut_potong_kg']) . ' · rendemen ' . persen($h['rendemen_persen']), 'scissors') ?>
      <?= kartu('Terjual', kg($h['terjual_kg']), 'Busuk/susut ' . kg($h['rugi_kg']), 'cart-check') ?>
      <?= kartu('Sisa stok', kg($h['sisa_kg']), $admin ? 'Nilai modal ' . rp($h['nilai_sisa']) : '', 'box-seam') ?>
    </div>

    <?php if ($admin): ?>
    <div class="card kartu rumus mb-3"><div class="card-body">
      <h2 class="h6 mb-3">Hitungan untung rugi</h2>
      <dl class="row mb-0 small">
        <dt class="col-7 col-md-5">Harga beli</dt><dd class="col-5 col-md-7 angka text-md-start"><?= kg($k['berat_beli_kg']) ?> × <?= rp($k['harga_beli_per_kg']) ?> = <b><?= rp($h['total_beli']) ?></b></dd>
        <dt class="col-7 col-md-5">Biaya potong + transport + lain</dt><dd class="col-5 col-md-7 angka text-md-start"><?= rp($k['biaya_potong']) ?> + <?= rp($k['biaya_transport']) ?> + <?= rp($k['biaya_lain']) ?> = <b><?= rp($h['biaya_tambahan']) ?></b></dd>
        <dt class="col-7 col-md-5">Total modal</dt><dd class="col-5 col-md-7 angka text-md-start"><b><?= rp($h['modal']) ?></b></dd>
        <dt class="col-7 col-md-5">HPP per kg daging (modal ÷ hasil potong)</dt><dd class="col-5 col-md-7 angka text-md-start"><?= rp($h['modal']) ?> ÷ <?= kg($k['berat_hasil_kg']) ?> = <b><?= rp($h['hpp_per_kg']) ?>/kg</b></dd>
        <dt class="col-7 col-md-5">Pendapatan</dt><dd class="col-5 col-md-7 angka text-md-start"><?= kg($h['terjual_kg']) ?> terjual, rata-rata <?= rp($h['harga_rata_jual']) ?>/kg = <b><?= rp($h['pendapatan']) ?></b></dd>
        <dt class="col-7 col-md-5">Modal yang terjual</dt><dd class="col-5 col-md-7 angka text-md-start"><?= kg($h['terjual_kg']) ?> × <?= rp($h['hpp_per_kg']) ?> = <?= rp($h['hpp_terjual']) ?></dd>
        <dt class="col-7 col-md-5">Rugi busuk/susut</dt><dd class="col-5 col-md-7 angka text-md-start text-warning"><?= kg($h['rugi_kg']) ?> × <?= rp($h['hpp_per_kg']) ?> = <?= rp($h['nilai_rugi']) ?></dd>
        <dt class="col-7 col-md-5">Laba sejauh ini</dt><dd class="col-5 col-md-7 angka text-md-start"><span class="fs-5 fw-semibold <?= warna_laba($h['laba']) ?>"><?= rp($h['laba']) ?></span> (margin <?= persen($h['margin_persen']) ?>)</dd>
        <?php if ($h['sisa_kg'] > 0.001): ?>
        <dt class="col-7 col-md-5">Sisa <?= kg($h['sisa_kg']) ?> harus dijual minimal</dt><dd class="col-5 col-md-7 angka text-md-start"><?= $h['harga_balik_modal'] > 0 ? '<b>' . rp($h['harga_balik_modal']) . '/kg</b> supaya seluruh kulakan balik modal' : 'Modal sudah kembali. Sisa ini laba tambahan.' ?></dd>
        <?php endif; ?>
      </dl>
    </div></div>
    <?php endif; ?>

    <div class="row g-3">
      <div class="col-lg-7"><div class="card kartu">
        <div class="card-header">Penjualan dari kulakan ini</div>
        <div class="table-responsive"><table class="table table-sm mb-0">
          <thead><tr><th>Tanggal</th><th>Pelanggan</th><th class="angka">Berat</th><th class="angka">Harga/kg</th><th class="angka">Total</th></tr></thead>
          <tbody><?php foreach ($jual as $p): ?>
            <tr><td><?= tgl($p['tanggal']) ?></td><td><?= e($p['nama_pelanggan'] ?? 'Umum') ?><div class="small text-secondary"><?= e($p['barang']) ?></div></td>
            <td class="angka"><?= kg($p['berat_kg']) ?></td><td class="angka"><?= rp($p['harga_per_kg']) ?></td><td class="angka"><?= rp($p['total']) ?></td></tr>
          <?php endforeach; if (!$jual): ?><tr><td colspan="5" class="text-secondary">Belum ada penjualan.</td></tr><?php endif; ?></tbody>
        </table></div>
      </div></div>
      <div class="col-lg-5"><div class="card kartu">
        <div class="card-header">Busuk / susut / hilang</div>
        <div class="table-responsive"><table class="table table-sm mb-0">
          <thead><tr><th>Tanggal</th><th>Jenis</th><th class="angka">Berat</th><?php if ($admin): ?><th class="angka">Nilai</th><?php endif; ?></tr></thead>
          <tbody><?php foreach ($rugi as $r): ?>
            <tr><td><?= tgl($r['tanggal']) ?></td><td><?= e($r['jenis_rugi']) ?><div class="small text-secondary"><?= e($r['catatan']) ?></div></td><td class="angka"><?= kg($r['berat_kg']) ?></td>
            <?php if ($admin): ?><td class="angka text-warning"><?= rp((float) $r['berat_kg'] * $h['hpp_per_kg']) ?></td><?php endif; ?></tr>
          <?php endforeach; if (!$rugi): ?><tr><td colspan="4" class="text-secondary">Tidak ada.</td></tr><?php endif; ?></tbody>
        </table></div>
      </div></div>
    </div>
    <?php
    kaki();
    exit;
}

// ---------- daftar ----------
$filter = $_GET['status'] ?? 'semua';
$where = '1=1'; $p = [];
if (in_array($filter, ['aktif', 'selesai'], true)) { $where = 'k.status = ?'; $p[] = $filter; }
if (in_array($_GET['jenis'] ?? '', ['ayam', 'bebek'], true)) { $where .= ' AND k.jenis = ?'; $p[] = $_GET['jenis']; }
$daftar = daftar_kulakan($where, $p);

kepala('Kulakan', 'kulakan');
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <h1 class="h4 mb-0">Kulakan (pembelian)</h1>
  <a class="btn btn-utama" href="kulakan.php?baru=1"><i class="bi bi-plus-lg me-1"></i>Kulakan baru</a>
</div>
<div class="btn-group btn-group-sm mb-3 flex-wrap">
  <?php foreach (['semua' => 'Semua', 'aktif' => 'Masih ada stok', 'selesai' => 'Selesai'] as $f => $t): ?>
  <a class="btn btn-outline-secondary<?= $filter === $f ? ' active' : '' ?>" href="kulakan.php?status=<?= $f ?>"><?= $t ?></a>
  <?php endforeach; ?>
</div>
<div class="card kartu"><div class="table-responsive">
<table class="table table-hover mb-0">
  <thead><tr><th>Kulakan</th><th class="angka">Beli</th><th class="angka">Hasil potong</th><th class="angka">Terjual</th><th class="angka">Busuk</th><th class="angka">Sisa</th>
  <?php if ($admin): ?><th class="angka">Modal</th><th class="angka">HPP/kg</th><th class="angka">Pendapatan</th><th class="angka">Laba</th><?php endif; ?></tr></thead>
  <tbody>
  <?php foreach ($daftar as $k): $h = $k['h']; ?>
    <tr>
      <td><a href="kulakan.php?id=<?= $k['id'] ?>" class="fw-semibold"><?= e($k['kode']) ?></a> <span class="badge badge-<?= e($k['jenis']) ?>"><?= label_jenis($k['jenis']) ?></span>
        <?php if ($k['status'] === 'selesai'): ?><span class="badge text-bg-secondary">selesai</span><?php endif; ?>
        <div class="small text-secondary"><?= tgl($k['tanggal']) ?> · <?= e($k['nama_pemasok'] ?? '-') ?></div></td>
      <td class="angka"><?= kg($k['berat_beli_kg']) ?><div class="small text-secondary">@ <?= rp($k['harga_beli_per_kg']) ?></div></td>
      <td class="angka"><?= kg($k['berat_hasil_kg']) ?><div class="small text-secondary"><?= persen($h['rendemen_persen']) ?></div></td>
      <td class="angka"><?= kg($h['terjual_kg']) ?></td>
      <td class="angka"><?= kg($h['rugi_kg']) ?></td>
      <td class="angka fw-semibold"><?= kg($h['sisa_kg']) ?></td>
      <?php if ($admin): ?>
      <td class="angka"><?= rp($h['modal']) ?></td>
      <td class="angka"><?= rp($h['hpp_per_kg']) ?></td>
      <td class="angka"><?= rp($h['pendapatan']) ?></td>
      <td class="angka fw-semibold <?= warna_laba($h['laba']) ?>"><?= rp($h['laba']) ?></td>
      <?php endif; ?>
    </tr>
  <?php endforeach; if (!$daftar): ?>
    <tr><td colspan="10" class="text-secondary">Belum ada kulakan.</td></tr>
  <?php endif; ?>
  </tbody>
</table>
</div></div>
<?php kaki();
