<?php
// Dokumen cetak: transkrip nilai presensi & jurnal, dan logbook. Format A4, Times New Roman 12 pt, spasi 1,5.
require __DIR__ . '/inc/bootstrap.php';
$u = require_login();

$mid = (int)($_GET['id'] ?? 0);
$m = mahasiswa_boleh($u, $mid);
if (!$m) { http_response_code(404); exit('Data tidak ditemukan.'); }
$jenis = ($_GET['jenis'] ?? '') === 'logbook' ? 'logbook' : 'transkrip';

$rk = rekap_kehadiran($m);
$rata = rata_penilaian($mid);
$logs = q('SELECT * FROM logbook WHERE user_id = ? AND status = "disetujui" ORDER BY tanggal', [$mid])->fetchAll();
$belum = (int)q('SELECT COUNT(*) FROM logbook WHERE user_id = ? AND status <> "disetujui"', [$mid])->fetchColumn();
$menit = array_sum(array_column($logs, 'durasi_menit'));
$persen = rtrim(rtrim(number_format($rk['persen'], 1, ',', ''), '0'), ',');
$judul = $jenis === 'logbook' ? 'LOGBOOK KEGIATAN HARIAN MAGANG' : 'TRANSKRIP NILAI PRESENSI DAN JURNAL MAGANG';
$periode = $m['periode_mulai'] ? tgl_id($m['periode_mulai']) . ' s.d. ' . tgl_id($m['periode_selesai']) : '-';
?><!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($judul . ' - ' . $m['nama']) ?></title>
<style>
  @page { size: A4; margin: 2.5cm 2cm; }
  * { box-sizing: border-box; }
  body { margin: 0; background: #e9eded; color: #000; font-family: "Times New Roman", Times, serif; font-size: 12pt; line-height: 1.5; }
  .toolbar { position: sticky; top: 0; background: #2c7277; color: #fff; padding: 10px 16px; display: flex; gap: 10px; align-items: center; justify-content: space-between; font-family: system-ui, sans-serif; font-size: 14px; }
  .toolbar button, .toolbar a { background: #fff; color: #2c7277; border: 0; border-radius: 8px; padding: 8px 14px; font-weight: 700; cursor: pointer; text-decoration: none; font-size: 14px; }
  .page { width: 21cm; max-width: 100%; min-height: 29.7cm; margin: 16px auto; background: #fff; padding: 2.5cm 2cm; box-shadow: 0 2px 12px rgba(0,0,0,.15); }
  .kop { display: flex; align-items: center; gap: 16px; border-bottom: 3px double #000; padding-bottom: 8px; margin-bottom: 16px; }
  .kop img { width: 64px; height: auto; }
  .kop b { display: block; font-size: 14pt; }
  h1 { font-size: 13pt; text-align: center; margin: 8px 0 16px; text-decoration: underline; }
  h2 { font-size: 12pt; margin: 16px 0 4px; }
  table { border-collapse: collapse; width: 100%; }
  th, td { border: 1px solid #000; padding: 3px 8px; vertical-align: top; text-align: left; }
  th { background: #f0f0f0; }
  table.plain td, table.plain th { border: 0; padding: 0 6px 0 0; background: none; }
  .c { text-align: center; } .r { text-align: right; }
  .ttd { display: flex; justify-content: space-between; gap: 16px; margin-top: 28px; text-align: center; page-break-inside: avoid; }
  .ttd div { flex: 1; } .ttd .sp { height: 80px; }
  .note { font-size: 10.5pt; margin-top: 10px; }
  tr { page-break-inside: avoid; }
  @media print { body { background: #fff; } .toolbar { display: none; } .page { margin: 0; padding: 0; box-shadow: none; width: auto; min-height: 0; } }
</style>
</head>
<body>
<div class="toolbar"><span><?= e($judul) ?></span><span><button onclick="window.print()">Cetak / Simpan PDF</button> <a href="javascript:window.close()">Tutup</a></span></div>
<div class="page">
  <div class="kop"><img src="<?= e(url('assets/logo-mark.png')) ?>" alt=""><div><b>TIGA SERANGKAI</b>Program Magang Mahasiswa</div></div>
  <h1><?= e($judul) ?></h1>
  <table class="plain">
    <tr><td style="width:150px">Nama</td><td>: <?= e($m['nama']) ?></td></tr>
    <tr><td>NIM</td><td>: <?= e($m['username']) ?></td></tr>
    <tr><td>Perguruan Tinggi</td><td>: <?= e($m['kampus'] ?: '-') ?></td></tr>
    <tr><td>Program Studi</td><td>: <?= e($m['prodi'] ?: '-') ?></td></tr>
    <tr><td>Divisi Penempatan</td><td>: <?= e($m['divisi_nama'] ?: '-') ?></td></tr>
    <tr><td>Periode Magang</td><td>: <?= e($periode) ?></td></tr>
  </table>

<?php if ($jenis === 'transkrip'): ?>
  <h2>I. Rekapitulasi Kehadiran</h2>
  <table>
    <tr><th>Keterangan</th><th class="c" style="width:90px">Jumlah</th></tr>
    <tr><td>Hadir (tepat waktu)</td><td class="c"><?= $rk['tepat'] ?></td></tr>
    <tr><td>Hadir (terlambat)</td><td class="c"><?= $rk['telat'] ?></td></tr>
    <tr><td>Izin</td><td class="c"><?= $rk['izin'] ?></td></tr>
    <tr><td>Sakit</td><td class="c"><?= $rk['sakit'] ?></td></tr>
    <tr><td>Alpa</td><td class="c"><?= $rk['alpa'] ?></td></tr>
    <tr><th>Persentase kehadiran (<?= $rk['hadir'] ?> dari <?= $rk['efektif'] ?> hari efektif)</th><th class="c"><?= e($persen) ?>%</th></tr>
  </table>

  <h2>II. Penilaian Kinerja Pembimbing</h2>
  <?php if (!$rata): ?><p>Belum ada penilaian.</p><?php else: ?>
  <table>
    <tr><th>Indikator</th><th class="c" style="width:120px">Rata-rata (1-5)</th></tr>
    <?php foreach (INDIKATOR as $k => $label): ?><tr><td><?= e($label) ?></td><td class="c"><?= number_format($rata[$k], 2, ',', '') ?></td></tr><?php endforeach; ?>
    <tr><th>Nilai rata-rata keseluruhan (<?= $rata['n'] ?> penilaian mingguan)</th><th class="c"><?= number_format($rata['total'], 2, ',', '') ?></th></tr>
  </table>
  <?php endif; ?>

  <h2>III. Rekapitulasi Logbook</h2>
  <table>
    <tr><td>Logbook disetujui pembimbing</td><td class="c" style="width:90px"><?= count($logs) ?></td></tr>
    <tr><td>Total jam kerja efektif (disetujui)</td><td class="c"><?= e(durasi_teks((int)$menit)) ?></td></tr>
    <tr><td>Logbook belum disetujui</td><td class="c"><?= $belum ?></td></tr>
  </table>
  <p class="note">Dokumen ini dibuat otomatis oleh sistem pada <?= e(tgl_id(date('Y-m-d'))) ?> dari data presensi dan jurnal yang tercatat. Hanya logbook berstatus disetujui yang diperhitungkan.</p>
<?php else: ?>
  <h2>Daftar Kegiatan</h2>
  <?php if (!$logs): ?><p>Belum ada logbook yang disetujui pembimbing.</p><?php else: ?>
  <table>
    <tr><th class="c" style="width:32px">No</th><th style="width:105px">Tanggal</th><th>Uraian kegiatan</th><th class="c" style="width:70px">Durasi</th><th style="width:130px">Catatan pembimbing</th></tr>
    <?php foreach ($logs as $i => $l): ?>
    <tr><td class="c"><?= $i + 1 ?></td><td><?= e(date('d/m/Y', strtotime($l['tanggal']))) ?></td><td style="white-space:pre-wrap"><?= e($l['uraian']) ?></td><td class="c"><?= e(number_format($l['durasi_menit'] / 60, 1, ',', '')) ?> jam</td><td><?= e($l['catatan_mentor'] ?: '-') ?></td></tr>
    <?php endforeach; ?>
    <tr><th colspan="3" class="r">Total jam kerja efektif</th><th class="c"><?= e(number_format($menit / 60, 1, ',', '')) ?> jam</th><th></th></tr>
  </table>
  <?php endif; ?>
  <p class="note"><?= $belum ? 'Catatan: ' . $belum . ' logbook belum disetujui pembimbing dan tidak dicetak. ' : '' ?>Dicetak pada <?= e(tgl_id(date('Y-m-d'))) ?>.</p>
<?php endif; ?>

  <div class="ttd">
    <div>Mahasiswa,<div class="sp"></div><u><?= e($m['nama']) ?></u><br>NIM <?= e($m['username']) ?></div>
    <div>Pembimbing,<div class="sp"></div><u>..............................</u></div>
    <div>Mengetahui,<br>Pihak Perusahaan<div class="sp" style="height:56px"></div><u>..............................</u></div>
  </div>
</div>
</body>
</html>
