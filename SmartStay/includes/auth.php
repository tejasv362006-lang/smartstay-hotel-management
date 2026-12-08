<?php
declare(strict_types=1);

const ROLE_HOME = [
    'admin'    => 'admin/dashboard.php',
    'staff'    => 'staff/dashboard.php',
    'customer' => 'customer/dashboard.php',
];

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function role_home(string $role): string
{
    return ROLE_HOME[$role] ?? 'login.php';
}

function login_user(array $row): void
{
    session_regenerate_id(true); // prevent session fixation
    $_SESSION['user'] = [
        'id'    => (int) $row['id'],
        'name'  => $row['name'],
        'email' => $row['email'],
        'role'  => $row['role'],
    ];
    unset($_SESSION['login_attempts']);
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

function require_login(): array
{
    $user = current_user();
    if (!$user) {
        flash('warning', 'Please log in to continue.');
        redirect('login.php');
    }
    return $user;
}

/** @param string[] $roles */
function require_role(array $roles): array
{
    $user = require_login();
    if (!in_array($user['role'], $roles, true)) {
        http_response_code(403);
        exit('403 – You do not have permission to view this page.');
    }
    return $user;
}

/** Customer record id for the logged-in customer (ownership checks use this). */
function current_customer_id(): ?int
{
    $user = current_user();
    if (!$user || $user['role'] !== 'customer') {
        return null;
    }
    $st = db()->prepare('SELECT id FROM customers WHERE user_id = ?');
    $st->execute([$user['id']]);
    $id = $st->fetchColumn();
    return $id ? (int) $id : null;
}
