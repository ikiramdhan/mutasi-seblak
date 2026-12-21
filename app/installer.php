<?php
declare(strict_types=1);

/** Buat tabel + data awal (aman dijalankan ulang). */
function install_database(PDO $pdo): void
{
    $sql = preg_replace('/^--.*$/m', '', file_get_contents(ROOT . '/database/schema.sql'));
    foreach (array_filter(array_map('trim', explode(";\n", $sql))) as $q) {
        $pdo->exec($q);
    }
    if ((int)$pdo->query('SELECT COUNT(*) FROM kategori')->fetchColumn() === 0) {
        $sql = preg_replace('/^--.*$/m', '', file_get_contents(ROOT . '/database/seed.sql'));
        foreach (array_filter(array_map('trim', explode(";\n", $sql))) as $q) {
            $pdo->exec($q);
        }
    }
}

/** true bila belum ada tabel users atau belum ada satu pun akun. */
function perlu_setup(): bool
{
    try {
        return (int)db()->query('SELECT COUNT(*) FROM users')->fetchColumn() === 0;
    } catch (PDOException $e) {
        return true;
    }
}

function setup_token_valid(): bool
{
    $token = (string)($GLOBALS['config']['app']['setup_token'] ?? '');
    $given = (string)($_GET['token'] ?? $_POST['token'] ?? '');
    return $token !== '' && hash_equals($token, $given);
}

function page_setup(): void
{
    if (!perlu_setup()) {
        redirect('login');
    }
    if (!setup_token_valid()) {
        http_response_code(403);
        render('error', ['bare' => true, 'judul' => 'Setup terkunci', 'pesan' => 'Buka tautan setup lengkap (dengan token) yang diberikan saat pemasangan.']);
        return;
    }
    render('setup', ['bare' => true, 'error' => null, 'nama' => '', 'email' => '']);
}

function do_setup(): void
{
    if (!perlu_setup()) {
        redirect('login');
    }
    if (!setup_token_valid()) {
        http_response_code(403);
        exit('Token setup tidak valid.');
    }
    $nama = trim((string)($_POST['nama'] ?? ''));
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $pass = (string)($_POST['password'] ?? '');
    $ulang = (string)($_POST['password2'] ?? '');
    $error = null;
    if ($nama === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Nama wajib diisi dan email harus valid.';
    } elseif (strlen($pass) < 8) {
        $error = 'Kata sandi minimal 8 karakter.';
    } elseif ($pass !== $ulang) {
        $error = 'Ulangi kata sandi belum sama.';
    }
    if ($error) {
        render('setup', ['bare' => true, 'error' => $error, 'nama' => $nama, 'email' => $email]);
        return;
    }
    $pdo = db();
    install_database($pdo);
    $pdo->prepare("INSERT INTO users (nama, email, password_hash, role) VALUES (?,?,?, 'super_admin')")
        ->execute([$nama, $email, password_hash($pass, PASSWORD_DEFAULT)]);
    session_regenerate_id(true);
    $_SESSION = ['uid' => (int)$pdo->lastInsertId()];
    flash('ok', 'Akun Super Admin dibuat. Mulai dengan upload CSV mutasi pertama.');
    redirect('upload');
}
