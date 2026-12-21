// Mutasi Seblak Teh Wanti — interaksi kecil (tanpa library)
(function () {
  // Pilihan filter langsung diterapkan
  document.querySelectorAll('select.js-auto').forEach(function (s) {
    s.addEventListener('change', function () { s.form.submit(); });
  });

  // Panel detail transaksi
  var dlg = document.getElementById('detail');
  if (dlg) {
    var set = function (sel, txt) { var el = dlg.querySelector(sel); if (el) el.textContent = txt || '—'; };
    var open = function (tr) {
      var t = JSON.parse(tr.getAttribute('data-t'));
      dlg.querySelector('[name=id]').value = t.id;
      var amt = dlg.querySelector('.amt');
      amt.className = 'amt ' + (t.in ? 'in' : 'out');
      set('.d-tgl', (t.in ? 'Uang masuk · ' : 'Uang keluar · ') + t.tgl);
      set('.d-jml', (t.in ? '+ Rp ' : '− Rp ') + t.jumlah);
      set('.d-saldo', 'Saldo setelahnya Rp ' + t.saldo);
      set('.d-jenis', t.jenis); set('.d-berita', t.berita); set('.d-pihak', t.pihak);
      set('.d-ref', t.ref); set('.d-nopel', t.nopel); set('.d-raw', t.raw);
      dlg.querySelector('[name=kategori_id]').value = t.kat == null ? '' : String(t.kat);
      dlg.querySelector('[name=cabang_id]').value = t.cab == null ? '' : String(t.cab);
      set('.d-auto', t.manual ? 'Sudah dikoreksi manual. “Kembali otomatis” memakai tebakan dari aturan lagi.' : 'Ditebak otomatis dari aturan kata kunci. Ubah kalau salah.');
      dlg.querySelector('.d-reset').hidden = !t.manual;
      if (dlg.showModal) dlg.showModal(); else dlg.setAttribute('open', '');
    };
    document.querySelectorAll('tr[data-t]').forEach(function (tr) {
      tr.addEventListener('click', function (ev) { if (ev.target.closest('a')) return; open(tr); });
      tr.addEventListener('keydown', function (ev) { if (ev.key === 'Enter' || ev.key === ' ') { ev.preventDefault(); open(tr); } });
    });
    dlg.querySelector('.js-close').addEventListener('click', function () { dlg.close(); });
    dlg.addEventListener('click', function (ev) { if (ev.target === dlg) dlg.close(); });
  }

  // Area tarik file
  var drop = document.querySelector('.drop');
  if (drop) {
    var input = drop.querySelector('input[type=file]');
    var name = drop.querySelector('.fname');
    ['dragenter', 'dragover'].forEach(function (e) { drop.addEventListener(e, function () { drop.classList.add('over'); }); });
    ['dragleave', 'drop'].forEach(function (e) { drop.addEventListener(e, function () { drop.classList.remove('over'); }); });
    input.addEventListener('change', function () {
      if (input.files.length) {
        name.textContent = 'Mengunggah ' + input.files[0].name + '…';
        input.form.submit();
      }
    });
  }

  // Konfirmasi aksi penting
  document.querySelectorAll('[data-confirm]').forEach(function (el) {
    el.addEventListener('submit', function (ev) { if (!confirm(el.getAttribute('data-confirm'))) ev.preventDefault(); });
  });
})();
