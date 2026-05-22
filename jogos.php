<?php
/**
 * Página de Jogos - Mundial 2026
 */

require_once 'backend/config/config.php';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jogos - Mundial 2026</title>
    <meta name="description" content="Todos os jogos da Copa do Mundo FIFA 2026">
    
    <!-- CSS -->
    <link rel="stylesheet" href="frontend/css/style.css">
    <style>
        .matches-hero {
            background: linear-gradient(135deg, #4a7c28 0%, #2d5016 100%);
            color: white;
            padding: 4rem 0;
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .matches-hero h1 {
            font-size: 3rem;
            margin-bottom: 1rem;
            color: white;
        }
        
        .matches-hero p {
            font-size: 1.2rem;
            opacity: 0.9;
            max-width: 600px;
            margin: 0 auto;
        }
        
        .matches-filters {
            background: white;
            padding: 2rem;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }
        
        .filter-tabs {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
            justify-content: center;
            border-bottom: 2px solid #f0f0f0;
            padding-bottom: 1rem;
            margin-bottom: 2rem;
        }
        
        .filter-tab {
            padding: 0.8rem 1.5rem;
            background: #f8f9fa;
            color: #333;
            border: none;
            border-radius: 25px 25px 0 0;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s;
            border-bottom: 3px solid transparent;
        }
        
        .filter-tab:hover {
            background: #e9ecef;
        }
        
        .filter-tab.active {
            background: #4a7c28;
            color: white;
            border-bottom-color: #2d5016;
        }
        
        .date-filters {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
            justify-content: center;
            align-items: center;
        }
        
        .date-filter-btn {
            padding: 0.6rem 1.2rem;
            border: 2px solid #4a7c28;
            background: white;
            color: #4a7c28;
            border-radius: 20px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s;
        }
        
        .date-filter-btn:hover,
        .date-filter-btn.active {
            background: #4a7c28;
            color: white;
        }
        
        .matches-content {
            display: none;
        }
        
        .matches-content.active {
            display: block;
        }
        
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid #f0f0f0;
        }
        
        .section-title {
            font-size: 2rem;
            color: #2d5016;
            font-weight: bold;
        }
        
        .section-info {
            display: flex;
            align-items: center;
            gap: 1rem;
            color: #666;
        }
        
        .live-indicator {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            background: #dc3545;
            color: white;
            border-radius: 20px;
            font-weight: bold;
            animation: pulse 2s infinite;
        }
        
        .live-dot {
            width: 8px;
            height: 8px;
            background: white;
            border-radius: 50%;
            animation: blink 1s infinite;
        }
        
        @keyframes blink {
            0%, 50%, 100% { opacity: 1; }
            25%, 75% { opacity: 0.3; }
        }
        
        .matches-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 2rem;
            margin-bottom: 3rem;
        }
        
        .match-card-expanded {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            transition: all 0.3s;
            position: relative;
            overflow: hidden;
        }
        
        .match-card-expanded:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(0,0,0,0.15);
        }
        
        .match-card-expanded.live {
            border: 3px solid #dc3545;
        }
        
        .match-card-expanded.upcoming {
            border: 3px solid #4a7c28;
        }
        
        .match-card-expanded.finished {
            border: 3px solid #6c757d;
        }
        
        .match-status-badge {
            position: absolute;
            top: -10px;
            right: 20px;
            padding: 0.5rem 1rem;
            border-radius: 25px;
            font-size: 0.8rem;
            font-weight: bold;
            color: white;
        }
        
        .match-status-badge.live {
            background: linear-gradient(135deg, #ff0000 0%, #dc3545 100%);
            animation: pulse 2s infinite;
        }
        
        .match-status-badge.upcoming {
            background: linear-gradient(135deg, #4a7c28 0%, #2d5016 100%);
        }
        
        .match-status-badge.finished {
            background: linear-gradient(135deg, #6c757d 0%, #495057 100%);
        }
        
        .match-header-expanded {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid #f0f0f0;
        }
        
        .match-competition-expanded {
            font-weight: bold;
            color: #2d5016;
            font-size: 1rem;
        }
        
        .match-date-time {
            text-align: right;
            color: #666;
            font-size: 0.9rem;
        }
        
        .match-teams-expanded {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }
        
        .team-info {
            flex: 1;
            text-align: center;
        }
        
        .team-flag {
            font-size: 3rem;
            margin-bottom: 0.5rem;
        }
        
        .team-name-expanded {
            font-size: 1.2rem;
            font-weight: bold;
            color: #333;
            margin-bottom: 0.3rem;
        }
        
        .team-record {
            font-size: 0.8rem;
            color: #666;
        }
        
        .match-score-expanded {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 1rem;
        }
        
        .score-display {
            font-size: 2.5rem;
            font-weight: bold;
            color: #2d5016;
        }
        
        .score-display.live {
            color: #ff0000;
            animation: pulse 2s infinite;
        }
        
        .match-minute-live {
            background: #ff0000;
            color: white;
            padding: 0.3rem 0.8rem;
            border-radius: 15px;
            font-weight: bold;
            font-size: 0.9rem;
        }
        
        .match-venue-expanded {
            text-align: center;
            color: #666;
            font-size: 0.9rem;
            margin-bottom: 1rem;
        }
        
        .match-actions {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 1rem;
            border-top: 1px solid #f0f0f0;
        }
        
        .match-stats {
            display: flex;
            gap: 2rem;
            font-size: 0.9rem;
            color: #666;
        }
        
        .stat-item {
            display: flex;
            align-items: center;
            gap: 0.3rem;
        }
        
        .btn-favorite-expanded {
            background: #4a7c28;
            color: white;
            border: none;
            padding: 0.6rem 1.2rem;
            border-radius: 20px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s;
        }
        
        .btn-favorite-expanded:hover {
            background: #2d5016;
            transform: translateY(-2px);
        }
        
        .btn-favorite-expanded.favorited {
            background: #2d5016;
        }
        
                
        .no-matches {
            text-align: center;
            padding: 3rem;
            color: #666;
        }
        
        .no-matches-icon {
            font-size: 4rem;
            margin-bottom: 1rem;
            opacity: 0.5;
        }
        
        @media (max-width: 768px) {
            .matches-grid {
                grid-template-columns: 1fr;
            }
            
            .filter-tabs {
                justify-content: flex-start;
                overflow-x: auto;
                flex-wrap: nowrap;
            }
            
            .match-teams-expanded {
                flex-direction: column;
                gap: 1.5rem;
            }
            
            .match-score-expanded {
                flex-direction: row;
                gap: 2rem;
            }
            
            .calendar-grid {
                gap: 0.2rem;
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
                        <li><a href="jogos.php" class="active">Jogos</a></li>
                        <li><a href="#">Classificação</a></li>
                        <li><a href="#">Times</a></li>
                        <li><a href="noticias.php">Notícias</a></li>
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
    <section class="matches-hero">
        <div class="container">
            <h1>⚽ Todos os Jogos</h1>
            <p>Acompanhe todos os jogos da Copa do Mundo FIFA 2026: ao vivo, próximos jogos e resultados.</p>
        </div>
    </section>

    <!-- Main Content -->
    <main class="main">
        <div class="container">
            <!-- Filtros -->
            <div class="matches-filters">
                <div class="filter-tabs">
                    <button class="filter-tab active" onclick="switchTab('live')">🔴 Ao Vivo</button>
                    <button class="filter-tab" onclick="switchTab('upcoming')">⏰ Próximos</button>
                    <button class="filter-tab" onclick="switchTab('finished')">✅ Concluídos</button>
                </div>
                
                <div class="date-filters">
                    <span style="color: #666;">Filtrar por data:</span>
                    <button class="date-filter-btn active" onclick="filterByDate('all')">Todos</button>
                    <button class="date-filter-btn" onclick="filterByDate('today')">Hoje</button>
                    <button class="date-filter-btn" onclick="filterByDate('tomorrow')">Amanhã</button>
                    <button class="date-filter-btn" onclick="filterByDate('week')">Esta Semana</button>
                </div>
            </div>

            <!-- Jogos Ao Vivo -->
            <div id="live-matches" class="matches-content active">
                <div class="section-header">
                    <h2 class="section-title">🔴 Jogos Ao Vivo</h2>
                    <div class="section-info">
                        <div class="live-indicator">
                            <div class="live-dot"></div>
                            <span>3 jogos ao vivo</span>
                        </div>
                    </div>
                </div>
                
                <div class="matches-grid" id="liveMatchesGrid">
                    <!-- Jogos ao vivo serão carregados dinamicamente -->
                </div>
            </div>

            <!-- Próximos Jogos -->
            <div id="upcoming-matches" class="matches-content">
                <div class="section-header">
                    <h2 class="section-title">⏰ Próximos Jogos</h2>
                    <div class="section-info">
                        <span>24 jogos próximos</span>
                    </div>
                </div>
                
                <div class="matches-grid" id="upcomingMatchesGrid">
                    <!-- Próximos jogos serão carregados dinamicamente -->
                </div>
            </div>

            <!-- Jogos Concluídos -->
            <div id="finished-matches" class="matches-content">
                <div class="section-header">
                    <h2 class="section-title">✅ Jogos Concluídos</h2>
                    <div class="section-info">
                        <span>156 jogos concluídos</span>
                    </div>
                </div>
                
                <div class="matches-grid" id="finishedMatchesGrid">
                    <!-- Jogos concluídos serão carregados dinamicamente -->
                </div>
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
                        <li><a href="jogos.php">Jogos</a></li>
                        <li><a href="noticias.php">Notícias</a></li>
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
        // Dados dos jogos
        const matchesData = {
            live: [
                {
                    id: 1,
                    competition: 'Grupo A - Rodada 1',
                    date: '11/06/2026',
                    time: '15:00',
                    status: 'live',
                    minute: '27',
                    homeTeam: { name: 'México', flag: '🇲🇽', record: 'V0 E0 D0' },
                    awayTeam: { name: 'África do Sul', flag: '🇿🇦', record: 'V0 E0 D0' },
                    score: { home: 1, away: 0 },
                    venue: 'MetLife Stadium, Nova York',
                    stats: { posse: '65% x 35%', chutes: '8 x 3', escanteios: '5 x 1' }
                },
                {
                    id: 2,
                    competition: 'Grupo B - Rodada 1',
                    date: '11/06/2026',
                    time: '18:00',
                    status: 'live',
                    minute: '42',
                    homeTeam: { name: 'Canadá', flag: '🇨🇦', record: 'V0 E0 D0' },
                    awayTeam: { name: 'Bósnia e Herzegovina', flag: '🇧🇦', record: 'V0 E0 D0' },
                    score: { home: 0, away: 0 },
                    venue: 'BMO Field, Toronto',
                    stats: { posse: '48% x 52%', chutes: '4 x 6', escanteios: '3 x 4' }
                },
                {
                    id: 3,
                    competition: 'Grupo C - Rodada 1',
                    date: '11/06/2026',
                    time: '21:00',
                    status: 'live',
                    minute: '15',
                    homeTeam: { name: 'Brasil', flag: '🇧🇷', record: 'V0 E0 D0' },
                    awayTeam: { name: 'Marrocos', flag: '🇲🇦', record: 'V0 E0 D0' },
                    score: { home: 0, away: 0 },
                    venue: 'Rose Bowl, Los Angeles',
                    stats: { posse: '58% x 42%', chutes: '5 x 2', escanteios: '4 x 2' }
                }
            ],
            upcoming: [
                {
                    id: 4,
                    competition: 'Grupo B - Rodada 1',
                    date: '11/06/2026',
                    time: '18:00',
                    status: 'upcoming',
                    homeTeam: { name: 'Canadá', flag: '��', record: 'V0 E0 D0' },
                    awayTeam: { name: 'Bósnia e Herzegovina', flag: '�🇦', record: 'V0 E0 D0' },
                    score: null,
                    venue: 'BMO Field, Toronto'
                },
                {
                    id: 5,
                    competition: 'Grupo C - Rodada 1',
                    date: '11/06/2026',
                    time: '21:00',
                    status: 'upcoming',
                    homeTeam: { name: 'Brasil', flag: '��', record: 'V0 E0 D0' },
                    awayTeam: { name: 'Marrocos', flag: '�🇦', record: 'V0 E0 D0' },
                    score: null,
                    venue: 'Rose Bowl, Los Angeles'
                },
                {
                    id: 6,
                    competition: 'Grupo D - Rodada 1',
                    date: '12/06/2026',
                    time: '15:00',
                    status: 'upcoming',
                    homeTeam: { name: 'EUA', flag: '��', record: 'V0 E0 D0' },
                    awayTeam: { name: 'Paraguai', flag: '��', record: 'V0 E0 D0' },
                    score: null,
                    venue: 'Lumen Field, Seattle'
                },
                {
                    id: 7,
                    competition: 'Grupo E - Rodada 1',
                    date: '12/06/2026',
                    time: '18:00',
                    status: 'upcoming',
                    homeTeam: { name: 'Alemanha', flag: '��', record: 'V0 E0 D0' },
                    awayTeam: { name: 'Curaçau', flag: '��', record: 'V0 E0 D0' },
                    score: null,
                    venue: 'Allianz Field, Minneapolis'
                }
            ],
            finished: [
                {
                    id: 8,
                    competition: 'Amistoso',
                    date: '05/06/2026',
                    time: '20:00',
                    status: 'finished',
                    homeTeam: { name: 'Brasil', flag: '��', record: 'V1 E0 D0' },
                    awayTeam: { name: 'Argentina', flag: '��', record: 'V1 E0 D0' },
                    score: { home: 2, away: 1 },
                    venue: 'Maracanã, Rio de Janeiro'
                },
                {
                    id: 9,
                    competition: 'Amistoso',
                    date: '04/06/2026',
                    time: '19:00',
                    status: 'finished',
                    homeTeam: { name: 'França', flag: '�🇷', record: 'V1 E0 D0' },
                    awayTeam: { name: 'Portugal', flag: '��', record: 'V0 E0 D1' },
                    score: { home: 3, away: 2 },
                    venue: 'Stade de France, Paris'
                }
            ]
        };

        // Função para trocar abas
        function switchTab(tab) {
            // Esconder todos os conteúdos
            document.querySelectorAll('.matches-content').forEach(content => {
                content.classList.remove('active');
            });
            
            // Remover classe active de todas as abas
            document.querySelectorAll('.filter-tab').forEach(tabBtn => {
                tabBtn.classList.remove('active');
            });
            
            // Mostrar conteúdo selecionado
            document.getElementById(`${tab}-matches`).classList.add('active');
            
            // Adicionar classe active à aba clicada
            event.target.classList.add('active');
            
            // Carregar jogos correspondentes
            loadMatches(tab);
        }

        // Função para carregar jogos
        function loadMatches(type) {
            let matches = [];
            let gridId = '';
            
            switch(type) {
                case 'live':
                    matches = matchesData.live;
                    gridId = 'liveMatchesGrid';
                    break;
                case 'upcoming':
                    matches = matchesData.upcoming;
                    gridId = 'upcomingMatchesGrid';
                    break;
                case 'finished':
                    matches = matchesData.finished;
                    gridId = 'finishedMatchesGrid';
                    break;
            }
            
            const grid = document.getElementById(gridId);
            
            if (matches.length === 0) {
                grid.innerHTML = `
                    <div class="no-matches" style="grid-column: 1 / -1;">
                        <div class="no-matches-icon">⚽</div>
                        <h3>Nenhum jogo encontrado</h3>
                        <p>Não há jogos nesta categoria no momento.</p>
                    </div>
                `;
                return;
            }
            
            grid.innerHTML = matches.map(match => createMatchCard(match)).join('');
        }

        // Função para criar card de jogo
        function createMatchCard(match) {
            const statusClass = match.status === 'live' ? 'live' : match.status === 'upcoming' ? 'upcoming' : 'finished';
            const statusText = match.status === 'live' ? 'AO VIVO' : match.status === 'upcoming' ? 'EM BREVE' : 'CONCLUÍDO';
            const statusIcon = match.status === 'live' ? '🔴' : match.status === 'upcoming' ? '⏰' : '✅';
            
            return `
                <div class="match-card-expanded ${statusClass}">
                    <div class="match-status-badge ${statusClass}">
                        ${statusIcon} ${statusText}
                    </div>
                    
                    <div class="match-header-expanded">
                        <div class="match-competition-expanded">${match.competition}</div>
                        <div class="match-date-time">
                            📅 ${match.date} • 🕐 ${match.time}
                        </div>
                    </div>
                    
                    <div class="match-teams-expanded">
                        <div class="team-info">
                            <div class="team-flag">${match.homeTeam.flag}</div>
                            <div class="team-name-expanded">${match.homeTeam.name}</div>
                            <div class="team-record">${match.homeTeam.record}</div>
                        </div>
                        
                        <div class="match-score-expanded">
                            <div class="score-display ${match.status}">
                                ${match.score ? `${match.score.home} x ${match.score.away}` : 'VS'}
                            </div>
                            ${match.status === 'live' ? `<div class="match-minute-live">${match.minute}'</div>` : ''}
                        </div>
                        
                        <div class="team-info">
                            <div class="team-flag">${match.awayTeam.flag}</div>
                            <div class="team-name-expanded">${match.awayTeam.name}</div>
                            <div class="team-record">${match.awayTeam.record}</div>
                        </div>
                    </div>
                    
                    <div class="match-venue-expanded">
                        📍 ${match.venue}
                    </div>
                    
                    ${match.stats ? `
                        <div class="match-actions">
                            <div class="match-stats">
                                <div class="stat-item">⚽ ${match.stats.chutes}</div>
                                <div class="stat-item">📍 ${match.stats.posse}</div>
                                <div class="stat-item">🚩 ${match.stats.escanteios}</div>
                            </div>
                            <button class="btn-favorite-expanded" onclick="toggleFavorite(this)">
                                ⭐ Favorito
                            </button>
                        </div>
                    ` : `
                        <div class="match-actions">
                            <div class="match-stats">
                                <div class="stat-item">📊 Estatísticas indisponíveis</div>
                            </div>
                            <button class="btn-favorite-expanded" onclick="toggleFavorite(this)">
                                ⭐ Favorito
                            </button>
                        </div>
                    `}
                </div>
            `;
        }

        // Função para filtrar por data
        function filterByDate(date) {
            // Remover classe active de todos os botões
            document.querySelectorAll('.date-filter-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            
            // Adicionar classe active ao botão clicado
            event.target.classList.add('active');
            
            // Aqui você implementaria a lógica de filtragem
            console.log('Filtrando por data:', date);
        }

        // Função para favoritar
        function toggleFavorite(button) {
            button.classList.toggle('favorited');
            if (button.classList.contains('favorited')) {
                button.innerHTML = '⭐ Favoritado';
            } else {
                button.innerHTML = '⭐ Favorito';
            }
        }

        
        // Inicializar
        document.addEventListener('DOMContentLoaded', () => {
            // Carregar jogos ao vivo por padrão
            loadMatches('live');
            
            // Iniciar contador regressivo
            if (window.mundial2026) {
                mundial2026.startCountdown();
            } else {
                // Script básico do contador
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
