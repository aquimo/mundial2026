<?php
/**
 * Página Sobre - Mundial 2026
 * Página institucional para SEO e AdSense
 */

// Iniciar sessão
session_start();

// Definir constantes
define('ROOT_PATH', __DIR__);
define('BACKEND_PATH', __DIR__ . '/backend');
define('FRONTEND_PATH', __DIR__ . '/frontend');

// Carregar configurações
require_once BACKEND_PATH . '/config/config.php';

// Carregar SEO Manager
require_once BACKEND_PATH . '/models/SEOManager.php';

// Gerar meta tags
$seoManager = new SEOManager();
$pageType = 'about';
$metaTags = $seoManager->renderMetaTags($pageType);
$schema = $seoManager->renderSchema($pageType);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <?php echo $metaTags; ?>
    <?php echo $schema; ?>
    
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
                        <li><a href="calendario.php">Calendário</a></li>
                        <li><a href="noticias.php">Notícias</a></li>
                        <li><a href="grupos.php">Grupos</a></li>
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
                <h1>🏆 Sobre o Mundial 2026</h1>
                <p>Conheça a história e os detalhes da Copa do Mundo FIFA 2026</p>
            </div>
        </section>

        <!-- About Content -->
        <section class="about-section">
            <div class="container">
                <div class="about-content">
                    <div class="about-main">
                        <h2>🌍 A Copa do Mundo FIFA 2026</h2>
                        <p>
                            A Copa do Mundo FIFA 2026 será a 23ª edição do torneio de futebol mais prestigiado do mundo. 
                            Pela primeira vez na história, o evento será sediado por três países: Estados Unidos, Canadá e México, 
                            representando a união de nações do continente americano na celebração do futebol.
                        </p>
                        
                        <h3>📊 Dados Principais</h3>
                        <div class="stats-grid">
                            <div class="stat-card">
                                <div class="stat-number">48</div>
                                <div class="stat-label">Seleções Participantes</div>
                            </div>
                            <div class="stat-card">
                                <div class="stat-number">16</div>
                                <div class="stat-label">Cidades Sede</div>
                            </div>
                            <div class="stat-card">
                                <div class="stat-number">80</div>
                                <div class="stat-label">Jogos</div>
                            </div>
                            <div class="stat-card">
                                <div class="stat-number">39</div>
                                <div class="stat-label">Dias de Torneio</div>
                            </div>
                        </div>

                        <h3>🏟️ Estádios e Sedes</h3>
                        <p>
                            O torneio será disputado em 16 cidades espalhadas pelos três países, com estádios modernos 
                            e capacidade total para mais de 3 milhões de espectadores. Os Estados Unidos sediarão 
                            a maioria dos jogos, incluindo a final, enquanto Canadá e México receberão partidas importantes 
                            das fases iniciais.
                        </p>

                        <h3>⚽ Formato Inovador</h3>
                        <p>
                            Pela primeira vez, a Copa do Mundo contará com 48 seleções divididas em 16 grupos de 3 times cada. 
                            Os dois melhores de cada grupo e os 4 melhores terceiros colocados avançam para as oitavas de final, 
                            garantindo mais emoção e competitividade desde o início do torneio.
                        </p>

                        <h3>🌟 Destaques Esperados</h3>
                        <ul class="highlights-list">
                            <li><strong>Record de Público:</strong> Expectativa de mais de 5 milhões de espectadores</li>
                            <li><strong>Tecnologia:</strong> VAR 2.0 e árbitros assistentes avançados</li>
                            <li><strong>Sustentabilidade:</strong> Primeira Copa do Mundo carbono neutro</li>
                            <li><strong>Transmissão:</strong> Cobertura em 4K e realidade aumentada</li>
                            <li><strong>Inclusão:</strong> Maior diversidade de continentes representados</li>
                        </ul>

                        <h3>🏆 História e Tradição</h3>
                        <p>
                            Desde a primeira edição em 1930, a Copa do Mundo evoluiu para se tornar o maior evento 
                            esportivo do planeta. A edição de 2026 promete continuar essa tradição, unindo povos 
                            através do futebol e criando memórias inesquecíveis para milhões de fãs ao redor do mundo.
                        </p>
                    </div>

                    <aside class="about-sidebar">
                        <!-- Ad Placeholder -->
                        <div class="ad-placeholder sidebar-ad">
                            <div class="ad-label">Publicidade</div>
                            <div class="ad-content">
                                <span>300x250</span>
                            </div>
                        </div>

                        <div class="sidebar-section">
                            <h4>📅 Linha do Tempo</h4>
                            <ul class="timeline-list">
                                <li><strong>1930:</strong> Primeira Copa do Mundo no Uruguai</li>
                                <li><strong>1994:</strong> Última Copa nos Estados Unidos</li>
                                <li><strong>2026:</strong> Primeira Copa com 48 seleções</li>
                                <li><strong>2030:</strong> Centenário da Copa do Mundo</li>
                            </ul>
                        </div>

                        <div class="sidebar-section">
                            <h4>🏆 Campeões Históricos</h4>
                            <ul class="champions-list">
                                <li>🇧🇷 Brasil (5 títulos)</li>
                                <li>🇩🇪 Alemanha (4 títulos)</li>
                                <li>🇮🇹 Itália (4 títulos)</li>
                                <li>🇦🇷 Argentina (3 títulos)</li>
                                <li>🇫🇷 França (2 títulos)</li>
                            </ul>
                        </div>

                        <!-- Ad Placeholder -->
                        <div class="ad-placeholder sidebar-ad">
                            <div class="ad-label">Publicidade</div>
                            <div class="ad-content">
                                <span>300x600</span>
                            </div>
                        </div>
                    </aside>
                </div>
            </div>
        </section>

        <!-- Mission Section -->
        <section class="mission-section">
            <div class="container">
                <div class="mission-content">
                    <h2>🎯 Nossa Missão</h2>
                    <p>
                        O Mundial 2026 é dedicado a proporcionar a melhor experiência para os fãs de futebol, 
                        oferecendo informações precisas, atualizações em tempo real e conteúdo exclusivo sobre 
                        a maior competição de futebol do mundo.
                    </p>
                    
                    <div class="values-grid">
                        <div class="value-card">
                            <div class="value-icon">⚡</div>
                            <h3>Atualizações em Tempo Real</h3>
                            <p>Acompanhe todos os jogos ao vivo com estatísticas e lances atualizados instantaneamente.</p>
                        </div>
                        
                        <div class="value-card">
                            <div class="value-icon">📊</div>
                            <h3>Estatísticas Completas</h3>
                            <p>Análises detalhadas, classificação automática e dados históricos de todas as seleções.</p>
                        </div>
                        
                        <div class="value-card">
                            <div class="value-icon">🌍</div>
                            <h3>Cobertura Global</h3>
                            <p>Informações sobre todas as 48 seleções, estádios e cidades sedes do torneio.</p>
                        </div>
                        
                        <div class="value-card">
                            <div class="value-icon">📱</div>
                            <h3>Experiência Mobile</h3>
                            <p>Plataforma totalmente responsiva para acompanhar em qualquer dispositivo.</p>
                        </div>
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
                        <li><a href="sobre.php">Sobre</a></li>
                        <li><a href="contacto.php">Contacto</a></li>
                        <li><a href="privacidade.php">Privacidade</a></li>
                        <li><a href="termos.php">Termos de Uso</a></li>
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
