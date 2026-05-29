<?php
/**
 * CRUD de Notícias - Mundial 2026 Admin
 * Gestão completa de notícias com editor rich text
 */

require_once __DIR__ . '/auth.php';

// Verificar autenticação
requireAdmin();

// Carregar classes necessárias
require_once __DIR__ . '/../backend/models/DataProvider.php';
require_once __DIR__ . '/../backend/repositories/NewsRepository.php';

function newsAdminLog($event, $context = []) {
    $logDir = dirname(__DIR__) . '/logs';
    if (!is_dir($logDir)) {
        mkdir($logDir, 0755, true);
    }

    $entry = [
        'time' => date('Y-m-d H:i:s'),
        'event' => $event,
        'session_id' => session_id(),
        'ip' => $_SERVER['REMOTE_ADDR'] ?? 'cli',
        'uri' => $_SERVER['REQUEST_URI'] ?? '',
        'admin_user' => $_SESSION['admin_username'] ?? null,
        'admin_role' => $_SESSION['admin_role'] ?? null,
        'context' => $context
    ];

    file_put_contents(
        $logDir . '/news-admin.log',
        json_encode($entry, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . PHP_EOL,
        FILE_APPEND | LOCK_EX
    );
}

// Inicializar DataProvider
$dataProvider = new DataProvider();
$newsRepository = new NewsRepository(); // Instanciar NewsRepository para ações diretas

// Obter parâmetros da URL
$action = $_GET['action'] ?? 'list';
$id = $_GET['id'] ?? null;

newsAdminLog('news_admin_route_accessed', [
    'action' => $action,
    'id' => $id,
    'method' => $_SERVER['REQUEST_METHOD'] ?? 'GET',
    'admin_authenticated' => isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true
]);

// Processar ações
$message = '';
$error = '';

switch ($action) {
    case 'create':
        newsAdminLog('news_create_route_loaded', [
            'method' => $_SERVER['REQUEST_METHOD'] ?? 'GET'
        ]);
        if ($_SERVER['REQUEST_METHOD'] === 'POST') { // DataProvider é usado aqui
            $result = handleNewsCreate($_POST, $_FILES, $dataProvider);
            if ($result['success']) {
                newsAdminLog('news_create_success', [
                    'news_id' => $result['id'] ?? null,
                    'redirect' => 'none',
                    'next_action' => 'list'
                ]);
                $message = 'Notícia publicada com sucesso!';
                $action = 'list';
            } else {
                newsAdminLog('news_create_failed', [
                    'error' => $result['error'] ?? 'unknown'
                ]);
                $error = $result['error'];
            }
        }
        break;
        
    case 'edit':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') { // DataProvider é usado aqui
            $result = handleNewsUpdate($id, $_POST, $_FILES, $dataProvider);
            if ($result['success']) {
                $message = 'Notícia atualizada com sucesso!';
                $action = 'list';
            } else {
                $error = $result['error'];
            }
        }
        break;
        
    case 'delete':
        $result = handleNewsDelete($id, $dataProvider); // DataProvider é usado aqui
        if ($result['success']) {
            $message = 'Notícia excluída com sucesso!';
            $action = 'list';
        } else {
            $error = $result['error'];
        }
        break;
        
    case 'toggle-featured':
        $result = handleToggleFeatured($id, $dataProvider); // DataProvider é usado aqui
        if ($result['success']) {
            $message = $result['message'];
        } else {
            $error = $result['error'];
        }
        break;
}

// Obter dados para os formulários
$newsList = $dataProvider->getNews();
$news = null;

if ($action === 'edit' && $id) {
    $news = $dataProvider->getNewsById($id);
    if (!$news) {
        $error = 'Notícia não encontrada!';
        $action = 'list';
    }
}

/**
 * Funções de processamento
 */
function handleNewsCreate($data, $files, $dataProvider) {
    try {
        // Validar dados
        $required = ['titulo', 'categoria', 'resumo', 'conteudo'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                return ['success' => false, 'error' => 'Preencha todos os campos obrigatórios'];
            }
        }
        
        // Validar categoria
        $validCategories = ['geral', 'selecoes', 'jogos', 'estadios', 'analise', 'entrevista'];
        if (!in_array($data['categoria'], $validCategories)) {
            return ['success' => false, 'error' => 'Categoria inválida'];
        }
        
        // Gerar slug único
        $slug = $newsRepository->generateSlug($data['titulo']);
        
        // Processar upload da imagem
        $imagePath = '';
        if (isset($files['imagem']) && $files['imagem']['error'] === UPLOAD_ERR_OK) {
            $uploadResult = handleImageUpload($files['imagem']);
            if (!$uploadResult['success']) {
                return $uploadResult;
            }
            $imagePath = $uploadResult['path'];
        }
        
        // Preparar dados da notícia
        $newsData = [
            'slug' => $slug,
            'titulo' => $data['titulo'],
            'categoria' => $data['categoria'],
            'imagem' => $imagePath ?: 'default-news.jpg',
            'resumo' => $data['resumo'],
            'conteudo' => $data['conteudo'],
            'destaque' => isset($data['destaque']) ? true : false,
            'autor' => $_SESSION['admin_username'] ?? 'Admin',
            'tags' => $data['tags'] ?? ''
        ];
        
        $newId = $dataProvider->createNews($newsData);
        return $newId ? ['success' => true, 'id' => $newId] : ['success' => false, 'error' => 'Erro ao salvar notícia.'];
        
    } catch (Exception $e) {
        return ['success' => false, 'error' => 'Erro ao criar notícia: ' . $e->getMessage()];
    }
}

function handleNewsUpdate($id, $data, $files, $dataProvider) {
    try {
        if (!$id) {
            return ['success' => false, 'error' => 'ID da notícia não informado'];
        }
        
        // Validar dados
        $required = ['titulo', 'categoria', 'resumo', 'conteudo'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                return ['success' => false, 'error' => 'Preencha todos os campos obrigatórios'];
            }
        }
        
        // Validar categoria
        $validCategories = ['geral', 'selecoes', 'jogos', 'estadios', 'analise', 'entrevista'];
        if (!in_array($data['categoria'], $validCategories)) {
            return ['success' => false, 'error' => 'Categoria inválida'];
        }
        
        // Gerar slug se título mudou
        $currentNews = $dataProvider->getNewsById($id);
        $slug = ($currentNews && $currentNews['titulo'] === $data['titulo']) 
            ? $currentNews['slug'] // Manter slug existente se o título não mudou
            : generateSlug($data['titulo']);
        
        // Processar upload da imagem se fornecida
        $imagePath = null;
        if (isset($files['imagem']) && $files['imagem']['error'] === UPLOAD_ERR_OK) {
            $uploadResult = handleImageUpload($files['imagem']);
            if (!$uploadResult['success']) {
                return $uploadResult;
            }
            $imagePath = $uploadResult['path'];
        }
        
        // Preparar dados atualizados
        $newsData = [
            'slug' => $slug,
            'titulo' => $data['titulo'],
            'categoria' => $data['categoria'],
            'resumo' => $data['resumo'],
            'conteudo' => $data['conteudo'],
            'destaque' => isset($data['destaque']) ? true : false,
            'tags' => $data['tags'] ?? '',
            'data_atualizacao' => date('Y-m-d H:i:s')
        ];
        
        // Atualizar imagem se fornecida
        if ($imagePath) {
            $newsData['imagem'] = $imagePath;
        }
        
        $success = $dataProvider->updateNews($id, $newsData);
        return $success ? ['success' => true] : ['success' => false, 'error' => 'Erro ao atualizar notícia.'];
        
    } catch (Exception $e) {
        return ['success' => false, 'error' => 'Erro ao atualizar notícia: ' . $e->getMessage()];
    }
}

function handleNewsDelete($id, $dataProvider) {
    try {
        if (!$id) {
            return ['success' => false, 'error' => 'ID da notícia não informado'];
        }
        
        // Verificar se notícia existe
        $news = $dataProvider->getNewsById($id);
        if (!$news) {
            return ['success' => false, 'error' => 'Notícia não encontrada'];
        }
        
        $success = $dataProvider->deleteNews($id);
        return $success ? ['success' => true] : ['success' => false, 'error' => 'Erro ao excluir notícia.'];
        
    } catch (Exception $e) {
        return ['success' => false, 'error' => 'Erro ao excluir notícia: ' . $e->getMessage()];
    }
}

function handleToggleFeatured($id, $dataProvider) {
    try {
        if (!$id) {
            return ['success' => false, 'error' => 'ID da notícia não informado'];
        }
        
        $news = $dataProvider->getNewsById($id);
        if (!$news) {
            return ['success' => false, 'error' => 'Notícia não encontrada'];
        }
        
        // Alternar destaque (simulado)
        $newStatus = !$news['destaque'];
        $success = $dataProvider->toggleNewsFeatured($id);
        return $success ? ['success' => true, 'message' => 'Status de destaque atualizado.'] : ['success' => false, 'error' => 'Erro ao atualizar destaque.'];
        
    } catch (Exception $e) {
        return ['success' => false, 'error' => 'Erro ao atualizar notícia: ' . $e->getMessage()];
    }
}

function handleImageUpload($file) {
    try {
        // Validar tipo de arquivo
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $fileType = mime_content_type($file['tmp_name']);
        
        if (!in_array($fileType, $allowedTypes)) {
            return ['success' => false, 'error' => 'Tipo de arquivo não permitido. Use JPEG, PNG, GIF ou WebP.'];
        }
        
        // Validar tamanho (máximo 5MB)
        $maxSize = 5 * 1024 * 1024; // 5MB
        if ($file['size'] > $maxSize) {
            return ['success' => false, 'error' => 'O arquivo é muito grande. Tamanho máximo: 5MB'];
        }
        
        // Gerar nome único
        $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $fileName = 'news_' . time() . '_' . uniqid() . '.' . $extension;
        $uploadPath = '../uploads/news/' . $fileName;
        
        // Criar diretório se não existir
        $uploadDir = dirname($uploadPath);
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        
        // Mover arquivo
        if (!move_uploaded_file($file['tmp_name'], $uploadPath)) {
            return ['success' => false, 'error' => 'Erro ao fazer upload do arquivo'];
        }
        
        return ['success' => true, 'path' => 'uploads/news/' . $fileName];
        
    } catch (Exception $e) {
        return ['success' => false, 'error' => 'Erro no upload: ' . $e->getMessage()];
    }
}

function generateSlug($title) {
    $slug = strtolower($title);
    $slug = preg_replace('/[^a-z0-9]/', '-', $slug);
    $slug = preg_replace('/-+/', '-', $slug);
    $slug = trim($slug, '-');
    
    // Adicionar timestamp para garantir unicidade
    $slug .= '-' . time();
    
    return $slug;
}

function getNewsByCategory($news, $category) {
    $categoryNews = [];
    foreach ($news as $article) {
        if ($article['categoria'] === $category) {
            $categoryNews[] = $article;
        }
    }
    return $categoryNews;
}

function getCategoryStats($news) {
    $stats = [];
    $categories = ['geral', 'selecoes', 'jogos', 'estadios', 'analise', 'entrevista'];
    
    foreach ($categories as $category) {
        $stats[$category] = count(getNewsByCategory($news, $category));
    }
    
    return $stats;
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notícias - Mundial 2026 Admin</title>
    <link rel="stylesheet" href="assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- TinyMCE Editor -->
    <script src="https://cdn.tiny.cloud/tinymce/6/tinymce.min.js"></script>
</head>
<body>
    <!-- Sidebar -->
    <aside class="sidebar">
        <div class="sidebar-header">
            <div class="logo">
                <i class="fas fa-trophy"></i>
                <span>Mundial 2026</span>
            </div>
            <div class="admin-info">
                <i class="fas fa-user-shield"></i>
                <span>Admin</span>
            </div>
        </div>
        
        <nav class="sidebar-nav">
            <ul>
                <li>
                    <a href="index.php">
                        <i class="fas fa-tachometer-alt"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li>
                    <a href="matches.php">
                        <i class="fas fa-futbol"></i>
                        <span>Jogos</span>
                    </a>
                </li>
                <li>
                    <a href="live-matches.php">
                        <i class="fas fa-broadcast-tower"></i>
                        <span>Jogos Ao Vivo</span>
                    </a>
                </li>
                <li>
                    <a href="teams.php">
                        <i class="fas fa-flag"></i>
                        <span>Seleções</span>
                    </a>
                </li>
                <li>
                    <a href="players.php">
                        <i class="fas fa-users"></i>
                        <span>Jogadores</span>
                    </a>
                </li>
                <li>
                    <a href="groups.php">
                        <i class="fas fa-layer-group"></i>
                        <span>Grupos</span>
                    </a>
                </li>
                <li>
                    <a href="stadiums.php">
                        <i class="fas fa-stadium"></i>
                        <span>Estádios</span>
                    </a>
                </li>
                <li class="active">
                    <a href="news.php">
                        <i class="fas fa-newspaper"></i>
                        <span>Notícias</span>
                    </a>
                </li>
                <li>
                    <a href="ads.php">
                        <i class="fas fa-ad"></i>
                        <span>Publicidade</span>
                    </a>
                </li>
                <li>
                    <a href="users.php">
                        <i class="fas fa-user-cog"></i>
                        <span>Usuários</span>
                    </a>
                </li>
                <li>
                    <a href="settings.php">
                        <i class="fas fa-cog"></i>
                        <span>Configurações</span>
                    </a>
                </li>
            </ul>
        </nav>
        
        <div class="sidebar-footer">
            <a href="../logout.php" class="logout-btn">
                <i class="fas fa-sign-out-alt"></i>
                <span>Sair</span>
            </a>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="main-content">
        <!-- Header -->
        <header class="header">
            <div class="header-left">
                <button class="sidebar-toggle" id="sidebarToggle">
                    <i class="fas fa-bars"></i>
                </button>
                <h1 class="page-title">
                    <?php
                    switch ($action) {
                        case 'create':
                            echo 'Nova Notícia';
                            break;
                        case 'edit':
                            echo 'Editar Notícia';
                            break;
                        default:
                            echo 'Notícias';
                    }
                    ?>
                </h1>
            </div>
            <div class="header-right">
                <a href="news.php?action=create" class="btn btn-primary">
                    <i class="fas fa-plus"></i>
                    Nova Notícia
                </a>
            </div>
        </header>

        <!-- Content -->
        <div class="dashboard-content">
            <?php if ($message): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-triangle"></i>
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <?php if ($action === 'list'): ?>
                <!-- Estatísticas de Categorias -->
                <section class="category-stats-section">
                    <h2>Estatísticas por Categoria</h2>
                    <div class="stats-grid">
                        <?php $categoryStats = getCategoryStats($newsList); ?>
                        <?php foreach ($categoryStats as $category => $count): ?>
                            <div class="stat-card category-stat">
                                <div class="stat-icon">
                                    <i class="fas fa-newspaper"></i>
                                </div>
                                <div class="stat-content">
                                    <h3><?php echo $count; ?></h3>
                                    <p><?php echo ucfirst($category); ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </section>

                <!-- Lista de Notícias -->
                <section class="content-section">
                    <div class="section-header">
                        <h2>Lista de Notícias</h2>
                        <div class="section-actions">
                            <div class="search-box">
                                <input type="text" placeholder="Buscar notícias..." id="searchNews">
                                <i class="fas fa-search"></i>
                            </div>
                            <select class="filter-select" id="filterCategory">
                                <option value="">Todas as Categorias</option>
                                <option value="geral">Geral</option>
                                <option value="selecoes">Seleções</option>
                                <option value="jogos">Jogos</option>
                                <option value="estadios">Estádios</option>
                                <option value="analise">Análise</option>
                                <option value="entrevista">Entrevista</option>
                            </select>
                            <select class="filter-select" id="filterFeatured">
                                <option value="">Todas</option>
                                <option value="1">Apenas em Destaque</option>
                                <option value="0">Apenas Normais</option>
                            </select>
                        </div>
                    </div>

                    <div class="news-list">
                        <?php if (empty($newsList)): ?>
                            <div class="empty-state">
                                <i class="fas fa-newspaper"></i>
                                <p>Nenhuma notícia publicada</p>
                                <a href="news.php?action=create" class="btn btn-primary">
                                    <i class="fas fa-plus"></i> Publicar Primeira Notícia
                                </a>
                            </div>
                        <?php else: ?>
                            <?php foreach ($newsList as $article): ?>
                                <div class="news-item" data-category="<?php echo $article['categoria']; ?>" data-featured="<?php echo $article['destaque'] ? '1' : '0'; ?>">
                                    <div class="news-header">
                                        <div class="news-image">
                                            <?php if ($article['imagem']): ?>
                                                <img src="../<?php echo htmlspecialchars($article['imagem']); ?>" alt="<?php echo htmlspecialchars($article['titulo']); ?>">
                                            <?php else: ?>
                                                <i class="fas fa-newspaper"></i>
                                            <?php endif; ?>
                                        </div>
                                        <div class="news-info">
                                            <h3 class="news-title"><?php echo htmlspecialchars($article['titulo']); ?></h3>
                                            <div class="news-meta">
                                                <span class="category-badge category-<?php echo $article['categoria']; ?>">
                                                    <?php echo ucfirst($article['categoria']); ?>
                                                </span>
                                                <?php if ($article['destaque']): ?>
                                                    <span class="featured-badge">
                                                        <i class="fas fa-star"></i> Destaque
                                                    </span>
                                                <?php endif; ?>
                                                <span class="date"><?php echo date('d/m/Y H:i', strtotime($article['data'])); ?></span>
                                                <span class="author">por <?php echo htmlspecialchars($article['autor']); ?></span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="news-content">
                                        <p><?php echo nl2br(htmlspecialchars(substr($article['resumo'], 0, 200))); ?>...</p>
                                    </div>
                                    <div class="news-actions">
                                        <a href="news.php?action=edit&id=<?php echo $article['id']; ?>" class="btn btn-sm btn-primary" title="Editar">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="news.php?action=toggle-featured&id=<?php echo $article['id']; ?>" class="btn btn-sm <?php echo $article['destaque'] ? 'btn-warning' : 'btn-success'; ?>" title="<?php echo $article['destaque'] ? 'Remover Destaque' : 'Marcar como Destaque'; ?>">
                                            <i class="fas fa-star"></i>
                                        </a>
                                        <a href="news.php?action=delete&id=<?php echo $article['id']; ?>" class="btn btn-sm btn-danger" data-confirm="Tem certeza que deseja excluir esta notícia?" title="Excluir">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </section>

            <?php elseif ($action === 'create' || $action === 'edit'): ?>
                <!-- Formulário de Notícia -->
                <section class="content-section">
                    <div class="form-container">
                        <form method="POST" class="news-form" enctype="multipart/form-data">
                            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token'] ?? ''; ?>">
                            
                            <div class="form-grid">
                                <!-- Coluna Esquerda -->
                                <div class="form-column">
                                    <div class="form-group">
                                        <label for="titulo">Título *</label>
                                        <input type="text" id="titulo" name="titulo" value="<?php echo htmlspecialchars($news['titulo'] ?? ''); ?>" required>
                                    </div>

                                    <div class="form-group">
                                        <label for="categoria">Categoria *</label>
                                        <select name="categoria" id="categoria" required>
                                            <option value="">Selecione...</option>
                                            <option value="geral" <?php echo ($news['categoria'] ?? '') === 'geral' ? 'selected' : ''; ?>>Geral</option>
                                            <option value="selecoes" <?php echo ($news['categoria'] ?? '') === 'selecoes' ? 'selected' : ''; ?>>Seleções</option>
                                            <option value="jogos" <?php echo ($news['categoria'] ?? '') === 'jogos' ? 'selected' : ''; ?>>Jogos</option>
                                            <option value="estadios" <?php echo ($news['categoria'] ?? '') === 'estadios' ? 'selected' : ''; ?>>Estádios</option>
                                            <option value="analise" <?php echo ($news['categoria'] ?? '') === 'analise' ? 'selected' : ''; ?>>Análise</option>
                                            <option value="entrevista" <?php echo ($news['categoria'] ?? '') === 'entrevista' ? 'selected' : ''; ?>>Entrevista</option>
                                        </select>
                                    </div>

                                    <div class="form-group">
                                        <label for="resumo">Resumo *</label>
                                        <textarea id="resumo" name="resumo" rows="4" required><?php echo htmlspecialchars($news['resumo'] ?? ''); ?></textarea>
                                        <small class="form-help">Breve descrição que aparecerá na lista de notícias</small>
                                    </div>

                                    <div class="form-group">
                                        <label for="tags">Tags</label>
                                        <input type="text" id="tags" name="tags" value="<?php echo htmlspecialchars($news['tags'] ?? ''); ?>" placeholder="separadas por vírgula">
                                        <small class="form-help">Ex: brasil, argentina, mundial</small>
                                    </div>
                                </div>

                                <!-- Coluna Direita -->
                                <div class="form-column">
                                    <div class="form-group">
                                        <label for="imagem">Imagem Destaque</label>
                                        <input type="file" id="imagem" name="imagem" accept="image/*">
                                        <small class="form-help">Formatos: JPEG, PNG, GIF, WebP. Tamanho máximo: 5MB</small>
                                        <?php if ($news && $news['imagem']): ?>
                                            <div class="current-image">
                                                <img src="../<?php echo htmlspecialchars($news['imagem']); ?>" alt="Imagem atual" style="max-width: 200px; max-height: 150px; margin-top: 10px;">
                                                <p>Imagem atual</p>
                                            </div>
                                        <?php endif; ?>
                                    </div>

                                    <div class="form-group">
                                        <label class="checkbox-label">
                                            <input type="checkbox" name="destaque" value="1" <?php echo ($news['destaque'] ?? false) ? 'checked' : ''; ?>>
                                            <span class="checkmark"></span>
                                            Marcar como Destaque
                                        </label>
                                        <small class="form-help">Notícias em destaque aparecem na página inicial</small>
                                    </div>
                                </div>
                            </div>

                            <div class="form-group full-width">
                                <label for="conteudo">Conteúdo *</label>
                                <textarea id="conteudo" name="conteudo" class="rich-editor" required><?php echo htmlspecialchars($news['conteudo'] ?? ''); ?></textarea>
                            </div>

                            <div class="form-actions">
                                <a href="news.php" class="btn btn-secondary">
                                    <i class="fas fa-arrow-left"></i>
                                    Voltar
                                </a>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save"></i>
                                    <?php echo $action === 'create' ? 'Publicar Notícia' : 'Atualizar Notícia'; ?>
                                </button>
                            </div>
                        </form>
                    </div>
                </section>
            <?php endif; ?>
        </div>
    </main>

    <!-- Scripts -->
    <script src="assets/js/admin.js"></script>
    <script>
        // Inicializar TinyMCE
        tinymce.init({
            selector: '.rich-editor',
            height: 400,
            plugins: [
                'advlist autolink lists link image charmap print preview anchor',
                'searchreplace visualblocks code fullscreen',
                'insertdatetime media table paste code help wordcount'
            ],
            toolbar: 'undo redo | formatselect | bold italic backcolor | \
                        alignleft aligncenter alignright alignjustify | \
                        bullist numlist outdent indent | removeformat | help',
            content_style: 'body { font-family:Inter,sans-serif; font-size:14px; }',
            branding: false,
            menubar: false,
            statusbar: true,
            language: 'pt_BR'
        });

        // Busca de notícias
        const searchNewsInput = document.getElementById('searchNews');
        if (searchNewsInput) {
        searchNewsInput.addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase();
            const items = document.querySelectorAll('.news-item');
            
            items.forEach(item => {
                const text = item.textContent.toLowerCase();
                item.style.display = text.includes(searchTerm) ? '' : 'none';
            });
        });
        }

        // Filtro por categoria
        const filterCategorySelect = document.getElementById('filterCategory');
        if (filterCategorySelect) {
        filterCategorySelect.addEventListener('change', function() {
            const filterValue = this.value;
            const items = document.querySelectorAll('.news-item');
            
            items.forEach(item => {
                if (filterValue === '') {
                    item.style.display = '';
                } else {
                    const itemCategory = item.dataset.category;
                    item.style.display = itemCategory === filterValue ? '' : 'none';
                }
            });
        });
        }

        // Filtro por destaque
        const filterFeaturedSelect = document.getElementById('filterFeatured');
        if (filterFeaturedSelect) {
        filterFeaturedSelect.addEventListener('change', function() {
            const filterValue = this.value;
            const items = document.querySelectorAll('.news-item');
            
            items.forEach(item => {
                if (filterValue === '') {
                    item.style.display = '';
                } else {
                    const itemFeatured = item.dataset.featured;
                    item.style.display = itemFeatured === filterValue ? '' : 'none';
                }
            });
        });
        }

        // Toggle sidebar
        const sidebarToggle = document.getElementById('sidebarToggle');
        if (sidebarToggle) {
        sidebarToggle.addEventListener('click', function() {
            document.querySelector('.sidebar').classList.toggle('collapsed');
        });
        }
    </script>

    <!-- Estilos adicionais para esta página -->
    <style>
        .category-stats-section {
            margin-bottom: 30px;
        }

        .category-stats-section h2 {
            font-size: 20px;
            font-weight: 600;
            margin-bottom: 20px;
            color: var(--text-primary);
        }

        .category-stat .stat-content p {
            text-transform: uppercase;
            font-size: 12px;
            margin-top: 4px;
        }

        .news-list {
            display: grid;
            gap: 25px;
        }

        .news-item {
            background: var(--bg-primary);
            border-radius: var(--radius-lg);
            padding: 25px;
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--border-light);
            transition: var(--transition);
        }

        .news-item:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }

        .news-header {
            display: flex;
            gap: 20px;
            margin-bottom: 20px;
        }

        .news-image {
            width: 120px;
            height: 80px;
            border-radius: var(--radius-md);
            overflow: hidden;
            background: var(--bg-secondary);
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .news-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .news-image i {
            font-size: 24px;
            color: var(--text-secondary);
        }

        .news-info {
            flex: 1;
        }

        .news-title {
            font-size: 18px;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 10px;
            line-height: 1.3;
        }

        .news-meta {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        .category-badge {
            padding: 4px 8px;
            border-radius: var(--radius-sm);
            font-size: 11px;
            font-weight: 500;
            text-transform: uppercase;
        }

        .category-geral { background: var(--bg-secondary); color: var(--text-secondary); }
        .category-selecoes { background: rgba(52, 152, 219, 0.1); color: var(--secondary-color); }
        .category-jogos { background: rgba(39, 174, 96, 0.1); color: var(--success-color); }
        .category-estadios { background: rgba(142, 68, 173, 0.1); color: var(--info-color); }
        .category-analise { background: rgba(243, 156, 18, 0.1); color: var(--warning-color); }
        .category-entrevista { background: rgba(231, 76, 60, 0.1); color: var(--danger-color); }

        .featured-badge {
            background: rgba(243, 156, 18, 0.1);
            color: var(--warning-color);
            padding: 4px 8px;
            border-radius: var(--radius-sm);
            font-size: 11px;
            font-weight: 500;
        }

        .date, .author {
            font-size: 12px;
            color: var(--text-secondary);
        }

        .news-content {
            margin-bottom: 20px;
        }

        .news-content p {
            line-height: 1.5;
            color: var(--text-primary);
            margin: 0;
        }

        .news-actions {
            display: flex;
            gap: 8px;
            justify-content: flex-end;
        }

        .form-container {
            max-width: 1000px;
        }

        .news-form .form-group {
            margin-bottom: 20px;
        }

        .news-form label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--text-primary);
        }

        .news-form input,
        .news-form select,
        .news-form textarea {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid var(--border-color);
            border-radius: var(--radius-md);
            font-size: 14px;
        }

        .news-form textarea {
            resize: vertical;
        }

        .news-form input:focus,
        .news-form select:focus,
        .news-form textarea:focus {
            outline: none;
            border-color: var(--secondary-color);
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
        }

        .form-help {
            display: block;
            margin-top: 5px;
            font-size: 12px;
            color: var(--text-secondary);
        }

        .checkbox-label {
            display: flex;
            align-items: center;
            gap: 10px;
            cursor: pointer;
            font-weight: 500;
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

        .full-width {
            grid-column: 1 / -1;
        }

        .current-image {
            margin-top: 10px;
            text-align: center;
        }

        .current-image img {
            border: 1px solid var(--border-light);
            border-radius: var(--radius-md);
        }

        .current-image p {
            margin: 5px 0 0 0;
            font-size: 12px;
            color: var(--text-secondary);
        }

        @media (max-width: 768px) {
            .news-header {
                flex-direction: column;
                gap: 15px;
            }
            
            .news-image {
                width: 100%;
                height: 120px;
            }
            
            .news-meta {
                flex-direction: column;
                align-items: flex-start;
                gap: 8px;
            }
            
            .news-actions {
                justify-content: center;
            }
        }
    </style>
</body>
</html>
