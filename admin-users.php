<?php
/**
 * Gerenciamento de Usuários - Admin
 */

session_start();

// Verificar se está logado e é admin
require_once __DIR__ . '/admin/auth.php';
requireAdmin();

require_once 'backend/config/config.php';
require_once 'backend/config/database.php';
require_once 'backend/controllers/AdminController.php';

// Conexão com banco
$database = new Database();
$db = $database->connect();

// Criar controller admin
$adminController = new AdminController($db);

// Processar ações
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'delete_user' && isset($_POST['user_id'])) {
        $result = $adminController->deleteUser($_POST['user_id']);
        $message = $result['success'] ? $result['message'] : 'Erro ao excluir usuário';
        $messageType = $result['success'] ? 'success' : 'error';
    }
}

// Obter lista de usuários
$page = $_GET['page'] ?? 1;
$limit = $_GET['limit'] ?? 20;
$usersResult = $adminController->getUsers($page, $limit);
$users = $usersResult['success'] ? $usersResult['users'] : [];
$pagination = $usersResult['success'] ? $usersResult['pagination'] : [];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerenciar Usuários - Mundial 2026</title>
    
    <!-- CSS -->
    <link rel="stylesheet" href="frontend/css/style.css">
    <style>
        .admin-container {
            min-height: 100vh;
            background: #f8f9fa;
        }
        
        .admin-header {
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            color: white;
            padding: 1rem 0;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .admin-header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .admin-title {
            font-size: 1.5rem;
            font-weight: bold;
        }
        
        .admin-user {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .admin-sidebar {
            width: 250px;
            background: white;
            min-height: calc(100vh - 80px);
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
            position: fixed;
            left: 0;
            top: 80px;
        }
        
        .admin-nav {
            padding: 1rem 0;
        }
        
        .admin-nav a {
            display: block;
            padding: 1rem 1.5rem;
            color: #333;
            text-decoration: none;
            transition: background 0.3s;
            border-left: 3px solid transparent;
        }
        
        .admin-nav a:hover,
        .admin-nav a.active {
            background: #f8f9fa;
            border-left-color: #1e3c72;
        }
        
        .admin-content {
            margin-left: 250px;
            padding: 2rem;
        }
        
        .admin-section {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }
        
        .section-title {
            font-size: 1.5rem;
            color: #1e3c72;
            margin-bottom: 1.5rem;
            font-weight: bold;
        }
        
        .table-container {
            overflow-x: auto;
        }
        
        .admin-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .admin-table th,
        .admin-table td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid #e9ecef;
        }
        
        .admin-table th {
            background: #f8f9fa;
            font-weight: bold;
            color: #1e3c72;
        }
        
        .admin-table tr:hover {
            background: #f8f9fa;
        }
        
        .btn-admin {
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 0.9rem;
            font-weight: 500;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
        }
        
        .btn-primary {
            background: #1e3c72;
            color: white;
        }
        
        .btn-primary:hover {
            background: #2a5298;
        }
        
        .btn-danger {
            background: #dc3545;
            color: white;
        }
        
        .btn-danger:hover {
            background: #c82333;
        }
        
        .btn-success {
            background: #28a745;
            color: white;
        }
        
        .btn-success:hover {
            background: #218838;
        }
        
        .pagination {
            display: flex;
            justify-content: center;
            gap: 0.5rem;
            margin-top: 2rem;
        }
        
        .pagination a,
        .pagination span {
            padding: 0.5rem 1rem;
            border: 1px solid #e9ecef;
            border-radius: 8px;
            text-decoration: none;
            color: #333;
            transition: all 0.3s;
        }
        
        .pagination a:hover {
            background: #1e3c72;
            color: white;
            border-color: #1e3c72;
        }
        
        .pagination .current {
            background: #1e3c72;
            color: white;
            border-color: #1e3c72;
        }
        
        .action-buttons {
            display: flex;
            gap: 0.5rem;
        }
        
        .user-details {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1rem;
        }
        
        .user-favorites {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
        }
        
        .favorite-badge {
            background: #1e3c72;
            color: white;
            padding: 0.3rem 0.8rem;
            border-radius: 15px;
            font-size: 0.8rem;
        }
        
        .alert {
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 1rem;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .search-bar {
            display: flex;
            gap: 1rem;
            margin-bottom: 2rem;
        }
        
        .search-input {
            flex: 1;
            padding: 0.8rem;
            border: 2px solid #e9ecef;
            border-radius: 10px;
            font-size: 1rem;
        }
        
        .search-input:focus {
            outline: none;
            border-color: #1e3c72;
        }
        
        @media (max-width: 768px) {
            .admin-sidebar {
                width: 200px;
            }
            
            .admin-content {
                margin-left: 200px;
                padding: 1rem;
            }
            
            .action-buttons {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <!-- Header Admin -->
        <header class="admin-header">
            <div class="container">
                <div class="admin-header-content">
                    <div class="admin-title">👥 Gerenciar Usuários</div>
                    <div class="admin-user">
                    <span>👤 <?php echo htmlspecialchars($_SESSION['username']); ?></span>
                    <a href="admin.php" class="btn-admin btn-primary">Dashboard</a>
                    <a href="index.php" class="btn-admin btn-success">Ver Site</a>
                    <a href="admin/news.php" class="btn-admin btn-success">📰 Notícias</a>
                    <a href="jogos.php" class="btn-admin btn-success">⚽ Jogos</a>
                    <a href="?logout=1" class="btn-admin btn-danger">Sair</a>
                </div>
                </div>
            </div>
        </header>

        <!-- Sidebar -->
        <aside class="admin-sidebar">
            <nav class="admin-nav">
                <a href="admin.php">📊 Dashboard</a>
                <a href="admin-users.php" class="active">👥 Usuários</a>
                <a href="admin-favorites.php">⭐ Favoritos</a>
                <a href="admin-cache.php">💾 Cache</a>
                <a href="admin-logs.php">📋 Logs</a>
                <a href="admin-config.php">⚙️ Config</a>
            </nav>
        </aside>

        <!-- Main Content -->
        <main class="admin-content">
            <?php if (isset($message)): ?>
                <div class="alert alert-<?php echo $messageType; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <!-- Barra de Pesquisa -->
            <div class="search-bar">
                <input type="text" class="search-input" placeholder="🔍 Pesquisar usuários..." id="searchInput">
                <button class="btn-admin btn-primary" onclick="searchUsers()">Pesquisar</button>
            </div>

            <!-- Lista de Usuários -->
            <section class="admin-section">
                <h2 class="section-title">👥 Lista de Usuários</h2>
                
                <div class="table-container">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Usuário</th>
                                <th>E-mail</th>
                                <th>Data de Cadastro</th>
                                <th>Favoritos</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($users)): ?>
                                <?php foreach ($users as $user): ?>
                                    <tr>
                                        <td><?php echo $user['id']; ?></td>
                                        <td><?php echo htmlspecialchars($user['username']); ?></td>
                                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                                        <td><?php echo date('d/m/Y H:i', strtotime($user['created_at'])); ?></td>
                                        <td>
                                            <span class="favorite-badge">
                                                <?php echo number_format($user['favorites_count']); ?> ⭐
                                            </span>
                                        </td>
                                        <td>
                                            <div class="action-buttons">
                                                <button class="btn-admin btn-primary" onclick="viewUser(<?php echo $user['id']; ?>)">
                                                    👁️ Ver
                                                </button>
                                                <?php if ($user['id'] != 1): ?>
                                                    <button class="btn-admin btn-danger" onclick="deleteUser(<?php echo $user['id']; ?>)">
                                                        🗑️ Excluir
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6">Nenhum usuário encontrado</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Paginação -->
                <?php if (!empty($pagination) && $pagination['pages'] > 1): ?>
                    <div class="pagination">
                        <?php if ($pagination['page'] > 1): ?>
                            <a href="?page=<?php echo $pagination['page'] - 1; ?>">«</a>
                        <?php endif; ?>
                        
                        <?php for ($i = 1; $i <= $pagination['pages']; $i++): ?>
                            <?php if ($i == $pagination['page']): ?>
                                <span class="current"><?php echo $i; ?></span>
                            <?php else: ?>
                                <a href="?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                            <?php endif; ?>
                        <?php endfor; ?>
                        
                        <?php if ($pagination['page'] < $pagination['pages']): ?>
                            <a href="?page=<?php echo $pagination['page'] + 1; ?>">»</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </section>
        </main>
    </div>

    <!-- Modal de Detalhes do Usuário -->
    <div id="userModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000;">
        <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); background: white; border-radius: 15px; padding: 2rem; max-width: 600px; width: 90%;">
            <h3 style="margin-bottom: 1rem;">👤 Detalhes do Usuário</h3>
            <div id="userDetails"></div>
            <button onclick="closeUserModal()" class="btn-admin btn-primary" style="margin-top: 1rem;">Fechar</button>
        </div>
    </div>

    <script>
        // Logout
        <?php if (isset($_GET['logout'])): ?>
            window.location.href = 'login.php';
        <?php endif; ?>

        // Ver detalhes do usuário
        async function viewUser(userId) {
            try {
                const response = await fetch(`/api/admin/users/${userId}`);
                const data = await response.json();
                
                if (data.success) {
                    const user = data.user;
                    const favoritesHtml = user.favorites.map(fav => 
                        `<span class="favorite-badge">${fav.team_name}</span>`
                    ).join('');
                    
                    document.getElementById('userDetails').innerHTML = `
                        <div class="user-details">
                            <p><strong>ID:</strong> ${user.id}</p>
                            <p><strong>Usuário:</strong> ${user.username}</p>
                            <p><strong>E-mail:</strong> ${user.email}</p>
                            <p><strong>Cadastro:</strong> ${new Date(user.created_at).toLocaleString('pt-BR')}</p>
                            <p><strong>Total de Favoritos:</strong> ${user.favorites_count}</p>
                            <p><strong>Times Favoritos:</strong></p>
                            <div class="user-favorites">${favoritesHtml}</div>
                        </div>
                    `;
                    
                    document.getElementById('userModal').style.display = 'block';
                } else {
                    alert('Erro ao carregar detalhes do usuário');
                }
            } catch (error) {
                alert('Erro ao carregar detalhes do usuário');
            }
        }

        // Fechar modal
        function closeUserModal() {
            document.getElementById('userModal').style.display = 'none';
        }

        // Excluir usuário
        function deleteUser(userId) {
            if (confirm('Tem certeza que deseja excluir este usuário? Esta ação não pode ser desfeita.')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="delete_user">
                    <input type="hidden" name="user_id" value="${userId}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }

        // Pesquisar usuários
        function searchUsers() {
            const searchTerm = document.getElementById('searchInput').value.toLowerCase();
            const rows = document.querySelectorAll('.admin-table tbody tr');
            
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(searchTerm) ? '' : 'none';
            });
        }

        // Pesquisa em tempo real
        document.getElementById('searchInput').addEventListener('input', searchUsers);

        // Fechar modal ao clicar fora
        document.getElementById('userModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeUserModal();
            }
        });
    </script>
</body>
</html>
