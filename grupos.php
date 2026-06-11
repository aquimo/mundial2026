<?php
/**
 * Página de Grupos - Mundial 2026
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
require_once BACKEND_PATH . '/config/TournamentConfig.php';

// Verificar se é uma requisição de API
if (strpos($_SERVER['REQUEST_URI'], '/api/') !== false) {
    require_once BACKEND_PATH . '/api/index.php';
    exit;
}

// Carregar dados dinâmicos
$dataProvider = new DataProvider();
$allStandings = $dataProvider->getAllStandings();
$bestThirds = $dataProvider->getBestThirdPlacedTeams();
$teams = $dataProvider->getTeams();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Grupos - Mundial 2026</title>
    <meta name="description" content="Acompanhe a classificação de todos os grupos da Copa do Mundo FIFA 2026">
    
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
                        <li><a href="grupos.php" class="active">Grupos</a></li>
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
        <!-- Page Header -->
        <section class="page-header">
            <div class="container">
                <h1>🏆 Grupos da Copa do Mundo</h1>
                <p>Acompanhe a classificação de todos os grupos do Mundial 2026</p>
            </div>
        </section>

        <!-- Groups Grid -->
        <section class="groups-section">
            <div class="container">
                <div class="groups-grid">
                    <?php foreach ($allStandings as $groupLetter => $standings): ?>
                        <div class="group-card">
                            <div class="group-header">
                                <h2>Grupo <?php echo $groupLetter; ?></h2>
                                <div class="group-teams">
                                    <?php 
                                    $groupTeams = array_filter($teams, function($team) use ($groupLetter) {
                                        return $team['grupo'] === $groupLetter;
                                    });
                                    foreach ($groupTeams as $team): ?>
                                        <span class="team-badge"><?php echo $team['logo']; ?></span>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            
                            <div class="standings-table">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>Pos</th>
                                            <th>Seleção</th>
                                            <th>P</th>
                                            <th>J</th>
                                            <th>V</th>
                                            <th>E</th>
                                            <th>D</th>
                                            <th>GM</th>
                                            <th>GS</th>
                                            <th>SG</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($standings as $index => $team): ?>
                                            <tr class="<?php echo $index < 2 ? 'qualified' : ($index === 2 ? 'third-place' : ''); ?>">
                                                <td class="position"><?php echo $index + 1; ?></td>
                                                <td class="team-name">
                                                    <span class="team-logo"><?php echo htmlspecialchars($team['team_nome'] ?? $team['selecao_nome'] ?? 'Selecao'); ?></span>
                                                </td>
                                                <td class="points"><?php echo $team['pontos']; ?></td>
                                                <td><?php echo $team['jogos']; ?></td>
                                                <td><?php echo $team['vitorias']; ?></td>
                                                <td><?php echo $team['empates']; ?></td>
                                                <td><?php echo $team['derrotas']; ?></td>
                                                <td><?php echo $team['golos_marcados']; ?></td>
                                                <td><?php echo $team['golos_sofridos']; ?></td>
                                                <td><?php echo $team['saldo']; ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            
                            <div class="group-footer">
                                <div class="qualification-info">
                                    <span class="qualified">Classificados diretos (1o e 2o)</span>
                                    <span class="third-place">Terceiro disputa ranking geral</span>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <!-- Qualification Rules -->
        <section class="qualification-rules">
            <div class="container">
                <h2>📋 Regras de Classificação</h2>
                <div class="rules-grid">
                    <div class="rule-card">
                        <h3>🏆 Classificação Automática</h3>
                        <p>Os 2 primeiros de cada grupo se classificam para os 16-avos de final.</p>
                    </div>
                    <div class="rule-card">
                        <h3>🔄 Terceiros Colocados</h3>
                        <p>Os 8 melhores terceiros colocados também se classificam.</p>
                    </div>
                    <div class="rule-card">
                        <h3>📊 Critérios de Desempate</h3>
                        <p>1° Pontos | 2° Saldo de gols | 3° Gols marcados | 4° Confronto direto</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Statistics Overview -->
        <section class="statistics-overview">
            <div class="container">
                <h2>📊 Estatísticas Gerais</h2>
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-number"><?php echo count($teams); ?></div>
                        <div class="stat-label">Seleções</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo TournamentConfig::GROUP_COUNT; ?></div>
                        <div class="stat-label">Grupos</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo TournamentConfig::TOTAL_KNOCKOUT_QUALIFIERS; ?></div>
                        <div class="stat-label">Classificados</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number">72</div>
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
