<?php
/**
 * Team Repository - Mundial 2026
 * Gerenciamento de times/seleções
 */

require_once __DIR__ . '/BaseRepository.php';

class TeamRepository extends BaseRepository {
    
    protected $table = 'teams';
    
    /**
     * Obter todos os times com informações do grupo
     */
    public function allWithGroup() {
        $sql = "SELECT t.*, g.nome as grupo_nome 
                FROM teams t 
                LEFT JOIN `groups` g ON t.grupo_id = g.id 
                ORDER BY g.nome, t.nome";
        
        $stmt = $this->executeQuery($sql);
        return $stmt->fetchAll();
    }
    
    /**
     * Obter times por grupo
     */
    public function findByGroup($groupId) {
        $sql = "SELECT t.*, g.nome as grupo_nome 
                FROM teams t 
                LEFT JOIN `groups` g ON t.grupo_id = g.id 
                WHERE t.grupo_id = :grupo_id 
                ORDER BY t.nome";
        
        $stmt = $this->executeQuery($sql, ['grupo_id' => $groupId]);
        return $stmt->fetchAll();
    }
    
    /**
     * Obter times por letra do grupo
     */
    public function findByGroupLetter($groupLetter) {
        $sql = "SELECT t.*, g.nome as grupo_nome 
                FROM teams t 
                LEFT JOIN `groups` g ON t.grupo_id = g.id 
                WHERE g.nome = :grupo_nome 
                ORDER BY t.nome";
        
        $stmt = $this->executeQuery($sql, ['grupo_nome' => $groupLetter]);
        return $stmt->fetchAll();
    }
    
    /**
     * Obter time com jogadores
     */
    public function findWithPlayers($id) {
        $sql = "SELECT t.*, g.nome as grupo_nome,
                       (SELECT COUNT(*) FROM players p WHERE p.team_id = t.id) as total_jogadores
                FROM teams t 
                LEFT JOIN `groups` g ON t.grupo_id = g.id 
                WHERE t.id = :id 
                LIMIT 1";
        
        $stmt = $this->executeQuery($sql, ['id' => $id]);
        $team = $stmt->fetch();
        
        if ($team) {
            // Buscar jogadores
            $team['jogadores'] = $this->getPlayersByTeam($id);
        }
        
        return $team;
    }
    
    /**
     * Obter jogadores de um time
     */
    public function getPlayersByTeam($teamId) {
        $sql = "SELECT * FROM players 
                WHERE team_id = :team_id 
                ORDER BY 
                    CASE posicao 
                        WHEN 'Goleiro' THEN 1
                        WHEN 'Zagueiro' THEN 2
                        WHEN 'Lateral' THEN 3
                        WHEN 'Volante' THEN 4
                        WHEN 'Meia' THEN 5
                        WHEN 'Atacante' THEN 6
                    END,
                    numero";
        
        $stmt = $this->executeQuery($sql, ['team_id' => $teamId]);
        return $stmt->fetchAll();
    }
    
    /**
     * Obter times por número de títulos
     */
    public function findByTitles($minTitles = 0) {
        $sql = "SELECT t.*, g.nome as grupo_nome 
                FROM teams t 
                LEFT JOIN `groups` g ON t.grupo_id = g.id 
                WHERE t.titulos_mundial >= :min_titulos 
                ORDER BY t.titulos_mundial DESC, t.nome";
        
        $stmt = $this->executeQuery($sql, ['min_titulos' => $minTitles]);
        return $stmt->fetchAll();
    }
    
    /**
     * Obter campeões mundiais
     */
    public function getWorldChampions() {
        return $this->findByTitles(1);
    }
    
    /**
     * Buscar times por nome ou treinador
     */
    public function search($term) {
        $sql = "SELECT t.*, g.nome as grupo_nome 
                FROM teams t 
                LEFT JOIN `groups` g ON t.grupo_id = g.id 
                WHERE t.nome LIKE :term 
                   OR t.treinador LIKE :term 
                   OR t.descricao LIKE :term 
                ORDER BY 
                    CASE WHEN t.nome LIKE :term_exact THEN 1 ELSE 2 END,
                    t.nome";
        
        $params = [
            'term' => "%{$term}%",
            'term_exact' => "{$term}%"
        ];
        
        $stmt = $this->executeQuery($sql, $params);
        return $stmt->fetchAll();
    }
    
    /**
     * Obter estatísticas dos times
     */
    public function getTeamStats($teamId) {
        $sql = "SELECT 
                    t.*,
                    g.nome as grupo_nome,
                    COUNT(DISTINCT m.id) as total_jogos,
                    COUNT(CASE WHEN m.equipa_casa_id = t.id AND m.golos_casa > m.golos_fora THEN 1 END) +
                    COUNT(CASE WHEN m.equipa_fora_id = t.id AND m.golos_fora > m.golos_casa THEN 1 END) as vitorias,
                    COUNT(CASE WHEN m.equipa_casa_id = t.id AND m.golos_casa = m.golos_fora THEN 1 END) +
                    COUNT(CASE WHEN m.equipa_fora_id = t.id AND m.golos_fora = m.golos_casa THEN 1 END) as empates,
                    COUNT(CASE WHEN m.equipa_casa_id = t.id AND m.golos_casa < m.golos_fora THEN 1 END) +
                    COUNT(CASE WHEN m.equipa_fora_id = t.id AND m.golos_fora < m.golos_casa THEN 1 END) as derrotas,
                    SUM(CASE WHEN m.equipa_casa_id = t.id THEN m.golos_casa ELSE m.golos_fora END) as gols_marcados,
                    SUM(CASE WHEN m.equipa_casa_id = t.id THEN m.golos_fora ELSE m.golos_casa END) as gols_sofridos,
                    (SUM(CASE WHEN m.equipa_casa_id = t.id THEN m.golos_casa ELSE m.golos_fora END) - 
                     SUM(CASE WHEN m.equipa_casa_id = t.id THEN m.golos_fora ELSE m.golos_casa END)) as saldo_gols
                FROM teams t
                LEFT JOIN `groups` g ON t.grupo_id = g.id
                LEFT JOIN matches m ON (m.equipa_casa_id = t.id OR m.equipa_fora_id = t.id) AND m.status = 'terminado'
                WHERE t.id = :team_id
                GROUP BY t.id, g.nome";
        
        $stmt = $this->executeQuery($sql, ['team_id' => $teamId]);
        return $stmt->fetch();
    }
    
    /**
     * Obter próximos jogos de um time
     */
    public function getUpcomingMatches($teamId, $limit = 5) {
        $sql = "SELECT m.*, 
                       tc.nome as equipa_casa_nome, tc.logo as equipa_casa_logo,
                       tf.nome as equipa_fora_nome, tf.logo as equipa_fora_logo,
                       e.nome as estadio_nome, e.cidade as estadio_cidade
                FROM matches m
                LEFT JOIN teams tc ON m.equipa_casa_id = tc.id
                LEFT JOIN teams tf ON m.equipa_fora_id = tf.id
                LEFT JOIN stadiums e ON m.estadio_id = e.id
                WHERE (m.equipa_casa_id = :team_id OR m.equipa_fora_id = :team_id)
                  AND m.data_jogo >= CURDATE()
                  AND m.status != 'terminado'
                ORDER BY m.data_jogo, m.hora_jogo
                LIMIT :limit";
        
        $stmt = $this->executeQuery($sql, ['team_id' => $teamId, 'limit' => $limit]);
        return $stmt->fetchAll();
    }
    
    /**
     * Obter jogos recentes de um time
     */
    public function getRecentMatches($teamId, $limit = 5) {
        $sql = "SELECT m.*, 
                       tc.nome as equipa_casa_nome, tc.logo as equipa_casa_logo,
                       tf.nome as equipa_fora_nome, tf.logo as equipa_fora_logo,
                       e.nome as estadio_nome, e.cidade as estadio_cidade
                FROM matches m
                LEFT JOIN teams tc ON m.equipa_casa_id = tc.id
                LEFT JOIN teams tf ON m.equipa_fora_id = tf.id
                LEFT JOIN stadiums e ON m.estadio_id = e.id
                WHERE (m.equipa_casa_id = :team_id OR m.equipa_fora_id = :team_id)
                  AND (m.data_jogo < CURDATE() OR (m.data_jogo = CURDATE() AND m.status = 'terminado'))
                ORDER BY m.data_jogo DESC, m.hora_jogo DESC
                LIMIT :limit";
        
        $stmt = $this->executeQuery($sql, ['team_id' => $teamId, 'limit' => $limit]);
        return $stmt->fetchAll();
    }
    
    /**
     * Verificar se slug já existe
     */
    public function slugExists($slug, $excludeId = null) {
        $sql = "SELECT COUNT(*) as count FROM teams WHERE slug = :slug";
        $params = ['slug' => $slug];
        
        if ($excludeId) {
            $sql .= " AND id != :exclude_id";
            $params['exclude_id'] = $excludeId;
        }
        
        $stmt = $this->executeQuery($sql, $params);
        $result = $stmt->fetch();
        return $result['count'] > 0;
    }
    
    /**
     * Gerar slug único
     */
    public function generateSlug($name, $excludeId = null) {
        $slug = strtolower($name);
        $slug = preg_replace('/[^a-z0-9]/', '-', $slug);
        $slug = preg_replace('/-+/', '-', $slug);
        $slug = trim($slug, '-');
        
        $originalSlug = $slug;
        $counter = 1;
        
        while ($this->slugExists($slug, $excludeId)) {
            $slug = $originalSlug . '-' . $counter;
            $counter++;
        }
        
        return $slug;
    }
    
    /**
     * Criar time com validações
     */
    public function createTeam($data) {
        // Gerar slug se não fornecido
        if (empty($data['slug'])) {
            $data['slug'] = $this->generateSlug($data['nome']);
        }
        
        // Validações básicas
        if (empty($data['nome'])) {
            throw new Exception('Nome do time é obrigatório');
        }
        
        if (empty($data['grupo_id'])) {
            throw new Exception('Grupo é obrigatório');
        }
        
        if ($this->slugExists($data['slug'])) {
            throw new Exception('Slug já existe');
        }
        
        // Valores padrão
        $data['titulos_mundial'] = $data['titulos_mundial'] ?? 0;
        $data['created_at'] = date('Y-m-d H:i:s');
        $data['updated_at'] = date('Y-m-d H:i:s');
        
        return $this->create($data);
    }
    
    /**
     * Atualizar time com validações
     */
    public function updateTeam($id, $data) {
        // Gerar slug se não fornecido
        if (empty($data['slug']) && !empty($data['nome'])) {
            $data['slug'] = $this->generateSlug($data['nome'], $id);
        }
        
        // Verificar se slug já existe (excluindo o próprio)
        if (!empty($data['slug']) && $this->slugExists($data['slug'], $id)) {
            throw new Exception('Slug já existe');
        }
        
        $data['updated_at'] = date('Y-m-d H:i:s');
        
        return $this->update($id, $data);
    }
    
    /**
     * Obter times para select/options
     */
    public function getForSelect($groupId = null) {
        $sql = "SELECT id, nome, logo 
                FROM teams";
        $params = [];
        
        if ($groupId) {
            $sql .= " WHERE grupo_id = :grupo_id";
            $params['grupo_id'] = $groupId;
        }
        
        $sql .= " ORDER BY nome";
        
        $stmt = $this->executeQuery($sql, $params);
        return $stmt->fetchAll();
    }
    
    /**
     * Contar times por grupo
     */
    public function countByGroup() {
        $sql = "SELECT g.nome as grupo, COUNT(t.id) as total_times
                FROM `groups` g
                LEFT JOIN teams t ON g.id = t.grupo_id
                GROUP BY g.id, g.nome
                ORDER BY g.nome";
        
        $stmt = $this->executeQuery($sql);
        return $stmt->fetchAll();
    }
    
    /**
     * Obter ranking por títulos
     */
    public function getRankingByTitles() {
        $sql = "SELECT id, nome, logo, titulos_mundial, treinador,
                       (SELECT COUNT(*) FROM matches m 
                        WHERE (m.equipa_casa_id = t.id OR m.equipa_fora_id = t.id) 
                          AND m.status = 'terminado') as total_jogos
                FROM teams t
                WHERE titulos_mundial > 0
                ORDER BY titulos_mundial DESC, nome";
        
        $stmt = $this->executeQuery($sql);
        return $stmt->fetchAll();
    }
}
