<?php
$arah = $_GET['arah'] ?? '';
$back = q();
$salin = fn($n) => (abs($n - round($n)) > 0.004) ? number_format((float)$n, 2, ',', '') : (string)(int)round((float)$n);
?>
<header class="between">
  <div style="display:flex;flex-direction:column;gap:8px">
    <h1>E-Statement</h1>
    <form method="get" class="row" action="<?= e(url('')) ?>">
      <?php if (count($reks) > 1): ?>
        <label class="sr" for="rek">Rekening</label>
        <select id="rek" name="rek" class="field js-auto" style="height:40px">
          <?php foreach ($reks as $r): ?>
            <option value="<?= (int)$r['id'] ?>" <?= (int)$r['id'] === (int)$rek['id'] ? 'selected' : '' ?>><?= e($r['bank'] . ' · ' . $r['nomor'] . ($r['label'] && $r['label'] !== $r['bank'] . ' ' . $r['nomor'] ? ' · ' . $r['label'] : '')) ?></option>
          <?php endforeach; ?>
        </select>
      <?php else: ?>
        <span class="pill"><b><?= e($rek['bank']) ?></b><span class="muted"><?= e($rek['nomor'] . ' · ' . $rek['nama_pemilik']) ?></span></span>
        <input type="hidden" name="rek" value="<?= (int)$rek['id'] ?>">
      <?php endif; ?>
      <label class="sr" for="dari">Dari tanggal</label>
      <input class="field" style="height:40px" type="date" id="dari" name="dari" value="<?= e($dari) ?>">
      <span class="muted">–</span>
      <label class="sr" for="sampai">Sampai tanggal</label>
      <input class="field" style="height:40px" type="date" id="sampai" name="sampai" value="<?= e($sampai) ?>">
      <button class="btn sm" type="submit">Tampilkan</button>
    </form>
  </div>
  <div class="row noprint">
    <a class="btn" href="<?= e(url('cetak') . q()) ?>" target="_blank" rel="noopener">Ekspor PDF</a>
    <a class="btn" href="<?= e(url('ekspor/excel') . q()) ?>">Ekspor Excel</a>
    <a class="btn dark" href="<?= e(url('upload')) ?>"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 16V4M7 9l5-5 5 5M4 20h16"/></svg>Upload CSV</a>
  </div>
</header>

<section class="cards" aria-label="Ringkasan">
  <div class="card plain"><span class="k">Saldo awal</span><span class="v"><?= $saldoAwal !== null ? rp($saldoAwal) : '—' ?></span><span class="s">per <?= e(tgl_pendek($dari)) ?></span></div>
  <div class="card in"><span class="k">Total masuk</span><span class="v">+ <?= rp($tot['CR']) ?></span><span class="s"><?= $tot['nCR'] ?> transaksi kredit<?= $adaFilter ? ' (sesuai filter)' : '' ?></span></div>
  <div class="card out"><span class="k">Total keluar</span><span class="v">− <?= rp($tot['DB']) ?></span><span class="s"><?= $tot['nDB'] ?> transaksi debit<?= $adaFilter ? ' (sesuai filter)' : '' ?></span></div>
  <?php $mengendap = (float)($rek['saldo_mengendap'] ?? 50000); ?>
  <div class="card dark"><span class="k">Saldo akhir<?= $mengendap > 0 ? ' (bisa dipakai)' : '' ?></span><span class="v"><?= $saldoAkhir !== null ? rp($saldoAkhir - $mengendap) : '—' ?></span>
    <?php if ($mengendap > 0 && $saldoAkhir !== null): ?><span class="s" style="color:#C9CBC6">Saldo bank <?= rp($saldoAkhir) ?> − mengendap <?= rp($mengendap) ?></span><?php endif; ?>
    <span class="s<?= $semuaOk ? '' : ' bad' ?>"><?= $semuaOk ? '✓ Upload terakhir cocok dengan bank' : 'Cek hasil upload terakhir' ?><?= $tot['pending'] ? ' · ' . $tot['pending'] . ' pending' : '' ?></span></div>
</section>

<form method="get" action="<?= e(url('')) ?>" class="row noprint" aria-label="Filter">
  <input type="hidden" name="rek" value="<?= (int)$rek['id'] ?>">
  <input type="hidden" name="dari" value="<?= e($dari) ?>"><input type="hidden" name="sampai" value="<?= e($sampai) ?>">
  <?php if ($arah): ?><input type="hidden" name="arah" value="<?= e($arah) ?>"><?php endif; ?>
  <label class="sr" for="q">Cari transaksi</label>
  <input class="field" style="flex:1 1 260px" type="search" id="q" name="q" value="<?= e($_GET['q'] ?? '') ?>" placeholder="Cari catatan, nama pihak, nominal…">
  <div class="seg" role="group" aria-label="Arah">
    <a href="<?= e(url('') . q(['arah' => ''])) ?>" class="<?= $arah === '' ? 'on' : '' ?>">Semua</a>
    <a href="<?= e(url('') . q(['arah' => 'CR'])) ?>" class="in <?= $arah === 'CR' ? 'on' : '' ?>">Masuk</a>
    <a href="<?= e(url('') . q(['arah' => 'DB'])) ?>" class="out <?= $arah === 'DB' ? 'on' : '' ?>">Keluar</a>
  </div>
  <label class="sr" for="fk">Kategori</label>
  <select class="field js-auto" id="fk" name="kategori">
    <option value="">Kategori: Semua</option>
    <?php foreach ($kategori as $k): ?><option value="<?= (int)$k['id'] ?>" <?= ($_GET['kategori'] ?? '') == $k['id'] ? 'selected' : '' ?>><?= e($k['nama']) ?></option><?php endforeach; ?>
  </select>
  <label class="sr" for="fc">Cabang</label>
  <select class="field js-auto" id="fc" name="cabang">
    <option value="">Cabang: Semua</option>
    <option value="none" <?= ($_GET['cabang'] ?? '') === 'none' ? 'selected' : '' ?>>Tanpa cabang</option>
    <?php foreach ($cabang as $c): ?><option value="<?= (int)$c['id'] ?>" <?= ($_GET['cabang'] ?? '') == $c['id'] ? 'selected' : '' ?>><?= e($c['nama']) ?></option><?php endforeach; ?>
  </select>
  <label class="sr" for="fp">Pihak</label>
  <select class="field js-auto" id="fp" name="pihak" style="max-width:220px">
    <option value="">Pihak: Semua</option>
    <?php foreach ($pihakList as $p): ?><option value="<?= e($p) ?>" <?= ($_GET['pihak'] ?? '') === $p ? 'selected' : '' ?>><?= e($p) ?></option><?php endforeach; ?>
  </select>
  <button class="btn sm" type="submit">Cari</button>
  <?php if ($adaFilter): ?><a class="btn sm" href="<?= e(url('') . '?' . http_build_query(['rek' => $rek['id'], 'dari' => $dari, 'sampai' => $sampai])) ?>">Hapus filter</a><?php endif; ?>
</form>

<?php if (!$grup): ?>
  <div class="empty">Tidak ada transaksi untuk periode atau filter ini.</div>
<?php endif; ?>

<?php foreach ($grup as $key => $g): ?>
<section class="day">
  <div class="dayhead">
    <?php if ($key === 'PEND'): ?>
      <h2>Belum diproses bank <span class="badge">Pending</span></h2>
    <?php else: ?>
      <h2><?= e(tgl_panjang($key)) ?></h2>
    <?php endif; ?>
    <?php
      $tsv = [];
      foreach ($g['rows'] as $t) {
          $tsv[] = implode("\t", array_map(fn($v) => str_replace(["\t", "\n"], ' ', (string)$v), [
              $t['is_pending'] ? 'Pending' : date('d/m/Y', strtotime($t['tanggal'])),
              $t['berita'], $t['nama_tampil'] ?: $t['pihak'], $t['kategori_nama'] ?? '', $t['cabang_nama'] ?? '',
              $t['dk'] === 'CR' ? $salin($t['jumlah']) : '', $t['dk'] === 'DB' ? $salin($t['jumlah']) : '', $salin($t['saldo']),
          ]));
      }
    ?>
    <span class="row" style="gap:10px"><span><?= count($g['rows']) ?> transaksi · <b class="in">+ <?= angka($g['CR']) ?></b> · <b class="out">− <?= angka($g['DB']) ?></b></span>
      <button type="button" class="btn sm copy-all noprint" data-copy="<?= e(implode("\n", $tsv)) ?>" title="Tanggal, catatan, pihak, kategori, cabang, masuk, keluar, saldo">Salin ke spreadsheet</button></span>
  </div>
  <div class="scroll">
    <table class="t trx" style="min-width:0">
      <thead><tr><th scope="col" style="width:34%">Transaksi</th><th scope="col" style="width:18%">Pihak</th><th scope="col" style="width:18%">Kategori · Cabang</th><th scope="col" style="width:10%;text-align:right">Masuk</th><th scope="col" style="width:10%;text-align:right">Keluar</th><th scope="col" style="width:10%;text-align:right">Saldo</th></tr></thead>
      <tbody>
      <?php foreach ($g['rows'] as $t):
          $in = $t['dk'] === 'CR';
          $pihak = $t['nama_tampil'] ?: $t['pihak'];
          $belum = ($t['kategori_kode'] ?? '') === 'omset' && $t['cabang_id'] === null;
          $kat = trim(($t['kategori_nama'] ?? 'Tanpa kategori') . ($t['cabang_nama'] ? ' · ' . $t['cabang_nama'] : ''));
          $json = [
              'id' => (int)$t['id'], 'in' => $in, 'jumlah' => angka($t['jumlah']), 'saldo' => angka($t['saldo'], true),
              'tgl' => $t['is_pending'] ? 'Pending' : tgl_panjang($t['tanggal']), 'jenis' => $t['jenis'], 'berita' => $t['berita'],
              'pihak' => $pihak . ($t['nama_tampil'] ? ' (' . $t['pihak'] . ')' : ''), 'ref' => $t['referensi'], 'nopel' => trim($t['no_pelanggan'] . ($t['pelanggan_label'] ? ' · ' . $t['pelanggan_label'] : '')),
              'raw' => $t['keterangan_raw'], 'kat' => $t['kategori_id'], 'cab' => $t['cabang_id'],
              'manual' => (bool)($t['kategori_manual'] || $t['cabang_manual']),
          ];
      ?>
        <tr class="click" tabindex="0" data-t="<?= e(json_encode($json, JSON_UNESCAPED_UNICODE)) ?>">
          <td class="c-tx"><div class="tx"><span class="ic <?= $in ? 'in' : 'out' ?>" aria-hidden="true"><?= $in ? '↙' : '↗' ?></span><div>
            <div class="b<?= $t['berita'] === '' && !$t['pelanggan_label'] ? ' none' : '' ?>"><?= e($t['berita'] !== '' ? $t['berita'] : ($t['pelanggan_label'] ?: ($t['jenis'] === 'Transfer masuk' || $t['jenis'] === 'Transfer keluar' ? 'Tanpa berita' : ($t['pihak'] ?: $t['jenis'])))) ?></div>
            <div class="j"><?= e($t['jenis'] . ($t['no_pelanggan'] ? ' · ' . $t['no_pelanggan'] : '')) ?><?php if ($t['pelanggan_label']): ?><?php elseif ($t['no_pelanggan'] !== ''): ?> · <a href="<?= e(url('pengaturan#pelanggan')) ?>">beri nama</a><?php endif; ?></div></div></div></td>
          <td class="c-pihak"><?= e($pihak) ?></td>
          <td class="c-kat"><?php if ($belum): ?><a class="chip warn" href="<?= e(url('pengaturan')) ?>">Belum dipetakan · atur</a><?php else: ?><span class="chip"><?= e($kat) ?></span><?php endif; ?></td>
          <td class="r in <?= $in ? 'c-amt' : 'c-empty' ?>"><?php if ($in): ?><button type="button" class="copy" data-copy="<?= e($salin($t['jumlah'])) ?>" title="Klik untuk salin">+<?= angka($t['jumlah']) ?></button><?php endif; ?></td>
          <td class="r out <?= $in ? 'c-empty' : 'c-amt' ?>"><?php if (!$in): ?><button type="button" class="copy" data-copy="<?= e($salin($t['jumlah'])) ?>" title="Klik untuk salin">−<?= angka($t['jumlah']) ?></button><?php endif; ?></td>
          <td class="r sal c-sal"><?= angka($t['saldo'], true) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
<?php endforeach; ?>

<p class="muted noprint" style="margin:0;font-size:13px">Klik nominal untuk menyalin angkanya, atau “Salin ke spreadsheet” untuk menyalin semua baris di tanggal itu. Klik bagian lain baris untuk membuka detail. Biru = uang masuk (kredit), merah = uang keluar (debit).</p>

<dialog class="detail" id="detail" aria-labelledby="dtitle">
  <form method="post" action="<?= e(url('transaksi/simpan')) ?>" class="dwrap">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="">
    <input type="hidden" name="back" value="<?= e($back) ?>">
    <div class="dhead"><h2 id="dtitle">Detail transaksi</h2><button type="button" class="btn sm js-close" aria-label="Tutup">×</button></div>
    <div class="dbody">
      <div class="amt"><span class="d-tgl" style="font-size:13px;font-weight:600"></span><b class="d-jml"></b><span class="d-saldo" style="font-size:13px"></span></div>
      <dl class="kv">
        <dt>Jenis</dt><dd class="d-jenis"></dd>
        <dt>Catatan</dt><dd class="d-berita" style="font-weight:600"></dd>
        <dt>Pihak</dt><dd class="d-pihak"></dd>
        <dt>Referensi</dt><dd class="d-ref" style="font-family:ui-monospace,monospace;font-size:13px"></dd>
        <dt>No. pelanggan</dt><dd class="d-nopel"></dd>
      </dl>
      <label class="f">Kategori
        <select class="field" name="kategori_id"><option value="">Tanpa kategori</option>
          <?php foreach ($kategori as $k): ?><option value="<?= (int)$k['id'] ?>"><?= e($k['nama']) ?></option><?php endforeach; ?></select>
      </label>
      <label class="f">Cabang
        <select class="field" name="cabang_id"><option value="">Tanpa cabang</option>
          <?php foreach ($cabang as $c): ?><option value="<?= (int)$c['id'] ?>"><?= e($c['nama']) ?></option><?php endforeach; ?></select>
      </label>
      <span class="muted d-auto" style="font-size:12px"></span>
      <div style="display:flex;flex-direction:column;gap:6px"><span style="font-size:13px;font-weight:600">Keterangan asli dari bank</span><pre class="raw d-raw"></pre></div>
    </div>
    <div class="dfoot">
      <button type="submit" class="btn dark" style="order:2">Simpan koreksi</button>
      <button type="submit" name="otomatis" value="1" class="btn d-reset" style="order:1">Kembali otomatis</button>
    </div>
  </form>
</dialog>
