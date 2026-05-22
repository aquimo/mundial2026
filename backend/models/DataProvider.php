<?php
/**
 * Data Provider - Mundial 2026
 * Sistema HÍBRIDO: MySQL (principal) ou JSON (fallback)
 * Centraliza toda leitura de dados com decisão dinâmica
 * Integrado com MatchEngine, TimelineEngine e StandingsEngine
 * 
 * ETAPA 8: MySQL agora é a fonte principal de dados
 */

require_once __DIR__ . '/MatchEngine.php';
require_once __DIR__ . '/TimelineEngine.php';
require_once __DIR__ . '/StandingsEngine.php';

// Carregar providers e repositories
require_once __DIR__ . '/../providers/JsonProvider.php';
require_once __DIR__ . '/../repositories/TeamRepository.php';
require_once __DIR__ . '/../repositories/PlayerRepository.php';
require_once __DIR__ . '/../repositories/MatchRepository.php';
require_once __DIR__ . '/../repositories/GroupRepository.php';
require_once __DIR__ . '/../repositories/StadiumRepository.php';
require_once __DIR__ . '/../repositories/NewsRepository.php';

class DataProvider {
    private $jsonProvider;
    private $useDatabase;
    
    // Repositories (para quando USE_DATABASE=true)
    private $teamRepository;
    private $playerRepository;
    private $matchRepository;
    private $groupRepository;
    private $stadiumRepository;
    private $newsRepository;
    
    public function __construct() {
        // Carregar configuração do ambiente
        $this->loadEnvironment();
        
        // Inicializar provider JSON (sempre disponível)
        $this->jsonProvider = new JsonProvider();
        
        // Inicializar repositories se usar banco de dados
        if ($this->useDatabase) {
            $this->initializeRepositories();
        }
    }
    
    /**
     * Carregar variáveis de ambiente
     */
    private function loadEnvironment() {
        $envFile = __DIR__ . '/../../.env';
        
        if (file_exists($envFile)) {
            $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            
            foreach ($lines as $line) {
                if (strpos($line, '#') === 0) {
                    continue; // Ignorar comentários
                }
                
                if (strpos($line, '=') !== false) {
                    list($key, $value) = explode('=', $line, 2);
                    $key = trim($key);
                    $value = trim($value);
                    
                    // Remover aspas se existirem
                    $value = trim($value, '"\'');
                    
                    if ($key === 'USE_DATABASE') {
                        $this->useDatabase = strtolower($value) === 'true';
                    }
                    
                    // Definir como variável de ambiente
                    putenv("{$key}={$value}");
                    $_ENV[$key] = $value;
                }
            }
        } else {
            // Padrão: usar JSON
            $this->useDatabase = false;
        }
    }
    
    /**
     * Inicializar repositories do MySQL
     */
    private function initializeRepositories() {
        $this->teamRepository = new TeamRepository();
        $this->playerRepository = new PlayerRepository();
        $this->matchRepository = new MatchRepository();
        $this->groupRepository = new GroupRepository();
        $this->stadiumRepository = new StadiumRepository();
        $this->newsRepository = new NewsRepository();
    }
    
    /**
     * Ler arquivo JSON de forma segura
     */
    private function readJsonFile($filename) {
        $filePath = $this->dataPath . '/' . $filename;
        
        if (!file_exists($filePath)) {
            throw new Exception("Arquivo não encontrado: {$filename}");
        }
        
        $content = file_get_contents($filePath);
        if ($content === false) {
            throw new Exception("Erro ao ler arquivo: {$filename}");
        }
        
        $data = json_decode($content, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception("JSON inválido em {$filename}: " . json_last_error_msg());
        }
        
        return $data;
    }
    
    /**
     * Obter todas as seleções (SISTEMA HÍBRIDO)
     */
    public function getTeams() {
        try {
            if ($this->useDatabase) {
                return $this->teamRepository->allWithGroup();
            } else {
                return $this->jsonProvider->getTeams();
            }
        } catch (Exception $e) {
            error_log("Erro ao carregar seleções: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Obter seleção por ID (SISTEMA HÍBRIDO)
     */
    public function getTeamById($id) {
        try {
            if ($this->useDatabase) {
                return $this->teamRepository->findWithPlayers($id);
            } else {
                return $this->jsonProvider->getTeamById($id);
            }
        } catch (Exception $e) {
            error_log("Erro ao obter seleção: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Obter todos os jogadores (SISTEMA HÍBRIDO)
     */
    public function getPlayers() {
        try {
            if ($this->useDatabase) {
                return $this->playerRepository->allWithTeam();
            } else {
                return $this->jsonProvider->getPlayers();
            }
        } catch (Exception $e) {
            error_log("Erro ao carregar jogadores: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Obter jogadores por seleção
     */
    public function getPlayersByTeam($teamId) {
        $players = $this->getPlayers();
        $teamPlayers = [];
        
        foreach ($players as $player) {
            if ($player['selecao_id'] == $teamId) {
                $teamPlayers[] = $player;
            }
        }
        
        return $teamPlayers;
    }
    
    /**
     * Obter jogador por ID
     */
    public function getPlayerById($id) {
        $players = $this->getPlayers();
        
        foreach ($players as $player) {
            if ($player['id'] == $id) {
                return $player;
            }
        }
        
        return null;
    }
    
    /**
     * Obter todos os jogos (SISTEMA HÍBRIDO)
     */
    public function getMatches() {
        try {
            if ($this->useDatabase) {
                return $this->matchRepository->allWithDetails();
            } else {
                return $this->jsonProvider->getMatches();
            }
        } catch (Exception $e) {
            error_log("Erro ao carregar jogos: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Obter jogos por status
     */
    public function getMatchesByStatus($status) {
        $matches = $this->getMatches();
        $filteredMatches = [];
        
        foreach ($matches as $match) {
            if ($match['status'] === $status) {
                $filteredMatches[] = $match;
            }
        }
        
        return $filteredMatches;
    }
    
    /**
     * Obter jogos por data
     */
    public function getMatchesByDate($date) {
        $matches = $this->getMatches();
        $filteredMatches = [];
        
        foreach ($matches as $match) {
            if ($match['data'] === $date) {
                $filteredMatches[] = $match;
            }
        }
        
        return $filteredMatches;
    }
    
    /**
     * Obter jogos por seleção
     */
    public function getMatchesByTeam($teamId) {
        $matches = $this->getMatches();
        $teamMatches = [];
        
        foreach ($matches as $match) {
            if ($match['equipa_casa'] == $teamId || $match['equipa_fora'] == $teamId) {
                $teamMatches[] = $match;
            }
        }
        
        return $teamMatches;
    }
    
    /**
     * Obter jogo por ID
     */
    public function getMatchById($id) {
        $matches = $this->getMatches();
        
        foreach ($matches as $match) {
            if ($match['id'] == $id) {
                return $match;
            }
        }
        
        return null;
    }
    
    /**
     * Obter todos os grupos
     */
    public function getGroups() {
        try {
            $data = $this->readJsonFile('groups.json');
            return $data['groups'] ?? [];
        } catch (Exception $e) {
            error_log("Erro ao carregar grupos: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Obter grupo por letra
     */
    public function getGroupByLetter($letter) {
        $groups = $this->getGroups();
        
        foreach ($groups as $group) {
            if ($group['grupo'] === $letter) {
                return $group;
            }
        }
        
        return null;
    }
    
    /**
     * Obter tabela de um grupo
     */
    public function getGroupTable($letter) {
        $group = $this->getGroupByLetter($letter);
        return $group ? $group['tabela'] : [];
    }
    
    /**
     * Obter todas as notícias (SISTEMA HÍBRIDO)
     */
    public function getNews() {
        try {
            if ($this->useDatabase) {
                return $this->newsRepository->allOrdered();
            } else {
                return $this->jsonProvider->getNews();
            }
        } catch (Exception $e) {
            error_log("Erro ao carregar notícias: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Obter notícias por categoria
     */
    public function getNewsByCategory($category) {
        $news = $this->getNews();
        $filteredNews = [];
        
        foreach ($news as $article) {
            if ($article['categoria'] === $category) {
                $filteredNews[] = $article;
            }
        }
        
        return $filteredNews;
    }
    
    /**
     * Obter notícias em destaque
     */
    public function getFeaturedNews() {
        $news = $this->getNews();
        $featuredNews = [];
        
        foreach ($news as $article) {
            if ($article['destaque']) {
                $featuredNews[] = $article;
            }
        }
        
        return $featuredNews;
    }
    
    /**
     * Obter notícia por ID
     */
    public function getNewsById($id) {
        $news = $this->getNews();
        
        foreach ($news as $article) {
            if ($article['id'] == $id) {
                return $article;
            }
        }
        
        return null;
    }
    
    /**
     * Obter todos os estádios (SISTEMA HÍBRIDO)
     */
    public function getStadiums() {
        try {
            if ($this->useDatabase) {
                return $this->stadiumRepository->allWithMatchCount();
            } else {
                return $this->jsonProvider->getStadiums();
            }
        } catch (Exception $e) {
            error_log("Erro ao carregar estádios: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Obter estádio por ID
     */
    public function getStadiumById($id) {
        $stadiums = $this->getStadiums();
        
        foreach ($stadiums as $stadium) {
            if ($stadium['id'] == $id) {
                return $stadium;
            }
        }
        
        return null;
    }
    
    /**
     * Obter jogos em um estádio
     */
    public function getMatchesByStadium($stadiumId) {
        $stadium = $this->getStadiumById($stadiumId);
        if (!$stadium) {
            return [];
        }
        
        $matches = [];
        foreach ($stadium['jogos_ids'] as $matchId) {
            $match = $this->getMatchById($matchId);
            if ($match) {
                $matches[] = $match;
            }
        }
        
        return $matches;
    }
    
    /**
     * Obter status detalhado do jogo usando MatchEngine
     */
    public function getMatchStatus($match) {
        return MatchEngine::getMatchStatus($match);
    }
    
    /**
     * Obter status simplificado para compatibilidade
     */
    public function getMatchStatusSimple($match) {
        $status = $this->getMatchStatus($match);
        return $status['status'];
    }
    
    /**
     * Obter jogos ao vivo (SISTEMA HÍBRIDO)
     */
    public function getLiveMatches() {
        try {
            if ($this->useDatabase) {
                return $this->matchRepository->getLiveMatches();
            } else {
                return $this->jsonProvider->getLiveMatches();
            }
        } catch (Exception $e) {
            error_log("Erro ao obter jogos ao vivo: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Obter jogos do dia (SISTEMA HÍBRIDO)
     */
    public function getTodayMatches() {
        try {
            if ($this->useDatabase) {
                return $this->matchRepository->getTodayMatches();
            } else {
                return $this->jsonProvider->getTodayMatches();
            }
        } catch (Exception $e) {
            error_log("Erro ao obter jogos de hoje: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Obter jogos próximos (próximos 7 dias)
     */
    public function getUpcomingMatches() {
        $matches = $this->getMatches();
        $upcomingMatches = [];
        $today = new DateTime();
        $nextWeek = new DateTime('+7 days');
        
        foreach ($matches as $match) {
            $matchDate = new DateTime($match['data']);
            
            if ($matchDate >= $today && $matchDate <= $nextWeek) {
                $upcomingMatches[] = $match;
            }
        }
        
        return $upcomingMatches;
    }
    
    /**
     * Obter jogos terminados
     */
    public function getFinishedMatches() {
        $matches = $this->getMatches();
        $finishedMatches = [];
        
        foreach ($matches as $match) {
            if ($this->getMatchStatus($match) === 'terminado') {
                $match['status'] = 'terminado';
                $finishedMatches[] = $match;
            }
        }
        
        return $finishedMatches;
    }
    
    /**
     * Calcular classificação avançada (SISTEMA HÍBRIDO)
     */
    public function calculateGroupStandings($groupLetter) {
        try {
            if ($this->useDatabase) {
                return $this->groupRepository->getStandingsByLetter($groupLetter);
            } else {
                return $this->jsonProvider->calculateGroupStandings($groupLetter);
            }
        } catch (Exception $e) {
            error_log("Erro ao calcular classificação: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Obter estatísticas do grupo
     */
    public function getGroupStats($groupLetter) {
        $standings = $this->calculateGroupStandings($groupLetter);
        return StandingsEngine::getGroupStats($standings);
    }
    
    /**
     * Simular resultado futuro
     */
    public function simulateResult($groupLetter, $homeTeamId, $awayTeamId, $homeGoals, $awayGoals) {
        $currentStandings = $this->calculateGroupStandings($groupLetter);
        return StandingsEngine::simulateResult($currentStandings, $homeTeamId, $awayTeamId, $homeGoals, $awayGoals);
    }
    
    /**
     * Obter head-to-head entre times
     */
    public function getHeadToHead($team1Id, $team2Id) {
        $matches = $this->getMatches();
        return StandingsEngine::getHeadToHead($team1Id, $team2Id, $matches);
    }
    
    /**
     * Obter timeline formatada de um jogo
     */
    public function getMatchTimeline($matchId) {
        $match = $this->getMatchById($matchId);
        if (!$match || empty($match['eventos'])) {
            return [];
        }
        
        // Converter eventos antigos para novo formato
        $formattedEvents = [];
        foreach ($match['eventos'] as $event) {
            $formattedEvents[] = TimelineEngine::createEvent(
                $event['minuto'],
                $event['tipo'],
                $event['jogador'],
                $event['equipa'],
                $event
            );
        }
        
        return TimelineEngine::sortEvents($formattedEvents);
    }
    
    /**
     * Obter estatísticas da timeline
     */
    public function getTimelineStats($matchId) {
        $timeline = $this->getMatchTimeline($matchId);
        return TimelineEngine::getTimelineStats($timeline);
    }
    
    /**
     * Obter eventos importantes do jogo
     */
    public function getImportantMatchEvents($matchId) {
        $timeline = $this->getMatchTimeline($matchId);
        return TimelineEngine::getImportantEvents($timeline);
    }
    
    /**
     * Obter todas as classificações
     */
    public function getAllStandings() {
        $standings = [];
        $groups = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H'];
        
        foreach ($groups as $group) {
            $standings[$group] = $this->calculateGroupStandings($group);
        }
        
        return $standings;
    }
}
