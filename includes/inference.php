<?php
/**
 * inference.php — mesin Forward Chaining berbasis tabel rule dan rule_kondisi.
 * Fakta input dibaca dari sumber='input'. Kesimpulan rule ditambahkan ke working memory
 * dan dapat dipakai sebagai fakta untuk mengevaluasi rule berikutnya.
 */

/** Evaluasi satu rule menggunakan kondisi yang sudah diambil dari database. */
function evaluate_rule_conditions(array $conditions, array $facts): bool {
    if (!$conditions) return false;

    $values = [];
    foreach ($conditions as $condition) {
        $factId = (int)$condition['id_fakta'];
        // Fakta yang tidak ada berarti BELUM DIKETAHUI, bukan otomatis false.
        // Rule yang membutuhkan fakta belum diketahui tidak boleh dinyatakan terpenuhi.
        if (!array_key_exists($factId, $facts)) return false;
        $factValue = (string)$facts[$factId];
        $wanted = (string)$condition['nilai_kondisi'];
        $operator = strtoupper((string)$condition['operator']);

        if ($operator === 'NOT_EQUAL') {
            $values[] = strcasecmp($factValue, $wanted) !== 0;
        } elseif ($operator === 'CONTAINS') {
            $values[] = stripos($factValue, $wanted) !== false;
        } else {
            $values[] = strcasecmp($factValue, $wanted) === 0;
        }
    }

    // Operator logika disimpan pada baris kondisi yang sedang menghubungkan ke kondisi berikutnya.
    $result = $values[0];
    for ($i = 0, $count = count($conditions); $i < $count - 1; $i++) {
        $logic = strtoupper((string)($conditions[$i]['operator_logika'] ?? 'AND'));
        $result = ($logic === 'OR')
            ? ($result || $values[$i + 1])
            : ($result && $values[$i + 1]);
    }
    return $result;
}

/** Kompatibilitas untuk pemanggilan evaluasi satu rule dari bagian lain. */
function evaluate_rule(PDO $pdo, int $idRule, array $facts): bool {
    $q = $pdo->prepare('SELECT * FROM rule_kondisi WHERE id_rule=? ORDER BY urutan ASC');
    $q->execute([$idRule]);
    return evaluate_rule_conditions($q->fetchAll(), $facts);
}

/**
 * Menjalankan Forward Chaining sampai tidak ada fakta baru yang dapat dihasilkan.
 * Rule dari semua jenis (prioritas/indikator) ikut diproses.
 */
function run_inference(PDO $pdo, int $appId): array {
    // Hanya fakta hasil input survei menjadi fakta awal. Fakta inferensi lama diabaikan.
    $q = $pdo->prepare("SELECT id_fakta, nilai FROM fakta_pemohon WHERE id_permohonan=? AND sumber='input'");
    $q->execute([$appId]);
    $facts = [];
    foreach ($q->fetchAll() as $row) {
        $facts[(int)$row['id_fakta']] = (string)$row['nilai'];
    }

    $rules = $pdo->query(
        'SELECT r.*, f.kode_fakta AS kode_kesimpulan, f.nama_fakta AS nama_kesimpulan
         FROM rule r
         JOIN fakta f ON f.id_fakta = r.id_fakta_kesimpulan
         WHERE r.aktif = 1
         ORDER BY r.id_rule ASC'
    )->fetchAll();

    $conditionsQuery = $pdo->prepare('SELECT * FROM rule_kondisi WHERE id_rule=? ORDER BY urutan ASC');
    $ruleConditions = [];
    foreach ($rules as $rule) {
        $conditionsQuery->execute([(int)$rule['id_rule']]);
        $ruleConditions[(int)$rule['id_rule']] = $conditionsQuery->fetchAll();
    }

    $matchedById = [];
    $derivedFacts = [];
    $maxIterations = max(1, count($rules) + 1);

    for ($iteration = 0; $iteration < $maxIterations; $iteration++) {
        $newFactAdded = false;

        foreach ($rules as $rule) {
            $ruleId = (int)$rule['id_rule'];
            $conditions = $ruleConditions[$ruleId] ?? [];
            if (!evaluate_rule_conditions($conditions, $facts)) continue;

            $matchedById[$ruleId] = $rule;
            $conclusionId = (int)$rule['id_fakta_kesimpulan'];

            // Kesimpulan bernilai true ditambahkan ke working memory agar dapat memicu rule lain.
            if (($facts[$conclusionId] ?? 'false') !== 'true') {
                $facts[$conclusionId] = 'true';
                $derivedFacts[$conclusionId] = [
                    'id_fakta' => $conclusionId,
                    'id_rule' => $ruleId,
                    'nilai' => 'true',
                    'kode_fakta' => $rule['kode_kesimpulan'],
                    'nama_fakta' => $rule['nama_kesimpulan'],
                ];
                $newFactAdded = true;
            }
        }

        if (!$newFactAdded) break;
    }

    $matched = array_values($matchedById);
    $matchedPriority = array_values(array_filter($matched, static fn($r) => $r['jenis_rule'] === 'prioritas'));
    $matchedIndicators = array_values(array_filter($matched, static fn($r) => $r['jenis_rule'] !== 'prioritas'));

    // P1 adalah prioritas tertinggi. Jika beberapa rule cocok, pilih PRI dengan nomor terkecil.
    usort($matchedPriority, static function (array $left, array $right): int {
        preg_match('/^PRI(\d+)$/i', (string)$left['kode_kesimpulan'], $leftMatch);
        preg_match('/^PRI(\d+)$/i', (string)$right['kode_kesimpulan'], $rightMatch);
        $leftNumber = isset($leftMatch[1]) ? (int)$leftMatch[1] : PHP_INT_MAX;
        $rightNumber = isset($rightMatch[1]) ? (int)$rightMatch[1] : PHP_INT_MAX;
        return $leftNumber <=> $rightNumber ?: ((int)$left['id_rule'] <=> (int)$right['id_rule']);
    });
    $priorityCode = null;
    foreach ($matchedPriority as $priorityRule) {
        if (preg_match('/^PRI\d+$/i', (string)$priorityRule['kode_kesimpulan'])) {
            $priorityCode = (string)$priorityRule['kode_kesimpulan'];
            break;
        }
    }

    return [
        'matched' => $matched,
        'matched_priority' => $matchedPriority,
        'matched_indicators' => $matchedIndicators,
        'priority_code' => $priorityCode,
        'derived_facts' => array_values($derivedFacts),
        'facts' => $facts,
    ];
}
