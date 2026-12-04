<?php
require __DIR__ . '/../app/bootstrap.php';
$user = require_role('pemilik');

const PER_HALAMAN = 6;
const CHIP_STATUS = ['belum' => 'red', 'proses' => 'blue', 'selesai' => 'green'];

// ----- Filter dari URL (selalu divalidasi) -----
$f = [
    'status' => array_key_exists(query_str('status', 10), STATUS_KELUHAN) ? query_str('status', 10) : '',
    'q'      => query_str('q', 60),
    'urut'   => query_str('urut', 5) === 'lama' ? 'lama' : 'baru',
    'hal'    => max(1, (int)($_GET['hal'] ?? 1)),
];
function qs(array $f, array $ganti = []): string
{
    $p = array_merge($f, $ganti);
    if ($p['status'] === '') unset($p['status']);
    if ($p['q'] === '') unset($p['q']);
    if ($p['urut'] === 'baru') unset($p['urut']);
    if ((int)$p['hal'] <= 1) unset($p['hal']);
    return $p ? '?' . http_build_query($p) : '';
}

// ----- Ubah status -----
if (is_post()) {
    csrf_verify();
    $back = 'pemilik/keluhan.php' . qs([
        'status' => array_key_exists(input('f_status', 10), STATUS_KELUHAN) ? input('f_status', 10) : '',
        'q' => input('f_q', 60), 'urut' => input('f_urut', 5) === 'lama' ? 'lama' : 'baru', 'hal' => max(1, (int)($_POST['f_hal'] ?? 1)),
    ]);
    $baru = input('status', 10);
    $catatan = input('catatan', 500);
    $k = q('SELECT k.id, k.judul, k.status, p.user_id FROM keluhan k JOIN penghuni p ON p.id = k.penghuni_id WHERE k.id = ?', [(int)($_POST['id'] ?? 0)])->fetch();
    if (!$k) {
        flash('error', 'Keluhan tidak ditemukan.');
    } elseif (!array_key_exists($baru, STATUS_KELUHAN)) {
        flash('error', 'Status tidak valid.');
    } else {
        q('UPDATE keluhan SET status = ?, catatan_pemilik = ? WHERE id = ?', [$baru, $catatan !== '' ? $catatan : null, $k['id']]);
        if ($baru !== $k['status']) {
            q('INSERT INTO notifikasi (user_id, judul, isi, tipe) VALUES (?,?,?,"info")',
                [$k['user_id'], 'Status keluhan diperbarui', 'Keluhan ' . kode_keluhan((int)$k['id']) . ' "' . mb_substr($k['judul'], 0, 60) . '" kini: ' . STATUS_KELUHAN[$baru] . '.' . ($catatan !== '' ? ' Catatan: ' . $catatan : '')]);
        }
        flash('success', 'Keluhan ' . kode_keluhan((int)$k['id']) . ' diperbarui menjadi ' . STATUS_KELUHAN[$baru] . '.');
    }
    redirect($back);
}

// ----- Statistik -----
$hitung = ['belum' => 0, 'proses' => 0, 'selesai' => 0];
foreach (q('SELECT status, COUNT(*) AS n FROM keluhan GROUP BY status')->fetchAll() as $r) $hitung[$r['status']] = (int)$r['n'];
$semua = array_sum($hitung);

// ----- Daftar -----
$where = ' WHERE 1=1';
$params = [];
if ($f['status'] !== '') { $where .= ' AND k.status = ?'; $params[] = $f['status']; }
if ($f['q'] !== '') {
    $like = like_escape($f['q']);
    $where .= ' AND (k.judul LIKE ? OR k.kategori LIKE ? OR p.nama LIKE ? OR km.kode LIKE ?';
    array_push($params, $like, $like, $like, $like);
    if (preg_match('/^#?KL-?0*(\d+)$/i', $f['q'], $m)) { $where .= ' OR k.id = ?'; $params[] = (int)$m[1]; }
    $where .= ')';
}
$from = ' FROM keluhan k JOIN penghuni p ON p.id = k.penghuni_id JOIN kamar km ON km.id = k.kamar_id';
$total = (int)q('SELECT COUNT(*)' . $from . $where, $params)->fetchColumn();
$halaman = max(1, (int)ceil($total / PER_HALAMAN));
$f['hal'] = min($f['hal'], $halaman);
$offset = ($f['hal'] - 1) * PER_HALAMAN;
$dir = $f['urut'] === 'lama' ? 'ASC' : 'DESC';
$rows = q('SELECT k.id, k.judul, k.kategori, k.deskripsi, k.status, k.catatan_pemilik, k.created_at, p.nama, km.kode'
    . $from . $where . " ORDER BY k.created_at $dir, k.id $dir LIMIT " . PER_HALAMAN . ' OFFSET ' . $offset, $params)->fetchAll();
$dari = $total ? $offset + 1 : 0;
$sampai = $offset + count($rows);

$pageTitle = 'Keluhan';
$active = 'keluhan';
require __DIR__ . '/../app/views/layout_top.php';
?>
<div class="page-head">
  <div>
    <div class="eyebrow">Layanan penghuni</div>
    <h1>Keluhan</h1>
    <p class="subtitle">Pantau laporan penghuni dan perbarui progres penanganannya.</p>
  </div>
</div>

<div class="stats four">
  <div class="card stat"><div class="stat-label">Total keluhan</div><div class="stat-num"><?= $semua ?></div><div class="stat-sub">Seluruh keluhan penghuni</div></div>
  <div class="card stat"><div class="stat-label">Belum dikerjakan</div><div class="stat-num red"><?= $hitung['belum'] ?></div><div class="stat-sub">Menunggu penanganan</div></div>
  <div class="card stat"><div class="stat-label">Sedang diproses</div><div class="stat-num blue"><?= $hitung['proses'] ?></div><div class="stat-sub">Dalam penanganan</div></div>
  <div class="card stat"><div class="stat-label">Selesai</div><div class="stat-num green"><?= $hitung['selesai'] ?></div><div class="stat-sub">Keluhan telah ditangani</div></div>
</div>

<section class="card">
  <div class="card-head"><div><h2>Daftar keluhan</h2><div class="meta">Kelola laporan dan pantau progres penanganannya.</div></div><span class="chip tile"><?= $total ?> keluhan</span></div>
  <div class="tabs">
    <a class="tab <?= $f['status'] === '' ? 'active' : '' ?>" href="<?= e(url('pemilik/keluhan.php' . qs($f, ['status' => '', 'hal' => 1]))) ?>">Semua</a>
    <?php foreach (STATUS_KELUHAN as $k => $label): ?>
      <a class="tab <?= $f['status'] === $k ? 'active' : '' ?>" href="<?= e(url('pemilik/keluhan.php' . qs($f, ['status' => $k, 'hal' => 1]))) ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
  </div>
  <form class="toolbar" method="get">
    <input type="hidden" name="status" value="<?= e($f['status']) ?>">
    <div class="search"><?= icon('search', 20) ?><input class="input" type="search" name="q" value="<?= e($f['q']) ?>" placeholder="Cari keluhan, penghuni, atau kamar" aria-label="Cari keluhan"></div>
    <select class="select" name="urut" aria-label="Urutan" onchange="this.form.submit()">
      <option value="baru"<?= $f['urut'] === 'baru' ? ' selected' : '' ?>>Terbaru lebih dahulu</option>
      <option value="lama"<?= $f['urut'] === 'lama' ? ' selected' : '' ?>>Terlama lebih dahulu</option>
    </select>
    <button class="btn btn-ghost" type="submit" style="height:46px">Cari</button>
  </form>
  <div class="table-wrap">
    <table class="tbl">
      <thead><tr><th>Keluhan</th><th>Penghuni</th><th>Tanggal</th><th>Status</th><th>Aksi</th></tr></thead>
      <tbody>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td><span class="cell-name"><?= e($r['judul']) ?></span><div class="cell-sub"><?= e(kode_keluhan((int)$r['id'])) ?> · <?= e($r['kategori']) ?></div></td>
          <td><span class="cell-name"><?= e($r['nama']) ?></span><div class="cell-sub">Kamar <?= e($r['kode']) ?></div></td>
          <td><?= e(tgl($r['created_at'])) ?></td>
          <td><span class="chip <?= CHIP_STATUS[$r['status']] ?>"><span class="dot"></span><?= e(STATUS_KELUHAN[$r['status']]) ?></span></td>
          <td><button class="btn btn-outline" type="button" data-open="dlg-detail" data-id="<?= (int)$r['id'] ?>" data-kode="<?= e(kode_keluhan((int)$r['id'])) ?>"
              data-judul="<?= e($r['judul']) ?>" data-kategori="<?= e($r['kategori']) ?>" data-deskripsi="<?= e($r['deskripsi']) ?>" data-nama="<?= e($r['nama']) ?>"
              data-kamar="<?= e($r['kode']) ?>" data-tanggal="<?= e(tgl($r['created_at'], true)) ?>" data-status="<?= e($r['status']) ?>" data-catatan="<?= e((string)$r['catatan_pemilik']) ?>">Detail</button></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?><tr><td colspan="5" class="empty">Tidak ada keluhan yang cocok.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
  <div class="table-foot">
    <span>Menampilkan <?= $dari ?>–<?= $sampai ?> dari <?= $total ?> keluhan</span>
    <nav class="pager" aria-label="Halaman">
      <?php if ($f['hal'] > 1): ?><a href="<?= e(url('pemilik/keluhan.php' . qs($f, ['hal' => $f['hal'] - 1]))) ?>">Sebelumnya</a><?php else: ?><span class="off">Sebelumnya</span><?php endif; ?>
      <?php for ($i = 1; $i <= $halaman; $i++): ?>
        <?php if ($i === $f['hal']): ?><span class="current" aria-current="page"><?= $i ?></span><?php else: ?><a href="<?= e(url('pemilik/keluhan.php' . qs($f, ['hal' => $i]))) ?>"><?= $i ?></a><?php endif; ?>
      <?php endfor; ?>
      <?php if ($f['hal'] < $halaman): ?><a href="<?= e(url('pemilik/keluhan.php' . qs($f, ['hal' => $f['hal'] + 1]))) ?>">Berikutnya</a><?php else: ?><span class="off">Berikutnya</span><?php endif; ?>
    </nav>
  </div>
</section>

<dialog id="dlg-detail">
  <form class="dlg" method="post">
    <?= csrf_field() ?><input type="hidden" name="id" data-fill-value="id">
    <input type="hidden" name="f_status" value="<?= e($f['status']) ?>"><input type="hidden" name="f_q" value="<?= e($f['q']) ?>">
    <input type="hidden" name="f_urut" value="<?= e($f['urut']) ?>"><input type="hidden" name="f_hal" value="<?= (int)$f['hal'] ?>">
    <div class="eyebrow-up" data-fill="kode"></div>
    <h2 data-fill="judul"></h2>
    <p class="lead" data-fill="kategori"></p>
    <dl class="info-grid">
      <div><dt>Penghuni</dt><dd data-fill="nama"></dd></div><div><dt>Kamar</dt><dd data-fill="kamar"></dd></div>
      <div><dt>Dilaporkan</dt><dd data-fill="tanggal"></dd></div>
    </dl>
    <div class="box" style="margin-bottom:18px"><div class="k">Deskripsi keluhan</div><p data-fill="deskripsi" style="margin-top:6px;white-space:pre-line"></p></div>
    <div class="field"><label for="f-status">Status penanganan</label>
      <select class="select" id="f-status" name="status" data-fill-value="status">
        <?php foreach (STATUS_KELUHAN as $k => $label): ?><option value="<?= e($k) ?>"><?= e($label) ?></option><?php endforeach; ?>
      </select></div>
    <div class="field"><label for="f-catatan">Catatan untuk penghuni (opsional)</label>
      <textarea class="textarea" id="f-catatan" name="catatan" maxlength="500" data-fill-value="catatan" placeholder="Contoh: Teknisi datang besok pagi."></textarea></div>
    <div class="dlg-actions"><button class="btn btn-ghost lg" type="button" data-close>Tutup</button><button class="btn btn-primary lg" type="submit">Simpan perubahan</button></div>
  </form>
</dialog>
<?php require __DIR__ . '/../app/views/layout_bottom.php'; ?>
