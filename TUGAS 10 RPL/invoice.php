<?php
require __DIR__ . '/app/bootstrap.php';
$u = require_login();
$t = q('SELECT t.*, p.nama, p.user_id, p.telepon, k.kode, tk.nama AS tipe FROM tagihan t JOIN penghuni p ON p.id = t.penghuni_id
        JOIN kamar k ON k.id = t.kamar_id JOIN tipe_kamar tk ON tk.id = k.tipe_id WHERE t.id = ? AND t.status = "lunas"', [(int)($_GET['id'] ?? 0)])->fetch();
if (!$t || ($u['role'] !== 'pemilik' && (int)$t['user_id'] !== (int)$u['id'])) { http_response_code(404); exit('Invoice tidak ditemukan.'); }
$app = config('app')['name'];
?><!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e(no_invoice($t)) ?></title>
<style>body{font-family:Inter,Arial,sans-serif;color:#1b3a26;background:#f1f8f3;margin:0;padding:24px}.inv{max-width:680px;margin:auto;background:#fff;border-radius:16px;padding:36px;box-shadow:0 2px 10px #0001}
h1{margin:0;color:#16a34a}table{width:100%;border-collapse:collapse;margin:22px 0}th,td{padding:10px;border-bottom:1px solid #e3efe6;text-align:left}th{background:#dcfce7}
.lunas{display:inline-block;background:#16a34a;color:#fff;border-radius:20px;padding:4px 14px;font-size:13px}button{background:#16a34a;color:#fff;border:0;border-radius:10px;padding:10px 18px;cursor:pointer;font-size:15px}
@media print{body{background:#fff;padding:0}.inv{box-shadow:none}.np{display:none}}</style></head><body>
<div class="inv"><h1><?= e($app) ?></h1><p>Invoice <b><?= e(no_invoice($t)) ?></b> <span class="lunas">LUNAS</span></p>
<p>Penghuni: <b><?= e($t['nama']) ?></b><br>Kamar: <?= e($t['kode']) ?> (<?= e($t['tipe']) ?>)<br>Tanggal bayar: <?= e(tgl($t['tgl_bayar'], true)) ?> · <?= e($t['metode'] ?: '-') ?></p>
<table><tr><th>Deskripsi</th><th>Jumlah</th></tr><tr><td>Sewa kamar <?= e($t['kode']) ?> · <?= e(periode_label($t['periode'])) ?></td><td><?= e(rupiah($t['jumlah'])) ?></td></tr><tr><th>Total</th><th><?= e(rupiah($t['jumlah'])) ?></th></tr></table>
<button class="np" onclick="print()">Cetak / Simpan PDF</button></div></body></html>
