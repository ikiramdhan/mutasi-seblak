<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#1C1F24">
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns=%27http://www.w3.org/2000/svg%27 viewBox=%270 0 32 32%27%3E%3Crect width=%2732%27 height=%2732%27 rx=%278%27 fill=%27%23E8562A%27/%3E%3Ctext x=%2716%27 y=%2722%27 font-size=%2718%27 font-family=%27Arial%27 font-weight=%27700%27 fill=%27white%27 text-anchor=%27middle%27%3ES%3C/text%3E%3C/svg%3E">
<title>Masuk · Mutasi Seblak Teh Wanti</title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap">
<link rel="stylesheet" href="<?= e(url('assets/app.css')) ?>?v=1">
</head>
<body>
<div class="login">
  <div class="box">
    <div class="hero">
      <span class="mark">S</span>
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
</body>
</html>
