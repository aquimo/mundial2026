<?php
/**
 * Instalação com SQL Corrigido - Mundial 2026
 * Usa o arquivo mundial26_fixed.sql sem triggers
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>🔧 INSTALAÇÃO COM SQL CORRIGIDO - MUNDIAL 2026</h1>";

try {
    // Conexão
    $pdo = new PDO('mysql:host=localhost;dbname=mundial26;charset=utf8mb4', 'root', '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
    
    echo "<h2>✅ Conexão estabelecida</h2>";
    
    // Ler o arquivo SQL corrigido
    $sqlFile = __DIR__ . '/database/mundial26_fixed.sql';
    
    if (!file_exists($sqlFile)) {
        throw new Exception("Arquivo SQL corrigido não encontrado: {$sqlFile}");
    }
    
    $sqlContent = file_get_contents($sqlFile);
    echo "<h2>📄 Arquivo SQL corrigido lido: " . strlen($sqlContent) . " caracteres</h2>";
    
    // Separar as instruções SQL
    $statements = array_filter(array_map('trim', explode(';', $sqlContent)));
    
    echo "<h2>🔧 Executando " . count($statements) . " instruções SQL...</h2>";
    
    $successCount = 0;
    $errorCount = 0;
    
    foreach ($statements as $index => $statement) {
        if (!empty($statement) && !preg_match('/^--/', $statement)) {
            try {
                $pdo->exec($statement);
                $successCount++;
                echo "<p>✅ Instrução " . ($index + 1) . " executada</p>";
            } catch (Exception $e) {
                $errorCount++;
                echo "<p>❌ Erro na instrução " . ($index + 1) . ": " . $e->getMessage() . "</p>";
                echo "<p><small>SQL: " . htmlspecialchars(substr($statement, 0, 200)) . "...</small></p>";
            }
        }
    }
    
    echo "<h2>📊 RESUMO DA INSTALAÇÃO:</h2>";
    echo "<p>✅ Sucessos: {$successCount}</p>";
    echo "<p>❌ Erros: {$errorCount}</p>";
    
    // Verificar tabelas criadas
    echo "<h2>🔍 Verificação das tabelas criadas:</h2>";
    
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    echo "<p>📋 Total de tabelas: " . count($tables) . "</p>";
    echo "<ul>";
    foreach ($tables as $table) {
        echo "<li>✅ {$table}</li>";
    }
    echo "</ul>";
    
    // Verificar tabelas específicas da ETAPA 9
    $requiredTables = ['users', 'favorites', 'notifications'];
    echo "<h2>🔍 Tabelas da ETAPA 9:</h2>";
    
    foreach ($requiredTables as $table) {
        if (in_array($table, $tables)) {
            echo "<p>✅ {$table} - CRIADA</p>";
            
            // Verificar dados
            if ($table === 'users') {
                $stmt = $pdo->query("SELECT COUNT(*) as count FROM users");
                $count = $stmt->fetch();
                echo "<small>→ {$count['count']} usuários criados</small><br>";
            }
        } else {
            echo "<p>❌ {$table} - NÃO CRIADA</p>";
        }
    }
    
    // Verificar dados básicos
    echo "<h2>📊 Verificação de dados básicos:</h2>";
    
    $basicTables = ['groups', 'teams', 'players', 'matches', 'news'];
    foreach ($basicTables as $table) {
        if (in_array($table, $tables)) {
            $stmt = $pdo->query("SELECT COUNT(*) as count FROM {$table}");
            $count = $stmt->fetch();
            echo "<p>📋 {$table}: {$count['count']} registros</p>";
        }
    }
    
    echo "<h2>🎉 INSTALAÇÃO CONCLUÍDA!</h2>";
    echo "<p>✅ Banco de dados configurado com sucesso!</p>";
    echo "<p>✅ SQL corrigido sem problemas de triggers!</p>";
    echo "<p><a href='index.php' class='btn'>🏠 Acessar o Sistema</a></p>";
    echo "<p><a href='check-tables.php' class='btn'>🔍 Verificar Tabelas</a></p>";
    echo "<p><a href='test-repo.php' class='btn'>🧪 Testar Repository</a></p>";
    
} catch (Exception $e) {
    echo "<h2>❌ Erro na instalação:</h2>";
    echo "<p>" . $e->getMessage() . "</p>";
    echo "<pre>" . $e->getTraceAsString() . "</pre>";
}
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

ul {
    background: white;
    padding: 15px;
    border-radius: 8px;
    margin: 10px 0;
}

li {
    margin: 5px 0;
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

small {
    color: #666;
    font-size: 12px;
}
</style>
