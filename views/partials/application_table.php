<?php
/**
 * partials/application_table.php — tabel permohonan di dashboard.
 * Butuh: $rows, $user, $pdo.
 */
?>
<div class="table-wrap">
  <table>
    <thead>
      <tr data-status="<?= h($r['status']) ?>">
        <th>Kode pengajuan</th><th>Pemohon</th><th>Pengaju / metode</th><th>Tanggal pengajuan</th><th>Alamat</th><th>Petugas</th><th>Status</th><th>Aksi</th>
      </tr>
    </thead>
    <tbody>
    <?php if (!$rows): ?>
      <tr><td colspan="8" class="empty">Belum ada permohonan pada daftar ini.</td></tr>
    <?php endif; ?>

    <?php foreach ($rows as $r):
        $analysis = latest_analysis($pdo, (int)$r['id_permohonan']);
        $citizenRecommendations = ($user['role'] === 'masyarakat' && $analysis) ? fetch_analysis_recommendations($pdo,(int)$analysis['id_hasil']) : [];
        $citizenHistory = $user['role'] === 'masyarakat' ? fetch_application_history($pdo,(int)$r['id_permohonan']) : [];
        $surveyAnswers = $user['role'] === 'masyarakat' ? fetch_review_answers($pdo, (int)$r['id_permohonan']) : [];
        $answeredParameters = array_values(array_filter($surveyAnswers, static fn($answer) => $answer['nilai_jawaban'] !== null));
        $applicantName = trim((string)($r['nama_pemohon'] ?? '')) ?: (string)($r['nama_akun_pemohon'] ?? 'Pemohon');
    ?>
      <tr>
        <td><strong><?= h($r['kode_pengajuan'] ?? ('#' . $r['id_permohonan'])) ?></strong></td>
        <td><strong><?= h($applicantName) ?></strong></td>
        <td><?= h($r['nama_pengaju'] ?? $r['nama_akun_pemohon'] ?? '—') ?><small class="cell-sub"><?= ($r['metode_pengajuan'] ?? 'mandiri') === 'melalui_desa' ? 'Melalui desa' : 'Mandiri' ?></small></td>
        <td><?= h(date('d M Y', strtotime($r['tanggal_pengajuan']))) ?></td>
        <td class="address-cell"><?= h($r['alamat']) ?></td>
        <td><?= h($r['nama_petugas'] ?? 'Belum ditugaskan') ?></td>
        <td>
          <span class="status <?= h(status_class($r['status'])) ?>"><?= h(status_label($r['status'])) ?></span>
          <?php if ($user['role'] === 'masyarakat' && $analysis && $r['status'] === 'hasil_tersedia'): ?>
            <small class="cell-sub">Prioritas <?= h($analysis['kode_prioritas'] ?? '—') ?></small>
          <?php endif; ?>
        </td>
        <td class="actions">
          <?php if ($user['role'] === 'masyarakat'): ?>
            <?php if (in_array($r['status'], ['hasil_tersedia', 'ditolak'], true)): ?>
              <a class="btn tiny secondary" href="index.php?page=detail&id=<?= h($r['id_permohonan']) ?>">Detail</a>
            <?php else: ?>
              <span class="muted-text">Belum tersedia</span>
            <?php endif; ?>
            <?php if ($analysis || $answeredParameters || !empty($r['alasan_penolakan'])): ?>
              <?php if (false): ?>
              <details class="application-details">
                <summary class="btn tiny secondary">Ringkasan</summary>
                <?php if (!empty($r['alasan_penolakan'])): ?><div class="result-reason"><strong>Alasan penolakan</strong><p><?= nl2br(h($r['alasan_penolakan'])) ?></p></div><?php endif; ?>
                <?php if ($analysis): ?><div class="result-reason"><strong>Hasil analisis dan verifikasi</strong><p>Prioritas: <?= h($analysis['kode_prioritas'] ?? 'Belum ditentukan') ?></p><p>Status: <?= h($analysis['status_analisis'] ?? '—') ?></p><?php if (($analysis['status_analisis'] ?? '') === 'terverifikasi'): ?><p>Diverifikasi oleh: <?= h($analysis['nama_verifikator'] ?? 'Admin/Pakar') ?> · <?= h($analysis['tanggal_analisis'] ? date('d-m-Y H:i',strtotime($analysis['tanggal_analisis'])) : '—') ?></p><?php endif; ?><p><?= nl2br(h($analysis['alasan_hasil'] ?? 'Belum ada kesimpulan.')) ?></p></div>
                  <?php if ($citizenRecommendations): ?><div class="result-reason"><strong>Rekomendasi dan alasannya</strong><?php foreach ($citizenRecommendations as $rec): ?><p><b><?= h($rec['kode_rekomendasi'].' — '.$rec['nama_rekomendasi']) ?></b><br><?= nl2br(h($rec['alasan'] ?? '')) ?></p><?php endforeach; ?></div><?php endif; ?>
                <?php endif; ?>
                <?php if ($citizenHistory): ?><div class="result-reason"><strong>Riwayat pembaruan</strong><ul><?php foreach ($citizenHistory as $history): ?><li><?= h(date('d-m-Y H:i',strtotime($history['tanggal_perubahan']))) ?> — <?= h($history['keterangan']) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
                <?php if ($answeredParameters): ?>
                  <div class="table-wrap answer-table"><table><thead><tr><th>Parameter</th><th>Jawaban survei</th><th>Catatan petugas</th></tr></thead><tbody>
                    <?php foreach ($answeredParameters as $answer): ?><tr><td><?= h($answer['nama_parameter']) ?></td><td><?= h($answer['nilai_jawaban']) ?></td><td><?= h($answer['catatan'] ?? '—') ?></td></tr><?php endforeach; ?>
                  </tbody></table></div>
                <?php endif; ?>
              </details>
              <?php endif; ?>
            <?php else: ?>
              <span class="muted-text">—</span>
            <?php endif; ?>

          <?php elseif ($user['role'] === 'petugas'): ?>
            <?php if (in_array($r['status'], ['menunggu_petugas', 'perlu_perbaikan'], true) && (empty($r['id_petugas']) || (int)$r['id_petugas'] === (int)$user['id_user'])): ?>
              <form method="post">
                <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
                <input type="hidden" name="action" value="take_survey">
                <input type="hidden" name="id_permohonan" value="<?= h($r['id_permohonan']) ?>">
                <button class="btn tiny primary" type="submit"><?= empty($r['id_petugas']) ? 'Ambil tugas' : 'Perbaiki survei' ?></button>
              </form>
            <?php elseif ((int)$r['id_petugas'] === (int)$user['id_user'] && $r['status'] === 'sedang_disurvei'): ?>
              <a class="btn tiny primary" href="index.php?page=survey&id=<?= h($r['id_permohonan']) ?>">Isi survei</a>
            <?php elseif ($r['status'] === 'menunggu_analisis'): ?>
              <span class="muted-text">Menunggu Admin</span>
            <?php else: ?>
              <span class="muted-text">—</span>
            <?php endif; ?>

          <?php else: /* admin_pakar */ ?>
            <?php if (in_array($r['status'], ['menunggu_petugas','perlu_perbaikan'], true)): ?>
              <form method="post" class="stack">
                <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
                <input type="hidden" name="action" value="assign_officer">
                <input type="hidden" name="id_permohonan" value="<?= h($r['id_permohonan']) ?>">
                <label>Petugas survei
                  <select name="id_petugas_tujuan" required>
                    <option value="">Pilih petugas desa</option>
                    <?php foreach (($officers ?? []) as $officer):
                      $sameVillage = mb_strtolower(trim((string)$r['desa'])) === mb_strtolower(trim((string)$officer['nama_desa']))
                        && mb_strtolower(trim((string)$r['kecamatan'])) === mb_strtolower(trim((string)$officer['kecamatan_desa']))
                        && mb_strtolower(trim((string)$r['kabupaten_kota'])) === mb_strtolower(trim((string)$officer['kabupaten_desa']))
                        && mb_strtolower(trim((string)$r['provinsi'])) === mb_strtolower(trim((string)$officer['provinsi_desa']));
                      if (!$sameVillage) continue;
                    ?>
                      <option value="<?= h($officer['id_user']) ?>" <?= (int)($r['id_petugas'] ?? 0)===(int)$officer['id_user'] ? 'selected' : '' ?>><?= h($officer['nama']) ?> — <?= h($officer['nama_desa']) ?></option>
                    <?php endforeach; ?>
                  </select>
                </label>
                <button class="btn tiny primary" type="submit">Tetapkan petugas</button>
              </form>
            <?php elseif ($r['status'] === 'menunggu_persetujuan'): ?>
              <a class="btn tiny primary" href="index.php?page=detail&id=<?= h($r['id_permohonan']) ?>">Detail pengajuan</a>
            <?php if ($r['status'] === 'menunggu_persetujuan'): ?>
              <a class="btn tiny primary" href="index.php?page=detail&id=<?= h($r['id_permohonan']) ?>">Detail pengajuan</a>
            <?php elseif ($r['status'] === 'menunggu_analisis'): ?>
              <a class="btn tiny primary" href="index.php?page=review&id=<?= h($r['id_permohonan']) ?>">Tinjau hasil <span>→</span></a>
            <?php elseif ($r['status'] === 'hasil_tersedia'): ?>
              <a class="btn tiny secondary" href="index.php?page=detail&id=<?= h($r['id_permohonan']) ?>">Detail</a>
            <?php elseif ($r['status'] === 'sedang_disurvei'): ?>
              <span class="muted-text">Menunggu survei</span>
            <?php elseif ($r['status'] === 'ditolak'): ?>
              <a class="btn tiny secondary" href="index.php?page=detail&id=<?= h($r['id_permohonan']) ?>">Lihat alasan</a>
            <?php else: ?>
              <span class="muted-text">Belum masuk tinjauan</span>
            <?php endif; ?>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
