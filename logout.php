<?php
/**
 * Logout - Mundial 2026
 * Sistema público de usuários
 */

session_start();

// Carregar classes necessárias
require_once __DIR__ . '/database/config.php';
require_once __DIR__ . '/backend/services/UserService.php';

// Inicializar UserService
$userService = new UserService();

// Processar logout
$result = $userService->logout();

// Destruir sessão completamente
session_destroy();

// Limpar cookies
if (isset($_COOKIE['mundial2026_lang'])) {
    setcookie('mundial2026_lang', '', time() - 3600, '/');
}

if (isset($_COOKIE['remember_token'])) {
    setcookie('remember_token', '', time() - 3600, '/');
}

// Redirecionar para página inicial
header('Location: index.php');
exit;
?>
