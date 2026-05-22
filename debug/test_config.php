<?php
/**
 * Teste do Config.php Após Correção
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>🔧 TESTE DO CONFIG.PHP APÓS CORREÇÃO</h1>";

try {
    echo "<h2>📄 Carregando config.php...</h2>";
    require_once __DIR__ . '/../database/config.php';
    
    echo "<p>✅ config.php carregado com sucesso!</p>";
    
    // Verificar constantes
    echo "<h2>📋 Constantes definidas:</h2>";
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Constante</th><th>Valor</th></tr>";
    
    $constants = ['USE_DATABASE', 'DB_HOST', 'DB_NAME', 'DB_USER', 'APP_NAME', 'APP_ENV'];
    foreach ($constants as $const) {
        if (defined($const)) {
            $value = constant($const);
            echo "<tr><td>{$const}</td><td>" . htmlspecialchars(var_export($value, true)) . "</td></tr>";
        } else {
            echo "<tr><td>{$const}</td><td style='color: red;'>❌ NÃO DEFINIDA</td></tr>";
        }
    }
    echo "</table>";
    
    // Testar conexão
    echo "<h2>🔌 Testando conexão MySQL...</h2>";
    if (function_exists('getPDOConnection')) {
        $pdo = getPDOConnection();
        echo "<p>✅ Conexão PDO funcionando!</p>";
        
        // Verificar tabelas
        $stmt = $pdo->query("SHOW TABLES");
        $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
        echo "<p>✅ Tabelas encontradas: " . count($tables) . "</p>";
        
        echo "<ul>";
        foreach ($tables as $table) {
            echo "<li>✅ {$table}</li>";
        }
        echo "</ul>";
    } else {
        echo "<p>❌ Função getPDOConnection não existe</p>";
    }
    
    echo "<h2>🎉 TESTE CONCLUÍDO COM SUCESSO!</h2>";
    echo "<p><a href='../index.php' class='btn'>🏠 Acessar Index</a></p>";
    echo "<p><a href='../login.php' class='btn'>🔐 Acessar Login</a></p>";
    
} catch (Exception $e) {
    echo "<h2>❌ Erro:</h2>";
    echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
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
</style>
