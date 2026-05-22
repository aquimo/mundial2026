<?php
/**
 * Group Service - Mundial 2026
 * Lógica de negócio para grupos e classificação
 */

require_once __DIR__ . '/../repositories/GroupRepository.php';
require_once __DIR__ . '/../repositories/MatchRepository.php';

class GroupService {
    
    private $groupRepository;
    private $matchRepository;
    
    public function __construct() {
        $this->groupRepository = new GroupRepository();
        $this->matchRepository = new MatchRepository();
    }
    
    /**
     * Recalcular classificação de todos os grupos
     */
    public function recalculateAllStandings() {
        return $this->groupRepository->recalculateAllStandings();
    }
    
    /**
     * Simular resultado e impacto na classificação
     */
    public function simulateResult($groupId, $homeTeamId, $awayTeamId, $homeGoals, $awayGoals) {
        return $this->groupRepository->simulateResult($groupId, $homeTeamId, $awayTeamId, $homeGoals, $awayGoals);
    }
}
