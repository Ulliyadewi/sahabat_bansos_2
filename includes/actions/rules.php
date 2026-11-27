<?php
/** Aksi pengelolaan basis pengetahuan oleh Admin/Pakar. */

function action_save_rule(PDO $pdo, array $u): void {
    require_role(['admin_pakar']);
    $idRule = (int)($_POST['id_rule'] ?? 0);
    $code = strtoupper(trim((string)($_POST['kode_rule'] ?? '')));
    $name = trim((string)($_POST['nama_rule'] ?? ''));
    $type = trim((string)($_POST['jenis_rule'] ?? 'indikator'));
    $conclusionId = (int)($_POST['id_fakta_kesimpulan'] ?? 0);
    if (!preg_match('/^[A-Z0-9_-]{2,20}$/', $code)) throw new RuntimeException('Kode rule hanya boleh berisi huruf kapital, angka, tanda - atau _.');
    if ($name === '' || !in_array($type, ['indikator','prioritas'], true)) throw new RuntimeException('Nama dan jenis rule wajib diisi dengan benar.');
    $factCheck = $pdo->prepare('SELECT COUNT(*) FROM fakta WHERE id_fakta=?');
    $factCheck->execute([$conclusionId]);
    if (!$conclusionId || !(int)$factCheck->fetchColumn()) throw new RuntimeException('Fakta kesimpulan tidak valid.');

    $factIds = $_POST['condition_fact'] ?? [];
    $operators = $_POST['condition_operator'] ?? [];
    $values = $_POST['condition_value'] ?? [];
    $logics = $_POST['condition_logic'] ?? [];
    $conditions = [];
    for ($i=0; $i<count($factIds); $i++) {
        $fid = (int)($factIds[$i] ?? 0);
        if (!$fid) continue;
        $op = strtoupper((string)($operators[$i] ?? 'EQUAL'));
        $val = trim((string)($values[$i] ?? ''));
        if (!in_array($op, ['EQUAL','NOT_EQUAL','CONTAINS'], true) || $val === '') throw new RuntimeException('Operator dan nilai setiap kondisi wajib diisi.');
        $conditions[] = ['id_fakta'=>$fid,'operator'=>$op,'nilai_kondisi'=>$val,'operator_logika'=>strtoupper((string)($logics[$i] ?? 'AND'))];
    }
    if (!$conditions || count($conditions) > 5) throw new RuntimeException('Rule harus memiliki 1 sampai 5 kondisi.');
    foreach ($conditions as $i => &$condition) {
        $factCheck->execute([$condition['id_fakta']]);
        if (!(int)$factCheck->fetchColumn()) throw new RuntimeException('Salah satu fakta kondisi tidak ditemukan.');
        if ($i === count($conditions)-1) $condition['operator_logika'] = null;
        elseif (!in_array($condition['operator_logika'], ['AND','OR'], true)) $condition['operator_logika'] = 'AND';
    }
    unset($condition);

    $pdo->beginTransaction();
    try {
        if ($idRule) {
            $oldQ = $pdo->prepare('SELECT * FROM rule WHERE id_rule=? FOR UPDATE');
            $oldQ->execute([$idRule]); $oldRule = $oldQ->fetch();
            if (!$oldRule) throw new RuntimeException('Rule yang akan diubah tidak ditemukan.');
            $oldConditions = fetch_rule_conditions($pdo,$idRule);
            $oldSnapshot = ['rule'=>$oldRule,'conditions'=>$oldConditions];
            $q = $pdo->prepare('UPDATE rule SET kode_rule=?,nama_rule=?,id_fakta_kesimpulan=?,jenis_rule=? WHERE id_rule=?');
            $q->execute([$code,$name,$conclusionId,$type,$idRule]);
            $pdo->prepare('DELETE FROM rule_kondisi WHERE id_rule=?')->execute([$idRule]);
            $auditAction = 'ubah';
        } else {
            $q = $pdo->prepare('INSERT INTO rule (kode_rule,nama_rule,id_fakta_kesimpulan,jenis_rule,aktif) VALUES (?,?,?,?,1)');
            $q->execute([$code,$name,$conclusionId,$type]);
            $idRule = (int)$pdo->lastInsertId('rule_id_rule_seq');
            $oldSnapshot = null;
            $auditAction = 'tambah';
        }
        $insert = $pdo->prepare('INSERT INTO rule_kondisi (id_rule,urutan,id_fakta,"operator",nilai_kondisi,operator_logika) VALUES (?,?,?,?,?,?)');
        foreach ($conditions as $index=>$condition) $insert->execute([$idRule,$index+1,$condition['id_fakta'],$condition['operator'],$condition['nilai_kondisi'],$condition['operator_logika']]);
        $newSnapshot = ['kode_rule'=>$code,'nama_rule'=>$name,'jenis_rule'=>$type,'id_fakta_kesimpulan'=>$conclusionId,'conditions'=>$conditions];
        $audit = $pdo->prepare('INSERT INTO rule_riwayat (id_rule,id_user,aksi,data_lama,data_baru) VALUES (?,?,?,?,?)');
        $audit->execute([$idRule,(int)$u['id_user'],$auditAction,$oldSnapshot ? json_encode($oldSnapshot,JSON_UNESCAPED_UNICODE) : null,json_encode($newSnapshot,JSON_UNESCAPED_UNICODE)]);
        $pdo->commit();
    } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $e; }
    flash($auditAction === 'tambah' ? 'Rule baru berhasil ditambahkan.' : 'Rule berhasil diperbarui.');
    redirect_to('rules');
}

function action_toggle_rule(PDO $pdo, array $u): void {
    require_role(['admin_pakar']);
    $idRule = (int)($_POST['id_rule'] ?? 0);
    $q = $pdo->prepare('SELECT * FROM rule WHERE id_rule=?'); $q->execute([$idRule]); $rule = $q->fetch();
    if (!$rule) throw new RuntimeException('Rule tidak ditemukan.');
    $newStatus = (int)!((int)$rule['aktif']);
    $pdo->beginTransaction();
    try {
        $pdo->prepare('UPDATE rule SET aktif=? WHERE id_rule=?')->execute([$newStatus,$idRule]);
        $pdo->prepare('INSERT INTO rule_riwayat (id_rule,id_user,aksi,data_lama,data_baru) VALUES (?,?,?,?,?)')->execute([
            $idRule,(int)$u['id_user'],'ubah_status',json_encode(['aktif'=>(int)$rule['aktif']]),json_encode(['aktif'=>$newStatus])
        ]);
        $pdo->commit();
    } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $e; }
    flash($newStatus ? 'Rule berhasil diaktifkan.' : 'Rule berhasil dinonaktifkan.');
    redirect_to('rules');
}
