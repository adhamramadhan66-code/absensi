<?php
require __DIR__ . '/../inc/bootstrap.php';
require __DIR__ . '/../inc/layout.php';
$u = require_login(['satpam', 'admin']);

/** Arah terakhir mahasiswa hari ini: 'keluar', 'masuk', atau null. */
function arah_terakhir(int $uid): ?string {
    $r = q('SELECT arah FROM gate_log WHERE user_id = ? AND DATE(waktu) = CURDATE() ORDER BY waktu DESC, id DESC LIMIT 1', [$uid])->fetch();
    return $r['arah'] ?? null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $arah = ($_POST['arah'] ?? '') === 'masuk' ? 'masuk' : 'keluar';
    $ket  = trim((string)($_POST['keperluan'] ?? ''));
    $uid  = (int)($_POST['uid'] ?? 0);

    // Dari kolom pencarian: "NIM — Nama"
    if (!$uid && !empty($_POST['cari'])) {
        $nim = trim(preg_split('/\s+[—-]\s+/u', (string)$_POST['cari'])[0]);
        $uid = (int)(q('SELECT id FROM users WHERE role = "mahasiswa" AND aktif = 1 AND username = ?', [$nim])->fetchColumn() ?: 0);
    }
    $mhs = $uid ? q('SELECT id, nama FROM users WHERE id = ? AND role = "mahasiswa" AND aktif = 1', [$uid])->fetch() : null;

    if (!$mhs) {
        flash('bad', 'Mahasiswa tidak ditemukan. Pilih dari daftar yang muncul saat mengetik NIM atau nama.');
    } elseif (mb_strlen($ket) > 200) {
        flash('bad', 'Keperluan maksimal 200 karakter.');
    } else {
        $last = arah_terakhir((int)$mhs['id']);
        if ($last === $arah) {
            flash('warn', $mhs['nama'] . ' sudah tercatat ' . $arah . ' sebelumnya. Catat arah sebaliknya dulu.');
        } else {
            q('INSERT INTO gate_log (user_id, arah, waktu, keperluan, dicatat_oleh) VALUES (?,?,NOW(),?,?)',
                [$mhs['id'], $arah, $ket !== '' ? $ket : null, $u['id']]);
            flash('ok', $mhs['nama'] . ' dicatat ' . $arah . ' pukul ' . date('H:i') . '.');
        }
    }
    redirect('satpam/index.php');
}

$mahasiswa = q('SELECT id, username, nama FROM users WHERE role = "mahasiswa" AND aktif = 1 ORDER BY nama')->fetchAll();

// Sedang di luar: log terakhir hari ini = keluar
$diluar = q('SELECT u.id, u.username, u.nama, g.waktu, g.keperluan
             FROM gate_log g JOIN users u ON u.id = g.user_id
             WHERE DATE(g.waktu) = CURDATE() AND u.aktif = 1
               AND g.id = (SELECT g2.id FROM gate_log g2 WHERE g2.user_id = g.user_id AND DATE(g2.waktu) = CURDATE() ORDER BY g2.waktu DESC, g2.id DESC LIMIT 1)
               AND g.arah = "keluar"
             ORDER BY g.waktu')->fetchAll();

$log = q('SELECT g.*, u.nama, u.username, a.jam_masuk, a.jam_keluar
          FROM gate_log g JOIN users u ON u.id = g.user_id
          LEFT JOIN absensi a ON a.user_id = g.user_id AND a.tanggal = DATE(g.waktu)
          WHERE DATE(g.waktu) = CURDATE() ORDER BY g.waktu DESC, g.id DESC LIMIT 100')->fetchAll();

page_start(['title' => 'Gerbang', 'nav' => 'beranda']);
?>
<section class="section">
  <h2>Catat keluar / masuk</h2>
  <p class="lead">Ketik NIM atau nama, pilih dari daftar, lalu catat arahnya.</p>
  <form class="form" method="post" style="max-width:560px">
    <?= csrf_field() ?>
    <div class="field"><label for="cari">Mahasiswa</label>
      <input type="search" id="cari" name="cari" list="daftar" placeholder="Contoh: 24100001" autocomplete="off" required>
      <datalist id="daftar">
        <?php foreach ($mahasiswa as $m): ?><option value="<?= e($m['username'] . ' — ' . $m['nama']) ?>"><?php endforeach; ?>
      </datalist>
    </div>
    <div class="seg" role="radiogroup" aria-label="Arah">
      <input type="radio" name="arah" id="a-keluar" value="keluar" checked><label for="a-keluar">Keluar</label>
      <input type="radio" name="arah" id="a-masuk" value="masuk"><label for="a-masuk">Masuk kembali</label>
    </div>
    <div class="field"><label for="keperluan">Keperluan (opsional)</label>
      <input type="text" id="keperluan" name="keperluan" maxlength="200" placeholder="Contoh: makan siang, ke bank, urusan kampus"></div>
    <button class="btn" type="submit">Catat</button>
  </form>
</section>

<section class="section">
  <h2>Sedang di luar <?= $diluar ? chip((string)count($diluar), 'warn') : '' ?></h2>
  <?php if (!$diluar): ?><p class="empty">Tidak ada mahasiswa yang tercatat di luar saat ini.</p><?php else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>Mahasiswa</th><th>Keluar</th><th>Keperluan</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($diluar as $d): ?>
      <tr>
        <td class="name-cell"><b><?= e($d['nama']) ?></b><small><?= e($d['username']) ?></small></td>
        <td class="num"><?= e(substr($d['waktu'], 11, 5)) ?></td>
        <td><?= e($d['keperluan'] ?: '-') ?></td>
        <td class="act"><form method="post"><?= csrf_field() ?><input type="hidden" name="uid" value="<?= (int)$d['id'] ?>"><input type="hidden" name="arah" value="masuk"><button class="btn small" type="submit">Catat masuk</button></form></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>

<section class="section">
  <h2>Catatan hari ini</h2>
  <p class="lead"><?= e(tgl_id(date('Y-m-d'))) ?></p>
  <?php if (!$log): ?><p class="empty">Belum ada catatan hari ini.</p><?php else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>Jam</th><th>Mahasiswa</th><th>Arah</th><th>Keperluan</th><th>Absen kantor</th></tr></thead>
    <tbody>
    <?php foreach ($log as $g): ?>
      <tr>
        <td class="num"><?= e(substr($g['waktu'], 11, 5)) ?></td>
        <td class="name-cell"><b><?= e($g['nama']) ?></b><small><?= e($g['username']) ?></small></td>
        <td><?= chip(ucfirst($g['arah']), $g['arah'] === 'keluar' ? 'warn' : 'ok') ?></td>
        <td><?= e($g['keperluan'] ?: '-') ?></td>
        <td><?= $g['jam_masuk'] ? chip('Masuk ' . jam($g['jam_masuk']), 'ok') : chip('Belum absen masuk', 'bad') ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>
<?php page_end(); ?>
