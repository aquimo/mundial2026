<?php
/**
 * Favorite Repository - Mundial 2026
 * Gerenciamento de favoritos dos usuários
 */

require_once __DIR__ . '/BaseRepository.php';

class FavoriteRepository extends BaseRepository {
    
    protected $table = 'favorites';
    
    /**
     * Adicionar favorito
     */
    public function addFavorite($userId, $type, $referenceId) {
        $sql = "INSERT INTO favorites (user_id, tipo, referencia_id) 
                VALUES (:user_id, :tipo, :referencia_id)
                ON DUPLICATE KEY UPDATE created_at = CURRENT_TIMESTAMP";
        
        $params = [
            ':user_id' => $userId,
            ':tipo' => $type,
            ':referencia_id' => $referenceId
        ];
        
        return $this->execute($sql, $params);
    }
    
    /**
     * Remover favorito
     */
    public function removeFavorite($userId, $type, $referenceId) {
        $sql = "DELETE FROM favorites 
                WHERE user_id = :user_id AND tipo = :tipo AND referencia_id = :referencia_id";
        
        $params = [
            ':user_id' => $userId,
            ':tipo' => $type,
            ':referencia_id' => $referenceId
        ];
        
        return $this->execute($sql, $params);
    }
    
    /**
     * Verificar se é favorito
     */
    public function isFavorite($userId, $type, $referenceId) {
        $sql = "SELECT id FROM favorites 
                WHERE user_id = :user_id AND tipo = :tipo AND referencia_id = :referencia_id";
        
        $params = [
            ':user_id' => $userId,
            ':tipo' => $type,
            ':referencia_id' => $referenceId
        ];
        
        $result = $this->query($sql, $params);
        return !empty($result);
    }
    
    /**
     * Obter favoritos do usuário
     */
    public function getUserFavorites($userId, $type = null, $limit = 20, $offset = 0) {
        $sql = "SELECT f.*, 
                CASE 
                    WHEN f.tipo = 'team' THEN t.nome
                    WHEN f.tipo = 'match' THEN CONCAT(t1.nome, ' x ', t2.nome)
                    WHEN f.tipo = 'news' THEN n.titulo
                    WHEN f.tipo = 'player' THEN p.nome
                    WHEN f.tipo = 'stadium' THEN s.nome
                END as title,
                CASE 
                    WHEN f.tipo = 'team' THEN t.logo
                    WHEN f.tipo = 'news' THEN n.imagem
                    WHEN f.tipo = 'player' THEN p.foto
                    WHEN f.tipo = 'stadium' THEN s.imagem
                END as image
                FROM favorites f
                LEFT JOIN teams t ON f.tipo = 'team' AND f.referencia_id = t.id
                LEFT JOIN matches m ON f.tipo = 'match' AND f.referencia_id = m.id
                LEFT JOIN teams t1 ON f.tipo = 'match' AND f.referencia_id = m.id AND m.equipa_casa = t1.id
                LEFT JOIN teams t2 ON f.tipo = 'match' AND f.referencia_id = m.id AND m.equipa_fora = t2.id
                LEFT JOIN news n ON f.tipo = 'news' AND f.referencia_id = n.id
                LEFT JOIN players p ON f.tipo = 'player' AND f.referencia_id = p.id
                LEFT JOIN stadiums s ON f.tipo = 'stadium' AND f.referencia_id = s.id
                WHERE f.user_id = :user_id";
        
        $params = [':user_id' => $userId];
        
        if ($type) {
            $sql .= " AND f.tipo = :tipo";
            $params[':tipo'] = $type;
        }
        
        $sql .= " ORDER BY f.created_at DESC LIMIT :limit OFFSET :offset";
        $params[':limit'] = $limit;
        $params[':offset'] = $offset;
        
        return $this->query($sql, $params);
    }
    
    /**
     * Contar favoritos do usuário
     */
    public function countUserFavorites($userId, $type = null) {
        $sql = "SELECT COUNT(*) as total FROM favorites WHERE user_id = :user_id";
        $params = [':user_id' => $userId];
        
        if ($type) {
            $sql .= " AND tipo = :tipo";
            $params[':tipo'] = $type;
        }
        
        $result = $this->query($sql, $params);
        return $result ? $result[0]['total'] : 0;
    }
    
    /**
     * Obter favoritos por tipo
     */
    public function getFavoritesByType($userId, $type, $limit = 10) {
        return $this->getUserFavorites($userId, $type, $limit);
    }
    
    /**
     * Obter times favoritos do usuário
     */
    public function getFavoriteTeams($userId) {
        $sql = "SELECT t.*, f.created_at as favorited_at
                FROM favorites f
                JOIN teams t ON f.tipo = 'team' AND f.referencia_id = t.id
                WHERE f.user_id = :user_id
                ORDER BY f.created_at DESC";
        
        return $this->query($sql, [':user_id' => $userId]);
    }
    
    /**
     * Obter jogos favoritos do usuário
     */
    public function getFavoriteMatches($userId) {
        $sql = "SELECT m.*, f.created_at as favorited_at,
                t1.nome as equipe_casa_nome, t1.logo as equipe_casa_logo,
                t2.nome as equipe_fora_nome, t2.logo as equipe_fora_logo
                FROM favorites f
                JOIN matches m ON f.tipo = 'match' AND f.referencia_id = m.id
                JOIN teams t1 ON m.equipa_casa = t1.id
                JOIN teams t2 ON m.equipa_fora = t2.id
                WHERE f.user_id = :user_id
                ORDER BY m.data, m.hora";
        
        return $this->query($sql, [':user_id' => $userId]);
    }
    
    /**
     * Obter notícias favoritas do usuário
     */
    public function getFavoriteNews($userId, $limit = 10) {
        $sql = "SELECT n.*, f.created_at as favorited_at
                FROM favorites f
                JOIN news n ON f.tipo = 'news' AND f.referencia_id = n.id
                WHERE f.user_id = :user_id
                ORDER BY f.created_at DESC
                LIMIT :limit";
        
        return $this->query($sql, [':user_id' => $userId, ':limit' => $limit]);
    }
    
    /**
     * Obter jogadores favoritos do usuário
     */
    public function getFavoritePlayers($userId) {
        $sql = "SELECT p.*, t.nome as equipe_nome, t.logo as equipe_logo, f.created_at as favorited_at
                FROM favorites f
                JOIN players p ON f.tipo = 'player' AND f.referencia_id = p.id
                JOIN teams t ON p.team_id = t.id
                WHERE f.user_id = :user_id
                ORDER BY f.created_at DESC";
        
        return $this->query($sql, [':user_id' => $userId]);
    }
    
    /**
     * Obter estatísticas de favoritos
     */
    public function getFavoriteStats($userId) {
        $sql = "SELECT 
                COUNT(*) as total,
                COUNT(CASE WHEN tipo = 'team' THEN 1 END) as teams,
                COUNT(CASE WHEN tipo = 'match' THEN 1 END) as matches,
                COUNT(CASE WHEN tipo = 'news' THEN 1 END) as news,
                COUNT(CASE WHEN tipo = 'player' THEN 1 END) as players,
                COUNT(CASE WHEN tipo = 'stadium' THEN 1 END) as stadiums
                FROM favorites
                WHERE user_id = :user_id";
        
        $result = $this->query($sql, [':user_id' => $userId]);
        return $result ? $result[0] : null;
    }
    
    /**
     * Obter usuários que favoritaram um item
     */
    public function getUsersWhoFavorited($type, $referenceId, $limit = 10) {
        $sql = "SELECT u.id, u.nome, u.username, u.avatar, f.created_at
                FROM favorites f
                JOIN users u ON f.user_id = u.id
                WHERE f.tipo = :tipo AND f.referencia_id = :referencia_id AND u.ativo = 1
                ORDER BY f.created_at DESC
                LIMIT :limit";
        
        $params = [
            ':tipo' => $type,
            ':referencia_id' => $referenceId,
            ':limit' => $limit
        ];
        
        return $this->query($sql, $params);
    }
    
    /**
     * Contar quantos usuários favoritaram um item
     */
    public function countFavoritesForItem($type, $referenceId) {
        $sql = "SELECT COUNT(*) as total 
                FROM favorites f
                JOIN users u ON f.user_id = u.id
                WHERE f.tipo = :tipo AND f.referencia_id = :referencia_id AND u.ativo = 1";
        
        $params = [
            ':tipo' => $type,
            ':referencia_id' => $referenceId
        ];
        
        $result = $this->query($sql, $params);
        return $result ? $result[0]['total'] : 0;
    }
    
    /**
     * Obter itens mais favoritados
     */
    public function getMostFavorited($type, $limit = 10) {
        $sql = "SELECT 
                f.referencia_id,
                COUNT(*) as favorites_count,
                CASE 
                    WHEN f.tipo = 'team' THEN t.nome
                    WHEN f.tipo = 'news' THEN n.titulo
                    WHEN f.tipo = 'player' THEN p.nome
                    WHEN f.tipo = 'stadium' THEN s.nome
                END as title
                FROM favorites f
                LEFT JOIN teams t ON f.tipo = 'team' AND f.referencia_id = t.id
                LEFT JOIN news n ON f.tipo = 'news' AND f.referencia_id = n.id
                LEFT JOIN players p ON f.tipo = 'player' AND f.referencia_id = p.id
                LEFT JOIN stadiums s ON f.tipo = 'stadium' AND f.referencia_id = s.id
                WHERE f.tipo = :tipo
                GROUP BY f.referencia_id
                ORDER BY favorites_count DESC
                LIMIT :limit";
        
        return $this->query($sql, [':tipo' => $type, ':limit' => $limit]);
    }
    
    /**
     * Limpar favoritos antigos do usuário
     */
    public function cleanupOldFavorites($userId, $days = 365) {
        $sql = "DELETE FROM favorites 
                WHERE user_id = :user_id AND created_at < DATE_SUB(NOW(), INTERVAL :days DAY)";
        
        return $this->execute($sql, [':user_id' => $userId, ':days' => $days]);
    }
    
    /**
     * Obter feed personalizado baseado nos favoritos
     */
    public function getPersonalizedFeed($userId, $limit = 20) {
        $sql = "SELECT 
                'news' as type,
                n.id as reference_id,
                n.titulo as title,
                n.resumo as description,
                n.imagem as image,
                n.data as date,
                n.categoria as category
                FROM favorites f
                JOIN news n ON 1=1
                WHERE f.user_id = :user_id AND f.tipo IN ('team', 'player')
                AND (n.categoria = 'geral' OR n.categoria LIKE CONCAT('%', 
                    CASE 
                        WHEN f.tipo = 'team' THEN (SELECT nome FROM teams WHERE id = f.referencia_id)
                        WHEN f.tipo = 'player' THEN (SELECT t.nome FROM players p JOIN teams t ON p.team_id = t.id WHERE p.id = f.referencia_id)
                    END, '%'))
                
                UNION ALL
                
                SELECT 
                'match' as type,
                m.id as reference_id,
                CONCAT(t1.nome, ' x ', t2.nome) as title,
                CONCAT(m.estadio, ' - ', DATE_FORMAT(m.data, '%d/%m/%Y')) as description,
                t1.logo as image,
                m.data as date,
                'match' as category
                FROM favorites f
                JOIN matches m ON (f.tipo = 'team' AND (m.equipa_casa = f.referencia_id OR m.equipa_fora = f.referencia_id))
                JOIN teams t1 ON m.equipa_casa = t1.id
                JOIN teams t2 ON m.equipa_fora = t2.id
                WHERE f.user_id = :user_id
                
                ORDER BY date DESC
                LIMIT :limit";
        
        return $this->query($sql, [':user_id' => $userId, ':limit' => $limit]);
    }
    
    /**
     * Sincronizar favoritos (bulk insert/delete)
     */
    public function syncFavorites($userId, $favorites) {
        try {
            // Iniciar transação
            $this->beginTransaction();
            
            // Remover todos os favoritos existentes
            $sql = "DELETE FROM favorites WHERE user_id = :user_id";
            $this->execute($sql, [':user_id' => $userId]);
            
            // Inserir novos favoritos
            foreach ($favorites as $favorite) {
                $this->addFavorite($userId, $favorite['type'], $favorite['reference_id']);
            }
            
            // Commit
            $this->commit();
            return true;
            
        } catch (Exception $e) {
            $this->rollback();
            return false;
        }
    }
    
    /**
     * Obter atividades recentes de favoritos
     */
    public function getRecentFavoriteActivity($userId, $limit = 10) {
        $sql = "SELECT f.*, 
                CASE 
                    WHEN f.tipo = 'team' THEN t.nome
                    WHEN f.tipo = 'match' THEN CONCAT(t1.nome, ' x ', t2.nome)
                    WHEN f.tipo = 'news' THEN n.titulo
                    WHEN f.tipo = 'player' THEN p.nome
                    WHEN f.tipo = 'stadium' THEN s.nome
                END as title
                FROM favorites f
                LEFT JOIN teams t ON f.tipo = 'team' AND f.referencia_id = t.id
                LEFT JOIN matches m ON f.tipo = 'match' AND f.referencia_id = m.id
                LEFT JOIN teams t1 ON f.tipo = 'match' AND f.referencia_id = m.id AND m.equipa_casa = t1.id
                LEFT JOIN teams t2 ON f.tipo = 'match' AND f.referencia_id = m.id AND m.equipa_fora = t2.id
                LEFT JOIN news n ON f.tipo = 'news' AND f.referencia_id = n.id
                LEFT JOIN players p ON f.tipo = 'player' AND f.referencia_id = p.id
                LEFT JOIN stadiums s ON f.tipo = 'stadium' AND f.referencia_id = s.id
                WHERE f.user_id = :user_id
                ORDER BY f.created_at DESC
                LIMIT :limit";
        
        return $this->query($sql, [':user_id' => $userId, ':limit' => $limit]);
    }
}
?>
