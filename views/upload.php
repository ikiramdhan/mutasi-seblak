<header style="display:flex;flex-direction:column;gap:6px">
  <h1>Upload CSV mutasi</h1>
  <p class="muted" style="margin:0;max-width:720px">Ambil file CSV dari KlikBCA atau MyBCA. Transaksi yang sudah tersimpan otomatis dilewati, jadi file yang tanggalnya tumpang tindih aman di-upload.</p>
</header>

<div class="row" style="gap:20px;align-items:stretch">
  <form class="drop" method="post" enctype="multipart/form-data" action="<?= e(url('upload')) ?>">
    <?= csrf_field() ?>
    <span class="up"><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 16V4M7 9l5-5 5 5M4 20h16"/></svg></span>
    <span style="font-size:17px;font-weight:700" class="fname">Tarik file CSV ke sini</span>
    <span class="muted">atau <u>pilih file</u> · format .CSV dari BCA, maks. <?= (int)$maxMb ?> MB</span>
    <label class="sr" for="csv">File CSV mutasi</label>
    <input type="file" id="csv" name="csv" accept=".csv,text/csv" required>
    <noscript><button class="btn dark" type="submit" style="position:relative;z-index:1">Upload</button></noscript>
  </form>

  <?php if ($hasil): ?>
  <section class="panel" style="flex:1 1 420px" aria-label="Hasil upload">
    <div class="between" style="align-items:flex-start">
      <div style="display:flex;flex-direction:column;gap:4px;min-width:0">
        <span style="font-size:12px;font-weight:600;color:var(--ok)">✓ Upload selesai</span>
        <span style="font-size:15px;font-weight:700;overflow-wrap:anywhere"><?= e($hasil['nama_file']) ?></span>
        <span class="muted" style="font-size:13px"><?= e($hasil['bank'] . ' ' . $hasil['nomor'] . ' · ' . $hasil['nama_pemilik'] . ' · periode ' . rentang_tgl($hasil['periode_awal'], $hasil['periode_akhir'])) ?></span>
      </div>
      <a class="btn dark" href="<?= e(url('') . '?rek=' . (int)$hasil['rekening_id']) ?>">Lihat e-statement</a>
    </div>
    <div class="stat3">
      <div style="background:var(--in-bg);color:var(--in)"><b><?= (int)$hasil['baru'] ?></b>transaksi baru</div>
      <div style="background:#F0F0EC"><b><?= (int)$hasil['dilewati'] ?></b><span class="muted">dilewati, sudah ada</span></div>
      <div style="background:var(--warn-chip);color:var(--warn)"><b><?= (int)$hasil['pending_baru'] ?></b>pending<?= $hasil['pending_diganti'] ? ' (ganti ' . (int)$hasil['pending_diganti'] . ' lama)' : '' ?></div>
    </div>
    <ul class="checks">
      <?php foreach ($hasil['cek'] as $c): ?>
        <li><span class="<?= $c['ok'] ? 'y' : 'n' ?>" aria-hidden="true"><?= $c['ok'] ? '✓' : '✗' ?></span><span><?= e($c['teks']) ?></span></li>
      <?php endforeach; ?>
      <?php if ($hasil['belum']): ?>
        <li class="warn"><span aria-hidden="true" style="font-weight:700">!</span><span><?= count($hasil['belum']) ?> pengirim belum dipetakan ke cabang: <?= e(implode(', ', $hasil['belum'])) ?> · <a href="<?= e(url('pengaturan')) ?>" style="color:var(--warn);font-weight:600">Atur sekarang</a></span></li>
      <?php endif; ?>
    </ul>
  </section>
  <?php else: ?>
  <section class="panel" style="flex:1 1 420px">
    <h2>Cara mengambil CSV dari BCA</h2>
    <ol style="margin:0;padding-left:20px;display:flex;flex-direction:column;gap:6px">
      <li>Buka KlikBCA Bisnis/Individu atau MyBCA, menu <b>Mutasi Rekening</b>.</li>
      <li>Pilih rekening dan rentang tanggal, lalu unduh dalam format <b>CSV</b>.</li>
      <li>Upload file itu di sini. Boleh mengulang tanggal yang sudah pernah di-upload.</li>
    </ol>
  </section>
  <?php endif; ?>
</div>

<section style="display:flex;flex-direction:column;gap:10px" id="riwayat">
  <h2>Riwayat upload</h2>
  <?php if (!$riwayat): ?>
    <div class="empty">Belum ada file yang di-upload.</div>
  <?php else: ?>
  <div class="scroll">
    <table class="t" style="min-width:860px">
      <thead><tr><th scope="col" style="width:15%">Waktu upload</th><th scope="col" style="width:27%">File</th><th scope="col" style="width:14%">Rekening</th><th scope="col" style="width:12%">Periode isi</th><th scope="col" style="width:8%;text-align:right">Baru</th><th scope="col" style="width:9%;text-align:right">Dilewati</th><th scope="col" style="width:8%;text-align:right">Pending</th><th scope="col" style="width:14%">Oleh</th></tr></thead>
      <tbody>
      <?php foreach ($riwayat as $r):
          $cek = json_decode((string)$r['cek_json'], true) ?: [];
          $bad = array_filter($cek, fn($c) => !$c['ok']); ?>
        <tr>
          <td><?= e(tgl_pendek(substr($r['created_at'], 0, 10)) . ', ' . substr($r['created_at'], 11, 5)) ?></td>
          <td style="overflow-wrap:anywhere"><?= e($r['nama_file']) ?><?php if ($bad): ?><br><span class="chip warn" title="<?= e(implode(' · ', array_column($bad, 'teks'))) ?>">Ada peringatan</span><?php endif; ?></td>
          <td><?= e($r['bank'] . ' ' . $r['nomor']) ?></td>
          <td><?= e(rentang_tgl($r['periode_awal'], $r['periode_akhir'])) ?></td>
          <td class="r in"><?= (int)$r['baru'] ?></td>
          <td class="r"><?= (int)$r['dilewati'] ?></td>
          <td class="r"><?= (int)$r['pending_baru'] ?></td>
          <td><?= e($r['user_nama'] ?? '—') ?><?php if ($r['user_role']): ?><br><span class="muted" style="font-size:12px"><?= e(role_label($r['user_role'])) ?></span><?php endif; ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</section>
