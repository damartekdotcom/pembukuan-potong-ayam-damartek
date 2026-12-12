<?php
// Inti aplikasi: koneksi database, login, helper tampilan.
declare(strict_types=1);

require __DIR__ . '/hitung.php';

$fileConfig = getenv('POTONG_CONFIG') ?: __DIR__ . '/config.php';
if (!is_file($fileConfig)) {
    http_response_code(500);
    exit('Belum ada inc/config.php. Salin inc/config.example.php menjadi inc/config.php lalu isi data database. Lihat README.md.');
}
$GLOBALS['CONFIG'] = require $fileConfig;
date_default_timezone_set(cfg('zona_waktu', 'Asia/Jakarta'));

if (session_status() === PHP_SESSION_NONE && PHP_SAPI !== 'cli') {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax',
        'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')]);
    session_name('potong_sesi');
    session_start();
}

function cfg(string $k, $bawaan = null) { return $GLOBALS['CONFIG'][$k] ?? $bawaan; }

function db(): PDO
{
    static $pdo = null;
    if ($pdo) return $pdo;
    $opsi = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC];
    if (cfg('db_driver') === 'sqlite') {          // dipakai untuk uji dan pratinjau
        $pdo = new PDO('sqlite:' . cfg('db_file'), null, null, $opsi);
        $pdo->exec('PRAGMA foreign_keys = ON');
    } else {
        $dsn = sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', cfg('db_host', 'localhost'), cfg('db_name'));
        $pdo = new PDO($dsn, cfg('db_user'), cfg('db_pass'), $opsi);
    }
    return $pdo;
}

function q(string $sql, array $p = []): PDOStatement { $s = db()->prepare($sql); $s->execute($p); return $s; }
function semua(string $sql, array $p = []): array { return q($sql, $p)->fetchAll(); }
function satu(string $sql, array $p = []): ?array { $r = q($sql, $p)->fetch(); return $r ?: null; }
function nilai(string $sql, array $p = []) { return q($sql, $p)->fetchColumn(); }

// ---------- tampilan ----------
function e($s): string { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }
function rp($n): string { $n = (float) $n; return ($n < 0 ? '-Rp ' : 'Rp ') . number_format(abs(round($n)), 0, ',', '.'); }
function kg($n): string
{
    $n = round((float) $n, 2);
    $t = number_format($n, 2, ',', '.');
    $t = rtrim(rtrim($t, '0'), ',');
    return $t . ' kg';
}
function persen($n): string { return number_format((float) $n, 1, ',', '.') . '%'; }
function tgl(?string $t): string
{
    if (!$t) return '-';
    $bln = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $ts = strtotime($t);
    return date('j', $ts) . ' ' . $bln[(int) date('n', $ts)] . ' ' . date('Y', $ts);
}
function nama_bulan(string $ym): string
{
    $bln = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    return $bln[(int) substr($ym, 5, 2)] . ' ' . substr($ym, 0, 4);
}
function hari_ini(): string { return date('Y-m-d'); }
function warna_laba($n): string { return (float) $n < 0 ? 'text-danger' : 'text-success'; }
function label_jenis(string $j): string { return $j === 'bebek' ? 'Bebek' : 'Ayam'; }

/** Angka dari form: terima "1.250,5", "1250.5" atau "1250". */
function angka($v): float
{
    $v = trim((string) $v);
    if ($v === '') return 0.0;
    $v = str_replace(' ', '', $v);
    if (str_contains($v, ',') && str_contains($v, '.')) { $v = str_replace('.', '', $v); $v = str_replace(',', '.', $v); }
    elseif (str_contains($v, ',')) { $v = str_replace(',', '.', $v); }
    return is_numeric($v) ? (float) $v : 0.0;
}
function tanggal_valid(?string $t): string
{
    $d = DateTime::createFromFormat('Y-m-d', (string) $t);
    return ($d && $d->format('Y-m-d') === $t) ? $t : hari_ini();
}

// ---------- pesan & keamanan ----------
function pesan(string $teks, string $jenis = 'success'): void { $_SESSION['pesan'][] = [$jenis, $teks]; }
function ambil_pesan(): array { $p = $_SESSION['pesan'] ?? []; unset($_SESSION['pesan']); return $p; }
function ke(string $url): never { header('Location: ' . $url); exit; }

function token(): string
{
    if (empty($_SESSION['token'])) $_SESSION['token'] = bin2hex(random_bytes(16));
    return $_SESSION['token'];
}
function field_token(): string { return '<input type="hidden" name="token" value="' . e(token()) . '">'; }
function cek_token(): void
{
    if (!hash_equals($_SESSION['token'] ?? '', (string) ($_POST['token'] ?? ''))) {
        http_response_code(400);
        exit('Sesi formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.');
    }
}
function is_post(): bool { return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST'; }

// ---------- login & peran ----------
function pengguna(): ?array
{
    static $u = false;
    if ($u !== false) return $u;
    $id = $_SESSION['uid'] ?? null;
    $u = $id ? satu('SELECT id, nama, username, peran, harus_ganti_sandi FROM pengguna WHERE id = ? AND aktif = 1', [$id]) : null;
    return $u;
}
function is_admin(): bool { return (pengguna()['peran'] ?? '') === 'admin'; }

/** Wajib login. $hanyaAdmin = true untuk halaman pemilik saja. */
function wajib_login(bool $hanyaAdmin = false): array
{
    $u = pengguna();
    if (!$u) ke('login.php');
    $hal = basename($_SERVER['SCRIPT_NAME'] ?? '');
    if ((int) $u['harus_ganti_sandi'] === 1 && !in_array($hal, ['akun.php', 'keluar.php'], true)) {
        pesan('Demi keamanan, ganti sandi bawaan dulu sebelum memakai aplikasi.', 'warning');
        ke('akun.php');
    }
    if ($hanyaAdmin && $u['peran'] !== 'admin') {
        pesan('Halaman itu hanya untuk pemilik (admin).', 'warning');
        ke('index.php');
    }
    return $u;
}

// ---------- data kulakan ----------
/** Ambil kulakan beserta total jual, total rugi dan semua hasil hitungannya. */
function daftar_kulakan(string $where = '1=1', array $p = [], string $urut = 'k.tanggal DESC, k.id DESC'): array
{
    $sql = "SELECT k.*, s.nama AS nama_pemasok,
                   COALESCE(j.kg, 0) AS jual_kg, COALESCE(j.rp, 0) AS jual_rp, COALESCE(r.kg, 0) AS rugi_kg
            FROM kulakan k
            LEFT JOIN pemasok s ON s.id = k.pemasok_id
            LEFT JOIN (SELECT kulakan_id, SUM(berat_kg) AS kg, SUM(total) AS rp FROM penjualan GROUP BY kulakan_id) j ON j.kulakan_id = k.id
            LEFT JOIN (SELECT kulakan_id, SUM(berat_kg) AS kg FROM kerugian GROUP BY kulakan_id) r ON r.kulakan_id = k.id
            WHERE $where ORDER BY $urut";
    $hasil = [];
    foreach (semua($sql, $p) as $k) {
        $k['h'] = hitung_kulakan($k, (float) $k['jual_kg'], (float) $k['jual_rp'], (float) $k['rugi_kg']);
        $hasil[$k['id']] = $k;
    }
    return $hasil;
}
function satu_kulakan(int $id): ?array { $d = daftar_kulakan('k.id = ?', [$id]); return $d[$id] ?? null; }

/** HPP per kg semua kulakan: [id => hpp]. */
function peta_hpp(): array
{
    $peta = [];
    foreach (daftar_kulakan() as $id => $k) $peta[$id] = $k['h']['hpp_per_kg'];
    return $peta;
}

/** Pilihan kulakan yang masih punya sisa stok, untuk dropdown jual / rugi. */
function pilihan_kulakan_aktif(?int $termasuk = null): array
{
    $hasil = [];
    foreach (daftar_kulakan("k.status = 'aktif'", [], 'k.tanggal ASC, k.id ASC') as $id => $k) {
        if ($k['h']['sisa_kg'] > 0.001 || $id === $termasuk) $hasil[$id] = $k;
    }
    if ($termasuk && !isset($hasil[$termasuk]) && ($k = satu_kulakan($termasuk))) $hasil[$termasuk] = $k;
    return $hasil;
}
function label_kulakan(array $k): string
{
    return $k['kode'] . ' · ' . label_jenis($k['jenis']) . ' · ' . tgl($k['tanggal']) . ' · sisa ' . kg($k['h']['sisa_kg']);
}

/** Kode kulakan berikutnya, contoh K-20261212-01 */
function kode_kulakan_baru(string $tanggal): string
{
    $awal = 'K-' . str_replace('-', '', $tanggal) . '-';
    $n = (int) nilai('SELECT COUNT(*) FROM kulakan WHERE kode LIKE ?', [$awal . '%']);
    return $awal . str_pad((string) ($n + 1), 2, '0', STR_PAD_LEFT);
}
function nota_baru(string $tanggal): string
{
    $awal = 'J-' . str_replace('-', '', $tanggal) . '-';
    $n = (int) nilai('SELECT COUNT(DISTINCT no_nota) FROM penjualan WHERE no_nota LIKE ?', [$awal . '%']);
    return $awal . str_pad((string) ($n + 1), 3, '0', STR_PAD_LEFT);
}
