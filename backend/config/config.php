<?php
/**
 * Configurações Gerais - Mundial 2026
 * Sistema com dados internos (JSON) - Sem APIs externas
 */

class Config {
    // Carregar configurações do .env
    public static function get($key, $default = null) {
        static $loaded = false;
        
        if (!$loaded) {
            self::loadEnv();
            $loaded = true;
        }
        
        return $_ENV[$key] ?? $default;
    }

    private static function loadEnv() {
        $envFile = dirname(__DIR__, 2) . '/.env';
        
        if (file_exists($envFile)) {
            $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            
            foreach ($lines as $line) {
                if (strpos($line, '#') === 0) continue;
                
                if (strpos($line, '=') !== false) {
                    list($key, $value) = explode('=', $line, 2);
                    $key = trim($key);
                    $value = trim($value);
                    
                    // Remove aspas se existirem
                    $value = trim($value, '"\'');
                    
                    $_ENV[$key] = $value;
                    $_SERVER[$key] = $value;
                }
            }
        }
    }

    // Configurações de Cache (desativado para dados internos)
    public static function getCacheTTL($type) {
        // Cache desativado - dados são lidos diretamente dos JSONs
        return false;
    }

    // Configurações de Dados Internos
    public static function getDataPath() {
        return dirname(__DIR__, 2) . '/data';
    }
    
    // Verificar se cache está habilitado
    public static function isCacheEnabled() {
        return self::get('CACHE_ENABLED', 'false') === 'true';
    }

    // Verificar se está em modo de desenvolvimento
    public static function isDebug() {
        return self::get('APP_DEBUG', 'false') === 'true';
    }

    // Obter ambiente
    public static function getEnvironment() {
        return self::get('APP_ENV', 'production');
    }
}
