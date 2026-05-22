<?php
/**
 * Translator - Mundial 2026
 * Sistema de internacionalização
 */

class Translator {
    
    private static $instance = null;
    private $translations = [];
    private $currentLanguage = 'pt';
    private $fallbackLanguage = 'pt';
    
    private function __construct() {
        $this->loadLanguage();
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Carregar idioma atual
     */
    private function loadLanguage() {
        // Determinar idioma
        $this->currentLanguage = $this->detectLanguage();
        
        // Carregar arquivo de tradução
        $langFile = __DIR__ . '/../../lang/' . $this->currentLanguage . '.php';
        
        if (file_exists($langFile)) {
            $this->translations = require $langFile;
        } else {
            // Fallback para português
            $fallbackFile = __DIR__ . '/../../lang/' . $this->fallbackLanguage . '.php';
            if (file_exists($fallbackFile)) {
                $this->translations = require $fallbackFile;
                $this->currentLanguage = $this->fallbackLanguage;
            }
        }
    }
    
    /**
     * Detectar idioma do usuário
     */
    private function detectLanguage() {
        // 1. Verificar sessão
        if (isset($_SESSION['user']['idioma'])) {
            return $_SESSION['user']['idioma'];
        }
        
        // 2. Verificar cookie
        if (isset($_COOKIE['mundial2026_lang'])) {
            return $_COOKIE['mundial2026_lang'];
        }
        
        // 3. Verificar Accept-Language header
        if (isset($_SERVER['HTTP_ACCEPT_LANGUAGE'])) {
            $languages = $this->parseAcceptLanguage($_SERVER['HTTP_ACCEPT_LANGUAGE']);
            
            $supportedLanguages = ['pt', 'en', 'es', 'fr'];
            
            foreach ($languages as $lang) {
                $langCode = strtolower(substr($lang, 0, 2));
                if (in_array($langCode, $supportedLanguages)) {
                    return $langCode;
                }
            }
        }
        
        // 4. Padrão: português
        return $this->fallbackLanguage;
    }
    
    /**
     * Parse do header Accept-Language
     */
    private function parseAcceptLanguage($header) {
        $languages = [];
        
        // Separar idiomas
        $parts = explode(',', $header);
        
        foreach ($parts as $part) {
            $part = trim($part);
            
            // Extrair código e qualidade
            if (preg_match('/^([a-z]{1,2}(?:-[A-Z]{1,2})?)(?:;q=([0-9.]+))?/', $part, $matches)) {
                $lang = $matches[1];
                $quality = isset($matches[2]) ? (float) $matches[2] : 1.0;
                
                $languages[$lang] = $quality;
            }
        }
        
        // Ordenar por qualidade
        arsort($languages);
        
        return array_keys($languages);
    }
    
    /**
     * Traduzir uma chave
     */
    public function translate($key, $params = [], $language = null) {
        $lang = $language ?: $this->currentLanguage;
        
        // Se não for o idioma atual, carregar tradução específica
        if ($language && $language !== $this->currentLanguage) {
            $translations = $this->loadSpecificLanguage($language);
        } else {
            $translations = $this->translations;
        }
        
        // Obter tradução
        $translation = $this->getNestedValue($translations, $key);
        
        // Se não encontrar, tentar fallback
        if (!$translation && $language !== $this->fallbackLanguage) {
            $fallbackTranslations = $this->loadSpecificLanguage($this->fallbackLanguage);
            $translation = $this->getNestedValue($fallbackTranslations, $key);
        }
        
        // Se ainda não encontrar, retornar a chave
        if (!$translation) {
            return $key;
        }
        
        // Substituir parâmetros
        if (!empty($params)) {
            foreach ($params as $param => $value) {
                $translation = str_replace(':' . $param, $value, $translation);
            }
        }
        
        return $translation;
    }
    
    /**
     * Obter valor aninhado de array
     */
    private function getNestedValue($array, $key) {
        $keys = explode('.', $key);
        $value = $array;
        
        foreach ($keys as $k) {
            if (!is_array($value) || !isset($value[$k])) {
                return null;
            }
            $value = $value[$k];
        }
        
        return $value;
    }
    
    /**
     * Carregar idioma específico
     */
    private function loadSpecificLanguage($language) {
        $langFile = __DIR__ . '/../../lang/' . $language . '.php';
        
        if (file_exists($langFile)) {
            return require $langFile;
        }
        
        return [];
    }
    
    /**
     * Mudar idioma
     */
    public function setLanguage($language) {
        if (!in_array($language, ['pt', 'en', 'es', 'fr'])) {
            return false;
        }
        
        $this->currentLanguage = $language;
        
        // Salvar na sessão
        if (isset($_SESSION['user'])) {
            $_SESSION['user']['idioma'] = $language;
        }
        
        // Salvar no cookie
        setcookie('mundial2026_lang', $language, time() + (365 * 24 * 60 * 60), '/');
        
        // Recarregar traduções
        $this->loadLanguage();
        
        return true;
    }
    
    /**
     * Obter idioma atual
     */
    public function getCurrentLanguage() {
        return $this->currentLanguage;
    }
    
    /**
     * Obter todos os idiomas suportados
     */
    public function getSupportedLanguages() {
        return [
            'pt' => [
                'name' => 'Português',
                'native_name' => 'Português',
                'flag' => '🇧🇷'
            ],
            'en' => [
                'name' => 'English',
                'native_name' => 'English',
                'flag' => '🇺🇸'
            ],
            'es' => [
                'name' => 'Spanish',
                'native_name' => 'Español',
                'flag' => '🇪🇸'
            ],
            'fr' => [
                'name' => 'French',
                'native_name' => 'Français',
                'flag' => '🇫🇷'
            ]
        ];
    }
    
    /**
     * Obter tradução formatada com pluralização
     */
    public function translatePlural($key, $count, $params = []) {
        $translationKey = $key;
        
        // Lógica de pluralização simples (inglês)
        if ($count === 1) {
            $translationKey .= '_singular';
        } else {
            $translationKey .= '_plural';
        }
        
        $translation = $this->translate($translationKey, $params);
        
        // Se não encontrar tradução pluralizada, usar a chave original
        if ($translation === $translationKey) {
            $translation = $this->translate($key, array_merge($params, ['count' => $count]));
        }
        
        return $translation;
    }
    
    /**
     * Obter data formatada conforme idioma
     */
    public function formatDate($date, $format = 'date') {
        $formats = [
            'pt' => [
                'date' => 'd/m/Y',
                'time' => 'H:i',
                'datetime' => 'd/m/Y H:i',
                'full' => 'd \d\e\ F \d\e Y'
            ],
            'en' => [
                'date' => 'm/d/Y',
                'time' => 'H:i',
                'datetime' => 'm/d/Y H:i',
                'full' => 'F j, Y'
            ],
            'es' => [
                'date' => 'd/m/Y',
                'time' => 'H:i',
                'datetime' => 'd/m/Y H:i',
                'full' => 'd \d\e F \d\e Y'
            ],
            'fr' => [
                'date' => 'd/m/Y',
                'time' => 'H:i',
                'datetime' => 'd/m/Y H:i',
                'full' => 'd F Y'
            ]
        ];
        
        $langFormats = $formats[$this->currentLanguage] ?? $formats['pt'];
        $dateFormat = $langFormats[$format] ?? $langFormats['date'];
        
        if (is_string($date)) {
            $timestamp = strtotime($date);
        } else {
            $timestamp = $date;
        }
        
        return date($dateFormat, $timestamp);
    }
    
    /**
     * Obter número formatado conforme idioma
     */
    public function formatNumber($number, $decimals = 0) {
        $locale = $this->getLocale();
        
        if (class_exists('NumberFormatter')) {
            $formatter = new NumberFormatter($locale, NumberFormatter::DECIMAL);
            $formatter->setAttribute(NumberFormatter::FRACTION_DIGITS, $decimals);
            return $formatter->format($number);
        }
        
        // Fallback
        return number_format($number, $decimals, ',', '.');
    }
    
    /**
     * Obter locale para formatação
     */
    private function getLocale() {
        $locales = [
            'pt' => 'pt_BR',
            'en' => 'en_US',
            'es' => 'es_ES',
            'fr' => 'fr_FR'
        ];
        
        return $locales[$this->currentLanguage] ?? 'pt_BR';
    }
    
    /**
     * Obter moeda formatada
     */
    public function formatCurrency($amount, $currency = 'USD') {
        $locale = $this->getLocale();
        
        if (class_exists('NumberFormatter')) {
            $formatter = new NumberFormatter($locale, NumberFormatter::CURRENCY);
            return $formatter->formatCurrency($amount, $currency);
        }
        
        // Fallback
        return $currency . ' ' . number_format($amount, 2, ',', '.');
    }
    
    /**
     * Obter direção do texto (RTL/LTR)
     */
    public function getTextDirection() {
        $rtlLanguages = ['ar', 'he', 'fa', 'ur'];
        
        return in_array($this->currentLanguage, $rtlLanguages) ? 'rtl' : 'ltr';
    }
    
    /**
     * Verificar se idioma atual é RTL
     */
    public function isRTL() {
        return $this->getTextDirection() === 'rtl';
    }
    
    /**
     * Obter atributo lang para HTML
     */
    public function getHtmlLang() {
        $langCodes = [
            'pt' => 'pt-BR',
            'en' => 'en-US',
            'es' => 'es-ES',
            'fr' => 'fr-FR'
        ];
        
        return $langCodes[$this->currentLanguage] ?? 'pt-BR';
    }
}

// Função helper global
function __($key, $params = [], $language = null) {
    return Translator::getInstance()->translate($key, $params, $language);
}

function __p($key, $count, $params = []) {
    return Translator::getInstance()->translatePlural($key, $count, $params);
}

// Alias para compatibilidade
function t($key, $params = [], $language = null) {
    return __($key, $params, $language);
}

function trans($key, $params = [], $language = null) {
    return __($key, $params, $language);
}
?>
