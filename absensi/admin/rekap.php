<?php
require __DIR__ . '/../inc/bootstrap.php';
require __DIR__ . '/../inc/layout.php';
$u = require_login(['admin']);

$bulan  = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $_GET['bulan'] ?? '') ? $_GET['bulan'] : date('Y-m');
$divisi = (int)($_GET['divisi'] ?? 0);
$mid    = (int)($_GET['mhs'] ?? 0);
$dari   = $bulan . '-01';
$sampai = date('Y-m-t', strtotime($dari));
$today  = date('Y-m-d');

$where = ['u.role = "mahasiswa"', 'u.periode_mulai <= ?', 'u.periode_selesai >= ?']; $args = [$sampai, $dari];
if ($divisi) { $where[] = 'u.divisi_id = ?'; $args[] = $divisi; }
if ($mid)    { $where[] = 'u.id = ?'; $args[] = $mid; }
$users = q('SELECT u.id, u.username, u.nama, u.periode_mulai, u.periode_selesai, d.nama AS divisi
            FROM users u LEFT JOIN divisi d ON d.id = u.divisi_id WHERE ' . implode(' AND ', $where) . ' ORDER BY u.nama', $args)->fetchAll();

$abs = [];
if ($users) {
    $ids = array_column($users, 'id');
    $in = implode(',', array_fill(0, count($ids), '?'));
    $abs = q("SELECT * FROM absensi WHERE tanggal BETWEEN ? AND ? AND user_id IN ($in) ORDER BY tanggal DESC", array_merge([$dari, $sampai], $ids))->fetchAll();
}
$by_user = [];
foreach ($abs as $a) $by_user[$a['user_id']][] = $a;
$umap = array_column($users, null, 'id');

// Ringkasan per mahasiswa
$ringkas = [];
foreach ($users as $m) {
    $mulai = max($dari, $m['periode_mulai']);
    $akhir = min($sampai, $m['periode_selesai'], $today);
    $hk = $akhir >= $mulai ? hari_kerja($mulai, $akhir) : 0;
    $hadir = $telat = $cepat = $nopulang = 0;
    foreach ($by_user[$m['id']] ?? [] as $a) {
        if (!$a['jam_masuk']) continue;
        $hadir++;
        if (status_masuk($a['jam_masuk'])[0] === 'Terlambat') $telat++;
        if ($a['jam_keluar'] && substr($a['jam_keluar'], 0, 5) < cfg('jam_pulang')) $cepat++;
        if (!$a['jam_keluar'] && $a['tanggal'] < $today) $nopulang++;
    }
    $ringkas[] = $m + ['hk' => $hk, 'hadir' => $hadir, 'telat' => $telat, 'cepat' => $cepat, 'nopulang' => $nopulang, 'alpa' => max(0, $hk - $hadir)];
}

/* ---------- Ekspor CSV ---------- */
if (($_GET['export'] ?? '') === 'csv') {
    $safe = fn($v) => (is_string($v) && $v !== '' && strpos("=+-@\t\r", $v[0]) !== false) ? "'" . $v : $v;
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="rekap-absensi-' . $bulan . '.csv"');
    echo "\xEF\xBB\xBF";
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Tanggal', 'NIM', 'Nama', 'Divisi', 'Jam Masuk', 'Status Masuk', 'Jam Keluar', 'Lat Masuk', 'Lng Masuk', 'Jarak Masuk (m)', 'Skor Wajah Masuk', 'Lat Keluar', 'Lng Keluar', 'Jarak Keluar (m)', 'Skor Wajah Keluar']);
    foreach ($abs as $a) {
        $m = $umap[$a['user_id']];
        fputcsv($out, array_map($safe, [$a['tanggal'], $m['username'], $m['nama'], $m['divisi'] ?? '', jam($a['jam_masuk']), $a['jam_masuk'] ? status_masuk($a['jam_masuk'])[0] : '', jam($a['jam_keluar']),
            $a['lat_masuk'], $a['lng_masuk'], $a['jarak_masuk'], $a['skor_masuk'], $a['lat_keluar'], $a['lng_keluar'], $a['jarak_keluar'], $a['skor_keluar']]));
    }
    fclose($out);
    exit;
}

$daftar_divisi = q('SELECT id, nama FROM divisi ORDER BY nama')->fetchAll();
$semua_mhs = q('SELECT id, username, nama FROM users WHERE role = "mahasiswa" ORDER BY nama')->fetchAll();
$qs = http_build_query(array_filter(['bulan' => $bulan, 'divisi' => $divisi ?: null, 'mhs' => $mid ?: null]));

page_start(['title' => 'Rekap Absensi', 'nav' => 'rekap']);
?>
<section class="section">
  <form class="filters" method="get">
    <div class="field"><label for="bulan">Bulan</label><input type="month" id="bulan" name="bulan" value="<?= e($bulan) ?>"></div>
    <div class="field"><label for="divisi">Divisi</label>
      <select id="divisi" name="divisi"><option value="0">Semua divisi</option>
        <?php foreach ($daftar_divisi as $d): ?><option value="<?= (int)$d['id'] ?>" <?= $divisi === (int)$d['id'] ? 'selected' : '' ?>><?= e($d['nama']) ?></option><?php endforeach; ?>
      </select></div>
    <div class="field"><label for="mhs">Mahasiswa</label>
      <select id="mhs" name="mhs"><option value="0">Semua mahasiswa</option>
        <?php foreach ($semua_mhs as $m): ?><option value="<?= (int)$m['id'] ?>" <?= $mid === (int)$m['id'] ? 'selected' : '' ?>><?= e($m['nama'] . ' (' . $m['username'] . ')') ?></option><?php endforeach; ?>
      </select></div>
    <button class="btn" type="submit">Tampilkan</button>
    <a class="btn ghost" href="?<?= e($qs . '&export=csv') ?>">Unduh CSV</a>
  </form>
</section>

<section class="section">
  <h2>Ringkasan <?= e(BULAN[(int)substr($bulan, 5, 2)] . ' ' . substr($bulan, 0, 4)) ?></h2>
  <p class="lead">Alpa dihitung dari hari kerja Senin–Jumat dalam periode magang sampai hari ini dikurangi hari hadir. Hari libur nasional belum dikecualikan.</p>
  <?php if (!$ringkas): ?><p class="empty">Tidak ada mahasiswa magang pada filter ini.</p><?php else: ?>
  <div class="table-wrap"><table style="min-width:760px">
    <thead><tr><th>Mahasiswa</th><th>Divisi</th><th class="num">Hari kerja</th><th class="num">Hadir</th><th class="num">Terlambat</th><th class="num">Pulang cepat</th><th class="num">Tanpa absen keluar</th><th class="num">Alpa</th></tr></thead>
    <tbody>
    <?php foreach ($ringkas as $r): ?>
      <tr>
        <td class="name-cell"><b><?= e($r['nama']) ?></b><small><?= e($r['username']) ?></small></td>
        <td><?= e($r['divisi'] ?: '-') ?></td>
        <td class="num"><?= $r['hk'] ?></td><td class="num"><?= $r['hadir'] ?></td>
        <td class="num"><?= $r['telat'] ? chip((string)$r['telat'], 'warn') : '0' ?></td>
        <td class="num"><?= $r['cepat'] ? chip((string)$r['cepat'], 'warn') : '0' ?></td>
        <td class="num"><?= $r['nopulang'] ? chip((string)$r['nopulang'], 'warn') : '0' ?></td>
        <td class="num"><?= $r['alpa'] ? chip((string)$r['alpa'], 'bad') : '0' ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>

<section class="section">
  <h2>Detail absensi</h2>
  <?php if (!$abs): ?><p class="empty">Belum ada absensi pada filter ini.</p><?php else: ?>
  <div class="table-wrap"><table style="min-width:860px">
    <thead><tr><th>Tanggal</th><th>Mahasiswa</th><th>Masuk</th><th>Keluar</th><th>Lokasi (masuk / keluar)</th><th>Foto</th></tr></thead>
    <tbody>
    <?php foreach ($abs as $a): $m = $umap[$a['user_id']]; ?>
      <tr>
        <td><?= e(tgl_id($a['tanggal'], true)) ?></td>
        <td class="name-cell"><b><?= e($m['nama']) ?></b><small><?= e($m['username']) ?></small></td>
        <td class="num"><?= e(jam($a['jam_masuk'])) ?> <?php if ($a['jam_masuk']) { [$sl, $sk] = status_masuk($a['jam_masuk']); echo chip($sl, $sk); } ?></td>
        <td class="num"><?= e(jam($a['jam_keluar'])) ?></td>
        <td class="num" style="font-size:13px">
          <?php if ($a['lat_masuk'] !== null): ?><a href="https://www.google.com/maps?q=<?= e($a['lat_masuk'] . ',' . $a['lng_masuk']) ?>" target="_blank" rel="noopener"><?= e(number_format((float)$a['lat_masuk'], 5) . ', ' . number_format((float)$a['lng_masuk'], 5)) ?></a> · <?= (int)$a['jarak_masuk'] ?> m<?php endif; ?>
          <?php if ($a['lat_keluar'] !== null): ?><br><a href="https://www.google.com/maps?q=<?= e($a['lat_keluar'] . ',' . $a['lng_keluar']) ?>" target="_blank" rel="noopener"><?= e(number_format((float)$a['lat_keluar'], 5) . ', ' . number_format((float)$a['lng_keluar'], 5)) ?></a> · <?= (int)$a['jarak_keluar'] ?> m<?php endif; ?>
        </td>
        <td class="act">
          <?php if ($a['foto_masuk']): ?><a href="<?= e(url('foto.php?id=' . $a['id'] . '&t=masuk')) ?>" target="_blank" rel="noopener">Masuk</a><?php endif; ?>
          <?php if ($a['foto_keluar']): ?> · <a href="<?= e(url('foto.php?id=' . $a['id'] . '&t=keluar')) ?>" target="_blank" rel="noopener">Keluar</a><?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>
<?php page_end(); ?>
