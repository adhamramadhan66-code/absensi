<?php
require __DIR__ . '/../inc/bootstrap.php';
require __DIR__ . '/../inc/layout.php';
$u = require_login(['mahasiswa']);

$bulanan = ($_GET['periode'] ?? '') === 'bulan';
$bulan = $bulanan ? date('Y-m') : '';
$semua = ranking($bulan);
$saya = null;
foreach ($semua as $r) if ((int)$r['id'] === (int)$u['id']) { $saya = $r; break; }
$top = array_slice($semua, 0, 10);
$di_top = $saya && $saya['rank'] <= 10 && in_array($saya['id'], array_column($top, 'id'));

page_start(['title' => 'Ranking Magang', 'nav' => 'ranking']);
$baris = function (array $r) use ($u) {
    $me = (int)$r['id'] === (int)$u['id'];
    $cls = $r['rank'] <= 3 ? ' r' . $r['rank'] : '';
    echo '<li class="' . ($me ? 'me' : '') . '"><span class="no' . $cls . '">' . (int)$r['rank'] . '</span>'
       . '<span class="nm"><b>' . e($r['nama']) . ($me ? ' (Anda)' : '') . '</b><small>' . e($r['divisi'] ?: 'Tanpa divisi') . ' · ' . $r['tepat'] . ' tepat, ' . $r['telat'] . ' telat' . ($r['alpa'] ? ', ' . $r['alpa'] . ' alpa' : '') . '</small></span>'
       . '<span class="pt">' . $r['poin'] . ' <small>poin</small></span></li>';
};
?>
<section class="section">
  <div class="seg-links" role="group" aria-label="Periode ranking">
    <a href="<?= e(url('mahasiswa/ranking.php')) ?>" <?= !$bulanan ? 'aria-current="true"' : '' ?>>Semua waktu</a>
    <a href="<?= e(url('mahasiswa/ranking.php?periode=bulan')) ?>" <?= $bulanan ? 'aria-current="true"' : '' ?>>Bulan ini</a>
  </div>
  <?php if ($saya): ?>
  <div class="poin-hero">
    <div class="big"><b><?= $saya['poin'] ?></b><span>Poin Anda</span></div>
    <div class="big"><b>#<?= $saya['rank'] ?></b><span>Peringkat dari <?= count($semua) ?></span></div>
  </div>
  <div class="stats" style="margin-top:12px">
    <div class="stat"><b><?= $saya['tepat'] ?></b><span>Hari tepat waktu</span></div>
    <div class="stat"><b><?= $saya['telat'] ?></b><span>Hari terlambat</span></div>
    <div class="stat"><b><?= $saya['menit_telat'] ?></b><span>Total menit terlambat</span></div>
    <div class="stat"><b><?= $saya['izin'] + $saya['sakit'] ?></b><span>Izin / sakit</span></div>
    <div class="stat"><b><?= $saya['alpa'] ?></b><span>Alpa</span></div>
  </div>
  <?php endif; ?>
</section>

<section class="section">
  <h2>Papan peringkat <?= $bulanan ? e(BULAN[(int)date('n')] . ' ' . date('Y')) : '' ?></h2>
  <?php if (!$top): ?><p class="empty">Belum ada data.</p><?php else: ?>
  <ol class="board">
    <?php foreach ($top as $r) $baris($r); ?>
    <?php if ($saya && !$di_top): ?><li class="gap" aria-hidden="true" style="border:0;justify-content:center;padding:0">&hellip;</li><?php $baris($saya); endif; ?>
  </ol>
  <?php endif; ?>
</section>

<section class="section">
  <h2>Cara hitung poin</h2>
  <div class="table-wrap"><table style="min-width:0">
    <tr><th>Absen tepat waktu</th><td><span class="poin-plus">+<?= (int)cfg('poin_tepat', 10) ?> poin</span> (absen masuk paling lambat pukul <?= e(gmdate('H:i', batas_masuk_detik())) ?>)</td></tr>
    <tr><th>Terlambat</th><td><span class="poin-minus">&minus;<?= (int)cfg('poin_per_menit', 1) ?> poin</span> untuk setiap menit setelah pukul <?= e(gmdate('H:i', batas_masuk_detik())) ?></td></tr>
    <tr><th>Izin / sakit</th><td>0 poin (dicatat admin, tidak dihitung alpa)</td></tr>
    <tr><th>Alpa</th><td><span class="poin-minus">&minus;<?= (int)cfg('poin_alpa', 15) ?> poin</span> untuk setiap hari kerja tanpa absen dan tanpa izin/sakit (Sabtu, Minggu, dan hari libur tidak dihitung)</td></tr>
  </table></div>
</section>
<?php page_end(); ?>
