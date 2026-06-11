<?php
/**
 * CRUD de Seleções - Mundial 2026 Admin
 * Gestão completa de times/seleções
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/auth.php';

// Verificar autenticação
requireAdmin();

// Carregar classes necessárias
require_once __DIR__ . '/../backend/models/DataProvider.php';
require_once __DIR__ . '/../backend/config/TournamentConfig.php';

// Inicializar DataProvider
$dataProvider = new DataProvider();
$tournamentGroups = TournamentConfig::groups();

// Obter parâmetros da URL
$action = $_GET['action'] ?? 'list';
$id = $_GET['id'] ?? null;

// Processar ações
$message = '';
$error = '';

switch ($action) {
    case 'create':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $result = handleTeamCreate($_POST, $_FILES, $dataProvider);
            if ($result['success']) {
                $message = 'Seleção criada com sucesso!';
                $action = 'list';
            } else {
                $error = $result['error'];
            }
        }
        break;
        
    case 'edit':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $result = handleTeamUpdate($id, $_POST, $_FILES, $dataProvider);
            if ($result['success']) {
                $message = 'Seleção atualizada com sucesso!';
                $action = 'list';
            } else {
                $error = $result['error'];
            }
        }
        break;
        
    case 'delete':
        $result = handleTeamDelete($id, $dataProvider);
        if ($result['success']) {
            $message = 'Seleção excluída com sucesso!';
            $action = 'list';
        } else {
            $error = $result['error'];
        }
        break;
}

// Obter dados para os formulários
$teams = $dataProvider->getTeams();
$team = null;

if ($action === 'edit' && $id) {
    $team = $dataProvider->getTeamById($id);
    if (!$team) {
        $error = 'Seleção não encontrada!';
        $action = 'list';
    }
}

// Obter lista de seleções
$teamsList = $dataProvider->getTeams();

/**
 * Funções de processamento
 */
function handleTeamCreate($data, $files, $dataProvider) {
    // try { // Removido bloco try para depuração
        // Validar dados
        $required = ['nome', 'grupo', 'treinador'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                throw new Exception('Preencha todos os campos obrigatórios');
            }
        }
        
        // Validar grupo
        if (!TournamentConfig::isValidGroup($data['grupo'])) {
            throw new Exception('Grupo inválido');
        }
        
        // Verificar se existem grupos cadastrados no sistema
        $allGroups = $dataProvider->getGroups();
        if (empty($allGroups)) {
            throw new Exception('Nenhum grupo cadastrado no sistema. Por favor, cadastre os grupos (A-L) primeiro.');
        }
        
        // Obter o ID do grupo
        $group = $dataProvider->getGroupByLetter($data['grupo']);
        if (!$group || !isset($group['id'])) {
            throw new Exception('ID do grupo não encontrado para o grupo: ' . $data['grupo']);
        }
        
        // Processar upload do logo
        $logoPath = '';
        if (isset($files['logo']) && $files['logo']['error'] === UPLOAD_ERR_OK) {
            $uploadResult = handleLogoUpload($files['logo']);
            if (!is_array($uploadResult) || !$uploadResult['success']) {
                // Lança exceção para quebrar e mostrar o erro para depuração
                throw new Exception($uploadResult['error'] ?? 'Erro desconhecido no upload do logo.');
            }
            $logoPath = $uploadResult['path'];
        }

        // Gerar slug amigável para a seleção
        $slug = generateTeamSlug($data['nome']);

        // Preparar dados da seleção
        $teamData = [
            'nome' => $data['nome'],
            'slug' => $slug,
            'grupo_id' => $group['id'], // Passar grupo_id em vez de grupo
            'treinador' => $data['treinador'],
            'titulos_mundial' => (int)($data['titulos_mundial'] ?? 0),
            'fifa_ranking' => (int)($data['fifa_ranking'] ?? 999),
            'logo' => $logoPath ?: 'default-logo.png',
            'descricao' => $data['descricao'] ?? ''
        ];

        $newId = $dataProvider->createTeam($teamData);
        if (!$newId) {
            throw new Exception('Erro ao salvar a seleção no banco de dados.');
        }
        return ['success' => true, 'id' => $newId];
    // } catch (Exception $e) { // Removido bloco catch
    //     throw $e; // Relança a exceção para mostrar o erro bruto
    // }
}

function handleTeamUpdate($id, $data, $files, $dataProvider) {
    // try { // Removido bloco try para depuração
        if (!$id) {
            throw new Exception('ID da seleção não informado');
        }
        
        // Validar dados
        $required = ['nome', 'grupo', 'treinador'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                throw new Exception('Preencha todos os campos obrigatórios');
            }
        }
        
        // Validar grupo
        if (!TournamentConfig::isValidGroup($data['grupo'])) {
            throw new Exception('Grupo inválido');
        }
        
        // Verificar se existem grupos cadastrados no sistema
        $allGroups = $dataProvider->getGroups();
        if (empty($allGroups)) {
            throw new Exception('Nenhum grupo cadastrado no sistema. Por favor, cadastre os grupos (A-L) primeiro.');
        }

        // Obter o ID do grupo
        $group = $dataProvider->getGroupByLetter($data['grupo']);
        if (!$group || !isset($group['id'])) {
            throw new Exception('ID do grupo não encontrado para o grupo: ' . $data['grupo']);
        }

        // Gerar slug (caso o nome tenha mudado)
        $slug = generateTeamSlug($data['nome']);

        // Processar upload do logo se fornecido
        $logoPath = null;
        if (isset($files['logo']) && $files['logo']['error'] === UPLOAD_ERR_OK) {
            $uploadResult = handleLogoUpload($files['logo']);
            if (!is_array($uploadResult) || !$uploadResult['success']) {
                throw new Exception($uploadResult['error'] ?? 'Erro desconhecido no upload do logo.');
            }
            $logoPath = $uploadResult['path'];
        }
        
        // Preparar dados atualizados
        $teamData = [
            'nome' => $data['nome'],
            'slug' => $slug,
            'grupo_id' => $group['id'], // Passar grupo_id em vez de grupo
            'treinador' => $data['treinador'],
            'titulos_mundial' => (int)($data['titulos_mundial'] ?? 0),
            'fifa_ranking' => (int)($data['fifa_ranking'] ?? 999),
            'descricao' => $data['descricao'] ?? ''
        ];
        
        // Atualizar logo se fornecido
        if ($logoPath) {
            $teamData['logo'] = $logoPath;
        }
        
        $success = $dataProvider->updateTeam($id, $teamData);
        if (!$success) {
            throw new Exception('Erro ao atualizar a seleção.');
        }
        return ['success' => true];
    // } catch (Exception $e) { // Removido bloco catch
    //     throw $e; // Relança a exceção para mostrar o erro bruto
    // }
}

function handleTeamDelete($id, $dataProvider) {
    // try { // Removido bloco try para depuração
        if (!$id) {
            throw new Exception('ID da seleção não informado');
        }
        
        // Verificar se seleção existe
        $team = $dataProvider->getTeamById($id);
        if (!$team) {
            throw new Exception('Seleção não encontrada');
        }
        
        // Verificar se há jogadores vinculados
        $players = $dataProvider->getPlayersByTeam($id);
        if (!empty($players)) {
            throw new Exception('Não é possível excluir esta seleção pois existem jogadores vinculados');
        }
        
        $success = $dataProvider->deleteTeam($id);
        if (!$success) {
            throw new Exception('Erro ao excluir a seleção.');
        }
        return ['success' => true];
    // } catch (Exception $e) { // Removido bloco catch
    //     throw $e; // Relança a exceção para mostrar o erro bruto
    // }
}

function handleLogoUpload($file) {
    // try { // Removido bloco try para depuração
        // Validar tipo de arquivo
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $fileType = mime_content_type($file['tmp_name']);
        
        if (!in_array($fileType, $allowedTypes)) {
            throw new Exception('Tipo de arquivo não permitido. Use JPEG, PNG, GIF ou WebP.');
        }
        
        // Validar tamanho (máximo 2MB)
        $maxSize = 2 * 1024 * 1024; // 2MB
        if ($file['size'] > $maxSize) {
            throw new Exception('O arquivo é muito grande. Tamanho máximo: 2MB');
        }
        
        // Gerar nome único
        $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $fileName = 'team_' . time() . '_' . uniqid() . '.' . $extension;
        $uploadPath = '../uploads/teams/' . $fileName;
        
        // Criar diretório se não existir
        $uploadDir = dirname($uploadPath);
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        
        // Mover arquivo
        if (!move_uploaded_file($file['tmp_name'], $uploadPath)) {
            throw new Exception('Erro ao fazer upload do arquivo');
        }
        
        return ['success' => true, 'path' => 'uploads/teams/' . $fileName];
    // } catch (Exception $e) { // Removido bloco catch
    //     throw $e; // Relança a exceção para mostrar o erro bruto
    // }
}

/**
 * Gera um slug amigável para URL a partir de um nome
 */
function generateTeamSlug($name) {
    $slug = strtolower($name);
    $slug = preg_replace('/[^a-z0-9]/', '-', $slug);
    $slug = preg_replace('/-+/', '-', $slug);
    $slug = trim($slug, '-');
    
    return $slug;
}

function getTeamsByGroup($teams, $group) {
    $groupTeams = [];
    foreach ($teams as $team) {
        if ($team['grupo'] === $group) {
            $groupTeams[] = $team;
        }
    }
    return $groupTeams;
}

function getGroupStats($teams, $group) {
    $groupTeams = getTeamsByGroup($teams, $group);
    $totalTeams = count($groupTeams);
    $totalTitles = array_sum(array_column($groupTeams, 'titulos_mundial'));
    $teamsWithTitles = count(array_filter($groupTeams, fn($t) => $t['titulos_mundial'] > 0));
    
    return [
        'total' => $totalTeams,
        'titles' => $totalTitles,
        'teams_with_titles' => $teamsWithTitles,
        'avg_titles' => $totalTeams > 0 ? round($totalTitles / $totalTeams, 2) : 0
    ];
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Seleções - Mundial 2026 Admin</title>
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
                <li class="active">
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
                            echo 'Nova Seleção';
                            break;
                        case 'edit':
                            echo 'Editar Seleção';
                            break;
                        default:
                            echo 'Seleções';
                    }
                    ?>
                </h1>
            </div>
            <div class="header-right">
                <a href="teams.php?action=create" class="btn btn-primary">
                    <i class="fas fa-plus"></i>
                    Nova Seleção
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
                <!-- Estatísticas dos Grupos -->
                <section class="group-stats-section">
                    <h2>Estatísticas dos Grupos</h2>
                    <div class="stats-grid">
                        <?php foreach ($tournamentGroups as $group): ?>
                            <?php $stats = getGroupStats($teamsList, $group); ?>
                            <div class="stat-card group-stat">
                                <div class="stat-icon">
                                    <i class="fas fa-layer-group"></i>
                                </div>
                                <div class="stat-content">
                                    <h3>Grupo <?php echo $group; ?></h3>
                                    <div class="stat-details">
                                        <span><?php echo $stats['total']; ?> times</span>
                                        <span><?php echo $stats['titles']; ?> títulos</span>
                                        <span><?php echo $stats['teams_with_titles']; ?> com títulos</span>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </section>

                <!-- Lista de Seleções -->
                <section class="content-section">
                    <div class="section-header">
                        <h2>Lista de Seleções</h2>
                        <div class="section-actions">
                            <div class="search-box">
                                <input type="text" placeholder="Buscar seleções..." id="searchTeams">
                                <i class="fas fa-search"></i>
                            </div>
                            <select class="filter-select" id="filterGroup">
                                <option value="">Todos os Grupos</option>
                                <?php foreach ($tournamentGroups as $group): ?>
                                    <option value="<?php echo $group; ?>">Grupo <?php echo $group; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="teams-grid">
                        <?php if (empty($teamsList)): ?>
                            <div class="empty-state">
                                <i class="fas fa-flag"></i>
                                <p>Nenhuma seleção cadastrada</p>
                                <a href="teams.php?action=create" class="btn btn-primary">
                                    <i class="fas fa-plus"></i> Cadastrar Primeira Seleção
                                </a>
                            </div>
                        <?php else: ?>
                            <?php foreach ($teamsList as $team): ?>
                                <div class="team-card" data-group="<?php echo $team['grupo']; ?>">
                                    <div class="team-header">
                                        <div class="team-logo">
                                            <?php if ($team['logo']): ?>
                                                <img src="../<?php echo htmlspecialchars($team['logo']); ?>" alt="<?php echo htmlspecialchars($team['nome']); ?>">
                                            <?php else: ?>
                                                <i class="fas fa-flag"></i>
                                            <?php endif; ?>
                                        </div>
                                        <div class="team-info">
                                            <h3 class="team-name"><?php echo htmlspecialchars($team['nome']); ?></h3>
                                            <span class="team-group">Grupo <?php echo $team['grupo']; ?></span>
                                        </div>
                                    </div>
                                    <div class="team-details">
                                        <div class="detail-item">
                                            <i class="fas fa-user-tie"></i>
                                            <span>Treinador: <?php echo htmlspecialchars($team['treinador']); ?></span>
                                        </div>
                                        <div class="detail-item">
                                            <i class="fas fa-trophy"></i>
                                            <span><?php echo $team['titulos_mundial']; ?> título(s) mundial</span>
                                        </div>
                                        <div class="detail-item">
                                            <i class="fas fa-ranking-star"></i>
                                            <span>Ranking FIFA: <?php echo (int)($team['fifa_ranking'] ?? 999); ?></span>
                                        </div>
                                        <?php if ($team['descricao']): ?>
                                            <div class="team-description">
                                                <p><?php echo nl2br(htmlspecialchars($team['descricao'])); ?></p>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="team-actions">
                                        <a href="teams.php?action=edit&id=<?php echo $team['id']; ?>" class="btn btn-sm btn-primary" title="Editar">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="players.php?team_id=<?php echo $team['id']; ?>" class="btn btn-sm btn-info" title="Ver Jogadores">
                                            <i class="fas fa-users"></i>
                                        </a>
                                        <a href="teams.php?action=delete&id=<?php echo $team['id']; ?>" class="btn btn-sm btn-danger" data-confirm="Tem certeza que deseja excluir esta seleção?" title="Excluir">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </section>

            <?php elseif ($action === 'create' || $action === 'edit'): ?>
                <!-- Formulário de Seleção -->
                <section class="content-section">
                    <div class="form-container">
                        <form method="POST" class="team-form" enctype="multipart/form-data">
                            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token'] ?? ''; ?>">
                            
                            <div class="form-grid">
                                <!-- Coluna Esquerda -->
                                <div class="form-column">
                                    <div class="form-group">
                                        <label for="nome">Nome da Seleção *</label>
                                        <input type="text" id="nome" name="nome" value="<?php echo htmlspecialchars($team['nome'] ?? ''); ?>" required>
                                    </div>

                                    <div class="form-group">
                                        <label for="grupo">Grupo *</label>
                                        <select name="grupo" id="grupo" required>
                                            <option value="">Selecione...</option>
                                            <?php foreach ($tournamentGroups as $group): ?>
                                                <option value="<?php echo $group; ?>" <?php echo ($team['grupo'] ?? '') === $group ? 'selected' : ''; ?>>
                                                    Grupo <?php echo $group; ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <div class="form-group">
                                        <label for="treinador">Treinador *</label>
                                        <input type="text" id="treinador" name="treinador" value="<?php echo htmlspecialchars($team['treinador'] ?? ''); ?>" required>
                                    </div>

                                    <div class="form-group">
                                        <label for="titulos_mundial">Títulos Mundiais</label>
                                        <input type="number" id="titulos_mundial" name="titulos_mundial" value="<?php echo $team['titulos_mundial'] ?? 0; ?>" min="0">
                                    </div>

                                    <div class="form-group">
                                        <label for="fifa_ranking">Ranking FIFA</label>
                                        <input type="number" id="fifa_ranking" name="fifa_ranking" value="<?php echo $team['fifa_ranking'] ?? 999; ?>" min="1">
                                    </div>
                                </div>
                                <!-- Coluna Direita -->
                                <div class="form-column">
                                    <div class="form-group">
                                        <label for="logo">Logo da Seleção</label>
                                        <input type="file" id="logo" name="logo" accept="image/*">
                                        <small class="form-help">Formatos: JPEG, PNG, GIF, WebP. Tamanho máximo: 2MB</small>
                                        <?php if ($team && $team['logo']): ?>
                                            <div class="current-logo">
                                                <img src="../<?php echo htmlspecialchars($team['logo']); ?>" alt="Logo atual" style="max-width: 100px; max-height: 100px; margin-top: 10px;">
                                                <p>Logo atual</p>
                                            </div>
                                        <?php endif; ?>
                                    </div>

                                    <div class="form-group">
                                        <label for="descricao">Descrição</label>
                                        <textarea id="descricao" name="descricao" rows="6" class="rich-editor"><?php echo htmlspecialchars($team['descricao'] ?? ''); ?></textarea>
                                    </div>
                                </div>
                            </div>

                            <div class="form-actions">
                                <a href="teams.php" class="btn btn-secondary">
                                    <i class="fas fa-arrow-left"></i>
                                    Voltar
                                </a>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save"></i>
                                    <?php echo $action === 'create' ? 'Cadastrar Seleção' : 'Atualizar Seleção'; ?>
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
        // Busca de seleções
        document.getElementById('searchTeams').addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase();
            const cards = document.querySelectorAll('.team-card');
            
            cards.forEach(card => {
                const text = card.textContent.toLowerCase();
                card.style.display = text.includes(searchTerm) ? '' : 'none';
            });
        });

        // Filtro por grupo
        document.getElementById('filterGroup').addEventListener('change', function() {
            const filterValue = this.value;
            const cards = document.querySelectorAll('.team-card');
            
            cards.forEach(card => {
                if (filterValue === '') {
                    card.style.display = '';
                } else {
                    const teamGroup = card.dataset.group;
                    card.style.display = teamGroup === filterValue ? '' : 'none';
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
        .group-stats-section {
            margin-bottom: 30px;
        }

        .group-stats-section h2 {
            font-size: 20px;
            font-weight: 600;
            margin-bottom: 20px;
            color: var(--text-primary);
        }

        .group-stat .stat-details {
            display: flex;
            flex-direction: column;
            gap: 4px;
            font-size: 12px;
            color: var(--text-secondary);
        }

        .teams-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 25px;
        }

        .team-card {
            background: var(--bg-primary);
            border-radius: var(--radius-lg);
            padding: 25px;
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--border-light);
            transition: var(--transition);
        }

        .team-card:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }

        .team-header {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid var(--border-light);
        }

        .team-logo {
            width: 60px;
            height: 60px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: var(--bg-secondary);
            border-radius: var(--radius-md);
            overflow: hidden;
        }

        .team-logo img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .team-logo i {
            font-size: 24px;
            color: var(--text-secondary);
        }

        .team-info {
            flex: 1;
        }

        .team-name {
            font-size: 18px;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 5px;
        }

        .team-group {
            display: inline-block;
            background: var(--primary-color);
            color: var(--text-light);
            padding: 4px 8px;
            border-radius: var(--radius-sm);
            font-size: 12px;
            font-weight: 500;
        }

        .team-details {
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

        .team-description {
            background: var(--bg-secondary);
            padding: 15px;
            border-radius: var(--radius-md);
            margin-top: 10px;
        }

        .team-description p {
            margin: 0;
            font-size: 13px;
            line-height: 1.5;
            color: var(--text-primary);
        }

        .team-actions {
            display: flex;
            gap: 8px;
            justify-content: flex-end;
        }

        .form-container {
            max-width: 900px;
        }

        .team-form .form-group {
            margin-bottom: 20px;
        }

        .team-form label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--text-primary);
        }

        .team-form input,
        .team-form select,
        .team-form textarea {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid var(--border-color);
            border-radius: var(--radius-md);
            font-size: 14px;
        }

        .team-form textarea {
            resize: vertical;
            min-height: 120px;
        }

        .team-form input:focus,
        .team-form select:focus,
        .team-form textarea:focus {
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

        .current-logo {
            margin-top: 10px;
            text-align: center;
        }

        .current-logo img {
            border: 1px solid var(--border-light);
            border-radius: var(--radius-md);
        }

        .current-logo p {
            margin: 5px 0 0 0;
            font-size: 12px;
            color: var(--text-secondary);
        }

        @media (max-width: 768px) {
            .teams-grid {
                grid-template-columns: 1fr;
            }
            
            .team-header {
                flex-direction: column;
                text-align: center;
                gap: 10px;
            }
            
            .team-details {
                text-align: center;
            }
            
            .team-actions {
                justify-content: center;
            }
        }
    </style>
</body>
</html>
