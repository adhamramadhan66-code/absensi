<?php
require __DIR__ . '/../inc/bootstrap.php';
require __DIR__ . '/../inc/layout.php';
$u = require_login(['admin']);

$today = date('Y-m-d');
$bulan = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $_GET['bulan'] ?? '') ? $_GET['bulan'] : '';
$divisi = (int)($_GET['divisi'] ?? 0);
$daftar_divisi = q('SELECT id, nama FROM divisi ORDER BY nama')->fetchAll();
$rank = ranking($bulan, $divisi);

// Pemantauan hari ini
$hari = q('SELECT u.id, u.username, u.nama, d.nama AS divisi, a.jam_masuk
           FROM users u LEFT JOIN divisi d ON d.id = u.divisi_id
           LEFT JOIN absensi a ON a.user_id = u.id AND a.tanggal = ?
           WHERE u.role = "mahasiswa" AND u.aktif = 1 AND u.periode_mulai <= ? AND u.periode_selesai >= ?' . ($divisi ? ' AND u.divisi_id = ?' : '') . '
           ORDER BY a.jam_masuk, u.nama', array_merge([$today, $today, $today], $divisi ? [$divisi] : []))->fetchAll();
$izin_h = array_column(q('SELECT user_id, jenis FROM izin WHERE tanggal = ?', [$today])->fetchAll(), 'jenis', 'user_id');
$tepat_h = $telat_h = $belum_h = $izin_list = [];
foreach ($hari as $h) {
    if (!$h['jam_masuk'] && isset($izin_h[$h['id']])) $izin_list[] = $h['nama'] . ' (' . $izin_h[$h['id']] . ')';
    elseif (!$h['jam_masuk']) $belum_h[] = $h;
    elseif (menit_telat($h['jam_masuk']) > 0) $telat_h[] = $h;
    else $tepat_h[] = $h;
}

page_start(['title' => 'Ranking & Ketepatan', 'nav' => 'mahasiswa']);
?>
<section class="section">
  <h2><?= e(tgl_id($today)) ?></h2>
  <p class="lead">Batas tepat waktu pukul <?= e(gmdate('H:i', batas_masuk_detik())) ?>.</p>
  <div class="stats">
    <div class="stat"><b><?= count($tepat_h) ?></b><span>Tepat waktu</span></div>
    <div class="stat"><b><?= count($telat_h) ?></b><span>Terlambat</span></div>
    <div class="stat"><b><?= count($belum_h) ?></b><span>Belum absen</span></div>
    <div class="stat"><b><?= count($izin_list) ?></b><span>Izin / sakit</span></div>
  </div>
</section>

<section class="section">
  <h2>Terlambat hari ini</h2>
  <?php if (!$telat_h): ?><p class="empty">Tidak ada yang terlambat.</p><?php else: ?>
  <div class="table-wrap"><table style="min-width:520px">
    <thead><tr><th>NIM</th><th>Nama</th><th>Divisi</th><th>Masuk</th><th>Terlambat</th><th>Poin</th></tr></thead><tbody>
    <?php foreach ($telat_h as $h): ?>
      <tr><td class="num"><?= e($h['username']) ?></td><td><?= e($h['nama']) ?></td><td><?= e($h['divisi'] ?: '-') ?></td><td class="num"><?= e(jam($h['jam_masuk'])) ?></td>
          <td><?= chip(menit_telat($h['jam_masuk']) . ' menit', 'warn') ?></td><td class="poin-minus"><?= poin_hari($h['jam_masuk']) ?></td></tr>
    <?php endforeach; ?></tbody></table></div>
  <?php endif; ?>
</section>

<section class="section">
  <h2>Tepat waktu hari ini</h2>
  <?php if (!$tepat_h): ?><p class="empty">Belum ada yang absen tepat waktu.</p><?php else: ?>
  <div class="table-wrap"><table style="min-width:420px">
    <thead><tr><th>NIM</th><th>Nama</th><th>Divisi</th><th>Masuk</th><th>Poin</th></tr></thead><tbody>
    <?php foreach ($tepat_h as $h): ?>
      <tr><td class="num"><?= e($h['username']) ?></td><td><?= e($h['nama']) ?></td><td><?= e($h['divisi'] ?: '-') ?></td><td class="num"><?= e(jam($h['jam_masuk'])) ?></td><td class="poin-plus">+<?= poin_hari($h['jam_masuk']) ?></td></tr>
    <?php endforeach; ?></tbody></table></div>
  <?php endif; ?>
  <?php if ($belum_h): ?><p class="lead" style="margin-top:14px">Belum absen: <?= e(implode(', ', array_map(fn($h) => $h['nama'], $belum_h))) ?></p><?php endif; ?>
  <?php if ($izin_list): ?><p class="lead" style="margin-top:8px">Izin / sakit: <?= e(implode(', ', $izin_list)) ?></p><?php endif; ?>
</section>

<section class="section">
  <h2>Ranking poin</h2>
  <form class="filters" method="get">
    <div class="field"><label for="bulan">Bulan</label><input type="month" id="bulan" name="bulan" value="<?= e($bulan) ?>"><small>Kosongkan untuk semua waktu.</small></div>
    <div class="field"><label for="divisi">Divisi</label>
      <select id="divisi" name="divisi"><option value="0">Semua divisi</option>
        <?php foreach ($daftar_divisi as $d): ?><option value="<?= (int)$d['id'] ?>" <?= $divisi === (int)$d['id'] ? 'selected' : '' ?>><?= e($d['nama']) ?></option><?php endforeach; ?>
      </select></div>
    <button class="btn" type="submit">Tampilkan</button>
  </form>
  <?php if (!$rank): ?><p class="empty">Belum ada data.</p><?php else: ?>
  <div class="table-wrap"><table style="min-width:900px">
    <thead><tr><th>#</th><th>Mahasiswa</th><th>Divisi</th><th class="num">Hadir</th><th class="num">Tepat</th><th class="num">Terlambat</th><th class="num">Menit telat</th><th class="num">Izin</th><th class="num">Sakit</th><th class="num">Alpa</th><th class="num">Poin</th></tr></thead><tbody>
    <?php foreach ($rank as $r): ?>
      <tr><td class="num"><b><?= (int)$r['rank'] ?></b></td>
        <td class="name-cell"><b><?= e($r['nama']) ?></b><small><?= e($r['username']) ?></small></td>
        <td><?= e($r['divisi'] ?: '-') ?></td>
        <td class="num"><?= $r['hadir'] ?></td><td class="num"><?= $r['tepat'] ?></td><td class="num"><?= $r['telat'] ?></td><td class="num"><?= $r['menit_telat'] ?></td><td class="num"><?= $r['izin'] ?></td><td class="num"><?= $r['sakit'] ?></td><td class="num"><?= $r['alpa'] ? '<span class="poin-minus">' . $r['alpa'] . '</span>' : 0 ?></td>
        <td class="num"><b class="<?= $r['poin'] < 0 ? 'poin-minus' : '' ?>"><?= $r['poin'] ?></b></td></tr>
    <?php endforeach; ?></tbody></table></div>
  <?php endif; ?>
</section>
<?php page_end(); ?>
