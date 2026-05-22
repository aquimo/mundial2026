<?php
/**
 * Admin Auth Helper - Mundial 2026
 * Centraliza verificacao de sessao administrativa.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function authFlowLog($event, $context = []) {
    $logDir = dirname(__DIR__) . '/logs';
    if (!is_dir($logDir)) {
        mkdir($logDir, 0755, true);
    }

    $safeContext = $context;
    unset($safeContext['password']);

    $entry = [
        'time' => date('Y-m-d H:i:s'),
        'event' => $event,
        'session_id' => session_id(),
        'ip' => $_SERVER['REMOTE_ADDR'] ?? 'cli',
        'uri' => $_SERVER['REQUEST_URI'] ?? '',
        'context' => $safeContext
    ];

    file_put_contents(
        $logDir . '/auth-flow.log',
        json_encode($entry, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . PHP_EOL,
        FILE_APPEND | LOCK_EX
    );
}

function isAdminRole($role) {
    return in_array($role, ['admin', 'editor'], true);
}

function syncAdminSessionFromUser() {
    if (!isset($_SESSION['user']) || !is_array($_SESSION['user'])) {
        return false;
    }

    $role = $_SESSION['user']['role'] ?? null;
    if (!isAdminRole($role)) {
        return false;
    }

    $_SESSION['admin_logged_in'] = true;
    $_SESSION['admin_user_id'] = $_SESSION['user']['id'] ?? null;
    $_SESSION['admin_username'] = $_SESSION['user']['username'] ?? $_SESSION['user']['email'] ?? 'admin';
    $_SESSION['admin_role'] = $role;
    $_SESSION['admin_login_time'] = $_SESSION['admin_login_time'] ?? time();

    authFlowLog('admin_session_synced_from_public_user', [
        'user_id' => $_SESSION['admin_user_id'],
        'role' => $role
    ]);

    return true;
}

function isAdminAuthenticated() {
    if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
        return true;
    }

    return syncAdminSessionFromUser();
}

function requireAdmin() {
    if (!isAdminAuthenticated()) {
        authFlowLog('admin_auth_failed_redirect_to_login', [
            'session_keys' => array_keys($_SESSION)
        ]);
        header('Location: login.php');
        exit;
    }

    authFlowLog('admin_auth_ok', [
        'admin_user_id' => $_SESSION['admin_user_id'] ?? null,
        'admin_username' => $_SESSION['admin_username'] ?? null,
        'admin_role' => $_SESSION['admin_role'] ?? null
    ]);
}
?>
