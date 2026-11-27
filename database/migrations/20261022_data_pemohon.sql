-- Jalankan satu kali pada database db_sahabat_bansos lama melalui phpMyAdmin.
-- Menambahkan identitas warga dan alamat terstruktur tanpa mengubah users.nama,
-- yang tetap dipakai sebagai nama akun kepala desa/petugas/admin.
ALTER TABLE `permohonan`
  ADD COLUMN `nama_pemohon` varchar(100) DEFAULT NULL AFTER `id_petugas`,
  ADD COLUMN `alamat_jalan` varchar(200) DEFAULT NULL AFTER `nama_pemohon`,
  ADD COLUMN `rt` varchar(5) DEFAULT NULL AFTER `alamat_jalan`,
  ADD COLUMN `rw` varchar(5) DEFAULT NULL AFTER `rt`,
  ADD COLUMN `desa` varchar(100) DEFAULT NULL AFTER `rw`,
  ADD COLUMN `kecamatan` varchar(100) DEFAULT NULL AFTER `desa`,
  ADD COLUMN `kabupaten_kota` varchar(100) DEFAULT NULL AFTER `kecamatan`,
  ADD COLUMN `provinsi` varchar(100) DEFAULT NULL AFTER `kabupaten_kota`,
  ADD COLUMN `kode_pos` varchar(10) DEFAULT NULL AFTER `provinsi`;

-- Pindahkan nama dari format penyimpanan sementara versi sebelumnya ke kolom baru.
UPDATE `permohonan`
SET `nama_pemohon` = CONVERT(FROM_BASE64(SUBSTRING_INDEX(SUBSTRING_INDEX(`alamat`, ']]', 1), '[[PEMOHON:', -1)) USING utf8mb4),
    `alamat` = SUBSTRING(`alamat`, LOCATE(CHAR(10), `alamat`) + 1)
WHERE `alamat` LIKE '[[PEMOHON:%]]%';
