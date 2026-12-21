<?php
declare(strict_types=1);
/**
 * Jalankan setelah git pull bila ada tabel baru:  php bin/migrate.php
 * Hanya membuat tabel yang belum ada; data tidak diubah.
 */
if (PHP_SAPI !== 'cli') {
    exit('Jalankan dari terminal: php bin/migrate.php');
}
require dirname(__DIR__) . '/app/bootstrap.php';
require ROOT . '/app/installer.php';

$sql = preg_replace('/^--.*$/m', '', file_get_contents(ROOT . '/database/schema.sql'));
foreach (array_filter(array_map('trim', explode(";\n", $sql))) as $q) {
    db()->exec($q);
}
migrate_columns(db());
echo "✓ Skema database terbaru\n";
