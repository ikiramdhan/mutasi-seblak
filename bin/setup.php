<?php
declare(strict_types=1);
/**
 * Jalankan sekali lewat SSH:  php bin/setup.php
 * Membuat tabel, mengisi data awal, lalu membuat akun Super Admin pertama.
 * Aman dijalankan ulang: tabel yang sudah ada tidak diubah, data awal tidak digandakan.
 */
if (PHP_SAPI !== 'cli') {
    exit('Jalankan dari terminal: php bin/setup.php');
}
require dirname(__DIR__) . '/app/bootstrap.php';

$pdo = db();
foreach (['schema.sql', 'seed_if_empty'] as $step) {
    if ($step === 'schema.sql') {
        $sql = preg_replace('/^--.*$/m', '', file_get_contents(ROOT . '/database/schema.sql'));
        foreach (array_filter(array_map('trim', explode(";\n", $sql))) as $q) {
            $pdo->exec($q);
        }
        echo "✓ Tabel siap\n";
    } else {
        $ada = (int)$pdo->query('SELECT COUNT(*) FROM kategori')->fetchColumn();
        if ($ada === 0) {
            $sql = file_get_contents(ROOT . '/database/seed.sql');
            $sql = preg_replace('/^--.*$/m', '', $sql);
            foreach (array_filter(array_map('trim', explode(";\n", $sql))) as $q) {
                $pdo->exec($q);
            }
            echo "✓ Data awal (kategori, aturan, cabang, PIC) diisi\n";
        } else {
            echo "• Data awal sudah ada, dilewati\n";
        }
    }
}

$jumlahAdmin = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'super_admin'")->fetchColumn();
if ($jumlahAdmin > 0 && !in_array('--admin-baru', $argv, true)) {
    echo "• Sudah ada $jumlahAdmin Super Admin. Pakai --admin-baru untuk menambah lagi.\n";
    exit(0);
}

function tanya(string $label, bool $rahasia = false): string
{
    echo $label;
    if ($rahasia && DIRECTORY_SEPARATOR === '/' && function_exists('posix_isatty') && posix_isatty(STDIN)) {
        system('stty -echo');
        $v = trim((string)fgets(STDIN));
        system('stty echo');
        echo "\n";
        return $v;
    }
    return trim((string)fgets(STDIN));
}

echo "\nBuat akun Super Admin\n";
$nama = tanya('Nama   : ');
$email = strtolower(tanya('Email  : '));
$pass = tanya('Sandi (min. 8 karakter): ', true);
if ($nama === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) < 8) {
    fwrite(STDERR, "✗ Nama wajib, email harus valid, sandi minimal 8 karakter.\n");
    exit(1);
}
$pdo->prepare("INSERT INTO users (nama, email, password_hash, role) VALUES (?,?,?, 'super_admin')")
    ->execute([$nama, $email, password_hash($pass, PASSWORD_DEFAULT)]);
echo "✓ Super Admin $email dibuat. Silakan login.\n";
