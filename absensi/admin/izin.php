<?php
require __DIR__ . '/../inc/bootstrap.php';
require __DIR__ . '/../inc/layout.php';
$u = require_login(['admin']);

$tglok = fn($d) => (bool)preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$d) && date('Y-m-d', strtotime($d)) === $d;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $aksi = $_POST['aksi'] ?? '';
    if ($aksi === 'tambah_izin') {
        $mid = (int)($_POST['mhs'] ?? 0);
        $jenis = ($_POST['jenis'] ?? '') === 'sakit' ? 'sakit' : 'izin';
        $dari = (string)($_POST['dari'] ?? ''); $sampai = (string)($_POST['sampai'] ?? '') ?: $dari;
        $cat = mb_substr(trim((string)($_POST['catatan'] ?? '')), 0, 200);
        $m = q('SELECT id, nama FROM users WHERE id = ? AND role = "mahasiswa"', [$mid])->fetch();
        if (!$m) flash('bad', 'Pilih mahasiswa.');
        elseif (!$tglok($dari) || !$tglok($sampai) || $sampai < $dari) flash('bad', 'Tanggal tidak valid.');
        elseif ((strtotime($sampai) - strtotime($dari)) / 86400 > 60) flash('bad', 'Maksimal 61 hari sekali catat.');
        else {
            $n = 0;
            for ($t = strtotime($dari); $t <= strtotime($sampai); $t += 86400) {
                if ((int)date('N', $t) > 5) continue; // Sabtu/Minggu tidak dihitung
                q('INSERT INTO izin (user_id, tanggal, jenis, catatan, dicatat_oleh) VALUES (?,?,?,?,?)
                   ON DUPLICATE KEY UPDATE jenis = VALUES(jenis), catatan = VALUES(catatan), dicatat_oleh = VALUES(dicatat_oleh)',
                  [$mid, date('Y-m-d', $t), $jenis, $cat ?: null, $u['id']]);
                $n++;
            }
            flash($n ? 'ok' : 'warn', $n ? ucfirst($jenis) . ' ' . $m['nama'] . ' dicatat untuk ' . $n . ' hari kerja.' : 'Rentang itu hanya berisi akhir pekan, tidak ada yang dicatat.');
        }
    } elseif ($aksi === 'hapus_izin') {
        q('DELETE FROM izin WHERE id = ?', [(int)($_POST['id'] ?? 0)]);
        flash('ok', 'Catatan dihapus.');
    } elseif ($aksi === 'tambah_libur') {
        $tgl = (string)($_POST['tanggal'] ?? ''); $ket = mb_substr(trim((string)($_POST['keterangan'] ?? '')), 0, 120);
        if (!$tglok($tgl)) flash('bad', 'Tanggal libur tidak valid.');
        else { q('INSERT INTO libur (tanggal, keterangan) VALUES (?, ?) ON DUPLICATE KEY UPDATE keterangan = VALUES(keterangan)', [$tgl, $ket ?: null]); flash('ok', 'Hari libur dicatat. Tidak ada yang dihitung alpa pada tanggal itu.'); }
    } elseif ($aksi === 'hapus_libur') {
        q('DELETE FROM libur WHERE tanggal = ?', [(string)($_POST['tanggal'] ?? '')]);
        flash('ok', 'Hari libur dihapus.');
    }
    redirect('admin/izin.php');
}

$mhs = q('SELECT id, username, nama FROM users WHERE role = "mahasiswa" AND aktif = 1 ORDER BY nama')->fetchAll();
$daftar = q('SELECT z.*, u.nama, u.username FROM izin z JOIN users u ON u.id = z.user_id ORDER BY z.tanggal DESC, u.nama LIMIT 100')->fetchAll();
$libur = q('SELECT * FROM libur ORDER BY tanggal DESC LIMIT 60')->fetchAll();

page_start(['title' => 'Izin, Sakit & Libur', 'nav' => 'pengaturan']);
?>
<section class="section">
  <h2>Catat izin / sakit</h2>
  <p class="lead">Izin dan sakit tidak menambah dan tidak mengurangi poin. Hari kerja tanpa absen dan tanpa catatan ini dihitung <b>alpa (&minus;<?= (int)cfg('poin_alpa', 15) ?> poin)</b>. Sabtu dan Minggu dilewati otomatis.</p>
  <form class="form" method="post" style="max-width:720px">
    <?= csrf_field() ?><input type="hidden" name="aksi" value="tambah_izin">
    <div class="grid2">
      <div class="field"><label for="mhs">Mahasiswa</label>
        <select id="mhs" name="mhs" required><option value="">Pilih mahasiswa</option>
          <?php foreach ($mhs as $m): ?><option value="<?= (int)$m['id'] ?>"><?= e($m['nama']) ?> (<?= e($m['username']) ?>)</option><?php endforeach; ?>
        </select></div>
      <div class="field"><label for="jenis">Jenis</label>
        <select id="jenis" name="jenis"><option value="izin">Izin</option><option value="sakit">Sakit</option></select></div>
      <div class="field"><label for="dari">Tanggal</label><input type="date" id="dari" name="dari" value="<?= e(date('Y-m-d')) ?>" required></div>
      <div class="field"><label for="sampai">Sampai tanggal</label><input type="date" id="sampai" name="sampai"><small>Kosongkan jika hanya satu hari.</small></div>
    </div>
    <div class="field"><label for="catatan">Catatan (opsional)</label><input type="text" id="catatan" name="catatan" maxlength="200" placeholder="Contoh: surat dokter, acara keluarga"></div>
    <div><button class="btn" type="submit">Simpan</button></div>
  </form>
</section>

<section class="section">
  <h2>Catatan izin / sakit</h2>
  <?php if (!$daftar): ?><p class="empty">Belum ada catatan.</p><?php else: ?>
  <div class="table-wrap"><table style="min-width:560px">
    <thead><tr><th>Tanggal</th><th>Mahasiswa</th><th>Jenis</th><th>Catatan</th><th></th></tr></thead><tbody>
    <?php foreach ($daftar as $z): ?>
      <tr><td><?= e(tgl_id($z['tanggal'], true)) ?></td><td class="name-cell"><b><?= e($z['nama']) ?></b><small><?= e($z['username']) ?></small></td>
        <td><?= chip(ucfirst($z['jenis']), $z['jenis'] === 'sakit' ? 'info' : 'warn') ?></td><td><?= e($z['catatan'] ?: '-') ?></td>
        <td class="act"><form method="post" onsubmit="return confirm('Hapus catatan ini? Hari itu bisa dihitung alpa lagi.')"><?= csrf_field() ?><input type="hidden" name="aksi" value="hapus_izin"><input type="hidden" name="id" value="<?= (int)$z['id'] ?>"><button class="btn small danger" type="submit">Hapus</button></form></td></tr>
    <?php endforeach; ?></tbody></table></div>
  <?php endif; ?>
</section>

<section class="section">
  <h2>Hari libur</h2>
  <p class="lead">Tanggal merah atau libur kantor. Pada tanggal ini tidak ada yang dihitung alpa.</p>
  <form class="filters" method="post">
    <?= csrf_field() ?><input type="hidden" name="aksi" value="tambah_libur">
    <div class="field"><label for="tl">Tanggal</label><input type="date" id="tl" name="tanggal" required></div>
    <div class="field"><label for="kl">Keterangan</label><input type="text" id="kl" name="keterangan" maxlength="120" placeholder="Contoh: Hari Kemerdekaan"></div>
    <button class="btn" type="submit">Tambah libur</button>
  </form>
  <?php if ($libur): ?>
  <div class="table-wrap"><table style="min-width:420px"><tbody>
    <?php foreach ($libur as $l): ?>
      <tr><td><?= e(tgl_id($l['tanggal'])) ?></td><td><?= e($l['keterangan'] ?: '-') ?></td>
        <td class="act"><form method="post"><?= csrf_field() ?><input type="hidden" name="aksi" value="hapus_libur"><input type="hidden" name="tanggal" value="<?= e($l['tanggal']) ?>"><button class="btn small ghost" type="submit">Hapus</button></form></td></tr>
    <?php endforeach; ?></tbody></table></div>
  <?php endif; ?>
</section>
<?php page_end(); ?>
