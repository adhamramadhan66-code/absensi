<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';
$u = require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $lama = (string)($_POST['lama'] ?? '');
    $baru = (string)($_POST['baru'] ?? '');
    $ulang = (string)($_POST['ulang'] ?? '');
    if (!password_verify($lama, $u['password_hash'])) {
        flash('bad', 'Password lama tidak cocok.');
    } elseif (strlen($baru) < 8) {
        flash('bad', 'Password baru minimal 8 karakter.');
    } elseif ($baru !== $ulang) {
        flash('bad', 'Ulangi password baru dengan isian yang sama.');
    } else {
        if ($u['role'] === 'mahasiswa') set_password_mhs((int)$u['id'], $baru);
        else q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($baru, PASSWORD_DEFAULT), $u['id']]);
        flash('ok', 'Password berhasil diganti.');
    }
    redirect('akun.php');
}

page_start(['title' => 'Akun', 'nav' => 'akun']);
?>
<section class="section">
  <h2>Data akun</h2>
  <p class="lead"><?= $u['role'] === 'mahasiswa' ? 'Hubungi admin bila data di bawah perlu diperbaiki.' : 'Akun ' . e($u['role']) . '.' ?></p>
  <div class="table-wrap"><table style="min-width:0">
    <tr><th><?= $u['role'] === 'mahasiswa' ? 'NIM' : 'Username' ?></th><td><?= e($u['username']) ?></td></tr>
    <tr><th>Nama</th><td><?= e($u['nama']) ?></td></tr>
    <?php if ($u['role'] === 'mahasiswa'): ?>
    <tr><th>Kampus</th><td><?= e($u['kampus'] ?: '-') ?></td></tr>
    <tr><th>Prodi</th><td><?= e($u['prodi'] ?: '-') ?></td></tr>
    <tr><th>Divisi</th><td><?= e($u['divisi_nama'] ?: '-') ?></td></tr>
    <tr><th>Periode magang</th><td><?= $u['periode_mulai'] ? e(tgl_id($u['periode_mulai'], true)) . ' s.d. ' . e(tgl_id($u['periode_selesai'], true)) : '-' ?></td></tr>
    <?php endif; ?>
  </table></div>
</section>

<section class="section">
  <h2>Ganti password</h2>
  <p class="lead">Gunakan minimal 8 karakter.</p>
  <form class="form" method="post" style="max-width:420px">
    <?= csrf_field() ?>
    <div class="field"><label for="lama">Password lama</label><input type="password" data-pw-input id="lama" name="lama" autocomplete="current-password" required></div>
    <div class="field"><label for="baru">Password baru</label><input type="password" data-pw-input id="baru" name="baru" autocomplete="new-password" minlength="8" required></div>
    <div class="field"><label for="ulang">Ulangi password baru</label><input type="password" data-pw-input id="ulang" name="ulang" autocomplete="new-password" minlength="8" required></div>
    <label class="check" for="show-pw-akun"><input type="checkbox" id="show-pw-akun" data-show-pw-form> Tampilkan password</label>
    <button class="btn" type="submit">Simpan password</button>
  </form>
</section>
<?php page_end(); ?>
