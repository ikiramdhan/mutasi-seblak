<?php
declare(strict_types=1);

/**
 * Menentukan kategori dan cabang satu transaksi dari aturan di database.
 * Urutan: aturan kata kunci (prioritas kecil dulu) → transfer masuk tanpa berita = omset → Lain-lain.
 * Cabang: alias yang paling awal muncul di berita → PIC berdasarkan nama pihak.
 */
final class Classifier
{
    private array $aturan = [];
    private array $alias = [];   // alias => cabang_id
    private array $pic = [];     // NAMA BANK => cabang_id
    private array $kode = [];    // kode kategori => id
    private array $pelanggan = []; // no_pelanggan => cabang_id

    public function __construct(PDO $db)
    {
        $this->aturan = $db->query('SELECT a.*, k.kode FROM aturan a JOIN kategori k ON k.id = a.kategori_id WHERE a.aktif = 1 ORDER BY a.prioritas, a.id')->fetchAll();
        foreach ($db->query('SELECT alias, cabang_id FROM cabang_alias') as $r) {
            $this->alias[mb_strtolower(trim($r['alias']))] = (int)$r['cabang_id'];
        }
        foreach ($db->query('SELECT nama_bank, cabang_id FROM pic') as $r) {
            $this->pic[self::norm($r['nama_bank'])] = (int)$r['cabang_id'];
        }
        try {
            foreach ($db->query('SELECT no_pelanggan, cabang_id FROM pelanggan WHERE cabang_id IS NOT NULL') as $r) {
                $this->pelanggan[trim($r['no_pelanggan'])] = (int)$r['cabang_id'];
            }
        } catch (PDOException $e) {
            // tabel belum dibuat (belum migrasi)
        }
        foreach ($db->query('SELECT id, kode FROM kategori') as $r) {
            $this->kode[$r['kode']] = (int)$r['id'];
        }
    }

    /** @return array{0:?int,1:?int} [kategori_id, cabang_id] */
    public function classify(array $t): array
    {
        return [$this->kategori($t), $this->cabang($t)];
    }

    public function kategori(array $t): ?int
    {
        foreach ($this->aturan as $a) {
            if ($a['arah'] !== 'ANY' && $a['arah'] !== $t['dk']) {
                continue;
            }
            $teks = (string)($t[$a['kolom']] ?? '');
            if ($teks === '') {
                continue;
            }
            $kw = trim($a['kata_kunci']);
            $cocok = $a['kolom'] === 'berita'
                ? self::adaKata($teks, $kw)
                : mb_stripos($teks, $kw) !== false;
            if ($cocok) {
                return (int)$a['kategori_id'];
            }
        }
        if ($t['dk'] === 'CR' && trim((string)$t['berita']) === '' && $t['pihak'] !== '' && str_starts_with((string)$t['jenis'], 'Transfer')) {
            return $this->kode['omset'] ?? null;
        }
        return $this->kode['lain'] ?? null;
    }

    public function cabang(array $t): ?int
    {
        $berita = mb_strtolower((string)$t['berita']);
        $best = null;
        $bestPos = PHP_INT_MAX;
        $bestLen = 0;
        if ($berita !== '') {
            foreach ($this->alias as $alias => $id) {
                if (preg_match('/(?<![\p{L}\p{N}])' . preg_quote($alias, '/') . '(?![\p{L}])/u', $berita, $m, PREG_OFFSET_CAPTURE)) {
                    $pos = $m[0][1];
                    $len = mb_strlen($alias);
                    if ($pos < $bestPos || ($pos === $bestPos && $len > $bestLen)) {
                        $best = $id;
                        $bestPos = $pos;
                        $bestLen = $len;
                    }
                }
            }
        }
        if ($best !== null) {
            return $best;
        }
        $nopel = trim((string)($t['no_pelanggan'] ?? ''));
        return $this->pic[self::norm((string)$t['pihak'])] ?? ($nopel !== '' ? ($this->pelanggan[$nopel] ?? null) : null);
    }

    private static function adaKata(string $teks, string $kata): bool
    {
        return (bool)preg_match('/(?<![\p{L}\p{N}])' . preg_quote($kata, '/') . '(?![\p{L}])/iu', $teks);
    }

    public static function norm(string $s): string
    {
        return mb_strtoupper(trim(preg_replace('/\s+/', ' ', $s)));
    }

    /** Hitung ulang kategori/cabang semua transaksi yang tidak dikoreksi manual. */
    public static function terapkanUlang(PDO $db, ?int $rekeningId = null): int
    {
        $c = new self($db);
        $sql = 'SELECT id, dk, jenis, berita, pihak, no_pelanggan, kategori_id, cabang_id, kategori_manual, cabang_manual FROM transaksi';
        $params = [];
        if ($rekeningId) {
            $sql .= ' WHERE rekening_id = ?';
            $params[] = $rekeningId;
        }
        $st = $db->prepare($sql);
        $st->execute($params);
        $up = $db->prepare('UPDATE transaksi SET kategori_id = ?, cabang_id = ? WHERE id = ?');
        $n = 0;
        $db->beginTransaction();
        foreach ($st->fetchAll() as $t) {
            $kat = $t['kategori_manual'] ? ($t['kategori_id'] !== null ? (int)$t['kategori_id'] : null) : $c->kategori($t);
            $cab = $t['cabang_manual'] ? ($t['cabang_id'] !== null ? (int)$t['cabang_id'] : null) : $c->cabang($t);
            if ($kat !== ($t['kategori_id'] !== null ? (int)$t['kategori_id'] : null) || $cab !== ($t['cabang_id'] !== null ? (int)$t['cabang_id'] : null)) {
                $up->execute([$kat, $cab, $t['id']]);
                $n++;
            }
        }
        $db->commit();
        return $n;
    }
}
