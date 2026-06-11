-- Script de Reparação: Mundial 2026
-- Este script adiciona as colunas necessárias para o formato FIFA 2026
-- que podem estar em falta se o banco de dados foi criado com versões antigas.

USE mundial26;

-- 1. Adicionar coluna fifa_ranking na tabela teams
ALTER TABLE teams ADD COLUMN fifa_ranking INT DEFAULT 999 AFTER treinador;

-- 2. Adicionar colunas de desempate e fair play na tabela group_standings
ALTER TABLE group_standings 
ADD COLUMN fair_play_points INT DEFAULT 0 AFTER saldo,
ADD COLUMN head_to_head_points INT DEFAULT 0 AFTER fair_play_points,
ADD COLUMN head_to_head_goal_difference INT DEFAULT 0 AFTER head_to_head_points,
ADD COLUMN head_to_head_goals_for INT DEFAULT 0 AFTER head_to_head_goal_difference,
ADD COLUMN amarelos INT DEFAULT 0 AFTER head_to_head_goals_for,
ADD COLUMN vermelho_indireto INT DEFAULT 0 AFTER amarelos,
ADD COLUMN vermelho_direto INT DEFAULT 0 AFTER vermelho_indireto,
ADD COLUMN cartoes_comissao INT DEFAULT 0 AFTER vermelho_direto;

-- 3. Atualizar o ENUM da tabela match_events para suportar novos tipos de eventos de cartões
ALTER TABLE match_events MODIFY COLUMN tipo ENUM('golo', 'golo_contra', 'penalti_golo', 'penalti_falha', 'cartao_amarelo', 'segundo_amarelo', 'cartao_vermelho', 'cartao_comissao', 'substituicao', 'lesao', 'var', 'escanteio', 'defesa', 'fora_de_jogo') NOT NULL;

-- Nota: Após rodar este script, o erro "Column not found: t.fifa_ranking" será resolvido.