-- Jalankan satu kali pada database db_sahabat_bansos lama jika kolom belum dibuat otomatis aplikasi.
ALTER TABLE `permohonan`
  ADD COLUMN IF NOT EXISTS `alasan_penolakan` text DEFAULT NULL AFTER `status`;
