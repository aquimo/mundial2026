<?php
/**
 * Página de Detalhes do Jogo - Mundial 2026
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

// Obter ID do jogo
$matchId = $_GET['id'] ?? null;
if (!$matchId) {
    header('Location: index.php');
    exit;
}

// Carregar dados do jogo
$dataProvider = new DataProvider();
$match = $dataProvider->getMatchById($matchId);

if (!$match) {
    header('Location: index.php');
    exit;
}

// Obter dados relacionados
$homeTeam = $dataProvider->getTeamById($match['equipa_casa']);
$awayTeam = $dataProvider->getTeamById($match['equipa_fora']);
$stadium = $dataProvider->getStadiumById($match['estadio_id']);
$status = $dataProvider->getMatchStatus($match);
$homePlayers = $dataProvider->getPlayersByTeam($match['equipa_casa']);
$awayPlayers = $dataProvider->getPlayersByTeam($match['equipa_fora']);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $homeTeam['nome']; ?> vs <?php echo $awayTeam['nome']; ?> - Mundial 2026</title>
    <meta name="description" content="Acompanhe ao vivo: <?php echo $homeTeam['nome']; ?> vs <?php echo $awayTeam['nome']; ?> na Copa do Mundo 2026">
    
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
                        <li><a href="times.php">Times</a></li>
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
        <!-- Breadcrumb -->
        <nav class="breadcrumb">
            <div class="container">
                <a href="index.php">Início</a> &gt; 
                <a href="jogos.php">Jogos</a> &gt; 
                <span><?php echo $homeTeam['nome']; ?> vs <?php echo $awayTeam['nome']; ?></span>
            </div>
        </nav>

        <!-- Match Header -->
        <section class="match-header">
            <div class="container">
                <div class="match-teams-header">
                    <div class="team-header">
                        <div class="team-logo-large"><?php echo $homeTeam['logo']; ?></div>
                        <h2 class="team-name"><?php echo $homeTeam['nome']; ?></h2>
                        <p class="team-info">Grupo <?php echo $homeTeam['grupo']; ?></p>
                    </div>
                    
                    <div class="match-center">
                        <div class="match-status-large <?php echo $status; ?>">
                            <?php 
                            if ($status === 'agendado') {
                                echo '<div class="match-date-time">' . date('d/m/Y', strtotime($match['data'])) . ' - ' . date('H:i', strtotime($match['hora'])) . '</div>';
                            } elseif ($status === 'ao_vivo') {
                                echo '<div class="live-indicator-large">🔴 AO VIVO</div>';
                                echo '<div class="match-minute">45\'</div>';
                            } else {
                                echo '<div class="final-indicator">✅ FINAL</div>';
                            }
                            ?>
                        </div>
                        <div class="match-score-large">
                            <?php if ($match['resultado']['casa'] !== null): ?>
                                <span class="score"><?php echo $match['resultado']['casa']; ?></span>
                                <span class="score-separator">-</span>
                                <span class="score"><?php echo $match['resultado']['fora']; ?></span>
                            <?php else: ?>
                                <span class="score-vs">VS</span>
                            <?php endif; ?>
                        </div>
                        <div class="match-stadium">
                            📍 <?php echo $stadium['nome']; ?> - <?php echo $stadium['cidade']; ?>
                        </div>
                    </div>
                    
                    <div class="team-header">
                        <div class="team-logo-large"><?php echo $awayTeam['logo']; ?></div>
                        <h2 class="team-name"><?php echo $awayTeam['nome']; ?></h2>
                        <p class="team-info">Grupo <?php echo $awayTeam['grupo']; ?></p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Match Statistics -->
        <?php if ($status !== 'agendado'): ?>
        <section class="match-statistics">
            <div class="container">
                <h3>📊 Estatísticas</h3>
                <div class="stats-grid">
                    <div class="stat-item">
                        <div class="stat-label">Posse de Bola</div>
                        <div class="stat-bars">
                            <div class="stat-bar" style="width: <?php echo $match['estatisticas']['posse_bola_casa']; ?>%"></div>
                            <div class="stat-value"><?php echo $match['estatisticas']['posse_bola_casa']; ?>%</div>
                            <div class="stat-value"><?php echo $match['estatisticas']['posse_bola_fora']; ?>%</div>
                            <div class="stat-bar" style="width: <?php echo $match['estatisticas']['posse_bola_fora']; ?>%"></div>
                        </div>
                    </div>
                    
                    <div class="stat-item">
                        <div class="stat-label">Remates</div>
                        <div class="stat-bars">
                            <div class="stat-value"><?php echo $match['estatisticas']['remates_casa']; ?></div>
                            <div class="stat-value"><?php echo $match['estatisticas']['remates_fora']; ?></div>
                        </div>
                    </div>
                    
                    <div class="stat-item">
                        <div class="stat-label">Cantos</div>
                        <div class="stat-bars">
                            <div class="stat-value"><?php echo $match['estatisticas']['cantos_casa']; ?></div>
                            <div class="stat-value"><?php echo $match['estatisticas']['cantos_fora']; ?></div>
                        </div>
                    </div>
                    
                    <div class="stat-item">
                        <div class="stat-label">Faltas</div>
                        <div class="stat-bars">
                            <div class="stat-value"><?php echo $match['estatisticas']['faltas_casa']; ?></div>
                            <div class="stat-value"><?php echo $match['estatisticas']['faltas_fora']; ?></div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
        <?php endif; ?>

        <!-- Match Events Timeline -->
        <?php if (!empty($match['eventos'])): ?>
        <section class="match-events">
            <div class="container">
                <h3>⚽ Eventos do Jogo</h3>
                <div class="events-timeline">
                    <?php foreach ($match['eventos'] as $event): ?>
                        <div class="event-item">
                            <div class="event-minute"><?php echo $event['minuto']; ?>'</div>
                            <div class="event-content">
                                <div class="event-icon">
                                    <?php 
                                    switch($event['tipo']) {
                                        case 'golo': echo '⚽'; break;
                                        case 'cartao_amarelo': echo '🟨'; break;
                                        case 'cartao_vermelho': echo '🟥'; break;
                                        case 'substituicao': echo '🔄'; break;
                                        default: echo '📋'; break;
                                    }
                                    ?>
                                </div>
                                <div class="event-text">
                                    <strong><?php echo $event['jogador']; ?></strong> - 
                                    <?php echo ucfirst($event['tipo']); ?>
                                    <?php if ($event['equipa'] === 'casa'): echo '(' . $homeTeam['nome'] . ')'; else: echo '(' . $awayTeam['nome'] . ')'; endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
        <?php endif; ?>

        <!-- Team Lineups -->
        <section class="team-lineups">
            <div class="container">
                <h3>👥 Escalações</h3>
                <div class="lineups-grid">
                    <div class="team-lineup">
                        <h4><?php echo $homeTeam['nome']; ?></h4>
                        <div class="players-list">
                            <?php foreach ($homePlayers as $player): ?>
                                <div class="player-item">
                                    <span class="player-number"><?php echo $player['numero']; ?></span>
                                    <span class="player-name"><?php echo $player['nome']; ?></span>
                                    <span class="player-position"><?php echo $player['posicao']; ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    
                    <div class="team-lineup">
                        <h4><?php echo $awayTeam['nome']; ?></h4>
                        <div class="players-list">
                            <?php foreach ($awayPlayers as $player): ?>
                                <div class="player-item">
                                    <span class="player-number"><?php echo $player['numero']; ?></span>
                                    <span class="player-name"><?php echo $player['nome']; ?></span>
                                    <span class="player-position"><?php echo $player['posicao']; ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Stadium Information -->
        <section class="stadium-info">
            <div class="container">
                <h3>🏟️ Informações do Estádio</h3>
                <div class="stadium-details">
                    <div class="stadium-image">
                        <img src="frontend/assets/images/<?php echo $stadium['imagem']; ?>" alt="<?php echo $stadium['nome']; ?>">
                    </div>
                    <div class="stadium-data">
                        <h4><?php echo $stadium['nome']; ?></h4>
                        <p><strong>Capacidade:</strong> <?php echo number_format($stadium['capacidade'], 0, ',', '.'); ?> espectadores</p>
                        <p><strong>Localização:</strong> <?php echo $stadium['cidade']; ?>, <?php echo $stadium['pais']; ?></p>
                        <p><strong>Jogos no estádio:</strong> <?php echo count($stadium['jogos_ids']); ?> jogos</p>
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
