<?php
/**
 * Script Principal de Migração - Mundial 2026
 * Migração completa de JSON para MySQL
 */

// Inicialização
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Carregar configuração
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../../backend/models/DataProvider.php';
require_once __DIR__ . '/../../backend/providers/JsonProvider.php';
require_once __DIR__ . '/../../backend/repositories/BaseRepository.php';
require_once __DIR__ . '/../../backend/repositories/TeamRepository.php';
require_once __DIR__ . '/../../backend/repositories/PlayerRepository.php';
require_once __DIR__ . '/../../backend/repositories/GroupRepository.php';
require_once __DIR__ . '/../../backend/repositories/MatchRepository.php';
require_once __DIR__ . '/../../backend/repositories/StadiumRepository.php';
require_once __DIR__ . '/../../backend/repositories/NewsRepository.php';

// Classe de Migração
class MigrationManager {
    
    private $logFile;
    private $jsonProvider;
    private $migrations = [];
    
    public function __construct() {
        $this->logFile = __DIR__ . '/../../logs/migration.log';
        $this->ensureLogDirectory();
        $this->jsonProvider = new JsonProvider();
        
        // Registrar migrações em ordem de dependência
        $this->migrations = [
            'teams' => 'migrateTeams',
            'stadiums' => 'migrateStadiums', 
            'groups' => 'migrateGroups',
            'players' => 'migratePlayers',
            'matches' => 'migrateMatches',
            'news' => 'migrateNews'
        ];
    }
    
    /**
     * Executar migração completa
     */
    public function migrateAll() {
        $this->log("=== INÍCIO DA MIGRAÇÃO COMPLETA ===");
        $this->log("Timestamp: " . date('Y-m-d H:i:s'));
        
        $startTime = microtime(true);
        $totalMigrated = 0;
        $totalErrors = 0;
        
        try {
            // Conectar ao banco
            $this->connectDatabase();
            $this->log("✅ Conexão com MySQL estabelecida");
            
            // Executar migrações em ordem
            foreach ($this->migrations as $entity => $method) {
                $this->log("\n--- Migrando: {$entity} ---");
                
                try {
                    $result = $this->$method();
                    $totalMigrated += $result['migrated'];
                    $this->log("✅ {$entity}: {$result['migrated']} registros migrados");
                    
                    if (!empty($result['errors'])) {
                        $totalErrors += count($result['errors']);
                        foreach ($result['errors'] as $error) {
                            $this->log("❌ ERRO: {$error}");
                        }
                    }
                    
                } catch (Exception $e) {
                    $totalErrors++;
                    $this->log("❌ FALHA CRÍTICA em {$entity}: " . $e->getMessage());
                }
            }
            
            // Estatísticas finais
            $endTime = microtime(true);
            $duration = round($endTime - $startTime, 2);
            
            $this->log("\n=== ESTATÍSTICAS DA MIGRAÇÃO ===");
            $this->log("Tempo total: {$duration} segundos");
            $this->log("Total migrado: {$totalMigrated} registros");
            $this->log("Total erros: {$totalErrors}");
            $this->log("Taxa de sucesso: " . round(($totalMigrated / ($totalMigrated + $totalErrors)) * 100, 2) . "%");
            
            if ($totalErrors === 0) {
                $this->log("\n🎉 MIGRAÇÃO CONCLUÍDA COM SUCESSO!");
                return true;
            } else {
                $this->log("\n⚠️ MIGRAÇÃO CONCLUÍDA COM ERROS");
                return false;
            }
            
        } catch (Exception $e) {
            $this->log("❌ ERRO FATAL: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Migrar Times
     */
    private function migrateTeams() {
        $teams = $this->jsonProvider->getTeams();
        $teamRepo = new TeamRepository();
        
        $migrated = 0;
        $errors = [];
        
        foreach ($teams as $team) {
            try {
                // Verificar se já existe
                $existing = $teamRepo->findBySlug($team['slug']);
                if ($existing) {
                    $this->log("⚠️ Time '{$team['nome']}' já existe (slug: {$team['slug']})");
                    continue;
                }
                
                // Preparar dados
                $data = [
                    'slug' => $this->generateUniqueSlug($team['nome'], 'teams'),
                    'nome' => $team['nome'],
                    'grupo' => $team['grupo'],
                    'treinador' => $team['treinador'],
                    'titulos_mundial' => $team['titulos_mundial'],
                    'logo' => $team['logo'],
                    'descricao' => $team['descricao'],
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s')
                ];
                
                // Inserir no banco
                $teamRepo->create($data);
                $migrated++;
                
            } catch (Exception $e) {
                $errors[] = "Time '{$team['nome']}': " . $e->getMessage();
            }
        }
        
        return ['migrated' => $migrated, 'errors' => $errors];
    }
    
    /**
     * Migrar Estádios
     */
    private function migrateStadiums() {
        $stadiums = $this->jsonProvider->getStadiums();
        $stadiumRepo = new StadiumRepository();
        
        $migrated = 0;
        $errors = [];
        
        foreach ($stadiums as $stadium) {
            try {
                // Verificar se já existe
                $existing = $stadiumRepo->findBySlug($stadium['slug']);
                if ($existing) {
                    $this->log("⚠️ Estádio '{$stadium['nome']}' já existe (slug: {$stadium['slug']})");
                    continue;
                }
                
                // Preparar dados
                $data = [
                    'slug' => $this->generateUniqueSlug($stadium['nome'], 'stadiums'),
                    'nome' => $stadium['nome'],
                    'cidade' => $stadium['cidade'],
                    'pais' => $stadium['pais'],
                    'capacidade' => $stadium['capacidade'],
                    'imagem' => $stadium['imagem'],
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s')
                ];
                
                // Inserir no banco
                $stadiumRepo->create($data);
                $migrated++;
                
            } catch (Exception $e) {
                $errors[] = "Estádio '{$stadium['nome']}': " . $e->getMessage();
            }
        }
        
        return ['migrated' => $migrated, 'errors' => $errors];
    }
    
    /**
     * Migrar Grupos
     */
    private function migrateGroups() {
        $groups = $this->jsonProvider->getGroups();
        $groupRepo = new GroupRepository();
        
        $migrated = 0;
        $errors = [];
        
        foreach ($groups as $group) {
            try {
                // Verificar se já existe
                $existing = $groupRepo->findByGroup($group['grupo']);
                if ($existing) {
                    $this->log("⚠️ Grupo '{$group['grupo']}' já existe");
                    continue;
                }
                
                // Preparar dados
                $data = [
                    'grupo' => $group['grupo'],
                    'classificacao' => json_encode($group['classificacao']),
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s')
                ];
                
                // Inserir no banco
                $groupRepo->create($data);
                $migrated++;
                
            } catch (Exception $e) {
                $errors[] = "Grupo '{$group['grupo']}': " . $e->getMessage();
            }
        }
        
        return ['migrated' => $migrated, 'errors' => $errors];
    }
    
    /**
     * Migrar Jogadores
     */
    private function migratePlayers() {
        $players = $this->jsonProvider->getPlayers();
        $playerRepo = new PlayerRepository();
        
        $migrated = 0;
        $errors = [];
        
        foreach ($players as $player) {
            try {
                // Verificar se já existe
                $existing = $playerRepo->findByNameAndTeam($player['nome'], $player['selecao_id']);
                if ($existing) {
                    $this->log("⚠️ Jogador '{$player['nome']}' já existe");
                    continue;
                }
                
                // Preparar dados
                $data = [
                    'slug' => $this->generateUniqueSlug($player['nome'], 'players'),
                    'nome' => $player['nome'],
                    'selecao_id' => $player['selecao_id'],
                    'posicao' => $player['posicao'],
                    'numero' => $player['numero'],
                    'idade' => $player['idade'],
                    'altura' => $player['altura'] ?? null,
                    'foto' => $player['foto'] ?? null,
                    'descricao' => $player['descricao'] ?? null,
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s')
                ];
                
                // Inserir no banco
                $playerRepo->create($data);
                $migrated++;
                
            } catch (Exception $e) {
                $errors[] = "Jogador '{$player['nome']}': " . $e->getMessage();
            }
        }
        
        return ['migrated' => $migrated, 'errors' => $errors];
    }
    
    /**
     * Migrar Jogos
     */
    private function migrateMatches() {
        $matches = $this->jsonProvider->getMatches();
        $matchRepo = new MatchRepository();
        
        $migrated = 0;
        $errors = [];
        
        foreach ($matches as $match) {
            try {
                // Verificar se já existe
                $existing = $matchRepo->findByTeamsAndDate($match['equipa_casa'], $match['equipa_fora'], $match['data']);
                if ($existing) {
                    $this->log("⚠️ Jogo '{$match['equipa_casa']} x {$match['equipa_fora']}' já existe");
                    continue;
                }
                
                // Preparar dados
                $data = [
                    'slug' => $this->generateMatchSlug($match),
                    'equipa_casa' => $match['equipa_casa'],
                    'equipa_fora' => $match['equipa_fora'],
                    'estadio' => $match['estadio'],
                    'data' => $match['data'],
                    'hora' => $match['hora'],
                    'fase' => $match['fase'],
                    'status' => $match['status'],
                    'resultado' => json_encode($match['resultado'] ?? []),
                    'eventos' => json_encode($match['eventos'] ?? []),
                    'estatisticas' => json_encode($match['estatisticas'] ?? []),
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s')
                ];
                
                // Inserir no banco
                $matchRepo->create($data);
                $migrated++;
                
            } catch (Exception $e) {
                $errors[] = "Jogo '{$match['equipa_casa']} x {$match['equipa_fora']}': " . $e->getMessage();
            }
        }
        
        return ['migrated' => $migrated, 'errors' => $errors];
    }
    
    /**
     * Migrar Notícias
     */
    private function migrateNews() {
        $news = $this->jsonProvider->getNews();
        $newsRepo = new NewsRepository();
        
        $migrated = 0;
        $errors = [];
        
        foreach ($news as $article) {
            try {
                // Verificar se já existe
                $existing = $newsRepo->findBySlug($article['slug']);
                if ($existing) {
                    $this->log("⚠️ Notícia '{$article['titulo']}' já existe (slug: {$article['slug']})");
                    continue;
                }
                
                // Preparar dados
                $data = [
                    'slug' => $this->generateUniqueSlug($article['titulo'], 'news'),
                    'titulo' => $article['titulo'],
                    'categoria' => $article['categoria'],
                    'imagem' => $article['imagem'],
                    'resumo' => $article['resumo'],
                    'conteudo' => $article['conteudo'],
                    'destaque' => $article['destaque'] ?? false,
                    'autor' => $article['autor'] ?? 'Admin',
                    'tags' => $article['tags'] ?? '',
                    'data' => $article['data'],
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s')
                ];
                
                // Inserir no banco
                $newsRepo->create($data);
                $migrated++;
                
            } catch (Exception $e) {
                $errors[] = "Notícia '{$article['titulo']}': " . $e->getMessage();
            }
        }
        
        return ['migrated' => $migrated, 'errors' => $errors];
    }
    
    /**
     * Gerar slug único
     */
    private function generateUniqueSlug($name, $table) {
        $baseSlug = strtolower($name);
        $baseSlug = preg_replace('/[^a-z0-9]/', '-', $baseSlug);
        $baseSlug = preg_replace('/-+/', '-', $baseSlug);
        $baseSlug = trim($baseSlug, '-');
        
        $slug = $baseSlug;
        $counter = 1;
        
        // Verificar unicidade (implementar conforme necessário)
        while ($this->slugExists($slug, $table)) {
            $slug = $baseSlug . '-' . $counter;
            $counter++;
        }
        
        return $slug;
    }
    
    /**
     * Gerar slug para jogos
     */
    private function generateMatchSlug($match) {
        $teams = $match['equipa_casa'] . '-vs-' . $match['equipa_fora'];
        $date = date('Y-m-d', strtotime($match['data']));
        
        return strtolower($teams . '-' . $date);
    }
    
    /**
     * Verificar se slug existe
     */
    private function slugExists($slug, $table) {
        // Implementar verificação conforme necessário
        return false; // Simplificado para exemplo
    }
    
    /**
     * Conectar ao banco de dados
     */
    private function connectDatabase() {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
            $this->pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false
            ]);
        } catch (PDOException $e) {
            throw new Exception("Erro na conexão com MySQL: " . $e->getMessage());
        }
    }
    
    /**
     * Garantir diretório de logs
     */
    private function ensureLogDirectory() {
        $logDir = dirname($this->logFile);
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }
    }
    
    /**
     * Registrar log
     */
    private function log($message) {
        $timestamp = date('Y-m-d H:i:s');
        $logMessage = "[{$timestamp}] {$message}" . PHP_EOL;
        
        // Escrever no arquivo
        file_put_contents($this->logFile, $logMessage, FILE_APPEND | LOCK_EX);
        
        // Exibir no console
        echo $logMessage . PHP_EOL;
    }
}

// Executar migração
if (php_sapi_name() === 'cli') {
    echo "=== INICIANDO MIGRAÇÃO JSON → MYSQL ===" . PHP_EOL;
    
    $migration = new MigrationManager();
    $success = $migration->migrateAll();
    
    if ($success) {
        echo PHP_EOL . "🎉 Migração concluída com sucesso!" . PHP_EOL;
        exit(0);
    } else {
        echo PHP_EOL . "⚠️ Migração concluída com erros. Verifique o log." . PHP_EOL;
        exit(1);
    }
} else {
    echo "Execute este script via linha de comando: php migrate_all.php" . PHP_EOL;
}
?>
