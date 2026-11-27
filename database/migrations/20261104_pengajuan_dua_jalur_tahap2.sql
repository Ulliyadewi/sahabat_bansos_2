-- Tahap 2: registrasi warga/kepala desa, verifikasi kepala desa,
-- dua jalur pengajuan, pemisahan pengaju-pemohon, dan kode pengajuan.
-- WAJIB backup database. Jalankan SATU KALI setelah migration Tahap 1.
USE db_sahabat_bansos;

ALTER TABLE users
  ADD COLUMN IF NOT EXISTS nik CHAR(16) DEFAULT NULL AFTER nama,
  ADD COLUMN IF NOT EXISTS jenis_akun ENUM('warga','kepala_desa') NOT NULL DEFAULT 'warga' AFTER role,
  ADD COLUMN IF NOT EXISTS status_verifikasi ENUM('menunggu','terverifikasi','ditolak') NOT NULL DEFAULT 'terverifikasi' AFTER jenis_akun,
  ADD COLUMN IF NOT EXISTS nama_desa VARCHAR(100) DEFAULT NULL AFTER status_verifikasi,
  ADD COLUMN IF NOT EXISTS kecamatan_desa VARCHAR(100) DEFAULT NULL AFTER nama_desa,
  ADD COLUMN IF NOT EXISTS kabupaten_desa VARCHAR(100) DEFAULT NULL AFTER kecamatan_desa,
  ADD COLUMN IF NOT EXISTS provinsi_desa VARCHAR(100) DEFAULT NULL AFTER kabupaten_desa,
  ADD COLUMN IF NOT EXISTS nomor_identitas_desa VARCHAR(100) DEFAULT NULL AFTER provinsi_desa,
  ADD COLUMN IF NOT EXISTS catatan_verifikasi TEXT DEFAULT NULL AFTER nomor_identitas_desa;

ALTER TABLE users
  ADD UNIQUE KEY IF NOT EXISTS uq_users_nik (nik);

ALTER TABLE permohonan
  ADD COLUMN IF NOT EXISTS nama_pemohon VARCHAR(100) DEFAULT NULL AFTER id_petugas,
  ADD COLUMN IF NOT EXISTS alamat_jalan VARCHAR(200) DEFAULT NULL AFTER nama_pemohon,
  ADD COLUMN IF NOT EXISTS rt VARCHAR(5) DEFAULT NULL AFTER alamat_jalan,
  ADD COLUMN IF NOT EXISTS rw VARCHAR(5) DEFAULT NULL AFTER rt,
  ADD COLUMN IF NOT EXISTS desa VARCHAR(100) DEFAULT NULL AFTER rw,
  ADD COLUMN IF NOT EXISTS kecamatan VARCHAR(100) DEFAULT NULL AFTER desa,
  ADD COLUMN IF NOT EXISTS kabupaten_kota VARCHAR(100) DEFAULT NULL AFTER kecamatan,
  ADD COLUMN IF NOT EXISTS provinsi VARCHAR(100) DEFAULT NULL AFTER kabupaten_kota,
  ADD COLUMN IF NOT EXISTS kode_pos VARCHAR(10) DEFAULT NULL AFTER provinsi,
  ADD COLUMN IF NOT EXISTS alasan_penolakan TEXT DEFAULT NULL AFTER status,
  ADD COLUMN IF NOT EXISTS kode_pengajuan VARCHAR(30) DEFAULT NULL AFTER id_permohonan,
  ADD COLUMN IF NOT EXISTS id_user_pemohon INT(10) UNSIGNED DEFAULT NULL AFTER id_user,
  ADD COLUMN IF NOT EXISTS metode_pengajuan ENUM('mandiri','melalui_desa') NOT NULL DEFAULT 'mandiri' AFTER id_user_pemohon,
  ADD COLUMN IF NOT EXISTS nama_pengaju VARCHAR(100) DEFAULT NULL AFTER nama_pemohon,
  ADD COLUMN IF NOT EXISTS nik_pemohon CHAR(16) DEFAULT NULL AFTER nama_pemohon,
  ADD UNIQUE KEY IF NOT EXISTS uq_permohonan_kode_pengajuan (kode_pengajuan),
  ADD KEY IF NOT EXISTS idx_permohonan_nik_pemohon (nik_pemohon),
  ADD KEY IF NOT EXISTS idx_permohonan_user_pemohon (id_user_pemohon);

ALTER TABLE permohonan
  ADD CONSTRAINT fk_permohonan_user_pemohon
    FOREIGN KEY (id_user_pemohon) REFERENCES users(id_user)
    ON UPDATE CASCADE ON DELETE SET NULL;

UPDATE users
SET jenis_akun = 'warga', status_verifikasi = 'terverifikasi'
WHERE jenis_akun IS NULL OR status_verifikasi IS NULL;

UPDATE permohonan
SET kode_pengajuan = CONCAT('SB-', DATE_FORMAT(tanggal_pengajuan, '%Y%m%d'), '-', LPAD(id_permohonan, 6, '0'))
WHERE kode_pengajuan IS NULL OR kode_pengajuan = '';

UPDATE permohonan p
JOIN users u ON u.id_user = p.id_user
SET p.nama_pengaju = u.nama
WHERE p.nama_pengaju IS NULL OR p.nama_pengaju = '';

UPDATE permohonan
SET id_user_pemohon = id_user
WHERE id_user_pemohon IS NULL AND metode_pengajuan = 'mandiri';
