<?php
declare(strict_types=1);

/* ============================== Login ============================== */

function page_login(): void
{
    if (current_user()) {
        redirect('');
    }
    render('login', ['bare' => true, 'error' => null, 'email' => '']);
}

function do_login(): void
{
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $pass = (string)($_POST['password'] ?? '');
    $gagal = $_SESSION['login_gagal'] ?? 0;
    if ($gagal >= 5) {
        sleep(min(10, $gagal - 3));
    }
    $st = db()->prepare('SELECT * FROM users WHERE email = ? AND aktif = 1');
    $st->execute([$email]);
    $u = $st->fetch();
    if (!$u || !password_verify($pass, $u['password_hash'])) {
        $_SESSION['login_gagal'] = $gagal + 1;
        usleep(400000);
        render('login', ['bare' => true, 'error' => 'Email atau kata sandi salah.', 'email' => $email]);
        return;
    }
    if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) {
        db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($pass, PASSWORD_DEFAULT), $u['id']]);
    }
    session_regenerate_id(true);
    $_SESSION = ['uid' => (int)$u['id']];
    db()->prepare('UPDATE users SET last_login = NOW() WHERE id = ?')->execute([$u['id']]);
    redirect('');
}

function do_logout(): void
{
    $_SESSION = [];
    session_destroy();
    redirect('login');
}

function page_akun(): void
{
    $u = require_login();
    render('akun', ['user' => $u, 'aktif' => '', 'judul' => 'Akun saya']);
}

function do_akun(): void
{
    $u = require_login();
    $lama = (string)($_POST['lama'] ?? '');
    $baru = (string)($_POST['baru'] ?? '');
    $st = db()->prepare('SELECT password_hash FROM users WHERE id = ?');
    $st->execute([$u['id']]);
    if (!password_verify($lama, (string)$st->fetchColumn())) {
        flash('error', 'Kata sandi lama salah.');
    } elseif (strlen($baru) < 8) {
        flash('error', 'Kata sandi baru minimal 8 karakter.');
    } else {
        db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($baru, PASSWORD_DEFAULT), $u['id']]);
        flash('ok', 'Kata sandi diganti.');
    }
    redirect('akun');
}

/* ============================== Filter bersama ============================== */

function periode_default(int $rekId): array
{
    $st = db()->prepare('SELECT MIN(tanggal) mn, MAX(tanggal) mx FROM transaksi WHERE rekening_id = ? AND is_pending = 0');
    $st->execute([$rekId]);
    $r = $st->fetch();
    $mx = $r['mx'] ?: date('Y-m-d');
    $dari = valid_date($_GET['dari'] ?? null) ?? max((string)($r['mn'] ?: $mx), date('Y-m-01', strtotime($mx)));
    $sampai = valid_date($_GET['sampai'] ?? null) ?? $mx;
    if ($dari > $sampai) {
        [$dari, $sampai] = [$sampai, $dari];
    }
    return [$dari, $sampai, $mx];
}

/** Ambil transaksi sesuai filter. */
function ambil_transaksi(int $rekId, string $dari, string $sampai, string $maxTgl, bool $pakaiFilter = true): array
{
    $where = ['t.rekening_id = ?'];
    $p = [$rekId];
    $pending = $sampai >= $maxTgl;
    $where[] = $pending ? '((t.tanggal BETWEEN ? AND ?) OR t.is_pending = 1)' : '(t.tanggal BETWEEN ? AND ?)';
    $p[] = $dari;
    $p[] = $sampai;

    if ($pakaiFilter) {
        $arah = $_GET['arah'] ?? '';
        if (in_array($arah, ['CR', 'DB'], true)) {
            $where[] = 't.dk = ?';
            $p[] = $arah;
        }
        if (($_GET['kategori'] ?? '') !== '') {
            $where[] = 't.kategori_id = ?';
            $p[] = (int)$_GET['kategori'];
        }
        $cab = $_GET['cabang'] ?? '';
        if ($cab === 'none') {
            $where[] = 't.cabang_id IS NULL';
        } elseif ($cab !== '') {
            $where[] = 't.cabang_id = ?';
            $p[] = (int)$cab;
        }
        if (($_GET['pihak'] ?? '') !== '') {
            $where[] = 't.pihak = ?';
            $p[] = (string)$_GET['pihak'];
        }
        $q = trim((string)($_GET['q'] ?? ''));
        if ($q !== '') {
            $angka = preg_replace('/[^\d]/', '', $q);
            $sub = '(t.berita LIKE ? OR t.pihak LIKE ? OR t.keterangan_raw LIKE ? OR pa.nama_tampil LIKE ?';
            $like = '%' . str_replace(['%', '_'], ['\%', '\_'], $q) . '%';
            array_push($p, $like, $like, $like, $like);
            if ($angka !== '' && strlen($angka) >= 3) {
                $sub .= ' OR CAST(ROUND(t.jumlah) AS CHAR) LIKE ?';
                $p[] = '%' . $angka . '%';
            }
            $where[] = $sub . ')';
        }
    }

    $sql = 'SELECT t.*, k.nama kategori_nama, k.kode kategori_kode, c.nama cabang_nama, pa.nama_tampil, pl.label pelanggan_label
            FROM transaksi t
            LEFT JOIN kategori k ON k.id = t.kategori_id
            LEFT JOIN cabang c ON c.id = t.cabang_id
            LEFT JOIN pihak_alias pa ON pa.nama_bank = t.pihak
            LEFT JOIN pelanggan pl ON pl.no_pelanggan = t.no_pelanggan AND t.no_pelanggan <> \'\'
            WHERE ' . implode(' AND ', $where) . '
            ORDER BY t.is_pending DESC, t.tanggal DESC, t.id DESC';
    $st = db()->prepare($sql);
    $st->execute($p);
    return $st->fetchAll();
}

function daftar_kategori(): array
{
    return db()->query('SELECT * FROM kategori ORDER BY urutan, nama')->fetchAll();
}

function daftar_cabang(): array
{
    return db()->query('SELECT * FROM cabang ORDER BY urutan, nama')->fetchAll();
}

/* ============================== E-Statement ============================== */

function page_statement(): void
{
    $u = require_login();
    [$reks, $rek] = rekening_aktif();
    if (!$rek) {
        render('kosong', ['aktif' => 'estatement', 'judul' => 'E-Statement']);
        return;
    }
    $rekId = (int)$rek['id'];
    [$dari, $sampai, $maxTgl] = periode_default($rekId);

    $rows = ambil_transaksi($rekId, $dari, $sampai, $maxTgl);
    $semua = ambil_transaksi($rekId, $dari, $sampai, $maxTgl, false);

    // Saldo awal/akhir periode (tanpa filter)
    $saldoAwal = null;
    $saldoAkhir = null;
    if ($semua) {
        $urut = $semua;
        usort($urut, fn($a, $b) => [$a['is_pending'], $a['tanggal'], $a['id']] <=> [$b['is_pending'], $b['tanggal'], $b['id']]);
        $pertama = $urut[0];
        $terakhir = end($urut);
        $saldoAwal = (float)$pertama['saldo'] - ($pertama['dk'] === 'CR' ? (float)$pertama['jumlah'] : -(float)$pertama['jumlah']);
        $saldoAkhir = (float)$terakhir['saldo'];
    }

    $tot = ['CR' => 0.0, 'DB' => 0.0, 'nCR' => 0, 'nDB' => 0, 'pending' => 0];
    $grup = [];
    foreach ($rows as $r) {
        $tot[$r['dk']] += (float)$r['jumlah'];
        $tot['n' . $r['dk']]++;
        if ($r['is_pending']) {
            $tot['pending']++;
        }
        $key = $r['is_pending'] ? 'PEND' : $r['tanggal'];
        $grup[$key] ??= ['rows' => [], 'CR' => 0.0, 'DB' => 0.0];
        $grup[$key]['rows'][] = $r;
        $grup[$key][$r['dk']] += (float)$r['jumlah'];
    }

    $st = db()->prepare('SELECT cek_json FROM uploads WHERE rekening_id = ? ORDER BY id DESC LIMIT 1');
    $st->execute([$rekId]);
    $cekTerakhir = json_decode((string)$st->fetchColumn(), true) ?: [];
    $semuaOk = $cekTerakhir && !array_filter($cekTerakhir, fn($c) => !$c['ok']);

    $pihakList = db()->prepare('SELECT DISTINCT pihak FROM transaksi WHERE rekening_id = ? AND pihak <> \'\' ORDER BY pihak');
    $pihakList->execute([$rekId]);

    render('statement', [
        'aktif' => 'estatement', 'judul' => 'E-Statement',
        'reks' => $reks, 'rek' => $rek, 'dari' => $dari, 'sampai' => $sampai,
        'grup' => $grup, 'tot' => $tot, 'saldoAwal' => $saldoAwal, 'saldoAkhir' => $saldoAkhir,
        'semuaOk' => $semuaOk, 'kategori' => daftar_kategori(), 'cabang' => daftar_cabang(),
        'pihakList' => $pihakList->fetchAll(PDO::FETCH_COLUMN), 'adaFilter' => (bool)array_filter(array_intersect_key($_GET, array_flip(['arah', 'kategori', 'cabang', 'pihak', 'q']))),
    ]);
}

function do_simpan_transaksi(): void
{
    require_login();
    $id = (int)($_POST['id'] ?? 0);
    $st = db()->prepare('SELECT * FROM transaksi WHERE id = ?');
    $st->execute([$id]);
    $t = $st->fetch();
    if (!$t) {
        flash('error', 'Transaksi tidak ditemukan.');
        redirect('');
    }
    if (!empty($_POST['otomatis'])) {
        db()->prepare('UPDATE transaksi SET kategori_manual = 0, cabang_manual = 0 WHERE id = ?')->execute([$id]);
        $c = new Classifier(db());
        [$kat, $cab] = $c->classify($t);
        db()->prepare('UPDATE transaksi SET kategori_id = ?, cabang_id = ? WHERE id = ?')->execute([$kat, $cab, $id]);
        flash('ok', 'Kategori dan cabang dikembalikan ke tebakan otomatis.');
    } else {
        $kat = ($_POST['kategori_id'] ?? '') === '' ? null : (int)$_POST['kategori_id'];
        $cab = ($_POST['cabang_id'] ?? '') === '' ? null : (int)$_POST['cabang_id'];
        $katManual = $kat !== ($t['kategori_id'] !== null ? (int)$t['kategori_id'] : null) ? 1 : (int)$t['kategori_manual'];
        $cabManual = $cab !== ($t['cabang_id'] !== null ? (int)$t['cabang_id'] : null) ? 1 : (int)$t['cabang_manual'];
        db()->prepare('UPDATE transaksi SET kategori_id = ?, cabang_id = ?, kategori_manual = ?, cabang_manual = ? WHERE id = ?')
            ->execute([$kat, $cab, $katManual, $cabManual, $id]);
        flash('ok', 'Koreksi disimpan.');
    }
    $back = (string)($_POST['back'] ?? '');
    redirect(str_starts_with($back, '?') || $back === '' ? $back : '');
}

/* ============================== Upload ============================== */

function page_upload(): void
{
    require_login();
    $hasil = null;
    if (!empty($_SESSION['hasil_upload'])) {
        $st = db()->prepare('SELECT u.*, r.nomor, r.bank, r.nama_pemilik FROM uploads u JOIN rekening r ON r.id = u.rekening_id WHERE u.id = ?');
        $st->execute([(int)$_SESSION['hasil_upload']]);
        $hasil = $st->fetch() ?: null;
        unset($_SESSION['hasil_upload']);
        if ($hasil) {
            $hasil['cek'] = json_decode((string)$hasil['cek_json'], true) ?: [];
            $st = db()->prepare("SELECT t.pihak, COUNT(*) n FROM transaksi t JOIN kategori k ON k.id = t.kategori_id
                WHERE t.rekening_id = ? AND k.kode = 'omset' AND t.cabang_id IS NULL GROUP BY t.pihak ORDER BY t.pihak");
            $st->execute([$hasil['rekening_id']]);
            $hasil['belum'] = $st->fetchAll(PDO::FETCH_COLUMN);
        }
    }
    $riwayat = db()->query('SELECT u.*, r.bank, r.nomor, us.nama user_nama, us.role user_role FROM uploads u
        JOIN rekening r ON r.id = u.rekening_id LEFT JOIN users us ON us.id = u.user_id ORDER BY u.id DESC LIMIT 50')->fetchAll();
    render('upload', ['aktif' => 'upload', 'judul' => 'Upload CSV', 'hasil' => $hasil, 'riwayat' => $riwayat,
        'maxMb' => (int)round(($GLOBALS['config']['app']['max_upload'] ?? 5242880) / 1048576)]);
}

function do_upload(): void
{
    $u = require_login();
    $f = $_FILES['csv'] ?? null;
    $max = (int)($GLOBALS['config']['app']['max_upload'] ?? 5242880);
    if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        flash('error', 'Pilih file CSV terlebih dulu.');
        redirect('upload');
    }
    if ($f['size'] > $max) {
        flash('error', 'File terlalu besar (maks. ' . round($max / 1048576) . ' MB).');
        redirect('upload');
    }
    $ext = strtolower(pathinfo((string)$f['name'], PATHINFO_EXTENSION));
    if ($ext !== 'csv' || !is_uploaded_file($f['tmp_name'])) {
        flash('error', 'File harus berformat .CSV hasil unduhan mutasi BCA.');
        redirect('upload');
    }
    try {
        $h = Importer::import(db(), $f['tmp_name'], basename((string)$f['name']), $u);
        $_SESSION['hasil_upload'] = $h['uploadId'];
        $_SESSION['rek'] = $h['rekening_id'];
    } catch (RuntimeException $ex) {
        flash('error', $ex->getMessage());
    }
    redirect('upload');
}

/* ============================== Rekap ============================== */

function page_rekap(): void
{
    require_login();
    [$reks, $rek] = rekening_aktif();
    if (!$rek) {
        render('kosong', ['aktif' => 'rekap', 'judul' => 'Rekap per cabang']);
        return;
    }
    $rekId = (int)$rek['id'];
    [$dari, $sampai, $maxTgl] = periode_default($rekId);
    $rows = ambil_transaksi($rekId, $dari, $sampai, $maxTgl, false);

    $cabang = [];
    foreach (daftar_cabang() as $c) {
        $cabang[(int)$c['id']] = ['nama' => $c['nama'], 'lengkap' => $c['nama_lengkap'], 'omset' => 0.0, 'qris' => 0.0, 'ck' => 0.0, 'kasbon' => 0.0, 'n' => 0];
    }
    $qrisGabungan = ['jumlah' => 0.0, 'n' => 0];
    $belum = ['jumlah' => 0.0, 'n' => 0, 'pihak' => []];
    $perKat = [];
    foreach ($rows as $r) {
        $kode = $r['kategori_kode'] ?? 'lain';
        $j = (float)$r['jumlah'];
        $kNama = $r['kategori_nama'] ?? 'Tanpa kategori';
        $perKat[$kNama] ??= ['CR' => 0.0, 'DB' => 0.0, 'n' => 0];
        $perKat[$kNama][$r['dk']] += $j;
        $perKat[$kNama]['n']++;

        $cid = $r['cabang_id'] !== null ? (int)$r['cabang_id'] : null;
        if ($cid !== null && isset($cabang[$cid])) {
            $cabang[$cid]['n']++;
            if (($kode === 'omset' || $kode === 'qris') && $r['dk'] === 'CR') {
                $cabang[$cid][$kode] += $j;
            } elseif (($kode === 'ck' || $kode === 'kasbon') && $r['dk'] === 'DB') {
                $cabang[$cid][$kode] += $j;
            }
        } elseif ($kode === 'qris' && $r['dk'] === 'CR') {
            $qrisGabungan['jumlah'] += $j;
            $qrisGabungan['n']++;
        } elseif ($kode === 'omset' && $r['dk'] === 'CR') {
            $belum['jumlah'] += $j;
            $belum['n']++;
            $belum['pihak'][$r['pihak']] = true;
        }
    }
    foreach ($cabang as &$c) {
        $c['setoran'] = $c['omset'] + $c['qris'];
    }
    unset($c);
    uasort($cabang, fn($a, $b) => $b['setoran'] <=> $a['setoran']);

    render('rekap', ['aktif' => 'rekap', 'judul' => 'Rekap per cabang', 'reks' => $reks, 'rek' => $rek,
        'dari' => $dari, 'sampai' => $sampai, 'cabang' => $cabang, 'qrisGabungan' => $qrisGabungan,
        'belum' => $belum, 'perKat' => $perKat]);
}

/* ============================== Ekspor ============================== */

function do_ekspor_excel(): void
{
    require_login();
    [, $rek] = rekening_aktif();
    if (!$rek) {
        redirect('');
    }
    [$dari, $sampai, $maxTgl] = periode_default((int)$rek['id']);
    $rows = ambil_transaksi((int)$rek['id'], $dari, $sampai, $maxTgl);
    usort($rows, fn($a, $b) => [$a['is_pending'], $a['tanggal'], $a['id']] <=> [$b['is_pending'], $b['tanggal'], $b['id']]);
    $nama = 'mutasi_' . $rek['nomor'] . '_' . $dari . '_' . $sampai . '.csv';
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $nama . '"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    $sep = ';';
    fputcsv($out, ['Tanggal', 'Status', 'Jenis', 'Catatan', 'Pihak', 'Kategori', 'Cabang', 'Masuk', 'Keluar', 'Saldo', 'Referensi', 'No. pelanggan', 'Keterangan asli'], $sep, '"', '');
    foreach ($rows as $r) {
        $isi = [
            $r['tanggal'] ? date('d/m/Y', strtotime($r['tanggal'])) : '',
            $r['is_pending'] ? 'Pending' : 'Selesai',
            $r['jenis'], $r['berita'], $r['nama_tampil'] ?: $r['pihak'], $r['kategori_nama'] ?? '', $r['cabang_nama'] ?? '',
            $r['dk'] === 'CR' ? number_format((float)$r['jumlah'], 2, ',', '') : '',
            $r['dk'] === 'DB' ? number_format((float)$r['jumlah'], 2, ',', '') : '',
            number_format((float)$r['saldo'], 2, ',', ''),
            $r['referensi'], $r['no_pelanggan'], $r['keterangan_raw'],
        ];
        // cegah formula injection di Excel
        $isi = array_map(fn($v) => is_string($v) && preg_match('/^[=+\-@]/', $v) ? "'" . $v : $v, $isi);
        fputcsv($out, $isi, $sep, '"', '');
    }
    fclose($out);
}

function page_cetak(): void
{
    require_login();
    [, $rek] = rekening_aktif();
    if (!$rek) {
        redirect('');
    }
    [$dari, $sampai, $maxTgl] = periode_default((int)$rek['id']);
    $rows = ambil_transaksi((int)$rek['id'], $dari, $sampai, $maxTgl);
    usort($rows, fn($a, $b) => [$a['is_pending'], $a['tanggal'], $a['id']] <=> [$b['is_pending'], $b['tanggal'], $b['id']]);
    $semua = ambil_transaksi((int)$rek['id'], $dari, $sampai, $maxTgl, false);
    usort($semua, fn($a, $b) => [$a['is_pending'], $a['tanggal'], $a['id']] <=> [$b['is_pending'], $b['tanggal'], $b['id']]);
    $saldoAwal = $semua ? (float)$semua[0]['saldo'] - ($semua[0]['dk'] === 'CR' ? (float)$semua[0]['jumlah'] : -(float)$semua[0]['jumlah']) : 0;
    $saldoAkhir = $semua ? (float)end($semua)['saldo'] : 0;
    render('cetak', ['bare' => true, 'rek' => $rek, 'dari' => $dari, 'sampai' => $sampai, 'rows' => $rows,
        'saldoAwal' => $saldoAwal, 'saldoAkhir' => $saldoAkhir]);
}

/* ============================== Pengaturan ============================== */

function page_pengaturan(): void
{
    require_login();
    $tabs = ['pic' => 'PIC & pemetaan'];
    if (is_super()) {
        $tabs += ['cabang' => 'Cabang & ejaan', 'pihak' => 'Alias nama pihak', 'aturan' => 'Kategori & kata kunci', 'rekening' => 'Rekening', 'pengguna' => 'Pengguna'];
    }
    $tab = $_GET['tab'] ?? 'pic';
    if (!isset($tabs[$tab])) {
        $tab = 'pic';
    }
    $data = ['aktif' => in_array($tab, ['rekening', 'pengguna'], true) ? $tab : 'pengaturan', 'judul' => 'Pengaturan', 'tabs' => $tabs, 'tab' => $tab, 'cabang' => daftar_cabang()];
    $pdo = db();
    switch ($tab) {
        case 'pic':
            $data['belum'] = $pdo->query("SELECT t.pihak, COUNT(*) n, SUM(t.jumlah) total FROM transaksi t JOIN kategori k ON k.id = t.kategori_id
                WHERE k.kode = 'omset' AND t.dk = 'CR' AND t.cabang_id IS NULL AND t.pihak <> '' GROUP BY t.pihak ORDER BY total DESC")->fetchAll();
            $data['pic'] = $pdo->query('SELECT p.*, c.nama cabang_nama FROM pic p JOIN cabang c ON c.id = p.cabang_id ORDER BY p.nama_bank')->fetchAll();
            $data['aliasCabang'] = $pdo->query('SELECT c.id, c.nama, c.nama_lengkap, GROUP_CONCAT(a.alias ORDER BY a.alias SEPARATOR ", ") alias FROM cabang c LEFT JOIN cabang_alias a ON a.cabang_id = c.id GROUP BY c.id ORDER BY c.urutan, c.nama')->fetchAll();
            $data['pelanggan'] = $pdo->query("SELECT t.no_pelanggan, MAX(t.pihak) pihak, COUNT(*) n, SUM(t.jumlah) total, MAX(t.tanggal) terakhir, pl.label, pl.cabang_id
                FROM transaksi t LEFT JOIN pelanggan pl ON pl.no_pelanggan = t.no_pelanggan
                WHERE t.no_pelanggan <> '' GROUP BY t.no_pelanggan, pl.label, pl.cabang_id ORDER BY (pl.cabang_id IS NULL) DESC, pihak, t.no_pelanggan")->fetchAll();
            break;
        case 'cabang':
            $data['aliasCabang'] = $pdo->query('SELECT c.id, c.nama, c.nama_lengkap, c.urutan, GROUP_CONCAT(a.alias ORDER BY a.alias SEPARATOR ", ") alias FROM cabang c LEFT JOIN cabang_alias a ON a.cabang_id = c.id GROUP BY c.id ORDER BY c.urutan, c.nama')->fetchAll();
            break;
        case 'pihak':
            $data['alias'] = $pdo->query('SELECT * FROM pihak_alias ORDER BY nama_bank')->fetchAll();
            $data['pihakBank'] = $pdo->query('SELECT DISTINCT pihak FROM transaksi WHERE pihak <> \'\' ORDER BY pihak')->fetchAll(PDO::FETCH_COLUMN);
            break;
        case 'aturan':
            $data['aturan'] = $pdo->query('SELECT a.*, k.nama kategori_nama FROM aturan a JOIN kategori k ON k.id = a.kategori_id ORDER BY a.prioritas, a.id')->fetchAll();
            $data['kategori'] = daftar_kategori();
            break;
        case 'rekening':
            $data['rekening'] = $pdo->query('SELECT r.*, (SELECT COUNT(*) FROM transaksi t WHERE t.rekening_id = r.id) n FROM rekening r ORDER BY r.id')->fetchAll();
            break;
        case 'pengguna':
            $data['users'] = $pdo->query('SELECT id, nama, email, role, aktif, last_login FROM users ORDER BY role DESC, nama')->fetchAll();
            break;
    }
    render('pengaturan', $data);
}

function do_pengaturan(): void
{
    $u = require_login();
    $aksi = (string)($_POST['aksi'] ?? '');
    $pdo = db();
    $tabKembali = 'pic';
    $super = ['simpan_cabang', 'tambah_cabang', 'hapus_cabang', 'tambah_alias_pihak', 'hapus_alias_pihak', 'tambah_aturan', 'hapus_aturan',
        'toggle_aturan', 'terapkan_ulang', 'tambah_rekening', 'toggle_rekening', 'simpan_mengendap', 'tambah_user', 'toggle_user', 'reset_user', 'ubah_role'];
    if (in_array($aksi, $super, true)) {
        require_super();
    }

    try {
        switch ($aksi) {
            case 'petakan_pic':
                $nama = Classifier::norm((string)($_POST['nama_bank'] ?? ''));
                $cab = (int)($_POST['cabang_id'] ?? 0);
                if ($nama === '' || !$cab) {
                    throw new RuntimeException('Pilih cabang terlebih dulu.');
                }
                $pdo->prepare('INSERT INTO pic (nama_bank, cabang_id) VALUES (?,?) ON DUPLICATE KEY UPDATE cabang_id = VALUES(cabang_id)')->execute([$nama, $cab]);
                $n = Classifier::terapkanUlang($pdo);
                flash('ok', "$nama dipetakan. $n transaksi diperbarui.");
                break;
            case 'simpan_pelanggan':
                $nopel = trim((string)($_POST['no_pelanggan'] ?? ''));
                $label = trim((string)($_POST['label'] ?? ''));
                $cab = ($_POST['cabang_id'] ?? '') === '' ? null : (int)$_POST['cabang_id'];
                if ($nopel === '') {
                    throw new RuntimeException('Nomor pelanggan kosong.');
                }
                if ($label === '' && $cab === null) {
                    $pdo->prepare('DELETE FROM pelanggan WHERE no_pelanggan = ?')->execute([$nopel]);
                } else {
                    $pdo->prepare('INSERT INTO pelanggan (no_pelanggan, label, cabang_id) VALUES (?,?,?) ON DUPLICATE KEY UPDATE label = VALUES(label), cabang_id = VALUES(cabang_id)')
                        ->execute([$nopel, mb_substr($label, 0, 120), $cab]);
                }
                $n = Classifier::terapkanUlang($pdo);
                flash('ok', "Nomor $nopel disimpan. $n transaksi diperbarui.");
                break;
            case 'hapus_pic':
                $pdo->prepare('DELETE FROM pic WHERE id = ?')->execute([(int)$_POST['id']]);
                Classifier::terapkanUlang($pdo);
                flash('ok', 'PIC dihapus.');
                break;

            case 'simpan_cabang':
                $tabKembali = 'cabang';
                $id = (int)$_POST['id'];
                $nama = trim((string)$_POST['nama']);
                if ($nama === '') {
                    throw new RuntimeException('Nama cabang wajib diisi.');
                }
                $pdo->beginTransaction();
                $pdo->prepare('UPDATE cabang SET nama = ?, nama_lengkap = ?, urutan = ? WHERE id = ?')
                    ->execute([$nama, trim((string)$_POST['nama_lengkap']), (int)($_POST['urutan'] ?? 0), $id]);
                $pdo->prepare('DELETE FROM cabang_alias WHERE cabang_id = ?')->execute([$id]);
                $ins = $pdo->prepare('INSERT INTO cabang_alias (cabang_id, alias) VALUES (?,?)');
                foreach (array_unique(array_filter(array_map(fn($s) => mb_strtolower(trim($s)), explode(',', (string)$_POST['alias'])))) as $a) {
                    $cekA = $pdo->prepare('SELECT c.nama FROM cabang_alias a JOIN cabang c ON c.id = a.cabang_id WHERE a.alias = ?');
                    $cekA->execute([$a]);
                    if ($lain = $cekA->fetchColumn()) {
                        throw new RuntimeException("Ejaan \"$a\" sudah dipakai cabang $lain.");
                    }
                    $ins->execute([$id, $a]);
                }
                $pdo->commit();
                $n = Classifier::terapkanUlang($pdo);
                flash('ok', "Cabang $nama disimpan. $n transaksi diperbarui.");
                break;
            case 'tambah_cabang':
                $tabKembali = 'cabang';
                $nama = trim((string)$_POST['nama']);
                if ($nama === '') {
                    throw new RuntimeException('Nama cabang wajib diisi.');
                }
                $pdo->prepare('INSERT INTO cabang (nama, nama_lengkap, urutan) VALUES (?,?,?)')->execute([$nama, trim((string)($_POST['nama_lengkap'] ?? '')), 50]);
                $pdo->prepare('INSERT IGNORE INTO cabang_alias (cabang_id, alias) VALUES (?,?)')->execute([(int)$pdo->lastInsertId(), mb_strtolower($nama)]);
                Classifier::terapkanUlang($pdo);
                flash('ok', "Cabang $nama ditambahkan.");
                break;
            case 'hapus_cabang':
                $tabKembali = 'cabang';
                $pdo->prepare('DELETE FROM cabang WHERE id = ?')->execute([(int)$_POST['id']]);
                Classifier::terapkanUlang($pdo);
                flash('ok', 'Cabang dihapus.');
                break;

            case 'tambah_alias_pihak':
                $tabKembali = 'pihak';
                $nb = Classifier::norm((string)$_POST['nama_bank']);
                $nt = trim((string)$_POST['nama_tampil']);
                if ($nb === '' || $nt === '') {
                    throw new RuntimeException('Nama di mutasi dan nama tampil wajib diisi.');
                }
                $pdo->prepare('INSERT INTO pihak_alias (nama_bank, nama_tampil) VALUES (?,?) ON DUPLICATE KEY UPDATE nama_tampil = VALUES(nama_tampil)')->execute([$nb, $nt]);
                flash('ok', 'Alias disimpan.');
                break;
            case 'hapus_alias_pihak':
                $tabKembali = 'pihak';
                $pdo->prepare('DELETE FROM pihak_alias WHERE id = ?')->execute([(int)$_POST['id']]);
                flash('ok', 'Alias dihapus.');
                break;

            case 'tambah_aturan':
                $tabKembali = 'aturan';
                $kw = trim((string)$_POST['kata_kunci']);
                $kolom = in_array($_POST['kolom'] ?? '', ['berita', 'pihak', 'jenis'], true) ? $_POST['kolom'] : 'berita';
                $arah = in_array($_POST['arah'] ?? '', ['CR', 'DB', 'ANY'], true) ? $_POST['arah'] : 'ANY';
                if ($kw === '') {
                    throw new RuntimeException('Kata kunci wajib diisi.');
                }
                $pdo->prepare('INSERT INTO aturan (kategori_id, kolom, kata_kunci, arah, prioritas) VALUES (?,?,?,?,?)')
                    ->execute([(int)$_POST['kategori_id'], $kolom, $kw, $arah, (int)($_POST['prioritas'] ?? 100)]);
                $n = Classifier::terapkanUlang($pdo);
                flash('ok', "Aturan ditambahkan. $n transaksi diperbarui.");
                break;
            case 'hapus_aturan':
                $tabKembali = 'aturan';
                $pdo->prepare('DELETE FROM aturan WHERE id = ?')->execute([(int)$_POST['id']]);
                $n = Classifier::terapkanUlang($pdo);
                flash('ok', "Aturan dihapus. $n transaksi diperbarui.");
                break;
            case 'toggle_aturan':
                $tabKembali = 'aturan';
                $pdo->prepare('UPDATE aturan SET aktif = 1 - aktif WHERE id = ?')->execute([(int)$_POST['id']]);
                $n = Classifier::terapkanUlang($pdo);
                flash('ok', "Aturan diubah. $n transaksi diperbarui.");
                break;
            case 'terapkan_ulang':
                $tabKembali = 'aturan';
                $n = Classifier::terapkanUlang($pdo);
                flash('ok', "$n transaksi diperbarui. Koreksi manual tidak diubah.");
                break;

            case 'tambah_rekening':
                $tabKembali = 'rekening';
                $nomor = preg_replace('/\D/', '', (string)$_POST['nomor']);
                if (strlen($nomor) < 6) {
                    throw new RuntimeException('Nomor rekening tidak valid.');
                }
                $pdo->prepare('INSERT INTO rekening (bank, nomor, nama_pemilik, label) VALUES (?,?,?,?)')
                    ->execute([trim((string)$_POST['bank']) ?: 'BCA', $nomor, trim((string)$_POST['nama_pemilik']), trim((string)$_POST['label'])]);
                flash('ok', "Rekening $nomor ditambahkan.");
                break;
            case 'simpan_mengendap':
                $tabKembali = 'rekening';
                $v = max(0, (float)($_POST['saldo_mengendap'] ?? 0));
                $pdo->prepare('UPDATE rekening SET saldo_mengendap = ? WHERE id = ?')->execute([$v, (int)$_POST['id']]);
                flash('ok', 'Saldo mengendap disimpan: ' . rp($v) . '.');
                break;
            case 'toggle_rekening':
                $tabKembali = 'rekening';
                $pdo->prepare('UPDATE rekening SET aktif = 1 - aktif WHERE id = ?')->execute([(int)$_POST['id']]);
                flash('ok', 'Status rekening diubah.');
                break;

            case 'tambah_user':
                $tabKembali = 'pengguna';
                $email = strtolower(trim((string)$_POST['email']));
                $pass = (string)$_POST['password'];
                $role = ($_POST['role'] ?? '') === 'super_admin' ? 'super_admin' : 'finance';
                if (trim((string)$_POST['nama']) === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) < 8) {
                    throw new RuntimeException('Nama wajib, email harus valid, kata sandi minimal 8 karakter.');
                }
                $pdo->prepare('INSERT INTO users (nama, email, password_hash, role) VALUES (?,?,?,?)')
                    ->execute([trim((string)$_POST['nama']), $email, password_hash($pass, PASSWORD_DEFAULT), $role]);
                flash('ok', "Akun $email dibuat.");
                break;
            case 'toggle_user':
                $tabKembali = 'pengguna';
                if ((int)$_POST['id'] === (int)$u['id']) {
                    throw new RuntimeException('Tidak bisa menonaktifkan akun sendiri.');
                }
                $pdo->prepare('UPDATE users SET aktif = 1 - aktif WHERE id = ?')->execute([(int)$_POST['id']]);
                flash('ok', 'Status akun diubah.');
                break;
            case 'reset_user':
                $tabKembali = 'pengguna';
                $pass = (string)$_POST['password'];
                if (strlen($pass) < 8) {
                    throw new RuntimeException('Kata sandi baru minimal 8 karakter.');
                }
                $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($pass, PASSWORD_DEFAULT), (int)$_POST['id']]);
                flash('ok', 'Kata sandi diganti.');
                break;
            default:
                throw new RuntimeException('Aksi tidak dikenal.');
        }
    } catch (PDOException $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        flash('error', $ex->getCode() === '23000' ? 'Data itu sudah ada.' : 'Gagal menyimpan ke database.');
        error_log('[mutasi] ' . $ex);
    } catch (RuntimeException $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        flash('error', $ex->getMessage());
    }
    redirect('pengaturan?tab=' . $tabKembali);
}
