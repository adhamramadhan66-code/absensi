<?php
require __DIR__ . '/../inc/bootstrap.php';
require __DIR__ . '/../inc/layout.php';
$u = require_login(['satpam', 'admin']);

$tgl = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['tanggal'] ?? '') ? $_GET['tanggal'] : date('Y-m-d');
$log = q('SELECT g.*, u.nama, u.username, p.nama AS petugas
          FROM gate_log g JOIN users u ON u.id = g.user_id JOIN users p ON p.id = g.dicatat_oleh
          WHERE DATE(g.waktu) = ? ORDER BY g.waktu DESC, g.id DESC', [$tgl])->fetchAll();

page_start(['title' => 'Riwayat Gerbang', 'nav' => 'riwayat']);
?>
<section class="section">
  <form class="filters" method="get">
    <div class="field"><label for="tanggal">Tanggal</label><input type="date" id="tanggal" name="tanggal" value="<?= e($tgl) ?>"></div>
    <button class="btn" type="submit">Tampilkan</button>
  </form>
  <h2><?= e(tgl_id($tgl)) ?></h2>
  <?php if (!$log): ?><p class="empty">Tidak ada catatan pada tanggal ini.</p><?php else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>Jam</th><th>Mahasiswa</th><th>Arah</th><th>Keperluan</th><th>Petugas</th></tr></thead>
    <tbody>
    <?php foreach ($log as $g): ?>
      <tr>
        <td class="num"><?= e(substr($g['waktu'], 11, 5)) ?></td>
        <td class="name-cell"><b><?= e($g['nama']) ?></b><small><?= e($g['username']) ?></small></td>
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
