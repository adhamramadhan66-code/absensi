<?php
require __DIR__ . '/../inc/bootstrap.php';
require __DIR__ . '/../inc/layout.php';
$u = require_login(['admin']);

$today = date('Y-m-d');
$aktif = (int)q('SELECT COUNT(*) FROM users WHERE role="mahasiswa" AND aktif=1 AND periode_mulai <= ? AND periode_selesai >= ?', [$today, $today])->fetchColumn();
$hadir = (int)q('SELECT COUNT(*) FROM absensi a JOIN users u ON u.id=a.user_id WHERE a.tanggal=? AND a.jam_masuk IS NOT NULL AND u.aktif=1', [$today])->fetchColumn();
$telat_hari = (int)q('SELECT COUNT(*) FROM absensi a JOIN users u ON u.id=a.user_id WHERE a.tanggal=? AND a.jam_masuk IS NOT NULL AND u.aktif=1 AND TIME_TO_SEC(a.jam_masuk) > ?', [$today, batas_masuk_detik()])->fetchColumn();
$pulang = (int)q('SELECT COUNT(*) FROM absensi WHERE tanggal=? AND jam_keluar IS NOT NULL', [$today])->fetchColumn();
$luar = (int)q('SELECT COUNT(*) FROM gate_log g WHERE DATE(g.waktu)=CURDATE() AND g.arah="keluar"
                AND g.id=(SELECT g2.id FROM gate_log g2 WHERE g2.user_id=g.user_id AND DATE(g2.waktu)=CURDATE() ORDER BY g2.waktu DESC, g2.id DESC LIMIT 1)')->fetchColumn();
$logbook_menunggu = (int)q('SELECT COUNT(*) FROM logbook l JOIN users u ON u.id = l.user_id WHERE l.status = "menunggu" AND u.aktif = 1')->fetchColumn();
$tanpa_wajah = (int)q('SELECT COUNT(*) FROM users WHERE role="mahasiswa" AND aktif=1 AND face_descriptor IS NULL')->fetchColumn();

$belum = q('SELECT u.username, u.nama, d.nama AS divisi
            FROM users u LEFT JOIN divisi d ON d.id = u.divisi_id
            LEFT JOIN absensi a ON a.user_id = u.id AND a.tanggal = ?
            WHERE u.role="mahasiswa" AND u.aktif=1 AND u.periode_mulai <= ? AND u.periode_selesai >= ? AND a.jam_masuk IS NULL
            ORDER BY u.nama LIMIT 50', [$today, $today, $today])->fetchAll();

page_start(['title' => 'Dasbor Admin', 'nav' => 'beranda']);
?>
<section class="section">
  <h2><?= e(tgl_id($today)) ?></h2>
  <p class="lead">Ringkasan magang hari ini.</p>
  <div class="stats">
    <div class="stat"><b><?= $aktif ?></b><span>Mahasiswa magang aktif</span></div>
    <div class="stat"><b><?= $hadir ?></b><span>Sudah absen masuk</span></div>
    <div class="stat"><b><?= $telat_hari ?></b><span>Terlambat hari ini</span></div>
    <div class="stat"><b><?= $pulang ?></b><span>Sudah absen keluar</span></div>
    <div class="stat"><b><?= $luar ?></b><span>Sedang di luar (gerbang)</span></div>
  </div>
  <?php if ($logbook_menunggu): ?>
    <div class="banner"><span><?= $logbook_menunggu ?> logbook mahasiswa menunggu review.</span><a class="btn small" href="<?= e(url('admin/logbook.php')) ?>">Review</a></div>
  <?php endif; ?>
  <?php if ($tanpa_wajah): ?>
    <div class="banner"><span><?= $tanpa_wajah ?> mahasiswa aktif belum mendaftarkan wajah.</span><a class="btn small" href="<?= e(url('admin/mahasiswa.php?wajah=belum')) ?>">Lihat</a></div>
  <?php endif; ?>
</section>

<section class="section">
  <h2>Menu</h2>
  <div class="menu">
    <a class="tile" href="<?= e(url('admin/mahasiswa.php')) ?>"><span class="ico t-green"><svg class="i"><use href="#n-users"/></svg></span>Data Mahasiswa</a>
    <a class="tile" href="<?= e(url('admin/mahasiswa_form.php')) ?>"><span class="ico t-orange"><svg class="i"><use href="#n-plus"/></svg></span>Tambah Mahasiswa</a>
    <a class="tile" href="<?= e(url('admin/divisi.php')) ?>"><span class="ico t-aqua"><svg class="i"><use href="#n-layers"/></svg></span>Divisi</a>
    <a class="tile" href="<?= e(url('admin/logbook.php')) ?>"><span class="ico t-green"><svg class="i"><use href="#n-book"/></svg></span>Logbook &amp; Transkrip</a>
    <a class="tile" href="<?= e(url('admin/satpam.php')) ?>"><span class="ico t-indigo"><svg class="i"><use href="#n-guard"/></svg></span>Akun Satpam</a>
    <a class="tile" href="<?= e(url('admin/ranking.php')) ?>"><span class="ico t-orange"><svg class="i"><use href="#n-trophy"/></svg></span>Ranking &amp; Ketepatan</a>
    <a class="tile" href="<?= e(url('admin/izin.php')) ?>"><span class="ico t-aqua"><svg class="i"><use href="#n-list"/></svg></span>Izin, Sakit &amp; Libur</a>
    <a class="tile" href="<?= e(url('admin/rekap.php')) ?>"><span class="ico t-green"><svg class="i"><use href="#n-chart"/></svg></span>Rekap Absensi</a>
    <a class="tile" href="<?= e(url('satpam/riwayat.php')) ?>"><span class="ico t-orange"><svg class="i"><use href="#n-door"/></svg></span>Log Gerbang</a>
  </div>
</section>

<section class="section">
  <h2>Belum absen masuk hari ini</h2>
  <?php if (!$belum): ?><p class="empty">Semua mahasiswa aktif sudah absen masuk.</p><?php else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>NIM</th><th>Nama</th><th>Divisi</th></tr></thead>
    <tbody>
    <?php foreach ($belum as $b): ?>
      <tr><td class="num"><?= e($b['username']) ?></td><td><?= e($b['nama']) ?></td><td><?= e($b['divisi'] ?: '-') ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>
<?php page_end(); ?>
