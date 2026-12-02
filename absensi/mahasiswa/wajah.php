<?php
require __DIR__ . '/../inc/bootstrap.php';
require __DIR__ . '/../inc/layout.php';
$u = require_login(['mahasiswa']);
$sudah = !empty($u['face_descriptor']);

page_start(['title' => 'Data Wajah', 'nav' => 'beranda']);
?>
<section class="section">
<?php if ($sudah): ?>
  <h2>Wajah sudah terdaftar</h2>
  <p class="lead">Terakhir diperbarui <?= e($u['face_updated_at'] ? date('d/m/Y H:i', strtotime($u['face_updated_at'])) : '-') ?>. Untuk mendaftar ulang (misalnya wajah tidak lagi dikenali), minta admin mereset data wajah Anda.</p>
  <a class="btn" href="<?= e(url('mahasiswa/index.php')) ?>">Kembali ke beranda</a>
<?php else: ?>
  <h2>Daftarkan wajah</h2>
  <p class="lead">Scan wajah dulu sebelum bisa absen. Setelah wajah terdaftar, tombol Absen Masuk dan Absen Keluar akan muncul. Lakukan sekali. Lepas masker dan kacamata gelap, cari tempat yang terang, lalu hadapkan wajah ke kamera. Sistem merekam 4 sampel berurutan.</p>
  <div class="cam" id="cam">
    <video id="video" playsinline muted autoplay></video>
    <div class="frame"></div>
    <div class="msg" id="cam-msg">Menyiapkan kamera…</div>
  </div>
  <div class="checks" aria-live="polite">
    <span class="chip" id="chip-cam">Kamera…</span>
    <span class="chip" id="chip-face">Wajah…</span>
  </div>
  <div id="result" class="alert" hidden role="status"></div>
  <button class="btn block" id="submit" type="button" style="margin-top:16px">Mulai rekam wajah</button>
<?php endif; ?>
</section>
<?php
if ($sudah) { page_end(); }
else {
    echo '<script>document.body.setAttribute("data-mode","enroll");</script>' . "\n";
    echo '<script src="' . e(url('assets/vendor/face-api.js')) . '"></script>' . "\n";
    page_end(['scripts' => ['assets/face.js']]);
}
