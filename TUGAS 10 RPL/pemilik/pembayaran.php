<?php
require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../app/billing.php';
$user = require_role('pemilik');

$sekarang = date('Y-m');
$periode = query_str('periode', 7);
if (!periode_valid($periode) || $periode > $sekarang) $periode = $sekarang;

if (is_post()) {
    csrf_verify();
    $action = input('action', 12);
    $back = 'pemilik/pembayaran.php?periode=' . (periode_valid(input('periode', 7)) ? input('periode', 7) : $sekarang);
    $t = q('SELECT t.*, p.nama, p.user_id, k.kode, DATEDIFF(CURDATE(), t.jatuh_tempo) AS telat
            FROM tagihan t JOIN penghuni p ON p.id = t.penghuni_id JOIN kamar k ON k.id = t.kamar_id
            WHERE t.id = ? AND p.status = "aktif"', [(int)($_POST['id'] ?? 0)])->fetch();
    if (!$t || $t['status'] !== 'belum') {
        flash('error', 'Tagihan tidak ditemukan atau sudah lunas.');
    } elseif ($action === 'lunas') {
        $metode = input('metode', 20);
        if (!in_array($metode, ['Tunai', 'Transfer'], true)) $metode = 'Tunai';
        q('UPDATE tagihan SET status = "lunas", tgl_bayar = NOW(), metode = ? WHERE id = ? AND status = "belum"', [$metode, $t['id']]);
        q('INSERT INTO notifikasi (user_id, judul, isi, tipe) VALUES (?,?,?,"info")',
            [$t['user_id'], 'Pembayaran diterima', 'Tagihan ' . periode_label($t['periode']) . ' sebesar ' . rupiah($t['jumlah']) . ' untuk kamar ' . $t['kode'] . ' sudah tercatat lunas. Terima kasih.']);
        flash('success', 'Pembayaran ' . $t['nama'] . ' (' . rupiah($t['jumlah']) . ') dicatat lunas.');
    } elseif ($action === 'notifikasi') {
        if ((int)$t['telat'] <= 0) {
            flash('error', 'Tagihan ini belum melewati jatuh tempo.');
        } elseif ($t['notified_at'] && strtotime($t['notified_at']) > time() - 3600) {
            flash('warn', 'Notifikasi untuk ' . $t['nama'] . ' sudah dikirim ' . tgl($t['notified_at'], true) . '. Coba lagi setelah satu jam.');
        } else {
            q('INSERT INTO notifikasi (user_id, judul, isi, tipe) VALUES (?,?,?,"telat")',
                [$t['user_id'], 'Tagihan kamar terlambat', 'Tagihan ' . periode_label($t['periode']) . ' sebesar ' . rupiah($t['jumlah']) . ' untuk kamar ' . $t['kode'] . ' terlambat ' . (int)$t['telat'] . ' hari. Mohon segera dilunasi.']);
            q('UPDATE tagihan SET notified_at = NOW() WHERE id = ?', [$t['id']]);
            flash('success', 'Notifikasi keterlambatan terkirim ke ' . $t['nama'] . '.');
        }
    }
    redirect($back);
}

ensure_tagihan($periode);
$rows = q('SELECT t.id, t.periode, p.telepon, t.status, t.jumlah, t.jatuh_tempo, t.tgl_bayar, t.metode, t.notified_at, p.nama, k.kode, DATEDIFF(CURDATE(), t.jatuh_tempo) AS telat
           FROM tagihan t JOIN penghuni p ON p.id = t.penghuni_id JOIN kamar k ON k.id = t.kamar_id
           WHERE t.periode = ? AND p.status = "aktif" ORDER BY k.kode', [$periode])->fetchAll();

$lunas = array_values(array_filter($rows, fn($r) => $r['status'] === 'lunas'));
$belum = array_values(array_filter($rows, fn($r) => $r['status'] === 'belum'));
$telat = array_values(array_filter($belum, fn($r) => (int)$r['telat'] > 0));
$total = count($rows);
$persen = $total ? (int)round(count($lunas) / $total * 100) : 0;
$masuk = array_sum(array_column($lunas, 'jumlah'));
$tagihanTotal = array_sum(array_column($rows, 'jumlah'));
$tertunda = $tagihanTotal - $masuk;
$h3 = array_values(array_filter($belum, fn($r) => (int)$r['telat'] <= 0 && (int)$r['telat'] >= -3));
$totalTelat = array_sum(array_column($telat, 'jumlah'));

$periodeAwal = (string)q('SELECT MIN(periode) FROM tagihan')->fetchColumn() ?: $sekarang;
$prev = periode_geser($periode, -1);
$next = periode_geser($periode, 1);
$maxLunas = 5;

$pageTitle = 'Pembayaran';
$active = 'pembayaran';
require __DIR__ . '/../app/views/layout_top.php';

function baris_tagihan(array $r, bool $lunas, string $periode): void
{
    [$label, $warna] = $lunas ? ['Lunas', 'green'] : status_belum($r);
    $sub = $lunas ? 'Dibayar ' . tgl($r['tgl_bayar']) . ($r['metode'] ? ' · ' . $r['metode'] : '') : 'Kamar ' . $r['kode'];
    ?>
    <div class="notice" style="padding-left:28px;padding-right:28px">
      <span class="avatar <?= $lunas ? '' : $warna ?>"><?= e(inisial($r['nama'])) ?></span>
      <div class="grow"><div class="cell-name"><?= e($r['nama']) ?></div><div class="cell-sub"><?= $lunas ? 'Kamar ' . e($r['kode']) . ' · ' : '' ?><?= e($lunas ? $sub : 'Kamar ' . $r['kode']) ?></div></div>
      <div style="text-align:right"><div class="cell-name"><?= rupiah($r['jumlah']) ?></div><span class="chip <?= $warna ?>"><?= e($label) ?></span></div>
      <?php if ($lunas): ?><a class="btn btn-ghost" href="<?= e(url('invoice.php?id=' . (int)$r['id'])) ?>" target="_blank">Invoice</a><?php endif; ?>
      <?php if (!$lunas): ?>
        <button class="btn btn-outline" type="button" data-open="dlg-lunas" data-id="<?= (int)$r['id'] ?>" data-nama="<?= e($r['nama']) ?>" data-kamar="<?= e($r['kode']) ?>" data-jumlah="<?= e(rupiah($r['jumlah'])) ?>">Tandai lunas</button>
      <?php endif; ?>
    </div>
    <?php
}
?>
<div class="page-head">
  <div>
    <h1>Pembayaran</h1>
    <p class="subtitle">Pantau pembayaran kamar bulan <?= e(periode_label($periode)) ?></p>
  </div>
  <div class="head-actions">
    <?php if ($periode > $periodeAwal): ?><a class="btn btn-ghost" href="<?= e(url('pemilik/pembayaran.php?periode=' . $prev)) ?>">← <?= e(periode_label($prev)) ?></a><?php endif; ?>
    <span class="chip tile" style="height:40px;padding:0 16px"><?= e(periode_label($periode)) ?></span>
    <?php if ($periode < $sekarang): ?><a class="btn btn-ghost" href="<?= e(url('pemilik/pembayaran.php?periode=' . $next)) ?>"><?= e(periode_label($next)) ?> →</a><?php endif; ?>
  </div>
</div>

<div class="grid-2">
  <div class="card stat">
    <div class="stat-label">Persentase pembayaran</div>
    <div class="stat-num green"><?= $persen ?>%</div>
    <div class="progress" role="progressbar" aria-valuenow="<?= $persen ?>" aria-valuemin="0" aria-valuemax="100"><span style="width:<?= $persen ?>%"></span></div>
    <div class="stat-sub"><?= count($lunas) ?> dari <?= $total ?> kamar sudah membayar</div>
  </div>
  <div class="card stat">
    <div class="stat-label">Keuntungan pemilik kos</div>
    <div class="stat-num"><?= e(rupiah($masuk)) ?></div>
    <div class="stat-sub">dari total tagihan <?= e(rupiah($tagihanTotal)) ?></div>
    <div style="margin-top:10px"><span class="chip amber">Belum masuk <?= e(rupiah($tertunda)) ?></span></div>
  </div>
</div>

<div class="grid-2">
  <section class="card">
    <div class="card-head"><h2>Penghuni yang sudah bayar</h2><span class="chip green"><?= count($lunas) ?> penghuni</span></div>
    <div class="notice-list">
      <?php foreach (array_slice($lunas, 0, $maxLunas) as $r) baris_tagihan($r, true, $periode); ?>
      <?php if (!$lunas): ?><div class="empty">Belum ada pembayaran yang masuk.</div><?php endif; ?>
      <?php if (count($lunas) > $maxLunas): ?><div class="notice"><span class="cell-sub">dan <?= count($lunas) - $maxLunas ?> penghuni lainnya</span></div><?php endif; ?>
    </div>
  </section>
  <section class="card">
    <div class="card-head"><h2>Penghuni yang belum bayar</h2><span class="chip red"><?= count($belum) ?> penghuni</span></div>
    <div class="notice-list">
      <?php foreach ($belum as $r) baris_tagihan($r, false, $periode); ?>
      <?php if (!$belum): ?><div class="empty">Semua penghuni sudah membayar. 🎉</div><?php endif; ?>
    </div>
  </section>
</div>

<section class="card">
  <div class="card-head">
    <div><h2>Notifikasi keterlambatan</h2><div class="meta">Ingatkan penghuni untuk segera melunasi tagihan kamar.</div></div>
    <?php if ($telat): ?><span class="chip red"><?= count($telat) ?> penghuni terlambat · <?= e(rupiah($totalTelat)) ?></span><?php endif; ?>
  </div>
  <div class="notice-list">
    <?php foreach ($telat as $r): ?>
      <div class="notice">
        <span class="avatar red"><?= e(inisial($r['nama'])) ?></span>
        <div class="grow"><div class="cell-name"><?= e($r['nama']) ?></div><div class="cell-sub">Kamar <?= e($r['kode']) ?> · Terlambat <?= (int)$r['telat'] ?> hari · <?= e(rupiah($r['jumlah'])) ?><?= $r['notified_at'] ? ' · Terakhir dikirim ' . e(tgl($r['notified_at'], true)) : '' ?></div></div>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="notifikasi"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="periode" value="<?= e($periode) ?>">
          <button class="btn btn-primary" type="submit"><?= icon('bell', 16) ?> <?= $r['notified_at'] ? 'Kirim ulang' : 'Kirim notifikasi' ?></button></form>
        <a class="btn btn-outline" target="_blank" rel="noopener" href="<?= e(wa_url($r['telepon'], 'Halo ' . $r['nama'] . ', tagihan kos kamar ' . $r['kode'] . ' sebesar ' . rupiah($r['jumlah']) . ' terlambat ' . (int)$r['telat'] . ' hari. Mohon segera dilunasi.')) ?>">WhatsApp</a>
      </div>
    <?php endforeach; ?>
    <?php foreach ($h3 as $r): ?>
      <div class="notice">
        <span class="avatar amber"><?= e(inisial($r['nama'])) ?></span>
        <div class="grow"><div class="cell-name"><?= e($r['nama']) ?></div><div class="cell-sub">Kamar <?= e($r['kode']) ?> · Jatuh tempo H-<?= -(int)$r['telat'] ?> · <?= e(rupiah($r['jumlah'])) ?></div></div>
        <a class="btn btn-outline" target="_blank" rel="noopener" href="<?= e(wa_url($r['telepon'], 'Halo ' . $r['nama'] . ', pengingat: tagihan kos kamar ' . $r['kode'] . ' sebesar ' . rupiah($r['jumlah']) . ' jatuh tempo ' . tgl($r['jatuh_tempo']) . '.')) ?>">Ingatkan via WhatsApp</a>
      </div>
    <?php endforeach; ?>
    <?php if (!$telat && !$h3): ?><div class="empty">Tidak ada penghuni yang terlambat membayar.</div><?php endif; ?>
  </div>
</section>

<dialog id="dlg-lunas" class="sm">
  <form class="dlg" method="post">
    <?= csrf_field() ?><input type="hidden" name="action" value="lunas"><input type="hidden" name="id" data-fill-value="id"><input type="hidden" name="periode" value="<?= e($periode) ?>">
    <div class="eyebrow-up">Catat pembayaran</div>
    <h2>Tandai tagihan lunas</h2>
    <p class="lead"><b data-fill="nama"></b> · Kamar <b data-fill="kamar"></b><br>Jumlah tagihan <b data-fill="jumlah"></b></p>
    <div class="field"><label for="f-metode">Metode pembayaran</label>
      <select class="select" id="f-metode" name="metode"><option>Tunai</option><option>Transfer</option></select></div>
    <div class="dlg-actions"><button class="btn btn-ghost lg" type="button" data-close>Batal</button><button class="btn btn-primary lg" type="submit">Catat pembayaran</button></div>
  </form>
</dialog>
<?php require __DIR__ . '/../app/views/layout_bottom.php'; ?>
