<?php
/**
 * Configuração do Banco de Dados - Mundial 2026
 * Arquivo central de configuração para conexões MySQL
 */

// Carregar variáveis de ambiente
function loadEnvironment($file) {
    if (!file_exists($file)) {
        throw new Exception("Arquivo .env não encontrado: {$file}");
    }
    
    $lines = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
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
            
            putenv("{$key}={$value}");
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }
    }
}

// Carregar configuração
try {
    loadEnvironment(__DIR__ . '/../.env');
} catch (Exception $e) {
    die("Erro ao carregar configuração: " . $e->getMessage());
}

// Constantes de configuração
define('USE_DATABASE', filter_var($_ENV['USE_DATABASE'] ?? 'false', FILTER_VALIDATE_BOOLEAN));

// Configurações MySQL
define('DB_HOST', $_ENV['DB_HOST'] ?? 'localhost');
define('DB_NAME', $_ENV['DB_NAME'] ?? 'mundial26');
define('DB_USER', $_ENV['DB_USER'] ?? 'root');
define('DB_PASS', $_ENV['DB_PASS'] ?? '');
define('DB_CHARSET', 'utf8mb4');

// Configurações de conexão PDO
define('PDO_OPTIONS', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES " . DB_CHARSET,
    PDO::ATTR_PERSISTENT => true
]);

// Função para obter conexão PDO
function getPDOConnection() {
    static $pdo = null;
    
    if ($pdo === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $pdo = new PDO($dsn, DB_USER, DB_PASS, PDO_OPTIONS);
        } catch (PDOException $e) {
            throw new Exception("Erro na conexão com MySQL: " . $e->getMessage());
        }
    }
    
    return $pdo;
}

// Função para testar conexão
function testDatabaseConnection() {
    try {
        $pdo = getPDOConnection();
        $stmt = $pdo->query("SELECT 1");
        return $stmt->fetchColumn() === '1';
    } catch (Exception $e) {
        return false;
    }
}

// Função para obter informações do banco
function getDatabaseInfo() {
    try {
        $pdo = getPDOConnection();
        
        // Versão do MySQL
        $version = $pdo->query("SELECT VERSION()")->fetchColumn();
        
        // Charset
        $charset = $pdo->query("SELECT DEFAULT_CHARACTER_SET_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = '" . DB_NAME . "'")->fetchColumn();
        
        // Tabelas
        $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
        
        return [
            'version' => $version,
            'charset' => $charset,
            'tables' => $tables,
            'table_count' => count($tables)
        ];
    } catch (Exception $e) {
        return [
            'error' => $e->getMessage()
        ];
    }
}

// Configurações de cache
define('CACHE_ENABLED', true);
define('CACHE_TTL_DEFAULT', 300); // 5 minutos
define('CACHE_TTL_LIVE', 15); // 15 segundos para jogos ao vivo
define('CACHE_TTL_HOME', 60); // 1 minuto para homepage

// Configurações de backup
define('BACKUP_ENABLED', true);
define('BACKUP_PATH', __DIR__ . '/../backups/');
define('BACKUP_RETENTION_DAYS', 30);

// Configurações de logs
define('LOG_PATH', __DIR__ . '/../logs/');
define('LOG_LEVEL', 'INFO'); // DEBUG, INFO, WARNING, ERROR, CRITICAL

// Configurações de segurança
define('SECURITY_SALT', 'mundial2026_secure_salt_' . bin2hex(openssl_random_pseudo_bytes(16)));
define('SESSION_TIMEOUT', 3600); // 1 hora
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOGIN_LOCKOUT_TIME', 900); // 15 minutos

// Configurações de performance
define('QUERY_TIMEOUT', 30); // segundos
define('MAX_QUERY_RESULTS', 1000);
define('ENABLE_QUERY_LOG', false);

// Configurações de desenvolvimento
define('APP_ENV', getenv('APP_ENV') ?: 'production');
define('APP_DEBUG', filter_var(getenv('APP_DEBUG'), FILTER_VALIDATE_BOOLEAN));

// Error reporting baseado no ambiente
if (APP_ENV === 'development') {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_STRICT);
    ini_set('display_errors', 0);
    ini_set('log_errors', 1);
    ini_set('error_log', LOG_PATH . 'php_errors.log');
}

// Configurações de timezone
date_default_timezone_set('America/Sao_Paulo');

// Configurações de locale
setlocale(LC_ALL, 'pt_BR.UTF-8', 'pt_BR.utf8', 'portuguese');

// Constantes do sistema
define('APP_NAME', 'Mundial 2026');
define('APP_VERSION', '1.0.0');
define('APP_URL', 'http://localhost/mundial2026');
define('ADMIN_URL', APP_URL . '/admin');

// Paths do sistema
define('ROOT_PATH', dirname(__DIR__));
define('DATA_PATH', ROOT_PATH . '/data');
define('UPLOAD_PATH', ROOT_PATH . '/uploads');
define('CACHE_PATH', ROOT_PATH . '/backend/cache');
define('LOGS_PATH', ROOT_PATH . '/logs');

// Criar diretórios necessários
$requiredDirs = [
    UPLOAD_PATH,
    CACHE_PATH,
    LOGS_PATH,
    BACKUP_PATH,
    UPLOAD_PATH . '/teams',
    UPLOAD_PATH . '/players',
    UPLOAD_PATH . '/news',
    UPLOAD_PATH . '/stadiums',
    UPLOAD_PATH . '/general'
];

foreach ($requiredDirs as $dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
}

// Função de debug
function debug($var, $label = 'DEBUG') {
    if (APP_DEBUG) {
        echo "<pre style='background: #f0f0f0; padding: 10px; margin: 10px; border: 1px solid #ccc;'>";
        echo "<strong>{$label}:</strong>" . PHP_EOL;
        print_r($var);
        echo "</pre>";
    }
}

// Função para log
function systemLog($message, $level = 'INFO') {
    $logFile = LOGS_PATH . 'system.log';
    $timestamp = date('Y-m-d H:i:s');
    $logMessage = "[{$timestamp}] [{$level}] {$message}" . PHP_EOL;
    
    file_put_contents($logFile, $logMessage, FILE_APPEND | LOCK_EX);
    
    // Em desenvolvimento, também exibir
    if (APP_DEBUG) {
        echo "[{$level}] {$message}" . PHP_EOL;
    }
}

// Verificar se estamos usando MySQL
if (USE_DATABASE) {
    systemLog("Modo MySQL ativado", 'INFO');
} else {
    systemLog("Usando modo JSON (sem banco de dados)", 'INFO');
}

// Informações do sistema para debug
if (APP_DEBUG && isset($_GET['debug'])) {
    echo "<h2>Informações do Sistema</h2>";
    echo "<p><strong>App Name:</strong> " . APP_NAME . "</p>";
    echo "<p><strong>Version:</strong> " . APP_VERSION . "</p>";
    echo "<p><strong>Environment:</strong> " . APP_ENV . "</p>";
    echo "<p><strong>Database:</strong> " . (USE_DATABASE ? 'MySQL' : 'JSON') . "</p>";
    
    if (USE_DATABASE) {
        $dbInfo = getDatabaseInfo();
        echo "<p><strong>MySQL Version:</strong> " . $dbInfo['version'] . "</p>";
        echo "<p><strong>Database Charset:</strong> " . $dbInfo['charset'] . "</p>";
        echo "<p><strong>Tables:</strong> " . $dbInfo['table_count'] . "</p>";
    }
    
    echo "<h3>Paths</h3>";
    echo "<p><strong>Root:</strong> " . ROOT_PATH . "</p>";
    echo "<p><strong>Data:</strong> " . DATA_PATH . "</p>";
    echo "<p><strong>Upload:</strong> " . UPLOAD_PATH . "</p>";
    echo "<p><strong>Cache:</strong> " . CACHE_PATH . "</p>";
    echo "<p><strong>Logs:</strong> " . LOGS_PATH . "</p>";
    
    exit;
}
?>
