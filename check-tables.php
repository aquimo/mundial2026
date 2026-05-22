<?php
/**
 * Verificar Tabelas do Banco - Mundial 2026
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>🗃️ VERIFICAÇÃO DE TABELAS - MUNDIAL 2026</h1>";

try {
    // Conexão direta
    $pdo = new PDO('mysql:host=localhost;dbname=mundial26;charset=utf8mb4', 'root', '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
    
    echo "<h2>✅ Conexão estabelecida com sucesso</h2>";
    
    // Verificar se o banco existe
    $stmt = $pdo->query("SELECT DATABASE()");
    $db = $stmt->fetch();
    echo "<p>📊 Banco de dados: " . $db['DATABASE()'] . "</p>";
    
    // Listar todas as tabelas
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    echo "<h2>📋 Tabelas encontradas (" . count($tables) . "):</h2>";
    echo "<ul>";
    foreach ($tables as $table) {
        echo "<li>✅ {$table}</li>";
    }
    echo "</ul>";
    
    // Verificar tabelas específicas da ETAPA 9
    $requiredTables = ['users', 'favorites', 'notifications'];
    echo "<h2>🔍 Verificação das tabelas da ETAPA 9:</h2>";
    
    foreach ($requiredTables as $table) {
        if (in_array($table, $tables)) {
            echo "<p>✅ {$table} - EXISTE</p>";
            
            // Verificar estrutura
            $stmt = $pdo->query("DESCRIBE {$table}");
            $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
            echo "<small>Colunas: " . implode(', ', $columns) . "</small><br>";
        } else {
            echo "<p>❌ {$table} - NÃO EXISTE</p>";
        }
    }
    
    // Verificar se há dados nas tabelas
    echo "<h2>📊 Verificação de dados:</h2>";
    
    if (in_array('users', $tables)) {
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM users");
        $count = $stmt->fetch();
        echo "<p>👥 Usuários: " . $count['count'] . "</p>";
    }
    
    if (in_array('teams', $tables)) {
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM teams");
        $count = $stmt->fetch();
        echo "<p>⚽ Times: " . $count['count'] . "</p>";
    }
    
    if (in_array('matches', $tables)) {
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM matches");
        $count = $stmt->fetch();
        echo "<p>🏟 Jogos: " . $count['count'] . "</p>";
    }
    
    if (in_array('news', $tables)) {
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM news");
        $count = $stmt->fetch();
        echo "<p>📰 Notícias: " . $count['count'] . "</p>";
    }
    
} catch (Exception $e) {
    echo "<h2>❌ Erro na conexão:</h2>";
    echo "<p>" . $e->getMessage() . "</p>";
    echo "<pre>" . $e->getTraceAsString() . "</pre>";
}

echo "<hr>";
echo "<p><a href='mundial26.sql'>📄 Ver arquivo SQL</a></p>";
echo "<p><a href='index.php'>🏠 Testar sistema</a></p>";
?>
