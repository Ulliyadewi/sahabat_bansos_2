<section class="content-card">
  <div class="section-heading"><div>
    <p class="eyebrow">RIWAYAT PENDAFTARAN</p>
    <h2>Akun Kepala Desa</h2>
    <p>Seluruh pendaftaran akun Kepala Desa yang diterima, ditolak, atau masih menunggu verifikasi.</p>
  </div></div>
  <div class="table-wrap"><table>
    <thead><tr><th>Nama</th><th>Username</th><th>Wilayah</th><th>Identitas/SK</th><th>Status</th><th>Catatan</th></tr></thead>
    <tbody>
    <?php if (!$villageAccountHistory): ?><tr><td colspan="6" class="empty">Belum ada riwayat pendaftaran akun Kepala Desa.</td></tr><?php endif; ?>
    <?php foreach ($villageAccountHistory as $account): ?>
      <tr>
        <td><strong><?= h($account['nama']) ?></strong></td>
        <td><?= h($account['username']) ?></td>
        <td><?= h(implode(', ', array_filter([$account['nama_desa'], $account['kecamatan_desa'], $account['kabupaten_desa'], $account['provinsi_desa']]))) ?></td>
        <td><?= h($account['nomor_identitas_desa'] ?? '—') ?></td>
        <td><span class="status <?= h($account['status_verifikasi'] === 'terverifikasi' ? 'success' : ($account['status_verifikasi'] === 'ditolak' ? 'danger' : 'warning')) ?>"><?= h(ucfirst($account['status_verifikasi'])) ?></span></td>
        <td><?= nl2br(h($account['catatan_verifikasi'] ?? '—')) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</section>
