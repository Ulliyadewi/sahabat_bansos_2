-- Jalankan satu kali pada database db_sahabat_bansos lama jika kolom belum tersedia.
ALTER TABLE `permohonan`
  ADD COLUMN IF NOT EXISTS `nama_pemohon` varchar(100) DEFAULT NULL AFTER `id_petugas`,
  ADD COLUMN IF NOT EXISTS `alamat_jalan` varchar(200) DEFAULT NULL AFTER `nama_pemohon`,
  ADD COLUMN IF NOT EXISTS `rt` varchar(5) DEFAULT NULL AFTER `alamat_jalan`,
  ADD COLUMN IF NOT EXISTS `rw` varchar(5) DEFAULT NULL AFTER `rt`,
  ADD COLUMN IF NOT EXISTS `desa` varchar(100) DEFAULT NULL AFTER `rw`,
  ADD COLUMN IF NOT EXISTS `kecamatan` varchar(100) DEFAULT NULL AFTER `desa`,
  ADD COLUMN IF NOT EXISTS `kabupaten_kota` varchar(100) DEFAULT NULL AFTER `kecamatan`,
  ADD COLUMN IF NOT EXISTS `provinsi` varchar(100) DEFAULT NULL AFTER `kabupaten_kota`,
  ADD COLUMN IF NOT EXISTS `kode_pos` varchar(10) DEFAULT NULL AFTER `provinsi`,
  ADD COLUMN IF NOT EXISTS `alasan_penolakan` text DEFAULT NULL AFTER `status`;

ALTER TABLE `permohonan`
  MODIFY COLUMN `status` varchar(30) NOT NULL DEFAULT 'menunggu_persetujuan';
