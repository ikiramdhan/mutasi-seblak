<!doctype html>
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
<title>Masuk · Mutasi Seblak Teh Wanti</title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600&family=JetBrains+Mono:wght@400;500&display=swap">
<link rel="stylesheet" href="<?= e(url('assets/app.css')) ?>?v=6">
</head>
<body>
<div class="login">
  <div class="box">
    <div class="hero">
      <img class="mark" src="<?= e(url('assets/logo-tile.png')) ?>" alt="">
      <h1>Mutasi rekening<br>Seblak Teh Wanti</h1>
    </div>
    <form method="post" action="<?= e(url('login')) ?>">
      <?= csrf_field() ?>
      <h2>Masuk</h2>
      <?php if ($error): ?><div class="flash error" role="alert"><?= e($error) ?></div><?php endif; ?>
      <label class="f">Email
        <input class="field" type="email" name="email" value="<?= e($email) ?>" autocomplete="username" required autofocus>
      </label>
      <label class="f">Kata sandi
        <input class="field" type="password" name="password" autocomplete="current-password" required>
      </label>
      <button class="btn dark" type="submit" style="height:52px;font-size:15px">Masuk</button>
      <p class="muted" style="margin:0;font-size:12px;text-align:center">Akun dibuat oleh Super Admin. Lupa kata sandi? Minta Super Admin menggantinya.</p>
    </form>
  </div>
</div>
<script>if ('serviceWorker' in navigator) navigator.serviceWorker.register('<?= e(url('sw.js')) ?>').catch(function () {});</script>
</body>
</html>
