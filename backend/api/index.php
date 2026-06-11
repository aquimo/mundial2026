<?php
/**
 * API Gateway - Mundial 2026
 * Sistema com dados internos (JSON) - Sem APIs externas
 */

require_once __DIR__ . '/../models/DataProvider.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/router.php';
require_once __DIR__ . '/../controllers/AuthController.php';
require_once __DIR__ . '/../controllers/FavoritesController.php';
require_once __DIR__ . '/../controllers/AdminController.php';

// Habilitar CORS
enableCors();

// Conexão com banco
$database = new Database();
$db = $database->connect();

// Criar controllers
$authController = new AuthController($db);
$favoritesController = new FavoritesController($db);
$adminController = new AdminController($db);
$dataProvider = new DataProvider();

// Criar router
$router = new Router();

// Definir rotas da API
$router->get('/', function() {
    jsonResponse([
        'message' => 'Mundial 2026 API',
        'version' => '1.0.0',
        'status' => 'online',
        'data_source' => 'MySQL',
        'endpoints' => [
            'GET /api/matches/live' => 'Jogos ao vivo (dados internos)',
            'GET /api/matches/today' => 'Jogos do dia (dados internos)',
            'GET /api/standings' => 'Classificação por grupos (calculada)',
            'GET /api/teams' => 'Times participantes (dados internos)',
            'GET /api/players/{id}' => 'Jogadores do time (dados internos)',
            'POST /api/auth/register' => 'Registrar usuário',
            'POST /api/auth/login' => 'Login',
            'POST /api/auth/logout' => 'Logout',
            'GET /api/auth/me' => 'Usuário atual',
            'GET /api/favorites' => 'Times favoritos',
            'POST /api/favorites/add' => 'Adicionar favorito',
            'DELETE /api/favorites/remove/{teamId}' => 'Remover favorito',
            'GET /api/admin/stats' => 'Estatísticas do sistema',
            'GET /api/admin/users' => 'Lista de usuários',
            'GET /api/admin/users/{id}' => 'Detalhes do usuário',
            'DELETE /api/admin/users/{id}' => 'Excluir usuário',
            'GET /api/admin/logs' => 'Logs do sistema',
            'POST /api/admin/cache/clear' => 'Limpar cache',
            'POST /api/admin/backup' => 'Backup do banco',
            'GET /api/admin/config' => 'Configurações do sistema'
        ]
    ]);
});

// Rotas para jogos (dados internos)
$router->get('/matches/live', function() {
    try {
        $matches = $GLOBALS['dataProvider']->getLiveMatches();
        jsonResponse(['success' => true, 'matches' => $matches]);
    } catch (Exception $e) {
        jsonResponse(['error' => 'Erro ao buscar jogos ao vivo: ' . $e->getMessage()], 500);
    }
});

$router->get('/matches/today', function() {
    try {
        $matches = $GLOBALS['dataProvider']->getTodayMatches();
        jsonResponse(['success' => true, 'matches' => $matches]);
    } catch (Exception $e) {
        jsonResponse(['error' => 'Erro ao buscar jogos de hoje: ' . $e->getMessage()], 500);
    }
});

// Rotas para classificação (calculada internamente)
$router->get('/standings', function() {
    try {
        $standings = $GLOBALS['dataProvider']->getAllStandings();
        jsonResponse([
            'success' => true,
            'format' => [
                'teams' => TournamentConfig::TOTAL_TEAMS,
                'groups' => TournamentConfig::GROUP_COUNT,
                'teams_per_group' => TournamentConfig::TEAMS_PER_GROUP,
                'direct_qualifiers' => 24,
                'best_third_qualifiers' => TournamentConfig::BEST_THIRD_PLACED_QUALIFIERS,
                'knockout_qualifiers' => TournamentConfig::TOTAL_KNOCKOUT_QUALIFIERS,
                'first_knockout_phase' => 'round_of_32',
            ],
            'groups' => $standings,
            'best_thirds' => $GLOBALS['dataProvider']->getBestThirdPlacedTeams(),
        ]);
    } catch (Exception $e) {
        jsonResponse(['error' => 'Erro ao buscar classificações: ' . $e->getMessage()], 500);
    }
});

$router->get('/standings/best-thirds', function() {
    try {
        jsonResponse(['success' => true, 'teams' => $GLOBALS['dataProvider']->getBestThirdPlacedTeams()]);
    } catch (Exception $e) {
        jsonResponse(['error' => 'Erro ao buscar terceiros colocados: ' . $e->getMessage()], 500);
    }
});

$router->get('/knockout/round-of-32', function() {
    try {
        jsonResponse(['success' => true, 'matches' => $GLOBALS['dataProvider']->generateRoundOf32Bracket()]);
    } catch (Exception $e) {
        jsonResponse(['error' => 'Erro ao gerar 16-avos: ' . $e->getMessage()], 500);
    }
});

// Rotas para times (dados internos)
$router->get('/teams', function() {
    try {
        $teams = $GLOBALS['dataProvider']->getTeams();
        jsonResponse(['success' => true, 'teams' => $teams]);
    } catch (Exception $e) {
        jsonResponse(['error' => 'Erro ao buscar seleções: ' . $e->getMessage()], 500);
    }
});

// Rotas para jogadores (dados internos)
$router->get('/players/{id}', function($id) {
    try {
        $players = $GLOBALS['dataProvider']->getPlayersByTeam($id);
        jsonResponse(['success' => true, 'players' => $players]);
    } catch (Exception $e) {
        jsonResponse(['error' => 'Erro ao buscar jogadores: ' . $e->getMessage()], 500);
    }
});

// Rotas de cache (desativado para dados internos)
$router->get('/cache/stats', function() {
    jsonResponse([
        'message' => 'Cache desativado',
        'note' => 'Sistema agora usa dados internos JSON'
    ]);
});

$router->post('/cache/clear/standings', function() {
    jsonResponse([
        'message' => 'Cache desativado',
        'note' => 'Sistema agora usa dados internos JSON'
    ]);
});

// Rota de teste de banco
$router->get('/test/db', function() {
    $db = new Database();
    $db->createDatabase();
    jsonResponse(['message' => 'Banco de dados configurado com sucesso!']);
});

// Rota de teste do sistema
$router->get('/test/system', function() {
    $results = [
        'database' => 'configured',
        'data_source' => 'internal_json',
        'cache' => 'disabled',
        'apis' => 'removed'
    ];
    
    jsonResponse(['system' => $results]);
});

// Rotas de autenticação
$router->post('/auth/register', function() {
    try {
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!$input || !isset($input['username']) || !isset($input['email']) || !isset($input['password'])) {
            jsonResponse(['error' => 'Dados incompletos'], 400);
        }
        
        $result = $GLOBALS['authController']->register($input['username'], $input['email'], $input['password']);
        jsonResponse($result, $result['success'] ? 201 : 400);
        
    } catch (Exception $e) {
        jsonResponse(['error' => 'Erro no registro: ' . $e->getMessage()], 500);
    }
});

$router->post('/auth/login', function() {
    try {
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!$input || !isset($input['username']) || !isset($input['password'])) {
            jsonResponse(['error' => 'Usuário e senha são obrigatórios'], 400);
        }
        
        $result = $GLOBALS['authController']->login($input['username'], $input['password']);
        jsonResponse($result, $result['success'] ? 200 : 401);
        
    } catch (Exception $e) {
        jsonResponse(['error' => 'Erro no login: ' . $e->getMessage()], 500);
    }
});

$router->post('/auth/logout', function() {
    try {
        $result = $GLOBALS['authController']->logout();
        jsonResponse($result);
    } catch (Exception $e) {
        jsonResponse(['error' => 'Erro no logout: ' . $e->getMessage()], 500);
    }
});

$router->get('/auth/me', function() {
    try {
        if (!$GLOBALS['authController']->validateSession()) {
            jsonResponse(['error' => 'Não autorizado'], 401);
        }
        
        $user = $GLOBALS['authController']->getCurrentUser();
        if ($user) {
            jsonResponse(['success' => true, 'user' => $user]);
        } else {
            jsonResponse(['error' => 'Usuário não encontrado'], 404);
        }
        
    } catch (Exception $e) {
        jsonResponse(['error' => 'Erro ao obter usuário: ' . $e->getMessage()], 500);
    }
});

// Rotas de favoritos
$router->get('/favorites', function() {
    try {
        if (!$GLOBALS['authController']->validateSession()) {
            jsonResponse(['error' => 'Não autorizado'], 401);
        }
        
        $user = $GLOBALS['authController']->getCurrentUser();
        $result = $GLOBALS['favoritesController']->getFavoritesWithDetails($user['id']);
        jsonResponse($result);
        
    } catch (Exception $e) {
        jsonResponse(['error' => 'Erro ao carregar favoritos: ' . $e->getMessage()], 500);
    }
});

$router->post('/favorites/add', function() {
    try {
        if (!$GLOBALS['authController']->validateSession()) {
            jsonResponse(['error' => 'Não autorizado'], 401);
        }
        
        $input = json_decode(file_get_contents('php://input'), true);
        
        if (!$input || !isset($input['teamId']) || !isset($input['teamName'])) {
            jsonResponse(['error' => 'Dados do time são obrigatórios'], 400);
        }
        
        $user = $GLOBALS['authController']->getCurrentUser();
        $result = $GLOBALS['favoritesController']->addFavorite($user['id'], $input['teamId'], $input['teamName']);
        jsonResponse($result, $result['success'] ? 201 : 400);
        
    } catch (Exception $e) {
        jsonResponse(['error' => 'Erro ao adicionar favorito: ' . $e->getMessage()], 500);
    }
});

$router->delete('/favorites/remove/{teamId}', function($teamId) {
    try {
        if (!$GLOBALS['authController']->validateSession()) {
            jsonResponse(['error' => 'Não autorizado'], 401);
        }
        
        $user = $GLOBALS['authController']->getCurrentUser();
        $result = $GLOBALS['favoritesController']->removeFavorite($user['id'], $teamId);
        jsonResponse($result, $result['success'] ? 200 : 400);
        
    } catch (Exception $e) {
        jsonResponse(['error' => 'Erro ao remover favorito: ' . $e->getMessage()], 500);
    }
});

// Rotas admin
$router->get('/admin/stats', function() {
    try {
        if (!$GLOBALS['authController']->validateSession()) {
            jsonResponse(['error' => 'Não autorizado'], 401);
        }
        
        $user = $GLOBALS['authController']->getCurrentUser();
        if (!$GLOBALS['adminController']->isAdmin($user['id'])) {
            jsonResponse(['error' => 'Acesso negado'], 403);
        }
        
        $result = $GLOBALS['adminController']->getSystemStats();
        jsonResponse($result);
        
    } catch (Exception $e) {
        jsonResponse(['error' => 'Erro ao carregar estatísticas: ' . $e->getMessage()], 500);
    }
});

$router->get('/admin/users', function() {
    try {
        if (!$GLOBALS['authController']->validateSession()) {
            jsonResponse(['error' => 'Não autorizado'], 401);
        }
        
        $user = $GLOBALS['authController']->getCurrentUser();
        if (!$GLOBALS['adminController']->isAdmin($user['id'])) {
            jsonResponse(['error' => 'Acesso negado'], 403);
        }
        
        $page = $_GET['page'] ?? 1;
        $limit = $_GET['limit'] ?? 20;
        
        $result = $GLOBALS['adminController']->getUsers($page, $limit);
        jsonResponse($result);
        
    } catch (Exception $e) {
        jsonResponse(['error' => 'Erro ao listar usuários: ' . $e->getMessage()], 500);
    }
});

$router->get('/admin/users/{id}', function($id) {
    try {
        if (!$GLOBALS['authController']->validateSession()) {
            jsonResponse(['error' => 'Não autorizado'], 401);
        }
        
        $user = $GLOBALS['authController']->getCurrentUser();
        if (!$GLOBALS['adminController']->isAdmin($user['id'])) {
            jsonResponse(['error' => 'Acesso negado'], 403);
        }
        
        $result = $GLOBALS['adminController']->getUserDetails($id);
        jsonResponse($result);
        
    } catch (Exception $e) {
        jsonResponse(['error' => 'Erro ao obter detalhes do usuário: ' . $e->getMessage()], 500);
    }
});

$router->delete('/admin/users/{id}', function($id) {
    try {
        if (!$GLOBALS['authController']->validateSession()) {
            jsonResponse(['error' => 'Não autorizado'], 401);
        }
        
        $user = $GLOBALS['authController']->getCurrentUser();
        if (!$GLOBALS['adminController']->isAdmin($user['id'])) {
            jsonResponse(['error' => 'Acesso negado'], 403);
        }
        
        $result = $GLOBALS['adminController']->deleteUser($id);
        jsonResponse($result, $result['success'] ? 200 : 400);
        
    } catch (Exception $e) {
        jsonResponse(['error' => 'Erro ao excluir usuário: ' . $e->getMessage()], 500);
    }
});

$router->get('/admin/logs', function() {
    try {
        if (!$GLOBALS['authController']->validateSession()) {
            jsonResponse(['error' => 'Não autorizado'], 401);
        }
        
        $user = $GLOBALS['authController']->getCurrentUser();
        if (!$GLOBALS['adminController']->isAdmin($user['id'])) {
            jsonResponse(['error' => 'Acesso negado'], 403);
        }
        
        $limit = $_GET['limit'] ?? 100;
        $result = $GLOBALS['adminController']->getSystemLogs($limit);
        jsonResponse($result);
        
    } catch (Exception $e) {
        jsonResponse(['error' => 'Erro ao carregar logs: ' . $e->getMessage()], 500);
    }
});

$router->post('/admin/cache/clear', function() {
    try {
        if (!$GLOBALS['authController']->validateSession()) {
            jsonResponse(['error' => 'Não autorizado'], 401);
        }
        
        $user = $GLOBALS['authController']->getCurrentUser();
        if (!$GLOBALS['adminController']->isAdmin($user['id'])) {
            jsonResponse(['error' => 'Acesso negado'], 403);
        }
        
        $result = $GLOBALS['adminController']->clearCache();
        jsonResponse($result);
        
    } catch (Exception $e) {
        jsonResponse(['error' => 'Erro ao limpar cache: ' . $e->getMessage()], 500);
    }
});

$router->post('/admin/backup', function() {
    try {
        if (!$GLOBALS['authController']->validateSession()) {
            jsonResponse(['error' => 'Não autorizado'], 401);
        }
        
        $user = $GLOBALS['authController']->getCurrentUser();
        if (!$GLOBALS['adminController']->isAdmin($user['id'])) {
            jsonResponse(['error' => 'Acesso negado'], 403);
        }
        
        $result = $GLOBALS['adminController']->backupDatabase();
        jsonResponse($result);
        
    } catch (Exception $e) {
        jsonResponse(['error' => 'Erro ao criar backup: ' . $e->getMessage()], 500);
    }
});

$router->get('/admin/config', function() {
    try {
        if (!$GLOBALS['authController']->validateSession()) {
            jsonResponse(['error' => 'Não autorizado'], 401);
        }
        
        $user = $GLOBALS['authController']->getCurrentUser();
        if (!$GLOBALS['adminController']->isAdmin($user['id'])) {
            jsonResponse(['error' => 'Acesso negado'], 403);
        }
        
        $result = $GLOBALS['adminController']->getSystemConfig();
        jsonResponse($result);
        
    } catch (Exception $e) {
        jsonResponse(['error' => 'Erro ao carregar configuração: ' . $e->getMessage()], 500);
    }
});

// Despachar requisição
$router->dispatch();
