<?php
/**
 * Teste do Repository - Mundial 2026
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>🧪 TESTE DO REPOSITORY</h1>";

try {
    require_once 'backend/repositories/BaseRepository.php';
    echo "✅ BaseRepository carregado<br>";
    
    require_once 'backend/repositories/NewsRepository.php';
    echo "✅ NewsRepository carregado<br>";
    
    $newsRepo = new NewsRepository();
    echo "✅ NewsRepository instanciado<br>";
    
    $news = $newsRepo->allOrdered();
    echo "✅ allOrdered() executado<br>";
    
    echo "✅ Total de notícias: " . count($news) . "<br>";
    
    if (!empty($news)) {
        $firstNews = $news[0];
        echo "✅ Primeira notícia: " . ($firstNews['titulo'] ?? 'Sem título') . "<br>";
        echo "✅ Keys disponíveis: " . implode(', ', array_keys($firstNews)) . "<br>";
    } else {
        echo "❌ Nenhuma notícia encontrada<br>";
    }
    
} catch (Exception $e) {
    echo "❌ Erro: " . $e->getMessage() . "<br>";
    echo "❌ Stack trace: <pre>" . $e->getTraceAsString() . "</pre><br>";
}

echo "<p><a href='index.php'>Testar sistema principal</a></p>";
?>
