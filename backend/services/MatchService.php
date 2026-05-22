<?php
/**
 * Match Service - Mundial 2026
 * Lógica de negócio para jogos
 */

require_once __DIR__ . '/../repositories/MatchRepository.php';
require_once __DIR__ . '/../repositories/TeamRepository.php';

class MatchService {
    
    private $matchRepository;
    private $teamRepository;
    
    public function __construct() {
        $this->matchRepository = new MatchRepository();
        $this->teamRepository = new TeamRepository();
    }
    
    /**
     * Obter jogos ao vivo com status detalhado
     */
    public function getLiveMatchesWithStatus() {
        $matches = $this->matchRepository->getLiveMatches();
        
        foreach ($matches as &$match) {
            $match['status_detalhado'] = $this->calculateDetailedStatus($match);
            $match['prioridade'] = $this->calculateMatchPriority($match);
        }
        
        // Ordenar por prioridade
        usort($matches, function($a, $b) {
            return $b['prioridade'] - $a['prioridade'];
        });
        
        return $matches;
    }
    
    /**
     * Calcular status detalhado do jogo
     */
    private function calculateDetailedStatus($match) {
        $now = new DateTime();
        $matchDateTime = new DateTime($match['data_jogo'] . ' ' . $match['hora_jogo']);
        $interval = ($now->getTimestamp() - $matchDateTime->getTimestamp()) / 60;
        
        if ($match['status'] === 'terminado') {
            return [
                'status' => 'terminado',
                'display' => 'FT',
                'description' => 'Finalizado',
                'is_live' => false,
                'color' => '#666666'
            ];
        }
        
        if ($interval < 0) {
            return [
                'status' => 'agendado',
                'display' => $match['hora_jogo'],
                'description' => 'Agendado',
                'is_live' => false,
                'color' => '#1976d2'
            ];
        }
        
        return $this->calculateLiveStatus($interval);
    }
    
    /**
     * Calcular status ao vivo
     */
    private function calculateLiveStatus($totalMinutes) {
        if ($totalMinutes <= 45) {
            return [
                'status' => 'primeiro_tempo',
                'display' => floor($totalMinutes) . "'",
                'description' => '1° Tempo',
                'is_live' => true,
                'color' => '#4caf50'
            ];
        }
        
        if ($totalMinutes <= 60) {
            return [
                'status' => 'intervalo',
                'display' => 'INT',
                'description' => 'Intervalo',
                'is_live' => true,
                'color' => '#ff9800'
            ];
        }
        
        if ($totalMinutes <= 105) {
            return [
                'status' => 'segundo_tempo',
                'display' => (45 + floor($totalMinutes - 60)) . "'",
                'description' => '2° Tempo',
                'is_live' => true,
                'color' => '#4caf50'
            ];
        }
        
        return [
            'status' => 'terminado',
            'display' => 'FT',
            'description' => 'Finalizado',
            'is_live' => false,
            'color' => '#666666'
        ];
    }
    
    /**
     * Calcular prioridade do jogo
     */
    private function calculateMatchPriority($match) {
        $priority = 0;
        
        if ($match['status_detalhado']['is_live']) {
            $priority += 1000;
        }
        
        return $priority;
    }
}
