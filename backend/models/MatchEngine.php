<?php
/**
 * Match Engine - Mundial 2026
 * Motor inteligente para status e timeline de jogos
 */

class MatchEngine {
    
    // Durações em minutos
    const FIRST_HALF_DURATION = 45;
    const HALF_TIME_DURATION = 15;
    const SECOND_HALF_DURATION = 45;
    const EXTRA_TIME_FIRST_HALF = 15;
    const EXTRA_TIME_HALF_TIME = 5;
    const EXTRA_TIME_SECOND_HALF = 15;
    
    /**
     * Obter status detalhado do jogo
     */
    public static function getMatchStatus($match) {
        $now = new DateTime();
        $matchDateTime = new DateTime($match['data'] . ' ' . $match['hora']);
        
        // Se já tem resultado, está terminado
        if ($match['resultado']['casa'] !== null && $match['resultado']['fora'] !== null) {
            return [
                'status' => 'terminado',
                'display' => 'FT',
                'description' => 'Finalizado',
                'is_live' => false,
                'minute' => null
            ];
        }
        
        // Calcular tempo decorrido
        $interval = $now->diff($matchDateTime);
        $totalMinutes = $interval->h * 60 + $interval->i;
        
        // Antes do jogo
        if ($now < $matchDateTime) {
            $minutesToStart = $totalMinutes;
            
            if ($minutesToStart <= 30) {
                return [
                    'status' => 'pre_live',
                    'display' => 'Em breve',
                    'description' => 'Jogo começando em breve',
                    'is_live' => false,
                    'minute' => null
                ];
            }
            
            return [
                'status' => 'agendado',
                'display' => date('H:i', strtotime($match['hora'])),
                'description' => 'Agendado',
                'is_live' => false,
                'minute' => null
            ];
        }
        
        // Durante o jogo - calcular tempo exato
        return self::calculateLiveStatus($totalMinutes);
    }
    
    /**
     * Calcular status ao vivo baseado no tempo decorrido
     */
    private static function calculateLiveStatus($totalMinutes) {
        // Primeiro tempo
        if ($totalMinutes <= self::FIRST_HALF_DURATION) {
            return [
                'status' => 'primeiro_tempo',
                'display' => $totalMinutes . "'",
                'description' => '1° Tempo',
                'is_live' => true,
                'minute' => $totalMinutes
            ];
        }
        
        // Intervalo
        if ($totalMinutes <= self::FIRST_HALF_DURATION + self::HALF_TIME_DURATION) {
            return [
                'status' => 'intervalo',
                'display' => 'INT',
                'description' => 'Intervalo',
                'is_live' => true,
                'minute' => null
            ];
        }
        
        // Segundo tempo
        $secondHalfMinutes = $totalMinutes - self::FIRST_HALF_DURATION - self::HALF_TIME_DURATION;
        if ($secondHalfMinutes <= self::SECOND_HALF_DURATION) {
            return [
                'status' => 'segundo_tempo',
                'display' => (45 + $secondHalfMinutes) . "'",
                'description' => '2° Tempo',
                'is_live' => true,
                'minute' => 45 + $secondHalfMinutes
            ];
        }
        
        // Tempo extra - primeiro tempo
        $extraTimeStart = self::FIRST_HALF_DURATION + self::HALF_TIME_DURATION + self::SECOND_HALF_DURATION;
        if ($totalMinutes <= $extraTimeStart + self::EXTRA_TIME_FIRST_HALF) {
            $extraMinute = $totalMinutes - $extraTimeStart;
            return [
                'status' => 'prolongamento_primeiro',
                'display' => '90+' . $extraMinute . "'",
                'description' => 'Tempo Extra - 1°',
                'is_live' => true,
                'minute' => 90 + $extraMinute
            ];
        }
        
        // Tempo extra - intervalo
        if ($totalMinutes <= $extraTimeStart + self::EXTRA_TIME_FIRST_HALF + self::EXTRA_TIME_HALF_TIME) {
            return [
                'status' => 'prolongamento_intervalo',
                'display' => 'INT ET',
                'description' => 'Intervalo Tempo Extra',
                'is_live' => true,
                'minute' => null
            ];
        }
        
        // Tempo extra - segundo tempo
        $extraSecondHalfStart = $extraTimeStart + self::EXTRA_TIME_FIRST_HALF + self::EXTRA_TIME_HALF_TIME;
        if ($totalMinutes <= $extraSecondHalfStart + self::EXTRA_TIME_SECOND_HALF) {
            $extraMinute = $totalMinutes - $extraSecondHalfStart;
            return [
                'status' => 'prolongamento_segundo',
                'display' => '105+' . $extraMinute . "'",
                'description' => 'Tempo Extra - 2°',
                'is_live' => true,
                'minute' => 105 + $extraMinute
            ];
        }
        
        // Penáltis
        $penaltiesStart = $extraSecondHalfStart + self::EXTRA_TIME_SECOND_HALF;
        if ($totalMinutes <= $penaltiesStart + 30) { // 30 minutos para penáltis
            return [
                'status' => 'penalties',
                'display' => 'PEN',
                'description' => 'Disputa de Penáltis',
                'is_live' => true,
                'minute' => null
            ];
        }
        
        // Se passou de tudo e não tem resultado, consideramos terminado
        return [
            'status' => 'terminado',
            'display' => 'FT',
            'description' => 'Finalizado',
            'is_live' => false,
            'minute' => null
        ];
    }
    
    /**
     * Obter minuto formatado para exibição
     */
    public static function formatMinute($minute, $extraMinute = null) {
        if ($extraMinute !== null && $extraMinute > 0) {
            return $minute . '+' . $extraMinute . "'";
        }
        return $minute . "'";
    }
    
    /**
     * Verificar se jogo está em período crítico (final de tempo)
     */
    public static function isCriticalPeriod($status, $minute) {
        switch ($status) {
            case 'primeiro_tempo':
                return $minute >= 40;
            case 'segundo_tempo':
                return $minute >= 80;
            case 'prolongamento_primeiro':
                return $minute >= 104;
            case 'prolongamento_segundo':
                return $minute >= 119;
            default:
                return false;
        }
    }
    
    /**
     * Obter cor do status para UI
     */
    public static function getStatusColor($status) {
        $colors = [
            'agendado' => '#1976d2',
            'pre_live' => '#ff9800',
            'primeiro_tempo' => '#4caf50',
            'intervalo' => '#ff9800',
            'segundo_tempo' => '#4caf50',
            'prolongamento_primeiro' => '#9c27b0',
            'prolongamento_intervalo' => '#ff9800',
            'prolongamento_segundo' => '#9c27b0',
            'penalties' => '#f44336',
            'terminado' => '#666666'
        ];
        
        return $colors[$status] ?? '#666666';
    }
    
    /**
     * Obter ícone do status
     */
    public static function getStatusIcon($status) {
        $icons = [
            'agendado' => '⏰',
            'pre_live' => '⚡',
            'primeiro_tempo' => '🔴',
            'intervalo' => '⏸️',
            'segundo_tempo' => '🔴',
            'prolongamento_primeiro' => '⚡',
            'prolongamento_intervalo' => '⏸️',
            'prolongamento_segundo' => '⚡',
            'penalties' => '🎯',
            'terminado' => '✅'
        ];
        
        return $icons[$status] ?? '📋';
    }
    
    /**
     * Calcular tempo restante do jogo
     */
    public static function getTimeRemaining($status, $minute) {
        switch ($status) {
            case 'primeiro_tempo':
                return self::FIRST_HALF_DURATION - $minute;
            case 'segundo_tempo':
                return self::SECOND_HALF_DURATION - ($minute - 45);
            case 'prolongamento_primeiro':
                return self::EXTRA_TIME_FIRST_HALF - ($minute - 90);
            case 'prolongamento_segundo':
                return self::EXTRA_TIME_SECOND_HALF - ($minute - 105);
            default:
                return null;
        }
    }
    
    /**
     * Obter próximo status do jogo
     */
    public static function getNextStatus($status) {
        $next = [
            'agendado' => 'pre_live',
            'pre_live' => 'primeiro_tempo',
            'primeiro_tempo' => 'intervalo',
            'intervalo' => 'segundo_tempo',
            'segundo_tempo' => 'prolongamento_primeiro',
            'prolongamento_primeiro' => 'prolongamento_intervalo',
            'prolongamento_intervalo' => 'prolongamento_segundo',
            'prolongamento_segundo' => 'penalties',
            'penalties' => 'terminado',
            'terminado' => null
        ];
        
        return $next[$status] ?? null;
    }
}
