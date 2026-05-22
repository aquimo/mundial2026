<?php
/**
 * Página de Login - Mundial 2026
 * Sistema público de usuários
 */

session_start();

function authFlowLog($event, $context = []) {
    $logDir = __DIR__ . '/logs';
    if (!is_dir($logDir)) {
        mkdir($logDir, 0755, true);
    }

    $safeContext = $context;
    unset($safeContext['password']);

    $entry = [
        'time' => date('Y-m-d H:i:s'),
        'event' => $event,
        'session_id' => session_id(),
        'ip' => $_SERVER['REMOTE_ADDR'] ?? 'cli',
        'uri' => $_SERVER['REQUEST_URI'] ?? '',
        'context' => $safeContext
    ];

    file_put_contents(
        $logDir . '/auth-flow.log',
        json_encode($entry, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . PHP_EOL,
        FILE_APPEND | LOCK_EX
    );
}

function isSafeLocalRedirect($redirect) {
    if (!$redirect || preg_match('/[\r\n]/', $redirect)) {
        return false;
    }

    $parts = parse_url($redirect);
    return !isset($parts['scheme']) && !isset($parts['host']);
}

function resolveLoginRedirect($defaultRedirect) {
    if (isset($_GET['redirect']) && isSafeLocalRedirect($_GET['redirect'])) {
        return $_GET['redirect'];
    }

    return $defaultRedirect;
}

// Se já estiver logado, redirecionar para a página principal
if (isset($_SESSION['user']['id'])) {
    $role = $_SESSION['user']['role'] ?? 'user';
    $redirect = in_array($role, ['admin', 'editor'], true) ? 'admin/index.php' : 'profile.php';
    authFlowLog('login_page_already_authenticated_redirect', [
        'user_id' => $_SESSION['user']['id'],
        'role' => $role,
        'redirect' => $redirect
    ]);
    header('Location: ' . $redirect);
    exit;
}

// Carregar classes necessárias
require_once __DIR__ . '/database/config.php';
require_once __DIR__ . '/backend/services/UserService.php';

// Inicializar UserService
$userService = new UserService();

// Processar login
$message = '';
$error = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);

    authFlowLog('login_started', [
        'login' => $email
    ]);
    
    $result = $userService->login($email, $password, $remember);
    
    if ($result['success']) {
        $message = $result['message'];
        $success = true;

        $role = $_SESSION['user']['role'] ?? 'user';
        if (in_array($role, ['admin', 'editor'], true)) {
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_user_id'] = $_SESSION['user']['id'] ?? null;
            $_SESSION['admin_username'] = $_SESSION['user']['username'] ?? $_SESSION['user']['email'] ?? $email;
            $_SESSION['admin_role'] = $role;
            $_SESSION['admin_login_time'] = time();
        }

        authFlowLog('login_success_session_created', [
            'user_id' => $_SESSION['user']['id'] ?? null,
            'role' => $role,
            'admin_session' => isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true
        ]);
        
        // Redirecionar após login bem-sucedido
        if (isset($_GET['redirect']) && isSafeLocalRedirect($_GET['redirect'])) {
            header('Location: ' . $_GET['redirect']);
        } else {
            // Redirecionar para admin se for admin, senão para profile
            if (in_array($role, ['admin', 'editor'], true)) {
                header('Location: admin/index.php');
            } else {
                header('Location: profile.php');
            }
        }
        exit;
    } else {
        authFlowLog('login_failed', [
            'login' => $email,
            'errors' => $result['errors'] ?? []
        ]);
        $error = implode('<br>', array_values($result['errors']));
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Mundial 2026</title>
    <meta name="description" content="Faça login para acompanhar a Copa do Mundo FIFA 2026">
    
    <!-- CSS -->
    <link rel="stylesheet" href="frontend/css/style.css">
    <style>
        .auth-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 2rem;
        }
        
        .auth-card {
            background: white;
            border-radius: 20px;
            padding: 3rem;
            box-shadow: 0 20px 60px rgba(0,0,0,0.2);
            width: 100%;
            max-width: 400px;
            text-align: center;
        }
        
        .auth-logo {
            font-size: 3rem;
            margin-bottom: 1rem;
        }
        
        .auth-title {
            font-size: 1.8rem;
            color: #1e3c72;
            margin-bottom: 2rem;
            font-weight: bold;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
            text-align: left;
        }
        
        .form-label {
            display: block;
            margin-bottom: 0.5rem;
            color: #333;
            font-weight: 500;
        }
        
        .form-input {
            width: 100%;
            padding: 1rem;
            border: 2px solid #e9ecef;
            border-radius: 10px;
            font-size: 1rem;
            transition: border-color 0.3s;
        }
        
        .form-input:focus {
            outline: none;
            border-color: #1e3c72;
        }
        
        .btn-auth {
            width: 100%;
            padding: 1rem;
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 1.1rem;
            font-weight: bold;
            cursor: pointer;
            transition: transform 0.3s;
        }
        
        .btn-auth:hover {
            transform: translateY(-2px);
        }
        
        .auth-footer {
            margin-top: 2rem;
            padding-top: 2rem;
            border-top: 1px solid #e9ecef;
        }
        
        .auth-link {
            color: #1e3c72;
            text-decoration: none;
            font-weight: 500;
        }
        
        .auth-link:hover {
            text-decoration: underline;
        }
        
        .error-message {
            background: #f8d7da;
            color: #721c24;
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 1rem;
            border: 1px solid #f5c6cb;
        }
        
        .success-message {
            background: #d4edda;
            color: #155724;
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 1rem;
            border: 1px solid #c3e6cb;
        }
    </style>
</head>
<body>
    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-logo">🏆</div>
            <h1 class="auth-title">Mundial 2026</h1>
            
            <?php if ($error): ?>
                <div class="error-message"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="success-message"><?php echo $message; ?></div>
            <?php endif; ?>
            
            <form method="POST" action="login.php">
                <div class="form-group">
                    <label class="form-label" for="email">Usuário ou E-mail</label>
                    <input type="text" id="email" name="email" class="form-input" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label" for="password">Senha</label>
                    <input type="password" id="password" name="password" class="form-input" required>
                </div>
                
                <button type="submit" class="btn-auth">Entrar</button>
            </form>
            
            <div class="auth-footer">
                <p>Não tem uma conta? <a href="register.php" class="auth-link">Cadastre-se</a></p>
                <p style="margin-top: 1rem;">
                    <a href="index.php" class="auth-link">← Voltar para o site</a>
                </p>
                <p style="margin-top: 0.5rem;">
                    <a href="noticias.php" class="auth-link">📰 Ver notícias</a>
                </p>
                <p style="margin-top: 0.5rem;">
                    <a href="jogos.php" class="auth-link">⚽ Ver jogos</a>
                </p>
            </div>
        </div>
    </div>
</body>
</html>
