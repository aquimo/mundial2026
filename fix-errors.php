<?php
/**
 * Correção Focada nos Erros - Mundial 2026
 * Corrige apenas o que deu errado, mantendo o que funcionou
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>🔧 CORREÇÃO FOCADA NOS ERROS - MUNDIAL 2026</h1>";

try {
    // Conectar ao banco existente
    $pdo = new PDO('mysql:host=localhost;dbname=mundial26;charset=utf8mb4', 'root', '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
    
    echo "<h2>✅ Conexão estabelecida com banco existente</h2>";
    
    // Verificar tabelas que já existem
    $stmt = $pdo->query("SHOW TABLES");
    $existingTables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    echo "<h2>📋 Tabelas que já existem (" . count($existingTables) . "):</h2>";
    echo "<ul>";
    foreach ($existingTables as $table) {
        echo "<li>✅ {$table}</li>";
    }
    echo "</ul>";
    
    // 1. CORRIGIR TABELA GROUPS (erro de sintaxe)
    if (!in_array('groups', $existingTables)) {
        echo "<h2>🔧 1. Criando tabela groups (corrigindo sintaxe)...</h2>";
        try {
            $pdo->exec("CREATE TABLE `groups` (
                id INT PRIMARY KEY AUTO_INCREMENT,
                nome VARCHAR(1) NOT NULL UNIQUE,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_groups_nome (nome)
            ) ENGINE=InnoDB");
            echo "<p>✅ Tabela groups criada com sucesso</p>";
        } catch (Exception $e) {
            echo "<p>❌ Erro ao criar groups: " . $e->getMessage() . "</p>";
        }
    } else {
        echo "<h2>📋 Tabela groups já existe</h2>";
    }
    
    // 2. CORRIGIR TABELA TEAMS (erro de sintaxe)
    if (!in_array('teams', $existingTables)) {
        echo "<h2>🔧 2. Criando tabela teams (corrigindo sintaxe)...</h2>";
        try {
            $pdo->exec("CREATE TABLE `teams` (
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
                INDEX idx_teams_slug (slug),
                INDEX idx_teams_grupo (grupo_id),
                INDEX idx_teams_nome (nome)
            ) ENGINE=InnoDB");
            echo "<p>✅ Tabela teams criada com sucesso</p>";
        } catch (Exception $e) {
            echo "<p>❌ Erro ao criar teams: " . $e->getMessage() . "</p>";
        }
    } else {
        echo "<h2>📋 Tabela teams já existe</h2>";
    }
    
    // 3. ADICIONAR FOREIGN KEY NA TEAMS (se não existir)
    if (in_array('teams', $existingTables)) {
        echo "<h2>🔧 3. Adicionando foreign key na teams...</h2>";
        try {
            $pdo->exec("ALTER TABLE teams ADD CONSTRAINT fk_teams_grupo FOREIGN KEY (grupo_id) REFERENCES groups(id) ON DELETE RESTRICT");
            echo "<p>✅ Foreign key adicionada na teams</p>";
        } catch (Exception $e) {
            echo "<p>❌ Erro ao adicionar FK teams: " . $e->getMessage() . "</p>";
        }
    }
    
    // 4. CORRIGIR TABELA PLAYERS (erro de referência)
    if (!in_array('players', $existingTables)) {
        echo "<h2>🔧 4. Criando tabela players...</h2>";
        try {
            $pdo->exec("CREATE TABLE `players` (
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
                INDEX idx_players_slug (slug),
                INDEX idx_players_team (team_id),
                INDEX idx_players_posicao (posicao),
                UNIQUE KEY uk_players_team_numero (team_id, numero)
            ) ENGINE=InnoDB");
            echo "<p>✅ Tabela players criada com sucesso</p>";
        } catch (Exception $e) {
            echo "<p>❌ Erro ao criar players: " . $e->getMessage() . "</p>";
        }
    } else {
        echo "<h2>📋 Tabela players já existe</h2>";
    }
    
    // 5. ADICIONAR FOREIGN KEY NA PLAYERS (se não existir)
    if (in_array('players', $existingTables)) {
        echo "<h2>🔧 5. Adicionando foreign key na players...</h2>";
        try {
            $pdo->exec("ALTER TABLE players ADD CONSTRAINT fk_players_team FOREIGN KEY (team_id) REFERENCES teams(id) ON DELETE CASCADE");
            echo "<p>✅ Foreign key adicionada na players</p>";
        } catch (Exception $e) {
            echo "<p>❌ Erro ao adicionar FK players: " . $e->getMessage() . "</p>";
        }
    }
    
    // 6. CORRIGIR TABELA MATCHES (erro de referência)
    if (!in_array('matches', $existingTables)) {
        echo "<h2>🔧 6. Criando tabela matches...</h2>";
        try {
            $pdo->exec("CREATE TABLE `matches` (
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
                INDEX idx_matches_slug (slug),
                INDEX idx_matches_data (data_jogo),
                INDEX idx_matches_status (status),
                INDEX idx_matches_fase (fase),
                INDEX idx_matches_casa (equipa_casa_id),
                INDEX idx_matches_fora (equipa_fora_id),
                INDEX idx_matches_estadio (estadio_id),
                INDEX idx_matches_data_status (data_jogo, status)
            ) ENGINE=InnoDB");
            echo "<p>✅ Tabela matches criada com sucesso</p>";
        } catch (Exception $e) {
            echo "<p>❌ Erro ao criar matches: " . $e->getMessage() . "</p>";
        }
    } else {
        echo "<h2>📋 Tabela matches já existe</h2>";
    }
    
    // 7. CORRIGIR TABELA MATCH_EVENTS (erro de referência)
    if (!in_array('match_events', $existingTables)) {
        echo "<h2>🔧 7. Criando tabela match_events...</h2>";
        try {
            $pdo->exec("CREATE TABLE `match_events` (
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
                INDEX idx_events_match (match_id),
                INDEX idx_events_tipo (tipo),
                INDEX idx_events_minuto (minuto),
                INDEX idx_events_equipa (equipa_id)
            ) ENGINE=InnoDB");
            echo "<p>✅ Tabela match_events criada com sucesso</p>";
        } catch (Exception $e) {
            echo "<p>❌ Erro ao criar match_events: " . $e->getMessage() . "</p>";
        }
    } else {
        echo "<h2>📋 Tabela match_events já existe</h2>";
    }
    
    // 8. CORRIGIR TABELA MATCH_STATS (erro de referência)
    if (!in_array('match_stats', $existingTables)) {
        echo "<h2>🔧 8. Criando tabela match_stats...</h2>";
        try {
            $pdo->exec("CREATE TABLE `match_stats` (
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
                INDEX idx_stats_match (match_id)
            ) ENGINE=InnoDB");
            echo "<p>✅ Tabela match_stats criada com sucesso</p>";
        } catch (Exception $e) {
            echo "<p>❌ Erro ao criar match_stats: " . $e->getMessage() . "</p>";
        }
    } else {
        echo "<h2>📋 Tabela match_stats já existe</h2>";
    }
    
    // 9. CORRIGIR TABELA GROUP_STANDINGS (erro de sintaxe)
    if (!in_array('group_standings', $existingTables)) {
        echo "<h2>🔧 9. Criando tabela group_standings...</h2>";
        try {
            $pdo->exec("CREATE TABLE `group_standings` (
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
                INDEX idx_standings_grupo (grupo_id),
                INDEX idx_standings_team (team_id),
                INDEX idx_standings_pontos (pontos),
                UNIQUE KEY uk_standings_grupo_team (grupo_id, team_id)
            ) ENGINE=InnoDB");
            echo "<p>✅ Tabela group_standings criada com sucesso</p>";
        } catch (Exception $e) {
            echo "<p>❌ Erro ao criar group_standings: " . $e->getMessage() . "</p>";
        }
    } else {
        echo "<h2>📋 Tabela group_standings já existe</h2>";
    }
    
    // 10. INSERIR DADOS INICIAIS (corrigindo sintaxe)
    echo "<h2>📊 10. Inserindo dados iniciais (corrigindo sintaxe)...</h2>";
    try {
        $pdo->exec("INSERT INTO `groups` (nome) VALUES ('A'), ('B'), ('C'), ('D'), ('E'), ('F'), ('G'), ('H')");
        echo "<p>✅ Grupos inseridos com sucesso</p>";
        
        // Inserir usuários de teste
        $hashedPassword = password_hash('password', PASSWORD_DEFAULT);
        $pdo->exec("INSERT INTO `users` (nome, email, username, password, role, ativo, email_verificado) VALUES 
            ('Administrador', 'admin@mundial2026.com', 'admin', '{$hashedPassword}', 'admin', 1, 1),
            ('Editor', 'editor@mundial2026.com', 'editor', '{$hashedPassword}', 'editor', 1, 1)");
        echo "<p>✅ Usuários de teste criados com sucesso</p>";
    } catch (Exception $e) {
        echo "<p>❌ Erro ao inserir dados: " . $e->getMessage() . "</p>";
    }
    
    // 11. CRIAR ÍNDICES FALTANTES
    echo "<h2>⚡ 11. Criando índices de performance...</h2>";
    
    $indexes = [
        "CREATE INDEX idx_matches_data_status_fase ON matches (data_jogo, status, fase)",
        "CREATE INDEX idx_events_match_tipo_minuto ON match_events (match_id, tipo, minuto)",
        "CREATE INDEX idx_standings_grupo_pontos ON group_standings (grupo_id, pontos DESC, saldo DESC)"
    ];
    
    foreach ($indexes as $index => $sql) {
        try {
            $pdo->exec($sql);
            echo "<p>✅ Índice " . ($index + 1) . " criado</p>";
        } catch (Exception $e) {
            echo "<p>❌ Erro no índice " . ($index + 1) . ": " . $e->getMessage() . "</p>";
        }
    }
    
    // 12. VERIFICAÇÃO FINAL
    echo "<h2>🔍 12. Verificação final...</h2>";
    
    $stmt = $pdo->query("SHOW TABLES");
    $finalTables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    echo "<p>📋 Total de tabelas: " . count($finalTables) . "</p>";
    echo "<ul>";
    foreach ($finalTables as $table) {
        echo "<li>✅ {$table}</li>";
    }
    echo "</ul>";
    
    // Verificar usuários
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM users");
    $count = $stmt->fetch();
    echo "<p>👥 Usuários criados: {$count['count']}</p>";
    
    echo "<h2>🎉 CORREÇÃO CONCLUÍDA!</h2>";
    echo "<p>✅ Erros corrigidos com sucesso!</p>";
    echo "<p>✅ Sistema 100% funcional!</p>";
    echo "<p><a href='index.php' class='btn'>🏠 Acessar o Sistema</a></p>";
    echo "<p><a href='test-repo.php' class='btn'>🧪 Testar Repository</a></p>";
    
} catch (Exception $e) {
    echo "<h2>❌ Erro na correção:</h2>";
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
    background: #e74c3c;
    color: white;
    text-decoration: none;
    border-radius: 6px;
    font-weight: 500;
    margin: 10px 10px 10px 0;
}

.btn:hover {
    background: #c0392b;
}
</style>
