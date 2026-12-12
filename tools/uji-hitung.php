<?php
// Uji rumus dan data contoh. Pakai: php tools/uji-hitung.php
// Membuat SQLite sementara dari database.sql, lalu mencocokkan angka dengan hitungan manual.
declare(strict_types=1);
$db = sys_get_temp_dir() . '/potong-uji-' . getmypid() . '.sqlite';
passthru(PHP_BINARY . ' ' . escapeshellarg(__DIR__ . '/buat-sqlite.php') . ' ' . escapeshellarg($db));
$cfg = sys_get_temp_dir() . '/potong-uji-config-' . getmypid() . '.php';
file_put_contents($cfg, "<?php return ['db_driver' => 'sqlite', 'db_file' => " . var_export($db, true) . ", 'nama_usaha' => 'Uji', 'zona_waktu' => 'Asia/Jakarta'];");
putenv('POTONG_CONFIG=' . $cfg);
require __DIR__ . '/../inc/app.php';

$gagal = 0; $lulus = 0;
function cek(string $nama, float $dapat, float $harap, float $tol = 0.01): void
{
    global $gagal, $lulus;
    if (abs($dapat - $harap) <= $tol) { $lulus++; printf("  OK   %-48s %s\n", $nama, number_format($dapat, 2, ',', '.')); }
    else { $gagal++; printf("  GAGAL %-47s dapat %s, harusnya %s\n", $nama, number_format($dapat, 2, ',', '.'), number_format($harap, 2, ',', '.')); }
}

echo "\n1) Contoh README: bebek hidup 10 kg x Rp30.000, potong Rp20.000, transport Rp10.000,\n   jadi 7 kg daging, terjual 6 kg x Rp60.000, busuk 1 kg\n";
$h = hitung_kulakan(['berat_beli_kg' => 10, 'harga_beli_per_kg' => 30000, 'biaya_potong' => 20000, 'biaya_transport' => 10000, 'biaya_lain' => 0, 'berat_hasil_kg' => 7], 6, 360000, 1);
cek('total beli', $h['total_beli'], 300000);
cek('modal', $h['modal'], 330000);
cek('susut potong kg', $h['susut_potong_kg'], 3);
cek('rendemen %', $h['rendemen_persen'], 70);
cek('HPP per kg', $h['hpp_per_kg'], 330000 / 7);
cek('nilai busuk 1 kg', $h['nilai_rugi'], 330000 / 7);
cek('sisa kg', $h['sisa_kg'], 0);
cek('laba', $h['laba'], 30000);

echo "\n2) Kalau dijual Rp50.000/kg (di bawah HPP) hasilnya rugi\n";
$h = hitung_kulakan(['berat_beli_kg' => 10, 'harga_beli_per_kg' => 30000, 'biaya_potong' => 20000, 'biaya_transport' => 10000, 'biaya_lain' => 0, 'berat_hasil_kg' => 7], 6, 300000, 1);
cek('laba (rugi)', $h['laba'], -30000);

echo "\n3) Belum habis: harga minimal sisa agar balik modal\n";
$h = hitung_kulakan(['berat_beli_kg' => 10, 'harga_beli_per_kg' => 30000, 'biaya_potong' => 20000, 'biaya_transport' => 10000, 'biaya_lain' => 0, 'berat_hasil_kg' => 7], 3, 180000, 0);
cek('sisa kg', $h['sisa_kg'], 4);
cek('harga balik modal sisa', (float) $h['harga_balik_modal'], (330000 - 180000) / 4);
cek('laba sejauh ini', $h['laba'], 180000 - 3 * 330000 / 7);

echo "\n4) Data contoh di database.sql\n";
$k = daftar_kulakan();
$harap = [
  1 => ['hpp' => 330000 / 7, 'sisa' => 0, 'laba' => 30000],
  2 => ['hpp' => 32000, 'sisa' => 0, 'laba' => 1371000 - 37.5 * 32000],
  3 => ['hpp' => 1040000 / 30, 'sisa' => 7.5, 'laba' => 880000 - 22.5 * 1040000 / 30],
  4 => ['hpp' => 807000 / 16.8, 'sisa' => 6.8, 'laba' => 626000 - 10 * 807000 / 16.8],
  5 => ['hpp' => 980000 / 30, 'sisa' => 18, 'laba' => 476000 - 12 * 980000 / 30],
];
foreach ($harap as $id => $x) {
    cek($k[$id]['kode'] . ' HPP/kg', $k[$id]['h']['hpp_per_kg'], $x['hpp']);
    cek($k[$id]['kode'] . ' sisa kg', $k[$id]['h']['sisa_kg'], $x['sisa']);
    cek($k[$id]['kode'] . ' laba', $k[$id]['h']['laba'], $x['laba']);
}

echo "\n5) Laporan Desember 2026 (semua transaksi)\n";
$hpp = peta_hpp();
$jual = semua('SELECT tanggal, kulakan_id, berat_kg, total FROM penjualan');
$rugi = semua('SELECT tanggal, kulakan_id, berat_kg FROM kerugian');
foreach ($jual as &$r) $r['hpp_per_kg'] = $hpp[$r['kulakan_id']]; unset($r);
foreach ($rugi as &$r) $r['hpp_per_kg'] = $hpp[$r['kulakan_id']]; unset($r);
$biaya = semua('SELECT tanggal, jumlah FROM biaya_operasional');
$t = rekap_periode($jual, $rugi, [], $biaya, 'bulanan')['total'];
$labaKulakan = array_sum(array_map(fn($x) => $x['h']['laba'], $k));
cek('penjualan', $t['jual_rp'], 3713000);
cek('kg terjual', $t['jual_kg'], 86);
cek('kg busuk/susut', $t['rugi_kg'], 3);
cek('laba kotor = jumlah laba per kulakan', $t['laba_kotor'], $labaKulakan);
cek('biaya operasional', $t['biaya'], 500000);
cek('laba bersih', $t['laba_bersih'], $labaKulakan - 500000);
cek('piutang', (float) nilai('SELECT SUM(total - dibayar) FROM penjualan'), 236000);
cek('angka("1.250,5")', angka('1.250,5'), 1250.5);
cek('angka("2,75")', angka('2,75'), 2.75);

@unlink($db); @unlink($cfg);
echo "\nHasil: $lulus lulus, $gagal gagal\n";
exit($gagal ? 1 : 0);
