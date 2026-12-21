<?php
declare(strict_types=1);

/**
 * Menyimpan hasil parse CSV ke database.
 * - Transaksi yang sudah ada (sidik jari sama) dilewati.
 * - Transaksi pending lama diganti oleh isi file baru bila file baru mencakup tanggal terakhir yang tersimpan.
 */
final class Importer
{
    public static function fingerprint(string $nomor, array $r): string
    {
        return hash('sha256', implode('|', [
            $nomor,
            $r['tanggal'] ?? 'PEND',
            trim(preg_replace('/\s+/', ' ', $r['keterangan_raw'])),
            number_format((float)$r['jumlah'], 2, '.', ''),
            $r['dk'],
            number_format((float)$r['saldo'], 2, '.', ''),
        ]));
    }

    /** Pemeriksaan isi file sebelum disimpan. */
    public static function cek(array $p, ?string $tanggalTerakhirTersimpan): array
    {
        $cek = [];
        $cek[] = ['ok' => true, 'teks' => 'Format CSV BCA dikenali'];

        $cr = 0.0;
        $db = 0.0;
        foreach ($p['rows'] as $r) {
            $r['dk'] === 'CR' ? $cr += $r['jumlah'] : $db += $r['jumlah'];
        }
        if (isset($p['footer']['kredit'], $p['footer']['debet'])) {
            $okTotal = abs($cr - $p['footer']['kredit']) < 0.01 && abs($db - $p['footer']['debet']) < 0.01;
            $cek[] = ['ok' => $okTotal, 'teks' => $okTotal
                ? 'Total kredit ' . rp($cr) . ' dan debet ' . rp($db) . ' cocok dengan footer'
                : 'Total tidak cocok dengan footer: kredit ' . rp($cr) . ' vs ' . rp($p['footer']['kredit']) . ', debet ' . rp($db) . ' vs ' . rp($p['footer']['debet'])];
        }

        if (isset($p['footer']['saldo_awal'])) {
            $saldo = $p['footer']['saldo_awal'];
            $salah = 0;
            foreach ($p['rows'] as $r) {
                $saldo += $r['dk'] === 'CR' ? $r['jumlah'] : -$r['jumlah'];
                if (abs($saldo - $r['saldo']) > 0.01) {
                    $salah++;
                    $saldo = $r['saldo'];
                }
            }
            $cek[] = ['ok' => $salah === 0, 'teks' => $salah === 0 ? 'Saldo berjalan cocok di semua baris' : "Saldo berjalan tidak cocok di $salah baris"];
        }

        $tglFile = array_values(array_filter(array_column($p['rows'], 'tanggal')));
        if ($tanggalTerakhirTersimpan && $tglFile) {
            $min = min($tglFile);
            $batas = date('Y-m-d', strtotime($tanggalTerakhirTersimpan . ' +1 day'));
            $ok = $min <= $batas;
            $cek[] = ['ok' => $ok, 'teks' => $ok
                ? 'Tidak ada hari yang terlewat sejak upload sebelumnya'
                : 'Ada hari yang terlewat: data tersimpan berakhir ' . tgl_pendek($tanggalTerakhirTersimpan) . ', file ini mulai ' . tgl_pendek($min)];
        }
        return $cek;
    }

    /**
     * @return array hasil import (upload_id, baru, dilewati, pending_baru, pending_diganti, cek)
     * @throws RuntimeException
     */
    public static function import(PDO $db, string $tmpPath, string $namaFile, array $user): array
    {
        $p = BcaParser::parseFile($tmpPath);

        $st = $db->prepare('SELECT * FROM rekening WHERE nomor = ?');
        $st->execute([$p['nomor']]);
        $rek = $st->fetch();
        if (!$rek) {
            if ($user['role'] !== 'super_admin') {
                throw new RuntimeException('Rekening ' . $p['nomor'] . ' belum terdaftar. Minta Super Admin menambahkannya di Pengaturan → Rekening.');
            }
            $db->prepare('INSERT INTO rekening (bank, nomor, nama_pemilik, label) VALUES (?,?,?,?)')
                ->execute(['BCA', $p['nomor'], $p['nama'], 'BCA ' . $p['nomor']]);
            $rek = ['id' => (int)$db->lastInsertId(), 'nomor' => $p['nomor'], 'aktif' => 1];
        }
        if (!(int)$rek['aktif']) {
            throw new RuntimeException('Rekening ' . $p['nomor'] . ' sedang dinonaktifkan.');
        }
        $rekId = (int)$rek['id'];

        $st = $db->prepare('SELECT MAX(tanggal) FROM transaksi WHERE rekening_id = ? AND is_pending = 0');
        $st->execute([$rekId]);
        $terakhir = $st->fetchColumn() ?: null;

        $cek = self::cek($p, $terakhir);

        $tglFile = array_values(array_filter(array_column($p['rows'], 'tanggal')));
        $awal = $tglFile ? min($tglFile) : null;
        $akhir = $tglFile ? max($tglFile) : null;
        // Pending lama hanya diganti bila file ini mencakup tanggal terakhir yang tersimpan (bukan file lama).
        $gantiPending = !$terakhir || ($akhir !== null && $akhir >= $terakhir);

        // Simpan file asli untuk jejak audit
        $dir = ROOT . '/storage/uploads';
        if (!is_dir($dir)) {
            mkdir($dir, 0750, true);
        }
        $simpanNama = date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.csv';
        if (!copy($tmpPath, $dir . '/' . $simpanNama)) {
            throw new RuntimeException('Gagal menyimpan salinan file.');
        }

        $cls = new Classifier($db);
        $db->beginTransaction();
        try {
            $db->prepare('INSERT INTO uploads (rekening_id, user_id, nama_file, path_file, periode_awal, periode_akhir, jumlah_baris) VALUES (?,?,?,?,?,?,?)')
                ->execute([$rekId, $user['id'], mb_substr($namaFile, 0, 250), $simpanNama, $awal, $akhir, count($p['rows'])]);
            $uploadId = (int)$db->lastInsertId();

            $pendingDiganti = 0;
            if ($gantiPending) {
                $del = $db->prepare('DELETE FROM transaksi WHERE rekening_id = ? AND is_pending = 1');
                $del->execute([$rekId]);
                $pendingDiganti = $del->rowCount();
            }

            $ins = $db->prepare('INSERT IGNORE INTO transaksi
                (rekening_id, upload_id, tanggal, is_pending, dk, jumlah, saldo, kode_cabang_bank, keterangan_raw,
                 jenis, berita, pihak, referensi, no_pelanggan, fingerprint, kategori_id, cabang_id)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');

            $baru = 0;
            $dilewati = 0;
            $pendingBaru = 0;
            foreach ($p['rows'] as $r) {
                if ($r['is_pending'] && !$gantiPending) {
                    $dilewati++;
                    continue;
                }
                [$kat, $cab] = $cls->classify($r);
                $ins->execute([
                    $rekId, $uploadId, $r['tanggal'], $r['is_pending'], $r['dk'], $r['jumlah'], $r['saldo'],
                    $r['kode_cabang_bank'], BcaParser::samarkanKartu($r['keterangan_raw']),
                    $r['jenis'], mb_substr($r['berita'], 0, 255), mb_substr($r['pihak'], 0, 120),
                    mb_substr($r['referensi'], 0, 100), mb_substr($r['no_pelanggan'], 0, 40),
                    self::fingerprint($p['nomor'], $r), $kat, $cab,
                ]);
                if ($ins->rowCount() > 0) {
                    $r['is_pending'] ? $pendingBaru++ : $baru++;
                } else {
                    $dilewati++;
                }
            }

            $db->prepare('UPDATE uploads SET baru = ?, dilewati = ?, pending_baru = ?, pending_diganti = ?, cek_json = ? WHERE id = ?')
                ->execute([$baru, $dilewati, $pendingBaru, $pendingDiganti, json_encode($cek, JSON_UNESCAPED_UNICODE), $uploadId]);
            $db->commit();
        } catch (Throwable $ex) {
            $db->rollBack();
            @unlink($dir . '/' . $simpanNama);
            throw $ex;
        }

        return compact('uploadId', 'baru', 'dilewati', 'pendingBaru', 'pendingDiganti', 'cek') + ['rekening_id' => $rekId];
    }
}
