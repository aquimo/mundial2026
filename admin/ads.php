<?php
/**
 * Gestão de Anúncios - Mundial 2026 Admin
 * Sistema completo para gerenciar publicidade e anúncios
 */

require_once __DIR__ . '/auth.php';

// Verificar autenticação
requireAdmin();

// Carregar classes necessárias
require_once __DIR__ . '/../backend/models/DataProvider.php';

// Inicializar DataProvider
$dataProvider = new DataProvider();

// Obter parâmetros da URL
$action = $_GET['action'] ?? 'list';
$id = $_GET['id'] ?? null;

// Dados simulados de anúncios (em produção viriam do banco)
$adsList = [
    [
        'id' => 1,
        'nome' => 'Banner Topo - Página Inicial',
        'posicao' => 'topo',
        'codigo' => '<!-- Banner Topo -->\n<div class="ad-banner">\n  <a href="#" target="_blank">\n    <img src="https://via.placeholder.com/728x90.png" alt="Anúncio">\n  </a>\n</div>',
        'ativo' => true,
        'prioridade' => 10,
        'inicio_exibicao' => '2024-01-01',
        'fim_exibicao' => null,
        'created_at' => '2024-01-01 10:00:00',
        'updated_at' => '2024-01-01 10:00:00'
    ],
    [
        'id' => 2,
        'nome' => 'Sidebar - Notícias',
        'posicao' => 'sidebar',
        'codigo' => '<!-- Sidebar Ad -->\n<div class="ad-sidebar">\n  <a href="#" target="_blank">\n    <img src="https://via.placeholder.com/300x250.png" alt="Anúncio">\n  </a>\n</div>',
        'ativo' => true,
        'prioridade' => 5,
        'inicio_exibicao' => '2024-01-15',
        'fim_exibicao' => '2024-12-31',
        'created_at' => '2024-01-15 14:30:00',
        'updated_at' => '2024-01-15 14:30:00'
    ],
    [
        'id' => 3,
        'nome' => 'Meio do Conteúdo - Artigos',
        'posicao' => 'conteudo',
        'codigo' => '<!-- Content Ad -->\n<div class="ad-content">\n  <a href="#" target="_blank">\n    <img src="https://via.placeholder.com/468x60.png" alt="Anúncio">\n  </a>\n</div>',
        'ativo' => false,
        'prioridade' => 8,
        'inicio_exibicao' => '2024-02-01',
        'fim_exibicao' => '2024-06-30',
        'created_at' => '2024-02-01 09:15:00',
        'updated_at' => '2024-02-01 09:15:00'
    ],
    [
        'id' => 4,
        'nome' => 'Rodapé - Todas as Páginas',
        'posicao' => 'rodape',
        'codigo' => '<!-- Footer Ad -->\n<div class="ad-footer">\n  <a href="#" target="_blank">\n    <img src="https://via.placeholder.com/970x90.png" alt="Anúncio">\n  </a>\n</div>',
        'ativo' => true,
        'prioridade' => 3,
        'inicio_exibicao' => '2024-01-01',
        'fim_exibicao' => null,
        'created_at' => '2024-01-01 11:00:00',
        'updated_at' => '2024-01-01 11:00:00'
    ]
];

// Processar ações
$message = '';
$error = '';

switch ($action) {
    case 'create':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $result = handleAdCreate($_POST, $adRepository);
            if ($result['success']) {
                $message = 'Anúncio criado com sucesso!';
                $action = 'list';
            } else {
                $error = $result['error'];
            }
        }
        break;
        
    case 'edit':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $result = handleAdUpdate($id, $_POST, $adRepository);
            if ($result['success']) {
                $message = 'Anúncio atualizado com sucesso!';
                $action = 'list';
            } else {
                $error = $result['error'];
            }
        }
        break;
        
    case 'delete':
        $result = handleAdDelete($id, $dataProvider);
        if ($result['success']) { // DataProvider é usado aqui
            $message = 'Anúncio excluído com sucesso!';
            $action = 'list';
        } else {
            $error = $result['error'];
        }
        break;
        
    case 'toggle-status':
        $result = handleToggleStatus($id, $adRepository);
        if ($result['success']) {
            $message = $result['message'];
        } else {
            $error = $result['error'];
        }
        break;
}

// Obter dados para os formulários
$adsList = $dataProvider->getAds(); // Obter lista real de anúncios
$ad = null;

if ($action === 'edit' && $id) {
    $ad = $dataProvider->getAdById($id); // Obter anúncio real
    if (!$ad) {
        $error = 'Anúncio não encontrado!';
        $action = 'list'; // Redirecionar para a lista se não encontrar
    }
}

/**
 * Funções de processamento
 */
function handleAdCreate($data, $adRepository) {
    try {
        
        // Validar dados
        $required = ['nome', 'posicao', 'codigo'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                return ['success' => false, 'error' => 'Preencha todos os campos obrigatórios'];
            }
        }
        
        // Validar posição
        $validPositions = ['topo', 'sidebar', 'conteudo', 'rodape'];
        if (!in_array($data['posicao'], $validPositions)) {
            return ['success' => false, 'error' => 'Posição inválida'];
        }
        
        // Validar datas se fornecidas
        if (!empty($data['inicio_exibicao']) && !empty($data['fim_exibicao'])) {
            $start = new DateTime($data['inicio_exibicao']);
            $end = new DateTime($data['fim_exibicao']);
            
            if ($start >= $end) {
                return ['success' => false, 'error' => 'A data de fim deve ser posterior à data de início'];
            }
        }
        
        // Gerar slug para o anúncio (se necessário, dependendo do schema)
        $slug = generateAdSlug($data['nome']);
        
        // Preparar dados do anúncio
        $adData = [
            'nome' => $data['nome'],
            'posicao' => $data['posicao'],
            'codigo' => $data['codigo'],
            'ativo' => isset($data['ativo']) ? true : false,
            'prioridade' => (int)($data['prioridade'] ?? 0),
            'inicio_exibicao' => $data['inicio_exibicao'] ?? null,
            'fim_exibicao' => $data['fim_exibicao'] ?? null,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
            // 'slug' => $slug, // Adicionar slug se a tabela ads tiver
        ];
        
        $newId = $adRepository->create($adData);
        return $newId ? ['success' => true, 'id' => $newId] : ['success' => false, 'error' => 'Erro ao criar o anúncio.'];
        
    } catch (Exception $e) {
        return ['success' => false, 'error' => 'Erro ao criar anúncio: ' . $e->getMessage()];
    }
}

function handleAdUpdate($id, $data, $adRepository) {
    try {
        if (!$id) {
            return ['success' => false, 'error' => 'ID do anúncio não informado'];
        }
        
        // Validar dados
        $required = ['nome', 'posicao', 'codigo'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                return ['success' => false, 'error' => 'Preencha todos os campos obrigatórios'];
            }
        }
        
        // Validar posição
        $validPositions = ['topo', 'sidebar', 'conteudo', 'rodape'];
        if (!in_array($data['posicao'], $validPositions)) {
            return ['success' => false, 'error' => 'Posição inválida'];
        }
        
        // Validar datas se fornecidas
        if (!empty($data['inicio_exibicao']) && !empty($data['fim_exibicao'])) {
            $start = new DateTime($data['inicio_exibicao']);
            $end = new DateTime($data['fim_exibicao']);
            
            if ($start >= $end) {
                return ['success' => false, 'error' => 'A data de fim deve ser posterior à data de início'];
            }
        }
        
        // Gerar slug para o anúncio (se necessário, caso o nome tenha mudado)
        $slug = generateAdSlug($data['nome']);
        
        // Preparar dados atualizados
        $adData = [
            'nome' => $data['nome'],
            'posicao' => $data['posicao'],
            'codigo' => $data['codigo'],
            'ativo' => isset($data['ativo']) ? true : false,
            'prioridade' => (int)($data['prioridade'] ?? 0),
            'inicio_exibicao' => $data['inicio_exibicao'] ?? null,
            'fim_exibicao' => $data['fim_exibicao'] ?? null,
            'updated_at' => date('Y-m-d H:i:s'),
            // 'slug' => $slug, // Adicionar slug se a tabela ads tiver
        ];
        
        $success = $adRepository->update($id, $adData);
        return $success ? ['success' => true] : ['success' => false, 'error' => 'Erro ao atualizar o anúncio.'];
        
    } catch (Exception $e) {
        return ['success' => false, 'error' => 'Erro ao atualizar anúncio: ' . $e->getMessage()];
    }
}

function handleAdDelete($id, $adRepository) {
    try {
        if (!$id) {
            return ['success' => false, 'error' => 'ID do anúncio não informado'];
        }
        
        $ad = $adRepository->find($id);
        if (!$ad) {
            return ['success' => false, 'error' => 'Anúncio não encontrado'];
        }
        
        $success = $adRepository->delete($id);
        return $success ? ['success' => true] : ['success' => false, 'error' => 'Erro ao excluir o anúncio.'];
        
    } catch (Exception $e) {
        return ['success' => false, 'error' => 'Erro ao excluir anúncio: ' . $e->getMessage()];
    }
}

function handleToggleStatus($id, $adRepository) {
    try {
        if (!$id) {
            return ['success' => false, 'error' => 'ID do anúncio não informado'];
        }
        
        $ad = $adRepository->find($id);
        if (!$ad) {
            return ['success' => false, 'error' => 'Anúncio não encontrado'];
        }
        
        $newStatus = $ad['ativo'] ? 0 : 1; // Inverter status
        $result = $adRepository->update($id, ['ativo' => $newStatus]);
        
        if ($result) {
            $message = $newStatus ? 'Anúncio ativado com sucesso!' : 'Anúncio desativado com sucesso!';
            return ['success' => true, 'message' => $message];
        } else {
            return ['success' => false, 'error' => 'Erro ao alternar status do anúncio.'];
        }
        
    } catch (Exception $e) {
        return ['success' => false, 'error' => 'Erro ao atualizar anúncio: ' . $e->getMessage()];
    }
}

function generateAdSlug($name) {
    $slug = strtolower($name);
    $slug = preg_replace('/[^a-z0-9]/', '-', $slug);
    $slug = preg_replace('/-+/', '-', $slug);
    $slug = trim($slug, '-');
    return $slug;
}

function getAdsByPosition($ads, $position) {
    $positionAds = [];
    foreach ($ads as $ad) {
        if ($ad['posicao'] === $position) {
            $positionAds[] = $ad;
        }
    }
    
    // Ordenar por prioridade
    usort($positionAds, function($a, $b) {
        return $b['prioridade'] - $a['prioridade'];
    });
    
    return $positionAds;
}

function getPositionStats($ads) {
    $stats = [];
    $positions = ['topo', 'sidebar', 'conteudo', 'rodape'];
    
    foreach ($positions as $position) {
        $positionAds = getAdsByPosition($ads, $position);
        $activeAds = array_filter($positionAds, fn($ad) => $ad['ativo']);
        
        $stats[$position] = [
            'total' => count($positionAds),
            'active' => count($activeAds),
            'inactive' => count($positionAds) - count($activeAds)
        ];
    }
    
    return $stats;
}

function getAdSizeInfo($position) {
    $sizes = [
        'topo' => '728x90 (Leaderboard)',
        'sidebar' => '300x250 ou 300x600',
        'conteudo' => '468x60 ou 300x250',
        'rodape' => '970x90 ou 728x90'
    ];
    
    return $sizes[$position] ?? 'Tamanho não especificado';
}

function getPositionDescription($position) {
    $descriptions = [
        'topo' => 'Banner no topo da página, visível em todas as páginas',
        'sidebar' => 'Banner na barra lateral, visível em páginas de conteúdo',
        'conteudo' => 'Banner no meio do conteúdo, entre artigos e listas',
        'rodape' => 'Banner no rodapé da página, visível em todas as páginas'
    ];
    
    return $descriptions[$position] ?? '';
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Publicidade - Mundial 2026 Admin</title>
    <link rel="stylesheet" href="assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <!-- Sidebar -->
    <aside class="sidebar">
        <div class="sidebar-header">
            <div class="logo">
                <i class="fas fa-trophy"></i>
                <span>Mundial 2026</span>
            </div>
            <div class="admin-info">
                <i class="fas fa-user-shield"></i>
                <span>Admin</span>
            </div>
        </div>
        
        <nav class="sidebar-nav">
            <ul>
                <li>
                    <a href="index.php">
                        <i class="fas fa-tachometer-alt"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li>
                    <a href="matches.php">
                        <i class="fas fa-futbol"></i>
                        <span>Jogos</span>
                    </a>
                </li>
                <li>
                    <a href="live-matches.php">
                        <i class="fas fa-broadcast-tower"></i>
                        <span>Jogos Ao Vivo</span>
                    </a>
                </li>
                <li>
                    <a href="teams.php">
                        <i class="fas fa-flag"></i>
                        <span>Seleções</span>
                    </a>
                </li>
                <li>
                    <a href="players.php">
                        <i class="fas fa-users"></i>
                        <span>Jogadores</span>
                    </a>
                </li>
                <li>
                    <a href="groups.php">
                        <i class="fas fa-layer-group"></i>
                        <span>Grupos</span>
                    </a>
                </li>
                <li>
                    <a href="stadiums.php">
                        <i class="fas fa-stadium"></i>
                        <span>Estádios</span>
                    </a>
                </li>
                <li>
                    <a href="news.php">
                        <i class="fas fa-newspaper"></i>
                        <span>Notícias</span>
                    </a>
                </li>
                <li class="active">
                    <a href="ads.php">
                        <i class="fas fa-ad"></i>
                        <span>Publicidade</span>
                    </a>
                </li>
                <li>
                    <a href="users.php">
                        <i class="fas fa-user-cog"></i>
                        <span>Usuários</span>
                    </a>
                </li>
                <li>
                    <a href="settings.php">
                        <i class="fas fa-cog"></i>
                        <span>Configurações</span>
                    </a>
                </li>
            </ul>
        </nav>
        
        <div class="sidebar-footer">
            <a href="../logout.php" class="logout-btn">
                <i class="fas fa-sign-out-alt"></i>
                <span>Sair</span>
            </a>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="main-content">
        <!-- Header -->
        <header class="header">
            <div class="header-left">
                <button class="sidebar-toggle" id="sidebarToggle">
                    <i class="fas fa-bars"></i>
                </button>
                <h1 class="page-title">
                    <?php
                    switch ($action) {
                        case 'create':
                            echo 'Novo Anúncio';
                            break;
                        case 'edit':
                            echo 'Editar Anúncio';
                            break;
                        default:
                            echo 'Publicidade';
                    }
                    ?>
                </h1>
            </div>
            <div class="header-right">
                <a href="ads.php?action=create" class="btn btn-primary">
                    <i class="fas fa-plus"></i>
                    Novo Anúncio
                </a>
            </div>
        </header>

        <!-- Content -->
        <div class="dashboard-content">
            <?php if ($message): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-triangle"></i>
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <?php if ($action === 'list'): ?>
                <!-- Estatísticas de Posicionamento -->
                <section class="position-stats-section">
                    <h2>Estatísticas por Posicionamento</h2>
                    <div class="stats-grid">
                        <?php $positionStats = getPositionStats($adsList); ?>
                        <?php foreach ($positionStats as $position => $stats): ?>
                            <div class="stat-card position-stat">
                                <div class="stat-icon">
                                    <i class="fas fa-ad"></i>
                                </div>
                                <div class="stat-content">
                                    <h3><?php echo $stats['total']; ?></h3>
                                    <p><?php echo ucfirst($position); ?></p>
                                    <div class="stat-details">
                                        <span class="active-count"><?php echo $stats['active']; ?> ativos</span>
                                        <span class="inactive-count"><?php echo $stats['inactive']; ?> inativos</span>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </section>

                <!-- Lista de Anúncios -->
                <section class="content-section">
                    <div class="section-header">
                        <h2>Lista de Anúncios</h2>
                        <div class="section-actions">
                            <div class="search-box">
                                <input type="text" placeholder="Buscar anúncios..." id="searchAds">
                                <i class="fas fa-search"></i>
                            </div>
                            <select class="filter-select" id="filterPosition">
                                <option value="">Todas as Posições</option>
                                <option value="topo">Topo</option>
                                <option value="sidebar">Sidebar</option>
                                <option value="conteudo">Conteúdo</option>
                                <option value="rodape">Rodapé</option>
                            </select>
                            <select class="filter-select" id="filterStatus">
                                <option value="">Todos</option>
                                <option value="1">Apenas Ativos</option>
                                <option value="0">Apenas Inativos</option>
                            </select>
                        </div>
                    </div>

                    <div class="ads-list">
                        <?php if (empty($adsList)): ?>
                            <div class="empty-state">
                                <i class="fas fa-ad"></i>
                                <p>Nenhum anúncio cadastrado</p>
                                <a href="ads.php?action=create" class="btn btn-primary">
                                    <i class="fas fa-plus"></i> Cadastrar Primeiro Anúncio
                                </a>
                            </div>
                        <?php else: ?>
                            <?php foreach ($adsList as $ad): ?>
                                <div class="ad-item" data-position="<?php echo $ad['posicao']; ?>" data-status="<?php echo $ad['ativo'] ? '1' : '0'; ?>">
                                    <div class="ad-header">
                                        <div class="ad-info">
                                            <h3 class="ad-name"><?php echo htmlspecialchars($ad['nome']); ?></h3>
                                            <div class="ad-meta">
                                                <span class="position-badge position-<?php echo $ad['posicao']; ?>">
                                                    <?php echo ucfirst($ad['posicao']); ?>
                                                </span>
                                                <span class="status-badge <?php echo $ad['ativo'] ? 'status-active' : 'status-inactive'; ?>">
                                                    <?php echo $ad['ativo'] ? 'Ativo' : 'Inativo'; ?>
                                                </span>
                                                <span class="priority">Prioridade: <?php echo $ad['prioridade']; ?></span>
                                            </div>
                                        </div>
                                        <div class="ad-actions">
                                            <a href="ads.php?action=edit&id=<?php echo $ad['id']; ?>" class="btn btn-sm btn-primary" title="Editar">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="ads.php?action=toggle-status&id=<?php echo $ad['id']; ?>" class="btn btn-sm <?php echo $ad['ativo'] ? 'btn-warning' : 'btn-success'; ?>" title="<?php echo $ad['ativo'] ? 'Desativar' : 'Ativar'; ?>">
                                                <i class="fas fa-<?php echo $ad['ativo'] ? 'pause' : 'play'; ?>"></i>
                                            </a>
                                            <a href="ads.php?action=delete&id=<?php echo $ad['id']; ?>" class="btn btn-sm btn-danger" data-confirm="Tem certeza que deseja excluir este anúncio?" title="Excluir">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </div>
                                    </div>
                                    <div class="ad-details">
                                        <div class="detail-item">
                                            <i class="fas fa-ruler-combined"></i>
                                            <span>Tamanho: <?php echo getAdSizeInfo($ad['posicao']); ?></span>
                                        </div>
                                        <div class="detail-item">
                                            <i class="fas fa-info-circle"></i>
                                            <span><?php echo getPositionDescription($ad['posicao']); ?></span>
                                        </div>
                                        <?php if ($ad['inicio_exibicao']): ?>
                                            <div class="detail-item">
                                                <i class="fas fa-calendar-alt"></i>
                                                <span>Exibição: <?php echo date('d/m/Y', strtotime($ad['inicio_exibicao'])); ?> <?php if ($ad['fim_exibicao']): ?> até <?php echo date('d/m/Y', strtotime($ad['fim_exibicao'])); ?><?php endif; ?></span>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="ad-preview">
                                        <h4>Prévia do Código:</h4>
                                        <div class="code-preview">
                                            <pre><code><?php echo htmlspecialchars(substr($ad['codigo'], 0, 200)); ?>...</code></pre>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </section>

            <?php elseif ($action === 'create' || $action === 'edit'): ?>
                <!-- Formulário de Anúncio -->
                <section class="content-section">
                    <div class="form-container">
                        <form method="POST" class="ad-form">
                            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token'] ?? ''; ?>">
                            
                            <div class="form-grid">
                                <!-- Coluna Esquerda -->
                                <div class="form-column">
                                    <div class="form-group">
                                        <label for="nome">Nome do Anúncio *</label>
                                        <input type="text" id="nome" name="nome" value="<?php echo htmlspecialchars($ad['nome'] ?? ''); ?>" required>
                                    </div>

                                    <div class="form-group">
                                        <label for="posicao">Posição *</label>
                                        <select name="posicao" id="posicao" required>
                                            <option value="">Selecione...</option>
                                            <option value="topo" <?php echo ($ad['posicao'] ?? '') === 'topo' ? 'selected' : ''; ?>>Topo</option>
                                            <option value="sidebar" <?php echo ($ad['posicao'] ?? '') === 'sidebar' ? 'selected' : ''; ?>>Sidebar</option>
                                            <option value="conteudo" <?php echo ($ad['posicao'] ?? '') === 'conteudo' ? 'selected' : ''; ?>>Conteúdo</option>
                                            <option value="rodape" <?php echo ($ad['posicao'] ?? '') === 'rodape' ? 'selected' : ''; ?>>Rodapé</option>
                                        </select>
                                        <small class="form-help"><?php echo getAdSizeInfo($ad['posicao'] ?? ''); ?></small>
                                    </div>

                                    <div class="form-group">
                                        <label for="prioridade">Prioridade</label>
                                        <input type="number" id="prioridade" name="prioridade" value="<?php echo $ad['prioridade'] ?? 0; ?>" min="0" max="100">
                                        <small class="form-help">Quanto maior, maior prioridade de exibição</small>
                                    </div>
                                </div>

                                <!-- Coluna Direita -->
                                <div class="form-column">
                                    <div class="form-group">
                                        <label for="inicio_exibicao">Data de Início</label>
                                        <input type="date" id="inicio_exibicao" name="inicio_exibicao" value="<?php echo $ad['inicio_exibicao'] ?? ''; ?>">
                                        <small class="form-help">Deixe em branco para exibir imediatamente</small>
                                    </div>

                                    <div class="form-group">
                                        <label for="fim_exibicao">Data de Fim</label>
                                        <input type="date" id="fim_exibicao" name="fim_exibicao" value="<?php echo $ad['fim_exibicao'] ?? ''; ?>">
                                        <small class="form-help">Deixe em branco para exibir indefinidamente</small>
                                    </div>

                                    <div class="form-group">
                                        <label class="checkbox-label">
                                            <input type="checkbox" name="ativo" value="1" <?php echo ($ad['ativo'] ?? false) ? 'checked' : ''; ?>>
                                            <span class="checkmark"></span>
                                            Anúncio Ativo
                                        </label>
                                        <small class="form-help">Anúncios inativos não serão exibidos no site</small>
                                    </div>
                                </div>
                            </div>

                            <div class="form-group full-width">
                                <label for="codigo">Código do Anúncio *</label>
                                <textarea id="codigo" name="codigo" rows="12" class="code-editor" required><?php echo htmlspecialchars($ad['codigo'] ?? ''); ?></textarea>
                                <small class="form-help">HTML, JavaScript ou código de redes de anúncios (Google AdSense, etc.)</small>
                            </div>

                            <div class="form-actions">
                                <a href="ads.php" class="btn btn-secondary">
                                    <i class="fas fa-arrow-left"></i>
                                    Voltar
                                </a>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save"></i>
                                    <?php echo $action === 'create' ? 'Criar Anúncio' : 'Atualizar Anúncio'; ?>
                                </button>
                            </div>
                        </form>
                    </div>
                </section>
            <?php endif; ?>
        </div>
    </main>

    <!-- Scripts -->
    <script src="assets/js/admin.js"></script>
    <script>
        // Busca de anúncios
        document.getElementById('searchAds').addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase();
            const items = document.querySelectorAll('.ad-item');
            
            items.forEach(item => {
                const text = item.textContent.toLowerCase();
                item.style.display = text.includes(searchTerm) ? '' : 'none';
            });
        });

        // Filtro por posição
        document.getElementById('filterPosition').addEventListener('change', function() {
            const filterValue = this.value;
            const items = document.querySelectorAll('.ad-item');
            
            items.forEach(item => {
                if (filterValue === '') {
                    item.style.display = '';
                } else {
                    const itemPosition = item.dataset.position;
                    item.style.display = itemPosition === filterValue ? '' : 'none';
                }
            });
        });

        // Filtro por status
        document.getElementById('filterStatus').addEventListener('change', function() {
            const filterValue = this.value;
            const items = document.querySelectorAll('.ad-item');
            
            items.forEach(item => {
                if (filterValue === '') {
                    item.style.display = '';
                } else {
                    const itemStatus = item.dataset.status;
                    item.style.display = itemStatus === filterValue ? '' : 'none';
                }
            });
        });

        // Toggle sidebar
        document.getElementById('sidebarToggle').addEventListener('click', function() {
            document.querySelector('.sidebar').classList.toggle('collapsed');
        });
    </script>

    <!-- Estilos adicionais para esta página -->
    <style>
        .position-stats-section {
            margin-bottom: 30px;
        }

        .position-stats-section h2 {
            font-size: 20px;
            font-weight: 600;
            margin-bottom: 20px;
            color: var(--text-primary);
        }

        .position-stat .stat-details {
            display: flex;
            flex-direction: column;
            gap: 4px;
            font-size: 12px;
            color: var(--text-secondary);
        }

        .active-count {
            color: var(--success-color);
            font-weight: 500;
        }

        .inactive-count {
            color: var(--text-secondary);
        }

        .ads-list {
            display: grid;
            gap: 25px;
        }

        .ad-item {
            background: var(--bg-primary);
            border-radius: var(--radius-lg);
            padding: 25px;
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--border-light);
            transition: var(--transition);
        }

        .ad-item:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }

        .ad-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid var(--border-light);
        }

        .ad-info {
            flex: 1;
        }

        .ad-name {
            font-size: 18px;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 10px;
        }

        .ad-meta {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        .position-badge {
            padding: 4px 8px;
            border-radius: var(--radius-sm);
            font-size: 11px;
            font-weight: 500;
            text-transform: uppercase;
        }

        .position-topo { background: var(--bg-secondary); color: var(--text-secondary); }
        .position-sidebar { background: rgba(52, 152, 219, 0.1); color: var(--secondary-color); }
        .position-conteudo { background: rgba(39, 174, 96, 0.1); color: var(--success-color); }
        .position-rodape { background: rgba(142, 68, 173, 0.1); color: var(--info-color); }

        .status-badge {
            padding: 4px 8px;
            border-radius: var(--radius-sm);
            font-size: 11px;
            font-weight: 500;
            text-transform: uppercase;
        }

        .status-active {
            background: rgba(39, 174, 96, 0.1);
            color: var(--success-color);
        }

        .status-inactive {
            background: rgba(149, 165, 166, 0.1);
            color: var(--text-secondary);
        }

        .priority {
            font-size: 12px;
            color: var(--text-secondary);
            background: var(--bg-secondary);
            padding: 2px 6px;
            border-radius: var(--radius-sm);
        }

        .ad-actions {
            display: flex;
            gap: 5px;
        }

        .ad-details {
            margin-bottom: 20px;
        }

        .detail-item {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 8px;
            font-size: 14px;
            color: var(--text-secondary);
        }

        .detail-item i {
            width: 16px;
            text-align: center;
        }

        .ad-preview {
            background: var(--bg-secondary);
            padding: 15px;
            border-radius: var(--radius-md);
        }

        .ad-preview h4 {
            margin-bottom: 10px;
            color: var(--text-primary);
            font-size: 14px;
            font-weight: 500;
        }

        .code-preview {
            background: var(--bg-primary);
            border: 1px solid var(--border-color);
            border-radius: var(--radius-sm);
            padding: 10px;
            font-family: 'Courier New', monospace;
            font-size: 12px;
            overflow-x: auto;
        }

        .code-preview pre {
            margin: 0;
            white-space: pre-wrap;
            word-break: break-all;
        }

        .form-container {
            max-width: 1000px;
        }

        .ad-form .form-group {
            margin-bottom: 20px;
        }

        .ad-form label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--text-primary);
        }

        .ad-form input,
        .ad-form select,
        .ad-form textarea {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid var(--border-color);
            border-radius: var(--radius-md);
            font-size: 14px;
        }

        .ad-form textarea {
            resize: vertical;
            font-family: 'Courier New', monospace;
        }

        .ad-form input:focus,
        .ad-form select:focus,
        .ad-form textarea:focus {
            outline: none;
            border-color: var(--secondary-color);
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
        }

        .form-help {
            display: block;
            margin-top: 5px;
            font-size: 12px;
            color: var(--text-secondary);
        }

        .checkbox-label {
            display: flex;
            align-items: center;
            gap: 10px;
            cursor: pointer;
            font-weight: 500;
        }

        .checkbox-label input[type="checkbox"] {
            display: none;
        }

        .checkmark {
            width: 20px;
            height: 20px;
            border: 2px solid var(--border-color);
            border-radius: var(--radius-sm);
            display: flex;
            align-items: center;
            justify-content: center;
            transition: var(--transition-fast);
        }

        .checkbox-label input:checked + .checkmark {
            background: var(--primary-color);
            border-color: var(--primary-color);
        }

        .checkbox-label input:checked + .checkmark::after {
            content: '✓';
            color: var(--text-light);
            font-size: 12px;
        }

        .full-width {
            grid-column: 1 / -1;
        }

        @media (max-width: 768px) {
            .ad-header {
                flex-direction: column;
                gap: 15px;
            }
            
            .ad-actions {
                justify-content: center;
            }
            
            .ad-meta {
                flex-direction: column;
                align-items: flex-start;
                gap: 8px;
            }
        }
    </style>
</body>
</html>
