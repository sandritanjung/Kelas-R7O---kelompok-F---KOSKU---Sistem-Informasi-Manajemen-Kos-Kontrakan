<?php
function current_user(bool $refresh = false): ?array
{
    static $user = false;
    if ($refresh) $user = false;
    if ($user !== false) return $user;
    $user = null;
    if (!empty($_SESSION['uid'])) {
        $row = q('SELECT id, role, nama, email, is_active, must_change_password FROM users WHERE id = ?', [$_SESSION['uid']])->fetch();
        if ($row && (int)$row['is_active'] === 1) {
            $user = $row;
        } else {
            unset($_SESSION['uid']);
        }
    }
    return $user;
}

function home_for(string $role): string
{
    return $role === 'pemilik' ? 'pemilik/dashboard.php' : 'penghuni/dashboard.php';
}

function require_login(): array
{
    $u = current_user();
    if (!$u) redirect('login.php');
    $script = basename($_SERVER['SCRIPT_NAME'] ?? '');
    if ((int)$u['must_change_password'] === 1 && $script !== 'ganti-password.php') {
        redirect('ganti-password.php');
    }
    return $u;
}

function require_role(string $role): array
{
    $u = require_login();
    if ($u['role'] !== $role) {
        redirect(home_for($u['role']));
    }
    return $u;
}

function client_ip(): string
{
    return substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
}

/** Maksimal 5 gagal login per 15 menit untuk kombinasi email + IP. */
function login_throttled(string $email): bool
{
    $n = q('SELECT COUNT(*) FROM login_attempts WHERE email = ? AND ip = ? AND attempted_at > (NOW() - INTERVAL 15 MINUTE)', [$email, client_ip()])->fetchColumn();
    return (int)$n >= 5;
}

function attempt_login(string $email, string $password): ?string
{
    $email = strtolower(trim($email));
    if (login_throttled($email)) {
        return 'Terlalu banyak percobaan gagal. Coba lagi dalam 15 menit.';
    }
    $u = q('SELECT id, password_hash, is_active FROM users WHERE email = ?', [$email])->fetch();
    // Selalu jalankan password_verify agar waktu respons tidak membocorkan keberadaan email.
    $hash = $u['password_hash'] ?? '$2y$10$abcdefghijklmnopqrstuuWqD1D1D1D1D1D1D1D1D1D1D1D1D1D1e';
    $ok = password_verify($password, $hash) && $u && (int)$u['is_active'] === 1;
    if (!$ok) {
        q('INSERT INTO login_attempts (email, ip, attempted_at) VALUES (?, ?, NOW())', [$email, client_ip()]);
        return 'Email atau kata sandi tidak sesuai, atau akun tidak aktif.';
    }
    q('DELETE FROM login_attempts WHERE email = ?', [$email]);
    session_regenerate_id(true);
    $_SESSION['uid'] = (int)$u['id'];
    q('UPDATE users SET last_login_at = NOW() WHERE id = ?', [$u['id']]);
    return null;
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}
