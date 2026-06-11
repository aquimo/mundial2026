<?php
/**
 * CRUD de Estádios - Mundial 2026 Admin
 * Gestão completa de estádios e sedes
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
            $result = handleStadiumCreate($_POST, $_FILES, $dataProvider);
            if ($result['success']) {
                $message = 'Estádio cadastrado com sucesso!';
                $action = 'list';
            } else {
                $error = $result['error'];
            }
        }
        break;
        
    case 'edit':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $result = handleStadiumUpdate($id, $_POST, $_FILES, $dataProvider);
            if ($result['success']) {
                $message = 'Estádio atualizado com sucesso!';
                $action = 'list';
            } else {
                $error = $result['error'];
            }
        }
        break;
        
    case 'delete':
        $result = handleStadiumDelete($id, $dataProvider);
        if ($result['success']) {
            $message = 'Estádio excluído com sucesso!';
            $action = 'list';
        } else {
            $error = $result['error'];
        }
        break;
}

// Obter dados para exibição
$stadiumsList = $dataProvider->getStadiums();
$stadium = null;

if ($action === 'edit' && $id) {
    $stadium = $dataProvider->getStadiumById($id);
    if (!$stadium) {
        $error = 'Estádio não encontrado!';
        $action = 'list';
    }
}

/**
 * Funções de processamento
 */
function handleStadiumCreate($data, $files, $dataProvider) {
    try {
        $required = ['nome', 'cidade', 'pais', 'capacidade'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                throw new Exception('Preencha todos os campos obrigatórios');
            }
        }
        
        $imagePath = '';
        if (isset($files['imagem']) && $files['imagem']['error'] === UPLOAD_ERR_OK) {
            $uploadResult = handleStadiumImageUpload($files['imagem']);
            if (!$uploadResult['success']) {
                throw new Exception($uploadResult['error']);
            }
            $imagePath = $uploadResult['path'];
        }

        $stadiumData = [
            'nome' => $data['nome'],
            'slug' => strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $data['nome']))),
            'cidade' => $data['cidade'],
            'pais' => $data['pais'],
            'capacidade' => (int)$data['capacidade'],
            'imagem' => $imagePath ?: 'stadium-default.jpg',
            'descricao' => $data['descricao'] ?? ''
        ];

        $newId = $dataProvider->createStadium($stadiumData);
        return ['success' => true, 'id' => $newId];
    } catch (Exception $e) {
        return ['success' => false, 'error' => $e->getMessage()];
    }
}

function handleStadiumUpdate($id, $data, $files, $dataProvider) {
    try {
        if (!$id) throw new Exception('ID não informado');
        
        $imagePath = null;
        if (isset($files['imagem']) && $files['imagem']['error'] === UPLOAD_ERR_OK) {
            $uploadResult = handleStadiumImageUpload($files['imagem']);
            if (!$uploadResult['success']) throw new Exception($uploadResult['error']);
            $imagePath = $uploadResult['path'];
        }
        
        $stadiumData = [
            'nome' => $data['nome'],
            'cidade' => $data['cidade'],
            'pais' => $data['pais'],
            'capacidade' => (int)$data['capacidade'],
            'descricao' => $data['descricao'] ?? ''
        ];
        
        if ($imagePath) $stadiumData['imagem'] = $imagePath;
        
        $success = $dataProvider->updateStadium($id, $stadiumData);
        return ['success' => true];
    } catch (Exception $e) {
        return ['success' => false, 'error' => $e->getMessage()];
    }
}

function handleStadiumDelete($id, $dataProvider) {
    try {
        $success = $dataProvider->deleteStadium($id);
        return ['success' => true];
    } catch (Exception $e) {
        return ['success' => false, 'error' => $e->getMessage()];
    }
}

function handleStadiumImageUpload($file) {
    $fileName = 'stadium_' . time() . '.' . pathinfo($file['name'], PATHINFO_EXTENSION);
    $uploadPath = '../uploads/stadiums/' . $fileName;
    if (!is_dir('../uploads/stadiums/')) mkdir('../uploads/stadiums/', 0755, true);
    
    if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
        return ['success' => true, 'path' => 'uploads/stadiums/' . $fileName];
    }
    return ['success' => false, 'error' => 'Falha no upload.'];
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Estádios - Mundial 2026 Admin</title>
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
                <li class="active"><a href="stadiums.php"><i class="fas fa-university"></i><span>Estádios</span></a></li>
                <li><a href="news.php"><i class="fas fa-newspaper"></i><span>Notícias</span></a></li>
                <li><a href="users.php"><i class="fas fa-user-cog"></i><span>Usuários</span></a></li>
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
                <h1 class="page-title"><?php echo ($action === 'create' ? 'Novo Estádio' : ($action === 'edit' ? 'Editar Estádio' : 'Estádios')); ?></h1>
            </div>
            <div class="header-right">
                <a href="stadiums.php?action=create" class="btn btn-primary"><i class="fas fa-plus"></i> Novo Estádio</a>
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
                        <h2>Sedes do Mundial</h2>
                        <div class="section-actions">
                            <div class="search-box">
                                <input type="text" placeholder="Buscar estádios..." id="searchStadiums">
                                <i class="fas fa-search"></i>
                            </div>
                        </div>
                    </div>

                    <div class="stadiums-grid">
                        <?php if (empty($stadiumsList)): ?>
                            <div class="empty-state">
                                <i class="fas fa-university"></i>
                                <p>Nenhum estádio cadastrado</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($stadiumsList as $s): ?>
                                <div class="stadium-card">
                                    <div class="stadium-image-container">
                                        <img src="../<?php echo htmlspecialchars($s['imagem']); ?>" alt="Estádio">
                                        <div class="stadium-capacity-badge"><i class="fas fa-users"></i> <?php echo number_format($s['capacidade'], 0, ',', '.'); ?></div>
                                    </div>
                                    <div class="stadium-body">
                                        <h3><?php echo htmlspecialchars($s['nome']); ?></h3>
                                        <p><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($s['cidade']); ?>, <?php echo htmlspecialchars($s['pais']); ?></p>
                                        <?php if (!empty($s['descricao'])): ?>
                                            <p class="stadium-description"><?php echo htmlspecialchars($s['descricao']); ?></p>
                                        <?php endif; ?>
                                        <div class="stadium-actions">
                                            <a href="stadiums.php?action=edit&id=<?php echo $s['id']; ?>" class="btn btn-sm btn-primary"><i class="fas fa-edit"></i></a>
                                            <a href="stadiums.php?action=delete&id=<?php echo $s['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Excluir este estádio?')"><i class="fas fa-trash"></i></a>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </section>
            <?php elseif ($action === 'create' || $action === 'edit'): ?>
                <section class="content-section">
                    <div class="form-container">
                        <form method="POST" enctype="multipart/form-data" class="admin-form">
                            <div class="form-grid">
                                <div class="form-column">
                                    <div class="form-group">
                                        <label>Nome do Estádio *</label>
                                        <input type="text" name="nome" value="<?php echo htmlspecialchars($stadium['nome'] ?? ''); ?>" required>
                                    </div>
                                    <div class="form-group">
                                        <label>Cidade *</label>
                                        <input type="text" name="cidade" value="<?php echo htmlspecialchars($stadium['cidade'] ?? ''); ?>" required>
                                    </div>
                                    <div class="form-group">
                                        <label>País *</label>
                                        <input type="text" name="pais" value="<?php echo htmlspecialchars($stadium['pais'] ?? ''); ?>" required>
                                    </div>
                                </div>
                                <div class="form-column">
                                    <div class="form-group">
                                        <label>Capacidade *</label>
                                        <input type="number" name="capacidade" value="<?php echo htmlspecialchars($stadium['capacidade'] ?? ''); ?>" required>
                                    </div>
                                    <div class="form-group">
                                        <label>Imagem do Estádio</label>
                                        <input type="file" name="imagem" accept="image/*">
                                        <?php if ($stadium && $stadium['imagem']): ?>
                                            <div class="current-img-preview">
                                                <img src="../<?php echo htmlspecialchars($stadium['imagem']); ?>" style="width: 120px; margin-top: 10px; border-radius: 8px;">
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            <div class="form-group">
                                <label>Descrição / História</label>
                                <textarea name="descricao" rows="5"><?php echo htmlspecialchars($stadium['descricao'] ?? ''); ?></textarea>
                            </div>
                            <div class="form-actions">
                                <a href="stadiums.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Voltar</a>
                                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Salvar Estádio</button>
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

        const searchInput = document.getElementById('searchStadiums');
        if (searchInput) {
            searchInput.addEventListener('input', function() {
                const term = this.value.toLowerCase();
                document.querySelectorAll('.stadium-card').forEach(card => {
                    const text = card.innerText.toLowerCase();
                    card.style.display = text.includes(term) ? '' : 'none';
                });
            });
        }
    </script>

    <style>
        .stadiums-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 25px;
        }
        .stadium-card {
            background: var(--bg-primary);
            border-radius: var(--radius-lg);
            border: 1px solid var(--border-light);
            overflow: hidden;
            transition: var(--transition);
        }
        .stadium-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-md);
        }
        .stadium-image-container {
            position: relative;
            height: 200px;
        }
        .stadium-image-container img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .stadium-capacity-badge {
            position: absolute;
            top: 12px;
            right: 12px;
            background: rgba(0,0,0,0.75);
            color: white;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        .stadium-body {
            padding: 20px;
        }
        .stadium-body h3 {
            font-size: 18px;
            margin-bottom: 8px;
            color: var(--text-primary);
        }
        .stadium-body p {
            font-size: 14px;
            color: var(--text-secondary);
            margin-bottom: 18px;
        }
        .stadium-description {
            line-height: 1.5;
        }
        .stadium-actions {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
        }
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
        @media (max-width: 768px) {
            .form-grid { grid-template-columns: 1fr; }
        }
    </style>
</body>
</html>
