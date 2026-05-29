<?php
/**
 * CRUD de Jogadores - Mundial 2026 Admin
 * Gestão completa de jogadores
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

// Processar ações
$message = '';
$error = '';

switch ($action) {
    case 'create':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $result = handlePlayerCreate($_POST, $_FILES, $dataProvider);
            if ($result['success']) {
                $message = 'Jogador criado com sucesso!';
                $action = 'list';
            } else {
                $error = $result['error'];
            }
        }
        break;
        
    case 'edit':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $result = handlePlayerUpdate($id, $_POST, $_FILES, $dataProvider);
            if ($result['success']) {
                $message = 'Jogador atualizado com sucesso!';
                $action = 'list';
            } else {
                $error = $result['error'];
            }
        }
        break;
        
    case 'delete':
        $result = handlePlayerDelete($id, $dataProvider);
        if ($result['success']) {
            $message = 'Jogador excluído com sucesso!';
            $action = 'list';
        } else {
            $error = $result['error'];
        }
        break;
}

// Obter dados para os formulários
$teams = $dataProvider->getTeams();
$players = $dataProvider->getPlayers();
$player = null;

if ($action === 'edit' && $id) {
    $player = $dataProvider->getPlayerById($id);
    if (!$player) {
        $error = 'Jogador não encontrado!';
        $action = 'list';
    }
}

/**
 * Funções de processamento
 */
function handlePlayerCreate($data, $files, $dataProvider) {
    try {
        // Validar dados
        $required = ['nome', 'selecao_id', 'posicao', 'numero'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                return ['success' => false, 'error' => 'Preencha todos os campos obrigatórios'];
            }
        }
        
        // Validar número
        $numero = (int)$data['numero'];
        if ($numero < 1 || $numero > 99) {
            return ['success' => false, 'error' => 'Número da camisa deve estar entre 1 e 99'];
        }
        
        // Validar idade
        $idade = (int)($data['idade'] ?? 0);
        if ($idade < 16 || $idade > 50) {
            return ['success' => false, 'error' => 'Idade deve estar entre 16 e 50 anos'];
        }
        
        // Processar upload da foto
        $photoPath = '';
        if (isset($files['foto']) && $files['foto']['error'] === UPLOAD_ERR_OK) {
            $uploadResult = handlePhotoUpload($files['foto']);
            if (!$uploadResult['success']) {
                return $uploadResult;
            }
            $photoPath = $uploadResult['path'];
        }
        
        // Gerar slug para o jogador
        $slug = strtolower($data['nome']);
        $slug = preg_replace('/[^a-z0-9]/', '-', $slug);
        $slug = preg_replace('/-+/', '-', $slug);
        $slug = trim($slug, '-');

        // Preparar dados do jogador
        $playerData = [
            'nome' => $data['nome'],
            'slug' => $slug,
            'selecao_id' => (int)$data['selecao_id'],
            'posicao' => $data['posicao'],
            'numero' => $numero,
            'idade' => $idade,
            'altura' => $data['altura'] ?? '',
            'foto' => $photoPath ?: 'default-player.jpg',
            'descricao' => $data['descricao'] ?? ''
        ];
        
        // Persistir o novo jogador
        $newId = $dataProvider->createPlayer($playerData);
        
        if ($newId) {
            return ['success' => true, 'id' => $newId];
        } else {
            return ['success' => false, 'error' => 'Erro ao salvar o jogador no banco de dados.'];
        }
        
    } catch (Exception $e) {
        return ['success' => false, 'error' => 'Erro ao criar jogador: ' . $e->getMessage()];
    }
}

function handlePlayerUpdate($id, $data, $files, $dataProvider) {
    try {
        if (!$id) {
            return ['success' => false, 'error' => 'ID do jogador não informado'];
        }
        
        // Validar dados
        $required = ['nome', 'selecao_id', 'posicao', 'numero'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                return ['success' => false, 'error' => 'Preencha todos os campos obrigatórios'];
            }
        }
        
        // Validar número
        $numero = (int)$data['numero'];
        if ($numero < 1 || $numero > 99) {
            return ['success' => false, 'error' => 'Número da camisa deve estar entre 1 e 99'];
        }
        
        // Validar idade
        $idade = (int)($data['idade'] ?? 0);
        if ($idade < 16 || $idade > 50) {
            return ['success' => false, 'error' => 'Idade deve estar entre 16 e 50 anos'];
        }
        
        // Processar upload da foto se fornecida
        $photoPath = null;
        if (isset($files['foto']) && $files['foto']['error'] === UPLOAD_ERR_OK) {
            $uploadResult = handlePhotoUpload($files['foto']);
            if (!$uploadResult['success']) {
                return $uploadResult;
            }
            $photoPath = $uploadResult['path'];
        }
        
        // Gerar slug
        $slug = strtolower($data['nome']);
        $slug = preg_replace('/[^a-z0-9]/', '-', $slug);
        $slug = preg_replace('/-+/', '-', $slug);
        $slug = trim($slug, '-');

        // Preparar dados atualizados
        $playerData = [
            'nome' => $data['nome'],
            'slug' => $slug,
            'selecao_id' => (int)$data['selecao_id'],
            'posicao' => $data['posicao'],
            'numero' => $numero,
            'idade' => $idade,
            'altura' => $data['altura'] ?? '',
            'descricao' => $data['descricao'] ?? ''
        ];
        
        // Atualizar foto se fornecida
        if ($photoPath) {
            $playerData['foto'] = $photoPath;
        }
        
        // Persistir a atualização
        $success = $dataProvider->updatePlayer($id, $playerData);
        
        if ($success) {
            return ['success' => true];
        } else {
            return ['success' => false, 'error' => 'Erro ao atualizar o jogador.'];
        }
        
    } catch (Exception $e) {
        return ['success' => false, 'error' => 'Erro ao atualizar jogador: ' . $e->getMessage()];
    }
}

function handlePlayerDelete($id, $dataProvider) {
    try {
        if (!$id) {
            return ['success' => false, 'error' => 'ID do jogador não informado'];
        }
        
        $player = $dataProvider->getPlayerById($id);
        if (!$player) {
            return ['success' => false, 'error' => 'Jogador não encontrado'];
        }
        
        // Persistir a exclusão
        $success = $dataProvider->deletePlayer($id);
        
        if ($success) {
            return ['success' => true];
        } else {
            return ['success' => false, 'error' => 'Erro ao excluir o jogador.'];
        }
        
    } catch (Exception $e) {
        return ['success' => false, 'error' => 'Erro ao excluir jogador: ' . $e->getMessage()];
    }
}

function handlePhotoUpload($file) {
    try {
        // Validar tipo de arquivo
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $fileType = mime_content_type($file['tmp_name']);
        
        if (!in_array($fileType, $allowedTypes)) {
            return ['success' => false, 'error' => 'Tipo de arquivo não permitido. Use JPEG, PNG, GIF ou WebP.'];
        }
        
        // Validar tamanho (máximo 2MB)
        $maxSize = 2 * 1024 * 1024; // 2MB
        if ($file['size'] > $maxSize) {
            return ['success' => false, 'error' => 'O arquivo é muito grande. Tamanho máximo: 2MB'];
        }
        
        // Gerar nome único
        $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $fileName = 'player_' . time() . '_' . uniqid() . '.' . $extension;
        $uploadPath = '../uploads/players/' . $fileName;
        
        // Criar diretório se não existir
        $uploadDir = dirname($uploadPath);
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        
        // Mover arquivo
        if (!move_uploaded_file($file['tmp_name'], $uploadPath)) {
            return ['success' => false, 'error' => 'Erro ao fazer upload do arquivo'];
        }
        
        return ['success' => true, 'path' => 'uploads/players/' . $fileName];
        
    } catch (Exception $e) {
        return ['success' => false, 'error' => 'Erro no upload: ' . $e->getMessage()];
    }
}

function getTeamName($teams, $id) {
    foreach ($teams as $team) {
        if ($team['id'] == $id) {
            return $team['nome'];
        }
    }
    return 'Time não encontrado';
}

function getPlayersByTeam($players, $teamId) {
    $teamPlayers = [];
    foreach ($players as $player) {
        if ($player['selecao_id'] == $teamId) {
            $teamPlayers[] = $player;
        }
    }
    return $teamPlayers;
}

function getPositionIcon($position) {
    $icons = [
        'goleiro' => 'fa-hand-paper',
        'zagueiro' => 'fa-shield-alt',
        'lateral' => 'fa-running',
        'volante' => 'fa-circle',
        'meia' => 'fa-futbol',
        'atacante' => 'fa-bullseye'
    ];
    
    return $icons[$position] ?? 'fa-user';
}

function getPositionColor($position) {
    $colors = [
        'goleiro' => '#e74c3c',
        'zagueiro' => '#3498db',
        'lateral' => '#2ecc71',
        'volante' => '#f39c12',
        'meia' => '#9b59b6',
        'atacante' => '#e67e22'
    ];
    
    return $colors[$position] ?? '#95a5a6';
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jogadores - Mundial 2026 Admin</title>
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
                <li class="active">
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
                <li>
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
                            echo 'Novo Jogador';
                            break;
                        case 'edit':
                            echo 'Editar Jogador';
                            break;
                        default:
                            echo 'Jogadores';
                    }
                    ?>
                </h1>
            </div>
            <div class="header-right">
                <a href="players.php?action=create" class="btn btn-primary">
                    <i class="fas fa-plus"></i>
                    Novo Jogador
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
                <!-- Estatísticas de Jogadores -->
                <section class="player-stats-section">
                    <h2>Estatísticas de Jogadores</h2>
                    <div class="stats-grid">
                        <div class="stat-card">
                            <div class="stat-icon">
                                <i class="fas fa-users"></i>
                            </div>
                            <div class="stat-content">
                                <h3><?php echo count($players); ?></h3>
                                <p>Total de Jogadores</p>
                            </div>
                        </div>
                        
                        <div class="stat-card">
                            <div class="stat-icon">
                                <i class="fas fa-flag"></i>
                            </div>
                            <div class="stat-content">
                                <h3><?php echo count($teams); ?></h3>
                                <p>Seleções</p>
                            </div>
                        </div>
                        
                        <div class="stat-card">
                            <div class="stat-icon">
                                <i class="fas fa-chart-bar"></i>
                            </div>
                            <div class="stat-content">
                                <h3><?php echo count($teams) > 0 ? round(count($players) / count($teams), 1) : 0; ?></h3>
                                <p>Média por Seleção</p>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Lista de Jogadores -->
                <section class="content-section">
                    <div class="section-header">
                        <h2>Lista de Jogadores</h2>
                        <div class="section-actions">
                            <div class="search-box">
                                <input type="text" placeholder="Buscar jogadores..." id="searchPlayers">
                                <i class="fas fa-search"></i>
                            </div>
                            <select class="filter-select" id="filterTeam">
                                <option value="">Todas as Seleções</option>
                                <?php foreach ($teams as $team): ?>
                                    <option value="<?php echo $team['id']; ?>"><?php echo htmlspecialchars($team['nome']); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <select class="filter-select" id="filterPosition">
                                <option value="">Todas as Posições</option>
                                <option value="goleiro">Goleiro</option>
                                <option value="zagueiro">Zagueiro</option>
                                <option value="lateral">Lateral</option>
                                <option value="volante">Volante</option>
                                <option value="meia">Meia</option>
                                <option value="atacante">Atacante</option>
                            </select>
                        </div>
                    </div>

                    <div class="players-grid">
                        <?php if (empty($players)): ?>
                            <div class="empty-state">
                                <i class="fas fa-users"></i>
                                <p>Nenhum jogador cadastrado</p>
                                <a href="players.php?action=create" class="btn btn-primary">
                                    <i class="fas fa-plus"></i> Cadastrar Primeiro Jogador
                                </a>
                            </div>
                        <?php else: ?>
                            <?php foreach ($players as $player): ?>
                                <div class="player-card" data-team="<?php echo $player['selecao_id']; ?>" data-position="<?php echo $player['posicao']; ?>">
                                    <div class="player-header">
                                        <div class="player-photo">
                                            <?php if ($player['foto']): ?>
                                                <img src="../<?php echo htmlspecialchars($player['foto']); ?>" alt="<?php echo htmlspecialchars($player['nome']); ?>">
                                            <?php else: ?>
                                                <i class="fas fa-user"></i>
                                            <?php endif; ?>
                                        </div>
                                        <div class="player-info">
                                            <h3 class="player-name"><?php echo htmlspecialchars($player['nome']); ?></h3>
                                            <div class="player-meta">
                                                <span class="player-number">#<?php echo $player['numero']; ?></span>
                                                <span class="player-position" style="color: <?php echo getPositionColor($player['posicao']); ?>">
                                                    <i class="fas <?php echo getPositionIcon($player['posicao']); ?>"></i>
                                                    <?php echo ucfirst($player['posicao']); ?>
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="player-details">
                                        <div class="detail-item">
                                            <i class="fas fa-flag"></i>
                                            <span><?php echo getTeamName($teams, $player['selecao_id']); ?></span>
                                        </div>
                                        <div class="detail-item">
                                            <i class="fas fa-birthday-cake"></i>
                                            <span><?php echo $player['idade']; ?> anos</span>
                                        </div>
                                        <?php if ($player['altura']): ?>
                                            <div class="detail-item">
                                                <i class="fas fa-ruler-vertical"></i>
                                                <span><?php echo htmlspecialchars($player['altura']); ?></span>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="player-actions">
                                        <a href="players.php?action=edit&id=<?php echo $player['id']; ?>" class="btn btn-sm btn-primary" title="Editar">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="players.php?action=delete&id=<?php echo $player['id']; ?>" class="btn btn-sm btn-danger" data-confirm="Tem certeza que deseja excluir este jogador?" title="Excluir">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </section>

            <?php elseif ($action === 'create' || $action === 'edit'): ?>
                <!-- Formulário de Jogador -->
                <section class="content-section">
                    <div class="form-container">
                        <form method="POST" class="player-form" enctype="multipart/form-data">
                            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token'] ?? ''; ?>">
                            
                            <div class="form-grid">
                                <!-- Coluna Esquerda -->
                                <div class="form-column">
                                    <div class="form-group">
                                        <label for="nome">Nome do Jogador *</label>
                                        <input type="text" id="nome" name="nome" value="<?php echo htmlspecialchars($player['nome'] ?? ''); ?>" required>
                                    </div>

                                    <div class="form-group">
                                        <label for="selecao_id">Seleção *</label>
                                        <select name="selecao_id" id="selecao_id" required>
                                            <option value="">Selecione...</option>
                                            <?php foreach ($teams as $team): ?>
                                                <option value="<?php echo $team['id']; ?>" <?php echo ($player['selecao_id'] ?? '') == $team['id'] ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($team['nome']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <div class="form-group">
                                        <label for="posicao">Posição *</label>
                                        <select name="posicao" id="posicao" required>
                                            <option value="">Selecione...</option>
                                            <option value="goleiro" <?php echo ($player['posicao'] ?? '') === 'goleiro' ? 'selected' : ''; ?>>Goleiro</option>
                                            <option value="zagueiro" <?php echo ($player['posicao'] ?? '') === 'zagueiro' ? 'selected' : ''; ?>>Zagueiro</option>
                                            <option value="lateral" <?php echo ($player['posicao'] ?? '') === 'lateral' ? 'selected' : ''; ?>>Lateral</option>
                                            <option value="volante" <?php echo ($player['posicao'] ?? '') === 'volante' ? 'selected' : ''; ?>>Volante</option>
                                            <option value="meia" <?php echo ($player['posicao'] ?? '') === 'meia' ? 'selected' : ''; ?>>Meia</option>
                                            <option value="atacante" <?php echo ($player['posicao'] ?? '') === 'atacante' ? 'selected' : ''; ?>>Atacante</option>
                                        </select>
                                    </div>

                                    <div class="form-group">
                                        <label for="numero">Número da Camisa *</label>
                                        <input type="number" id="numero" name="numero" value="<?php echo $player['numero'] ?? ''; ?>" min="1" max="99" required>
                                    </div>
                                </div>

                                <!-- Coluna Direita -->
                                <div class="form-column">
                                    <div class="form-group">
                                        <label for="idade">Idade *</label>
                                        <input type="number" id="idade" name="idade" value="<?php echo $player['idade'] ?? ''; ?>" min="16" max="50" required>
                                    </div>

                                    <div class="form-group">
                                        <label for="altura">Altura</label>
                                        <input type="text" id="altura" name="altura" value="<?php echo htmlspecialchars($player['altura'] ?? ''); ?>" placeholder="Ex: 1,80m">
                                    </div>

                                    <div class="form-group">
                                        <label for="foto">Foto do Jogador</label>
                                        <input type="file" id="foto" name="foto" accept="image/*">
                                        <small class="form-help">Formatos: JPEG, PNG, GIF, WebP. Tamanho máximo: 2MB</small>
                                        <?php if ($player && $player['foto']): ?>
                                            <div class="current-photo">
                                                <img src="../<?php echo htmlspecialchars($player['foto']); ?>" alt="Foto atual" style="max-width: 100px; max-height: 120px; margin-top: 10px;">
                                                <p>Foto atual</p>
                                            </div>
                                        <?php endif; ?>
                                    </div>

                                    <div class="form-group">
                                        <label for="descricao">Descrição</label>
                                        <textarea id="descricao" name="descricao" rows="4"><?php echo htmlspecialchars($player['descricao'] ?? ''); ?></textarea>
                                    </div>
                                </div>
                            </div>

                            <div class="form-actions">
                                <a href="players.php" class="btn btn-secondary">
                                    <i class="fas fa-arrow-left"></i>
                                    Voltar
                                </a>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save"></i>
                                    <?php echo $action === 'create' ? 'Cadastrar Jogador' : 'Atualizar Jogador'; ?>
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
        // Busca de jogadores
        document.getElementById('searchPlayers').addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase();
            const cards = document.querySelectorAll('.player-card');
            
            cards.forEach(card => {
                const text = card.textContent.toLowerCase();
                card.style.display = text.includes(searchTerm) ? '' : 'none';
            });
        });

        // Filtro por seleção
        document.getElementById('filterTeam').addEventListener('change', function() {
            const filterValue = this.value;
            const cards = document.querySelectorAll('.player-card');
            
            cards.forEach(card => {
                if (filterValue === '') {
                    card.style.display = '';
                } else {
                    const playerTeam = card.dataset.team;
                    card.style.display = playerTeam === filterValue ? '' : 'none';
                }
            });
        });

        // Filtro por posição
        document.getElementById('filterPosition').addEventListener('change', function() {
            const filterValue = this.value;
            const cards = document.querySelectorAll('.player-card');
            
            cards.forEach(card => {
                if (filterValue === '') {
                    card.style.display = '';
                } else {
                    const playerPosition = card.dataset.position;
                    card.style.display = playerPosition === filterValue ? '' : 'none';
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
        .player-stats-section {
            margin-bottom: 30px;
        }

        .player-stats-section h2 {
            font-size: 20px;
            font-weight: 600;
            margin-bottom: 20px;
            color: var(--text-primary);
        }

        .players-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 25px;
        }

        .player-card {
            background: var(--bg-primary);
            border-radius: var(--radius-lg);
            padding: 20px;
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--border-light);
            transition: var(--transition);
        }

        .player-card:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }

        .player-header {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 1px solid var(--border-light);
        }

        .player-photo {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            overflow: hidden;
            background: var(--bg-secondary);
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .player-photo img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .player-photo i {
            font-size: 24px;
            color: var(--text-secondary);
        }

        .player-info {
            flex: 1;
        }

        .player-name {
            font-size: 16px;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 5px;
        }

        .player-meta {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .player-number {
            background: var(--primary-color);
            color: var(--text-light);
            padding: 2px 6px;
            border-radius: var(--radius-sm);
            font-size: 11px;
            font-weight: 600;
        }

        .player-position {
            display: flex;
            align-items: center;
            gap: 5px;
            font-size: 12px;
            font-weight: 500;
        }

        .player-details {
            margin-bottom: 15px;
        }

        .detail-item {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 5px;
            font-size: 13px;
            color: var(--text-secondary);
        }

        .detail-item i {
            width: 16px;
            text-align: center;
        }

        .player-actions {
            display: flex;
            gap: 8px;
            justify-content: flex-end;
        }

        .form-container {
            max-width: 800px;
        }

        .player-form .form-group {
            margin-bottom: 20px;
        }

        .player-form label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--text-primary);
        }

        .player-form input,
        .player-form select,
        .player-form textarea {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid var(--border-color);
            border-radius: var(--radius-md);
            font-size: 14px;
        }

        .player-form input:focus,
        .player-form select:focus,
        .player-form textarea:focus {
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

        .current-photo {
            margin-top: 10px;
            text-align: center;
        }

        .current-photo img {
            border: 1px solid var(--border-light);
            border-radius: var(--radius-md);
        }

        .current-photo p {
            margin: 5px 0 0 0;
            font-size: 12px;
            color: var(--text-secondary);
        }

        @media (max-width: 768px) {
            .players-grid {
                grid-template-columns: 1fr;
            }
            
            .player-header {
                flex-direction: column;
                text-align: center;
                gap: 10px;
            }
            
            .player-meta {
                justify-content: center;
            }
            
            .player-actions {
                justify-content: center;
            }
        }
    </style>
</body>
</html>
