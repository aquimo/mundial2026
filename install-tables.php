<?php
/**
 * Instalar Tabelas da ETAPA 9 - Mundial 2026
 * Script para criar as tabelas necessárias
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>🔧 INSTALAÇÃO DE TABELAS - MUNDIAL 2026</h1>";

try {
    // Conexão
    $pdo = new PDO('mysql:host=localhost;dbname=mundial26;charset=utf8mb4', 'root', '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
    
    echo "<h2>✅ Conexão estabelecida</h2>";
    
    // SQL das tabelas da ETAPA 9
    $sql_etapa9 = "
    -- Tabela de Usuários (expandida para ETAPA 9)
    CREATE TABLE IF NOT EXISTS users (
        id INT PRIMARY KEY AUTO_INCREMENT,
        nome VARCHAR(100) NOT NULL,
        email VARCHAR(100) NOT NULL UNIQUE,
        username VARCHAR(50) UNIQUE,
        password VARCHAR(255) NOT NULL,
        role ENUM('admin', 'editor', 'user') DEFAULT 'user',
        avatar VARCHAR(255),
        pais VARCHAR(50),
        idioma VARCHAR(10) DEFAULT 'pt',
        bio TEXT,
        notificacoes_ativas BOOLEAN DEFAULT TRUE,
        ativo BOOLEAN DEFAULT TRUE,
        email_verificado BOOLEAN DEFAULT FALSE,
        token_verificacao VARCHAR(255),
        token_recuperacao VARCHAR(255),
        token_expiracao TIMESTAMP NULL,
        ultimo_login TIMESTAMP NULL,
        ip_registro VARCHAR(45),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_users_email (email),
        INDEX idx_users_username (username),
        INDEX idx_users_role (role),
        INDEX idx_users_ativo (ativo),
        INDEX idx_users_pais (pais),
        INDEX idx_users_token_verificacao (token_verificacao)
    ) ENGINE=InnoDB;
    
    -- Tabela de Favoritos
    CREATE TABLE IF NOT EXISTS favorites (
        id INT PRIMARY KEY AUTO_INCREMENT,
        user_id INT NOT NULL,
        tipo ENUM('team', 'match', 'news', 'player', 'stadium') NOT NULL,
        referencia_id INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        INDEX idx_favorites_user (user_id),
        INDEX idx_favorites_tipo (tipo),
        INDEX idx_favorites_referencia (referencia_id),
        UNIQUE KEY uk_favorites_user_tipo_ref (user_id, tipo, referencia_id)
    ) ENGINE=InnoDB;
    
    -- Tabela de Notificações
    CREATE TABLE IF NOT EXISTS notifications (
        id INT PRIMARY KEY AUTO_INCREMENT,
        user_id INT NOT NULL,
        tipo ENUM('match_started', 'goal', 'red_card', 'match_ended', 'news', 'favorite_team_next_match') NOT NULL,
        titulo VARCHAR(255) NOT NULL,
        mensagem TEXT NOT NULL,
        dados JSON,
        lida BOOLEAN DEFAULT FALSE,
        push_enviada BOOLEAN DEFAULT FALSE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        INDEX idx_notifications_user (user_id),
        INDEX idx_notifications_tipo (tipo),
        INDEX idx_notifications_lida (lida),
        INDEX idx_notifications_created (created_at)
    ) ENGINE=InnoDB;
    ";
    
    // Executar SQL
    echo "<h2>🔧 Executando SQL das tabelas da ETAPA 9...</h2>";
    
    $statements = array_filter(array_map('trim', explode(';', $sql_etapa9)));
    
    foreach ($statements as $statement) {
        if (!empty($statement)) {
            try {
                $pdo->exec($statement);
                echo "<p>✅ SQL executado com sucesso</p>";
            } catch (Exception $e) {
                echo "<p>❌ Erro no SQL: " . $e->getMessage() . "</p>";
                echo "<p><small>SQL: " . htmlspecialchars($statement) . "</small></p>";
            }
        }
    }
    
    // Verificar tabelas criadas
    echo "<h2>🔍 Verificação das tabelas criadas:</h2>";
    
    $requiredTables = ['users', 'favorites', 'notifications'];
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    foreach ($requiredTables as $table) {
        if (in_array($table, $tables)) {
            echo "<p>✅ {$table} - CRIADA COM SUCESSO</p>";
            
            // Inserir dados de teste
            if ($table === 'users') {
                $pdo->exec("INSERT IGNORE INTO users (nome, email, username, password, role) VALUES 
                    ('Administrador', 'admin@mundial2026.com', 'admin', '\$2y\$10\$vI8sQKTYaXASm/u1vKxRweJAye/ru9Infc', 'admin'),
                    ('Editor', 'editor@mundial2026.com', 'editor', '\$2y\$10\$vI8sQKTYaXASm/u1vKxRweJAye/ru9Infc', 'editor')");
                echo "<small>→ Usuários de teste inseridos</small><br>";
            }
        } else {
            echo "<p>❌ {$table} - FALHOU AO CRIAR</p>";
        }
    }
    
    echo "<h2>🎉 INSTALAÇÃO CONCLUÍDA!</h2>";
    echo "<p>✅ Tabelas da ETAPA 9 criadas com sucesso!</p>";
    echo "<p><a href='index.php' class='btn'>🏠 Acessar o Sistema</a></p>";
    
} catch (Exception $e) {
    echo "<h2>❌ Erro na instalação:</h2>";
    echo "<p>" . $e->getMessage() . "</p>";
    echo "<pre>" . $e->getTraceAsString() . "</pre>";
}
?>

<style>
body {
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    max-width: 800px;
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
    background: #3498db;
    color: white;
    text-decoration: none;
    border-radius: 6px;
    font-weight: 500;
    margin-top: 20px;
}

.btn:hover {
    background: #2980b9;
}

small {
    color: #666;
    font-size: 12px;
}
</style>
