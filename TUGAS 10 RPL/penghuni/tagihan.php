<?php
require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../app/billing.php';
$user = require_role('penghuni');
$me = penghuni_saya((int)$user['id']);
if (!$me) { logout_user(); redirect('login.php'); }

if (is_post()) {
    csrf_verify();
    $t = q('SELECT t.id, t.periode FROM tagihan t WHERE t.id = ? AND t.penghuni_id = ? AND t.status = "belum"', [(int)($_POST['id'] ?? 0), $me['id']])->fetch();
    $f = $_FILES['bukti'] ?? null;
    $ext = $f ? strtolower(pathinfo((string)$f['name'], PATHINFO_EXTENSION)) : '';
    $mime = ($f && $f['error'] === UPLOAD_ERR_OK) ? (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']) : '';
    if (!$t) {
        flash('error', 'Tagihan tidak ditemukan atau sudah lunas.');
    } elseif (q('SELECT 1 FROM bukti_bayar WHERE tagihan_id = ? AND status = "menunggu"', [$t['id']])->fetch()) {
        flash('warn', 'Bukti sebelumnya masih menunggu konfirmasi pemilik.');
    } elseif (!$f || $f['error'] !== UPLOAD_ERR_OK || $f['size'] > 2097152 || !in_array($ext, ['jpg', 'jpeg', 'png', 'pdf'], true)
              || !in_array($mime, ['image/jpeg', 'image/png', 'application/pdf'], true)) {
        flash('error', 'Unggah gagal. Gunakan JPG, PNG, atau PDF maksimal 2 MB.');
    } else {
        $nama = bin2hex(random_bytes(12)) . '.' . $ext;
        if (!move_uploaded_file($f['tmp_name'], __DIR__ . '/../storage/bukti/' . $nama)) {
            flash('error', 'Gagal menyimpan file. Pastikan folder storage/bukti dapat ditulis (izin 755).');
        } else {
            q('INSERT INTO bukti_bayar (tagihan_id, file) VALUES (?,?)', [$t['id'], $nama]);
            q('INSERT INTO notifikasi (user_id, judul, isi, tipe) SELECT id, "Bukti pembayaran baru", ?, "info" FROM users WHERE role = "pemilik"',
              [$me['nama'] . ' (kamar ' . $me['kode'] . ') mengunggah bukti pembayaran ' . periode_label($t['periode']) . '.']);
            flash('success', 'Bukti terkirim. Menunggu konfirmasi pemilik kos.');
        }
    }
    redirect('penghuni/tagihan.php');
}

ensure_tagihan(date('Y-m'));
$rows = q('SELECT t.id, t.periode, t.jumlah, t.jatuh_tempo, t.status, t.tgl_bayar, t.metode, DATEDIFF(CURDATE(), t.jatuh_tempo) AS telat,
           (SELECT b.status FROM bukti_bayar b WHERE b.tagihan_id = t.id ORDER BY b.id DESC LIMIT 1) AS bukti_status,
           (SELECT b.catatan FROM bukti_bayar b WHERE b.tagihan_id = t.id ORDER BY b.id DESC LIMIT 1) AS bukti_catatan
           FROM tagihan t WHERE t.penghuni_id = ? ORDER BY t.periode DESC', [$me['id']])->fetchAll();
$belum = array_filter($rows, fn($r) => $r['status'] === 'belum');
$totalBelum = array_sum(array_column($belum, 'jumlah'));

$pageTitle = 'Tagihan';
$active = 'tagihan';
require __DIR__ . '/../app/views/layout_top.php';
?>
<div class="page-head"><div><div class="eyebrow">Kamar <?= e($me['kode']) ?></div><h1>Tagihan</h1><p class="subtitle">Riwayat tagihan dan unggah bukti pembayaran.</p></div></div>
<div class="stats">
  <div class="card stat"><div class="stat-label">Belum dibayar</div><div class="stat-num <?= $totalBelum ? 'red' : 'green' ?>" style="font-size:34px"><?= e(rupiah($totalBelum)) ?></div><div class="stat-sub"><?= count($belum) ?> tagihan</div></div>
  <div class="card stat"><div class="stat-label">Sewa per bulan</div><div class="stat-num" style="font-size:34px"><?= e(rupiah($me['tarif'])) ?></div><div class="stat-sub"><?= e($me['tipe']) ?> · <?= e($me['ukuran']) ?></div></div>
  <div class="card stat"><div class="stat-label">Cara membayar</div><div class="stat-sub" style="margin-top:8px">Transfer sesuai tagihan, lalu unggah bukti (JPG/PNG/PDF, maks 2 MB). Pemilik akan mengonfirmasi dan invoice tersedia setelah lunas.</div></div>
</div>
<section class="card">
  <div class="card-head"><h2>Riwayat tagihan</h2></div>
  <div class="table-wrap"><table class="tbl">
    <thead><tr><th>Periode</th><th>Jumlah</th><th>Jatuh tempo</th><th>Status</th><th>Dibayar</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td class="cell-name"><?= e(periode_label($r['periode'])) ?></td>
        <td><?= e(rupiah($r['jumlah'])) ?></td>
        <td><?= e(tgl($r['jatuh_tempo'])) ?></td>
        <td><?php if ($r['status'] === 'lunas'): ?><span class="chip green">Lunas</span>
          <?php elseif ($r['bukti_status'] === 'menunggu'): ?><span class="chip amber">Menunggu konfirmasi</span>
          <?php else: [$l, $w] = status_belum($r); ?><span class="chip <?= $w ?>"><?= e($l) ?></span>
            <?php if ($r['bukti_status'] === 'ditolak'): ?><div class="cell-sub">Bukti ditolak: <?= e($r['bukti_catatan']) ?></div><?php endif; ?>
          <?php endif; ?></td>
        <td><?= $r['status'] === 'lunas' ? e(tgl($r['tgl_bayar'])) . ($r['metode'] ? '<div class="cell-sub">' . e($r['metode']) . '</div>' : '') : '-' ?></td>
        <td><?php if ($r['status'] === 'lunas'): ?><a class="btn btn-ghost" target="_blank" href="<?= e(url('invoice.php?id=' . (int)$r['id'])) ?>">Invoice</a>
          <?php elseif ($r['bukti_status'] !== 'menunggu'): ?><button class="btn btn-primary" type="button" data-open="dlg-bukti" data-id="<?= (int)$r['id'] ?>" data-periode="<?= e(periode_label($r['periode'])) ?>"><?= $r['bukti_status'] === 'ditolak' ? 'Bayar ulang' : 'Unggah bukti' ?></button><?php endif; ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="6" class="empty">Belum ada tagihan.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
</section>
<dialog id="dlg-bukti" class="sm">
  <form class="dlg" method="post" enctype="multipart/form-data">
    <?= csrf_field() ?><input type="hidden" name="id" data-fill-value="id">
    <div class="eyebrow-up">Pembayaran</div><h2>Unggah bukti pembayaran</h2>
    <p class="lead">Tagihan <b data-fill="periode"></b></p>
    <div class="field"><label for="f-bukti">File bukti (JPG, PNG, PDF · maks 2 MB)</label><input class="input" id="f-bukti" type="file" name="bukti" accept=".jpg,.jpeg,.png,.pdf" required></div>
    <div class="dlg-actions"><button class="btn btn-ghost lg" type="button" data-close>Batal</button><button class="btn btn-primary lg" type="submit">Kirim bukti</button></div>
  </form>
</dialog>
<?php require __DIR__ . '/../app/views/layout_bottom.php'; ?>
