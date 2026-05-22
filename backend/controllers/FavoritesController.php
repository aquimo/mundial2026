<?php
/**
 * Controlador de Favoritos - Mundial 2026
 * Sistema de gerenciamento de times favoritos dos usuários
 */

class FavoritesController {
    private $db;
    
    public function __construct($db) {
        $this->db = $db;
    }
    
    /**
     * Adicionar time favorito
     */
    public function addFavorite($userId, $teamId, $teamName) {
        try {
            // Verificar se já é favorito
            $stmt = $this->db->prepare("SELECT id FROM favorite_teams WHERE user_id = ? AND team_id = ?");
            $stmt->execute([$userId, $teamId]);
            
            if ($stmt->fetch()) {
                return ['success' => false, 'message' => 'Este time já está nos seus favoritos'];
            }
            
            // Adicionar favorito
            $stmt = $this->db->prepare("INSERT INTO favorite_teams (user_id, team_id, team_name) VALUES (?, ?, ?)");
            $stmt->execute([$userId, $teamId, $teamName]);
            
            return ['success' => true, 'message' => 'Time adicionado aos favoritos'];
            
        } catch (PDOException $e) {
            error_log("Erro ao adicionar favorito: " . $e->getMessage());
            return ['success' => false, 'message' => 'Erro ao adicionar favorito'];
        }
    }
    
    /**
     * Remover time favorito
     */
    public function removeFavorite($userId, $teamId) {
        try {
            $stmt = $this->db->prepare("DELETE FROM favorite_teams WHERE user_id = ? AND team_id = ?");
            $stmt->execute([$userId, $teamId]);
            
            if ($stmt->rowCount() > 0) {
                return ['success' => true, 'message' => 'Time removido dos favoritos'];
            } else {
                return ['success' => false, 'message' => 'Este time não está nos seus favoritos'];
            }
            
        } catch (PDOException $e) {
            error_log("Erro ao remover favorito: " . $e->getMessage());
            return ['success' => false, 'message' => 'Erro ao remover favorito'];
        }
    }
    
    /**
     * Obter todos os favoritos do usuário
     */
    public function getFavorites($userId) {
        try {
            $stmt = $this->db->prepare("
                SELECT id, team_id, team_name, created_at 
                FROM favorite_teams 
                WHERE user_id = ? 
                ORDER BY created_at DESC
            ");
            $stmt->execute([$userId]);
            
            $favorites = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            return ['success' => true, 'favorites' => $favorites];
            
        } catch (PDOException $e) {
            error_log("Erro ao obter favoritos: " . $e->getMessage());
            return ['success' => false, 'message' => 'Erro ao carregar favoritos', 'favorites' => []];
        }
    }
    
    /**
     * Verificar se time é favorito
     */
    public function isFavorite($userId, $teamId) {
        try {
            $stmt = $this->db->prepare("SELECT id FROM favorite_teams WHERE user_id = ? AND team_id = ?");
            $stmt->execute([$userId, $teamId]);
            
            return $stmt->fetch() !== false;
            
        } catch (PDOException $e) {
            error_log("Erro ao verificar favorito: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Obter estatísticas dos favoritos
     */
    public function getFavoritesStats($userId) {
        try {
            $stmt = $this->db->prepare("SELECT COUNT(*) as total FROM favorite_teams WHERE user_id = ?");
            $stmt->execute([$userId]);
            
            $result = $stmt->fetch();
            
            return [
                'success' => true,
                'total_favorites' => (int)$result['total'],
                'max_favorites' => 48 // Total de times no Mundial 2026
            ];
            
        } catch (PDOException $e) {
            error_log("Erro ao obter estatísticas: " . $e->getMessage());
            return ['success' => false, 'total_favorites' => 0, 'max_favorites' => 48];
        }
    }
    
    /**
     * Obter times favoritos com informações detalhadas
     */
    public function getFavoritesWithDetails($userId) {
        try {
            $stmt = $this->db->prepare("
                SELECT ft.id, ft.team_id, ft.team_name, ft.created_at,
                       COUNT(*) OVER() as total_favorites
                FROM favorite_teams ft
                WHERE ft.user_id = ?
                ORDER BY ft.created_at DESC
            ");
            $stmt->execute([$userId]);
            
            $favorites = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Adicionar informações adicionais (bandeira, grupo, etc.)
            foreach ($favorites as &$favorite) {
                $favorite['flag'] = $this->getTeamFlag($favorite['team_name']);
                $favorite['group'] = $this->getTeamGroup($favorite['team_name']);
            }
            
            return [
                'success' => true,
                'favorites' => $favorites,
                'total' => count($favorites)
            ];
            
        } catch (PDOException $e) {
            error_log("Erro ao obter favoritos detalhados: " . $e->getMessage());
            return ['success' => false, 'favorites' => [], 'total' => 0];
        }
    }
    
    /**
     * Obter bandeira do time
     */
    private function getTeamFlag($teamName) {
        $flags = [
            // América do Norte e Central
            'México' => '🇲🇽', 'Canadá' => '🇨🇦', 'EUA' => '🇺🇸', 'Panamá' => '🇵🇦', 'Costa do Marfim' => '🇨🇮', 'Curaçau' => '🇨🇼',
            // América do Sul
            'Brasil' => '🇧🇷', 'Argentina' => '🇦🇷', 'Uruguai' => '🇺🇾', 'Paraguai' => '🇵🇾', 'Colômbia' => '🇨🇴', 'Equador' => '🇪🇨',
            // Europa
            'Espanha' => '🇪🇸', 'França' => '🇫🇷', 'Alemanha' => '🇩🇪', 'Inglaterra' => '🏴󠁧󠁢󠁥󠁮󠁧󠁿', 'Portugal' => '🇵🇹', 'Holanda' => '🇳🇱',
            'Bélgica' => '🇧🇪', 'Croácia' => '🇭🇷', 'Suíça' => '🇨🇭', 'Suécia' => '🇸🇪', 'Tchéquia' => '🇨🇿', 'Áustria' => '🇦🇹', 'Noruega' => '🇳🇴',
            // África
            'Marrocos' => '🇲🇦', 'Senegal' => '🇸🇳', 'Gana' => '🇬🇭', 'África do Sul' => '🇿🇦', 'Egito' => '🇪🇬', 'Tunísia' => '🇹🇳',
            'Cabo Verde' => '🇨🇻', 'Bósnia e Herzegovina' => '🇧🇦', 'RD do Congo' => '🇨🇩',
            // Ásia
            'Japão' => '🇯🇵', 'República da Coreia' => '🇰🇷', 'Arábia Saudita' => '🇸🇦', 'Catar' => '🇶🇦', 'RI do Irã' => '🇮🇷',
            'Iraque' => '🇮🇶', 'Uzbequistão' => '🇺🇿', 'Jordânia' => '🇯🇴',
            // Oceania
            'Austrália' => '🇦🇺', 'Nova Zelândia' => '🇳🇿',
            // Caribe
            'Haiti' => '🇭🇹', 'Escócia' => '🏴󠁧󠁢󠁳󠁣󠁴󠁿',
            // Outros
            'Turquia' => '🇹🇷', 'Argélia' => '🇩🇿'
        ];
        
        return $flags[$teamName] ?? '🏳️';
    }
    
    /**
     * Obter grupo do time
     */
    private function getTeamGroup($teamName) {
        $groups = [
            // Grupo A
            'México' => 'A', 'África do Sul' => 'A', 'República da Coreia' => 'A', 'Tchéquia' => 'A',
            // Grupo B
            'Canadá' => 'B', 'Bósnia e Herzegovina' => 'B', 'Catar' => 'B', 'Suíça' => 'B',
            // Grupo C
            'Brasil' => 'C', 'Marrocos' => 'C', 'Haiti' => 'C', 'Escócia' => 'C',
            // Grupo D
            'EUA' => 'D', 'Paraguai' => 'D', 'Austrália' => 'D', 'Turquia' => 'D',
            // Grupo E
            'Alemanha' => 'E', 'Curaçau' => 'E', 'Costa do Marfim' => 'E', 'Equador' => 'E',
            // Grupo F
            'Holanda' => 'F', 'Japão' => 'F', 'Suécia' => 'F', 'Tunísia' => 'F',
            // Grupo G
            'Bélgica' => 'G', 'Egito' => 'G', 'RI do Irã' => 'G', 'Nova Zelândia' => 'G',
            // Grupo H
            'Espanha' => 'H', 'Cabo Verde' => 'H', 'Arábia Saudita' => 'H', 'Uruguai' => 'H',
            // Grupo I
            'França' => 'I', 'Senegal' => 'I', 'Iraque' => 'I', 'Noruega' => 'I',
            // Grupo J
            'Argentina' => 'J', 'Argélia' => 'J', 'Áustria' => 'J', 'Jordânia' => 'J',
            // Grupo K
            'Portugal' => 'K', 'RD do Congo' => 'K', 'Uzbequistão' => 'K', 'Colômbia' => 'K',
            // Grupo L
            'Inglaterra' => 'L', 'Croácia' => 'L', 'Gana' => 'L', 'Panamá' => 'L'
        ];
        
        return $groups[$teamName] ?? '?';
    }
    
    /**
     * Limpar favoritos antigos (manutenção)
     */
    public function cleanupOldFavorites($days = 365) {
        try {
            $stmt = $this->db->prepare("
                DELETE FROM favorite_teams 
                WHERE created_at < DATE_SUB(NOW(), INTERVAL ? DAY)
            ");
            $stmt->execute([$days]);
            
            return ['success' => true, 'deleted' => $stmt->rowCount()];
            
        } catch (PDOException $e) {
            error_log("Erro ao limpar favoritos antigos: " . $e->getMessage());
            return ['success' => false, 'deleted' => 0];
        }
    }
}
