<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';
require ROOT . '/app/controllers.php';
require ROOT . '/app/installer.php';

start_session();
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$base = base_path();
if ($base !== '' && str_starts_with($path, $base)) {
    $path = substr($path, strlen($base));
}
$path = '/' . trim(preg_replace('#^/public#', '', $path), '/');
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

$routes = [
    'GET /setup' => 'page_setup',
    'POST /setup' => 'do_setup',
    'GET /login' => 'page_login',
    'POST /login' => 'do_login',
    'POST /logout' => 'do_logout',
    'GET /' => 'page_statement',
    'POST /transaksi/simpan' => 'do_simpan_transaksi',
    'GET /upload' => 'page_upload',
    'POST /upload' => 'do_upload',
    'GET /rekap' => 'page_rekap',
    'GET /pengaturan' => 'page_pengaturan',
    'POST /pengaturan' => 'do_pengaturan',
    'GET /ekspor/excel' => 'do_ekspor_excel',
    'GET /cetak' => 'page_cetak',
    'GET /akun' => 'page_akun',
    'POST /akun' => 'do_akun',
];

$handler = $routes["$method $path"] ?? null;
try {
    if (!$handler) {
        http_response_code(404);
        render('error', ['judul' => 'Halaman tidak ditemukan', 'pesan' => 'Alamat ini tidak ada.']);
        exit;
    }
    if ($method === 'POST') {
        check_csrf();
    }
    $handler();
} catch (Throwable $ex) {
    error_log('[mutasi] ' . $ex);
    http_response_code(500);
    $pesan = !empty($GLOBALS['config']['app']['debug']) ? $ex->getMessage() : 'Terjadi kesalahan di server. Coba lagi, atau hubungi Super Admin.';
    render('error', ['judul' => 'Terjadi kesalahan', 'pesan' => $pesan]);
}
