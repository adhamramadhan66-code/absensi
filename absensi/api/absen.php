<?php
// POST JSON: { tipe: "masuk"|"keluar", lat, lng, akurasi, descriptor: [128 angka], foto: "data:image/jpeg;base64,..." }
require __DIR__ . '/../inc/bootstrap.php';

function gagal(string $pesan, int $code = 422): void { json_out(['ok' => false, 'error' => $pesan], $code); }

$u = auth_user();
if (!$u || $u['role'] !== 'mahasiswa') gagal('Sesi berakhir. Silakan masuk kembali.', 401);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') gagal('Metode tidak diizinkan.', 405);
if (!csrf_ok()) gagal('Sesi formulir kedaluwarsa. Muat ulang halaman.', 419);

$in = json_decode(file_get_contents('php://input') ?: '', true);
if (!is_array($in)) gagal('Data tidak terbaca.');

$tipe = $in['tipe'] ?? '';
if (!in_array($tipe, ['masuk', 'keluar'], true)) gagal('Jenis absen tidak dikenal.');

$today = date('Y-m-d');
$now   = date('H:i:s');

/* 1. Periode magang */
if (empty($u['periode_mulai']) || empty($u['periode_selesai'])) gagal('Periode magang Anda belum diatur admin.');
if ($today < $u['periode_mulai'] || $today > $u['periode_selesai']) gagal('Hari ini di luar periode magang Anda.');

/* 2. Wajah terdaftar */
if (empty($u['face_descriptor'])) gagal('Wajah Anda belum didaftarkan. Daftarkan dulu di menu Daftar Wajah.');

/* 3. Lokasi: lewat Wi-Fi kantor (IP terdaftar) ATAU GPS di dalam radius */
$kantor = kantor();
$via_ip = ip_di_kantor();
$lat = $in['lat'] ?? null; $lng = $in['lng'] ?? null; $akurasi = $in['akurasi'] ?? null;
$punya_gps = is_numeric($lat) && is_numeric($lng) && is_numeric($akurasi);
if (!$punya_gps && !$via_ip) gagal('Lokasi tidak terbaca. Nyalakan GPS dan izinkan akses lokasi.');
$jarak = null;
if ($punya_gps) {
    $lat = (float)$lat; $lng = (float)$lng; $akurasi = (int)round((float)$akurasi);
    if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) gagal('Koordinat tidak valid.');
    $jarak = jarak_meter($lat, $lng, $kantor['lat'], $kantor['lng']);
} else {
    $lat = $lng = $akurasi = null;
}
if (!$via_ip) {
    if ($akurasi > $kantor['akurasi_maks_m']) gagal("Akurasi GPS kurang baik (±{$akurasi} m, batas {$kantor['akurasi_maks_m']} m). Pindah ke tempat terbuka lalu coba lagi.");
    if ($jarak > $kantor['radius_m']) gagal("Anda berada {$jarak} m dari kantor. Batas absen {$kantor['radius_m']} m.");
}

/* 4. Wajah cocok */
if (!descriptor_valid($in['descriptor'] ?? null)) gagal('Wajah tidak terbaca. Hadapkan wajah ke kamera.');
$ref = json_decode($u['face_descriptor'], true);
if (!descriptor_valid($ref)) gagal('Data wajah terdaftar rusak. Minta admin mereset wajah Anda.');
$skor = jarak_wajah($in['descriptor'], $ref);
if ($skor > (float)cfg('wajah_ambang')) gagal('Wajah tidak cocok dengan data terdaftar. Coba lagi dengan pencahayaan yang cukup.');

/* 5. Foto bukti */
$foto = (string)($in['foto'] ?? '');
if (!preg_match('#^data:image/jpeg;base64,([A-Za-z0-9+/=]+)$#', $foto, $m)) gagal('Foto bukti tidak valid.');
$bin = base64_decode($m[1], true);
if ($bin === false || strlen($bin) > 1_500_000 || strlen($bin) < 2000) gagal('Ukuran foto tidak sesuai.');
$info = @getimagesizefromstring($bin);
if (!$info || $info['mime'] !== 'image/jpeg') gagal('Foto bukti harus berupa JPEG.');

/* 6. Aturan masuk / keluar */
$row = q('SELECT * FROM absensi WHERE user_id = ? AND tanggal = ?', [$u['id'], $today])->fetch();
if ($tipe === 'masuk' && $row && $row['jam_masuk']) gagal('Anda sudah absen masuk hari ini pukul ' . jam($row['jam_masuk']) . '.');
if ($tipe === 'keluar') {
    if (!$row || !$row['jam_masuk']) gagal('Anda belum absen masuk hari ini.');
    if ($row['jam_keluar']) gagal('Anda sudah absen keluar hari ini pukul ' . jam($row['jam_keluar']) . '.');
}

/* 7. Simpan */
$sub = date('Ym');
$dir = __DIR__ . '/../uploads/absen/' . $sub;
if (!is_dir($dir) && !mkdir($dir, 0775, true)) gagal('Folder penyimpanan foto tidak bisa dibuat.', 500);
$nama = $u['id'] . '_' . date('Ymd_His') . "_{$tipe}_" . bin2hex(random_bytes(4)) . '.jpg';
if (file_put_contents("$dir/$nama", $bin) === false) gagal('Foto gagal disimpan.', 500);
$rel = "$sub/$nama";

try {
    if ($tipe === 'masuk') {
        q('INSERT INTO absensi (user_id, tanggal, jam_masuk, lat_masuk, lng_masuk, akurasi_masuk, jarak_masuk, skor_masuk, foto_masuk)
           VALUES (?,?,?,?,?,?,?,?,?)', [$u['id'], $today, $now, $lat, $lng, $akurasi, $jarak, round($skor, 3), $rel]);
    } else {
        q('UPDATE absensi SET jam_keluar = ?, lat_keluar = ?, lng_keluar = ?, akurasi_keluar = ?, jarak_keluar = ?, skor_keluar = ?, foto_keluar = ?
           WHERE user_id = ? AND tanggal = ? AND jam_keluar IS NULL', [$now, $lat, $lng, $akurasi, $jarak, round($skor, 3), $rel, $u['id'], $today]);
    }
} catch (PDOException $ex) {
    @unlink("$dir/$nama");
    gagal('Absen gagal disimpan. Mungkin sudah tercatat, muat ulang halaman.', 409);
}

$status = $tipe === 'masuk' ? status_masuk($now)[0] : (date('H:i') < cfg('jam_pulang') ? 'Pulang cepat' : 'Tepat waktu');
json_out([
    'ok' => true, 'tipe' => $tipe, 'jam' => jam($now), 'status' => $status,
    'jarak' => $jarak, 'via_ip' => $via_ip, 'pesan' => 'Absen ' . $tipe . ' tercatat pukul ' . jam($now) . '.',
]);
