<?php
/**
 * SEO Manager - Mundial 2026
 * Sistema avançado de SEO, meta tags e Schema.org
 */

class SEOManager {
    
    private $baseUrl;
    private $siteName;
    private $defaultImage;
    
    public function __construct() {
        $this->baseUrl = 'https://mundial2026.com'; // Alterar para domínio real
        $this->siteName = 'Mundial 2026 - Copa do Mundo FIFA';
        $this->defaultImage = $this->baseUrl . '/frontend/assets/images/mundial2026-og.jpg';
    }
    
    /**
     * Gerar meta tags dinâmicas para a página
     */
    public function generateMetaTags($pageType, $data = []) {
        $tags = $this->getBaseTags();
        
        switch ($pageType) {
            case 'home':
                $tags = array_merge($tags, $this->getHomeMetaTags());
                break;
            case 'match':
                $tags = array_merge($tags, $this->getMatchMetaTags($data));
                break;
            case 'team':
                $tags = array_merge($tags, $this->getTeamMetaTags($data));
                break;
            case 'news':
                $tags = array_merge($tags, $this->getNewsMetaTags($data));
                break;
            case 'group':
                $tags = array_merge($tags, $this->getGroupMetaTags($data));
                break;
            case 'calendar':
                $tags = array_merge($tags, $this->getCalendarMetaTags());
                break;
            case 'search':
                $tags = array_merge($tags, $this->getSearchMetaTags($data));
                break;
        }
        
        return $tags;
    }
    
    /**
     * Tags base comuns a todas as páginas
     */
    private function getBaseTags() {
        return [
            'charset' => 'UTF-8',
            'viewport' => 'width=device-width, initial-scale=1.0',
            'robots' => 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1',
            'language' => 'pt-BR',
            'geo.region' => 'BR',
            'geo.placename' => 'Brazil',
            'ICBM' => '-23.5505,-46.6333', // São Paulo coordinates
            'author' => 'Mundial 2026',
            'publisher' => $this->siteName,
            'theme-color' => '#2d5016',
            'apple-mobile-web-app-capable' => 'yes',
            'apple-mobile-web-app-status-bar-style' => 'default',
            'apple-mobile-web-app-title' => 'Mundial 2026',
            'application-name' => 'Mundial 2026',
            'msapplication-TileColor' => '#2d5016',
            'msapplication-config' => $this->baseUrl . '/browserconfig.xml'
        ];
    }
    
    /**
     * Meta tags para página inicial
     */
    private function getHomeMetaTags() {
        return [
            'title' => 'Mundial 2026 - Copa do Mundo FIFA | Jogos, Tabela e Notícias',
            'description' => 'Acompanhe tudo sobre a Copa do Mundo FIFA 2026 nos Estados Unidos, Canadá e México. Jogos ao vivo, tabela de classificação, notícias, estatísticas e muito mais.',
            'keywords' => 'mundial 2026, copa do mundo, fifa 2026, futebol, jogos ao vivo, tabela, classificação, seleções, estádios',
            'og:title' => 'Mundial 2026 - Copa do Mundo FIFA',
            'og:description' => 'Acompanhe tudo sobre a Copa do Mundo FIFA 2026 nos Estados Unidos, Canadá e México',
            'og:type' => 'website',
            'og:url' => $this->baseUrl,
            'og:image' => $this->defaultImage,
            'og:image:width' => '1200',
            'og:image:height' => '630',
            'og:image:alt' => 'Mundial 2026 - Copa do Mundo FIFA',
            'og:site_name' => $this->siteName,
            'og:locale' => 'pt_BR',
            'twitter:card' => 'summary_large_image',
            'twitter:title' => 'Mundial 2026 - Copa do Mundo FIFA',
            'twitter:description' => 'Acompanhe tudo sobre a Copa do Mundo FIFA 2026',
            'twitter:image' => $this->defaultImage,
            'twitter:site' => '@mundial2026',
            'twitter:creator' => '@mundial2026',
            'canonical' => $this->baseUrl
        ];
    }
    
    /**
     * Meta tags para página de jogo
     */
    private function getMatchMetaTags($match) {
        $homeTeam = $match['home_team'] ?? [];
        $awayTeam = $match['away_team'] ?? [];
        $title = "{$homeTeam['nome']} vs {$awayTeam['nome']} - Mundial 2026";
        $description = "Acompanhe {$homeTeam['nome']} vs {$awayTeam['nome']} ao vivo na Copa do Mundo 2026. Estatísticas, escalações, lances e resultado em tempo real.";
        
        return [
            'title' => $title,
            'description' => $description,
            'keywords' => strtolower("{$homeTeam['nome']} {$awayTeam['nome']} mundial 2026, jogo ao vivo, copa do mundo, futebol"),
            'og:title' => $title,
            'og:description' => $description,
            'og:type' => 'sports_event',
            'og:url' => $this->baseUrl . "/match/{$match['id']}",
            'og:image' => $this->baseUrl . "/frontend/assets/images/matches/{$match['id']}.jpg",
            'og:image:width' => '1200',
            'og:image:height' => '630',
            'og:image:alt' => $title,
            'og:site_name' => $this->siteName,
            'og:locale' => 'pt_BR',
            'twitter:card' => 'summary_large_image',
            'twitter:title' => $title,
            'twitter:description' => $description,
            'twitter:image' => $this->baseUrl . "/frontend/assets/images/matches/{$match['id']}.jpg",
            'twitter:site' => '@mundial2026',
            'canonical' => $this->baseUrl . "/match/{$match['id']}",
            'article:section' => 'Jogos',
            'article:tag' => [strtolower($homeTeam['nome']), strtolower($awayTeam['nome']), 'mundial 2026']
        ];
    }
    
    /**
     * Meta tags para página de time
     */
    private function getTeamMetaTags($team) {
        $title = "{$team['nome']} - Mundial 2026";
        $description = "Confira todas as informações sobre a seleção {$team['nome']} na Copa do Mundo 2026. Jogos, elenco, estatísticas, histórico e notícias.";
        
        return [
            'title' => $title,
            'description' => $description,
            'keywords' => strtolower("{$team['nome']} mundial 2026, seleção, elenco, jogos, copa do mundo, futebol"),
            'og:title' => $title,
            'og:description' => $description,
            'og:type' => 'sports_team',
            'og:url' => $this->baseUrl . "/team/{$team['id']}",
            'og:image' => $this->baseUrl . "/frontend/assets/images/teams/{$team['id']}.jpg",
            'og:image:width' => '1200',
            'og:image:height' => '630',
            'og:image:alt' => $team['nome'],
            'og:site_name' => $this->siteName,
            'og:locale' => 'pt_BR',
            'twitter:card' => 'summary_large_image',
            'twitter:title' => $title,
            'twitter:description' => $description,
            'twitter:image' => $this->baseUrl . "/frontend/assets/images/teams/{$team['id']}.jpg",
            'twitter:site' => '@mundial2026',
            'canonical' => $this->baseUrl . "/team/{$team['id']}",
            'article:section' => 'Seleções',
            'article:tag' => [strtolower($team['nome']), 'mundial 2026', 'seleção']
        ];
    }
    
    /**
     * Meta tags para página de notícia
     */
    private function getNewsMetaTags($news) {
        $title = $news['titulo'];
        $description = $news['resumo'] ?? substr(strip_tags($news['conteudo']), 0, 160);
        
        return [
            'title' => $title,
            'description' => $description,
            'keywords' => strtolower($news['categoria'] . ' mundial 2026, ' . implode(', ', array_slice(explode(' ', $news['titulo']), 0, 5))),
            'og:title' => $title,
            'og:description' => $description,
            'og:type' => 'article',
            'og:url' => $this->baseUrl . "/news/{$news['id']}",
            'og:image' => $this->baseUrl . "/frontend/assets/images/news/{$news['imagem']}",
            'og:image:width' => '1200',
            'og:image:height' => '630',
            'og:image:alt' => $title,
            'og:site_name' => $this->siteName,
            'og:locale' => 'pt_BR',
            'article:published_time' => date('c', strtotime($news['data'])),
            'article:modified_time' => date('c', strtotime($news['data'])),
            'article:section' => $news['categoria'],
            'article:tag' => array_map('strtolower', explode(',', $news['tags'] ?? '')),
            'twitter:card' => 'summary_large_image',
            'twitter:title' => $title,
            'twitter:description' => $description,
            'twitter:image' => $this->baseUrl . "/frontend/assets/images/news/{$news['imagem']}",
            'twitter:site' => '@mundial2026',
            'canonical' => $this->baseUrl . "/news/{$news['id']}"
        ];
    }
    
    /**
     * Meta tags para página de grupo
     */
    private function getGroupMetaTags($group) {
        $title = "Grupo {$group['letra']} - Tabela de Classificação | Mundial 2026";
        $description = "Confira a tabela de classificação do Grupo {$group['letra']} da Copa do Mundo 2026. Pontos, jogos, vitórias e estatísticas completas.";
        
        return [
            'title' => $title,
            'description' => $description,
            'keywords' => "grupo {$group['letra']} mundial 2026, tabela, classificação, copa do mundo, futebol",
            'og:title' => $title,
            'og:description' => $description,
            'og:type' => 'website',
            'og:url' => $this->baseUrl . "/group/{$group['letra']}",
            'og:image' => $this->defaultImage,
            'og:site_name' => $this->siteName,
            'og:locale' => 'pt_BR',
            'twitter:card' => 'summary_large_image',
            'twitter:title' => $title,
            'twitter:description' => $description,
            'twitter:image' => $this->defaultImage,
            'twitter:site' => '@mundial2026',
            'canonical' => $this->baseUrl . "/group/{$group['letra']}",
            'article:section' => 'Grupos',
            'article:tag' => ["grupo {$group['letra']}", 'mundial 2026', 'classificação']
        ];
    }
    
    /**
     * Meta tags para página de calendário
     */
    private function getCalendarMetaTags() {
        return [
            'title' => 'Calendário de Jogos - Mundial 2026',
            'description' => 'Calendário completo da Copa do Mundo 2026. Todos os jogos, horários, datas e estádios. Filtre por time, grupo ou data.',
            'keywords' => 'calendário mundial 2026, jogos copa do mundo, horários, datas, estádios, fifa 2026',
            'og:title' => 'Calendário de Jogos - Mundial 2026',
            'og:description' => 'Calendário completo da Copa do Mundo 2026',
            'og:type' => 'website',
            'og:url' => $this->baseUrl . '/calendar',
            'og:image' => $this->defaultImage,
            'og:site_name' => $this->siteName,
            'og:locale' => 'pt_BR',
            'twitter:card' => 'summary_large_image',
            'twitter:title' => 'Calendário de Jogos - Mundial 2026',
            'twitter:description' => 'Calendário completo da Copa do Mundo 2026',
            'twitter:image' => $this->defaultImage,
            'twitter:site' => '@mundial2026',
            'canonical' => $this->baseUrl . '/calendar',
            'article:section' => 'Calendário',
            'article:tag' => ['calendário', 'mundial 2026', 'jogos', 'copa do mundo']
        ];
    }
    
    /**
     * Meta tags para página de busca
     */
    private function getSearchMetaTags($searchData) {
        $query = $searchData['query'] ?? '';
        $title = "Busca: {$query} - Mundial 2026";
        $description = "Resultados da busca por '{$query}' no Mundial 2026. Notícias, jogos, seleções e muito mais.";
        
        return [
            'title' => $title,
            'description' => $description,
            'keywords' => strtolower("busca {$query} mundial 2026, copa do mundo, futebol"),
            'og:title' => $title,
            'og:description' => $description,
            'og:type' => 'website',
            'og:url' => $this->baseUrl . "/search?q=" . urlencode($query),
            'og:image' => $this->defaultImage,
            'og:site_name' => $this->siteName,
            'og:locale' => 'pt_BR',
            'twitter:card' => 'summary',
            'twitter:title' => $title,
            'twitter:description' => $description,
            'twitter:image' => $this->defaultImage,
            'twitter:site' => '@mundial2026',
            'canonical' => $this->baseUrl . "/search?q=" . urlencode($query),
            'robots' => 'noindex, follow'
        ];
    }
    
    /**
     * Renderizar meta tags como HTML
     */
    public function renderMetaTags($pageType, $data = []) {
        $tags = $this->generateMetaTags($pageType, $data);
        $html = '';
        
        foreach ($tags as $name => $content) {
            if ($content === null) continue;
            
            switch ($name) {
                case 'charset':
                    $html .= "<meta charset=\"{$content}\">\n";
                    break;
                case 'title':
                    $html .= "<title>{$content}</title>\n";
                    break;
                case 'canonical':
                    $html .= "<link rel=\"canonical\" href=\"{$content}\">\n";
                    break;
                case 'viewport':
                case 'robots':
                case 'language':
                case 'description':
                case 'keywords':
                case 'theme-color':
                case 'author':
                case 'publisher':
                    $html .= "<meta name=\"{$name}\" content=\"{$content}\">\n";
                    break;
                case 'og:title':
                case 'og:description':
                case 'og:type':
                case 'og:url':
                case 'og:image':
                case 'og:image:width':
                case 'og:image:height':
                case 'og:image:alt':
                case 'og:site_name':
                case 'og:locale':
                    $html .= "<meta property=\"{$name}\" content=\"{$content}\">\n";
                    break;
                case 'twitter:card':
                case 'twitter:title':
                case 'twitter:description':
                case 'twitter:image':
                case 'twitter:site':
                case 'twitter:creator':
                    $html .= "<meta name=\"{$name}\" content=\"{$content}\">\n";
                    break;
                case 'article:published_time':
                case 'article:modified_time':
                case 'article:section':
                    $html .= "<meta property=\"{$name}\" content=\"{$content}\">\n";
                    break;
                case 'article:tag':
                    if (is_array($content)) {
                        foreach ($content as $tag) {
                            $html .= "<meta property=\"{$name}\" content=\"{$tag}\">\n";
                        }
                    } else {
                        $html .= "<meta property=\"{$name}\" content=\"{$content}\">\n";
                    }
                    break;
                case 'apple-mobile-web-app-capable':
                case 'apple-mobile-web-app-status-bar-style':
                case 'apple-mobile-web-app-title':
                case 'application-name':
                case 'msapplication-TileColor':
                case 'msapplication-config':
                case 'geo.region':
                case 'geo.placename':
                case 'ICBM':
                    $html .= "<meta name=\"{$name}\" content=\"{$content}\">\n";
                    break;
            }
        }
        
        return $html;
    }
    
    /**
     * Gerar Schema.org JSON-LD
     */
    public function generateSchema($pageType, $data = []) {
        $schemas = [];
        
        // Schema base da organização
        $schemas[] = [
            '@context' => 'https://schema.org',
            '@type' => 'SportsOrganization',
            'name' => $this->siteName,
            'url' => $this->baseUrl,
            'logo' => $this->baseUrl . '/frontend/assets/images/logo.png',
            'description' => 'Portal oficial da Copa do Mundo FIFA 2026',
            'sameAs' => [
                'https://twitter.com/mundial2026',
                'https://facebook.com/mundial2026',
                'https://instagram.com/mundial2026'
            ]
        ];
        
        switch ($pageType) {
            case 'home':
                $schemas[] = $this->getHomeSchema();
                break;
            case 'match':
                $schemas[] = $this->getMatchSchema($data);
                break;
            case 'team':
                $schemas[] = $this->getTeamSchema($data);
                break;
            case 'news':
                $schemas[] = $this->getNewsSchema($data);
                break;
            case 'group':
                $schemas[] = $this->getGroupSchema($data);
                break;
        }
        
        return $schemas;
    }
    
    /**
     * Schema para página inicial
     */
    private function getHomeSchema() {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            'name' => $this->siteName,
            'url' => $this->baseUrl,
            'description' => 'Portal oficial da Copa do Mundo FIFA 2026',
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => $this->baseUrl . '/search?q={search_term_string}',
                'query-input' => 'required name=search_term_string'
            ]
        ];
    }
    
    /**
     * Schema para página de jogo
     */
    private function getMatchSchema($match) {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'SportsEvent',
            'name' => $match['home_team']['nome'] . ' vs ' . $match['away_team']['nome'],
            'description' => "Jogo da Copa do Mundo 2026: {$match['home_team']['nome']} vs {$match['away_team']['nome']}",
            'startDate' => date('c', strtotime($match['data'] . ' ' . $match['hora'])),
            'location' => [
                '@type' => 'Place',
                'name' => $match['stadium']['nome'],
                'address' => [
                    '@type' => 'PostalAddress',
                    'addressLocality' => $match['stadium']['cidade'],
                    'addressCountry' => $match['stadium']['pais']
                ]
            ],
            'competitor' => [
                [
                    '@type' => 'SportsTeam',
                    'name' => $match['home_team']['nome'],
                    'url' => $this->baseUrl . "/team/{$match['home_team']['id']}"
                ],
                [
                    '@type' => 'SportsTeam',
                    'name' => $match['away_team']['nome'],
                    'url' => $this->baseUrl . "/team/{$match['away_team']['id']}"
                ]
            ]
        ];
    }
    
    /**
     * Schema para página de time
     */
    private function getTeamSchema($team) {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'SportsTeam',
            'name' => $team['nome'],
            'url' => $this->baseUrl . "/team/{$team['id']}",
            'description' => $team['descricao'],
            'logo' => $this->baseUrl . "/frontend/assets/images/teams/{$team['id']}.jpg",
            'coach' => [
                '@type' => 'Person',
                'name' => $team['treinador']
            ]
        ];
    }
    
    /**
     * Schema para página de notícia
     */
    private function getNewsSchema($news) {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'NewsArticle',
            'headline' => $news['titulo'],
            'description' => $news['resumo'],
            'image' => [
                '@type' => 'ImageObject',
                'url' => $this->baseUrl . "/frontend/assets/images/news/{$news['imagem']}",
                'width' => 1200,
                'height' => 630
            ],
            'datePublished' => date('c', strtotime($news['data'])),
            'dateModified' => date('c', strtotime($news['data'])),
            'author' => [
                '@type' => 'Organization',
                'name' => $this->siteName
            ],
            'publisher' => [
                '@type' => 'Organization',
                'name' => $this->siteName,
                'logo' => [
                    '@type' => 'ImageObject',
                    'url' => $this->baseUrl . '/frontend/assets/images/logo.png'
                ]
            ],
            'mainEntityOfPage' => [
                '@type' => 'WebPage',
                '@id' => $this->baseUrl . "/news/{$news['id']}"
            ]
        ];
    }
    
    /**
     * Schema para página de grupo
     */
    private function getGroupSchema($group) {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'SportsEvent',
            'name' => "Grupo {$group['letra']} - Copa do Mundo 2026",
            'description' => "Tabela de classificação do Grupo {$group['letra']} da Copa do Mundo 2026",
            'url' => $this->baseUrl . "/group/{$group['letra']}"
        ];
    }
    
    /**
     * Renderizar Schema.org como JSON-LD
     */
    public function renderSchema($pageType, $data = []) {
        $schemas = $this->generateSchema($pageType, $data);
        $html = '';
        
        foreach ($schemas as $schema) {
            $html .= "<script type=\"application/ld+json\">\n";
            $html .= json_encode($schema, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            $html .= "\n</script>\n";
        }
        
        return $html;
    }
}
