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
      tr.addEventListener('click', function (ev) {
        if (ev.target.closest('a, button.copy')) return;
        if (String(window.getSelection ? window.getSelection() : '').trim() !== '') return; // sedang memblok teks
        open(tr);
      });
      tr.addEventListener('keydown', function (ev) { if (ev.key === 'Enter' || ev.key === ' ') { ev.preventDefault(); open(tr); } });
    });
    dlg.querySelector('.js-close').addEventListener('click', function () { dlg.close(); });
    dlg.addEventListener('click', function (ev) { if (ev.target === dlg) dlg.close(); });
  }

  // Salin nominal / baris ke clipboard
  var toastT;
  var toast = function (msg) {
    var el = document.querySelector('.toast');
    if (!el) { el = document.createElement('div'); el.className = 'toast'; el.setAttribute('role', 'status'); document.body.appendChild(el); }
    el.textContent = msg; el.hidden = false;
    clearTimeout(toastT); toastT = setTimeout(function () { el.hidden = true; }, 1600);
  };
  var copyText = function (txt) {
    if (navigator.clipboard && window.isSecureContext) return navigator.clipboard.writeText(txt);
    var ta = document.createElement('textarea'); ta.value = txt; ta.style.position = 'fixed'; ta.style.opacity = '0';
    document.body.appendChild(ta); ta.select(); document.execCommand('copy'); document.body.removeChild(ta);
    return Promise.resolve();
  };
  document.querySelectorAll('[data-copy]').forEach(function (b) {
    b.addEventListener('click', function (ev) {
      ev.stopPropagation();
      var txt = b.getAttribute('data-copy');
      copyText(txt).then(function () {
        var n = txt.split('\n').length;
        toast(n > 1 ? n + ' baris disalin, tinggal paste di spreadsheet' : 'Disalin: ' + txt);
        b.classList.add('ok'); setTimeout(function () { b.classList.remove('ok'); }, 900);
      });
    });
  });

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

  // PWA: service worker + tombol pasang aplikasi
  if ('serviceWorker' in navigator) {
    window.addEventListener('load', function () {
      var base = (document.querySelector('link[rel=manifest]') || {}).href || '/manifest.webmanifest';
      navigator.serviceWorker.register(new URL('sw.js', base).href).catch(function () {});
    });
  }
  var promptPasang = null;
  var tombolPasang = document.querySelectorAll('.js-install');
  window.addEventListener('beforeinstallprompt', function (ev) {
    ev.preventDefault();
    promptPasang = ev;
    tombolPasang.forEach(function (b) { b.hidden = false; });
  });
  tombolPasang.forEach(function (b) {
    b.addEventListener('click', function () {
      if (!promptPasang) return;
      promptPasang.prompt();
      promptPasang.userChoice.finally(function () {
        promptPasang = null;
        tombolPasang.forEach(function (x) { x.hidden = true; });
      });
    });
  });
  window.addEventListener('appinstalled', function () { tombolPasang.forEach(function (x) { x.hidden = true; }); });

  // Konfirmasi aksi penting
  document.querySelectorAll('[data-confirm]').forEach(function (el) {
    el.addEventListener('submit', function (ev) { if (!confirm(el.getAttribute('data-confirm'))) ev.preventDefault(); });
  });
})();
