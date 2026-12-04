<?php
/**
 * NIK disimpan terenkripsi (AES-256-GCM). Untuk pencarian dipakai "blind index" (HMAC),
 * dan yang ditampilkan di layar hanya versi tersamar (3273 •••• •••• 0001).
 */
function app_key(): string
{
    $file = __DIR__ . '/secret.php';
    if (!is_file($file)) {
        throw new RuntimeException('Kunci aplikasi belum dibuat. Buka setup.php terlebih dahulu.');
    }
    return base64_decode((string)(require $file));
}

function encrypt_text(string $plain): string
{
    $iv = random_bytes(12);
    $tag = '';
    $ct = openssl_encrypt($plain, 'aes-256-gcm', app_key(), OPENSSL_RAW_DATA, $iv, $tag);
    return base64_encode($iv . $tag . $ct);
}

function decrypt_text(string $b64): ?string
{
    $raw = base64_decode($b64, true);
    if ($raw === false || strlen($raw) < 28) return null;
    $plain = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', app_key(), OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16));
    return $plain === false ? null : $plain;
}

function blind_index(string $plain): string
{
    return hash_hmac('sha256', $plain, app_key());
}

function mask_nik(string $nik): string
{
    return substr($nik, 0, 4) . ' •••• •••• ' . substr($nik, -4);
}

function random_password(int $len = 10): string
{
    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789';
    $out = '';
    for ($i = 0; $i < $len; $i++) $out .= $alphabet[random_int(0, strlen($alphabet) - 1)];
    return $out;
}
