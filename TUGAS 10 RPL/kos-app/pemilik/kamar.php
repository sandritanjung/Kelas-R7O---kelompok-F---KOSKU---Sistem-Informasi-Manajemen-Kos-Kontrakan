<?php
require __DIR__ . '/../app/bootstrap.php';
$user = require_role('pemilik');

$rooms = q('SELECT k.kode, k.blok, t.nama AS tipe, t.ukuran, p.nama AS penghuni
            FROM kamar k
            JOIN tipe_kamar t ON t.id = k.tipe_id
            LEFT JOIN penghuni p ON p.kamar_id = k.id AND p.status = "aktif"
            ORDER BY k.kode')->fetchAll();
$total  = count($rooms);
$dihuni = count(array_filter($rooms, fn($r) => $r['penghuni'] !== null));
$kosong = $total - $dihuni;
$bloks  = array_values(array_unique(array_column($rooms, 'blok')));
$blokTeks = count($bloks) > 1 ? implode(', ', array_slice($bloks, 0, -1)) . ', dan ' . end($bloks) : ($bloks[0] ?? '-');

$pageTitle = 'Data Kamar';
$active = 'kamar';
require __DIR__ . '/../app/views/layout_top.php';
?>
<div class="page-head">
  <div>
    <div class="eyebrow">Manajemen hunian</div>
    <h1>Data kamar</h1>
    <p class="subtitle">Pantau ketersediaan kamar dan kelola penghuni dalam satu tempat.</p>
  </div>
</div>

<div class="stats">
  <div class="card stat"><div class="stat-label">Total kamar</div><div class="stat-num"><?= sprintf('%02d', $total) ?></div><div class="stat-sub">Tersebar di blok <?= e($blokTeks) ?></div></div>
  <div class="card stat"><div class="stat-label">Kamar dihuni</div><div class="stat-num green"><?= $dihuni ?></div><div class="stat-sub">Kamar dengan penghuni aktif</div></div>
  <div class="card stat"><div class="stat-label">Kamar kosong</div><div class="stat-num amber"><?= $kosong ?></div><div class="stat-sub">Siap untuk penghuni baru</div></div>
</div>

<section class="card">
  <div class="card-head">
    <div><h2>Daftar kamar</h2><div class="meta"><?= $total ?> kamar · <?= count($bloks) ?> blok</div></div>
    <a class="link-arrow" href="<?= e(url('pemilik/penghuni.php')) ?>">Data penghuni kamar <?= icon('arrow-right', 20) ?></a>
  </div>
  <div class="table-wrap">
    <table class="tbl">
      <thead><tr><th>Kamar</th><th>Tipe kamar</th><th>Penghuni saat ini</th><th>Status</th><th>Blok</th></tr></thead>
      <tbody>
      <?php foreach ($rooms as $r): ?>
        <tr>
          <td class="cell-name"><?= e($r['kode']) ?></td>
          <td><?= e($r['tipe']) ?><div class="cell-sub"><?= e($r['ukuran']) ?></div></td>
          <td><?php if ($r['penghuni']): ?>
            <div class="person"><span class="avatar"><?= e(inisial($r['penghuni'])) ?></span><span class="cell-name"><?= e($r['penghuni']) ?></span></div>
          <?php else: ?><span class="cell-sub">Belum ada penghuni</span><?php endif; ?></td>
          <td><?= $r['penghuni'] ? '<span class="chip green"><span class="dot"></span>Dihuni</span>' : '<span class="chip gray"><span class="dot"></span>Kosong</span>' ?></td>
          <td>Blok <?= e($r['blok']) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <div class="table-foot">
    <span>Pilih “Data penghuni kamar” untuk melihat identitas dan mengelola penghuni.</span>
    <span>Informasi pribadi hanya dapat diakses pengelola.</span>
  </div>
</section>
<?php require __DIR__ . '/../app/views/layout_bottom.php'; ?>
