<?php
require __DIR__ . '/../inc/bootstrap.php';
require __DIR__ . '/../inc/layout.php';
$u = require_login(['admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $aksi = $_POST['aksi'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    $m = q('SELECT id, nama FROM users WHERE id = ? AND role = "mahasiswa"', [$id])->fetch();

    if (!$m) {
        flash('bad', 'Mahasiswa tidak ditemukan.');
    } elseif ($aksi === 'toggle') {
        q('UPDATE users SET aktif = 1 - aktif WHERE id = ?', [$id]);
        flash('ok', 'Status ' . $m['nama'] . ' diperbarui.');
    } elseif ($aksi === 'reset_wajah') {
        q('UPDATE users SET face_descriptor = NULL, face_updated_at = NULL WHERE id = ?', [$id]);
        flash('ok', 'Data wajah ' . $m['nama'] . ' dihapus. Mahasiswa perlu mendaftarkan wajah lagi.');
    } elseif ($aksi === 'reset_password') {
        $baru = bin2hex(random_bytes(4));
        set_password_mhs($id, $baru);
        flash('warn', 'Password baru ' . $m['nama'] . ': ' . $baru . ' (juga bisa dilihat di kolom Akun login).');
    } elseif ($aksi === 'hapus') {
        // Hapus permanen: absensi dan log gerbang ikut terhapus (ON DELETE CASCADE), NIM bisa dipakai lagi.
        hapus_foto_user($id);
        q('DELETE FROM users WHERE id = ? AND role = "mahasiswa"', [$id]);
        flash('ok', $m['nama'] . ' dihapus permanen. NIM-nya bisa dipakai lagi.');
    }
    redirect('admin/mahasiswa.php' . (!empty($_POST['kembali']) ? '?' . $_POST['kembali'] : ''));
}

$cari   = trim((string)($_GET['q'] ?? ''));
$divisi = (int)($_GET['divisi'] ?? 0);
$status = in_array($_GET['status'] ?? 'aktif', ['aktif', 'nonaktif', 'semua'], true) ? ($_GET['status'] ?? 'aktif') : 'aktif';
$wajah  = ($_GET['wajah'] ?? '') === 'belum';

$where = ['u.role = "mahasiswa"']; $args = [];
if ($cari !== '') { $where[] = '(u.nama LIKE ? OR u.username LIKE ?)'; $args[] = "%$cari%"; $args[] = "%$cari%"; }
if ($divisi)      { $where[] = 'u.divisi_id = ?'; $args[] = $divisi; }
if ($status === 'aktif') $where[] = 'u.aktif = 1';
if ($status === 'nonaktif') $where[] = 'u.aktif = 0';
if ($wajah) $where[] = 'u.face_descriptor IS NULL';

$rows = q('SELECT u.id, u.username, u.email, u.password_enc, u.nama, u.kampus, u.prodi, u.aktif, u.periode_mulai, u.periode_selesai, u.divisi_id,
                  (u.face_descriptor IS NOT NULL) AS punya_wajah, d.nama AS divisi_nama
           FROM users u LEFT JOIN divisi d ON d.id = u.divisi_id
           WHERE ' . implode(' AND ', $where) . ' ORDER BY u.nama LIMIT 500', $args)->fetchAll();
$daftar_divisi = q('SELECT id, nama FROM divisi ORDER BY nama')->fetchAll();
$kembali = http_build_query(array_filter(['q' => $cari, 'divisi' => $divisi ?: null, 'status' => $status, 'wajah' => $wajah ? 'belum' : null]));

$tersembunyi = $status === 'aktif' ? (int)q('SELECT COUNT(*) FROM users WHERE role = "mahasiswa" AND aktif = 0')->fetchColumn() : 0;

page_start(['title' => 'Data Mahasiswa', 'nav' => 'mahasiswa']);
?>
<section class="section">
  <div class="row between" style="margin-bottom:14px">
    <h2 style="margin:0"><?= count($rows) ?> mahasiswa</h2>
    <label class="check" for="show-pw"><input type="checkbox" id="show-pw" data-show-pw> Tampilkan password</label>
  </div>
  <?php if ($tersembunyi): ?>
    <div class="banner" style="margin:0 0 16px"><span><?= $tersembunyi ?> akun nonaktif tidak ditampilkan. NIM mereka masih terpakai sampai akunnya dihapus.</span><a class="btn small" href="<?= e(url('admin/mahasiswa.php?status=nonaktif')) ?>">Lihat</a></div>
  <?php endif; ?>
  <form class="filters" method="get">
    <div class="field"><label for="q">Cari</label><input type="search" id="q" name="q" value="<?= e($cari) ?>" placeholder="Nama atau NIM"></div>
    <div class="field"><label for="divisi">Divisi</label>
      <select id="divisi" name="divisi"><option value="0">Semua divisi</option>
        <?php foreach ($daftar_divisi as $d): ?><option value="<?= (int)$d['id'] ?>" <?= $divisi === (int)$d['id'] ? 'selected' : '' ?>><?= e($d['nama']) ?></option><?php endforeach; ?>
      </select></div>
    <div class="field"><label for="status">Status</label>
      <select id="status" name="status">
        <?php foreach (['aktif' => 'Aktif', 'nonaktif' => 'Nonaktif', 'semua' => 'Semua'] as $k => $v): ?><option value="<?= $k ?>" <?= $status === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?>
      </select></div>
    <div class="field" style="flex:0 0 auto"><label for="wajah" style="display:flex;gap:8px;align-items:center;min-height:46px"><input type="checkbox" id="wajah" name="wajah" value="belum" <?= $wajah ? 'checked' : '' ?>> Belum daftar wajah</label></div>
    <button class="btn" type="submit">Terapkan</button>
  </form>

  <?php if (!$rows): ?><p class="empty">Tidak ada mahasiswa yang cocok dengan filter.</p><?php else: ?>
  <div class="table-wrap"><table style="min-width:980px">
    <thead><tr><th>Mahasiswa</th><th>Akun login</th><th>Divisi</th><th>Periode magang</th><th>Wajah</th><th>Status</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): [$pl, $pk] = periode_status($r); ?>
      <tr>
        <td class="name-cell"><b><?= e($r['nama']) ?></b><small><?= e($r['username']) ?><?= $r['kampus'] ? ' · ' . e($r['kampus']) : '' ?></small></td>
        <td>
          <?php $pw = pw_decrypt($r['password_enc']); ?>
          <div class="cred">
            <div><small>Email</small><?php if ($r['email']): ?><code><?= e($r['email']) ?></code><button type="button" class="copy" data-copy="<?= e($r['email']) ?>">Salin</button><?php else: ?><span class="none">belum diisi</span><?php endif; ?></div>
            <div><small>NIM</small><code><?= e($r['username']) ?></code><button type="button" class="copy" data-copy="<?= e($r['username']) ?>">Salin</button></div>
            <div><small>Password</small><?php if ($pw !== null): ?><code class="pw-mask" data-pw="<?= e($pw) ?>">&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;</code><button type="button" class="copy" data-copy="<?= e($pw) ?>">Salin</button><?php else: ?><span class="none">belum tersimpan, klik Reset password</span><?php endif; ?></div>
          </div>
        </td>
        <td><?= e($r['divisi_nama'] ?: '-') ?></td>
        <td><?= $r['periode_mulai'] ? e(date('d/m/Y', strtotime($r['periode_mulai']))) . ' – ' . e(date('d/m/Y', strtotime($r['periode_selesai']))) : '-' ?><br><?= chip($pl, $pk) ?></td>
        <td><?= chip($r['punya_wajah'] ? 'Terdaftar' : 'Belum', $r['punya_wajah'] ? 'ok' : 'warn') ?></td>
        <td><?= chip($r['aktif'] ? 'Aktif' : 'Nonaktif', $r['aktif'] ? 'ok' : 'muted') ?></td>
        <td class="act">
          <a class="btn small ghost" href="<?= e(url('admin/mahasiswa_form.php?id=' . $r['id'])) ?>">Ubah</a>
          <a class="btn small ghost" href="<?= e(url('admin/review.php?id=' . $r['id'])) ?>">Logbook &amp; Transkrip</a>
          <?php foreach ([['reset_password', 'Reset password', 'ghost', 'Reset password ' . $r['nama'] . '?'], ['reset_wajah', 'Reset wajah', 'ghost', 'Hapus data wajah ' . $r['nama'] . '?'], ['toggle', $r['aktif'] ? 'Nonaktifkan' : 'Aktifkan', $r['aktif'] ? 'ghost' : '', null], ['hapus', 'Hapus', 'danger', 'HAPUS PERMANEN ' . $r['nama'] . '? Semua riwayat absensi dan foto bukti ikut terhapus dan tidak bisa dikembalikan. NIM akan bisa dipakai lagi.']] as [$a, $label, $cls, $tanya]):
            if ($a === 'reset_wajah' && !$r['punya_wajah']) continue; ?>
            <form method="post" <?= $tanya ? 'onsubmit="return confirm(' . e(json_encode($tanya)) . ')"' : '' ?>>
              <?= csrf_field() ?><input type="hidden" name="aksi" value="<?= $a ?>"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="kembali" value="<?= e($kembali) ?>">
              <button class="btn small <?= $cls ?>" type="submit"><?= e($label) ?></button>
            </form>
          <?php endforeach; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>
<?php page_end(); ?>
