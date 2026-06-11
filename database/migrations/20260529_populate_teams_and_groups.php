<?php
/**
 * Migration Script: Populate Teams and Groups for FIFA 2026 Format
 *
 * This script reads the updated teams.json file (with 48 teams across 12 groups)
 * and populates/updates the `groups` and `teams` tables in the MySQL database.
 * It ensures all 12 groups (A-L) exist and that team data, including FIFA ranking,
 * is correctly inserted or updated.
 */

require_once __DIR__ . '/../../backend/config/Database.php';

echo "Iniciando migração de times e grupos para o formato FIFA 2026...\n";

try {
    $pdo = Database::getInstance()->getConnection();
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // 1. Read teams.json
    $teamsJsonPath = __DIR__ . '/../../data/teams.json';
    if (!file_exists($teamsJsonPath)) {
        throw new Exception("Arquivo teams.json não encontrado em: " . $teamsJsonPath);
    }
    $teamsData = json_decode(file_get_contents($teamsJsonPath), true);
    if (!isset($teamsData['teams']) || !is_array($teamsData['teams'])) {
        throw new Exception("Formato inválido no teams.json. Esperado 'teams' como array.");
    }

    // 2. Ensure all 12 groups (A-L) exist in the `groups` table
    echo "Verificando e inserindo grupos (A-L)...\n";
    $groupLetters = range('A', 'L');
    $existingGroups = [];
    $stmt = $pdo->query("SELECT id, nome FROM `groups`");
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $group) {
        $existingGroups[$group['nome']] = $group['id'];
    }

    foreach ($groupLetters as $letter) {
        if (!isset($existingGroups[$letter])) {
            $stmt = $pdo->prepare("INSERT INTO `groups` (nome) VALUES (:nome)");
            $stmt->execute([':nome' => $letter]);
            $existingGroups[$letter] = $pdo->lastInsertId();
            echo "  Grupo '{$letter}' inserido.\n";
        } else {
            echo "  Grupo '{$letter}' já existe.\n";
        }
    }

    // 3. Populate/Update the `teams` table
    echo "Populando/Atualizando a tabela 'teams'...\n";
    $insertedTeamsCount = 0;
    $updatedTeamsCount = 0;

    foreach ($teamsData['teams'] as $team) {
        $grupoId = $existingGroups[$team['grupo']] ?? null;
        if (!$grupoId) {
            echo "  Erro: Grupo '{$team['grupo']}' não encontrado para o time '{$team['nome']}'. Pulando.\n";
            continue;
        }

        // Gerar slug caso não exista no JSON
        $slug = $team['slug'] ?? null;
        if (!$slug) {
            $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $team['nome']), '-'));
        }

        // Check if team already exists by slug
        $stmt = $pdo->prepare("SELECT id FROM teams WHERE slug = :slug");
        $stmt->execute([':slug' => $slug]);
        $existingTeam = $stmt->fetch(PDO::FETCH_ASSOC);

        $teamData = [
            'nome' => $team['nome'],
            'slug' => $slug,
            'grupo_id' => $grupoId,
            'treinador' => $team['treinador'] ?? null,
            'fifa_ranking' => $team['fifa_ranking'] ?? 999,
            'titulos_mundial' => $team['titulos_mundial'] ?? 0,
            'logo' => $team['logo'] ?? null,
            'descricao' => $team['descricao'] ?? null,
        ];

        if ($existingTeam) {
            // Update existing team
            $sql = "UPDATE teams SET
                        nome = :nome,
                        grupo_id = :grupo_id,
                        treinador = :treinador,
                        fifa_ranking = :fifa_ranking,
                        titulos_mundial = :titulos_mundial,
                        logo = :logo,
                        descricao = :descricao,
                        updated_at = NOW()
                    WHERE id = :id";
            
            // Prepara dados apenas para o UPDATE (remove slug, adiciona id)
            $updateParams = $teamData;
            unset($updateParams['slug']); 
            $updateParams['id'] = $existingTeam['id'];
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute($updateParams);
            
            $updatedTeamsCount++;
            echo "  Time '{$team['nome']}' (ID: {$existingTeam['id']}) atualizado.\n";
        } else {
            // Insert new team
            $sql = "INSERT INTO teams (nome, slug, grupo_id, treinador, fifa_ranking, titulos_mundial, logo, descricao, created_at, updated_at)
                    VALUES (:nome, :slug, :grupo_id, :treinador, :fifa_ranking, :titulos_mundial, :logo, :descricao, NOW(), NOW())";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($teamData);
            $insertedTeamsCount++;
            echo "  Time '{$team['nome']}' inserido (ID: {$pdo->lastInsertId()}).\n";
        }
    }

    echo "Migração de times e grupos concluída com sucesso!\n";
    echo "  Times inseridos: {$insertedTeamsCount}\n";
    echo "  Times atualizados: {$updatedTeamsCount}\n";

} catch (PDOException $e) {
    echo "Erro de banco de dados: " . $e->getMessage() . "\n";
    exit(1);
} catch (Exception $e) {
    echo "Erro: " . $e->getMessage() . "\n";
    exit(1);
}

echo "Fim da migração.\n";
?>