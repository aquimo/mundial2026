<?php
/**
 * Security System - Mundial 2026 Admin
 * Sistema centralizado de segurança e validação
 */

class SecuritySystem {
    
    private static $instance = null;
    private $config;
    private $session;
    
    public function __construct() {
        $this->config = $this->loadSecurityConfig();
        $this->session = &$_SESSION;
        $this->initializeSecurity();
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Inicializar sistema de segurança
     */
    private function initializeSecurity() {
        // Configurar headers de segurança
        $this->setSecurityHeaders();
        
        // Inicializar proteção CSRF
        $this->initializeCSRF();
        
        // Inicializar rate limiting
        $this->initializeRateLimiting();
        
        // Limpar tentativas antigas
        $this->cleanupOldAttempts();
    }
    
    /**
     * Configurar headers de segurança
     */
    private function setSecurityHeaders() {
        // Prevenir clickjacking
        header('X-Frame-Options: SAMEORIGIN');
        
        // Prevenir MIME type sniffing
        header('X-Content-Type-Options: nosniff');
        
        // Habilitar XSS Protection
        header('X-XSS-Protection: 1; mode=block');
        
        // Política de segurança de conteúdo
        header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' https://cdn.tiny.cloud; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; img-src 'self' data: https:; connect-src 'self'");
        
        // Referrer Policy
        header('Referrer-Policy: strict-origin-when-cross-origin');
    }
    
    /**
     * Inicializar proteção CSRF
     */
    private function initializeCSRF() {
        if (!isset($this->session['csrf_token'])) {
            $this->session['csrf_token'] = $this->generateCSRFToken();
        }
        
        if (!isset($this->session['csrf_token_time'])) {
            $this->session['csrf_token_time'] = time();
        }
        
        // Regenerar token a cada 30 minutos
        if (time() - $this->session['csrf_token_time'] > 1800) {
            $this->regenerateCSRFToken();
        }
    }
    
    /**
     * Gerar token CSRF
     */
    private function generateCSRFToken() {
        return bin2hex(random_bytes(32));
    }
    
    /**
     * Regenerar token CSRF
     */
    public function regenerateCSRFToken() {
        $this->session['csrf_token'] = $this->generateCSRFToken();
        $this->session['csrf_token_time'] = time();
        return $this->session['csrf_token'];
    }
    
    /**
     * Obter token CSRF
     */
    public function getCSRFToken() {
        return $this->session['csrf_token'] ?? '';
    }
    
    /**
     * Validar token CSRF
     */
    public function validateCSRF($token) {
        if (!isset($this->session['csrf_token'])) {
            return false;
        }
        
        return hash_equals($this->session['csrf_token'], $token);
    }
    
    /**
     * Inicializar rate limiting
     */
    private function initializeRateLimiting() {
        if (!isset($this->session['rate_limit'])) {
            $this->session['rate_limit'] = [
                'attempts' => 0,
                'reset_time' => time() + $this->config['rate_limit']['window']
            ];
        }
        
        // Resetar se expirou
        if (time() > $this->session['rate_limit']['reset_time']) {
            $this->session['rate_limit']['attempts'] = 0;
            $this->session['rate_limit']['reset_time'] = time() + $this->config['rate_limit']['window'];
        }
    }
    
    /**
     * Verificar rate limiting
     */
    public function checkRateLimit($action = 'default') {
        $config = $this->config['rate_limit'][$action] ?? $this->config['rate_limit']['default'];
        
        if ($this->session['rate_limit']['attempts'] >= $config['max_attempts']) {
            return false;
        }
        
        $this->session['rate_limit']['attempts']++;
        return true;
    }
    
    /**
     * Obter tempo restante para reset do rate limit
     */
    public function getRateLimitResetTime() {
        return max(0, $this->session['rate_limit']['reset_time'] - time());
    }
    
    /**
     * Sanitizar entrada
     */
    public function sanitize($input, $type = 'string') {
        if (is_array($input)) {
            return array_map([$this, 'sanitize'], $input);
        }
        
        switch ($type) {
            case 'string':
                return $this->sanitizeString($input);
            case 'email':
                return $this->sanitizeEmail($input);
            case 'url':
                return $this->sanitizeURL($input);
            case 'html':
                return $this->sanitizeHTML($input);
            case 'int':
                return $this->sanitizeInt($input);
            case 'float':
                return $this->sanitizeFloat($input);
            default:
                return $this->sanitizeString($input);
        }
    }
    
    /**
     * Sanitizar string
     */
    private function sanitizeString($input) {
        if ($input === null) {
            return '';
        }
        
        // Remover tags HTML
        $input = strip_tags($input);
        
        // Converter entidades HTML
        $input = htmlspecialchars($input, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        
        // Remover caracteres de controle
        $input = preg_replace('/[\x00-\x1F\x7F]/', '', $input);
        
        return trim($input);
    }
    
    /**
     * Sanitizar email
     */
    private function sanitizeEmail($input) {
        $input = strtolower(trim($input));
        $input = filter_var($input, FILTER_SANITIZE_EMAIL);
        return $input;
    }
    
    /**
     * Sanitizar URL
     */
    private function sanitizeURL($input) {
        $input = trim($input);
        $input = filter_var($input, FILTER_SANITIZE_URL);
        
        // Validar URL
        if (!filter_var($input, FILTER_VALIDATE_URL)) {
            return '';
        }
        
        return $input;
    }
    
    /**
     * Sanitizar HTML
     */
    private function sanitizeHTML($input) {
        if ($input === null) {
            return '';
        }
        
        // Permitir apenas tags específicas
        $allowedTags = '<p><br><strong><em><u><h1><h2><h3><h4><h5><h6><ul><ol><li><a><img><div><span>';
        
        // Remover atributos perigosos
        $input = strip_tags($input, $allowedTags);
        
        // Remover eventos JavaScript
        $input = preg_replace('/on\w+\s*=\s*["\']?[^"\']*["\']?/i', '', $input);
        
        // Remover protocolos javascript:
        $input = preg_replace('/javascript\s*:/i', '', $input);
        
        return $input;
    }
    
    /**
     * Sanitizar inteiro
     */
    private function sanitizeInt($input) {
        return (int)filter_var($input, FILTER_SANITIZE_NUMBER_INT);
    }
    
    /**
     * Sanitizar float
     */
    private function sanitizeFloat($input) {
        return (float)filter_var($input, FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
    }
    
    /**
     * Validar entrada
     */
    public function validate($input, $rules) {
        $errors = [];
        
        foreach ($rules as $field => $fieldRules) {
            $value = $input[$field] ?? null;
            
            foreach ($fieldRules as $rule => $params) {
                $error = $this->validateRule($field, $value, $rule, $params);
                if ($error !== null) {
                    $errors[$field] = $error;
                    break; // Parar na primeira regra que falhar
                }
            }
        }
        
        return $errors;
    }
    
    /**
     * Validar regra específica
     */
    private function validateRule($field, $value, $rule, $params) {
        switch ($rule) {
            case 'required':
                if (empty($value)) {
                    return $params['message'] ?? 'Este campo é obrigatório';
                }
                break;
                
            case 'min_length':
                if (strlen($value) < $params['value']) {
                    return $params['message'] ?? "Este campo deve ter no mínimo {$params['value']} caracteres";
                }
                break;
                
            case 'max_length':
                if (strlen($value) > $params['value']) {
                    return $params['message'] ?? "Este campo deve ter no máximo {$params['value']} caracteres";
                }
                break;
                
            case 'email':
                if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    return $params['message'] ?? 'Email inválido';
                }
                break;
                
            case 'min':
                if ((int)$value < $params['value']) {
                    return $params['message'] ?? "Valor mínimo: {$params['value']}";
                }
                break;
                
            case 'max':
                if ((int)$value > $params['value']) {
                    return $params['message'] ?? "Valor máximo: {$params['value']}";
                }
                break;
                
            case 'in':
                if (!in_array($value, $params['values'])) {
                    return $params['message'] ?? 'Valor inválido';
                }
                break;
                
            case 'regex':
                if (!preg_match($params['pattern'], $value)) {
                    return $params['message'] ?? 'Formato inválido';
                }
                break;
                
            case 'file':
                return $this->validateFile($value, $params);
                break;
        }
        
        return null;
    }
    
    /**
     * Validar upload de arquivo
     */
    private function validateFile($file, $params) {
        if ($file['error'] !== UPLOAD_ERR_OK) {
            return $this->getFileUploadError($file['error']);
        }
        
        // Validar tamanho
        if (isset($params['max_size']) && $file['size'] > $params['max_size']) {
            return 'Arquivo muito grande. Tamanho máximo: ' . $this->formatBytes($params['max_size']);
        }
        
        // Validar tipo
        if (isset($params['allowed_types'])) {
            $mimeType = mime_content_type($file['tmp_name']);
            if (!in_array($mimeType, $params['allowed_types'])) {
                return 'Tipo de arquivo não permitido';
            }
        }
        
        // Validar dimensões se for imagem
        if (isset($params['max_dimensions']) && strpos($mimeType, 'image/') === 0) {
            $imageInfo = getimagesize($file['tmp_name']);
            if ($imageInfo) {
                $width = $imageInfo[0];
                $height = $imageInfo[1];
                
                if ($width > $params['max_dimensions']['width'] || 
                    $height > $params['max_dimensions']['height']) {
                    return "Dimensões máximas: {$params['max_dimensions']['width']}x{$params['max_dimensions']['height']}";
                }
            }
        }
        
        return null;
    }
    
    /**
     * Obter mensagem de erro de upload
     */
    private function getFileUploadError($errorCode) {
        $messages = [
            UPLOAD_ERR_INI_SIZE => 'O arquivo excede o tamanho máximo permitido',
            UPLOAD_ERR_FORM_SIZE => 'O arquivo excede o tamanho máximo permitido',
            UPLOAD_ERR_PARTIAL => 'O arquivo foi enviado parcialmente',
            UPLOAD_ERR_NO_FILE => 'Nenhum arquivo foi enviado',
            UPLOAD_ERR_NO_TMP_DIR => 'Pasta temporária não encontrada',
            UPLOAD_ERR_CANT_WRITE => 'Falha ao salvar o arquivo',
            UPLOAD_ERR_EXTENSION => 'Uma extensão PHP interrompeu o upload'
        ];
        
        return $messages[$errorCode] ?? 'Erro desconhecido no upload';
    }
    
    /**
     * Gerar hash de senha seguro
     */
    public function hashPassword($password) {
        return password_hash($password, PASSWORD_ARGON2ID, [
            'memory_cost' => 65536,
            'time_cost' => 4,
            'threads' => 3
        ]);
    }
    
    /**
     * Verificar senha
     */
    public function verifyPassword($password, $hash) {
        return password_verify($password, $hash);
    }
    
    /**
     * Gerar token seguro
     */
    public function generateSecureToken($length = 32) {
        return bin2hex(random_bytes($length));
    }
    
    /**
     * Verificar força da senha
     */
    public function checkPasswordStrength($password) {
        $score = 0;
        $feedback = [];
        
        // Comprimento mínimo
        if (strlen($password) >= 8) {
            $score += 1;
        } else {
            $feedback[] = 'A senha deve ter pelo menos 8 caracteres';
        }
        
        // Letras maiúsculas
        if (preg_match('/[A-Z]/', $password)) {
            $score += 1;
        } else {
            $feedback[] = 'Inclua letras maiúsculas';
        }
        
        // Letras minúsculas
        if (preg_match('/[a-z]/', $password)) {
            $score += 1;
        } else {
            $feedback[] = 'Inclua letras minúsculas';
        }
        
        // Números
        if (preg_match('/[0-9]/', $password)) {
            $score += 1;
        } else {
            $feedback[] = 'Inclua números';
        }
        
        // Caracteres especiais
        if (preg_match('/[^A-Za-z0-9]/', $password)) {
            $score += 1;
        } else {
            $feedback[] = 'Inclua caracteres especiais';
        }
        
        $strength = ['Muito fraca', 'Fraca', 'Média', 'Forte', 'Muito forte'];
        
        return [
            'score' => $score,
            'strength' => $strength[$score] ?? 'Muito fraca',
            'feedback' => $feedback
        ];
    }
    
    /**
     * Limpar tentativas antigas
     */
    private function cleanupOldAttempts() {
        // Limpar tentativas de login com mais de 24 horas
        if (isset($this->session['login_attempts'])) {
            $this->session['login_attempts'] = array_filter(
                $this->session['login_attempts'],
                function($attempt) {
                    return time() - $attempt['time'] < 86400;
                }
            );
        }
    }
    
    /**
     * Registrar tentativa de login
     */
    public function recordLoginAttempt($username, $success) {
        if (!isset($this->session['login_attempts'])) {
            $this->session['login_attempts'] = [];
        }
        
        $this->session['login_attempts'][] = [
            'username' => $username,
            'success' => $success,
            'time' => time(),
            'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown'
        ];
    }
    
    /**
     * Verificar se usuário está bloqueado
     */
    public function isUserBlocked($username) {
        if (!isset($this->session['login_attempts'])) {
            return false;
        }
        
        $recentAttempts = array_filter(
            $this->session['login_attempts'],
            function($attempt) use ($username) {
                return $attempt['username'] === $username && 
                       !$attempt['success'] && 
                       time() - $attempt['time'] < $this->config['lockout_time'];
            }
        );
        
        return count($recentAttempts) >= $this->config['max_login_attempts'];
    }
    
    /**
     * Obter tempo restante de bloqueio
     */
    public function getLockoutTimeRemaining($username) {
        if (!isset($this->session['login_attempts'])) {
            return 0;
        }
        
        $lastAttempt = null;
        foreach ($this->session['login_attempts'] as $attempt) {
            if ($attempt['username'] === $username && !$attempt['success']) {
                if ($lastAttempt === null || $attempt['time'] > $lastAttempt['time']) {
                    $lastAttempt = $attempt;
                }
            }
        }
        
        if (!$lastAttempt) {
            return 0;
        }
        
        $elapsed = time() - $lastAttempt['time'];
        return max(0, $this->config['lockout_time'] - $elapsed);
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
     * Carregar configuração de segurança
     */
    private function loadSecurityConfig() {
        return [
            'rate_limit' => [
                'default' => [
                    'max_attempts' => 100,
                    'window' => 3600 // 1 hora
                ],
                'login' => [
                    'max_attempts' => 5,
                    'window' => 900 // 15 minutos
                ],
                'upload' => [
                    'max_attempts' => 10,
                    'window' => 300 // 5 minutos
                ]
            ],
            'max_login_attempts' => 5,
            'lockout_time' => 900, // 15 minutos
            'session_timeout' => 3600 // 1 hora
        ];
    }
    
    /**
     * Verificar se sessão está ativa
     */
    public function isSessionActive() {
        return isset($this->session['last_activity']) && 
               (time() - $this->session['last_activity'] < $this->config['session_timeout']);
    }
    
    /**
     * Atualizar atividade da sessão
     */
    public function updateSessionActivity() {
        $this->session['last_activity'] = time();
    }
    
    /**
     * Destruir sessão com segurança
     */
    public function destroySession() {
        // Limpar dados da sessão
        $_SESSION = [];
        
        // Destruir cookie da sessão
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        
        // Destruir sessão
        session_destroy();
    }
}

// Função helper global para obter instância
function security() {
    return SecuritySystem::getInstance();
}

// Inicializar sistema de segurança
if (!isset($security)) {
    $security = SecuritySystem::getInstance();
}
?>
