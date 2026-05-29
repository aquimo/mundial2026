<?php
session_start();

echo "<h1>🔍 VERIFICAR SESSÃO</h1>";

echo "<h2>Dados da Sessão:</h2>";
echo "<pre>";
print_r($_SESSION);
echo "</pre>";

if (isset($_SESSION['user'])) {
    echo "<h2>Usuário Logado:</h2>";
    echo "<p>ID: " . $_SESSION['user']['id'] . "</p>";
    echo "<p>Nome: " . $_SESSION['user']['nome'] . "</p>";
    echo "<p>Email: " . $_SESSION['user']['email'] . "</p>";
    echo "<p>Role: " . ($_SESSION['user']['role'] ?? 'NÃO DEFINIDO') . "</p>";
    
    echo "<h2>Redirecionamento esperado:</h2>";
    $role = $_SESSION['user']['role'] ?? 'user';
    if (in_array($role, ['admin', 'editor'], true)) {
        echo "<p>✅ Deveria redirecionar para: admin/index.php</p>";
    } else {
        echo "<p>✅ Deveria redirecionar para: profile.php</p>";
    }
} else {
    echo "<p>❌ Nenhum usuário logado na sessão</p>";
}

echo "<p><a href='login.php'>Fazer Login</a></p>";
