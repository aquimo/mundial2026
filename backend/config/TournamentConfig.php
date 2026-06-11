<?php
/**
 * Configuracao oficial do formato FIFA World Cup 2026.
 */

class TournamentConfig {
    public const TOTAL_TEAMS = 48;
    public const GROUP_COUNT = 12;
    public const TEAMS_PER_GROUP = 4;
    public const DIRECT_QUALIFIERS_PER_GROUP = 2;
    public const BEST_THIRD_PLACED_QUALIFIERS = 8;
    public const TOTAL_KNOCKOUT_QUALIFIERS = 32;

    public const GROUPS = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J', 'K', 'L'];

    public const PHASES = [
        'grupo' => 'Fase de Grupos',
        'round_of_32' => '16-avos de Final',
        'oitavas' => 'Oitavas de Final',
        'quartas' => 'Quartas de Final',
        'semi' => 'Semifinais',
        'terceiro' => 'Disputa de 3o Lugar',
        'final' => 'Final',
    ];

    public static function groups(): array {
        return self::GROUPS;
    }

    public static function phases(): array {
        return self::PHASES;
    }

    public static function isValidGroup(string $group): bool {
        return in_array(strtoupper($group), self::GROUPS, true);
    }

    public static function defaultRoundOf32Slots(): array {
        return [
            ['home' => ['type' => 'group_position', 'group' => 'A', 'position' => 1], 'away' => ['type' => 'best_third', 'seed' => 8]],
            ['home' => ['type' => 'group_position', 'group' => 'B', 'position' => 1], 'away' => ['type' => 'best_third', 'seed' => 7]],
            ['home' => ['type' => 'group_position', 'group' => 'C', 'position' => 1], 'away' => ['type' => 'best_third', 'seed' => 6]],
            ['home' => ['type' => 'group_position', 'group' => 'D', 'position' => 1], 'away' => ['type' => 'best_third', 'seed' => 5]],
            ['home' => ['type' => 'group_position', 'group' => 'E', 'position' => 1], 'away' => ['type' => 'best_third', 'seed' => 4]],
            ['home' => ['type' => 'group_position', 'group' => 'F', 'position' => 1], 'away' => ['type' => 'best_third', 'seed' => 3]],
            ['home' => ['type' => 'group_position', 'group' => 'G', 'position' => 1], 'away' => ['type' => 'best_third', 'seed' => 2]],
            ['home' => ['type' => 'group_position', 'group' => 'H', 'position' => 1], 'away' => ['type' => 'best_third', 'seed' => 1]],
            ['home' => ['type' => 'group_position', 'group' => 'A', 'position' => 2], 'away' => ['type' => 'group_position', 'group' => 'L', 'position' => 2]],
            ['home' => ['type' => 'group_position', 'group' => 'B', 'position' => 2], 'away' => ['type' => 'group_position', 'group' => 'K', 'position' => 2]],
            ['home' => ['type' => 'group_position', 'group' => 'C', 'position' => 2], 'away' => ['type' => 'group_position', 'group' => 'J', 'position' => 2]],
            ['home' => ['type' => 'group_position', 'group' => 'D', 'position' => 2], 'away' => ['type' => 'group_position', 'group' => 'I', 'position' => 2]],
            ['home' => ['type' => 'group_position', 'group' => 'E', 'position' => 2], 'away' => ['type' => 'group_position', 'group' => 'H', 'position' => 2]],
            ['home' => ['type' => 'group_position', 'group' => 'F', 'position' => 2], 'away' => ['type' => 'group_position', 'group' => 'G', 'position' => 2]],
            ['home' => ['type' => 'group_position', 'group' => 'I', 'position' => 1], 'away' => ['type' => 'group_position', 'group' => 'L', 'position' => 1]],
            ['home' => ['type' => 'group_position', 'group' => 'J', 'position' => 1], 'away' => ['type' => 'group_position', 'group' => 'K', 'position' => 1]],
        ];
    }
}
