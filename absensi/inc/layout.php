<?php
// Kerangka halaman bersama: kepala hijau berisi profil, konten, navigasi bawah (HP) / sidebar (PC).

function nav_items(string $role): array {
    $m = [
        'mahasiswa' => [
            ['beranda', 'Beranda', 'mahasiswa/index.php', 'n-home'],
            ['absen',   'Absen',   'mahasiswa/absen.php', 'n-cam'],
            ['logbook', 'Logbook', 'mahasiswa/logbook.php', 'n-book'],
            ['ranking', 'Ranking', 'mahasiswa/ranking.php', 'n-trophy'],
            ['riwayat', 'Riwayat', 'mahasiswa/riwayat.php', 'n-list'],
            ['akun',    'Akun',    'akun.php', 'n-user'],
        ],
        'satpam' => [
            ['beranda', 'Gerbang', 'satpam/index.php', 'n-door'],
            ['riwayat', 'Riwayat', 'satpam/riwayat.php', 'n-list'],
            ['akun',    'Akun',    'akun.php', 'n-user'],
        ],
        'admin' => [
            ['beranda',   'Beranda',   'admin/index.php', 'n-home'],
            ['mahasiswa', 'Data Mahasiswa', 'admin/mahasiswa.php', 'n-users'],
            ['logbook',   'Logbook & Transkrip', 'admin/logbook.php', 'n-book'],
            ['rekap',     'Rekap',     'admin/rekap.php', 'n-chart'],
            ['pengaturan', 'Kelola',   'admin/kelola.php', 'n-guard'],
            ['akun',      'Akun',      'akun.php', 'n-user'],
        ],
    ];
    $items = $m[$role] ?? [];
    // Mahasiswa yang belum daftar wajah belum boleh absen: menu Absen disembunyikan.
    if ($role === 'mahasiswa') {
        $u = auth_user();
        if ($u && empty($u['face_descriptor'])) $items = array_values(array_filter($items, fn($i) => $i[0] !== 'absen'));
    }
    return $items;
}

function icons_sprite(): void { ?>
<svg width="0" height="0" style="position:absolute" aria-hidden="true"><defs>
  <symbol id="n-home" viewBox="0 0 24 24"><path d="M3.5 11L12 3.5 20.5 11M5.5 9.5V20h5v-5.5h3V20h5V9.5"/></symbol>
  <symbol id="n-cam" viewBox="0 0 24 24"><path d="M4 8h3l1.5-2.5h7L17 8h3a1.5 1.5 0 0 1 1.5 1.5v9A1.5 1.5 0 0 1 20 20H4a1.5 1.5 0 0 1-1.5-1.5v-9A1.5 1.5 0 0 1 4 8z"/><circle cx="12" cy="13.5" r="3.7"/></symbol>
  <symbol id="n-list" viewBox="0 0 24 24"><rect x="4" y="3.5" width="16" height="17" rx="2.5"/><path d="M8 8.5h8M8 12.5h8M8 16.5h5"/></symbol>
  <symbol id="n-user" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4.5 20.5c.8-4 3.7-6 7.5-6s6.7 2 7.5 6"/></symbol>
  <symbol id="n-users" viewBox="0 0 24 24"><circle cx="9" cy="8.5" r="3.3"/><path d="M2.8 19.5c.6-3.4 3-5 6.2-5s5.6 1.6 6.2 5"/><path d="M16 5.5a3.2 3.2 0 0 1 0 6M18 14.8c1.8.6 3 2.2 3.4 4.7"/></symbol>
  <symbol id="n-guard" viewBox="0 0 24 24"><path d="M12 3l7.5 3v5.5c0 4.6-3.2 8-7.5 9.5-4.3-1.5-7.5-4.9-7.5-9.5V6z"/><path d="M8.8 12l2.3 2.3 4.2-4.6"/></symbol>
  <symbol id="n-chart" viewBox="0 0 24 24"><path d="M4 20.5h16M6.5 17v-6M11 17V6.5M15.5 17v-4.5M20 17V9"/></symbol>
  <symbol id="n-door" viewBox="0 0 24 24"><path d="M14 3.5H7a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2h7"/><path d="M10 12h10.5M17.5 8.5L21 12l-3.5 3.5"/></symbol>
  <symbol id="n-exit" viewBox="0 0 24 24"><path d="M10 3.5h7a2 2 0 0 1 2 2v13a2 2 0 0 1-2 2h-7M14 12H3.5M6.5 8.5L3 12l3.5 3.5"/></symbol>
  <symbol id="n-face" viewBox="0 0 24 24"><path d="M4 8V6a2 2 0 0 1 2-2h2M16 4h2a2 2 0 0 1 2 2v2M20 16v2a2 2 0 0 1-2 2h-2M8 20H6a2 2 0 0 1-2-2v-2"/><path d="M9 10v1.5M15 10v1.5M9.5 15c1.5 1.2 3.5 1.2 5 0M12 10.5v2"/></symbol>
  <symbol id="n-pin" viewBox="0 0 24 24"><path d="M12 21.5s6.5-5.7 6.5-11.2A6.5 6.5 0 0 0 5.5 10.3C5.5 15.8 12 21.5 12 21.5z"/><circle cx="12" cy="10" r="2.5"/></symbol>
  <symbol id="n-building" viewBox="0 0 24 24"><rect x="5" y="3.5" width="9" height="17" rx="1.5"/><path d="M14 9.5h4.5a1 1 0 0 1 1 1v10M8.5 7.5h2M8.5 11h2M8.5 14.5h2M3.5 20.5h17"/></symbol>
  <symbol id="n-clock" viewBox="0 0 24 24"><circle cx="12" cy="12" r="8.5"/><path d="M12 7v5.2l3.3 2"/></symbol>
  <symbol id="n-lock" viewBox="0 0 24 24"><rect x="5" y="10.5" width="14" height="10" rx="2.5"/><path d="M8.5 10.5V8a3.5 3.5 0 0 1 7 0v2.5M12 14.5v2"/></symbol>
  <symbol id="n-trophy" viewBox="0 0 24 24"><path d="M8 4h8v5a4 4 0 0 1-8 0V4zM8 6H4.5v1.5A3.5 3.5 0 0 0 8 11M16 6h3.5v1.5A3.5 3.5 0 0 1 16 11M12 13v4M8.5 20.5h7M9.5 17h5l.5 3.5H9z"/></symbol>
  <symbol id="n-book" viewBox="0 0 24 24"><path d="M5 4.5h10.5a2.5 2.5 0 0 1 2.5 2.5v13H7.5A2.5 2.5 0 0 1 5 17.5v-13z"/><path d="M5 17.5A2.5 2.5 0 0 1 7.5 15H18M9 8.5h5.5M9 11.5h4"/></symbol>
  <symbol id="n-plus" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></symbol>
  <symbol id="n-layers" viewBox="0 0 24 24"><path d="M12 3.5l8.5 4.500L12 12.500 3.500 8z"/><path d="M3.500 12.500L12 17l8.500-4.500M3.500 16.500L12 21l8.500-4.500"/></symbol>
</defs></svg>
<?php }

/**
 * Opsi: title (judul halaman), nav (kunci menu aktif), hero (true = kepala tetap terbuka
 * agar halaman bisa menaruh kartu di dalamnya; panggil band_end() setelahnya).
 */
function page_start(array $o = []): void {
    $u = auth_user();
    $title = $o['title'] ?? '';
    $role_label = ['admin' => 'Administrator', 'mahasiswa' => 'Mahasiswa Magang', 'satpam' => 'Satpam'][$u['role']] ?? '';
    $sub = $role_label;
    if ($u['role'] === 'mahasiswa' && !empty($u['divisi_nama'])) $sub .= ' · ' . $u['divisi_nama'];
    $name = $u['role'] === 'mahasiswa' ? $u['username'] . ' ' . $u['nama'] : $u['nama'];
    $GLOBALS['__nav'] = [$u['role'], $o['nav'] ?? ''];
    ?><!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= e(($title ? $title . ' · ' : '') . cfg('app_name')) ?></title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
<script>try{if(localStorage.getItem('tema')==='dark')document.documentElement.setAttribute('data-theme','dark')}catch(e){}</script>
<link rel="icon" type="image/png" href="<?= e(url('assets/favicon.png')) ?>">
<link rel="stylesheet" href="<?= e(url('assets/style.css')) ?>?v=9">
</head>
<body class="role-<?= e($u['role']) ?>">
<?php icons_sprite(); ?>
<header class="band">
  <div class="wrap">
    <div class="profile">
      <div class="avatar" aria-hidden="true"><img src="<?= e(url('assets/logo-mark.png')) ?>" alt=""></div>
      <div class="who"><b><?= e($name) ?></b><span><?= e($sub) ?></span></div>
      <button type="button" class="theme-btn" data-theme-toggle aria-label="Ganti tema"></button>
      <form class="top-actions" method="post" action="<?= e(url('logout.php')) ?>">
        <?= csrf_field() ?>
        <button class="icon-btn" aria-label="Keluar dari akun" title="Keluar"><svg class="i"><use href="#n-exit"/></svg></button>
      </form>
    </div>
    <?php if ($title && empty($o['hero'])): ?><h1 class="band-title"><?= e($title) ?></h1><?php endif; ?>
<?php
    if (empty($o['hero'])) band_end();
}

function band_end(): void {
    echo "  </div>\n</header>\n<main class=\"wrap\">\n";
    foreach (flashes() as [$type, $msg]) {
        echo '<div class="alert ' . e($type) . '" role="status">' . e($msg) . "</div>\n";
    }
}

function page_end(array $o = []): void {
    [$role, $active] = $GLOBALS['__nav'] ?? ['', ''];
    $items = nav_items($role);
    echo "</main>\n<nav class=\"nav\" style=\"--n:" . count($items) . "\" aria-label=\"Navigasi utama\">\n";
    foreach ($items as [$key, $label, $path, $icon]) {
        $cur = $key === $active ? ' aria-current="page"' : '';
        echo '  <a href="' . e(url($path)) . '"' . $cur . '><svg class="i"><use href="#' . $icon . '"/></svg><span>' . e($label) . "</span></a>\n";
    }
    echo "</nav>\n";
    echo '<script>window.APP=' . json_encode([
        'base' => base_url(), 'csrf' => csrf_token(),
        'kantor' => kantor(), 'akurasiMaks' => kantor()['akurasi_maks_m'], 'ipKantor' => ip_di_kantor(),
    ]) . ";</script>\n";
    echo '<script src="' . e(url('assets/theme.js')) . '?v=1"></script>' . "\n";
    echo '<script src="' . e(url('assets/pw.js')) . '?v=1"></script>' . "\n";
    echo '<script src="' . e(url('assets/nav.js')) . '?v=1"></script>' . "\n";
    foreach ($o['scripts'] ?? [] as $s) echo '<script src="' . e(url($s)) . '?v=3"></script>' . "\n";
    echo "</body>\n</html>\n";
}

function chip(string $text, string $kind = 'muted'): string {
    return '<span class="chip ' . e($kind) . '">' . e($text) . '</span>';
}

// Tampilan ringkas rekap kehadiran akumulatif (dipakai mahasiswa dan admin).
function tampil_rekap(array $rk): void { ?>
  <div class="poin-hero">
    <div class="big"><b><?= e(rtrim(rtrim(number_format($rk['persen'], 1, ',', ''), '0'), ',')) ?>%</b><span>Kehadiran akumulatif</span></div>
    <div class="big"><b><?= $rk['hadir'] ?></b><span>Hari hadir dari <?= $rk['efektif'] ?> hari efektif</span></div>
  </div>
  <div class="bar" style="margin:14px 0" role="img" aria-label="Kehadiran <?= e((string)$rk['persen']) ?> persen"><i style="width:<?= max(0, min(100, $rk['persen'])) ?>%"></i></div>
  <div class="stats">
    <div class="stat"><b><?= $rk['tepat'] ?></b><span>Tepat waktu</span></div>
    <div class="stat"><b><?= $rk['telat'] ?></b><span>Terlambat</span></div>
    <div class="stat"><b><?= $rk['izin'] ?></b><span>Izin</span></div>
    <div class="stat"><b><?= $rk['sakit'] ?></b><span>Sakit</span></div>
    <div class="stat"><b><?= $rk['alpa'] ?></b><span>Alpa</span></div>
  </div>
<?php }
function tampil_penilaian(int $uid): void {
    $rata = rata_penilaian($uid);
    $rows = q('SELECT * FROM penilaian WHERE user_id = ? ORDER BY minggu_mulai DESC LIMIT 12', [$uid])->fetchAll();
    if (!$rata) { echo '<p class="empty">Belum ada penilaian dari pembimbing.</p>'; return; } ?>
  <div class="stats" style="margin-bottom:14px">
    <div class="stat"><b><?= number_format($rata['total'], 2, ',', '') ?></b><span>Rata-rata (skala 5)</span></div>
    <?php foreach (INDIKATOR as $k => $label): ?><div class="stat"><b><?= number_format($rata[$k], 2, ',', '') ?></b><span><?= e($label) ?></span></div><?php endforeach; ?>
  </div>
  <div class="table-wrap"><table style="min-width:560px">
    <thead><tr><th>Minggu</th><?php foreach (INDIKATOR as $label): ?><th class="num"><?= e($label) ?></th><?php endforeach; ?><th>Catatan pembimbing</th></tr></thead><tbody>
    <?php foreach ($rows as $r): ?>
      <tr><td><?= e(date('d/m/Y', strtotime($r['minggu_mulai']))) ?></td>
        <?php foreach (INDIKATOR as $k => $_): ?><td class="num"><?= (int)$r[$k] ?></td><?php endforeach; ?>
        <td><?= e($r['catatan'] ?: '-') ?></td></tr>
    <?php endforeach; ?></tbody></table></div>
<?php }
