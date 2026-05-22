<?php
/**
 * Favorite Service - Mundial 2026
 * Lógica de negócio para favoritos
 */

require_once __DIR__ . '/../repositories/FavoriteRepository.php';
require_once __DIR__ . '/../repositories/NotificationRepository.php';

class FavoriteService {
    
    private $favoriteRepository;
    private $notificationRepository;
    
    public function __construct() {
        $this->favoriteRepository = new FavoriteRepository();
        $this->notificationRepository = new NotificationRepository();
    }
    
    /**
     * Adicionar favorito
     */
    public function addFavorite($userId, $type, $referenceId) {
        try {
            // Validar tipo
            if (!$this->isValidType($type)) {
                return ['success' => false, 'message' => 'Tipo de favorito inválido'];
            }
            
            // Verificar se já é favorito
            if ($this->favoriteRepository->isFavorite($userId, $type, $referenceId)) {
                return ['success' => false, 'message' => 'Item já está nos favoritos'];
            }
            
            // Adicionar favorito
            $result = $this->favoriteRepository->addFavorite($userId, $type, $referenceId);
            
            if ($result) {
                // Criar notificação se for time (para próximos jogos)
                if ($type === 'team') {
                    $this->scheduleTeamNotifications($userId, $referenceId);
                }
                
                return ['success' => true, 'message' => 'Adicionado aos favoritos!'];
            }
            
            return ['success' => false, 'message' => 'Erro ao adicionar favorito'];
            
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Erro no servidor: ' . $e->getMessage()];
        }
    }
    
    /**
     * Remover favorito
     */
    public function removeFavorite($userId, $type, $referenceId) {
        try {
            // Validar tipo
            if (!$this->isValidType($type)) {
                return ['success' => false, 'message' => 'Tipo de favorito inválido'];
            }
            
            // Verificar se é favorito
            if (!$this->favoriteRepository->isFavorite($userId, $type, $referenceId)) {
                return ['success' => false, 'message' => 'Item não está nos favoritos'];
            }
            
            // Remover favorito
            $result = $this->favoriteRepository->removeFavorite($userId, $type, $referenceId);
            
            if ($result) {
                // Remover notificações agendadas se for time
                if ($type === 'team') {
                    $this->cancelTeamNotifications($userId, $referenceId);
                }
                
                return ['success' => true, 'message' => 'Removido dos favoritos!'];
            }
            
            return ['success' => false, 'message' => 'Erro ao remover favorito'];
            
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Erro no servidor: ' . $e->getMessage()];
        }
    }
    
    /**
     * Alternar favorito
     */
    public function toggleFavorite($userId, $type, $referenceId) {
        if ($this->favoriteRepository->isFavorite($userId, $type, $referenceId)) {
            return $this->removeFavorite($userId, $type, $referenceId);
        } else {
            return $this->addFavorite($userId, $type, $referenceId);
        }
    }
    
    /**
     * Obter favoritos do usuário
     */
    public function getUserFavorites($userId, $type = null, $page = 1, $limit = 20) {
        try {
            $offset = ($page - 1) * $limit;
            
            $favorites = $this->favoriteRepository->getUserFavorites($userId, $type, $limit, $offset);
            $total = $this->favoriteRepository->countUserFavorites($userId, $type);
            
            // Enriquecer dados dos favoritos
            $enrichedFavorites = [];
            foreach ($favorites as $favorite) {
                $enrichedFavorites[] = $this->enrichFavoriteData($favorite);
            }
            
            return [
                'success' => true,
                'favorites' => $enrichedFavorites,
                'pagination' => [
                    'current_page' => $page,
                    'per_page' => $limit,
                    'total' => $total,
                    'total_pages' => ceil($total / $limit)
                ]
            ];
            
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Erro ao carregar favoritos: ' . $e->getMessage()];
        }
    }
    
    /**
     * Obter estatísticas de favoritos
     */
    public function getFavoriteStats($userId) {
        try {
            $stats = $this->favoriteRepository->getFavoriteStats($userId);
            
            return [
                'success' => true,
                'stats' => $stats
            ];
            
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Erro ao carregar estatísticas: ' . $e->getMessage()];
        }
    }
    
    /**
     * Obter feed personalizado
     */
    public function getPersonalizedFeed($userId, $limit = 20) {
        try {
            $feed = $this->favoriteRepository->getPersonalizedFeed($userId, $limit);
            
            return [
                'success' => true,
                'feed' => $feed
            ];
            
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Erro ao carregar feed: ' . $e->getMessage()];
        }
    }
    
    /**
     * Obter times favoritos
     */
    public function getFavoriteTeams($userId) {
        try {
            $teams = $this->favoriteRepository->getFavoriteTeams($userId);
            
            return [
                'success' => true,
                'teams' => $teams
            ];
            
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Erro ao carregar times: ' . $e->getMessage()];
        }
    }
    
    /**
     * Obter jogos favoritos
     */
    public function getFavoriteMatches($userId) {
        try {
            $matches = $this->favoriteRepository->getFavoriteMatches($userId);
            
            // Enriquecer dados dos jogos
            $enrichedMatches = [];
            foreach ($matches as $match) {
                $enrichedMatches[] = $this->enrichMatchData($match);
            }
            
            return [
                'success' => true,
                'matches' => $enrichedMatches
            ];
            
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Erro ao carregar jogos: ' . $e->getMessage()];
        }
    }
    
    /**
     * Obter notícias favoritas
     */
    public function getFavoriteNews($userId, $limit = 10) {
        try {
            $news = $this->favoriteRepository->getFavoriteNews($userId, $limit);
            
            return [
                'success' => true,
                'news' => $news
            ];
            
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Erro ao carregar notícias: ' . $e->getMessage()];
        }
    }
    
    /**
     * Obter jogadores favoritos
     */
    public function getFavoritePlayers($userId) {
        try {
            $players = $this->favoriteRepository->getFavoritePlayers($userId);
            
            return [
                'success' => true,
                'players' => $players
            ];
            
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Erro ao carregar jogadores: ' . $e->getMessage()];
        }
    }
    
    /**
     * Verificar se item é favorito
     */
    public function isFavorite($userId, $type, $referenceId) {
        try {
            return $this->favoriteRepository->isFavorite($userId, $type, $referenceId);
        } catch (Exception $e) {
            return false;
        }
    }
    
    /**
     * Obter itens mais favoritados
     */
    public function getMostFavorited($type, $limit = 10) {
        try {
            $items = $this->favoriteRepository->getMostFavorited($type, $limit);
            
            return [
                'success' => true,
                'items' => $items
            ];
            
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Erro ao carregar populares: ' . $e->getMessage()];
        }
    }
    
    /**
     * Enriquecer dados do favorito
     */
    private function enrichFavoriteData($favorite) {
        switch ($favorite['tipo']) {
            case 'team':
                return $this->enrichTeamFavorite($favorite);
            case 'match':
                return $this->enrichMatchFavorite($favorite);
            case 'news':
                return $this->enrichNewsFavorite($favorite);
            case 'player':
                return $this->enrichPlayerFavorite($favorite);
            case 'stadium':
                return $this->enrichStadiumFavorite($favorite);
            default:
                return $favorite;
        }
    }
    
    /**
     * Enriquecer dados de time favorito
     */
    private function enrichTeamFavorite($favorite) {
        // Adicionar informações adicionais do time
        $favorite['url'] = "team.php?id=" . $favorite['referencia_id'];
        $favorite['type_name'] = 'Seleção';
        $favorite['icon'] = 'fa-flag';
        
        return $favorite;
    }
    
    /**
     * Enriquecer dados de jogo favorito
     */
    private function enrichMatchFavorite($favorite) {
        $favorite['url'] = "match.php?id=" . $favorite['referencia_id'];
        $favorite['type_name'] = 'Jogo';
        $favorite['icon'] = 'fa-futbol';
        
        // Adicionar status do jogo
        if (isset($favorite['data']) && isset($favorite['hora'])) {
            $matchDate = $favorite['data'] . ' ' . $favorite['hora'];
            $favorite['status'] = $this->getMatchStatus($matchDate);
        }
        
        return $favorite;
    }
    
    /**
     * Enriquecer dados de notícia favorita
     */
    private function enrichNewsFavorite($favorite) {
        $favorite['url'] = "news.php?slug=" . ($favorite['slug'] ?? '');
        $favorite['type_name'] = 'Notícia';
        $favorite['icon'] = 'fa-newspaper';
        
        // Limitar descrição
        if (isset($favorite['resumo'])) {
            $favorite['description'] = substr($favorite['resumo'], 0, 150) . '...';
        }
        
        return $favorite;
    }
    
    /**
     * Enriquecer dados de jogador favorito
     */
    private function enrichPlayerFavorite($favorite) {
        $favorite['url'] = "player.php?id=" . $favorite['referencia_id'];
        $favorite['type_name'] = 'Jogador';
        $favorite['icon'] = 'fa-user';
        
        return $favorite;
    }
    
    /**
     * Enriquecer dados de estádio favorito
     */
    private function enrichStadiumFavorite($favorite) {
        $favorite['url'] = "stadium.php?id=" . $favorite['referencia_id'];
        $favorite['type_name'] = 'Estádio';
        $favorite['icon'] = 'fa-stadium';
        
        return $favorite;
    }
    
    /**
     * Enriquecer dados do jogo
     */
    private function enrichMatchData($match) {
        // Adicionar informações adicionais do jogo
        $match['url'] = "match.php?id=" . $match['id'];
        $match['status'] = $this->getMatchStatus($match['data'] . ' ' . $match['hora']);
        
        return $match;
    }
    
    /**
     * Obter status do jogo
     */
    private function getMatchStatus($matchDateTime) {
        $now = new DateTime();
        $matchTime = new DateTime($matchDateTime);
        
        if ($matchTime > $now) {
            return 'agendado';
        } else {
            return 'finalizado';
        }
    }
    
    /**
     * Validar tipo de favorito
     */
    private function isValidType($type) {
        $validTypes = ['team', 'match', 'news', 'player', 'stadium'];
        return in_array($type, $validTypes);
    }
    
    /**
     * Agendar notificações para time favorito
     */
    private function scheduleTeamNotifications($userId, $teamId) {
        // TODO: Implementar agendamento de notificações
        // para próximos jogos do time favorito
        
        // Exemplo: buscar próximos jogos do time e criar notificações
        /*
        $nextMatches = $this->getNextTeamMatches($teamId);
        foreach ($nextMatches as $match) {
            $this->notificationRepository->create([
                'user_id' => $userId,
                'type' => 'favorite_team_next_match',
                'title' => 'Próximo jogo do seu time favorito',
                'message' => "{$match['team']} jogará em {$match['date']}",
                'data' => json_encode(['match_id' => $match['id']]),
                'scheduled_for' => $match['notification_time']
            ]);
        }
        */
    }
    
    /**
     * Cancelar notificações de time favorito
     */
    private function cancelTeamNotifications($userId, $teamId) {
        // TODO: Implementar cancelamento de notificações
        // quando time é removido dos favoritos
        
        /*
        $this->notificationRepository->deleteByTypeAndReference(
            $userId, 
            'favorite_team_next_match', 
            $teamId
        );
        */
    }
    
    /**
     * Limpar favoritos antigos
     */
    public function cleanupOldFavorites($userId, $days = 365) {
        try {
            $deleted = $this->favoriteRepository->cleanupOldFavorites($userId, $days);
            
            return [
                'success' => true,
                'deleted' => $deleted,
                'message' => "Limpos {$deleted} favoritos antigos"
            ];
            
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Erro ao limpar favoritos: ' . $e->getMessage()];
        }
    }
    
    /**
     * Sincronizar favoritos (bulk operation)
     */
    public function syncFavorites($userId, $favorites) {
        try {
            $result = $this->favoriteRepository->syncFavorites($userId, $favorites);
            
            if ($result) {
                return ['success' => true, 'message' => 'Favoritos sincronizados com sucesso!'];
            } else {
                return ['success' => false, 'message' => 'Erro ao sincronizar favoritos'];
            }
            
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Erro ao sincronizar: ' . $e->getMessage()];
        }
    }
    
    /**
     * Obter atividades recentes de favoritos
     */
    public function getRecentActivity($userId, $limit = 10) {
        try {
            $activities = $this->favoriteRepository->getRecentFavoriteActivity($userId, $limit);
            
            return [
                'success' => true,
                'activities' => $activities
            ];
            
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Erro ao carregar atividades: ' . $e->getMessage()];
        }
    }
}
?>
