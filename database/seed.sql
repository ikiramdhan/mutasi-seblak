-- Data awal: kategori, aturan kata kunci, cabang, alias, PIC. Semua bisa diubah di Pengaturan.
SET NAMES utf8mb4;

INSERT IGNORE INTO kategori (kode, nama, urutan) VALUES
('omset','Omset harian',1),
('qris','Setoran QRIS',2),
('ck','Bayar CK',3),
('kasbon','Kasbon',4),
('utilitas','Utilitas',5),
('sewa','Sewa',6),
('bonus','Bonus',7),
('refund','Refund & biaya admin',8),
('kurang','Kekurangan setoran',9),
('pelunasan','Pindah dana / pelunasan',10),
('visionet','Visionet',11),
('lain','Lain-lain',99);

-- prioritas kecil dicek lebih dulu
INSERT INTO aturan (kategori_id, kolom, kata_kunci, arah, prioritas) VALUES
((SELECT id FROM kategori WHERE kode='refund'),   'berita','refund','ANY',10),
((SELECT id FROM kategori WHERE kode='kasbon'),   'berita','kasbon','ANY',20),
((SELECT id FROM kategori WHERE kode='sewa'),     'berita','sewa','ANY',30),
((SELECT id FROM kategori WHERE kode='bonus'),    'berita','bonus','ANY',31),
((SELECT id FROM kategori WHERE kode='pelunasan'),'berita','pelunasan','ANY',32),
((SELECT id FROM kategori WHERE kode='kurang'),   'berita','kekurangan','CR',40),
((SELECT id FROM kategori WHERE kode='kurang'),   'berita','kurang','CR',41),
((SELECT id FROM kategori WHERE kode='qris'),     'berita','qris','CR',50),
((SELECT id FROM kategori WHERE kode='omset'),    'berita','omset','CR',60),
((SELECT id FROM kategori WHERE kode='omset'),    'berita','stor','CR',61),
((SELECT id FROM kategori WHERE kode='ck'),       'berita','ck','DB',70),
((SELECT id FROM kategori WHERE kode='ck'),       'pihak','RIZKI RAMADANI','DB',75),
((SELECT id FROM kategori WHERE kode='visionet'), 'pihak','VISIONET','CR',80),
((SELECT id FROM kategori WHERE kode='utilitas'), 'jenis','Bayar tagihan','DB',90),
((SELECT id FROM kategori WHERE kode='utilitas'), 'pihak','Telkom','DB',91),
((SELECT id FROM kategori WHERE kode='utilitas'), 'pihak','Aetra','DB',92),
((SELECT id FROM kategori WHERE kode='refund'),   'jenis','Biaya admin','DB',93),
((SELECT id FROM kategori WHERE kode='refund'),   'berita','adm','DB',94);

INSERT IGNORE INTO cabang (nama, nama_lengkap, urutan) VALUES
('Bandara','',1),('Citra Raya','',2),('Gerendeng','',3),('Kutabumi','',4),
('Pasar Kemis','',5),('Pasar Lama','',6),('SRWB','Sambal Rampai Bu Wanti',7);

INSERT IGNORE INTO cabang_alias (cabang_id, alias) VALUES
((SELECT id FROM cabang WHERE nama='Bandara'),'bandara'),
((SELECT id FROM cabang WHERE nama='Bandara'),'bandar'),
((SELECT id FROM cabang WHERE nama='Citra Raya'),'citra raya'),
((SELECT id FROM cabang WHERE nama='Citra Raya'),'citra'),
((SELECT id FROM cabang WHERE nama='Gerendeng'),'gerendeng'),
((SELECT id FROM cabang WHERE nama='Kutabumi'),'kutabumi'),
((SELECT id FROM cabang WHERE nama='Kutabumi'),'kuta bumi'),
((SELECT id FROM cabang WHERE nama='Pasar Kemis'),'pasar kemis'),
((SELECT id FROM cabang WHERE nama='Pasar Kemis'),'paskem'),
((SELECT id FROM cabang WHERE nama='Pasar Kemis'),'pakem'),
((SELECT id FROM cabang WHERE nama='Pasar Lama'),'pasar lama'),
((SELECT id FROM cabang WHERE nama='Pasar Lama'),'paslam'),
((SELECT id FROM cabang WHERE nama='Pasar Lama'),'pslam'),
((SELECT id FROM cabang WHERE nama='Pasar Lama'),'pslm'),
((SELECT id FROM cabang WHERE nama='SRWB'),'srwb'),
((SELECT id FROM cabang WHERE nama='SRWB'),'srbw');

INSERT IGNORE INTO pic (nama_bank, cabang_id) VALUES
('TRI SUHARNI',(SELECT id FROM cabang WHERE nama='Citra Raya')),
('PUTRI SALAMAH',(SELECT id FROM cabang WHERE nama='Kutabumi')),
('FAQIH MAULANA YUSU',(SELECT id FROM cabang WHERE nama='Kutabumi')),
('RANI MULYATI',(SELECT id FROM cabang WHERE nama='Pasar Lama')),
('KHAYLA VERNISSA WA',(SELECT id FROM cabang WHERE nama='Pasar Kemis')),
('ANUN',(SELECT id FROM cabang WHERE nama='SRWB'));
