<?php
/**
 * Página de Busca - Mundial 2026
 * Sistema interno de busca avançada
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
$news = $dataProvider->getNews();
$stadiums = $dataProvider->getStadiums();

// Obter termo de busca
$query = $_GET['q'] ?? '';
$query = trim($query);
$type = $_GET['type'] ?? 'all';

// Realizar busca
$results = [];
$totalResults = 0;

if (!empty($query)) {
    $queryLower = strtolower($query);
    
    // Buscar em times
    if ($type === 'all' || $type === 'teams') {
        foreach ($teams as $team) {
            $relevance = 0;
            
            // Nome exato
            if (strtolower($team['nome']) === $queryLower) {
                $relevance = 100;
            }
            // Nome parcial
            elseif (strpos(strtolower($team['nome']), $queryLower) !== false) {
                $relevance = 80;
            }
            // Descrição
            elseif (strpos(strtolower($team['descricao']), $queryLower) !== false) {
                $relevance = 60;
            }
            // Treinador
            elseif (strpos(strtolower($team['treinador']), $queryLower) !== false) {
                $relevance = 50;
            }
            
            if ($relevance > 0) {
                $results[] = [
                    'type' => 'team',
                    'title' => $team['nome'],
                    'description' => substr($team['descricao'], 0, 150) . '...',
                    'url' => 'team.php?id=' . $team['id'],
                    'relevance' => $relevance,
                    'data' => $team
                ];
            }
        }
    }
    
    // Buscar em notícias
    if ($type === 'all' || $type === 'news') {
        foreach ($news as $article) {
            $relevance = 0;
            
            // Título exato
            if (strtolower($article['titulo']) === $queryLower) {
                $relevance = 100;
            }
            // Título parcial
            elseif (strpos(strtolower($article['titulo']), $queryLower) !== false) {
                $relevance = 90;
            }
            // Resumo
            elseif (strpos(strtolower($article['resumo']), $queryLower) !== false) {
                $relevance = 70;
            }
            // Conteúdo
            elseif (strpos(strtolower($article['conteudo']), $queryLower) !== false) {
                $relevance = 50;
            }
            // Categoria
            elseif (strtolower($article['categoria']) === $queryLower) {
                $relevance = 40;
            }
            
            if ($relevance > 0) {
                $results[] = [
                    'type' => 'news',
                    'title' => $article['titulo'],
                    'description' => $article['resumo'],
                    'url' => 'news.php?id=' . $article['id'],
                    'relevance' => $relevance,
                    'date' => $article['data'],
                    'data' => $article
                ];
            }
        }
    }
    
    // Buscar em jogos
    if ($type === 'all' || $type === 'matches') {
        foreach ($matches as $match) {
            $homeTeam = $dataProvider->getTeamById($match['equipa_casa']);
            $awayTeam = $dataProvider->getTeamById($match['equipa_fora']);
            
            if ($homeTeam && $awayTeam) {
                $relevance = 0;
                $matchText = strtolower($homeTeam['nome'] . ' ' . $awayTeam['nome']);
                
                // Times exatos
                if ($matchText === $queryLower) {
                    $relevance = 100;
                }
                // Times parciais
                elseif (strpos($matchText, $queryLower) !== false) {
                    $relevance = 80;
                }
                // Data
                elseif (strpos($match['data'], $query) !== false) {
                    $relevance = 60;
                }
                // Estádio
                elseif (strpos(strtolower($match['estadio_id']), $queryLower) !== false) {
                    $relevance = 50;
                }
                
                if ($relevance > 0) {
                    $results[] = [
                        'type' => 'match',
                        'title' => $homeTeam['nome'] . ' vs ' . $awayTeam['nome'],
                        'description' => 'Jogo do dia ' . date('d/m/Y', strtotime($match['data'])) . ' às ' . $match['hora'],
                        'url' => 'match.php?id=' . $match['id'],
                        'relevance' => $relevance,
                        'date' => $match['data'],
                        'data' => $match
                    ];
                }
            }
        }
    }
    
    // Buscar em estádios
    if ($type === 'all' || $type === 'stadiums') {
        foreach ($stadiums as $stadium) {
            $relevance = 0;
            
            // Nome exato
            if (strtolower($stadium['nome']) === $queryLower) {
                $relevance = 100;
            }
            // Nome parcial
            elseif (strpos(strtolower($stadium['nome']), $queryLower) !== false) {
                $relevance = 80;
            }
            // Cidade
            elseif (strpos(strtolower($stadium['cidade']), $queryLower) !== false) {
                $relevance = 70;
            }
            // País
            elseif (strtolower($stadium['pais']) === $queryLower) {
                $relevance = 60;
            }
            
            if ($relevance > 0) {
                $results[] = [
                    'type' => 'stadium',
                    'title' => $stadium['nome'],
                    'description' => $stadium['cidade'] . ', ' . $stadium['pais'] . ' - Capacidade: ' . number_format($stadium['capacidade'], 0, ',', '.'),
                    'url' => 'stadium.php?id=' . $stadium['id'],
                    'relevance' => $relevance,
                    'data' => $stadium
                ];
            }
        }
    }
    
    // Ordenar por relevância
    usort($results, function($a, $b) {
        return $b['relevance'] - $a['relevance'];
    });
    
    $totalResults = count($results);
}

// Carregar SEO Manager
require_once BACKEND_PATH . '/models/SEOManager.php';
$seoManager = new SEOManager();
$metaTags = $seoManager->renderMetaTags('search', ['query' => $query]);
$schema = $seoManager->renderSchema('search', ['query' => $query]);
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
                <h1>🔍 Busca</h1>
                <p>Encontre jogos, notícias, times e estádios do Mundial 2026</p>
            </div>
        </section>

        <!-- Search Form -->
        <section class="search-form-section">
            <div class="container">
                <form method="GET" class="search-form">
                    <div class="search-input-group">
                        <input 
                            type="text" 
                            name="q" 
                            id="searchInput"
                            value="<?php echo htmlspecialchars($query); ?>"
                            placeholder="Buscar jogos, notícias, times, estádios..."
                            class="search-input"
                            autocomplete="off"
                        >
                        <button type="submit" class="search-button">
                            🔍 Buscar
                        </button>
                    </div>
                    
                    <div class="search-filters">
                        <label class="filter-label">
                            <input type="radio" name="type" value="all" <?php echo $type === 'all' ? 'checked' : ''; ?> class="filter-radio">
                            <span class="filter-text">Todos</span>
                        </label>
                        <label class="filter-label">
                            <input type="radio" name="type" value="teams" <?php echo $type === 'teams' ? 'checked' : ''; ?> class="filter-radio">
                            <span class="filter-text">Times</span>
                        </label>
                        <label class="filter-label">
                            <input type="radio" name="type" value="matches" <?php echo $type === 'matches' ? 'checked' : ''; ?> class="filter-radio">
                            <span class="filter-text">Jogos</span>
                        </label>
                        <label class="filter-label">
                            <input type="radio" name="type" value="news" <?php echo $type === 'news' ? 'checked' : ''; ?> class="filter-radio">
                            <span class="filter-text">Notícias</span>
                        </label>
                        <label class="filter-label">
                            <input type="radio" name="type" value="stadiums" <?php echo $type === 'stadiums' ? 'checked' : ''; ?> class="filter-radio">
                            <span class="filter-text">Estádios</span>
                        </label>
                    </div>
                </form>
            </div>
        </section>

        <!-- Search Results -->
        <section class="search-results-section">
            <div class="container">
                <?php if (empty($query)): ?>
                    <div class="search-empty">
                        <div class="search-empty-icon">🔍</div>
                        <h2>Digite algo para buscar</h2>
                        <p>Use a busca acima para encontrar jogos, notícias, times e estádios do Mundial 2026.</p>
                        
                        <div class="search-suggestions">
                            <h3>Sugestões de busca:</h3>
                            <div class="suggestions-grid">
                                <a href="?q=Brasil" class="suggestion-item">
                                    <span class="suggestion-icon">🇧🇷</span>
                                    <span class="suggestion-text">Brasil</span>
                                </a>
                                <a href="?q=Argentina" class="suggestion-item">
                                    <span class="suggestion-icon">🇦🇷</span>
                                    <span class="suggestion-text">Argentina</span>
                                </a>
                                <a href="?q=Final" class="suggestion-item">
                                    <span class="suggestion-icon">🏆</span>
                                    <span class="suggestion-text">Final</span>
                                </a>
                                <a href="?q=MetLife Stadium" class="suggestion-item">
                                    <span class="suggestion-icon">🏟️</span>
                                    <span class="suggestion-text">MetLife Stadium</span>
                                </a>
                                <a href="?q=Grupo A" class="suggestion-item">
                                    <span class="suggestion-icon">📊</span>
                                    <span class="suggestion-text">Grupo A</span>
                                </a>
                                <a href="?q=Neymar" class="suggestion-item">
                                    <span class="suggestion-icon">⚽</span>
                                    <span class="suggestion-text">Neymar</span>
                                </a>
                            </div>
                        </div>
                    </div>
                <?php elseif ($totalResults === 0): ?>
                    <div class="search-empty">
                        <div class="search-empty-icon">😕</div>
                        <h2>Nenhum resultado encontrado</h2>
                        <p>Não encontramos resultados para "<strong><?php echo htmlspecialchars($query); ?></strong>".</p>
                        
                        <div class="search-tips">
                            <h3>Dicas para melhorar sua busca:</h3>
                            <ul>
                                <li>Verifique a ortografia do termo pesquisado</li>
                                <li>Tente usar termos mais genéricos</li>
                                <li>Use palavras-chave diferentes</li>
                                <li>Busque por nomes de times, jogadores ou estádios</li>
                            </ul>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="search-results-header">
                        <h2>Resultados da busca</h2>
                        <p class="results-count">
                            Encontrados <strong><?php echo $totalResults; ?></strong> resultados para 
                            "<strong><?php echo htmlspecialchars($query); ?></strong>"
                        </p>
                    </div>

                    <div class="search-results-list">
                        <?php foreach ($results as $result): ?>
                            <div class="search-result-item" data-type="<?php echo $result['type']; ?>">
                                <div class="result-type-icon">
                                    <?php
                                    switch ($result['type']) {
                                        case 'team':
                                            echo '🏆';
                                            break;
                                        case 'news':
                                            echo '📰';
                                            break;
                                        case 'match':
                                            echo '⚽';
                                            break;
                                        case 'stadium':
                                            echo '🏟️';
                                            break;
                                    }
                                    ?>
                                </div>
                                
                                <div class="result-content">
                                    <h3 class="result-title">
                                        <a href="<?php echo $result['url']; ?>">
                                            <?php echo htmlspecialchars($result['title']); ?>
                                        </a>
                                    </h3>
                                    
                                    <p class="result-description">
                                        <?php echo htmlspecialchars($result['description']); ?>
                                    </p>
                                    
                                    <div class="result-meta">
                                        <span class="result-type">
                                            <?php
                                            switch ($result['type']) {
                                                case 'team':
                                                    echo 'Time';
                                                    break;
                                                case 'news':
                                                    echo 'Notícia';
                                                    break;
                                                case 'match':
                                                    echo 'Jogo';
                                                    break;
                                                case 'stadium':
                                                    echo 'Estádio';
                                                    break;
                                            }
                                            ?>
                                        </span>
                                        
                                        <?php if (isset($result['date'])): ?>
                                            <span class="result-date">
                                                📅 <?php echo date('d/m/Y', strtotime($result['date'])); ?>
                                            </span>
                                        <?php endif; ?>
                                        
                                        <span class="result-relevance">
                                            Relevância: <?php echo $result['relevance']; ?>%
                                        </span>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <!-- Popular Searches -->
        <?php if (empty($query)): ?>
        <section class="popular-searches-section">
            <div class="container">
                <h2>🔥 Buscas Populares</h2>
                <div class="popular-searches-grid">
                    <a href="?q=Brasil vs Argentina" class="popular-item">
                        <span class="popular-icon">⚽</span>
                        <span class="popular-text">Brasil vs Argentina</span>
                    </a>
                    <a href="?q=Messi" class="popular-item">
                        <span class="popular-icon">🌟</span>
                        <span class="popular-text">Messi</span>
                    </a>
                    <a href="?q=Final da Copa" class="popular-item">
                        <span class="popular-icon">🏆</span>
                        <span class="popular-text">Final da Copa</span>
                    </a>
                    <a href="?q=Estádio do Maracanã" class="popular-item">
                        <span class="popular-icon">🏟️</span>
                        <span class="popular-text">Estádio do Maracanã</span>
                    </a>
                    <a href="?q=Grupo da Morte" class="popular-item">
                        <span class="popular-icon">💀</span>
                        <span class="popular-text">Grupo da Morte</span>
                    </a>
                    <a href="?q=Artilheiro" class="popular-item">
                        <span class="popular-icon">🥅</span>
                        <span class="popular-text">Artilheiro</span>
                    </a>
                </div>
            </div>
        </section>
        <?php endif; ?>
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
                        <li><a href="busca.php">Busca</a></li>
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
    <script>
        // Auto-complete functionality
        const searchInput = document.getElementById('searchInput');
        let searchTimeout;
        
        searchInput.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                const query = this.value.trim();
                if (query.length >= 2) {
                    // Aqui poderia implementar AJAX para sugestões
                    console.log('Buscar sugestões para:', query);
                }
            }, 300);
        });

        // Highlight search term in results
        function highlightTerm(text, term) {
            if (!term) return text;
            
            const regex = new RegExp(`(${term})`, 'gi');
            return text.replace(regex, '<mark>$1</mark>');
        }

        // Keyboard navigation
        document.addEventListener('keydown', function(e) {
            // Ctrl+K or Cmd+K to focus search
            if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
                e.preventDefault();
                searchInput.focus();
            }
        });

        // Search analytics (placeholder for future implementation)
        function trackSearch(query, resultsCount) {
            // Aqui poderia implementar analytics de busca
            console.log('Search tracked:', { query, resultsCount });
        }

        // Track search when results are displayed
        <?php if (!empty($query)): ?>
            trackSearch('<?php echo addslashes($query); ?>', <?php echo $totalResults; ?>);
        <?php endif; ?>
    </script>
</body>
</html>
