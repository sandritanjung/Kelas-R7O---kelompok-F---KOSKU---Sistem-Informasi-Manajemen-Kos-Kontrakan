<?php
/** Variabel yang dipakai: $pageTitle, $active, $user, $bodyAttr (opsional), $showHills (opsional) */
$isOwner = $user['role'] === 'pemilik';
$nav = $isOwner
    ? [
        'dashboard'  => ['Dashboard', 'layout-dashboard', 'pemilik/dashboard.php'],
        'kamar'      => ['Data Kamar', 'users', 'pemilik/kamar.php'],
        'konfirmasi' => ['Konfirmasi', 'check', 'pemilik/konfirmasi.php'],
        'pembayaran' => ['Pembayaran', 'bell', 'pemilik/pembayaran.php'],
        'keluhan'    => ['Keluhan', 'settings', 'pemilik/keluhan.php'],
    ]
    : [
        'dashboard'  => ['Beranda', 'layout-dashboard', 'penghuni/dashboard.php'],
        'tagihan'    => ['Tagihan', 'bell', 'penghuni/tagihan.php'],
        'keluhan'    => ['Keluhan', 'settings', 'penghuni/keluhan.php'],
    ];
$appName = config('app')['name'];
?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?> · <?= e($appName) ?></title>
<link rel="icon" type="image/svg+xml" href="<?= e(url('assets/img/logo.svg')) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(url('assets/css/app.css')) ?>">
</head>
<body<?= !empty($bodyAttr) ? ' ' . $bodyAttr : '' ?>>
<div class="app">
  <aside class="sidebar">
    <a class="brand" href="<?= e(url(home_for($user['role']))) ?>"><?= logo(76) ?></a>
    <nav class="nav" aria-label="Menu utama">
      <?php foreach ($nav as $key => [$label, $ic, $href]): ?>
        <a href="<?= e(url($href)) ?>" class="<?= $active === $key ? 'active' : '' ?>"<?= $active === $key ? ' aria-current="page"' : '' ?>><?= icon($ic, 28) ?><span><?= e($label) ?></span></a>
      <?php endforeach; ?>
    </nav>
    <div class="sidebar-foot">
      <div class="user-chip"><?= e($user['nama']) ?> · <?= $isOwner ? 'Pemilik kos' : 'Penghuni' ?></div>
      <form method="post" action="<?= e(url('logout.php')) ?>">
        <?= csrf_field() ?>
        <button class="btn-logout" type="submit"><?= icon('log-out', 28) ?> Keluar</button>
      </form>
    </div>
  </aside>
  <main class="main">
    <?php if (!empty($showHills)): ?><div class="decor" aria-hidden="true"></div><?php endif; ?>
    <?php $fl = take_flashes(); if ($fl): ?>
      <div class="toasts" role="status">
        <?php foreach ($fl as $f): ?>
          <div class="toast <?= e($f['t']) ?>"><?= icon($f['t'] === 'success' ? 'check' : 'alert', 20) ?><div><?= $f['m'] /* sudah di-escape oleh pemanggil */ ?></div></div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
