<?php
/**
 * Jogos Ao Vivo - Mundial 2026 Admin
 * Painel para gestão de jogos em tempo real
 */

require_once __DIR__ . '/auth.php';

// Verificar autenticação
requireAdmin();

// Carregar classes necessárias
require_once __DIR__ . '/../backend/models/DataProvider.php';
require_once __DIR__ . '/../backend/repositories/MatchRepository.php'; // Para métodos específicos de match

// Inicializar DataProvider
$dataProvider = new DataProvider();

// Obter jogos ao vivo
$liveMatches = $dataProvider->getLiveMatches();
$allMatches = $dataProvider->getMatches();
$matchRepository = new MatchRepository(); // Instanciar MatchRepository para ações diretas

// Processar ações
$message = '';
$error = '';

$action = $_GET['action'] ?? 'list';
$matchId = $_GET['id'] ?? null;

switch ($action) {
    case 'start':
        $result = handleStartMatch($matchId, $matchRepository);
        if ($result['success']) {
            $message = 'Jogo iniciado com sucesso!';
        } else {
            $error = $result['error'];
        }
        break;
        
    case 'update-status':
        $result = handleUpdateStatus($matchId, $_POST, $matchRepository);
        if ($result['success']) {
            $message = 'Status atualizado com sucesso!';
        } else {
            $error = $result['error'];
        }
        break;
        
    case 'add-event':
        $result = handleAddEvent($matchId, $_POST, $matchRepository);
        if ($result['success']) {
            $message = 'Evento adicionado com sucesso!';
        } else {
            $error = $result['error'];
        }
        break;
        
    case 'finish':
        $result = handleFinishMatch($matchId, $_POST, $matchRepository);
        if ($result['success']) {
            $message = 'Jogo finalizado com sucesso!';
        } else {
            $error = $result['error'];
        }
        break;
}

/**
 * Funções de processamento
 */
function handleStartMatch($matchId, $matchRepository) {
    try {
        if (!$matchId) {
            return ['success' => false, 'error' => 'ID do jogo não informado'];
        }
        
        $match = $matchRepository->find($matchId);
        if (!$match) {
            return ['success' => false, 'error' => 'Jogo não encontrado'];
        }
        
        $success = $matchRepository->updateStatus($matchId, 'ao_vivo');
        return $success ? ['success' => true] : ['success' => false, 'error' => 'Erro ao iniciar o jogo.'];
        
    } catch (Exception $e) {
        return ['success' => false, 'error' => 'Erro ao iniciar jogo: ' . $e->getMessage()];
    }
}

function handleUpdateStatus($matchId, $data, $dataProvider) {
    try { // DataProvider é usado aqui, mas MatchRepository é mais direto para status
        if (!$matchId) {
            return ['success' => false, 'error' => 'ID do jogo não informado'];
        }
        
        $status = $data['status'] ?? '';
        if (empty($status)) {
            return ['success' => false, 'error' => 'Status não informado'];
        }
        
        $success = $dataProvider->updateMatch($matchId, ['status' => $status]);
        return $success ? ['success' => true] : ['success' => false, 'error' => 'Erro ao atualizar o status.'];
        
    } catch (Exception $e) {
        return ['success' => false, 'error' => 'Erro ao atualizar status: ' . $e->getMessage()];
    }
}

function handleAddEvent($matchId, $data, $dataProvider) {
    try { // DataProvider é usado aqui, mas MatchRepository é mais direto para eventos
        if (!$matchId) {
            return ['success' => false, 'error' => 'ID do jogo não informado'];
        }
        
        $required = ['minuto', 'tipo', 'jogador', 'equipa'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                return ['success' => false, 'error' => 'Preencha todos os campos do evento'];
            }
        }
        
        // Validar minuto
        $minuto = (int)$data['minuto'];
        if ($minuto < 0 || $minuto > 120) {
            return ['success' => false, 'error' => 'Minuto inválido (0-120)'];
        }
        
        // Preparar evento
        $event = [
            'minuto' => $minuto,
            'minuto_extra' => (int)($data['minuto_extra'] ?? 0),
            'tipo' => $data['tipo'],
            'jogador' => $data['jogador'],
            'assistencia' => $data['assistencia'] ?? '',
            'equipa' => $data['equipa'],
            'descricao' => $data['descricao'] ?? ''
        ];
        
        $success = $matchRepository->addEvent($matchId, $event);
        return $success ? ['success' => true] : ['success' => false, 'error' => 'Erro ao adicionar o evento.'];
        
    } catch (Exception $e) {
        return ['success' => false, 'error' => 'Erro ao adicionar evento: ' . $e->getMessage()];
    }
}

function handleFinishMatch($matchId, $data, $dataProvider) {
    try { // DataProvider é usado aqui, mas MatchRepository é mais direto para finalizar
        if (!$matchId) {
            return ['success' => false, 'error' => 'ID do jogo não informado'];
        }
        
        $homeGoals = (int)($data['golos_casa'] ?? 0);
        $awayGoals = (int)($data['golos_fora'] ?? 0);
        
        if ($homeGoals < 0 || $awayGoals < 0) {
            return ['success' => false, 'error' => 'Gols não podem ser negativos'];
        }
        
        $success = $dataProvider->updateMatch($matchId, ['status' => 'finalizado', 'golos_casa' => $homeGoals, 'golos_fora' => $awayGoals]);
        return $success ? ['success' => true] : ['success' => false, 'error' => 'Erro ao finalizar o jogo.'];
        
    } catch (Exception $e) {
        return ['success' => false, 'error' => 'Erro ao finalizar jogo: ' . $e->getMessage()];
    }
}

function getMatchEvents($matchId, $dataProvider) {
    $match = $dataProvider->getMatchById($matchId);
    return $match['eventos'] ?? [];
}

function getEventIcon($type) {
    $icons = [
        'golo' => 'fa-futbol',
        'golo_contra' => 'fa-futbol',
        'cartao_amarelo' => 'fa-square text-warning',
        'cartao_vermelho' => 'fa-square text-danger',
        'substituicao' => 'fa-exchange-alt',
        'lesao' => 'fa-user-injured',
        'var' => 'fa-tv',
        'escanteio' => 'fa-flag',
        'defesa' => 'fa-hands',
        'fora_de_jogo' => 'fa-running'
    ];
    
    return $icons[$type] ?? 'fa-info-circle';
}

function getEventColor($type) {
    $colors = [
        'golo' => '#27ae60',
        'golo_contra' => '#e74c3c',
        'cartao_amarelo' => '#f39c12',
        'cartao_vermelho' => '#e74c3c',
        'substituicao' => '#3498db',
        'lesao' => '#e67e22',
        'var' => '#9b59b6',
        'escanteio' => '#95a5a6',
        'defesa' => '#34495e',
        'fora_de_jogo' => '#7f8c8d'
    ];
    
    return $colors[$type] ?? '#34495e';
}

function getStatusOptions() {
    return [
        'pre_live' => 'Pré-Jogo',
        'primeiro_tempo' => '1° Tempo',
        'intervalo' => 'Intervalo',
        'segundo_tempo' => '2° Tempo',
        'prolongamento' => 'Prorrogação',
        'penalties' => 'Penáltis',
        'terminado' => 'Terminado'
    ];
}

function getEventTypes() {
    return [
        'golo' => 'Gol',
        'golo_contra' => 'Gol Contra',
        'cartao_amarelo' => 'Cartão Amarelo',
        'cartao_vermelho' => 'Cartão Vermelho',
        'substituicao' => 'Substituição',
        'lesao' => 'Lesão',
        'var' => 'Revisão VAR',
        'escanteio' => 'Escanteio',
        'defesa' => 'Defesa',
        'fora_de_jogo' => 'Fora de Jogo'
    ];
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jogos Ao Vivo - Mundial 2026 Admin</title>
    <link rel="stylesheet" href="assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <!-- Sidebar -->
    <aside class="sidebar">
        <div class="sidebar-header">
            <div class="logo">
                <i class="fas fa-trophy"></i>
                <span>Mundial 2026</span>
            </div>
            <div class="admin-info">
                <i class="fas fa-user-shield"></i>
                <span>Admin</span>
            </div>
        </div>
        
        <nav class="sidebar-nav">
            <ul>
                <li>
                    <a href="index.php">
                        <i class="fas fa-tachometer-alt"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li>
                    <a href="matches.php">
                        <i class="fas fa-futbol"></i>
                        <span>Jogos</span>
                    </a>
                </li>
                <li class="active">
                    <a href="live-matches.php">
                        <i class="fas fa-broadcast-tower"></i>
                        <span>Jogos Ao Vivo</span>
                    </a>
                </li>
                <li>
                    <a href="teams.php">
                        <i class="fas fa-flag"></i>
                        <span>Seleções</span>
                    </a>
                </li>
                <li>
                    <a href="players.php">
                        <i class="fas fa-users"></i>
                        <span>Jogadores</span>
                    </a>
                </li>
                <li>
                    <a href="groups.php">
                        <i class="fas fa-layer-group"></i>
                        <span>Grupos</span>
                    </a>
                </li>
                <li>
                    <a href="stadiums.php">
                        <i class="fas fa-stadium"></i>
                        <span>Estádios</span>
                    </a>
                </li>
                <li>
                    <a href="news.php">
                        <i class="fas fa-newspaper"></i>
                        <span>Notícias</span>
                    </a>
                </li>
                <li>
                    <a href="ads.php">
                        <i class="fas fa-ad"></i>
                        <span>Publicidade</span>
                    </a>
                </li>
                <li>
                    <a href="users.php">
                        <i class="fas fa-user-cog"></i>
                        <span>Usuários</span>
                    </a>
                </li>
                <li>
                    <a href="settings.php">
                        <i class="fas fa-cog"></i>
                        <span>Configurações</span>
                    </a>
                </li>
            </ul>
        </nav>
        
        <div class="sidebar-footer">
            <a href="../logout.php" class="logout-btn">
                <i class="fas fa-sign-out-alt"></i>
                <span>Sair</span>
            </a>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="main-content">
        <!-- Header -->
        <header class="header">
            <div class="header-left">
                <button class="sidebar-toggle" id="sidebarToggle">
                    <i class="fas fa-bars"></i>
                </button>
                <h1 class="page-title">Jogos Ao Vivo</h1>
            </div>
            <div class="header-right">
                <div class="live-indicator">
                    <i class="fas fa-circle text-danger"></i>
                    <span><?php echo count($liveMatches); ?> Jogos Ao Vivo</span>
                </div>
                <div class="datetime">
                    <i class="fas fa-clock"></i>
                    <span id="currentDateTime"></span>
                </div>
            </div>
        </header>

        <!-- Content -->
        <div class="dashboard-content">
            <?php if ($message): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-triangle"></i>
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <?php if (empty($liveMatches)): ?>
                <!-- Nenhum jogo ao vivo -->
                <section class="content-section">
                    <div class="empty-state">
                        <i class="fas fa-broadcast-tower"></i>
                        <h2>Nenhum jogo ao vivo no momento</h2>
                        <p>Inicie um jogo para começar a gerenciar eventos em tempo real</p>
                        
                        <div class="quick-start">
                            <h3>Iniciar Jogo Rápido</h3>
                            <form method="GET" class="quick-start-form">
                                <select name="id" required>
                                    <option value="">Selecione um jogo...</option>
                                    <?php foreach ($allMatches as $match): ?>
                                        <?php if ($match['status'] === 'agendado'): ?>
                                            <option value="<?php echo $match['id']; ?>">
                                                <?php echo htmlspecialchars($match['equipa_casa_nome'] ?? 'Time A'); ?> vs 
                                                <?php echo htmlspecialchars($match['equipa_fora_nome'] ?? 'Time B'); ?>
                                                (<?php echo date('d/m H:i', strtotime($match['data'] . ' ' . ($match['hora'] ?? '00:00'))); ?>)
                                            </option>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </select>
                                <input type="hidden" name="action" value="start">
                                <button type="submit" class="btn btn-success">
                                    <i class="fas fa-play"></i>
                                    Iniciar Jogo
                                </button>
                            </form>
                        </div>
                    </div>
                </section>
            <?php else: ?>
                <!-- Lista de jogos ao vivo -->
                <section class="live-matches-section">
                    <?php foreach ($liveMatches as $match): ?>
                        <div class="live-match-card">
                            <div class="match-header">
                                <div class="match-teams">
                                    <div class="team home">
                                        <span class="team-name"><?php echo htmlspecialchars($match['equipa_casa_nome'] ?? 'Time A'); ?></span>
                                        <span class="team-score" id="score-<?php echo $match['id']; ?>-home">0</span>
                                    </div>
                                    <div class="match-info">
                                        <span class="vs">VS</span>
                                        <span class="match-time" id="time-<?php echo $match['id']; ?>">
                                            <i class="fas fa-clock"></i>
                                            00:00
                                        </span>
                                        <span class="match-status" id="status-<?php echo $match['id']; ?>">
                                            <?php echo ucfirst($match['status'] ?? 'Agendado'); ?>
                                        </span>
                                    </div>
                                    <div class="team away">
                                        <span class="team-score" id="score-<?php echo $match['id']; ?>-away">0</span>
                                        <span class="team-name"><?php echo htmlspecialchars($match['equipa_fora_nome'] ?? 'Time B'); ?></span>
                                    </div>
                                </div>
                            </div>

                            <!-- Controles do Jogo -->
                            <div class="match-controls">
                                <div class="control-group">
                                    <h4>Status do Jogo</h4>
                                    <form method="POST" action="live-matches.php?action=update-status&id=<?php echo $match['id']; ?>" class="status-form">
                                        <select name="status" class="status-select">
                                            <?php foreach (getStatusOptions() as $value => $label): ?>
                                                <option value="<?php echo $value; ?>" <?php echo ($match['status'] ?? '') === $value ? 'selected' : ''; ?>>
                                                    <?php echo $label; ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button type="submit" class="btn btn-sm btn-primary">
                                            <i class="fas fa-sync"></i>
                                            Atualizar
                                        </button>
                                    </form>
                                </div>

                                <div class="control-group">
                                    <h4>Adicionar Evento</h4>
                                    <form method="POST" action="live-matches.php?action=add-event&id=<?php echo $match['id']; ?>" class="event-form">
                                        <div class="event-form-grid">
                                            <div class="form-group">
                                                <label>Minuto</label>
                                                <input type="number" name="minuto" min="0" max="120" required>
                                            </div>
                                            <div class="form-group">
                                                <label>+ Tempo</label>
                                                <input type="number" name="minuto_extra" min="0" max="15" value="0">
                                            </div>
                                            <div class="form-group">
                                                <label>Tipo</label>
                                                <select name="tipo" required>
                                                    <?php foreach (getEventTypes() as $value => $label): ?>
                                                        <option value="<?php echo $value; ?>"><?php echo $label; ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                            <div class="form-group">
                                                <label>Jogador</label>
                                                <input type="text" name="jogador" required>
                                            </div>
                                            <div class="form-group">
                                                <label>Assistência</label>
                                                <input type="text" name="assistencia">
                                            </div>
                                            <div class="form-group">
                                                <label>Equipe</label>
                                                <select name="equipa" required>
                                                    <option value="casa">Casa</option>
                                                    <option value="fora">Fora</option>
                                                </select>
                                            </div>
                                            <div class="form-group">
                                                <label>Descrição</label>
                                                <input type="text" name="descricao">
                                            </div>
                                        </div>
                                        <button type="submit" class="btn btn-sm btn-success">
                                            <i class="fas fa-plus"></i>
                                            Adicionar Evento
                                        </button>
                                    </form>
                                </div>

                                <div class="control-group">
                                    <h4>Finalizar Jogo</h4>
                                    <form method="POST" action="live-matches.php?action=finish&id=<?php echo $match['id']; ?>" class="finish-form">
                                        <div class="finish-form-grid">
                                            <div class="form-group">
                                                <label>Gols Casa</label>
                                                <input type="number" name="golos_casa" min="0" required>
                                            </div>
                                            <div class="form-group">
                                                <label>Gols Fora</label>
                                                <input type="number" name="golos_fora" min="0" required>
                                            </div>
                                        </div>
                                        <button type="submit" class="btn btn-sm btn-danger" data-confirm="Tem certeza que deseja finalizar este jogo?">
                                            <i class="fas fa-flag-checkered"></i>
                                            Finalizar Jogo
                                        </button>
                                    </form>
                                </div>
                            </div>

                            <!-- Timeline de Eventos -->
                            <div class="match-events">
                                <h4>Timeline do Jogo</h4>
                                <div class="events-timeline" id="events-<?php echo $match['id']; ?>">
                                    <?php $events = getMatchEvents($match['id'], $dataProvider); ?>
                                    <?php if (empty($events)): ?>
                                        <div class="no-events">
                                            <i class="fas fa-info-circle"></i>
                                            <p>Nenhum evento registrado ainda</p>
                                        </div>
                                    <?php else: ?>
                                        <?php foreach ($events as $event): ?>
                                            <div class="event-item">
                                                <div class="event-time">
                                                    <span class="minute"><?php echo $event['minuto']; ?></span>
                                                    <?php if ($event['minuto_extra'] > 0): ?>
                                                        <span class="extra-time">+<?php echo $event['minuto_extra']; ?></span>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="event-icon" style="color: <?php echo getEventColor($event['tipo']); ?>">
                                                    <i class="fas <?php echo getEventIcon($event['tipo']); ?>"></i>
                                                </div>
                                                <div class="event-details">
                                                    <div class="event-type"><?php echo getEventTypes()[$event['tipo']] ?? $event['tipo']; ?></div>
                                                    <div class="event-description">
                                                        <?php echo htmlspecialchars($event['jogador']); ?>
                                                        <?php if ($event['assistencia']): ?>
                                                            (assist: <?php echo htmlspecialchars($event['assistencia']); ?>)
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                                <div class="event-team">
                                                    <span class="team-indicator team-<?php echo $event['equipa']; ?>">
                                                        <?php echo ucfirst($event['equipa']); ?>
                                                    </span>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </section>
            <?php endif; ?>
        </div>
    </main>

    <!-- Scripts -->
    <script src="assets/js/admin.js"></script>
    <script>
        // Atualizar data/hora
        function updateDateTime() {
            const now = new Date();
            const options = { 
                weekday: 'long', 
                year: 'numeric', 
                month: 'long', 
                day: 'numeric',
                hour: '2-digit',
                minute: '2-digit'
            };
            document.getElementById('currentDateTime').textContent = now.toLocaleDateString('pt-BR', options);
        }
        
        updateDateTime();
        setInterval(updateDateTime, 1000);
        
        // Simular contador de tempo
        let matchTimers = {};
        
        function startMatchTimer(matchId) {
            if (matchTimers[matchId]) {
                clearInterval(matchTimers[matchId]);
            }
            
            let minutes = 0;
            let seconds = 0;
            
            matchTimers[matchId] = setInterval(() => {
                seconds++;
                if (seconds >= 60) {
                    minutes++;
                    seconds = 0;
                }
                
                const timeElement = document.getElementById(`time-${matchId}`);
                if (timeElement) {
                    timeElement.innerHTML = `<i class="fas fa-clock"></i> ${String(minutes).padStart(2, '0')}:${String(seconds).padStart(2, '0')}`;
                }
            }, 1000);
        }
        
        // Iniciar timers para jogos ao vivo
        <?php foreach ($liveMatches as $match): ?>
            startMatchTimer(<?php echo $match['id']; ?>);
        <?php endforeach; ?>
        
        // Toggle sidebar
        document.getElementById('sidebarToggle').addEventListener('click', function() {
            document.querySelector('.sidebar').classList.toggle('collapsed');
        });
        
        // Auto-scroll para novos eventos
        function scrollToBottom(matchId) {
            const eventsContainer = document.getElementById(`events-${matchId}`);
            if (eventsContainer) {
                eventsContainer.scrollTop = eventsContainer.scrollHeight;
            }
        }
        
        // Scroll inicial para o final
        <?php foreach ($liveMatches as $match): ?>
            scrollToBottom(<?php echo $match['id']; ?>);
        <?php endforeach; ?>
    </script>

    <!-- Estilos adicionais para esta página -->
    <style>
        .live-matches-section {
            display: grid;
            gap: 30px;
        }

        .live-match-card {
            background: var(--bg-primary);
            border-radius: var(--radius-lg);
            padding: 25px;
            box-shadow: var(--shadow-md);
            border: 1px solid var(--border-light);
        }

        .match-header {
            margin-bottom: 25px;
        }

        .match-teams {
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: var(--bg-secondary);
            padding: 20px;
            border-radius: var(--radius-md);
        }

        .team {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 10px;
        }

        .team.home {
            order: 1;
        }

        .team.away {
            order: 3;
        }

        .match-info {
            order: 2;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 8px;
        }

        .team-name {
            font-size: 16px;
            font-weight: 600;
            color: var(--text-primary);
        }

        .team-score {
            font-size: 32px;
            font-weight: 700;
            color: var(--primary-color);
            background: var(--bg-primary);
            padding: 10px 20px;
            border-radius: var(--radius-md);
            min-width: 80px;
            text-align: center;
        }

        .vs {
            font-size: 14px;
            color: var(--text-secondary);
            font-weight: 500;
        }

        .match-time {
            display: flex;
            align-items: center;
            gap: 5px;
            font-size: 14px;
            font-weight: 500;
            color: var(--primary-color);
        }

        .match-status {
            background: var(--danger-color);
            color: white;
            padding: 4px 8px;
            border-radius: var(--radius-sm);
            font-size: 11px;
            font-weight: 500;
            text-transform: uppercase;
        }

        .match-controls {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 25px;
            margin-bottom: 25px;
        }

        .control-group {
            background: var(--bg-secondary);
            padding: 20px;
            border-radius: var(--radius-md);
        }

        .control-group h4 {
            margin-bottom: 15px;
            color: var(--text-primary);
            font-size: 16px;
            font-weight: 600;
        }

        .status-form {
            display: flex;
            gap: 10px;
            align-items: flex-end;
        }

        .status-select {
            flex: 1;
            padding: 8px 12px;
            border: 1px solid var(--border-color);
            border-radius: var(--radius-md);
            font-size: 14px;
        }

        .event-form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
            gap: 10px;
            margin-bottom: 15px;
        }

        .event-form .form-group {
            margin-bottom: 0;
        }

        .event-form label {
            display: block;
            margin-bottom: 5px;
            font-size: 12px;
            font-weight: 500;
            color: var(--text-primary);
        }

        .event-form input,
        .event-form select {
            width: 100%;
            padding: 6px 8px;
            border: 1px solid var(--border-color);
            border-radius: var(--radius-sm);
            font-size: 13px;
        }

        .finish-form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin-bottom: 15px;
        }

        .finish-form .form-group {
            margin-bottom: 0;
        }

        .finish-form label {
            display: block;
            margin-bottom: 5px;
            font-size: 13px;
            font-weight: 500;
            color: var(--text-primary);
        }

        .finish-form input {
            width: 100%;
            padding: 8px 12px;
            border: 1px solid var(--border-color);
            border-radius: var(--radius-md);
            font-size: 14px;
        }

        .match-events {
            background: var(--bg-secondary);
            padding: 20px;
            border-radius: var(--radius-md);
        }

        .match-events h4 {
            margin-bottom: 15px;
            color: var(--text-primary);
            font-size: 16px;
            font-weight: 600;
        }

        .events-timeline {
            max-height: 300px;
            overflow-y: auto;
            padding-right: 10px;
        }

        .no-events {
            text-align: center;
            padding: 20px;
            color: var(--text-secondary);
        }

        .no-events i {
            font-size: 24px;
            margin-bottom: 10px;
        }

        .event-item {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 12px 0;
            border-bottom: 1px solid var(--border-light);
        }

        .event-item:last-child {
            border-bottom: none;
        }

        .event-time {
            display: flex;
            flex-direction: column;
            align-items: center;
            min-width: 50px;
        }

        .minute {
            font-weight: 600;
            font-size: 14px;
        }

        .extra-time {
            font-size: 11px;
            color: var(--text-secondary);
        }

        .event-icon {
            font-size: 16px;
            min-width: 20px;
            text-align: center;
        }

        .event-details {
            flex: 1;
        }

        .event-type {
            font-weight: 500;
            font-size: 13px;
            margin-bottom: 2px;
        }

        .event-description {
            font-size: 12px;
            color: var(--text-secondary);
        }

        .event-team {
            min-width: 60px;
        }

        .team-indicator {
            padding: 2px 6px;
            border-radius: var(--radius-sm);
            font-size: 10px;
            font-weight: 500;
            text-transform: uppercase;
        }

        .team-indicator.team-casa {
            background: rgba(52, 152, 219, 0.1);
            color: var(--secondary-color);
        }

        .team-indicator.team-fora {
            background: rgba(231, 76, 60, 0.1);
            color: var(--danger-color);
        }

        .quick-start {
            background: var(--bg-primary);
            padding: 25px;
            border-radius: var(--radius-md);
            margin-top: 20px;
            border: 1px solid var(--border-light);
        }

        .quick-start h3 {
            margin-bottom: 15px;
            color: var(--text-primary);
        }

        .quick-start-form {
            display: flex;
            gap: 10px;
            align-items: flex-end;
        }

        .quick-start-form select {
            flex: 1;
            padding: 10px 12px;
            border: 1px solid var(--border-color);
            border-radius: var(--radius-md);
            font-size: 14px;
        }

        @media (max-width: 768px) {
            .match-controls {
                grid-template-columns: 1fr;
            }
            
            .event-form-grid {
                grid-template-columns: 1fr;
            }
            
            .finish-form-grid {
                grid-template-columns: 1fr;
            }
            
            .match-teams {
                flex-direction: column;
                gap: 15px;
            }
            
            .team {
                order: unset !important;
            }
            
            .match-info {
                order: unset !important;
            }
            
            .quick-start-form {
                flex-direction: column;
            }
        }
    </style>
</body>
</html>
