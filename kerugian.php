<?php
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/layout.php';
$u = wajib_login();
$admin = is_admin();
$jenisRugi = ['busuk' => 'Busuk / basi', 'susut' => 'Susut timbangan', 'mati' => 'Mati sebelum dipotong', 'hilang' => 'Hilang / lainnya'];

if (is_post()) {
    cek_token();
    $aksi = $_POST['aksi'] ?? '';
    if ($aksi === 'hapus' && $admin) {
        q('DELETE FROM kerugian WHERE id = ?', [(int) $_POST['id']]);
        pesan('Catatan kerugian dihapus.');
        ke('kerugian.php');
    }
    if ($aksi === 'simpan') {
        $kulakanId = (int) ($_POST['kulakan_id'] ?? 0);
        $berat = angka($_POST['berat_kg'] ?? '');
        $tanggal = tanggal_valid($_POST['tanggal'] ?? '');
        $jenis = array_key_exists($_POST['jenis_rugi'] ?? '', $jenisRugi) ? $_POST['jenis_rugi'] : 'busuk';
        $k = $kulakanId ? satu_kulakan($kulakanId) : null;
        $galat = [];
        if (!$k) $galat[] = 'Pilih kulakan (stok) yang rusak.';
        if ($berat <= 0) $galat[] = 'Berat harus lebih dari 0.';
        if ($k && $berat > $k['h']['sisa_kg'] + 0.001) $galat[] = 'Stok ' . $k['kode'] . ' tinggal ' . kg($k['h']['sisa_kg']) . '.';
        if ($galat) {
            foreach ($galat as $g) pesan($g, 'danger');
            $_SESSION['isian_rugi'] = $_POST;
            ke('kerugian.php?baru=1');
        }
        q('INSERT INTO kerugian (tanggal, kulakan_id, jenis_rugi, berat_kg, catatan, dibuat_oleh) VALUES (?, ?, ?, ?, ?, ?)',
            [$tanggal, $kulakanId, $jenis, $berat, trim((string) ($_POST['catatan'] ?? '')), $u['id']]);
        $pesanNilai = $admin ? ', nilai modal ' . rp($berat * $k['h']['hpp_per_kg']) : '';
        pesan('Tercatat ' . $jenisRugi[$jenis] . ' ' . kg($berat) . ' dari ' . $k['kode'] . $pesanNilai . '.', 'warning');
        ke('kerugian.php');
    }
    ke('kerugian.php');
}

if (isset($_GET['baru'])) {
    $r = array_merge(['tanggal' => hari_ini(), 'kulakan_id' => (int) ($_GET['kulakan_id'] ?? 0), 'jenis_rugi' => 'busuk', 'berat_kg' => '', 'catatan' => ''], $_SESSION['isian_rugi'] ?? []);
    unset($_SESSION['isian_rugi']);
    $pilihan = pilihan_kulakan_aktif();
    kepala('Catat busuk/susut', 'kerugian');
    ?>
    <h1 class="h4 mb-3">Catat busuk, susut atau hilang</h1>
    <form method="post" class="card kartu"><div class="card-body">
      <?= field_token() ?><input type="hidden" name="aksi" value="simpan">
      <div class="row g-3">
        <div class="col-6 col-md-3"><label class="form-label">Tanggal</label><input type="date" class="form-control" name="tanggal" value="<?= e($r['tanggal']) ?>" required></div>
        <div class="col-6 col-md-3"><label class="form-label">Jenis</label><select class="form-select" name="jenis_rugi">
          <?php foreach ($jenisRugi as $j => $t): ?><option value="<?= $j ?>"<?= $r['jenis_rugi'] === $j ? ' selected' : '' ?>><?= $t ?></option><?php endforeach; ?></select></div>
        <div class="col-md-6"><label class="form-label">Dari stok</label><select class="form-select" name="kulakan_id" required>
          <?php foreach ($pilihan as $kid => $k): ?><option value="<?= $kid ?>"<?= (int) $r['kulakan_id'] === $kid ? ' selected' : '' ?>><?= e(label_kulakan($k)) ?></option><?php endforeach; ?></select></div>
        <div class="col-6 col-md-3"><label class="form-label">Berat (kg)</label><input type="number" step="0.01" min="0" class="form-control" name="berat_kg" value="<?= e($r['berat_kg']) ?>" required></div>
        <div class="col-md-9"><label class="form-label">Catatan</label><input class="form-control" name="catatan" value="<?= e($r['catatan']) ?>" placeholder="contoh: tidak laku 2 hari, bau"></div>
      </div>
      <div class="form-text mt-2">Kerugian dihitung dengan HPP (modal per kg) kulakan tersebut, lalu mengurangi laba.</div>
    </div>
    <div class="card-footer bg-white d-flex gap-2"><button class="btn btn-warning"><i class="bi bi-save me-1"></i>Simpan</button><a class="btn btn-outline-secondary" href="kerugian.php">Batal</a></div>
    </form>
    <?php
    kaki();
    exit;
}

$dari = tanggal_valid($_GET['dari'] ?? date('Y-m-01'));
$sampai = tanggal_valid($_GET['sampai'] ?? hari_ini());
$hpp = peta_hpp();
$daftar = semua('SELECT r.*, k.kode, k.jenis FROM kerugian r JOIN kulakan k ON k.id = r.kulakan_id WHERE r.tanggal BETWEEN ? AND ? ORDER BY r.tanggal DESC, r.id DESC', [$dari, $sampai]);
$tot = ['kg' => 0.0, 'rp' => 0.0];
foreach ($daftar as $r) { $tot['kg'] += $r['berat_kg']; $tot['rp'] += $r['berat_kg'] * ($hpp[$r['kulakan_id']] ?? 0); }

kepala('Busuk/susut', 'kerugian');
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <h1 class="h4 mb-0">Busuk, susut &amp; hilang</h1>
  <a class="btn btn-warning" href="kerugian.php?baru=1"><i class="bi bi-plus-lg me-1"></i>Catat kerugian</a>
</div>
<form class="row g-2 align-items-end mb-3 no-print">
  <div class="col-6 col-md-3"><label class="form-label small">Dari</label><input type="date" class="form-control form-control-sm" name="dari" value="<?= e($dari) ?>"></div>
  <div class="col-6 col-md-3"><label class="form-label small">Sampai</label><input type="date" class="form-control form-control-sm" name="sampai" value="<?= e($sampai) ?>"></div>
  <div class="col-auto"><button class="btn btn-sm btn-outline-secondary">Tampilkan</button></div>
</form>
<div class="row g-3 mb-3">
  <?= kartu('Berat rusak/hilang', kg($tot['kg']), count($daftar) . ' catatan', 'exclamation-triangle', 'text-warning') ?>
  <?php if ($admin): ?><?= kartu('Nilai kerugian (modal)', rp($tot['rp']), 'Mengurangi laba', 'cash-stack', 'text-danger') ?><?php endif; ?>
</div>
<div class="card kartu"><div class="table-responsive">
<table class="table mb-0">
  <thead><tr><th>Tanggal</th><th>Jenis</th><th>Stok</th><th class="angka">Berat</th><?php if ($admin): ?><th class="angka">HPP/kg</th><th class="angka">Nilai rugi</th><?php endif; ?><th></th></tr></thead>
  <tbody>
  <?php foreach ($daftar as $r): $h = $hpp[$r['kulakan_id']] ?? 0; ?>
  <tr>
    <td><?= tgl($r['tanggal']) ?></td>
    <td><?= e($jenisRugi[$r['jenis_rugi']] ?? $r['jenis_rugi']) ?><div class="small text-secondary"><?= e($r['catatan']) ?></div></td>
    <td><a href="kulakan.php?id=<?= $r['kulakan_id'] ?>"><?= e($r['kode']) ?></a> <span class="badge badge-<?= e($r['jenis']) ?>"><?= label_jenis($r['jenis']) ?></span></td>
    <td class="angka"><?= kg($r['berat_kg']) ?></td>
    <?php if ($admin): ?><td class="angka"><?= rp($h) ?></td><td class="angka text-danger"><?= rp($r['berat_kg'] * $h) ?></td><?php endif; ?>
    <td class="text-end"><?= tombol_hapus('kerugian.php', (int) $r['id']) ?></td>
  </tr>
  <?php endforeach; if (!$daftar): ?><tr><td colspan="7" class="text-secondary">Tidak ada kerugian di periode ini. Bagus!</td></tr><?php endif; ?>
  </tbody>
</table>
</div></div>
<?php kaki();
