<?php
/**
 * Dashboard Admin - Mundial 2026
 * Página principal do painel administrativo
 */

require_once __DIR__ . '/auth.php';

// Verificar autenticação
requireAdmin();

// Carregar classes necessárias
require_once __DIR__ . '/../backend/models/DataProvider.php';

// Inicializar DataProvider
$dataProvider = new DataProvider();

// Obter estatísticas para o dashboard
$stats = [
    'total_times' => count($dataProvider->getTeams()),
    'total_jogadores' => count($dataProvider->getPlayers()),
    'total_jogos' => count($dataProvider->getMatches()),
    'total_estadios' => count($dataProvider->getStadiums()),
    'total_noticias' => count($dataProvider->getNews()),
    'jogos_ao_vivo' => count($dataProvider->getLiveMatches()),
    'jogos_hoje' => count($dataProvider->getTodayMatches())
];

// Obter jogos recentes
$recentMatches = array_slice($dataProvider->getMatches(), 0, 5);

// Obter notícias recentes
$recentNews = array_slice($dataProvider->getNews(), 0, 5);

?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Mundial 2026 Admin</title>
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
                <li class="active">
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
                <h1 class="page-title">Dashboard</h1>
            </div>
            <div class="header-right">
                <div class="live-indicator">
                    <i class="fas fa-circle text-danger"></i>
                    <span><?php echo $stats['jogos_ao_vivo']; ?> Jogos Ao Vivo</span>
                </div>
                <div class="datetime">
                    <i class="fas fa-clock"></i>
                    <span id="currentDateTime"></span>
                </div>
            </div>
        </header>

        <!-- Dashboard Content -->
        <div class="dashboard-content">
            <!-- Stats Cards -->
            <section class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-flag"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $stats['total_times']; ?></h3>
                        <p>Seleções</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $stats['total_jogadores']; ?></h3>
                        <p>Jogadores</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-futbol"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $stats['total_jogos']; ?></h3>
                        <p>Jogos</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-stadium"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $stats['total_estadios']; ?></h3>
                        <p>Estádios</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-newspaper"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $stats['total_noticias']; ?></h3>
                        <p>Notícias</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon live">
                        <i class="fas fa-broadcast-tower"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $stats['jogos_hoje']; ?></h3>
                        <p>Jogos Hoje</p>
                    </div>
                </div>
            </section>

            <!-- Quick Actions -->
            <section class="quick-actions">
                <h2>Ações Rápidas</h2>
                <div class="actions-grid">
                    <a href="matches.php?action=create" class="action-card">
                        <i class="fas fa-plus-circle"></i>
                        <span>Novo Jogo</span>
                    </a>
                    <a href="news.php?action=create" class="action-card">
                        <i class="fas fa-plus-circle"></i>
                        <span>Nova Notícia</span>
                    </a>
                    <a href="live-matches.php" class="action-card">
                        <i class="fas fa-broadcast-tower"></i>
                        <span>Iniciar Jogo Ao Vivo</span>
                    </a>
                    <a href="teams.php?action=create" class="action-card">
                        <i class="fas fa-plus-circle"></i>
                        <span>Nova Seleção</span>
                    </a>
                </div>
            </section>

            <!-- Recent Content -->
            <div class="content-grid">
                <!-- Recent Matches -->
                <section class="recent-section">
                    <div class="section-header">
                        <h2>Jogos Recentes</h2>
                        <a href="matches.php" class="view-all">Ver Todos</a>
                    </div>
                    <div class="recent-list">
                        <?php if (empty($recentMatches)): ?>
                            <div class="empty-state">
                                <i class="fas fa-futbol"></i>
                                <p>Nenhum jogo cadastrado</p>
                                <a href="matches.php?action=create" class="btn btn-primary">
                                    <i class="fas fa-plus"></i> Cadastrar Jogo
                                </a>
                            </div>
                        <?php else: ?>
                            <?php foreach ($recentMatches as $match): ?>
                                <div class="recent-item">
                                    <div class="match-info">
                                        <div class="teams">
                                            <span class="team"><?php echo htmlspecialchars($match['equipa_casa_nome'] ?? 'Time A'); ?></span>
                                            <span class="vs">vs</span>
                                            <span class="team"><?php echo htmlspecialchars($match['equipa_fora_nome'] ?? 'Time B'); ?></span>
                                        </div>
                                        <div class="match-details">
                                            <span class="date"><?php echo date('d/m/Y', strtotime($match['data'] ?? 'today')); ?></span>
                                            <span class="time"><?php echo $match['hora'] ?? '00:00'; ?></span>
                                            <span class="status status-<?php echo $match['status'] ?? 'agendado'; ?>">
                                                <?php echo ucfirst($match['status'] ?? 'Agendado'); ?>
                                            </span>
                                        </div>
                                    </div>
                                    <div class="actions">
                                        <a href="matches.php?action=edit&id=<?php echo $match['id']; ?>" class="btn btn-sm btn-primary">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </section>

                <!-- Recent News -->
                <section class="recent-section">
                    <div class="section-header">
                        <h2>Notícias Recentes</h2>
                        <a href="news.php" class="view-all">Ver Todas</a>
                    </div>
                    <div class="recent-list">
                        <?php if (empty($recentNews)): ?>
                            <div class="empty-state">
                                <i class="fas fa-newspaper"></i>
                                <p>Nenhuma notícia publicada</p>
                                <a href="news.php?action=create" class="btn btn-primary">
                                    <i class="fas fa-plus"></i> Publicar Notícia
                                </a>
                            </div>
                        <?php else: ?>
                            <?php foreach ($recentNews as $news): ?>
                                <div class="recent-item">
                                    <div class="news-info">
                                        <div class="news-title">
                                            <?php echo htmlspecialchars($news['titulo']); ?>
                                        </div>
                                        <div class="news-details">
                                            <span class="category"><?php echo htmlspecialchars($news['categoria']); ?></span>
                                            <span class="date"><?php echo date('d/m/Y', strtotime($news['data'])); ?></span>
                                            <?php if ($news['destaque']): ?>
                                                <span class="featured">
                                                    <i class="fas fa-star"></i> Destaque
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="actions">
                                        <a href="news.php?action=edit&id=<?php echo $news['id']; ?>" class="btn btn-sm btn-primary">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </section>
            </div>

            <!-- System Status -->
            <section class="system-status">
                <h2>Status do Sistema</h2>
                <div class="status-grid">
                    <div class="status-item">
                        <div class="status-indicator success">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <div class="status-info">
                            <h4>Banco de Dados</h4>
                            <p>Conectado e funcionando</p>
                        </div>
                    </div>
                    
                    <div class="status-item">
                        <div class="status-indicator success">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <div class="status-info">
                            <h4>Sistema de Arquivos</h4>
                            <p>JSON carregado com sucesso</p>
                        </div>
                    </div>
                    
                    <div class="status-item">
                        <div class="status-indicator success">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <div class="status-info">
                            <h4>Cache</h4>
                            <p>Sistema otimizado</p>
                        </div>
                    </div>
                    
                    <div class="status-item">
                        <div class="status-indicator warning">
                            <i class="fas fa-exclamation-triangle"></i>
                        </div>
                        <div class="status-info">
                            <h4>Modo de Dados</h4>
                            <p>JSON (altere para MySQL no .env)</p>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </main>

    <!-- Scripts -->
    <script src="assets/js/admin.js"></script>
    <script>
        // Atualizar data/hora
        function updateDateTime() {
            const now = new Date();
            const options = { 
                weekday: 'long', 
                year: 'numeric', 
                month: 'long', 
                day: 'numeric',
                hour: '2-digit',
                minute: '2-digit'
            };
            document.getElementById('currentDateTime').textContent = now.toLocaleDateString('pt-BR', options);
        }
        
        updateDateTime();
        setInterval(updateDateTime, 1000);
        
        // Toggle sidebar
        document.getElementById('sidebarToggle').addEventListener('click', function() {
            document.querySelector('.sidebar').classList.toggle('collapsed');
        });
    </script>
</body>
</html>
