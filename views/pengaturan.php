<?php
$opsiCabang = function ($pilih = null) use ($cabang) {
    $h = '';
    foreach ($cabang as $c) {
        $h .= '<option value="' . (int)$c['id'] . '"' . ((string)$pilih === (string)$c['id'] ? ' selected' : '') . '>' . e($c['nama']) . '</option>';
    }
    return $h;
};
$aksi = fn(string $a, array $hidden = []) => csrf_field() . '<input type="hidden" name="aksi" value="' . e($a) . '">'
    . implode('', array_map(fn($k, $v) => '<input type="hidden" name="' . e($k) . '" value="' . e((string)$v) . '">', array_keys($hidden), $hidden));
$act = e(url('pengaturan'));
?>
<h1>Pengaturan</h1>
<nav class="tabs" aria-label="Bagian pengaturan">
  <?php foreach ($tabs as $k => $label): ?>
    <a href="<?= e(url('pengaturan?tab=' . $k)) ?>" class="<?= $tab === $k ? 'on' : '' ?>"<?= $tab === $k ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
  <?php endforeach; ?>
</nav>

<?php if ($tab === 'pic'): ?>
  <?php if ($belum): ?>
  <section class="warnbox" aria-label="Belum dipetakan">
    <div>
      <h2><?= count($belum) ?> pengirim belum dipetakan</h2>
      <p style="margin:4px 0 0">Transfer dari nama ini tidak punya berita cabang. Pilih cabangnya sekali, semua transaksi lama dan berikutnya ikut masuk ke cabang itu.</p>
    </div>
    <div class="row" style="gap:12px">
      <?php foreach ($belum as $i => $b): ?>
      <form method="post" action="<?= $act ?>" class="mapitem">
        <?= $aksi('petakan_pic', ['nama_bank' => $b['pihak']]) ?>
        <div style="flex:1 1 140px"><div style="font-weight:600"><?= e($b['pihak']) ?></div><div class="muted" style="font-size:13px"><?= (int)$b['n'] ?> transaksi · <?= rp($b['total']) ?></div></div>
        <label class="sr" for="m<?= $i ?>">Cabang untuk <?= e($b['pihak']) ?></label>
        <select id="m<?= $i ?>" name="cabang_id" class="field" required style="min-width:150px"><option value="">Pilih cabang</option><?= $opsiCabang() ?></select>
        <button class="btn dark" type="submit">Simpan</button>
      </form>
      <?php endforeach; ?>
    </div>
  </section>
  <?php else: ?>
    <div class="flash ok">Semua pengirim setoran sudah punya cabang.</div>
  <?php endif; ?>

  <div class="cols">
    <section>
      <h2>Cabang dan ejaannya</h2>
      <table class="t">
        <thead><tr><th scope="col" style="width:38%">Cabang</th><th scope="col" style="width:62%">Ejaan di berita transfer</th></tr></thead>
        <tbody>
        <?php foreach ($aliasCabang as $c): ?>
          <tr><th scope="row"><?= e($c['nama']) ?><?php if ($c['nama_lengkap']): ?> <span class="muted" style="font-weight:400"><?= e($c['nama_lengkap']) ?></span><?php endif; ?></th><td><?= e($c['alias'] ?? '') ?></td></tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      <?php if (is_super()): ?><a href="<?= e(url('pengaturan?tab=cabang')) ?>">Ubah cabang dan ejaan →</a><?php endif; ?>
    </section>
    <section>
      <h2>PIC pengirim setoran</h2>
      <table class="t">
        <thead><tr><th scope="col" style="width:46%">Nama di mutasi</th><th scope="col" style="width:30%">Cabang</th><th scope="col" style="width:24%"><span class="sr">Aksi</span></th></tr></thead>
        <tbody>
        <?php foreach ($pic as $p): ?>
          <tr>
            <td><?= e($p['nama_bank']) ?></td>
            <td>
              <form method="post" action="<?= $act ?>" class="row" style="flex-wrap:nowrap">
                <?= $aksi('petakan_pic', ['nama_bank' => $p['nama_bank']]) ?>
                <label class="sr" for="p<?= (int)$p['id'] ?>">Cabang <?= e($p['nama_bank']) ?></label>
                <select id="p<?= (int)$p['id'] ?>" name="cabang_id" class="field js-auto" style="height:36px"><?= $opsiCabang($p['cabang_id']) ?></select>
              </form>
            </td>
            <td><form method="post" action="<?= $act ?>" data-confirm="Hapus PIC <?= e($p['nama_bank']) ?>?"><?= $aksi('hapus_pic', ['id' => $p['id']]) ?><button class="btn sm danger" type="submit">Hapus</button></form></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      <p class="muted" style="margin:0;font-size:13px">Nama ditulis persis seperti di mutasi BCA, termasuk yang terpotong di 18 huruf.</p>
    </section>
  </div>

  <section id="pelanggan" style="display:flex;flex-direction:column;gap:10px">
    <div>
      <h2>Nomor pelanggan tagihan</h2>
      <p class="muted" style="margin:4px 0 0;font-size:13px">IndiHome, PLN, Aetra dan tagihan lain dicatat dengan nomor pelanggan. Beri nama dan cabangnya, maka transaksi tagihan itu ikut masuk ke cabang tersebut.</p>
    </div>
    <?php if (!$pelanggan): ?>
      <div class="empty">Belum ada transaksi tagihan dengan nomor pelanggan.</div>
    <?php else: ?>
    <div class="scroll">
    <table class="t" style="min-width:820px">
      <thead><tr><th scope="col" style="width:18%">Tagihan</th><th scope="col" style="width:16%">Nomor pelanggan</th><th scope="col" style="width:24%">Nama / keterangan</th><th scope="col" style="width:18%">Cabang</th><th scope="col" style="width:12%;text-align:right">Transaksi</th><th scope="col" style="width:12%"><span class="sr">Aksi</span></th></tr></thead>
      <tbody>
      <?php foreach ($pelanggan as $i => $pl): $f = 'pl' . $i; ?>
        <tr>
          <td><?= e($pl['pihak']) ?></td>
          <td class="num"><?= e($pl['no_pelanggan']) ?></td>
          <td><label class="sr" for="<?= $f ?>l">Nama untuk <?= e($pl['no_pelanggan']) ?></label><input form="<?= $f ?>" id="<?= $f ?>l" class="field" name="label" value="<?= e($pl['label'] ?? '') ?>" placeholder="mis. <?= e($pl['pihak']) ?> Gerendeng" style="width:100%"></td>
          <td><label class="sr" for="<?= $f ?>c">Cabang untuk <?= e($pl['no_pelanggan']) ?></label><select form="<?= $f ?>" id="<?= $f ?>c" class="field" name="cabang_id" style="width:100%"><option value="">Tanpa cabang</option><?= $opsiCabang($pl['cabang_id']) ?></select></td>
          <td class="r"><?= (int)$pl['n'] ?><br><span class="muted" style="font-size:12px"><?= rp($pl['total']) ?></span></td>
          <td><form id="<?= $f ?>" method="post" action="<?= $act ?>"><?= $aksi('simpan_pelanggan', ['no_pelanggan' => $pl['no_pelanggan']]) ?><button class="btn sm dark" type="submit">Simpan</button></form></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    </div>
    <?php endif; ?>
  </section>

<?php elseif ($tab === 'cabang'): ?>
  <p class="muted" style="margin:0">Ejaan dipisah koma. Kalau salah satu ejaan muncul di berita transfer, transaksi masuk ke cabang itu. Setelah disimpan, semua transaksi lama dihitung ulang (kecuali yang dikoreksi manual).</p>
  <div class="scroll">
  <table class="t" style="min-width:820px">
    <thead><tr><th scope="col" style="width:18%">Cabang</th><th scope="col" style="width:22%">Nama lengkap</th><th scope="col" style="width:36%">Ejaan</th><th scope="col" style="width:8%">Urutan</th><th scope="col" style="width:16%"><span class="sr">Aksi</span></th></tr></thead>
    <tbody>
    <?php foreach ($aliasCabang as $c): $f = 'c' . (int)$c['id']; ?>
      <tr>
        <td><input form="<?= $f ?>" class="field" name="nama" value="<?= e($c['nama']) ?>" aria-label="Nama cabang" style="width:100%"></td>
        <td><input form="<?= $f ?>" class="field" name="nama_lengkap" value="<?= e($c['nama_lengkap']) ?>" aria-label="Nama lengkap" style="width:100%"></td>
        <td><input form="<?= $f ?>" class="field" name="alias" value="<?= e($c['alias'] ?? '') ?>" aria-label="Ejaan" style="width:100%"></td>
        <td><input form="<?= $f ?>" class="field" name="urutan" type="number" value="<?= (int)$c['urutan'] ?>" aria-label="Urutan" style="width:72px"></td>
        <td><div class="row" style="flex-wrap:nowrap">
          <form id="<?= $f ?>" method="post" action="<?= $act ?>"><?= $aksi('simpan_cabang', ['id' => $c['id']]) ?><button class="btn sm dark" type="submit">Simpan</button></form>
          <form method="post" action="<?= $act ?>" data-confirm="Hapus cabang <?= e($c['nama']) ?>? Transaksi cabang ini jadi tanpa cabang."><?= $aksi('hapus_cabang', ['id' => $c['id']]) ?><button class="btn sm danger" type="submit">Hapus</button></form>
        </div></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
  <form method="post" action="<?= $act ?>" class="panel formrow">
    <?= $aksi('tambah_cabang') ?>
    <label class="f">Cabang baru<input class="field" name="nama" required placeholder="mis. Cikupa"></label>
    <label class="f">Nama lengkap (opsional)<input class="field" name="nama_lengkap"></label>
    <button class="btn dark" type="submit">+ Tambah cabang</button>
  </form>

<?php elseif ($tab === 'pihak'): ?>
  <p class="muted" style="margin:0">Nama di mutasi BCA dipotong 18 huruf. Beri nama lengkap atau nama yang lebih jelas untuk ditampilkan.</p>
  <form method="post" action="<?= $act ?>" class="panel formrow">
    <?= $aksi('tambah_alias_pihak') ?>
    <label class="f">Nama di mutasi
      <input class="field" name="nama_bank" list="pihakBank" required placeholder="mis. FLIPTECH LENTERA I"></label>
    <datalist id="pihakBank"><?php foreach ($pihakBank as $p): ?><option value="<?= e($p) ?>"><?php endforeach; ?></datalist>
    <label class="f">Tampilkan sebagai<input class="field" name="nama_tampil" required placeholder="mis. Flip (Fliptech Lentera)"></label>
    <button class="btn dark" type="submit">Simpan</button>
  </form>
  <?php if ($alias): ?>
  <table class="t">
    <thead><tr><th scope="col" style="width:40%">Nama di mutasi</th><th scope="col" style="width:45%">Tampil sebagai</th><th scope="col" style="width:15%"><span class="sr">Aksi</span></th></tr></thead>
    <tbody>
    <?php foreach ($alias as $a): ?>
      <tr><td><?= e($a['nama_bank']) ?></td><td><?= e($a['nama_tampil']) ?></td><td><form method="post" action="<?= $act ?>"><?= $aksi('hapus_alias_pihak', ['id' => $a['id']]) ?><button class="btn sm danger" type="submit">Hapus</button></form></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>

<?php elseif ($tab === 'aturan'): ?>
  <div class="between">
    <p class="muted" style="margin:0;max-width:760px">Aturan dicek dari prioritas terkecil. Kolom “berita” mencari kata utuh di catatan transfer; “pihak” dan “jenis” mencari potongan teks. Transfer masuk tanpa berita otomatis jadi Omset harian.</p>
    <form method="post" action="<?= $act ?>"><?= $aksi('terapkan_ulang') ?><button class="btn" type="submit">Terapkan ulang ke semua transaksi</button></form>
  </div>
  <form method="post" action="<?= $act ?>" class="panel formrow">
    <?= $aksi('tambah_aturan') ?>
    <label class="f">Kata kunci<input class="field" name="kata_kunci" required placeholder="mis. gaji"></label>
    <label class="f">Dicari di<select class="field" name="kolom"><option value="berita">Berita</option><option value="pihak">Pihak</option><option value="jenis">Jenis</option></select></label>
    <label class="f">Arah<select class="field" name="arah"><option value="ANY">Masuk & keluar</option><option value="CR">Masuk</option><option value="DB">Keluar</option></select></label>
    <label class="f">Kategori<select class="field" name="kategori_id"><?php foreach ($kategori as $k): ?><option value="<?= (int)$k['id'] ?>"><?= e($k['nama']) ?></option><?php endforeach; ?></select></label>
    <label class="f" style="flex:0 1 110px">Prioritas<input class="field" type="number" name="prioritas" value="100"></label>
    <button class="btn dark" type="submit">+ Tambah</button>
  </form>
  <div class="scroll">
  <table class="t" style="min-width:760px">
    <thead><tr><th scope="col" style="width:10%;text-align:right">Prioritas</th><th scope="col" style="width:20%">Kata kunci</th><th scope="col" style="width:12%">Dicari di</th><th scope="col" style="width:14%">Arah</th><th scope="col" style="width:22%">Kategori</th><th scope="col" style="width:22%"><span class="sr">Aksi</span></th></tr></thead>
    <tbody>
    <?php foreach ($aturan as $a): ?>
      <tr style="<?= $a['aktif'] ? '' : 'opacity:.55' ?>">
        <td class="r"><?= (int)$a['prioritas'] ?></td>
        <td><b><?= e($a['kata_kunci']) ?></b></td>
        <td><?= e(ucfirst($a['kolom'])) ?></td>
        <td><?= $a['arah'] === 'CR' ? 'Masuk' : ($a['arah'] === 'DB' ? 'Keluar' : 'Masuk & keluar') ?></td>
        <td><span class="chip"><?= e($a['kategori_nama']) ?></span></td>
        <td><div class="row" style="flex-wrap:nowrap">
          <form method="post" action="<?= $act ?>"><?= $aksi('toggle_aturan', ['id' => $a['id']]) ?><button class="btn sm" type="submit"><?= $a['aktif'] ? 'Matikan' : 'Aktifkan' ?></button></form>
          <form method="post" action="<?= $act ?>" data-confirm="Hapus aturan “<?= e($a['kata_kunci']) ?>”?"><?= $aksi('hapus_aturan', ['id' => $a['id']]) ?><button class="btn sm danger" type="submit">Hapus</button></form>
        </div></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>

<?php elseif ($tab === 'rekening'): ?>
  <p class="muted" style="margin:0">Rekening baru juga otomatis terdaftar saat Super Admin meng-upload CSV-nya pertama kali. Format CSV harus sama dengan BCA. Saldo mengendap (saldo minimal yang tidak bisa ditarik) dikurangkan dari saldo akhir di e-statement.</p>
  <form method="post" action="<?= $act ?>" class="panel formrow">
    <?= $aksi('tambah_rekening') ?>
    <label class="f" style="flex:0 1 120px">Bank<input class="field" name="bank" value="BCA" required></label>
    <label class="f">Nomor rekening<input class="field" name="nomor" inputmode="numeric" required></label>
    <label class="f">Nama pemilik<input class="field" name="nama_pemilik"></label>
    <label class="f">Label<input class="field" name="label" placeholder="mis. Rekening outlet"></label>
    <button class="btn dark" type="submit">+ Tambah rekening</button>
  </form>
  <table class="t">
    <thead><tr><th scope="col" style="width:12%">Bank</th><th scope="col" style="width:20%">Nomor</th><th scope="col" style="width:24%">Pemilik</th><th scope="col" style="width:14%">Label</th><th scope="col" style="width:20%">Saldo mengendap (Rp)</th><th scope="col" style="width:8%;text-align:right">Transaksi</th><th scope="col" style="width:12%"><span class="sr">Aksi</span></th></tr></thead>
    <tbody>
    <?php foreach ($rekening as $r): ?>
      <tr style="<?= $r['aktif'] ? '' : 'opacity:.55' ?>">
        <td><?= e($r['bank']) ?></td><td class="num"><?= e($r['nomor']) ?></td><td><?= e($r['nama_pemilik']) ?></td><td><?= e($r['label']) ?></td>
        <td><form method="post" action="<?= $act ?>" class="row" style="flex-wrap:nowrap"><?= $aksi('simpan_mengendap', ['id' => $r['id']]) ?><label class="sr" for="me<?= (int)$r['id'] ?>">Saldo mengendap <?= e($r['nomor']) ?></label><input id="me<?= (int)$r['id'] ?>" class="field" style="height:36px;width:110px" type="number" min="0" step="1000" name="saldo_mengendap" value="<?= (int)$r['saldo_mengendap'] ?>"><button class="btn sm" type="submit">Simpan</button></form></td>
        <td class="r"><?= (int)$r['n'] ?></td>
        <td><form method="post" action="<?= $act ?>"><?= $aksi('toggle_rekening', ['id' => $r['id']]) ?><button class="btn sm" type="submit"><?= $r['aktif'] ? 'Nonaktifkan' : 'Aktifkan' ?></button></form></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>

<?php elseif ($tab === 'pengguna'): ?>
  <form method="post" action="<?= $act ?>" class="panel formrow">
    <?= $aksi('tambah_user') ?>
    <label class="f">Nama<input class="field" name="nama" required></label>
    <label class="f">Email<input class="field" type="email" name="email" required autocomplete="off"></label>
    <label class="f">Kata sandi awal<input class="field" type="password" name="password" minlength="8" required autocomplete="new-password"></label>
    <label class="f" style="flex:0 1 150px">Peran<select class="field" name="role"><option value="finance">Finance</option><option value="super_admin">Super Admin</option></select></label>
    <button class="btn dark" type="submit">+ Tambah akun</button>
  </form>
  <div class="scroll">
  <table class="t" style="min-width:820px">
    <thead><tr><th scope="col" style="width:20%">Nama</th><th scope="col" style="width:24%">Email</th><th scope="col" style="width:12%">Peran</th><th scope="col" style="width:14%">Login terakhir</th><th scope="col" style="width:30%"><span class="sr">Aksi</span></th></tr></thead>
    <tbody>
    <?php foreach ($users as $us): ?>
      <tr style="<?= $us['aktif'] ? '' : 'opacity:.55' ?>">
        <td><b><?= e($us['nama']) ?></b></td><td><?= e($us['email']) ?></td><td><?= e(role_label($us['role'])) ?></td>
        <td><?= $us['last_login'] ? e(tgl_pendek(substr($us['last_login'], 0, 10)) . ', ' . substr($us['last_login'], 11, 5)) : '—' ?></td>
        <td><div class="row" style="flex-wrap:nowrap">
          <form method="post" action="<?= $act ?>" class="row" style="flex-wrap:nowrap"><?= $aksi('reset_user', ['id' => $us['id']]) ?>
            <label class="sr" for="rp<?= (int)$us['id'] ?>">Sandi baru untuk <?= e($us['nama']) ?></label>
            <input id="rp<?= (int)$us['id'] ?>" class="field" style="height:36px;width:150px" type="password" name="password" minlength="8" placeholder="Sandi baru" required autocomplete="new-password">
            <button class="btn sm" type="submit">Ganti</button></form>
          <?php if ((int)$us['id'] !== (int)current_user()['id']): ?>
          <form method="post" action="<?= $act ?>"><?= $aksi('toggle_user', ['id' => $us['id']]) ?><button class="btn sm<?= $us['aktif'] ? ' danger' : '' ?>" type="submit"><?= $us['aktif'] ? 'Nonaktifkan' : 'Aktifkan' ?></button></form>
          <?php endif; ?>
        </div></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
<?php endif; ?>
