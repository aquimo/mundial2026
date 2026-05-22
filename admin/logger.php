<?php
/**
 * Admin Logger - Mundial 2026
 * Sistema completo de logs administrativos
 */

class AdminLogger {
    
    private static $instance = null;
    private $logFile;
    private $config;
    
    public function __construct() {
        $this->config = $this->loadLoggerConfig();
        $this->logFile = $this->config['log_file'];
        $this->initializeLogger();
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Inicializar sistema de logs
     */
    private function initializeLogger() {
        // Criar diretório de logs se não existir
        $logDir = dirname($this->logFile);
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }
        
        // Verificar permissões de escrita
        if (!is_writable($logDir)) {
            throw new Exception("Diretório de logs não tem permissão de escrita: {$logDir}");
        }
    }
    
    /**
     * Registrar log
     */
    public function log($action, $details = [], $level = 'info', $userId = null) {
        $logEntry = [
            'timestamp' => date('Y-m-d H:i:s'),
            'datetime' => date('c'),
            'level' => $level,
            'action' => $action,
            'user_id' => $userId ?? ($_SESSION['admin_username'] ?? 'unknown'),
            'session_id' => session_id(),
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
            'request_uri' => $_SERVER['REQUEST_URI'] ?? 'unknown',
            'request_method' => $_SERVER['REQUEST_METHOD'] ?? 'unknown',
            'details' => $details
        ];
        
        // Adicionar ao arquivo de log
        $this->writeLog($logEntry);
        
        // Rotacionar logs se necessário
        $this->rotateLogs();
        
        return $logEntry;
    }
    
    /**
     * Escrever log no arquivo
     */
    private function writeLog($logEntry) {
        $logLine = json_encode($logEntry) . PHP_EOL;
        
        // Escrever no arquivo com bloqueio para evitar concorrência
        $file = fopen($this->logFile, 'a');
        if (flock($file, LOCK_EX)) {
            fwrite($file, $logLine);
            flock($file, LOCK_UN);
        }
        fclose($file);
    }
    
    /**
     * Rotacionar logs
     */
    private function rotateLogs() {
        if (!file_exists($this->logFile)) {
            return;
        }
        
        $maxSize = $this->config['max_file_size'];
        $currentSize = filesize($this->logFile);
        
        if ($currentSize > $maxSize) {
            $backupFile = str_replace('.log', '_' . date('Y-m-d_H-i-s') . '.log', $this->logFile);
            rename($this->logFile, $backupFile);
            
            // Limpar logs antigos
            $this->cleanupOldLogs();
        }
    }
    
    /**
     * Limpar logs antigos
     */
    private function cleanupOldLogs() {
        $logDir = dirname($this->logFile);
        $maxAge = $this->config['max_age_days'];
        $cutoffTime = time() - ($maxAge * 24 * 60 * 60);
        
        $files = glob($logDir . '/*.log');
        
        foreach ($files as $file) {
            if (filemtime($file) < $cutoffTime) {
                unlink($file);
            }
        }
    }
    
    /**
     * Métodos de conveniência para diferentes tipos de log
     */
    
    public function logLogin($username, $success, $details = []) {
        $action = $success ? 'login_success' : 'login_failed';
        $details['username'] = $username;
        
        return $this->log($action, $details, $success ? 'info' : 'warning');
    }
    
    public function logLogout($username) {
        $details = ['username' => $username];
        return $this->log('logout', $details, 'info');
    }
    
    public function logCreate($entity, $entityId, $details = []) {
        $details['entity'] = $entity;
        $details['entity_id'] = $entityId;
        
        return $this->log('create_' . $entity, $details, 'info');
    }
    
    public function logUpdate($entity, $entityId, $oldData = [], $newData = []) {
        $details = [
            'entity' => $entity,
            'entity_id' => $entityId,
            'old_data' => $oldData,
            'new_data' => $newData
        ];
        
        return $this->log('update_' . $entity, $details, 'info');
    }
    
    public function logDelete($entity, $entityId, $details = []) {
        $details['entity'] = $entity;
        $details['entity_id'] = $entityId;
        
        return $this->log('delete_' . $entity, $details, 'warning');
    }
    
    public function logUpload($filename, $fileSize, $fileType, $success = true) {
        $details = [
            'filename' => $filename,
            'file_size' => $fileSize,
            'file_type' => $fileType,
            'success' => $success
        ];
        
        return $this->log('file_upload', $details, $success ? 'info' : 'error');
    }
    
    public function logError($error, $context = []) {
        $details = [
            'error' => $error,
            'context' => $context,
            'stack_trace' => debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS)
        ];
        
        return $this->log('system_error', $details, 'error');
    }
    
    public function logSecurity($event, $details = []) {
        return $this->log('security_' . $event, $details, 'critical');
    }
    
    public function logMatchEvent($matchId, $event, $details = []) {
        $details['match_id'] = $matchId;
        $details['event_type'] = $event;
        
        return $this->log('match_event', $details, 'info');
    }
    
    public function logConfigChange($configKey, $oldValue, $newValue) {
        $details = [
            'config_key' => $configKey,
            'old_value' => $oldValue,
            'new_value' => $newValue
        ];
        
        return $this->log('config_change', $details, 'warning');
    }
    
    /**
     * Obter logs recentes
     */
    public function getRecentLogs($limit = 100, $level = null, $action = null) {
        if (!file_exists($this->logFile)) {
            return [];
        }
        
        $logs = [];
        $lines = file($this->logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        
        // Ler do final para o início (logs mais recentes primeiro)
        $lines = array_reverse(array_slice($lines, -$limit));
        
        foreach ($lines as $line) {
            $logEntry = json_decode($line, true);
            
            if ($logEntry === null) {
                continue;
            }
            
            // Filtrar por nível
            if ($level && $logEntry['level'] !== $level) {
                continue;
            }
            
            // Filtrar por ação
            if ($action && strpos($logEntry['action'], $action) === false) {
                continue;
            }
            
            $logs[] = $logEntry;
        }
        
        return array_slice($logs, 0, $limit);
    }
    
    /**
     * Obter estatísticas de logs
     */
    public function getLogStats($period = '24h') {
        if (!file_exists($this->logFile)) {
            return [
                'total_logs' => 0,
                'by_level' => [],
                'by_action' => [],
                'by_user' => [],
                'security_events' => 0
            ];
        }
        
        $cutoffTime = $this->getCutoffTime($period);
        $stats = [
            'total_logs' => 0,
            'by_level' => [],
            'by_action' => [],
            'by_user' => [],
            'security_events' => 0
        ];
        
        $lines = file($this->logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        
        foreach ($lines as $line) {
            $logEntry = json_decode($line, true);
            
            if ($logEntry === null) {
                continue;
            }
            
            $timestamp = strtotime($logEntry['timestamp']);
            if ($timestamp < $cutoffTime) {
                continue;
            }
            
            $stats['total_logs']++;
            
            // Estatísticas por nível
            $level = $logEntry['level'];
            $stats['by_level'][$level] = ($stats['by_level'][$level] ?? 0) + 1;
            
            // Estatísticas por ação
            $action = $logEntry['action'];
            $stats['by_action'][$action] = ($stats['by_action'][$action] ?? 0) + 1;
            
            // Estatísticas por usuário
            $user = $logEntry['user_id'];
            $stats['by_user'][$user] = ($stats['by_user'][$user] ?? 0) + 1;
            
            // Contar eventos de segurança
            if (strpos($action, 'security_') === 0) {
                $stats['security_events']++;
            }
        }
        
        return $stats;
    }
    
    /**
     * Obter tempo de corte para período
     */
    private function getCutoffTime($period) {
        $now = time();
        
        switch ($period) {
            case '1h':
                return $now - 3600;
            case '6h':
                return $now - 21600;
            case '24h':
                return $now - 86400;
            case '7d':
                return $now - 604800;
            case '30d':
                return $now - 2592000;
            default:
                return $now - 86400;
        }
    }
    
    /**
     * Exportar logs
     */
    public function exportLogs($format = 'json', $filters = []) {
        $logs = $this->getFilteredLogs($filters);
        
        switch ($format) {
            case 'json':
                return $this->exportJSON($logs);
            case 'csv':
                return $this->exportCSV($logs);
            case 'html':
                return $this->exportHTML($logs);
            default:
                throw new Exception('Formato de exportação inválido');
        }
    }
    
    /**
     * Obter logs filtrados
     */
    private function getFilteredLogs($filters) {
        if (!file_exists($this->logFile)) {
            return [];
        }
        
        $logs = [];
        $lines = file($this->logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        
        foreach ($lines as $line) {
            $logEntry = json_decode($line, true);
            
            if ($logEntry === null) {
                continue;
            }
            
            // Aplicar filtros
            if ($this->passesFilters($logEntry, $filters)) {
                $logs[] = $logEntry;
            }
        }
        
        return $logs;
    }
    
    /**
     * Verificar se log passa nos filtros
     */
    private function passesFilters($logEntry, $filters) {
        // Filtro por data
        if (isset($filters['date_from'])) {
            $timestamp = strtotime($logEntry['timestamp']);
            if ($timestamp < strtotime($filters['date_from'])) {
                return false;
            }
        }
        
        if (isset($filters['date_to'])) {
            $timestamp = strtotime($logEntry['timestamp']);
            if ($timestamp > strtotime($filters['date_to'])) {
                return false;
            }
        }
        
        // Filtro por nível
        if (isset($filters['level']) && $logEntry['level'] !== $filters['level']) {
            return false;
        }
        
        // Filtro por usuário
        if (isset($filters['user_id']) && $logEntry['user_id'] !== $filters['user_id']) {
            return false;
        }
        
        // Filtro por ação
        if (isset($filters['action']) && strpos($logEntry['action'], $filters['action']) === false) {
            return false;
        }
        
        return true;
    }
    
    /**
     * Exportar em JSON
     */
    private function exportJSON($logs) {
        header('Content-Type: application/json');
        header('Content-Disposition: attachment; filename="admin_logs_' . date('Y-m-d_H-i-s') . '.json"');
        
        return json_encode($logs, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }
    
    /**
     * Exportar em CSV
     */
    private function exportCSV($logs) {
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="admin_logs_' . date('Y-m-d_H-i-s') . '.csv"');
        
        $output = fopen('php://output', 'w');
        
        // Cabeçalho
        fputcsv($output, [
            'Timestamp', 'Level', 'Action', 'User', 'IP Address', 'Request URI', 'Details'
        ]);
        
        // Dados
        foreach ($logs as $log) {
            fputcsv($output, [
                $log['timestamp'],
                $log['level'],
                $log['action'],
                $log['user_id'],
                $log['ip_address'],
                $log['request_uri'],
                json_encode($log['details'])
            ]);
        }
        
        fclose($output);
    }
    
    /**
     * Exportar em HTML
     */
    private function exportHTML($logs) {
        header('Content-Type: text/html');
        header('Content-Disposition: attachment; filename="admin_logs_' . date('Y-m-d_H-i-s') . '.html"');
        
        $html = '<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Admin Logs - ' . date('Y-m-d H:i:s') . '</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
        .level-info { color: #2196F3; }
        .level-warning { color: #FF9800; }
        .level-error { color: #F44336; }
        .level-critical { color: #9C27B0; }
    </style>
</head>
<body>
    <h1>Admin Logs - ' . date('Y-m-d H:i:s') . '</h1>
    <table>
        <thead>
            <tr>
                <th>Timestamp</th>
                <th>Level</th>
                <th>Action</th>
                <th>User</th>
                <th>IP Address</th>
                <th>Request URI</th>
                <th>Details</th>
            </tr>
        </thead>
        <tbody>';
        
        foreach ($logs as $log) {
            $html .= '<tr>';
            $html .= '<td>' . htmlspecialchars($log['timestamp']) . '</td>';
            $html .= '<td class="level-' . $log['level'] . '">' . htmlspecialchars($log['level']) . '</td>';
            $html .= '<td>' . htmlspecialchars($log['action']) . '</td>';
            $html .= '<td>' . htmlspecialchars($log['user_id']) . '</td>';
            $html .= '<td>' . htmlspecialchars($log['ip_address']) . '</td>';
            $html .= '<td>' . htmlspecialchars($log['request_uri']) . '</td>';
            $html .= '<td>' . htmlspecialchars(json_encode($log['details'])) . '</td>';
            $html .= '</tr>';
        }
        
        $html .= '</tbody>
    </table>
</body>
</html>';
        
        return $html;
    }
    
    /**
     * Carregar configuração
     */
    private function loadLoggerConfig() {
        return [
            'log_file' => __DIR__ . '/../logs/admin.log',
            'max_file_size' => 10 * 1024 * 1024, // 10MB
            'max_age_days' => 30
        ];
    }
}

// Função helper global
function logger() {
    return AdminLogger::getInstance();
}

// Auto-registrar logs de erros
set_error_handler(function($errno, $errstr, $errfile, $errline) {
    logger()->logError($errstr, [
        'errno' => $errno,
        'errfile' => $errfile,
        'errline' => $errline
    ]);
});

// Auto-registrar exceções não capturadas
set_exception_handler(function($exception) {
    logger()->logError($exception->getMessage(), [
        'exception' => get_class($exception),
        'file' => $exception->getFile(),
        'line' => $exception->getLine(),
        'trace' => $exception->getTraceAsString()
    ]);
});
?>
