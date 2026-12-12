
<?php
/**
 * constants.php
 * Konfigurasi pilihan jawaban dan nama peran aplikasi.
 */

$roleNames = [
    'masyarakat'  => 'Masyarakat',
    'petugas'     => 'Petugas Survei',
    'admin_pakar' => 'Admin / Pakar',
];

/**
 * Pilihan jawaban survei.
 *
 * PAR08 dan PAR09 dipisahkan agar satu jawaban tidak
 * memiliki dua makna yang berbeda.
 */
$demoOptions = [

    // PAR01: Kondisi tempat tinggal.
    'PAR01' => [
        'Milik Sendiri (Layak)',
        'Milik Sendiri (Tidak Layak)',
        'Milik Sendiri (Rusak Berat)',
        'Numpang/Tidak Layak',
        'Kontrak/Sewa',
    ],

    // PAR02: Sumber air minum.
    'PAR02' => [
        'Air ledeng/PDAM',
        'Sumur terlindungi',
        'Sumur tidak terlindungi',
        'Sungai/sumber tidak layak',
    ],

    // PAR03: Energi memasak.
    'PAR03' => [
        'Listrik/gas',
        'LPG',
        'Minyak tanah',
        'Kayu bakar',
    ],

    // PAR04: Kepemilikan aset.
    'PAR04' => [
        'Memiliki aset produktif',
        'Memiliki aset dasar',
        'Aset terbatas',
        'Tidak memiliki aset penting',
    ],

    // PAR05: Akses listrik.
    'PAR05' => [
        'Daya listrik memadai',
        'Daya listrik rendah',
        'Tidak memiliki sambungan listrik',
    ],

    // PAR06: Jumlah anggota rumah tangga.
    'PAR06' => [
        '1-2 Orang',
        '3-4 Orang',
        '5 Orang atau Lebih',
    ],

    // PAR07: Pendidikan keluarga.
    'PAR07' => [
        'Pendidikan tinggi',
        'SMA/SMK',
        'SMP',
        'SD atau tidak tamat SD',
    ],

    // PAR08: Status pekerjaan.
    'PAR08' => [
        'Pegawai tetap',
        'Wiraswasta Menengah',
        'Buruh/Pekerja Lepas',
        'Pekerjaan tidak tetap',
        'Tidak Bekerja',
    ],

    // PAR09: Kondisi kesehatan.
    'PAR09' => [
        'Tidak ada kebutuhan kesehatan khusus',
        'Ada kebutuhan kesehatan',
        'Sakit kronis',
        'Kebutuhan kesehatan tinggi',
    ],

    // PAR10: Kondisi disabilitas.
    'PAR10' => [
        'Tidak ada',
        'Ya, ada kebutuhan terkait disabilitas',
    ],
];
