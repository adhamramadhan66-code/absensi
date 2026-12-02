<?php
require __DIR__ . '/../inc/bootstrap.php';
require __DIR__ . '/../inc/layout.php';
$u = require_login(['admin']);

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$m = $id ? q('SELECT * FROM users WHERE id = ? AND role = "mahasiswa"', [$id])->fetch() : null;
if ($id && !$m) { flash('bad', 'Mahasiswa tidak ditemukan.'); redirect('admin/mahasiswa.php'); }

$f = $m ?: ['username' => '', 'email' => '', 'nama' => '', 'kampus' => '', 'prodi' => '', 'divisi_id' => null, 'periode_mulai' => '', 'periode_selesai' => ''];
$err = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    foreach (['username', 'email', 'nama', 'kampus', 'prodi', 'periode_mulai', 'periode_selesai'] as $k) $f[$k] = trim((string)($_POST[$k] ?? ''));
    $f['divisi_id'] = (int)($_POST['divisi_id'] ?? 0) ?: null;
    $f['email'] = strtolower($f['email']);
    $pass = (string)($_POST['password'] ?? '');

    if (!preg_match('/^[A-Za-z0-9._-]{3,40}$/', $f['username'])) $err[] = 'NIM hanya boleh huruf, angka, titik, strip (3 sampai 40 karakter).';
    if ($f['email'] !== '' && (!filter_var($f['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($f['email']) > 120)) $err[] = 'Format email tidak valid.';
    if ($f['nama'] === '' || mb_strlen($f['nama']) > 120) $err[] = 'Nama wajib diisi (maks 120 karakter).';
    if (mb_strlen($f['kampus']) > 120 || mb_strlen($f['prodi']) > 120) $err[] = 'Kampus dan prodi maksimal 120 karakter.';
    $dateok = fn($d) => (bool)preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && strtotime($d) !== false;
    if (!$dateok($f['periode_mulai']) || !$dateok($f['periode_selesai'])) $err[] = 'Tanggal mulai dan selesai magang wajib diisi.';
    elseif ($f['periode_selesai'] < $f['periode_mulai']) $err[] = 'Tanggal selesai tidak boleh sebelum tanggal mulai.';
    if (!$m && strlen($pass) < 8) $err[] = 'Password awal minimal 8 karakter.';
    if ($m && $pass !== '' && strlen($pass) < 8) $err[] = 'Password baru minimal 8 karakter.';
    if ($f['divisi_id'] && !q('SELECT 1 FROM divisi WHERE id = ?', [$f['divisi_id']])->fetch()) $err[] = 'Divisi tidak valid.';

    if (!$err) {
        try {
            if ($m) {
                q('UPDATE users SET username=?, email=?, nama=?, kampus=?, prodi=?, divisi_id=?, periode_mulai=?, periode_selesai=? WHERE id=?',
                    [$f['username'], $f['email'] ?: null, $f['nama'], $f['kampus'] ?: null, $f['prodi'] ?: null, $f['divisi_id'], $f['periode_mulai'], $f['periode_selesai'], $m['id']]);
                if ($pass !== '') set_password_mhs((int)$m['id'], $pass);
                flash('ok', 'Data ' . $f['nama'] . ' diperbarui.');
            } else {
                q('INSERT INTO users (role, username, email, nama, password_hash, password_enc, kampus, prodi, divisi_id, periode_mulai, periode_selesai) VALUES ("mahasiswa",?,?,?,?,?,?,?,?,?,?)',
                    [$f['username'], $f['email'] ?: null, $f['nama'], password_hash($pass, PASSWORD_DEFAULT), pw_encrypt($pass), $f['kampus'] ?: null, $f['prodi'] ?: null, $f['divisi_id'], $f['periode_mulai'], $f['periode_selesai']]);
                flash('ok', $f['nama'] . ' ditambahkan. Minta mahasiswa login lalu mendaftarkan wajah.');
            }
            redirect('admin/mahasiswa.php');
        } catch (PDOException $ex) {
            if ($ex->getCode() !== '23000') { $err[] = 'Gagal menyimpan data.'; }
            else {
                // Beri tahu siapa yang memegang NIM / email itu, supaya admin tahu harus apa.
                $lain = q('SELECT id, nama, role, aktif, username FROM users WHERE (username = ? OR (? <> "" AND email = ?)) AND id <> ? LIMIT 1',
                          [$f['username'], $f['email'], $f['email'], $m['id'] ?? 0])->fetch();
                if (!$lain) $err[] = 'NIM atau email sudah dipakai akun lain.';
                elseif ($lain['role'] !== 'mahasiswa') $err[] = 'NIM / email itu dipakai akun ' . $lain['role'] . ' (' . $lain['nama'] . ').';
                else $err[] = 'NIM / email itu masih dipakai ' . $lain['nama'] . ($lain['aktif'] ? '.' : ' (akun nonaktif). Akun nonaktif tidak muncul di daftar bawaan. Buka Data Mahasiswa dengan filter Status "Semua", lalu tekan Hapus pada akun itu agar NIM bisa dipakai lagi.');
            }
        }
    }
}

$divisi = q('SELECT id, nama, aktif FROM divisi WHERE aktif = 1 OR id = ? ORDER BY nama', [(int)$f['divisi_id']])->fetchAll();
page_start(['title' => $m ? 'Ubah Mahasiswa' : 'Tambah Mahasiswa', 'nav' => 'mahasiswa']);
?>
<section class="section">
  <?php foreach ($err as $x): ?><div class="alert bad" style="margin:0 0 12px" role="alert"><?= e($x) ?></div><?php endforeach; ?>
  <form class="form" method="post" style="max-width:720px">
    <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$id ?>">
    <div class="grid2">
      <div class="field"><label for="username">NIM</label><input type="text" id="username" name="username" value="<?= e($f['username']) ?>" required maxlength="40" autocomplete="off"></div>
      <div class="field"><label for="email">Email (Gmail)</label><input type="text" inputmode="email" id="email" name="email" value="<?= e($f['email']) ?>" maxlength="120" autocomplete="off" placeholder="nama@gmail.com"><small>Opsional. Bisa dipakai untuk login selain NIM.</small></div>
      <div class="field"><label for="nama">Nama lengkap</label><input type="text" id="nama" name="nama" value="<?= e($f['nama']) ?>" required maxlength="120"></div>
      <div class="field"><label for="kampus">Kampus</label><input type="text" id="kampus" name="kampus" value="<?= e($f['kampus']) ?>" maxlength="120"></div>
      <div class="field"><label for="prodi">Program studi</label><input type="text" id="prodi" name="prodi" value="<?= e($f['prodi']) ?>" maxlength="120"></div>
      <div class="field"><label for="divisi_id">Divisi penempatan</label>
        <select id="divisi_id" name="divisi_id"><option value="0">Belum ditempatkan</option>
          <?php foreach ($divisi as $d): ?><option value="<?= (int)$d['id'] ?>" <?= (int)$f['divisi_id'] === (int)$d['id'] ? 'selected' : '' ?>><?= e($d['nama']) ?><?= $d['aktif'] ? '' : ' (nonaktif)' ?></option><?php endforeach; ?>
        </select></div>
      <div class="field"><label for="periode_mulai">Magang mulai</label><input type="date" id="periode_mulai" name="periode_mulai" value="<?= e($f['periode_mulai']) ?>" required></div>
      <div class="field"><label for="periode_selesai">Magang selesai</label><input type="date" id="periode_selesai" name="periode_selesai" value="<?= e($f['periode_selesai']) ?>" required></div>
    </div>
    <div class="field"><label for="password"><?= $m ? 'Password baru (kosongkan jika tidak diganti)' : 'Password awal' ?></label>
      <input type="password" id="password" name="password" data-pw-input minlength="8" autocomplete="new-password" <?= $m ? '' : 'required' ?>>
      <label class="check" for="show-pw"><input type="checkbox" id="show-pw" data-show-pw> Tampilkan password</label>
      <small>Minimal 8 karakter. Admin bisa melihat password ini lagi di Data Mahasiswa.</small></div>
    <div class="row"><button class="btn" type="submit">Simpan</button><a class="btn ghost" href="<?= e(url('admin/mahasiswa.php')) ?>">Batal</a></div>
  </form>
</section>
<?php page_end(); ?>
