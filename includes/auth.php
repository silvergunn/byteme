<?php

function dg_start_session(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        $isSecure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
        ini_set('session.use_strict_mode', '1');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => $isSecure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

function dg_csrf_token(): string
{
    dg_start_session();

    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function dg_csrf_is_valid(?string $token): bool
{
    dg_start_session();

    return is_string($token)
        && isset($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

function dg_customer_is_logged_in(): bool
{
    dg_start_session();

    return !empty($_SESSION['user_id']) && empty($_SESSION['is_admin']);
}

function dg_login_customer(array $user): void
{
    dg_start_session();
    session_regenerate_id(true);

    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['user'] = (string) $user['username'];
    $_SESSION['user_email'] = (string) ($user['email'] ?? '');
    $_SESSION['is_admin'] = 0;
}

function dg_logout_customer(): void
{
    dg_start_session();

    unset(
        $_SESSION['user_id'],
        $_SESSION['user'],
        $_SESSION['user_email'],
        $_SESSION['is_admin'],
        $_SESSION['cart']
    );

    session_regenerate_id(true);
}

function dg_current_customer(PDO $pdo): ?array
{
    if (!dg_customer_is_logged_in()) {
        return null;
    }

    $statement = $pdo->prepare(
        'SELECT id, username, email, created_at
         FROM users
         WHERE id = ? AND is_admin = 0 AND is_active = 1
         LIMIT 1'
    );
    $statement->execute([(int) $_SESSION['user_id']]);
    $user = $statement->fetch();

    return $user ?: null;
}
