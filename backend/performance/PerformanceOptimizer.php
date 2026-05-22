<?php
/**
 * Performance Optimizer - Mundial 2026
 * Otimizações finais de performance para produção
 */

class PerformanceOptimizer {
    
    private static $instance = null;
    private $startTime;
    private $queries = [];
    private $cacheHits = 0;
    private $cacheMisses = 0;
    
    private function __construct() {
        $this->startTime = microtime(true);
        $this->initializeOptimizations();
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Inicializar otimizações
     */
    private function initializeOptimizations() {
        // Otimizar PHP
        $this->optimizePHP();
        
        // Otimizar banco de dados
        $this->optimizeDatabase();
        
        // Otimizar cache
        $this->optimizeCache();
        
        // Otimizar assets
        $this->optimizeAssets();
    }
    
    /**
     * Otimizar configurações PHP
     */
    private function optimizePHP() {
        // Configurar timezone
        date_default_timezone_set('America/Sao_Paulo');
        
        // Otimizar memória
        ini_set('memory_limit', '256M');
        
        // Configurar output buffering
        if (!ob_get_level()) {
            ob_start('ob_gzhandler');
        }
        
        // Comprimir output se não estiver comprimido
        if (!headers_sent() && !ob_get_level()) {
            ob_start('ob_gzhandler');
        }
    }
    
    /**
     * Otimizar banco de dados
     */
    private function optimizeDatabase() {
        if (!USE_DATABASE) {
            return;
        }
        
        try {
            $pdo = getPDOConnection();
            
            // Configurar charset UTF8MB4
            $pdo->exec("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");
            
            // Configurar timezone MySQL
            $pdo->exec("SET time_zone = '-03:00'");
            
            // Habilitar query cache (se disponível)
            $pdo->exec("SET query_cache_type = ON");
            $pdo->exec("SET query_cache_size = 268435456"); // 256MB
            
        } catch (Exception $e) {
            error_log("Erro ao otimizar banco: " . $e->getMessage());
        }
    }
    
    /**
     * Otimizar cache
     */
    private function optimizeCache() {
        // Limpar cache expirado
        if (class_exists('CacheManager')) {
            $cache = CacheManager::getInstance();
            $cache->cleanup();
        }
    }
    
    /**
     * Otimizar assets
     */
    private function optimizeAssets() {
        // Configurar headers de cache para assets
        if (!headers_sent()) {
            // Cache para CSS/JS
            header('Cache-Control: public, max-age=31536000');
            
            // Compressão
            if (extension_loaded('zlib') && !ob_get_level()) {
                ob_start('ob_gzhandler');
            }
        }
    }
    
    /**
     * Registrar query para análise
     */
    public function logQuery($sql, $params = [], $executionTime = null) {
        if (APP_DEBUG) {
            $this->queries[] = [
                'sql' => $sql,
                'params' => $params,
                'execution_time' => $executionTime,
                'backtrace' => debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 2)
            ];
        }
    }
    
    /**
     * Registrar hit do cache
     */
    public function logCacheHit() {
        $this->cacheHits++;
    }
    
    /**
     * Registrar miss do cache
     */
    public function logCacheMiss() {
        $this->cacheMisses++;
    }
    
    /**
     * Obter estatísticas de performance
     */
    public function getPerformanceStats() {
        $endTime = microtime(true);
        $totalTime = round(($endTime - $this->startTime) * 1000, 2);
        
        $memoryUsage = memory_get_usage(true);
        $peakMemory = memory_get_peak_usage(true);
        
        return [
            'execution_time' => $totalTime,
            'memory_usage' => $this->formatBytes($memoryUsage),
            'peak_memory' => $this->formatBytes($peakMemory),
            'queries_count' => count($this->queries),
            'cache_hits' => $this->cacheHits,
            'cache_misses' => $this->cacheMisses,
            'cache_hit_rate' => $this->calculateCacheHitRate(),
            'queries' => APP_DEBUG ? $this->queries : []
        ];
    }
    
    /**
     * Calcular taxa de acerto do cache
     */
    private function calculateCacheHitRate() {
        $total = $this->cacheHits + $this->cacheMisses;
        
        if ($total === 0) {
            return 0;
        }
        
        return round(($this->cacheHits / $total) * 100, 2);
    }
    
    /**
     * Formatar bytes
     */
    private function formatBytes($bytes, $precision = 2) {
        $units = ['B', 'KB', 'MB', 'GB'];
        
        for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
            $bytes /= 1024;
        }
        
        return round($bytes, $precision) . ' ' . $units[$i];
    }
    
    /**
     * Otimizar query SQL
     */
    public function optimizeQuery($sql, $params = []) {
        $startTime = microtime(true);
        
        try {
            $pdo = getPDOConnection();
            $stmt = $pdo->prepare($sql);
            
            if (!empty($params)) {
                $stmt->execute($params);
            } else {
                $stmt->execute();
            }
            
            $executionTime = round((microtime(true) - $startTime) * 1000, 2);
            
            // Log da query
            $this->logQuery($sql, $params, $executionTime);
            
            // Alertar se query for muito lenta
            if ($executionTime > 1000) { // mais de 1 segundo
                error_log("Query lenta detectada: {$executionTime}ms - {$sql}");
            }
            
            return $stmt;
            
        } catch (Exception $e) {
            $executionTime = round((microtime(true) - $startTime) * 1000, 2);
            $this->logQuery($sql, $params, $executionTime);
            
            throw $e;
        }
    }
    
    /**
     * Executar query com cache
     */
    public function cachedQuery($cacheKey, $sql, $params = [], $ttl = 300) {
        $cache = CacheManager::getInstance();
        
        return $cache->remember($cacheKey, function() use ($sql, $params) {
            return $this->optimizeQuery($sql, $params)->fetchAll();
        }, $ttl);
    }
    
    /**
     * Minificar HTML
     */
    public function minifyHTML($html) {
        // Remover comentários (exceto condicionais)
        $html = preg_replace('/<!--(?!\[if)(?!<!)>.*?-->/s', '', $html);
        
        // Remover espaços em branco excessivos
        $html = preg_replace('/\s+/', ' ', $html);
        
        // Remover espaços entre tags
        $html = preg_replace('/>\s+</', '><', $html);
        
        return trim($html);
    }
    
    /**
     * Minificar CSS
     */
    public function minifyCSS($css) {
        // Remover comentários
        $css = preg_replace('/\/\*.*?\*\//s', '', $css);
        
        // Remover espaços em branco excessivos
        $css = preg_replace('/\s+/', ' ', $css);
        
        // Remover espaços desnecessários
        $css = preg_replace('/\s*([{}:;,])\s*/', '$1', $css);
        
        return trim($css);
    }
    
    /**
     * Minificar JavaScript
     */
    public function minifyJS($js) {
        // Remover comentários de linha
        $js = preg_replace('/\/\/.*$/m', '', $js);
        
        // Remover comentários de bloco
        $js = preg_replace('/\/\*.*?\*\//s', '', $js);
        
        // Remover espaços em branco excessivos
        $js = preg_replace('/\s+/', ' ', $js);
        
        // Remover espaços desnecessários
        $js = preg_replace('/\s*([{}();,])\s*/', '$1', $js);
        
        return trim($js);
    }
    
    /**
     * Otimizar imagens automaticamente
     */
    public function optimizeImage($imagePath, $quality = 85) {
        if (!file_exists($imagePath)) {
            return false;
        }
        
        $imageInfo = getimagesize($imagePath);
        
        if (!$imageInfo) {
            return false;
        }
        
        $mimeType = $imageInfo['mime'];
        
        // Otimizar apenas para JPEG e PNG
        if (!in_array($mimeType, ['image/jpeg', 'image/png'])) {
            return false;
        }
        
        try {
            $image = null;
            
            switch ($mimeType) {
                case 'image/jpeg':
                    $image = imagecreatefromjpeg($imagePath);
                    if ($image) {
                        imagejpeg($image, $imagePath, $quality);
                        imagedestroy($image);
                    }
                    break;
                    
                case 'image/png':
                    $image = imagecreatefrompng($imagePath);
                    if ($image) {
                        // Compressão PNG (0-9)
                        $compression = 9;
                        imagepng($image, $imagePath, $compression);
                        imagedestroy($image);
                    }
                    break;
            }
            
            return true;
            
        } catch (Exception $e) {
            error_log("Erro ao otimizar imagem: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Gerar WebP a partir de JPEG/PNG
     */
    public function generateWebP($imagePath, $quality = 85) {
        if (!function_exists('imagewebp')) {
            return false;
        }
        
        if (!file_exists($imagePath)) {
            return false;
        }
        
        $imageInfo = getimagesize($imagePath);
        
        if (!$imageInfo) {
            return false;
        }
        
        $mimeType = $imageInfo['mime'];
        $webpPath = preg_replace('/\.(jpg|jpeg|png)$/i', '.webp', $imagePath);
        
        try {
            $image = null;
            
            switch ($mimeType) {
                case 'image/jpeg':
                    $image = imagecreatefromjpeg($imagePath);
                    break;
                    
                case 'image/png':
                    $image = imagecreatefrompng($imagePath);
                    break;
                    
                default:
                    return false;
            }
            
            if ($image) {
                imagewebp($image, $webpPath, $quality);
                imagedestroy($image);
                return $webpPath;
            }
            
        } catch (Exception $e) {
            error_log("Erro ao gerar WebP: " . $e->getMessage());
        }
        
        return false;
    }
    
    /**
     * Adicionar headers de performance
     */
    public function setPerformanceHeaders() {
        if (headers_sent()) {
            return;
        }
        
        // Headers de cache
        header('Cache-Control: public, max-age=3600');
        header('Vary: Accept-Encoding');
        
        // Headers de compressão
        if (extension_loaded('zlib')) {
            header('Content-Encoding: gzip');
        }
        
        // Headers de segurança
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('X-XSS-Protection: 1; mode=block');
        
        // Headers de performance
        header('Connection: keep-alive');
    }
    
    /**
     * Finalizar e exibir estatísticas (debug)
     */
    public function finalize() {
        if (APP_DEBUG && !headers_sent()) {
            $stats = $this->getPerformanceStats();
            
            echo "<!-- Performance Stats -->";
            echo "<!-- Execution Time: {$stats['execution_time']}ms -->";
            echo "<!-- Memory Usage: {$stats['memory_usage']} -->";
            echo "<!-- Peak Memory: {$stats['peak_memory']} -->";
            echo "<!-- Queries: {$stats['queries_count']} -->";
            echo "<!-- Cache Hits: {$stats['cache_hits']} -->";
            echo "<!-- Cache Misses: {$stats['cache_misses']} -->";
            echo "<!-- Cache Hit Rate: {$stats['cache_hit_rate']}% -->";
            
            if (!empty($stats['queries'])) {
                echo "<!-- SQL Queries: -->";
                foreach ($stats['queries'] as $query) {
                    echo "<!-- Query: {$query['sql']} ({$query['execution_time']}ms) -->";
                }
            }
        }
    }
    
    /**
     * Otimizar entrega de conteúdo
     */
    public function optimizeContentDelivery($content, $type = 'html') {
        switch ($type) {
            case 'html':
                return $this->minifyHTML($content);
            case 'css':
                return $this->minifyCSS($content);
            case 'js':
                return $this->minifyJS($content);
            default:
                return $content;
        }
    }
    
    /**
     * Limpar recursos otimizados
     */
    public function cleanup() {
        // Limpar cache antigo
        if (class_exists('CacheManager')) {
            $cache = CacheManager::getInstance();
            $cache->cleanup();
        }
        
        // Limpar logs antigos
        $this->cleanupOldLogs();
    }
    
    /**
     * Limpar logs antigos
     */
    private function cleanupOldLogs() {
        $logDir = __DIR__ . '/../../logs/';
        $maxAge = 7 * 24 * 60 * 60; // 7 dias
        
        if (!is_dir($logDir)) {
            return;
        }
        
        $files = scandir($logDir);
        $cutoffTime = time() - $maxAge;
        
        foreach ($files as $file) {
            if ($file === '.' || $file === '..') {
                continue;
            }
            
            $filePath = $logDir . $file;
            
            if (is_file($filePath) && filemtime($filePath) < $cutoffTime) {
                unlink($filePath);
            }
        }
    }
}

// Função helper global
function performance() {
    return PerformanceOptimizer::getInstance();
}

// Inicializar otimizador
if (!defined('PERFORMANCE_INITIALIZED')) {
    define('PERFORMANCE_INITIALIZED', true);
    $optimizer = PerformanceOptimizer::getInstance();
    
    // Registrar shutdown function para estatísticas
    register_shutdown_function(function() use ($optimizer) {
        $optimizer->finalize();
    });
}
?>
