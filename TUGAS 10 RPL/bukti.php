<?php
require __DIR__ . '/app/bootstrap.php';
$u = require_login();
$b = q('SELECT b.file, p.user_id FROM bukti_bayar b JOIN tagihan t ON t.id = b.tagihan_id JOIN penghuni p ON p.id = t.penghuni_id WHERE b.id = ?', [(int)($_GET['id'] ?? 0)])->fetch();
if (!$b || ($u['role'] !== 'pemilik' && (int)$b['user_id'] !== (int)$u['id'])) { http_response_code(404); exit('Tidak ditemukan.'); }
$path = __DIR__ . '/storage/bukti/' . basename($b['file']);
if (!is_file($path)) { http_response_code(404); exit('File tidak ada.'); }
$ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
header('Content-Type: ' . ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'pdf' => 'application/pdf'][$ext]);
header('Content-Disposition: inline');
readfile($path);
