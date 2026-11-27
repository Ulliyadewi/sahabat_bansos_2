-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Oct 22, 2026 at 05:23 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.1.25

-- ------------------------------------------------------------
-- Versi lengkap hasil perbaikan:
--  A. rule.kode_kesimpulan diganti rule.id_fakta_kesimpulan (FK ke fakta)
--  B. rule_kondisi ditambah kolom urutan (unik per aturan)
--  C. fakta_pemohon: satu fakta hanya sekali per permohonan
--  D. Semua relasi didefinisikan sebagai FOREIGN KEY, semua tabel InnoDB
-- Konvensi operator_logika: penghubung kondisi ini ke kondisi BERIKUTNYA
-- (urutan lebih besar); kondisi terakhir diisi NULL.
-- Fakta yang tidak ada di fakta_pemohon dianggap false.
-- Impor ke server yang BELUM memiliki database db_sahabat_bansos.
-- ------------------------------------------------------------
CREATE DATABASE db_sahabat_bansos
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE db_sahabat_bansos;

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_sahabat_bansos`
--

-- --------------------------------------------------------

--
-- Table structure for table `fakta`
--

CREATE TABLE `fakta` (
  `id_fakta` int(10) UNSIGNED NOT NULL,
  `kode_fakta` varchar(50) NOT NULL,
  `nama_fakta` varchar(150) NOT NULL,
  `deskripsi` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `fakta`
--

INSERT INTO `fakta` (`id_fakta`, `kode_fakta`, `nama_fakta`, `deskripsi`) VALUES
(1, 'rumah_tidak_layak', 'Rumah tidak layak huni', NULL),
(2, 'bangunan_rusak', 'Bangunan rusak', NULL),
(3, 'sanitasi_buruk', 'Sanitasi buruk', NULL),
(4, 'pekerjaan_tidak_stabil', 'Pekerjaan tidak stabil', NULL),
(5, 'pendapatan_terbatas', 'Pendapatan terbatas', NULL),
(6, 'kebutuhan_kesehatan', 'Ada kebutuhan kesehatan', NULL),
(7, 'kebutuhan_disabilitas', 'Ada kebutuhan terkait disabilitas', NULL),
(8, 'kerentanan_rumah_tinggi', 'Kerentanan rumah tinggi', NULL),
(9, 'kerentanan_sanitasi_tinggi', 'Kerentanan sanitasi tinggi', NULL),
(10, 'tekanan_ekonomi_tinggi', 'Tekanan ekonomi tinggi', NULL),
(11, 'beban_tanggungan_tinggi', 'Beban tanggungan keluarga tinggi', 'Diturunkan dari jawaban PAR06 (komposisi keluarga) bernilai 3-4 orang atau lebih.'),
(12, 'PRI01', 'Prioritas PRI01', 'Kesimpulan klasifikasi prioritas PRI01.'),
(13, 'PRI02', 'Prioritas PRI02', 'Kesimpulan klasifikasi prioritas PRI02.'),
(14, 'PRI03', 'Prioritas PRI03', 'Kesimpulan klasifikasi prioritas PRI03.'),
(15, 'PRI04', 'Prioritas PRI04', 'Kesimpulan klasifikasi prioritas PRI04.'),
(16, 'PRI05', 'Prioritas PRI05', 'Kesimpulan klasifikasi prioritas PRI05.'),
(17, 'PRI06', 'Prioritas PRI06', 'Kesimpulan klasifikasi prioritas PRI06.'),
(18, 'PRI07', 'Prioritas PRI07', 'Kesimpulan klasifikasi prioritas PRI07.'),
(19, 'PRI08', 'Prioritas PRI08', 'Kesimpulan klasifikasi prioritas PRI08.'),
(20, 'PRI09', 'Prioritas PRI09', 'Kesimpulan klasifikasi prioritas PRI09.'),
(21, 'PRI10', 'Prioritas PRI10', 'Kesimpulan klasifikasi prioritas PRI10.');

-- --------------------------------------------------------

--
-- Table structure for table `fakta_pemohon`
--

CREATE TABLE `fakta_pemohon` (
  `id_fakta_pemohon` int(10) UNSIGNED NOT NULL,
  `id_permohonan` int(10) UNSIGNED NOT NULL,
  `id_fakta` int(10) UNSIGNED NOT NULL,
  `id_jawaban` int(10) UNSIGNED DEFAULT NULL,
  `id_rule` int(10) UNSIGNED DEFAULT NULL,
  `nilai` varchar(100) NOT NULL DEFAULT 'true',
  `sumber` enum('input','inferensi') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `hasil_analisis`
--

CREATE TABLE `hasil_analisis` (
  `id_hasil` int(10) UNSIGNED NOT NULL,
  `id_permohonan` int(10) UNSIGNED NOT NULL,
  `id_pakar` int(10) UNSIGNED DEFAULT NULL,
  `kode_prioritas` varchar(10) DEFAULT NULL,
  `status_analisis` varchar(30) NOT NULL DEFAULT 'menunggu_analisis',
  `alasan_hasil` text DEFAULT NULL,
  `tanggal_analisis` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `hasil_analisis`
--

INSERT INTO `hasil_analisis` (`id_hasil`, `id_permohonan`, `id_pakar`, `kode_prioritas`, `status_analisis`, `alasan_hasil`, `tanggal_analisis`) VALUES
(1, 2, 2, 'PRI01', 'terverifikasi', 'Memenuhi Rule 1: Kondisi tempat tinggal tidak layak, pekerjaan tidak stabil, dan beban tanggungan keluarga tinggi. Layak mendapatkan prioritas utama. | Catatan Petugas: lolos', '2026-10-15 16:34:40'),
(2, 3, NULL, 'PRI03', 'perlu_verifikasi', 'Kondisi ekonomi stabil, tidak masuk dalam prioritas utama penerima bansos.', '2026-10-15 17:05:07'),
(3, 4, 2, 'PRI03', 'terverifikasi', 'Kondisi ekonomi stabil, tidak masuk dalam prioritas utama penerima bansos. | Catatan Petugas: ppp', '2026-10-15 17:12:35'),
(4, 5, 2, 'PRI03', 'terverifikasi', 'Kondisi ekonomi stabil, tidak masuk dalam prioritas utama penerima bansos. | Catatan Petugas: 1', '2026-10-22 05:13:04');

-- --------------------------------------------------------

--
-- Table structure for table `jawaban`
--

CREATE TABLE `jawaban` (
  `id_jawaban` int(10) UNSIGNED NOT NULL,
  `id_permohonan` int(10) UNSIGNED NOT NULL,
  `id_parameter` int(10) UNSIGNED NOT NULL,
  `nilai_jawaban` text NOT NULL,
  `catatan` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `jawaban`
--

INSERT INTO `jawaban` (`id_jawaban`, `id_permohonan`, `id_parameter`, `nilai_jawaban`, `catatan`) VALUES
(1, 1, 1, 'Milik Sendiri (Layak)', NULL),
(2, 1, 8, 'Wiraswasta Menengah', NULL),
(3, 1, 6, '1-2 Orang', NULL),
(4, 2, 1, 'Numpang/Tidak Layak', NULL),
(5, 2, 8, 'Buruh/Pekerja Lepas/Tidak Bekerja', NULL),
(6, 2, 6, '3-4 Orang', NULL),
(7, 3, 1, 'Milik Sendiri (Layak)', NULL),
(8, 3, 8, 'Wiraswasta Menengah', NULL),
(9, 3, 6, '1-2 Orang', NULL),
(10, 4, 1, 'Milik Sendiri (Layak)', NULL),
(11, 4, 8, 'Wiraswasta Menengah', NULL),
(12, 4, 6, '3-4 Orang', NULL),
(13, 5, 1, 'Milik Sendiri (Layak)', NULL),
(14, 5, 8, 'Wiraswasta Menengah', NULL),
(15, 5, 6, '3-4 Orang', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `parameter`
--

CREATE TABLE `parameter` (
  `id_parameter` int(10) UNSIGNED NOT NULL,
  `kode_parameter` varchar(30) NOT NULL,
  `nama_parameter` varchar(100) NOT NULL,
  `deskripsi` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `parameter`
--

INSERT INTO `parameter` (`id_parameter`, `kode_parameter`, `nama_parameter`, `deskripsi`) VALUES
(1, 'PAR01', 'Kondisi dan kualitas tempat tinggal', NULL),
(2, 'PAR02', 'Sumber air minum', NULL),
(3, 'PAR03', 'Bahan bakar dan energi untuk memasak', NULL),
(4, 'PAR04', 'Kepemilikan aset', NULL),
(5, 'PAR05', 'Daya terpasang dan konsumsi listrik', NULL),
(6, 'PAR06', 'Komposisi keluarga', NULL),
(7, 'PAR07', 'Pendidikan anggota keluarga', NULL),
(8, 'PAR08', 'Pekerjaan/status pekerjaan', NULL),
(9, 'PAR09', 'Kondisi kesehatan', NULL),
(10, 'PAR10', 'Disabilitas', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `permohonan`
--

CREATE TABLE `permohonan` (
  `id_permohonan` int(10) UNSIGNED NOT NULL,
  `kode_pengajuan` varchar(30) DEFAULT NULL,
  `id_user` int(10) UNSIGNED NOT NULL,
  `id_user_pemohon` int(10) UNSIGNED DEFAULT NULL,
  `metode_pengajuan` enum('mandiri','melalui_desa') NOT NULL DEFAULT 'mandiri',
  `id_petugas` int(10) UNSIGNED DEFAULT NULL,
  `nama_pemohon` varchar(100) DEFAULT NULL,
  `nik_pemohon` char(16) DEFAULT NULL,
  `nama_pengaju` varchar(100) DEFAULT NULL,
  `alamat_jalan` varchar(200) DEFAULT NULL,
  `rt` varchar(5) DEFAULT NULL,
  `rw` varchar(5) DEFAULT NULL,
  `desa` varchar(100) DEFAULT NULL,
  `kecamatan` varchar(100) DEFAULT NULL,
  `kabupaten_kota` varchar(100) DEFAULT NULL,
  `provinsi` varchar(100) DEFAULT NULL,
  `kode_pos` varchar(10) DEFAULT NULL,
  `alamat` text NOT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'menunggu_persetujuan',
  `alasan_penolakan` text DEFAULT NULL,
  `tanggal_pengajuan` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `permohonan`
--

INSERT INTO `permohonan` (`id_permohonan`, `kode_pengajuan`, `id_user`, `id_user_pemohon`, `metode_pengajuan`, `nama_pengaju`, `id_petugas`, `alamat`, `status`, `tanggal_pengajuan`) VALUES
(1, 'SB-20261015-000001', 1, 1, 'mandiri', 'Ahmad Pemohon', NULL, 'ngaliyan', 'menunggu_analisis', '2026-10-15 21:25:28'),
(2, 'SB-20261015-000002', 1, 1, 'mandiri', 'Ahmad Pemohon', 2, 'demak', 'hasil_tersedia', '2026-10-15 21:34:40'),
(3, 'SB-20261015-000003', 1, 1, 'mandiri', 'Ahmad Pemohon', NULL, 'tegal', 'menunggu_petugas', '2026-10-15 22:05:07'),
(4, 'SB-20261015-000004', 1, 1, 'mandiri', 'Ahmad Pemohon', 2, 'desa kabunan rt03/03 no.5', 'hasil_tersedia', '2026-10-15 22:12:35'),
(5, 'SB-20261022-000005', 1, 1, 'mandiri', 'Ahmad Pemohon', 2, 'rt 03 rw 11', 'hasil_tersedia', '2026-10-22 10:13:04');

-- --------------------------------------------------------

--
-- Table structure for table `rekomendasi`
--

CREATE TABLE `rekomendasi` (
  `id_rekomendasi` int(10) UNSIGNED NOT NULL,
  `kode_rekomendasi` varchar(20) NOT NULL,
  `nama_rekomendasi` varchar(100) NOT NULL,
  `deskripsi` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `rekomendasi`
--

INSERT INTO `rekomendasi` (`id_rekomendasi`, `kode_rekomendasi`, `nama_rekomendasi`, `deskripsi`) VALUES
(1, 'RE01', 'Dukungan pendidikan', 'Peninjauan kebutuhan pendidikan anggota keluarga dan informasi program yang relevan.'),
(2, 'RE02', 'Dukungan kesehatan', 'Peninjauan kebutuhan layanan atau pengobatan kesehatan.'),
(3, 'RE03', 'Perbaikan kebutuhan dasar', 'Peninjauan kondisi tempat tinggal, sanitasi, sumber air, atau akses listrik.'),
(4, 'RE04', 'Pemberdayaan ekonomi', 'Peninjauan kebutuhan pelatihan kerja, pendampingan usaha, atau program pemberdayaan.'),
(5, 'RE05', 'Verifikasi lapangan', 'Pemeriksaan lebih lanjut terhadap data atau kondisi yang perlu dikonfirmasi.');

-- --------------------------------------------------------

--
-- Table structure for table `rekomendasi_hasil`
--

CREATE TABLE `rekomendasi_hasil` (
  `id` int(10) UNSIGNED NOT NULL,
  `id_hasil` int(10) UNSIGNED NOT NULL,
  `id_rekomendasi` int(10) UNSIGNED NOT NULL,
  `alasan` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `rekomendasi_hasil`
--

INSERT INTO `rekomendasi_hasil` (`id`, `id_hasil`, `id_rekomendasi`, `alasan`) VALUES
(1, 1, 1, 'Memenuhi Rule 1: Kondisi tempat tinggal tidak layak, pekerjaan tidak stabil, dan beban tanggungan keluarga tinggi. Layak mendapatkan prioritas utama.'),
(2, 2, 3, 'Kondisi ekonomi stabil, tidak masuk dalam prioritas utama penerima bansos.'),
(3, 3, 3, 'Kondisi ekonomi stabil, tidak masuk dalam prioritas utama penerima bansos.'),
(4, 4, 3, 'Kondisi ekonomi stabil, tidak masuk dalam prioritas utama penerima bansos.');

-- --------------------------------------------------------

--
-- Table structure for table `rule`
--

CREATE TABLE `rule` (
  `id_rule` int(10) UNSIGNED NOT NULL,
  `kode_rule` varchar(20) NOT NULL,
  `nama_rule` varchar(100) NOT NULL,
  `id_fakta_kesimpulan` int(10) UNSIGNED NOT NULL,
  `jenis_rule` varchar(30) NOT NULL,
  `aktif` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `rule`
--

INSERT INTO `rule` (`id_rule`, `kode_rule`, `nama_rule`, `id_fakta_kesimpulan`, `jenis_rule`, `aktif`) VALUES
(1, 'RL01', 'Prioritas utama: rumah tidak layak, kerja tidak stabil, tanggungan tinggi', 12, 'prioritas', 1),
(2, 'RL02', 'Kondisi ekonomi stabil', 14, 'prioritas', 1),
(3, 'RL03', 'Kerentanan rumah', 8, 'indikator', 1);

-- --------------------------------------------------------

--
-- Table structure for table `rule_kondisi`
--

CREATE TABLE `rule_kondisi` (
  `id_kondisi` int(10) UNSIGNED NOT NULL,
  `id_rule` int(10) UNSIGNED NOT NULL,
  `urutan` int(10) UNSIGNED NOT NULL,
  `id_fakta` int(10) UNSIGNED NOT NULL,
  `operator` varchar(15) NOT NULL DEFAULT 'EQUAL',
  `nilai_kondisi` varchar(100) NOT NULL DEFAULT 'true',
  `operator_logika` varchar(5) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `rule_kondisi`
--

INSERT INTO `rule_kondisi` (`id_kondisi`, `id_rule`, `urutan`, `id_fakta`, `operator`, `nilai_kondisi`, `operator_logika`) VALUES
(1, 1, 1, 1, 'EQUAL', 'true', 'AND'),
(2, 1, 2, 4, 'EQUAL', 'true', 'AND'),
(3, 1, 3, 11, 'EQUAL', 'true', NULL),
(4, 2, 1, 1, 'EQUAL', 'false', 'AND'),
(5, 2, 2, 4, 'EQUAL', 'false', NULL),
(6, 3, 1, 1, 'EQUAL', 'true', 'AND'),
(7, 3, 2, 2, 'EQUAL', 'true', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id_user` int(10) UNSIGNED NOT NULL,
  `nama` varchar(100) NOT NULL,
  `nik` char(16) DEFAULT NULL,
  `username` varchar(50) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('masyarakat','petugas','admin_pakar') NOT NULL,
  `jenis_akun` enum('warga','kepala_desa') NOT NULL DEFAULT 'warga',
  `status_verifikasi` enum('menunggu','terverifikasi','ditolak') NOT NULL DEFAULT 'terverifikasi',
  `nama_desa` varchar(100) DEFAULT NULL,
  `kecamatan_desa` varchar(100) DEFAULT NULL,
  `kabupaten_desa` varchar(100) DEFAULT NULL,
  `provinsi_desa` varchar(100) DEFAULT NULL,
  `nomor_identitas_desa` varchar(100) DEFAULT NULL,
  `catatan_verifikasi` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id_user`, `nama`, `username`, `password_hash`, `role`, `jenis_akun`, `status_verifikasi`) VALUES
(1, 'Ahmad Pemohon', 'ahmad', '12345', 'masyarakat', 'warga', 'terverifikasi'),
(2, 'Siti Petugas', 'siti', '12345', 'petugas', 'warga', 'terverifikasi'),
(3, 'Budi Admin', 'admin', '12345', 'admin_pakar', 'warga', 'terverifikasi');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `fakta`
--
ALTER TABLE `fakta`
  ADD PRIMARY KEY (`id_fakta`),
  ADD UNIQUE KEY `kode_fakta` (`kode_fakta`);

--
-- Indexes for table `fakta_pemohon`
--
ALTER TABLE `fakta_pemohon`
  ADD PRIMARY KEY (`id_fakta_pemohon`),
  ADD UNIQUE KEY `uq_fp_permohonan_fakta` (`id_permohonan`,`id_fakta`),
  ADD KEY `idx_fp_fakta` (`id_fakta`),
  ADD KEY `idx_fp_jawaban` (`id_jawaban`),
  ADD KEY `idx_fp_rule` (`id_rule`);

--
-- Indexes for table `hasil_analisis`
--
ALTER TABLE `hasil_analisis`
  ADD PRIMARY KEY (`id_hasil`),
  ADD KEY `idx_hasil_permohonan` (`id_permohonan`),
  ADD KEY `idx_hasil_pakar` (`id_pakar`);

--
-- Indexes for table `jawaban`
--
ALTER TABLE `jawaban`
  ADD PRIMARY KEY (`id_jawaban`),
  ADD UNIQUE KEY `uq_jawaban_parameter` (`id_permohonan`,`id_parameter`),
  ADD KEY `idx_jawaban_parameter` (`id_parameter`);

--
-- Indexes for table `parameter`
--
ALTER TABLE `parameter`
  ADD PRIMARY KEY (`id_parameter`),
  ADD UNIQUE KEY `kode_parameter` (`kode_parameter`);

--
-- Indexes for table `permohonan`
--
ALTER TABLE `permohonan`
  ADD PRIMARY KEY (`id_permohonan`),
  ADD UNIQUE KEY `uq_permohonan_kode_pengajuan` (`kode_pengajuan`),
  ADD KEY `idx_permohonan_user` (`id_user`),
  ADD KEY `idx_permohonan_user_pemohon` (`id_user_pemohon`),
  ADD KEY `idx_permohonan_nik_pemohon` (`nik_pemohon`),
  ADD KEY `idx_permohonan_petugas` (`id_petugas`),
  ADD KEY `idx_permohonan_status` (`status`);

--
-- Indexes for table `rekomendasi`
--
ALTER TABLE `rekomendasi`
  ADD PRIMARY KEY (`id_rekomendasi`),
  ADD UNIQUE KEY `kode_rekomendasi` (`kode_rekomendasi`);

--
-- Indexes for table `rekomendasi_hasil`
--
ALTER TABLE `rekomendasi_hasil`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_hasil_rekomendasi` (`id_hasil`,`id_rekomendasi`),
  ADD KEY `idx_rh_rekomendasi` (`id_rekomendasi`);

--
-- Indexes for table `rule`
--
ALTER TABLE `rule`
  ADD PRIMARY KEY (`id_rule`),
  ADD UNIQUE KEY `kode_rule` (`kode_rule`),
  ADD KEY `idx_rule_fakta_kesimpulan` (`id_fakta_kesimpulan`);

--
-- Indexes for table `rule_kondisi`
--
ALTER TABLE `rule_kondisi`
  ADD PRIMARY KEY (`id_kondisi`),
  ADD UNIQUE KEY `uq_kondisi_urutan` (`id_rule`,`urutan`),
  ADD KEY `idx_kondisi_fakta` (`id_fakta`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id_user`),
  ADD UNIQUE KEY `uq_users_nik` (`nik`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `fakta`
--
ALTER TABLE `fakta`
  MODIFY `id_fakta` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT for table `fakta_pemohon`
--
ALTER TABLE `fakta_pemohon`
  MODIFY `id_fakta_pemohon` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `hasil_analisis`
--
ALTER TABLE `hasil_analisis`
  MODIFY `id_hasil` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `jawaban`
--
ALTER TABLE `jawaban`
  MODIFY `id_jawaban` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `parameter`
--
ALTER TABLE `parameter`
  MODIFY `id_parameter` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `permohonan`
--
ALTER TABLE `permohonan`
  MODIFY `id_permohonan` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `rekomendasi`
--
ALTER TABLE `rekomendasi`
  MODIFY `id_rekomendasi` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `rekomendasi_hasil`
--
ALTER TABLE `rekomendasi_hasil`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `rule`
--
ALTER TABLE `rule`
  MODIFY `id_rule` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `rule_kondisi`
--
ALTER TABLE `rule_kondisi`
  MODIFY `id_kondisi` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id_user` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `fakta_pemohon`
--
ALTER TABLE `fakta_pemohon`
  ADD CONSTRAINT `fk_fp_fakta` FOREIGN KEY (`id_fakta`) REFERENCES `fakta` (`id_fakta`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_fp_jawaban` FOREIGN KEY (`id_jawaban`) REFERENCES `jawaban` (`id_jawaban`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_fp_permohonan` FOREIGN KEY (`id_permohonan`) REFERENCES `permohonan` (`id_permohonan`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_fp_rule` FOREIGN KEY (`id_rule`) REFERENCES `rule` (`id_rule`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `hasil_analisis`
--
ALTER TABLE `hasil_analisis`
  ADD CONSTRAINT `fk_hasil_pakar` FOREIGN KEY (`id_pakar`) REFERENCES `users` (`id_user`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_hasil_permohonan` FOREIGN KEY (`id_permohonan`) REFERENCES `permohonan` (`id_permohonan`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `jawaban`
--
ALTER TABLE `jawaban`
  ADD CONSTRAINT `fk_jawaban_parameter` FOREIGN KEY (`id_parameter`) REFERENCES `parameter` (`id_parameter`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_jawaban_permohonan` FOREIGN KEY (`id_permohonan`) REFERENCES `permohonan` (`id_permohonan`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `permohonan`
--
ALTER TABLE `permohonan`
  ADD CONSTRAINT `fk_permohonan_pemohon` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_permohonan_user_pemohon` FOREIGN KEY (`id_user_pemohon`) REFERENCES `users` (`id_user`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_permohonan_petugas` FOREIGN KEY (`id_petugas`) REFERENCES `users` (`id_user`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `rekomendasi_hasil`
--
ALTER TABLE `rekomendasi_hasil`
  ADD CONSTRAINT `fk_rh_hasil` FOREIGN KEY (`id_hasil`) REFERENCES `hasil_analisis` (`id_hasil`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_rh_rekomendasi` FOREIGN KEY (`id_rekomendasi`) REFERENCES `rekomendasi` (`id_rekomendasi`) ON UPDATE CASCADE;

--
-- Constraints for table `rule`
--
ALTER TABLE `rule`
  ADD CONSTRAINT `fk_rule_fakta_kesimpulan` FOREIGN KEY (`id_fakta_kesimpulan`) REFERENCES `fakta` (`id_fakta`) ON UPDATE CASCADE;

--
-- Constraints for table `rule_kondisi`
--
ALTER TABLE `rule_kondisi`
  ADD CONSTRAINT `fk_kondisi_fakta` FOREIGN KEY (`id_fakta`) REFERENCES `fakta` (`id_fakta`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_kondisi_rule` FOREIGN KEY (`id_rule`) REFERENCES `rule` (`id_rule`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
