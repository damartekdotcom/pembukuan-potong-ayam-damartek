<?php
// Halaman bersama untuk daftar pelanggan dan pemasok.
declare(strict_types=1);

function halaman_kontak(string $tabel, string $judul, string $hal): void
{
    $admin = is_admin();
    $isPelanggan = $tabel === 'pelanggan';
    $kolomRelasi = $isPelanggan ? 'pelanggan_id' : 'pemasok_id';
    $tabelRelasi = $isPelanggan ? 'penjualan' : 'kulakan';

    if (is_post()) {
        cek_token();
        $aksi = $_POST['aksi'] ?? '';
        $id = (int) ($_POST['id'] ?? 0);
        if ($aksi === 'hapus' && $admin) {
            if ((int) nilai("SELECT COUNT(*) FROM $tabelRelasi WHERE $kolomRelasi = ?", [$id]) > 0) pesan('Tidak bisa dihapus karena sudah punya transaksi.', 'danger');
            else { q("DELETE FROM $tabel WHERE id = ?", [$id]); pesan('Data dihapus.'); }
        } elseif ($aksi === 'simpan') {
            $nama = trim((string) ($_POST['nama'] ?? ''));
            if ($nama === '') { pesan('Nama wajib diisi.', 'danger'); ke("$hal.php"); }
            $d = [$nama, trim((string) ($_POST['telepon'] ?? '')), trim((string) ($_POST['alamat'] ?? '')), trim((string) ($_POST['catatan'] ?? ''))];
            if ($id && $admin) q("UPDATE $tabel SET nama = ?, telepon = ?, alamat = ?, catatan = ? WHERE id = ?", [...$d, $id]);
            elseif (!$id) q("INSERT INTO $tabel (nama, telepon, alamat, catatan) VALUES (?, ?, ?, ?)", $d);
            pesan('Data ' . $nama . ' disimpan.');
        }
        ke("$hal.php");
    }

    if ($isPelanggan) {
        $daftar = semua('SELECT c.*, COUNT(p.id) AS transaksi, COALESCE(SUM(p.berat_kg), 0) AS kg, COALESCE(SUM(p.total), 0) AS rp, COALESCE(SUM(p.total - p.dibayar), 0) AS utang
                         FROM pelanggan c LEFT JOIN penjualan p ON p.pelanggan_id = c.id GROUP BY c.id, c.nama, c.telepon, c.alamat, c.catatan, c.dibuat_pada ORDER BY c.nama');
    } else {
        $daftar = semua('SELECT s.*, COUNT(k.id) AS transaksi, COALESCE(SUM(k.berat_beli_kg), 0) AS kg, COALESCE(SUM(k.berat_beli_kg * k.harga_beli_per_kg), 0) AS rp, 0 AS utang
                         FROM pemasok s LEFT JOIN kulakan k ON k.pemasok_id = s.id GROUP BY s.id, s.nama, s.telepon, s.alamat, s.catatan, s.dibuat_pada ORDER BY s.nama');
    }
    $ubah = isset($_GET['ubah']) && $admin ? satu("SELECT * FROM $tabel WHERE id = ?", [(int) $_GET['ubah']]) : null;
    $f = $ubah ?? ['id' => 0, 'nama' => '', 'telepon' => '', 'alamat' => '', 'catatan' => ''];

    kepala($judul, $hal);
    ?>
    <h1 class="h4 mb-3"><?= e($judul) ?></h1>
    <div class="row g-3">
      <div class="col-lg-4">
        <form method="post" class="card kartu"><div class="card-body">
          <h2 class="h6"><?= $ubah ? 'Ubah ' . e($f['nama']) : 'Tambah baru' ?></h2>
          <?= field_token() ?><input type="hidden" name="aksi" value="simpan"><input type="hidden" name="id" value="<?= (int) $f['id'] ?>">
          <label class="form-label">Nama</label><input class="form-control mb-2" name="nama" value="<?= e($f['nama']) ?>" required>
          <label class="form-label">Telepon / WA</label><input class="form-control mb-2" name="telepon" value="<?= e($f['telepon']) ?>" inputmode="tel">
          <label class="form-label">Alamat</label><input class="form-control mb-2" name="alamat" value="<?= e($f['alamat']) ?>">
          <label class="form-label">Catatan</label><input class="form-control mb-3" name="catatan" value="<?= e($f['catatan']) ?>">
          <button class="btn btn-utama w-100"><i class="bi bi-save me-1"></i>Simpan</button>
          <?php if ($ubah): ?><a href="<?= $hal ?>.php" class="btn btn-link w-100">Batal</a><?php endif; ?>
        </div></form>
      </div>
      <div class="col-lg-8"><div class="card kartu"><div class="table-responsive">
        <table class="table mb-0">
          <thead><tr><th>Nama</th><th class="angka">Transaksi</th><th class="angka"><?= $isPelanggan ? 'Total beli' : 'Total kulakan' ?></th><?php if ($isPelanggan): ?><th class="angka">Belum bayar</th><?php endif; ?><th></th></tr></thead>
          <tbody><?php foreach ($daftar as $c): ?>
            <tr><td class="fw-semibold"><?= e($c['nama']) ?><div class="small text-secondary fw-normal"><?= e(trim($c['telepon'] . ' · ' . $c['alamat'], ' ·')) ?></div></td>
              <td class="angka"><?= (int) $c['transaksi'] ?></td>
              <td class="angka"><?= rp($c['rp']) ?><div class="small text-secondary"><?= kg($c['kg']) ?></div></td>
              <?php if ($isPelanggan): ?><td class="angka <?= $c['utang'] > 0 ? 'text-danger' : 'text-secondary' ?>"><?= $c['utang'] > 0 ? rp($c['utang']) : '-' ?></td><?php endif; ?>
              <td class="text-end text-nowrap"><?php if ($admin): ?><a class="btn btn-sm btn-outline-secondary" href="<?= $hal ?>.php?ubah=<?= $c['id'] ?>"><i class="bi bi-pencil"></i></a><?php endif; ?><?= tombol_hapus("$hal.php", (int) $c['id'], 'Hapus ' . $c['nama'] . '?') ?></td></tr>
          <?php endforeach; if (!$daftar): ?><tr><td colspan="5" class="text-secondary">Belum ada data.</td></tr><?php endif; ?></tbody>
        </table>
      </div></div></div>
    </div>
    <?php
    kaki();
}
