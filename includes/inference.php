
<?php
/**
 * includes/inference.php
 *
 * Mesin Forward Chaining Sahabat Bansos.
 * Mengambil fakta input dari hasil survei, menjalankan rule indikator
 * yang aktif, kemudian menghasilkan fakta kesimpulan.
 *
 * Rule prioritas tidak dijalankan di sini karena prioritas dihitung
 * terpisah menggunakan skor K01-K10.
 */

if (!function_exists('fetch_all_rule_conditions')) {
    /**
     * Mengambil seluruh kondisi rule dan mengelompokkannya
     * berdasarkan id_rule.
     */
    function fetch_all_rule_conditions(PDO $pdo): array
    {
        $sql = "
            SELECT
                rk.id_kondisi,
                rk.id_rule,
                rk.urutan,
                rk.id_fakta,
                rk.operator,
                rk.nilai_kondisi,
                rk.operator_logika,
                f.kode_fakta,
                f.nama_fakta
            FROM rule_kondisi AS rk
            INNER JOIN fakta AS f
                ON f.id_fakta = rk.id_fakta
            ORDER BY
                rk.id_rule ASC,
                rk.urutan ASC
        ";

        $stmt = $pdo->query($sql);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $grouped = [];

        foreach ($rows as $row) {
            $ruleId = (int) $row['id_rule'];

            if (!isset($grouped[$ruleId])) {
                $grouped[$ruleId] = [];
            }

            $grouped[$ruleId][] = $row;
        }

        return $grouped;
    }
}

if (!function_exists('evaluate_rule_conditions')) {
    /**
     * Mengevaluasi kondisi satu rule.
     *
     * Fakta yang tidak tersedia dianggap UNKNOWN
     * dan tidak boleh dianggap memenuhi kondisi.
     */
    function evaluate_rule_conditions(
        array $conditions,
        array $facts
    ): bool {
        if (empty($conditions)) {
            return false;
        }

        $values = [];

        foreach ($conditions as $condition) {
            $factId = (int) ($condition['id_fakta'] ?? 0);

            // Fakta tidak ditemukan: UNKNOWN.
            if (!array_key_exists($factId, $facts)) {
                return false;
            }

            $factValue = (string) $facts[$factId];
            $wanted = (string) ($condition['nilai_kondisi'] ?? '');

            $operator = strtoupper(
                (string) ($condition['operator'] ?? 'EQUAL')
            );

            if ($operator === 'NOT_EQUAL') {
                $values[] = (
                    strcasecmp($factValue, $wanted) !== 0
                );
            } elseif ($operator === 'CONTAINS') {
                $values[] = (
                    stripos($factValue, $wanted) !== false
                );
            } else {
                $values[] = (
                    strcasecmp($factValue, $wanted) === 0
                );
            }
        }

        /*
         * Operator logika pada suatu kondisi menghubungkan
         * kondisi tersebut dengan kondisi berikutnya.
         */
        $result = $values[0];

        for ($i = 0; $i < count($conditions) - 1; $i++) {
            $logic = strtoupper(
                (string) (
                    $conditions[$i]['operator_logika'] ?? 'AND'
                )
            );

            if ($logic === 'OR') {
                $result = $result || $values[$i + 1];
            } else {
                $result = $result && $values[$i + 1];
            }
        }

        return $result;
    }
}

if (!function_exists('evaluate_rule')) {
    /**
     * Mengevaluasi satu rule berdasarkan ID.
     */
    function evaluate_rule(
        PDO $pdo,
        int $idRule,
        array $facts
    ): bool {
        $stmt = $pdo->prepare("
            SELECT *
            FROM rule_kondisi
            WHERE id_rule = ?
            ORDER BY urutan ASC
        ");

        $stmt->execute([$idRule]);

        $conditions = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return evaluate_rule_conditions($conditions, $facts);
    }
}

if (!function_exists('run_inference')) {
    /**
     * Menjalankan proses Forward Chaining.
     *
     * 1. Mengambil fakta awal dari survei.
     * 2. Mengambil rule indikator aktif.
     * 3. Mengevaluasi kondisi IF.
     * 4. Menambahkan fakta kesimpulan THEN.
     * 5. Mengulang sampai tidak ada fakta baru.
     *
     * Fungsi ini tidak menyimpan hasil inferensi ke database.
     * Penyimpanan hasil tetap dilakukan oleh proses analisis.
     */
    function run_inference(PDO $pdo, int $appId): array
    {
        if ($appId <= 0) {
            throw new InvalidArgumentException(
                'ID permohonan tidak valid.'
            );
        }

        // 1. Ambil fakta input dari hasil survei.
        $stmt = $pdo->prepare("
            SELECT
                id_fakta,
                nilai
            FROM fakta_pemohon
            WHERE id_permohonan = ?
              AND sumber = 'input'
        ");

        $stmt->execute([$appId]);

        $facts = [];

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $facts[(int) $row['id_fakta']] = (string) $row['nilai'];
        }

        // 2. Ambil hanya rule indikator yang aktif.
        $rules = $pdo->query("
            SELECT
                r.*,
                f.kode_fakta AS kode_kesimpulan,
                f.nama_fakta AS nama_kesimpulan
            FROM rule AS r
            INNER JOIN fakta AS f
                ON f.id_fakta = r.id_fakta_kesimpulan
            WHERE r.aktif = 1
              AND r.jenis_rule = 'indikator'
            ORDER BY r.id_rule ASC
        ")->fetchAll(PDO::FETCH_ASSOC);

        // 3. Ambil kondisi seluruh rule.
        $ruleConditions = fetch_all_rule_conditions($pdo);

        $matchedById = [];
        $derivedFacts = [];

        // Membatasi iterasi untuk menghindari proses tanpa akhir.
        $maxIterations = max(1, count($rules) + 1);

        // 4. Jalankan Forward Chaining.
        for (
            $iteration = 0;
            $iteration < $maxIterations;
            $iteration++
        ) {
            $newFactAdded = false;

            foreach ($rules as $rule) {
                $ruleId = (int) $rule['id_rule'];

                $conditions = $ruleConditions[$ruleId] ?? [];

                // IF tidak terpenuhi, lanjut ke rule berikutnya.
                if (
                    !evaluate_rule_conditions(
                        $conditions,
                        $facts
                    )
                ) {
                    continue;
                }

                $matchedById[$ruleId] = $rule;

                // THEN: fakta kesimpulan.
                $conclusionId = (int) $rule['id_fakta_kesimpulan'];

                // Jangan menimpa fakta yang sudah tersedia.
                if (
                    ($facts[$conclusionId] ?? null) === 'true'
                ) {
                    continue;
                }

                // Tambahkan fakta baru ke working memory.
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

            // Berhenti jika tidak ada fakta baru.
            if (!$newFactAdded) {
                break;
            }
        }

        $matched = array_values($matchedById);

        // 5. Kembalikan hasil inferensi.
        return [
            'matched' => $matched,
            'matched_priority' => [],
            'matched_indicators' => $matched,
            'priority_code' => null,
            'derived_facts' => array_values($derivedFacts),
            'facts' => $facts,
        ];
    }
}
