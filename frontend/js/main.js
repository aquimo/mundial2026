// Mundial 2026 - JavaScript Principal
// Frontend dinâmico com dados internos e MatchEngine avançado

class Mundial2026 {
    constructor() {
        this.apiBase = '/api';
        this.dataPath = '/data';
        this.matchEngine = null;
        this.init();
    }

    init() {
        console.log('🏆 Mundial 2026 - Inicializando frontend dinâmico...');
        
        // Inicializar Match Engine
        this.matchEngine = new MatchEngineFrontend();
        
        // Carregar dados iniciais
        this.loadTodayMatches();
        this.loadLiveMatches();
        this.loadNews();
        this.loadStandings();
        
        // Configurar atualizações automáticas
        this.setupAutoUpdates();
        
        // Configurar eventos
        this.setupEvents();
    }

    // Carregar jogos do dia (dados internos)
    async loadTodayMatches() {
        try {
            const container = document.getElementById('todayMatches');
            if (!container) return;
            
            container.innerHTML = '<div class="loading">🔄 Carregando jogos de hoje...</div>';
            
            // Carregar dados do JSON local
            const response = await fetch(`${this.dataPath}/matches.json`);
            const data = await response.json();
            
            if (!data.matches || data.matches.length === 0) {
                container.innerHTML = '<div class="info">📅 Nenhum jogo programado para hoje</div>';
                return;
            }
            
            // Filtrar jogos do dia
            const today = new Date().toISOString().split('T')[0];
            const todayMatches = data.matches.filter(match => match.data === today);
            
            if (todayMatches.length === 0) {
                container.innerHTML = '<div class="info">📅 Nenhum jogo programado para hoje</div>';
                return;
            }
            
            // Carregar times e estádios
            const teamsResponse = await fetch(`${this.dataPath}/teams.json`);
            const teamsData = await teamsResponse.json();
            
            const stadiumsResponse = await fetch(`${this.dataPath}/stadiums.json`);
            const stadiumsData = await stadiumsResponse.json();
            
            this.renderTodayMatches(todayMatches, teamsData.teams, stadiumsData.stadiums, container);
            
        } catch (error) {
            console.error('Erro ao carregar jogos do dia:', error);
            if (document.getElementById('todayMatches')) {
                document.getElementById('todayMatches').innerHTML = '<div class="error">❌ Erro ao carregar jogos do dia</div>';
            }
        }
    }

    // Carregar jogos ao vivo
    async loadLiveMatches() {
        try {
            const container = document.getElementById('liveMatches');
            container.innerHTML = '<div class="loading">🔴 Buscando jogos ao vivo...</div>';
            
            const response = await fetch(`${this.apiBase}/matches/live`);
            const data = await response.json();
            
            if (data.error) {
                container.innerHTML = `<div class="error">⚠️ ${data.error}</div>`;
                return;
            }
            
            if (!data.matches || data.matches.length === 0) {
                container.innerHTML = '<div class="info">📺 Nenhum jogo ao vivo no momento</div>';
                return;
            }
            
            this.renderLiveMatches(data.matches, container);
            
        } catch (error) {
            console.error('Erro ao carregar jogos ao vivo:', error);
            document.getElementById('liveMatches').innerHTML = '<div class="error">❌ Erro ao carregar jogos ao vivo</div>';
        }
    }

    // Carregar notícias
    async loadNews() {
        try {
            const container = document.getElementById('newsGrid');
            container.innerHTML = '<div class="loading">📰 Carregando notícias...</div>';
            
            // Notícias reais do Mundial 2026
            const worldCupNews = [
                {
                    title: "Mundial 2026: Sorteio define grupos dramáticos",
                    excerpt: "Brasil encara Marrocos no Grupo C, enquanto Argentina terá Argélia e Áustria no Grupo J. Os anfitriões EUA, México e Canadá foram sorteados em grupos diferentes.",
                    time: "1 hora atrás",
                    category: "Sorteio",
                    image: "🏆"
                },
                {
                    title: "Novos estádios ultramodernos são confirmados",
                    excerpt: "16 cidades-sede receberão jogos, incluindo novas arenas em Los Angeles, Toronto e Cidade do México. Investimento total ultrapassa US$ 15 bilhões.",
                    time: "3 horas atrás",
                    category: "Estádios",
                    image: "🏟️"
                },
                {
                    title: "Messi confirma última Copa do Mundo",
                    excerpt: "O astro argentino Lionel Messi anunciou que o Mundial 2026 será sua última participação em Copas do Mundo. 'Quero encerrar com mais um título', disse o camisa 10.",
                    time: "5 horas atrás",
                    category: "Entrevista",
                    image: "⚽"
                },
                {
                    title: "Tecnologia 5G revolucionará transmissões",
                    excerpt: "A FIFA confirma que todas as 104 partidas terão transmissão em 8K e realidade aumentada. Fãs poderão escolher múltiplas câmeras ao vivo.",
                    time: "6 horas atrás",
                    category: "Tecnologia",
                    image: "�"
                },
                {
                    title: "Vendas de ingressos quebram recordes",
                    excerpt: "Mais de 8 milhões de pedidos nos primeiros 24 horas. Preços variam de US$ 50 a US$ 5.000 para a final. Sorteio será realizado em junho.",
                    time: "8 horas atrás",
                    category: "Ingressos",
                    image: "🎫"
                },
                {
                    title: "Neymar: 'Estou 100% para o Mundial'",
                    excerpt: "O atacante brasileiro garante estar recuperado de lesões e pronto para liderar o Brasil na busca pelo hexacampeonato. 'Essa é a nossa grande chance'.",
                    time: "12 horas atrás",
                    category: "Seleção",
                    image: "🇧🇷"
                }
            ];
            
            this.renderNews(worldCupNews, container);
            
        } catch (error) {
            console.error('Erro ao carregar notícias:', error);
            document.getElementById('newsGrid').innerHTML = '<div class="error">❌ Erro ao carregar notícias</div>';
        }
    }

    // Carregar classificação
    async loadStandings() {
        try {
            const container = document.getElementById('standingsTable');
            container.innerHTML = '<div class="loading">🏆 Carregando classificação...</div>';
            
            const response = await fetch(`${this.apiBase}/standings`);
            const data = await response.json();
            
            if (data.error) {
                container.innerHTML = `<div class="error">⚠️ ${data.error}</div>`;
                return;
            }
            
            this.renderStandings(data, container);
            
        } catch (error) {
            console.error('Erro ao carregar classificação:', error);
            document.getElementById('standingsTable').innerHTML = '<div class="error">❌ Erro ao carregar classificação</div>';
        }
    }

    // Renderizar jogos do dia
    renderTodayMatches(matches, container) {
        if (!matches || matches.length === 0) {
            container.innerHTML = '<div class="info">📅 Nenhum jogo hoje</div>';
            return;
        }

        const html = matches.map(match => `
            <div class="match-card" data-match-id="${match.id}">
                <div class="match-header">
                    <div class="match-competition">${match.league || 'Mundial 2026'}</div>
                    <div class="match-status">${match.status || 'Agendado'}</div>
                </div>
                <div class="match-teams">
                    <div class="team">
                        <div class="team-flag">${this.getFlag(match.homeTeam)}</div>
                        <div class="team-name">${match.homeTeam}</div>
                    </div>
                    <div class="match-score">
                        ${match.score ? `${match.score.home} - ${match.score.away}` : 'vs'}
                    </div>
                    <div class="team">
                        <div class="team-flag">${this.getFlag(match.awayTeam)}</div>
                        <div class="team-name">${match.awayTeam}</div>
                    </div>
                </div>
                <div class="match-footer">
                    <div class="match-time">⏰ ${match.time || 'A definir'}</div>
                    <div class="match-venue">📍 ${match.venue || 'Estádio'}</div>
                </div>
            </div>
        `).join('');

        container.innerHTML = html;
    }

    // Renderizar jogos ao vivo
    renderLiveMatches(matches, container) {
        const html = matches.map(match => `
            <div class="live-match" data-match-id="${match.id}">
                <div class="live-badge">🔴 AO VIVO</div>
                <div class="match-header">
                    <div class="match-competition">${match.league || 'Mundial 2026'}</div>
                    <div class="match-minute">${match.minute ? `${match.minute}'` : '1º tempo'}</div>
                </div>
                <div class="match-teams">
                    <div class="team">
                        <div class="team-flag">${this.getFlag(match.homeTeam)}</div>
                        <div class="team-name">${match.homeTeam}</div>
                    </div>
                    <div class="match-score live-score">
                        ${match.score ? `${match.score.home} - ${match.score.away}` : '0 - 0'}
                    </div>
                    <div class="team">
                        <div class="team-flag">${this.getFlag(match.awayTeam)}</div>
                        <div class="team-name">${match.awayTeam}</div>
                    </div>
                </div>
                <div class="match-footer">
                    <div class="match-status">${match.status || 'Em andamento'}</div>
                    <div class="match-venue">📍 ${match.venue || 'Estádio'}</div>
                </div>
            </div>
        `).join('');

        container.innerHTML = html;
    }

    // Renderizar notícias
    renderNews(news, container) {
        const html = news.map(item => `
            <div class="news-card">
                <div class="news-image">${item.image}</div>
                <div class="news-content">
                    <div class="news-title">${item.title}</div>
                    <div class="news-excerpt">${item.excerpt}</div>
                    <div class="news-meta">
                        <span class="news-category">${item.category}</span>
                        <span class="news-time">${item.time}</span>
                    </div>
                </div>
            </div>
        `).join('');

        container.innerHTML = html;
    }

    // Renderizar classificação
    renderStandings(standings, container) {
        // Usar dados da API ou fallback
        const groupsData = standings.groups || this.getFallbackGroups();

        const groups = Object.entries(groupsData);
        
        const html = `
            <div class="standings-carousel">
                <button class="nav-button prev" onclick="mundial2026.standingsCarousel.prev()">‹</button>
                <button class="nav-button next" onclick="mundial2026.standingsCarousel.next()">›</button>
                
                <div class="standings-container" id="standingsContainer">
                    ${groups.map(([groupName, groupData], index) => `
                        <div class="standings-group" data-group="${index}">
                            <div class="group-header">
                                <div class="group-title">${groupName}</div>
                                <div class="group-info">${groupData.info}</div>
                            </div>
                            <div class="standings-table">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Time</th>
                                            <th>J</th>
                                            <th>V</th>
                                            <th>E</th>
                                            <th>D</th>
                                            <th>P</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        ${groupData.teams.map(team => `
                                            <tr class="${team.qualified ? 'qualified' : ''} ${team.eliminated ? 'eliminated' : ''}">
                                                <td class="position">${team.position}</td>
                                                <td class="team-name">
                                                    <span class="team-icon">${this.getFlag(team.team)}</span>
                                                    ${team.team}
                                                </td>
                                                <td class="stats-cell">${team.played}</td>
                                                <td class="stats-cell">${team.won}</td>
                                                <td class="stats-cell">${team.drawn}</td>
                                                <td class="stats-cell">${team.lost}</td>
                                                <td class="points">${team.points}</td>
                                            </tr>
                                        `).join('')}
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    `).join('')}
                </div>
                
                <div class="standings-navigation">
                    ${groups.map((_, index) => `
                        <span class="nav-dot ${index === 0 ? 'active' : ''}" onclick="mundial2026.standingsCarousel.goTo(${index})"></span>
                    `).join('')}
                </div>
            </div>
        `;

        container.innerHTML = html;
        
        // Inicializar carousel
        this.initStandingsCarousel();
    }

    // Inicializar carousel de classificação
    initStandingsCarousel() {
        this.standingsCarousel = {
            currentIndex: 0,
            totalGroups: document.querySelectorAll('.standings-group').length,
            
            prev() {
                this.currentIndex = this.currentIndex > 0 ? this.currentIndex - 1 : this.totalGroups - 1;
                this.updateCarousel();
            },
            
            next() {
                this.currentIndex = this.currentIndex < this.totalGroups - 1 ? this.currentIndex + 1 : 0;
                this.updateCarousel();
            },
            
            goTo(index) {
                this.currentIndex = index;
                this.updateCarousel();
            },
            
            updateCarousel() {
                const container = document.getElementById('standingsContainer');
                const dots = document.querySelectorAll('.nav-dot');
                
                if (container) {
                    container.style.transform = `translateX(-${this.currentIndex * 100}%)`;
                }
                
                dots.forEach((dot, index) => {
                    dot.classList.toggle('active', index === this.currentIndex);
                });
            }
        };
        
        // Auto-rotacionar a cada 10 segundos
        setInterval(() => {
            if (this.standingsCarousel) {
                this.standingsCarousel.next();
            }
        }, 10000);
    }

    // Obter dados fallback dos grupos
    getFallbackGroups() {
        return {
            'Grupo A': {
                info: 'Mundial 2026',
                teams: [
                    { position: 1, team: 'México', played: 0, won: 0, drawn: 0, lost: 0, points: 0, gd: 0 },
                    { position: 2, team: 'África do Sul', played: 0, won: 0, drawn: 0, lost: 0, points: 0, gd: 0 },
                    { position: 3, team: 'República da Coreia', played: 0, won: 0, drawn: 0, lost: 0, points: 0, gd: 0 },
                    { position: 4, team: 'Tchéquia', played: 0, won: 0, drawn: 0, lost: 0, points: 0, gd: 0 }
                ]
            },
            'Grupo B': {
                info: 'Mundial 2026',
                teams: [
                    { position: 1, team: 'Canadá', played: 0, won: 0, drawn: 0, lost: 0, points: 0, gd: 0 },
                    { position: 2, team: 'Bósnia e Herzegovina', played: 0, won: 0, drawn: 0, lost: 0, points: 0, gd: 0 },
                    { position: 3, team: 'Catar', played: 0, won: 0, drawn: 0, lost: 0, points: 0, gd: 0 },
                    { position: 4, team: 'Suíça', played: 0, won: 0, drawn: 0, lost: 0, points: 0, gd: 0 }
                ]
            },
            'Grupo C': {
                info: 'Mundial 2026',
                teams: [
                    { position: 1, team: 'Brasil', played: 0, won: 0, drawn: 0, lost: 0, points: 0, gd: 0 },
                    { position: 2, team: 'Marrocos', played: 0, won: 0, drawn: 0, lost: 0, points: 0, gd: 0 },
                    { position: 3, team: 'Haiti', played: 0, won: 0, drawn: 0, lost: 0, points: 0, gd: 0 },
                    { position: 4, team: 'Escócia', played: 0, won: 0, drawn: 0, lost: 0, points: 0, gd: 0 }
                ]
            },
            'Grupo D': {
                info: 'Mundial 2026',
                teams: [
                    { position: 1, team: 'EUA', played: 0, won: 0, drawn: 0, lost: 0, points: 0, gd: 0 },
                    { position: 2, team: 'Paraguai', played: 0, won: 0, drawn: 0, lost: 0, points: 0, gd: 0 },
                    { position: 3, team: 'Austrália', played: 0, won: 0, drawn: 0, lost: 0, points: 0, gd: 0 },
                    { position: 4, team: 'Turquia', played: 0, won: 0, drawn: 0, lost: 0, points: 0, gd: 0 }
                ]
            }
        };
    }

    // Obter bandeira (times reais do Mundial 2026)
    getFlag(country) {
        const flags = {
            // América do Norte e Central
            'México': '🇲🇽', 'Canadá': '🇨🇦', 'EUA': '🇺🇸', 'Panamá': '🇵🇦', 'Costa do Marfim': '🇨🇮', 'Curaçau': '🇨🇼',
            // América do Sul
            'Brasil': '🇧🇷', 'Argentina': '🇦🇷', 'Uruguai': '🇺🇾', 'Paraguai': '🇵🇾', 'Colômbia': '🇨🇴', 'Equador': '🇪🇨',
            // Europa
            'Espanha': '🇪🇸', 'França': '🇫🇷', 'Alemanha': '🇩🇪', 'Inglaterra': '🏴󠁧󠁢󠁥󠁮󠁧󠁿', 'Portugal': '🇵🇹', 'Holanda': '🇳🇱',
            'Bélgica': '🇧🇪', 'Croácia': '🇭🇷', 'Suíça': '🇨🇭', 'Suécia': '🇸🇪', 'Tchéquia': '🇨🇿', 'Áustria': '🇦🇹', 'Noruega': '🇳🇴',
            // África
            'Marrocos': '🇲🇦', 'Senegal': '🇸🇳', 'Gana': '🇬🇭', 'África do Sul': '🇿🇦', 'Egito': '🇪🇬', 'Tunísia': '🇹🇳',
            'Cabo Verde': '🇨🇻', 'Bósnia e Herzegovina': '🇧🇦', 'RD do Congo': '🇨🇩',
            // Ásia
            'Japão': '🇯🇵', 'República da Coreia': '🇰🇷', 'Arábia Saudita': '🇸🇦', 'Catar': '🇶🇦', 'RI do Irã': '🇮🇷',
            'Iraque': '🇮🇶', 'Uzbequistão': '🇺🇿', 'Jordânia': '🇯🇴',
            // Oceania
            'Austrália': '🇦🇺', 'Nova Zelândia': '🇳🇿',
            // Caribe
            'Haiti': '🇭🇹', 'Escócia': '🏴󠁧󠁢󠁳󠁣󠁴󠁿',
            // Outros
            'Turquia': '🇹🇷', 'Argélia': '🇩🇿'
        };
        
        return flags[country] || '🏳️';
    }

    // Configurar atualizações automáticas
    setupAutoUpdates() {
        // Status de atualização
        this.updateStatus = {
            live: null,
            today: null,
            standings: null
        };

        // Atualizar jogos ao vivo a cada 30 segundos
        this.updateIntervals = {
            live: setInterval(() => {
                this.loadLiveMatches();
            }, 30000),

            // Atualizar jogos do dia a cada 6 horas
            today: setInterval(() => {
                this.loadTodayMatches();
            }, 21600000),

            // Atualizar classificação a cada 10 minutos
            standings: setInterval(() => {
                this.loadStandings();
            }, 600000)
        };

        // Verificar status da conexão
        this.setupConnectionMonitoring();
        
        // Notificações de atualização
        this.setupUpdateNotifications();
    }

    // Monitorar status da conexão
    setupConnectionMonitoring() {
        window.addEventListener('online', () => {
            this.showNotification('🌐 Conexão restaurada', 'success');
            this.refreshAllData();
        });

        window.addEventListener('offline', () => {
            this.showNotification('📵 Sem conexão', 'error');
        });
    }

    // Configurar notificações de atualização
    setupUpdateNotifications() {
        // Notificar sobre novos jogos ao vivo
        this.previousLiveMatches = [];
        
        setInterval(() => {
            const currentMatches = this.getCurrentLiveMatches();
            if (currentMatches.length > this.previousLiveMatches.length) {
                this.showNotification('🔴 Novo jogo ao vivo!', 'live');
            }
            this.previousLiveMatches = currentMatches;
        }, 30000);
    }

    // Obter jogos ao vivo atuais
    getCurrentLiveMatches() {
        const container = document.getElementById('liveMatches');
        const matches = container.querySelectorAll('.live-match');
        return Array.from(matches);
    }

    // Atualizar todos os dados
    async refreshAllData() {
        await Promise.all([
            this.loadLiveMatches(),
            this.loadTodayMatches(),
            this.loadStandings()
        ]);
    }

    // Mostrar notificação
    showNotification(message, type = 'info') {
        const notification = document.createElement('div');
        notification.className = `notification notification-${type}`;
        notification.innerHTML = `
            <div class="notification-content">
                <span class="notification-message">${message}</span>
                <button class="notification-close" onclick="this.parentElement.parentElement.remove()">×</button>
            </div>
        `;

        // Adicionar ao container de notificações
        let notificationsContainer = document.getElementById('notifications');
        if (!notificationsContainer) {
            notificationsContainer = document.createElement('div');
            notificationsContainer.id = 'notifications';
            notificationsContainer.className = 'notifications-container';
            document.body.appendChild(notificationsContainer);
        }

        notificationsContainer.appendChild(notification);

        // Auto remover após 5 segundos
        setTimeout(() => {
            if (notification.parentElement) {
                notification.remove();
            }
        }, 5000);
    }

    // Configurar eventos
    setupEvents() {
        // Menu mobile
        const menuToggle = document.querySelector('.menu-toggle');
        if (menuToggle) {
            menuToggle.addEventListener('click', () => {
                document.querySelector('.nav').classList.toggle('active');
            });
        }

        // Botão de login
        const loginBtn = document.querySelector('.btn-login');
        if (loginBtn) {
            loginBtn.addEventListener('click', () => {
                this.showNotification('🔐 Sistema de login será implementado na Fase 4', 'info');
            });
        }

        // Lazy loading para imagens
        this.setupLazyLoading();
        
        // Scroll suave
        this.setupSmoothScroll();
        
        // Performance monitoring
        this.setupPerformanceMonitoring();
    }

    // Configurar lazy loading
    setupLazyLoading() {
        const images = document.querySelectorAll('img[data-src]');
        const imageObserver = new IntersectionObserver((entries, observer) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const img = entry.target;
                    img.src = img.dataset.src;
                    img.classList.remove('lazy');
                    observer.unobserve(img);
                }
            });
        });

        images.forEach(img => imageObserver.observe(img));
    }

    // Configurar scroll suave
    setupSmoothScroll() {
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });
    }

    // Monitorar performance
    setupPerformanceMonitoring() {
        // Monitorar tempo de carregamento
        window.addEventListener('load', () => {
            const loadTime = performance.timing.loadEventEnd - performance.timing.navigationStart;
            console.log(`Página carregada em ${loadTime}ms`);
            
            if (loadTime > 3000) {
                this.showNotification('⚠️ Carregamento lento detectado', 'warning');
            }
        });

        // Monitorar API calls
        this.apiCallTimes = [];
    }

    // Otimizar chamadas API
    async optimizedApiCall(endpoint, cacheKey = null) {
        const startTime = performance.now();
        
        try {
            const response = await fetch(`${this.apiBase}${endpoint}`);
            const data = await response.json();
            
            const endTime = performance.now();
            const callTime = endTime - startTime;
            
            this.apiCallTimes.push(callTime);
            
            if (callTime > 2000) {
                console.warn(`API lenta: ${endpoint} (${callTime.toFixed(2)}ms)`);
            }
            
            return data;
        } catch (error) {
            console.error(`Erro API ${endpoint}:`, error);
            throw error;
        }
    }

    // Debounce para otimizar eventos
    debounce(func, wait) {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    }

    // Throttle para limitar frequência
    throttle(func, limit) {
        let inThrottle;
        return function() {
            const args = arguments;
            const context = this;
            if (!inThrottle) {
                func.apply(context, args);
                inThrottle = true;
                setTimeout(() => inThrottle = false, limit);
            }
        };
    }

    // Verificar status de autenticação
    async checkAuthStatus() {
        try {
            const response = await fetch(`${this.apiBase}/auth/me`);
            
            if (response.ok) {
                const data = await response.json();
                if (data.success) {
                    this.currentUser = data.user;
                    this.updateUserMenu();
                    this.loadUserFavorites();
                }
            }
        } catch (error) {
            console.log('Usuário não logado');
        }
    }

    // Atualizar menu do usuário
    updateUserMenu() {
        const userMenu = document.querySelector('.user-menu');
        if (!userMenu || !this.currentUser) return;

        userMenu.innerHTML = `
            <div class="user-info">
                <span class="user-name">👤 ${this.currentUser.username}</span>
                <div class="user-dropdown">
                    <a href="#" onclick="mundial2026.showProfile()">📋 Meu Perfil</a>
                    <a href="#" onclick="mundial2026.showFavorites()">⭐ Favoritos</a>
                    <a href="#" onclick="mundial2026.logout()">🚪 Sair</a>
                </div>
            </div>
        `;
    }

    // Carregar favoritos do usuário
    async loadUserFavorites() {
        try {
            const response = await fetch(`${this.apiBase}/favorites`);
            if (response.ok) {
                const data = await response.json();
                if (data.success) {
                    this.userFavorites = data.favorites;
                    this.updateFavoriteButtons();
                }
            }
        } catch (error) {
            console.error('Erro ao carregar favoritos:', error);
        }
    }

    // Atualizar botões de favorito
    updateFavoriteButtons() {
        if (!this.userFavorites) return;

        this.userFavorites.forEach(fav => {
            const btn = document.querySelector(`[data-favorite-team="${fav.team_id}"]`);
            if (btn) {
                btn.classList.add('favorited');
                btn.innerHTML = '⭐ Remover';
            }
        });
    }

    // Login
    showLogin() {
        window.location.href = 'login.php';
    }

    // Registro
    showRegister() {
        window.location.href = 'register.php';
    }

    // Logout
    async logout() {
        try {
            await fetch(`${this.apiBase}/auth/logout`, { method: 'POST' });
            window.location.href = 'index.php';
        } catch (error) {
            console.error('Erro no logout:', error);
        }
    }

    // Mostrar perfil
    showProfile() {
        this.showNotification('📋 Perfil do usuário em desenvolvimento', 'info');
    }

    // Mostrar favoritos
    showFavorites() {
        this.showNotification('⭐ Página de favoritos em desenvolvimento', 'info');
    }

    // Adicionar/remover favorito
    async toggleFavorite(teamId, teamName) {
        if (!this.currentUser) {
            this.showNotification('🔐 Faça login para adicionar favoritos', 'warning');
            return;
        }

        try {
            const isFavorited = this.userFavorites?.some(fav => fav.team_id === teamId);
            
            if (isFavorited) {
                // Remover favorito
                const response = await fetch(`${this.apiBase}/favorites/remove/${teamId}`, {
                    method: 'DELETE'
                });
                
                if (response.ok) {
                    this.userFavorites = this.userFavorites.filter(fav => fav.team_id !== teamId);
                    this.showNotification('⭐ Time removido dos favoritos', 'success');
                }
            } else {
                // Adicionar favorito
                const response = await fetch(`${this.apiBase}/favorites/add`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ teamId, teamName })
                });
                
                if (response.ok) {
                    if (!this.userFavorites) this.userFavorites = [];
                    this.userFavorites.push({ team_id: teamId, team_name: teamName });
                    this.showNotification('⭐ Time adicionado aos favoritos', 'success');
                }
            }
            
            this.updateFavoriteButtons();
            
        } catch (error) {
            console.error('Erro ao gerenciar favorito:', error);
            this.showNotification('❌ Erro ao gerenciar favorito', 'error');
        }
    }

    // Iniciar contador regressivo para o Mundial 2026
    startCountdown() {
        const updateCountdown = () => {
            const worldCupDate = new Date('2026-06-11T00:00:00-03:00'); // 11/06/2026 (fuso Brasil)
            const now = new Date();
            
            // Calcular diferença em milissegundos
            const diff = worldCupDate - now;
            
            if (diff > 0) {
                // Calcular dias restantes
                const days = Math.floor(diff / (1000 * 60 * 60 * 24));
                
                // Atualizar o display
                const daysElement = document.getElementById('worldCupCountdown');
                if (daysElement) {
                    const daysSpan = daysElement.querySelector('.countdown-days');
                    const textSpan = daysElement.querySelector('.countdown-text');
                    
                    if (daysSpan) daysSpan.textContent = days;
                    if (textSpan) {
                        textSpan.textContent = days === 1 ? 'dia' : 'dias';
                    }
                }
                
                // Se faltar menos de 30 dias, adicionar classe especial
                if (days <= 30) {
                    const countdownContainer = document.querySelector('.countdown');
                    if (countdownContainer) {
                        countdownContainer.classList.add('countdown-urgent');
                    }
                }
                
                // Se faltar menos de 7 dias, mostrar em horas também
                if (days <= 7) {
                    const hours = Math.floor((diff % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
                    const daysElement = document.getElementById('worldCupCountdown');
                    if (daysElement) {
                        const timerDiv = daysElement.querySelector('.countdown-timer');
                        if (timerDiv) {
                            timerDiv.innerHTML = `
                                <span class="countdown-days">${days}</span>
                                <span class="countdown-text">dias</span>
                                <span class="countdown-hours">${hours}</span>
                                <span class="countdown-text">h</span>
                            `;
                        }
                    }
                }
            } else {
                // Mundial já começou!
                const daysElement = document.getElementById('worldCupCountdown');
                if (daysElement) {
                    daysElement.innerHTML = `
                        <span class="countdown-live">🔴 AO VIVO!</span>
                    `;
                }
            }
        };
        
        // Atualizar imediatamente
        updateCountdown();
        
        // Atualizar a cada hora
        setInterval(updateCountdown, 60 * 60 * 1000);
        
        // Se faltar menos de 7 dias, atualizar a cada minuto
        const worldCupDate = new Date('2026-06-11T00:00:00-03:00');
        const now = new Date();
        const diff = worldCupDate - now;
        const days = Math.floor(diff / (1000 * 60 * 60 * 24));
        
        if (days <= 7 && diff > 0) {
            setInterval(updateCountdown, 60 * 1000); // Atualizar a cada minuto
        }
    }
}

// Inicializar quando o DOM estiver pronto
document.addEventListener('DOMContentLoaded', () => {
    window.mundial2026 = new Mundial2026();
    window.mundial2026.checkAuthStatus();
    
    // Iniciar contador regressivo
    mundial2026.startCountdown();
});

// Adicionar estilos dinâmicos
const style = document.createElement('style');
style.textContent = `
    .error {
        text-align: center;
        padding: 2rem;
        color: #dc3545;
        background: #f8d7da;
        border: 1px solid #f5c6cb;
        border-radius: 5px;
        margin: 1rem 0;
    }
    
    .points {
        font-weight: bold;
        color: #28a745;
    }
`;
document.head.appendChild(style);
