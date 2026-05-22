<?php
/**
 * Página de Notícias - Mundial 2026
 */

require_once 'backend/config/config.php';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notícias - Mundial 2026</title>
    <meta name="description" content="Todas as notícias sobre a Copa do Mundo FIFA 2026">
    
    <!-- CSS -->
    <link rel="stylesheet" href="frontend/css/style.css">
    <style>
        .news-hero {
            background: linear-gradient(135deg, #4a7c28 0%, #2d5016 100%);
            color: white;
            padding: 4rem 0;
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .news-hero h1 {
            font-size: 3rem;
            margin-bottom: 1rem;
            color: white;
        }
        
        .news-hero p {
            font-size: 1.2rem;
            opacity: 0.9;
            max-width: 600px;
            margin: 0 auto;
        }
        
        .news-filters {
            background: white;
            padding: 2rem;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }
        
        .filter-buttons {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
            justify-content: center;
        }
        
        .filter-btn {
            padding: 0.8rem 1.5rem;
            border: 2px solid #4a7c28;
            background: white;
            color: #4a7c28;
            border-radius: 25px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s;
        }
        
        .filter-btn:hover,
        .filter-btn.active {
            background: #4a7c28;
            color: white;
        }
        
        .news-main {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 2rem;
            margin-bottom: 3rem;
        }
        
        .featured-news {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            transition: transform 0.3s;
        }
        
        .featured-news:hover {
            transform: translateY(-5px);
        }
        
        .featured-image {
            width: 100%;
            height: 400px;
            background: linear-gradient(135deg, #4a7c28 0%, #2d5016 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 4rem;
            position: relative;
        }
        
        .featured-content {
            padding: 2rem;
        }
        
        .featured-category {
            background: #4a7c28;
            color: white;
            padding: 0.3rem 0.8rem;
            border-radius: 12px;
            font-size: 0.8rem;
            font-weight: bold;
            display: inline-block;
            margin-bottom: 1rem;
        }
        
        .featured-title {
            font-size: 2rem;
            font-weight: bold;
            color: #2d5016;
            margin-bottom: 1rem;
            line-height: 1.2;
        }
        
        .featured-excerpt {
            color: #666;
            font-size: 1.1rem;
            line-height: 1.6;
            margin-bottom: 1.5rem;
        }
        
        .featured-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 0.9rem;
            color: #999;
        }
        
        .sidebar {
            display: flex;
            flex-direction: column;
            gap: 2rem;
        }
        
        .sidebar-section {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        
        .sidebar-title {
            font-size: 1.3rem;
            font-weight: bold;
            color: #2d5016;
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid #f0f0f0;
        }
        
        .trending-item {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1rem 0;
            border-bottom: 1px solid #f0f0f0;
            cursor: pointer;
            transition: background 0.3s;
        }
        
        .trending-item:hover {
            background: #f8f9fa;
            margin: 0 -1rem;
            padding-left: 1rem;
            padding-right: 1rem;
        }
        
        .trending-item:last-child {
            border-bottom: none;
        }
        
        .trending-number {
            font-size: 1.5rem;
            font-weight: bold;
            color: #4a7c28;
            min-width: 30px;
        }
        
        .trending-content {
            flex: 1;
        }
        
        .trending-title {
            font-weight: 600;
            color: #333;
            line-height: 1.3;
            margin-bottom: 0.3rem;
        }
        
        .trending-meta {
            font-size: 0.8rem;
            color: #999;
        }
        
        .all-news-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 2rem;
            margin-top: 3rem;
        }
        
        .news-card-expanded {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            transition: all 0.3s;
        }
        
        .news-card-expanded:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(0,0,0,0.15);
        }
        
        .news-image-expanded {
            width: 100%;
            height: 250px;
            background: linear-gradient(135deg, #4a7c28 0%, #2d5016 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 3rem;
        }
        
        .news-content-expanded {
            padding: 2rem;
        }
        
        .load-more {
            text-align: center;
            margin-top: 3rem;
        }
        
        .btn-load-more {
            background: #4a7c28;
            color: white;
            border: none;
            padding: 1rem 3rem;
            border-radius: 25px;
            font-size: 1.1rem;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .btn-load-more:hover {
            background: #2d5016;
            transform: translateY(-2px);
        }
        
        @media (max-width: 768px) {
            .news-main {
                grid-template-columns: 1fr;
            }
            
            .news-hero h1 {
                font-size: 2rem;
            }
            
            .featured-title {
                font-size: 1.5rem;
            }
            
            .filter-buttons {
                justify-content: flex-start;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="container">
            <div class="header-content">
                <div class="logo">
                    <h1><a href="index.php" style="text-decoration: none; color: inherit;">🏆 Mundial 2026</a></h1>
                </div>
                <nav class="nav">
                    <ul>
                        <li><a href="index.php">Início</a></li>
                        <li><a href="jogos.php">Jogos</a></li>
                        <li><a href="#">Classificação</a></li>
                        <li><a href="#">Times</a></li>
                        <li><a href="noticias.php" class="active">Notícias</a></li>
                    </ul>
                </nav>
                <div class="countdown-container">
                    <div class="countdown">
                        <div class="countdown-label">⏰ Mundial 2026 começa em:</div>
                        <div class="countdown-timer" id="worldCupCountdown">
                            <span class="countdown-days">0</span>
                            <span class="countdown-text">dias</span>
                        </div>
                    </div>
                </div>
                <div class="user-menu">
                    <button class="btn-login" onclick="mundial2026.showLogin()">Entrar</button>
                </div>
            </div>
        </div>
    </header>

    <!-- Hero Section -->
    <section class="news-hero">
        <div class="container">
            <h1>📰 Notícias do Mundial 2026</h1>
            <p>Acompanhe tudo sobre a Copa do Mundo FIFA 2026: seleções, estádios, sorteio e muito mais!</p>
        </div>
    </section>

    <!-- Main Content -->
    <main class="main">
        <div class="container">
            <!-- Filtros -->
            <div class="news-filters">
                <div class="filter-buttons">
                    <button class="filter-btn active" onclick="filterNews('all')">Todas</button>
                    <button class="filter-btn" onclick="filterNews('sorteio')">Sorteio</button>
                    <button class="filter-btn" onclick="filterNews('estadios')">Estádios</button>
                    <button class="filter-btn" onclick="filterNews('selecoes')">Seleções</button>
                    <button class="filter-btn" onclick="filterNews('entrevista')">Entrevistas</button>
                    <button class="filter-btn" onclick="filterNews('preparacao')">Preparação</button>
                </div>
            </div>

            <!-- Conteúdo Principal -->
            <div class="news-main">
                <!-- Notícia em Destaque -->
                <article class="featured-news">
                    <div class="featured-image">🏆</div>
                    <div class="featured-content">
                        <span class="featured-category">Sorteio</span>
                        <h2 class="featured-title">Sorteio dos Grupos do Mundial 2026 Define Confrontos Épicos</h2>
                        <p class="featured-excerpt">
                            O sorteio dos grupos da Copa do Mundo FIFA 2026 foi realizado hoje em Zurique, 
                            definindo confrontos emocionantes entre as 48 seleções participantes. 
                            Brasil, Argentina e França ficaram em grupos complicados, enquanto outras 
                            seleções tiveram sorte mais favorável.
                        </p>
                        <div class="featured-meta">
                            <span>📅 2 horas atrás</span>
                            <span>👁️ 15.2K visualizações</span>
                        </div>
                    </div>
                </article>

                <!-- Sidebar -->
                <aside class="sidebar">
                    <!-- Em Alta -->
                    <div class="sidebar-section">
                        <h3 class="sidebar-title">🔥 Em Alta</h3>
                        <div class="trending-list">
                            <div class="trending-item">
                                <span class="trending-number">1</span>
                                <div class="trending-content">
                                    <div class="trending-title">Brasil enfrenta Argentina no Grupo D</div>
                                    <div class="trending-meta">Sorteio • 3 horas atrás</div>
                                </div>
                            </div>
                            <div class="trending-item">
                                <span class="trending-number">2</span>
                                <div class="trending-content">
                                    <div class="trending-title">Novo estádio em Nova York é inaugurado</div>
                                    <div class="trending-meta">Estádios • 5 horas atrás</div>
                                </div>
                            </div>
                            <div class="trending-item">
                                <span class="trending-number">3</span>
                                <div class="trending-content">
                                    <div class="trending-title">Lesão preocupa seleção alemã</div>
                                    <div class="trending-meta">Seleções • 6 horas atrás</div>
                                </div>
                            </div>
                            <div class="trending-item">
                                <span class="trending-number">4</span>
                                <div class="trending-content">
                                    <div class="trending-title">Messi confirma participação no Mundial</div>
                                    <div class="trending-meta">Entrevista • 8 horas atrás</div>
                                </div>
                            </div>
                            <div class="trending-item">
                                <span class="trending-number">5</span>
                                <div class="trending-content">
                                    <div class="trending-title">Preços dos ingressos são divulgados</div>
                                    <div class="trending-meta">Preparação • 12 horas atrás</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Categorias -->
                    <div class="sidebar-section">
                        <h3 class="sidebar-title">📂 Categorias</h3>
                        <div style="display: flex; flex-direction: column; gap: 0.5rem;">
                            <a href="#" style="color: #4a7c28; text-decoration: none; padding: 0.5rem 0; border-bottom: 1px solid #f0f0f0;">Sorteio (12)</a>
                            <a href="#" style="color: #4a7c28; text-decoration: none; padding: 0.5rem 0; border-bottom: 1px solid #f0f0f0;">Estádios (8)</a>
                            <a href="#" style="color: #4a7c28; text-decoration: none; padding: 0.5rem 0; border-bottom: 1px solid #f0f0f0;">Seleções (15)</a>
                            <a href="#" style="color: #4a7c28; text-decoration: none; padding: 0.5rem 0; border-bottom: 1px solid #f0f0f0;">Entrevistas (6)</a>
                            <a href="#" style="color: #4a7c28; text-decoration: none; padding: 0.5rem 0;">Preparação (9)</a>
                        </div>
                    </div>
                </aside>
            </div>

            <!-- Todas as Notícias -->
            <section>
                <h2 style="font-size: 2rem; color: #2d5016; margin-bottom: 2rem;">📰 Todas as Notícias</h2>
                <div class="all-news-grid" id="allNewsGrid">
                    <!-- Notícias serão carregadas dinamicamente -->
                </div>
            </section>

            <!-- Carregar Mais -->
            <div class="load-more">
                <button class="btn-load-more" onclick="loadMoreNews()">Carregar Mais Notícias</button>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h3>🏆 Mundial 2026</h3>
                    <p>Sua fonte completa de informações sobre a Copa do Mundo FIFA 2026.</p>
                </div>
                <div class="footer-section">
                    <h4>Links Úteis</h4>
                    <ul>
                        <li><a href="index.php">Início</a></li>
                        <li><a href="noticias.php">Notícias</a></li>
                        <li><a href="jogos.php">Jogos</a></li>
                        <li><a href="#">Classificação</a></li>
                    </ul>
                </div>
                <div class="footer-section">
                    <h4>Sobre</h4>
                    <p>Plataforma independente de cobertura da Copa do Mundo FIFA 2026.</p>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; 2026 Mundial 2026. Todos os direitos reservados.</p>
            </div>
        </div>
    </footer>

    <script>
        // Dados das notícias
        const newsData = [
            {
                id: 1,
                category: 'sorteio',
                icon: '🎲',
                title: 'Brasil e Argentina no mesmo grupo',
                excerpt: 'O clássico sul-americano será um dos destaques da fase de grupos do Mundial 2026.',
                time: '3 horas atrás',
                views: '12.5K'
            },
            {
                id: 2,
                category: 'estadios',
                icon: '🏟️',
                title: 'MetLife Stadium pronto para o inaugural',
                excerpt: 'O estádio de Nova York passou por inspeção final e está 100% pronto para receber jogos.',
                time: '5 horas atrás',
                views: '8.3K'
            },
            {
                id: 3,
                category: 'selecoes',
                icon: '🇧🇷',
                title: 'Seleção brasileira faz último treino no Brasil',
                excerpt: 'Comando de Tite realiza último treinamento antes de embarcar para os EUA.',
                time: '6 horas atrás',
                views: '15.7K'
            },
            {
                id: 4,
                category: 'entrevista',
                icon: '🎤',
                title: 'Messi: "Este será meu último Mundial"',
                excerpt: 'Em entrevista exclusiva, craque argentino confirma que 2026 será sua última Copa.',
                time: '8 horas atrás',
                views: '25.1K'
            },
            {
                id: 5,
                category: 'preparacao',
                icon: '🎫',
                title: 'Ingressos para jogos do Brasil esgotados',
                excerpt: 'Todos os jogos da seleção brasileira na fase de grupos já têm ingressos esgotados.',
                time: '12 horas atrás',
                views: '9.8K'
            },
            {
                id: 6,
                category: 'sorteio',
                icon: '🌍',
                title: 'Grupo da morte é definido no sorteio',
                excerpt: 'Grupo F com França, Portugal e Uruguai é considerado o mais difícil da competição.',
                time: '1 dia atrás',
                views: '18.2K'
            }
        ];

        let currentFilter = 'all';
        let displayedNews = 6;

        // Carregar notícias
        function loadNews(filter = 'all') {
            const grid = document.getElementById('allNewsGrid');
            const filteredNews = filter === 'all' 
                ? newsData 
                : newsData.filter(news => news.category === filter);
            
            const newsToShow = filteredNews.slice(0, displayedNews);
            
            grid.innerHTML = newsToShow.map(news => `
                <article class="news-card-expanded">
                    <div class="news-image-expanded">${news.icon}</div>
                    <div class="news-content-expanded">
                        <span class="news-category">${news.category.charAt(0).toUpperCase() + news.category.slice(1)}</span>
                        <h3 style="font-size: 1.3rem; color: #2d5016; margin-bottom: 1rem;">${news.title}</h3>
                        <p style="color: #666; line-height: 1.5; margin-bottom: 1rem;">${news.excerpt}</p>
                        <div style="display: flex; justify-content: space-between; align-items: center; font-size: 0.9rem; color: #999;">
                            <span>📅 ${news.time}</span>
                            <span>👁️ ${news.views} visualizações</span>
                        </div>
                    </div>
                </article>
            `).join('');
        }

        // Filtrar notícias
        function filterNews(filter) {
            currentFilter = filter;
            displayedNews = 6;
            
            // Atualizar botões ativos
            document.querySelectorAll('.filter-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            event.target.classList.add('active');
            
            loadNews(filter);
        }

        // Carregar mais notícias
        function loadMoreNews() {
            displayedNews += 3;
            loadNews(currentFilter);
            
            // Esconder botão se não houver mais notícias
            const filteredNews = currentFilter === 'all' 
                ? newsData 
                : newsData.filter(news => news.category === currentFilter);
            
            if (displayedNews >= filteredNews.length) {
                document.querySelector('.btn-load-more').style.display = 'none';
            }
        }

        // Inicializar
        document.addEventListener('DOMContentLoaded', () => {
            loadNews();
            
            // Iniciar contador regressivo
            if (window.mundial2026) {
                mundial2026.startCountdown();
            } else {
                // Script básico do contador se o mundial2026 não estiver disponível
                const worldCupDate = new Date('2026-06-11T00:00:00-03:00');
                const now = new Date();
                const diff = worldCupDate - now;
                const days = Math.floor(diff / (1000 * 60 * 60 * 24));
                
                const daysElement = document.getElementById('worldCupCountdown');
                if (daysElement) {
                    const daysSpan = daysElement.querySelector('.countdown-days');
                    const textSpan = daysElement.querySelector('.countdown-text');
                    
                    if (daysSpan) daysSpan.textContent = days;
                    if (textSpan) {
                        textSpan.textContent = days === 1 ? 'dia' : 'dias';
                    }
                }
            }
        });
    </script>
</body>
</html>
