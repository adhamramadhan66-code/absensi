<?php
declare(strict_types=1);

$GLOBALS['CFG'] = require __DIR__ . '/../config.php';
date_default_timezone_set($GLOBALS['CFG']['timezone']);

session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
session_name('absensi_sid');
session_start();

/* ---------- konfigurasi & dasar ---------- */
function cfg(string $path, $default = null) {
    $v = $GLOBALS['CFG'];
    foreach (explode('.', $path) as $k) {
        if (!is_array($v) || !array_key_exists($k, $v)) return $default;
        $v = $v[$k];
    }
    return $v;
}

function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function base_url(): string {
    static $base = null;
    if ($base !== null) return $base;
    $manual = cfg('base_url');
    if (is_string($manual)) return $base = rtrim($manual, '/');
    $doc  = realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '';
    $root = realpath(__DIR__ . '/..') ?: '';
    $doc  = str_replace('\\', '/', $doc);
    $root = str_replace('\\', '/', $root);
    if ($doc !== '' && strpos($root, $doc) === 0) return $base = rtrim(substr($root, strlen($doc)), '/');
    return $base = '';
}
function url(string $p = ''): string { return base_url() . '/' . ltrim($p, '/'); }
function redirect(string $p): void { header('Location: ' . url($p)); exit; }

function db(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;
    $c = cfg('db');
    $dsn = "mysql:host={$c['host']};dbname={$c['name']};charset={$c['charset']}";
    try {
        $pdo = new PDO($dsn, $c['user'], $c['pass'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
        // Samakan zona waktu MySQL dengan PHP agar NOW() dan CURDATE() konsisten.
        $pdo->exec("SET time_zone = '" . date('P') . "'");
        ensure_schema($pdo);
    } catch (PDOException $ex) {
        http_response_code(500);
        exit('Tidak bisa terhubung ke database. Periksa pengaturan di config.php dan pastikan db.sql sudah diimpor.');
    }
    return $pdo;
}
// Migrasi otomatis untuk database lama: tambah kolom email dan password_enc bila belum ada.
function ensure_schema(PDO $pdo): void {
    if (($_SESSION['schema_v'] ?? 0) >= 4) return;
    try {
        $info = [];
        foreach ($pdo->query('SHOW COLUMNS FROM users')->fetchAll(PDO::FETCH_ASSOC) as $c) $info[$c['Field']] = $c['Type'];
        $cols = array_keys($info);
        if (!$cols) return;
        if (!in_array('email', $cols, true)) {
            $pdo->exec('ALTER TABLE users ADD COLUMN email VARCHAR(120) NULL AFTER username, ADD UNIQUE KEY uq_users_email (email)');
        }
        if (!in_array('password_enc', $cols, true)) {
            $pdo->exec('ALTER TABLE users ADD COLUMN password_enc VARCHAR(255) NULL AFTER password_hash');
        }
        $pdo->exec("CREATE TABLE IF NOT EXISTS izin (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id INT UNSIGNED NOT NULL, tanggal DATE NOT NULL,
            jenis ENUM('izin','sakit') NOT NULL, catatan VARCHAR(200) NULL, dicatat_oleh INT UNSIGNED NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, UNIQUE KEY uq_izin (user_id, tanggal),
            CONSTRAINT fk_izin_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE) ENGINE=InnoDB");
        $pdo->exec("CREATE TABLE IF NOT EXISTS libur (tanggal DATE NOT NULL PRIMARY KEY, keterangan VARCHAR(120) NULL) ENGINE=InnoDB");
        // v4: logbook dan penilaian
        $pdo->exec("CREATE TABLE IF NOT EXISTS logbook (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id INT UNSIGNED NOT NULL, tanggal DATE NOT NULL,
            uraian TEXT NOT NULL, durasi_menit SMALLINT UNSIGNED NOT NULL DEFAULT 0,
            lampiran VARCHAR(120) NULL, lampiran_nama VARCHAR(200) NULL,
            status ENUM('menunggu','disetujui','revisi') NOT NULL DEFAULT 'menunggu',
            catatan_mentor TEXT NULL, reviewer_id INT UNSIGNED NULL, reviewed_at DATETIME NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uq_logbook (user_id, tanggal), KEY idx_status (status),
            CONSTRAINT fk_logbook_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE) ENGINE=InnoDB");
        $pdo->exec("CREATE TABLE IF NOT EXISTS penilaian (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id INT UNSIGNED NOT NULL, minggu_mulai DATE NOT NULL,
            disiplin TINYINT UNSIGNED NOT NULL, kualitas TINYINT UNSIGNED NOT NULL, inisiatif TINYINT UNSIGNED NOT NULL, komunikasi TINYINT UNSIGNED NOT NULL,
            catatan TEXT NULL, penilai_id INT UNSIGNED NULL, updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uq_penilaian (user_id, minggu_mulai),
            CONSTRAINT fk_penilaian_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE) ENGINE=InnoDB");
        $_SESSION['schema_v'] = 4;
    } catch (PDOException $ex) { /* tabel belum ada / tidak ada izin ALTER: abaikan */ }
}

function q(string $sql, array $args = []): PDOStatement {
    $st = db()->prepare($sql);
    $st->execute($args);
    return $st;
}

/* ---------- password yang bisa dilihat admin ----------
   Password tetap di-hash untuk login (password_hash). Salinan terenkripsi AES-256-GCM disimpan
   terpisah supaya admin bisa melihatnya. Kunci ada di config.php ('app_key') atau, bila kosong,
   dibuat otomatis di inc/.app_key (folder inc/ tidak bisa dibuka dari browser). */
function app_key(): string {
    static $key = null;
    if ($key !== null) return $key;
    $k = cfg('app_key');
    if (!is_string($k) || $k === '') {
        $f = __DIR__ . '/.app_key';
        if (is_file($f)) $k = trim((string)file_get_contents($f));
        if (!$k) { $k = bin2hex(random_bytes(32)); @file_put_contents($f, $k, LOCK_EX); @chmod($f, 0600); }
    }
    return $key = hash('sha256', $k, true);
}
function pw_encrypt(string $plain): ?string {
    if (!function_exists('openssl_encrypt')) return null;
    $iv = random_bytes(12); $tag = '';
    $ct = openssl_encrypt($plain, 'aes-256-gcm', app_key(), OPENSSL_RAW_DATA, $iv, $tag);
    return $ct === false ? null : base64_encode($iv . $tag . $ct);
}
function pw_decrypt(?string $enc): ?string {
    if (!$enc || !function_exists('openssl_decrypt')) return null;
    $raw = base64_decode($enc, true);
    if ($raw === false || strlen($raw) < 29) return null;
    $p = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', app_key(), OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16));
    return $p === false ? null : $p;
}
// Ganti password mahasiswa: hash untuk login + salinan terenkripsi untuk admin.
function set_password_mhs(int $id, string $plain): void {
    q('UPDATE users SET password_hash = ?, password_enc = ? WHERE id = ?', [password_hash($plain, PASSWORD_DEFAULT), pw_encrypt($plain), $id]);
}
function hapus_lampiran_file(?string $f): void {
    if (!$f) return;
    $dir = realpath(__DIR__ . '/../uploads/logbook');
    $p = $dir ? realpath($dir . '/' . $f) : false;
    if ($p && strpos($p, $dir) === 0 && is_file($p)) @unlink($p);
}
function hapus_foto_user(int $id): void {
    foreach (q('SELECT lampiran FROM logbook WHERE user_id = ?', [$id])->fetchAll(PDO::FETCH_COLUMN) as $f) hapus_lampiran_file($f);
    $dir = realpath(__DIR__ . '/../uploads/absen');
    if (!$dir) return;
    foreach (q('SELECT foto_masuk, foto_keluar FROM absensi WHERE user_id = ?', [$id])->fetchAll() as $r) {
        foreach ($r as $f) {
            if (!$f) continue;
            $p = realpath($dir . '/' . $f);
            if ($p && strpos($p, $dir) === 0 && is_file($p)) @unlink($p);
        }
    }
}

/* ---------- keamanan form ---------- */
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">'; }
function csrf_ok(): bool {
    $t = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    return is_string($t) && $t !== '' && hash_equals($_SESSION['csrf'] ?? '', $t);
}
function csrf_require(): void {
    if (!csrf_ok()) { http_response_code(419); exit('Sesi formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.'); }
}

function flash(string $type, string $msg): void { $_SESSION['flash'][] = [$type, $msg]; }
function flashes(): array { $f = $_SESSION['flash'] ?? []; unset($_SESSION['flash']); return $f; }

/* ---------- login & peran ---------- */
function home_for(string $role): string {
    return ['admin' => 'admin/index.php', 'mahasiswa' => 'mahasiswa/index.php', 'satpam' => 'satpam/index.php'][$role] ?? 'login.php';
}
function auth_user(): ?array {
    static $u = false;
    if ($u !== false) return $u;
    $u = null;
    if (!empty($_SESSION['uid'])) {
        $row = q('SELECT u.*, d.nama AS divisi_nama FROM users u LEFT JOIN divisi d ON d.id = u.divisi_id WHERE u.id = ? AND u.aktif = 1', [$_SESSION['uid']])->fetch();
        if ($row) $u = $row; else unset($_SESSION['uid']);
    }
    return $u;
}
function require_login(array $roles = []): array {
    $u = auth_user();
    if (!$u) redirect('login.php');
    if ($roles && !in_array($u['role'], $roles, true)) redirect(home_for($u['role']));
    return $u;
}
function json_out(array $data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/* ---------- tanggal & waktu (bahasa Indonesia) ---------- */
const HARI  = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
const BULAN = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
function tgl_id(string $date, bool $short = false): string {
    $t = strtotime($date);
    $b = BULAN[(int)date('n', $t)];
    if ($short) $b = substr($b, 0, 3);
    return HARI[(int)date('w', $t)] . ', ' . date('j', $t) . ' ' . $b . ($short ? '' : ' ' . date('Y', $t));
}
function jam(?string $t): string { return $t ? substr($t, 0, 5) : '-'; }

function status_masuk(?string $jam_masuk): array {
    if (!$jam_masuk) return ['Belum absen', 'muted'];
    $batas = strtotime(date('Y-m-d') . ' ' . cfg('jam_masuk') . ' +' . (int)cfg('toleransi_menit') . ' minutes');
    return strtotime(date('Y-m-d') . ' ' . $jam_masuk) > $batas ? ['Terlambat', 'warn'] : ['Tepat waktu', 'ok'];
}

/* ---------- lokasi ---------- */
// Titik kantor: nilai yang disimpan admin di database menimpa bawaan config.php.
function kantor(): array {
    static $k = null;
    if ($k !== null) return $k;
    $k = [
        'lat'      => (float)cfg('kantor.lat'),
        'lng'      => (float)cfg('kantor.lng'),
        'radius_m' => (int)cfg('kantor.radius_m'),
        'akurasi_maks_m' => (int)cfg('akurasi_maks_m'),
        'ip_kantor' => '',
    ];
    try {
        q('CREATE TABLE IF NOT EXISTS pengaturan (
             kunci VARCHAR(40) NOT NULL PRIMARY KEY,
             nilai VARCHAR(255) NOT NULL
           ) ENGINE=InnoDB');
        foreach (q("SELECT kunci, nilai FROM pengaturan WHERE kunci IN ('kantor_lat','kantor_lng','kantor_radius','akurasi_maks','ip_kantor')")->fetchAll() as $r) {
            if ($r['kunci'] === 'kantor_lat') $k['lat'] = (float)$r['nilai'];
            elseif ($r['kunci'] === 'kantor_lng') $k['lng'] = (float)$r['nilai'];
            elseif ($r['kunci'] === 'ip_kantor') $k['ip_kantor'] = (string)$r['nilai'];
            elseif ($r['kunci'] === 'akurasi_maks') $k['akurasi_maks_m'] = (int)$r['nilai'];
            else $k['radius_m'] = (int)$r['nilai'];
        }
    } catch (PDOException $ex) { /* pakai nilai config.php */ }
    return $k;
}
function simpan_kantor(float $lat, float $lng, int $radius, int $akurasi, string $ip = ''): void {
    kantor(); // pastikan tabel ada
    foreach (['kantor_lat' => $lat, 'kantor_lng' => $lng, 'kantor_radius' => $radius, 'akurasi_maks' => $akurasi, 'ip_kantor' => $ip] as $kunci => $nilai) {
        q('INSERT INTO pengaturan (kunci, nilai) VALUES (?, ?) ON DUPLICATE KEY UPDATE nilai = VALUES(nilai)', [$kunci, (string)$nilai]);
    }
}
// Alamat IP publik kantor (dipisah koma). Dipakai sebagai verifikasi lokasi lewat Wi-Fi kantor.
function daftar_ip_kantor(): array {
    return array_values(array_filter(array_map('trim', explode(',', kantor()['ip_kantor']))));
}
function ip_klien(): string { return (string)($_SERVER['REMOTE_ADDR'] ?? ''); }
function ip_di_kantor(): bool { $ip = ip_klien(); return $ip !== '' && in_array($ip, daftar_ip_kantor(), true); }
function jarak_meter(float $lat1, float $lng1, float $lat2, float $lng2): int {
    $r = 6371000.0;
    $p1 = deg2rad($lat1); $p2 = deg2rad($lat2);
    $dp = $p2 - $p1; $dl = deg2rad($lng2 - $lng1);
    $a = sin($dp / 2) ** 2 + cos($p1) * cos($p2) * sin($dl / 2) ** 2;
    return (int)round(2 * $r * asin(min(1, sqrt($a))));
}

/* ---------- wajah ---------- */
function jarak_wajah(array $a, array $b): float {
    $s = 0.0;
    for ($i = 0; $i < 128; $i++) { $d = (float)$a[$i] - (float)$b[$i]; $s += $d * $d; }
    return sqrt($s);
}
function descriptor_valid($d): bool {
    if (!is_array($d) || count($d) !== 128) return false;
    foreach ($d as $v) if (!is_int($v) && !is_float($v)) return false;
    return true;
}

/* ---------- periode magang ---------- */
function periode_status(array $u): array {
    $today = date('Y-m-d');
    if (empty($u['periode_mulai']) || empty($u['periode_selesai'])) return ['Belum diatur', 'muted'];
    if ($today < $u['periode_mulai']) return ['Belum mulai', 'info'];
    if ($today > $u['periode_selesai']) return ['Selesai', 'muted'];
    return ['Berjalan', 'ok'];
}
function hari_kerja(string $dari, string $sampai): int {
    $n = 0;
    for ($t = strtotime($dari); $t <= strtotime($sampai); $t += 86400) if ((int)date('N', $t) <= 5) $n++;
    return $n;
}

/* ---------- poin & ranking ----------
   Absen masuk sampai batas (jam_masuk + toleransi) = +poin_tepat. Lewat batas = dikurangi
   poin_per_menit untuk setiap menit keterlambatan (pembulatan ke atas). Poin dihitung dari
   data absensi, jadi selalu cocok dengan riwayat. */
function detik_jam(string $t): int {
    $p = array_pad(explode(':', $t), 3, 0);
    return (int)$p[0] * 3600 + (int)$p[1] * 60 + (int)$p[2];
}
function batas_masuk_detik(): int { return detik_jam(cfg('jam_masuk') . ':00') + (int)cfg('toleransi_menit') * 60; }
function menit_telat(?string $jam_masuk): int {
    if (!$jam_masuk) return 0;
    $d = detik_jam($jam_masuk) - batas_masuk_detik();
    return $d > 0 ? (int)ceil($d / 60) : 0;
}
function poin_hari(?string $jam_masuk): ?int {
    if (!$jam_masuk) return null;
    $m = menit_telat($jam_masuk);
    return $m > 0 ? -$m * (int)cfg('poin_per_menit', 1) : (int)cfg('poin_tepat', 10);
}
// Hari tidak hadir per mahasiswa dalam rentang tanggal: izin/sakit (dicatat admin) dan alpa
// (hari kerja Sen-Jum dalam periode magang, sudah lewat, bukan libur, tanpa absen dan tanpa izin).
// $users: baris dengan id, periode_mulai, periode_selesai, created_at.
// Hasil: [user_id => [['tanggal' => , 'jenis' => 'izin'|'sakit'|'alpa', 'catatan' => ], ...]] terbaru dulu.
function ketidakhadiran(array $users, string $dari, string $sampai): array {
    if (!$users) return [];
    $ids = array_map('intval', array_column($users, 'id'));
    $in = implode(',', array_fill(0, count($ids), '?'));
    $rng = array_merge([$dari, $sampai], $ids);
    $hadir = [];
    foreach (q("SELECT user_id, tanggal FROM absensi WHERE jam_masuk IS NOT NULL AND tanggal BETWEEN ? AND ? AND user_id IN ($in)", $rng)->fetchAll() as $r) $hadir[$r['user_id']][$r['tanggal']] = 1;
    $izin = [];
    foreach (q("SELECT user_id, tanggal, jenis, catatan FROM izin WHERE tanggal BETWEEN ? AND ? AND user_id IN ($in)", $rng)->fetchAll() as $r) $izin[$r['user_id']][$r['tanggal']] = $r;
    $libur = array_flip(array_column(q('SELECT tanggal FROM libur WHERE tanggal BETWEEN ? AND ?', [$dari, $sampai])->fetchAll(), 'tanggal'));
    $kemarin = date('Y-m-d', strtotime('-1 day'));
    $out = [];
    foreach ($users as $u) {
        $id = (int)$u['id']; $list = [];
        foreach ($izin[$id] ?? [] as $tgl => $r) if (empty($hadir[$id][$tgl])) $list[$tgl] = ['tanggal' => $tgl, 'jenis' => $r['jenis'], 'catatan' => (string)$r['catatan']];
        if (!empty($u['periode_mulai']) && !empty($u['periode_selesai'])) {
            $mulai = max($dari, $u['periode_mulai'], substr((string)($u['created_at'] ?? $dari), 0, 10));
            $akhir = min($sampai, $u['periode_selesai'], $kemarin);
            for ($t = strtotime($mulai); $t <= strtotime($akhir); $t += 86400) {
                $d = date('Y-m-d', $t);
                if (isset($list[$d]) || !empty($hadir[$id][$d]) || (int)date('N', $t) > 5 || isset($libur[$d])) continue;
                $list[$d] = ['tanggal' => $d, 'jenis' => 'alpa', 'catatan' => ''];
            }
        }
        krsort($list);
        $out[$id] = array_values($list);
    }
    return $out;
}
// Ranking mahasiswa aktif. $bulan = 'YYYY-MM' atau '' untuk semua waktu.
function ranking(string $bulan = '', int $divisi = 0): array {
    $b = batas_masuk_detik();
    $on = 'a.user_id = u.id AND a.jam_masuk IS NOT NULL';
    $args = [$b, $b, $b, $b];
    $dari = '2000-01-01'; $sampai = '2100-12-31';
    if ($bulan !== '') {
        $dari = $bulan . '-01'; $sampai = date('Y-m-t', strtotime($dari));
        $on .= ' AND a.tanggal BETWEEN ? AND ?'; $args[] = $dari; $args[] = $sampai;
    }
    $where = 'u.role = "mahasiswa" AND u.aktif = 1';
    if ($divisi) { $where .= ' AND u.divisi_id = ?'; $args[] = $divisi; }
    $rows = q('SELECT u.id, u.username, u.nama, u.periode_mulai, u.periode_selesai, u.created_at, d.nama AS divisi, COUNT(a.id) AS hadir,
                 COALESCE(SUM(TIME_TO_SEC(a.jam_masuk) <= ?), 0) AS tepat,
                 COALESCE(SUM(TIME_TO_SEC(a.jam_masuk) > ?), 0) AS telat,
                 COALESCE(SUM(CASE WHEN TIME_TO_SEC(a.jam_masuk) > ? THEN CEIL((TIME_TO_SEC(a.jam_masuk) - ?) / 60) ELSE 0 END), 0) AS menit_telat
               FROM users u LEFT JOIN divisi d ON d.id = u.divisi_id LEFT JOIN absensi a ON ' . $on . '
               WHERE ' . $where . ' GROUP BY u.id, u.username, u.nama, u.periode_mulai, u.periode_selesai, u.created_at, d.nama', $args)->fetchAll();
    $tidak = ketidakhadiran($rows, $dari, $sampai);
    $pt = (int)cfg('poin_tepat', 10); $pm = (int)cfg('poin_per_menit', 1); $pa = (int)cfg('poin_alpa', 15);
    foreach ($rows as &$r) {
        foreach (['hadir', 'tepat', 'telat', 'menit_telat'] as $k) $r[$k] = (int)$r[$k];
        $r['izin'] = $r['sakit'] = $r['alpa'] = 0;
        foreach ($tidak[(int)$r['id']] ?? [] as $x) $r[$x['jenis']]++;
        $r['poin'] = $r['tepat'] * $pt - $r['menit_telat'] * $pm - $r['alpa'] * $pa;
    }
    unset($r);
    usort($rows, fn($x, $y) => [$y['poin'], $y['tepat'], $x['nama']] <=> [$x['poin'], $x['tepat'], $y['nama']]);
    $prev = null; $rank = 0;
    foreach ($rows as $i => &$r) { if ($r['poin'] !== $prev) { $rank = $i + 1; $prev = $r['poin']; } $r['rank'] = $rank; }
    return $rows;
}

/* ---------- logbook, penilaian, rekap kehadiran ---------- */
const LAMPIRAN_EXT = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png',
    'doc' => 'application/msword', 'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'xls' => 'application/vnd.ms-excel', 'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    'ppt' => 'application/vnd.ms-powerpoint', 'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation'];
const LAMPIRAN_MAKS = 5 * 1024 * 1024;
const INDIKATOR = ['disiplin' => 'Disiplin', 'kualitas' => 'Kualitas kerja', 'inisiatif' => 'Inisiatif', 'komunikasi' => 'Komunikasi'];

// Mahasiswa yang boleh dilihat $viewer: dirinya sendiri atau admin.
function mahasiswa_boleh(array $viewer, int $mid): ?array {
    $m = q('SELECT u.*, d.nama AS divisi_nama FROM users u LEFT JOIN divisi d ON d.id = u.divisi_id WHERE u.id = ? AND u.role = "mahasiswa"', [$mid])->fetch();
    if (!$m) return null;
    if ($viewer['role'] === 'admin') return $m;
    if ($viewer['role'] === 'mahasiswa' && (int)$viewer['id'] === $mid) return $m;
    return null;
}
function senin_dari(string $tgl): string { return date('Y-m-d', strtotime('monday this week', strtotime($tgl))); }
function durasi_teks(int $menit): string { return $menit >= 60 ? intdiv($menit, 60) . ' jam' . ($menit % 60 ? ' ' . ($menit % 60) . ' menit' : '') : $menit . ' menit'; }
function status_logbook_chip(string $st): string {
    return chip(['menunggu' => 'Menunggu review', 'disetujui' => 'Disetujui', 'revisi' => 'Perlu revisi'][$st] ?? $st, ['menunggu' => 'muted', 'disetujui' => 'ok', 'revisi' => 'warn'][$st] ?? 'muted');
}
// Rekap kehadiran akumulatif sejak periode mulai (atau akun dibuat) sampai hari ini.
function rekap_kehadiran(array $m): array {
    $hari_ini = date('Y-m-d');
    $dari = !empty($m['periode_mulai']) ? max($m['periode_mulai'], substr((string)$m['created_at'], 0, 10)) : substr((string)$m['created_at'], 0, 10);
    $sampai = !empty($m['periode_selesai']) ? min($m['periode_selesai'], $hari_ini) : $hari_ini;
    $r = ['dari' => $dari, 'sampai' => $sampai, 'hadir' => 0, 'tepat' => 0, 'telat' => 0, 'izin' => 0, 'sakit' => 0, 'alpa' => 0, 'efektif' => 0, 'persen' => 0.0, 'total_hari' => 0];
    if ($sampai < $dari) return $r;
    $b = batas_masuk_detik();
    $a = q('SELECT COUNT(*) AS hadir, COALESCE(SUM(TIME_TO_SEC(jam_masuk) <= ?),0) AS tepat, COALESCE(SUM(TIME_TO_SEC(jam_masuk) > ?),0) AS telat FROM absensi WHERE user_id = ? AND jam_masuk IS NOT NULL AND tanggal BETWEEN ? AND ?', [$b, $b, $m['id'], $dari, $sampai])->fetch();
    $r['hadir'] = (int)$a['hadir']; $r['tepat'] = (int)$a['tepat']; $r['telat'] = (int)$a['telat'];
    foreach (ketidakhadiran([$m], $dari, $sampai)[(int)$m['id']] ?? [] as $x) $r[$x['jenis']]++;
    $r['efektif'] = $r['hadir'] + $r['izin'] + $r['sakit'] + $r['alpa'];
    $r['persen'] = $r['efektif'] > 0 ? round($r['hadir'] / $r['efektif'] * 100, 1) : 0.0;
    $r['total_hari'] = !empty($m['periode_mulai']) && !empty($m['periode_selesai']) ? hari_kerja($m['periode_mulai'], $m['periode_selesai']) : 0;
    return $r;
}
// Rata-rata penilaian pembimbing per indikator + keseluruhan (null jika belum ada).
function rata_penilaian(int $uid): ?array {
    $r = q('SELECT COUNT(*) AS n, AVG(disiplin) AS disiplin, AVG(kualitas) AS kualitas, AVG(inisiatif) AS inisiatif, AVG(komunikasi) AS komunikasi FROM penilaian WHERE user_id = ?', [$uid])->fetch();
    if (!(int)$r['n']) return null;
    $out = ['n' => (int)$r['n']];
    foreach (INDIKATOR as $k => $_) $out[$k] = round((float)$r[$k], 2);
    $out['total'] = round(array_sum(array_intersect_key($out, INDIKATOR)) / count(INDIKATOR), 2);
    return $out;
}
// Simpan lampiran upload ($_FILES[$field]); kembalikan [nama_simpan, nama_asli] atau string error.
function simpan_lampiran(string $field) {
    $f = $_FILES[$field] ?? null;
    if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
    if ($f['error'] !== UPLOAD_ERR_OK) return 'Upload lampiran gagal (kode ' . (int)$f['error'] . '). Coba file yang lebih kecil.';
    if ($f['size'] > LAMPIRAN_MAKS) return 'Lampiran maksimal 5 MB.';
    $asli = mb_substr(preg_replace('/[^\p{L}\p{N}._ ()-]/u', '_', basename((string)$f['name'])), 0, 150);
    $ext = strtolower(pathinfo($asli, PATHINFO_EXTENSION));
    if (!isset(LAMPIRAN_EXT[$ext])) return 'Jenis file tidak didukung. Gunakan PDF, gambar (JPG/PNG), Word, Excel, atau PowerPoint.';
    if (in_array($ext, ['pdf', 'jpg', 'jpeg', 'png'], true)) {
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
        if ($mime !== LAMPIRAN_EXT[$ext]) return 'Isi file tidak sesuai dengan ekstensinya.';
    }
    $dir = __DIR__ . '/../uploads/logbook';
    if (!is_dir($dir) && !mkdir($dir, 0775, true)) return 'Folder penyimpanan lampiran tidak bisa dibuat.';
    $nama = date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $nama)) return 'Lampiran gagal disimpan.';
    return [$nama, $asli];
}
