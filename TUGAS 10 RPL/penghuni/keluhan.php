<?php
require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../app/billing.php';
$user = require_role('penghuni');
$me = penghuni_saya((int)$user['id']);
if (!$me) { logout_user(); redirect('login.php'); }

$errors = [];
$old = ['judul' => '', 'kategori' => '', 'deskripsi' => ''];
if (is_post()) {
    csrf_verify();
    $old = ['judul' => input('judul', 120), 'kategori' => input('kategori', 40), 'deskripsi' => input('deskripsi', 1000)];
    if (mb_strlen($old['judul']) < 5) $errors['judul'] = 'Judul keluhan minimal 5 karakter.';
    if (!in_array($old['kategori'], KATEGORI_KELUHAN, true)) $errors['kategori'] = 'Pilih kategori keluhan.';
    if (mb_strlen($old['deskripsi']) < 10) $errors['deskripsi'] = 'Jelaskan keluhanmu minimal 10 karakter.';
    if (!$errors && (int)q('SELECT COUNT(*) FROM keluhan WHERE penghuni_id = ? AND created_at > (NOW() - INTERVAL 1 HOUR)', [$me['id']])->fetchColumn() >= 5) {
        $errors['judul'] = 'Terlalu banyak keluhan dalam satu jam. Coba lagi nanti.';
    }
    if (!$errors) {
        q('INSERT INTO keluhan (penghuni_id, kamar_id, judul, kategori, deskripsi) VALUES (?,?,?,?,?)', [$me['id'], $me['kamar_id'], $old['judul'], $old['kategori'], $old['deskripsi']]);
        flash('success', 'Keluhan terkirim. Pengelola akan menindaklanjuti dan statusnya bisa kamu pantau di sini.');
        redirect('penghuni/keluhan.php');
    }
}
$rows = q('SELECT id, judul, kategori, deskripsi, status, catatan_pemilik, created_at FROM keluhan WHERE penghuni_id = ? ORDER BY created_at DESC, id DESC', [$me['id']])->fetchAll();
$chip = ['belum' => 'red', 'proses' => 'blue', 'selesai' => 'green'];

$pageTitle = 'Keluhan';
$active = 'keluhan';
require __DIR__ . '/../app/views/layout_top.php';
$err = fn(string $k) => isset($errors[$k]) ? '<span class="field-error">' . e($errors[$k]) . '</span>' : '';
?>
<div class="page-head"><div><div class="eyebrow">Kamar <?= e($me['kode']) ?></div><h1>Keluhan</h1><p class="subtitle">Laporkan masalah di kamar atau lingkungan kos dan pantau penanganannya.</p></div></div>
<div class="grid-2" style="align-items:start">
  <form class="card card-pad" method="post" novalidate>
    <h2 style="font-size:18px;margin-bottom:16px">Ajukan keluhan</h2>
    <?= csrf_field() ?>
    <div class="field"><label for="k-judul">Judul keluhan</label><input class="input" id="k-judul" name="judul" maxlength="120" value="<?= e($old['judul']) ?>" placeholder="Contoh: Lampu kamar mati" required><?= $err('judul') ?></div>
    <div class="field"><label for="k-kat">Kategori</label>
      <select class="select" id="k-kat" name="kategori" required><option value="">Pilih kategori</option>
        <?php foreach (KATEGORI_KELUHAN as $k): ?><option<?= $old['kategori'] === $k ? ' selected' : '' ?>><?= e($k) ?></option><?php endforeach; ?></select><?= $err('kategori') ?></div>
    <div class="field"><label for="k-desk">Deskripsi</label><textarea class="textarea" id="k-desk" name="deskripsi" maxlength="1000" placeholder="Ceritakan masalahnya dengan jelas." required><?= e($old['deskripsi']) ?></textarea><?= $err('deskripsi') ?></div>
    <button class="btn btn-primary lg" type="submit">Kirim keluhan</button>
  </form>
  <section class="card">
    <div class="card-head"><h2>Keluhan saya</h2><span class="chip tile"><?= count($rows) ?> keluhan</span></div>
    <div class="notice-list" style="margin-top:8px">
      <?php foreach ($rows as $r): ?>
        <div class="notice" style="align-items:flex-start">
          <div class="grow"><div class="cell-name"><?= e($r['judul']) ?></div>
            <div class="cell-sub"><?= e(kode_keluhan((int)$r['id'])) ?> · <?= e($r['kategori']) ?> · <?= e(tgl($r['created_at'])) ?></div>
            <?php if ($r['catatan_pemilik']): ?><div class="cell-sub" style="margin-top:6px;color:var(--green-d)">Catatan pengelola: <?= e($r['catatan_pemilik']) ?></div><?php endif; ?></div>
          <span class="chip <?= $chip[$r['status']] ?>"><?= e(STATUS_KELUHAN[$r['status']]) ?></span>
        </div>
      <?php endforeach; ?>
      <?php if (!$rows): ?><div class="empty">Belum ada keluhan.</div><?php endif; ?>
    </div>
  </section>
</div>
<?php require __DIR__ . '/../app/views/layout_bottom.php'; ?>
