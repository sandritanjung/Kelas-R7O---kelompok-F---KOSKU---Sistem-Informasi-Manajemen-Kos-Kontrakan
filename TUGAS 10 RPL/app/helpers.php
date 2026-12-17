<?php
const BULAN_PENDEK = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
const BULAN_PANJANG = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

function e(?string $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function base_path(): string
{
    static $b = null;
    if ($b !== null) return $b;
    $root = str_replace('\\', '/', (string)realpath(__DIR__ . '/..'));
    $doc  = str_replace('\\', '/', (string)realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
    $b = ($doc !== '' && str_starts_with($root, $doc)) ? rtrim(substr($root, strlen($doc)), '/') : '';
    return $b;
}

function url(string $path = ''): string
{
    return base_path() . '/' . ltrim($path, '/');
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

/** Pesan satu kali tampil. Teks otomatis di-escape. */
function flash(string $type, string $msg): void
{
    $_SESSION['flash'][] = ['t' => $type, 'm' => e($msg)];
}

/** Sama seperti flash(), tetapi isi sudah berupa HTML yang aman (pemanggil wajib meng-escape data pengguna). */
function flash_html(string $type, string $html): void
{
    $_SESSION['flash'][] = ['t' => $type, 'm' => $html];
}

function take_flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

function csrf_token(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_verify(): void
{
    if (!hash_equals($_SESSION['csrf'] ?? '', (string)($_POST['_csrf'] ?? ''))) {
        http_response_code(419);
        exit('Sesi formulir tidak valid. Muat ulang halaman lalu coba lagi.');
    }
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function input(string $key, int $max = 255): string
{
    return mb_substr(trim((string)($_POST[$key] ?? '')), 0, $max);
}

function query_str(string $key, int $max = 100): string
{
    return mb_substr(trim((string)($_GET[$key] ?? '')), 0, $max);
}

function rupiah($n): string
{
    return 'Rp ' . number_format((float)$n, 0, ',', '.');
}

function tgl(?string $d, bool $withTime = false): string
{
    if (!$d) return '-';
    $t = strtotime($d);
    $s = date('j', $t) . ' ' . BULAN_PENDEK[(int)date('n', $t)] . ' ' . date('Y', $t);
    return $withTime ? $s . ', ' . date('H.i', $t) : $s;
}

function periode_label(string $p): string
{
    [$y, $m] = explode('-', $p);
    return BULAN_PANJANG[(int)$m] . ' ' . $y;
}

function inisial(string $nama): string
{
    $parts = preg_split('/\s+/', trim($nama));
    $a = mb_substr($parts[0] ?? '', 0, 1);
    $b = count($parts) > 1 ? mb_substr(end($parts), 0, 1) : '';
    return mb_strtoupper($a . $b);
}

function like_escape(string $s): string
{
    return '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $s) . '%';
}

function kode_keluhan(int $id): string
{
    return '#KL-' . str_pad((string)$id, 3, '0', STR_PAD_LEFT);
}

const KATEGORI_KELUHAN = ['Fasilitas kamar', 'Air & sanitasi', 'Kelistrikan', 'Internet', 'Kebersihan', 'Lainnya'];
const STATUS_KELUHAN = ['belum' => 'Belum dikerjakan', 'proses' => 'Sedang diproses', 'selesai' => 'Selesai'];

function no_invoice(array $t): string
{
    return 'INV-' . substr($t['periode'], 0, 4) . '-' . str_pad((string)$t['id'], 4, '0', STR_PAD_LEFT);
}

function wa_url(string $tel, string $pesan): string
{
    $n = preg_replace('/\\D/', '', $tel);
    if (str_starts_with($n, '0')) $n = '62' . substr($n, 1);
    return 'https://wa.me/' . $n . '?text=' . rawurlencode($pesan);
}
