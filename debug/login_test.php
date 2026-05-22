<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>🔥 DIAGNÓSTICO LOGIN</h1>";

// Testar conexão
require_once __DIR__ . '/../database/config.php';

try {
    $pdo = getPDOConnection();
    echo "<p>✅ Conexão MySQL OK</p>";
    
    // Verificar tabela users
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM users");
    $count = $stmt->fetch();
    echo "<p>👥 Usuários: {$count['count']}</p>";
    
    // Mostrar usuários
    $stmt = $pdo->query("SELECT id, nome, email, username, role, ativo FROM users");
    $users = $stmt->fetchAll();
    
    echo "<h2>Usuários no banco:</h2>";
    echo "<table border='1'><tr><th>ID</th><th>Nome</th><th>Email</th><th>Username</th><th>Role</th><th>Ativo</th></tr>";
    foreach ($users as $u) {
        echo "<tr><td>{$u['id']}</td><td>{$u['nome']}</td><td>{$u['email']}</td><td>{$u['username']}</td><td>{$u['role']}</td><td>{$u['ativo']}</td></tr>";
    }
    echo "</table>";
    
    // Testar UserService
    require_once __DIR__ . '/../backend/services/UserService.php';
    $userService = new UserService();
    echo "<p>✅ UserService carregado</p>";
    
    // Testar login com admin
    echo "<h2>Teste Login:</h2>";
    $result = $userService->login('admin@mundial2026.com', 'password');
    echo "<pre>";
    print_r($result);
    echo "</pre>";
    
} catch (Exception $e) {
    echo "<p>❌ Erro: " . $e->getMessage() . "</p>";
    echo "<pre>" . $e->getTraceAsString() . "</pre>";
}
