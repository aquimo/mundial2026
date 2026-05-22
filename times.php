<?php
/**
 * Página de Times - Mundial 2026
 * Frontend dinâmico com dados internos
 */

// Iniciar sessão
session_start();

// Definir constantes
define('ROOT_PATH', __DIR__);
define('BACKEND_PATH', __DIR__ . '/backend');
define('FRONTEND_PATH', __DIR__ . '/frontend');

// Carregar configurações
require_once BACKEND_PATH . '/config/config.php';

// Carregar DataProvider
require_once BACKEND_PATH . '/models/DataProvider.php';

// Verificar se é uma requisição de API
if (strpos($_SERVER['REQUEST_URI'], '/api/') !== false) {
    require_once BACKEND_PATH . '/api/index.php';
    exit;
}

// Carregar dados dinâmicos
$dataProvider = new DataProvider();
$teams = $dataProvider->getTeams();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Times - Mundial 2026</title>
    <meta name="description" content="Conheça todas as seleções participantes da Copa do Mundo FIFA 2026">
    
    <!-- CSS -->
    <link rel="stylesheet" href="frontend/css/style.css">
    
    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="frontend/assets/favicon.ico">
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="container">
            <div class="header-content">
                <div class="logo">
                    <h1><a href="index.php" style="text-decoration: none; color: inherit;">🏆 Mundial 2026</a></h1>
                </div>
                <nav class="nav">
                    <ul>
                        <li><a href="index.php">Início</a></li>
                        <li><a href="jogos.php">Jogos</a></li>
                        <li><a href="noticias.php">Notícias</a></li>
                        <li><a href="grupos.php">Grupos</a></li>
                        <li><a href="times.php" class="active">Times</a></li>
                    </ul>
                </nav>
                <div class="user-menu">
                    <button class="btn-login" onclick="mundial2026.showLogin()">Entrar</button>
                </div>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="main">
        <!-- Page Header -->
        <section class="page-header">
            <div class="container">
                <h1>🌍 Seleções Participantes</h1>
                <p>Conheça as 24 seleções que disputarão a Copa do Mundo 2026</p>
            </div>
        </section>

        <!-- Teams Grid -->
        <section class="teams-section">
            <div class="container">
                <div class="teams-grid">
                    <?php foreach ($teams as $team): ?>
                        <div class="team-card">
                            <div class="team-header">
                                <div class="team-logo-large"><?php echo $team['logo']; ?></div>
                                <div class="team-info">
                                    <h3><?php echo $team['nome']; ?></h3>
                                    <p>Grupo <?php echo $team['grupo']; ?></p>
                                </div>
                            </div>
                            
                            <div class="team-details">
                                <div class="team-stat">
                                    <span class="stat-label">Treinador:</span>
                                    <span class="stat-value"><?php echo $team['treinador']; ?></span>
                                </div>
                                <div class="team-stat">
                                    <span class="stat-label">Títulos Mundiais:</span>
                                    <span class="stat-value"><?php echo $team['titulos_mundial']; ?> 🏆</span>
                                </div>
                            </div>
                            
                            <div class="team-description">
                                <p><?php echo $team['descricao']; ?></p>
                            </div>
                            
                            <div class="team-actions">
                                <a href="team.php?id=<?php echo $team['id']; ?>" class="btn-primary">
                                    Ver Detalhes
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <!-- Statistics Overview -->
        <section class="statistics-overview">
            <div class="container">
                <h2>📊 Estatísticas das Seleções</h2>
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-number"><?php echo count($teams); ?></div>
                        <div class="stat-label">Seleções</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number">8</div>
                        <div class="stat-label">Grupos</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo array_sum(array_column($teams, 'titulos_mundial')); ?></div>
                        <div class="stat-label">Títulos Mundiais</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number">48</div>
                        <div class="stat-label">Jogos na Fase de Grupos</div>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h4>Mundial 2026</h4>
                    <p>Acompanhe tudo sobre a Copa do Mundo FIFA 2026 nos Estados Unidos, Canadá e México.</p>
                </div>
                <div class="footer-section">
                    <h4>Links Úteis</h4>
                    <ul>
                        <li><a href="index.php">Início</a></li>
                        <li><a href="jogos.php">Jogos</a></li>
                        <li><a href="noticias.php">Notícias</a></li>
                        <li><a href="grupos.php">Grupos</a></li>
                    </ul>
                </div>
                <div class="footer-section">
                    <h4>Redes Sociais</h4>
                    <div class="social-links">
                        <a href="#">Twitter</a>
                        <a href="#">Facebook</a>
                        <a href="#">Instagram</a>
                    </div>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; 2026 Mundial 2026. Todos os direitos reservados.</p>
            </div>
        </div>
    </footer>

    <!-- JavaScript -->
    <script src="frontend/js/main.js"></script>
</body>
</html>
