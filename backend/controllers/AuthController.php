<?php
/**
 * Controlador de Autenticação - Mundial 2026
 * Sistema de login, registro e gerenciamento de usuários
 */

require_once __DIR__ . '/../config/database.php';

class AuthController {
    private $db;
    
    public function __construct($db) {
        $this->db = $db;
    }
    
    /**
     * Registrar novo usuário
     */
    public function register($username, $email, $password) {
        try {
            // Validar dados
            if (empty($username) || empty($email) || empty($password)) {
                return ['success' => false, 'message' => 'Todos os campos são obrigatórios'];
            }
            
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                return ['success' => false, 'message' => 'E-mail inválido'];
            }
            
            if (strlen($password) < 6) {
                return ['success' => false, 'message' => 'A senha deve ter pelo menos 6 caracteres'];
            }
            
            // Verificar se usuário já existe
            $stmt = $this->db->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
            $stmt->execute([$username, $email]);
            
            if ($stmt->fetch()) {
                return ['success' => false, 'message' => 'Usuário ou e-mail já cadastrado'];
            }
            
            // Hash da senha
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            
            // Inserir usuário
            $stmt = $this->db->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
            $stmt->execute([$username, $email, $passwordHash]);
            
            $userId = $this->db->lastInsertId();
            
            // Iniciar sessão
            $this->createSession($userId, $username, $email);
            
            return [
                'success' => true, 
                'message' => 'Usuário cadastrado com sucesso!',
                'user' => [
                    'id' => $userId,
                    'username' => $username,
                    'email' => $email
                ]
            ];
            
        } catch (PDOException $e) {
            error_log("Erro no registro: " . $e->getMessage());
            return ['success' => false, 'message' => 'Erro ao cadastrar usuário'];
        }
    }
    
    /**
     * Login de usuário
     */
    public function login($username, $password) {
        try {
            if (empty($username) || empty($password)) {
                return ['success' => false, 'message' => 'Usuário e senha são obrigatórios'];
            }
            
            // Buscar usuário
            $stmt = $this->db->prepare("SELECT id, username, email, password FROM users WHERE username = ? OR email = ?");
            $stmt->execute([$username, $username]);
            $user = $stmt->fetch();
            
            if (!$user || !password_verify($password, $user['password'])) {
                return ['success' => false, 'message' => 'Usuário ou senha incorretos'];
            }
            
            // Criar sessão
            $this->createSession($user['id'], $user['username'], $user['email']);
            
            return [
                'success' => true,
                'message' => 'Login realizado com sucesso!',
                'user' => [
                    'id' => $user['id'],
                    'username' => $user['username'],
                    'email' => $user['email']
                ]
            ];
            
        } catch (PDOException $e) {
            error_log("Erro no login: " . $e->getMessage());
            return ['success' => false, 'message' => 'Erro ao fazer login'];
        }
    }
    
    /**
     * Logout
     */
    public function logout() {
        session_start();
        session_destroy();
        setcookie('mundial2026_session', '', time() - 3600, '/');
        return ['success' => true, 'message' => 'Logout realizado com sucesso'];
    }
    
    /**
     * Verificar se usuário está logado
     */
    public function isLoggedIn() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        return isset($_SESSION['user_id']);
    }
    
    /**
     * Obter usuário atual
     */
    public function getCurrentUser() {
        if (!$this->isLoggedIn()) {
            return null;
        }
        
        try {
            $stmt = $this->db->prepare("SELECT id, username, email, created_at FROM users WHERE id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            return $stmt->fetch();
        } catch (PDOException $e) {
            error_log("Erro ao obter usuário: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Criar sessão segura
     */
    private function createSession($userId, $username, $email) {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        session_regenerate_id(true);
        
        $_SESSION['user_id'] = $userId;
        $_SESSION['username'] = $username;
        $_SESSION['email'] = $email;
        $_SESSION['login_time'] = time();
        $_SESSION['ip'] = $_SERVER['REMOTE_ADDR'];
        
        // Cookie de lembrança (30 dias)
        $token = bin2hex(random_bytes(32));
        setcookie('mundial2026_session', $token, time() + (30 * 24 * 60 * 60), '/', '', false, true);
    }
    
    /**
     * Validar sessão
     */
    public function validateSession() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        if (!isset($_SESSION['user_id'])) {
            return false;
        }
        
        // Verificar IP (proteção básica)
        if ($_SESSION['ip'] !== $_SERVER['REMOTE_ADDR']) {
            $this->logout();
            return false;
        }
        
        // Verificar timeout (24 horas)
        if (time() - $_SESSION['login_time'] > 24 * 60 * 60) {
            $this->logout();
            return false;
        }
        
        return true;
    }
    
    /**
     * Atualizar perfil do usuário
     */
    public function updateProfile($userId, $username, $email) {
        try {
            // Validar dados
            if (empty($username) || empty($email)) {
                return ['success' => false, 'message' => 'Todos os campos são obrigatórios'];
            }
            
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                return ['success' => false, 'message' => 'E-mail inválido'];
            }
            
            // Verificar se usuário/e-mail já existe (exceto o atual)
            $stmt = $this->db->prepare("SELECT id FROM users WHERE (username = ? OR email = ?) AND id != ?");
            $stmt->execute([$username, $email, $userId]);
            
            if ($stmt->fetch()) {
                return ['success' => false, 'message' => 'Usuário ou e-mail já em uso'];
            }
            
            // Atualizar
            $stmt = $this->db->prepare("UPDATE users SET username = ?, email = ? WHERE id = ?");
            $stmt->execute([$username, $email, $userId]);
            
            // Atualizar sessão
            $_SESSION['username'] = $username;
            $_SESSION['email'] = $email;
            
            return ['success' => true, 'message' => 'Perfil atualizado com sucesso'];
            
        } catch (PDOException $e) {
            error_log("Erro ao atualizar perfil: " . $e->getMessage());
            return ['success' => false, 'message' => 'Erro ao atualizar perfil'];
        }
    }
    
    /**
     * Alterar senha
     */
    public function changePassword($userId, $currentPassword, $newPassword) {
        try {
            // Validar
            if (empty($currentPassword) || empty($newPassword)) {
                return ['success' => false, 'message' => 'Todos os campos são obrigatórios'];
            }
            
            if (strlen($newPassword) < 6) {
                return ['success' => false, 'message' => 'A nova senha deve ter pelo menos 6 caracteres'];
            }
            
            // Verificar senha atual
            $stmt = $this->db->prepare("SELECT password FROM users WHERE id = ?");
            $stmt->execute([$userId]);
            $user = $stmt->fetch();
            
            if (!$user || !password_verify($currentPassword, $user['password'])) {
                return ['success' => false, 'message' => 'Senha atual incorreta'];
            }
            
            // Atualizar senha
            $newPasswordHash = password_hash($newPassword, PASSWORD_DEFAULT);
            $stmt = $this->db->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->execute([$newPasswordHash, $userId]);
            
            return ['success' => true, 'message' => 'Senha alterada com sucesso'];
            
        } catch (PDOException $e) {
            error_log("Erro ao alterar senha: " . $e->getMessage());
            return ['success' => false, 'message' => 'Erro ao alterar senha'];
        }
    }
}
