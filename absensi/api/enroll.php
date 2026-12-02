<?php
// POST JSON: { descriptors: [[128 angka], [128 angka], ...] }  (3 sampai 5 sampel wajah)
require __DIR__ . '/../inc/bootstrap.php';

function gagal(string $pesan, int $code = 422): void { json_out(['ok' => false, 'error' => $pesan], $code); }

$u = auth_user();
if (!$u || $u['role'] !== 'mahasiswa') gagal('Sesi berakhir. Silakan masuk kembali.', 401);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') gagal('Metode tidak diizinkan.', 405);
if (!csrf_ok()) gagal('Sesi formulir kedaluwarsa. Muat ulang halaman.', 419);
if (!empty($u['face_descriptor'])) gagal('Wajah sudah terdaftar. Minta admin mereset bila ingin mendaftar ulang.', 409);

$in = json_decode(file_get_contents('php://input') ?: '', true);
$set = $in['descriptors'] ?? null;
if (!is_array($set) || count($set) < 3 || count($set) > 5) gagal('Butuh 3 sampai 5 sampel wajah.');
foreach ($set as $d) if (!descriptor_valid($d)) gagal('Sampel wajah tidak valid.');

foreach ($set as $d) {
    if (jarak_wajah($set[0], $d) > 0.45) gagal('Sampel wajah tidak konsisten. Pastikan hanya satu orang di depan kamera, lalu ulangi.');
}

$avg = array_fill(0, 128, 0.0);
foreach ($set as $d) foreach ($d as $i => $v) $avg[$i] += (float)$v / count($set);
$avg = array_map(fn($v) => round($v, 6), $avg);

q('UPDATE users SET face_descriptor = ?, face_updated_at = NOW() WHERE id = ? AND face_descriptor IS NULL', [json_encode($avg), $u['id']]);
json_out(['ok' => true, 'pesan' => 'Wajah berhasil didaftarkan.']);
