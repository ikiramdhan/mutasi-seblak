<?php
declare(strict_types=1);

function e(?string $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** 1234567.5 -> "1.234.567,50" (desimal hanya jika ada) */
function angka($n, bool $paksaDesimal = false): string
{
    $n = (float)$n;
    $punyaDesimal = abs($n - round($n)) > 0.004;
    return number_format($n, ($punyaDesimal || $paksaDesimal) ? 2 : 0, ',', '.');
}

function rp($n): string
{
    return 'Rp ' . angka(round((float)$n));
}

const NAMA_HARI = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
const NAMA_BULAN = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
const BULAN_PENDEK = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

function tgl_panjang(?string $ymd): string
{
    if (!$ymd) {
        return '';
    }
    $t = strtotime($ymd);
    return NAMA_HARI[(int)date('w', $t)] . ', ' . (int)date('j', $t) . ' ' . NAMA_BULAN[(int)date('n', $t)] . ' ' . date('Y', $t);
}

function tgl_pendek(?string $ymd, bool $tahun = true): string
{
    if (!$ymd) {
        return '';
    }
    $t = strtotime($ymd);
    return (int)date('j', $t) . ' ' . BULAN_PENDEK[(int)date('n', $t)] . ($tahun ? ' ' . date('Y', $t) : '');
}

function rentang_tgl(?string $a, ?string $b): string
{
    if (!$a || !$b) {
        return '—';
    }
    if (substr($a, 0, 7) === substr($b, 0, 7)) {
        return (int)substr($a, 8, 2) . '–' . tgl_pendek($b);
    }
    return tgl_pendek($a) . ' – ' . tgl_pendek($b);
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

/** Path dasar aplikasi (tanpa /public bila diakses lewat .htaccess di folder induk). */
function base_path(): string
{
    $base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
    return preg_replace('#/public$#', '', $base);
}

function url(string $path = ''): string
{
    return base_path() . '/' . ltrim($path, '/');
}

function flash(string $type, string $msg): void
{
    $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg];
}

function take_flash(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function check_csrf(): void
{
    $t = $_POST['_csrf'] ?? '';
    if (!is_string($t) || !hash_equals($_SESSION['csrf'] ?? '', $t)) {
        http_response_code(419);
        exit('Sesi kedaluwarsa. Muat ulang halaman lalu coba lagi.');
    }
}

function current_user(): ?array
{
    static $user = false;
    if ($user === false) {
        $user = null;
        if (!empty($_SESSION['uid'])) {
            $st = db()->prepare('SELECT id, nama, email, role FROM users WHERE id = ? AND aktif = 1');
            $st->execute([$_SESSION['uid']]);
            $user = $st->fetch() ?: null;
        }
    }
    return $user;
}

function require_login(): array
{
    $u = current_user();
    if (!$u) {
        redirect('login');
    }
    return $u;
}

function is_super(): bool
{
    return (current_user()['role'] ?? '') === 'super_admin';
}

function require_super(): void
{
    if (!is_super()) {
        http_response_code(403);
        render('error', ['judul' => 'Tidak punya akses', 'pesan' => 'Halaman ini khusus Super Admin.']);
        exit;
    }
}

function render(string $view, array $data = []): void
{
    extract($data, EXTR_SKIP);
    $viewFile = ROOT . '/views/' . $view . '.php';
    ob_start();
    require $viewFile;
    $content = ob_get_clean();
    if (!empty($bare)) {
        echo $content;
        return;
    }
    require ROOT . '/views/layout.php';
}

function role_label(string $r): string
{
    return $r === 'super_admin' ? 'Super Admin' : 'Finance';
}

/** Semua rekening aktif + id rekening terpilih (dari query/session). */
function rekening_aktif(): array
{
    $list = db()->query('SELECT * FROM rekening WHERE aktif = 1 ORDER BY id')->fetchAll();
    $id = (int)($_GET['rek'] ?? $_SESSION['rek'] ?? 0);
    $pilih = null;
    foreach ($list as $r) {
        if ((int)$r['id'] === $id) {
            $pilih = $r;
        }
    }
    if (!$pilih && $list) {
        $pilih = $list[0];
    }
    if ($pilih) {
        $_SESSION['rek'] = (int)$pilih['id'];
    }
    return [$list, $pilih];
}

function q(array $override = []): string
{
    $p = array_merge($_GET, $override);
    unset($p['r']);
    $p = array_filter($p, fn($v) => $v !== '' && $v !== null);
    return $p ? '?' . http_build_query($p) : '';
}

function valid_date(?string $s): ?string
{
    if (!$s || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $s)) {
        return null;
    }
    [$y, $m, $d] = array_map('intval', explode('-', $s));
    return checkdate($m, $d, $y) ? $s : null;
}
