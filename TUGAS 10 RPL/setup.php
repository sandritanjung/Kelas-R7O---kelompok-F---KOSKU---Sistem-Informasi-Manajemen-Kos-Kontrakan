<?php
/**
 * Pemasangan sekali jalan: membuat database, tabel, kunci enkripsi, dan data contoh.
 * Buka http://localhost/kos-app/setup.php  (atau jalankan: php setup.php)
 * SETELAH SELESAI, HAPUS FILE INI.
 */
declare(strict_types=1);

$cli = PHP_SAPI === 'cli';
$local = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
$kunci = (string)((require __DIR__ . '/app/config.php')['app']['setup_key'] ?? '');
$kunciOk = $kunci !== '' && $kunci !== 'GANTI-KATA-RAHASIA' && hash_equals($kunci, (string)($_GET['key'] ?? ''));
if (!$cli && !$local && !$kunciOk) {
    http_response_code(403);
    exit('Setup di hosting butuh kunci. Isi setup_key di app/config.php, lalu buka setup.php?key=KUNCI_ANDA');
}

require __DIR__ . '/app/db.php';
require __DIR__ . '/app/helpers.php';
date_default_timezone_set(config('app')['timezone']);

$log = [];
$error = null;

try {
    $c = config('db');
    if (!preg_match('/^[A-Za-z0-9_]+$/', $c['name'])) throw new RuntimeException('Nama database tidak valid.');
    $opts = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC];
    $pdo = new PDO(sprintf('mysql:host=%s;port=%d;charset=utf8mb4', $c['host'], $c['port']), $c['user'], $c['pass'], $opts);
    try { $pdo->exec('CREATE DATABASE IF NOT EXISTS `' . $c['name'] . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci'); } catch (Throwable $x) { /* cPanel: database dibuat manual */ }
    $pdo->exec('USE `' . $c['name'] . '`');
    $pdo->exec("SET time_zone = '+07:00'");
    $log[] = 'Database "' . $c['name'] . '" siap.';

    foreach (array_filter(array_map('trim', explode(';', (string)file_get_contents(__DIR__ . '/database/schema.sql')))) as $stmt) {
        $pdo->exec($stmt);
    }
    $log[] = 'Semua tabel dibuat.';

    $secretFile = __DIR__ . '/app/secret.php';
    if (!is_file($secretFile)) {
        file_put_contents($secretFile, "<?php\nreturn '" . base64_encode(random_bytes(32)) . "';\n");
        @chmod($secretFile, 0600);
        $log[] = 'Kunci enkripsi NIK dibuat (app/secret.php, jangan dibagikan).';
    }
    require __DIR__ . '/app/crypto.php';

    $seeded = false;
    if ((int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() === 0) {
        $pdo->beginTransaction();
        seed($pdo);
        $pdo->commit();
        $seeded = true;
        $log[] = 'Data contoh dimasukkan.';
    } else {
        $log[] = 'Data sudah ada, data contoh tidak ditambahkan lagi.';
    }
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    $error = $e->getMessage();
}

function seed(PDO $pdo): void
{
    $today = new DateTimeImmutable('today');
    $period = $today->format('Y-m');
    $prev = $today->modify('first day of last month');
    $prevPeriod = $prev->format('Y-m');
    $ph = fn(string $p) => password_hash($p, PASSWORD_DEFAULT);

    $user = $pdo->prepare('INSERT INTO users (role, nama, email, password_hash, must_change_password) VALUES (?,?,?,?,0)');
    $user->execute(['pemilik', 'Pemilik Kos', 'pemilik@kos.test', $ph('Pemilik123!')]);

    $pdo->exec("INSERT INTO tipe_kamar (nama, ukuran, tarif) VALUES ('Reguler','3 × 3 m',1200000), ('Premium','4 × 4 m',1800000)");
    $tipe = ['Reguler' => 1, 'Premium' => 2];
    $tarif = [1 => 1200000, 2 => 1800000];

    $rooms = [['A-01', 'A', 'Reguler'], ['A-02', 'A', 'Reguler'], ['A-03', 'A', 'Reguler'], ['B-01', 'B', 'Premium'],
              ['B-02', 'B', 'Premium'], ['B-03', 'B', 'Premium'], ['C-01', 'C', 'Reguler'], ['C-02', 'C', 'Reguler']];
    $kIns = $pdo->prepare('INSERT INTO kamar (kode, blok, tipe_id) VALUES (?,?,?)');
    $kamarId = [];
    foreach ($rooms as [$kode, $blok, $t]) {
        $kIns->execute([$kode, $blok, $tipe[$t]]);
        $kamarId[$kode] = (int)$pdo->lastInsertId();
    }

    $tenants = [
        ['Ayu Putri', 'A-01', 'ayu.putri@email.com'], ['Rizky Pratama', 'A-02', 'rizky.p@email.com'],
        ['Nabila Zahra', 'A-03', 'nabila.z@email.com'], ['Fajar Maulana', 'B-01', 'fajar.m@email.com'],
        ['Citra Lestari', 'B-02', 'citra.l@email.com'], ['Ardi Saputra', 'C-01', 'ardi.s@email.com'],
    ];
    $pass = $ph('Penghuni123!');
    $pIns = $pdo->prepare('INSERT INTO penghuni (user_id, kamar_id, nama, nik_enc, nik_hash, nik_masked, telepon, email, status, tgl_masuk) VALUES (?,?,?,?,?,?,?,?,?,?)');
    $penghuni = [];
    foreach ($tenants as $i => [$nama, $kode, $email]) {
        $n = $i + 1;
        $user->execute(['penghuni', $nama, $email, $pass]);
        $uid = (int)$pdo->lastInsertId();
        $nik = '32730101019' . str_pad((string)$n, 5, '0', STR_PAD_LEFT);
        $pIns->execute([$uid, $kamarId[$kode], $nama, encrypt_text($nik), blind_index($nik), mask_nik($nik), '0812-3456-780' . $n, $email, 'aktif', $today->modify('-' . (60 + $n * 20) . ' days')->format('Y-m-d')]);
        $penghuni[$nama] = ['id' => (int)$pdo->lastInsertId(), 'uid' => $uid, 'kamar' => $kamarId[$kode], 'tarif' => $tarif[$tipe[$rooms[array_search($kode, array_column($rooms, 0))][2]]]];
    }

    // Tagihan bulan lalu (semua lunas) dan bulan ini (campuran lunas / terlambat / belum jatuh tempo)
    $tIns = $pdo->prepare('INSERT INTO tagihan (penghuni_id, kamar_id, periode, jumlah, jatuh_tempo, status, tgl_bayar, metode) VALUES (?,?,?,?,?,?,?,?)');
    foreach ($penghuni as $p) {
        $tIns->execute([$p['id'], $p['kamar'], $prevPeriod, $p['tarif'], $prev->format('Y-m-') . '05', 'lunas', $prev->format('Y-m-') . '03 10:00:00', 'Transfer']);
    }
    $due = fn(string $mod) => $today->modify($mod)->format('Y-m-d');
    $paidAt = fn(string $mod) => $today->modify($mod)->format('Y-m-d') . ' 09:30:00';
    $cur = [
        'Ayu Putri'     => ['lunas', $due('+3 days'), $paidAt('-1 day'), 'Transfer'],
        'Rizky Pratama' => ['lunas', $due('+3 days'), $paidAt('-1 day'), 'Tunai'],
        'Nabila Zahra'  => ['lunas', $due('+3 days'), $paidAt('-2 days'), 'Transfer'],
        'Fajar Maulana' => ['belum', $due('-3 days'), null, null],
        'Citra Lestari' => ['belum', $due('-1 day'), null, null],
        'Ardi Saputra'  => ['belum', $due('+4 days'), null, null],
    ];
    foreach ($cur as $nama => [$st, $jt, $tb, $mt]) {
        $p = $penghuni[$nama];
        $tIns->execute([$p['id'], $p['kamar'], $period, $p['tarif'], $jt, $st, $tb, $mt]);
    }

    // Keluhan (12): 4 belum, 3 diproses, 5 selesai
    $kl = [
        [1, 'Kasur berderit saat dipakai', 'Fasilitas kamar', 'Ayu Putri', 'selesai', 14],
        [2, 'Colokan listrik longgar', 'Kelistrikan', 'Rizky Pratama', 'selesai', 12],
        [3, 'Air panas tidak menyala', 'Air & sanitasi', 'Nabila Zahra', 'selesai', 11],
        [4, 'Sinyal Wi-Fi lemah di lantai 2', 'Internet', 'Fajar Maulana', 'proses', 9],
        [5, 'Lampu koridor redup', 'Kelistrikan', 'Citra Lestari', 'belum', 8],
        [6, 'Tempat sampah belum diangkut', 'Kebersihan', 'Ardi Saputra', 'belum', 7],
        [7, 'Kunci pintu sulit diputar', 'Fasilitas kamar', 'Ardi Saputra', 'selesai', 5],
        [8, 'Saluran air tersumbat', 'Air & sanitasi', 'Citra Lestari', 'proses', 4],
        [9, 'Wi-Fi sering terputus', 'Internet', 'Fajar Maulana', 'belum', 3],
        [10, 'Lampu kamar mati', 'Kelistrikan', 'Nabila Zahra', 'selesai', 2],
        [11, 'Keran kamar mandi bocor', 'Air & sanitasi', 'Rizky Pratama', 'proses', 1],
        [12, 'AC kamar tidak dingin', 'Fasilitas kamar', 'Ayu Putri', 'belum', 0],
    ];
    $kIns = $pdo->prepare('INSERT INTO keluhan (id, penghuni_id, kamar_id, judul, kategori, deskripsi, status, created_at) VALUES (?,?,?,?,?,?,?,?)');
    foreach ($kl as [$id, $judul, $kat, $nama, $st, $ago]) {
        $p = $penghuni[$nama];
        $kIns->execute([$id, $p['id'], $p['kamar'], $judul, $kat, 'Mohon dicek dan ditangani. (' . $judul . ')', $st, $today->modify('-' . $ago . ' days')->format('Y-m-d') . ' 10:' . str_pad((string)($id * 4), 2, '0', STR_PAD_LEFT) . ':00']);
    }

    $nIns = $pdo->prepare('INSERT INTO notifikasi (user_id, judul, isi, tipe) VALUES (?,?,?,?)');
    foreach ($penghuni as $p) {
        $nIns->execute([$p['uid'], 'Selamat datang di Kos Hijau', 'Akun kamarmu sudah aktif. Cek tagihan dan ajukan keluhan langsung dari sini.', 'info']);
    }
}
?><!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Setup · Kos Hijau</title>
<style>body{font-family:system-ui,sans-serif;background:#F7FAF8;color:#1F2937;display:grid;place-items:center;min-height:100vh;margin:0;padding:24px}
.c{background:#fff;border:1px solid #E8EEEA;border-radius:24px;padding:32px;max-width:560px;width:100%;box-shadow:0 10px 28px rgba(18,84,46,.1)}
h1{margin:0 0 12px}li{margin:6px 0}.err{background:#FEF2F2;color:#991B1B;border-radius:12px;padding:12px 16px}
.ok{background:#ECFDF3;color:#166534;border-radius:12px;padding:12px 16px;margin:16px 0}a.b{display:inline-block;background:#1FA84F;color:#fff;padding:12px 24px;border-radius:24px;text-decoration:none;font-weight:600}
code{background:#F3F4F6;padding:2px 6px;border-radius:6px}</style></head>
<body><div class="c">
<h1>Setup Kos Hijau</h1>
<?php if ($error): ?>
  <div class="err"><b>Gagal:</b> <?= htmlspecialchars($error) ?></div>
  <p>Pastikan MySQL/MariaDB di XAMPP sudah dinyalakan, lalu periksa pengaturan di <code>app/config.php</code>.</p>
<?php else: ?>
  <ul><?php foreach ($log as $l): ?><li><?= htmlspecialchars($l) ?></li><?php endforeach; ?></ul>
  <div class="ok"><b>Akun contoh</b><br>Pemilik kos: <code>pemilik@kos.test</code> / <code>Pemilik123!</code><br>Penghuni: <code>ayu.putri@email.com</code> / <code>Penghuni123!</code></div>
  <p><b>Penting:</b> hapus file <code>setup.php</code> setelah selesai.</p>
  <a class="b" href="login.php">Buka halaman login</a>
<?php endif; ?>
</div></body></html>
