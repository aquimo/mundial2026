<?php
/**
 * CRUD de Usuários - Mundial 2026 Admin
 * Gestão completa de usuários do sistema
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/auth.php';

// Verificar autenticação
requireAdmin();

// Carregar classes necessárias
require_once __DIR__ . '/../backend/models/DataProvider.php';

// Inicializar DataProvider
$dataProvider = new DataProvider();

// Obter parâmetros da URL
$action = $_GET['action'] ?? 'list';
$id = $_GET['id'] ?? null;

// Processar ações
$message = '';
$error = '';

switch ($action) {
    case 'create':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $result = handleUserCreate($_POST, $_FILES, $dataProvider);
            if ($result['success']) {
                $message = 'Usuário cadastrado com sucesso!';
                $action = 'list';
            } else {
                $error = $result['error'];
            }
        }
        break;
        
    case 'edit':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $result = handleUserUpdate($id, $_POST, $_FILES, $dataProvider);
            if ($result['success']) {
                $message = 'Usuário atualizado com sucesso!';
                $action = 'list';
            } else {
                $error = $result['error'];
            }
        }
        break;
        
    case 'delete':
        $result = handleUserDelete($id, $dataProvider);
        if ($result['success']) {
            $message = 'Usuário excluído com sucesso!';
            $action = 'list';
        } else {
            $error = $result['error'];
        }
        break;
}

// Obter dados para exibição
$usersList = $dataProvider->getUsers();
$user = null;

if ($action === 'edit' && $id) {
    $user = $dataProvider->getUserById($id);
    if (!$user) {
        $error = 'Usuário não encontrado!';
        $action = 'list';
    }
}

/**
 * Funções de processamento
 */
function handleUserCreate($data, $files, $dataProvider) {
    try {
        $required = ['nome', 'email', 'username', 'password', 'role'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                throw new Exception('Preencha todos os campos obrigatórios');
            }
        }
        
        // Basic email validation
        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Formato de e-mail inválido');
        }

        // Validate role
        $validRoles = ['admin', 'editor', 'user'];
        if (!in_array($data['role'], $validRoles)) {
            throw new Exception('Função de usuário inválida');
        }

        $avatarPath = '';
        if (isset($files['avatar']) && $files['avatar']['error'] === UPLOAD_ERR_OK) {
            $uploadResult = handleUserAvatarUpload($files['avatar']);
            if (!$uploadResult['success']) {
                throw new Exception($uploadResult['error']);
            }
            $avatarPath = $uploadResult['path'];
        }

        $userData = [
            'nome' => $data['nome'],
            'email' => $data['email'],
            'username' => $data['username'],
            'password' => $data['password'], // DataProvider will hash it
            'role' => $data['role'],
            'avatar' => $avatarPath ?: 'default-avatar.png',
            'pais' => $data['pais'] ?? '',
            'idioma' => $data['idioma'] ?? 'pt',
            'bio' => $data['bio'] ?? '',
            'ativo' => isset($data['ativo']) ? 1 : 0,
            'email_verificado' => isset($data['email_verificado']) ? 1 : 0,
        ];

        $newId = $dataProvider->createUser($userData);
        return ['success' => true, 'id' => $newId];
    } catch (Exception $e) {
        return ['success' => false, 'error' => $e->getMessage()];
    }
}

function handleUserUpdate($id, $data, $files, $dataProvider) {
    try {
        if (!$id) throw new Exception('ID não informado');
        
        $required = ['nome', 'email', 'username', 'role'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                throw new Exception('Preencha todos os campos obrigatórios');
            }
        }

        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Formato de e-mail inválido');
        }

        $validRoles = ['admin', 'editor', 'user'];
        if (!in_array($data['role'], $validRoles)) {
            throw new Exception('Função de usuário inválida');
        }
        
        $avatarPath = null;
        if (isset($files['avatar']) && $files['avatar']['error'] === UPLOAD_ERR_OK) {
            $uploadResult = handleUserAvatarUpload($files['avatar']);
            if (!$uploadResult['success']) throw new Exception($uploadResult['error']);
            $avatarPath = $uploadResult['path'];
        }
        
        $userData = [
            'nome' => $data['nome'],
            'email' => $data['email'],
            'username' => $data['username'],
            'role' => $data['role'],
            'pais' => $data['pais'] ?? '',
            'idioma' => $data['idioma'] ?? 'pt',
            'bio' => $data['bio'] ?? '',
            'ativo' => isset($data['ativo']) ? 1 : 0,
            'email_verificado' => isset($data['email_verificado']) ? 1 : 0,
        ];
        
        if (!empty($data['password'])) {
            $userData['password'] = $data['password']; // DataProvider will hash it
        }
        
        if ($avatarPath) $userData['avatar'] = $avatarPath;
        
        $success = $dataProvider->updateUser($id, $userData);
        return ['success' => true];
    } catch (Exception $e) {
        return ['success' => false, 'error' => $e->getMessage()];
    }
}

function handleUserDelete($id, $dataProvider) {
    try {
        // Prevent deleting the currently logged-in admin user
        if (isset($_SESSION['admin_user_id']) && $_SESSION['admin_user_id'] == $id) {
            throw new Exception('Você não pode excluir seu próprio usuário enquanto estiver logado.');
        }
        $success = $dataProvider->deleteUser($id);
        return ['success' => true];
    } catch (Exception $e) {
        return ['success' => false, 'error' => $e->getMessage()];
    }
}

function handleUserAvatarUpload($file) {
    $fileName = 'user_avatar_' . time() . '.' . pathinfo($file['name'], PATHINFO_EXTENSION);
    $uploadPath = '../uploads/avatars/' . $fileName;
    if (!is_dir('../uploads/avatars/')) mkdir('../uploads/avatars/', 0755, true);
    
    if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
        return ['success' => true, 'path' => 'uploads/avatars/' . $fileName];
    }
    return ['success' => false, 'error' => 'Falha no upload do avatar.'];
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Usuários - Mundial 2026 Admin</title>
    <link rel="stylesheet" href="assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <aside class="sidebar">
        <div class="sidebar-header">
            <div class="logo"><i class="fas fa-trophy"></i><span>Mundial 2026</span></div>
            <div class="admin-info"><i class="fas fa-user-shield"></i><span>Admin</span></div>
        </div>
        <nav class="sidebar-nav">
            <ul>
                <li><a href="index.php"><i class="fas fa-tachometer-alt"></i><span>Dashboard</span></a></li>
                <li><a href="matches.php"><i class="fas fa-futbol"></i><span>Jogos</span></a></li>
                <li><a href="teams.php"><i class="fas fa-flag"></i><span>Seleções</span></a></li>
                <li><a href="stadiums.php"><i class="fas fa-university"></i><span>Estádios</span></a></li>
                <li><a href="news.php"><i class="fas fa-newspaper"></i><span>Notícias</span></a></li>
                <li class="active"><a href="users.php"><i class="fas fa-user-cog"></i><span>Usuários</span></a></li>
            </ul>
        </nav>
        <div class="sidebar-footer">
            <a href="../logout.php" class="logout-btn"><i class="fas fa-sign-out-alt"></i><span>Sair</span></a>
        </div>
    </aside>

    <main class="main-content">
        <header class="header">
            <div class="header-left">
                <button class="sidebar-toggle" id="sidebarToggle"><i class="fas fa-bars"></i></button>
                <h1 class="page-title"><?php echo ($action === 'create' ? 'Novo Usuário' : ($action === 'edit' ? 'Editar Usuário' : 'Usuários')); ?></h1>
            </div>
            <div class="header-right">
                <a href="users.php?action=create" class="btn btn-primary"><i class="fas fa-plus"></i> Novo Usuário</a>
            </div>
        </header>

        <div class="dashboard-content">
            <?php if ($message): ?>
                <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-danger"><i class="fas fa-exclamation-triangle"></i> <?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <?php if ($action === 'list'): ?>
                <section class="content-section">
                    <div class="section-header">
                        <h2>Lista de Usuários</h2>
                        <div class="section-actions">
                            <div class="search-box">
                                <input type="text" placeholder="Buscar usuários..." id="searchUsers">
                                <i class="fas fa-search"></i>
                            </div>
                            <select class="filter-select" id="filterRole">
                                <option value="">Todas as Funções</option>
                                <option value="admin">Admin</option>
                                <option value="editor">Editor</option>
                                <option value="user">Usuário</option>
                            </select>
                        </div>
                    </div>

                    <div class="table-container">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Nome</th>
                                    <th>Usuário</th>
                                    <th>E-mail</th>
                                    <th>Função</th>
                                    <th>Status</th>
                                    <th>Último Login</th>
                                    <th>Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($usersList)): ?>
                                    <tr>
                                        <td colspan="8" class="text-center">
                                            <div class="empty-state">
                                                <i class="fas fa-user-cog"></i>
                                                <p>Nenhum usuário cadastrado</p>
                                                <a href="users.php?action=create" class="btn btn-primary">
                                                    <i class="fas fa-plus"></i> Cadastrar Primeiro Usuário
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($usersList as $u): ?>
                                        <tr data-role="<?php echo htmlspecialchars($u['role']); ?>">
                                            <td><?php echo htmlspecialchars($u['id']); ?></td>
                                            <td>
                                                <div class="user-info-cell">
                                                    <?php if ($u['avatar'] && $u['avatar'] !== 'default-avatar.png'): ?>
                                                        <img src="../<?php echo htmlspecialchars($u['avatar']); ?>" alt="Avatar" class="user-avatar-sm">
                                                    <?php else: ?>
                                                        <i class="fas fa-user-circle user-avatar-sm-icon"></i>
                                                    <?php endif; ?>
                                                    <span><?php echo htmlspecialchars($u['nome']); ?></span>
                                                </div>
                                            </td>
                                            <td><?php echo htmlspecialchars($u['username']); ?></td>
                                            <td><?php echo htmlspecialchars($u['email']); ?></td>
                                            <td>
                                                <span class="role-badge role-<?php echo htmlspecialchars($u['role']); ?>">
                                                    <?php echo ucfirst(htmlspecialchars($u['role'])); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="status-badge status-<?php echo $u['ativo'] ? 'active' : 'inactive'; ?>">
                                                    <?php echo $u['ativo'] ? 'Ativo' : 'Inativo'; ?>
                                                </span>
                                            </td>
                                            <td><?php echo $u['ultimo_login'] ? date('d/m/Y H:i', strtotime($u['ultimo_login'])) : 'Nunca'; ?></td>
                                            <td>
                                                <div class="action-buttons">
                                                    <a href="users.php?action=edit&id=<?php echo $u['id']; ?>" class="btn btn-sm btn-primary" title="Editar">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    <?php if ($u['id'] != ($_SESSION['admin_user_id'] ?? null)): // Prevent deleting self ?>
                                                        <a href="users.php?action=delete&id=<?php echo $u['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Tem certeza que deseja excluir este usuário?')" title="Excluir">
                                                            <i class="fas fa-trash"></i>
                                                        </a>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            <?php elseif ($action === 'create' || $action === 'edit'): ?>
                <section class="content-section">
                    <div class="form-container">
                        <form method="POST" enctype="multipart/form-data" class="admin-form">
                            <div class="form-grid">
                                <div class="form-column">
                                    <div class="form-group">
                                        <label>Nome Completo *</label>
                                        <input type="text" name="nome" value="<?php echo htmlspecialchars($user['nome'] ?? ''); ?>" required>
                                    </div>
                                    <div class="form-group">
                                        <label>Nome de Usuário *</label>
                                        <input type="text" name="username" value="<?php echo htmlspecialchars($user['username'] ?? ''); ?>" required>
                                    </div>
                                    <div class="form-group">
                                        <label>E-mail *</label>
                                        <input type="email" name="email" value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>" required>
                                    </div>
                                    <div class="form-group">
                                        <label>Senha <?php echo ($action === 'create' ? '*' : '(deixe em branco para não alterar)'); ?></label>
                                        <input type="password" name="password" <?php echo ($action === 'create' ? 'required' : ''); ?>>
                                    </div>
                                </div>
                                <div class="form-column">
                                    <div class="form-group">
                                        <label>Função *</label>
                                        <select name="role" required>
                                            <option value="user" <?php echo (($user['role'] ?? '') === 'user' ? 'selected' : ''); ?>>Usuário</option>
                                            <option value="editor" <?php echo (($user['role'] ?? '') === 'editor' ? 'selected' : ''); ?>>Editor</option>
                                            <option value="admin" <?php echo (($user['role'] ?? '') === 'admin' ? 'selected' : ''); ?>>Admin</option>
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label>País</label>
                                        <input type="text" name="pais" value="<?php echo htmlspecialchars($user['pais'] ?? ''); ?>">
                                    </div>
                                    <div class="form-group">
                                        <label>Idioma</label>
                                        <input type="text" name="idioma" value="<?php echo htmlspecialchars($user['idioma'] ?? 'pt'); ?>">
                                    </div>
                                    <div class="form-group">
                                        <label>Avatar</label>
                                        <input type="file" name="avatar" accept="image/*">
                                        <?php if ($user && $user['avatar'] && $user['avatar'] !== 'default-avatar.png'): ?>
                                            <div class="current-img-preview">
                                                <img src="../<?php echo htmlspecialchars($user['avatar']); ?>" style="width: 80px; height: 80px; border-radius: 50%; object-fit: cover; margin-top: 10px;">
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            <div class="form-group">
                                <label>Bio</label>
                                <textarea name="bio" rows="3"><?php echo htmlspecialchars($user['bio'] ?? ''); ?></textarea>
                            </div>
                            <div class="form-group checkbox-group">
                                <label class="checkbox-label">
                                    <input type="checkbox" name="ativo" value="1" <?php echo (($user['ativo'] ?? 1) ? 'checked' : ''); ?>>
                                    <span class="checkmark"></span>
                                    Usuário Ativo
                                </label>
                                <label class="checkbox-label">
                                    <input type="checkbox" name="email_verificado" value="1" <?php echo (($user['email_verificado'] ?? 0) ? 'checked' : ''); ?>>
                                    <span class="checkmark"></span>
                                    E-mail Verificado
                                </label>
                            </div>
                            <div class="form-actions">
                                <a href="users.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Voltar</a>
                                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Salvar Usuário</button>
                            </div>
                        </form>
                    </div>
                </section>
            <?php endif; ?>
        </div>
    </main>

    <script>
        document.getElementById('sidebarToggle').addEventListener('click', () => {
            document.querySelector('.sidebar').classList.toggle('collapsed');
        });

        const searchInput = document.getElementById('searchUsers');
        if (searchInput) {
            searchInput.addEventListener('input', function() {
                const term = this.value.toLowerCase();
                document.querySelectorAll('.data-table tbody tr').forEach(row => {
                    const text = row.innerText.toLowerCase();
                    row.style.display = text.includes(term) ? '' : 'none';
                });
            });
        }

        const filterRole = document.getElementById('filterRole');
        if (filterRole) {
            filterRole.addEventListener('change', function() {
                const role = this.value;
                document.querySelectorAll('.data-table tbody tr').forEach(row => {
                    const userRole = row.dataset.role;
                    if (role === '' || userRole === role) {
                        row.style.display = '';
                    } else {
                        row.style.display = 'none';
                    }
                });
            });
        }
    </script>

    <style>
        .user-info-cell {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .user-avatar-sm {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            object-fit: cover;
            border: 1px solid var(--border-light);
        }
        .user-avatar-sm-icon {
            font-size: 30px;
            color: var(--text-secondary);
        }
        .role-badge {
            padding: 4px 8px;
            border-radius: var(--radius-sm);
            font-size: 11px;
            font-weight: 500;
            text-transform: uppercase;
        }
        .role-admin { background: rgba(231, 76, 60, 0.1); color: var(--danger-color); }
        .role-editor { background: rgba(243, 156, 18, 0.1); color: var(--warning-color); }
        .role-user { background: rgba(52, 152, 219, 0.1); color: var(--secondary-color); }

        .status-badge {
            padding: 4px 8px;
            border-radius: var(--radius-sm);
            font-size: 11px;
            font-weight: 500;
            text-transform: uppercase;
        }
        .status-active { background: rgba(39, 174, 96, 0.1); color: var(--success-color); }
        .status-inactive { background: rgba(149, 165, 166, 0.1); color: var(--text-secondary); }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
        }
        .admin-form textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid var(--border-color);
            border-radius: var(--radius-md);
            font-family: inherit;
        }
        .checkbox-group {
            display: flex;
            flex-direction: column;
            gap: 10px;
            margin-top: 15px;
        }
        .checkbox-label {
            display: flex;
            align-items: center;
            gap: 10px;
            cursor: pointer;
            font-weight: 500;
            color: var(--text-primary);
        }
        .checkbox-label input[type="checkbox"] {
            display: none;
        }
        .checkmark {
            width: 20px;
            height: 20px;
            border: 2px solid var(--border-color);
            border-radius: var(--radius-sm);
            display: flex;
            align-items: center;
            justify-content: center;
            transition: var(--transition-fast);
        }
        .checkbox-label input:checked + .checkmark {
            background: var(--primary-color);
            border-color: var(--primary-color);
        }
        .checkbox-label input:checked + .checkmark::after {
            content: '✓';
            color: var(--text-light);
            font-size: 12px;
        }
        @media (max-width: 768px) {
            .form-grid { grid-template-columns: 1fr; }
        }
    </style>

</body>
</html>