<?php
/**
 * News Service - Mundial 2026
 * Lógica de negócio para notícias
 */

require_once __DIR__ . '/../repositories/NewsRepository.php';

class NewsService {
    
    private $newsRepository;
    
    public function __construct() {
        $this->newsRepository = new NewsRepository();
    }
    
    /**
     * Obter notícias para página inicial
     */
    public function getHomePageNews() {
        return $this->newsRepository->getHomePageNews();
    }
    
    /**
     * Obter notícias relacionadas
     */
    public function getRelatedNews($newsId, $category, $limit = 5) {
        return $this->newsRepository->getRelated($newsId, $category, $limit);
    }
}
