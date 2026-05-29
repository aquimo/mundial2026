<?php
/**
 * Login Admin - Mundial 2026
 * Sistema de autenticação administrativa
 */

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../backend/config/config.php'; // Para carregar configurações
require_once __DIR__ . '/../backend/services/UserService.php'; // Para autenticação de usuários

// Se já estiver logado, redirecionar para o dashboard
if (isAdminAuthenticated()) {
    authFlowLog('admin_login_already_authenticated_redirect', [
        'admin_user_id' => $_SESSION['admin_user_id'] ?? null,
        'admin_role' => $_SESSION['admin_role'] ?? null
    ]);
    header('Location: index.php');
    exit;
}

// Processar formulário de login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    
    authFlowLog('admin_login_started', [
        'username' => $username
    ]);
    
    $userService = new UserService();
    
    // Validar CSRF
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error = 'Token de segurança inválido. Tente novamente.';
    } elseif (empty($username) || empty($password)) {
        $error = 'Preencha todos os campos.';
    } else {
        // Tentar login usando o UserService (que verifica no banco de dados)
        $loginResult = $userService->login($username, $password); // UserService pode aceitar email ou username
        
        if ($loginResult['success']) {
            $user = $loginResult['user'];
            
            // Verificar se o usuário tem permissão de admin ou editor
            if (!isAdminRole($user['role'])) {
                $error = 'Você não tem permissão para acessar o painel administrativo.';
                authFlowLog('admin_login_failed_permission_denied', ['username' => $username, 'role' => $user['role']]);
            } else {
        // Login bem-sucedido
        $_SESSION['admin_logged_in'] = true;
                $_SESSION['admin_user_id'] = $user['id'];
                $_SESSION['admin_username'] = $user['username'] ?? $user['email'];
                $_SESSION['admin_role'] = $user['role'];
                $_SESSION['admin_login_time'] = time();
        
        // Regenerar ID da sessão para segurança
        session_regenerate_id(true);
        
        // Redirecionar para o dashboard
        authFlowLog('admin_login_success_redirect', [
            'admin_username' => $_SESSION['admin_username'],
            'admin_role' => $_SESSION['admin_role'],
            'redirect' => 'index.php'
        ]);
                header('Location: index.php');
                exit;
            }
        } else {
            $error = $loginResult['errors']['general'] ?? 'Usuário ou senha incorretos.';
            authFlowLog('admin_login_failed', [
                'username' => $username,
                'errors' => $loginResult['errors'] ?? []
            ]);
        }
    }
}

// Gerar token CSRF
$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Mundial 2026 Admin</title>
    <link rel="stylesheet" href="assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body class="login-body">
    <div class="login-container">
        <div class="login-card">
            <div class="login-header">
                <div class="logo">
                    <i class="fas fa-trophy"></i>
                    <span>Mundial 2026</span>
                </div>
                <h1>Painel Administrativo</h1>
                <p>Entre com suas credenciais para acessar o sistema</p>
            </div>
            
            <?php if (isset($error)): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-triangle"></i>
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" class="login-form">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                
                <div class="form-group">
                    <label for="username">
                        <i class="fas fa-user"></i>
                        Usuário
                    </label>
                    <input 
                        type="text" 
                        id="username" 
                        name="username" 
                        required
                        placeholder="Digite seu usuário"
                        autocomplete="username"
                        value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>"
                    >
                </div>
                
                <div class="form-group">
                    <label for="password">
                        <i class="fas fa-lock"></i>
                        Senha
                    </label>
                    <input 
                        type="password" 
                        id="password" 
                        name="password" 
                        required
                        placeholder="Digite sua senha"
                        autocomplete="current-password"
                    >
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary btn-full">
                        <i class="fas fa-sign-in-alt"></i>
                        Entrar
                    </button>
                </div>
            </form>
            
            <div class="login-footer">
                <div class="demo-info">
                    <h4>Acesso de Demonstração</h4>
                    <div class="demo-credentials">
                        <div class="credential-item">
                            <strong>Admin:</strong> admin / mundial2026
                        </div>
                        <div class="credential-item">
                            <strong>Editor:</strong> editor / editor123
                        </div>
                    </div>
                </div>
                
                <div class="security-info">
                    <i class="fas fa-shield-alt"></i>
                    <span>Conexão segura com proteção CSRF</span>
                </div>
            </div>
        </div>
        
        <div class="login-background">
            <div class="bg-overlay"></div>
            <div class="bg-pattern"></div>
        </div>
    </div>
    
    <script>
        // Foco automático no campo de usuário
        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('username').focus();
        });
        
        // Limpar mensagens de erro após 5 segundos
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(function(alert) {
                alert.style.opacity = '0';
                setTimeout(function() {
                    alert.remove();
                }, 300);
            });
        }, 5000);
    </script>
</body>
</html>
