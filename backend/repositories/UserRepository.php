<?php
/**
 * User Repository - Mundial 2026
 * Gerenciamento de usuários do sistema
 */

require_once __DIR__ . '/BaseRepository.php';

class UserRepository extends BaseRepository {
    
    protected $table = 'users';
    
    /**
     * Helper para executar SQL customizado e retornar array
     */
    private function executeCustomQuery($sql, $params = []) {
        $stmt = $this->executeQuery($sql, $params);
        return $stmt->fetchAll();
    }
    
    /**
     * Criar novo usuário
     */
    public function create($data) {
        $sql = "INSERT INTO users (nome, email, username, password, role, avatar, pais, idioma, bio, notificacoes_ativas, email_verificado, token_verificacao, ip_registro) 
                VALUES (:nome, :email, :username, :password, :role, :avatar, :pais, :idioma, :bio, :notificacoes_ativas, :email_verificado, :token_verificacao, :ip_registro)";
        
        $params = [
            ':nome' => $data['nome'],
            ':email' => $data['email'],
            ':username' => $data['username'] ?? null,
            ':password' => $data['password'],
            ':role' => $data['role'] ?? 'user',
            ':avatar' => $data['avatar'] ?? null,
            ':pais' => $data['pais'] ?? null,
            ':idioma' => $data['idioma'] ?? 'pt',
            ':bio' => $data['bio'] ?? null,
            ':notificacoes_ativas' => $data['notificacoes_ativas'] ?? true,
            ':email_verificado' => $data['email_verificado'] ?? false,
            ':token_verificacao' => $data['token_verificacao'] ?? null,
            ':ip_registro' => $data['ip_registro'] ?? $_SERVER['REMOTE_ADDR'] ?? null
        ];
        
        return $this->executeQuery($sql, $params);
    }
    
    /**
     * Buscar usuário por email
     */
    public function findByEmail($email) {
        $sql = "SELECT * FROM users WHERE email = :email AND ativo = 1";
        $stmt = $this->executeQuery($sql, [':email' => $email]);
        $result = $stmt->fetchAll();
        return $result ? $result[0] : null;
    }
    
    /**
     * Buscar usuário por username
     */
    public function findByUsername($username) {
        $sql = "SELECT * FROM users WHERE username = :username AND ativo = 1";
        $stmt = $this->executeQuery($sql, [':username' => $username]);
        $result = $stmt->fetchAll();
        return $result ? $result[0] : null;
    }
    
    /**
     * Buscar usuário por token de verificação
     */
    public function findByVerificationToken($token) {
        $sql = "SELECT * FROM users WHERE token_verificacao = :token AND email_verificado = 0 AND ativo = 1";
        $stmt = $this->executeQuery($sql, [':token' => $token]);
        $result = $stmt->fetchAll();
        return $result ? $result[0] : null;
    }
    
    /**
     * Buscar usuário por token de recuperação
     */
    public function findByRecoveryToken($token) {
        $sql = "SELECT * FROM users WHERE token_recuperacao = :token AND token_expiracao > NOW() AND ativo = 1";
        $stmt = $this->executeQuery($sql, [':token' => $token]);
        $result = $stmt->fetchAll();
        return $result ? $result[0] : null;
    }
    
    /**
     * Atualizar último login
     */
    public function updateLastLogin($userId) {
        $sql = "UPDATE users SET ultimo_login = NOW() WHERE id = :id";
        $this->executeQuery($sql, [':id' => $userId]);
        return true;
    }
    
    /**
     * Verificar email
     */
    public function verifyEmail($userId) {
        $sql = "UPDATE users SET email_verificado = 1, token_verificacao = NULL WHERE id = :id";
        return $this->execute($sql, [':id' => $userId]);
    }
    
    /**
     * Definir token de recuperação
     */
    public function setRecoveryToken($userId, $token, $expiration) {
        $sql = "UPDATE users SET token_recuperacao = :token, token_expiracao = :expiration WHERE id = :id";
        return $this->execute($sql, [
            ':token' => $token,
            ':expiration' => $expiration,
            ':id' => $userId
        ]);
    }
    
    /**
     * Limpar token de recuperação
     */
    public function clearRecoveryToken($userId) {
        $sql = "UPDATE users SET token_recuperacao = NULL, token_expiracao = NULL WHERE id = :id";
        return $this->execute($sql, [':id' => $userId]);
    }
    
    /**
     * Atualizar perfil do usuário
     */
    public function updateProfile($userId, $data) {
        $sql = "UPDATE users SET 
                nome = :nome,
                username = :username,
                avatar = :avatar,
                pais = :pais,
                idioma = :idioma,
                bio = :bio,
                notificacoes_ativas = :notificacoes_ativas,
                updated_at = NOW()
                WHERE id = :id";
        
        $params = [
            ':nome' => $data['nome'],
            ':username' => $data['username'],
            ':avatar' => $data['avatar'] ?? null,
            ':pais' => $data['pais'] ?? null,
            ':idioma' => $data['idioma'] ?? 'pt',
            ':bio' => $data['bio'] ?? null,
            ':notificacoes_ativas' => $data['notificacoes_ativas'] ?? true,
            ':id' => $userId
        ];
        
        return $this->executeQuery($sql, $params);
    }
    
    /**
     * Atualizar senha
     */
    public function updatePassword($userId, $password) {
        $sql = "UPDATE users SET password = :password, updated_at = NOW() WHERE id = :id";
        return $this->execute($sql, [
            ':password' => $password,
            ':id' => $userId
        ]);
    }
    
    /**
     * Atualizar avatar
     */
    public function updateAvatar($userId, $avatarPath) {
        $sql = "UPDATE users SET avatar = :avatar, updated_at = NOW() WHERE id = :id";
        return $this->execute($sql, [
            ':avatar' => $avatarPath,
            ':id' => $userId
        ]);
    }
    
    /**
     * Desativar usuário
     */
    public function deactivate($userId) {
        $sql = "UPDATE users SET ativo = 0, updated_at = NOW() WHERE id = :id";
        return $this->execute($sql, [':id' => $userId]);
    }
    
    /**
     * Reativar usuário
     */
    public function reactivate($userId) {
        $sql = "UPDATE users SET ativo = 1, updated_at = NOW() WHERE id = :id";
        return $this->execute($sql, [':id' => $userId]);
    }
    
    /**
     * Verificar se email já existe
     */
    public function emailExists($email, $excludeId = null) {
        $sql = "SELECT id FROM users WHERE email = :email AND ativo = 1";
        $params = [':email' => $email];
        
        if ($excludeId) {
            $sql .= " AND id != :exclude_id";
            $params[':exclude_id'] = $excludeId;
        }
        
        $result = $this->executeCustomQuery($sql, $params);
        return !empty($result);
    }
    
    /**
     * Verificar se username já existe
     */
    public function usernameExists($username, $excludeId = null) {
        $sql = "SELECT id FROM users WHERE username = :username AND ativo = 1";
        $params = [':username' => $username];
        
        if ($excludeId) {
            $sql .= " AND id != :exclude_id";
            $params[':exclude_id'] = $excludeId;
        }
        
        $result = $this->executeCustomQuery($sql, $params);
        return !empty($result);
    }
    
    /**
     * Obter estatísticas de usuários
     */
    public function getStats() {
        $sql = "SELECT 
                COUNT(*) as total,
                COUNT(CASE WHEN email_verificado = 1 THEN 1 END) as verificados,
                COUNT(CASE WHEN ultimo_login IS NOT NULL THEN 1 END) as ativos,
                COUNT(CASE WHEN DATE(created_at) = CURDATE() THEN 1 END) as hoje,
                COUNT(CASE WHEN DATE(ultimo_login) = CURDATE() THEN 1 END) as login_hoje
                FROM users WHERE ativo = 1";
        
        $result = $this->query($sql);
        return $result ? $result[0] : null;
    }
    
    /**
     * Obter usuários por país
     */
    public function getUsersByCountry() {
        $sql = "SELECT pais, COUNT(*) as quantidade 
                FROM users 
                WHERE pais IS NOT NULL AND ativo = 1 
                GROUP BY pais 
                ORDER BY quantidade DESC 
                LIMIT 10";
        
        return $this->executeCustomQuery($sql);
    }
    
    /**
     * Obter usuários recentes
     */
    public function getRecentUsers($limit = 10) {
        $sql = "SELECT id, nome, username, avatar, pais, created_at 
                FROM users 
                WHERE ativo = 1 
                ORDER BY created_at DESC 
                LIMIT :limit";
        
        return $this->query($sql, [':limit' => $limit]);
    }
    
    /**
     * Buscar usuários para admin
     */
    public function searchUsers($search = '', $role = null, $verified = null, $page = 1, $limit = 20) {
        $offset = ($page - 1) * $limit;
        
        $sql = "SELECT id, nome, email, username, role, avatar, pais, email_verificado, ativo, ultimo_login, created_at 
                FROM users WHERE 1=1";
        
        $params = [];
        
        if (!empty($search)) {
            $sql .= " AND (nome LIKE :search OR email LIKE :search OR username LIKE :search)";
            $params[':search'] = "%{$search}%";
        }
        
        if ($role) {
            $sql .= " AND role = :role";
            $params[':role'] = $role;
        }
        
        if ($verified !== null) {
            $sql .= " AND email_verificado = :verified";
            $params[':verified'] = $verified;
        }
        
        $sql .= " ORDER BY created_at DESC LIMIT :limit OFFSET :offset";
        $params[':limit'] = $limit;
        $params[':offset'] = $offset;
        
        return $this->query($sql, $params);
    }
    
    /**
     * Contar usuários para admin
     */
    public function countUsers($search = '', $role = null, $verified = null) {
        $sql = "SELECT COUNT(*) as total FROM users WHERE 1=1";
        
        $params = [];
        
        if (!empty($search)) {
            $sql .= " AND (nome LIKE :search OR email LIKE :search OR username LIKE :search)";
            $params[':search'] = "%{$search}%";
        }
        
        if ($role) {
            $sql .= " AND role = :role";
            $params[':role'] = $role;
        }
        
        if ($verified !== null) {
            $sql .= " AND email_verificado = :verified";
            $params[':verified'] = $verified;
        }
        
        $result = $this->executeCustomQuery($sql, $params);
        return $result ? $result[0]['total'] : 0;
    }
    
    /**
     * Gerar username único
     */
    public function generateUniqueUsername($baseName) {
        $username = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $baseName));
        $username = substr($username, 0, 20);
        
        $counter = 1;
        $originalUsername = $username;
        
        while ($this->usernameExists($username)) {
            $username = $originalUsername . $counter;
            $counter++;
        }
        
        return $username;
    }
    
    /**
     * Obter usuário com dados completos
     */
    public function getUserWithDetails($userId) {
        $sql = "SELECT u.*, 
                COUNT(DISTINCT f.id) as total_favoritos,
                COUNT(DISTINCT n.id) as total_notificacoes,
                COUNT(DISTINCT CASE WHEN n.lida = 0 THEN n.id END) as notificacoes_nao_lidas
                FROM users u
                LEFT JOIN favorites f ON u.id = f.user_id
                LEFT JOIN notifications n ON u.id = n.user_id
                WHERE u.id = :id AND u.ativo = 1
                GROUP BY u.id";
        
        $result = $this->query($sql, [':id' => $userId]);
        return $result ? $result[0] : null;
    }
}
?>
