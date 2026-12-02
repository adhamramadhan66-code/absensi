<?php
require __DIR__ . '/../inc/bootstrap.php';
require __DIR__ . '/../inc/layout.php';
$u = require_login(['admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $aksi = $_POST['aksi'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    if ($aksi === 'tambah') {
        $un = trim((string)($_POST['username'] ?? ''));
        $nama = trim((string)($_POST['nama'] ?? ''));
        $pass = (string)($_POST['password'] ?? '');
        if (!preg_match('/^[A-Za-z0-9._-]{3,40}$/', $un)) flash('bad', 'Username hanya boleh huruf, angka, titik, strip (3 sampai 40 karakter).');
        elseif ($nama === '' || mb_strlen($nama) > 120) flash('bad', 'Nama wajib diisi (maks 120 karakter).');
        elseif (strlen($pass) < 8) flash('bad', 'Password minimal 8 karakter.');
        else {
            try {
                q('INSERT INTO users (role, username, nama, password_hash) VALUES ("mentor",?,?,?)', [$un, $nama, password_hash($pass, PASSWORD_DEFAULT)]);
                flash('ok', "Akun mentor {$nama} dibuat.");
            } catch (PDOException $ex) {
                flash('bad', $ex->getCode() === '23000' ? 'Username sudah dipakai.' : 'Gagal menyimpan akun.');
            }
        }
    } else {
        $s = q('SELECT id, nama FROM users WHERE id = ? AND role = "mentor"', [$id])->fetch();
        if (!$s) flash('bad', 'Akun mentor tidak ditemukan.');
        elseif ($aksi === 'toggle') { q('UPDATE users SET aktif = 1 - aktif WHERE id = ?', [$id]); flash('ok', 'Status ' . $s['nama'] . ' diperbarui.'); }
        elseif ($aksi === 'reset_password') {
            $baru = bin2hex(random_bytes(4));
            q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($baru, PASSWORD_DEFAULT), $id]);
            flash('warn', 'Password baru ' . $s['nama'] . ': ' . $baru . ' (catat sekarang, tidak ditampilkan lagi).');
        }
    }
    redirect('admin/mentor.php');
}

$rows = q('SELECT m.id, m.username, m.nama, m.aktif, (SELECT COUNT(*) FROM users x WHERE x.mentor_id = m.id AND x.role = "mahasiswa") AS jml FROM users m WHERE m.role = "mentor" ORDER BY m.aktif DESC, m.nama')->fetchAll();
page_start(['title' => 'Akun Mentor', 'nav' => 'pengaturan']);
?>
<section class="section">
  <h2>Tambah mentor / dosen pembimbing</h2>
  <form class="form" method="post" style="max-width:720px">
    <?= csrf_field() ?><input type="hidden" name="aksi" value="tambah">
    <div class="grid2">
      <div class="field"><label for="username">Username</label><input type="text" id="username" name="username" maxlength="40" required autocomplete="off"></div>
      <div class="field"><label for="nama">Nama</label><input type="text" id="nama" name="nama" maxlength="120" required></div>
      <div class="field"><label for="password">Password awal</label><input type="password" id="password" name="password" minlength="8" required autocomplete="new-password"></div>
    </div>
    <div><button class="btn" type="submit">Tambah mentor</button></div>
  </form>
</section>

<section class="section">
  <h2>Daftar mentor</h2>
  <?php if (!$rows): ?><p class="empty">Belum ada akun mentor. Buat dulu, lalu tentukan pembimbing tiap mahasiswa di menu Ubah mahasiswa.</p><?php else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>Nama</th><th>Username</th><th>Mahasiswa bimbingan</th><th>Status</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><b><?= e($r['nama']) ?></b></td><td><?= e($r['username']) ?></td><td><?= (int)$r['jml'] ?></td>
        <td><?= chip($r['aktif'] ? 'Aktif' : 'Nonaktif', $r['aktif'] ? 'ok' : 'muted') ?></td>
        <td class="act">
          <form method="post" onsubmit="return confirm(<?= e(json_encode('Reset password ' . $r['nama'] . '?')) ?>)"><?= csrf_field() ?><input type="hidden" name="aksi" value="reset_password"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn small ghost" type="submit">Reset password</button></form>
          <form method="post"><?= csrf_field() ?><input type="hidden" name="aksi" value="toggle"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn small <?= $r['aktif'] ? 'danger' : '' ?>" type="submit"><?= $r['aktif'] ? 'Nonaktifkan' : 'Aktifkan' ?></button></form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>
<?php page_end(); ?>
