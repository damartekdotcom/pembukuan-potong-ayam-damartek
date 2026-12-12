<?php
require __DIR__ . '/inc/app.php';
require __DIR__ . '/inc/layout.php';
$u = wajib_login();
$admin = is_admin();

if (is_post()) {
    cek_token();
    $aksi = $_POST['aksi'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);

    if ($aksi === 'hapus' && $admin) {
        q('DELETE FROM penjualan WHERE id = ?', [$id]);
        pesan('Penjualan dihapus. Stok kembali bertambah.');
        ke('penjualan.php');
    }
    if ($aksi === 'lunas') {
        q('UPDATE penjualan SET dibayar = total WHERE id = ?', [$id]);
        pesan('Penjualan ditandai lunas.');
        $kembali = (string) ($_POST['kembali'] ?? '');
        ke(str_starts_with($kembali, 'penjualan.php') ? $kembali : 'penjualan.php');
    }
    if ($aksi === 'simpan') {
        if ($id && !$admin) { pesan('Hanya admin yang bisa mengubah penjualan.', 'warning'); ke('penjualan.php'); }
        $kulakanId = (int) ($_POST['kulakan_id'] ?? 0);
        $berat = angka($_POST['berat_kg'] ?? '');
        $harga = (int) round(angka($_POST['harga_per_kg'] ?? ''));
        $total = hitung_total_jual($berat, $harga);
        $dibayar = trim((string) ($_POST['dibayar'] ?? '')) === '' ? $total : (int) round(angka($_POST['dibayar']));
        $tanggal = tanggal_valid($_POST['tanggal'] ?? '');

        $galat = [];
        $k = $kulakanId ? satu_kulakan($kulakanId) : null;
        if (!$k) $galat[] = 'Pilih kulakan (stok) yang dijual.';
        if ($berat <= 0) $galat[] = 'Berat harus lebih dari 0.';
        if ($harga <= 0) $galat[] = 'Harga per kg harus diisi.';
        if ($k) {
            $lama = $id ? (float) nilai('SELECT berat_kg FROM penjualan WHERE id = ? AND kulakan_id = ?', [$id, $kulakanId]) : 0.0;
            $boleh = $k['h']['sisa_kg'] + $lama;
            if ($berat > $boleh + 0.001) $galat[] = 'Stok ' . $k['kode'] . ' tinggal ' . kg($boleh) . '.';
            if ($tanggal < $k['tanggal']) $galat[] = 'Tanggal jual tidak boleh sebelum tanggal kulakan (' . tgl($k['tanggal']) . ').';
        }
        if ($dibayar < 0 || $dibayar > $total) $galat[] = 'Jumlah dibayar harus antara 0 dan total.';
        if ($galat) {
            foreach ($galat as $g) pesan($g, 'danger');
            $_SESSION['isian_jual'] = $_POST;
            ke('penjualan.php?' . ($id ? 'ubah=' . $id : 'baru=1'));
        }
        $data = [
            'tanggal' => $tanggal, 'kulakan_id' => $kulakanId,
            'pelanggan_id' => ((int) ($_POST['pelanggan_id'] ?? 0)) ?: null,
            'barang' => trim((string) ($_POST['barang'] ?? '')) ?: 'Daging potong',
            'berat_kg' => $berat, 'harga_per_kg' => $harga, 'total' => $total, 'dibayar' => $dibayar,
            'catatan' => trim((string) ($_POST['catatan'] ?? '')),
        ];
        if ($id) {
            $set = implode(', ', array_map(fn($c) => "$c = ?", array_keys($data)));
            q("UPDATE penjualan SET $set WHERE id = ?", [...array_values($data), $id]);
            pesan('Penjualan diperbarui.');
        } else {
            $data['no_nota'] = trim((string) ($_POST['no_nota'] ?? '')) ?: nota_baru($tanggal);
            $data['dibuat_oleh'] = $u['id'];
            q('INSERT INTO penjualan (' . implode(', ', array_keys($data)) . ') VALUES (' . implode(', ', array_fill(0, count($data), '?')) . ')', array_values($data));
            pesan('Penjualan ' . kg($berat) . ' = ' . rp($total) . ' disimpan (nota ' . $data['no_nota'] . ').');
            if (!empty($_POST['lagi'])) {
                $_SESSION['isian_jual'] = ['no_nota' => $data['no_nota'], 'pelanggan_id' => $data['pelanggan_id'], 'tanggal' => $tanggal];
                ke('penjualan.php?baru=1');
            }
        }
        ke('penjualan.php');
    }
    ke('penjualan.php');
}

$pelanggan = semua('SELECT id, nama FROM pelanggan ORDER BY nama');

if (isset($_GET['baru']) || isset($_GET['ubah'])) {
    $id = (int) ($_GET['ubah'] ?? 0);
    if ($id && !$admin) ke('penjualan.php');
    $p = $id ? satu('SELECT * FROM penjualan WHERE id = ?', [$id]) : null;
    $p = array_merge(['tanggal' => hari_ini(), 'kulakan_id' => (int) ($_GET['kulakan_id'] ?? 0), 'pelanggan_id' => null, 'barang' => 'Daging potong',
        'berat_kg' => '', 'harga_per_kg' => '', 'dibayar' => '', 'catatan' => '', 'no_nota' => ''], $p ?? [], $_SESSION['isian_jual'] ?? []);
    unset($_SESSION['isian_jual']);
    $pilihan = pilihan_kulakan_aktif($p['kulakan_id'] ? (int) $p['kulakan_id'] : null);
    if (!$p['kulakan_id'] && $pilihan) $p['kulakan_id'] = array_key_first($pilihan); // stok paling lama dulu
    kepala($id ? 'Ubah penjualan' : 'Penjualan baru', 'penjualan');
    ?>
    <h1 class="h4 mb-3"><?= $id ? 'Ubah penjualan' : 'Catat penjualan' ?></h1>
    <?php if (!$pilihan): ?><div class="alert alert-warning">Belum ada stok. <a href="kulakan.php?baru=1">Catat kulakan dulu.</a></div><?php endif; ?>
    <form method="post" class="card kartu" data-hitung-total>
      <div class="card-body">
        <?= field_token() ?><input type="hidden" name="aksi" value="simpan"><input type="hidden" name="id" value="<?= $id ?>">
        <div class="row g-3">
          <div class="col-6 col-md-3"><label class="form-label">Tanggal</label><input type="date" class="form-control" name="tanggal" value="<?= e($p['tanggal']) ?>" required></div>
          <?php if (!$id): ?><div class="col-6 col-md-3"><label class="form-label">No. nota</label><input class="form-control" name="no_nota" value="<?= e($p['no_nota']) ?>" placeholder="otomatis"></div><?php endif; ?>
          <div class="col-md-6"><label class="form-label">Pelanggan</label>
            <select class="form-select" name="pelanggan_id"><option value="">Umum (eceran)</option>
            <?php foreach ($pelanggan as $c): ?><option value="<?= $c['id'] ?>"<?= (int) $p['pelanggan_id'] === (int) $c['id'] ? ' selected' : '' ?>><?= e($c['nama']) ?></option><?php endforeach; ?>
            </select></div>
          <div class="col-12"><label class="form-label">Diambil dari stok</label>
            <select class="form-select" name="kulakan_id" required>
            <?php foreach ($pilihan as $kid => $k): ?><option value="<?= $kid ?>"<?= (int) $p['kulakan_id'] === $kid ? ' selected' : '' ?>><?= e(label_kulakan($k)) ?></option><?php endforeach; ?>
            </select><div class="form-text">Urut dari stok paling lama, supaya yang lama terjual dulu.</div></div>
          <div class="col-md-4"><label class="form-label">Barang</label><input class="form-control" name="barang" value="<?= e($p['barang']) ?>" list="daftarBarang">
            <datalist id="daftarBarang"><option value="Daging potong"><option value="Utuh (karkas)"><option value="Paha"><option value="Dada"><option value="Ati ampela"><option value="Ceker"><option value="Kepala leher"><option value="Hidup"></datalist></div>
          <div class="col-6 col-md-2"><label class="form-label">Berat (kg)</label><input type="number" step="0.01" min="0" class="form-control" name="berat_kg" value="<?= e($p['berat_kg']) ?>" required></div>
          <div class="col-6 col-md-3"><label class="form-label">Harga per kg</label><input type="number" step="1" min="0" class="form-control" name="harga_per_kg" value="<?= e($p['harga_per_kg']) ?>" required></div>
          <div class="col-md-3"><label class="form-label">Dibayar</label><input type="number" step="1" min="0" class="form-control" name="dibayar" value="<?= e($p['dibayar']) ?>"<?= $id ? ' data-ikut="0"' : '' ?>>
            <div class="form-text">Isi kurang dari total bila pelanggan berutang.</div></div>
          <div class="col-12"><label class="form-label">Catatan</label><input class="form-control" name="catatan" value="<?= e($p['catatan']) ?>"></div>
        </div>
        <div class="mt-3 fs-5">Total: <b data-total>Rp 0</b></div>
      </div>
      <div class="card-footer bg-white d-flex flex-wrap gap-2">
        <button class="btn btn-utama"><i class="bi bi-save me-1"></i>Simpan</button>
        <?php if (!$id): ?><button class="btn btn-outline-success" name="lagi" value="1"><i class="bi bi-plus-lg me-1"></i>Simpan &amp; tambah barang di nota ini</button><?php endif; ?>
        <a class="btn btn-outline-secondary" href="penjualan.php">Batal</a>
      </div>
    </form>
    <?php
    kaki();
    exit;
}

// ---------- daftar ----------
$dari = tanggal_valid($_GET['dari'] ?? date('Y-m-01'));
$sampai = tanggal_valid($_GET['sampai'] ?? hari_ini());
$belum = !empty($_GET['belum']);
$sql = 'SELECT p.*, pl.nama AS nama_pelanggan, k.kode, k.jenis FROM penjualan p JOIN kulakan k ON k.id = p.kulakan_id LEFT JOIN pelanggan pl ON pl.id = p.pelanggan_id WHERE ';
$sql .= $belum ? 'p.total > p.dibayar' : 'p.tanggal BETWEEN ? AND ?';
$daftar = semua($sql . ' ORDER BY p.tanggal DESC, p.id DESC', $belum ? [] : [$dari, $sampai]);
$jumlah = ['kg' => 0.0, 'rp' => 0.0, 'utang' => 0.0];
foreach ($daftar as $p) { $jumlah['kg'] += $p['berat_kg']; $jumlah['rp'] += $p['total']; $jumlah['utang'] += $p['total'] - $p['dibayar']; }
$kembali = 'penjualan.php?' . http_build_query($_GET);

kepala('Penjualan', 'penjualan');
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <h1 class="h4 mb-0">Penjualan</h1>
  <a class="btn btn-utama" href="penjualan.php?baru=1"><i class="bi bi-cart-plus me-1"></i>Penjualan baru</a>
</div>
<form class="row g-2 align-items-end mb-3 no-print">
  <div class="col-6 col-md-3"><label class="form-label small">Dari</label><input type="date" class="form-control form-control-sm" name="dari" value="<?= e($dari) ?>"></div>
  <div class="col-6 col-md-3"><label class="form-label small">Sampai</label><input type="date" class="form-control form-control-sm" name="sampai" value="<?= e($sampai) ?>"></div>
  <div class="col-auto"><button class="btn btn-sm btn-outline-secondary">Tampilkan</button></div>
  <div class="col-auto"><a class="btn btn-sm <?= $belum ? 'btn-warning' : 'btn-outline-warning' ?>" href="penjualan.php?belum=1">Belum lunas</a></div>
</form>
<div class="row g-3 mb-3">
  <?= kartu($belum ? 'Penjualan belum lunas' : 'Total penjualan', rp($jumlah['rp']), kg($jumlah['kg']), 'cart-check') ?>
  <?= kartu('Belum dibayar', rp($jumlah['utang']), count($daftar) . ' transaksi', 'hourglass-split') ?>
</div>
<div class="card kartu"><div class="table-responsive">
<table class="table table-hover mb-0">
  <thead><tr><th>Tanggal / nota</th><th>Pelanggan</th><th>Stok</th><th class="angka">Berat</th><th class="angka">Harga/kg</th><th class="angka">Total</th><th class="angka">Kurang bayar</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($daftar as $p): $kurang = $p['total'] - $p['dibayar']; ?>
  <tr>
    <td><?= tgl($p['tanggal']) ?><div class="small text-secondary"><?= e($p['no_nota']) ?></div></td>
    <td><?= e($p['nama_pelanggan'] ?? 'Umum') ?><div class="small text-secondary"><?= e($p['barang']) ?></div></td>
    <td><a href="kulakan.php?id=<?= $p['kulakan_id'] ?>"><?= e($p['kode']) ?></a> <span class="badge badge-<?= e($p['jenis']) ?>"><?= label_jenis($p['jenis']) ?></span></td>
    <td class="angka"><?= kg($p['berat_kg']) ?></td>
    <td class="angka"><?= rp($p['harga_per_kg']) ?></td>
    <td class="angka fw-semibold"><?= rp($p['total']) ?></td>
    <td class="angka <?= $kurang > 0 ? 'text-danger' : 'text-secondary' ?>"><?= $kurang > 0 ? rp($kurang) : 'lunas' ?></td>
    <td class="text-end text-nowrap">
      <?php if ($kurang > 0): ?><form method="post" class="d-inline"><?= field_token() ?><input type="hidden" name="aksi" value="lunas"><input type="hidden" name="id" value="<?= $p['id'] ?>"><input type="hidden" name="kembali" value="<?= e($kembali) ?>"><button class="btn btn-sm btn-outline-success" title="Tandai lunas">Lunas</button></form><?php endif; ?>
      <?php if ($admin): ?><a class="btn btn-sm btn-outline-secondary" href="penjualan.php?ubah=<?= $p['id'] ?>" title="Ubah"><i class="bi bi-pencil"></i></a><?php endif; ?>
      <?= tombol_hapus('penjualan.php', (int) $p['id'], 'Hapus penjualan ini? Stok akan kembali bertambah.') ?>
    </td>
  </tr>
  <?php endforeach; if (!$daftar): ?><tr><td colspan="8" class="text-secondary">Belum ada penjualan di periode ini.</td></tr><?php endif; ?>
  </tbody>
</table>
</div></div>
<?php kaki();
