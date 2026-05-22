<?php
/**
 * Arquivo de Teste - Mundial 2026
 * Verificar configuração do sistema
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Teste do Sistema Mundial 2026</h1>";

// Testar conexão com banco
echo "<h2>1. Teste de Conexão com MySQL</h2>";
try {
    require_once __DIR__ . '/database/config.php';
    
    if (defined('USE_DATABASE') && USE_DATABASE) {
        echo "✅ USE_DATABASE está ativo<br>";
        
        if (function_exists('getPDOConnection')) {
            $pdo = getPDOConnection();
            echo "✅ Conexão PDO estabelecida<br>";
            
            // Testar query simples
            $stmt = $pdo->query("SELECT 1");
            if ($stmt) {
                echo "✅ Query executada com sucesso<br>";
            }
        } else {
            echo "❌ Função getPDOConnection não encontrada<br>";
        }
    } else {
        echo "❌ USE_DATABASE não está ativo<br>";
    }
} catch (Exception $e) {
    echo "❌ Erro na conexão: " . $e->getMessage() . "<br>";
}

// Testar classes
echo "<h2>2. Teste de Classes</h2>";
try {
    require_once __DIR__ . '/backend/services/UserService.php';
    $userService = new UserService();
    echo "✅ UserService carregado<br>";
    
    require_once __DIR__ . '/backend/services/FavoriteService.php';
    $favoriteService = new FavoriteService();
    echo "✅ FavoriteService carregado<br>";
    
    require_once __DIR__ . '/backend/i18n/Translator.php';
    $translator = Translator::getInstance();
    echo "✅ Translator carregado<br>";
} catch (Exception $e) {
    echo "❌ Erro ao carregar classes: " . $e->getMessage() . "<br>";
}

// Testar sessão
echo "<h2>3. Teste de Sessão</h2>";
if (session_status() === PHP_SESSION_ACTIVE) {
    echo "✅ Sessão ativa<br>";
} else {
    echo "❌ Sessão não está ativa<br>";
}

// Testar arquivos JSON
echo "<h2>4. Teste de Arquivos JSON</h2>";
$jsonFiles = ['teams.json', 'players.json', 'matches.json'];
foreach ($jsonFiles as $file) {
    $path = __DIR__ . '/data/' . $file;
    if (file_exists($path)) {
        echo "✅ {$file} existe<br>";
    } else {
        echo "❌ {$file} não encontrado<br>";
    }
}

// Testar diretórios
echo "<h2>5. Teste de Diretórios</h2>";
$dirs = ['lang', 'logs', 'cache', 'uploads'];
foreach ($dirs as $dir) {
    $path = __DIR__ . '/' . $dir;
    if (is_dir($path)) {
        echo "✅ Diretório {$dir}/ existe<br>";
    } else {
        echo "❌ Diretório {$dir}/ não existe<br>";
    }
}

// Testar configuração PHP
echo "<h2>6. Configuração PHP</h2>";
echo "✅ Versão PHP: " . phpversion() . "<br>";
echo "✅ Memory limit: " . ini_get('memory_limit') . "<br>";
echo "✅ Max execution time: " . ini_get('max_execution_time') . "<br>";
echo "✅ Error reporting: " . (ini_get('display_errors') ? 'On' : 'Off') . "<br>";

// Testar extensões necessárias
echo "<h2>7. Extensões PHP</h2>";
$requiredExtensions = ['pdo', 'pdo_mysql', 'json', 'mbstring', 'session'];
foreach ($requiredExtensions as $ext) {
    if (extension_loaded($ext)) {
        echo "✅ {$ext} carregada<br>";
    } else {
        echo "❌ {$ext} não carregada<br>";
    }
}

echo "<h2>8. Variáveis de Ambiente</h2>";
echo "✅ Document Root: " . $_SERVER['DOCUMENT_ROOT'] . "<br>";
echo "✅ Server Name: " . $_SERVER['SERVER_NAME'] . "<br>";
echo "✅ Request URI: " . $_SERVER['REQUEST_URI'] . "<br>";
echo "✅ Script Name: " . $_SERVER['SCRIPT_NAME'] . "<br>";

echo "<h2>✅ Teste Concluído!</h2>";
echo "<p>Se todas as verificações acima estão marcadas como ✅, o sistema está funcionando corretamente.</p>";

echo "<p><a href='index.php'>← Voltar para a página inicial</a></p>";
?>
