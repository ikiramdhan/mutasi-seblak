<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Setup · Mutasi Seblak Teh Wanti</title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap">
<link rel="stylesheet" href="<?= e(url('assets/app.css')) ?>?v=1">
</head>
<body>
<div class="login">
  <div class="box">
    <div class="hero">
      <span class="mark">S</span>
      <h1>Pasang Mutasi<br>Seblak Teh Wanti</h1>
    </div>
    <form method="post" action="<?= e(url('setup')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="token" value="<?= e((string)($_GET['token'] ?? $_POST['token'] ?? '')) ?>">
      <h2>Buat akun Super Admin</h2>
      <p class="muted" style="margin:0;font-size:13px">Halaman ini hanya muncul sekali. Setelah akun dibuat, halaman setup tertutup otomatis.</p>
      <?php if ($error): ?><div class="flash error" role="alert"><?= e($error) ?></div><?php endif; ?>
      <label class="f">Nama<input class="field" name="nama" value="<?= e($nama) ?>" required autofocus></label>
      <label class="f">Email<input class="field" type="email" name="email" value="<?= e($email) ?>" autocomplete="username" required></label>
      <label class="f">Kata sandi (min. 8 karakter)<input class="field" type="password" name="password" minlength="8" autocomplete="new-password" required></label>
      <label class="f">Ulangi kata sandi<input class="field" type="password" name="password2" minlength="8" autocomplete="new-password" required></label>
      <button class="btn dark" type="submit" style="height:52px;font-size:15px">Buat akun dan masuk</button>
    </form>
  </div>
</div>
</body>
</html>
