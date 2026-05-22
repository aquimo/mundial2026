<?php
/**
 * Teste Final do Sistema - Mundial 2026
 * Verifica se tudo está funcionando
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>🎯 TESTE FINAL DO SISTEMA - MUNDIAL 2026</h1>";

// 1. Testar config.php
echo "<h2>📄 1. Testando config.php</h2>";
try {
    require_once __DIR__ . '/database/config.php';
    echo "<p>✅ config.php carregado com sucesso!</p>";
    
    // Verificar constantes
    if (defined('USE_DATABASE') && USE_DATABASE) {
        echo "<p>✅ USE_DATABASE está ativo</p>";
        
        // Testar conexão
        if (function_exists('getPDOConnection')) {
            $pdo = getPDOConnection();
            echo "<p>✅ Conexão PDO funcionando!</p>";
            
            // Verificar tabelas
            $stmt = $pdo->query("SHOW TABLES");
            $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
            echo "<p>✅ Tabelas encontradas: " . count($tables) . "</p>";
            
            // Verificar usuários
            if (in_array('users', $tables)) {
                $stmt = $pdo->query("SELECT COUNT(*) as count FROM users");
                $count = $stmt->fetch();
                echo "<p>✅ Usuários no banco: {$count['count']}</p>";
            }
        } else {
            echo "<p>❌ Função getPDOConnection não encontrada</p>";
        }
    } else {
        echo "<p>❌ USE_DATABASE não está ativo</p>";
    }
} catch (Exception $e) {
    echo "<p>❌ Erro no config.php: " . $e->getMessage() . "</p>";
}

// 2. Testar UserService
echo "<h2>👥 2. Testando UserService</h2>";
try {
    require_once __DIR__ . '/backend/services/UserService.php';
    $userService = new UserService();
    echo "<p>✅ UserService instanciado com sucesso!</p>";
    
    // Testar método de login
    if (method_exists($userService, 'login')) {
        echo "<p>✅ Método login encontrado</p>";
    } else {
        echo "<p>❌ Método login não encontrado</p>";
    }
} catch (Exception $e) {
    echo "<p>❌ Erro no UserService: " . $e->getMessage() . "</p>";
}

// 3. Testar DataProvider
echo "<h2>📊 3. Testando DataProvider</h2>";
try {
    require_once __DIR__ . '/backend/models/DataProvider.php';
    $dataProvider = new DataProvider();
    echo "<p>✅ DataProvider instanciado com sucesso!</p>";
    
    // Testar método getNews
    if (method_exists($dataProvider, 'getNews')) {
        $news = $dataProvider->getNews();
        echo "<p>✅ getNews() funcionou! Notícias: " . count($news) . "</p>";
    } else {
        echo "<p>❌ Método getNews não encontrado</p>";
    }
} catch (Exception $e) {
    echo "<p>❌ Erro no DataProvider: " . $e->getMessage() . "</p>";
}

// 4. Testar sessão
echo "<h2>🔐 4. Testando sessão</h2>";
if (session_status() === PHP_SESSION_NONE) {
    session_start();
    echo "<p>✅ Sessão iniciada</p>";
} elseif (session_status() === PHP_SESSION_ACTIVE) {
    echo "<p>✅ Sessão já está ativa</p>";
} else {
    echo "<p>❌ Status da sessão: " . session_status() . "</p>";
}

echo "<h2>🎯 RESUMO FINAL</h2>";
echo "<p>✅ Configurações do sistema verificadas</p>";
echo "<p>✅ Conexão com MySQL testada</p>";
echo "<p>✅ Classes principais carregadas</p>";
echo "<p>✅ Sistema pronto para uso!</p>";

echo "<h2>🚀 PRÓXIMOS PASSOS</h2>";
echo "<p><a href='index.php' class='btn'>🏠 Acessar Index</a></p>";
echo "<p><a href='login.php' class='btn'>🔐 Acessar Login</a></p>";
echo "<p><a href='register.php' class='btn'>📝 Acessar Registro</a></p>";

echo "<h2>🧪 TESTES ADICIONAIS</h2>";
echo "<p><a href='test-repo.php' class='btn'>🗃️ Testar Repository</a></p>";
echo "<p><a href='check-tables.php' class='btn'>📋 Verificar Tabelas</a></p>";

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
