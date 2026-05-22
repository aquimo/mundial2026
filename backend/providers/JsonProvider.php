<?php
/**
 * JSON Provider - Mundial 2026
 * Provedor de dados baseado em arquivos JSON
 */

class JsonProvider {
    
    private $dataPath;
    
    public function __construct() {
        $this->dataPath = __DIR__ . '/../../data/';
    }
    
    /**
     * Ler arquivo JSON
     */
    private function readJsonFile($filename) {
        $filePath = $this->dataPath . $filename;
        
        if (!file_exists($filePath)) {
            throw new Exception("Arquivo não encontrado: {$filename}");
        }
        
        $json = file_get_contents($filePath);
        $data = json_decode($json, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception("Erro ao ler JSON: " . json_last_error_msg());
        }
        
        return $data;
    }
    
    /**
     * Obter todos os times
     */
    public function getTeams() {
        return $this->readJsonFile('teams.json');
    }
    
    /**
     * Obter time por ID
     */
    public function getTeamById($id) {
        $teams = $this->getTeams();
        
        foreach ($teams as $team) {
            if ($team['id'] == $id) {
                return $team;
            }
        }
        
        return null;
    }
    
    /**
     * Obter todos os jogadores
     */
    public function getPlayers() {
        return $this->readJsonFile('players.json');
    }
    
    /**
     * Obter jogadores por time
     */
    public function getPlayersByTeam($teamId) {
        $players = $this->getPlayers();
        $teamPlayers = [];
        
        foreach ($players as $player) {
            if ($player['team_id'] == $teamId) {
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
        return $this->readJsonFile('matches.json');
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
     * Obter jogos por time
     */
    public function getMatchesByTeam($teamId) {
        $matches = $this->getMatches();
        $teamMatches = [];
        
        foreach ($matches as $match) {
            if ($match['equipa_casa_id'] == $teamId || $match['equipa_fora_id'] == $teamId) {
                $teamMatches[] = $match;
            }
        }
        
        return $teamMatches;
    }
    
    /**
     * Obter jogos por data
     */
    public function getMatchesByDate($date) {
        $matches = $this->getMatches();
        $dateMatches = [];
        
        foreach ($matches as $match) {
            if ($match['data'] == $date) {
                $dateMatches[] = $match;
            }
        }
        
        return $dateMatches;
    }
    
    /**
     * Obter jogos de hoje
     */
    public function getTodayMatches() {
        return $this->getMatchesByDate(date('Y-m-d'));
    }
    
    /**
     * Obter jogos ao vivo
     */
    public function getLiveMatches() {
        $matches = $this->getMatches();
        $liveMatches = [];
        
        $liveStatuses = ['pre_live', 'primeiro_tempo', 'intervalo', 'segundo_tempo', 'prolongamento', 'penalties'];
        
        foreach ($matches as $match) {
            if (in_array($match['status'], $liveStatuses)) {
                $liveMatches[] = $match;
            }
        }
        
        return $liveMatches;
    }
    
    /**
     * Obter jogos finalizados
     */
    public function getFinishedMatches() {
        $matches = $this->getMatches();
        $finishedMatches = [];
        
        foreach ($matches as $match) {
            if ($match['status'] === 'terminado') {
                $finishedMatches[] = $match;
            }
        }
        
        return $finishedMatches;
    }
    
    /**
     * Obter jogos por status
     */
    public function getMatchesByStatus($status) {
        $matches = $this->getMatches();
        $statusMatches = [];
        
        foreach ($matches as $match) {
            if ($match['status'] === $status) {
                $statusMatches[] = $match;
            }
        }
        
        return $statusMatches;
    }
    
    /**
     * Obter jogos por fase
     */
    public function getMatchesByPhase($phase) {
        $matches = $this->getMatches();
        $phaseMatches = [];
        
        foreach ($matches as $match) {
            if ($match['fase'] === $phase) {
                $phaseMatches[] = $match;
            }
        }
        
        return $phaseMatches;
    }
    
    /**
     * Obter jogos por grupo
     */
    public function getMatchesByGroup($groupLetter) {
        $matches = $this->getMatches();
        $groupMatches = [];
        
        foreach ($matches as $match) {
            $homeTeam = $this->getTeamById($match['equipa_casa_id']);
            $awayTeam = $this->getTeamById($match['equipa_fora_id']);
            
            if ($homeTeam && $homeTeam['grupo'] === $groupLetter) {
                $groupMatches[] = $match;
            }
        }
        
        return $groupMatches;
    }
    
    /**
     * Obter eventos de um jogo
     */
    public function getMatchEvents($matchId) {
        $match = $this->getMatchById($matchId);
        
        if ($match && isset($match['eventos'])) {
            return $match['eventos'];
        }
        
        return [];
    }
    
    /**
     * Obter estatísticas de um jogo
     */
    public function getMatchStats($matchId) {
        $match = $this->getMatchById($matchId);
        
        if ($match && isset($match['estatisticas'])) {
            return $match['estatisticas'];
        }
        
        return [];
    }
    
    /**
     * Obter todos os grupos
     */
    public function getGroups() {
        return $this->readJsonFile('groups.json');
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
     * Obter classificação de um grupo
     */
    public function getGroupStandings($groupLetter) {
        $group = $this->getGroupByLetter($groupLetter);
        
        if ($group && isset($group['classificacao'])) {
            return $group['classificacao'];
        }
        
        return [];
    }
    
    /**
     * Calcular classificação de um grupo
     */
    public function calculateGroupStandings($groupLetter, $matches = null, $teams = null) {
        if ($matches === null) {
            $matches = $this->getMatches();
        }
        
        if ($teams === null) {
            $teams = $this->getTeams();
        }
        
        // Obter times do grupo
        $groupTeams = [];
        foreach ($teams as $team) {
            if ($team['grupo'] === $groupLetter) {
                $groupTeams[$team['id']] = [
                    'id' => $team['id'],
                    'nome' => $team['nome'],
                    'logo' => $team['logo'],
                    'pontos' => 0,
                    'jogos' => 0,
                    'vitorias' => 0,
                    'empates' => 0,
                    'derrotas' => 0,
                    'golos_marcados' => 0,
                    'golos_sofridos' => 0,
                    'saldo' => 0
                ];
            }
        }
        
        // Processar jogos do grupo
        foreach ($matches as $match) {
            $homeTeam = $this->getTeamById($match['equipa_casa_id']);
            $awayTeam = $this->getTeamById($match['equipa_fora_id']);
            
            if ($homeTeam && $homeTeam['grupo'] === $groupLetter && $match['status'] === 'terminado') {
                $homeGoals = $match['resultado']['golos_casa'];
                $awayGoals = $match['resultado']['golos_fora'];
                
                // Atualizar time da casa
                if (isset($groupTeams[$match['equipa_casa_id']])) {
                    $groupTeams[$match['equipa_casa_id']]['jogos']++;
                    $groupTeams[$match['equipa_casa_id']]['golos_marcados'] += $homeGoals;
                    $groupTeams[$match['equipa_casa_id']]['golos_sofridos'] += $awayGoals;
                    
                    if ($homeGoals > $awayGoals) {
                        $groupTeams[$match['equipa_casa_id']]['pontos'] += 3;
                        $groupTeams[$match['equipa_casa_id']]['vitorias']++;
                    } elseif ($homeGoals == $awayGoals) {
                        $groupTeams[$match['equipa_casa_id']]['pontos'] += 1;
                        $groupTeams[$match['equipa_casa_id']]['empates']++;
                    } else {
                        $groupTeams[$match['equipa_casa_id']]['derrotas']++;
                    }
                    
                    $groupTeams[$match['equipa_casa_id']]['saldo'] = 
                        $groupTeams[$match['equipa_casa_id']]['golos_marcados'] - 
                        $groupTeams[$match['equipa_casa_id']]['golos_sofridos'];
                }
                
                // Atualizar time visitante
                if (isset($groupTeams[$match['equipa_fora_id']])) {
                    $groupTeams[$match['equipa_fora_id']]['jogos']++;
                    $groupTeams[$match['equipa_fora_id']]['golos_marcados'] += $awayGoals;
                    $groupTeams[$match['equipa_fora_id']]['golos_sofridos'] += $homeGoals;
                    
                    if ($awayGoals > $homeGoals) {
                        $groupTeams[$match['equipa_fora_id']]['pontos'] += 3;
                        $groupTeams[$match['equipa_fora_id']]['vitorias']++;
                    } elseif ($awayGoals == $homeGoals) {
                        $groupTeams[$match['equipa_fora_id']]['pontos'] += 1;
                        $groupTeams[$match['equipa_fora_id']]['empates']++;
                    } else {
                        $groupTeams[$match['equipa_fora_id']]['derrotas']++;
                    }
                    
                    $groupTeams[$match['equipa_fora_id']]['saldo'] = 
                        $groupTeams[$match['equipa_fora_id']]['golos_marcados'] - 
                        $groupTeams[$match['equipa_fora_id']]['golos_sofridos'];
                }
            }
        }
        
        // Ordenar classificação
        uasort($groupTeams, function($a, $b) {
            if ($a['pontos'] != $b['pontos']) {
                return $b['pontos'] - $a['pontos'];
            }
            if ($a['saldo'] != $b['saldo']) {
                return $b['saldo'] - $a['saldo'];
            }
            return $b['golos_marcados'] - $a['golos_marcados'];
        });
        
        return array_values($groupTeams);
    }
    
    /**
     * Obter todos os estádios
     */
    public function getStadiums() {
        return $this->readJsonFile('stadiums.json');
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
     * Obter todas as notícias
     */
    public function getNews() {
        return $this->readJsonFile('news.json');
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
     * Obter notícias em destaque
     */
    public function getFeaturedNews($limit = 5) {
        $news = $this->getNews();
        $featured = [];
        
        foreach ($news as $article) {
            if ($article['destaque']) {
                $featured[] = $article;
            }
        }
        
        return array_slice($featured, 0, $limit);
    }
    
    /**
     * Obter notícias recentes
     */
    public function getLatestNews($limit = 10) {
        $news = $this->getNews();
        
        // Ordenar por data
        usort($news, function($a, $b) {
            return strtotime($b['data']) - strtotime($a['data']);
        });
        
        return array_slice($news, 0, $limit);
    }
    
    /**
     * Obter notícias por categoria
     */
    public function getNewsByCategory($category, $limit = null) {
        $news = $this->getNews();
        $categoryNews = [];
        
        foreach ($news as $article) {
            if ($article['categoria'] === $category) {
                $categoryNews[] = $article;
            }
        }
        
        // Ordenar por data
        usort($categoryNews, function($a, $b) {
            return strtotime($b['data']) - strtotime($a['data']);
        });
        
        if ($limit) {
            $categoryNews = array_slice($categoryNews, 0, $limit);
        }
        
        return $categoryNews;
    }
    
    /**
     * Buscar notícias
     */
    public function searchNews($term, $limit = null) {
        $news = $this->getNews();
        $results = [];
        
        foreach ($news as $article) {
            $relevance = 0;
            
            if (stripos($article['titulo'], $term) !== false) {
                $relevance += 100;
            }
            if (stripos($article['resumo'], $term) !== false) {
                $relevance += 50;
            }
            if (stripos($article['conteudo'], $term) !== false) {
                $relevance += 25;
            }
            
            if ($relevance > 0) {
                $article['relevance'] = $relevance;
                $results[] = $article;
            }
        }
        
        // Ordenar por relevância
        usort($results, function($a, $b) {
            return $b['relevance'] - $a['relevance'];
        });
        
        if ($limit) {
            $results = array_slice($results, 0, $limit);
        }
        
        return $results;
    }
    
    /**
     * Obter estatísticas gerais
     */
    public function getStats() {
        return [
            'total_times' => count($this->getTeams()),
            'total_jogadores' => count($this->getPlayers()),
            'total_jogos' => count($this->getMatches()),
            'total_estadios' => count($this->getStadiums()),
            'total_noticias' => count($this->getNews()),
            'total_grupos' => count($this->getGroups())
        ];
    }
}
