<?php try { $adaUser = (bool)current_user(); } catch (Throwable $t) { $adaUser = false; } if (!$adaUser) { $bare = true; } ?>
<?php if (!empty($bare)): ?><!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?= e($judul) ?></title><link rel="stylesheet" href="<?= e(url('assets/app.css')) ?>"></head><body><div class="login"><div class="box"><form><?php endif; ?>
<h1 style="font-size:24px"><?= e($judul) ?></h1>
<p class="muted" style="margin:0"><?= e($pesan) ?></p>
<a class="btn dark" href="<?= e(url('')) ?>">Kembali ke beranda</a>
<?php if (!empty($bare)): ?></form></div></div></body></html><?php endif; ?>
