<?php
require __DIR__ . '/../inc/bootstrap.php';
require __DIR__ . '/../inc/layout.php';
$u = require_login(['mahasiswa']);
if (empty($u['face_descriptor'])) redirect('mahasiswa/wajah.php'); // belum daftar wajah: scan wajah dulu

$tipe = ($_GET['tipe'] ?? 'masuk') === 'keluar' ? 'keluar' : 'masuk';
$abs = q('SELECT jam_masuk, jam_keluar FROM absensi WHERE user_id = ? AND tanggal = ?', [$u['id'], date('Y-m-d')])->fetch() ?: [];

// Alasan halaman ini belum bisa dipakai
$blok = '';
if (empty($u['face_descriptor'])) $blok = 'Wajah Anda belum didaftarkan.';
elseif (periode_status($u)[0] !== 'Berjalan') $blok = 'Hari ini di luar periode magang Anda.';
elseif ($tipe === 'masuk' && !empty($abs['jam_masuk'])) $blok = 'Anda sudah absen masuk pukul ' . jam($abs['jam_masuk']) . '.';
elseif ($tipe === 'keluar' && empty($abs['jam_masuk'])) $blok = 'Anda belum absen masuk hari ini.';
elseif ($tipe === 'keluar' && !empty($abs['jam_keluar'])) $blok = 'Anda sudah absen keluar pukul ' . jam($abs['jam_keluar']) . '.';

page_start(['title' => 'Absen ' . ucfirst($tipe), 'nav' => 'absen']);
?>
<section class="section">
  <div class="seg" style="margin-bottom:16px">
    <a class="btn <?= $tipe === 'masuk' ? '' : 'ghost' ?>" href="?tipe=masuk">Masuk</a>
    <a class="btn <?= $tipe === 'keluar' ? '' : 'ghost' ?>" href="?tipe=keluar">Keluar</a>
  </div>

<?php if ($blok): ?>
  <div class="alert warn" style="margin:0"><?= e($blok) ?></div>
  <div class="row" style="margin-top:16px">
    <?php if (empty($u['face_descriptor'])): ?><a class="btn" href="<?= e(url('mahasiswa/wajah.php')) ?>">Daftarkan wajah</a><?php endif; ?>
    <a class="btn ghost" href="<?= e(url('mahasiswa/index.php')) ?>">Kembali ke beranda</a>
  </div>
<?php else: ?>
  <div class="cam" id="cam">
    <video id="video" playsinline muted autoplay></video>
    <div class="frame"></div>
    <div class="msg" id="cam-msg">Menyiapkan kamera…</div>
  </div>

  <div class="checks" aria-live="polite">
    <span class="chip" id="chip-cam">Kamera…</span>
    <span class="chip" id="chip-face">Wajah…</span>
    <span class="chip" id="chip-geo">Lokasi…</span>
  </div>

  <div class="geo" aria-live="polite">
    <div class="geo-row"><svg class="i"><use href="#n-pin"/></svg>
      <div><small>Koordinat Anda</small><b id="geo-coord">Menunggu GPS…</b><small id="geo-acc"></small></div></div>
    <div class="geo-row"><svg class="i"><use href="#n-building"/></svg>
      <div><small>Jarak ke kantor</small><b id="geo-jarak">-</b></div></div>
  </div>

  <div id="result" class="alert" hidden role="status"></div>
  <button class="btn block" id="submit" type="button" style="margin-top:16px">Scan wajah &amp; absen <?= e($tipe) ?></button>
  <p class="muted" style="margin:12px 0 0;font-size:14px">Foto bukti, jam, dan koordinat tersimpan di sistem. Kamera dan lokasi harus aktif.</p>
<?php endif; ?>
</section>
<?php
if ($blok) { page_end(); }
else {
    echo '<script>document.body.setAttribute("data-mode","absen");document.body.setAttribute("data-tipe",' . json_encode($tipe) . ');</script>' . "\n";
    echo '<script src="' . e(url('assets/vendor/face-api.js')) . '"></script>' . "\n";
    page_end(['scripts' => ['assets/face.js']]);
}
