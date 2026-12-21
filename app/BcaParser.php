<?php
declare(strict_types=1);

/**
 * Membaca CSV mutasi rekening BCA (KlikBCA / MyBCA) dan memecah kolom Keterangan
 * menjadi jenis, berita, pihak, referensi, dan nomor pelanggan.
 */
final class BcaParser
{
    /** Panjang satu "baris" berita di keterangan BCA. Nama pihak maksimal 18 karakter. */
    private const LEBAR = 18;

    private const BILLER = [
        'TELKOM/INDIH' => 'Telkom IndiHome',
        'AETRA TANGER' => 'Aetra Tangerang',
        'DANA' => 'DANA',
    ];

    /**
     * @return array{nomor:string,nama:string,mata_uang:string,rows:array,footer:array}
     * @throws RuntimeException bila file bukan CSV mutasi BCA
     */
    public static function parseFile(string $path): array
    {
        $raw = file_get_contents($path);
        if ($raw === false || $raw === '') {
            throw new RuntimeException('File kosong atau tidak bisa dibaca.');
        }
        if (str_starts_with($raw, "\xEF\xBB\xBF")) {
            $raw = substr($raw, 3);
        }
        if (!mb_check_encoding($raw, 'UTF-8')) {
            $raw = mb_convert_encoding($raw, 'UTF-8', 'Windows-1252');
        }
        return self::parseString($raw);
    }

    public static function parseString(string $raw): array
    {
        $out = ['nomor' => '', 'nama' => '', 'mata_uang' => '', 'rows' => [], 'footer' => []];
        $lines = preg_split('/\r\n|\r|\n/', $raw);
        foreach ($lines as $line) {
            if (trim($line) === '') {
                continue;
            }
            $c = str_getcsv($line, ',', '"', '');
            $k0 = trim($c[0] ?? '');
            $kunci = strtolower($k0);

            if (($c[1] ?? '') === '=' || (isset($c[1]) && trim($c[1]) === '=')) {
                $val = self::bersih($c[2] ?? '');
                switch ($kunci) {
                    case 'no. rekening':
                    case 'no rekening':
                        $out['nomor'] = preg_replace('/\D/', '', $val);
                        break;
                    case 'nama':
                        $out['nama'] = $val;
                        break;
                    case 'mata uang':
                        $out['mata_uang'] = $val;
                        break;
                    case 'saldo awal':
                        $out['footer']['saldo_awal'] = self::num($val);
                        break;
                    case 'kredit':
                        $out['footer']['kredit'] = self::num($val);
                        break;
                    case 'debet':
                    case 'debit':
                        $out['footer']['debet'] = self::num($val);
                        break;
                    case 'saldo akhir':
                        $out['footer']['saldo_akhir'] = self::num($val);
                        break;
                }
                continue;
            }

            $tgl = self::bersih($k0);
            $isPending = strtoupper($tgl) === 'PEND';
            $tanggal = null;
            if (!$isPending) {
                if (!preg_match('#^(\d{2})/(\d{2})/(\d{4})$#', $tgl, $m)) {
                    continue; // baris judul kolom atau baris lain
                }
                $tanggal = "$m[3]-$m[2]-$m[1]";
            }
            $dk = strtoupper(trim($c[4] ?? ''));
            if (!in_array($dk, ['CR', 'DB'], true) || !isset($c[3], $c[5])) {
                continue;
            }
            $ket = (string)($c[1] ?? '');
            $parts = self::pecahKeterangan($ket);
            $out['rows'][] = [
                'tanggal' => $tanggal,
                'is_pending' => $isPending ? 1 : 0,
                'keterangan_raw' => $ket,
                'kode_cabang_bank' => self::bersih($c[2] ?? ''),
                'jumlah' => self::num($c[3]),
                'dk' => $dk,
                'saldo' => self::num($c[5]),
            ] + $parts;
        }

        if ($out['nomor'] === '' || !$out['rows']) {
            throw new RuntimeException('Format tidak dikenali. Pastikan file adalah CSV mutasi rekening BCA (ada No. Rekening dan daftar transaksi).');
        }
        return $out;
    }

    /** @return array{jenis:string,berita:string,pihak:string,referensi:string,no_pelanggan:string} */
    public static function pecahKeterangan(string $ket): array
    {
        $r = ['jenis' => 'Lainnya', 'berita' => '', 'pihak' => '', 'referensi' => '', 'no_pelanggan' => ''];
        $k = rtrim($ket);

        // Bayar virtual account: TRSF E-BANKING DB 1212/FTFVA/WS9527171300/TELKOM/INDIH-  -  122420266566
        if (preg_match('#^TRSF E-BANKING (DB|CR) (\d{4})/FTFVA/(WS\d{5})\d*/(.+)$#', $k, $m)) {
            $tail = trim($m[4]);
            if (preg_match('/^(.*?)\s+(\S+)$/', $tail, $t) && preg_match('/\d/', $t[2])) {
                $r['no_pelanggan'] = $t[2];
                $tail = $t[1];
            }
            $biller = trim(preg_replace('/[\s-]+$/', '', preg_replace('/\s*-\s*/', ' - ', $tail)));
            $biller = trim(preg_replace('/(\s*-\s*)+$/', '', $biller));
            $biller = rtrim($biller, ' -');
            $r['jenis'] = 'Bayar virtual account';
            $r['pihak'] = self::BILLER[$biller] ?? $biller;
            $r['referensi'] = $m[2] . '/FTFVA/' . $m[3];
            return $r;
        }

        // Transfer e-banking dengan berita: ... DDMM/FTSCY/WSxxxxx   <nominal><berita><nama>
        if (preg_match('#^TRSF E-BANKING (DB|CR) (\d{4}/[A-Z]+/WS\d+)\s+\d+\.\d{2}(.*)$#s', $k, $m)) {
            $r['jenis'] = $m[1] === 'CR' ? 'Transfer masuk' : 'Transfer keluar';
            $r['referensi'] = $m[2];
            [$berita, $pihak] = self::beritaDanNama($m[3]);
            if (preg_match('/^\d{10}\s+(\S+)$/', $berita, $b)) {
                // berita berisi nomor rekening tujuan + kode referensi (mis. Visionet)
                $r['referensi'] = $b[1];
                $berita = '';
            }
            $r['berita'] = $berita;
            $r['pihak'] = $pihak;
            return $r;
        }

        // Transfer masuk tanpa berita: TRSF E-BANKING CR 12/12 ZJ471       RIZAL TANJILA
        if (preg_match('#^TRSF E-BANKING (CR|DB) (\d{2}/\d{2}) (\S+)\s+(.+)$#', $k, $m)) {
            $r['jenis'] = $m[1] === 'CR' ? 'Transfer masuk' : 'Transfer keluar';
            $r['referensi'] = $m[3];
            $r['pihak'] = self::rapikan($m[4]);
            return $r;
        }

        // Bayar tagihan: BYR VIA E-BANKING 13/12  WSID95271000865 PLN PREPAID  56227208735  NAMA...
        if (preg_match('#^BYR VIA E-BANKING (\S+)\s+(WSID\S+)\s+(.*?)\s*(\d{6,})\s+(.*)$#', $k, $m)) {
            $r['jenis'] = 'Bayar tagihan';
            $r['pihak'] = self::rapikan($m[3]);
            $r['no_pelanggan'] = $m[4];
            $r['referensi'] = $m[2];
            return $r;
        }

        if (preg_match('#^BI-FAST (DB|CR) BIAYA TXN#', $k)) {
            $r['jenis'] = 'Biaya admin';
            $r['berita'] = 'Biaya transfer BI-FAST';
            $r['pihak'] = 'BCA';
            return $r;
        }

        if (preg_match('#^BI-FAST (DB|CR) TRANSFER\s+(KE|DARI)\s+(\d{3})\s+(.+?)(\s+MyBCA)?$#', $k, $m)) {
            $r['jenis'] = 'Transfer BI-FAST';
            $r['pihak'] = self::rapikan($m[4]);
            $r['referensi'] = 'Kode bank ' . $m[3];
            return $r;
        }

        if (preg_match('#^TARIKAN\s+(.*)$#', $k, $m)) {
            $r['jenis'] = 'Tarikan / pemindahan';
            $r['berita'] = self::rapikan($m[1]);
            return $r;
        }

        $r['berita'] = self::rapikan(self::samarkanKartu($k));
        return $r;
    }

    /** Berita BCA ditulis dalam potongan 18 karakter, lalu nama pihak (maks. 18 karakter). */
    private static function beritaDanNama(string $sisa): array
    {
        $sisa = rtrim($sisa);
        $len = mb_strlen($sisa);
        if ($len <= self::LEBAR) {
            return ['', self::rapikan($sisa)];
        }
        $panjangBerita = (int)(ceil(($len - self::LEBAR) / self::LEBAR) * self::LEBAR);
        $berita = mb_substr($sisa, 0, $panjangBerita);
        $nama = mb_substr($sisa, $panjangBerita);
        return [self::rapikan($berita), self::rapikan($nama)];
    }

    /** Nomor 16 digit (kartu) di keterangan disamarkan, sisakan 4 digit terakhir. */
    public static function samarkanKartu(string $s): string
    {
        return preg_replace('/(?<!\d)\d{12}(\d{4})(?!\d)/', '••••$1', $s);
    }

    private static function rapikan(string $s): string
    {
        return trim(preg_replace('/\s+/', ' ', $s));
    }

    private static function bersih(string $s): string
    {
        return trim(ltrim(trim($s), "'"));
    }

    private static function num(string $s): float
    {
        $s = str_replace([',', ' '], '', self::bersih($s));
        return (float)$s;
    }
}
