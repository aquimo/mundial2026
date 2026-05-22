<?php
/**
 * Group Repository - Mundial 2026
 * Gerenciamento de grupos e classificação
 */

require_once __DIR__ . '/BaseRepository.php';

class GroupRepository extends BaseRepository {
    
    protected $table = 'groups';
    
    /**
     * Obter todos os grupos com classificação
     */
    public function allWithStandings() {
        $sql = "SELECT g.id, g.nome,
                       COUNT(t.id) as total_times
                FROM groups g
                LEFT JOIN teams t ON g.id = t.grupo_id
                GROUP BY g.id, g.nome
                ORDER BY g.nome";
        
        $stmt = $this->executeQuery($sql);
        $groups = $stmt->fetchAll();
        
        // Adicionar classificação a cada grupo
        foreach ($groups as &$group) {
            $group['classificacao'] = $this->getGroupStandings($group['id']);
        }
        
        return $groups;
    }
    
    /**
     * Obter grupo por letra
     */
    public function findByLetter($letter) {
        $sql = "SELECT g.*, COUNT(t.id) as total_times
                FROM groups g
                LEFT JOIN teams t ON g.id = t.grupo_id
                WHERE g.nome = :nome
                GROUP BY g.id, g.nome
                LIMIT 1";
        
        $stmt = $this->executeQuery($sql, ['nome' => $letter]);
        $group = $stmt->fetch();
        
        if ($group) {
            $group['classificacao'] = $this->getGroupStandings($group['id']);
        }
        
        return $group;
    }
    
    /**
     * Obter classificação de um grupo
     */
    public function getGroupStandings($groupId) {
        $sql = "SELECT gs.*, 
                       t.nome as team_nome, 
                       t.slug as team_slug, 
                       t.logo as team_logo,
                       g.nome as grupo_nome
                FROM group_standings gs
                LEFT JOIN teams t ON gs.team_id = t.id
                LEFT JOIN groups g ON gs.grupo_id = g.id
                WHERE gs.grupo_id = :grupo_id
                ORDER BY gs.pontos DESC, gs.saldo DESC, gs.golos_marcados DESC";
        
        $stmt = $this->executeQuery($sql, ['grupo_id' => $groupId]);
        return $stmt->fetchAll();
    }
    
    /**
     * Obter classificação por letra do grupo
     */
    public function getStandingsByLetter($groupLetter) {
        $sql = "SELECT gs.*, 
                       t.nome as team_nome, 
                       t.slug as team_slug, 
                       t.logo as team_logo,
                       g.nome as grupo_nome
                FROM group_standings gs
                LEFT JOIN teams t ON gs.team_id = t.id
                LEFT JOIN groups g ON gs.grupo_id = g.id
                WHERE g.nome = :grupo_nome
                ORDER BY gs.pontos DESC, gs.saldo DESC, gs.golos_marcados DESC";
        
        $stmt = $this->executeQuery($sql, ['grupo_nome' => $groupLetter]);
        return $stmt->fetchAll();
    }
    
    /**
     * Calcular e atualizar classificação de um grupo
     */
    public function calculateStandings($groupId) {
        // Primeiro, limpar classificação atual
        $sql = "DELETE FROM group_standings WHERE grupo_id = :grupo_id";
        $this->executeQuery($sql, ['grupo_id' => $groupId]);
        
        // Obter times do grupo
        $sql = "SELECT id FROM teams WHERE grupo_id = :grupo_id";
        $stmt = $this->executeQuery($sql, ['grupo_id' => $groupId]);
        $teams = $stmt->fetchAll();
        
        foreach ($teams as $team) {
            $standings = $this->calculateTeamStandings($team['id'], $groupId);
            
            // Inserir classificação
            $sql = "INSERT INTO group_standings 
                    (grupo_id, team_id, pontos, jogos, vitorias, empates, derrotas, 
                     golos_marcados, golos_sofridos, saldo, aproveitamento, created_at, updated_at)
                    VALUES 
                    (:grupo_id, :team_id, :pontos, :jogos, :vitorias, :empates, :derrotas,
                     :golos_marcados, :golos_sofridos, :saldo, :aproveitamento, NOW(), NOW())";
            
            $this->executeQuery($sql, $standings);
        }
        
        return $this->getGroupStandings($groupId);
    }
    
    /**
     * Calcular estatísticas de um time nos jogos
     */
    private function calculateTeamStandings($teamId, $groupId) {
        $sql = "SELECT 
                    COUNT(*) as jogos,
                    SUM(CASE 
                        WHEN (equipa_casa_id = :team_id AND golos_casa > golos_fora) OR
                             (equipa_fora_id = :team_id AND golos_fora > golos_casa) 
                        THEN 3 
                        WHEN golos_casa = golos_fora THEN 1 
                        ELSE 0 
                    END) as pontos,
                    SUM(CASE 
                        WHEN (equipa_casa_id = :team_id AND golos_casa > golos_fora) OR
                             (equipa_fora_id = :team_id AND golos_fora > golos_casa) 
                        THEN 1 
                        ELSE 0 
                    END) as vitorias,
                    SUM(CASE WHEN golos_casa = golos_fora THEN 1 ELSE 0 END) as empates,
                    SUM(CASE 
                        WHEN (equipa_casa_id = :team_id AND golos_casa < golos_fora) OR
                             (equipa_fora_id = :team_id AND golos_fora < golos_casa) 
                        THEN 1 
                        ELSE 0 
                    END) as derrotas,
                    SUM(CASE WHEN equipa_casa_id = :team_id THEN golos_casa ELSE golos_fora END) as golos_marcados,
                    SUM(CASE WHEN equipa_casa_id = :team_id THEN golos_fora ELSE golos_casa END) as golos_sofridos
                FROM matches m
                LEFT JOIN teams tc ON m.equipa_casa_id = tc.id
                LEFT JOIN teams tf ON m.equipa_fora_id = tf.id
                WHERE (m.equipa_casa_id = :team_id OR m.equipa_fora_id = :team_id)
                  AND (tc.grupo_id = :grupo_id OR tf.grupo_id = :grupo_id)
                  AND m.status = 'terminado'";
        
        $stmt = $this->executeQuery($sql, [
            'team_id' => $teamId,
            'grupo_id' => $groupId
        ]);
        
        $stats = $stmt->fetch();
        
        // Calcular saldo e aproveitamento
        $saldo = $stats['golos_marcados'] - $stats['golos_sofridos'];
        $aproveitamento = $stats['jogos'] > 0 ? ($stats['pontos'] * 100) / ($stats['jogos'] * 3) : 0;
        
        return [
            'grupo_id' => $groupId,
            'team_id' => $teamId,
            'pontos' => (int) $stats['pontos'],
            'jogos' => (int) $stats['jogos'],
            'vitorias' => (int) $stats['vitorias'],
            'empates' => (int) $stats['empates'],
            'derrotas' => (int) $stats['derrotas'],
            'golos_marcados' => (int) $stats['golos_marcados'],
            'golos_sofridos' => (int) $stats['golos_sofridos'],
            'saldo' => $saldo,
            'aproveitamento' => round($aproveitamento, 2)
        ];
    }
    
    /**
     * Recalcular todas as classificações
     */
    public function recalculateAllStandings() {
        $sql = "SELECT id FROM groups ORDER BY nome";
        $stmt = $this->executeQuery($sql);
        $groups = $stmt->fetchAll();
        
        $results = [];
        foreach ($groups as $group) {
            $results[$group['id']] = $this->calculateStandings($group['id']);
        }
        
        return $results;
    }
    
    /**
     * Obter estatísticas gerais dos grupos
     */
    public function getGroupStats() {
        $sql = "SELECT 
                    g.nome as grupo,
                    COUNT(t.id) as total_times,
                    COUNT(CASE WHEN t.titulos_mundial > 0 THEN 1 END) as times_com_titulo,
                    SUM(t.titulos_mundial) as total_titulos,
                    AVG(t.titulos_mundial) as media_titulos
                FROM groups g
                LEFT JOIN teams t ON g.id = t.grupo_id
                GROUP BY g.id, g.nome
                ORDER BY g.nome";
        
        $stmt = $this->executeQuery($sql);
        return $stmt->fetchAll();
    }
    
    /**
     * Obter "grupo da morte" (mais competitivo)
     */
    public function getGroupOfDeath() {
        $sql = "SELECT 
                    g.nome as grupo,
                    COUNT(t.id) as total_times,
                    SUM(t.titulos_mundial) as total_titulos,
                    STDDEV(t.titulos_mundial) as desvio_padrao
                FROM groups g
                LEFT JOIN teams t ON g.id = t.grupo_id
                GROUP BY g.id, g.nome
                HAVING COUNT(t.id) = 4
                ORDER BY desvio_padrao DESC, total_titulos DESC
                LIMIT 1";
        
        $stmt = $this->executeQuery($sql);
        return $stmt->fetch();
    }
    
    /**
     * Obter posições de classificação
     */
    public function getQualificationPositions() {
        $sql = "SELECT 
                    g.nome as grupo,
                    (SELECT t.nome FROM group_standings gs 
                     LEFT JOIN teams t ON gs.team_id = t.id 
                     WHERE gs.grupo_id = g.id 
                     ORDER BY gs.pontos DESC, gs.saldo DESC, gs.golos_marcados DESC 
                     LIMIT 1 OFFSET 0) as primeiro,
                    (SELECT t.nome FROM group_standings gs 
                     LEFT JOIN teams t ON gs.team_id = t.id 
                     WHERE gs.grupo_id = g.id 
                     ORDER BY gs.pontos DESC, gs.saldo DESC, gs.golos_marcados DESC 
                     LIMIT 1 OFFSET 1) as segundo
                FROM groups g
                ORDER BY g.nome";
        
        $stmt = $this->executeQuery($sql);
        return $stmt->fetchAll();
    }
    
    /**
     * Simular resultado e impacto na classificação
     */
    public function simulateResult($groupId, $homeTeamId, $awayTeamId, $homeGoals, $awayGoals) {
        // Obter classificação atual
        $currentStandings = $this->getGroupStandings($groupId);
        
        // Encontrar posições atuais dos times
        $homePosition = null;
        $awayPosition = null;
        
        foreach ($currentStandings as $index => $team) {
            if ($team['team_id'] == $homeTeamId) $homePosition = $index;
            if ($team['team_id'] == $awayTeamId) $awayPosition = $index;
        }
        
        // Simular novo resultado
        $newStandings = $currentStandings;
        
        if ($homePosition !== null) {
            $team = &$newStandings[$homePosition];
            $team['jogos']++;
            $team['golos_marcados'] += $homeGoals;
            $team['golos_sofridos'] += $awayGoals;
            
            if ($homeGoals > $awayGoals) {
                $team['pontos'] += 3;
                $team['vitorias']++;
            } elseif ($homeGoals == $awayGoals) {
                $team['pontos'] += 1;
                $team['empates']++;
            } else {
                $team['derrotas']++;
            }
            
            $team['saldo'] = $team['golos_marcados'] - $team['golos_sofridos'];
            $team['aproveitamento'] = ($team['pontos'] * 100) / ($team['jogos'] * 3);
        }
        
        if ($awayPosition !== null) {
            $team = &$newStandings[$awayPosition];
            $team['jogos']++;
            $team['golos_marcados'] += $awayGoals;
            $team['golos_sofridos'] += $homeGoals;
            
            if ($awayGoals > $homeGoals) {
                $team['pontos'] += 3;
                $team['vitorias']++;
            } elseif ($awayGoals == $homeGoals) {
                $team['pontos'] += 1;
                $team['empates']++;
            } else {
                $team['derrotas']++;
            }
            
            $team['saldo'] = $team['golos_marcados'] - $team['golos_sofridos'];
            $team['aproveitamento'] = ($team['pontos'] * 100) / ($team['jogos'] * 3);
        }
        
        // Reordenar classificação
        usort($newStandings, function($a, $b) {
            if ($a['pontos'] != $b['pontos']) {
                return $b['pontos'] - $a['pontos'];
            }
            if ($a['saldo'] != $b['saldo']) {
                return $b['saldo'] - $a['saldo'];
            }
            return $b['golos_marcados'] - $a['golos_marcados'];
        });
        
        return [
            'anterior' => $currentStandings,
            'simulado' => $newStandings,
            'mudancas' => $this->findPositionChanges($currentStandings, $newStandings)
        ];
    }
    
    /**
     * Encontrar mudanças de posição na classificação
     */
    private function findPositionChanges($before, $after) {
        $changes = [];
        
        foreach ($before as $index => $team) {
            $teamId = $team['team_id'];
            
            // Encontrar posição nova
            $newPosition = null;
            foreach ($after as $newIndex => $newTeam) {
                if ($newTeam['team_id'] == $teamId) {
                    $newPosition = $newIndex;
                    break;
                }
            }
            
            if ($newPosition !== null && $newPosition != $index) {
                $changes[$teamId] = [
                    'anterior' => $index + 1,
                    'nova' => $newPosition + 1,
                    'diferenca' => ($index + 1) - ($newPosition + 1)
                ];
            }
        }
        
        return $changes;
    }
    
    /**
     * Obter head-to-head entre times do mesmo grupo
     */
    public function getHeadToHead($team1Id, $team2Id) {
        $sql = "SELECT m.*, 
                       tc.nome as equipa_casa_nome, tc.logo as equipa_casa_logo,
                       tf.nome as equipa_fora_nome, tf.logo as equipa_fora_logo
                FROM matches m
                LEFT JOIN teams tc ON m.equipa_casa_id = tc.id
                LEFT JOIN teams tf ON m.equipa_fora_id = tf.id
                WHERE (m.equipa_casa_id = :team1_id AND m.equipa_fora_id = :team2_id)
                   OR (m.equipa_casa_id = :team2_id AND m.equipa_fora_id = :team1_id)
                ORDER BY m.data_jogo DESC";
        
        $stmt = $this->executeQuery($sql, [
            'team1_id' => $team1Id,
            'team2_id' => $team2Id
        ]);
        
        return $stmt->fetchAll();
    }
}
