<?php
/**
 * CRUD de Jogos - Mundial 2026 Admin
 * Gestão completa de jogos e partidas
 */

require_once __DIR__ . '/auth.php';

// Verificar autenticação
requireAdmin();

// Carregar classes necessárias
require_once __DIR__ . '/../backend/models/DataProvider.php';
require_once __DIR__ . '/../backend/config/TournamentConfig.php';

// Inicializar DataProvider
$dataProvider = new DataProvider();
$tournamentPhases = TournamentConfig::phases();

// Obter parâmetros da URL
$action = $_GET['action'] ?? 'list';
$id = $_GET['id'] ?? null;

// Processar ações
$message = '';
$error = '';

switch ($action) {
    case 'create':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $result = handleMatchCreate($_POST, $dataProvider);
            if ($result['success']) {
                $message = 'Jogo criado com sucesso!';
                $action = 'list';
            } else {
                $error = $result['error'];
            }
        }
        break;
        
    case 'edit':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $result = handleMatchUpdate($id, $_POST, $dataProvider);
            if ($result['success']) {
                $message = 'Jogo atualizado com sucesso!';
                $action = 'list';
            } else {
                $error = $result['error'];
            }
        }
        break;
        
    case 'delete':
        $result = handleMatchDelete($id, $dataProvider);
        if ($result['success']) {
            $message = 'Jogo excluído com sucesso!';
            $action = 'list';
        } else {
            $error = $result['error'];
        }
        break;
}

// Obter dados para os formulários
$teams = $dataProvider->getTeams();
$stadiums = $dataProvider->getStadiums();
$match = null;

if ($action === 'edit' && $id) {
    $match = $dataProvider->getMatchById($id);
    if (!$match) {
        $error = 'Jogo não encontrado!';
        $action = 'list';
    }
}

// Obter lista de jogos
$matches = $dataProvider->getMatches();

/**
 * Funções de processamento
 */
function handleMatchCreate($data, $dataProvider) {
    try {
        // Validar dados
        $required = ['equipa_casa_id', 'equipa_fora_id', 'estadio_id', 'data_jogo', 'hora_jogo'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                return ['success' => false, 'error' => 'Preencha todos os campos obrigatórios'];
            }
        }
        
        // Validar times diferentes
        if ($data['equipa_casa_id'] == $data['equipa_fora_id']) {
            return ['success' => false, 'error' => 'Os times devem ser diferentes'];
        }
        
        // Gerar slug para o jogo
        $slug = 'match-' . (int)$data['equipa_casa_id'] . '-vs-' . (int)$data['equipa_fora_id'] . '-' . time();

        // Preparar dados do jogo
        $matchData = [
            'slug' => $slug,
            'equipa_casa_id' => (int)$data['equipa_casa_id'],
            'equipa_fora_id' => (int)$data['equipa_fora_id'],
            'estadio_id' => (int)$data['estadio_id'],
            'data_jogo' => $data['data_jogo'],
            'hora_jogo' => $data['hora_jogo'],
            'fase' => array_key_exists($data['fase'] ?? 'grupo', TournamentConfig::phases()) ? ($data['fase'] ?? 'grupo') : 'grupo',
            'status' => 'agendado',
            'golos_casa' => 0,
            'golos_fora' => 0
        ];
        
        $newId = $dataProvider->createMatch($matchData);
        return $newId ? ['success' => true, 'id' => $newId] : ['success' => false, 'error' => 'Erro ao criar o jogo.'];
        
    } catch (Exception $e) {
        return ['success' => false, 'error' => 'Erro ao criar jogo: ' . $e->getMessage()];
    }
}

function handleMatchUpdate($id, $data, $dataProvider) {
    try {
        if (!$id) {
            return ['success' => false, 'error' => 'ID do jogo não informado'];
        }
        
        // Validar dados
        $required = ['equipa_casa_id', 'equipa_fora_id', 'estadio_id', 'data_jogo', 'hora_jogo'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                return ['success' => false, 'error' => 'Preencha todos os campos obrigatórios'];
            }
        }
        
        // Validar times diferentes
        if ($data['equipa_casa_id'] == $data['equipa_fora_id']) {
            return ['success' => false, 'error' => 'Os times devem ser diferentes'];
        }
        
        // Preparar dados atualizados
        $matchData = [
            'equipa_casa_id' => (int)$data['equipa_casa_id'],
            'equipa_fora_id' => (int)$data['equipa_fora_id'],
            'estadio_id' => (int)$data['estadio_id'],
            'data_jogo' => $data['data_jogo'],
            'hora_jogo' => $data['hora_jogo'],
            'fase' => array_key_exists($data['fase'] ?? 'grupo', TournamentConfig::phases()) ? ($data['fase'] ?? 'grupo') : 'grupo',
            'status' => $data['status'] ?? 'agendado'
        ];
        
        // Atualizar resultado se fornecido
        if (isset($data['golos_casa']) && isset($data['golos_fora'])) {
            $matchData['golos_casa'] = (int)$data['golos_casa'];
            $matchData['golos_fora'] = (int)$data['golos_fora'];
            
            // Se houver resultado, mudar status para terminado
            $matchData['status'] = 'terminado';
        }
        
        $success = $dataProvider->updateMatch($id, $matchData);
        return $success ? ['success' => true] : ['success' => false, 'error' => 'Erro ao atualizar o jogo.'];
        
    } catch (Exception $e) {
        return ['success' => false, 'error' => 'Erro ao atualizar jogo: ' . $e->getMessage()];
    }
}

function handleMatchDelete($id, $dataProvider) {
    try {
        if (!$id) {
            return ['success' => false, 'error' => 'ID do jogo não informado'];
        }
        
        // Verificar se jogo existe
        $match = $dataProvider->getMatchById($id);
        if (!$match) {
            return ['success' => false, 'error' => 'Jogo não encontrado'];
        }
        
        $success = $dataProvider->deleteMatch($id);
        return $success ? ['success' => true] : ['success' => false, 'error' => 'Erro ao excluir o jogo.'];
        
    } catch (Exception $e) {
        return ['success' => false, 'error' => 'Erro ao excluir jogo: ' . $e->getMessage()];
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

function getStadiumName($stadiums, $id) {
    foreach ($stadiums as $stadium) {
        if ($stadium['id'] == $id) {
            return $stadium['nome'];
        }
    }
    return 'Estádio não encontrado';
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jogos - Mundial 2026 Admin</title>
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
                <li class="active">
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
                            echo 'Novo Jogo';
                            break;
                        case 'edit':
                            echo 'Editar Jogo';
                            break;
                        default:
                            echo 'Jogos';
                    }
                    ?>
                </h1>
            </div>
            <div class="header-right">
                <a href="matches.php?action=create" class="btn btn-primary">
                    <i class="fas fa-plus"></i>
                    Novo Jogo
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
                <!-- Lista de Jogos -->
                <section class="content-section">
                    <div class="section-header">
                        <h2>Lista de Jogos</h2>
                        <div class="section-actions">
                            <div class="search-box">
                                <input type="text" placeholder="Buscar jogos..." id="searchMatches">
                                <i class="fas fa-search"></i>
                            </div>
                            <select class="filter-select" id="filterStatus">
                                <option value="">Todos os Status</option>
                                <option value="agendado">Agendado</option>
                                <option value="ao_vivo">Ao Vivo</option>
                                <option value="terminado">Terminado</option>
                            </select>
                        </div>
                    </div>

                    <div class="table-container">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Data</th>
                                    <th>Jogo</th>
                                    <th>Estádio</th>
                                    <th>Fase</th>
                                    <th>Status</th>
                                    <th>Resultado</th>
                                    <th>Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($matches)): ?>
                                    <tr>
                                        <td colspan="7" class="text-center">
                                            <div class="empty-state">
                                                <i class="fas fa-futbol"></i>
                                                <p>Nenhum jogo cadastrado</p>
                                                <a href="matches.php?action=create" class="btn btn-primary">
                                                    <i class="fas fa-plus"></i> Cadastrar Primeiro Jogo
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($matches as $match): ?>
                                        <tr>
                                            <td><?php echo date('d/m/Y', strtotime($match['data'])); ?></td>
                                            <td>
                                                <div class="match-teams">
                                                    <span><?php echo getTeamName($teams, $match['equipa_casa']); ?></span>
                                                    <span class="vs">vs</span>
                                                    <span><?php echo getTeamName($teams, $match['equipa_fora']); ?></span>
                                                </div>
                                            </td>
                                            <td><?php echo getStadiumName($stadiums, $match['estadio']); ?></td>
                                            <td>
                                                <span class="phase-badge phase-<?php echo $match['fase']; ?>">
                                                    <?php echo ucfirst($match['fase']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="status-badge status-<?php echo $match['status']; ?>">
                                                    <?php echo ucfirst($match['status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php if (isset($match['resultado'])): ?>
                                                    <span class="score">
                                                        <?php echo $match['resultado']['golos_casa']; ?> x <?php echo $match['resultado']['golos_fora']; ?>
                                                    </span>
                                                <?php else: ?>
                                                    <span class="no-score">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="action-buttons">
                                                    <a href="matches.php?action=edit&id=<?php echo $match['id']; ?>" class="btn btn-sm btn-primary" title="Editar">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    <a href="matches.php?action=live&id=<?php echo $match['id']; ?>" class="btn btn-sm btn-success" title="Gerenciar Ao Vivo">
                                                        <i class="fas fa-broadcast-tower"></i>
                                                    </a>
                                                    <a href="matches.php?action=delete&id=<?php echo $match['id']; ?>" class="btn btn-sm btn-danger" data-confirm="Tem certeza que deseja excluir este jogo?" title="Excluir">
                                                        <i class="fas fa-trash"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>

            <?php elseif ($action === 'create' || $action === 'edit'): ?>
                <!-- Formulário de Jogo -->
                <section class="content-section">
                    <div class="form-container">
                        <form method="POST" class="match-form">
                            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token'] ?? ''; ?>">
                            
                            <div class="form-grid">
                                <!-- Coluna Esquerda -->
                                <div class="form-column">
                                    <div class="form-group">
                                        <label for="equipa_casa_id">Time da Casa *</label>
                                        <select name="equipa_casa_id" id="equipa_casa_id" required>
                                            <option value="">Selecione...</option>
                                            <?php foreach ($teams as $team): ?>
                                                <option value="<?php echo $team['id']; ?>" <?php echo (isset($match['equipa_casa']) && $match['equipa_casa'] == $team['id']) ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($team['nome']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <div class="form-group">
                                        <label for="equipa_fora_id">Time Visitante *</label>
                                        <select name="equipa_fora_id" id="equipa_fora_id" required>
                                            <option value="">Selecione...</option>
                                            <?php foreach ($teams as $team): ?>
                                                <option value="<?php echo $team['id']; ?>" <?php echo (isset($match['equipa_fora']) && $match['equipa_fora'] == $team['id']) ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($team['nome']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <div class="form-group">
                                        <label for="estadio_id">Estádio *</label>
                                        <select name="estadio_id" id="estadio_id" required>
                                            <option value="">Selecione...</option>
                                            <?php foreach ($stadiums as $stadium): ?>
                                                <option value="<?php echo $stadium['id']; ?>" <?php echo (isset($match['estadio']) && $match['estadio'] == $stadium['id']) ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($stadium['nome']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <div class="form-group">
                                        <label for="fase">Fase do Torneio</label>
                                        <select name="fase" id="fase">
                                            <option value="grupo" <?php echo (isset($match['fase']) && $match['fase'] === 'grupo') ? 'selected' : ''; ?>>Fase de Grupos</option>
                                            <option value="round_of_32" <?php echo (isset($match['fase']) && $match['fase'] === 'round_of_32') ? 'selected' : ''; ?>>16-avos de Final</option>
                                            <option value="oitavas" <?php echo (isset($match['fase']) && $match['fase'] === 'oitavas') ? 'selected' : ''; ?>>Oitavas de Final</option>
                                            <option value="quartas" <?php echo (isset($match['fase']) && $match['fase'] === 'quartas') ? 'selected' : ''; ?>>Quartas de Final</option>
                                            <option value="semi" <?php echo (isset($match['fase']) && $match['fase'] === 'semi') ? 'selected' : ''; ?>>Semifinais</option>
                                            <option value="final" <?php echo (isset($match['fase']) && $match['fase'] === 'final') ? 'selected' : ''; ?>>Final</option>
                                            <option value="terceiro" <?php echo (isset($match['fase']) && $match['fase'] === 'terceiro') ? 'selected' : ''; ?>>Disputa de 3º Lugar</option>
                                        </select>
                                    </div>
                                </div>

                                <!-- Coluna Direita -->
                                <div class="form-column">
                                    <div class="form-group">
                                        <label for="data_jogo">Data do Jogo *</label>
                                        <input type="date" name="data_jogo" id="data_jogo" value="<?php echo $match['data'] ?? ''; ?>" required>
                                    </div>

                                    <div class="form-group">
                                        <label for="hora_jogo">Horário do Jogo *</label>
                                        <input type="time" name="hora_jogo" id="hora_jogo" value="<?php echo $match['hora'] ?? ''; ?>" required>
                                    </div>

                                    <div class="form-group">
                                        <label for="status">Status</label>
                                        <select name="status" id="status">
                                            <option value="agendado" <?php echo (isset($match['status']) && $match['status'] === 'agendado') ? 'selected' : ''; ?>>Agendado</option>
                                            <option value="ao_vivo" <?php echo (isset($match['status']) && $match['status'] === 'ao_vivo') ? 'selected' : ''; ?>>Ao Vivo</option>
                                            <option value="terminado" <?php echo (isset($match['status']) && $match['status'] === 'terminado') ? 'selected' : ''; ?>>Terminado</option>
                                        </select>
                                    </div>

                                    <!-- Resultado (apenas para jogos terminados) -->
                                    <div class="result-section" id="resultSection" style="display: none;">
                                        <h4>Resultado</h4>
                                        <div class="result-inputs">
                                            <div class="form-group">
                                                <label for="golos_casa">Gols Casa</label>
                                                <input type="number" name="golos_casa" id="golos_casa" min="0" value="<?php echo $match['resultado']['golos_casa'] ?? 0; ?>">
                                            </div>
                                            <div class="form-group">
                                                <label for="golos_fora">Gols Visitante</label>
                                                <input type="number" name="golos_fora" id="golos_fora" min="0" value="<?php echo $match['resultado']['golos_fora'] ?? 0; ?>">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="form-actions">
                                <a href="matches.php" class="btn btn-secondary">
                                    <i class="fas fa-arrow-left"></i>
                                    Voltar
                                </a>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save"></i>
                                    <?php echo $action === 'create' ? 'Cadastrar Jogo' : 'Atualizar Jogo'; ?>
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
        // Mostrar/ocultar campo de resultado
        document.getElementById('status').addEventListener('change', function() {
            const resultSection = document.getElementById('resultSection');
            if (this.value === 'terminado') {
                resultSection.style.display = 'block';
            } else {
                resultSection.style.display = 'none';
            }
        });

        // Verificar status inicial
        const statusSelect = document.getElementById('status');
        if (statusSelect && statusSelect.value === 'terminado') {
            document.getElementById('resultSection').style.display = 'block';
        }

        // Busca de jogos
        document.getElementById('searchMatches').addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase();
            const rows = document.querySelectorAll('.data-table tbody tr');
            
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(searchTerm) ? '' : 'none';
            });
        });

        // Filtro por status
        document.getElementById('filterStatus').addEventListener('change', function() {
            const filterValue = this.value;
            const rows = document.querySelectorAll('.data-table tbody tr');
            
            rows.forEach(row => {
                if (filterValue === '') {
                    row.style.display = '';
                } else {
                    const statusBadge = row.querySelector('.status-badge');
                    const status = statusBadge ? statusBadge.textContent.toLowerCase() : '';
                    row.style.display = status.includes(filterValue) ? '' : 'none';
                }
            });
        });
    </script>

    <!-- Estilos adicionais para esta página -->
    <style>
        .content-section {
            background: var(--bg-primary);
            border-radius: var(--radius-lg);
            padding: 25px;
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--border-light);
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 1px solid var(--border-light);
        }

        .section-header h2 {
            font-size: 20px;
            font-weight: 600;
            color: var(--text-primary);
        }

        .section-actions {
            display: flex;
            gap: 15px;
            align-items: center;
        }

        .search-box {
            position: relative;
        }

        .search-box input {
            padding: 8px 35px 8px 12px;
            border: 1px solid var(--border-color);
            border-radius: var(--radius-md);
            width: 250px;
            font-size: 14px;
        }

        .search-box i {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-secondary);
        }

        .filter-select {
            padding: 8px 12px;
            border: 1px solid var(--border-color);
            border-radius: var(--radius-md);
            font-size: 14px;
        }

        .table-container {
            overflow-x: auto;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            background: var(--bg-primary);
        }

        .data-table th,
        .data-table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid var(--border-light);
        }

        .data-table th {
            background: var(--bg-secondary);
            font-weight: 600;
            color: var(--text-primary);
            font-size: 13px;
            text-transform: uppercase;
        }

        .match-teams {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .match-teams .vs {
            color: var(--text-secondary);
            font-size: 12px;
        }

        .phase-badge,
        .status-badge {
            padding: 4px 8px;
            border-radius: var(--radius-sm);
            font-size: 11px;
            font-weight: 500;
            text-transform: uppercase;
        }

        .phase-grupo { background: var(--bg-secondary); color: var(--text-secondary); }
        .phase-round_of_32 { background: rgba(41, 128, 185, 0.1); color: var(--secondary-color); }
        .phase-oitavas { background: rgba(52, 152, 219, 0.1); color: var(--secondary-color); }
        .phase-quartas { background: rgba(142, 68, 173, 0.1); color: var(--info-color); }
        .phase-semi { background: rgba(243, 156, 18, 0.1); color: var(--warning-color); }
        .phase-final { background: rgba(39, 174, 96, 0.1); color: var(--success-color); }

        .status-agendado { background: var(--bg-secondary); color: var(--text-secondary); }
        .status-ao_vivo { background: rgba(231, 76, 60, 0.1); color: var(--danger-color); }
        .status-terminado { background: rgba(39, 174, 96, 0.1); color: var(--success-color); }

        .score {
            font-weight: 600;
            font-size: 16px;
        }

        .no-score {
            color: var(--text-secondary);
        }

        .action-buttons {
            display: flex;
            gap: 5px;
        }

        .form-container {
            max-width: 800px;
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
        }

        .form-column {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .match-form .form-group {
            margin-bottom: 0;
        }

        .match-form label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--text-primary);
        }

        .match-form input,
        .match-form select {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid var(--border-color);
            border-radius: var(--radius-md);
            font-size: 14px;
        }

        .match-form input:focus,
        .match-form select:focus {
            outline: none;
            border-color: var(--secondary-color);
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
        }

        .result-section {
            background: var(--bg-secondary);
            padding: 20px;
            border-radius: var(--radius-md);
            margin-top: 20px;
        }

        .result-section h4 {
            margin-bottom: 15px;
            color: var(--text-primary);
        }

        .result-inputs {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        .form-actions {
            display: flex;
            justify-content: flex-end;
            gap: 15px;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid var(--border-light);
        }

        @media (max-width: 768px) {
            .form-grid {
                grid-template-columns: 1fr;
                gap: 20px;
            }
            
            .section-actions {
                flex-direction: column;
                gap: 10px;
            }
            
            .search-box input {
                width: 200px;
            }
            
            .result-inputs {
                grid-template-columns: 1fr;
            }
        }
    </style>
</body>
</html>
