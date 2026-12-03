<?php
/**
 * survey_facts.php
 * Pemetaan jawaban PAR01-PAR10 menjadi fakta dasar.
 * Fakta turunan (8, 9, 10) sekarang dihasilkan oleh rule Forward Chaining,
 * bukan langsung dianggap sebagai fakta input dari survei.
 */

/** Normalisasi jawaban agar pencocokan tidak sensitif huruf besar/kecil/spasi. */
function normalize_survey_answer(?string $value): string {
    $value = trim((string)$value);
    $value = function_exists('mb_strtolower')
        ? mb_strtolower($value, 'UTF-8')
        : strtolower($value);
    $value = preg_replace('/\s+/u', ' ', $value);
    return $value ?? '';
}

/** Memeriksa jawaban berdasarkan daftar pilihan yang eksplisit. */
function answer_is_one_of(?string $answer, array $options): bool {
    $normalized = normalize_survey_answer($answer);
    foreach ($options as $option) {
        if ($normalized === normalize_survey_answer($option)) return true;
    }
    return false;
}

/**
 * @param array<string,string> $a Kunci jawaban berupa kode parameter PAR01-PAR10.
 * @return array<int,string> id_fakta => 'true'|'false'. Hanya fakta dasar.
 */
function build_fact_map(array $a): array {
    $tf = static fn(bool $value): string => $value ? 'true' : 'false';

    // Fakta 1: kondisi rumah tidak layak.
    $f1 = answer_is_one_of($a['PAR01'] ?? '', [
        'Milik Sendiri (Tidak Layak)',
        'Milik Sendiri (Rusak Berat)',
        'Numpang/Tidak Layak',
    ]);

    // Fakta 2: kerusakan bangunan berat. Hanya dipicu pilihan yang menyatakannya secara eksplisit.
    $f2 = answer_is_one_of($a['PAR01'] ?? '', ['Milik Sendiri (Rusak Berat)']);

    // Fakta 3: sumber air tidak layak. Bukan indikator sanitasi secara keseluruhan.
    $f3 = answer_is_one_of($a['PAR02'] ?? '', [
        'Sumur tidak terlindungi',
        'Sungai/sumber tidak layak',
    ]);

    // Fakta 4: pekerjaan tidak stabil.
    $f4 = answer_is_one_of($a['PAR08'] ?? '', [
        'Buruh/Pekerja Lepas/Tidak Bekerja',
        'Pekerjaan tidak tetap',
    ]);

    // Fakta 5: keterbatasan aset/ekonomi. Tidak menebak pendapatan dari aset selain pilihan eksplisit.
    $f5 = answer_is_one_of($a['PAR04'] ?? '', ['Tidak memiliki aset penting']);

    // Fakta 6: kebutuhan kesehatan. Jawaban negatif tidak akan terbaca sebagai positif.
    $f6 = answer_is_one_of($a['PAR09'] ?? '', [
        'Ada kebutuhan kesehatan',
        'Sakit kronis/kebutuhan kesehatan tinggi',
    ]);

    // Fakta 7: kebutuhan terkait disabilitas.
    $f7 = answer_is_one_of($a['PAR10'] ?? '', ['Ya, ada kebutuhan terkait disabilitas']);

    // Fakta 11: beban tanggungan tinggi sesuai pilihan survei.
    $f11 = answer_is_one_of($a['PAR06'] ?? '', ['3-4 Orang', '5 Orang atau Lebih']);

    // Fakta kategori K03, K05, dan K07. Pemetaan hanya mengikuti label jawaban
    // yang tersedia pada formulir; ambang operasional tetap perlu divalidasi pakar.
    $f26 = answer_is_one_of($a['PAR03'] ?? '', ['Kayu bakar']);
    $f27 = answer_is_one_of($a['PAR05'] ?? '', ['Daya listrik rendah', 'Tidak memiliki sambungan listrik']);
    $f28 = answer_is_one_of($a['PAR07'] ?? '', ['SD atau tidak tamat SD']);

    return [
        1  => $tf($f1),
        2  => $tf($f2),
        3  => $tf($f3),
        4  => $tf($f4),
        5  => $tf($f5),
        6  => $tf($f6),
        7  => $tf($f7),
        11 => $tf($f11),
        26 => $tf($f26),
        27 => $tf($f27),
        28 => $tf($f28),
        1001 => $tf($f3),
        1002 => $tf($f26),
        1003 => $tf(answer_is_one_of($a['PAR04'] ?? '', ['Aset terbatas', 'Tidak memiliki aset penting'])),
        1004 => $tf($f27),
        1005 => $tf(answer_is_one_of($a['PAR08'] ?? '', ['Buruh/Pekerja Lepas/Tidak Bekerja'])),
        // Pendapatan per kapita belum tersedia pada formulir, sehingga tetap UNKNOWN
        // dengan tidak membuat fakta input untuk 1006.
        1007 => $tf($f6),
        1008 => $tf($f7),
        // Kebutuhan bantuan aktivitas sehari-hari belum ditanyakan oleh formulir.
        1010 => $tf($f28),
        1011 => $tf(answer_is_one_of($a['PAR09'] ?? '', ['Sakit kronis/kebutuhan kesehatan tinggi'])),
    ];
}

/** id_fakta => id_parameter sumber jawaban surveinya. */
function fact_answer_param_map(): array {
    return [
        1 => 1, 2 => 1, 3 => 2, 4 => 8, 5 => 4, 6 => 9, 7 => 10, 11 => 6, 26 => 3, 27 => 5, 28 => 7,
        1001 => 2, 1002 => 3, 1003 => 4, 1004 => 5, 1005 => 8, 1007 => 9, 1008 => 10, 1010 => 7, 1011 => 9,
    ];
}

/** Menghitung skor prototipe 0-10 per kategori K01-K10 dari jawaban survei. */
function calculate_vulnerability_scores(array $answers): array {
    $scores = [
        'K01' => answer_is_one_of($answers['PAR01'] ?? '', ['Milik Sendiri (Tidak Layak)', 'Milik Sendiri (Rusak Berat)', 'Numpang/Tidak Layak']) ? 10 : (answer_is_one_of($answers['PAR01'] ?? '', ['Kontrak/Sewa']) ? 5 : 0),
        'K02' => answer_is_one_of($answers['PAR02'] ?? '', ['Sumur tidak terlindungi', 'Sungai/sumber tidak layak']) ? 10 : (answer_is_one_of($answers['PAR02'] ?? '', ['Sumur terlindungi']) ? 5 : 0),
        'K03' => answer_is_one_of($answers['PAR03'] ?? '', ['Kayu bakar']) ? 10 : (answer_is_one_of($answers['PAR03'] ?? '', ['Minyak tanah']) ? 5 : 0),
        'K04' => answer_is_one_of($answers['PAR04'] ?? '', ['Tidak memiliki aset penting']) ? 10 : (answer_is_one_of($answers['PAR04'] ?? '', ['Aset terbatas']) ? 5 : 0),
        'K05' => answer_is_one_of($answers['PAR05'] ?? '', ['Tidak memiliki sambungan listrik']) ? 10 : (answer_is_one_of($answers['PAR05'] ?? '', ['Daya listrik rendah']) ? 5 : 0),
        'K06' => answer_is_one_of($answers['PAR06'] ?? '', ['5 Orang atau Lebih']) ? 10 : (answer_is_one_of($answers['PAR06'] ?? '', ['3-4 Orang']) ? 5 : 0),
        'K07' => answer_is_one_of($answers['PAR07'] ?? '', ['SD atau tidak tamat SD']) ? 10 : (answer_is_one_of($answers['PAR07'] ?? '', ['SMP']) ? 5 : 0),
        'K08' => answer_is_one_of($answers['PAR08'] ?? '', ['Buruh/Pekerja Lepas/Tidak Bekerja', 'Pekerjaan tidak tetap']) ? 10 : (answer_is_one_of($answers['PAR08'] ?? '', ['Wiraswasta Menengah']) ? 5 : 0),
        'K09' => answer_is_one_of($answers['PAR09'] ?? '', ['Sakit kronis/kebutuhan kesehatan tinggi']) ? 10 : (answer_is_one_of($answers['PAR09'] ?? '', ['Ada kebutuhan kesehatan']) ? 5 : 0),
        'K10' => answer_is_one_of($answers['PAR10'] ?? '', ['Ya, ada kebutuhan terkait disabilitas']) ? 10 : 0,
    ];
    return ['scores' => $scores, 'total' => array_sum($scores)];
}

/** P1 adalah skor kerentanan tertinggi, P10 skor terendah. */
function priority_from_score(int $score): string {
    $score = max(0, min(100, $score));
    $number = $score === 100 ? 1 : 10 - (int)floor($score / 10);
    return 'PRI' . str_pad((string)$number, 2, '0', STR_PAD_LEFT);
}

/**
 * Status prioritas bantuan berdasarkan keputusan pengembangan Sahabat Bansos.
 * P7-P10 tidak masuk kelompok prioritas, tetapi tetap memerlukan tinjauan Admin/Pakar.
 */
function priority_assistance_status(?string $priority): array {
    $priority = strtoupper(trim((string)$priority));
    if (!preg_match('/^PRI(0[1-9]|10)$/', $priority)) {
        return [
            'kode' => 'belum_ditetapkan',
            'label' => 'Belum dapat ditentukan',
            'keterangan' => 'Kategori prioritas belum tersedia. Admin/Pakar perlu memeriksa hasil analisis.',
            'masuk_prioritas' => null,
            'perlu_tinjauan' => true,
        ];
    }

    $number = (int)substr($priority, 3);
    if ($number <= 6) {
        return [
            'kode' => 'prioritas_bantuan',
            'label' => 'Masuk kelompok prioritas bantuan',
            'keterangan' => 'Hasil sistem menunjukkan tingkat kerentanan yang termasuk kelompok prioritas. Penetapan penerima tetap memerlukan verifikasi dan keputusan Admin/Pakar sesuai kebijakan bantuan.',
            'masuk_prioritas' => true,
            'perlu_tinjauan' => true,
        ];
    }

    return [
        'kode' => 'bukan_prioritas',
        'label' => 'Tidak masuk kelompok prioritas bantuan',
        'keterangan' => 'Kategori P7-P10 menunjukkan tingkat kerentanan rendah dan tidak direkomendasikan sebagai kelompok penerima bantuan berdasarkan klasifikasi sistem. Permohonan tidak masuk kelompok prioritas bantuan; keputusan administratif tetap ditetapkan Admin/Pakar sesuai kebijakan yang berlaku.',
        'masuk_prioritas' => false,
        'perlu_tinjauan' => true,
    ];
}

function priority_explanation(array $analysis, array $answers = []): string {
    $score = (float)($analysis['skor_total'] ?? 0);
    $priority = (string)($analysis['kode_prioritas'] ?? 'PRI10');
    $labels = [
        'K01' => 'kondisi tempat tinggal',
        'K02' => 'akses sumber air',
        'K03' => 'energi memasak',
        'K04' => 'kepemilikan aset',
        'K05' => 'daya listrik',
        'K06' => 'beban anggota rumah tangga',
        'K07' => 'pendidikan keluarga',
        'K08' => 'pekerjaan dan pendapatan',
        'K09' => 'kondisi kesehatan',
        'K10' => 'kondisi disabilitas',
    ];
    $detail = json_decode((string)($analysis['skor_detail'] ?? ''), true);
    $factors = [];
    if (is_array($detail)) {
        foreach ($detail as $code => $value) {
            if ((float)$value > 0 && isset($labels[$code])) $factors[] = $labels[$code];
        }
    }
    $factorText = $factors ? implode(', ', $factors) : 'belum terdapat indikator kerentanan yang bernilai tinggi';
    $priorityName = preg_replace('/^PRI/', 'P', $priority);
    $meaning = match ($priority) {
        'PRI01' => 'sangat rentan dan menjadi prioritas utama karena hampir seluruh aspek kebutuhan dasar menunjukkan kondisi tidak mampu',
        'PRI02' => 'sangat rentan karena sebagian besar aspek kebutuhan dasar dan ekonomi menunjukkan keterbatasan berat',
        'PRI03' => 'rentan tinggi karena beberapa kebutuhan dasar, ekonomi, atau kesehatan menunjukkan kondisi yang memerlukan dukungan',
        'PRI04' => 'rentan karena terdapat kombinasi keterbatasan kebutuhan dasar dan kemampuan ekonomi rumah tangga',
        'PRI05' => 'memiliki kerentanan menengah dan perlu dipertimbangkan berdasarkan keterbatasan yang ditemukan',
        'PRI06' => 'memiliki kerentanan sedang-rendah dengan beberapa indikator yang masih perlu diperhatikan',
        'PRI07' => 'memiliki kerentanan rendah, meskipun terdapat indikator tertentu yang perlu dipantau',
        'PRI08' => 'memiliki kerentanan rendah dengan sedikit indikator keterbatasan',
        'PRI09' => 'memiliki kerentanan sangat rendah dan hanya menunjukkan sedikit tanda kebutuhan',
        default => 'belum menunjukkan kerentanan yang berarti berdasarkan jawaban survei yang tersedia',
    };
    return sprintf(
        'Kategori %s berarti rumah tangga %s. Hasil survei menunjukkan perhatian pada %s dengan skor kerentanan %.0f/100. %s Keputusan administratif tetap berada pada Admin/Pakar sesuai kebijakan bantuan sosial.',
        $priorityName,
        $meaning,
        $factorText,
        $score,
        priority_assistance_status($priority)['keterangan']
    );
}
