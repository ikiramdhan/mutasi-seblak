<h1><?= e($judul) ?></h1>
<div class="empty" style="display:flex;flex-direction:column;gap:14px;align-items:center">
  <b style="font-size:17px;color:var(--ink)">Belum ada data mutasi</b>
  <span>Upload file CSV mutasi BCA pertama untuk mulai.</span>
  <a class="btn dark" href="<?= e(url('upload')) ?>">Upload CSV</a>
</div>
