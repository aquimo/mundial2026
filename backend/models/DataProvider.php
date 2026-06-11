<?php
/**
 * Data Provider - Mundial 2026
 * Fonte de Dados: MySQL (Única fonte oficial)
 * Centraliza toda leitura de dados com decisão dinâmica
 * Integrado com MatchEngine, TimelineEngine e StandingsEngine
 */

require_once __DIR__ . '/MatchEngine.php';
require_once __DIR__ . '/TimelineEngine.php';
require_once __DIR__ . '/StandingsEngine.php';
require_once __DIR__ . '/../config/TournamentConfig.php';

// Carregar providers e repositories
require_once __DIR__ . '/../repositories/TeamRepository.php';
require_once __DIR__ . '/../repositories/PlayerRepository.php';
require_once __DIR__ . '/../repositories/MatchRepository.php';
require_once __DIR__ . '/../repositories/GroupRepository.php';
require_once __DIR__ . '/../repositories/StadiumRepository.php';
require_once __DIR__ . '/../repositories/NewsRepository.php';
require_once __DIR__ . '/../repositories/AdRepository.php'; // Adicionado
require_once __DIR__ . '/../repositories/UserRepository.php'; // Adicionado

class DataProvider {
    // Repositories
    private $teamRepository;
    private $playerRepository;
    private $matchRepository;
    private $groupRepository;
    private $stadiumRepository;
    private $newsRepository;
    private $adRepository; // Adicionado
    private $userRepository; // Adicionado
    
    public function __construct() {
        $this->initializeRepositories();
    }
    
    /**
     * Inicializar repositories
     */
    private function initializeRepositories() {
        $this->teamRepository = new TeamRepository();
        $this->playerRepository = new PlayerRepository();
        $this->matchRepository = new MatchRepository();
        $this->groupRepository = new GroupRepository();
        $this->stadiumRepository = new StadiumRepository();
        $this->newsRepository = new NewsRepository();
        $this->adRepository = new AdRepository(); // Adicionado
        $this->userRepository = new UserRepository(); // Adicionado
    }

    /**
     * Obter todas as seleções
     */
    public function getTeams() {
        $teams = $this->teamRepository->allWithGroup();
        // Normalizar para manter compatibilidade com a chave 'grupo' usada no frontend/admin
        foreach ($teams as &$team) {
            if (!isset($team['grupo']) && isset($team['grupo_nome'])) {
                $team['grupo'] = $team['grupo_nome'];
            }
        }
        return $teams;
    }
    
    /**
     * Criar seleção
     */
    public function createTeam($data) {
        return $this->teamRepository->createTeam($data);
    }
    
    /**
     * Atualizar seleção
     */
    public function updateTeam($id, $data) {
        return $this->teamRepository->updateTeam($id, $data);
    }
    
    /**
     * Excluir seleção
     */
    public function deleteTeam($id) {
        return $this->teamRepository->delete($id);
    }
    
    /**
     * Obter seleção por ID
     */
    public function getTeamById($id) {
        $team = $this->teamRepository->findWithPlayers($id);
        if ($team && !isset($team['grupo']) && isset($team['grupo_nome'])) {
            $team['grupo'] = $team['grupo_nome'];
        }
        return $team;
    }
    
    /**
     * Obter todos os jogadores
     */
    public function getPlayers() {
        return $this->playerRepository->allWithTeam();
    }
    
    /**
     * Criar jogador
     */
    public function createPlayer($data) {
        return $this->playerRepository->create($data);
    }
    
    /**
     * Atualizar jogador
     */
    public function updatePlayer($id, $data) {
        return $this->playerRepository->update($id, $data);
    }
    
    /**
     * Excluir jogador
     */
    public function deletePlayer($id) {
        return $this->playerRepository->delete($id);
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
     * Obter todos os jogos
     */
    public function getMatches() {
        $matches = $this->matchRepository->allWithDetails();
        
        // Normalizar para manter compatibilidade com o frontend (chaves do JSON)
        foreach ($matches as &$match) {
            if (!isset($match['data']) && isset($match['data_jogo'])) $match['data'] = $match['data_jogo'];
            if (!isset($match['hora']) && isset($match['hora_jogo'])) $match['hora'] = $match['hora_jogo'];
            if (!isset($match['equipa_casa']) && isset($match['equipa_casa_id'])) $match['equipa_casa'] = $match['equipa_casa_id'];
            if (!isset($match['equipa_fora']) && isset($match['equipa_fora_id'])) $match['equipa_fora'] = $match['equipa_fora_id'];
            if (!isset($match['estadio']) && isset($match['estadio_id'])) $match['estadio'] = $match['estadio_id'];
            
            // Reconstruir o objeto resultado esperado pelo frontend
            if (!isset($match['resultado'])) {
                $match['resultado'] = [
                    'golos_casa' => $match['golos_casa'] ?? 0,
                    'golos_fora' => $match['golos_fora'] ?? 0
                ];
            }
        }
        
        return $matches;
    }
    
    /**
     * Criar jogo
     */
    public function createMatch($data) {
        return $this->matchRepository->create($data);
    }
    
    /**
     * Atualizar jogo
     */
    public function updateMatch($id, $data) {
        return $this->matchRepository->update($id, $data);
    }
    
    /**
     * Excluir jogo
     */
    public function deleteMatch($id) {
        return $this->matchRepository->delete($id);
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
        return $this->groupRepository->all(); // Agora sempre usa o repositório MySQL
    }

    public function getTournamentGroups() {
        return TournamentConfig::groups();
    }

    public function getTournamentPhases() {
        return TournamentConfig::phases();
    }

    public function createGroup($data) {
        return $this->groupRepository->create($data);
    }

    public function updateGroup($id, $data) {
        return $this->groupRepository->update($id, $data);
    }

    public function deleteGroup($id) {
        return $this->groupRepository->delete($id);
    }

    public function getGroupById($id) {
        return $this->groupRepository->find($id);
    }
    
    /**
     * Obter grupo por letra
     */
    public function getGroupByLetter($letter) {
        return $this->groupRepository->findByLetter($letter);
    }
    
    /**
     * Obter tabela de um grupo
     */
    public function getGroupTable($letter) {
        $group = $this->getGroupByLetter($letter);
        return $group ? $group['tabela'] : [];
    }
    
    /**
     * Obter todas as notícias
     */
    public function getNews() {
        return $this->newsRepository->allOrdered();
    }
    
    /**
     * Criar notícia
     */
    public function createNews($data) {
        return $this->newsRepository->create($data);
    }
    
    /**
     * Atualizar notícia
     */
    public function updateNews($id, $data) {
        return $this->newsRepository->update($id, $data);
    }
    
    /**
     * Excluir notícia
     */
    public function deleteNews($id) {
        return $this->newsRepository->delete($id);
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
     * Alternar destaque de notícia
     */
    public function toggleNewsFeatured($id) {
        return $this->newsRepository->toggleFeatured($id);
    }
    
    /**
     * Obter todos os estádios
     */
    public function getStadiums() {
        return $this->stadiumRepository->allWithMatchCount();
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
     * Obter todos os usuários
     */
    public function getUsers() {
        return $this->userRepository->all();
    }

    /**
     * Obter usuário por ID
     */
    public function getUserById($id) {
        return $this->userRepository->find($id);
    }

    /**
     * Criar usuário
     */
    public function createUser($data) {
        // Hash password before creating
        if (isset($data['password'])) {
            $data['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
        }
        return $this->userRepository->create($data);
    }

    /**
     * Atualizar usuário
     */
    public function updateUser($id, $data) {
        // Hash password if provided for update
        if (isset($data['password']) && !empty($data['password'])) {
            $data['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
        } else {
            unset($data['password']); // Don't update password if it's empty
        }
        return $this->userRepository->update($id, $data);
    }

    /**
     * Excluir usuário
     */
    public function deleteUser($id) {
        return $this->userRepository->delete($id);
    }
    
    /**
     * Obter todos os anúncios
     */
    public function getAds() {
        return $this->adRepository->all();
    }
    
    /**
     * Obter anúncio por ID
     */
    public function getAdById($id) {
        return $this->adRepository->find($id);
    }
    
    /**
     * Criar anúncio
     */
    public function createAd($data) {
        return $this->adRepository->create($data);
    }
    
    /**
     * Atualizar anúncio
     */
    public function updateAd($id, $data) {
        return $this->adRepository->update($id, $data);
    }
    
    /**
     * Excluir anúncio
     */
    public function deleteAd($id) {
        return $this->adRepository->delete($id);
    }
    
    /**
     * Alternar status de anúncio
     */
    public function toggleAdStatus($id) {
        return $this->adRepository->toggleStatus($id);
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
     * Obter jogos ao vivo
     */
    public function getLiveMatches() {
        return $this->matchRepository->getLiveMatches();
    }
    
    /**
     * Obter jogos do dia
     */
    public function getTodayMatches() {
        return $this->matchRepository->getTodayMatches();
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
     * Calcular classificação avançada
     */
    public function calculateGroupStandings($groupLetter) {
        return $this->groupRepository->getStandingsByLetter($groupLetter);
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
        $groups = $this->getGroups();
        
        foreach ($groups as $group) {
            $groupLetter = $group['nome'] ?? $group['grupo'] ?? null;
            if ($groupLetter) {
                $standings[$groupLetter] = $this->calculateGroupStandings($groupLetter);
            }
        }
        
        return $standings;
    }

    public function getBestThirdPlacedTeams($limit = null) {
        $thirds = [];
        foreach ($this->getAllStandings() as $groupLetter => $standing) {
            if (isset($standing[2])) {
                $team = $standing[2];
                $team['grupo_nome'] = $team['grupo_nome'] ?? $groupLetter;
                $team['group_position'] = 3;
                $thirds[] = $team;
            }
        }

        usort($thirds, function($a, $b) {
            foreach ([
                ['key' => 'pontos', 'direction' => 'desc'],
                ['key' => 'saldo', 'direction' => 'desc'],
                ['key' => 'golos_marcados', 'direction' => 'desc'],
                ['key' => 'fair_play_points', 'direction' => 'asc'],
                ['key' => 'fifa_ranking', 'direction' => 'asc'],
            ] as $criterion) {
                $aValue = (int)($a[$criterion['key']] ?? 999999);
                $bValue = (int)($b[$criterion['key']] ?? 999999);
                if ($aValue === $bValue) continue;
                return $criterion['direction'] === 'desc' ? $bValue <=> $aValue : $aValue <=> $bValue;
            }
            return strcmp($a['team_nome'] ?? '', $b['team_nome'] ?? '');
        });

        foreach ($thirds as $index => &$team) {
            $team['third_place_rank'] = $index + 1;
            $team['qualified_as_best_third'] = $index < TournamentConfig::BEST_THIRD_PLACED_QUALIFIERS;
        }

        return $limit ? array_slice($thirds, 0, $limit) : $thirds;
    }

    public function getKnockoutQualifiers() {
        $qualifiers = [];
        foreach ($this->getAllStandings() as $groupLetter => $standing) {
            foreach ([0, 1] as $index) {
                if (isset($standing[$index])) {
                    $team = $standing[$index];
                    $team['grupo_nome'] = $team['grupo_nome'] ?? $groupLetter;
                    $team['group_position'] = $index + 1;
                    $qualifiers[] = $team;
                }
            }
        }

        return array_merge(
            $qualifiers,
            $this->getBestThirdPlacedTeams(TournamentConfig::BEST_THIRD_PLACED_QUALIFIERS)
        );
    }

    public function generateRoundOf32Bracket() {
        $standings = $this->getAllStandings();
        $bestThirds = $this->getBestThirdPlacedTeams(TournamentConfig::BEST_THIRD_PLACED_QUALIFIERS);
        $matches = [];

        foreach (TournamentConfig::defaultRoundOf32Slots() as $index => $slot) {
            $matches[] = [
                'match_number' => $index + 1,
                'fase' => 'round_of_32',
                'home' => $this->resolveBracketSlot($slot['home'], $standings, $bestThirds),
                'away' => $this->resolveBracketSlot($slot['away'], $standings, $bestThirds),
            ];
        }

        return $matches;
    }

    private function resolveBracketSlot($slot, $standings, $bestThirds) {
        if ($slot['type'] === 'best_third') {
            return $bestThirds[$slot['seed'] - 1] ?? [
                'placeholder' => 'Melhor 3o #' . $slot['seed'],
                'slot' => $slot,
            ];
        }

        if ($slot['type'] === 'group_position') {
            $group = $slot['group'];
            $position = $slot['position'];
            return $standings[$group][$position - 1] ?? [
                'placeholder' => $position . $group,
                'slot' => $slot,
            ];
        }

        return ['placeholder' => 'A definir', 'slot' => $slot];
    }
}
