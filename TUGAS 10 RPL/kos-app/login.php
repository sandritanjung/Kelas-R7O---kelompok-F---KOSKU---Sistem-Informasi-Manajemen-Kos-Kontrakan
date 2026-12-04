<?php
require __DIR__ . '/app/bootstrap.php';

$u = current_user();
if ($u) redirect(home_for($u['role']));

$error = null;
$email = '';
if (is_post()) {
    csrf_verify();
    $email = input('email', 120);
    $error = attempt_login($email, (string)($_POST['password'] ?? ''));
    if ($error === null) {
        $u = current_user(true);
        redirect(home_for($u['role']));
    }
}
$debug = config('app')['debug'];
?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Masuk · <?= e(config('app')['name']) ?></title>
<link rel="icon" type="image/svg+xml" href="<?= e(url('assets/img/logo.svg')) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(url('assets/css/app.css')) ?>">
</head>
<body>
<div class="login">
  <div class="login-art" aria-hidden="true">
    <div class="logo-big"><?= logo(304) ?></div>
    <div class="hills"></div>
  </div>
  <div class="login-form">
    <form class="login-box" method="post" autocomplete="on" novalidate>
      <?= logo(76) ?>
      <h1>Masuk</h1>
      <p class="subtitle">Silakan masuk untuk melanjutkan</p>
      <?php if ($error): ?><div class="toast error" role="alert" style="margin-bottom:18px"><?= icon('alert', 20) ?><div><?= e($error) ?></div></div><?php endif; ?>
      <?= csrf_field() ?>
      <div class="field">
        <label class="sr-only" for="email">Email</label>
        <div class="pill-input"><?= icon('user', 24) ?>
          <input class="input" id="email" name="email" type="email" placeholder="Email" value="<?= e($email) ?>" required autofocus autocomplete="username">
        </div>
      </div>
      <div class="field">
        <label class="sr-only" for="password">Kata sandi</label>
        <div class="pill-input"><?= icon('lock', 24) ?>
          <input class="input" id="password" name="password" type="password" placeholder="Kata sandi" required autocomplete="current-password">
          <button class="eye" type="button" data-toggle-pass="password" aria-label="Tampilkan atau sembunyikan kata sandi"><?= icon('eye-off', 24) ?></button>
        </div>
      </div>
      <button class="btn btn-primary" type="submit">Masuk</button>
      <?php if ($debug): ?>
        <div class="demo-note">
          <b>Akun contoh (mode debug)</b><br>
          Pemilik kos: pemilik@kos.test / Pemilik123!<br>
          Penghuni: ayu.putri@email.com / Penghuni123!
        </div>
      <?php endif; ?>
    </form>
  </div>
</div>
<script src="<?= e(url('assets/js/app.js')) ?>"></script>
</body>
</html>
