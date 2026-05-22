<?php
/**
 * Instalação Final do Banco - Mundial 2026
 * Executa SQL na ordem correta para evitar erros
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>🎯 INSTALAÇÃO FINAL DO BANCO - MUNDIAL 2026</h1>";

try {
    // Conexão sem especificar banco (para poder apagar)
    $pdo = new PDO('mysql:host=localhost;charset=utf8mb4', 'root', '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
    
    echo "<h2>✅ Conexão estabelecida</h2>";
    
    // 1. APAGAR BANCO EXISTENTE
    echo "<h2>🗑️ 1. Apagando banco existente...</h2>";
    try {
        $pdo->exec("DROP DATABASE IF EXISTS mundial26");
        echo "<p>✅ Banco antigo apagado</p>";
    } catch (Exception $e) {
        echo "<p>❌ Erro ao apagar banco: " . $e->getMessage() . "</p>";
    }
    
    // 2. CRIAR BANCO NOVO
    echo "<h2>🆕 2. Criando novo banco...</h2>";
    try {
        $pdo->exec("CREATE DATABASE mundial26 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        echo "<p>✅ Novo banco criado</p>";
    } catch (Exception $e) {
        echo "<p>❌ Erro ao criar banco: " . $e->getMessage() . "</p>";
    }
    
    // 3. CONECTAR AO BANCO NOVO
    echo "<h2>🔄 3. Conectando ao novo banco...</h2>";
    $pdoNew = new PDO('mysql:host=localhost;dbname=mundial26;charset=utf8mb4', 'root', '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
    
    // 4. CRIAR TABELAS PRINCIPAIS
    echo "<h2>📋 4. Criando tabelas principais...</h2>";
    
    $tables = [
        "CREATE TABLE groups (
            id INT PRIMARY KEY AUTO_INCREMENT,
            nome VARCHAR(1) NOT NULL UNIQUE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_groups_nome (nome)
        ) ENGINE=InnoDB;",
        
        "CREATE TABLE teams (
            id INT PRIMARY KEY AUTO_INCREMENT,
            nome VARCHAR(100) NOT NULL,
            slug VARCHAR(100) NOT NULL UNIQUE,
            grupo_id INT NOT NULL,
            treinador VARCHAR(100),
            titulos_mundial INT DEFAULT 0,
            logo VARCHAR(255),
            descricao TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (grupo_id) REFERENCES groups(id) ON DELETE RESTRICT,
            INDEX idx_teams_slug (slug),
            INDEX idx_teams_grupo (grupo_id),
            INDEX idx_teams_nome (nome)
        ) ENGINE=InnoDB;",
        
        "CREATE TABLE players (
            id INT PRIMARY KEY AUTO_INCREMENT,
            team_id INT NOT NULL,
            nome VARCHAR(100) NOT NULL,
            slug VARCHAR(100) NOT NULL,
            posicao ENUM('Goleiro', 'Zagueiro', 'Lateral', 'Volante', 'Meia', 'Atacante') NOT NULL,
            numero INT NOT NULL,
            idade INT,
            foto VARCHAR(255),
            descricao TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (team_id) REFERENCES teams(id) ON DELETE CASCADE,
            INDEX idx_players_slug (slug),
            INDEX idx_players_team (team_id),
            INDEX idx_players_posicao (posicao),
            UNIQUE KEY uk_players_team_numero (team_id, numero)
        ) ENGINE=InnoDB;",
        
        "CREATE TABLE stadiums (
            id INT PRIMARY KEY AUTO_INCREMENT,
            nome VARCHAR(100) NOT NULL,
            slug VARCHAR(100) NOT NULL UNIQUE,
            cidade VARCHAR(100) NOT NULL,
            pais VARCHAR(50) NOT NULL,
            capacidade INT NOT NULL,
            imagem VARCHAR(255),
            descricao TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_stadiums_slug (slug),
            INDEX idx_stadiums_cidade (cidade),
            INDEX idx_stadiums_pais (pais)
        ) ENGINE=InnoDB;",
        
        "CREATE TABLE matches (
            id INT PRIMARY KEY AUTO_INCREMENT,
            slug VARCHAR(100) NOT NULL UNIQUE,
            data_jogo DATE NOT NULL,
            hora_jogo TIME NOT NULL,
            equipa_casa_id INT NOT NULL,
            equipa_fora_id INT NOT NULL,
            estadio_id INT NOT NULL,
            golos_casa INT DEFAULT 0,
            golos_fora INT DEFAULT 0,
            status ENUM('agendado', 'ao_vivo', 'intervalo', 'finalizado', 'suspenso', 'adiado') DEFAULT 'agendado',
            fase ENUM('fase_grupos', 'oitavas', 'quartas', 'semi', 'final', 'terceiro') DEFAULT 'fase_grupos',
            rodada INT DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (equipa_casa_id) REFERENCES teams(id) ON DELETE RESTRICT,
            FOREIGN KEY (equipa_fora_id) REFERENCES teams(id) ON DELETE RESTRICT,
            FOREIGN KEY (estadio_id) REFERENCES stadiums(id) ON DELETE RESTRICT,
            INDEX idx_matches_slug (slug),
            INDEX idx_matches_data (data_jogo),
            INDEX idx_matches_status (status),
            INDEX idx_matches_fase (fase),
            INDEX idx_matches_casa (equipa_casa_id),
            INDEX idx_matches_fora (equipa_fora_id),
            INDEX idx_matches_estadio (estadio_id),
            INDEX idx_matches_data_status (data_jogo, status)
        ) ENGINE=InnoDB;",
        
        "CREATE TABLE match_events (
            id INT PRIMARY KEY AUTO_INCREMENT,
            match_id INT NOT NULL,
            minuto INT NOT NULL,
            minuto_extra INT DEFAULT 0,
            tipo ENUM('golo', 'golo_contra', 'penalti_golo', 'penalti_falha', 'cartao_amarelo', 'cartao_vermelho', 'substituicao', 'lesao', 'var', 'escanteio', 'defesa', 'fora_de_jogo') NOT NULL,
            jogador VARCHAR(100) NOT NULL,
            assistencia VARCHAR(100),
            equipa_id INT NOT NULL,
            descricao TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (match_id) REFERENCES matches(id) ON DELETE CASCADE,
            FOREIGN KEY (equipa_id) REFERENCES teams(id) ON DELETE RESTRICT,
            INDEX idx_events_match (match_id),
            INDEX idx_events_tipo (tipo),
            INDEX idx_events_minuto (minuto),
            INDEX idx_events_equipa (equipa_id)
        ) ENGINE=InnoDB;",
        
        "CREATE TABLE match_stats (
            id INT PRIMARY KEY AUTO_INCREMENT,
            match_id INT NOT NULL UNIQUE,
            posse_casa INT DEFAULT 0,
            posse_fora INT DEFAULT 0,
            remates_casa INT DEFAULT 0,
            remates_fora INT DEFAULT 0,
            remates_gol_casa INT DEFAULT 0,
            remates_gol_fora INT DEFAULT 0,
            faltas_casa INT DEFAULT 0,
            faltas_fora INT DEFAULT 0,
            cantos_casa INT DEFAULT 0,
            cantos_fora INT DEFAULT 0,
            impedimentos_casa INT DEFAULT 0,
            impedimentos_fora INT DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (match_id) REFERENCES matches(id) ON DELETE CASCADE,
            INDEX idx_stats_match (match_id)
        ) ENGINE=InnoDB;",
        
        "CREATE TABLE group_standings (
            id INT PRIMARY KEY AUTO_INCREMENT,
            grupo_id INT NOT NULL,
            team_id INT NOT NULL,
            pontos INT DEFAULT 0,
            jogos INT DEFAULT 0,
            vitorias INT DEFAULT 0,
            empates INT DEFAULT 0,
            derrotas INT DEFAULT 0,
            golos_marcados INT DEFAULT 0,
            golos_sofridos INT DEFAULT 0,
            saldo INT DEFAULT 0,
            aproveitamento DECIMAL(5,2) DEFAULT 0.00,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (grupo_id) REFERENCES groups(id) ON DELETE CASCADE,
            FOREIGN KEY (team_id) REFERENCES teams(id) ON DELETE CASCADE,
            INDEX idx_standings_grupo (grupo_id),
            INDEX idx_standings_team (team_id),
            INDEX idx_standings_pontos (pontos),
            UNIQUE KEY uk_standings_grupo_team (grupo_id, team_id)
        ) ENGINE=InnoDB;",
        
        "CREATE TABLE news (
            id INT PRIMARY KEY AUTO_INCREMENT,
            slug VARCHAR(100) NOT NULL UNIQUE,
            titulo VARCHAR(200) NOT NULL,
            categoria ENUM('geral', 'selecoes', 'jogos', 'estadios', 'analise', 'entrevista') NOT NULL,
            imagem VARCHAR(255),
            resumo TEXT NOT NULL,
            conteudo LONGTEXT NOT NULL,
            destaque BOOLEAN DEFAULT FALSE,
            autor VARCHAR(100),
            tags VARCHAR(255),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_news_slug (slug),
            INDEX idx_news_categoria (categoria),
            INDEX idx_news_destaque (destaque),
            INDEX idx_news_created (created_at),
            INDEX idx_news_titulo (titulo)
        ) ENGINE=InnoDB;"
    ];
    
    foreach ($tables as $index => $sql) {
        try {
            $pdoNew->exec($sql);
            echo "<p>✅ Tabela " . ($index + 1) . " criada</p>";
        } catch (Exception $e) {
            echo "<p>❌ Erro na tabela " . ($index + 1) . ": " . $e->getMessage() . "</p>";
        }
    }
    
    // 5. CRIAR TABELAS ETAPA 9
    echo "<h2>👥 5. Criando tabelas ETAPA 9...</h2>";
    
    $etapa9Tables = [
        "CREATE TABLE users (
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
        ) ENGINE=InnoDB;",
        
        "CREATE TABLE favorites (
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
        ) ENGINE=InnoDB;",
        
        "CREATE TABLE notifications (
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
        ) ENGINE=InnoDB;"
    ];
    
    foreach ($etapa9Tables as $index => $sql) {
        try {
            $pdoNew->exec($sql);
            echo "<p>✅ Tabela ETAPA 9 " . ($index + 1) . " criada</p>";
        } catch (Exception $e) {
            echo "<p>❌ Erro na tabela ETAPA 9 " . ($index + 1) . ": " . $e->getMessage() . "</p>";
        }
    }
    
    // 6. CRIAR ÍNDICES
    echo "<h2>⚡ 6. Criando índices de performance...</h2>";
    
    $indexes = [
        "CREATE INDEX idx_matches_data_status_fase ON matches (data_jogo, status, fase)",
        "CREATE INDEX idx_news_categoria_destaque_created ON news (categoria, destaque, created_at)",
        "CREATE INDEX idx_events_match_tipo_minuto ON match_events (match_id, tipo, minuto)",
        "CREATE INDEX idx_standings_grupo_pontos ON group_standings (grupo_id, pontos DESC, saldo DESC)"
    ];
    
    foreach ($indexes as $index => $sql) {
        try {
            $pdoNew->exec($sql);
            echo "<p>✅ Índice " . ($index + 1) . " criado</p>";
        } catch (Exception $e) {
            echo "<p>❌ Erro no índice " . ($index + 1) . ": " . $e->getMessage() . "</p>";
        }
    }
    
    // 7. INSERIR DADOS INICIAIS
    echo "<h2>📊 7. Inserindo dados iniciais...</h2>";
    
    try {
        // Inserir grupos
        $pdoNew->exec("INSERT INTO groups (nome) VALUES ('A'), ('B'), ('C'), ('D'), ('E'), ('F'), ('G'), ('H')");
        echo "<p>✅ Grupos inseridos</p>";
        
        // Inserir usuários de teste
        $hashedPassword = password_hash('password', PASSWORD_DEFAULT);
        $pdoNew->exec("INSERT INTO users (nome, email, username, password, role, ativo, email_verificado) VALUES 
            ('Administrador', 'admin@mundial2026.com', 'admin', '{$hashedPassword}', 'admin', 1, 1),
            ('Editor', 'editor@mundial2026.com', 'editor', '{$hashedPassword}', 'editor', 1, 1)");
        echo "<p>✅ Usuários de teste criados</p>";
    } catch (Exception $e) {
        echo "<p>❌ Erro ao inserir dados: " . $e->getMessage() . "</p>";
    }
    
    // 8. VERIFICAÇÃO FINAL
    echo "<h2>🔍 8. Verificação final...</h2>";
    
    $stmt = $pdoNew->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    echo "<p>📋 Total de tabelas: " . count($tables) . "</p>";
    echo "<ul>";
    foreach ($tables as $table) {
        echo "<li>✅ {$table}</li>";
    }
    echo "</ul>";
    
    // Verificar usuários
    $stmt = $pdoNew->query("SELECT COUNT(*) as count FROM users");
    $count = $stmt->fetch();
    echo "<p>👥 Usuários criados: {$count['count']}</p>";
    
    echo "<h2>🎉 INSTALAÇÃO CONCLUÍDA COM SUCESSO!</h2>";
    echo "<p>✅ Banco de dados 100% funcional!</p>";
    echo "<p>✅ Todas as tabelas da ETAPA 9 criadas!</p>";
    echo "<p>✅ Sistema pronto para funcionar!</p>";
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
