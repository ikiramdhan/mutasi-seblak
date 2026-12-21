# Mutasi Seblak Teh Wanti

Web app untuk upload CSV mutasi rekening BCA dan menampilkannya sebagai e-statement:
masuk biru, keluar merah, berita dan nama pihak dipisah, otomatis dikelompokkan per kategori dan cabang.

PHP 8.1+ dan MySQL/MariaDB, tanpa framework dan tanpa Composer.

## Struktur

```
app/        logika: parser CSV BCA, klasifikasi, import anti-duplikat, controller
views/      tampilan halaman
public/     document root (index.php, assets)
database/   schema.sql dan seed.sql (kategori, aturan, cabang, PIC awal)
bin/        setup.php (buat tabel + Super Admin pertama)
storage/    salinan CSV asli tiap upload (tidak bisa diakses dari web)
```

## Pasang di Hostinger (mutasi.seblaktehwanti.com)

1. **Subdomain.** hPanel → Domains → Subdomains → buat `mutasi`. Catat foldernya,
   misalnya `domains/seblaktehwanti.com/public_html/mutasi`.
2. **Database.** hPanel → Databases → MySQL → buat database dan user baru. Catat nama DB, user, dan sandi.
3. **Upload kode** ke folder subdomain tadi (lewat git pull seperti aplikasi CK, atau File Manager).
   Folder `public/` harus ada di dalamnya. File `.htaccess` di folder utama sudah mengarahkan
   semua akses ke `public/` dan memblokir `app/`, `config.php`, `storage/`, dll.
   Kalau hPanel mengizinkan, arahkan document root subdomain langsung ke `.../mutasi/public` (lebih rapi).
4. **Konfigurasi.** Salin `config.example.php` menjadi `config.php`, isi data database. `debug` biarkan `false`.
5. **Setup database + akun pertama** lewat SSH:
   ```
   cd domains/seblaktehwanti.com/public_html/mutasi
   php bin/setup.php
   ```
   Isi nama, email, dan kata sandi Super Admin. Aman dijalankan ulang; untuk menambah Super Admin lain: `php bin/setup.php --admin-baru`.
6. **Folder `storage/uploads`** harus bisa ditulis PHP (biasanya sudah; kalau tidak: `chmod 750 storage/uploads`).
7. **SSL.** hPanel → Security → SSL → pasang untuk subdomain, lalu buka `https://mutasi.seblaktehwanti.com`.

## Cara kerja penting

- **Anti-duplikat:** tiap transaksi punya sidik jari (rekening + tanggal + keterangan asli + jumlah + CR/DB + saldo).
  Upload file yang tanggalnya tumpang tindih hanya menyimpan transaksi baru.
- **Pending (PEND):** disimpan sementara. Upload berikutnya yang mencakup tanggal terakhir akan menghapus pending lama
  dan menggantinya dengan versi bertanggal dari file baru. Upload file lama (tanggal mundur) tidak menyentuh pending.
- **Cek otomatis tiap upload:** total kredit/debet vs footer, saldo berjalan per baris, dan hari yang terlewat.
- **Kategori & cabang** ditebak dari aturan kata kunci (Pengaturan → Kategori & kata kunci) dan ejaan cabang.
  Transfer masuk tanpa berita = Omset harian; cabangnya dari daftar PIC. Nama yang belum punya cabang muncul di
  Pengaturan → PIC & pemetaan. Koreksi manual per transaksi tidak ditimpa saat aturan diterapkan ulang.
- **Nomor kartu** 16 digit di keterangan (mis. pembayaran PLN) disamarkan, hanya 4 digit terakhir yang disimpan.
- **Ekspor PDF** membuka halaman cetak; pilih "Simpan sebagai PDF" di dialog cetak browser.
  **Ekspor Excel** mengunduh CSV (pemisah titik koma) yang langsung terbuka di Excel.

## Peran

| Peran | Bisa |
|---|---|
| Super Admin | Semua: upload, koreksi, pengaturan cabang/aturan/alias, tambah rekening, kelola pengguna |
| Finance | Upload, lihat, rekap, ekspor, koreksi kategori/cabang per transaksi, memetakan PIC ke cabang |

Lupa kata sandi: Super Admin menggantinya di Pengaturan → Pengguna. Ganti sandi sendiri: klik nama di sidebar.

## Uji lokal

```
cp config.example.php config.php   # isi DB lokal, debug => true
php bin/setup.php
php -S 127.0.0.1:8080 -t public
```
