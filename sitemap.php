<?php
/**
 * Sitemap Dinâmico - Mundial 2026
 * Gera sitemap.xml para SEO
 */

// Definir constantes
define('ROOT_PATH', __DIR__);
define('BACKEND_PATH', __DIR__ . '/backend');

// Carregar configurações
require_once BACKEND_PATH . '/config/config.php';

// Carregar DataProvider
require_once BACKEND_PATH . '/models/DataProvider.php';

// Configurar header XML
header('Content-Type: application/xml; charset=utf-8');
header('Cache-Control: max-age=3600, public'); // Cache de 1 hora

// Carregar dados
$dataProvider = new DataProvider();
$baseUrl = 'https://mundial2026.com'; // Alterar para domínio real

// Gerar sitemap
echo '<?xml version="1.0" encoding="UTF-8"?>';
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1" xmlns:news="http://www.google.com/schemas/sitemap-news/0.9">';

// Página principal
echo generateUrlEntry($baseUrl, '1.0', 'daily', date('Y-m-d'));

// Páginas estáticas
$staticPages = [
    '/calendar' => ['priority' => '0.8', 'changefreq' => 'daily'],
    '/groups' => ['priority' => '0.8', 'changefreq' => 'daily'],
    '/teams' => ['priority' => '0.7', 'changefreq' => 'weekly'],
    '/news' => ['priority' => '0.9', 'changefreq' => 'daily'],
    '/about' => ['priority' => '0.5', 'changefreq' => 'monthly'],
    '/contact' => ['priority' => '0.5', 'changefreq' => 'monthly'],
    '/privacy' => ['priority' => '0.3', 'changefreq' => 'yearly'],
    '/terms' => ['priority' => '0.3', 'changefreq' => 'yearly']
];

foreach ($staticPages as $path => $data) {
    echo generateUrlEntry($baseUrl . $path, $data['priority'], $data['changefreq'], date('Y-m-d'));
}

// Páginas de jogos
$matches = $dataProvider->getMatches();
foreach ($matches as $match) {
    $lastmod = $match['data'];
    $priority = '0.7';
    
    // Jogos recentes ou futuros têm prioridade maior
    $matchDate = new DateTime($match['data']);
    $today = new DateTime();
    $daysDiff = $today->diff($matchDate)->days;
    
    if ($daysDiff <= 7) {
        $priority = '0.9';
    } elseif ($daysDiff <= 30) {
        $priority = '0.8';
    }
    
    echo generateUrlEntry($baseUrl . "/match/{$match['id']}", $priority, 'daily', $lastmod);
}

// Páginas de times
$teams = $dataProvider->getTeams();
foreach ($teams as $team) {
    echo generateUrlEntry($baseUrl . "/team/{$team['id']}", '0.6', 'weekly', date('Y-m-d'));
}

// Páginas de grupos
$groups = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H'];
foreach ($groups as $group) {
    echo generateUrlEntry($baseUrl . "/group/{$group}", '0.7', 'daily', date('Y-m-d'));
}

// Páginas de notícias
$news = $dataProvider->getNews();
foreach ($news as $article) {
    echo generateUrlEntry($baseUrl . "/news/{$article['id']}", '0.8', 'daily', $article['data']);
}

// Páginas de estádios
$stadiums = $dataProvider->getStadiums();
foreach ($stadiums as $stadium) {
    echo generateUrlEntry($baseUrl . "/stadium/{$stadium['id']}", '0.5', 'monthly', date('Y-m-d'));
}

echo '</urlset>';

/**
 * Gerar entrada de URL para o sitemap
 */
function generateUrlEntry($url, $priority, $changefreq, $lastmod) {
    $xml = '<url>';
    $xml .= '<loc>' . htmlspecialchars($url) . '</loc>';
    $xml .= '<lastmod>' . $lastmod . '</lastmod>';
    $xml .= '<changefreq>' . $changefreq . '</changefreq>';
    $xml .= '<priority>' . $priority . '</priority>';
    $xml .= '</url>';
    return $xml;
}
?>
