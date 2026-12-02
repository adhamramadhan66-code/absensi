<?php
// Menyajikan lampiran logbook hanya untuk pemilik atau admin.
require __DIR__ . '/inc/bootstrap.php';
$u = require_login();

$l = q('SELECT id, user_id, lampiran, lampiran_nama FROM logbook WHERE id = ?', [(int)($_GET['id'] ?? 0)])->fetch();
if (!$l || !$l['lampiran'] || !mahasiswa_boleh($u, (int)$l['user_id'])) { http_response_code(404); exit; }

$dir  = realpath(__DIR__ . '/uploads/logbook');
$path = $dir ? realpath($dir . '/' . $l['lampiran']) : false;
if (!$path || strpos($path, $dir) !== 0 || !is_file($path)) { http_response_code(404); exit; }

$ext  = strtolower(pathinfo($l['lampiran'], PATHINFO_EXTENSION));
$mime = LAMPIRAN_EXT[$ext] ?? 'application/octet-stream';
$inline = in_array($ext, ['pdf', 'jpg', 'jpeg', 'png'], true);
$nama = preg_replace('/[^A-Za-z0-9._-]/', '_', (string)$l['lampiran_nama']) ?: 'lampiran.' . $ext;

header('Content-Type: ' . $mime);
header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . '; filename="' . $nama . '"');
header('Content-Length: ' . filesize($path));
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; sandbox");
header('Cache-Control: private, max-age=600');
readfile($path);
