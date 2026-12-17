<?php
require __DIR__ . '/../app/bootstrap.php';
$user = require_role('pemilik');

if (is_post()) {
    csrf_verify();
    $act = input('action', 10);
    if ($act === 'tambah') {
        $kode = strtoupper(input('kode', 10));
        $tipe = (int)($_POST['tipe_id'] ?? 0);
        if (!preg_match('/^[A-Z0-9-]{1,10}$/', $kode) || !q('SELECT 1 FROM tipe_kamar WHERE id = ?', [$tipe])->fetch()) {
            flash('error', 'Kode kamar (huruf/angka) dan tipe wajib diisi dengan benar.');
        } elseif (q('SELECT 1 FROM kamar WHERE kode = ?', [$kode])->fetch()) {
            flash('error', 'Kode kamar ' . $kode . ' sudah ada.');
        } else {
            q('INSERT INTO kamar (kode, blok, tipe_id) VALUES (?,?,?)', [$kode, substr($kode, 0, 1), $tipe]);
            flash('success', 'Kamar ' . $kode . ' ditambahkan.');
        }
    } elseif ($act === 'hapus') {
        $id = (int)($_POST['id'] ?? 0);
        $dipakai = q('SELECT 1 FROM penghuni WHERE kamar_id = ? AND status = "aktif"', [$id])->fetch()
                || q('SELECT 1 FROM tagihan WHERE kamar_id = ?', [$id])->fetch();
        if ($dipakai) { flash('error', 'Kamar masih dihuni atau punya riwayat tagihan, tidak bisa dihapus.'); }
        else { q('DELETE FROM kamar WHERE id = ?', [$id]); flash('success', 'Kamar dihapus.'); }
    }
    redirect('pemilik/kamar.php');
}
$tipeList = q('SELECT id, nama, ukuran, tarif FROM tipe_kamar ORDER BY tarif')->fetchAll();

$rooms = q('SELECT k.id, k.kode, k.blok, t.nama AS tipe, t.ukuran, p.nama AS penghuni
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
  <div class="card-head"><h2>Tambah kamar</h2></div>
  <form method="post" style="display:flex;gap:12px;flex-wrap:wrap;padding:0 28px 24px;align-items:end"><?= csrf_field() ?><input type="hidden" name="action" value="tambah">
    <div class="field" style="margin:0"><label for="f-kode">Kode kamar</label><input class="input" id="f-kode" name="kode" placeholder="mis. A04" maxlength="10" required></div>
    <div class="field" style="margin:0"><label for="f-tipe">Tipe</label><select class="select" id="f-tipe" name="tipe_id"><?php foreach ($tipeList as $t): ?><option value="<?= (int)$t['id'] ?>"><?= e($t['nama'] . ' · ' . $t['ukuran'] . ' · ' . rupiah($t['tarif'])) ?></option><?php endforeach; ?></select></div>
    <button class="btn btn-primary lg" type="submit"><?= icon('plus', 18) ?> Tambah</button>
  </form>
</section>
<section class="card">
  <div class="card-head">
    <div><h2>Daftar kamar</h2><div class="meta"><?= $total ?> kamar · <?= count($bloks) ?> blok</div></div>
    <a class="link-arrow" href="<?= e(url('pemilik/penghuni.php')) ?>">Data penghuni kamar <?= icon('arrow-right', 20) ?></a>
  </div>
  <div class="table-wrap">
    <table class="tbl">
      <thead><tr><th>Kamar</th><th>Tipe kamar</th><th>Penghuni saat ini</th><th>Status</th><th>Blok</th><th></th></tr></thead>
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
          <td><?php if (!$r['penghuni']): ?><form method="post" onsubmit="return confirm('Hapus kamar <?= e($r['kode']) ?>?')"><?= csrf_field() ?><input type="hidden" name="action" value="hapus"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-danger" type="submit"><?= icon('trash', 16) ?> Hapus</button></form><?php endif; ?></td>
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
