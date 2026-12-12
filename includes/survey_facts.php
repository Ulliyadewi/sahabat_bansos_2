
<?php
/**
 * survey_facts.php
 *
 * Pemetaan jawaban survei PAR01-PAR10 menjadi fakta awal.
 * Perhitungan skor kerentanan K01-K10.
 *
 * Prinsip:
 * 1. Fakta harus sesuai dengan jawaban survei.
 * 2. Fakta yang tidak ditanyakan tidak boleh diasumsikan.
 * 3. ID fakta yang sudah digunakan tetap dipertahankan.
 * 4. Seluruh PAR01-PAR10 dipetakan untuk mendukung enam rule R001-R006.
 *
 * Cakupan rule:
 * R001: PAR01 -> fakta 1 (rumah_tidak_layak)
 * R002: PAR02/PAR03/PAR05 -> fakta 1001/1002/1004
 * R003: PAR04/PAR08 -> fakta 1003/4
 * R004: PAR06/PAR07 -> fakta 11/1010
 * R005: PAR09 -> fakta 6 (kebutuhan_kesehatan)
 * R006: PAR10 -> fakta 1008 (ada_disabilitas)
 */

/**
 * Normalisasi jawaban.
 */
function normalize_survey_answer(?string $value): string
{
    $value = trim((string) $value);

    $value = function_exists('mb_strtolower')
        ? mb_strtolower($value, 'UTF-8')
        : strtolower($value);

    $value = preg_replace('/\s+/u', ' ', $value);

    return $value ?? '';
}

/**
 * Memeriksa kesamaan jawaban dengan daftar pilihan.
 */
function answer_is_one_of(?string $answer, array $options): bool
{
    $normalized = normalize_survey_answer($answer);

    foreach ($options as $option) {
        if ($normalized === normalize_survey_answer($option)) {
            return true;
        }
    }

    return false;
}

/**
 * Membentuk fakta awal berdasarkan jawaban survei.
 *
 * Nilai:
 * true  = fakta teridentifikasi.
 * false = jawaban menunjukkan kondisi tidak terpenuhi.
 *
 * @return array<int,string>
 */
function build_fact_map(array $a): array
{
    $tf = static fn(bool $value): string =>
        $value ? 'true' : 'false';

    /*
     * PAR01: Kondisi tempat tinggal.
     */
    $f1 = answer_is_one_of($a['PAR01'] ?? '', [
        'Milik Sendiri (Tidak Layak)',
        'Milik Sendiri (Rusak Berat)',
        'Numpang/Tidak Layak',
    ]);

    $f2 = answer_is_one_of($a['PAR01'] ?? '', [
        'Milik Sendiri (Rusak Berat)',
    ]);

    /*
     * PAR08: Kondisi pekerjaan.
     *
     * Buruh/pekerja lepas tetap termasuk bekerja.
     * Tidak bekerja merupakan kondisi yang berbeda.
     */
    $f4 = answer_is_one_of($a['PAR08'] ?? '', [
        'Buruh/Pekerja Lepas',
        'Pekerjaan tidak tetap',
        'Tidak Bekerja',

        // Kompatibilitas dengan jawaban survei lama.
        'Buruh/Pekerja Lepas/Tidak Bekerja',
    ]);

    $f1005 = answer_is_one_of($a['PAR08'] ?? '', [
        'Tidak Bekerja',
    ]);

    /*
     * PAR09: Kondisi kesehatan.
     */
    $f6 = answer_is_one_of($a['PAR09'] ?? '', [
        'Ada kebutuhan kesehatan',
        'Sakit kronis',
        'Kebutuhan kesehatan tinggi',

        // Kompatibilitas dengan data lama.
        'Sakit kronis/kebutuhan kesehatan tinggi',
    ]);

    $f1007 = answer_is_one_of($a['PAR09'] ?? '', [
        'Sakit kronis',
        'Kebutuhan kesehatan tinggi',

        // Data lama tidak dapat dibedakan secara lebih rinci.
        'Sakit kronis/kebutuhan kesehatan tinggi',
    ]);

    /*
     * Fakta penyakit kronis.
     *
     * Data lama yang menggabungkan sakit kronis dan kebutuhan
     * kesehatan tinggi tidak otomatis dianggap penyakit kronis.
     */
    $f1011 = answer_is_one_of($a['PAR09'] ?? '', [
        'Sakit kronis',
    ]);

    /*
     * PAR10: Kondisi disabilitas.
     */
    $f7 = answer_is_one_of($a['PAR10'] ?? '', [
        'Ya, ada kebutuhan terkait disabilitas',
    ]);

    $f1008 = $f7;

    /*
     * PAR06: Jumlah anggota rumah tangga.
     *
     * Fakta ID 11 harus memiliki nama yang menggambarkan
     * jumlah anggota rumah tangga besar, bukan jumlah tanggungan.
     */
    $f11 = answer_is_one_of($a['PAR06'] ?? '', [
        '3-4 Orang',
        '5 Orang atau Lebih',
    ]);

    /*
     * PAR02: Sumber air.
     */
    $f1001 = answer_is_one_of($a['PAR02'] ?? '', [
        'Sumur tidak terlindungi',
        'Sungai/sumber tidak layak',
    ]);

    /*
     * PAR03: Energi memasak.
     */
    $f1002 = answer_is_one_of($a['PAR03'] ?? '', [
        'Kayu bakar',
    ]);

    /*
     * PAR04: Kepemilikan aset.
     */
    $f1003 = answer_is_one_of($a['PAR04'] ?? '', [
        'Aset terbatas',
        'Tidak memiliki aset penting',
    ]);

    /*
     * PAR05: Akses listrik.
     */
    $f1004 = answer_is_one_of($a['PAR05'] ?? '', [
        'Daya listrik rendah',
        'Tidak memiliki sambungan listrik',
    ]);

    /*
     * PAR07: Pendidikan keluarga.
     */
    $f1010 = answer_is_one_of($a['PAR07'] ?? '', [
        'SD atau tidak tamat SD',
    ]);

    return [
        1    => $tf($f1),
        2    => $tf($f2),
        4    => $tf($f4),
        6    => $tf($f6),
        7    => $tf($f7),
        11   => $tf($f11),
        1001 => $tf($f1001),
        1002 => $tf($f1002),
        1003 => $tf($f1003),
        1004 => $tf($f1004),
        1005 => $tf($f1005),
        1007 => $tf($f1007),
        1008 => $tf($f1008),
        1010 => $tf($f1010),
        1011 => $tf($f1011),
    ];
}

/**
 * Pemetaan fakta terhadap parameter sumber jawaban.
 */
function fact_answer_param_map(): array
{
    return [
        1    => 1,
        2    => 1,
        4    => 8,
        6    => 9,
        7    => 10,
        11   => 6,
        1001 => 2,
        1002 => 3,
        1003 => 4,
        1004 => 5,
        1005 => 8,
        1007 => 9,
        1008 => 10,
        1010 => 7,
        1011 => 9,
    ];
}

/**
 * Menghitung skor kerentanan K01-K10.
 *
 * Setiap indikator memiliki nilai 0, 5, atau 10.
 * Total maksimum adalah 100.
 */
function calculate_vulnerability_scores(array $answers): array
{
    $scores = [

        // K01: Kondisi tempat tinggal.
        'K01' => answer_is_one_of(
            $answers['PAR01'] ?? '',
            [
                'Milik Sendiri (Tidak Layak)',
                'Milik Sendiri (Rusak Berat)',
                'Numpang/Tidak Layak',
            ]
        ) ? 10 : (
            answer_is_one_of($answers['PAR01'] ?? '', [
                'Kontrak/Sewa',
            ]) ? 5 : 0
        ),

        // K02: Sumber air.
        'K02' => answer_is_one_of(
            $answers['PAR02'] ?? '',
            [
                'Sumur tidak terlindungi',
                'Sungai/sumber tidak layak',
            ]
        ) ? 10 : (
            answer_is_one_of($answers['PAR02'] ?? '', [
                'Sumur terlindungi',
            ]) ? 5 : 0
        ),

        // K03: Energi memasak.
        'K03' => answer_is_one_of(
            $answers['PAR03'] ?? '',
            ['Kayu bakar']
        ) ? 10 : (
            answer_is_one_of($answers['PAR03'] ?? '', [
                'Minyak tanah',
            ]) ? 5 : 0
        ),

        // K04: Kepemilikan aset.
        'K04' => answer_is_one_of(
            $answers['PAR04'] ?? '',
            ['Tidak memiliki aset penting']
        ) ? 10 : (
            answer_is_one_of($answers['PAR04'] ?? '', [
                'Aset terbatas',
            ]) ? 5 : 0
        ),

        // K05: Akses listrik.
        'K05' => answer_is_one_of(
            $answers['PAR05'] ?? '',
            ['Tidak memiliki sambungan listrik']
        ) ? 10 : (
            answer_is_one_of($answers['PAR05'] ?? '', [
                'Daya listrik rendah',
            ]) ? 5 : 0
        ),

        // K06: Jumlah anggota rumah tangga.
        'K06' => answer_is_one_of(
            $answers['PAR06'] ?? '',
            ['5 Orang atau Lebih']
        ) ? 10 : (
            answer_is_one_of($answers['PAR06'] ?? '', [
                '3-4 Orang',
            ]) ? 5 : 0
        ),

        // K07: Pendidikan keluarga.
        'K07' => answer_is_one_of(
            $answers['PAR07'] ?? '',
            ['SD atau tidak tamat SD']
        ) ? 10 : (
            answer_is_one_of($answers['PAR07'] ?? '', [
                'SMP',
            ]) ? 5 : 0
        ),

        // K08: Kondisi pekerjaan.
        'K08' => answer_is_one_of(
            $answers['PAR08'] ?? '',
            [
                'Buruh/Pekerja Lepas',
                'Pekerjaan tidak tetap',
                'Tidak Bekerja',

                // Kompatibilitas data lama.
                'Buruh/Pekerja Lepas/Tidak Bekerja',
            ]
        ) ? 10 : (
            answer_is_one_of($answers['PAR08'] ?? '', [
                'Wiraswasta Menengah',
            ]) ? 5 : 0
        ),

        // K09: Kondisi kesehatan.
        'K09' => answer_is_one_of(
            $answers['PAR09'] ?? '',
            [
                'Sakit kronis',
                'Kebutuhan kesehatan tinggi',
                'Sakit kronis/kebutuhan kesehatan tinggi',
            ]
        ) ? 10 : (
            answer_is_one_of($answers['PAR09'] ?? '', [
                'Ada kebutuhan kesehatan',
            ]) ? 5 : 0
        ),

        // K10: Kebutuhan terkait disabilitas.
        'K10' => answer_is_one_of(
            $answers['PAR10'] ?? '',
            ['Ya, ada kebutuhan terkait disabilitas']
        ) ? 10 : 0,
    ];

    return [
        'scores' => $scores,
        'total' => array_sum($scores),
    ];
}

/**
 * Mengubah skor menjadi kategori prioritas PRI01-PRI10.
 *
 * 90-100 = PRI01
 * 80-89  = PRI02
 * 70-79  = PRI03
 * 60-69  = PRI04
 * 50-59  = PRI05
 * 40-49  = PRI06
 * 30-39  = PRI07
 * 20-29  = PRI08
 * 10-19  = PRI09
 * 0-9    = PRI10
 */
function priority_from_score(int $score): string
{
    $score = max(0, min(100, $score));

    $number = $score === 100
        ? 1
        : 10 - (int) floor($score / 10);

    return 'PRI' . str_pad(
        (string) $number,
        2,
        '0',
        STR_PAD_LEFT
    );
}

/**
 * Status kelompok prioritas berdasarkan kebijakan prototipe.
 *
 * Bukan keputusan resmi kelayakan penerima bantuan.
 */
function priority_assistance_status(?string $priority): array
{
    $priority = strtoupper(trim((string) $priority));

    if (!preg_match('/^PRI(0[1-9]|10)$/', $priority)) {
        return [
            'kode' => 'belum_ditetapkan',
            'label' => 'Belum dapat ditentukan',
            'keterangan' => 'Kategori prioritas belum tersedia. Admin/Pakar perlu memeriksa hasil analisis.',
            'masuk_prioritas' => null,
            'perlu_tinjauan' => true,
        ];
    }

    $number = (int) substr($priority, 3);

    if ($number <= 6) {
        return [
            'kode' => 'prioritas_bantuan',
            'label' => 'Kelompok dengan prioritas lebih tinggi',
            'keterangan' => 'Hasil sistem menunjukkan tingkat kerentanan yang termasuk kelompok prioritas lebih tinggi. Penetapan penerima tetap memerlukan verifikasi dan keputusan Admin/Pakar.',
            'masuk_prioritas' => true,
            'perlu_tinjauan' => true,
        ];
    }

    return [
        'kode' => 'prioritas_lebih_rendah',
        'label' => 'Kelompok dengan prioritas lebih rendah',
        'keterangan' => 'Hasil sistem menunjukkan tingkat kerentanan yang lebih rendah dibandingkan kelompok prioritas lainnya. Hasil ini bukan keputusan mutlak mengenai hak penerimaan bantuan.',
        'masuk_prioritas' => false,
        'perlu_tinjauan' => true,
    ];
}

/**
 * Membuat penjelasan hasil prioritas.
 */
function priority_explanation(array $analysis, array $answers = []): string
{
    $score = (float) ($analysis['skor_total'] ?? 0);

    $priority = strtoupper(
        (string) ($analysis['kode_prioritas'] ?? '')
    );

    $labels = [
        'K01' => 'kondisi tempat tinggal',
        'K02' => 'akses sumber air',
        'K03' => 'energi memasak',
        'K04' => 'kepemilikan aset',
        'K05' => 'daya listrik',
        'K06' => 'jumlah anggota rumah tangga',
        'K07' => 'pendidikan keluarga',
        'K08' => 'kondisi pekerjaan',
        'K09' => 'kondisi kesehatan',
        'K10' => 'kebutuhan terkait disabilitas',
    ];

    $detail = $analysis['skor_detail'] ?? [];

    if (is_string($detail)) {
        $detail = json_decode($detail, true);
    }

    $factors = [];

    if (is_array($detail)) {
        foreach ($detail as $code => $value) {
            if (
                (float) $value > 0
                && isset($labels[$code])
            ) {
                $factors[] = $labels[$code];
            }
        }
    }

    $factorText = !empty($factors)
        ? implode(', ', $factors)
        : 'belum terdapat indikator dengan skor kerentanan positif';

    $number = preg_match('/^PRI(0[1-9]|10)$/', $priority)
        ? (int) substr($priority, 3)
        : 10;

    $meaning = match ($number) {
        1 => 'memiliki skor kerentanan paling tinggi dalam klasifikasi sistem',
        2 => 'memiliki skor kerentanan sangat tinggi',
        3 => 'memiliki skor kerentanan tinggi',
        4 => 'memiliki skor kerentanan cukup tinggi',
        5 => 'memiliki skor kerentanan menengah',
        6 => 'memiliki skor kerentanan menengah ke bawah',
        7 => 'memiliki skor kerentanan relatif rendah',
        8 => 'memiliki skor kerentanan rendah',
        9 => 'memiliki skor kerentanan sangat rendah',
        default => 'memiliki skor kerentanan paling rendah dalam klasifikasi sistem',
    };

    $status = priority_assistance_status($priority);

    return sprintf(
        'Kategori P%02d menunjukkan bahwa rumah tangga %s. '
        . 'Indikator yang memperoleh skor positif meliputi %s. '
        . 'Total skor kerentanan adalah %.0f dari 100. %s '
        . 'Hasil ini merupakan klasifikasi prototipe dan tetap memerlukan verifikasi Admin/Pakar.',
        $number,
        $meaning,
        $factorText,
        $score,
        $status['keterangan']
    );
}
