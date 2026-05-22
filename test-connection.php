<?php
/**
 * Teste de Conexão MySQL - Mundial 2026
 * Diagnóstico completo da conexão
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>🔍 TESTE DE CONEXÃO MYSQL - MUNDIAL 2026</h1>";

// 1. Verificar arquivo .env
echo "<h2>📄 1. Verificando arquivo .env</h2>";
$envFile = __DIR__ . '/.env';
if (file_exists($envFile)) {
    echo "<p>✅ Arquivo .env encontrado</p>";
    
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    echo "<p>📋 Conteúdo do .env:</p>";
    echo "<pre style='background: #f0f0f0; padding: 10px; border: 1px solid #ccc;'>";
    foreach ($lines as $line) {
        if (!empty(trim($line)) && strpos($line, '#') !== 0) {
            echo htmlspecialchars($line) . PHP_EOL;
        }
    }
    echo "</pre>";
} else {
    echo "<p>❌ Arquivo .env não encontrado</p>";
}

// 2. Carregar variáveis de ambiente manualmente
echo "<h2>🔧 2. Carregando variáveis de ambiente</h2>";
$_ENV = [];
$_SERVER = [];

if (file_exists($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos($line, '#') === 0) {
            continue;
        }
        
        if (strpos($line, '=') !== false) {
            list($key, $value) = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value);
            
            // Remover aspas se existirem
            if (strpos($value, '"') === 0 || strpos($value, "'") === 0) {
                $value = substr($value, 1, -1);
            }
            
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }
    }
    
    echo "<p>✅ Variáveis carregadas:</p>";
    echo "<pre>";
    echo "USE_DATABASE: " . ($_ENV['USE_DATABASE'] ?? 'NÃO DEFINIDO') . PHP_EOL;
    echo "DB_HOST: " . ($_ENV['DB_HOST'] ?? 'NÃO DEFINIDO') . PHP_EOL;
    echo "DB_NAME: " . ($_ENV['DB_NAME'] ?? 'NÃO DEFINIDO') . PHP_EOL;
    echo "DB_USER: " . ($_ENV['DB_USER'] ?? 'NÃO DEFINIDO') . PHP_EOL;
    echo "DB_PASS: " . (empty($_ENV['DB_PASS']) ? '(VAZIO)' : '***') . PHP_EOL;
    echo "</pre>";
}

// 3. Testar conexão básica
echo "<h2>🔌 3. Testando conexão básica</h2>";
try {
    $host = $_ENV['DB_HOST'] ?? 'localhost';
    $dbname = $_ENV['DB_NAME'] ?? 'mundial26';
    $username = $_ENV['DB_USER'] ?? 'root';
    $password = $_ENV['DB_PASS'] ?? '';
    
    echo "<p>📋 Tentando conectar com:</p>";
    echo "<pre>";
    echo "Host: {$host}" . PHP_EOL;
    echo "Database: {$dbname}" . PHP_EOL;
    echo "Username: {$username}" . PHP_EOL;
    echo "Password: " . (empty($password) ? '(VAZIO)' : '***') . PHP_EOL;
    echo "</pre>";
    
    $dsn = "mysql:host={$host};dbname={$dbname};charset=utf8mb4";
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false
    ];
    
    $pdo = new PDO($dsn, $username, $password, $options);
    echo "<p>✅ Conexão básica bem-sucedida!</p>";
    
    // 4. Verificar tabelas
    echo "<h2>📋 4. Verificando tabelas</h2>";
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    echo "<p>📊 Tabelas encontradas (" . count($tables) . "):</p>";
    echo "<ul>";
    foreach ($tables as $table) {
        echo "<li>✅ {$table}</li>";
    }
    echo "</ul>";
    
    // 5. Verificar usuários
    echo "<h2>👥 5. Verificando usuários</h2>";
    if (in_array('users', $tables)) {
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM users");
        $count = $stmt->fetch();
        echo "<p>👥 Usuários encontrados: {$count['count']}</p>";
        
        if ($count['count'] > 0) {
            $stmt = $pdo->query("SELECT id, nome, email, username, role FROM users LIMIT 5");
            $users = $stmt->fetchAll();
            echo "<p>📋 Usuários criados:</p>";
            echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
            echo "<tr><th>ID</th><th>Nome</th><th>Email</th><th>Username</th><th>Role</th></tr>";
            foreach ($users as $user) {
                echo "<tr>";
                echo "<td>{$user['id']}</td>";
                echo "<td>{$user['nome']}</td>";
                echo "<td>{$user['email']}</td>";
                echo "<td>{$user['username']}</td>";
                echo "<td>{$user['role']}</td>";
                echo "</tr>";
            }
            echo "</table>";
        }
    } else {
        echo "<p>❌ Tabela users não encontrada</p>";
    }
    
} catch (PDOException $e) {
    echo "<p>❌ Erro na conexão PDO: " . $e->getMessage() . "</p>";
    echo "<p><strong>Código do Erro:</strong> " . $e->getCode() . "</p>";
} catch (Exception $e) {
    echo "<p>❌ Erro geral: " . $e->getMessage() . "</p>";
}

// 6. Testar config.php
echo "<h2>📄 6. Testando carregamento do config.php</h2>";
try {
    // Capturar output
    ob_start();
    include __DIR__ . '/database/config.php';
    $output = ob_get_clean();
    
    if (empty($output)) {
        echo "<p>✅ config.php carregado sem erros</p>";
        
        // Verificar se as constantes foram definidas
        echo "<p>📋 Constantes definidas:</p>";
        echo "<pre>";
        echo "USE_DATABASE: " . (defined('USE_DATABASE') ? USE_DATABASE : 'NÃO DEFINIDO') . PHP_EOL;
        echo "DB_HOST: " . (defined('DB_HOST') ? DB_HOST : 'NÃO DEFINIDO') . PHP_EOL;
        echo "DB_NAME: " . (defined('DB_NAME') ? DB_NAME : 'NÃO DEFINIDO') . PHP_EOL;
        echo "DB_USER: " . (defined('DB_USER') ? DB_USER : 'NÃO DEFINIDO') . PHP_EOL;
        echo "DB_PASS: " . (defined('DB_PASS') ? (empty(DB_PASS) ? '(VAZIO)' : '***') : 'NÃO DEFINIDO') . PHP_EOL;
        echo "</pre>";
        
        // Testar função de conexão
        if (function_exists('getPDOConnection')) {
            echo "<p>✅ Função getPDOConnection() existe</p>";
            try {
                $pdo2 = getPDOConnection();
                echo "<p>✅ getPDOConnection() funcionou!</p>";
            } catch (Exception $e) {
                echo "<p>❌ getPDOConnection() falhou: " . $e->getMessage() . "</p>";
            }
        } else {
            echo "<p>❌ Função getPDOConnection() não existe</p>";
        }
    } else {
        echo "<p>❌ config.php gerou output/erro:</p>";
        echo "<pre style='background: #ffe6e6; padding: 10px; border: 1px solid #ff0000;'>" . htmlspecialchars($output) . "</pre>";
    }
} catch (Exception $e) {
    echo "<p>❌ Erro ao carregar config.php: " . $e->getMessage() . "</p>";
}

echo "<h2>🎯 DIAGNÓSTICO FINAL</h2>";
echo "<p><a href='index.php' class='btn'>🏠 Voltar para Index</a></p>";
echo "<p><a href='login.php' class='btn'>🔐 Testar Login</a></p>";
echo "<p><a href='register.php' class='btn'>📝 Testar Registro</a></p>";

?>

<style>
body {
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    max-width: 1000px;
    margin: 0 auto;
    padding: 20px;
    background: #f5f5f5;
}

h1 {
    color: #2c3e50;
    text-align: center;
    margin-bottom: 30px;
}

h2 {
    color: #3498db;
    margin: 20px 0 10px 0;
}

p {
    margin: 10px 0;
    line-height: 1.6;
}

pre {
    background: #f8f9fa;
    padding: 15px;
    border-radius: 5px;
    border: 1px solid #dee2e6;
    overflow-x: auto;
}

table {
    background: white;
    margin: 10px 0;
}

th, td {
    padding: 8px 12px;
    text-align: left;
    border: 1px solid #ddd;
}

th {
    background: #f8f9fa;
    font-weight: bold;
}

.btn {
    display: inline-block;
    padding: 12px 24px;
    background: #3498db;
    color: white;
    text-decoration: none;
    border-radius: 6px;
    font-weight: 500;
    margin: 10px 10px 10px 0;
}

.btn:hover {
    background: #2980b9;
}
</style>
