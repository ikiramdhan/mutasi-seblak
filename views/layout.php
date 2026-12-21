<?php
/** @var string $content */
$u = current_user();
$aktif = $aktif ?? '';
$ikon = [
    'estatement' => 'M4 5h16M4 10h16M4 15h10M4 20h7',
    'upload' => 'M12 16V4M7 9l5-5 5 5M4 20h16',
    'rekap' => 'M5 20V10M12 20V4M19 20v-7',
    'riwayat' => 'M12 7v5l3 2M21 12a9 9 0 1 1-3-6.7M21 4v5h-5',
    'pengaturan' => 'M4 7h10M18 7h2M4 17h4M12 17h8M16 5v4M10 15v4',
    'pengguna' => 'M16 19v-1a4 4 0 0 0-8 0v1M12 11a3 3 0 1 0 0-6 3 3 0 0 0 0 6z',
    'rekening' => 'M3 9l9-5 9 5M5 9v9M19 9v9M9 9v9M15 9v9M3 20h18',
];
$menu = [
    ['estatement', 'E-Statement', ''],
    ['upload', 'Upload CSV', 'upload'],
    ['rekap', 'Rekap cabang', 'rekap'],
    ['riwayat', 'Riwayat upload', 'upload#riwayat'],
    ['pengaturan', 'Pengaturan', 'pengaturan'],
];
$menuAdmin = [
    ['pengguna', 'Pengguna', 'pengaturan?tab=pengguna'],
    ['rekening', 'Rekening', 'pengaturan?tab=rekening'],
];
$svg = fn($k) => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' . $ikon[$k] . '"/></svg>';
?><!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#141415">
<link rel="manifest" href="<?= e(url('manifest.webmanifest')) ?>">
<link rel="icon" type="image/png" sizes="32x32" href="<?= e(url('icons/favicon-32.png')) ?>">
<link rel="apple-touch-icon" href="<?= e(url('icons/apple-touch-icon.png')) ?>">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black">
<meta name="apple-mobile-web-app-title" content="Mutasi STW">
<title><?= e(($judul ?? '') ? $judul . ' · ' : '') ?>Mutasi Seblak Teh Wanti</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600&family=JetBrains+Mono:wght@400;500;600&display=swap">
<link rel="stylesheet" href="<?= e(url('assets/app.css')) ?>?v=6">
</head>
<body>
<div class="app">
  <aside class="side" aria-label="Menu utama">
    <a class="brand" href="<?= e(url('')) ?>"><img class="mark" src="<?= e(url('assets/logo-tile.png')) ?>" alt=""><span><b>Mutasi</b><small>Seblak Teh Wanti</small></span></a>
    <nav class="nav">
      <span class="lbl">Keuangan</span>
      <?php foreach ($menu as [$k, $label, $href]): ?>
        <a href="<?= e(url($href)) ?>" class="<?= $aktif === $k ? 'on' : '' ?>"<?= $aktif === $k ? ' aria-current="page"' : '' ?>><?= $svg($k) ?><span><?= e($label) ?></span></a>
      <?php endforeach; ?>
    </nav>
    <?php if (is_super()): ?>
    <nav class="nav" aria-label="Super Admin">
      <span class="lbl">Super Admin</span>
      <?php foreach ($menuAdmin as [$k, $label, $href]): ?>
        <a href="<?= e(url($href)) ?>" class="<?= $aktif === $k ? 'on' : '' ?>"><?= $svg($k) ?><span><?= e($label) ?></span></a>
      <?php endforeach; ?>
    </nav>
    <?php endif; ?>
    <button type="button" class="btn js-install install-side" hidden><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 4v12M7 11l5 5 5-5M4 20h16"/></svg>Pasang aplikasi</button>
    <div class="me">
      <span class="av"><?= e(mb_strtoupper(mb_substr($u['nama'] ?? '?', 0, 2))) ?></span>
      <span class="who"><a href="<?= e(url('akun')) ?>" title="Akun saya"><?= e($u['nama'] ?? '') ?></a><small><?= e(role_label($u['role'] ?? '')) ?></small></span>
      <form method="post" action="<?= e(url('logout')) ?>"><?= csrf_field() ?><button type="submit" aria-label="Keluar" title="Keluar"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 4h4v16h-4M10 8l-4 4 4 4M6 12h10"/></svg></button></form>
    </div>
  </aside>

  <header class="topbar">
    <a class="brand" href="<?= e(url('')) ?>"><img class="mark" src="<?= e(url('assets/logo-tile.png')) ?>" alt=""><span><b>Mutasi</b><small>Seblak Teh Wanti</small></span></a>
    <div class="row" style="gap:8px;flex-wrap:nowrap">
      <button type="button" class="js-install install-top" hidden>Pasang</button>
      <form method="post" action="<?= e(url('logout')) ?>"><?= csrf_field() ?><button type="submit">Keluar</button></form>
    </div>
  </header>

  <main class="main" id="isi">
    <?php foreach (take_flash() as $f): ?>
      <div class="flash <?= e($f['type']) ?>" role="status"><?= e($f['msg']) ?></div>
    <?php endforeach; ?>
    <?= $content ?>
  </main>

  <nav class="bnav" aria-label="Menu">
    <?php foreach ([['estatement', 'Mutasi', ''], ['upload', 'Upload', 'upload'], ['rekap', 'Rekap', 'rekap'], ['pengaturan', 'Atur', 'pengaturan']] as [$k, $label, $href]): ?>
      <a href="<?= e(url($href)) ?>" class="<?= ($aktif === $k || ($k === 'pengaturan' && in_array($aktif, ['pengguna', 'rekening'], true))) ? 'on' : '' ?>"><?= $svg($k) ?><?= e($label) ?></a>
    <?php endforeach; ?>
  </nav>
</div>
<script src="<?= e(url('assets/app.js')) ?>?v=6"></script>
</body>
</html>
