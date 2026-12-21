<h1>Akun saya</h1>
<section class="panel" style="max-width:520px">
  <div><b><?= e($user['nama']) ?></b><div class="muted"><?= e($user['email']) ?> · <?= e(role_label($user['role'])) ?></div></div>
  <form method="post" action="<?= e(url('akun')) ?>" style="display:flex;flex-direction:column;gap:12px">
    <?= csrf_field() ?>
    <label class="f">Kata sandi lama<input class="field" type="password" name="lama" required autocomplete="current-password"></label>
    <label class="f">Kata sandi baru (min. 8 karakter)<input class="field" type="password" name="baru" minlength="8" required autocomplete="new-password"></label>
    <button class="btn dark" type="submit">Ganti kata sandi</button>
  </form>
</section>
