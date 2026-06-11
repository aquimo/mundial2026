<?php
/**
 * Match Repository - Mundial 2026
 * Gerenciamento de jogos/partidas
 */

require_once __DIR__ . '/BaseRepository.php';
require_once __DIR__ . '/../config/TournamentConfig.php';

class MatchRepository extends BaseRepository {
    
    protected $table = 'matches';
    
    /**
     * Obter todos os jogos com informações completas
     */
    public function allWithDetails() {
        $sql = "SELECT m.*, 
                       tc.nome as equipa_casa_nome, tc.slug as equipa_casa_slug, tc.logo as equipa_casa_logo,
                       tf.nome as equipa_fora_nome, tf.slug as equipa_fora_slug, tf.logo as equipa_fora_logo,
                       e.nome as estadio_nome, e.slug as estadio_slug, e.cidade as estadio_cidade, e.pais as estadio_pais,
                       g.nome as grupo_nome
                FROM matches m
                LEFT JOIN teams tc ON m.equipa_casa_id = tc.id
                LEFT JOIN teams tf ON m.equipa_fora_id = tf.id
                LEFT JOIN stadiums e ON m.estadio_id = e.id
                LEFT JOIN `groups` g ON tc.grupo_id = g.id
                ORDER BY m.data_jogo, m.hora_jogo";
        
        $stmt = $this->executeQuery($sql);
        return $stmt->fetchAll();
    }
    
    /**
     * Obter jogo com detalhes completos
     */
    public function findWithDetails($id) {
        $sql = "SELECT m.*, 
                       tc.nome as equipa_casa_nome, tc.slug as equipa_casa_slug, tc.logo as equipa_casa_logo,
                       tf.nome as equipa_fora_nome, tf.slug as equipa_fora_slug, tf.logo as equipa_fora_logo,
                       e.nome as estadio_nome, e.slug as estadio_slug, e.cidade as estadio_cidade, e.pais as estadio_pais,
                       g.nome as grupo_nome
                FROM matches m
                LEFT JOIN teams tc ON m.equipa_casa_id = tc.id
                LEFT JOIN teams tf ON m.equipa_fora_id = tf.id
                LEFT JOIN stadiums e ON m.estadio_id = e.id
                LEFT JOIN `groups` g ON tc.grupo_id = g.id
                WHERE m.id = :id
                LIMIT 1";
        
        $stmt = $this->executeQuery($sql, ['id' => $id]);
        $match = $stmt->fetch();
        
        if ($match) {
            // Carregar eventos e estatísticas
            $match['eventos'] = $this->getMatchEvents($id);
            $match['estatisticas'] = $this->getMatchStats($id);
        }
        
        return $match;
    }
    
    /**
     * Obter jogos por data
     */
    public function findByDate($date) {
        $sql = "SELECT m.*, 
                       tc.nome as equipa_casa_nome, tc.logo as equipa_casa_logo,
                       tf.nome as equipa_fora_nome, tf.logo as equipa_fora_logo,
                       e.nome as estadio_nome, e.cidade as estadio_cidade
                FROM matches m
                LEFT JOIN teams tc ON m.equipa_casa_id = tc.id
                LEFT JOIN teams tf ON m.equipa_fora_id = tf.id
                LEFT JOIN stadiums e ON m.estadio_id = e.id
                WHERE m.data_jogo = :date
                ORDER BY m.hora_jogo";
        
        $stmt = $this->executeQuery($sql, ['date' => $date]);
        return $stmt->fetchAll();
    }
    
    /**
     * Obter jogos de hoje
     */
    public function getTodayMatches() {
        return $this->findByDate(date('Y-m-d'));
    }
    
    /**
     * Obter jogos ao vivo
     */
    public function getLiveMatches() {
        $sql = "SELECT m.*, 
                       tc.nome as equipa_casa_nome, tc.logo as equipa_casa_logo,
                       tf.nome as equipa_fora_nome, tf.logo as equipa_fora_logo,
                       e.nome as estadio_nome, e.cidade as estadio_cidade
                FROM matches m
                LEFT JOIN teams tc ON m.equipa_casa_id = tc.id
                LEFT JOIN teams tf ON m.equipa_fora_id = tf.id
                LEFT JOIN stadiums e ON m.estadio_id = e.id
                WHERE m.status IN ('pre_live', 'primeiro_tempo', 'intervalo', 'segundo_tempo', 'prolongamento', 'penalties')
                ORDER BY m.data_jogo, m.hora_jogo";
        
        $stmt = $this->executeQuery($sql);
        return $stmt->fetchAll();
    }
    
    /**
     * Obter jogos por status
     */
    public function findByStatus($status) {
        $sql = "SELECT m.*, 
                       tc.nome as equipa_casa_nome, tc.logo as equipa_casa_logo,
                       tf.nome as equipa_fora_nome, tf.logo as equipa_fora_logo,
                       e.nome as estadio_nome, e.cidade as estadio_cidade
                FROM matches m
                LEFT JOIN teams tc ON m.equipa_casa_id = tc.id
                LEFT JOIN teams tf ON m.equipa_fora_id = tf.id
                LEFT JOIN stadiums e ON m.estadio_id = e.id
                WHERE m.status = :status
                ORDER BY m.data_jogo, m.hora_jogo";
        
        $stmt = $this->executeQuery($sql, ['status' => $status]);
        return $stmt->fetchAll();
    }
    
    /**
     * Obter jogos por fase
     */
    public function findByPhase($phase) {
        $sql = "SELECT m.*, 
                       tc.nome as equipa_casa_nome, tc.logo as equipa_casa_logo,
                       tf.nome as equipa_fora_nome, tf.logo as equipa_fora_logo,
                       e.nome as estadio_nome, e.cidade as estadio_cidade
                FROM matches m
                LEFT JOIN teams tc ON m.equipa_casa_id = tc.id
                LEFT JOIN teams tf ON m.equipa_fora_id = tf.id
                LEFT JOIN stadiums e ON m.estadio_id = e.id
                WHERE m.fase = :fase
                ORDER BY m.data_jogo, m.hora_jogo";
        
        $stmt = $this->executeQuery($sql, ['fase' => $phase]);
        return $stmt->fetchAll();
    }
    
    /**
     * Obter jogos por grupo
     */
    public function findByGroup($groupLetter) {
        $sql = "SELECT m.*, 
                       tc.nome as equipa_casa_nome, tc.slug as equipa_casa_slug, tc.logo as equipa_casa_logo,
                       tf.nome as equipa_fora_nome, tf.slug as equipa_fora_slug, tf.logo as equipa_fora_logo,
                       e.nome as estadio_nome, e.cidade as estadio_cidade,
                       g.nome as grupo_nome
                FROM matches m
                LEFT JOIN teams tc ON m.equipa_casa_id = tc.id
                LEFT JOIN teams tf ON m.equipa_fora_id = tf.id
                LEFT JOIN stadiums e ON m.estadio_id = e.id
                LEFT JOIN `groups` g ON tc.grupo_id = g.id
                WHERE g.nome = :grupo_nome
                ORDER BY m.data_jogo, m.hora_jogo";
        
        $stmt = $this->executeQuery($sql, ['grupo_nome' => $groupLetter]);
        return $stmt->fetchAll();
    }
    
    /**
     * Obter jogos de um time
     */
    public function findByTeam($teamId, $limit = null) {
        $sql = "SELECT m.*, 
                       tc.nome as equipa_casa_nome, tc.logo as equipa_casa_logo,
                       tf.nome as equipa_fora_nome, tf.logo as equipa_fora_logo,
                       e.nome as estadio_nome, e.cidade as estadio_cidade,
                       CASE 
                           WHEN m.equipa_casa_id = :team_id THEN 'casa'
                           ELSE 'fora'
                       END as local
                FROM matches m
                LEFT JOIN teams tc ON m.equipa_casa_id = tc.id
                LEFT JOIN teams tf ON m.equipa_fora_id = tf.id
                LEFT JOIN stadiums e ON m.estadio_id = e.id
                WHERE (m.equipa_casa_id = :team_id OR m.equipa_fora_id = :team_id)
                ORDER BY m.data_jogo DESC, m.hora_jogo DESC";
        
        if ($limit) {
            $sql .= " LIMIT :limit";
        }
        
        $stmt = $this->executeQuery($sql, ['team_id' => $teamId, 'limit' => $limit]);
        return $stmt->fetchAll();
    }
    
    /**
     * Obter eventos de um jogo
     */
    public function getMatchEvents($matchId) {
        $sql = "SELECT me.*, t.nome as equipa_nome
                FROM match_events me
                LEFT JOIN teams t ON me.equipa_id = t.id
                WHERE me.match_id = :match_id
                ORDER BY me.minuto, me.minuto_extra";
        
        $stmt = $this->executeQuery($sql, ['match_id' => $matchId]);
        return $stmt->fetchAll();
    }
    
    /**
     * Obter estatísticas de um jogo
     */
    public function getMatchStats($matchId) {
        $sql = "SELECT * FROM match_stats WHERE match_id = :match_id LIMIT 1";
        $stmt = $this->executeQuery($sql, ['match_id' => $matchId]);
        return $stmt->fetch();
    }
    
    /**
     * Criar jogo com validações
     */
    public function createMatch($data) {
        // Gerar slug se não fornecido
        if (empty($data['slug'])) {
            $data['slug'] = $this->generateMatchSlug($data);
        }
        
        // Validações básicas
        if (empty($data['equipa_casa_id']) || empty($data['equipa_fora_id'])) {
            throw new Exception('Times são obrigatórios');
        }
        
        if ($data['equipa_casa_id'] == $data['equipa_fora_id']) {
            throw new Exception('Times devem ser diferentes');
        }
        
        if (empty($data['estadio_id'])) {
            throw new Exception('Estádio é obrigatório');
        }
        
        if (empty($data['data_jogo']) || empty($data['hora_jogo'])) {
            throw new Exception('Data e hora são obrigatórias');
        }
        
        // Valores padrão
        $data['status'] = $data['status'] ?? 'agendado';
        $data['fase'] = $data['fase'] ?? 'grupo';
        if (!array_key_exists($data['fase'], TournamentConfig::phases())) {
            throw new Exception('Fase do torneio invalida');
        }
        $data['golos_casa'] = $data['golos_casa'] ?? 0;
        $data['golos_fora'] = $data['golos_fora'] ?? 0;
        $data['created_at'] = date('Y-m-d H:i:s');
        $data['updated_at'] = date('Y-m-d H:i:s');
        
        return $this->create($data);
    }
    
    /**
     * Atualizar resultado do jogo
     */
    public function updateResult($matchId, $homeGoals, $awayGoals, $status = 'terminado') {
        $sql = "UPDATE matches 
                SET golos_casa = :golos_casa, 
                    golos_fora = :golos_fora, 
                    status = :status,
                    updated_at = :updated_at
                WHERE id = :id";
        
        $params = [
            'id' => $matchId,
            'golos_casa' => $homeGoals,
            'golos_fora' => $awayGoals,
            'status' => $status,
            'updated_at' => date('Y-m-d H:i:s')
        ];
        
        $stmt = $this->executeQuery($sql, $params);
        return $stmt->rowCount();
    }
    
    /**
     * Atualizar status do jogo
     */
    public function updateStatus($matchId, $status) {
        $sql = "UPDATE matches 
                SET status = :status, updated_at = :updated_at 
                WHERE id = :id";
        
        $params = [
            'id' => $matchId,
            'status' => $status,
            'updated_at' => date('Y-m-d H:i:s')
        ];
        
        $stmt = $this->executeQuery($sql, $params);
        return $stmt->rowCount();
    }
    
    /**
     * Adicionar evento ao jogo
     */
    public function addEvent($matchId, $eventData) {
        $eventData['match_id'] = $matchId;
        $eventData['created_at'] = date('Y-m-d H:i:s');
        
        $sql = "INSERT INTO match_events 
                (match_id, minuto, minuto_extra, tipo, jogador, assistencia, equipa_id, descricao, created_at)
                VALUES 
                (:match_id, :minuto, :minuto_extra, :tipo, :jogador, :assistencia, :equipa_id, :descricao, :created_at)";
        
        $stmt = $this->executeQuery($sql, $eventData);
        return $this->connection->lastInsertId();
    }
    
    /**
     * Atualizar estatísticas do jogo
     */
    public function updateStats($matchId, $stats) {
        $sql = "UPDATE match_stats 
                SET posse_casa = :posse_casa,
                    posse_fora = :posse_fora,
                    remates_casa = :remates_casa,
                    remates_fora = :remates_fora,
                    remates_gol_casa = :remates_gol_casa,
                    remates_gol_fora = :remates_gol_fora,
                    faltas_casa = :faltas_casa,
                    faltas_fora = :faltas_fora,
                    cantos_casa = :cantos_casa,
                    cantos_fora = :cantos_fora,
                    impedimentos_casa = :impedimentos_casa,
                    impedimentos_fora = :impedimentos_fora,
                    updated_at = :updated_at
                WHERE match_id = :match_id";
        
        $stats['match_id'] = $matchId;
        $stats['updated_at'] = date('Y-m-d H:i:s');
        
        $stmt = $this->executeQuery($sql, $stats);
        return $stmt->rowCount();
    }
    
    /**
     * Gerar slug para jogo
     */
    private function generateMatchSlug($data) {
        // Obter nomes dos times
        $sql = "SELECT tc.nome as casa_nome, tf.nome as fora_nome 
                FROM teams tc, teams tf 
                WHERE tc.id = :casa_id AND tf.id = :fora_id";
        
        $stmt = $this->executeQuery($sql, [
            'casa_id' => $data['equipa_casa_id'],
            'fora_id' => $data['equipa_fora_id']
        ]);
        
        $teams = $stmt->fetch();
        
        if ($teams) {
            $slug = strtolower($teams['casa_nome'] . '-vs-' . $teams['fora_nome']);
            $slug = preg_replace('/[^a-z0-9]/', '-', $slug);
            $slug = preg_replace('/-+/', '-', $slug);
            $slug = trim($slug, '-');
            
            // Adicionar data para garantir unicidade
            if (!empty($data['data_jogo'])) {
                $slug .= '-' . date('Ymd', strtotime($data['data_jogo']));
            }
            
            return $slug;
        }
        
        return 'match-' . time();
    }
    
    /**
     * Obter jogos por estádio
     */
    public function findByStadium($stadiumId) {
        $sql = "SELECT m.*, 
                       tc.nome as equipa_casa_nome, tc.logo as equipa_casa_logo,
                       tf.nome as equipa_fora_nome, tf.logo as equipa_fora_logo
                FROM matches m
                LEFT JOIN teams tc ON m.equipa_casa_id = tc.id
                LEFT JOIN teams tf ON m.equipa_fora_id = tf.id
                WHERE m.estadio_id = :stadium_id
                ORDER BY m.data_jogo, m.hora_jogo";
        
        $stmt = $this->executeQuery($sql, ['stadium_id' => $stadiumId]);
        return $stmt->fetchAll();
    }
    
    /**
     * Obter jogos em intervalo de datas
     */
    public function findByDateRange($startDate, $endDate) {
        $sql = "SELECT m.*, 
                       tc.nome as equipa_casa_nome, tc.logo as equipa_casa_logo,
                       tf.nome as equipa_fora_nome, tf.logo as equipa_fora_logo,
                       e.nome as estadio_nome, e.cidade as estadio_cidade
                FROM matches m
                LEFT JOIN teams tc ON m.equipa_casa_id = tc.id
                LEFT JOIN teams tf ON m.equipa_fora_id = tf.id
                LEFT JOIN stadiums e ON m.estadio_id = e.id
                WHERE m.data_jogo BETWEEN :start_date AND :end_date
                ORDER BY m.data_jogo, m.hora_jogo";
        
        $stmt = $this->executeQuery($sql, [
            'start_date' => $startDate,
            'end_date' => $endDate
        ]);
        
        return $stmt->fetchAll();
    }
    
    /**
     * Contar jogos por status
     */
    public function countByStatus() {
        $sql = "SELECT status, COUNT(*) as total 
                FROM matches 
                GROUP BY status 
                ORDER BY total DESC";
        
        $stmt = $this->executeQuery($sql);
        return $stmt->fetchAll();
    }
    
    /**
     * Obter próximos jogos (limite)
     */
    public function getUpcomingMatches($limit = 10) {
        $sql = "SELECT m.*, 
                       tc.nome as equipa_casa_nome, tc.logo as equipa_casa_logo,
                       tf.nome as equipa_fora_nome, tf.logo as equipa_fora_logo,
                       e.nome as estadio_nome, e.cidade as estadio_cidade
                FROM matches m
                LEFT JOIN teams tc ON m.equipa_casa_id = tc.id
                LEFT JOIN teams tf ON m.equipa_fora_id = tf.id
                LEFT JOIN stadiums e ON m.estadio_id = e.id
                WHERE m.data_jogo >= CURDATE() AND m.status != 'terminado'
                ORDER BY m.data_jogo, m.hora_jogo
                LIMIT :limit";
        
        $stmt = $this->executeQuery($sql, ['limit' => $limit]);
        return $stmt->fetchAll();
    }
    
    /**
     * Obter jogos finalizados recentes
     */
    public function getRecentFinishedMatches($limit = 10) {
        $sql = "SELECT m.*, 
                       tc.nome as equipa_casa_nome, tc.logo as equipa_casa_logo,
                       tf.nome as equipa_fora_nome, tf.logo as equipa_fora_logo,
                       e.nome as estadio_nome, e.cidade as estadio_cidade
                FROM matches m
                LEFT JOIN teams tc ON m.equipa_casa_id = tc.id
                LEFT JOIN teams tf ON m.equipa_fora_id = tf.id
                LEFT JOIN stadiums e ON m.estadio_id = e.id
                WHERE m.status = 'terminado'
                ORDER BY m.data_jogo DESC, m.hora_jogo DESC
                LIMIT :limit";
        
        $stmt = $this->executeQuery($sql, ['limit' => $limit]);
        return $stmt->fetchAll();
    }
}
