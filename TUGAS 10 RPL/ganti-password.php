<?php
require __DIR__ . '/app/bootstrap.php';
$user = require_login();

$errors = [];
if (is_post()) {
    csrf_verify();
    $old = (string)($_POST['lama'] ?? '');
    $new = (string)($_POST['baru'] ?? '');
    $rep = (string)($_POST['ulangi'] ?? '');
    $row = q('SELECT password_hash FROM users WHERE id = ?', [$user['id']])->fetch();
    if (!password_verify($old, $row['password_hash'])) $errors['lama'] = 'Kata sandi saat ini tidak sesuai.';
    if (mb_strlen($new) < 8) $errors['baru'] = 'Kata sandi baru minimal 8 karakter.';
    elseif ($new === $old) $errors['baru'] = 'Kata sandi baru harus berbeda dari yang lama.';
    if ($new !== $rep) $errors['ulangi'] = 'Konfirmasi kata sandi tidak sama.';
    if (!$errors) {
        q('UPDATE users SET password_hash = ?, must_change_password = 0 WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $user['id']]);
        session_regenerate_id(true);
        flash('success', 'Kata sandi berhasil diubah.');
        redirect(home_for($user['role']));
    }
}
$forced = (int)$user['must_change_password'] === 1;
?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Ganti kata sandi · <?= e(config('app')['name']) ?></title>
<link rel="icon" type="image/svg+xml" href="<?= e(url('assets/img/logo.svg')) ?>">
<link rel="stylesheet" href="<?= e(url('assets/css/app.css')) ?>">
</head>
<body>
<div class="center-page">
  <form class="card center-card" method="post">
    <?= logo(76) ?>
    <h1 style="font-size:28px;margin-top:14px">Ganti kata sandi</h1>
    <p class="subtitle" style="margin-bottom:22px"><?= $forced ? 'Demi keamanan, buat kata sandi pribadi sebelum melanjutkan.' : 'Perbarui kata sandi akunmu.' ?></p>
    <?= csrf_field() ?>
    <div class="field"><label for="lama"><?= $forced ? 'Kata sandi sementara' : 'Kata sandi saat ini' ?></label>
      <input class="input" id="lama" name="lama" type="password" required autocomplete="current-password">
      <?php if (isset($errors['lama'])): ?><span class="field-error"><?= e($errors['lama']) ?></span><?php endif; ?></div>
    <div class="field"><label for="baru">Kata sandi baru</label>
      <input class="input" id="baru" name="baru" type="password" required minlength="8" autocomplete="new-password">
      <?php if (isset($errors['baru'])): ?><span class="field-error"><?= e($errors['baru']) ?></span><?php endif; ?></div>
    <div class="field"><label for="ulangi">Ulangi kata sandi baru</label>
      <input class="input" id="ulangi" name="ulangi" type="password" required minlength="8" autocomplete="new-password">
      <?php if (isset($errors['ulangi'])): ?><span class="field-error"><?= e($errors['ulangi']) ?></span><?php endif; ?></div>
    <div class="dlg-actions" style="justify-content:space-between">
      <?php if (!$forced): ?><a class="btn btn-ghost" href="<?= e(url(home_for($user['role']))) ?>">Batal</a><?php else: ?><span></span><?php endif; ?>
      <button class="btn btn-primary lg" type="submit">Simpan kata sandi</button>
    </div>
  </form>
</div>
</body>
</html>
