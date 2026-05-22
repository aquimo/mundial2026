<?php
/**
 * Timeline Engine - Mundial 2026
 * Sistema avançado de eventos de jogos
 */

class TimelineEngine {
    
    // Tipos de eventos suportados
    const EVENT_TYPES = [
        'golo' => [
            'icon' => '⚽',
            'color' => '#4caf50',
            'label' => 'Gol',
            'important' => true
        ],
        'auto_golo' => [
            'icon' => '🥅',
            'color' => '#f44336',
            'label' => 'Gol Contra',
            'important' => true
        ],
        'penalti' => [
            'icon' => '🎯',
            'color' => '#4caf50',
            'label' => 'Penálti',
            'important' => true
        ],
        'penalti_perdido' => [
            'icon' => '❌',
            'color' => '#f44336',
            'label' => 'Penálti Perdido',
            'important' => true
        ],
        'cartao_amarelo' => [
            'icon' => '🟨',
            'color' => '#ff9800',
            'label' => 'Cartão Amarelo',
            'important' => false
        ],
        'segundo_amarelo' => [
            'icon' => '🟨🟨',
            'color' => '#ff5722',
            'label' => '2° Amarelo',
            'important' => true
        ],
        'cartao_vermelho' => [
            'icon' => '🟥',
            'color' => '#f44336',
            'label' => 'Cartão Vermelho',
            'important' => true
        ],
        'substituicao' => [
            'icon' => '🔄',
            'color' => '#2196f3',
            'label' => 'Substituição',
            'important' => false
        ],
        'lesao' => [
            'icon' => '🏥',
            'color' => '#9c27b0',
            'label' => 'Lesão',
            'important' => true
        ],
        'VAR' => [
            'icon' => '📺',
            'color' => '#607d8b',
            'label' => 'VAR',
            'important' => true
        ],
        'falta' => [
            'icon' => '⚠️',
            'color' => '#795548',
            'label' => 'Falta',
            'important' => false
        ],
        'canto' => [
            'icon' => '🚩',
            'color' => '#ff9800',
            'label' => 'Escanteio',
            'important' => false
        ],
        'remate' => [
            'icon' => '🥅',
            'color' => '#03a9f4',
            'label' => 'Remate',
            'important' => false
        ],
        'remate_bloqueado' => [
            'icon' => '🛡️',
            'color' => '#607d8b',
            'label' => 'Remate Bloqueado',
            'important' => false
        ],
        'defesa_guarda_redes' => [
            'icon' => '🧤',
            'color' => '#4caf50',
            'label' => 'Defesa',
            'important' => true
        ]
    ];
    
    /**
     * Criar evento de timeline
     */
    public static function createEvent($minute, $tipo, $jogador, $equipe, $dados = []) {
        return [
            'id' => uniqid(),
            'minute' => $minute,
            'minute_extra' => $dados['minute_extra'] ?? null,
            'tipo' => $tipo,
            'jogador' => $jogador,
            'jogador_assistencia' => $dados['jogador_assistencia'] ?? null,
            'equipe' => $equipe,
            'descricao' => $dados['descricao'] ?? '',
            'timestamp' => date('Y-m-d H:i:s'),
            'important' => self::EVENT_TYPES[$tipo]['important'] ?? false,
            'icon' => self::EVENT_TYPES[$tipo]['icon'] ?? '📋',
            'color' => self::EVENT_TYPES[$tipo]['color'] ?? '#666',
            'label' => self::EVENT_TYPES[$tipo]['label'] ?? ucfirst($tipo)
        ];
    }
    
    /**
     * Formatar minuto para exibição
     */
    public static function formatMinute($minute, $minuteExtra = null) {
        if ($minuteExtra && $minuteExtra > 0) {
            return $minute . '+' . $minuteExtra . "'";
        }
        return $minute . "'";
    }
    
    /**
     * Ordenar eventos por minuto
     */
    public static function sortEvents($events) {
        usort($events, function($a, $b) {
            // Comparar minuto principal
            if ($a['minute'] != $b['minute']) {
                return $a['minute'] - $b['minute'];
            }
            
            // Se minutos iguais, comparar minuto extra
            $aExtra = $a['minute_extra'] ?? 0;
            $bExtra = $b['minute_extra'] ?? 0;
            
            if ($aExtra != $bExtra) {
                return $aExtra - $bExtra;
            }
            
            // Se ainda iguais, manter ordem original
            return 0;
        });
        
        return $events;
    }
    
    /**
     * Agrupar eventos por equipe
     */
    public static function groupByTeam($events) {
        $grouped = [
            'casa' => [],
            'fora' => [],
            'neutro' => []
        ];
        
        foreach ($events as $event) {
            $grouped[$event['equipe']][] = $event;
        }
        
        return $grouped;
    }
    
    /**
     * Filtrar eventos importantes
     */
    public static function getImportantEvents($events) {
        return array_filter($events, function($event) {
            return $event['important'];
        });
    }
    
    /**
     * Obter estatísticas da timeline
     */
    public static function getTimelineStats($events) {
        $stats = [
            'total' => count($events),
            'important' => 0,
            'by_type' => [],
            'by_team' => ['casa' => 0, 'fora' => 0, 'neutro' => 0],
            'goals' => 0,
            'cards' => ['yellow' => 0, 'red' => 0],
            'substitutions' => 0
        ];
        
        foreach ($events as $event) {
            // Contar importantes
            if ($event['important']) {
                $stats['important']++;
            }
            
            // Contar por tipo
            if (!isset($stats['by_type'][$event['tipo']])) {
                $stats['by_type'][$event['tipo']] = 0;
            }
            $stats['by_type'][$event['tipo']]++;
            
            // Contar por equipe
            $stats['by_team'][$event['equipe']]++;
            
            // Contar estatísticas específicas
            switch ($event['tipo']) {
                case 'golo':
                case 'penalti':
                    $stats['goals']++;
                    break;
                case 'cartao_amarelo':
                case 'segundo_amarelo':
                    $stats['cards']['yellow']++;
                    break;
                case 'cartao_vermelho':
                    $stats['cards']['red']++;
                    break;
                case 'substituicao':
                    $stats['substitutions']++;
                    break;
            }
        }
        
        return $stats;
    }
    
    /**
     * Gerar descrição automática do evento
     */
    public static function generateDescription($event) {
        $templates = [
            'golo' => '{jogador} marca! ⚽',
            'auto_golo' => '{jogador} marca contra! 🥅',
            'penalti' => '{jogador} marca de penálti! 🎯',
            'penalti_perdido' => '{jogador} perde penálti! ❌',
            'cartao_amarelo' => '{jogador} recebe cartão amarelo 🟨',
            'segundo_amarelo' => '{jogador} recebe 2° amarelo → vermelho 🟨🟨',
            'cartao_vermelho' => '{jogador} expulso! 🟥',
            'substituicao' => '{jogador} substituído',
            'lesao' => '{jogador} lesionado 🏥',
            'VAR' => 'Análise VAR em andamento 📺',
            'falta' => 'Falta em {jogador} ⚠️',
            'canto' => 'Escanteio para a equipe 🚩',
            'remate' => '{jogador} remata 🥅',
            'remate_bloqueado' => 'Remate bloqueado 🛡️',
            'defesa_guarda_redes' => 'Grande defesa! 🧤'
        ];
        
        $template = $templates[$event['tipo']] ?? '{jogador} - {tipo}';
        
        $description = str_replace(
            ['{jogador}', '{tipo}'],
            [$event['jogador'], $event['label']],
            $template
        );
        
        // Adicionar assistência se existir
        if ($event['jogador_assistencia']) {
            $description .= ' (Ass: ' . $event['jogador_assistencia'] . ')';
        }
        
        return $description;
    }
    
    /**
     * Obter eventos por período do jogo
     */
    public static function getEventsByPeriod($events) {
        $periods = [
            'primeiro_tempo' => [],
            'intervalo' => [],
            'segundo_tempo' => [],
            'prolongamento' => [],
            'penalties' => []
        ];
        
        foreach ($events as $event) {
            $minute = $event['minute'];
            
            if ($minute <= 45) {
                $periods['primeiro_tempo'][] = $event;
            } elseif ($minute <= 90) {
                $periods['segundo_tempo'][] = $event;
            } elseif ($minute <= 120) {
                $periods['prolongamento'][] = $event;
            } else {
                $periods['penalties'][] = $event;
            }
        }
        
        return $periods;
    }
    
    /**
     * Obter momento do jogo (primeiro tempo, segundo tempo, etc.)
     */
    public static function getGameMoment($minute) {
        if ($minute <= 45) {
            return [
                'period' => 'primeiro_tempo',
                'label' => '1° Tempo',
                'progress' => ($minute / 45) * 100
            ];
        } elseif ($minute <= 90) {
            return [
                'period' => 'segundo_tempo',
                'label' => '2° Tempo',
                'progress' => (($minute - 45) / 45) * 100
            ];
        } elseif ($minute <= 105) {
            return [
                'period' => 'prolongamento_primeiro',
                'label' => 'Tempo Extra - 1°',
                'progress' => (($minute - 90) / 15) * 100
            ];
        } elseif ($minute <= 120) {
            return [
                'period' => 'prolongamento_segundo',
                'label' => 'Tempo Extra - 2°',
                'progress' => (($minute - 105) / 15) * 100
            ];
        } else {
            return [
                'period' => 'penalties',
                'label' => 'Penáltis',
                'progress' => 100
            ];
        }
    }
    
    /**
     * Obter eventos recentes (últimos 5 minutos)
     */
    public static function getRecentEvents($events, $currentMinute, $windowMinutes = 5) {
        $recent = [];
        
        foreach ($events as $event) {
            if ($event['minute'] >= ($currentMinute - $windowMinutes)) {
                $recent[] = $event;
            }
        }
        
        return self::sortEvents($recent);
    }
    
    /**
     * Obter milestone do jogo (primeiro gol, etc.)
     */
    public static function getMilestones($events) {
        $milestones = [];
        
        foreach ($events as $event) {
            if ($event['tipo'] === 'golo' || $event['tipo'] === 'penalti') {
                if (!isset($milestones['first_goal'])) {
                    $milestones['first_goal'] = $event;
                }
                
                if (!isset($milestones['last_goal']) || $event['minute'] > $milestones['last_goal']['minute']) {
                    $milestones['last_goal'] = $event;
                }
            }
            
            if ($event['tipo'] === 'cartao_vermelho' || $event['tipo'] === 'segundo_amarelo') {
                if (!isset($milestones['first_red'])) {
                    $milestones['first_red'] = $event;
                }
            }
        }
        
        return $milestones;
    }
}
