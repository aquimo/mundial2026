<?php
/**
 * Diagnóstico Completo MySQL - Mundial 2026
 * Script para identificar causa raiz do problema de conexão
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>🔥 DIAGNÓSTICO COMPLETO MYSQL - MUNDIAL 2026</h1>";

// ============================================
// ETAPA 1: VERIFICAR ARQUIVO .ENV
// ============================================
echo "<h2>📄 ETAPA 1: VERIFICAR ARQUIVO .ENV</h2>";

$envFile = dirname(__DIR__) . '/.env';
echo "<p><strong>Caminho do .env:</strong> {$envFile}</p>";

if (file_exists($envFile)) {
    echo "<p>✅ Arquivo .env encontrado</p>";
    
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    $envVars = [];
    
    echo "<p><strong>Conteúdo do .env:</strong></p>";
    echo "<pre style='background: #f8f9fa; padding: 15px; border: 1px solid #ddd;'>";
    foreach ($lines as $line) {
        if (!empty(trim($line)) && strpos($line, '#') !== 0) {
            echo htmlspecialchars($line) . PHP_EOL;
            
            if (strpos($line, '=') !== false) {
                list($key, $value) = explode('=', $line, 2);
                $envVars[trim($key)] = trim($value);
            }
        }
    }
    echo "</pre>";
    
    echo "<p><strong>Variáveis carregadas:</strong></p>";
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Variável</th><th>Valor</th><th>Status</th></tr>";
    
    $requiredVars = ['DB_HOST', 'DB_NAME', 'DB_USER', 'DB_PASS', 'USE_DATABASE'];
    foreach ($requiredVars as $var) {
        $value = $envVars[$var] ?? 'NÃO DEFINIDO';
        $status = isset($envVars[$var]) ? '✅' : '❌';
        echo "<tr><td>{$var}</td><td>" . htmlspecialchars($value) . "</td><td>{$status}</td></tr>";
    }
    echo "</table>";
    
} else {
    echo "<p>❌ Arquivo .env NÃO encontrado</p>";
}

// ============================================
// ETAPA 2: VERIFICAR EXTENSÕES PHP
// ============================================
echo "<h2>🔧 ETAPA 2: VERIFICAR EXTENSÕES PHP</h2>";

$extensions = ['pdo', 'pdo_mysql', 'mysqli'];
echo "<table border='1' style='border-collapse: collapse;'>";
echo "<tr><th>Extensão</th><th>Status</th><th>Versão</th></tr>";

foreach ($extensions as $ext) {
    $loaded = extension_loaded($ext);
    $version = $loaded ? phpversion($ext) : 'N/A';
    $status = $loaded ? '✅ Carregada' : '❌ Não carregada';
    echo "<tr><td>{$ext}</td><td>{$status}</td><td>{$version}</td></tr>";
}
echo "</table>";

if (!extension_loaded('pdo_mysql')) {
    echo "<p style='color: red;'><strong>⚠️ CRÍTICO: Extensão pdo_mysql não está carregada!</strong></p>";
    echo "<p>Para ativar no WAMP:</p>";
    echo "<ol>";
    echo "<li>Clique no ícone do WAMP na barra de tarefas</li>";
    echo "<li>PHP → php.ini</li>";
    echo "<li>Procure por: ;extension=pdo_mysql</li>";
    echo "<li>Remova o ; do início da linha</li>";
    echo "<li>Salve e reinicie o WAMP</li>";
    echo "</ol>";
}

// ============================================
// ETAPA 3: TESTAR CONEXÃO PDO DIRETA
// ============================================
echo "<h2>🔌 ETAPA 3: TESTAR CONEXÃO PDO DIRETA</h2>";

$host = $envVars['DB_HOST'] ?? 'localhost';
$dbname = $envVars['DB_NAME'] ?? 'mundial26';
$username = $envVars['DB_USER'] ?? 'root';
$password = $envVars['DB_PASS'] ?? '';
$port = $envVars['DB_PORT'] ?? '3306';

echo "<p><strong>Configurações de conexão:</strong></p>";
echo "<pre>";
echo "Host: {$host}" . PHP_EOL;
echo "Porta: {$port}" . PHP_EOL;
echo "Database: {$dbname}" . PHP_EOL;
echo "Username: {$username}" . PHP_EOL;
echo "Password: " . (empty($password) ? '(VAZIO)' : '***') . PHP_EOL;
echo "</pre>";

// Testar 1: Conexão sem database
echo "<p><strong>Teste 1: Conexão sem database (apenas host)</strong></p>";
try {
    $dsn1 = "mysql:host={$host};port={$port};charset=utf8mb4";
    $pdo1 = new PDO($dsn1, $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
    echo "<p>✅ Conexão sem database funcionou!</p>";
    
    // Verificar versão MySQL
    $version = $pdo1->query("SELECT VERSION()")->fetchColumn();
    echo "<p>📊 Versão MySQL: {$version}</p>";
    
} catch (PDOException $e) {
    echo "<p>❌ Erro na conexão sem database:</p>";
    echo "<p style='color: red;'><strong>" . htmlspecialchars($e->getMessage()) . "</strong></p>";
    echo "<p><strong>Código do Erro:</strong> " . $e->getCode() . "</p>";
}

// Testar 2: Conexão com database
echo "<p><strong>Teste 2: Conexão com database</strong></p>";
try {
    $dsn2 = "mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4";
    $pdo2 = new PDO($dsn2, $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
    echo "<p>✅ Conexão com database funcionou!</p>";
    
    // Verificar tabelas
    $stmt = $pdo2->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo "<p>📋 Tabelas encontradas: " . count($tables) . "</p>";
    
    if (count($tables) > 0) {
        echo "<ul>";
        foreach ($tables as $table) {
            echo "<li>✅ {$table}</li>";
        }
        echo "</ul>";
    }
    
} catch (PDOException $e) {
    echo "<p>❌ Erro na conexão com database:</p>";
    echo "<p style='color: red;'><strong>" . htmlspecialchars($e->getMessage()) . "</strong></p>";
    echo "<p><strong>Código do Erro:</strong> " . $e->getCode() . "</p>";
    
    // Erro específico: database não existe
    if (strpos($e->getMessage(), 'Unknown database') !== false) {
        echo "<p style='color: orange;'><strong>⚠️ Database '{$dbname}' não existe!</strong></p>";
        echo "<p>Para criar o database:</p>";
        echo "<pre>CREATE DATABASE {$dbname} CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;</pre>";
    }
}

// ============================================
// ETAPA 4: VERIFICAR SERVIÇO MYSQL
// ============================================
echo "<h2>🖥️ ETAPA 4: VERIFICAR SERVIÇO MYSQL</h2>";

// Verificar se MySQL está respondendo na porta 3306
$socket = @fsockopen($host, $port, $errno, $errstr, 5);
if ($socket) {
    echo "<p>✅ MySQL está respondendo na porta {$port}</p>";
    fclose($socket);
} else {
    echo "<p>❌ MySQL NÃO está respondendo na porta {$port}</p>";
    echo "<p><strong>Erro:</strong> {$errstr} ({$errno})</p>";
    echo "<p><strong>Solução:</strong></p>";
    echo "<ol>";
    echo "<li>Verifique se o serviço MySQL está rodando no WAMP</li>";
    echo "<li>Clique no ícone do WAMP → MySQL → Start/Restart Service</li>";
    echo "<li>Verifique se a porta 3306 não está sendo usada por outro serviço</li>";
    echo "</ol>";
}

// ============================================
// ETAPA 5: VERIFICAR CONFIG.PHP
// ============================================
echo "<h2>📄 ETAPA 5: VERIFICAR CONFIG.PHP</h2>";

$configFile = dirname(__DIR__) . '/database/config.php';
echo "<p><strong>Caminho do config.php:</strong> {$configFile}</p>";

if (file_exists($configFile)) {
    echo "<p>✅ Arquivo config.php encontrado</p>";
    
    echo "<p><strong>Testando carregamento do config.php:</strong></p>";
    try {
        // Capturar output
        ob_start();
        require_once $configFile;
        $output = ob_get_clean();
        
        if (empty($output)) {
            echo "<p>✅ config.php carregado sem erros</p>";
            
            // Verificar constantes
            echo "<p><strong>Constantes definidas:</strong></p>";
            echo "<table border='1' style='border-collapse: collapse;'>";
            echo "<tr><th>Constante</th><th>Valor</th></tr>";
            
            $constants = ['USE_DATABASE', 'DB_HOST', 'DB_NAME', 'DB_USER', 'DB_PASS'];
            foreach ($constants as $const) {
                if (defined($const)) {
                    $value = constant($const);
                    if ($const === 'DB_PASS') {
                        $value = empty($value) ? '(VAZIO)' : '***';
                    }
                    echo "<tr><td>{$const}</td><td>" . htmlspecialchars(var_export($value, true)) . "</td></tr>";
                } else {
                    echo "<tr><td>{$const}</td><td style='color: red;'>❌ NÃO DEFINIDA</td></tr>";
                }
            }
            echo "</table>";
            
            // Testar função getPDOConnection
            if (function_exists('getPDOConnection')) {
                echo "<p>✅ Função getPDOConnection() existe</p>";
                try {
                    $pdo3 = getPDOConnection();
                    echo "<p>✅ getPDOConnection() funcionou!</p>";
                } catch (Exception $e) {
                    echo "<p>❌ getPDOConnection() falhou: " . htmlspecialchars($e->getMessage()) . "</p>";
                }
            } else {
                echo "<p>❌ Função getPDOConnection() não existe</p>";
            }
            
        } else {
            echo "<p>❌ config.php gerou output/erro:</p>";
            echo "<pre style='background: #ffe6e6; padding: 10px;'>" . htmlspecialchars($output) . "</pre>";
        }
        
    } catch (Exception $e) {
        echo "<p>❌ Erro ao carregar config.php: " . htmlspecialchars($e->getMessage()) . "</p>";
    }
} else {
    echo "<p>❌ Arquivo config.php NÃO encontrado</p>";
}

// ============================================
// ETAPA 6: DIAGNÓSTICO FINAL
// ============================================
echo "<h2>🎯 ETAPA 6: DIAGNÓSTICO FINAL</h2>";

echo "<p><strong>Resumo do diagnóstico:</strong></p>";
echo "<ul>";
echo "<li>✅ Arquivo .env: " . (file_exists($envFile) ? 'Encontrado' : 'NÃO encontrado') . "</li>";
echo "<li>✅ Extensão pdo_mysql: " . (extension_loaded('pdo_mysql') ? 'Carregada' : 'NÃO carregada') . "</li>";
echo "<li>✅ MySQL na porta 3306: " . ($socket ? 'Respondendo' : 'NÃO respondendo') . "</li>";
echo "<li>✅ Conexão PDO: " . (isset($pdo2) ? 'Funcionando' : 'Falhou') . "</li>";
echo "<li>✅ Database mundial26: " . (isset($pdo2) ? 'Existe' : 'Não existe ou erro') . "</li>";
echo "</ul>";

echo "<h2>🔗 PRÓXIMOS PASSOS</h2>";
echo "<p><a href='../index.php' class='btn'>🏠 Voltar para Index</a></p>";
echo "<p><a href='../login.php' class='btn'>🔐 Testar Login</a></p>";

?>

<style>
body {
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    max-width: 1200px;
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
    border-bottom: 2px solid #3498db;
    padding-bottom: 5px;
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
    border-collapse: collapse;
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

ul {
    background: white;
    padding: 15px;
    border-radius: 5px;
    margin: 10px 0;
}

li {
    margin: 5px 0;
}

.btn {
    display: inline-block;
    padding: 12px 24px;
    background: #27ae60;
    color: white;
    text-decoration: none;
    border-radius: 6px;
    font-weight: 500;
    margin: 10px 10px 10px 0;
}

.btn:hover {
    background: #219a52;
}

strong {
    color: #2c3e50;
}
</style>
