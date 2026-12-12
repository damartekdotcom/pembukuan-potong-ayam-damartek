<?php
// Semua rumus pembukuan ada di sini, supaya mudah dicek dan diuji (lihat tools/uji-hitung.php).
declare(strict_types=1);

/**
 * Hitung satu kulakan (satu kali beli).
 * $k        : baris tabel kulakan (berat_beli_kg, harga_beli_per_kg, biaya_potong, biaya_transport, biaya_lain, berat_hasil_kg)
 * $terjual  : total kg yang sudah dijual dari kulakan ini
 * $pendapatan: total rupiah penjualan dari kulakan ini
 * $rugiKg   : total kg busuk / susut / hilang dari kulakan ini
 */
function hitung_kulakan(array $k, float $terjual = 0, float $pendapatan = 0, float $rugiKg = 0): array
{
    $beratBeli  = (float) $k['berat_beli_kg'];
    $hargaBeli  = (float) $k['harga_beli_per_kg'];
    $beratHasil = (float) ($k['berat_hasil_kg'] ?? 0);

    $totalBeli = $beratBeli * $hargaBeli;
    $biaya     = (float) $k['biaya_potong'] + (float) $k['biaya_transport'] + (float) $k['biaya_lain'];
    $modal     = $totalBeli + $biaya;

    // Susut potong = berat yang hilang saat dipotong/dibersihkan (bulu, darah, jeroan yang tidak dijual)
    $susutPotong = max(0.0, $beratBeli - $beratHasil);
    $rendemen    = $beratBeli > 0 ? $beratHasil / $beratBeli * 100 : 0.0;

    // HPP = modal dibagi berat daging yang bisa dijual
    $hpp = $beratHasil > 0 ? $modal / $beratHasil : 0.0;

    $sisa        = $beratHasil - $terjual - $rugiKg;
    $hppTerjual  = $terjual * $hpp;
    $nilaiRugi   = $rugiKg * $hpp;
    $nilaiSisa   = max(0.0, $sisa) * $hpp;
    $laba        = $pendapatan - $hppTerjual - $nilaiRugi; // laba dari yang sudah laku, dikurangi kerugian busuk/susut

    // Harga minimal untuk sisa stok supaya seluruh kulakan balik modal
    $kurangModal = $modal - $pendapatan;
    $hargaBalikModal = $sisa > 0 ? max(0.0, $kurangModal) / $sisa : null;

    return [
        'total_beli'        => $totalBeli,
        'biaya_tambahan'    => $biaya,
        'modal'             => $modal,
        'susut_potong_kg'   => $susutPotong,
        'rendemen_persen'   => $rendemen,
        'hpp_per_kg'        => $hpp,
        'terjual_kg'        => $terjual,
        'pendapatan'        => $pendapatan,
        'rugi_kg'           => $rugiKg,
        'sisa_kg'           => $sisa,
        'hpp_terjual'       => $hppTerjual,
        'nilai_rugi'        => $nilaiRugi,
        'nilai_sisa'        => $nilaiSisa,
        'laba'              => $laba,
        'harga_rata_jual'   => $terjual > 0 ? $pendapatan / $terjual : 0.0,
        'margin_persen'     => $pendapatan > 0 ? $laba / $pendapatan * 100 : 0.0,
        'harga_balik_modal' => $hargaBalikModal,
    ];
}

/** Total satu baris penjualan, dibulatkan ke rupiah. */
function hitung_total_jual(float $beratKg, float $hargaPerKg): int
{
    return (int) round($beratKg * $hargaPerKg);
}

/**
 * Rekap laporan dari daftar transaksi yang sudah diberi HPP.
 * $jual  : [ ['tanggal','berat_kg','total','hpp_per_kg'], ... ]
 * $rugi  : [ ['tanggal','berat_kg','hpp_per_kg'], ... ]
 * $beli  : [ ['tanggal','berat_beli_kg','modal'], ... ]
 * $biaya : [ ['tanggal','jumlah'], ... ]
 * $mode  : 'harian' (per tanggal) atau 'bulanan' (per bulan)
 */
function rekap_periode(array $jual, array $rugi, array $beli, array $biaya, string $mode = 'harian'): array
{
    $kunci = fn(string $tgl) => $mode === 'bulanan' ? substr($tgl, 0, 7) : substr($tgl, 0, 10);
    $kosong = ['beli_kg' => 0.0, 'beli_rp' => 0.0, 'jual_kg' => 0.0, 'jual_rp' => 0.0, 'hpp' => 0.0,
               'rugi_kg' => 0.0, 'rugi_rp' => 0.0, 'biaya' => 0.0];
    $baris = [];
    foreach ($beli as $r) {
        $k = $kunci($r['tanggal']); $baris[$k] ??= $kosong;
        $baris[$k]['beli_kg'] += (float) $r['berat_beli_kg'];
        $baris[$k]['beli_rp'] += (float) $r['modal'];
    }
    foreach ($jual as $r) {
        $k = $kunci($r['tanggal']); $baris[$k] ??= $kosong;
        $baris[$k]['jual_kg'] += (float) $r['berat_kg'];
        $baris[$k]['jual_rp'] += (float) $r['total'];
        $baris[$k]['hpp']     += (float) $r['berat_kg'] * (float) $r['hpp_per_kg'];
    }
    foreach ($rugi as $r) {
        $k = $kunci($r['tanggal']); $baris[$k] ??= $kosong;
        $baris[$k]['rugi_kg'] += (float) $r['berat_kg'];
        $baris[$k]['rugi_rp'] += (float) $r['berat_kg'] * (float) $r['hpp_per_kg'];
    }
    foreach ($biaya as $r) {
        $k = $kunci($r['tanggal']); $baris[$k] ??= $kosong;
        $baris[$k]['biaya'] += (float) $r['jumlah'];
    }
    ksort($baris);
    $total = $kosong;
    foreach ($baris as $k => $b) {
        $b['laba_kotor']  = $b['jual_rp'] - $b['hpp'] - $b['rugi_rp'];
        $b['laba_bersih'] = $b['laba_kotor'] - $b['biaya'];
        $baris[$k] = $b;
        foreach ($kosong as $f => $_) { $total[$f] += $b[$f]; }
    }
    $total['laba_kotor']  = $total['jual_rp'] - $total['hpp'] - $total['rugi_rp'];
    $total['laba_bersih'] = $total['laba_kotor'] - $total['biaya'];
    return ['baris' => $baris, 'total' => $total];
}
