<?php
/**
 * constants.php — data konfigurasi tampilan yang tidak berasal dari database.
 */

// Nama peran untuk ditampilkan.
$roleNames = [
    'masyarakat'  => 'Masyarakat',
    'petugas'     => 'Petugas Survei',
    'admin_pakar' => 'Admin / Pakar',
];

// Pilihan jawaban survei (sementara untuk demo, karena SQL tidak punya tabel pilihan).
// Sesuaikan dengan pedoman survei yang benar.
$demoOptions = [
    'PAR01' => ['Milik Sendiri (Layak)','Milik Sendiri (Tidak Layak)','Milik Sendiri (Rusak Berat)','Numpang/Tidak Layak','Kontrak/Sewa'],
    'PAR02' => ['Air ledeng/PDAM', 'Sumur terlindungi', 'Sumur tidak terlindungi', 'Sungai/sumber tidak layak'],
    'PAR03' => ['Listrik/gas', 'LPG', 'Minyak tanah', 'Kayu bakar'],
    'PAR04' => ['Memiliki aset produktif', 'Memiliki aset dasar', 'Aset terbatas', 'Tidak memiliki aset penting'],
    'PAR05' => ['Daya listrik memadai', 'Daya listrik rendah', 'Tidak memiliki sambungan listrik'],
    'PAR06' => ['1-2 Orang', '3-4 Orang', '5 Orang atau Lebih'],
    'PAR07' => ['Pendidikan tinggi', 'SMA/SMK', 'SMP', 'SD atau tidak tamat SD'],
    'PAR08' => ['Pegawai tetap', 'Wiraswasta Menengah', 'Buruh/Pekerja Lepas/Tidak Bekerja', 'Pekerjaan tidak tetap'],
    'PAR09' => ['Tidak ada kebutuhan kesehatan khusus', 'Ada kebutuhan kesehatan', 'Sakit kronis/kebutuhan kesehatan tinggi'],
    'PAR10' => ['Tidak ada', 'Ya, ada kebutuhan terkait disabilitas'],
];
