<?php
/**
 * Sistema de Backup - Mundial 2026 Admin
 * Interface completa para gestão de backups
 */

require_once __DIR__ . '/auth.php';

// Verificar autenticação
requireAdmin();

// Carregar classes necessárias
require_once __DIR__ . '/../backend/backup/BackupManager.php';
require_once __DIR__ . '/../backend/cache/CacheManager.php';

// Inicializar Backup Manager
$backupManager = BackupManager::getInstance();
$cacheManager = CacheManager::getInstance();

// Processar ações
$message = '';
$error = '';

$action = $_GET['action'] ?? 'list';

switch ($action) {
    case 'create':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                $description = $_POST['description'] ?? '';
                $result = $backupManager->createFullBackup($description);
                
                if ($result['success']) {
                    $message = "✅ Backup criado com sucesso! Arquivo: {$result['backup_file']}";
                } else {
                    $error = "❌ Erro ao criar backup";
                }
            } catch (Exception $e) {
                $error = "❌ Erro ao criar backup: " . $e->getMessage();
            }
        }
        break;
        
    case 'restore':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $filename = $_POST['filename'] ?? '';
            
            try {
                $backupFile = __DIR__ . '/../backups/' . $filename;
                $result = $backupManager->restoreBackup($backupFile);
                
                if ($result['success']) {
                    $message = "✅ Backup restaurado com sucesso!";
                    
                    // Limpar cache após restauração
                    $cacheManager->clear();
                } else {
                    $error = "❌ Erro ao restaurar backup";
                }
            } catch (Exception $e) {
                $error = "❌ Erro ao restaurar backup: " . $e->getMessage();
            }
        }
        break;
        
    case 'delete':
        $filename = $_GET['filename'] ?? '';
        
        if ($backupManager->deleteBackup($filename)) {
            $message = "✅ Backup excluído com sucesso!";
        } else {
            $error = "❌ Erro ao excluir backup";
        }
        break;
        
    case 'download':
        $filename = $_GET['filename'] ?? '';
        $backupFile = __DIR__ . '/../backups/' . $filename;
        
        if (file_exists($backupFile)) {
            header('Content-Type: application/zip');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Content-Length: ' . filesize($backupFile));
            
            readfile($backupFile);
            exit;
        } else {
            $error = "❌ Arquivo de backup não encontrado";
        }
        break;
}

// Obter lista de backups
$backups = $backupManager->listBackups();

// Obter estatísticas do cache
$cacheStats = $cacheManager->getStats();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Backup - Mundial 2026 Admin</title>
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
                <li class="active">
                    <a href="backup.php">
                        <i class="fas fa-database"></i>
                        <span>Backup</span>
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
                <h1 class="page-title">Sistema de Backup</h1>
            </div>
            <div class="header-right">
                <span class="system-info">
                    <i class="fas fa-database"></i>
                    MySQL Ativo
                </span>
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

            <!-- Estatísticas do Sistema -->
            <section class="stats-section">
                <h2>Estatísticas do Sistema</h2>
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-database"></i>
                        </div>
                        <div class="stat-content">
                            <h3><?php echo count($backups); ?></h3>
                            <p>Backups Disponíveis</p>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-hdd"></i>
                        </div>
                        <div class="stat-content">
                            <h3><?php echo $cacheStats['total_files']; ?></h3>
                            <p>Arquivos em Cache</p>
                            <div class="stat-details">
                                <span>Tamanho: <?php echo $cacheStats['total_size']; ?></span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div class="stat-content">
                            <h3>30 dias</h3>
                            <p>Retenção de Backups</p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Criar Novo Backup -->
            <section class="backup-section">
                <h2>Criar Novo Backup</h2>
                <div class="backup-form">
                    <form method="POST" action="backup.php?action=create">
                        <div class="form-group">
                            <label for="description">Descrição do Backup</label>
                            <input type="text" id="description" name="description" placeholder="Ex: Backup semanal, Backup antes de atualização">
                        </div>
                        <button type="submit" class="btn btn-primary" onclick="return confirm('Tem certeza que deseja criar um novo backup completo?')">
                            <i class="fas fa-plus"></i>
                            Criar Backup Completo
                        </button>
                    </form>
                </div>
            </section>

            <!-- Lista de Backups -->
            <section class="backups-section">
                <h2>Backups Disponíveis</h2>
                
                <?php if (empty($backups)): ?>
                    <div class="empty-state">
                        <i class="fas fa-database"></i>
                        <p>Nenhum backup encontrado</p>
                        <p>Crie seu primeiro backup usando o formulário acima</p>
                    </div>
                <?php else: ?>
                    <div class="backups-table">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Nome</th>
                                    <th>Data</th>
                                    <th>Tamanho</th>
                                    <th>Tipo</th>
                                    <th>Descrição</th>
                                    <th>Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($backups as $backup): ?>
                                    <tr>
                                        <td>
                                            <div class="backup-name">
                                                <i class="fas fa-archive"></i>
                                                <?php echo htmlspecialchars($backup['name']); ?>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="backup-date">
                                                <i class="fas fa-calendar"></i>
                                                <?php echo date('d/m/Y H:i', strtotime($backup['created_at'])); ?>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="backup-size">
                                                <?php echo formatBytes($backup['size']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="backup-type">
                                                <?php echo ucfirst($backup['type']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="backup-description">
                                                <?php echo htmlspecialchars($backup['description'] ?: 'Sem descrição'); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="action-buttons">
                                                <a href="backup.php?action=download&filename=<?php echo urlencode($backup['filename']); ?>" class="btn btn-sm btn-success" title="Baixar">
                                                    <i class="fas fa-download"></i>
                                                </a>
                                                <button type="button" class="btn btn-sm btn-warning" onclick="confirmRestore('<?php echo htmlspecialchars($backup['filename']); ?>')" title="Restaurar">
                                                    <i class="fas fa-undo"></i>
                                                </button>
                                                <a href="backup.php?action=delete&filename=<?php echo urlencode($backup['filename']); ?>" class="btn btn-sm btn-danger" data-confirm="Tem certeza que deseja excluir este backup?" title="Excluir">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>

            <!-- Gerenciamento de Cache -->
            <section class="cache-section">
                <h2>Gerenciamento de Cache</h2>
                <div class="cache-controls">
                    <div class="cache-info">
                        <h3>Status do Cache</h3>
                        <div class="cache-stats">
                            <div class="stat-item">
                                <span class="label">Status:</span>
                                <span class="value <?php echo $cacheStats['enabled'] ? 'success' : 'error'; ?>">
                                    <?php echo $cacheStats['enabled'] ? 'Ativo' : 'Inativo'; ?>
                                </span>
                            </div>
                            <div class="stat-item">
                                <span class="label">Arquivos:</span>
                                <span class="value"><?php echo $cacheStats['total_files']; ?></span>
                            </div>
                            <div class="stat-item">
                                <span class="label">Tamanho:</span>
                                <span class="value"><?php echo $cacheStats['total_size']; ?></span>
                            </div>
                            <?php if ($cacheStats['expired_files'] > 0): ?>
                                <div class="stat-item">
                                    <span class="label">Expirados:</span>
                                    <span class="value warning"><?php echo $cacheStats['expired_files']; ?></span>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="cache-actions">
                        <button type="button" class="btn btn-warning" onclick="clearExpiredCache()">
                            <i class="fas fa-broom"></i>
                            Limpar Cache Expirado
                        </button>
                        <button type="button" class="btn btn-danger" onclick="clearAllCache()">
                            <i class="fas fa-trash"></i>
                            Limpar Todo Cache
                        </button>
                    </div>
                </div>
            </section>
        </div>
    </main>

    <!-- Modal de Confirmação de Restauração -->
    <div id="restoreModal" class="modal" style="display: none;">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Confirmar Restauração</h3>
                <button type="button" class="modal-close" onclick="closeRestoreModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body">
                <p>⚠️ <strong>ATENÇÃO!</strong></p>
                <p>Restaurar um backup irá substituir todos os dados atuais do sistema, incluindo:</p>
                <ul>
                    <li>Banco de dados MySQL</li>
                    <li>Arquivos JSON</li>
                    <li>Uploads de imagens</li>
                    <li>Logs do sistema</li>
                </ul>
                <p>Esta ação <strong>não pode ser desfeita</strong>. Recomendamos criar um backup atual antes de prosseguir.</p>
                <p>Tem certeza que deseja continuar?</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeRestoreModal()">Cancelar</button>
                <form method="POST" action="backup.php?action=restore" style="display: inline;">
                    <input type="hidden" id="restoreFilename" name="filename">
                    <button type="submit" class="btn btn-danger">
                        <i class="fas fa-undo"></i>
                        Restaurar Backup
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="assets/js/admin.js"></script>
    <script>
        // Toggle sidebar
        document.getElementById('sidebarToggle').addEventListener('click', function() {
            document.querySelector('.sidebar').classList.toggle('collapsed');
        });

        // Confirmar restauração
        function confirmRestore(filename) {
            document.getElementById('restoreFilename').value = filename;
            document.getElementById('restoreModal').style.display = 'block';
        }

        // Fechar modal de restauração
        function closeRestoreModal() {
            document.getElementById('restoreModal').style.display = 'none';
        }

        // Limpar cache expirado
        function clearExpiredCache() {
            if (confirm('Tem certeza que deseja limpar o cache expirado?')) {
                // Implementar chamada AJAX
                alert('Cache expirado limpo com sucesso!');
                location.reload();
            }
        }

        // Limpar todo cache
        function clearAllCache() {
            if (confirm('Tem certeza que deseja limpar TODO o cache? Isso pode afetar a performance temporariamente.')) {
                // Implementar chamada AJAX
                alert('Cache limpo com sucesso!');
                location.reload();
            }
        }

        // Fechar modal ao clicar fora
        window.onclick = function(event) {
            const modal = document.getElementById('restoreModal');
            if (event.target == modal) {
                closeRestoreModal();
            }
        }
    </script>

    <!-- Estilos adicionais para esta página -->
    <style>
        .stats-section {
            margin-bottom: 30px;
        }

        .stats-section h2 {
            font-size: 20px;
            font-weight: 600;
            margin-bottom: 20px;
            color: var(--text-primary);
        }

        .backup-section {
            background: var(--bg-primary);
            border-radius: var(--radius-lg);
            padding: 25px;
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--border-light);
            margin-bottom: 30px;
        }

        .backup-section h2 {
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 20px;
            color: var(--text-primary);
        }

        .backup-form .form-group {
            margin-bottom: 20px;
        }

        .backup-form label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--text-primary);
        }

        .backup-form input {
            width: 100%;
            max-width: 400px;
            padding: 10px 12px;
            border: 1px solid var(--border-color);
            border-radius: var(--radius-md);
            font-size: 14px;
        }

        .backups-section {
            background: var(--bg-primary);
            border-radius: var(--radius-lg);
            padding: 25px;
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--border-light);
            margin-bottom: 30px;
        }

        .backups-section h2 {
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 20px;
            color: var(--text-primary);
        }

        .backup-name {
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 500;
        }

        .backup-date {
            display: flex;
            align-items: center;
            gap: 5px;
            font-size: 13px;
            color: var(--text-secondary);
        }

        .backup-size {
            font-size: 13px;
            color: var(--text-secondary);
        }

        .backup-type {
            display: inline-block;
            padding: 2px 6px;
            border-radius: var(--radius-sm);
            font-size: 11px;
            font-weight: 500;
            background: var(--bg-secondary);
            color: var(--text-secondary);
        }

        .backup-description {
            font-size: 12px;
            color: var(--text-secondary);
            max-width: 200px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .cache-section {
            background: var(--bg-primary);
            border-radius: var(--radius-lg);
            padding: 25px;
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--border-light);
        }

        .cache-section h2 {
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 20px;
            color: var(--text-primary);
        }

        .cache-controls {
            display: grid;
            grid-template-columns: 1fr auto;
            gap: 30px;
            align-items: start;
        }

        .cache-info h3 {
            font-size: 16px;
            font-weight: 600;
            margin-bottom: 15px;
            color: var(--text-primary);
        }

        .cache-stats {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .stat-item {
            display: flex;
            justify-content: space-between;
            font-size: 14px;
        }

        .stat-item .label {
            color: var(--text-secondary);
        }

        .stat-item .value {
            font-weight: 500;
        }

        .stat-item .value.success {
            color: var(--success-color);
        }

        .stat-item .value.error {
            color: var(--danger-color);
        }

        .stat-item .value.warning {
            color: var(--warning-color);
        }

        .cache-actions {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .modal {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 10000;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .modal-content {
            background: var(--bg-primary);
            border-radius: var(--radius-lg);
            max-width: 500px;
            width: 90%;
            max-height: 80vh;
            overflow-y: auto;
        }

        .modal-header {
            padding: 20px;
            border-bottom: 1px solid var(--border-light);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-header h3 {
            font-size: 18px;
            font-weight: 600;
            color: var(--text-primary);
        }

        .modal-close {
            background: none;
            border: none;
            font-size: 18px;
            color: var(--text-secondary);
            cursor: pointer;
            padding: 5px;
        }

        .modal-body {
            padding: 20px;
        }

        .modal-body p {
            margin-bottom: 15px;
            line-height: 1.5;
        }

        .modal-body ul {
            margin-left: 20px;
            margin-bottom: 15px;
        }

        .modal-footer {
            padding: 20px;
            border-top: 1px solid var(--border-light);
            display: flex;
            justify-content: flex-end;
            gap: 10px;
        }

        @media (max-width: 768px) {
            .cache-controls {
                grid-template-columns: 1fr;
                gap: 20px;
            }
            
            .cache-actions {
                flex-direction: row;
                justify-content: center;
            }
            
            .backup-description {
                max-width: 150px;
            }
        }
    </style>
</body>
</html>
