<?php
/**
 * Página de Calendário - Mundial 2026
 * Sistema avançado de calendário e filtros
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
$matches = $dataProvider->getMatches();
$teams = $dataProvider->getTeams();
$groups = $dataProvider->getGroups();

// Obter filtros da URL
$selectedGroup = $_GET['grupo'] ?? 'all';
$selectedTeam = $_GET['time'] ?? 'all';
$selectedDate = $_GET['data'] ?? '';
$selectedStatus = $_GET['status'] ?? 'all';

// Filtrar jogos
$filteredMatches = $matches;

// Filtrar por grupo
if ($selectedGroup !== 'all') {
    $groupTeams = array_filter($teams, function($team) use ($selectedGroup) {
        return $team['grupo'] === $selectedGroup;
    });
    $groupTeamIds = array_column($groupTeams, 'id');
    
    $filteredMatches = array_filter($filteredMatches, function($match) use ($groupTeamIds) {
        return in_array($match['equipa_casa'], $groupTeamIds) || in_array($match['equipa_fora'], $groupTeamIds);
    });
}

// Filtrar por time
if ($selectedTeam !== 'all') {
    $filteredMatches = array_filter($filteredMatches, function($match) use ($selectedTeam) {
        return $match['equipa_casa'] == $selectedTeam || $match['equipa_fora'] == $selectedTeam;
    });
}

// Filtrar por data
if ($selectedDate !== '') {
    $filteredMatches = array_filter($filteredMatches, function($match) use ($selectedDate) {
        return $match['data'] === $selectedDate;
    });
}

// Filtrar por status
if ($selectedStatus !== 'all') {
    $filteredMatches = array_filter($filteredMatches, function($match) use ($dataProvider, $selectedStatus) {
        $status = $dataProvider->getMatchStatus($match);
        return $status['status'] === $selectedStatus;
    });
}

// Agrupar jogos por data
$matchesByDate = [];
foreach ($filteredMatches as $match) {
    $date = $match['data'];
    if (!isset($matchesByDate[$date])) {
        $matchesByDate[$date] = [];
    }
    $matchesByDate[$date][] = $match;
}

// Ordenar datas
ksort($matchesByDate);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Calendário de Jogos - Mundial 2026</title>
    <meta name="description" content="Calendário completo de todos os jogos da Copa do Mundo FIFA 2026">
    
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
                        <li><a href="calendario.php" class="active">Calendário</a></li>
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
                <h1>📅 Calendário de Jogos</h1>
                <p>Complete schedule de todos os jogos do Mundial 2026</p>
            </div>
        </section>

        <!-- Filters -->
        <section class="filters-section">
            <div class="container">
                <div class="filters-container">
                    <form method="GET" class="filters-form">
                        <!-- Group Filter -->
                        <div class="filter-group">
                            <label for="grupo">Grupo:</label>
                            <select name="grupo" id="grupo" onchange="this.form.submit()">
                                <option value="all" <?php echo $selectedGroup === 'all' ? 'selected' : ''; ?>>Todos os Grupos</option>
                                <?php foreach (['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H'] as $group): ?>
                                    <option value="<?php echo $group; ?>" <?php echo $selectedGroup === $group ? 'selected' : ''; ?>>
                                        Grupo <?php echo $group; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Team Filter -->
                        <div class="filter-group">
                            <label for="time">Time:</label>
                            <select name="time" id="time" onchange="this.form.submit()">
                                <option value="all" <?php echo $selectedTeam === 'all' ? 'selected' : ''; ?>>Todos os Times</option>
                                <?php foreach ($teams as $team): ?>
                                    <option value="<?php echo $team['id']; ?>" <?php echo $selectedTeam == $team['id'] ? 'selected' : ''; ?>>
                                        <?php echo $team['logo']; ?> <?php echo $team['nome']; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Date Filter -->
                        <div class="filter-group">
                            <label for="data">Data:</label>
                            <input type="date" name="data" id="data" value="<?php echo $selectedDate; ?>" onchange="this.form.submit()">
                        </div>

                        <!-- Status Filter -->
                        <div class="filter-group">
                            <label for="status">Status:</label>
                            <select name="status" id="status" onchange="this.form.submit()">
                                <option value="all" <?php echo $selectedStatus === 'all' ? 'selected' : ''; ?>>Todos</option>
                                <option value="agendado" <?php echo $selectedStatus === 'agendado' ? 'selected' : ''; ?>>Agendados</option>
                                <option value="ao_vivo" <?php echo $selectedStatus === 'ao_vivo' ? 'selected' : ''; ?>>Ao Vivo</option>
                                <option value="terminado" <?php echo $selectedStatus === 'terminado' ? 'selected' : ''; ?>>Terminados</option>
                            </select>
                        </div>

                        <!-- Clear Filters -->
                        <div class="filter-group">
                            <button type="button" class="btn-clear" onclick="window.location.href='calendario.php'">
                                Limpar Filtros
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </section>

        <!-- Calendar Stats -->
        <section class="calendar-stats">
            <div class="container">
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-number"><?php echo count($filteredMatches); ?></div>
                        <div class="stat-label">Jogos</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo count($matchesByDate); ?></div>
                        <div class="stat-label">Dias</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?php 
                            $liveCount = 0;
                            foreach ($filteredMatches as $match) {
                                $status = $dataProvider->getMatchStatus($match);
                                if ($status['is_live']) $liveCount++;
                            }
                            echo $liveCount;
                        ?></div>
                        <div class="stat-label">Ao Vivo</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?php 
                            $today = date('Y-m-d');
                            $todayCount = isset($matchesByDate[$today]) ? count($matchesByDate[$today]) : 0;
                            echo $todayCount;
                        ?></div>
                        <div class="stat-label">Hoje</div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Calendar -->
        <section class="calendar-section">
            <div class="container">
                <?php if (empty($matchesByDate)): ?>
                    <div class="no-results">
                        <h3>📅 Nenhum jogo encontrado</h3>
                        <p>Tente ajustar os filtros para ver os jogos disponíveis.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($matchesByDate as $date => $dayMatches): ?>
                        <div class="calendar-day">
                            <div class="day-header">
                                <h3 class="day-date">
                                    <?php 
                                    $dateObj = new DateTime($date);
                                    echo $dateObj->format('d/m/Y - l'); 
                                    ?>
                                </h3>
                                <div class="day-stats">
                                    <span class="matches-count"><?php echo count($dayMatches); ?> jogos</span>
                                    <?php 
                                    $dayLiveCount = 0;
                                    foreach ($dayMatches as $match) {
                                        $status = $dataProvider->getMatchStatus($match);
                                        if ($status['is_live']) $dayLiveCount++;
                                    }
                                    if ($dayLiveCount > 0): ?>
                                        <span class="live-count">🔴 <?php echo $dayLiveCount; ?> ao vivo</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <div class="day-matches">
                                <?php foreach ($dayMatches as $match): ?>
                                    <?php 
                                    $homeTeam = $dataProvider->getTeamById($match['equipa_casa']);
                                    $awayTeam = $dataProvider->getTeamById($match['equipa_fora']);
                                    $stadium = $dataProvider->getStadiumById($match['estadio_id']);
                                    $status = $dataProvider->getMatchStatus($match);
                                    ?>
                                    <div class="calendar-match-card" data-match-id="<?php echo $match['id']; ?>">
                                        <div class="match-time">
                                            <span class="time"><?php echo date('H:i', strtotime($match['hora'])); ?></span>
                                            <span class="status <?php echo $status['status']; ?>" style="color: <?php echo $status['color']; ?>;">
                                                <?php echo $status['icon']; ?> <?php echo $status['display']; ?>
                                            </span>
                                        </div>
                                        
                                        <div class="match-teams">
                                            <div class="team home">
                                                <span class="team-logo"><?php echo $homeTeam['logo']; ?></span>
                                                <span class="team-name"><?php echo $homeTeam['nome']; ?></span>
                                            </div>
                                            
                                            <div class="match-score">
                                                <?php if ($status['status'] === 'terminado'): ?>
                                                    <span class="score"><?php echo $match['resultado']['casa']; ?> - <?php echo $match['resultado']['fora']; ?></span>
                                                <?php else: ?>
                                                    <span class="vs">VS</span>
                                                <?php endif; ?>
                                            </div>
                                            
                                            <div class="team away">
                                                <span class="team-name"><?php echo $awayTeam['nome']; ?></span>
                                                <span class="team-logo"><?php echo $awayTeam['logo']; ?></span>
                                            </div>
                                        </div>
                                        
                                        <div class="match-info">
                                            <span class="group">Grupo <?php echo $homeTeam['grupo']; ?></span>
                                            <span class="stadium">📍 <?php echo $stadium['nome']; ?></span>
                                        </div>
                                        
                                        <div class="match-actions">
                                            <a href="match.php?id=<?php echo $match['id']; ?>" class="btn-details">
                                                Ver Detalhes
                                            </a>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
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
                        <li><a href="calendario.php">Calendário</a></li>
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
    <script src="frontend/js/match-engine.js"></script>
</body>
</html>
