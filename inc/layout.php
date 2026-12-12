<?php
// Kepala dan kaki halaman (Bootstrap 5, ramah HP).
declare(strict_types=1);

function kepala(string $judul, string $aktif = ''): void
{
    $u = pengguna();
    $menu = [
        'index'      => ['Beranda', 'speedometer2'],
        'kulakan'    => ['Kulakan', 'truck'],
        'penjualan'  => ['Penjualan', 'cart-check'],
        'kerugian'   => ['Busuk/Susut', 'exclamation-triangle'],
        'biaya'      => ['Biaya', 'wallet2'],
        'pelanggan'  => ['Pelanggan', 'people'],
        'pemasok'    => ['Pemasok', 'shop'],
    ];
    if (is_admin()) {
        $menu['laporan']  = ['Laporan', 'graph-up-arrow'];
        $menu['pengguna'] = ['Pengguna', 'person-gear'];
    }
    ?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($judul) ?> · <?= e(cfg('nama_usaha')) ?></title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="assets/app.css">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-utama sticky-top">
  <div class="container-xl">
    <a class="navbar-brand fw-semibold" href="index.php"><i class="bi bi-egg-fried me-1"></i><?= e(cfg('nama_usaha')) ?></a>
    <?php if ($u): ?>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menuUtama" aria-label="Buka menu"><span class="navbar-toggler-icon"></span></button>
    <div class="collapse navbar-collapse" id="menuUtama">
      <ul class="navbar-nav me-auto">
        <?php foreach ($menu as $hal => [$teks, $ikon]): ?>
        <li class="nav-item"><a class="nav-link<?= $aktif === $hal ? ' active' : '' ?>" href="<?= $hal ?>.php"><i class="bi bi-<?= $ikon ?> me-1"></i><?= $teks ?></a></li>
        <?php endforeach; ?>
      </ul>
      <ul class="navbar-nav">
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown"><i class="bi bi-person-circle me-1"></i><?= e($u['nama']) ?> <span class="badge text-bg-light ms-1"><?= e($u['peran']) ?></span></a>
          <ul class="dropdown-menu dropdown-menu-end">
            <li><a class="dropdown-item" href="akun.php"><i class="bi bi-key me-1"></i>Ganti sandi</a></li>
            <li><a class="dropdown-item" href="keluar.php"><i class="bi bi-box-arrow-right me-1"></i>Keluar</a></li>
          </ul>
        </li>
      </ul>
    </div>
    <?php endif; ?>
  </div>
</nav>
<main class="container-xl py-3">
<?php foreach (ambil_pesan() as [$jenis, $teks]): ?>
  <div class="alert alert-<?= e($jenis) ?> alert-dismissible fade show" role="alert"><?= e($teks) ?><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button></div>
<?php endforeach; ?>
<?php
}

function kaki(): void
{
    ?>
</main>
<footer class="container-xl pb-4 small text-secondary">Pembukuan potong &amp; jual beli ayam dan bebek</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/app.js"></script>
</body>
</html>
<?php
}

/** Kartu angka kecil di beranda/laporan */
function kartu(string $judul, string $isi, string $ket = '', string $ikon = 'circle', string $kelas = ''): string
{
    return '<div class="col-6 col-lg-3"><div class="card kartu h-100"><div class="card-body">'
        . '<div class="d-flex justify-content-between text-secondary small"><span>' . e($judul) . '</span><i class="bi bi-' . e($ikon) . '"></i></div>'
        . '<div class="fs-4 fw-semibold mt-1 ' . e($kelas) . '">' . $isi . '</div>'
        . ($ket !== '' ? '<div class="small text-secondary">' . $ket . '</div>' : '')
        . '</div></div></div>';
}

/** Tombol hapus kecil (hanya admin) */
function tombol_hapus(string $aksi, int $id, string $tanya = 'Hapus data ini?'): string
{
    if (!is_admin()) return '';
    return '<form method="post" action="' . e($aksi) . '" class="d-inline" data-tanya="' . e($tanya) . '">' . field_token()
        . '<input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="' . $id . '">'
        . '<button class="btn btn-sm btn-outline-danger" title="Hapus"><i class="bi bi-trash"></i></button></form>';
}
