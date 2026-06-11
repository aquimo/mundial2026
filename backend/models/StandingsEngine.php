<?php
/**
 * Standings Engine - Mundial 2026
 * Motor avançado de classificação automática
 */

class StandingsEngine {
    
    /**
     * Calcular classificação completa de um grupo
     */
    public static function calculateGroupStandings($groupLetter, $matches, $teams) {
        // Obter times do grupo
        $groupTeams = array_filter($teams, function($team) use ($groupLetter) {
            return $team['grupo'] === $groupLetter;
        });
        
        // Inicializar tabela
        $table = [];
        foreach ($groupTeams as $team) {
            $table[$team['id']] = [
                'team_id' => $team['id'],
                'team_name' => $team['nome'],
                'team_logo' => $team['logo'],
                'games_played' => 0,
                'wins' => 0,
                'draws' => 0,
                'losses' => 0,
                'goals_for' => 0,
                'goals_against' => 0,
                'goal_difference' => 0,
                'points' => 0,
                'fair_play_points' => 0,
                'fifa_ranking' => $team['fifa_ranking'] ?? 999,
                'head_to_head_points' => 0,
                'head_to_head_goal_difference' => 0,
                'head_to_head_goals_for' => 0,
                'win_percentage' => 0,
                'form' => [], // últimos 5 jogos
                'home_record' => ['wins' => 0, 'draws' => 0, 'losses' => 0, 'goals' => 0],
                'away_record' => ['wins' => 0, 'draws' => 0, 'losses' => 0, 'goals' => 0],
                'clean_sheets' => 0,
                'failed_to_score' => 0
            ];
        }
        
        // Processar cada jogo do grupo
        foreach ($matches as $match) {
            $homeTeam = $teams[$match['equipa_casa']] ?? null;
            $awayTeam = $teams[$match['equipa_fora']] ?? null;
            
            if ($homeTeam && $awayTeam && 
                $homeTeam['grupo'] === $groupLetter && 
                $awayTeam['grupo'] === $groupLetter &&
                $match['resultado']['casa'] !== null) {
                
                self::processMatch($table, $match);
            }
        }
        
        // Calcular métricas de confronto direto (H2H) para desempate
        self::calculateH2HMetrics($table, $matches);

        // Calcular estatísticas adicionais
        foreach ($table as &$teamStats) {
            self::calculateAdditionalStats($teamStats);
        }
        
        // Ordenar por critérios oficiais da FIFA
        $sortedTable = self::sortStandings($table);
        
        return array_values($sortedTable);
    }
    
    /**
     * Processar resultado de um jogo
     */
    private static function processMatch(&$table, $match) {
        $homeId = $match['equipa_casa'];
        $awayId = $match['equipa_fora'];
        $homeGoals = $match['resultado']['casa'];
        $awayGoals = $match['resultado']['fora'];
        
        // Atualizar jogos disputados
        $table[$homeId]['games_played']++;
        $table[$awayId]['games_played']++;
        
        // Atualizar gols
        $table[$homeId]['goals_for'] += $homeGoals;
        $table[$homeId]['goals_against'] += $awayGoals;
        $table[$awayId]['goals_for'] += $awayGoals;
        $table[$awayId]['goals_against'] += $homeGoals;
        
        // Atualizar record mandante/visitante
        $table[$homeId]['home_record']['goals'] += $homeGoals;
        $table[$awayId]['away_record']['goals'] += $awayGoals;
        
        // Clean sheets e failed to score
        if ($awayGoals === 0) {
            $table[$homeId]['clean_sheets']++;
            $table[$awayId]['failed_to_score']++;
        }
        if ($homeGoals === 0) {
            $table[$awayId]['clean_sheets']++;
            $table[$homeId]['failed_to_score']++;
        }
        
        // Determinar resultado e atualizar pontos
        if ($homeGoals > $awayGoals) {
            // Vitória casa
            $table[$homeId]['wins']++;
            $table[$homeId]['points'] += 3;
            $table[$homeId]['home_record']['wins']++;
            $table[$awayId]['losses']++;
            $table[$awayId]['away_record']['losses']++;
            
            // Adicionar ao form
            array_unshift($table[$homeId]['form'], 'W');
            array_unshift($table[$awayId]['form'], 'L');
            
        } elseif ($awayGoals > $homeGoals) {
            // Vitória fora
            $table[$awayId]['wins']++;
            $table[$awayId]['points'] += 3;
            $table[$awayId]['away_record']['wins']++;
            $table[$homeId]['losses']++;
            $table[$homeId]['home_record']['losses']++;
            
            // Adicionar ao form
            array_unshift($table[$awayId]['form'], 'W');
            array_unshift($table[$homeId]['form'], 'L');
            
        } else {
            // Empate
            $table[$homeId]['draws']++;
            $table[$homeId]['points'] += 1;
            $table[$homeId]['home_record']['draws']++;
            $table[$awayId]['draws']++;
            $table[$awayId]['points'] += 1;
            $table[$awayId]['away_record']['draws']++;
            
            // Adicionar ao form
            array_unshift($table[$homeId]['form'], 'D');
            array_unshift($table[$awayId]['form'], 'D');
        }
        
        // Manter apenas últimos 5 jogos no form
        $table[$homeId]['form'] = array_slice($table[$homeId]['form'], 0, 5);
        $table[$awayId]['form'] = array_slice($table[$awayId]['form'], 0, 5);
    }
    
    /**
     * Calcular estatísticas adicionais
     */
    private static function calculateAdditionalStats(&$teamStats) {
        // Saldo de gols
        $teamStats['goal_difference'] = $teamStats['goals_for'] - $teamStats['goals_against'];
        
        // Aproveitamento
        if ($teamStats['games_played'] > 0) {
            $maxPoints = $teamStats['games_played'] * 3;
            $teamStats['win_percentage'] = ($teamStats['points'] / $maxPoints) * 100;
        }
        
        // Média de gols
        $teamStats['goals_for_per_game'] = $teamStats['games_played'] > 0 ? 
            round($teamStats['goals_for'] / $teamStats['games_played'], 2) : 0;
        $teamStats['goals_against_per_game'] = $teamStats['games_played'] > 0 ? 
            round($teamStats['goals_against'] / $teamStats['games_played'], 2) : 0;
        
        // Formatar form como string
        $teamStats['form_string'] = implode(' ', $teamStats['form']);
        
        // Posição qualificação
        $teamStats['position'] = 0; // Será definido após ordenação
    }
    
    /**
     * Ordenar classificação por critérios FIFA
     */
    private static function sortStandings($table) {
        uasort($table, function($a, $b) {
            // Critérios FIFA 2026 (Ordem solicitada)
            if ($a['points'] !== $b['points']) return $b['points'] <=> $a['points'];
            if ($a['head_to_head_points'] !== $b['head_to_head_points']) return $b['head_to_head_points'] <=> $a['head_to_head_points'];
            if ($a['head_to_head_goal_difference'] !== $b['head_to_head_goal_difference']) return $b['head_to_head_goal_difference'] <=> $a['head_to_head_goal_difference'];
            if ($a['head_to_head_goals_for'] !== $b['head_to_head_goals_for']) return $b['head_to_head_goals_for'] <=> $a['head_to_head_goals_for'];
            if ($a['goal_difference'] !== $b['goal_difference']) return $b['goal_difference'] <=> $a['goal_difference'];
            if ($a['goals_for'] !== $b['goals_for']) return $b['goals_for'] <=> $a['goals_for'];
            if ($a['fair_play_points'] !== $b['fair_play_points']) return $a['fair_play_points'] <=> $b['fair_play_points'];
            if ($a['fifa_ranking'] !== $b['fifa_ranking']) return $a['fifa_ranking'] <=> $b['fifa_ranking'];
            return 0;
        });
        
        // Definir posições
        $position = 1;
        foreach ($table as &$team) {
            $team['position'] = $position++;
        }
        
        return $table;
    }
    
    /**
     * Obter estatísticas do grupo
     */
    public static function getGroupStats($standings) {
        $stats = [
            'total_goals' => 0,
            'total_games' => 0,
            'avg_goals_per_game' => 0,
            'home_wins' => 0,
            'away_wins' => 0,
            'draws' => 0,
            'highest_scoring_team' => null,
            'best_defense' => null,
            'most_points' => null,
            'qualification_battle' => []
        ];
        
        foreach ($standings as $team) {
            $stats['total_goals'] += $team['goals_for'];
            $stats['total_games'] += $team['games_played'];
            $stats['home_wins'] += $team['home_record']['wins'];
            $stats['away_wins'] += $team['away_record']['wins'];
            $stats['draws'] += $team['draws'];
            
            // Time com mais gols
            if (!$stats['highest_scoring_team'] || 
                $team['goals_for'] > $stats['highest_scoring_team']['goals_for']) {
                $stats['highest_scoring_team'] = $team;
            }
            
            // Melhor defesa
            if (!$stats['best_defense'] || 
                $team['goals_against'] < $stats['best_defense']['goals_against']) {
                $stats['best_defense'] = $team;
            }
            
            // Mais pontos
            if (!$stats['most_points'] || 
                $team['points'] > $stats['most_points']['points']) {
                $stats['most_points'] = $team;
            }
        }
        
        // Média de gols por jogo
        if ($stats['total_games'] > 0) {
            $stats['avg_goals_per_game'] = round($stats['total_goals'] / $stats['total_games'], 2);
        }
        
        // Batalha por qualificação (2° e 3° lugares)
        if (count($standings) >= 3) {
            $stats['qualification_battle'] = [
                'second' => $standings[1] ?? null,
                'third' => $standings[2] ?? null,
                'point_difference' => ($standings[1]['points'] ?? 0) - ($standings[2]['points'] ?? 0)
            ];
        }
        
        return $stats;
    }
    
    /**
     * Simular impacto de um resultado futuro na classificação
     */
    public static function simulateResult($standings, $homeTeamId, $awayTeamId, $homeGoals, $awayGoals) {
        // Criar cópia da classificação
        $simulated = json_decode(json_encode($standings), true);
        
        // Encontrar times na tabela
        $homeIndex = null;
        $awayIndex = null;
        
        foreach ($simulated as $index => $team) {
            if ($team['team_id'] == $homeTeamId) $homeIndex = $index;
            if ($team['team_id'] == $awayTeamId) $awayIndex = $index;
        }
        
        if ($homeIndex === null || $awayIndex === null) {
            return $standings; // Times não encontrados
        }
        
        // Simular o resultado
        $homeTeam = &$simulated[$homeIndex];
        $awayTeam = &$simulated[$awayIndex];
        
        // Atualizar jogos
        $homeTeam['games_played']++;
        $awayTeam['games_played']++;
        
        // Atualizar gols
        $homeTeam['goals_for'] += $homeGoals;
        $homeTeam['goals_against'] += $awayGoals;
        $awayTeam['goals_for'] += $awayGoals;
        $awayTeam['goals_against'] += $homeGoals;
        
        // Atualizar resultado
        if ($homeGoals > $awayGoals) {
            $homeTeam['wins']++;
            $homeTeam['points'] += 3;
            $awayTeam['losses']++;
        } elseif ($awayGoals > $homeGoals) {
            $awayTeam['wins']++;
            $awayTeam['points'] += 3;
            $homeTeam['losses']++;
        } else {
            $homeTeam['draws']++;
            $homeTeam['points'] += 1;
            $awayTeam['draws']++;
            $awayTeam['points'] += 1;
        }
        
        // Recalcular estatísticas
        foreach ($simulated as &$team) {
            $team['goal_difference'] = $team['goals_for'] - $team['goals_against'];
            if ($team['games_played'] > 0) {
                $maxPoints = $team['games_played'] * 3;
                $team['win_percentage'] = ($team['points'] / $maxPoints) * 100;
            }
        }
        
        // Reordenar
        return array_values(self::sortStandings($simulated));
    }
    
    /**
     * Obter projeção de qualificação
     */
    public static function getQualificationProjection($standings, $remainingGames) {
        $projection = [];
        
        foreach ($standings as $team) {
            $maxPossiblePoints = $team['points'] + (count($remainingGames[$team['team_id']] ?? []) * 3);
            
            $projection[$team['team_id']] = [
                'current_points' => $team['points'],
                'max_possible_points' => $maxPossiblePoints,
                'can_qualify_directly' => $maxPossiblePoints >= ($standings[1]['points'] ?? 0),
                'can_qualify_as_third' => $maxPossiblePoints >= ($standings[5]['points'] ?? 0),
                'eliminated' => $maxPossiblePoints < ($standings[5]['points'] ?? 0)
            ];
        }
        
        return $projection;
    }
    
    /**
     * Obter head-to-head entre dois times
     */
    public static function getHeadToHead($team1Id, $team2Id, $matches) {
        $h2h = [
            'team1' => ['wins' => 0, 'draws' => 0, 'losses' => 0, 'goals_for' => 0, 'goals_against' => 0],
            'team2' => ['wins' => 0, 'draws' => 0, 'losses' => 0, 'goals_for' => 0, 'goals_against' => 0],
            'matches' => []
        ];
        
        foreach ($matches as $match) {
            if (($match['equipa_casa'] == $team1Id && $match['equipa_fora'] == $team2Id) ||
                ($match['equipa_casa'] == $team2Id && $match['equipa_fora'] == $team1Id)) {
                
                if ($match['resultado']['casa'] !== null) {
                    $homeGoals = $match['resultado']['casa'];
                    $awayGoals = $match['resultado']['fora'];
                    
                    if ($match['equipa_casa'] == $team1Id) {
                        // Time 1 em casa
                        $h2h['team1']['goals_for'] += $homeGoals;
                        $h2h['team1']['goals_against'] += $awayGoals;
                        $h2h['team2']['goals_for'] += $awayGoals;
                        $h2h['team2']['goals_against'] += $homeGoals;
                        
                        if ($homeGoals > $awayGoals) {
                            $h2h['team1']['wins']++;
                            $h2h['team2']['losses']++;
                        } elseif ($awayGoals > $homeGoals) {
                            $h2h['team1']['losses']++;
                            $h2h['team2']['wins']++;
                        } else {
                            $h2h['team1']['draws']++;
                            $h2h['team2']['draws']++;
                        }
                    } else {
                        // Time 2 em casa
                        $h2h['team2']['goals_for'] += $homeGoals;
                        $h2h['team2']['goals_against'] += $awayGoals;
                        $h2h['team1']['goals_for'] += $awayGoals;
                        $h2h['team1']['goals_against'] += $homeGoals;
                        
                        if ($homeGoals > $awayGoals) {
                            $h2h['team2']['wins']++;
                            $h2h['team1']['losses']++;
                        } elseif ($awayGoals > $homeGoals) {
                            $h2h['team2']['losses']++;
                            $h2h['team1']['wins']++;
                        } else {
                            $h2h['team2']['draws']++;
                            $h2h['team1']['draws']++;
                        }
                    }
                    
                    $h2h['matches'][] = $match;
                }
            }
        }
        
        return $h2h;
    }
}
