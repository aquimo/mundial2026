<?php
/**
 * News Repository - Mundial 2026
 * Gerenciamento de notícias
 */

require_once __DIR__ . '/BaseRepository.php';

class NewsRepository extends BaseRepository {
    
    protected $table = 'news';
    
    /**
     * Obter todas as notícias ordenadas por data
     */
    public function allOrdered() {
        $sql = "SELECT * FROM news ORDER BY created_at DESC";
        $stmt = $this->executeQuery($sql);
        return $stmt->fetchAll();
    }
    
    /**
     * Obter notícias em destaque
     */
    public function getFeatured($limit = 5) {
        $sql = "SELECT * FROM news 
                WHERE destaque = 1 
                ORDER BY created_at DESC 
                LIMIT :limit";
        
        $stmt = $this->executeQuery($sql, ['limit' => $limit]);
        return $stmt->fetchAll();
    }
    
    /**
     * Obter notícias recentes
     */
    public function getLatest($limit = 10) {
        $sql = "SELECT * FROM news 
                ORDER BY created_at DESC 
                LIMIT :limit";
        
        $stmt = $this->executeQuery($sql, ['limit' => $limit]);
        return $stmt->fetchAll();
    }
    
    /**
     * Obter notícias por categoria
     */
    public function findByCategory($category, $limit = null) {
        $sql = "SELECT * FROM news 
                WHERE categoria = :categoria 
                ORDER BY created_at DESC";
        
        if ($limit) {
            $sql .= " LIMIT :limit";
        }
        
        $params = ['categoria' => $category];
        if ($limit) {
            $params['limit'] = $limit;
        }
        
        $stmt = $this->executeQuery($sql, $params);
        return $stmt->fetchAll();
    }
    
    /**
     * Obter notícias por slug
     */
    public function findBySlug($slug) {
        $sql = "SELECT * FROM news WHERE slug = :slug LIMIT 1";
        $stmt = $this->executeQuery($sql, ['slug' => $slug]);
        return $stmt->fetch();
    }
    
    /**
     * Buscar notícias
     */
    public function search($term, $limit = null) {
        $sql = "SELECT *, 
                       CASE 
                           WHEN titulo LIKE :term_exact THEN 100
                           WHEN titulo LIKE :term_start THEN 90
                           WHEN titulo LIKE :term_contains THEN 80
                           WHEN resumo LIKE :term_contains THEN 60
                           WHEN conteudo LIKE :term_contains THEN 40
                           ELSE 20
                       END as relevancia
                FROM news 
                WHERE titulo LIKE :term_contains 
                   OR resumo LIKE :term_contains 
                   OR conteudo LIKE :term_contains
                   OR tags LIKE :term_contains
                ORDER BY relevancia DESC, created_at DESC";
        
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
     * Obter notícias relacionadas
     */
    public function getRelated($newsId, $category, $limit = 5) {
        $sql = "SELECT * FROM news 
                WHERE id != :news_id 
                  AND categoria = :categoria 
                ORDER BY created_at DESC 
                LIMIT :limit";
        
        $stmt = $this->executeQuery($sql, [
            'news_id' => $newsId,
            'categoria' => $category,
            'limit' => $limit
        ]);
        
        return $stmt->fetchAll();
    }
    
    /**
     * Obter notícias por período
     */
    public function findByPeriod($startDate, $endDate, $limit = null) {
        $sql = "SELECT * FROM news 
                WHERE created_at BETWEEN :start_date AND :end_date 
                ORDER BY created_at DESC";
        
        if ($limit) {
            $sql .= " LIMIT :limit";
        }
        
        $params = [
            'start_date' => $startDate,
            'end_date' => $endDate
        ];
        
        if ($limit) {
            $params['limit'] = $limit;
        }
        
        $stmt = $this->executeQuery($sql, $params);
        return $stmt->fetchAll();
    }
    
    /**
     * Obter notícias populares (baseado em visualizações futuras)
     */
    public function getPopular($limit = 10) {
        $sql = "SELECT * FROM news 
                WHERE destaque = 1 
                  AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
                ORDER BY created_at DESC 
                LIMIT :limit";
        
        $stmt = $this->executeQuery($sql, ['limit' => $limit]);
        return $stmt->fetchAll();
    }
    
    /**
     * Obter notícias por autor
     */
    public function findByAuthor($author, $limit = null) {
        $sql = "SELECT * FROM news 
                WHERE autor = :autor 
                ORDER BY created_at DESC";
        
        if ($limit) {
            $sql .= " LIMIT :limit";
        }
        
        $params = ['autor' => $author];
        if ($limit) {
            $params['limit'] = $limit;
        }
        
        $stmt = $this->executeQuery($sql, $params);
        return $stmt->fetchAll();
    }
    
    /**
     * Obter notícias por tags
     */
    public function findByTag($tag, $limit = null) {
        $sql = "SELECT * FROM news 
                WHERE tags LIKE :tag 
                ORDER BY created_at DESC";
        
        if ($limit) {
            $sql .= " LIMIT :limit";
        }
        
        $params = ['tag' => '%' . $tag . '%'];
        if ($limit) {
            $params['limit'] = $limit;
        }
        
        $stmt = $this->executeQuery($sql, $params);
        return $stmt->fetchAll();
    }
    
    /**
     * Contar notícias por categoria
     */
    public function countByCategory() {
        $sql = "SELECT categoria, COUNT(*) as total 
                FROM news 
                GROUP BY categoria 
                ORDER BY total DESC";
        
        $stmt = $this->executeQuery($sql);
        return $stmt->fetchAll();
    }
    
    /**
     * Obter estatísticas das notícias
     */
    public function getStats() {
        $sql = "SELECT 
                    COUNT(*) as total,
                    COUNT(CASE WHEN destaque = 1 THEN 1 END) as destacadas,
                    COUNT(CASE WHEN created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) THEN 1 END) as ultima_semana,
                    COUNT(CASE WHEN created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) THEN 1 END) as ultimo_mes,
                    COUNT(CASE WHEN created_at >= DATE_SUB(NOW(), INTERVAL 1 YEAR) THEN 1 END) as ultimo_ano
                FROM news";
        
        $stmt = $this->executeQuery($sql);
        return $stmt->fetch();
    }
    
    /**
     * Verificar se slug já existe
     */
    public function slugExists($slug, $excludeId = null) {
        $sql = "SELECT COUNT(*) as count FROM news WHERE slug = :slug";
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
    public function generateSlug($title, $excludeId = null) {
        $slug = strtolower($title);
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
     * Criar notícia com validações
     */
    public function createNews($data) {
        // Gerar slug se não fornecido
        if (empty($data['slug'])) {
            $data['slug'] = $this->generateSlug($data['titulo']);
        }
        
        // Validações básicas
        if (empty($data['titulo'])) {
            throw new Exception('Título é obrigatório');
        }
        
        if (empty($data['resumo'])) {
            throw new Exception('Resumo é obrigatório');
        }
        
        if (empty($data['conteudo'])) {
            throw new Exception('Conteúdo é obrigatório');
        }
        
        if (empty($data['categoria'])) {
            throw new Exception('Categoria é obrigatória');
        }
        
        if ($this->slugExists($data['slug'])) {
            throw new Exception('Slug já existe');
        }
        
        // Valores padrão
        $data['destaque'] = $data['destaque'] ?? false;
        $data['autor'] = $data['autor'] ?? 'Mundial 2026';
        $data['tags'] = $data['tags'] ?? '';
        $data['created_at'] = date('Y-m-d H:i:s');
        $data['updated_at'] = date('Y-m-d H:i:s');
        
        return $this->create($data);
    }
    
    /**
     * Atualizar notícia com validações
     */
    public function updateNews($id, $data) {
        // Gerar slug se não fornecido
        if (empty($data['slug']) && !empty($data['titulo'])) {
            $data['slug'] = $this->generateSlug($data['titulo'], $id);
        }
        
        // Verificar se slug já existe (excluindo o próprio)
        if (!empty($data['slug']) && $this->slugExists($data['slug'], $id)) {
            throw new Exception('Slug já existe');
        }
        
        $data['updated_at'] = date('Y-m-d H:i:s');
        
        return $this->update($id, $data);
    }
    
    /**
     * Alternar destaque da notícia
     */
    public function toggleFeatured($id) {
        $sql = "UPDATE news 
                SET destaque = NOT destaque, 
                    updated_at = :updated_at 
                WHERE id = :id";
        
        $params = [
            'id' => $id,
            'updated_at' => date('Y-m-d H:i:s')
        ];
        
        $stmt = $this->executeQuery($sql, $params);
        return $stmt->rowCount();
    }
    
    /**
     * Obter notícias para página inicial
     */
    public function getHomePageNews() {
        $sql = "SELECT * FROM (
                    SELECT *, 1 as priority 
                    FROM news 
                    WHERE destaque = 1 
                    ORDER BY created_at DESC 
                    LIMIT 5
                ) as featured
                UNION
                SELECT * FROM (
                    SELECT *, 2 as priority 
                    FROM news 
                    WHERE destaque = 0 
                    ORDER BY created_at DESC 
                    LIMIT 10
                ) as regular
                ORDER BY priority, created_at DESC
                LIMIT 15";
        
        $stmt = $this->executeQuery($sql);
        return $stmt->fetchAll();
    }
    
    /**
     * Obter notícias com paginação
     */
    public function getPaginated($page = 1, $limit = 10, $category = null) {
        $offset = ($page - 1) * $limit;
        
        $sql = "SELECT * FROM news";
        $params = [];
        
        if ($category) {
            $sql .= " WHERE categoria = :categoria";
            $params['categoria'] = $category;
        }
        
        $sql .= " ORDER BY created_at DESC LIMIT :limit OFFSET :offset";
        $params['limit'] = $limit;
        $params['offset'] = $offset;
        
        $stmt = $this->executeQuery($sql, $params);
        return $stmt->fetchAll();
    }
    
    /**
     * Obter total de notícias para paginação
     */
    public function getTotalCount($category = null) {
        $sql = "SELECT COUNT(*) as total FROM news";
        $params = [];
        
        if ($category) {
            $sql .= " WHERE categoria = :categoria";
            $params['categoria'] = $category;
        }
        
        $stmt = $this->executeQuery($sql, $params);
        $result = $stmt->fetch();
        return (int) $result['total'];
    }
    
    /**
     * Obter categorias disponíveis
     */
    public function getCategories() {
        $sql = "SELECT DISTINCT categoria, COUNT(*) as total 
                FROM news 
                GROUP BY categoria 
                ORDER BY total DESC";
        
        $stmt = $this->executeQuery($sql);
        return $stmt->fetchAll();
    }
    
    /**
     * Obter nuvem de tags
     */
    public function getTagCloud($limit = 50) {
        $sql = "SELECT tags 
                FROM news 
                WHERE tags IS NOT NULL AND tags != ''
                ORDER BY created_at DESC 
                LIMIT :limit";
        
        $stmt = $this->executeQuery($sql, ['limit' => $limit]);
        $allTags = [];
        
        while ($row = $stmt->fetch()) {
            $tags = explode(',', $row['tags']);
            foreach ($tags as $tag) {
                $tag = trim($tag);
                if (!empty($tag)) {
                    if (!isset($allTags[$tag])) {
                        $allTags[$tag] = 0;
                    }
                    $allTags[$tag]++;
                }
            }
        }
        
        arsort($allTags);
        return $allTags;
    }
    
    /**
     * Deletar notícia e registros relacionados
     */
    public function deleteNews($id) {
        // Em um sistema completo, aqui deletaria:
        // - Comentários
        // - Visualizações
        // - Logs relacionados
        
        return $this->delete($id);
    }
}
