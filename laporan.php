<?php
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/layout.php';
wajib_login(true); // laporan untung rugi hanya untuk pemilik

$mode = ($_GET['mode'] ?? 'harian') === 'bulanan' ? 'bulanan' : 'harian';
$bawaanDari = $mode === 'bulanan' ? date('Y-01-01') : date('Y-m-01');
$dari = tanggal_valid($_GET['dari'] ?? $bawaanDari);
$sampai = tanggal_valid($_GET['sampai'] ?? hari_ini());
$jenis = in_array($_GET['jenis'] ?? '', ['ayam', 'bebek'], true) ? $_GET['jenis'] : '';

$semuaKulakan = daftar_kulakan();
$hpp = array_map(fn($k) => $k['h']['hpp_per_kg'], $semuaKulakan);
$saring = fn(array $rows) => $jenis === '' ? $rows : array_values(array_filter($rows, fn($r) => ($semuaKulakan[$r['kulakan_id']]['jenis'] ?? '') === $jenis));

$jual = $saring(semua('SELECT tanggal, kulakan_id, berat_kg, total FROM penjualan WHERE tanggal BETWEEN ? AND ?', [$dari, $sampai]));
$rugi = $saring(semua('SELECT tanggal, kulakan_id, berat_kg FROM kerugian WHERE tanggal BETWEEN ? AND ?', [$dari, $sampai]));
foreach ($jual as &$r) $r['hpp_per_kg'] = $hpp[$r['kulakan_id']] ?? 0; unset($r);
foreach ($rugi as &$r) $r['hpp_per_kg'] = $hpp[$r['kulakan_id']] ?? 0; unset($r);
$beli = [];
foreach ($semuaKulakan as $k) {
    if ($k['tanggal'] >= $dari && $k['tanggal'] <= $sampai && ($jenis === '' || $k['jenis'] === $jenis))
        $beli[] = ['tanggal' => $k['tanggal'], 'berat_beli_kg' => $k['berat_beli_kg'], 'modal' => $k['h']['modal']];
}
// Biaya operasional tidak dipisah per jenis, jadi hanya dihitung bila menampilkan semua jenis
$biaya = $jenis === '' ? semua('SELECT tanggal, jumlah FROM biaya_operasional WHERE tanggal BETWEEN ? AND ?', [$dari, $sampai]) : [];
$rekap = rekap_periode($jual, $rugi, $beli, $biaya, $mode);
$t = $rekap['total'];

// Per jenis
$perJenis = [];
foreach (['ayam', 'bebek'] as $j) {
    $f = fn($r) => ($semuaKulakan[$r['kulakan_id']]['jenis'] ?? '') === $j;
    $perJenis[$j] = rekap_periode(array_filter($jual, $f), array_filter($rugi, $f), [], [], $mode)['total'];
}
// Kulakan di periode
$kulakanPeriode = array_filter($semuaKulakan, fn($k) => $k['tanggal'] >= $dari && $k['tanggal'] <= $sampai && ($jenis === '' || $k['jenis'] === $jenis));

$q = fn(array $ubah) => 'laporan.php?' . http_build_query(array_merge(['mode' => $mode, 'dari' => $dari, 'sampai' => $sampai, 'jenis' => $jenis], $ubah));
kepala('Laporan untung rugi', 'laporan');
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
  <div><h1 class="h4 mb-0">Laporan untung rugi</h1><div class="text-secondary small"><?= tgl($dari) ?> – <?= tgl($sampai) ?><?= $jenis ? ' · ' . label_jenis($jenis) . ' saja' : '' ?></div></div>
  <button class="btn btn-outline-secondary btn-sm no-print" onclick="window.print()"><i class="bi bi-printer me-1"></i>Cetak</button>
</div>
<form class="row g-2 align-items-end mb-3 no-print">
  <div class="col-12 col-md-auto"><div class="btn-group btn-group-sm">
    <a class="btn btn-outline-secondary<?= $mode === 'harian' ? ' active' : '' ?>" href="laporan.php?mode=harian">Harian</a>
    <a class="btn btn-outline-secondary<?= $mode === 'bulanan' ? ' active' : '' ?>" href="laporan.php?mode=bulanan">Bulanan</a></div></div>
  <input type="hidden" name="mode" value="<?= $mode ?>">
  <div class="col-6 col-md-2"><label class="form-label small">Dari</label><input type="date" class="form-control form-control-sm" name="dari" value="<?= e($dari) ?>"></div>
  <div class="col-6 col-md-2"><label class="form-label small">Sampai</label><input type="date" class="form-control form-control-sm" name="sampai" value="<?= e($sampai) ?>"></div>
  <div class="col-6 col-md-2"><label class="form-label small">Jenis</label><select class="form-select form-select-sm" name="jenis"><option value="">Ayam &amp; bebek</option><option value="ayam"<?= $jenis === 'ayam' ? ' selected' : '' ?>>Ayam</option><option value="bebek"<?= $jenis === 'bebek' ? ' selected' : '' ?>>Bebek</option></select></div>
  <div class="col-auto"><button class="btn btn-sm btn-utama">Tampilkan</button></div>
</form>

<div class="row g-3 mb-3">
  <?= kartu('Penjualan', rp($t['jual_rp']), kg($t['jual_kg']) . ' terjual', 'cart-check') ?>
  <?= kartu('Modal yang terjual (HPP)', rp($t['hpp']), 'Rata-rata ' . rp($t['jual_kg'] > 0 ? $t['hpp'] / $t['jual_kg'] : 0) . '/kg', 'box-seam') ?>
  <?= kartu('Rugi busuk/susut', rp($t['rugi_rp']), kg($t['rugi_kg']), 'exclamation-triangle', 'text-warning') ?>
  <?= kartu('Laba bersih', rp($t['laba_bersih']), 'Laba kotor ' . rp($t['laba_kotor']) . ' − biaya ' . rp($t['biaya']), 'graph-up-arrow', warna_laba($t['laba_bersih'])) ?>
</div>

<div class="card kartu rumus mb-3"><div class="card-body small">
  <b>Cara hitung:</b> Laba kotor = Penjualan − HPP barang terjual − nilai busuk/susut. Laba bersih = Laba kotor − biaya operasional.
  HPP per kg tiap kulakan = (harga beli + biaya potong + transport + lain) ÷ berat hasil potong.
  <?php if ($jenis): ?><br>Biaya operasional tidak dihitung saat menyaring satu jenis, karena biaya itu untuk usaha secara keseluruhan.<?php endif; ?>
</div></div>

<div class="card kartu mb-3">
  <div class="card-header"><?= $mode === 'bulanan' ? 'Rekap per bulan' : 'Rekap per hari' ?></div>
  <div class="table-responsive"><table class="table table-sm table-hover mb-0">
    <thead><tr><th><?= $mode === 'bulanan' ? 'Bulan' : 'Tanggal' ?></th><th class="angka">Kulakan</th><th class="angka">Terjual</th><th class="angka">Penjualan</th><th class="angka">HPP</th><th class="angka">Busuk/susut</th><th class="angka">Laba kotor</th><th class="angka">Biaya</th><th class="angka">Laba bersih</th></tr></thead>
    <tbody>
    <?php foreach ($rekap['baris'] as $k => $b): ?>
      <tr>
        <td class="text-nowrap"><?php if ($mode === 'bulanan'): ?><a href="<?= e($q(['mode' => 'harian', 'dari' => $k . '-01', 'sampai' => date('Y-m-t', strtotime($k . '-01'))])) ?>"><?= nama_bulan($k) ?></a><?php else: ?><?= tgl($k) ?><?php endif; ?></td>
        <td class="angka"><?= $b['beli_kg'] > 0 ? kg($b['beli_kg']) . '<div class="small text-secondary">' . rp($b['beli_rp']) . '</div>' : '-' ?></td>
        <td class="angka"><?= kg($b['jual_kg']) ?></td>
        <td class="angka"><?= rp($b['jual_rp']) ?></td>
        <td class="angka"><?= rp($b['hpp']) ?></td>
        <td class="angka text-warning"><?= $b['rugi_kg'] > 0 ? rp($b['rugi_rp']) . '<div class="small">' . kg($b['rugi_kg']) . '</div>' : '-' ?></td>
        <td class="angka <?= warna_laba($b['laba_kotor']) ?>"><?= rp($b['laba_kotor']) ?></td>
        <td class="angka"><?= $b['biaya'] > 0 ? rp($b['biaya']) : '-' ?></td>
        <td class="angka fw-semibold <?= warna_laba($b['laba_bersih']) ?>"><?= rp($b['laba_bersih']) ?></td>
      </tr>
    <?php endforeach; if (!$rekap['baris']): ?><tr><td colspan="9" class="text-secondary">Tidak ada transaksi di periode ini.</td></tr><?php endif; ?>
    </tbody>
    <tfoot class="table-light fw-semibold"><tr><td>Total</td><td class="angka"><?= kg($t['beli_kg']) ?><div class="small"><?= rp($t['beli_rp']) ?></div></td><td class="angka"><?= kg($t['jual_kg']) ?></td><td class="angka"><?= rp($t['jual_rp']) ?></td><td class="angka"><?= rp($t['hpp']) ?></td><td class="angka"><?= rp($t['rugi_rp']) ?></td><td class="angka"><?= rp($t['laba_kotor']) ?></td><td class="angka"><?= rp($t['biaya']) ?></td><td class="angka <?= warna_laba($t['laba_bersih']) ?>"><?= rp($t['laba_bersih']) ?></td></tr></tfoot>
  </table></div>
</div>

<div class="row g-3">
  <?php if ($jenis === ''): ?>
  <div class="col-lg-4"><div class="card kartu h-100">
    <div class="card-header">Per jenis</div>
    <div class="table-responsive"><table class="table table-sm mb-0">
      <thead><tr><th></th><th class="angka">Terjual</th><th class="angka">Penjualan</th><th class="angka">Laba kotor</th></tr></thead>
      <tbody><?php foreach ($perJenis as $j => $b): ?>
        <tr><td><span class="badge badge-<?= $j ?>"><?= label_jenis($j) ?></span></td><td class="angka"><?= kg($b['jual_kg']) ?></td><td class="angka"><?= rp($b['jual_rp']) ?></td><td class="angka <?= warna_laba($b['laba_kotor']) ?>"><?= rp($b['laba_kotor']) ?></td></tr>
      <?php endforeach; ?></tbody>
    </table></div>
  </div></div>
  <?php endif; ?>
  <div class="col-lg-<?= $jenis === '' ? 8 : 12 ?>"><div class="card kartu h-100">
    <div class="card-header">Kulakan di periode ini (hasil potong &amp; untung rugi per kulakan)</div>
    <div class="table-responsive"><table class="table table-sm mb-0">
      <thead><tr><th>Kulakan</th><th class="angka">Beli → hasil</th><th class="angka">HPP/kg</th><th class="angka">Terjual</th><th class="angka">Busuk</th><th class="angka">Sisa</th><th class="angka">Laba</th></tr></thead>
      <tbody><?php foreach ($kulakanPeriode as $k): $h = $k['h']; ?>
        <tr><td><a href="kulakan.php?id=<?= $k['id'] ?>"><?= e($k['kode']) ?></a> <span class="badge badge-<?= e($k['jenis']) ?>"><?= label_jenis($k['jenis']) ?></span></td>
          <td class="angka"><?= kg($k['berat_beli_kg']) ?> → <?= kg($k['berat_hasil_kg']) ?><div class="small text-secondary"><?= persen($h['rendemen_persen']) ?></div></td>
          <td class="angka"><?= rp($h['hpp_per_kg']) ?></td><td class="angka"><?= kg($h['terjual_kg']) ?></td><td class="angka"><?= kg($h['rugi_kg']) ?></td><td class="angka"><?= kg($h['sisa_kg']) ?></td>
          <td class="angka fw-semibold <?= warna_laba($h['laba']) ?>"><?= rp($h['laba']) ?></td></tr>
      <?php endforeach; if (!$kulakanPeriode): ?><tr><td colspan="7" class="text-secondary">Tidak ada kulakan di periode ini.</td></tr><?php endif; ?></tbody>
    </table></div>
  </div></div>
</div>
<?php kaki();
