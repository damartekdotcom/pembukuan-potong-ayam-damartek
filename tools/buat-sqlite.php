<?php
// Membuat database SQLite dari database.sql (MySQL), untuk uji hitungan dan pratinjau.
// Pakai: php tools/buat-sqlite.php /path/hasil.sqlite
declare(strict_types=1);
$tujuan = $argv[1] ?? (sys_get_temp_dir() . '/potong-uji.sqlite');
$sql = file_get_contents(__DIR__ . '/../database.sql');
$sql = preg_replace('/^SET .*$/m', '', $sql);
$sql = str_replace('INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY', 'INTEGER PRIMARY KEY AUTOINCREMENT', $sql);
$sql = str_replace(' UNSIGNED', '', $sql);
$sql = preg_replace('/\)\s*ENGINE=[^;]*;/', ');', $sql);
@unlink($tujuan);
$pdo = new PDO('sqlite:' . $tujuan, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$pdo->exec('PRAGMA foreign_keys = ON');
$pdo->exec($sql);
echo "SQLite dibuat: $tujuan\n";
