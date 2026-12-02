<?php
require __DIR__ . '/../inc/bootstrap.php';
require __DIR__ . '/../inc/layout.php';
$u = require_login(['mahasiswa']);

$bulan = preg_match('/^\d{4}-\d{2}$/', $_GET['bulan'] ?? '') ? $_GET['bulan'] : date('Y-m');
$dari = $bulan . '-01';
$sampai = date('Y-m-t', strtotime($dari));

$rows = q('SELECT * FROM absensi WHERE user_id = ? AND tanggal BETWEEN ? AND ? ORDER BY tanggal DESC', [$u['id'], $dari, $sampai])->fetchAll();
$gate = q('SELECT g.*, p.nama AS petugas FROM gate_log g JOIN users p ON p.id = g.dicatat_oleh WHERE g.user_id = ? AND g.waktu BETWEEN ? AND ? ORDER BY g.waktu DESC, g.id DESC',
    [$u['id'], $dari . ' 00:00:00', $sampai . ' 23:59:59'])->fetchAll();

$tepat = $telat = $total_poin = 0;
$batas = cfg('jam_masuk') . ':00';
foreach ($rows as $r) {
    if (!$r['jam_masuk']) continue;
    $total_poin += poin_hari($r['jam_masuk']);
    (strtotime("2000-01-01 {$r['jam_masuk']}") > strtotime("2000-01-01 {$batas} +" . (int)cfg('toleransi_menit') . ' minutes')) ? $telat++ : $tepat++;
}

$tidak = ketidakhadiran([$u], $dari, $sampai)[(int)$u['id']] ?? [];
$n_alpa = count(array_filter($tidak, fn($x) => $x['jenis'] === 'alpa'));
$total_poin -= $n_alpa * (int)cfg('poin_alpa', 15);

page_start(['title' => 'Riwayat', 'nav' => 'riwayat']);
?>
<section class="section">
  <form class="filters" method="get">
    <div class="field"><label for="bulan">Bulan</label><input type="month" id="bulan" name="bulan" value="<?= e($bulan) ?>"></div>
    <button class="btn" type="submit">Tampilkan</button>
  </form>
  <div class="stats">
    <div class="stat"><b><?= count($rows) ?></b><span>Hari hadir</span></div>
    <div class="stat"><b><?= $tepat ?></b><span>Tepat waktu</span></div>
    <div class="stat"><b><?= $telat ?></b><span>Terlambat</span></div>
    <div class="stat"><b><?= $total_poin ?></b><span>Poin bulan ini</span></div>
  </div>
</section>

<section class="section">
  <h2>Absensi <?= e(BULAN[(int)substr($bulan, 5, 2)] . ' ' . substr($bulan, 0, 4)) ?></h2>
  <?php if (!$rows): ?><p class="empty">Belum ada absensi di bulan ini.</p><?php else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>Tanggal</th><th>Masuk</th><th>Keluar</th><th>Status</th><th class="num">Poin</th><th>Foto</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r):
        $telat_r = $r['jam_masuk'] && strtotime("2000-01-01 {$r['jam_masuk']}") > strtotime("2000-01-01 {$batas} +" . (int)cfg('toleransi_menit') . ' minutes');
        $cepat = $r['jam_keluar'] && substr($r['jam_keluar'], 0, 5) < cfg('jam_pulang'); ?>
      <tr>
        <td><?= e(tgl_id($r['tanggal'], true)) ?></td>
        <td class="num"><?= e(jam($r['jam_masuk'])) ?></td>
        <td class="num"><?= e(jam($r['jam_keluar'])) ?></td>
        <td><?= chip($telat_r ? 'Terlambat' : 'Tepat waktu', $telat_r ? 'warn' : 'ok') ?>
            <?php if ($r['jam_keluar']): echo chip($cepat ? 'Pulang cepat' : 'Pulang', $cepat ? 'warn' : 'muted'); else: echo chip('Belum pulang', 'muted'); endif; ?></td>
        <?php $ph = poin_hari($r['jam_masuk']); ?>
        <td class="num"><?= $ph === null ? '-' : '<span class="' . ($ph < 0 ? 'poin-minus' : 'poin-plus') . '">' . ($ph > 0 ? '+' : '') . $ph . '</span>' ?></td>
        <td class="act">
          <?php if ($r['foto_masuk']): ?><a href="<?= e(url('foto.php?id=' . $r['id'] . '&t=masuk')) ?>" target="_blank" rel="noopener">Masuk</a><?php endif; ?>
          <?php if ($r['foto_keluar']): ?> · <a href="<?= e(url('foto.php?id=' . $r['id'] . '&t=keluar')) ?>" target="_blank" rel="noopener">Keluar</a><?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>

<?php if ($tidak): ?>
<section class="section">
  <h2>Izin, sakit &amp; alpa</h2>
  <div class="table-wrap"><table style="min-width:420px"><thead><tr><th>Tanggal</th><th>Status</th><th>Catatan</th><th class="num">Poin</th></tr></thead><tbody>
    <?php foreach ($tidak as $x): ?>
      <tr><td><?= e(tgl_id($x['tanggal'], true)) ?></td>
        <td><?= chip(ucfirst($x['jenis']), $x['jenis'] === 'alpa' ? 'bad' : ($x['jenis'] === 'sakit' ? 'info' : 'warn')) ?></td>
        <td><?= e($x['catatan'] ?: '-') ?></td>
        <td class="num"><?= $x['jenis'] === 'alpa' ? '<span class="poin-minus">&minus;' . (int)cfg('poin_alpa', 15) . '</span>' : '0' ?></td></tr>
    <?php endforeach; ?></tbody></table></div>
</section>
<?php endif; ?>

<section class="section" id="gerbang">
  <h2>Log gerbang</h2>
  <p class="lead">Catatan keluar-masuk area perusahaan yang dicatat satpam.</p>
  <?php if (!$gate): ?><p class="empty">Belum ada catatan gerbang di bulan ini.</p><?php else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>Waktu</th><th>Arah</th><th>Keperluan</th><th>Dicatat oleh</th></tr></thead>
    <tbody>
    <?php foreach ($gate as $g): ?>
      <tr>
        <td class="num"><?= e(date('d/m H:i', strtotime($g['waktu']))) ?></td>
        <td><?= chip(ucfirst($g['arah']), $g['arah'] === 'keluar' ? 'warn' : 'ok') ?></td>
        <td><?= e($g['keperluan'] ?: '-') ?></td>
        <td><?= e($g['petugas']) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>
<?php page_end(); ?>
