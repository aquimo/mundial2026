<?php
/**
 * Cache Manager - Mundial 2026
 * Sistema inteligente de cache com TTL dinâmico
 */

class CacheManager {
    
    private static $instance = null;
    private $cachePath;
    private $enabled;
    private $defaultTTL;
    
    private function __construct() {
        $this->cachePath = __DIR__ . '/../../cache/';
        $this->enabled = defined('CACHE_ENABLED') && CACHE_ENABLED;
        $this->defaultTTL = defined('CACHE_TTL_DEFAULT') ? CACHE_TTL_DEFAULT : 300;
        
        $this->ensureCacheDirectory();
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Obter item do cache
     */
    public function get($key, $default = null) {
        if (!$this->enabled) {
            return $default;
        }
        
        $filename = $this->getFilename($key);
        
        if (!file_exists($filename)) {
            return $default;
        }
        
        $data = $this->readCacheFile($filename);
        
        if ($data === null || $this->isExpired($data)) {
            $this->delete($key);
            return $default;
        }
        
        return $data['content'];
    }
    
    /**
     * Definir item no cache
     */
    public function set($key, $content, $ttl = null) {
        if (!$this->enabled) {
            return false;
        }
        
        $ttl = $ttl ?? $this->defaultTTL;
        $filename = $this->getFilename($key);
        
        $data = [
            'content' => $content,
            'created_at' => time(),
            'expires_at' => time() + $ttl,
            'ttl' => $ttl
        ];
        
        return $this->writeCacheFile($filename, $data);
    }
    
    /**
     * Verificar se item existe e não expirou
     */
    public function has($key) {
        return $this->get($key) !== null;
    }
    
    /**
     * Excluir item do cache
     */
    public function delete($key) {
        if (!$this->enabled) {
            return false;
        }
        
        $filename = $this->getFilename($key);
        
        if (file_exists($filename)) {
            return unlink($filename);
        }
        
        return true;
    }
    
    /**
     * Limpar todo o cache
     */
    public function clear() {
        if (!$this->enabled) {
            return false;
        }
        
        $files = glob($this->cachePath . '*.cache');
        $deleted = 0;
        
        foreach ($files as $file) {
            if (unlink($file)) {
                $deleted++;
            }
        }
        
        return $deleted;
    }
    
    /**
     * Limpar cache expirado
     */
    public function cleanup() {
        if (!$this->enabled) {
            return 0;
        }
        
        $files = glob($this->cachePath . '*.cache');
        $cleaned = 0;
        
        foreach ($files as $file) {
            $data = $this->readCacheFile($file);
            
            if ($data === null || $this->isExpired($data)) {
                if (unlink($file)) {
                    $cleaned++;
                }
            }
        }
        
        return $cleaned;
    }
    
    /**
     * Obter estatísticas do cache
     */
    public function getStats() {
        if (!$this->enabled) {
            return [
                'enabled' => false,
                'total_files' => 0,
                'total_size' => 0,
                'expired_files' => 0
            ];
        }
        
        $files = glob($this->cachePath . '*.cache');
        $totalSize = 0;
        $expiredFiles = 0;
        
        foreach ($files as $file) {
            $totalSize += filesize($file);
            
            $data = $this->readCacheFile($file);
            if ($data !== null && $this->isExpired($data)) {
                $expiredFiles++;
            }
        }
        
        return [
            'enabled' => true,
            'total_files' => count($files),
            'total_size' => $this->formatBytes($totalSize),
            'expired_files' => $expiredFiles,
            'cache_path' => $this->cachePath
        ];
    }
    
    /**
     * Cache com callback (cache miss)
     */
    public function remember($key, $callback, $ttl = null) {
        $value = $this->get($key);
        
        if ($value === null) {
            $value = call_user_func($callback);
            $this->set($key, $value, $ttl);
        }
        
        return $value;
    }
    
    /**
     * Cache para homepage
     */
    public function getHomepage($callback) {
        return $this->remember('homepage', $callback, CACHE_TTL_HOME);
    }
    
    /**
     * Cache para jogos ao vivo
     */
    public function getLiveMatches($callback) {
        return $this->remember('live_matches', $callback, CACHE_TTL_LIVE);
    }
    
    /**
     * Cache para notícias
     */
    public function getNews($callback, $category = null) {
        $key = $category ? "news_{$category}" : 'news';
        return $this->remember($key, $callback, CACHE_TTL_DEFAULT);
    }
    
    /**
     * Cache para classificações
     */
    public function getStandings($callback, $group = null) {
        $key = $group ? "standings_{$group}" : 'standings';
        return $this->remember($key, $callback, CACHE_TTL_HOME);
    }
    
    /**
     * Cache para times
     */
    public function getTeams($callback) {
        return $this->remember('teams', $callback, 3600); // 1 hora
    }
    
    /**
     * Cache para jogadores
     */
    public function getPlayers($callback, $teamId = null) {
        $key = $teamId ? "players_team_{$teamId}" : 'players';
        return $this->remember($key, $callback, 1800); // 30 minutos
    }
    
    /**
     * Cache para jogos
     */
    public function getMatches($callback, $filters = []) {
        $key = 'matches';
        if (!empty($filters)) {
            $key .= '_' . md5(serialize($filters));
        }
        return $this->remember($key, $callback, 300); // 5 minutos
    }
    
    /**
     * Invalidar cache por padrão
     */
    public function invalidatePattern($pattern) {
        if (!$this->enabled) {
            return 0;
        }
        
        $files = glob($this->cachePath . '*.cache');
        $invalidated = 0;
        
        foreach ($files as $file) {
            $filename = basename($file, '.cache');
            
            if (fnmatch($pattern, $filename)) {
                if (unlink($file)) {
                    $invalidated++;
                }
            }
        }
        
        return $invalidated;
    }
    
    /**
     * Invalidar cache quando jogo é atualizado
     */
    public function invalidateMatchCache() {
        $this->delete('live_matches');
        $this->invalidatePattern('matches_*');
        $this->invalidatePattern('standings_*');
        $this->delete('homepage');
    }
    
    /**
     * Invalidar cache quando notícia é atualizada
     */
    public function invalidateNewsCache() {
        $this->invalidatePattern('news_*');
        $this->delete('homepage');
    }
    
    /**
     * Invalidar cache quando time é atualizado
     */
    public function invalidateTeamCache() {
        $this->delete('teams');
        $this->invalidatePattern('players_*');
        $this->invalidatePattern('matches_*');
        $this->invalidatePattern('standings_*');
        $this->delete('homepage');
    }
    
    /**
     * Gerar nome de arquivo para chave
     */
    private function getFilename($key) {
        $safeKey = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $key);
        return $this->cachePath . $safeKey . '.cache';
    }
    
    /**
     * Ler arquivo de cache
     */
    private function readCacheFile($filename) {
        if (!file_exists($filename)) {
            return null;
        }
        
        $content = file_get_contents($filename);
        if ($content === false) {
            return null;
        }
        
        $data = unserialize($content);
        
        if ($data === false || !is_array($data)) {
            return null;
        }
        
        return $data;
    }
    
    /**
     * Escrever arquivo de cache
     */
    private function writeCacheFile($filename, $data) {
        $content = serialize($data);
        
        // Escrever com bloqueio para evitar concorrência
        $result = file_put_contents($filename, $content, LOCK_EX);
        
        return $result !== false;
    }
    
    /**
     * Verificar se cache expirou
     */
    private function isExpired($data) {
        return time() > $data['expires_at'];
    }
    
    /**
     * Garantir diretório de cache
     */
    private function ensureCacheDirectory() {
        if (!is_dir($this->cachePath)) {
            mkdir($this->cachePath, 0755, true);
        }
        
        // Criar .htaccess para proteger cache
        $htaccess = $this->cachePath . '.htaccess';
        if (!file_exists($htaccess)) {
            file_put_contents($htaccess, "Deny from all\n");
        }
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
     * Obter TTL baseado no tipo de conteúdo
     */
    public function getTTLByType($type) {
        $ttls = [
            'homepage' => CACHE_TTL_HOME,
            'live_matches' => CACHE_TTL_LIVE,
            'news' => CACHE_TTL_DEFAULT,
            'standings' => CACHE_TTL_HOME,
            'teams' => 3600,
            'players' => 1800,
            'matches' => 300,
            'stadiums' => 7200
        ];
        
        return $ttls[$type] ?? $this->defaultTTL;
    }
    
    /**
     * Cache com tags para invalidação seletiva
     */
    public function rememberWithTags($key, $callback, $ttl = null, $tags = []) {
        $value = $this->get($key);
        
        if ($value === null) {
            $value = call_user_func($callback);
            $this->set($key, $value, $ttl);
            
            // Salvar tags para invalidação posterior
            if (!empty($tags)) {
                $this->saveTags($key, $tags);
            }
        }
        
        return $value;
    }
    
    /**
     * Salvar tags para uma chave
     */
    private function saveTags($key, $tags) {
        $tagsFile = $this->cachePath . '.tags';
        $tagData = [];
        
        if (file_exists($tagsFile)) {
            $tagData = unserialize(file_get_contents($tagsFile));
        }
        
        foreach ($tags as $tag) {
            if (!isset($tagData[$tag])) {
                $tagData[$tag] = [];
            }
            
            if (!in_array($key, $tagData[$tag])) {
                $tagData[$tag][] = $key;
            }
        }
        
        file_put_contents($tagsFile, serialize($tagData));
    }
    
    /**
     * Invalidar cache por tag
     */
    public function invalidateByTag($tag) {
        $tagsFile = $this->cachePath . '.tags';
        
        if (!file_exists($tagsFile)) {
            return 0;
        }
        
        $tagData = unserialize(file_get_contents($tagsFile));
        
        if (!isset($tagData[$tag])) {
            return 0;
        }
        
        $invalidated = 0;
        foreach ($tagData[$tag] as $key) {
            if ($this->delete($key)) {
                $invalidated++;
            }
        }
        
        // Remover tag
        unset($tagData[$tag]);
        file_put_contents($tagsFile, serialize($tagData));
        
        return $invalidated;
    }
}

// Função helper global
function cache() {
    return CacheManager::getInstance();
}
?>
