<?php
require __DIR__ . '/../app/bootstrap.php';
$user = require_role('pemilik');

$pageTitle = 'Dashboard';
$active = 'dashboard';
$showHills = true;
$menus = [
    ['Data Kamar', 'Kelola data kamar', 'users', 'green', 'pemilik/kamar.php'],
    ['Konfirmasi', 'Periksa bukti pembayaran', 'check', 'green', 'pemilik/konfirmasi.php'],
    ['Pembayaran', 'Pantau pembayaran', 'bell', 'blue', 'pemilik/pembayaran.php'],
    ['Keluhan', 'Lihat keluhan penghuni', 'settings', 'purple', 'pemilik/keluhan.php'],
];
require __DIR__ . '/../app/views/layout_top.php';
?>
<div class="page-head">
  <div>
    <h1>Dashboard</h1>
    <p class="subtitle">Selamat datang kembali, <?= e(explode(' ', $user['nama'])[0]) ?></p>
  </div>
  <div class="head-logo"><?= logo(95) ?></div>
</div>
<div class="menu-grid">
  <?php foreach ($menus as [$title, $desc, $ic, $color, $href]): ?>
    <a class="menu-card" href="<?= e(url($href)) ?>">
      <span class="menu-icon <?= $color ?>"><?= icon($ic, 28) ?></span>
      <span><span class="menu-title"><?= e($title) ?></span><br><span class="menu-desc"><?= e($desc) ?></span></span>
    </a>
  <?php endforeach; ?>
</div>
<?php require __DIR__ . '/../app/views/layout_bottom.php'; ?>
