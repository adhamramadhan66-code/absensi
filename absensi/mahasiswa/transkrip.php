<?php
require __DIR__ . '/../inc/bootstrap.php';
require __DIR__ . '/../inc/layout.php';
$u = require_login(['mahasiswa']);
$m = mahasiswa_boleh($u, (int)$u['id']);
$rk = rekap_kehadiran($m);
$hit = q('SELECT status, COUNT(*) c, COALESCE(SUM(durasi_menit),0) mnt FROM logbook WHERE user_id = ? GROUP BY status', [$u['id']])->fetchAll(PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC);

page_start(['title' => 'Transkrip Magang', 'nav' => 'riwayat']);
?>
<section class="section">
  <h2>Rekap kehadiran akumulatif</h2>
  <p class="lead">Sejak <?= e(tgl_id($rk['dari'], true)) ?> sampai hari ini. Persentase = hari hadir dibanding hari kerja efektif (hadir + izin + sakit + alpa).</p>
  <?php tampil_rekap($rk); ?>
</section>
<section class="section">
  <h2>Penilaian pembimbing</h2>
  <?php tampil_penilaian((int)$u['id']); ?>
</section>
<section class="section">
  <h2>Logbook</h2>
  <div class="stats">
    <div class="stat"><b><?= (int)($hit['disetujui']['c'] ?? 0) ?></b><span>Disetujui</span></div>
    <div class="stat"><b><?= (int)($hit['menunggu']['c'] ?? 0) + (int)($hit['revisi']['c'] ?? 0) ?></b><span>Belum disetujui</span></div>
    <div class="stat"><b><?= e(durasi_teks((int)($hit['disetujui']['mnt'] ?? 0))) ?></b><span>Jam kerja disetujui</span></div>
  </div>
</section>
<?php page_end(); ?>
