<?php
// Menyajikan foto absensi hanya untuk admin atau pemilik foto.
require __DIR__ . '/inc/bootstrap.php';
$u = require_login();

$id   = (int)($_GET['id'] ?? 0);
$tipe = ($_GET['t'] ?? '') === 'keluar' ? 'keluar' : 'masuk';
$row  = q('SELECT user_id, foto_masuk, foto_keluar FROM absensi WHERE id = ?', [$id])->fetch();

if (!$row || ($u['role'] !== 'admin' && (int)$row['user_id'] !== (int)$u['id'])) { http_response_code(404); exit; }

$file = $row['foto_' . $tipe] ?? '';
$path = realpath(__DIR__ . '/uploads/absen/' . $file);
$dir  = realpath(__DIR__ . '/uploads/absen');
if (!$file || !$path || !$dir || strpos($path, $dir) !== 0 || !is_file($path)) { http_response_code(404); exit; }

header('Content-Type: image/jpeg');
header('Cache-Control: private, max-age=3600');
header('X-Content-Type-Options: nosniff');
readfile($path);
