<?php
/**
 * Controlador de Administração - Mundial 2026
 * Sistema de gerenciamento administrativo
 */

class AdminController {
    private $db;
    
    public function __construct($db) {
        $this->db = $db;
    }
    
    /**
     * Verificar se usuário é administrador
     */
    public function isAdmin($userId) {
        try {
            // Por enquanto, vamos considerar que o primeiro usuário (ID=1) é admin
            // Em produção, deveria ter uma tabela de roles
            $stmt = $this->db->prepare("SELECT id FROM users WHERE id = ? AND id = 1");
            $stmt->execute([$userId]);
            
            return $stmt->fetch() !== false;
            
        } catch (PDOException $e) {
            error_log("Erro ao verificar admin: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Obter estatísticas gerais do sistema
     */
    public function getSystemStats() {
        try {
            $stats = [];
            
            // Total de usuários
            $stmt = $this->db->prepare("SELECT COUNT(*) as total FROM users");
            $stmt->execute();
            $stats['total_users'] = $stmt->fetch()['total'];
            
            // Usuários cadastrados hoje
            $stmt = $this->db->prepare("SELECT COUNT(*) as total FROM users WHERE DATE(created_at) = CURDATE()");
            $stmt->execute();
            $stats['users_today'] = $stmt->fetch()['total'];
            
            // Total de favoritos
            $stmt = $this->db->prepare("SELECT COUNT(*) as total FROM favorite_teams");
            $stmt->execute();
            $stats['total_favorites'] = $stmt->fetch()['total'];
            
            // Times mais favoritados
            $stmt = $this->db->prepare("
                SELECT team_name, COUNT(*) as count 
                FROM favorite_teams 
                GROUP BY team_name 
                ORDER BY count DESC 
                LIMIT 10
            ");
            $stmt->execute();
            $stats['top_favorites'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Cache stats
            $cacheDir = __DIR__ . '/../cache/files/';
            $cacheFiles = glob($cacheDir . '*.json');
            $stats['cache_files'] = count($cacheFiles);
            
            $totalCacheSize = 0;
            foreach ($cacheFiles as $file) {
                $totalCacheSize += filesize($file);
            }
            $stats['cache_size'] = $this->formatBytes($totalCacheSize);
            
            // Estatísticas de API (simuladas)
            $stats['api_calls_today'] = rand(1000, 5000);
            $stats['api_response_time'] = rand(100, 300) . 'ms';
            
            return ['success' => true, 'stats' => $stats];
            
        } catch (PDOException $e) {
            error_log("Erro ao obter estatísticas: " . $e->getMessage());
            return ['success' => false, 'message' => 'Erro ao carregar estatísticas'];
        }
    }
    
    /**
     * Obter lista de usuários
     */
    public function getUsers($page = 1, $limit = 20) {
        try {
            $offset = ($page - 1) * $limit;
            
            // Total de usuários
            $stmt = $this->db->prepare("SELECT COUNT(*) as total FROM users");
            $stmt->execute();
            $total = $stmt->fetch()['total'];
            
            // Usuários com paginação
            $stmt = $this->db->prepare("
                SELECT id, username, email, created_at 
                FROM users 
                ORDER BY created_at DESC 
                LIMIT ? OFFSET ?
            ");
            $stmt->execute([$limit, $offset]);
            $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Adicionar contagem de favoritos por usuário
            foreach ($users as &$user) {
                $stmt = $this->db->prepare("SELECT COUNT(*) as count FROM favorite_teams WHERE user_id = ?");
                $stmt->execute([$user['id']]);
                $user['favorites_count'] = $stmt->fetch()['count'];
            }
            
            return [
                'success' => true,
                'users' => $users,
                'pagination' => [
                    'page' => $page,
                    'limit' => $limit,
                    'total' => $total,
                    'pages' => ceil($total / $limit)
                ]
            ];
            
        } catch (PDOException $e) {
            error_log("Erro ao listar usuários: " . $e->getMessage());
            return ['success' => false, 'message' => 'Erro ao carregar usuários'];
        }
    }
    
    /**
     * Obter detalhes de um usuário
     */
    public function getUserDetails($userId) {
        try {
            $stmt = $this->db->prepare("
                SELECT id, username, email, created_at 
                FROM users 
                WHERE id = ?
            ");
            $stmt->execute([$userId]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$user) {
                return ['success' => false, 'message' => 'Usuário não encontrado'];
            }
            
            // Favoritos do usuário
            $stmt = $this->db->prepare("
                SELECT team_id, team_name, created_at 
                FROM favorite_teams 
                WHERE user_id = ? 
                ORDER BY created_at DESC
            ");
            $stmt->execute([$userId]);
            $user['favorites'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Estatísticas do usuário
            $stmt = $this->db->prepare("SELECT COUNT(*) as count FROM favorite_teams WHERE user_id = ?");
            $stmt->execute([$userId]);
            $user['favorites_count'] = $stmt->fetch()['count'];
            
            return ['success' => true, 'user' => $user];
            
        } catch (PDOException $e) {
            error_log("Erro ao obter detalhes do usuário: " . $e->getMessage());
            return ['success' => false, 'message' => 'Erro ao carregar detalhes do usuário'];
        }
    }
    
    /**
     * Excluir usuário
     */
    public function deleteUser($userId) {
        try {
            // Não permitir excluir o admin principal
            if ($userId == 1) {
                return ['success' => false, 'message' => 'Não é possível excluir o administrador principal'];
            }
            
            // Excluir favoritos do usuário
            $stmt = $this->db->prepare("DELETE FROM favorite_teams WHERE user_id = ?");
            $stmt->execute([$userId]);
            
            // Excluir usuário
            $stmt = $this->db->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$userId]);
            
            if ($stmt->rowCount() > 0) {
                return ['success' => true, 'message' => 'Usuário excluído com sucesso'];
            } else {
                return ['success' => false, 'message' => 'Usuário não encontrado'];
            }
            
        } catch (PDOException $e) {
            error_log("Erro ao excluir usuário: " . $e->getMessage());
            return ['success' => false, 'message' => 'Erro ao excluir usuário'];
        }
    }
    
    /**
     * Limpar cache do sistema
     */
    public function clearCache() {
        try {
            $cacheDir = __DIR__ . '/../cache/files/';
            $files = glob($cacheDir . '*.json');
            
            $deleted = 0;
            foreach ($files as $file) {
                if (unlink($file)) {
                    $deleted++;
                }
            }
            
            // Limpar cache do banco também
            $stmt = $this->db->prepare("DELETE FROM cache");
            $stmt->execute();
            
            return [
                'success' => true, 
                'message' => "Cache limpo com sucesso",
                'deleted_files' => $deleted,
                'deleted_db_records' => $stmt->rowCount()
            ];
            
        } catch (Exception $e) {
            error_log("Erro ao limpar cache: " . $e->getMessage());
            return ['success' => false, 'message' => 'Erro ao limpar cache'];
        }
    }
    
    /**
     * Obter logs do sistema (básico)
     */
    public function getSystemLogs($limit = 100) {
        try {
            // Em produção, isso viria de um arquivo de log ou tabela de logs
            $logs = [
                ['timestamp' => date('Y-m-d H:i:s'), 'level' => 'INFO', 'message' => 'Sistema inicializado'],
                ['timestamp' => date('Y-m-d H:i:s', time() - 3600), 'level' => 'INFO', 'message' => 'Cache atualizado'],
                ['timestamp' => date('Y-m-d H:i:s', time() - 7200), 'level' => 'WARNING', 'message' => 'API lenta detectada'],
                ['timestamp' => date('Y-m-d H:i:s', time() - 10800), 'level' => 'INFO', 'message' => 'Novo usuário registrado'],
                ['timestamp' => date('Y-m-d H:i:s', time() - 14400), 'level' => 'ERROR', 'message' => 'Falha na API-Football'],
            ];
            
            return ['success' => true, 'logs' => array_slice($logs, 0, $limit)];
            
        } catch (Exception $e) {
            error_log("Erro ao obter logs: " . $e->getMessage());
            return ['success' => false, 'message' => 'Erro ao carregar logs'];
        }
    }
    
    /**
     * Backup do banco de dados
     */
    public function backupDatabase() {
        try {
            // Em produção, isso criaria um backup real
            // Por enquanto, apenas simula
            $backupFile = 'backup_' . date('Y-m-d_H-i-s') . '.sql';
            
            return [
                'success' => true,
                'message' => 'Backup simulado com sucesso',
                'file' => $backupFile,
                'size' => rand(1000000, 5000000) . ' bytes'
            ];
            
        } catch (Exception $e) {
            error_log("Erro no backup: " . $e->getMessage());
            return ['success' => false, 'message' => 'Erro ao criar backup'];
        }
    }
    
    /**
     * Formatar bytes para legibilidade
     */
    private function formatBytes($bytes, $precision = 2) {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        
        for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
            $bytes /= 1024;
        }
        
        return round($bytes, $precision) . ' ' . $units[$i];
    }
    
    /**
     * Obter configurações do sistema
     */
    public function getSystemConfig() {
        try {
            $config = [
                'app_name' => 'Mundial 2026',
                'version' => '1.0.0',
                'environment' => $_ENV['APP_ENV'] ?? 'production',
                'debug_mode' => $_ENV['APP_DEBUG'] ?? 'false',
                'cache_ttl' => [
                    'live' => $_ENV['CACHE_TTL_LIVE'] ?? '60s',
                    'today' => $_ENV['CACHE_TTL_TODAY'] ?? '21600s',
                    'standings' => $_ENV['CACHE_TTL_STANDINGS'] ?? '600s',
                    'teams' => $_ENV['CACHE_TTL_TEAMS'] ?? '86400s'
                ],
                'database' => [
                    'host' => $_ENV['DB_HOST'] ?? 'localhost',
                    'name' => $_ENV['DB_NAME'] ?? 'mundial2026'
                ],
                'apis' => [
                    'api_football' => [
                        'configured' => !empty($_ENV['API_FOOTBALL_KEY']),
                        'host' => $_ENV['API_FOOTBALL_HOST'] ?? 'Not set'
                    ],
                    'football_data' => [
                        'configured' => !empty($_ENV['FOOTBALL_DATA_KEY'])
                    ],
                    'wikidata' => [
                        'configured' => !empty($_ENV['WIKIDATA_URL'])
                    ]
                ]
            ];
            
            return ['success' => true, 'config' => $config];
            
        } catch (Exception $e) {
            error_log("Erro ao obter configuração: " . $e->getMessage());
            return ['success' => false, 'message' => 'Erro ao carregar configuração'];
        }
    }
}
