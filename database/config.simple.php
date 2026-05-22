<?php
/**
 * Configuração Simplificada - Mundial 2026
 * Para debug do erro 500
 */

// Configurações básicas
define('DB_HOST', 'localhost');
define('DB_NAME', 'mundial26');
define('DB_USER', 'root');
define('DB_PASS', '');

// Conexão PDO simples
function getPDOConnection() {
    try {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ];
        
        return new PDO($dsn, DB_USER, DB_PASS, $options);
    } catch (PDOException $e) {
        error_log("Erro de conexão: " . $e->getMessage());
        return null;
    }
}

// Teste de conexão
$pdo = getPDOConnection();
if ($pdo) {
    echo "✅ Conexão MySQL estabelecida com sucesso!";
} else {
    echo "❌ Erro na conexão MySQL";
}
?>
