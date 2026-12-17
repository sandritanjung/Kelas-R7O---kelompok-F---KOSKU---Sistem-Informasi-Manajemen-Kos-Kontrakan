<?php
require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../app/billing.php';
$user = require_role('penghuni');
$me = penghuni_saya((int)$user['id']);
if (!$me) { logout_user(); redirect('login.php'); }

if (is_post()) {
    csrf_verify();
    if (input('action', 10) === 'baca') {
        q('UPDATE notifikasi SET dibaca = 1 WHERE user_id = ?', [$user['id']]);
    }
    redirect('penghuni/dashboard.php');
}

ensure_tagihan(date('Y-m'));
$tagihan = q('SELECT *, DATEDIFF(CURDATE(), jatuh_tempo) AS telat FROM tagihan WHERE penghuni_id = ? AND periode = ?', [$me['id'], date('Y-m')])->fetch();
$tung = q('SELECT COUNT(*) AS n, COALESCE(SUM(jumlah), 0) AS total, COALESCE(MAX(DATEDIFF(CURDATE(), jatuh_tempo)), 0) AS hari
           FROM tagihan WHERE penghuni_id = ? AND status = "belum" AND jatuh_tempo < CURDATE()', [$me['id']])->fetch();
$notif = q('SELECT judul, isi, tipe, dibaca, created_at FROM notifikasi WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT 6', [$user['id']])->fetchAll();
$belumBaca = (int)q('SELECT COUNT(*) FROM notifikasi WHERE user_id = ? AND dibaca = 0', [$user['id']])->fetchColumn();

$pageTitle = 'Beranda';
$active = 'dashboard';
$showHills = true;
require __DIR__ . '/../app/views/layout_top.php';
?>
<div class="page-head">
  <div>
    <h1>Halo, <?= e(explode(' ', $me['nama'])[0]) ?></h1>
    <p class="subtitle">Selamat datang di akun kamarmu</p>
  </div>
  <div class="head-logo"><?= logo(95) ?></div>
</div>

<?php if ((int)$tung['n'] > 0): ?>
  <div class="alert-banner" role="alert">
    <?= icon('alert', 28) ?>
    <div class="grow"><strong>Tagihan kamarmu terlambat <?= (int)$tung['hari'] ?> hari</strong>Total yang belum dibayar <?= e(rupiah($tung['total'])) ?>. Mohon segera lunasi ke pengelola kos.</div>
    <a class="btn btn-ghost" href="<?= e(url('penghuni/tagihan.php')) ?>">Lihat tagihan</a>
  </div>
<?php endif; ?>

<div class="grid-2">
  <div class="card card-pad">
    <div class="stat-label">Kamar saya</div>
    <div class="room-badge"><?= e($me['kode']) ?></div>
    <div class="stat-sub"><?= e($me['tipe']) ?> · <?= e($me['ukuran']) ?> · Blok <?= e($me['blok']) ?></div>
    <div class="stat-sub" style="margin-top:6px">Sewa <?= e(rupiah($me['tarif'])) ?> per bulan</div>
  </div>
  <div class="card card-pad">
    <div class="stat-label">Tagihan <?= e(periode_label(date('Y-m'))) ?></div>
    <?php if ($tagihan): ?>
      <div class="stat-num" style="font-size:34px"><?= e(rupiah($tagihan['jumlah'])) ?></div>
      <?php if ($tagihan['status'] === 'lunas'): ?>
        <span class="chip green">Lunas</span> <span class="cell-sub">Dibayar <?= e(tgl($tagihan['tgl_bayar'])) ?><?= $tagihan['metode'] ? ' · ' . e($tagihan['metode']) : '' ?></span>
      <?php else: [$label, $warna] = status_belum($tagihan); ?>
        <span class="chip <?= $warna ?>"><?= e($label) ?></span> <span class="cell-sub">Jatuh tempo <?= e(tgl($tagihan['jatuh_tempo'])) ?></span>
      <?php endif; ?>
    <?php else: ?><div class="stat-sub">Belum ada tagihan bulan ini.</div><?php endif; ?>
  </div>
</div>

<section class="card" style="margin-bottom:24px">
  <div class="card-head">
    <div><h2>Notifikasi</h2><div class="meta"><?= $belumBaca ? $belumBaca . ' belum dibaca' : 'Semua sudah dibaca' ?></div></div>
    <?php if ($belumBaca): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="baca"><button class="btn btn-ghost" type="submit">Tandai semua dibaca</button></form><?php endif; ?>
  </div>
  <div class="notice-list" style="margin-top:8px">
    <?php foreach ($notif as $n): ?>
      <div class="notice <?= $n['dibaca'] ? '' : 'unread' ?>">
        <span class="avatar <?= $n['tipe'] === 'telat' ? 'red' : '' ?>"><?= icon($n['tipe'] === 'telat' ? 'alert' : 'bell', 22) ?></span>
        <div class="grow"><div class="cell-name"><?= e($n['judul']) ?></div><div class="cell-sub"><?= e($n['isi']) ?></div></div>
        <span class="cell-sub"><?= e(tgl($n['created_at'], true)) ?></span>
      </div>
    <?php endforeach; ?>
    <?php if (!$notif): ?><div class="empty">Belum ada notifikasi.</div><?php endif; ?>
  </div>
</section>

<div class="head-actions" style="justify-content:flex-start;flex-wrap:wrap">
  <a class="btn btn-outline lg" href="<?= e(url('penghuni/tagihan.php')) ?>">Riwayat tagihan</a>
  <a class="btn btn-outline lg" href="<?= e(url('penghuni/keluhan.php')) ?>">Ajukan keluhan</a>
  <a class="btn btn-ghost lg" href="<?= e(url('ganti-password.php')) ?>"><?= icon('key', 18) ?> Ganti kata sandi</a>
</div>
<?php require __DIR__ . '/../app/views/layout_bottom.php'; ?>
