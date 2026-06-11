-- =====================================================
-- Mundial 2026 - Banco de Dados MySQL
-- MASTER SCHEMA OFICIAL - FORMATO FIFA 2026 (48 Seleções)
-- =====================================================

-- Criar banco de dados
CREATE DATABASE IF NOT EXISTS mundial26 
CHARACTER SET utf8mb4 
COLLATE utf8mb4_unicode_ci;

-- Usar o banco de dados
USE mundial26;

-- =====================================================
-- TABELAS PRINCIPAIS
-- =====================================================

-- Tabela de Grupos
CREATE TABLE groups (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nome VARCHAR(1) NOT NULL UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_groups_nome (nome)
) ENGINE=InnoDB;

-- Tabela de Times/Seleções
CREATE TABLE teams (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nome VARCHAR(100) NOT NULL,
    slug VARCHAR(100) NOT NULL UNIQUE,
    grupo_id INT NOT NULL,
    treinador VARCHAR(100) DEFAULT NULL,
    fifa_ranking INT DEFAULT 999,
    titulos_mundial INT DEFAULT 0,
    logo VARCHAR(255),
    descricao TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (grupo_id) REFERENCES groups(id) ON DELETE RESTRICT,
    INDEX idx_teams_slug (slug),
    INDEX idx_teams_grupo (grupo_id),
    INDEX idx_teams_nome (nome)
) ENGINE=InnoDB;

-- Tabela de Jogadores
CREATE TABLE players (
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
) ENGINE=InnoDB;

-- Tabela de Estádios
CREATE TABLE stadiums (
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
) ENGINE=InnoDB;

-- Tabela de Jogos/Partidas
CREATE TABLE matches (
    id INT PRIMARY KEY AUTO_INCREMENT,
    slug VARCHAR(100) NOT NULL UNIQUE,
    equipa_casa_id INT NOT NULL,
    equipa_fora_id INT NOT NULL,
    estadio_id INT DEFAULT NULL,
    data_jogo DATE NOT NULL,
    hora_jogo TIME NOT NULL,
    status ENUM('agendado', 'pre_live', 'primeiro_tempo', 'intervalo', 'segundo_tempo', 'prolongamento', 'penalties', 'terminado', 'suspenso', 'adiado') DEFAULT 'agendado',
    fase ENUM('grupo', 'round_of_32', 'oitavas', 'quartas', 'semi', 'final', 'terceiro') NOT NULL,
    golos_casa INT DEFAULT 0,
    golos_fora INT DEFAULT 0,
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
) ENGINE=InnoDB;

-- Tabela de Eventos dos Jogos
CREATE TABLE match_events (
    id INT PRIMARY KEY AUTO_INCREMENT,
    match_id INT NOT NULL,
    minuto INT NOT NULL,
    minuto_extra INT DEFAULT 0,
    tipo ENUM('golo', 'golo_contra', 'penalti_golo', 'penalti_falha', 'cartao_amarelo', 'segundo_amarelo', 'cartao_vermelho', 'cartao_comissao', 'substituicao', 'lesao', 'var', 'escanteio', 'defesa', 'fora_de_jogo') NOT NULL,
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
) ENGINE=InnoDB;

-- Tabela de Estatísticas dos Jogos
CREATE TABLE match_stats (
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
) ENGINE=InnoDB;

-- Tabela de Classificação dos Grupos
CREATE TABLE group_standings (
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
    fair_play_points INT DEFAULT 0,
    head_to_head_points INT DEFAULT 0,
    head_to_head_goal_difference INT DEFAULT 0,
    head_to_head_goals_for INT DEFAULT 0,
    amarelos INT DEFAULT 0,
    vermelho_indireto INT DEFAULT 0,
    vermelho_direto INT DEFAULT 0,
    cartoes_comissao INT DEFAULT 0,
    aproveitamento DECIMAL(5,2) DEFAULT 0.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (grupo_id) REFERENCES groups(id) ON DELETE CASCADE,
    FOREIGN KEY (team_id) REFERENCES teams(id) ON DELETE CASCADE,
    INDEX idx_standings_grupo (grupo_id),
    INDEX idx_standings_team (team_id),
    INDEX idx_standings_pontos (pontos),
    UNIQUE KEY uk_standings_grupo_team (grupo_id, team_id)
) ENGINE=InnoDB;

-- Tabela de Notícias
CREATE TABLE news (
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
) ENGINE=InnoDB;

-- =====================================================
-- TABELAS PARA FUTURO DASHBOARD/ADMIN
-- =====================================================

-- Tabela de Usuários
CREATE TABLE users (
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
CREATE TABLE favorites (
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
CREATE TABLE notifications (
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

-- Tabela de Anúncios (Preparação AdSense)
CREATE TABLE ads (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nome VARCHAR(100) NOT NULL,
    posicao ENUM('topo', 'sidebar', 'conteudo', 'rodape') NOT NULL,
    codigo TEXT NOT NULL,
    ativo BOOLEAN DEFAULT TRUE,
    prioridade INT DEFAULT 0,
    inicio_exibicao DATE NULL,
    fim_exibicao DATE NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_ads_posicao (posicao),
    INDEX idx_ads_ativo (ativo),
    INDEX idx_ads_prioridade (prioridade)
) ENGINE=InnoDB;

-- Tabela de Logs do Sistema (Para auditoria)
CREATE TABLE system_logs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NULL,
    acao VARCHAR(100) NOT NULL,
    tabela VARCHAR(50) NULL,
    registro_id INT NULL,
    dados_anteriores JSON NULL,
    dados_novos JSON NULL,
    ip VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_logs_user (user_id),
    INDEX idx_logs_acao (acao),
    INDEX idx_logs_tabela (tabela),
    INDEX idx_logs_created (created_at)
) ENGINE=InnoDB;

-- Tabela de Sessões (Para autenticação futura)
CREATE TABLE user_sessions (
    id VARCHAR(128) PRIMARY KEY,
    user_id INT NOT NULL,
    ip_address VARCHAR(45) NOT NULL,
    user_agent TEXT,
    payload TEXT NOT NULL,
    last_activity TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_sessions_user (user_id),
    INDEX idx_sessions_last_activity (last_activity)
) ENGINE=InnoDB;

-- =====================================================
-- VIEWS PARA CONSULTAS OTIMIZADAS
-- =====================================================

-- View para informações completas dos jogos
CREATE VIEW v_matches_complete AS
SELECT 
    m.id,
    m.slug,
    m.data_jogo,
    m.hora_jogo,
    m.status,
    m.fase,
    m.golos_casa,
    m.golos_fora,
    m.created_at,
    m.updated_at,
    tc.nome AS equipa_casa_nome,
    tc.slug AS equipa_casa_slug,
    tc.logo AS equipa_casa_logo,
    tf.nome AS equipa_fora_nome,
    tf.slug AS equipa_fora_slug,
    tf.logo AS equipa_fora_logo,
    e.nome AS estadio_nome,
    e.slug AS estadio_slug,
    e.cidade AS estadio_cidade,
    e.pais AS estadio_pais,
    g.nome AS grupo_nome
FROM matches m
LEFT JOIN teams tc ON m.equipa_casa_id = tc.id
LEFT JOIN teams tf ON m.equipa_fora_id = tf.id
LEFT JOIN stadiums e ON m.estadio_id = e.id
LEFT JOIN groups g ON tc.grupo_id = g.id;

-- View para classificação completa dos grupos
CREATE VIEW v_group_standings AS
SELECT 
    gs.id,
    gs.grupo_id,
    g.nome AS grupo_nome,
    gs.team_id,
    t.nome AS team_nome,
    t.slug AS team_slug,
    t.logo AS team_logo,
    gs.pontos,
    gs.jogos,
    gs.vitorias,
    gs.empates,
    gs.derrotas,
    gs.golos_marcados,
    gs.golos_sofridos,
    gs.saldo,
    gs.aproveitamento,
    gs.updated_at
FROM group_standings gs
LEFT JOIN groups g ON gs.grupo_id = g.id
LEFT JOIN teams t ON gs.team_id = t.id
ORDER BY gs.grupo_id, gs.pontos DESC, gs.head_to_head_points DESC, gs.saldo DESC, gs.golos_marcados DESC;

-- =====================================================
-- TRIGGERS PARA MANUTENÇÃO AUTOMÁTICA
-- =====================================================

-- Trigger para atualizar saldo de gols na classificação
DELIMITER //
CREATE TRIGGER tr_standings_update_saldo
BEFORE INSERT ON group_standings
FOR EACH ROW
BEGIN
    SET NEW.saldo = NEW.golos_marcados - NEW.golos_sofridos;
    SET NEW.aproveitamento = CASE 
        WHEN NEW.jogos > 0 THEN (NEW.pontos * 100.0 / (NEW.jogos * 3))
        ELSE 0 
    END;
END//
DELIMITER ;

-- Trigger para atualizar saldo de gols em atualizações
DELIMITER //
CREATE TRIGGER tr_standings_update_saldo_update
BEFORE UPDATE ON group_standings
FOR EACH ROW
BEGIN
    SET NEW.saldo = NEW.golos_marcados - NEW.golos_sofridos;
    SET NEW.aproveitamento = CASE 
        WHEN NEW.jogos > 0 THEN (NEW.pontos * 100.0 / (NEW.jogos * 3))
        ELSE 0 
    END;
END//
DELIMITER ;

-- =====================================================
-- DADOS INICIAIS (GRUPOS)
-- =====================================================

-- Inserir grupos
INSERT INTO groups (nome) VALUES 
('A'), ('B'), ('C'), ('D'), ('E'), ('F'), ('G'), ('H'), 
('I'), ('J'), ('K'), ('L');

-- =====================================================
-- ÍNDICES ADICIONAIS PARA PERFORMANCE
-- =====================================================

-- Índices compostos para consultas frequentes
CREATE INDEX idx_matches_data_status_fase ON matches (data_jogo, status, fase);
CREATE INDEX idx_news_categoria_destaque_created ON news (categoria, destaque, created_at);
CREATE INDEX idx_events_match_tipo_minuto ON match_events (match_id, tipo, minuto);
CREATE INDEX idx_standings_grupo_pontos ON group_standings (grupo_id, pontos DESC, saldo DESC);

-- =====================================================
-- COMENTÁRIOS FINAIS
-- =====================================================

-- Este banco de dados está preparado para:
-- 1. Migração do sistema JSON atual
-- 2. Dashboard administrativo completo
-- 3. Sistema de usuários e autenticação
-- 4. Sistema de favoritos e notificações
-- 5. Integração com Google AdSense
-- 6. Auditoria e logs do sistema
-- 7. Performance otimizada com índices
-- 8. Integridade referencial completa

-- A arquitetura permite que o frontend continue
-- funcionando com JSON ou MySQL através do DataProvider.
