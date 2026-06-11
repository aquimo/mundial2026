<?php
/**
 * User Service - Mundial 2026
 * Lógica de negócio para usuários
 */

require_once __DIR__ . '/../repositories/UserRepository.php';

class UserService {
    
    private $userRepository;
    private $security;
    
    public function __construct() {
        $this->userRepository = new UserRepository();
        // $this->security = SecuritySystem::getInstance(); // SecuritySystem não implementado ainda
    }
    
    /**
     * Registrar novo usuário
     */
    public function register($data) {
        try {
            // Validar dados
            $validation = $this->validateRegistrationData($data);
            if (!empty($validation)) {
                return ['success' => false, 'errors' => $validation];
            }
            
            // Verificar se email já existe
            if ($this->userRepository->emailExists($data['email'])) {
                return ['success' => false, 'errors' => ['email' => 'Este email já está cadastrado']];
            }
            
            // Gerar username único se não fornecido
            if (empty($data['username'])) {
                $data['username'] = $this->userRepository->generateUniqueUsername($data['nome']);
            } else {
                // Verificar se username já existe
                if ($this->userRepository->usernameExists($data['username'])) {
                    return ['success' => false, 'errors' => ['username' => 'Este username já está em uso']];
                }
            }
            
            // Hash da senha
            $data['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
            
            // Gerar token de verificação
            $data['token_verificacao'] = bin2hex(random_bytes(32));
            
            // Criar usuário
            $userId = $this->userRepository->create($data);
            
            if ($userId) {
                // Enviar email de verificação (simulado)
                $this->sendVerificationEmail($data['email'], $data['token_verificacao']);
                
                return [
                    'success' => true,
                    'user_id' => $userId,
                    'message' => 'Usuário criado com sucesso! Verifique seu email para ativar a conta.'
                ];
            }
            
            return ['success' => false, 'errors' => ['general' => 'Erro ao criar usuário']];
            
        } catch (Exception $e) {
            return ['success' => false, 'errors' => ['general' => 'Erro no servidor: ' . $e->getMessage()]];
        }
    }
    
    /**
     * Login do usuário
     */
    public function login($email, $password, $remember = false) {
        try {
            // Rate limiting (desativado temporariamente - SecuritySystem não implementado)
            // if (!$this->security->checkRateLimit('login')) {
            //     return ['success' => false, 'errors' => ['general' => 'Muitas tentativas. Tente novamente mais tarde.']];
            // }
            
            // Buscar usuário por email ou username
            $user = filter_var($email, FILTER_VALIDATE_EMAIL)
                ? $this->userRepository->findByEmail($email)
                : $this->userRepository->findByUsername($email);
            
            if (!$user) {
                // $this->security->recordLoginAttempt($email, false); // SecuritySystem não implementado
                return ['success' => false, 'errors' => ['email' => 'Email ou senha incorretos']];
            }
            
            // Verificar senha
            if (!password_verify($password, $user['password'])) {
                // $this->security->recordLoginAttempt($email, false); // SecuritySystem não implementado
                return ['success' => false, 'errors' => ['email' => 'Email ou senha incorretos']];
            }
            
            // Verificar se usuário está ativo
            if (!$user['ativo']) {
                return ['success' => false, 'errors' => ['general' => 'Sua conta está desativada']];
            }
            
            // Atualizar último login
            $this->userRepository->updateLastLogin($user['id']);
            
            // Registrar login bem-sucedido
            // $this->security->recordLoginAttempt($email, true); // SecuritySystem não implementado
            
            // Criar sessão
            $this->createUserSession($user, $remember);
            
            return [
                'success' => true,
                'user' => $this->sanitizeUserData($user),
                'message' => 'Login realizado com sucesso!'
            ];
            
        } catch (Exception $e) {
            return ['success' => false, 'errors' => ['general' => 'Erro no servidor: ' . $e->getMessage()]];
        }
    }
    
    /**
     * Logout do usuário
     */
    public function logout() {
        // Destruir sessão do usuário
        unset($_SESSION['user']);
        
        // Limpar cookie remember
        if (isset($_COOKIE['remember_token'])) {
            setcookie('remember_token', '', time() - 3600, '/');
            unset($_COOKIE['remember_token']);
        }
        
        return ['success' => true, 'message' => 'Logout realizado com sucesso!'];
    }
    
    /**
     * Verificar email
     */
    public function verifyEmail($token) {
        try {
            $user = $this->userRepository->findByVerificationToken($token);
            
            if (!$user) {
                return ['success' => false, 'message' => 'Token de verificação inválido ou expirado'];
            }
            
            $this->userRepository->verifyEmail($user['id']);
            
            return ['success' => true, 'message' => 'Email verificado com sucesso!'];
            
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Erro ao verificar email: ' . $e->getMessage()];
        }
    }
    
    /**
     * Solicitar recuperação de senha
     */
    public function requestPasswordReset($email) {
        try {
            $user = $this->userRepository->findByEmail($email);
            
            if (!$user) {
                // Não revelar se email existe
                return ['success' => true, 'message' => 'Se o email existir, você receberá instruções de recuperação'];
            }
            
            // Gerar token de recuperação
            $token = bin2hex(random_bytes(32));
            $expiration = date('Y-m-d H:i:s', strtotime('+1 hour'));
            
            $this->userRepository->setRecoveryToken($user['id'], $token, $expiration);
            
            // Enviar email de recuperação (simulado)
            $this->sendPasswordResetEmail($email, $token);
            
            return ['success' => true, 'message' => 'Email de recuperação enviado!'];
            
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Erro ao solicitar recuperação: ' . $e->getMessage()];
        }
    }
    
    /**
     * Redefinir senha
     */
    public function resetPassword($token, $newPassword) {
        try {
            $user = $this->userRepository->findByRecoveryToken($token);
            
            if (!$user) {
                return ['success' => false, 'message' => 'Token inválido ou expirado'];
            }
            
            // Validar nova senha
            $passwordValidation = $this->validatePassword($newPassword);
            if (!empty($passwordValidation)) {
                return ['success' => false, 'errors' => $passwordValidation];
            }
            
            // Hash da nova senha
            $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
            
            // Atualizar senha
            $this->userRepository->updatePassword($user['id'], $hashedPassword);
            
            // Limpar token de recuperação
            $this->userRepository->clearRecoveryToken($user['id']);
            
            return ['success' => true, 'message' => 'Senha redefinida com sucesso!'];
            
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Erro ao redefinir senha: ' . $e->getMessage()];
        }
    }
    
    /**
     * Atualizar perfil
     */
    public function updateProfile($userId, $data) {
        try {
            // Validar dados
            $validation = $this->validateProfileData($data, $userId);
            if (!empty($validation)) {
                return ['success' => false, 'errors' => $validation];
            }
            
            // Verificar se username já existe (se alterado)
            if (isset($data['username']) && $data['username'] !== $this->getCurrentUserUsername($userId)) {
                if ($this->userRepository->usernameExists($data['username'], $userId)) {
                    return ['success' => false, 'errors' => ['username' => 'Este username já está em uso']];
                }
            }
            
            // Atualizar perfil
            $this->userRepository->updateProfile($userId, $data);
            
            // Atualizar sessão
            $this->updateUserSession($userId);
            
            return ['success' => true, 'message' => 'Perfil atualizado com sucesso!'];
            
        } catch (Exception $e) {
            return ['success' => false, 'errors' => ['general' => 'Erro ao atualizar perfil: ' . $e->getMessage()]];
        }
    }
    
    /**
     * Atualizar senha
     */
    public function updatePassword($userId, $currentPassword, $newPassword) {
        try {
            // Obter usuário atual
            $user = $this->userRepository->find($userId);
            
            if (!$user) {
                return ['success' => false, 'errors' => ['general' => 'Usuário não encontrado']];
            }
            
            // Verificar senha atual
            if (!password_verify($currentPassword, $user['password'])) {
                return ['success' => false, 'errors' => ['current_password' => 'Senha atual incorreta']];
            }
            
            // Validar nova senha
            $passwordValidation = $this->validatePassword($newPassword);
            if (!empty($passwordValidation)) {
                return ['success' => false, 'errors' => $passwordValidation];
            }
            
            // Hash da nova senha
            $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
            
            // Atualizar senha
            $this->userRepository->updatePassword($userId, $hashedPassword);
            
            return ['success' => true, 'message' => 'Senha atualizada com sucesso!'];
            
        } catch (Exception $e) {
            return ['success' => false, 'errors' => ['general' => 'Erro ao atualizar senha: ' . $e->getMessage()]];
        }
    }
    
    /**
     * Obter usuário atual
     */
    public function getCurrentUser() {
        if (isset($_SESSION['user']['id'])) {
            $user = $this->userRepository->getUserWithDetails($_SESSION['user']['id']);
            return $user ? $this->sanitizeUserData($user) : null;
        }
        return null;
    }
    
    /**
     * Verificar se usuário está logado
     */
    public function isLoggedIn() {
        return isset($_SESSION['user']['id']) && $this->getCurrentUser();
    }
    
    /**
     * Verificar se usuário é admin
     */
    public function isAdmin() {
        $user = $this->getCurrentUser();
        return $user && $user['role'] === 'admin';
    }
    
    /**
     * Criar sessão do usuário
     */
    private function createUserSession($user, $remember = false) {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        session_regenerate_id(true);

        $_SESSION['user'] = $this->sanitizeUserData($user);
        $_SESSION['user']['login_time'] = time();
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'] ?? $user['email'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['role'] = $user['role'] ?? 'user';
        
        // Cookie remember (opcional)
        if ($remember) {
            $token = bin2hex(random_bytes(64));
            $expiration = time() + (30 * 24 * 60 * 60); // 30 dias
            
            setcookie('remember_token', $token, $expiration, '/', '', true, true);
            // TODO: Salvar token no banco (ex: na tabela users ou em uma tabela dedicada de remember_tokens)
        }
    }
    
    /**
     * Atualizar sessão do usuário
     */
    private function updateUserSession($userId) {
        $user = $this->userRepository->find($userId);
        if ($user) {
            $_SESSION['user'] = $this->sanitizeUserData($user);
        }
    }
    
    /**
     * Limpar dados do usuário para sessão
     */
    private function sanitizeUserData($user) {
        unset($user['password']);
        unset($user['token_verificacao']);
        unset($user['token_recuperacao']);
        unset($user['token_expiracao']);
        unset($user['ip_registro']);
        
        return $user;
    }
    
    /**
     * Validar dados de registro
     */
    private function validateRegistrationData($data) {
        $errors = [];
        
        // Nome (Proteção contra nulos)
        if (empty($data['nome']) || strlen($data['nome']) < 3) {
            $errors['nome'] = 'Nome deve ter pelo menos 3 caracteres';
        }
        
        // Email
        if (empty($data['email']) || !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Email inválido';
        }
        
        // Senha
        $passwordErrors = $this->validatePassword($data['password'] ?? '');
        if (!empty($passwordErrors)) {
            $errors['password'] = $passwordErrors['password'] ?? 'Senha inválida';
        }
        
        // Username (se fornecido)
        if (!empty($data['username'])) {
            if (strlen($data['username']) < 3) {
                $errors['username'] = 'Username deve ter pelo menos 3 caracteres';
            }
            if (!preg_match('/^[a-zA-Z0-9_]+$/', $data['username'])) {
                $errors['username'] = 'Username deve conter apenas letras, números e _';
            }
        }
        
        return $errors;
    }
    
    /**
     * Validar senha
     */
    private function validatePassword($password) {
        // Validação simples de senha (SecuritySystem não implementado)
        if (strlen($password) < 8) {
            return ['password' => 'Senha deve ter pelo menos 8 caracteres'];
        }
        
        if (!preg_match('/[A-Z]/', $password)) {
            return ['password' => 'Senha deve conter pelo menos uma letra maiúscula'];
        }
        
        if (!preg_match('/[0-9]/', $password)) {
            return ['password' => 'Senha deve conter pelo menos um número'];
        }
        
        return [];
    }
    
    /**
     * Validar dados do perfil
     */
    private function validateProfileData($data, $userId) {
        $errors = [];
        
        // Nome
        if (empty($data['nome']) || strlen($data['nome']) < 3) {
            $errors['nome'] = 'Nome deve ter pelo menos 3 caracteres';
        }
        
        // Username (se fornecido)
        if (isset($data['username']) && !empty($data['username'])) {
            if (strlen($data['username']) < 3) {
                $errors['username'] = 'Username deve ter pelo menos 3 caracteres';
            }
            if (!preg_match('/^[a-zA-Z0-9_]+$/', $data['username'])) {
                $errors['username'] = 'Username deve conter apenas letras, números e _';
            }
        }
        
        // Idioma
        if (isset($data['idioma']) && !in_array($data['idioma'], ['pt', 'en', 'es', 'fr'])) {
            $errors['idioma'] = 'Idioma inválido';
        }
        
        return $errors;
    }
    
    /**
     * Obter username atual do usuário
     */
    private function getCurrentUserUsername($userId) {
        $user = $this->userRepository->find($userId);
        return $user ? $user['username'] : null;
    }
    
    /**
     * Enviar email de verificação (simulado)
     */
    private function sendVerificationEmail($email, $token) {
        // TODO: Implementar envio real de email
        $baseUrl = defined('APP_URL') ? APP_URL : 'http://localhost/mundial2026';
        $verificationUrl = $baseUrl . "/verify-email?token=" . $token;
        
        // Log para debug
        error_log("Email de verificação enviado para {$email}: {$verificationUrl}");
        
        return true;
    }
    
    /**
     * Enviar email de recuperação de senha (simulado)
     */
    private function sendPasswordResetEmail($email, $token) {
        // TODO: Implementar envio real de email
        $baseUrl = defined('APP_URL') ? APP_URL : 'http://localhost/mundial2026';
        $resetUrl = $baseUrl . "/reset-password?token=" . $token;
        
        // Log para debug
        error_log("Email de recuperação enviado para {$email}: {$resetUrl}");
        
        return true;
    }
}
?>
