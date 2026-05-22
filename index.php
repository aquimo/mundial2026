<?php
/**
 * Página Principal - Mundial 2026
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
$todayMatches = $dataProvider->getTodayMatches();
$liveMatches = $dataProvider->getLiveMatches();
$featuredNews = $dataProvider->getFeaturedNews();
$latestNews = $dataProvider->getNews();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mundial 2026 - Copa do Mundo FIFA 2026</title>
    <meta name="description" content="Acompanhe em tempo real todos os jogos da Copa do Mundo FIFA 2026">
    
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
                        <li><a href="index.php" class="active">Início</a></li>
                        <li><a href="jogos.php">Jogos</a></li>
                        <li><a href="#">Classificação</a></li>
                        <li><a href="#">Times</a></li>
                        <li><a href="noticias.php">Notícias</a></li>
                    </ul>
                </nav>
                <div class="countdown-container">
                    <div class="countdown">
                        <div class="countdown-label">⏰ Mundial 2026 começa em:</div>
                        <div class="countdown-timer" id="worldCupCountdown">
                            <span class="countdown-days">0</span>
                            <span class="countdown-text">dias</span>
                        </div>
                    </div>
                </div>
                <div class="user-menu">
                    <button class="btn-login" onclick="mundial2026.showLogin()">Entrar</button>
                </div>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="main">
        <!-- Jogos do Dia -->
        <section class="today-matches">
            <div class="container">
                <h2>📅 Jogos de Hoje</h2>
                <div class="matches-carousel" id="todayMatches">
                    <?php if (!empty($todayMatches)): ?>
                        <?php foreach ($todayMatches as $match): ?>
                            <?php 
                            $homeTeam = $dataProvider->getTeamById($match['equipa_casa']);
                            $awayTeam = $dataProvider->getTeamById($match['equipa_fora']);
                            $status = $dataProvider->getMatchStatus($match);
                            ?>
                            <div class="match-card" data-match-id="<?php echo $match['id']; ?>">
                                <div class="match-status <?php echo $status; ?>">
                                    <?php 
                                    if ($status === 'agendado') {
                                        echo '⏰ ' . date('H:i', strtotime($match['hora']));
                                    } elseif ($status === 'ao_vivo') {
                                        echo '🔴 AO VIVO';
                                    } else {
                                        echo '✅ FINAL';
                                    }
                                    ?>
                                </div>
                                <div class="match-teams">
                                    <div class="team">
                                        <span class="team-logo"><?php echo $homeTeam['logo']; ?></span>
                                        <span class="team-name"><?php echo $homeTeam['nome']; ?></span>
                                    </div>
                                    <div class="match-score">
                                        <?php if ($match['resultado']['casa'] !== null): ?>
                                            <span class="score"><?php echo $match['resultado']['casa']; ?> - <?php echo $match['resultado']['fora']; ?></span>
                                        <?php else: ?>
                                            <span class="score">vs</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="team">
                                        <span class="team-name"><?php echo $awayTeam['nome']; ?></span>
                                        <span class="team-logo"><?php echo $awayTeam['logo']; ?></span>
                                    </div>
                                </div>
                                <div class="match-info">
                                    <span class="match-date"><?php echo date('d/m', strtotime($match['data'])); ?></span>
                                    <span class="match-stadium"><?php echo $dataProvider->getStadiumById($match['estadio_id'])['nome']; ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="no-matches">Nenhum jogo hoje</div>
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <!-- Jogos ao Vivo -->
        <?php if (!empty($liveMatches)): ?>
        <section class="live-matches">
            <div class="container">
                <h2>🔴 Ao Vivo</h2>
                <div class="live-grid" id="liveMatches">
                    <?php foreach ($liveMatches as $match): ?>
                        <?php 
                        $homeTeam = $dataProvider->getTeamById($match['equipa_casa']);
                        $awayTeam = $dataProvider->getTeamById($match['equipa_fora']);
                        ?>
                        <div class="live-match-card" data-match-id="<?php echo $match['id']; ?>">
                            <div class="live-indicator">🔴 AO VIVO</div>
                            <div class="live-teams">
                                <div class="live-team">
                                    <span class="team-logo"><?php echo $homeTeam['logo']; ?></span>
                                    <span class="team-name"><?php echo $homeTeam['nome']; ?></span>
                                    <span class="live-score"><?php echo $match['resultado']['casa'] ?? 0; ?></span>
                                </div>
                                <div class="live-minute">
                                    <span class="minute">45'</span>
                                </div>
                                <div class="live-team">
                                    <span class="live-score"><?php echo $match['resultado']['fora'] ?? 0; ?></span>
                                    <span class="team-name"><?php echo $awayTeam['nome']; ?></span>
                                    <span class="team-logo"><?php echo $awayTeam['logo']; ?></span>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
        <?php endif; ?>

        <!-- Notícias em Destaque -->
        <?php if (!empty($featuredNews)): ?>
        <section class="featured-news">
            <div class="container">
                <h2>⭐ Notícias em Destaque</h2>
                <div class="featured-news-grid">
                    <?php foreach (array_slice($featuredNews, 0, 3) as $news): ?>
                        <article class="featured-news-card">
                            <div class="news-image">
                                <img src="frontend/assets/images/<?php echo $news['imagem']; ?>" alt="<?php echo $news['titulo']; ?>">
                            </div>
                            <div class="news-content">
                                <div class="news-category"><?php echo $news['categoria']; ?></div>
                                <h3 class="news-title">
                                    <a href="news.php?id=<?php echo $news['id']; ?>">
                                        <?php echo $news['titulo']; ?>
                                    </a>
                                </h3>
                                <p class="news-excerpt"><?php echo $news['resumo']; ?></p>
                                <div class="news-meta">
                                    <span class="news-date"><?php echo date('d/m/Y', strtotime($news['data'])); ?></span>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
        <?php endif; ?>

        <!-- Notícias -->
        <section class="news">
            <div class="container">
                <h2>📰 Últimas Notícias</h2>
                <div class="news-grid" id="newsGrid">
                    <?php if (!empty($latestNews)): ?>
                        <?php foreach (array_slice($latestNews, 0, 6) as $news): ?>
                            <article class="news-card">
                                <div class="news-image">
                                    <img src="frontend/assets/images/<?php echo $news['imagem']; ?>" alt="<?php echo $news['titulo']; ?>">
                                </div>
                                <div class="news-content">
                                    <div class="news-category"><?php echo $news['categoria']; ?></div>
                                    <h3 class="news-title">
                                        <a href="news.php?id=<?php echo $news['id']; ?>">
                                            <?php echo $news['titulo']; ?>
                                        </a>
                                    </h3>
                                    <p class="news-excerpt"><?php echo $news['resumo']; ?></p>
                                    <div class="news-meta">
                                        <span class="news-date"><?php echo date('d/m/Y', strtotime($news['data'])); ?></span>
                                    </div>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="no-news">Nenhuma notícia disponível</div>
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <!-- Classificação -->
        <section class="standings">
            <div class="container">
                <h2>🏆 Classificação</h2>
                <div class="standings-table" id="standingsTable">
                    <div class="loading">Carregando classificação...</div>
                </div>
            </div>
        </section>
    </main>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h3>Mundial 2026</h3>
                    <p>Acompanhe tudo sobre a Copa do Mundo FIFA 2026</p>
                </div>
                <div class="footer-section">
                    <h4>Links</h4>
                    <ul>
                        <li><a href="#">Sobre</a></li>
                        <li><a href="#">Contato</a></li>
                        <li><a href="#">Privacidade</a></li>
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
