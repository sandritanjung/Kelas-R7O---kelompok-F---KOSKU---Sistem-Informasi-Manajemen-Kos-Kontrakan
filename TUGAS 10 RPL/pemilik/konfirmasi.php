<?php
require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../app/billing.php';
$user = require_role('pemilik');

if (is_post()) {
    csrf_verify();
    $act = input('action', 10);
    $b = q('SELECT b.id, b.tagihan_id, t.periode, t.jumlah, p.user_id, p.nama, k.kode FROM bukti_bayar b
            JOIN tagihan t ON t.id = b.tagihan_id JOIN penghuni p ON p.id = t.penghuni_id JOIN kamar k ON k.id = t.kamar_id
            WHERE b.id = ? AND b.status = "menunggu" AND t.status = "belum"', [(int)($_POST['id'] ?? 0)])->fetch();
    if (!$b) {
        flash('error', 'Bukti tidak ditemukan atau sudah diproses.');
    } elseif ($act === 'setuju') {
        $pdo = db(); $pdo->beginTransaction();
        q('UPDATE bukti_bayar SET status = "disetujui" WHERE id = ?', [$b['id']]);
        q('UPDATE tagihan SET status = "lunas", tgl_bayar = NOW(), metode = "Transfer" WHERE id = ?', [$b['tagihan_id']]);
        q('INSERT INTO notifikasi (user_id, judul, isi, tipe) VALUES (?,?,?,"info")', [$b['user_id'], 'Pembayaran dikonfirmasi',
          'Tagihan ' . periode_label($b['periode']) . ' kamar ' . $b['kode'] . ' sudah lunas. Invoice tersedia di menu Tagihan.']);
        $pdo->commit();
        flash('success', 'Pembayaran ' . $b['nama'] . ' disetujui (lunas).');
    } elseif ($act === 'tolak') {
        $alasan = input('catatan', 300);
        if ($alasan === '') { flash('error', 'Alasan penolakan wajib diisi.'); }
        else {
            q('UPDATE bukti_bayar SET status = "ditolak", catatan = ? WHERE id = ?', [$alasan, $b['id']]);
            q('INSERT INTO notifikasi (user_id, judul, isi, tipe) VALUES (?,?,?,"telat")', [$b['user_id'], 'Bukti pembayaran ditolak',
              'Bukti tagihan ' . periode_label($b['periode']) . ' ditolak: ' . $alasan . '. Silakan bayar ulang.']);
            flash('success', 'Bukti ' . $b['nama'] . ' ditolak, penghuni diberi notifikasi.');
        }
    }
    redirect('pemilik/konfirmasi.php');
}

$rows = q('SELECT b.id, b.created_at, t.periode, t.jumlah, p.nama, k.kode FROM bukti_bayar b
           JOIN tagihan t ON t.id = b.tagihan_id JOIN penghuni p ON p.id = t.penghuni_id JOIN kamar k ON k.id = t.kamar_id
           WHERE b.status = "menunggu" AND t.status = "belum" ORDER BY b.created_at')->fetchAll();
$pageTitle = 'Konfirmasi';
$active = 'konfirmasi';
require __DIR__ . '/../app/views/layout_top.php';
?>
<div class="page-head"><div><h1>Konfirmasi pembayaran</h1><p class="subtitle">Periksa bukti transfer penghuni, lalu setujui atau tolak.</p></div></div>
<section class="card">
  <div class="card-head"><h2>Menunggu konfirmasi</h2><span class="chip amber"><?= count($rows) ?> bukti</span></div>
  <div class="notice-list">
  <?php foreach ($rows as $r): ?>
    <div class="notice">
      <span class="avatar amber"><?= e(inisial($r['nama'])) ?></span>
      <div class="grow"><div class="cell-name"><?= e($r['nama']) ?></div><div class="cell-sub">Kamar <?= e($r['kode']) ?> · <?= e(periode_label($r['periode'])) ?> · <?= e(rupiah($r['jumlah'])) ?> · diunggah <?= e(tgl($r['created_at'], true)) ?></div></div>
      <a class="btn btn-ghost" target="_blank" href="<?= e(url('bukti.php?id=' . (int)$r['id'])) ?>">Lihat bukti</a>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="setuju"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-primary" type="submit"><?= icon('check', 16) ?> Setujui</button></form>
      <button class="btn btn-danger" type="button" data-open="dlg-tolak" data-id="<?= (int)$r['id'] ?>" data-nama="<?= e($r['nama']) ?>">Tolak</button>
    </div>
  <?php endforeach; ?>
  <?php if (!$rows): ?><div class="empty">Tidak ada pembayaran yang menunggu konfirmasi.</div><?php endif; ?>
  </div>
</section>
<dialog id="dlg-tolak" class="sm">
  <form class="dlg" method="post">
    <?= csrf_field() ?><input type="hidden" name="action" value="tolak"><input type="hidden" name="id" data-fill-value="id">
    <div class="eyebrow-up">Konfirmasi</div><h2>Tolak bukti pembayaran</h2>
    <p class="lead">Penghuni: <b data-fill="nama"></b></p>
    <div class="field"><label for="f-alasan">Alasan penolakan</label><input class="input" id="f-alasan" name="catatan" maxlength="300" required></div>
    <div class="dlg-actions"><button class="btn btn-ghost lg" type="button" data-close>Batal</button><button class="btn btn-danger-solid lg" type="submit">Tolak bukti</button></div>
  </form>
</dialog>
<?php require __DIR__ . '/../app/views/layout_bottom.php'; ?>
