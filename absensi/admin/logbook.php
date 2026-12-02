<?php
require __DIR__ . '/../inc/bootstrap.php';
require __DIR__ . '/../inc/layout.php';
$u = require_login(['admin']);

$rows = q('SELECT m.*, d.nama AS divisi_nama,
             (SELECT COUNT(*) FROM logbook l WHERE l.user_id = m.id AND l.status = "menunggu") AS menunggu,
             (SELECT COUNT(*) FROM logbook l WHERE l.user_id = m.id AND l.status = "disetujui") AS disetujui,
             (SELECT MAX(l.tanggal) FROM logbook l WHERE l.user_id = m.id) AS terakhir
           FROM users m LEFT JOIN divisi d ON d.id = m.divisi_id
           WHERE m.role = "mahasiswa" AND m.aktif = 1 ORDER BY menunggu DESC, m.nama')->fetchAll();
$menunggu = array_sum(array_column($rows, 'menunggu'));

page_start(['title' => 'Logbook & Transkrip', 'nav' => 'logbook']);
?>
<section class="section">
  <h2>Ringkasan</h2>
  <div class="stats">
    <div class="stat"><b><?= count($rows) ?></b><span>Mahasiswa aktif</span></div>
    <div class="stat"><b><?= $menunggu ?></b><span>Logbook menunggu review</span></div>
  </div>
  <?php if ($menunggu): ?><div class="banner"><span><?= $menunggu ?> logbook menunggu review.</span></div><?php endif; ?>
</section>
<section class="section">
  <h2>Logbook &amp; transkrip per mahasiswa</h2>
  <p class="lead">Kehadiran akumulatif, nilai, dan logbook tiap mahasiswa. Buka untuk review logbook, beri penilaian mingguan, dan lihat rekap transkrip.</p>
  <?php if (!$rows): ?><p class="empty">Belum ada mahasiswa aktif.</p><?php else: ?>
  <div class="table-wrap"><table style="min-width:760px">
    <thead><tr><th>Mahasiswa</th><th>Divisi</th><th class="num">Kehadiran</th><th class="num">Menunggu</th><th class="num">Disetujui</th><th>Logbook terakhir</th><th>Nilai</th><th></th></tr></thead><tbody>
    <?php foreach ($rows as $m): $rk = rekap_kehadiran($m); $nl = rata_penilaian((int)$m['id']); ?>
      <tr><td class="name-cell"><b><?= e($m['nama']) ?></b><small><?= e($m['username']) ?></small></td>
        <td><?= e($m['divisi_nama'] ?: '-') ?></td>
        <td class="num"><?= e(rtrim(rtrim(number_format($rk['persen'], 1, ',', ''), '0'), ',')) ?>%</td>
        <td class="num"><?= $m['menunggu'] ? chip((string)$m['menunggu'], 'warn') : '0' ?></td>
        <td class="num"><?= (int)$m['disetujui'] ?></td>
        <td><?= $m['terakhir'] ? e(tgl_id($m['terakhir'], true)) : '-' ?></td>
        <td class="num"><?= $nl ? number_format($nl['total'], 2, ',', '') : '-' ?></td>
        <td class="act">
          <a class="btn small" href="<?= e(url('admin/review.php?id=' . $m['id'])) ?>">Buka</a>
        </td></tr>
    <?php endforeach; ?></tbody></table></div>
  <?php endif; ?>
</section>
<?php page_end(); ?>
