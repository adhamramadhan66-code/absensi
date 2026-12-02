<?php
require __DIR__ . '/../inc/bootstrap.php';
require __DIR__ . '/../inc/layout.php';
$u = require_login(['admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $aksi = $_POST['aksi'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    $nama = trim((string)($_POST['nama'] ?? ''));

    try {
        if ($aksi === 'tambah') {
            if ($nama === '' || mb_strlen($nama) > 80) throw new RuntimeException('Nama divisi wajib diisi (maks 80 karakter).');
            q('INSERT INTO divisi (nama) VALUES (?)', [$nama]);
            flash('ok', "Divisi {$nama} ditambahkan.");
        } elseif ($aksi === 'ubah') {
            if ($nama === '' || mb_strlen($nama) > 80) throw new RuntimeException('Nama divisi wajib diisi (maks 80 karakter).');
            q('UPDATE divisi SET nama = ? WHERE id = ?', [$nama, $id]);
            flash('ok', 'Nama divisi diperbarui.');
        } elseif ($aksi === 'toggle') {
            q('UPDATE divisi SET aktif = 1 - aktif WHERE id = ?', [$id]);
            flash('ok', 'Status divisi diperbarui.');
        }
    } catch (PDOException $ex) {
        flash('bad', ($ex->getCode() === '23000') ? 'Nama divisi sudah ada.' : 'Gagal menyimpan divisi.');
    } catch (RuntimeException $ex) {
        flash('bad', $ex->getMessage());
    }
    redirect('admin/divisi.php');
}

$rows = q('SELECT d.*, COUNT(u.id) AS jml FROM divisi d LEFT JOIN users u ON u.divisi_id = d.id AND u.role = "mahasiswa" AND u.aktif = 1 GROUP BY d.id ORDER BY d.aktif DESC, d.nama')->fetchAll();
$edit = (int)($_GET['edit'] ?? 0);

page_start(['title' => 'Divisi', 'nav' => 'pengaturan']);
?>
<section class="section">
  <h2>Tambah divisi</h2>
  <form class="row" method="post" style="align-items:end">
    <?= csrf_field() ?><input type="hidden" name="aksi" value="tambah">
    <div class="field" style="flex:1 1 220px"><label for="nama">Nama divisi</label><input type="text" id="nama" name="nama" maxlength="80" required></div>
    <button class="btn" type="submit">Tambah</button>
  </form>
</section>

<section class="section">
  <h2>Daftar divisi</h2>
  <div class="table-wrap"><table>
    <thead><tr><th>Divisi</th><th class="num">Mahasiswa aktif</th><th>Status</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td>
          <?php if ($edit === (int)$r['id']): ?>
            <form class="row" method="post"><?= csrf_field() ?><input type="hidden" name="aksi" value="ubah"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
              <input type="text" name="nama" value="<?= e($r['nama']) ?>" maxlength="80" required style="max-width:240px" aria-label="Nama divisi">
              <button class="btn small" type="submit">Simpan</button> <a class="btn small ghost" href="divisi.php">Batal</a></form>
          <?php else: ?><b><?= e($r['nama']) ?></b><?php endif; ?>
        </td>
        <td class="num"><?= (int)$r['jml'] ?></td>
        <td><?= chip($r['aktif'] ? 'Aktif' : 'Nonaktif', $r['aktif'] ? 'ok' : 'muted') ?></td>
        <td class="act">
          <a class="btn small ghost" href="?edit=<?= (int)$r['id'] ?>">Ubah</a>
          <form method="post"><?= csrf_field() ?><input type="hidden" name="aksi" value="toggle"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
            <button class="btn small <?= $r['aktif'] ? 'danger' : '' ?>" type="submit"><?= $r['aktif'] ? 'Nonaktifkan' : 'Aktifkan' ?></button></form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</section>
<?php page_end(); ?>
