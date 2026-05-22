<?php
/**
 * Teste do Config.php - Mundial 2026
 * Verifica se o config.php carrega sem erros
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>📄 TESTE DO CONFIG.PHP - MUNDIAL 2026</h1>";

// Capturar qualquer erro
try {
    echo "<h2>🔧 Carregando config.php...</h2>";
    
    // Incluir o config.php
    require_once __DIR__ . '/database/config.php';
    
    echo "<p>✅ config.php carregado sem erros!</p>";
    
    // Verificar constantes importantes
    echo "<h2>📋 Constantes definidas:</h2>";
    $constants = [
        'USE_DATABASE' => 'Uso de Banco de Dados',
        'DB_HOST' => 'Host do Banco',
        'DB_NAME' => 'Nome do Banco',
        'DB_USER' => 'Usuário do Banco',
        'APP_NAME' => 'Nome da Aplicação',
        'APP_VERSION' => 'Versão',
        'APP_ENV' => 'Ambiente',
        'APP_DEBUG' => 'Debug Mode'
    ];
    
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>Constante</th><th>Descrição</th><th>Valor</th></tr>";
    
    foreach ($constants as $constant => $description) {
        if (defined($constant)) {
            $value = constant($constant);
            if ($constant === 'DB_PASS') {
                $value = empty($value) ? '(VAZIO)' : '***';
            }
            echo "<tr>";
            echo "<td><strong>{$constant}</strong></td>";
            echo "<td>{$description}</td>";
            echo "<td>" . htmlspecialchars(var_export($value, true)) . "</td>";
            echo "</tr>";
        } else {
            echo "<tr>";
            echo "<td><strong>{$constant}</strong></td>";
            echo "<td>{$description}</td>";
            echo "<td style='color: red;'>❌ NÃO DEFINIDA</td>";
            echo "</tr>";
        }
    }
    echo "</table>";
    
    // Testar função de conexão
    echo "<h2>🔌 Testando função getPDOConnection()</h2>";
    if (function_exists('getPDOConnection')) {
        echo "<p>✅ Função getPDOConnection() existe</p>";
        
        try {
            $pdo = getPDOConnection();
            echo "<p>✅ getPDOConnection() funcionou!</p>";
            
            // Testar query simples
            $stmt = $pdo->query("SELECT VERSION() as version");
            $result = $stmt->fetch();
            echo "<p>📊 MySQL Version: " . htmlspecialchars($result['version']) . "</p>";
            
            // Testar se as tabelas existem
            $stmt = $pdo->query("SHOW TABLES");
            $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
            echo "<p>📋 Tabelas encontradas: " . count($tables) . "</p>";
            
        } catch (Exception $e) {
            echo "<p>❌ Erro em getPDOConnection(): " . htmlspecialchars($e->getMessage()) . "</p>";
        }
    } else {
        echo "<p>❌ Função getPDOConnection() não existe</p>";
    }
    
    // Testar função de teste de conexão
    echo "<h2>🧪 Testando função testDatabaseConnection()</h2>";
    if (function_exists('testDatabaseConnection')) {
        $result = testDatabaseConnection();
        if ($result) {
            echo "<p>✅ testDatabaseConnection() retornou true</p>";
        } else {
            echo "<p>❌ testDatabaseConnection() retornou false</p>";
        }
    } else {
        echo "<p>❌ Função testDatabaseConnection() não existe</p>";
    }
    
    echo "<h2>🎉 TESTE CONCLUÍDO!</h2>";
    echo "<p>✅ config.php está funcionando!</p>";
    
} catch (ParseError $e) {
    echo "<h2>❌ Erro de Parse no config.php:</h2>";
    echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p><strong>Arquivo:</strong> " . $e->getFile() . "</p>";
    echo "<p><strong>Linha:</strong> " . $e->getLine() . "</p>";
} catch (Error $e) {
    echo "<h2>❌ Erro Fatal no config.php:</h2>";
    echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p><strong>Arquivo:</strong> " . $e->getFile() . "</p>";
    echo "<p><strong>Linha:</strong> " . $e->getLine() . "</p>";
} catch (Exception $e) {
    echo "<h2>❌ Exceção no config.php:</h2>";
    echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p><strong>Arquivo:</strong> " . $e->getFile() . "</p>";
    echo "<p><strong>Linha:</strong> " . $e->getLine() . "</p>";
}

echo "<h2>🔗 PRÓXIMOS PASSOS</h2>";
echo "<p><a href='index.php' class='btn'>🏠 Testar Index</a></p>";
echo "<p><a href='login.php' class='btn'>🔐 Testar Login</a></p>";
echo "<p><a href='test-connection.php' class='btn'>🔍 Testar Conexão</a></p>";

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
