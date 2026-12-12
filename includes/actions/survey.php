
<?php
/**
 * actions/survey.php
 *
 * Petugas menyimpan hasil survei dan mengirimkannya
 * kepada Admin/Pakar.
 */

/**
 * Menyimpan hasil survei.
 */
function action_save_survey(
    PDO $pdo,
    array $u,
    int $appId
): void {

    require_role(['petugas']);

    /*
     * 1. Validasi permohonan.
     */
    $app = get_application($pdo, $appId);

    if (!$app) {
        throw new RuntimeException(
            'Data permohonan tidak ditemukan.'
        );
    }

    /*
     * Pastikan petugas merupakan petugas yang ditugaskan.
     */
    if (
        (int) $app['id_petugas']
        !==
        (int) $u['id_user']
    ) {
        throw new RuntimeException(
            'Permohonan ini bukan tanggung jawab kamu.'
        );
    }

    /*
     * 2. Validasi status permohonan.
     */
    if (
        !in_array(
            $app['status'],
            ['sedang_disurvei', 'perlu_perbaikan'],
            true
        )
    ) {
        throw new RuntimeException(
            'Status permohonan tidak mengizinkan perubahan survei.'
        );
    }

    /*
     * 3. Ambil seluruh parameter survei.
     */
    $params = $pdo->query(
        'SELECT
            id_parameter,
            kode_parameter,
            nama_parameter
         FROM parameter
         ORDER BY id_parameter ASC'
    )->fetchAll(PDO::FETCH_ASSOC);

    if (empty($params)) {
        throw new RuntimeException(
            'Parameter survei belum tersedia.'
        );
    }

    /*
     * 4. Validasi jumlah parameter.
     */
    if (count($params) !== 10) {
        throw new RuntimeException(
            'Konfigurasi survei harus memiliki 10 parameter.'
        );
    }

    /*
     * 5. Validasi jawaban sebelum transaksi.
     */
    $answers = [];
    $notes = [];

    foreach ($params as $parameter) {

        $parameterId = (int) $parameter['id_parameter'];
        $parameterCode = (string) $parameter['kode_parameter'];

        $key = 'par_' . $parameterId;

        $value = trim(
            (string) ($_POST[$key] ?? '')
        );

        if ($value === '') {
            throw new RuntimeException(
                'Semua parameter survei wajib diisi. '
                . 'Periksa kembali '
                . $parameter['nama_parameter']
                . '.'
            );
        }

        /*
         * Pastikan pilihan jawaban sesuai konfigurasi.
         */
        if (
            !isset($GLOBALS['demoOptions'][$parameterCode])
            || !in_array(
                $value,
                $GLOBALS['demoOptions'][$parameterCode],
                true
            )
        ) {
            throw new RuntimeException(
                'Pilihan jawaban tidak valid pada parameter '
                . $parameterCode
                . '. Muat ulang halaman dan pilih jawaban yang tersedia.'
            );
        }

        $answers[$parameterCode] = $value;

        $notes[$parameterId] = trim(
            (string) (
                $_POST['catatan_' . $parameterId] ?? ''
            )
        );
    }

    /*
     * 6. Pastikan pemetaan fakta tersedia.
     */
    if (
        !function_exists('build_fact_map')
        || !function_exists('fact_answer_param_map')
    ) {
        throw new RuntimeException(
            'Konfigurasi pemetaan fakta survei belum tersedia.'
        );
    }

    $factMap = build_fact_map($answers);
    $factAnswerParam = fact_answer_param_map();

    /*
     * 7. Simpan jawaban dan fakta dalam satu transaksi.
     */
    $pdo->beginTransaction();

    try {

        /*
         * Simpan atau perbarui jawaban.
         */
        $saveAnswer = $pdo->prepare(
            'INSERT INTO jawaban
                (
                    id_permohonan,
                    id_parameter,
                    nilai_jawaban,
                    catatan
                )
             VALUES (?, ?, ?, ?)
             ON CONFLICT (id_permohonan, id_parameter)
             DO UPDATE SET
                nilai_jawaban = EXCLUDED.nilai_jawaban,
                catatan = EXCLUDED.catatan'
        );

        /*
         * Ambil ID jawaban setelah proses simpan.
         */
        $getAnswerId = $pdo->prepare(
            'SELECT id_jawaban
             FROM jawaban
             WHERE id_permohonan = ?
               AND id_parameter = ?'
        );

        $answerIds = [];

        foreach ($params as $parameter) {

            $parameterId =
                (int) $parameter['id_parameter'];

            $parameterCode =
                (string) $parameter['kode_parameter'];

            $saveAnswer->execute([
                $appId,
                $parameterId,
                $answers[$parameterCode],
                $notes[$parameterId] !== ''
                    ? $notes[$parameterId]
                    : null,
            ]);

            $getAnswerId->execute([
                $appId,
                $parameterId,
            ]);

            $answerId = $getAnswerId->fetchColumn();

            if (!$answerId) {
                throw new RuntimeException(
                    'Gagal mengambil ID jawaban survei.'
                );
            }

            $answerIds[$parameterId] = (int) $answerId;
        }

        /*
         * Hapus fakta lama.
         *
         * Fakta inferensi juga dihapus karena survei diperbarui.
         * Analisis berikutnya harus menggunakan data terbaru.
         */
        $deleteFacts = $pdo->prepare(
            'DELETE FROM fakta_pemohon
             WHERE id_permohonan = ?'
        );

        $deleteFacts->execute([$appId]);

        /*
         * Simpan fakta input terbaru.
         */
        $insertFact = $pdo->prepare(
            "INSERT INTO fakta_pemohon
                (
                    id_permohonan,
                    id_fakta,
                    id_jawaban,
                    id_rule,
                    nilai,
                    sumber
                )
             VALUES (?, ?, ?, NULL, ?, 'input')"
        );

        foreach ($factMap as $factId => $value) {

            $factId = (int) $factId;

            $parameterId =
                $factAnswerParam[$factId] ?? null;

            if (!$parameterId) {
                throw new RuntimeException(
                    'Pemetaan parameter untuk fakta '
                    . $factId
                    . ' tidak ditemukan.'
                );
            }

            $answerId =
                $answerIds[$parameterId] ?? null;

            if (!$answerId) {
                throw new RuntimeException(
                    'Jawaban sumber fakta tidak ditemukan.'
                );
            }

            $insertFact->execute([
                $appId,
                $factId,
                $answerId,
                $value,
            ]);
        }

        /*
         * Hapus hasil analisis lama yang belum diverifikasi
         * jika survei memang dikembalikan untuk diperbaiki.
         *
         * Hasil terverifikasi tidak dihapus otomatis.
         */
        $deleteUnverified = $pdo->prepare(
            "DELETE FROM hasil_analisis
             WHERE id_permohonan = ?
               AND status_analisis IN (
                    'menunggu_analisis',
                    'perlu_verifikasi',
                    'perlu_perbaikan'
               )"
        );

        $deleteUnverified->execute([$appId]);

        /*
         * Ubah status permohonan.
         */
        $updateApplication = $pdo->prepare(
            "UPDATE permohonan
             SET status = 'menunggu_analisis'
             WHERE id_permohonan = ?
               AND id_petugas = ?
               AND status IN ('sedang_disurvei', 'perlu_perbaikan')"
        );

        $updateApplication->execute([
            $appId,
            (int) $u['id_user'],
        ]);

        if ($updateApplication->rowCount() !== 1) {
            throw new RuntimeException(
                'Status permohonan berubah atau tidak dapat diperbarui.'
            );
        }

        /*
         * Semua proses berhasil.
         */
        $pdo->commit();

    } catch (Throwable $e) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        throw $e;
    }

    flash(
        'Hasil survei tersimpan dan berhasil diajukan ke Admin/Pakar.'
    );

    redirect_to('dashboard');
}
