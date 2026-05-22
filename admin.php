<?php
/**
 * Dashboard Admin - Mundial 2026
 */

session_start();

require_once __DIR__ . '/admin/auth.php';
requireAdmin();

header('Location: admin/index.php');
exit;

// Verificar se está logado e é admin
// Compatibilidade: o dashboard oficial fica em /admin/index.php.

require_once 'backend/config/config.php';
require_once 'backend/config/database.php';
require_once 'backend/controllers/AdminController.php';

// Conexão com banco
$database = new Database();
$db = $database->connect();

// Criar controller admin
$adminController = new AdminController($db);

// Obter estatísticas
$statsResult = $adminController->getSystemStats();
$stats = $statsResult['success'] ? $statsResult['stats'] : [];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - Mundial 2026</title>
    <meta name="description" content="Painel administrativo do Mundial 2026">
    
    <!-- CSS -->
    <link rel="stylesheet" href="frontend/css/style.css">
    <style>
        .admin-container {
            min-height: 100vh;
            background: #f8f9fa;
        }
        
        .admin-header {
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            color: white;
            padding: 1rem 0;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .admin-header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .admin-title {
            font-size: 1.5rem;
            font-weight: bold;
        }
        
        .admin-user {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .admin-sidebar {
            width: 250px;
            background: white;
            min-height: calc(100vh - 80px);
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
            position: fixed;
            left: 0;
            top: 80px;
        }
        
        .admin-nav {
            padding: 1rem 0;
        }
        
        .admin-nav a {
            display: block;
            padding: 1rem 1.5rem;
            color: #333;
            text-decoration: none;
            transition: background 0.3s;
            border-left: 3px solid transparent;
        }
        
        .admin-nav a:hover,
        .admin-nav a.active {
            background: #f8f9fa;
            border-left-color: #1e3c72;
        }
        
        .admin-content {
            margin-left: 250px;
            padding: 2rem;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            transition: transform 0.3s;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-icon {
            font-size: 2.5rem;
            margin-bottom: 1rem;
        }
        
        .stat-value {
            font-size: 2rem;
            font-weight: bold;
            color: #1e3c72;
            margin-bottom: 0.5rem;
        }
        
        .stat-label {
            color: #666;
            font-size: 0.9rem;
        }
        
        .admin-section {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }
        
        .section-title {
            font-size: 1.5rem;
            color: #1e3c72;
            margin-bottom: 1.5rem;
            font-weight: bold;
        }
        
        .table-container {
            overflow-x: auto;
        }
        
        .admin-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .admin-table th,
        .admin-table td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid #e9ecef;
        }
        
        .admin-table th {
            background: #f8f9fa;
            font-weight: bold;
            color: #1e3c72;
        }
        
        .admin-table tr:hover {
            background: #f8f9fa;
        }
        
        .btn-admin {
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 0.9rem;
            font-weight: 500;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
        }
        
        .btn-primary {
            background: #1e3c72;
            color: white;
        }
        
        .btn-primary:hover {
            background: #2a5298;
        }
        
        .btn-danger {
            background: #dc3545;
            color: white;
        }
        
        .btn-danger:hover {
            background: #c82333;
        }
        
        .btn-success {
            background: #28a745;
            color: white;
        }
        
        .btn-success:hover {
            background: #218838;
        }
        
        .btn-warning {
            background: #ffc107;
            color: #333;
        }
        
        .btn-warning:hover {
            background: #e0a800;
        }
        
        .favorite-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem;
            background: #f8f9fa;
            border-radius: 8px;
            margin-bottom: 0.5rem;
        }
        
        .log-entry {
            padding: 1rem;
            border-left: 4px solid #e9ecef;
            margin-bottom: 1rem;
        }
        
        .log-entry.info { border-left-color: #17a2b8; }
        .log-entry.warning { border-left-color: #ffc107; }
        .log-entry.error { border-left-color: #dc3545; }
        
        .log-time {
            font-size: 0.85rem;
            color: #666;
            margin-bottom: 0.5rem;
        }
        
        .log-level {
            display: inline-block;
            padding: 0.2rem 0.5rem;
            border-radius: 4px;
            font-size: 0.75rem;
            font-weight: bold;
            margin-right: 0.5rem;
        }
        
        .log-level.INFO { background: #d1ecf1; color: #0c5460; }
        .log-level.WARNING { background: #fff3cd; color: #856404; }
        .log-level.ERROR { background: #f8d7da; color: #721c24; }
        
        @media (max-width: 768px) {
            .admin-sidebar {
                width: 200px;
            }
            
            .admin-content {
                margin-left: 200px;
                padding: 1rem;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <!-- Header Admin -->
        <header class="admin-header">
            <div class="container">
                <div class="admin-header-content">
                    <div class="admin-title">🏆 Dashboard Admin</div>
                    <div class="admin-user">
                        <span>👤 <?php echo htmlspecialchars($_SESSION['username']); ?></span>
                        <a href="index.php" class="btn-admin btn-primary">Ver Site</a>
                        <a href="admin/news.php" class="btn-admin btn-success">📰 Notícias</a>
                    <a href="jogos.php" class="btn-admin btn-success">⚽ Jogos</a>
                        <a href="?logout=1" class="btn-admin btn-danger">Sair</a>
                    </div>
                </div>
            </div>
        </header>

        <!-- Sidebar -->
        <aside class="admin-sidebar">
            <nav class="admin-nav">
                <a href="#dashboard" class="active">📊 Dashboard</a>
                <a href="#users">👥 Usuários</a>
                <a href="#favorites">⭐ Favoritos</a>
                <a href="#cache">💾 Cache</a>
                <a href="#logs">📋 Logs</a>
                <a href="#config">⚙️ Config</a>
            </nav>
        </aside>

        <!-- Main Content -->
        <main class="admin-content">
            <!-- Estatísticas -->
            <section id="dashboard">
                <h2 class="section-title">📊 Estatísticas do Sistema</h2>
                
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon">👥</div>
                        <div class="stat-value"><?php echo number_format($stats['total_users'] ?? 0); ?></div>
                        <div class="stat-label">Total de Usuários</div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">📈</div>
                        <div class="stat-value">+<?php echo number_format($stats['users_today'] ?? 0); ?></div>
                        <div class="stat-label">Novos Usuários Hoje</div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">⭐</div>
                        <div class="stat-value"><?php echo number_format($stats['total_favorites'] ?? 0); ?></div>
                        <div class="stat-label">Total de Favoritos</div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon">💾</div>
                        <div class="stat-value"><?php echo $stats['cache_size'] ?? '0 B'; ?></div>
                        <div class="stat-label">Tamanho do Cache</div>
                    </div>
                </div>

                <!-- Times Mais Favoritados -->
                <div class="admin-section">
                    <h3 class="section-title">⭐ Times Mais Favoritados</h3>
                    <div class="table-container">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>Time</th>
                                    <th>Favoritos</th>
                                    <th>Popularidade</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($stats['top_favorites'])): ?>
                                    <?php foreach ($stats['top_favorites'] as $team): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($team['team_name']); ?></td>
                                            <td><?php echo number_format($team['count']); ?></td>
                                            <td>
                                                <div style="background: #e9ecef; border-radius: 10px; overflow: hidden; height: 20px;">
                                                    <div style="background: #1e3c72; width: <?php echo min($team['count'] * 10, 100); ?>%; height: 100%;"></div>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="3">Nenhum favorito registrado</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            <!-- Logs do Sistema -->
            <section id="logs">
                <h2 class="section-title">📋 Logs do Sistema</h2>
                <div class="admin-section">
                    <?php
                    $logsResult = $adminController->getSystemLogs(10);
                    $logs = $logsResult['success'] ? $logsResult['logs'] : [];
                    ?>
                    
                    <?php if (!empty($logs)): ?>
                        <?php foreach ($logs as $log): ?>
                            <div class="log-entry <?php echo strtolower($log['level']); ?>">
                                <div class="log-time"><?php echo $log['timestamp']; ?></div>
                                <span class="log-level"><?php echo $log['level']; ?></span>
                                <?php echo htmlspecialchars($log['message']); ?>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p>Nenhum log disponível</p>
                    <?php endif; ?>
                </div>
            </section>
        </main>
    </div>

    <script>
        // Logout
        <?php if (isset($_GET['logout'])): ?>
            window.location.href = 'login.php';
        <?php endif; ?>

        // Navegação suave
        document.querySelectorAll('.admin-nav a').forEach(link => {
            link.addEventListener('click', function(e) {
                // Remover active de todos
                document.querySelectorAll('.admin-nav a').forEach(l => l.classList.remove('active'));
                // Adicionar active ao clicado
                this.classList.add('active');
            });
        });

        // Atualizações automáticas
        setInterval(() => {
            location.reload();
        }, 60000); // Atualizar a cada 1 minuto
    </script>
</body>
</html>
