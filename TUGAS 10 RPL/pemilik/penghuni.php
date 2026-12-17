<?php
require __DIR__ . '/../app/bootstrap.php';
$user = require_role('pemilik');
$pdo = db();

const SQL_PENGHUNI = 'SELECT p.id, p.nama, p.nik_masked, p.telepon, p.email, p.tgl_masuk, k.kode, k.blok, t.nama AS tipe, t.ukuran, u.is_active AS akun_aktif
    FROM penghuni p
    JOIN kamar k ON k.id = p.kamar_id
    JOIN tipe_kamar t ON t.id = k.tipe_id
    JOIN users u ON u.id = p.user_id
    WHERE p.status = "aktif"';

$errors = [];
$old = ['nama' => '', 'nik' => '', 'telepon' => '', 'email' => '', 'kamar_id' => ''];
$openDialog = '';

function sementara_html(string $nama, string $pass, string $awal): string
{
    return $awal . ' <b>' . e($nama) . '</b>. Kata sandi sementara: <span class="secret">' . e($pass)
        . '</span> (hanya tampil sekali). Berikan ke penghuni; ia wajib menggantinya saat login pertama.';
}

if (is_post()) {
    csrf_verify();
    $action = input('action', 20);

    if ($action === 'tambah') {
        $old = [
            'nama' => input('nama', 100), 'nik' => preg_replace('/\D/', '', input('nik', 30)),
            'telepon' => input('telepon', 20), 'email' => strtolower(input('email', 120)),
            'kamar_id' => (string)(int)($_POST['kamar_id'] ?? 0),
        ];
        if (mb_strlen($old['nama']) < 2) $errors['nama'] = 'Nama lengkap wajib diisi.';
        if (strlen($old['nik']) !== 16) $errors['nik'] = 'NIK harus 16 digit angka.';
        if (!preg_match('/^[0-9+\-\s]{8,20}$/', $old['telepon'])) $errors['telepon'] = 'Nomor telepon tidak valid.';
        if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Alamat email tidak valid.';
        if ((int)$old['kamar_id'] < 1) $errors['kamar_id'] = 'Pilih kamar yang akan dihuni.';

        if (!$errors) {
            $pdo->beginTransaction();
            try {
                $kamar = q('SELECT id, kode FROM kamar WHERE id = ? FOR UPDATE', [(int)$old['kamar_id']])->fetch();
                if (!$kamar) {
                    $errors['kamar_id'] = 'Kamar tidak ditemukan.';
                } elseif ((int)q('SELECT COUNT(*) FROM penghuni WHERE kamar_id = ? AND status = "aktif"', [$kamar['id']])->fetchColumn() > 0) {
                    $errors['kamar_id'] = 'Kamar ini sudah dihuni.';
                }
                if (q('SELECT 1 FROM users WHERE email = ?', [$old['email']])->fetch()) $errors['email'] = 'Email sudah terdaftar.';
                $hash = blind_index($old['nik']);
                if (q('SELECT 1 FROM penghuni WHERE nik_hash = ? AND status = "aktif"', [$hash])->fetch()) $errors['nik'] = 'NIK sudah terdaftar sebagai penghuni aktif.';

                if (!$errors) {
                    $temp = random_password();
                    q('INSERT INTO users (role, nama, email, password_hash, must_change_password) VALUES ("penghuni", ?, ?, ?, 1)',
                        [$old['nama'], $old['email'], password_hash($temp, PASSWORD_DEFAULT)]);
                    $uid = (int)$pdo->lastInsertId();
                    q('INSERT INTO penghuni (user_id, kamar_id, nama, nik_enc, nik_hash, nik_masked, telepon, email, status, tgl_masuk) VALUES (?,?,?,?,?,?,?,?,"aktif",CURDATE())',
                        [$uid, $kamar['id'], $old['nama'], encrypt_text($old['nik']), $hash, mask_nik($old['nik']), $old['telepon'], $old['email']]);
                    $pdo->commit();
                    flash_html('success', sementara_html($old['nama'], $temp, 'Penghuni berhasil ditambahkan ke kamar ' . e($kamar['kode']) . ':'));
                    redirect('pemilik/penghuni.php');
                }
                $pdo->rollBack();
            } catch (Throwable $ex) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                throw $ex;
            }
        }
        $openDialog = 'dlg-tambah';
    } else {
        $p = q('SELECT p.id, p.user_id, p.nama, k.kode FROM penghuni p JOIN kamar k ON k.id = p.kamar_id WHERE p.id = ? AND p.status = "aktif"', [(int)($_POST['id'] ?? 0)])->fetch();
        if (!$p) {
            flash('error', 'Penghuni tidak ditemukan.');
        } elseif ($action === 'hapus') {
            $pdo->beginTransaction();
            q('UPDATE penghuni SET status = "keluar", tgl_keluar = CURDATE(), kamar_id = NULL WHERE id = ?', [$p['id']]);
            q('UPDATE users SET is_active = 0 WHERE id = ?', [$p['user_id']]);
            $pdo->commit();
            flash('success', $p['nama'] . ' dihapus dari daftar. Akses akun dicabut dan kamar ' . $p['kode'] . ' kini kosong.');
        } elseif ($action === 'akses') {
            q('UPDATE users SET is_active = 1 - is_active WHERE id = ?', [$p['user_id']]);
            $now = (int)q('SELECT is_active FROM users WHERE id = ?', [$p['user_id']])->fetchColumn();
            flash('success', 'Akses akun ' . $p['nama'] . ($now ? ' diaktifkan.' : ' dinonaktifkan.'));
        } elseif ($action === 'reset') {
            $temp = random_password();
            q('UPDATE users SET password_hash = ?, must_change_password = 1 WHERE id = ?', [password_hash($temp, PASSWORD_DEFAULT), $p['user_id']]);
            flash_html('success', sementara_html($p['nama'], $temp, 'Kata sandi sementara dibuat untuk'));
        }
        redirect('pemilik/penghuni.php');
    }
}

// ----- Data tampilan -----
$cari = query_str('q', 60);
$blok = strtoupper(query_str('blok', 1));
$sql = SQL_PENGHUNI;
$params = [];
if ($blok !== '' && preg_match('/^[A-Z]$/', $blok)) { $sql .= ' AND k.blok = ?'; $params[] = $blok; } else { $blok = ''; }
if ($cari !== '') {
    $digits = preg_replace('/\D/', '', $cari);
    if (strlen($digits) === 16) {
        $sql .= ' AND p.nik_hash = ?'; $params[] = blind_index($digits);
    } else {
        $like = like_escape($cari);
        $sql .= ' AND (p.nama LIKE ? OR k.kode LIKE ? OR p.nik_masked LIKE ? OR p.telepon LIKE ? OR p.email LIKE ?)';
        array_push($params, $like, $like, $like, $like, $like);
    }
}
$rows = q($sql . ' ORDER BY k.kode', $params)->fetchAll();

$totalKamar = (int)q('SELECT COUNT(*) FROM kamar')->fetchColumn();
$aktif = (int)q('SELECT COUNT(*) FROM penghuni WHERE status = "aktif"')->fetchColumn();
$kosong = $totalKamar - $aktif;
$bloks = q('SELECT DISTINCT blok FROM kamar ORDER BY blok')->fetchAll(PDO::FETCH_COLUMN);
$kamarKosong = q('SELECT k.id, k.kode, k.blok, t.nama AS tipe FROM kamar k JOIN tipe_kamar t ON t.id = k.tipe_id
                  WHERE NOT EXISTS (SELECT 1 FROM penghuni p WHERE p.kamar_id = k.id AND p.status = "aktif") ORDER BY k.kode')->fetchAll();

$pageTitle = 'Data Penghuni Kamar';
$active = 'kamar';
$bodyAttr = $openDialog ? 'data-open-dialog="' . e($openDialog) . '"' : '';
require __DIR__ . '/../app/views/layout_top.php';
$err = fn(string $k) => isset($errors[$k]) ? '<span class="field-error">' . e($errors[$k]) . '</span>' : '';
?>
<div class="page-head">
  <div>
    <div class="eyebrow"><a href="<?= e(url('pemilik/kamar.php')) ?>">Data kamar</a> / Data penghuni kamar</div>
    <h1>Data penghuni kamar</h1>
    <p class="subtitle">Kelola identitas penghuni, kamar yang dihuni, dan akses akun kamar.</p>
  </div>
  <div class="head-actions"><button class="btn btn-primary lg" type="button" data-open="dlg-tambah"><?= icon('plus', 20) ?> Tambah penghuni</button></div>
</div>

<div class="stats">
  <div class="card stat"><div class="stat-label">Penghuni aktif</div><div class="stat-num"><?= $aktif ?></div><div class="stat-sub">Terdaftar sebagai penghuni</div></div>
  <div class="card stat"><div class="stat-label">Kamar dihuni</div><div class="stat-num green"><?= $aktif ?></div><div class="stat-sub">Dari <?= $totalKamar ?> kamar tersedia</div></div>
  <div class="card stat"><div class="stat-label">Kamar kosong</div><div class="stat-num amber"><?= $kosong ?></div><div class="stat-sub">Siap ditempati</div></div>
</div>

<section class="card">
  <div class="card-head"><div><h2>Daftar penghuni</h2><div class="meta"><?= count($rows) ?> penghuni ditampilkan</div></div></div>
  <form class="toolbar" method="get">
    <div class="search"><?= icon('search', 20) ?><input class="input" type="search" name="q" value="<?= e($cari) ?>" placeholder="Cari nama, NIK, atau nomor kamar" aria-label="Cari penghuni"></div>
    <select class="select" name="blok" aria-label="Filter blok" onchange="this.form.submit()">
      <option value="">Semua blok</option>
      <?php foreach ($bloks as $b): ?><option value="<?= e($b) ?>"<?= $blok === $b ? ' selected' : '' ?>>Blok <?= e($b) ?></option><?php endforeach; ?>
    </select>
    <button class="btn btn-ghost" type="submit" style="height:46px">Cari</button>
  </form>
  <div class="table-wrap">
    <table class="tbl">
      <thead><tr><th>Identitas penghuni</th><th>Kamar dihuni</th><th>Kontak</th><th>Akun kamar</th><th>Aksi</th></tr></thead>
      <tbody>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td><div class="person"><span class="avatar"><?= e(inisial($r['nama'])) ?></span><span><span class="cell-name"><?= e($r['nama']) ?></span><div class="cell-sub"><?= e($r['nik_masked']) ?></div></span></div></td>
          <td><span class="cell-name"><?= e($r['kode']) ?></span><div class="cell-sub"><?= e($r['tipe']) ?> · Blok <?= e($r['blok']) ?></div></td>
          <td><?= e($r['telepon']) ?><div class="cell-sub"><?= e($r['email']) ?></div></td>
          <td><div class="row-actions">
            <?= (int)$r['akun_aktif'] ? '<span class="chip green"><span class="dot"></span>Aktif</span>' : '<span class="chip gray"><span class="dot"></span>Nonaktif</span>' ?>
            <button class="btn btn-outline" type="button" data-open="dlg-akun" data-id="<?= (int)$r['id'] ?>" data-nama="<?= e($r['nama']) ?>"
              data-nik="<?= e($r['nik_masked']) ?>" data-telepon="<?= e($r['telepon']) ?>" data-email="<?= e($r['email']) ?>"
              data-kamar="<?= e($r['kode']) ?>" data-tipe="<?= e($r['tipe'] . ' · ' . $r['ukuran'] . ' · Blok ' . $r['blok']) ?>" data-aktif="<?= (int)$r['akun_aktif'] ?>">Akses akun</button>
          </div></td>
          <td><button class="btn btn-danger" type="button" data-open="dlg-hapus" data-id="<?= (int)$r['id'] ?>" data-nama="<?= e($r['nama']) ?>" data-kamar="<?= e($r['kode']) ?>"><?= icon('trash', 16) ?> Hapus</button></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?><tr><td colspan="5" class="empty">Tidak ada penghuni yang cocok dengan pencarian.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
  <div class="table-foot"><span>NIK disimpan terenkripsi dan hanya tampil sebagian.</span><span>Informasi pribadi hanya dapat diakses pengelola.</span></div>
</section>

<!-- Tambah penghuni -->
<dialog id="dlg-tambah">
  <form class="dlg" method="post" novalidate>
    <?= csrf_field() ?><input type="hidden" name="action" value="tambah">
    <div class="eyebrow-up">Penghuni baru</div>
    <h2>Tambah penghuni</h2>
    <p class="lead">Isi identitas penghuni dan pilih kamar yang akan dihuni.</p>
    <div class="field"><label for="f-nama">Nama lengkap</label><input class="input" id="f-nama" name="nama" value="<?= e($old['nama']) ?>" required maxlength="100" placeholder="Nama sesuai KTP"><?= $err('nama') ?></div>
    <div class="field"><label for="f-nik">NIK</label><input class="input" id="f-nik" name="nik" value="<?= e($old['nik']) ?>" required inputmode="numeric" maxlength="16" placeholder="16 digit nomor KTP"><?= $err('nik') ?></div>
    <div class="field"><label for="f-telp">Nomor telepon</label><input class="input" id="f-telp" name="telepon" value="<?= e($old['telepon']) ?>" required maxlength="20" placeholder="Contoh: 0812-3456-7890"><?= $err('telepon') ?></div>
    <div class="field"><label for="f-email">Alamat email</label><input class="input" id="f-email" name="email" type="email" value="<?= e($old['email']) ?>" required maxlength="120" placeholder="nama@email.com"><?= $err('email') ?></div>
    <div class="field"><label for="f-kamar">Kamar yang akan dihuni</label>
      <select class="select" id="f-kamar" name="kamar_id" required>
        <option value="">Pilih kamar kosong</option>
        <?php foreach ($kamarKosong as $k): ?><option value="<?= (int)$k['id'] ?>"<?= $old['kamar_id'] === (string)$k['id'] ? ' selected' : '' ?>><?= e($k['kode'] . ' · ' . $k['tipe'] . ' · Blok ' . $k['blok']) ?></option><?php endforeach; ?>
      </select><?= $err('kamar_id') ?>
      <span class="help">Akun kamar akan terhubung setelah penghuni ditambahkan.</span></div>
    <div class="dlg-actions"><button class="btn btn-ghost lg" type="button" data-close>Batal</button><button class="btn btn-primary lg" type="submit"<?= $kamarKosong ? '' : ' disabled' ?>>Tambah penghuni</button></div>
  </form>
</dialog>

<!-- Akses akun kamar -->
<dialog id="dlg-akun">
  <div class="dlg">
    <div class="eyebrow-up">Akun kamar</div>
    <h2>Akun kamar penghuni</h2>
    <p class="lead">Identitas penghuni dan informasi akses akun kamar.</p>
    <div class="box"><div class="k">Kamar yang sedang dihuni</div><div class="room-badge" data-fill="kamar"></div><div class="cell-sub" data-fill="tipe"></div></div>
    <dl class="info-grid">
      <div><dt>Nama lengkap</dt><dd data-fill="nama"></dd></div><div><dt>NIK</dt><dd data-fill="nik"></dd></div>
      <div><dt>Nomor telepon</dt><dd data-fill="telepon"></dd></div><div><dt>Alamat email</dt><dd data-fill="email"></dd></div>
    </dl>
    <div class="box"><div class="k">Akses akun penghuni</div>
      <div style="margin-top:8px"><span class="cell-sub">Email masuk</span><div class="cell-name" data-fill="email"></div></div>
      <div style="margin-top:8px"><span class="cell-sub">Status akses</span><div>
        <span class="chip green" data-when-key="aktif" data-when-val="1"><span class="dot"></span>Aktif · terhubung ke kamar</span>
        <span class="chip gray hide" data-when-key="aktif" data-when-val="0"><span class="dot"></span>Dinonaktifkan</span></div></div>
      <p class="help" style="margin-top:10px">Kata sandi tetap pribadi dan tidak ditampilkan kepada pengelola.</p>
    </div>
    <div class="dlg-actions">
      <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="reset"><input type="hidden" name="id" data-fill-value="id"><button class="btn btn-ghost" type="submit"><?= icon('key', 16) ?> Buat kata sandi sementara</button></form>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="akses"><input type="hidden" name="id" data-fill-value="id">
        <button class="btn btn-outline" type="submit" data-when-key="aktif" data-when-val="1">Nonaktifkan akses</button>
        <button class="btn btn-outline hide" type="submit" data-when-key="aktif" data-when-val="0">Aktifkan akses</button></form>
      <button class="btn btn-primary" type="button" data-close>Tutup</button>
    </div>
  </div>
</dialog>

<!-- Konfirmasi hapus -->
<dialog id="dlg-hapus" class="sm">
  <form class="dlg" method="post">
    <?= csrf_field() ?><input type="hidden" name="action" value="hapus"><input type="hidden" name="id" data-fill-value="id">
    <div class="confirm-icon"><?= icon('trash', 28) ?></div>
    <div class="eyebrow-up" style="color:var(--red)">Konfirmasi</div>
    <h2>Hapus penghuni dari daftar?</h2>
    <p class="lead"><b data-fill="nama"></b> · Kamar <b data-fill="kamar"></b><br>Penghuni dihapus dari daftar aktif, akses akun dicabut, dan kamar ditandai kosong. Riwayat tagihan tetap tersimpan.</p>
    <div class="dlg-actions"><button class="btn btn-ghost lg" type="button" data-close>Batal</button><button class="btn btn-danger-solid lg" type="submit">Ya, hapus</button></div>
  </form>
</dialog>
<?php require __DIR__ . '/../app/views/layout_bottom.php'; ?>
