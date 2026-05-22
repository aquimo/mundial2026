<?php
/**
 * Perfil do Usuário - Mundial 2026
 * Página de gerenciamento do perfil
 */

session_start();

// Verificar se usuário está logado
if (!isset($_SESSION['user']['id'])) {
    header('Location: login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
    exit;
}

// Carregar classes necessárias
require_once __DIR__ . '/database/config.php';
require_once __DIR__ . '/backend/services/UserService.php';
require_once __DIR__ . '/backend/repositories/UserRepository.php';
require_once __DIR__ . '/backend/repositories/FavoriteRepository.php';

// Inicializar serviços
$userService = new UserService();
$userRepository = new UserRepository();
$favoriteRepository = new FavoriteRepository();

// Obter usuário atual
$currentUser = $userService->getCurrentUser();

if (!$currentUser) {
    session_destroy();
    header('Location: login.php');
    exit;
}

// Processar atualização do perfil
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'update_profile':
            $data = [
                'nome' => $_POST['nome'] ?? '',
                'username' => $_POST['username'] ?? '',
                'pais' => $_POST['pais'] ?? '',
                'idioma' => $_POST['idioma'] ?? 'pt',
                'bio' => $_POST['bio'] ?? '',
                'notificacoes_ativas' => isset($_POST['notificacoes_ativas'])
            ];
            
            $result = $userService->updateProfile($currentUser['id'], $data);
            
            if ($result['success']) {
                $message = $result['message'];
                $currentUser = $userService->getCurrentUser(); // Atualizar dados
            } else {
                $error = implode('<br>', array_values($result['errors']));
            }
            break;
            
        case 'update_password':
            $currentPassword = $_POST['current_password'] ?? '';
            $newPassword = $_POST['new_password'] ?? '';
            $confirmPassword = $_POST['confirm_password'] ?? '';
            
            if ($newPassword !== $confirmPassword) {
                $error = 'As senhas não coincidem';
            } else {
                $result = $userService->updatePassword($currentUser['id'], $currentPassword, $newPassword);
                
                if ($result['success']) {
                    $message = $result['message'];
                } else {
                    $error = implode('<br>', array_values($result['errors']));
                }
            }
            break;
            
        case 'update_avatar':
            // TODO: Implementar upload de avatar
            $message = 'Upload de avatar em desenvolvimento';
            break;
    }
}

// Obter favoritos do usuário
$favorites = $favoriteRepository->getUserFavorites($currentUser['id']);

// Obter estatísticas do usuário
$userStats = $userRepository->getUserWithDetails($currentUser['id']);

// Funções helper para favoritos
function getFavoriteIcon($type) {
    $icons = [
        'team' => 'flag',
        'match' => 'futbol',
        'news' => 'newspaper',
        'player' => 'user',
        'stadium' => 'stadium'
    ];
    return $icons[$type] ?? 'star';
}

function getFavoriteTypeName($type) {
    $names = [
        'team' => 'Seleção',
        'match' => 'Jogo',
        'news' => 'Notícia',
        'player' => 'Jogador',
        'stadium' => 'Estádio'
    ];
    return $names[$type] ?? 'Item';
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meu Perfil - Mundial 2026</title>
    <meta name="description" content="Gerencie seu perfil no Mundial 2026">
    
    <!-- CSS -->
    <link rel="stylesheet" href="frontend/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="container">
            <div class="header-content">
                <div class="logo">
                    <a href="index.php">
                        <i class="fas fa-trophy"></i>
                        <span>Mundial 2026</span>
                    </a>
                </div>
                
                <nav class="main-nav">
                    <ul>
                        <li><a href="index.php">Início</a></li>
                        <li><a href="calendario.php">Calendário</a></li>
                        <li><a href="times.php">Seleções</a></li>
                        <li><a href="grupos.php">Grupos</a></li>
                        <li><a href="noticias.php">Notícias</a></li>
                    </ul>
                </nav>
                
                <div class="user-menu">
                    <div class="user-dropdown">
                        <button class="user-button">
                            <?php if ($currentUser['avatar']): ?>
                                <img src="<?php echo htmlspecialchars($currentUser['avatar']); ?>" alt="Avatar">
                            <?php else: ?>
                                <i class="fas fa-user"></i>
                            <?php endif; ?>
                            <span><?php echo htmlspecialchars($currentUser['nome']); ?></span>
                            <i class="fas fa-chevron-down"></i>
                        </button>
                        
                        <div class="dropdown-menu">
                            <a href="profile.php" class="active">
                                <i class="fas fa-user"></i>
                                Meu Perfil
                            </a>
                            <a href="favorites.php">
                                <i class="fas fa-heart"></i>
                                Favoritos
                            </a>
                            <a href="notifications.php">
                                <i class="fas fa-bell"></i>
                                Notificações
                            </a>
                            <a href="settings.php">
                                <i class="fas fa-cog"></i>
                                Configurações
                            </a>
                            <div class="divider"></div>
                            <a href="logout.php">
                                <i class="fas fa-sign-out-alt"></i>
                                Sair
                            </a>
                        </div>
                    </div>
                </div>
                
                <button class="mobile-menu-toggle">
                    <i class="fas fa-bars"></i>
                </button>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="main-content">
        <div class="container">
            <div class="profile-header">
                <div class="profile-avatar">
                    <?php if ($currentUser['avatar']): ?>
                        <img src="<?php echo htmlspecialchars($currentUser['avatar']); ?>" alt="Avatar">
                    <?php else: ?>
                        <div class="avatar-placeholder">
                            <i class="fas fa-user"></i>
                        </div>
                    <?php endif; ?>
                    <button class="change-avatar-btn">
                        <i class="fas fa-camera"></i>
                    </button>
                </div>
                
                <div class="profile-info">
                    <h1><?php echo htmlspecialchars($currentUser['nome']); ?></h1>
                    <p class="username">@<?php echo htmlspecialchars($currentUser['username']); ?></p>
                    
                    <div class="profile-stats">
                        <div class="stat-item">
                            <span class="stat-value"><?php echo $userStats['total_favoritos'] ?? 0; ?></span>
                            <span class="stat-label">Favoritos</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-value"><?php echo $userStats['notificacoes_nao_lidas'] ?? 0; ?></span>
                            <span class="stat-label">Notificações</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-value"><?php echo date('d/m/Y', strtotime($currentUser['created_at'])); ?></span>
                            <span class="stat-label">Membro desde</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Messages -->
            <?php if ($message): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-triangle"></i>
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <!-- Profile Tabs -->
            <div class="profile-tabs">
                <div class="tab-nav">
                    <button class="tab-btn active" data-tab="profile-info">
                        <i class="fas fa-user"></i>
                        Informações
                    </button>
                    <button class="tab-btn" data-tab="security">
                        <i class="fas fa-lock"></i>
                        Segurança
                    </button>
                    <button class="tab-btn" data-tab="favorites">
                        <i class="fas fa-heart"></i>
                        Favoritos
                    </button>
                    <button class="tab-btn" data-tab="preferences">
                        <i class="fas fa-cog"></i>
                        Preferências
                    </button>
                </div>

                <div class="tab-content">
                    <!-- Profile Info Tab -->
                    <div class="tab-pane active" id="profile-info">
                        <form method="POST" class="profile-form">
                            <input type="hidden" name="action" value="update_profile">
                            
                            <div class="form-grid">
                                <div class="form-group">
                                    <label for="nome">Nome Completo</label>
                                    <input type="text" id="nome" name="nome" value="<?php echo htmlspecialchars($currentUser['nome']); ?>" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="username">Username</label>
                                    <input type="text" id="username" name="username" value="<?php echo htmlspecialchars($currentUser['username']); ?>" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="email">Email</label>
                                    <input type="email" id="email" value="<?php echo htmlspecialchars($currentUser['email']); ?>" disabled>
                                    <small>Email não pode ser alterado</small>
                                </div>
                                
                                <div class="form-group">
                                    <label for="pais">País</label>
                                    <select id="pais" name="pais">
                                        <option value="">Selecione...</option>
                                        <?php
                                        $countries = ['Brasil', 'Portugal', 'Argentina', 'França', 'Espanha', 'Estados Unidos', 'México', 'Canadá'];
                                        foreach ($countries as $country):
                                        ?>
                                            <option value="<?php echo $country; ?>" <?php echo $currentUser['pais'] === $country ? 'selected' : ''; ?>>
                                                <?php echo $country; ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="form-group">
                                    <label for="idioma">Idioma</label>
                                    <select id="idioma" name="idioma">
                                        <option value="pt" <?php echo $currentUser['idioma'] === 'pt' ? 'selected' : ''; ?>>Português</option>
                                        <option value="en" <?php echo $currentUser['idioma'] === 'en' ? 'selected' : ''; ?>>English</option>
                                        <option value="es" <?php echo $currentUser['idioma'] === 'es' ? 'selected' : ''; ?>>Español</option>
                                        <option value="fr" <?php echo $currentUser['idioma'] === 'fr' ? 'selected' : ''; ?>>Français</option>
                                    </select>
                                </div>
                                
                                <div class="form-group full-width">
                                    <label for="bio">Biografia</label>
                                    <textarea id="bio" name="bio" rows="4" placeholder="Fale um pouco sobre você..."><?php echo htmlspecialchars($currentUser['bio'] ?? ''); ?></textarea>
                                </div>
                            </div>
                            
                            <div class="form-actions">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save"></i>
                                    Salvar Alterações
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Security Tab -->
                    <div class="tab-pane" id="security">
                        <form method="POST" class="security-form">
                            <input type="hidden" name="action" value="update_password">
                            
                            <h3>Alterar Senha</h3>
                            
                            <div class="form-group">
                                <label for="current_password">Senha Atual</label>
                                <input type="password" id="current_password" name="current_password" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="new_password">Nova Senha</label>
                                <input type="password" id="new_password" name="new_password" required>
                                <div class="password-strength">
                                    <div class="strength-bar">
                                        <div class="strength-fill"></div>
                                    </div>
                                    <span class="strength-text">Força da senha</span>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label for="confirm_password">Confirmar Nova Senha</label>
                                <input type="password" id="confirm_password" name="confirm_password" required>
                            </div>
                            
                            <div class="form-actions">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-lock"></i>
                                    Alterar Senha
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Favorites Tab -->
                    <div class="tab-pane" id="favorites">
                        <h3>Meus Favoritos</h3>
                        
                        <?php if (empty($favorites)): ?>
                            <div class="empty-state">
                                <i class="fas fa-heart"></i>
                                <p>Você ainda não tem favoritos</p>
                                <a href="index.php" class="btn btn-primary">
                                    <i class="fas fa-search"></i>
                                    Explorar Conteúdo
                                </a>
                            </div>
                        <?php else: ?>
                            <div class="favorites-grid">
                                <?php foreach ($favorites as $favorite): ?>
                                    <div class="favorite-item">
                                        <div class="favorite-type">
                                            <i class="fas fa-<?php echo getFavoriteIcon($favorite['tipo']); ?>"></i>
                                            <span><?php echo getFavoriteTypeName($favorite['tipo']); ?></span>
                                        </div>
                                        <div class="favorite-content">
                                            <h4><?php echo htmlspecialchars($favorite['title']); ?></h4>
                                            <p>Adicionado em <?php echo date('d/m/Y', strtotime($favorite['created_at'])); ?></p>
                                        </div>
                                        <button class="remove-favorite" data-id="<?php echo $favorite['id']; ?>">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Preferences Tab -->
                    <div class="tab-pane" id="preferences">
                        <h3>Preferências</h3>
                        
                        <form class="preferences-form">
                            <div class="form-group">
                                <label class="checkbox-label">
                                    <input type="checkbox" name="notificacoes_ativas" <?php echo $currentUser['notificacoes_ativas'] ? 'checked' : ''; ?>>
                                    <span class="checkmark"></span>
                                    Receber notificações por email
                                </label>
                                <small>Receba alertas sobre seus times e jogos favoritos</small>
                            </div>
                            
                            <div class="form-group">
                                <label class="checkbox-label">
                                    <input type="checkbox" name="newsletter" checked>
                                    <span class="checkmark"></span>
                                    Newsletter do Mundial 2026
                                </label>
                                <small>Receba as principais notícias e atualizações</small>
                            </div>
                            
                            <div class="form-group">
                                <label class="checkbox-label">
                                    <input type="checkbox" name="public_profile">
                                    <span class="checkmark"></span>
                                    Perfil público
                                </label>
                                <small>Permitir que outros usuários vejam seu perfil</small>
                            </div>
                            
                            <div class="form-actions">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save"></i>
                                    Salvar Preferências
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h3>Mundial 2026</h3>
                    <p>Acompanhe tudo sobre a Copa do Mundo FIFA 2026</p>
                </div>
                
                <div class="footer-section">
                    <h4>Links Úteis</h4>
                    <ul>
                        <li><a href="sobre.php">Sobre</a></li>
                        <li><a href="contacto.php">Contato</a></li>
                        <li><a href="privacidade.php">Privacidade</a></li>
                        <li><a href="termos.php">Termos</a></li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h4>Redes Sociais</h4>
                    <div class="social-links">
                        <a href="#"><i class="fab fa-facebook"></i></a>
                        <a href="#"><i class="fab fa-twitter"></i></a>
                        <a href="#"><i class="fab fa-instagram"></i></a>
                        <a href="#"><i class="fab fa-youtube"></i></a>
                    </div>
                </div>
            </div>
            
            <div class="footer-bottom">
                <p>&copy; 2024 Mundial 2026. Todos os direitos reservados.</p>
            </div>
        </div>
    </footer>

    <!-- Scripts -->
    <script src="frontend/js/main.js"></script>
    <script>
        // Tab functionality
        document.querySelectorAll('.tab-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const targetTab = this.dataset.tab;
                
                // Remove active class from all tabs and buttons
                document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
                document.querySelectorAll('.tab-pane').forEach(p => p.classList.remove('active'));
                
                // Add active class to clicked button and corresponding tab
                this.classList.add('active');
                document.getElementById(targetTab).classList.add('active');
            });
        });

        // Password strength checker
        const passwordInput = document.getElementById('new_password');
        const strengthBar = document.querySelector('.strength-fill');
        const strengthText = document.querySelector('.strength-text');

        passwordInput.addEventListener('input', function() {
            const password = this.value;
            const strength = checkPasswordStrength(password);
            
            strengthBar.className = 'strength-fill ' + strength.class;
            strengthText.textContent = strength.text;
        });

        function checkPasswordStrength(password) {
            let score = 0;
            
            if (password.length >= 8) score++;
            if (password.match(/[a-z]/)) score++;
            if (password.match(/[A-Z]/)) score++;
            if (password.match(/[0-9]/)) score++;
            if (password.match(/[^a-zA-Z0-9]/)) score++;
            
            const levels = [
                { class: 'weak', text: 'Fraca' },
                { class: 'fair', text: 'Razoável' },
                { class: 'good', text: 'Boa' },
                { class: 'strong', text: 'Forte' },
                { class: 'very-strong', text: 'Muito Forte' }
            ];
            
            return levels[score] || levels[0];
        }

        // User dropdown
        const userButton = document.querySelector('.user-button');
        const dropdownMenu = document.querySelector('.dropdown-menu');

        userButton.addEventListener('click', function(e) {
            e.stopPropagation();
            dropdownMenu.classList.toggle('active');
        });

        document.addEventListener('click', function() {
            dropdownMenu.classList.remove('active');
        });
    </script>

    <style>
        .profile-header {
            display: flex;
            align-items: center;
            gap: 30px;
            padding: 40px 0;
            border-bottom: 1px solid var(--border-color);
            margin-bottom: 40px;
        }

        .profile-avatar {
            position: relative;
            width: 120px;
            height: 120px;
        }

        .profile-avatar img,
        .avatar-placeholder {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            object-fit: cover;
        }

        .avatar-placeholder {
            background: var(--bg-secondary);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 48px;
            color: var(--text-secondary);
        }

        .change-avatar-btn {
            position: absolute;
            bottom: 0;
            right: 0;
            width: 36px;
            height: 36px;
            border-radius: 50%;
            border: 2px solid white;
            background: var(--primary-color);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: var(--transition);
        }

        .change-avatar-btn:hover {
            background: var(--primary-dark);
        }

        .profile-info h1 {
            font-size: 32px;
            margin-bottom: 5px;
        }

        .username {
            color: var(--text-secondary);
            font-size: 18px;
            margin-bottom: 20px;
        }

        .profile-stats {
            display: flex;
            gap: 30px;
        }

        .stat-item {
            text-align: center;
        }

        .stat-value {
            display: block;
            font-size: 24px;
            font-weight: 600;
            color: var(--primary-color);
        }

        .stat-label {
            font-size: 14px;
            color: var(--text-secondary);
        }

        .profile-tabs {
            background: var(--bg-primary);
            border-radius: var(--radius-lg);
            padding: 30px;
            box-shadow: var(--shadow-sm);
        }

        .tab-nav {
            display: flex;
            gap: 10px;
            margin-bottom: 30px;
            border-bottom: 1px solid var(--border-color);
        }

        .tab-btn {
            padding: 12px 20px;
            border: none;
            background: none;
            color: var(--text-secondary);
            font-size: 16px;
            cursor: pointer;
            border-bottom: 2px solid transparent;
            transition: var(--transition);
        }

        .tab-btn:hover {
            color: var(--text-primary);
        }

        .tab-btn.active {
            color: var(--primary-color);
            border-bottom-color: var(--primary-color);
        }

        .tab-pane {
            display: none;
        }

        .tab-pane.active {
            display: block;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group.full-width {
            grid-column: 1 / -1;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--text-primary);
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid var(--border-color);
            border-radius: var(--radius-md);
            font-size: 16px;
        }

        .form-group small {
            display: block;
            margin-top: 5px;
            font-size: 14px;
            color: var(--text-secondary);
        }

        .form-actions {
            margin-top: 30px;
        }

        .password-strength {
            margin-top: 10px;
        }

        .strength-bar {
            width: 100%;
            height: 4px;
            background: var(--border-color);
            border-radius: 2px;
            overflow: hidden;
        }

        .strength-fill {
            height: 100%;
            width: 0;
            transition: var(--transition);
        }

        .strength-fill.weak { width: 20%; background: #e74c3c; }
        .strength-fill.fair { width: 40%; background: #f39c12; }
        .strength-fill.good { width: 60%; background: #f1c40f; }
        .strength-fill.strong { width: 80%; background: #2ecc71; }
        .strength-fill.very-strong { width: 100%; background: #27ae60; }

        .strength-text {
            font-size: 12px;
            color: var(--text-secondary);
        }

        .user-dropdown {
            position: relative;
        }

        .user-button {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 8px 12px;
            border: 1px solid var(--border-color);
            border-radius: var(--radius-md);
            background: var(--bg-primary);
            cursor: pointer;
            transition: var(--transition);
        }

        .user-button:hover {
            border-color: var(--primary-color);
        }

        .user-button img {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            object-fit: cover;
        }

        .dropdown-menu {
            position: absolute;
            top: 100%;
            right: 0;
            min-width: 200px;
            background: var(--bg-primary);
            border: 1px solid var(--border-color);
            border-radius: var(--radius-md);
            box-shadow: var(--shadow-lg);
            opacity: 0;
            visibility: hidden;
            transform: translateY(-10px);
            transition: var(--transition);
            z-index: 1000;
        }

        .dropdown-menu.active {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }

        .dropdown-menu a {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px 16px;
            color: var(--text-primary);
            text-decoration: none;
            transition: var(--transition);
        }

        .dropdown-menu a:hover {
            background: var(--bg-secondary);
        }

        .dropdown-menu a.active {
            background: var(--primary-color);
            color: white;
        }

        .divider {
            height: 1px;
            background: var(--border-color);
            margin: 4px 0;
        }

        @media (max-width: 768px) {
            .profile-header {
                flex-direction: column;
                text-align: center;
                gap: 20px;
            }
            
            .profile-stats {
                justify-content: center;
            }
            
            .tab-nav {
                overflow-x: auto;
                white-space: nowrap;
            }
            
            .tab-btn {
                flex-shrink: 0;
            }
        }
    </style>
</body>
</html>
