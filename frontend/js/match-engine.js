/**
 * Match Engine Frontend - Mundial 2026
 * Sistema avançado de jogos ao vivo e timeline
 */

class MatchEngineFrontend {
    constructor() {
        this.dataPath = '/data';
        this.matches = [];
        this.teams = [];
        this.liveMatches = [];
        this.updateInterval = null;
        this.init();
    }
    
    async init() {
        console.log('🏆 Match Engine Frontend - Inicializando...');
        
        await this.loadData();
        this.setupAutoUpdate();
        this.setupEventListeners();
    }
    
    async loadData() {
        try {
            // Carregar dados em paralelo
            const [matchesResponse, teamsResponse] = await Promise.all([
                fetch(`${this.dataPath}/matches.json`),
                fetch(`${this.dataPath}/teams.json`)
            ]);
            
            const matchesData = await matchesResponse.json();
            const teamsData = await teamsResponse.json();
            
            this.matches = matchesData.matches;
            this.teams = teamsData.teams;
            
            // Processar status dos jogos
            this.updateMatchesStatus();
            
            console.log(`✅ Dados carregados: ${this.matches.length} jogos, ${this.teams.length} times`);
            
        } catch (error) {
            console.error('❌ Erro ao carregar dados:', error);
        }
    }
    
    updateMatchesStatus() {
        this.liveMatches = [];
        
        this.matches.forEach(match => {
            const status = this.calculateMatchStatus(match);
            match.status = status;
            match.statusDetail = this.getStatusDetail(status);
            
            if (status.is_live) {
                this.liveMatches.push(match);
            }
        });
        
        // Ordenar jogos ao vivo por importância
        this.liveMatches.sort((a, b) => {
            const priorityA = this.getMatchPriority(a);
            const priorityB = this.getMatchPriority(b);
            return priorityB - priorityA;
        });
    }
    
    calculateMatchStatus(match) {
        const now = new Date();
        const matchDateTime = new Date(match.data + ' ' + match.hora);
        
        // Se já tem resultado, está terminado
        if (match.resultado.casa !== null && match.resultado.fora !== null) {
            return {
                status: 'terminado',
                display: 'FT',
                description: 'Finalizado',
                is_live: false,
                minute: null,
                color: '#666666',
                icon: '✅'
            };
        }
        
        // Calcular tempo decorrido
        const interval = Math.floor((now - matchDateTime) / 60000); // minutos
        
        // Antes do jogo
        if (now < matchDateTime) {
            const minutesToStart = Math.floor((matchDateTime - now) / 60000);
            
            if (minutesToStart <= 30) {
                return {
                    status: 'pre_live',
                    display: 'Em breve',
                    description: 'Jogo começando em breve',
                    is_live: true,
                    minute: null,
                    color: '#ff9800',
                    icon: '⚡'
                };
            }
            
            return {
                status: 'agendado',
                display: match.hora.substring(0, 5),
                description: 'Agendado',
                is_live: false,
                minute: null,
                color: '#1976d2',
                icon: '⏰'
            };
        }
        
        // Durante o jogo - calcular tempo exato
        return this.calculateLiveStatus(interval);
    }
    
    calculateLiveStatus(totalMinutes) {
        // Constantes de tempo
        const FIRST_HALF = 45;
        const HALF_TIME = 15;
        const SECOND_HALF = 45;
        const EXTRA_FIRST = 15;
        const EXTRA_HALF = 5;
        const EXTRA_SECOND = 15;
        
        // Primeiro tempo
        if (totalMinutes <= FIRST_HALF) {
            return {
                status: 'primeiro_tempo',
                display: totalMinutes + "'",
                description: '1° Tempo',
                is_live: true,
                minute: totalMinutes,
                color: '#4caf50',
                icon: '🔴'
            };
        }
        
        // Intervalo
        if (totalMinutes <= FIRST_HALF + HALF_TIME) {
            return {
                status: 'intervalo',
                display: 'INT',
                description: 'Intervalo',
                is_live: true,
                minute: null,
                color: '#ff9800',
                icon: '⏸️'
            };
        }
        
        // Segundo tempo
        const secondHalfMinutes = totalMinutes - FIRST_HALF - HALF_TIME;
        if (secondHalfMinutes <= SECOND_HALF) {
            return {
                status: 'segundo_tempo',
                display: (45 + secondHalfMinutes) + "'",
                description: '2° Tempo',
                is_live: true,
                minute: 45 + secondHalfMinutes,
                color: '#4caf50',
                icon: '🔴'
            };
        }
        
        // Tempo extra
        const extraStart = FIRST_HALF + HALF_TIME + SECOND_HALF;
        if (totalMinutes <= extraStart + EXTRA_FIRST) {
            const extraMinute = totalMinutes - extraStart;
            return {
                status: 'prolongamento',
                display: '90+' + extraMinute + "'",
                description: 'Tempo Extra',
                is_live: true,
                minute: 90 + extraMinute,
                color: '#9c27b0',
                icon: '⚡'
            };
        }
        
        // Penáltis
        const penaltiesStart = extraStart + EXTRA_FIRST + EXTRA_HALF + EXTRA_SECOND;
        if (totalMinutes <= penaltiesStart + 30) {
            return {
                status: 'penalties',
                display: 'PEN',
                description: 'Disputa de Penáltis',
                is_live: true,
                minute: null,
                color: '#f44336',
                icon: '🎯'
            };
        }
        
        // Finalizado (sem resultado)
        return {
            status: 'terminado',
            display: 'FT',
            description: 'Finalizado',
            is_live: false,
            minute: null,
            color: '#666666',
            icon: '✅'
        };
    }
    
    getStatusDetail(status) {
        return {
            color: status.color,
            icon: status.icon,
            isCritical: this.isCriticalPeriod(status.status, status.minute),
            timeRemaining: this.getTimeRemaining(status.status, status.minute)
        };
    }
    
    isCriticalPeriod(status, minute) {
        switch (status) {
            case 'primeiro_tempo':
                return minute >= 40;
            case 'segundo_tempo':
                return minute >= 80;
            case 'prolongamento':
                return minute >= 104;
            default:
                return false;
        }
    }
    
    getTimeRemaining(status, minute) {
        switch (status) {
            case 'primeiro_tempo':
                return 45 - minute;
            case 'segundo_tempo':
                return 45 - (minute - 45);
            case 'prolongamento':
                return 15 - (minute - 90);
            default:
                return null;
        }
    }
    
    getMatchPriority(match) {
        let priority = 0;
        
        // Jogos ao vivo têm prioridade
        if (match.status.is_live) {
            priority += 1000;
        }
        
        // Períodos críticos têm mais prioridade
        if (match.statusDetail.isCritical) {
            priority += 500;
        }
        
        // Times importantes (baseado em títulos)
        const homeTeam = this.teams.find(t => t.id === match.equipa_casa);
        const awayTeam = this.teams.find(t => t.id === match.equipa_fora);
        
        if (homeTeam && homeTeam.titulos_mundial > 0) {
            priority += homeTeam.titulos_mundial * 100;
        }
        if (awayTeam && awayTeam.titulos_mundial > 0) {
            priority += awayTeam.titulos_mundial * 100;
        }
        
        return priority;
    }
    
    setupAutoUpdate() {
        // Atualizar a cada 30 segundos
        this.updateInterval = setInterval(() => {
            this.updateMatchesStatus();
            this.renderLiveMatches();
        }, 30000);
        
        // Atualizar relógios a cada segundo para jogos ao vivo
        setInterval(() => {
            this.updateLiveClocks();
        }, 1000);
    }
    
    updateLiveClocks() {
        document.querySelectorAll('.live-clock').forEach(element => {
            const matchId = element.dataset.matchId;
            const match = this.matches.find(m => m.id == matchId);
            
            if (match && match.status.is_live) {
                const status = this.calculateMatchStatus(match);
                element.textContent = status.display;
                element.style.color = status.color;
            }
        });
    }
    
    setupEventListeners() {
        // Click em cards de jogos
        document.addEventListener('click', (e) => {
            const matchCard = e.target.closest('.match-card');
            if (matchCard) {
                const matchId = matchCard.dataset.matchId;
                this.showMatchDetails(matchId);
            }
        });
        
        // Filtros de status
        document.querySelectorAll('.status-filter').forEach(button => {
            button.addEventListener('click', (e) => {
                this.filterByStatus(e.target.dataset.status);
            });
        });
    }
    
    renderLiveMatches() {
        const container = document.getElementById('liveMatches');
        if (!container) return;
        
        if (this.liveMatches.length === 0) {
            container.innerHTML = '<div class="no-live-matches">📺 Nenhum jogo ao vivo no momento</div>';
            return;
        }
        
        container.innerHTML = this.liveMatches.map(match => this.renderLiveMatchCard(match)).join('');
    }
    
    renderLiveMatchCard(match) {
        const homeTeam = this.teams.find(t => t.id === match.equipa_casa);
        const awayTeam = this.teams.find(t => t.id === match.equipa_fora);
        
        if (!homeTeam || !awayTeam) return '';
        
        return `
            <div class="live-match-card ${match.statusDetail.isCritical ? 'critical' : ''}" data-match-id="${match.id}">
                <div class="live-header">
                    <span class="live-indicator">${match.status.icon} AO VIVO</span>
                    <span class="live-minute live-clock" data-match-id="${match.id}">${match.status.display}</span>
                </div>
                <div class="live-teams">
                    <div class="live-team home">
                        <span class="team-logo">${homeTeam.logo}</span>
                        <span class="team-name">${homeTeam.nome}</span>
                        <span class="live-score">${match.resultado.casa ?? 0}</span>
                    </div>
                    <div class="live-center">
                        <div class="match-time">
                            <span class="period">${match.status.description}</span>
                            ${match.statusDetail.timeRemaining ? `<span class="remaining">-${match.statusDetail.timeRemaining}</span>` : ''}
                        </div>
                    </div>
                    <div class="live-team away">
                        <span class="live-score">${match.resultado.fora ?? 0}</span>
                        <span class="team-name">${awayTeam.nome}</span>
                        <span class="team-logo">${awayTeam.logo}</span>
                    </div>
                </div>
                <div class="live-footer">
                    <span class="stadium">📍 ${match.estadio_id}</span>
                    <button class="btn-details" onclick="matchEngine.showMatchDetails(${match.id})">Ver Detalhes</button>
                </div>
            </div>
        `;
    }
    
    showMatchDetails(matchId) {
        // Implementar modal ou navegação para detalhes
        window.location.href = `match.php?id=${matchId}`;
    }
    
    filterByStatus(status) {
        const allCards = document.querySelectorAll('.match-card');
        
        allCards.forEach(card => {
            const matchId = card.dataset.matchId;
            const match = this.matches.find(m => m.id == matchId);
            
            if (match) {
                const shouldShow = status === 'all' || match.status.status === status;
                card.style.display = shouldShow ? 'block' : 'none';
            }
        });
        
        // Atualizar botões ativos
        document.querySelectorAll('.status-filter').forEach(btn => {
            btn.classList.toggle('active', btn.dataset.status === status);
        });
    }
    
    // Métodos para timeline
    renderTimeline(events) {
        const container = document.getElementById('matchTimeline');
        if (!container || !events.length) return;
        
        // Agrupar eventos por equipe
        const grouped = this.groupEventsByTeam(events);
        
        container.innerHTML = `
            <div class="timeline-container">
                <div class="timeline-home">
                    ${this.renderTeamEvents(grouped.casa, 'Casa')}
                </div>
                <div class="timeline-center">
                    ${this.renderTimelineMinutes(events)}
                </div>
                <div class="timeline-away">
                    ${this.renderTeamEvents(grouped.fora, 'Fora')}
                </div>
            </div>
        `;
    }
    
    groupEventsByTeam(events) {
        const grouped = { casa: [], fora: [], neutro: [] };
        
        events.forEach(event => {
            grouped[event.equipe] = grouped[event.equipe] || [];
            grouped[event.equipe].push(event);
        });
        
        return grouped;
    }
    
    renderTeamEvents(events, teamName) {
        return events.map(event => `
            <div class="timeline-event ${event.tipo}" data-minute="${event.minute}">
                <div class="event-icon">${event.icon}</div>
                <div class="event-content">
                    <div class="event-minute">${event.minute}'</div>
                    <div class="event-player">${event.jogador}</div>
                    <div class="event-type">${event.label}</div>
                </div>
            </div>
        `).join('');
    }
    
    renderTimelineMinutes(events) {
        const minutes = [...new Set(events.map(e => e.minute))].sort((a, b) => a - b);
        
        return minutes.map(minute => `
            <div class="timeline-minute ${this.isCriticalMinute(minute) ? 'critical' : ''}">
                ${minute}'
            </div>
        `).join('');
    }
    
    isCriticalMinute(minute) {
        return minute >= 40 && minute <= 45 || minute >= 80 && minute <= 90;
    }
    
    // Destructor
    destroy() {
        if (this.updateInterval) {
            clearInterval(this.updateInterval);
        }
    }
}

// Inicializar quando o DOM estiver pronto
document.addEventListener('DOMContentLoaded', () => {
    window.matchEngine = new MatchEngineFrontend();
});
