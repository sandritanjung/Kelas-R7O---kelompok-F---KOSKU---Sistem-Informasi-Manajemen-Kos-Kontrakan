<?php
/** Logika tagihan bulanan (dipakai halaman pemilik dan penghuni). */

/** Buat tagihan bulan berjalan untuk semua penghuni aktif yang belum punya. */
function ensure_tagihan(string $periode): void
{
    if ($periode !== date('Y-m')) return;
    $due = max(1, min(28, (int)config('app')['due_day']));
    $jatuhTempo = date('Y-m-d', strtotime($periode . '-01 +' . ($due - 1) . ' days'));
    // Penghuni baru diberi minimal 7 hari sejak tanggal masuk sebelum tagihan dianggap terlambat.
    q('INSERT IGNORE INTO tagihan (penghuni_id, kamar_id, periode, jumlah, jatuh_tempo)
       SELECT p.id, p.kamar_id, ?, t.tarif, GREATEST(?, DATE_ADD(p.tgl_masuk, INTERVAL 7 DAY))
       FROM penghuni p JOIN kamar k ON k.id = p.kamar_id JOIN tipe_kamar t ON t.id = k.tipe_id
       WHERE p.status = "aktif"', [$periode, $jatuhTempo]);
}

/** Label dan warna status untuk tagihan yang belum lunas. $r harus punya 'telat' (hari) dan 'jatuh_tempo'. */
function status_belum(array $r): array
{
    $telat = (int)$r['telat'];
    if ($telat > 0) return ['Terlambat ' . $telat . ' hari', 'red'];
    return ['Jatuh tempo tgl ' . (int)date('j', strtotime($r['jatuh_tempo'])), 'amber'];
}

function periode_valid(string $p): bool
{
    return (bool)preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $p);
}

function periode_geser(string $p, int $bulan): string
{
    return date('Y-m', strtotime($p . '-01 ' . ($bulan >= 0 ? '+' : '') . $bulan . ' month'));
}

/** Data penghuni aktif untuk akun yang sedang login (beserta kamar dan tarifnya). */
function penghuni_saya(int $userId): ?array
{
    $r = q('SELECT p.id, p.nama, p.telepon, p.email, k.id AS kamar_id, k.kode, k.blok, t.nama AS tipe, t.ukuran, t.tarif
            FROM penghuni p JOIN kamar k ON k.id = p.kamar_id JOIN tipe_kamar t ON t.id = k.tipe_id
            WHERE p.user_id = ? AND p.status = "aktif"', [$userId])->fetch();
    return $r ?: null;
}
