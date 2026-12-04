<?php
require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../app/billing.php';
$user = require_role('penghuni');
$me = penghuni_saya((int)$user['id']);
if (!$me) { logout_user(); redirect('login.php'); }

ensure_tagihan(date('Y-m'));
$rows = q('SELECT periode, jumlah, jatuh_tempo, status, tgl_bayar, metode, DATEDIFF(CURDATE(), jatuh_tempo) AS telat
           FROM tagihan WHERE penghuni_id = ? ORDER BY periode DESC', [$me['id']])->fetchAll();
$belum = array_filter($rows, fn($r) => $r['status'] === 'belum');
$totalBelum = array_sum(array_column($belum, 'jumlah'));

$pageTitle = 'Tagihan';
$active = 'tagihan';
require __DIR__ . '/../app/views/layout_top.php';
?>
<div class="page-head"><div><div class="eyebrow">Kamar <?= e($me['kode']) ?></div><h1>Tagihan</h1><p class="subtitle">Riwayat tagihan sewa kamarmu.</p></div></div>
<div class="stats">
  <div class="card stat"><div class="stat-label">Belum dibayar</div><div class="stat-num <?= $totalBelum ? 'red' : 'green' ?>" style="font-size:34px"><?= e(rupiah($totalBelum)) ?></div><div class="stat-sub"><?= count($belum) ?> tagihan</div></div>
  <div class="card stat"><div class="stat-label">Sewa per bulan</div><div class="stat-num" style="font-size:34px"><?= e(rupiah($me['tarif'])) ?></div><div class="stat-sub"><?= e($me['tipe']) ?> · <?= e($me['ukuran']) ?></div></div>
  <div class="card stat"><div class="stat-label">Pembayaran</div><div class="stat-sub" style="margin-top:8px">Pembayaran dicatat oleh pengelola kos. Setelah membayar, status akan berubah menjadi lunas dan kamu mendapat notifikasi.</div></div>
</div>
<section class="card">
  <div class="card-head"><h2>Riwayat tagihan</h2></div>
  <div class="table-wrap"><table class="tbl">
    <thead><tr><th>Periode</th><th>Jumlah</th><th>Jatuh tempo</th><th>Status</th><th>Dibayar</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td class="cell-name"><?= e(periode_label($r['periode'])) ?></td>
        <td><?= e(rupiah($r['jumlah'])) ?></td>
        <td><?= e(tgl($r['jatuh_tempo'])) ?></td>
        <td><?php if ($r['status'] === 'lunas'): ?><span class="chip green">Lunas</span><?php else: [$l, $w] = status_belum($r); ?><span class="chip <?= $w ?>"><?= e($l) ?></span><?php endif; ?></td>
        <td><?= $r['status'] === 'lunas' ? e(tgl($r['tgl_bayar'])) . ($r['metode'] ? '<div class="cell-sub">' . e($r['metode']) . '</div>' : '') : '-' ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="5" class="empty">Belum ada tagihan.</td></tr><?php endif; ?>
    </tbody>
  </table></div>
</section>
<?php require __DIR__ . '/../app/views/layout_bottom.php'; ?>
