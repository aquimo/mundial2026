<?php
/**
 * Debug do Sistema - Mundial 2026
 * Arquivo mínimo para identificar o erro 500
 */

// Ativar todos os erros
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

echo "<h1>🔧 DEBUG DO SISTEMA MUNDIAL 2026</h1>";

// Teste 1: PHP básico
echo "<h2>1. Teste PHP Básico</h2>";
echo "✅ PHP está funcionando<br>";
echo "✅ Versão: " . phpversion() . "<br>";

// Teste 2: Sessão
echo "<h2>2. Teste de Sessão</h2>";
if (session_start()) {
    echo "✅ Sessão iniciada com sucesso<br>";
} else {
    echo "❌ Erro ao iniciar sessão<br>";
}

// Teste 3: Include de arquivos
echo "<h2>3. Teste de Includes</h2>";
try {
    include_once 'database/config.simple.php';
    echo "✅ config.simple.php incluído<br>";
} catch (Exception $e) {
    echo "❌ Erro ao incluir config: " . $e->getMessage() . "<br>";
}

// Teste 4: Conexão com banco
echo "<h2>4. Teste de Conexão</h2>";
try {
    if (function_exists('getPDOConnection')) {
        $pdo = getPDOConnection();
        if ($pdo) {
            echo "✅ Conexão PDO estabelecida<br>";
            
            // Teste query
            $stmt = $pdo->query("SELECT COUNT(*) as count FROM information_schema.tables WHERE table_schema = 'mundial26'");
            $result = $stmt->fetch();
            echo "✅ Query executada. Tabelas encontradas: " . $result['count'] . "<br>";
        } else {
            echo "❌ Conexão PDO falhou<br>";
        }
    } else {
        echo "❌ Função getPDOConnection não encontrada<br>";
    }
} catch (Exception $e) {
    echo "❌ Erro na conexão: " . $e->getMessage() . "<br>";
}

// Teste 5: Verificar arquivos importantes
echo "<h2>5. Verificação de Arquivos</h2>";
$files = [
    'database/config.php',
    'database/config.simple.php',
    '.env',
    'index.php',
    'backend/services/UserService.php',
    'backend/repositories/UserRepository.php'
];

foreach ($files as $file) {
    if (file_exists($file)) {
        echo "✅ {$file}<br>";
    } else {
        echo "❌ {$file} NÃO ENCONTRADO<br>";
    }
}

// Teste 6: Extensões PHP
echo "<h2>6. Extensões PHP</h2>";
$extensions = ['pdo', 'pdo_mysql', 'json', 'mbstring'];
foreach ($extensions as $ext) {
    if (extension_loaded($ext)) {
        echo "✅ {$ext}<br>";
    } else {
        echo "❌ {$ext} NÃO CARREGADA<br>";
    }
}

// Teste 7: Variáveis de ambiente
echo "<h2>7. Variáveis de Ambiente</h2>";
echo "✅ DOCUMENT_ROOT: " . ($_SERVER['DOCUMENT_ROOT'] ?? 'N/A') . "<br>";
echo "✅ SERVER_NAME: " . ($_SERVER['SERVER_NAME'] ?? 'N/A') . "<br>";
echo "✅ REQUEST_URI: " . ($_SERVER['REQUEST_URI'] ?? 'N/A') . "<br>";

// Teste 8: Permissões de escrita
echo "<h2>8. Permissões</h2>";
if (is_writable('.')) {
    echo "✅ Diretório atual é gravável<br>";
} else {
    echo "❌ Diretório atual não é gravável<br>";
}

echo "<h2>✅ DEBUG CONCLUÍDO</h2>";
echo "<p>Se todos os testes acima mostram ✅, o problema está em outro lugar.</p>";
echo "<p><a href='index.php'>Tentar acessar o sistema</a></p>";
?>
