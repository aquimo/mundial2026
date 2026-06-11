USE mundial26;

INSERT INTO users (
    nome,
    email,
    username,
    password,
    role,
    idioma,
    notificacoes_ativas,
    ativo,
    email_verificado,
    created_at,
    updated_at
) VALUES
(
    'Administrador',
    'admin@mundial2026.com',
    'admin',
    '$2y$12$7ZFhp1vJZrBqXST540us/.qyTS.0cGc/Fdx9zkaqzWrqlFuyTAoy.',
    'admin',
    'pt',
    1,
    1,
    1,
    NOW(),
    NOW()
),
(
    'Editor',
    'editor@mundial2026.com',
    'editor',
    '$2y$12$lWloE.lZwVBYH2PYwnPS.Oc6anDwGkzsIViDxD6s9eHcHRdwY6qHG',
    'editor',
    'pt',
    1,
    1,
    1,
    NOW(),
    NOW()
)
ON DUPLICATE KEY UPDATE
    password = VALUES(password),
    role = VALUES(role),
    ativo = 1,
    email_verificado = 1,
    updated_at = NOW();
