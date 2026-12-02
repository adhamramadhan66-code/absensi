<?php
require __DIR__ . '/../inc/bootstrap.php';
require __DIR__ . '/../inc/layout.php';
$u = require_login(['mahasiswa']);

$today = date('Y-m-d');
$abs = q('SELECT * FROM absensi WHERE user_id = ? AND tanggal = ?', [$u['id'], $today])->fetch() ?: [];
$has_face = !empty($u['face_descriptor']);
// Akun baru: wajib scan wajah dulu. Tombol absen baru muncul setelah wajah terdaftar.
if (!$has_face) redirect('mahasiswa/wajah.php');
[$p_label, $p_kind] = periode_status($u);
[$st_label, $st_kind] = status_masuk($abs['jam_masuk'] ?? null);

$sisa = null;
if (!empty($u['periode_selesai']) && $today <= $u['periode_selesai']) {
    $sisa = (int)((strtotime($u['periode_selesai']) - strtotime($today)) / 86400);
}

$last_gate = q('SELECT arah, waktu, keperluan FROM gate_log WHERE user_id = ? ORDER BY waktu DESC, id DESC LIMIT 1', [$u['id']])->fetch();

$rk = ranking();
$saya = null;
foreach ($rk as $r) if ((int)$r['id'] === (int)$u['id']) { $saya = $r; break; }

page_start(['title' => '', 'nav' => 'beranda', 'hero' => true]);
?>
    <section class="hero" aria-labelledby="hari">
      <div class="hero-head">
        <div><small>Absensi Hari Ini</small><strong id="hari"><?= e(tgl_id($today, true)) ?></strong></div>
        <?= chip($p_label === 'Berjalan' ? 'Magang berjalan' : 'Magang: ' . $p_label, $p_kind) ?>
      </div>
      <div class="punch">
        <div>
          <label>Masuk</label>
          <div class="time <?= empty($abs['jam_masuk']) ? 'empty' : '' ?>"><?= e(jam($abs['jam_masuk'] ?? null)) ?></div>
          <div><?= chip($st_label, $st_kind) ?></div>
        </div>
        <div>
          <label>Keluar</label>
          <div class="time <?= empty($abs['jam_keluar']) ? 'empty' : '' ?>"><?= e(jam($abs['jam_keluar'] ?? null)) ?></div>
          <div><?php
            if (!empty($abs['jam_keluar'])) echo chip(substr($abs['jam_keluar'], 0, 5) < cfg('jam_pulang') ? 'Pulang cepat' : 'Selesai', substr($abs['jam_keluar'], 0, 5) < cfg('jam_pulang') ? 'warn' : 'ok');
            else echo chip(!empty($abs['jam_masuk']) ? 'Belum pulang' : '-', 'muted');
          ?></div>
        </div>
      </div>
      <div class="punch-actions">
        <?php if (empty($abs['jam_masuk'])): ?>
          <a class="btn" href="<?= e(url('mahasiswa/absen.php?tipe=masuk')) ?>"><svg class="i"><use href="#n-cam"/></svg>Absen Masuk</a>
          <span class="btn ghost disabled">Absen Keluar</span>
        <?php elseif (empty($abs['jam_keluar'])): ?>
          <span class="btn ghost disabled">Sudah masuk</span>
          <a class="btn" href="<?= e(url('mahasiswa/absen.php?tipe=keluar')) ?>"><svg class="i"><use href="#n-cam"/></svg>Absen Keluar</a>
        <?php else: ?>
          <span class="btn ghost disabled">Masuk selesai</span><span class="btn ghost disabled">Keluar selesai</span>
        <?php endif; ?>
      </div>
    </section>
<?php band_end(); ?>

<?php if ($saya): ?>
<a class="section" href="<?= e(url('mahasiswa/ranking.php')) ?>" style="display:block;text-decoration:none;color:inherit">
  <h2>Poin &amp; Ranking</h2>
  <div class="poin-hero">
    <div class="big"><b><?= $saya['poin'] ?></b><span>Poin Anda</span></div>
    <div class="big"><b>#<?= $saya['rank'] ?></b><span>dari <?= count($rk) ?> mahasiswa</span></div>
  </div>
</a>
<?php endif; ?>

<section class="section">
  <h2>Menu</h2>
  <p class="lead">Absen masuk dan keluar masing-masing wajib scan wajah dan menyalakan lokasi.</p>
  <div class="menu">
    <a class="tile" href="<?= e(url('mahasiswa/absen.php?tipe=masuk')) ?>"><span class="ico t-green"><svg class="i"><use href="#n-cam"/></svg></span>Absen Masuk</a>
    <a class="tile" href="<?= e(url('mahasiswa/absen.php?tipe=keluar')) ?>"><span class="ico t-orange"><svg class="i"><use href="#n-exit"/></svg></span>Absen Keluar</a>
    <a class="tile" href="<?= e(url('mahasiswa/logbook.php')) ?>"><span class="ico t-green"><svg class="i"><use href="#n-book"/></svg></span>Logbook Harian</a>
    <a class="tile" href="<?= e(url('mahasiswa/transkrip.php')) ?>"><span class="ico t-indigo"><svg class="i"><use href="#n-chart"/></svg></span>Transkrip</a>
    <a class="tile" href="<?= e(url('mahasiswa/ranking.php')) ?>"><span class="ico t-orange"><svg class="i"><use href="#n-trophy"/></svg></span>Ranking</a>
    <a class="tile" href="<?= e(url('mahasiswa/riwayat.php')) ?>"><span class="ico t-green"><svg class="i"><use href="#n-list"/></svg></span>Riwayat Absensi</a>
    <a class="tile" href="<?= e(url('mahasiswa/riwayat.php#gerbang')) ?>"><span class="ico t-indigo"><svg class="i"><use href="#n-door"/></svg></span>Log Gerbang</a>
    <a class="tile" href="<?= e(url('mahasiswa/wajah.php')) ?>"><span class="ico t-aqua"><svg class="i"><use href="#n-face"/></svg></span>Data Wajah</a>
    <a class="tile" href="<?= e(url('akun.php')) ?>"><span class="ico t-orange"><svg class="i"><use href="#n-lock"/></svg></span>Akun &amp; Password</a>
  </div>
</section>

<section class="section">
  <h2>Info Magang</h2>
  <div class="table-wrap"><table style="min-width:0">
    <tr><th>Divisi</th><td><?= e($u['divisi_nama'] ?: 'Belum ditempatkan') ?></td></tr>
    <tr><th>Periode</th><td><?= $u['periode_mulai'] ? e(tgl_id($u['periode_mulai'], true)) . ' s.d. ' . e(tgl_id($u['periode_selesai'], true)) : '-' ?></td></tr>
    <?php if ($sisa !== null): ?><tr><th>Sisa waktu</th><td><?= $sisa ?> hari</td></tr><?php endif; ?>
    <tr><th>Jam masuk</th><td><?= e(cfg('jam_masuk')) ?> (toleransi <?= (int)cfg('toleransi_menit') ?> menit) · pulang mulai <?= e(cfg('jam_pulang')) ?></td></tr>
    <tr><th>Status gerbang</th><td><?= $last_gate ? e(ucfirst($last_gate['arah'])) . ' pukul ' . e(substr($last_gate['waktu'], 11, 5)) . ($last_gate['keperluan'] ? ' · ' . e($last_gate['keperluan']) : '') : 'Belum ada catatan' ?></td></tr>
  </table></div>
</section>
<?php page_end(); ?>
