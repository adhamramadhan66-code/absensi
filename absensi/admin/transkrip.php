<?php
require __DIR__ . '/../inc/bootstrap.php';
require __DIR__ . '/../inc/layout.php';
$u = require_login(['admin']);

$mid = (int)($_GET['id'] ?? 0);

/* ---------- Detail transkrip satu mahasiswa ---------- */
if ($mid) {
    $m = mahasiswa_boleh($u, $mid);
    if (!$m) { flash('bad', 'Mahasiswa tidak ditemukan.'); redirect('admin/transkrip.php'); }
    $rk = rekap_kehadiran($m);
    $hit = q('SELECT status, COUNT(*) c, COALESCE(SUM(durasi_menit),0) mnt FROM logbook WHERE user_id = ? GROUP BY status', [$mid])->fetchAll(PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC);

    page_start(['title' => 'Transkrip ' . $m['nama'], 'nav' => 'transkrip']);
    ?>
<section class="section">
  <a class="btn small ghost" href="<?= e(url('admin/transkrip.php')) ?>" style="margin-bottom:14px">&larr; Semua transkrip</a>
  <h2>Data mahasiswa</h2>
  <div class="table-wrap"><table style="min-width:0">
    <tr><th>NIM</th><td><?= e($m['username']) ?></td></tr>
    <tr><th>Kampus / prodi</th><td><?= e(trim(($m['kampus'] ?: '-') . ' · ' . ($m['prodi'] ?: '-'))) ?></td></tr>
    <tr><th>Divisi</th><td><?= e($m['divisi_nama'] ?: '-') ?></td></tr>
    <tr><th>Periode magang</th><td><?= $m['periode_mulai'] ? e(tgl_id($m['periode_mulai'], true)) . ' s.d. ' . e(tgl_id($m['periode_selesai'], true)) : '-' ?></td></tr>
  </table></div>
</section>
<section class="section">
  <h2>Rekap kehadiran akumulatif</h2>
  <p class="lead">Sejak <?= e(tgl_id($rk['dari'], true)) ?> sampai hari ini. Persentase = hari hadir dibanding hari kerja efektif (hadir + izin + sakit + alpa).</p>
  <?php tampil_rekap($rk); ?>
</section>
<section class="section">
  <h2>Penilaian kinerja</h2>
  <?php tampil_penilaian($mid); ?>
  <div class="row" style="margin-top:14px"><a class="btn small" href="<?= e(url('admin/review.php?id=' . $mid . '#nilai')) ?>">Beri / ubah penilaian</a></div>
</section>
<section class="section">
  <h2>Logbook</h2>
  <div class="stats">
    <div class="stat"><b><?= (int)($hit['disetujui']['c'] ?? 0) ?></b><span>Disetujui</span></div>
    <div class="stat"><b><?= (int)($hit['menunggu']['c'] ?? 0) + (int)($hit['revisi']['c'] ?? 0) ?></b><span>Belum disetujui</span></div>
    <div class="stat"><b><?= e(durasi_teks((int)($hit['disetujui']['mnt'] ?? 0))) ?></b><span>Jam kerja disetujui</span></div>
  </div>
  <div class="row" style="margin-top:14px"><a class="btn small ghost" href="<?= e(url('admin/review.php?id=' . $mid . '#logbook')) ?>">Buka logbook</a></div>
</section>
<?php
    page_end();
    exit;
}

/* ---------- Daftar transkrip semua mahasiswa aktif ---------- */
$rows = q('SELECT m.*, d.nama AS divisi_nama,
             (SELECT COUNT(*) FROM logbook l WHERE l.user_id = m.id AND l.status = "disetujui") AS disetujui,
             (SELECT COALESCE(SUM(l.durasi_menit),0) FROM logbook l WHERE l.user_id = m.id AND l.status = "disetujui") AS menit
           FROM users m LEFT JOIN divisi d ON d.id = m.divisi_id
           WHERE m.role = "mahasiswa" AND m.aktif = 1 ORDER BY m.nama')->fetchAll();

page_start(['title' => 'Transkrip', 'nav' => 'transkrip']);
?>
<section class="section">
  <h2>Transkrip per mahasiswa</h2>
  <p class="lead">Rekap kehadiran akumulatif, nilai rata-rata, dan jam kerja logbook yang sudah disetujui.</p>
  <?php if (!$rows): ?><p class="empty">Belum ada mahasiswa aktif.</p><?php else: ?>
  <div class="table-wrap"><table style="min-width:700px">
    <thead><tr><th>Mahasiswa</th><th>Divisi</th><th class="num">Kehadiran</th><th class="num">Hadir / efektif</th><th class="num">Nilai</th><th class="num">Logbook disetujui</th><th class="num">Jam kerja</th><th></th></tr></thead><tbody>
    <?php foreach ($rows as $m): $rk = rekap_kehadiran($m); $nl = rata_penilaian((int)$m['id']); ?>
      <tr><td class="name-cell"><b><?= e($m['nama']) ?></b><small><?= e($m['username']) ?></small></td>
        <td><?= e($m['divisi_nama'] ?: '-') ?></td>
        <td class="num"><?= e(rtrim(rtrim(number_format($rk['persen'], 1, ',', ''), '0'), ',')) ?>%</td>
        <td class="num"><?= (int)$rk['hadir'] ?> / <?= (int)$rk['efektif'] ?></td>
        <td class="num"><?= $nl ? number_format($nl['total'], 2, ',', '') : '-' ?></td>
        <td class="num"><?= (int)$m['disetujui'] ?></td>
        <td class="num"><?= e(durasi_teks((int)$m['menit'])) ?></td>
        <td class="act"><a class="btn small" href="<?= e(url('admin/transkrip.php?id=' . $m['id'])) ?>">Buka</a></td></tr>
    <?php endforeach; ?></tbody></table></div>
  <?php endif; ?>
</section>
<?php page_end(); ?>
