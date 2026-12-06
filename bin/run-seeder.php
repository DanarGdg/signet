<?php
declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));
require_once BASE_PATH . '/core/Database.php';

$args = array_slice($argv ?? [], 1);

if (in_array('--help', $args, true) || in_array('-h', $args, true)) {
    echo <<<TEXT
SIGNET Database Seeder CLI

Penggunaan:
  php bin/run-seeder.php [opsi]

Opsi:
  --fresh          Reset total schema public, lalu muat schema.sql + plpgsql.sql sebelum seeder
  --master         Hanya muat data master minimal (seeds_master.sql) tanpa data transaksi demo
  --demo           Muat data transaksional demo (seeds_demo.sql)
  --with-testing   Tambahkan data skenario pengujian otomatis (seeds_testing.sql)
  --help, -h       Tampilkan bantuan ini

Contoh cepat:
  php bin/run-seeder.php --fresh --master        Reset bersih hanya dengan data master (siap testing manual)
  php bin/run-seeder.php --fresh                 Reset bersih dengan data master + transaksi demo (seeds.sql)
  php bin/run-seeder.php --fresh --with-testing  Reset bersih lengkap untuk seluruh unit test
  php bin/run-seeder.php --demo                  Tambahkan data transaksi demo di atas data master

TEXT;
    exit(0);
}

$fresh = in_array('--fresh', $args, true);
$masterOnly = in_array('--master', $args, true);
$withDemo = in_array('--demo', $args, true);
$withTesting = in_array('--with-testing', $args, true);

$pdo = \Core\Database::getInstance()->getConnection();
if (!$pdo) {
    echo "Koneksi database gagal.\n";
    exit(1);
}

$files = [];
if ($fresh) {
    $files[] = BASE_PATH . '/database/schema.sql';
    $files[] = BASE_PATH . '/database/plpgsql.sql';
}

if ($masterOnly) {
    $files[] = BASE_PATH . '/database/seeds_master.sql';
    if ($withDemo) {
        $files[] = BASE_PATH . '/database/seeds_demo.sql';
    }
} elseif ($withDemo && !$fresh) {
    $files[] = BASE_PATH . '/database/seeds_demo.sql';
} else {
    $files[] = BASE_PATH . '/database/seeds.sql';
}

if ($withTesting) {
    $files[] = BASE_PATH . '/database/seeds_testing.sql';
}

foreach ($files as $file) {
    if (!file_exists($file)) {
        echo "File tidak ditemukan: " . basename($file) . "\n";
        exit(1);
    }
}

try {
    if ($fresh) {
        $pdo->exec('DROP SCHEMA public CASCADE; CREATE SCHEMA public;');
        echo "Schema public berhasil di-reset.\n";
    }

    foreach ($files as $file) {
        $sql = file_get_contents($file);
        if ($sql === false) {
            throw new \RuntimeException("Gagal membaca file: " . basename($file));
        }
        $pdo->exec($sql);
        echo basename($file) . " berhasil dieksekusi ke database signet_db!\n";
    }
} catch (\Throwable $e) {
    echo "Error eksekusi SQL: " . $e->getMessage() . "\n";
    exit(1);
}
