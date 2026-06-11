<?php
/**
 * Gestão de Grupos - Mundial 2026 Admin
 * Controle dos grupos da competição
 */

require_once __DIR__ . '/auth.php';

// Verificar autenticação
requireAdmin();

// Carregar classes necessárias
require_once __DIR__ . '/../backend/models/DataProvider.php';
require_once __DIR__ . '/../backend/config/TournamentConfig.php';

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
            try {
                $name = strtoupper(trim($_POST['nome']));
                if (empty($name)) throw new Exception('O nome do grupo é obrigatório.');
                
                if (!TournamentConfig::isValidGroup($name)) throw new Exception('Grupo invalido. Use uma letra de A a L.');
                $groupData = ['nome' => $name];
                $newId = $dataProvider->createGroup($groupData);
                
                if ($newId) {
                    $message = 'Grupo criado com sucesso!';
                    $action = 'list';
                } else {
                    $error = 'Erro ao criar o grupo.';
                }
            } catch (Exception $e) {
                $error = $e->getMessage();
            }
        }
        break;
        
    case 'edit':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                $name = strtoupper(trim($_POST['nome']));
                if (!TournamentConfig::isValidGroup($name)) throw new Exception('Grupo invalido. Use uma letra de A a L.');
                $success = $dataProvider->updateGroup($id, ['nome' => $name]);
                if ($success) {
                    $message = 'Grupo atualizado com sucesso!';
                    $action = 'list';
                } else {
                    $error = 'Erro ao atualizar o grupo.';
                }
            } catch (Exception $e) {
                $error = $e->getMessage();
            }
        }
        break;
        
    case 'delete':
        $success = $dataProvider->deleteGroup($id);
        if ($success) {
            $message = 'Grupo excluído com sucesso!';
            $action = 'list';
        } else {
            $error = 'Erro ao excluir o grupo. Verifique se existem seleções vinculadas.';
        }
        break;
}

// Obter dados
$groups = $dataProvider->getGroups();
$group = null;

if ($action === 'edit' && $id) {
    $group = $dataProvider->getGroupById($id);
    if (!$group) {
        $error = 'Grupo não encontrado!';
        $action = 'list';
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Grupos - Mundial 2026 Admin</title>
    <link rel="stylesheet" href="assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <aside class="sidebar">
        <div class="sidebar-header">
            <div class="logo"><i class="fas fa-trophy"></i><span>Mundial 2026</span></div>
            <div class="admin-info"><i class="fas fa-user-shield"></i><span>Admin</span></div>
        </div>
        <nav class="sidebar-nav">
            <ul>
                <li><a href="index.php"><i class="fas fa-tachometer-alt"></i><span>Dashboard</span></a></li>
                <li><a href="matches.php"><i class="fas fa-futbol"></i><span>Jogos</span></a></li>
                <li><a href="live-matches.php"><i class="fas fa-broadcast-tower"></i><span>Jogos Ao Vivo</span></a></li>
                <li><a href="teams.php"><i class="fas fa-flag"></i><span>Seleções</span></a></li>
                <li><a href="players.php"><i class="fas fa-users"></i><span>Jogadores</span></a></li>
                <li class="active"><a href="groups.php"><i class="fas fa-layer-group"></i><span>Grupos</span></a></li>
                <li><a href="stadiums.php"><i class="fas fa-university"></i><span>Estádios</span></a></li>
                <li><a href="news.php"><i class="fas fa-newspaper"></i><span>Notícias</span></a></li>
                <li><a href="ads.php"><i class="fas fa-ad"></i><span>Publicidade</span></a></li>
                <li><a href="users.php"><i class="fas fa-user-cog"></i><span>Usuários</span></a></li>
            </ul>
        </nav>
        <div class="sidebar-footer">
            <a href="../logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i><span>Sair</span></a>
        </div>
    </aside>

    <main class="main-content">
        <header class="header">
            <div class="header-left">
                <button class="sidebar-toggle" id="sidebarToggle"><i class="fas fa-bars"></i></button>
                <h1 class="page-title"><?php echo ($action === 'create' ? 'Novo Grupo' : ($action === 'edit' ? 'Editar Grupo' : 'Grupos')); ?></h1>
            </div>
            <div class="header-right">
                <a href="groups.php?action=create" class="btn btn-primary"><i class="fas fa-plus"></i> Novo Grupo</a>
            </div>
        </header>

        <div class="dashboard-content">
            <?php if ($message): ?>
                <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-danger"><i class="fas fa-exclamation-triangle"></i> <?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <?php if ($action === 'list'): ?>
                <section class="content-section">
                    <div class="section-header">
                        <h2>Classificação por Grupo</h2>
                    </div>

                    <div class="groups-grid-admin">
                        <?php if (empty($groups)): ?>
                            <div class="empty-state">
                                <i class="fas fa-layer-group"></i>
                                <p>Nenhum grupo cadastrado.</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($groups as $g): 
                                $standings = $dataProvider->calculateGroupStandings($g['nome']);
                            ?>
                                <div class="group-admin-card">
                                    <div class="group-admin-header">
                                        <h3>Grupo <?php echo htmlspecialchars($g['nome']); ?></h3>
                                        <div class="group-actions">
                                            <a href="groups.php?action=edit&id=<?php echo $g['id']; ?>" title="Editar Grupo"><i class="fas fa-edit"></i></a>
                                            <a href="groups.php?action=delete&id=<?php echo $g['id']; ?>" class="text-danger" onclick="return confirm('Excluir este grupo?')" title="Excluir Grupo"><i class="fas fa-trash"></i></a>
                                        </div>
                                    </div>
                                    <div class="table-container">
                                        <table class="data-table standings-mini">
                                            <thead>
                                                <tr>
                                                    <th>Pos</th>
                                                    <th>Seleção</th>
                                                    <th>P</th>
                                                    <th>J</th>
                                                    <th>GM</th>
                                                    <th>GS</th>
                                                    <th>SG</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php if (empty($standings)): ?>
                                                    <tr><td colspan="7" class="text-center">Sem dados de classificação.</td></tr>
                                                <?php else: ?>
                                                    <?php foreach ($standings as $index => $row): ?>
                                                        <tr class="<?php echo $index < 2 ? 'row-qualified' : ($index === 2 ? 'row-third' : ''); ?>">
                                                            <td><?php echo $index + 1; ?>º</td>
                                                            <td>
                                                                <div class="team-cell">
                                                                    <span class="team-logo-xs"><?php echo $row['team_logo']; ?></span>
                                                                    <span class="team-name-xs" title="<?php echo htmlspecialchars($row['team_nome']); ?>">
                                                                        <?php echo htmlspecialchars($row['team_nome']); ?>
                                                                    </span>
                                                                </div>
                                                            </td>
                                                            <td><strong><?php echo $row['pontos']; ?></strong></td>
                                                            <td><?php echo $row['jogos']; ?></td>
                                                            <td><?php echo $row['golos_marcados']; ?></td>
                                                            <td><?php echo $row['golos_sofridos']; ?></td>
                                                            <td><?php echo $row['saldo']; ?></td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                <?php endif; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </section>
            <?php elseif ($action === 'create' || $action === 'edit'): ?>
                <section class="content-section">
                    <div class="form-container">
                        <form method="POST" class="admin-form">
                            <div class="form-group">
                                <label>Letra do Grupo (A-L) *</label>
                                <input type="text" name="nome" maxlength="1" style="text-transform: uppercase;" value="<?php echo htmlspecialchars($group['nome'] ?? ''); ?>" required>
                            </div>
                            <div class="form-actions">
                                <a href="groups.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Voltar</a>
                                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Salvar Grupo</button>
                            </div>
                        </form>
                    </div>
                </section>
            <?php endif; ?>
        </div>
    </main>

    <script>
        document.getElementById('sidebarToggle').addEventListener('click', () => {
            document.querySelector('.sidebar').classList.toggle('collapsed');
        });
    </script>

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
        .table-container {
            overflow-x: auto;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
        }
        .data-table th, .data-table td {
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
        .action-buttons {
            display: flex;
            gap: 5px;
        }
        .form-container {
            max-width: 500px;
        }
        .admin-form .form-group {
            margin-bottom: 20px;
        }
        .admin-form label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--text-primary);
        }
        .admin-form input {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid var(--border-color);
            border-radius: var(--radius-md);
            font-size: 14px;
        }
        .form-actions {
            display: flex;
            justify-content: flex-end;
            gap: 15px;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid var(--border-light);
        }
        
        /* Novos estilos para o Grid de Grupos */
        .groups-grid-admin {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(380px, 1fr));
            gap: 20px;
        }
        .group-admin-card {
            background: var(--bg-primary);
            border-radius: var(--radius-md);
            border: 1px solid var(--border-light);
            overflow: hidden;
            box-shadow: var(--shadow-sm);
        }
        .group-admin-header {
            background: var(--bg-secondary);
            padding: 10px 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid var(--border-light);
        }
        .group-admin-header h3 {
            margin: 0;
            font-size: 15px;
            color: var(--primary-color);
        }
        .standings-mini th, .standings-mini td {
            padding: 8px 10px !important;
            font-size: 12px !important;
        }
        .team-cell {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .team-name-xs {
            font-weight: 500;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 110px;
        }
        .row-qualified { background-color: rgba(39, 174, 96, 0.05); }
        .row-third { background-color: rgba(241, 196, 15, 0.05); }
        .group-actions a { margin-left: 10px; color: var(--text-secondary); }
        .group-actions a:hover { color: var(--primary-color); }
    </style>
</body>
</html>
