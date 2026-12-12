<?php
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/layout.php';
$u = wajib_login();
$admin = is_admin();

$hariIni = hari_ini();
$awalBulan = date('Y-m-01');
$aktif = daftar_kulakan("k.status = 'aktif'", [], 'k.tanggal ASC, k.id ASC');

// Stok per jenis
$stok = ['ayam' => ['kg' => 0.0, 'nilai' => 0.0], 'bebek' => ['kg' => 0.0, 'nilai' => 0.0]];
foreach ($aktif as $k) {
    $stok[$k['jenis']]['kg'] += max(0, $k['h']['sisa_kg']);
    $stok[$k['jenis']]['nilai'] += $k['h']['nilai_sisa'];
}

// Hari ini dan bulan ini
$hpp = peta_hpp();
$rekapDari = function (string $dari, string $sampai) use ($hpp) {
    $jual = semua('SELECT tanggal, kulakan_id, berat_kg, total FROM penjualan WHERE tanggal BETWEEN ? AND ?', [$dari, $sampai]);
    $rugi = semua('SELECT tanggal, kulakan_id, berat_kg FROM kerugian WHERE tanggal BETWEEN ? AND ?', [$dari, $sampai]);
    $biaya = semua('SELECT tanggal, jumlah FROM biaya_operasional WHERE tanggal BETWEEN ? AND ?', [$dari, $sampai]);
    foreach ($jual as &$r) $r['hpp_per_kg'] = $hpp[$r['kulakan_id']] ?? 0; unset($r);
    foreach ($rugi as &$r) $r['hpp_per_kg'] = $hpp[$r['kulakan_id']] ?? 0; unset($r);
    return rekap_periode($jual, $rugi, [], $biaya, 'bulanan')['total'];
};
$hari = $rekapDari($hariIni, $hariIni);
$bulan = $rekapDari($awalBulan, $hariIni);
$piutang = (float) nilai('SELECT COALESCE(SUM(total - dibayar), 0) FROM penjualan WHERE total > dibayar');

// Penjualan 7 hari terakhir
$tujuh = [];
for ($i = 6; $i >= 0; $i--) $tujuh[date('Y-m-d', strtotime("-$i day"))] = 0.0;
foreach (semua('SELECT tanggal, SUM(total) AS rp FROM penjualan WHERE tanggal >= ? GROUP BY tanggal', [array_key_first($tujuh)]) as $r) {
    $tujuh[$r['tanggal']] = (float) $r['rp'];
}
$maks = max(1, max($tujuh));

$batasHari = (int) cfg('batas_umur_stok_hari', 2);
$terakhirJual = semua('SELECT p.*, pl.nama AS nama_pelanggan, k.kode, k.jenis FROM penjualan p JOIN kulakan k ON k.id = p.kulakan_id LEFT JOIN pelanggan pl ON pl.id = p.pelanggan_id ORDER BY p.tanggal DESC, p.id DESC LIMIT 6');

kepala('Beranda', 'index');
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div>
    <h1 class="h4 mb-0">Halo, <?= e($u['nama']) ?></h1>
    <div class="text-secondary small"><?= tgl($hariIni) ?></div>
  </div>
  <div class="d-flex gap-2">
    <a href="penjualan.php?baru=1" class="btn btn-utama"><i class="bi bi-cart-plus me-1"></i>Jual</a>
    <a href="kulakan.php?baru=1" class="btn btn-outline-success"><i class="bi bi-truck me-1"></i>Kulakan</a>
    <a href="kerugian.php?baru=1" class="btn btn-outline-warning"><i class="bi bi-exclamation-triangle me-1"></i>Busuk</a>
  </div>
</div>

<div class="row g-3 mb-3">
  <?= kartu('Stok ayam', kg($stok['ayam']['kg']), $admin ? 'Nilai modal ' . rp($stok['ayam']['nilai']) : '', 'box-seam') ?>
  <?= kartu('Stok bebek', kg($stok['bebek']['kg']), $admin ? 'Nilai modal ' . rp($stok['bebek']['nilai']) : '', 'box-seam') ?>
  <?= kartu('Jual hari ini', rp($hari['jual_rp']), kg($hari['jual_kg']) . ' terjual', 'cart-check') ?>
  <?php if ($admin): ?>
    <?= kartu('Laba bersih bulan ini', rp($bulan['laba_bersih']), 'Penjualan ' . rp($bulan['jual_rp']), 'graph-up-arrow', warna_laba($bulan['laba_bersih'])) ?>
  <?php else: ?>
    <?= kartu('Belum dibayar', rp($piutang), 'Total piutang pelanggan', 'hourglass-split') ?>
  <?php endif; ?>
</div>

<?php if ($admin): ?>
<div class="row g-3 mb-3">
  <?= kartu('Laba hari ini', rp($hari['laba_bersih']), 'Setelah HPP, busuk & biaya', 'calendar-check', warna_laba($hari['laba_bersih'])) ?>
  <?= kartu('Rugi busuk/susut bulan ini', rp($bulan['rugi_rp']), kg($bulan['rugi_kg']), 'exclamation-triangle', 'text-warning') ?>
  <?= kartu('Biaya operasional bulan ini', rp($bulan['biaya']), 'Listrik, plastik, upah, dll', 'wallet2') ?>
  <?= kartu('Belum dibayar', rp($piutang), 'Total piutang pelanggan', 'hourglass-split') ?>
</div>
<?php endif; ?>

<div class="row g-3">
  <div class="col-lg-7">
    <div class="card kartu h-100">
      <div class="card-header d-flex justify-content-between"><span>Stok aktif per kulakan</span><a href="kulakan.php" class="small">Semua</a></div>
      <div class="table-responsive">
        <table class="table table-sm mb-0">
          <thead><tr><th>Kulakan</th><th class="angka">Sisa</th><?php if ($admin): ?><th class="angka">HPP/kg</th><th class="angka">Laba sejauh ini</th><?php endif; ?></tr></thead>
          <tbody>
          <?php foreach ($aktif as $k): $umur = (int) floor((strtotime($hariIni) - strtotime($k['tanggal'])) / 86400); ?>
            <tr>
              <td><a href="kulakan.php?id=<?= $k['id'] ?>"><?= e($k['kode']) ?></a>
                <span class="badge badge-<?= e($k['jenis']) ?>"><?= label_jenis($k['jenis']) ?></span>
                <?php if ($k['h']['sisa_kg'] > 0.001 && $umur >= $batasHari): ?><span class="badge text-bg-danger">umur <?= $umur ?> hari, segera jual</span><?php endif; ?>
                <div class="small text-secondary"><?= tgl($k['tanggal']) ?> · <?= e($k['nama_pemasok'] ?? '-') ?></div></td>
              <td class="angka"><?= kg($k['h']['sisa_kg']) ?></td>
              <?php if ($admin): ?>
              <td class="angka"><?= rp($k['h']['hpp_per_kg']) ?></td>
              <td class="angka <?= warna_laba($k['h']['laba']) ?>"><?= rp($k['h']['laba']) ?></td>
              <?php endif; ?>
            </tr>
          <?php endforeach; if (!$aktif): ?>
            <tr><td colspan="4" class="text-secondary">Belum ada stok aktif.</td></tr>
          <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <div class="col-lg-5">
    <div class="card kartu mb-3">
      <div class="card-header">Penjualan 7 hari terakhir</div>
      <div class="card-body">
        <?php foreach ($tujuh as $t => $v): ?>
        <div class="d-flex align-items-center gap-2 mb-2 small">
          <div style="width:4.5rem"><?= date('d/m', strtotime($t)) ?></div>
          <div class="flex-grow-1 batang-latar"><div class="batang" style="width:<?= round($v / $maks * 100) ?>%"></div></div>
          <div class="angka" style="width:6.5rem"><?= rp($v) ?></div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
    <div class="card kartu">
      <div class="card-header d-flex justify-content-between"><span>Penjualan terakhir</span><a href="penjualan.php" class="small">Semua</a></div>
      <ul class="list-group list-group-flush">
        <?php foreach ($terakhirJual as $p): ?>
        <li class="list-group-item d-flex justify-content-between">
          <div><?= e($p['nama_pelanggan'] ?? 'Umum') ?><div class="small text-secondary"><?= tgl($p['tanggal']) ?> · <?= label_jenis($p['jenis']) ?> <?= kg($p['berat_kg']) ?> × <?= rp($p['harga_per_kg']) ?></div></div>
          <div class="text-end"><?= rp($p['total']) ?><?php if ($p['total'] > $p['dibayar']): ?><div><span class="badge text-bg-warning">belum lunas</span></div><?php endif; ?></div>
        </li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>
</div>
<?php kaki();
