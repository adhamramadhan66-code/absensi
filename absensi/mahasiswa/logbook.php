<?php
require __DIR__ . '/../inc/bootstrap.php';
require __DIR__ . '/../inc/layout.php';
$u = require_login(['mahasiswa']);

$today = date('Y-m-d');
$bulan = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $_GET['bulan'] ?? '') ? $_GET['bulan'] : date('Y-m');
$tglok = fn($d) => (bool)preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$d) && date('Y-m-d', strtotime($d)) === $d;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $aksi = $_POST['aksi'] ?? '';
    if ($aksi === 'simpan') {
        $tgl = (string)($_POST['tanggal'] ?? '');
        $uraian = trim((string)($_POST['uraian'] ?? ''));
        $jam = max(0, min(24, (float)str_replace(',', '.', (string)($_POST['durasi_jam'] ?? '0'))));
        $menit = (int)round($jam * 60);
        $lama = $tglok($tgl) ? q('SELECT * FROM logbook WHERE user_id = ? AND tanggal = ?', [$u['id'], $tgl])->fetch() : null;
        $err = null;
        if (!$tglok($tgl) || $tgl > $today) $err = 'Tanggal tidak valid. Logbook tidak bisa diisi untuk hari yang belum tiba.';
        elseif (!empty($u['periode_mulai']) && ($tgl < $u['periode_mulai'] || $tgl > $u['periode_selesai'])) $err = 'Tanggal di luar periode magang Anda.';
        elseif (mb_strlen($uraian) < 10) $err = 'Uraian tugas minimal 10 karakter. Tulis pekerjaan yang Anda selesaikan.';
        elseif (mb_strlen($uraian) > 5000) $err = 'Uraian maksimal 5000 karakter.';
        elseif ($menit <= 0) $err = 'Isi durasi kerja efektif (dalam jam, mis. 6 atau 7,5).';
        elseif ($lama && $lama['status'] === 'disetujui') $err = 'Logbook yang sudah disetujui pembimbing tidak bisa diubah.';
        if (!$err) {
            $up = simpan_lampiran('lampiran');
            if (is_string($up)) $err = $up;
        }
        if ($err) {
            flash('bad', $err);
            $_SESSION['logbook_draft'] = ['tanggal' => $tgl, 'uraian' => $uraian, 'durasi_jam' => (string)($_POST['durasi_jam'] ?? '')];
            redirect('mahasiswa/logbook.php?bulan=' . ($tglok($tgl) ? substr($tgl, 0, 7) : $bulan) . ($tglok($tgl) ? '&edit=' . $tgl : '') . '#form');
        }
        if ($lama) {
            $lamp = $lama['lampiran']; $lnama = $lama['lampiran_nama'];
            if (is_array($up)) { hapus_lampiran_file($lama['lampiran']); [$lamp, $lnama] = $up; }
            elseif (!empty($_POST['hapus_lampiran'])) { hapus_lampiran_file($lama['lampiran']); $lamp = $lnama = null; }
            q('UPDATE logbook SET uraian = ?, durasi_menit = ?, lampiran = ?, lampiran_nama = ?, status = "menunggu" WHERE id = ?', [$uraian, $menit, $lamp, $lnama, $lama['id']]);
            flash('ok', 'Logbook ' . tgl_id($tgl, true) . ' diperbarui dan dikirim ulang ke pembimbing.');
        } else {
            [$lamp, $lnama] = is_array($up) ? $up : [null, null];
            q('INSERT INTO logbook (user_id, tanggal, uraian, durasi_menit, lampiran, lampiran_nama) VALUES (?,?,?,?,?,?)', [$u['id'], $tgl, $uraian, $menit, $lamp, $lnama]);
            flash('ok', 'Logbook ' . tgl_id($tgl, true) . ' tersimpan dan menunggu review pembimbing.');
        }
        redirect('mahasiswa/logbook.php?bulan=' . substr($tgl, 0, 7));
    } elseif ($aksi === 'hapus') {
        $l = q('SELECT * FROM logbook WHERE id = ? AND user_id = ?', [(int)($_POST['id'] ?? 0), $u['id']])->fetch();
        if (!$l) flash('bad', 'Logbook tidak ditemukan.');
        elseif ($l['status'] === 'disetujui') flash('bad', 'Logbook yang sudah disetujui tidak bisa dihapus.');
        else { hapus_lampiran_file($l['lampiran']); q('DELETE FROM logbook WHERE id = ?', [$l['id']]); flash('ok', 'Logbook dihapus.'); }
        redirect('mahasiswa/logbook.php?bulan=' . $bulan);
    }
}

$edit_tgl = $tglok($_GET['edit'] ?? '') ? $_GET['edit'] : $today;
$edit = q('SELECT * FROM logbook WHERE user_id = ? AND tanggal = ?', [$u['id'], $edit_tgl])->fetch() ?: null;
$locked = $edit && $edit['status'] === 'disetujui';
$draft = $_SESSION['logbook_draft'] ?? null; unset($_SESSION['logbook_draft']);
if ($draft && $draft['tanggal'] === $edit_tgl && !$locked) {   // pulihkan isian yang gagal disimpan
    $edit = ($edit ?: ['id' => 0, 'status' => 'menunggu', 'lampiran' => null, 'lampiran_nama' => null, 'catatan_mentor' => null]);
    $edit['uraian'] = $draft['uraian']; $edit['durasi_menit'] = (int)round(max(0, (float)str_replace(',', '.', $draft['durasi_jam'])) * 60);
    $is_draft = true;
}

$dari = $bulan . '-01'; $sampai = date('Y-m-t', strtotime($dari));
$rows = q('SELECT * FROM logbook WHERE user_id = ? AND tanggal BETWEEN ? AND ? ORDER BY tanggal DESC', [$u['id'], $dari, $sampai])->fetchAll();
$tot = ['menunggu' => 0, 'disetujui' => 0, 'revisi' => 0]; $menit_total = 0;
foreach ($rows as $r) { $tot[$r['status']]++; $menit_total += $r['durasi_menit']; }

page_start(['title' => 'Logbook Harian', 'nav' => 'logbook']);
?>
<section class="section" id="form">
  <h2><?= $edit && empty($is_draft) ? 'Ubah logbook' : 'Isi logbook' ?></h2>
  <p class="lead">Catat pekerjaan, proyek, atau tugas yang Anda selesaikan. Pembimbing akan meninjau dan menyetujui atau meminta revisi.</p>
  <?php if ($edit && $edit['status'] === 'revisi'): ?><div class="feedback" style="margin-bottom:12px"><b>Perlu revisi:</b> <?= e($edit['catatan_mentor'] ?: 'Lihat catatan mentor.') ?></div><?php endif; ?>
  <?php if ($locked): ?><div class="alert ok" style="margin:0 0 12px">Logbook tanggal ini sudah disetujui pembimbing dan tidak bisa diubah.</div><?php endif; ?>
  <form class="form" method="post" enctype="multipart/form-data" style="max-width:720px">
    <?= csrf_field() ?><input type="hidden" name="aksi" value="simpan">
    <div class="grid2">
      <div class="field"><label for="tanggal">Tanggal</label>
        <input type="date" id="tanggal" name="tanggal" value="<?= e($edit_tgl) ?>" max="<?= e($today) ?>" <?= !empty($u['periode_mulai']) ? 'min="' . e($u['periode_mulai']) . '"' : '' ?> required onchange="location.href='?bulan='+this.value.slice(0,7)+'&edit='+this.value+'#form'"></div>
      <div class="field"><label for="durasi_jam">Durasi kerja efektif (jam)</label>
        <input type="text" inputmode="decimal" id="durasi_jam" name="durasi_jam" value="<?= $edit ? e(rtrim(rtrim(number_format($edit['durasi_menit'] / 60, 2, ',', ''), '0'), ',')) : '' ?>" placeholder="mis. 7 atau 6,5" required <?= $locked ? 'disabled' : '' ?>></div>
    </div>
    <div class="field"><label for="uraian">Uraian tugas</label>
      <textarea id="uraian" name="uraian" maxlength="5000" required <?= $locked ? 'disabled' : '' ?> placeholder="Contoh: Menyusun laporan penjualan Oktober, merapikan data pelanggan, rapat koordinasi dengan tim."><?= e($edit['uraian'] ?? '') ?></textarea></div>
    <?php if (!$locked): ?>
    <div class="field"><label for="lampiran">Lampiran bukti hasil kerja (opsional)</label>
      <input type="file" id="lampiran" name="lampiran" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx,.ppt,.pptx">
      <small>PDF, gambar/screenshot, atau dokumen pendukung. Maksimal 5 MB.</small>
      <?php if ($edit && $edit['lampiran']): ?>
        <small>Lampiran saat ini: <a href="<?= e(url('lampiran.php?id=' . $edit['id'])) ?>" target="_blank" rel="noopener"><?= e($edit['lampiran_nama']) ?></a> · memilih file baru akan menggantinya.</small>
        <label class="check" for="hl"><input type="checkbox" id="hl" name="hapus_lampiran" value="1"> Hapus lampiran ini</label>
      <?php endif; ?></div>
    <div class="row"><button class="btn" type="submit"><?= $edit ? 'Simpan perubahan' : 'Simpan logbook' ?></button>
      <?php if ($edit): ?><a class="btn ghost" href="<?= e(url('mahasiswa/logbook.php?bulan=' . $bulan)) ?>">Batal</a><?php endif; ?></div>
    <?php endif; ?>
  </form>
</section>

<section class="section">
  <form class="filters" method="get">
    <div class="field"><label for="bulan">Bulan</label><input type="month" id="bulan" name="bulan" value="<?= e($bulan) ?>"></div>
    <button class="btn" type="submit">Tampilkan</button>
    <a class="btn ghost" href="<?= e(url('mahasiswa/transkrip.php')) ?>">Transkrip</a>
  </form>
  <div class="stats">
    <div class="stat"><b><?= count($rows) ?></b><span>Logbook terisi</span></div>
    <div class="stat"><b><?= $tot['disetujui'] ?></b><span>Disetujui</span></div>
    <div class="stat"><b><?= $tot['menunggu'] ?></b><span>Menunggu review</span></div>
    <div class="stat"><b><?= $tot['revisi'] ?></b><span>Perlu revisi</span></div>
    <div class="stat"><b><?= e(durasi_teks($menit_total) ?: '0') ?></b><span>Total jam kerja</span></div>
  </div>
</section>

<section class="section">
  <h2>Logbook <?= e(BULAN[(int)substr($bulan, 5, 2)] . ' ' . substr($bulan, 0, 4)) ?></h2>
  <?php if (!$rows): ?><p class="empty">Belum ada logbook di bulan ini.</p><?php endif; ?>
  <?php foreach ($rows as $r): ?>
  <article class="entry">
    <div class="entry-head"><b><?= e(tgl_id($r['tanggal'])) ?></b><?= status_logbook_chip($r['status']) ?></div>
    <p class="uraian"><?= e($r['uraian']) ?></p>
    <div class="meta"><span>Durasi: <?= e(durasi_teks((int)$r['durasi_menit'])) ?></span>
      <?php if ($r['lampiran']): ?><a href="<?= e(url('lampiran.php?id=' . $r['id'])) ?>" target="_blank" rel="noopener">Lampiran: <?= e($r['lampiran_nama']) ?></a><?php endif; ?></div>
    <?php if ($r['catatan_mentor']): ?><div class="feedback <?= $r['status'] === 'disetujui' ? 'ok' : '' ?>"><b>Catatan pembimbing:</b> <?= e($r['catatan_mentor']) ?></div><?php endif; ?>
    <?php if ($r['status'] !== 'disetujui'): ?>
    <div class="row">
      <a class="btn small ghost" href="<?= e(url('mahasiswa/logbook.php?bulan=' . $bulan . '&edit=' . $r['tanggal'] . '#form')) ?>">Ubah</a>
      <form method="post" onsubmit="return confirm('Hapus logbook ini?')"><?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn small danger" type="submit">Hapus</button></form>
    </div>
    <?php endif; ?>
  </article>
  <?php endforeach; ?>
</section>
<?php page_end(); ?>
