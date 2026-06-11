-- Seed oficial dos estádios do Mundial 2026.
-- Pode ser executado várias vezes sem duplicar registos.

INSERT INTO stadiums (nome, slug, cidade, pais, capacidade, imagem, descricao, created_at, updated_at) VALUES
('Estadio Azteca', 'estadio-azteca', 'Cidade do México', 'México', 87523, 'estadio_azteca.jpg', 'Primeiro estádio da história a receber três Copas do Mundo (1970, 1986 e 2026).', NOW(), NOW()),
('Estadio BBVA', 'estadio-bbva', 'Monterrey', 'México', 53500, 'estadio_bbva.jpg', 'Casa do Monterrey, conhecido pela arquitetura moderna e vista para as montanhas.', NOW(), NOW()),
('Estadio Akron', 'estadio-akron', 'Guadalajara', 'México', 49850, 'estadio_akron.jpg', 'Estádio moderno inaugurado em 2010, casa do Chivas Guadalajara.', NOW(), NOW()),
('MetLife Stadium', 'metlife-stadium', 'Nova Jérsia', 'Estados Unidos', 82500, 'metlife_stadium.jpg', 'Receberá a final do Mundial 2026; também recebe NFL e grandes eventos internacionais.', NOW(), NOW()),
('SoFi Stadium', 'sofi-stadium', 'Los Angeles', 'Estados Unidos', 70000, 'sofi_stadium.jpg', 'Um dos estádios mais tecnológicos do mundo, inaugurado em 2020.', NOW(), NOW()),
('AT&T Stadium', 'at-t-stadium', 'Dallas', 'Estados Unidos', 80000, 'att_stadium.jpg', 'Conhecido pelo enorme ecrã suspenso e pela capacidade expansível.', NOW(), NOW()),
('Mercedes-Benz Stadium', 'mercedes-benz-stadium', 'Atlanta', 'Estados Unidos', 71000, 'mercedes_stadium.jpg', 'Possui teto retrátil inovador e certificação ambiental de destaque.', NOW(), NOW()),
('NRG Stadium', 'nrg-stadium', 'Houston', 'Estados Unidos', 72000, 'nrg_stadium.jpg', 'Primeiro estádio da NFL com teto retrátil no Texas.', NOW(), NOW()),
('Hard Rock Stadium', 'hard-rock-stadium', 'Miami', 'Estados Unidos', 65000, 'hard_rock_stadium.jpg', 'Sede frequente de Super Bowls e torneios internacionais.', NOW(), NOW()),
('Lincoln Financial Field', 'lincoln-financial-field', 'Filadélfia', 'Estados Unidos', 69000, 'lincoln_field.jpg', 'Casa do Philadelphia Eagles, conhecido pela forte atmosfera dos adeptos.', NOW(), NOW()),
('Lumen Field', 'lumen-field', 'Seattle', 'Estados Unidos', 69000, 'lumen_field.jpg', 'Famoso pelo ambiente extremamente barulhento dos torcedores.', NOW(), NOW()),
('Levi''s Stadium', 'levi-s-stadium', 'São Francisco Bay Area', 'Estados Unidos', 68500, 'levis_stadium.jpg', 'Estádio moderno localizado no Vale do Silício.', NOW(), NOW()),
('Gillette Stadium', 'gillette-stadium', 'Boston', 'Estados Unidos', 65000, 'gillette_stadium.jpg', 'Casa do New England Patriots e palco de grandes eventos internacionais.', NOW(), NOW()),
('Arrowhead Stadium', 'arrowhead-stadium', 'Kansas City', 'Estados Unidos', 76000, 'arrowhead_stadium.jpg', 'Reconhecido pelo recorde de ruído da torcida no futebol americano.', NOW(), NOW()),
('BC Place', 'bc-place', 'Vancouver', 'Canadá', 54500, 'bc_place.jpg', 'Estádio coberto multifuncional e um dos principais do Canadá.', NOW(), NOW()),
('BMO Field', 'bmo-field', 'Toronto', 'Canadá', 45000, 'bmo_field.jpg', 'Principal estádio de futebol do Canadá, ampliado para o Mundial 2026.', NOW(), NOW())
ON DUPLICATE KEY UPDATE
    nome = VALUES(nome),
    cidade = VALUES(cidade),
    pais = VALUES(pais),
    capacidade = VALUES(capacidade),
    imagem = VALUES(imagem),
    descricao = VALUES(descricao),
    updated_at = NOW();
