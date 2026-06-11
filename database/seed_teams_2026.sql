USE mundial26;

INSERT IGNORE INTO `groups` (nome) VALUES
('A'), ('B'), ('C'), ('D'), ('E'), ('F'),
('G'), ('H'), ('I'), ('J'), ('K'), ('L');

INSERT INTO teams (nome, slug, grupo_id, treinador, titulos_mundial, created_at, updated_at)
VALUES
('México', 'mexico', (SELECT id FROM `groups` WHERE nome = 'A'), 'Javier Aguirre', 0, NOW(), NOW()),
('Czechia', 'czechia', (SELECT id FROM `groups` WHERE nome = 'A'), 'Ivan Hašek', 0, NOW(), NOW()),
('Coreia do Sul', 'coreia-do-sul', (SELECT id FROM `groups` WHERE nome = 'A'), 'Hong Myung-bo', 0, NOW(), NOW()),
('África do Sul', 'africa-do-sul', (SELECT id FROM `groups` WHERE nome = 'A'), 'Hugo Broos', 0, NOW(), NOW()),
('Canadá', 'canada', (SELECT id FROM `groups` WHERE nome = 'B'), 'Jesse Marsch', 0, NOW(), NOW()),
('Bósnia e Herzegovina', 'bosnia-e-herzegovina', (SELECT id FROM `groups` WHERE nome = 'B'), 'Sergej Barbarez', 0, NOW(), NOW()),
('Catar', 'catar', (SELECT id FROM `groups` WHERE nome = 'B'), 'Julen Lopetegui', 0, NOW(), NOW()),
('Suíça', 'suica', (SELECT id FROM `groups` WHERE nome = 'B'), 'Murat Yakin', 0, NOW(), NOW()),
('Brasil', 'brasil', (SELECT id FROM `groups` WHERE nome = 'C'), 'Carlo Ancelotti', 5, NOW(), NOW()),
('Haiti', 'haiti', (SELECT id FROM `groups` WHERE nome = 'C'), 'Sébastien Migné', 0, NOW(), NOW()),
('Marrocos', 'marrocos', (SELECT id FROM `groups` WHERE nome = 'C'), 'Walid Regragui', 0, NOW(), NOW()),
('Escócia', 'escocia', (SELECT id FROM `groups` WHERE nome = 'C'), 'Steve Clarke', 0, NOW(), NOW()),
('Estados Unidos', 'estados-unidos', (SELECT id FROM `groups` WHERE nome = 'D'), 'Mauricio Pochettino', 0, NOW(), NOW()),
('Austrália', 'australia', (SELECT id FROM `groups` WHERE nome = 'D'), 'Tony Popovic', 0, NOW(), NOW()),
('Paraguai', 'paraguai', (SELECT id FROM `groups` WHERE nome = 'D'), 'Gustavo Alfaro', 0, NOW(), NOW()),
('Turquia', 'turquia', (SELECT id FROM `groups` WHERE nome = 'D'), 'Vincenzo Montella', 0, NOW(), NOW()),
('Alemanha', 'alemanha', (SELECT id FROM `groups` WHERE nome = 'E'), 'Julian Nagelsmann', 4, NOW(), NOW()),
('Costa do Marfim', 'costa-do-marfim', (SELECT id FROM `groups` WHERE nome = 'E'), 'Emerse Faé', 0, NOW(), NOW()),
('Curaçao', 'curacao', (SELECT id FROM `groups` WHERE nome = 'E'), 'Dick Advocaat', 0, NOW(), NOW()),
('Equador', 'equador', (SELECT id FROM `groups` WHERE nome = 'E'), 'Sebastián Beccacece', 0, NOW(), NOW()),
('Japão', 'japao', (SELECT id FROM `groups` WHERE nome = 'F'), 'Hajime Moriyasu', 0, NOW(), NOW()),
('Holanda', 'holanda', (SELECT id FROM `groups` WHERE nome = 'F'), 'Ronald Koeman', 0, NOW(), NOW()),
('Suécia', 'suecia', (SELECT id FROM `groups` WHERE nome = 'F'), 'Jon Dahl Tomasson', 0, NOW(), NOW()),
('Tunísia', 'tunisia', (SELECT id FROM `groups` WHERE nome = 'F'), 'Sami Trabelsi', 0, NOW(), NOW()),
('Bélgica', 'belgica', (SELECT id FROM `groups` WHERE nome = 'G'), 'Rudi Garcia', 0, NOW(), NOW()),
('Egipto', 'egipto', (SELECT id FROM `groups` WHERE nome = 'G'), 'Hossam Hassan', 0, NOW(), NOW()),
('Irão', 'irao', (SELECT id FROM `groups` WHERE nome = 'G'), 'Amir Ghalenoei', 0, NOW(), NOW()),
('Nova Zelândia', 'nova-zelandia', (SELECT id FROM `groups` WHERE nome = 'G'), 'Darren Bazeley', 0, NOW(), NOW()),
('Cabo Verde', 'cabo-verde', (SELECT id FROM `groups` WHERE nome = 'H'), 'Bubista', 0, NOW(), NOW()),
('Arábia Saudita', 'arabia-saudita', (SELECT id FROM `groups` WHERE nome = 'H'), 'Georgios Donis', 0, NOW(), NOW()),
('Espanha', 'espanha', (SELECT id FROM `groups` WHERE nome = 'H'), 'Luis de la Fuente', 1, NOW(), NOW()),
('Uruguai', 'uruguai', (SELECT id FROM `groups` WHERE nome = 'H'), 'Marcelo Bielsa', 2, NOW(), NOW()),
('França', 'franca', (SELECT id FROM `groups` WHERE nome = 'I'), 'Didier Deschamps', 2, NOW(), NOW()),
('Iraque', 'iraque', (SELECT id FROM `groups` WHERE nome = 'I'), 'Graham Arnold', 0, NOW(), NOW()),
('Noruega', 'noruega', (SELECT id FROM `groups` WHERE nome = 'I'), 'Ståle Solbakken', 0, NOW(), NOW()),
('Senegal', 'senegal', (SELECT id FROM `groups` WHERE nome = 'I'), 'Pape Thiaw', 0, NOW(), NOW()),
('Argélia', 'argelia', (SELECT id FROM `groups` WHERE nome = 'J'), 'Vladimir Petković', 0, NOW(), NOW()),
('Argentina', 'argentina', (SELECT id FROM `groups` WHERE nome = 'J'), 'Lionel Scaloni', 3, NOW(), NOW()),
('Áustria', 'austria', (SELECT id FROM `groups` WHERE nome = 'J'), 'Ralf Rangnick', 0, NOW(), NOW()),
('Jordânia', 'jordania', (SELECT id FROM `groups` WHERE nome = 'J'), 'جمال السلامي (Jamal Sellami)', 0, NOW(), NOW()),
('Colômbia', 'colombia', (SELECT id FROM `groups` WHERE nome = 'K'), 'Néstor Lorenzo', 0, NOW(), NOW()),
('Congo DR', 'congo-dr', (SELECT id FROM `groups` WHERE nome = 'K'), 'Sébastien Desabre', 0, NOW(), NOW()),
('Portugal', 'portugal', (SELECT id FROM `groups` WHERE nome = 'K'), 'Roberto Martínez', 0, NOW(), NOW()),
('Uzbequistão', 'uzbequistao', (SELECT id FROM `groups` WHERE nome = 'K'), 'Timur Kapadze', 0, NOW(), NOW()),
('Croácia', 'croacia', (SELECT id FROM `groups` WHERE nome = 'L'), 'Zlatko Dalić', 0, NOW(), NOW()),
('Inglaterra', 'inglaterra', (SELECT id FROM `groups` WHERE nome = 'L'), 'Thomas Tuchel', 1, NOW(), NOW()),
('Gana', 'gana', (SELECT id FROM `groups` WHERE nome = 'L'), 'Otto Addo', 0, NOW(), NOW()),
('Panamá', 'panama', (SELECT id FROM `groups` WHERE nome = 'L'), 'Thomas Christiansen', 0, NOW(), NOW())
ON DUPLICATE KEY UPDATE
    nome = VALUES(nome),
    grupo_id = VALUES(grupo_id),
    treinador = VALUES(treinador),
    titulos_mundial = VALUES(titulos_mundial),
    updated_at = NOW();

INSERT INTO group_standings (grupo_id, team_id, created_at, updated_at)
SELECT t.grupo_id, t.id, NOW(), NOW()
FROM teams t
ON DUPLICATE KEY UPDATE updated_at = NOW();
