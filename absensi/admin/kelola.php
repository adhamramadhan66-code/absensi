<?php
require __DIR__ . '/../inc/bootstrap.php';
require __DIR__ . '/../inc/layout.php';
$u = require_login(['admin']);

page_start(['title' => 'Kelola', 'nav' => 'pengaturan']);
?>
<section class="section">
  <h2>Pengelolaan</h2>
  <p class="lead">Divisi, akun satpam, dan catatan gerbang.</p>
  <div class="menu">
    <a class="tile" href="<?= e(url('admin/divisi.php')) ?>"><span class="ico t-aqua"><svg class="i"><use href="#n-layers"/></svg></span>Divisi</a>
    <a class="tile" href="<?= e(url('admin/satpam.php')) ?>"><span class="ico t-indigo"><svg class="i"><use href="#n-guard"/></svg></span>Akun Satpam</a>
    <a class="tile" href="<?= e(url('admin/ranking.php')) ?>"><span class="ico t-orange"><svg class="i"><use href="#n-trophy"/></svg></span>Ranking</a>
    <a class="tile" href="<?= e(url('admin/izin.php')) ?>"><span class="ico t-aqua"><svg class="i"><use href="#n-list"/></svg></span>Izin, Sakit &amp; Libur</a>
    <a class="tile" href="<?= e(url('admin/lokasi.php')) ?>"><span class="ico t-green"><svg class="i"><use href="#n-pin"/></svg></span>Lokasi Kantor</a>
    <a class="tile" href="<?= e(url('satpam/riwayat.php')) ?>"><span class="ico t-orange"><svg class="i"><use href="#n-door"/></svg></span>Log Gerbang</a>
    <a class="tile" href="<?= e(url('satpam/index.php')) ?>"><span class="ico t-green"><svg class="i"><use href="#n-pin"/></svg></span>Catat Gerbang</a>
  </div>
</section>

<section class="section">
  <h2>Pengaturan sistem</h2>
  <p class="lead">Titik kantor dan radius diatur di menu Lokasi Kantor; sisanya di file <code>config.php</code> pada server.</p>
  <div class="table-wrap"><table style="min-width:0">
    <tr><th>Titik kantor</th><td class="num"><?= e(kantor()['lat']) ?>, <?= e(kantor()['lng']) ?></td></tr>
    <tr><th>Radius absen</th><td><?= (int)kantor()['radius_m'] ?> m</td></tr>
    <tr><th>Batas akurasi GPS</th><td><?= (int)kantor()['akurasi_maks_m'] ?> m</td></tr>
    <tr><th>Jam masuk</th><td><?= e(cfg('jam_masuk')) ?> + toleransi <?= (int)cfg('toleransi_menit') ?> menit</td></tr>
    <tr><th>Jam pulang</th><td><?= e(cfg('jam_pulang')) ?></td></tr>
    <tr><th>Ambang kecocokan wajah</th><td><?= e(cfg('wajah_ambang')) ?></td></tr>
  </table></div>
</section>
<?php page_end(); ?>
