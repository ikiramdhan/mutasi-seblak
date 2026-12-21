<?php
$sum = ['omset' => 0.0, 'qris' => 0.0, 'setoran' => 0.0, 'ck' => 0.0, 'kasbon' => 0.0, 'n' => 0];
foreach ($cabang as $c) {
    foreach ($sum as $k => $_) {
        $sum[$k] += $c[$k];
    }
}
$totSetoranCabang = $sum['setoran'];
$sum['qris'] += $qrisGabungan['jumlah'];
$sum['omset'] += $belum['jumlah'];
$sum['setoran'] += $qrisGabungan['jumlah'] + $belum['jumlah'];
$sum['n'] += $qrisGabungan['n'] + $belum['n'];
$link = fn($extra) => url('') . '?' . http_build_query(['rek' => $rek['id'], 'dari' => $dari, 'sampai' => $sampai] + $extra);
$jmlCabang = count(array_filter($cabang, fn($c) => $c['n'] > 0));
?>
<header class="between">
  <div style="display:flex;flex-direction:column;gap:6px">
    <h1>Rekap per cabang</h1>
    <p class="muted" style="margin:0"><?= e($rek['bank'] . ' ' . $rek['nomor'] . ' · ' . rentang_tgl($dari, $sampai)) ?> · setoran masuk dibanding pembayaran ke CK dan kasbon</p>
  </div>
  <form method="get" class="row" action="<?= e(url('rekap')) ?>">
    <input type="hidden" name="rek" value="<?= (int)$rek['id'] ?>">
    <label class="sr" for="dari">Dari</label><input class="field" type="date" id="dari" name="dari" value="<?= e($dari) ?>">
    <label class="sr" for="sampai">Sampai</label><input class="field" type="date" id="sampai" name="sampai" value="<?= e($sampai) ?>">
    <button class="btn" type="submit">Tampilkan</button>
  </form>
</header>

<section class="cards">
  <div class="card in"><span class="k">Setoran <?= $jmlCabang ?> cabang</span><span class="v"><?= rp($totSetoranCabang) ?></span><span class="s">omset harian + QRIS per cabang</span></div>
  <div class="card out"><span class="k">Bayar ke CK</span><span class="v"><?= rp($sum['ck']) ?></span><span class="s"><?= e($perKat['Bayar CK']['n'] ?? 0) ?> transfer ke CK</span></div>
  <div class="card out"><span class="k">Kasbon cabang</span><span class="v"><?= rp($sum['kasbon']) ?></span><span class="s">di luar kasbon tanpa cabang</span></div>
  <a class="card warn" href="<?= e(url('pengaturan')) ?>"><span class="k">Belum dipetakan</span><span class="v"><?= rp($belum['jumlah']) ?></span><span class="s"><?= count($belum['pihak']) ?> pengirim · atur cabangnya →</span></a>
</section>

<div class="scroll">
<table class="t" style="min-width:900px">
  <thead><tr><th scope="col" style="width:22%">Cabang</th><th scope="col" style="width:13%;text-align:right">Omset harian</th><th scope="col" style="width:13%;text-align:right">Setoran QRIS</th><th scope="col" style="width:15%;text-align:right">Total setoran</th><th scope="col" style="width:13%;text-align:right">Bayar CK</th><th scope="col" style="width:12%;text-align:right">Kasbon</th><th scope="col" style="width:12%;text-align:right">Transaksi</th></tr></thead>
  <tbody>
  <?php foreach ($cabang as $id => $c): ?>
    <tr>
      <th scope="row"><a href="<?= e($link(['cabang' => $id])) ?>" style="color:inherit"><?= e($c['nama']) ?></a><?php if ($c['lengkap']): ?> <span class="muted" style="font-weight:400"><?= e($c['lengkap']) ?></span><?php endif; ?></th>
      <td class="r"><?= angka($c['omset']) ?></td>
      <td class="r"><?= angka($c['qris']) ?></td>
      <td class="r in" style="font-weight:700"><?= angka($c['setoran']) ?></td>
      <td class="r out" style="font-weight:400"><?= angka($c['ck']) ?></td>
      <td class="r out" style="font-weight:400"><?= angka($c['kasbon']) ?></td>
      <td class="r"><?= (int)$c['n'] ?></td>
    </tr>
  <?php endforeach; ?>
    <tr>
      <th scope="row" style="background:#FAFAF8;color:var(--muted)">QRIS gabungan, belum dipecah</th>
      <td class="r" style="background:#FAFAF8"><br></td><td class="r" style="background:#FAFAF8"><?= angka($qrisGabungan['jumlah']) ?></td>
      <td class="r in" style="background:#FAFAF8;font-weight:700"><?= angka($qrisGabungan['jumlah']) ?></td>
      <td class="r" style="background:#FAFAF8"><br></td><td class="r" style="background:#FAFAF8"><br></td><td class="r" style="background:#FAFAF8"><?= (int)$qrisGabungan['n'] ?></td>
    </tr>
    <tr>
      <th scope="row" style="background:var(--warn-bg);color:var(--warn)"><a href="<?= e(url('pengaturan')) ?>" style="color:inherit">Belum dipetakan</a></th>
      <td class="r" style="background:var(--warn-bg);color:var(--warn)"><?= angka($belum['jumlah']) ?></td><td class="r" style="background:var(--warn-bg)"><br></td>
      <td class="r" style="background:var(--warn-bg);color:var(--warn);font-weight:700"><?= angka($belum['jumlah']) ?></td>
      <td class="r" style="background:var(--warn-bg)"><br></td><td class="r" style="background:var(--warn-bg)"><br></td><td class="r" style="background:var(--warn-bg)"><?= (int)$belum['n'] ?></td>
    </tr>
  </tbody>
  <tfoot><tr><th scope="row" style="text-align:left">Total</th><td class="r"><?= angka($sum['omset']) ?></td><td class="r"><?= angka($sum['qris']) ?></td><td class="r" style="color:var(--in)"><?= angka($sum['setoran']) ?></td><td class="r" style="color:var(--out)"><?= angka($sum['ck']) ?></td><td class="r" style="color:var(--out)"><?= angka($sum['kasbon']) ?></td><td class="r"><?= (int)$sum['n'] ?></td></tr></tfoot>
</table>
</div>
<p class="muted" style="margin:0;font-size:13px">Klik nama cabang untuk melihat e-statement yang difilter ke cabang itu. Transaksi lain yang tercatat untuk cabang (sewa, bonus, refund) ikut dihitung di kolom Transaksi.</p>

<section style="display:flex;flex-direction:column;gap:10px">
  <h2>Rekap per kategori</h2>
  <div class="scroll">
  <table class="t" style="min-width:600px">
    <thead><tr><th scope="col" style="width:40%">Kategori</th><th scope="col" style="width:22%;text-align:right">Masuk</th><th scope="col" style="width:22%;text-align:right">Keluar</th><th scope="col" style="width:16%;text-align:right">Transaksi</th></tr></thead>
    <tbody>
    <?php uasort($perKat, fn($a, $b) => ($b['CR'] + $b['DB']) <=> ($a['CR'] + $a['DB']));
    foreach ($perKat as $nama => $k): ?>
      <tr><th scope="row"><?= e($nama) ?></th><td class="r in"><?= $k['CR'] ? angka($k['CR']) : '' ?></td><td class="r out"><?= $k['DB'] ? angka($k['DB']) : '' ?></td><td class="r"><?= (int)$k['n'] ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
</section>
