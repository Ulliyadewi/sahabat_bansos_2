-- Basis pengetahuan R001-R023.
-- Jalankan satu kali setelah backup database db_sahabat_bansos.
-- Fakta baru memakai ID 1001+ agar tidak berbenturan dengan basis lama.
USE db_sahabat_bansos;

START TRANSACTION;

ALTER TABLE hasil_analisis
  ADD COLUMN IF NOT EXISTS skor_total DECIMAL(5,2) DEFAULT NULL AFTER kode_prioritas,
  ADD COLUMN IF NOT EXISTS skor_detail TEXT DEFAULT NULL AFTER skor_total;

INSERT IGNORE INTO fakta (id_fakta, kode_fakta, nama_fakta, deskripsi) VALUES
(1001, 'air_minum_tidak_layak', 'Sumber air minum tidak layak', 'Sumber air tidak terlindungi atau sungai/sumber tidak layak.'),
(1002, 'bahan_bakar_tidak_layak', 'Bahan bakar memasak tidak layak', 'Bahan bakar memasak berupa kayu bakar.'),
(1003, 'aset_terbatas', 'Kepemilikan aset terbatas', 'Pilihan aset rumah tangga menunjukkan aset terbatas.'),
(1004, 'daya_listrik_rendah', 'Daya listrik rendah', 'Daya listrik rendah atau tidak memiliki sambungan listrik.'),
(1005, 'anggota_tidak_bekerja', 'Anggota keluarga tidak bekerja', 'Jawaban pekerjaan menunjukkan tidak bekerja.'),
(1006, 'pendapatan_perkapita_rendah', 'Pendapatan per kapita rendah', 'Memerlukan data pendapatan dan jumlah anggota yang terukur; UNKNOWN bila data belum tersedia.'),
(1007, 'beban_kesehatan_tinggi', 'Beban kesehatan tinggi', 'Terdapat kebutuhan kesehatan atau beban perawatan tinggi.'),
(1008, 'ada_disabilitas', 'Ada disabilitas dalam keluarga', 'Terdapat anggota keluarga dengan kebutuhan terkait disabilitas.'),
(1009, 'kebutuhan_bantuan_disabilitas', 'Kebutuhan bantuan disabilitas', 'Memerlukan jawaban kebutuhan bantuan aktivitas sehari-hari.'),
(1010, 'pendidikan_rendah', 'Pendidikan rendah', 'Pendidikan tertinggi SD atau tidak tamat SD.'),
(1011, 'penyakit_kronis', 'Penyakit kronis dalam keluarga', 'Jawaban kesehatan menyatakan sakit kronis atau kebutuhan kesehatan tinggi.'),
(1012, 'kerentanan_kesehatan_ekonomi', 'Kerentanan kesehatan dan ekonomi', NULL),
(1013, 'kerentanan_ekonomi_tinggi', 'Kerentanan ekonomi tinggi', NULL),
(1014, 'keterbatasan_sumber_daya', 'Keterbatasan sumber daya', NULL),
(1015, 'tekanan_ekonomi_rumah_tangga', 'Tekanan ekonomi rumah tangga', NULL),
(1016, 'kerentanan_sosial_ekonomi', 'Kerentanan sosial ekonomi', NULL),
(1017, 'kebutuhan_dukungan_tinggi', 'Kebutuhan dukungan tinggi', NULL),
(1018, 'kerentanan_hunian_ekonomi', 'Kerentanan hunian dan ekonomi', NULL),
(1019, 'kerentanan_kebutuhan_dasar_tinggi', 'Kerentanan kebutuhan dasar tinggi', NULL),
(1020, 'kebutuhan_kesehatan_tinggi', 'Kebutuhan kesehatan tinggi', NULL),
(1021, 'indikasi_kerentanan_pekerjaan', 'Indikasi kerentanan pekerjaan', NULL),
(1022, 'kebutuhan_dukungan_disabilitas', 'Kebutuhan dukungan disabilitas', NULL),
(1023, 'akses_air_bersih_rendah', 'Akses air bersih rendah', NULL);

UPDATE rule SET kode_rule='R001', nama_rule='Kerentanan tempat tinggal', id_fakta_kesimpulan=8, jenis_rule='indikator' WHERE id_rule=1;
UPDATE rule SET kode_rule='R002', nama_rule='Akses air bersih rendah', id_fakta_kesimpulan=1023, jenis_rule='indikator' WHERE id_rule=2;
UPDATE rule SET kode_rule='R003', nama_rule='Indikasi kerentanan pekerjaan', id_fakta_kesimpulan=1021, jenis_rule='indikator' WHERE id_rule=3;

INSERT INTO rule (kode_rule, nama_rule, id_fakta_kesimpulan, jenis_rule, aktif)
SELECT v.kode_rule, v.nama_rule, v.id_fakta_kesimpulan, v.jenis_rule, 1
FROM (
    SELECT 'R004' kode_rule, 'Kebutuhan kesehatan tinggi' nama_rule, 1020 id_fakta_kesimpulan, 'indikator' jenis_rule
    UNION ALL SELECT 'R005', 'Kebutuhan dukungan disabilitas', 1022, 'indikator'
    UNION ALL SELECT 'R006', 'Kerentanan kebutuhan dasar tinggi', 1019, 'indikator'
    UNION ALL SELECT 'R007', 'Bahan bakar memasak tidak layak', 1002, 'indikator'
    UNION ALL SELECT 'R008', 'Aset rumah tangga terbatas', 1003, 'indikator'
    UNION ALL SELECT 'R009', 'Daya listrik rendah', 1004, 'indikator'
    UNION ALL SELECT 'R010', 'Beban tanggungan tinggi', 11, 'indikator'
    UNION ALL SELECT 'R011', 'Pendidikan rendah', 1010, 'indikator'
    UNION ALL SELECT 'R012', 'Anggota keluarga tidak bekerja', 1005, 'indikator'
    UNION ALL SELECT 'R013', 'Pendapatan per kapita rendah', 1006, 'indikator'
    UNION ALL SELECT 'R014', 'Beban kesehatan tinggi', 1007, 'indikator'
    UNION ALL SELECT 'R015', 'Ada disabilitas', 1008, 'indikator'
    UNION ALL SELECT 'R016', 'Kebutuhan bantuan disabilitas', 1009, 'indikator'
    UNION ALL SELECT 'R017', 'Kerentanan kesehatan dan ekonomi', 1012, 'indikator'
    UNION ALL SELECT 'R018', 'Kerentanan ekonomi tinggi', 1013, 'indikator'
    UNION ALL SELECT 'R019', 'Keterbatasan sumber daya', 1014, 'indikator'
    UNION ALL SELECT 'R020', 'Tekanan ekonomi rumah tangga', 1015, 'indikator'
    UNION ALL SELECT 'R021', 'Kerentanan sosial ekonomi', 1016, 'indikator'
    UNION ALL SELECT 'R022', 'Kebutuhan dukungan tinggi', 1017, 'indikator'
    UNION ALL SELECT 'R023', 'Kerentanan hunian dan ekonomi', 1018, 'indikator'
) v
WHERE NOT EXISTS (SELECT 1 FROM rule r WHERE r.kode_rule=v.kode_rule);

DELETE rk FROM rule_kondisi rk
JOIN rule r ON r.id_rule=rk.id_rule
WHERE r.kode_rule IN ('R001','R002','R003','R004','R005','R006','R007','R008','R009','R010','R011','R012','R013','R014','R015','R016','R017','R018','R019','R020','R021','R022','R023');

INSERT INTO rule_kondisi (id_rule, urutan, id_fakta, operator, nilai_kondisi, operator_logika)
SELECT r.id_rule, 1, 1, 'EQUAL', 'true', NULL FROM rule r WHERE r.kode_rule='R001';
INSERT INTO rule_kondisi SELECT NULL, r.id_rule, 1, 1001, 'EQUAL', 'true', NULL FROM rule r WHERE r.kode_rule='R002';
INSERT INTO rule_kondisi SELECT NULL, r.id_rule, 1, 1005, 'EQUAL', 'true', NULL FROM rule r WHERE r.kode_rule='R003';
INSERT INTO rule_kondisi SELECT NULL, r.id_rule, 1, 1011, 'EQUAL', 'true', NULL FROM rule r WHERE r.kode_rule='R004';
INSERT INTO rule_kondisi SELECT NULL, r.id_rule, 1, 1008, 'EQUAL', 'true', NULL FROM rule r WHERE r.kode_rule='R005';
INSERT INTO rule_kondisi SELECT NULL, r.id_rule, 1, 1, 'EQUAL', 'true', 'AND' FROM rule r WHERE r.kode_rule='R006';
INSERT INTO rule_kondisi SELECT NULL, r.id_rule, 2, 1001, 'EQUAL', 'true', NULL FROM rule r WHERE r.kode_rule='R006';
INSERT INTO rule_kondisi SELECT NULL, r.id_rule, 1, 1002, 'EQUAL', 'true', NULL FROM rule r WHERE r.kode_rule='R007';
INSERT INTO rule_kondisi SELECT NULL, r.id_rule, 1, 1003, 'EQUAL', 'true', NULL FROM rule r WHERE r.kode_rule='R008';
INSERT INTO rule_kondisi SELECT NULL, r.id_rule, 1, 1004, 'EQUAL', 'true', NULL FROM rule r WHERE r.kode_rule='R009';
INSERT INTO rule_kondisi SELECT NULL, r.id_rule, 1, 11, 'EQUAL', 'true', NULL FROM rule r WHERE r.kode_rule='R010';
INSERT INTO rule_kondisi SELECT NULL, r.id_rule, 1, 1010, 'EQUAL', 'true', NULL FROM rule r WHERE r.kode_rule='R011';
INSERT INTO rule_kondisi SELECT NULL, r.id_rule, 1, 1005, 'EQUAL', 'true', NULL FROM rule r WHERE r.kode_rule='R012';
INSERT INTO rule_kondisi SELECT NULL, r.id_rule, 1, 1006, 'EQUAL', 'true', NULL FROM rule r WHERE r.kode_rule='R013';
INSERT INTO rule_kondisi SELECT NULL, r.id_rule, 1, 1007, 'EQUAL', 'true', NULL FROM rule r WHERE r.kode_rule='R014';
INSERT INTO rule_kondisi SELECT NULL, r.id_rule, 1, 1008, 'EQUAL', 'true', NULL FROM rule r WHERE r.kode_rule='R015';
INSERT INTO rule_kondisi SELECT NULL, r.id_rule, 1, 1009, 'EQUAL', 'true', NULL FROM rule r WHERE r.kode_rule='R016';

INSERT INTO rule_kondisi SELECT NULL, r.id_rule, 1, 1011, 'EQUAL', 'true', 'AND' FROM rule r WHERE r.kode_rule='R017';
INSERT INTO rule_kondisi SELECT NULL, r.id_rule, 2, 1006, 'EQUAL', 'true', NULL FROM rule r WHERE r.kode_rule='R017';
INSERT INTO rule_kondisi SELECT NULL, r.id_rule, 1, 1005, 'EQUAL', 'true', 'AND' FROM rule r WHERE r.kode_rule='R018';
INSERT INTO rule_kondisi SELECT NULL, r.id_rule, 2, 1006, 'EQUAL', 'true', NULL FROM rule r WHERE r.kode_rule='R018';
INSERT INTO rule_kondisi SELECT NULL, r.id_rule, 1, 1003, 'EQUAL', 'true', 'AND' FROM rule r WHERE r.kode_rule='R019';
INSERT INTO rule_kondisi SELECT NULL, r.id_rule, 2, 1004, 'EQUAL', 'true', NULL FROM rule r WHERE r.kode_rule='R019';
INSERT INTO rule_kondisi SELECT NULL, r.id_rule, 1, 11, 'EQUAL', 'true', 'AND' FROM rule r WHERE r.kode_rule='R020';
INSERT INTO rule_kondisi SELECT NULL, r.id_rule, 2, 1006, 'EQUAL', 'true', NULL FROM rule r WHERE r.kode_rule='R020';
INSERT INTO rule_kondisi SELECT NULL, r.id_rule, 1, 1010, 'EQUAL', 'true', 'AND' FROM rule r WHERE r.kode_rule='R021';
INSERT INTO rule_kondisi SELECT NULL, r.id_rule, 2, 1005, 'EQUAL', 'true', NULL FROM rule r WHERE r.kode_rule='R021';
INSERT INTO rule_kondisi SELECT NULL, r.id_rule, 1, 1008, 'EQUAL', 'true', 'AND' FROM rule r WHERE r.kode_rule='R022';
INSERT INTO rule_kondisi SELECT NULL, r.id_rule, 2, 11, 'EQUAL', 'true', NULL FROM rule r WHERE r.kode_rule='R022';
INSERT INTO rule_kondisi SELECT NULL, r.id_rule, 1, 1, 'EQUAL', 'true', 'AND' FROM rule r WHERE r.kode_rule='R023';
INSERT INTO rule_kondisi SELECT NULL, r.id_rule, 2, 1006, 'EQUAL', 'true', NULL FROM rule r WHERE r.kode_rule='R023';

INSERT INTO rule (kode_rule, nama_rule, id_fakta_kesimpulan, jenis_rule, aktif)
SELECT 'RP01', 'Prioritas tertinggi kompatibilitas', 12, 'prioritas', 1
WHERE NOT EXISTS (SELECT 1 FROM rule WHERE kode_rule='RP01');
INSERT INTO rule (kode_rule, nama_rule, id_fakta_kesimpulan, jenis_rule, aktif)
SELECT 'RP03', 'Prioritas rendah kompatibilitas', 14, 'prioritas', 1
WHERE NOT EXISTS (SELECT 1 FROM rule WHERE kode_rule='RP03');

DELETE rk FROM rule_kondisi rk
JOIN rule r ON r.id_rule=rk.id_rule
WHERE r.kode_rule IN ('RP01','RP03');
INSERT INTO rule_kondisi SELECT NULL, r.id_rule, 1, 1, 'EQUAL', 'true', 'AND' FROM rule r WHERE r.kode_rule='RP01';
INSERT INTO rule_kondisi SELECT NULL, r.id_rule, 2, 1005, 'EQUAL', 'true', 'AND' FROM rule r WHERE r.kode_rule='RP01';
INSERT INTO rule_kondisi SELECT NULL, r.id_rule, 3, 11, 'EQUAL', 'true', NULL FROM rule r WHERE r.kode_rule='RP01';
INSERT INTO rule_kondisi SELECT NULL, r.id_rule, 1, 1, 'EQUAL', 'false', 'AND' FROM rule r WHERE r.kode_rule='RP03';
INSERT INTO rule_kondisi SELECT NULL, r.id_rule, 2, 1005, 'EQUAL', 'false', NULL FROM rule r WHERE r.kode_rule='RP03';

COMMIT;
