<?php
/**
 * Player Repository - Mundial 2026
 * Gerenciamento de jogadores
 */

require_once __DIR__ . '/BaseRepository.php';

class PlayerRepository extends BaseRepository {
    
    protected $table = 'players';
    
    /**
     * Obter todos os jogadores com informações do time
     */
    public function allWithTeam() {
        $sql = "SELECT p.*, 
                       t.nome as time_nome, t.slug as time_slug, t.logo as time_logo,
                       g.nome as grupo_nome
                FROM players p
                LEFT JOIN teams t ON p.team_id = t.id
                LEFT JOIN `groups` g ON t.grupo_id = g.id
                ORDER BY g.nome, t.nome, 
                         CASE p.posicao 
                            WHEN 'Goleiro' THEN 1
                            WHEN 'Zagueiro' THEN 2
                            WHEN 'Lateral' THEN 3
                            WHEN 'Volante' THEN 4
                            WHEN 'Meia' THEN 5
                            WHEN 'Atacante' THEN 6
                         END,
                         p.numero";
        
        $stmt = $this->executeQuery($sql);
        return $stmt->fetchAll();
    }
    
    /**
     * Obter jogador com detalhes completos
     */
    public function findWithDetails($id) {
        $sql = "SELECT p.*, 
                       t.nome as time_nome, t.slug as time_slug, t.logo as time_logo,
                       t.treinador as time_treinador,
                       g.nome as grupo_nome
                FROM players p
                LEFT JOIN teams t ON p.team_id = t.id
                LEFT JOIN `groups` g ON t.grupo_id = g.id
                WHERE p.id = :id
                LIMIT 1";
        
        $stmt = $this->executeQuery($sql, ['id' => $id]);
        return $stmt->fetch();
    }
    
    /**
     * Obter jogadores por time
     */
    public function findByTeam($teamId) {
        $sql = "SELECT p.*, 
                       t.nome as time_nome, t.slug as time_slug, t.logo as time_logo
                FROM players p
                LEFT JOIN teams t ON p.team_id = t.id
                WHERE p.team_id = :team_id
                ORDER BY 
                    CASE p.posicao 
                        WHEN 'Goleiro' THEN 1
                        WHEN 'Zagueiro' THEN 2
                        WHEN 'Lateral' THEN 3
                        WHEN 'Volante' THEN 4
                        WHEN 'Meia' THEN 5
                        WHEN 'Atacante' THEN 6
                    END,
                    p.numero";
        
        $stmt = $this->executeQuery($sql, ['team_id' => $teamId]);
        return $stmt->fetchAll();
    }
    
    /**
     * Obter jogadores por posição
     */
    public function findByPosition($position, $limit = null) {
        $sql = "SELECT p.*, 
                       t.nome as time_nome, t.slug as time_slug, t.logo as time_logo,
                       g.nome as grupo_nome
                FROM players p
                LEFT JOIN teams t ON p.team_id = t.id
                LEFT JOIN `groups` g ON t.grupo_id = g.id
                WHERE p.posicao = :posicao
                ORDER BY t.nome, p.numero";
        
        if ($limit) {
            $sql .= " LIMIT :limit";
        }
        
        $params = ['posicao' => $position];
        if ($limit) {
            $params['limit'] = $limit;
        }
        
        $stmt = $this->executeQuery($sql, $params);
        return $stmt->fetchAll();
    }
    
    /**
     * Obter jogadores por grupo
     */
    public function findByGroup($groupLetter) {
        $sql = "SELECT p.*, 
                       t.nome as time_nome, t.slug as time_slug, t.logo as time_logo
                FROM players p
                LEFT JOIN teams t ON p.team_id = t.id
                LEFT JOIN `groups` g ON t.grupo_id = g.id
                WHERE g.nome = :grupo_nome
                ORDER BY g.nome, t.nome, 
                         CASE p.posicao 
                            WHEN 'Goleiro' THEN 1
                            WHEN 'Zagueiro' THEN 2
                            WHEN 'Lateral' THEN 3
                            WHEN 'Volante' THEN 4
                            WHEN 'Meia' THEN 5
                            WHEN 'Atacante' THEN 6
                         END,
                         p.numero";
        
        $stmt = $this->executeQuery($sql, ['grupo_nome' => $groupLetter]);
        return $stmt->fetchAll();
    }
    
    /**
     * Buscar jogadores
     */
    public function search($term, $limit = null) {
        $sql = "SELECT p.*, 
                       t.nome as time_nome, t.slug as time_slug, t.logo as time_logo,
                       g.nome as grupo_nome,
                       CASE 
                           WHEN p.nome LIKE :term_exact THEN 100
                           WHEN p.nome LIKE :term_start THEN 90
                           WHEN p.nome LIKE :term_contains THEN 80
                           WHEN p.descricao LIKE :term_contains THEN 60
                           ELSE 40
                       END as relevancia
                FROM players p
                LEFT JOIN teams t ON p.team_id = t.id
                LEFT JOIN `groups` g ON t.grupo_id = g.id
                WHERE p.nome LIKE :term_contains 
                   OR p.descricao LIKE :term_contains
                ORDER BY relevancia DESC, t.nome, p.numero";
        
        $params = [
            'term_exact' => $term,
            'term_start' => $term . '%',
            'term_contains' => '%' . $term . '%'
        ];
        
        if ($limit) {
            $sql .= " LIMIT :limit";
            $params['limit'] = $limit;
        }
        
        $stmt = $this->executeQuery($sql, $params);
        return $stmt->fetchAll();
    }
    
    /**
     * Obter jogadores por idade
     */
    public function findByAgeRange($minAge, $maxAge) {
        $sql = "SELECT p.*, 
                       t.nome as time_nome, t.slug as time_slug, t.logo as time_logo
                FROM players p
                LEFT JOIN teams t ON p.team_id = t.id
                WHERE p.idade BETWEEN :min_idade AND :max_idade
                ORDER BY p.idade, t.nome, p.numero";
        
        $stmt = $this->executeQuery($sql, [
            'min_idade' => $minAge,
            'max_idade' => $maxAge
        ]);
        
        return $stmt->fetchAll();
    }
    
    /**
     * Obter jogadores mais velhos
     */
    public function getOldest($limit = 10) {
        $sql = "SELECT p.*, 
                       t.nome as time_nome, t.slug as time_slug, t.logo as time_logo
                FROM players p
                LEFT JOIN teams t ON p.team_id = t.id
                ORDER BY p.idade DESC
                LIMIT :limit";
        
        $stmt = $this->executeQuery($sql, ['limit' => $limit]);
        return $stmt->fetchAll();
    }
    
    /**
     * Obter jogadores mais novos
     */
    public function getYoungest($limit = 10) {
        $sql = "SELECT p.*, 
                       t.nome as time_nome, t.slug as time_slug, t.logo as time_logo
                FROM players p
                LEFT JOIN teams t ON p.team_id = t.id
                ORDER BY p.idade ASC
                LIMIT :limit";
        
        $stmt = $this->executeQuery($sql, ['limit' => $limit]);
        return $stmt->fetchAll();
    }
    
    /**
     * Obter estatísticas dos jogadores por posição
     */
    public function getStatsByPosition() {
        $sql = "SELECT 
                    posicao,
                    COUNT(*) as total_jogadores,
                    AVG(idade) as idade_media,
                    MIN(idade) as idade_minima,
                    MAX(idade) as idade_maxima,
                    COUNT(DISTINCT team_id) as total_times
                FROM players
                GROUP BY posicao
                ORDER BY 
                    CASE posicao 
                        WHEN 'Goleiro' THEN 1
                        WHEN 'Zagueiro' THEN 2
                        WHEN 'Lateral' THEN 3
                        WHEN 'Volante' THEN 4
                        WHEN 'Meia' THEN 5
                        WHEN 'Atacante' THEN 6
                    END";
        
        $stmt = $this->executeQuery($sql);
        return $stmt->fetchAll();
    }
    
    /**
     * Obter estatísticas dos jogadores por time
     */
    public function getStatsByTeam($teamId) {
        $sql = "SELECT 
                    COUNT(*) as total_jogadores,
                    AVG(idade) as idade_media,
                    MIN(idade) as idade_minima,
                    MAX(idade) as idade_maxima,
                    COUNT(CASE WHEN posicao = 'Goleiro' THEN 1 END) as goleiros,
                    COUNT(CASE WHEN posicao = 'Zagueiro' THEN 1 END) as zagueiros,
                    COUNT(CASE WHEN posicao = 'Lateral' THEN 1 END) as laterais,
                    COUNT(CASE WHEN posicao = 'Volante' THEN 1 END) as volantes,
                    COUNT(CASE WHEN posicao = 'Meia' THEN 1 END) as meias,
                    COUNT(CASE WHEN posicao = 'Atacante' THEN 1 END) as atacantes
                FROM players
                WHERE team_id = :team_id";
        
        $stmt = $this->executeQuery($sql, ['team_id' => $teamId]);
        return $stmt->fetch();
    }
    
    /**
     * Verificar se número de camisa já existe no time
     */
    public function numberExists($teamId, $number, $excludeId = null) {
        $sql = "SELECT COUNT(*) as count FROM players 
                WHERE team_id = :team_id AND numero = :numero";
        $params = ['team_id' => $teamId, 'numero' => $number];
        
        if ($excludeId) {
            $sql .= " AND id != :exclude_id";
            $params['exclude_id'] = $excludeId;
        }
        
        $stmt = $this->executeQuery($sql, $params);
        $result = $stmt->fetch();
        return $result['count'] > 0;
    }
    
    /**
     * Verificar se slug já existe
     */
    public function slugExists($slug, $excludeId = null) {
        $sql = "SELECT COUNT(*) as count FROM players WHERE slug = :slug";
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
     * Criar jogador com validações
     */
    public function createPlayer($data) {
        // Gerar slug se não fornecido
        if (empty($data['slug'])) {
            $data['slug'] = $this->generateSlug($data['nome']);
        }
        
        // Validações básicas
        if (empty($data['nome'])) {
            throw new Exception('Nome do jogador é obrigatório');
        }
        
        if (empty($data['team_id'])) {
            throw new Exception('Time é obrigatório');
        }
        
        if (empty($data['posicao'])) {
            throw new Exception('Posição é obrigatória');
        }
        
        if (empty($data['numero']) || $data['numero'] < 1 || $data['numero'] > 99) {
            throw new Exception('Número deve estar entre 1 e 99');
        }
        
        if ($this->numberExists($data['team_id'], $data['numero'])) {
            throw new Exception('Número de camisa já existe neste time');
        }
        
        if ($this->slugExists($data['slug'])) {
            throw new Exception('Slug já existe');
        }
        
        // Valores padrão
        $data['idade'] = $data['idade'] ?? null;
        $data['created_at'] = date('Y-m-d H:i:s');
        $data['updated_at'] = date('Y-m-d H:i:s');
        
        return $this->create($data);
    }
    
    /**
     * Atualizar jogador com validações
     */
    public function updatePlayer($id, $data) {
        // Gerar slug se não fornecido
        if (empty($data['slug']) && !empty($data['nome'])) {
            $data['slug'] = $this->generateSlug($data['nome'], $id);
        }
        
        // Verificar número se fornecido
        if (isset($data['numero'])) {
            if ($data['numero'] < 1 || $data['numero'] > 99) {
                throw new Exception('Número deve estar entre 1 e 99');
            }
            
            // Obter team_id atual se não fornecido
            if (!isset($data['team_id'])) {
                $current = $this->find($id);
                $data['team_id'] = $current['team_id'];
            }
            
            if ($this->numberExists($data['team_id'], $data['numero'], $id)) {
                throw new Exception('Número de camisa já existe neste time');
            }
        }
        
        // Verificar se slug já existe (excluindo o próprio)
        if (!empty($data['slug']) && $this->slugExists($data['slug'], $id)) {
            throw new Exception('Slug já existe');
        }
        
        $data['updated_at'] = date('Y-m-d H:i:s');
        
        return $this->update($id, $data);
    }
    
    /**
     * Obter capitães (jogadores com números baixos por posição)
     */
    public function getCaptains($teamId = null) {
        $sql = "SELECT p.*, 
                       t.nome as time_nome, t.slug as time_slug, t.logo as time_logo
                FROM players p
                LEFT JOIN teams t ON p.team_id = t.id";
        
        $params = [];
        
        if ($teamId) {
            $sql .= " WHERE p.team_id = :team_id";
            $params['team_id'] = $teamId;
        }
        
        $sql .= " ORDER BY 
                    CASE p.posicao 
                        WHEN 'Goleiro' THEN 1
                        WHEN 'Zagueiro' THEN 2
                        WHEN 'Lateral' THEN 3
                        WHEN 'Volante' THEN 4
                        WHEN 'Meia' THEN 5
                        WHEN 'Atacante' THEN 6
                    END,
                    p.numero";
        
        $stmt = $this->executeQuery($sql, $params);
        $allPlayers = $stmt->fetchAll();
        
        // Selecionar possíveis capitães (números mais baixos por posição)
        $captains = [];
        $positions = ['Goleiro', 'Zagueiro', 'Lateral', 'Volante', 'Meia', 'Atacante'];
        
        foreach ($positions as $position) {
            foreach ($allPlayers as $player) {
                if ($player['posicao'] === $position) {
                    $captains[] = $player;
                    break; // Pega o primeiro (número mais baixo) de cada posição
                }
            }
        }
        
        return $captains;
    }
    
    /**
     * Obter jogadores para select/options
     */
    public function getForSelect($teamId = null) {
        $sql = "SELECT id, nome, numero, posicao 
                FROM players";
        $params = [];
        
        if ($teamId) {
            $sql .= " WHERE team_id = :team_id";
            $params['team_id'] = $teamId;
        }
        
        $sql .= " ORDER BY nome";
        
        $stmt = $this->executeQuery($sql, $params);
        return $stmt->fetchAll();
    }
    
    /**
     * Obter jogadores destacados
     */
    public function getFeatured($limit = 10) {
        $sql = "SELECT p.*, 
                       t.nome as time_nome, t.slug as time_slug, t.logo as time_logo,
                       t.titulos_mundial as time_titulos
                FROM players p
                LEFT JOIN teams t ON p.team_id = t.id
                WHERE t.titulos_mundial > 0
                ORDER BY t.titulos_mundial DESC, t.nome, p.numero
                LIMIT :limit";
        
        $stmt = $this->executeQuery($sql, ['limit' => $limit]);
        return $stmt->fetchAll();
    }
    
    /**
     * Contar jogadores por time
     */
    public function countByTeam() {
        $sql = "SELECT team_id, t.nome as time_nome, COUNT(*) as total_jogadores
                FROM players p
                LEFT JOIN teams t ON p.team_id = t.id
                GROUP BY team_id, t.nome
                ORDER BY t.nome";
        
        $stmt = $this->executeQuery($sql);
        return $stmt->fetchAll();
    }
    
    /**
     * Obter distribuição etária
     */
    public function getAgeDistribution() {
        $sql = "SELECT 
                    CASE 
                        WHEN idade < 20 THEN 'Até 19 anos'
                        WHEN idade BETWEEN 20 AND 24 THEN '20-24 anos'
                        WHEN idade BETWEEN 25 AND 29 THEN '25-29 anos'
                        WHEN idade BETWEEN 30 AND 34 THEN '30-34 anos'
                        ELSE '35+ anos'
                    END as faixa_etaria,
                    COUNT(*) as total
                FROM players
                WHERE idade IS NOT NULL
                GROUP BY faixa_etaria
                ORDER BY 
                    CASE 
                        WHEN idade < 20 THEN 1
                        WHEN idade BETWEEN 20 AND 24 THEN 2
                        WHEN idade BETWEEN 25 AND 29 THEN 3
                        WHEN idade BETWEEN 30 AND 34 THEN 4
                        ELSE 5
                    END";
        
        $stmt = $this->executeQuery($sql);
        return $stmt->fetchAll();
    }
}
