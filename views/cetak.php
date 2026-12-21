<?php
$cr = 0.0;
$db = 0.0;
foreach ($rows as $r) {
    $r['dk'] === 'CR' ? $cr += $r['jumlah'] : $db += $r['jumlah'];
}
?><!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>E-Statement <?= e($rek['nomor'] . ' ' . $dari . ' sd ' . $sampai) ?></title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700&display=swap">
<style>
@page{size:A4;margin:14mm 12mm}
body{font-family:'Plus Jakarta Sans',system-ui,sans-serif;color:#1C1F24;font-size:11pt;margin:0;padding:24px}
h1{font-size:18pt;margin:0}
.head{display:flex;justify-content:space-between;align-items:flex-end;border-bottom:2px solid #1C1F24;padding-bottom:10px;margin-bottom:14px;gap:16px}
.mark{display:inline-flex;width:28px;height:28px;border-radius:7px;background:#E8562A;color:#fff;align-items:center;justify-content:center;font-weight:700;margin-right:8px;vertical-align:middle;-webkit-print-color-adjust:exact;print-color-adjust:exact}
.sum{display:grid;grid-template-columns:repeat(4,1fr);gap:8px;margin-bottom:14px}
.sum div{border:1px solid #D9D9D3;border-radius:8px;padding:8px 10px}
.sum small{display:block;color:#5E615C;font-size:9pt}.sum b{font-size:12pt}
table{width:100%;border-collapse:collapse;font-size:9.5pt}
th{text-align:left;font-size:8.5pt;color:#5E615C;border-bottom:1px solid #1C1F24;padding:6px 6px}
td{border-bottom:1px solid #E3E3DE;padding:6px;vertical-align:top}
.r{text-align:right;white-space:nowrap;font-variant-numeric:tabular-nums}
.in{color:#174EAA}.out{color:#A8231B}
.p{font-size:8.5pt;color:#8A5A00}
.note{margin-top:12px;font-size:8.5pt;color:#5E615C}
.bar{margin-bottom:16px}@media print{.bar{display:none}body{padding:0}}
.bar button{height:40px;padding:0 16px;border-radius:10px;border:0;background:#1C1F24;color:#fff;font:inherit;font-weight:600;cursor:pointer}
</style>
</head>
<body>
<div class="bar"><button type="button" onclick="window.print()">Simpan sebagai PDF / Cetak</button></div>
<div class="head">
  <div><h1><span class="mark">S</span>E-Statement rekening</h1>
    <div><?= e($rek['bank'] . ' ' . $rek['nomor'] . ' · ' . $rek['nama_pemilik']) ?></div></div>
  <div style="text-align:right">Periode <b><?= e(tgl_pendek($dari) . ' – ' . tgl_pendek($sampai)) ?></b><br><span style="font-size:9pt;color:#5E615C">Dicetak <?= e(tgl_pendek(date('Y-m-d')) . ' ' . date('H.i')) ?></span></div>
</div>
<div class="sum">
  <div><small>Saldo awal</small><b><?= rp($saldoAwal) ?></b></div>
  <div><small>Total masuk</small><b class="in">+ <?= rp($cr) ?></b></div>
  <div><small>Total keluar</small><b class="out">− <?= rp($db) ?></b></div>
  <?php $mengendap = (float)($rek['saldo_mengendap'] ?? 50000); ?>
  <div><small>Saldo akhir<?= $mengendap > 0 ? ' (bisa dipakai)' : '' ?></small><b><?= rp($saldoAkhir - $mengendap) ?></b><?php if ($mengendap > 0): ?><small>Saldo bank <?= rp($saldoAkhir) ?>, mengendap <?= rp($mengendap) ?></small><?php endif; ?></div>
</div>
<table>
  <thead><tr><th style="width:10%">Tanggal</th><th style="width:28%">Catatan</th><th style="width:18%">Pihak</th><th style="width:14%">Kategori · Cabang</th><th class="r" style="width:10%">Masuk</th><th class="r" style="width:10%">Keluar</th><th class="r" style="width:10%">Saldo</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): $in = $r['dk'] === 'CR'; ?>
    <tr>
      <td><?= $r['is_pending'] ? '<span class="p">Pending</span>' : e(date('d/m/Y', strtotime($r['tanggal']))) ?></td>
      <td><?= e($r['berita'] !== '' ? $r['berita'] : $r['jenis']) ?></td>
      <td><?= e($r['nama_tampil'] ?: $r['pihak']) ?></td>
      <td><?= e(($r['kategori_nama'] ?? '') . ($r['cabang_nama'] ? ' · ' . $r['cabang_nama'] : '')) ?></td>
      <td class="r in"><?= $in ? angka($r['jumlah']) : '' ?></td>
      <td class="r out"><?= $in ? '' : angka($r['jumlah']) ?></td>
      <td class="r"><?= angka($r['saldo'], true) ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
<p class="note"><?= count($rows) ?> transaksi. Total masuk/keluar mengikuti filter yang dipakai saat mencetak. Sumber: CSV mutasi BCA.</p>
<script>window.addEventListener('load', function () { setTimeout(function () { window.print(); }, 300); });</script>
</body>
</html>
