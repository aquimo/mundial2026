<?php
/**
 * Stadium Repository - Mundial 2026
 * Gerenciamento de estádios
 */

require_once __DIR__ . '/BaseRepository.php';

class StadiumRepository extends BaseRepository {
    
    protected $table = 'stadiums';
    
    /**
     * Obter todos os estádios com contagem de jogos
     */
    public function allWithMatchCount() {
        $sql = "SELECT s.*, 
                       COUNT(m.id) as total_jogos,
                       MIN(m.data_jogo) as primeiro_jogo,
                       MAX(m.data_jogo) as ultimo_jogo
                FROM stadiums s
                LEFT JOIN matches m ON s.id = m.estadio_id
                GROUP BY s.id
                ORDER BY s.nome";
        
        $stmt = $this->executeQuery($sql);
        return $stmt->fetchAll();
    }
    
    /**
     * Obter estádio com detalhes completos
     */
    public function findWithDetails($id) {
        $sql = "SELECT s.*, 
                       COUNT(m.id) as total_jogos,
                       COUNT(CASE WHEN m.status = 'terminado' THEN 1 END) as jogos_realizados,
                       MIN(m.data_jogo) as primeiro_jogo,
                       MAX(m.data_jogo) as ultimo_jogo,
                       GROUP_CONCAT(DISTINCT tc.nome ORDER BY tc.nome) as times_visitantes
                FROM stadiums s
                LEFT JOIN matches m ON s.id = m.estadio_id
                LEFT JOIN teams tc ON (m.equipa_casa_id = tc.id OR m.equipa_fora_id = tc.id)
                WHERE s.id = :id
                GROUP BY s.id
                LIMIT 1";
        
        $stmt = $this->executeQuery($sql, ['id' => $id]);
        $stadium = $stmt->fetch();
        
        if ($stadium) {
            // Obter jogos do estádio
            $stadium['jogos'] = $this->getStadiumMatches($id);
        }
        
        return $stadium;
    }
    
    /**
     * Obter estádios por país
     */
    public function findByCountry($country) {
        $sql = "SELECT s.*, COUNT(m.id) as total_jogos
                FROM stadiums s
                LEFT JOIN matches m ON s.id = m.estadio_id
                WHERE s.pais = :pais
                GROUP BY s.id
                ORDER BY s.nome";
        
        $stmt = $this->executeQuery($sql, ['pais' => $country]);
        return $stmt->fetchAll();
    }
    
    /**
     * Obter estádios por cidade
     */
    public function findByCity($city) {
        $sql = "SELECT s.*, COUNT(m.id) as total_jogos
                FROM stadiums s
                LEFT JOIN matches m ON s.id = m.estadio_id
                WHERE s.cidade = :cidade
                GROUP BY s.id
                ORDER BY s.nome";
        
        $stmt = $this->executeQuery($sql, ['cidade' => $city]);
        return $stmt->fetchAll();
    }
    
    /**
     * Obter jogos de um estádio
     */
    public function getStadiumMatches($stadiumId, $limit = null) {
        $sql = "SELECT m.*, 
                       tc.nome as equipa_casa_nome, tc.logo as equipa_casa_logo,
                       tf.nome as equipa_fora_nome, tf.logo as equipa_fora_logo,
                       g.nome as grupo_nome
                FROM matches m
                LEFT JOIN teams tc ON m.equipa_casa_id = tc.id
                LEFT JOIN teams tf ON m.equipa_fora_id = tf.id
                LEFT JOIN `groups` g ON tc.grupo_id = g.id
                WHERE m.estadio_id = :estadio_id
                ORDER BY m.data_jogo, m.hora_jogo";
        
        if ($limit) {
            $sql .= " LIMIT :limit";
        }
        
        $params = ['estadio_id' => $stadiumId];
        if ($limit) {
            $params['limit'] = $limit;
        }
        
        $stmt = $this->executeQuery($sql, $params);
        return $stmt->fetchAll();
    }
    
    /**
     * Obter próximos jogos de um estádio
     */
    public function getUpcomingMatches($stadiumId, $limit = 5) {
        $sql = "SELECT m.*, 
                       tc.nome as equipa_casa_nome, tc.logo as equipa_casa_logo,
                       tf.nome as equipa_fora_nome, tf.logo as equipa_fora_logo
                FROM matches m
                LEFT JOIN teams tc ON m.equipa_casa_id = tc.id
                LEFT JOIN teams tf ON m.equipa_fora_id = tf.id
                WHERE m.estadio_id = :estadio_id
                  AND m.data_jogo >= CURDATE()
                ORDER BY m.data_jogo, m.hora_jogo
                LIMIT :limit";
        
        $stmt = $this->executeQuery($sql, [
            'estadio_id' => $stadiumId,
            'limit' => $limit
        ]);
        
        return $stmt->fetchAll();
    }
    
    /**
     * Buscar estádios
     */
    public function search($term) {
        $sql = "SELECT s.*, COUNT(m.id) as total_jogos
                FROM stadiums s
                LEFT JOIN matches m ON s.id = m.estadio_id
                WHERE s.nome LIKE :term 
                   OR s.cidade LIKE :term 
                   OR s.pais LIKE :term 
                   OR s.descricao LIKE :term
                GROUP BY s.id
                ORDER BY 
                    CASE WHEN s.nome LIKE :term_exact THEN 1 ELSE 2 END,
                    s.nome";
        
        $params = [
            'term' => "%{$term}%",
            'term_exact' => "{$term}%"
        ];
        
        $stmt = $this->executeQuery($sql, $params);
        return $stmt->fetchAll();
    }
    
    /**
     * Obter estádios ordenados por capacidade
     */
    public function orderByCapacity($order = 'DESC') {
        $sql = "SELECT s.*, COUNT(m.id) as total_jogos
                FROM stadiums s
                LEFT JOIN matches m ON s.id = m.estadio_id
                GROUP BY s.id
                ORDER BY s.capacidade {$order}";
        
        $stmt = $this->executeQuery($sql);
        return $stmt->fetchAll();
    }
    
    /**
     * Obter maiores estádios
     */
    public function getLargest($limit = 10) {
        return $this->orderByCapacity('DESC');
    }
    
    /**
     * Obter menores estádios
     */
    public function getSmallest($limit = 10) {
        return $this->orderByCapacity('ASC');
    }
    
    /**
     * Obter estatísticas dos estádios
     */
    public function getStadiumStats($stadiumId) {
        $sql = "SELECT 
                    s.*,
                    COUNT(m.id) as total_jogos,
                    COUNT(CASE WHEN m.status = 'terminado' THEN 1 END) as jogos_realizados,
                    COUNT(CASE WHEN m.status = 'terminado' AND m.golos_casa + m.golos_fora > 0 THEN 1 END) as jogos_com_gols,
                    SUM(CASE WHEN m.status = 'terminado' THEN m.golos_casa + m.golos_fora ELSE 0 END) as total_gols,
                    AVG(CASE WHEN m.status = 'terminado' THEN m.golos_casa + m.golos_fora ELSE NULL END) as media_gols,
                    MIN(m.data_jogo) as primeiro_jogo,
                    MAX(m.data_jogo) as ultimo_jogo,
                    GROUP_CONCAT(DISTINCT tc.nome ORDER BY tc.nome) as times_visitantes
                FROM stadiums s
                LEFT JOIN matches m ON s.id = m.estadio_id
                LEFT JOIN teams tc ON (m.equipa_casa_id = tc.id OR m.equipa_fora_id = tc.id)
                WHERE s.id = :stadium_id
                GROUP BY s.id
                LIMIT 1";
        
        $stmt = $this->executeQuery($sql, ['stadium_id' => $stadiumId]);
        return $stmt->fetch();
    }
    
    /**
     * Obter estatísticas gerais de todos os estádios
     */
    public function getAllStats() {
        $sql = "SELECT 
                    COUNT(*) as total_estadios,
                    SUM(capacidade) as capacidade_total,
                    AVG(capacidade) as capacidade_media,
                    MAX(capacidade) as capacidade_maxima,
                    MIN(capacidade) as capacidade_minima,
                    COUNT(DISTINCT pais) as total_paises,
                    COUNT(DISTINCT cidade) as total_cidades
                FROM stadiums";
        
        $stmt = $this->executeQuery($sql);
        return $stmt->fetch();
    }
    
    /**
     * Obter estádios por país com estatísticas
     */
    public function getStatsByCountry() {
        $sql = "SELECT 
                    pais,
                    COUNT(*) as total_estadios,
                    SUM(capacidade) as capacidade_total,
                    AVG(capacidade) as capacidade_media,
                    MAX(capacidade) as capacidade_maxima
                FROM stadiums
                GROUP BY pais
                ORDER BY total_estadios DESC, capacidade_total DESC";
        
        $stmt = $this->executeQuery($sql);
        return $stmt->fetchAll();
    }
    
    /**
     * Verificar se slug já existe
     */
    public function slugExists($slug, $excludeId = null) {
        $sql = "SELECT COUNT(*) as count FROM stadiums WHERE slug = :slug";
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
     * Criar estádio com validações
     */
    public function createStadium($data) {
        // Gerar slug se não fornecido
        if (empty($data['slug'])) {
            $data['slug'] = $this->generateSlug($data['nome']);
        }
        
        // Validações básicas
        if (empty($data['nome'])) {
            throw new Exception('Nome do estádio é obrigatório');
        }
        
        if (empty($data['cidade'])) {
            throw new Exception('Cidade é obrigatória');
        }
        
        if (empty($data['pais'])) {
            throw new Exception('País é obrigatório');
        }
        
        if (empty($data['capacidade']) || $data['capacidade'] <= 0) {
            throw new Exception('Capacidade deve ser maior que zero');
        }
        
        if ($this->slugExists($data['slug'])) {
            throw new Exception('Slug já existe');
        }
        
        $data['created_at'] = date('Y-m-d H:i:s');
        $data['updated_at'] = date('Y-m-d H:i:s');
        
        return $this->create($data);
    }
    
    /**
     * Atualizar estádio com validações
     */
    public function updateStadium($id, $data) {
        // Gerar slug se não fornecido
        if (empty($data['slug']) && !empty($data['nome'])) {
            $data['slug'] = $this->generateSlug($data['nome'], $id);
        }
        
        // Verificar se slug já existe (excluindo o próprio)
        if (!empty($data['slug']) && $this->slugExists($data['slug'], $id)) {
            throw new Exception('Slug já existe');
        }
        
        if (isset($data['capacidade']) && $data['capacidade'] <= 0) {
            throw new Exception('Capacidade deve ser maior que zero');
        }
        
        $data['updated_at'] = date('Y-m-d H:i:s');
        
        return $this->update($id, $data);
    }
    
    /**
     * Obter estádios para select/options
     */
    public function getForSelect($country = null) {
        $sql = "SELECT id, nome, cidade, pais, capacidade 
                FROM stadiums";
        $params = [];
        
        if ($country) {
            $sql .= " WHERE pais = :pais";
            $params['pais'] = $country;
        }
        
        $sql .= " ORDER BY nome";
        
        $stmt = $this->executeQuery($sql, $params);
        return $stmt->fetchAll();
    }
    
    /**
     * Obter cidades disponíveis
     */
    public function getCities() {
        $sql = "SELECT DISTINCT cidade, pais, COUNT(*) as total_estadios
                FROM stadiums
                GROUP BY cidade, pais
                ORDER BY pais, cidade";
        
        $stmt = $this->executeQuery($sql);
        return $stmt->fetchAll();
    }
    
    /**
     * Obter países disponíveis
     */
    public function getCountries() {
        $sql = "SELECT DISTINCT pais, COUNT(*) as total_estadios, SUM(capacidade) as capacidade_total
                FROM stadiums
                GROUP BY pais
                ORDER BY total_estadios DESC, pais";
        
        $stmt = $this->executeQuery($sql);
        return $stmt->fetchAll();
    }
    
    /**
     * Obter estádios com jogos em determinada data
     */
    public function findByMatchDate($date) {
        $sql = "SELECT DISTINCT s.*, 
                       COUNT(m.id) as jogos_no_dia
                FROM stadiums s
                INNER JOIN matches m ON s.id = m.estadio_id
                WHERE m.data_jogo = :date
                GROUP BY s.id
                ORDER BY s.nome";
        
        $stmt = $this->executeQuery($sql, ['date' => $date]);
        return $stmt->fetchAll();
    }
    
    /**
     * Obter estádios mais movimentados
     */
    public function getMostActive($limit = 10) {
        $sql = "SELECT s.*, COUNT(m.id) as total_jogos
                FROM stadiums s
                LEFT JOIN matches m ON s.id = m.estadio_id
                GROUP BY s.id
                HAVING total_jogos > 0
                ORDER BY total_jogos DESC
                LIMIT :limit";
        
        $stmt = $this->executeQuery($sql, ['limit' => $limit]);
        return $stmt->fetchAll();
    }
    
    /**
     * Obter capacidade total por país
     */
    public function getCapacityByCountry() {
        $sql = "SELECT 
                    pais,
                    COUNT(*) as total_estadios,
                    SUM(capacidade) as capacidade_total,
                    ROUND(AVG(capacidade)) as capacidade_media
                FROM stadiums
                GROUP BY pais
                ORDER BY capacidade_total DESC";
        
        $stmt = $this->executeQuery($sql);
        return $stmt->fetchAll();
    }
}
