<?php
require __DIR__ . '/../inc/bootstrap.php';
require __DIR__ . '/../inc/layout.php';
$u = require_login(['mentor', 'admin']);

$mid = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$m = mahasiswa_boleh($u, $mid);
if (!$m) { flash('bad', 'Mahasiswa tidak ditemukan atau bukan bimbingan Anda.'); redirect(home_for($u['role'])); }
$self = 'mentor/mahasiswa.php?id=' . $mid;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_require();
    $aksi = $_POST['aksi'] ?? '';
    if ($aksi === 'review') {
        $l = q('SELECT id, tanggal FROM logbook WHERE id = ? AND user_id = ?', [(int)($_POST['logbook'] ?? 0), $mid])->fetch();
        $putus = ($_POST['keputusan'] ?? '') === 'revisi' ? 'revisi' : 'disetujui';
        $cat = mb_substr(trim((string)($_POST['catatan'] ?? '')), 0, 1000);
        if (!$l) flash('bad', 'Logbook tidak ditemukan.');
        elseif ($putus === 'revisi' && $cat === '') flash('bad', 'Tulis catatan agar mahasiswa tahu apa yang perlu direvisi.');
        else {
            q('UPDATE logbook SET status = ?, catatan_mentor = ?, reviewer_id = ?, reviewed_at = NOW() WHERE id = ?', [$putus, $cat ?: null, $u['id'], $l['id']]);
            flash('ok', 'Logbook ' . tgl_id($l['tanggal'], true) . ($putus === 'revisi' ? ' dikembalikan untuk revisi.' : ' disetujui.'));
        }
        redirect($self . '&status=' . urlencode((string)($_POST['kembali'] ?? 'menunggu')) . '#logbook');
    } elseif ($aksi === 'nilai') {
        $tgl = (string)($_POST['minggu'] ?? '');
        $ok = preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl) && date('Y-m-d', strtotime($tgl)) === $tgl;
        $v = [];
        foreach (INDIKATOR as $k => $_) $v[$k] = (int)($_POST[$k] ?? 0);
        if (!$ok || $tgl > date('Y-m-d')) flash('bad', 'Pilih tanggal dalam minggu yang dinilai (tidak boleh di masa depan).');
        elseif (min($v) < 1 || max($v) > 5) flash('bad', 'Isi semua indikator dengan nilai 1 sampai 5.');
        else {
            q('INSERT INTO penilaian (user_id, minggu_mulai, disiplin, kualitas, inisiatif, komunikasi, catatan, penilai_id) VALUES (?,?,?,?,?,?,?,?)
               ON DUPLICATE KEY UPDATE disiplin = VALUES(disiplin), kualitas = VALUES(kualitas), inisiatif = VALUES(inisiatif), komunikasi = VALUES(komunikasi), catatan = VALUES(catatan), penilai_id = VALUES(penilai_id)',
              [$mid, senin_dari($tgl), $v['disiplin'], $v['kualitas'], $v['inisiatif'], $v['komunikasi'], mb_substr(trim((string)($_POST['catatan_nilai'] ?? '')), 0, 1000) ?: null, $u['id']]);
            flash('ok', 'Penilaian minggu ' . date('d/m/Y', strtotime(senin_dari($tgl))) . ' disimpan.');
        }
        redirect($self . '#nilai');
    }
}

$status = in_array($_GET['status'] ?? 'menunggu', ['menunggu', 'revisi', 'disetujui', 'semua'], true) ? ($_GET['status'] ?? 'menunggu') : 'menunggu';
$rk = rekap_kehadiran($m);
$args = [$mid]; $w = '';
if ($status !== 'semua') { $w = ' AND status = ?'; $args[] = $status; }
$logs = q('SELECT * FROM logbook WHERE user_id = ?' . $w . ' ORDER BY tanggal DESC LIMIT 60', $args)->fetchAll();
$hit = q('SELECT status, COUNT(*) c, COALESCE(SUM(durasi_menit),0) mnt FROM logbook WHERE user_id = ? GROUP BY status', [$mid])->fetchAll(PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC);
$minggu = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['minggu'] ?? '') ? senin_dari($_GET['minggu']) : senin_dari(date('Y-m-d'));
$nilai = q('SELECT * FROM penilaian WHERE user_id = ? AND minggu_mulai = ?', [$mid, $minggu])->fetch() ?: null;

page_start(['title' => $m['nama'], 'nav' => $u['role'] === 'admin' ? 'mahasiswa' : 'beranda']);
?>
<section class="section">
  <h2>Data mahasiswa</h2>
  <div class="table-wrap"><table style="min-width:0">
    <tr><th>NIM</th><td><?= e($m['username']) ?></td></tr>
    <tr><th>Kampus / prodi</th><td><?= e(trim(($m['kampus'] ?: '-') . ' · ' . ($m['prodi'] ?: '-'))) ?></td></tr>
    <tr><th>Divisi</th><td><?= e($m['divisi_nama'] ?: '-') ?></td></tr>
    <tr><th>Periode magang</th><td><?= $m['periode_mulai'] ? e(tgl_id($m['periode_mulai'], true)) . ' s.d. ' . e(tgl_id($m['periode_selesai'], true)) : '-' ?></td></tr>
    <tr><th>Mentor</th><td><?= e($m['mentor_nama'] ?: 'Belum ditentukan') ?></td></tr>
  </table></div>
  <div class="row" style="margin-top:14px">
    <?php if ($u['role'] === 'admin'): ?><a class="btn small ghost" href="<?= e(url('admin/mahasiswa_form.php?id=' . $mid)) ?>">Ubah data / mentor</a><?php endif; ?>
  </div>
</section>

<section class="section">
  <h2>Rekap kehadiran</h2>
  <?php tampil_rekap($rk); ?>
</section>

<section class="section" id="nilai">
  <h2>Penilaian kinerja mingguan</h2>
  <p class="lead">Skala 1 (kurang) sampai 5 (sangat baik). Satu penilaian per minggu; menyimpan ulang minggu yang sama akan memperbarui nilainya.</p>
  <form class="form" method="post" style="max-width:720px">
    <?= csrf_field() ?><input type="hidden" name="aksi" value="nilai"><input type="hidden" name="id" value="<?= $mid ?>">
    <div class="field"><label for="minggu">Tanggal dalam minggu yang dinilai</label>
      <input type="date" id="minggu" name="minggu" value="<?= e($minggu) ?>" max="<?= e(date('Y-m-d')) ?>" required onchange="location.href='?id=<?= $mid ?>&minggu='+this.value+'#nilai'">
      <small>Minggu: <?= e(date('d/m/Y', strtotime($minggu))) ?> s.d. <?= e(date('d/m/Y', strtotime($minggu . ' +6 days'))) ?><?= $nilai ? ' · sudah pernah dinilai' : '' ?></small></div>
    <?php foreach (INDIKATOR as $k => $label): ?>
    <div class="field"><label><?= e($label) ?></label>
      <div class="rating" role="radiogroup" aria-label="<?= e($label) ?>">
        <?php for ($i = 1; $i <= 5; $i++): ?><input type="radio" id="<?= $k . $i ?>" name="<?= $k ?>" value="<?= $i ?>" <?= $nilai && (int)$nilai[$k] === $i ? 'checked' : '' ?> required><label for="<?= $k . $i ?>"><?= $i ?></label><?php endfor; ?>
      </div></div>
    <?php endforeach; ?>
    <div class="field"><label for="catatan_nilai">Catatan evaluasi / bimbingan (opsional)</label><textarea id="catatan_nilai" name="catatan_nilai" maxlength="1000" style="min-height:80px"><?= e($nilai['catatan'] ?? '') ?></textarea></div>
    <div><button class="btn" type="submit">Simpan penilaian</button></div>
  </form>
  <h3 style="margin:24px 0 10px">Riwayat penilaian</h3>
  <?php tampil_penilaian($mid); ?>
</section>

<section class="section" id="logbook">
  <h2>Logbook</h2>
  <div class="stats" style="margin-bottom:14px">
    <div class="stat"><b><?= (int)($hit['menunggu']['c'] ?? 0) ?></b><span>Menunggu review</span></div>
    <div class="stat"><b><?= (int)($hit['disetujui']['c'] ?? 0) ?></b><span>Disetujui</span></div>
    <div class="stat"><b><?= (int)($hit['revisi']['c'] ?? 0) ?></b><span>Perlu revisi</span></div>
    <div class="stat"><b><?= e(durasi_teks((int)($hit['disetujui']['mnt'] ?? 0))) ?></b><span>Jam kerja disetujui</span></div>
  </div>
  <div class="seg-links" role="group" aria-label="Filter status">
    <?php foreach (['menunggu' => 'Menunggu', 'revisi' => 'Revisi', 'disetujui' => 'Disetujui', 'semua' => 'Semua'] as $k => $v): ?>
      <a href="<?= e(url($self . '&status=' . $k . '#logbook')) ?>" <?= $status === $k ? 'aria-current="true"' : '' ?>><?= $v ?></a>
    <?php endforeach; ?>
  </div>
  <?php if (!$logs): ?><p class="empty">Tidak ada logbook dengan status ini.</p><?php endif; ?>
  <?php foreach ($logs as $r): ?>
  <article class="entry">
    <div class="entry-head"><b><?= e(tgl_id($r['tanggal'])) ?></b><?= status_logbook_chip($r['status']) ?></div>
    <p class="uraian"><?= e($r['uraian']) ?></p>
    <div class="meta"><span>Durasi: <?= e(durasi_teks((int)$r['durasi_menit'])) ?></span>
      <?php if ($r['lampiran']): ?><a href="<?= e(url('lampiran.php?id=' . $r['id'])) ?>" target="_blank" rel="noopener">Lampiran: <?= e($r['lampiran_nama']) ?></a><?php else: ?><span>Tanpa lampiran</span><?php endif; ?></div>
    <?php if ($r['catatan_mentor']): ?><div class="feedback <?= $r['status'] === 'disetujui' ? 'ok' : '' ?>"><b>Catatan:</b> <?= e($r['catatan_mentor']) ?></div><?php endif; ?>
    <details <?= $r['status'] === 'menunggu' ? 'open' : '' ?>>
      <summary style="cursor:pointer;font-weight:600;color:var(--brand)"><?= $r['status'] === 'menunggu' ? 'Review logbook ini' : 'Ubah keputusan' ?></summary>
      <form class="form" method="post" style="margin-top:10px">
        <?= csrf_field() ?><input type="hidden" name="aksi" value="review"><input type="hidden" name="id" value="<?= $mid ?>"><input type="hidden" name="logbook" value="<?= (int)$r['id'] ?>"><input type="hidden" name="kembali" value="<?= e($status) ?>">
        <div class="field"><label for="c<?= (int)$r['id'] ?>">Catatan evaluasi / bimbingan</label><textarea id="c<?= (int)$r['id'] ?>" name="catatan" maxlength="1000" style="min-height:80px" placeholder="Wajib diisi bila meminta revisi"><?= e($r['catatan_mentor'] ?? '') ?></textarea></div>
        <div class="row"><button class="btn small" type="submit" name="keputusan" value="disetujui">Setujui</button><button class="btn small danger" type="submit" name="keputusan" value="revisi">Minta revisi</button></div>
      </form>
    </details>
  </article>
  <?php endforeach; ?>
</section>
<?php page_end(); ?>
