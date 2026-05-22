<?php
/**
 * Backup Manager - Mundial 2026
 * Sistema completo de backup e restauração
 */

class BackupManager {
    
    private static $instance = null;
    private $backupPath;
    private $enabled;
    private $retentionDays;
    
    private function __construct() {
        $this->backupPath = defined('BACKUP_PATH') ? BACKUP_PATH : __DIR__ . '/../../backups/';
        $this->enabled = defined('BACKUP_ENABLED') && BACKUP_ENABLED;
        $this->retentionDays = defined('BACKUP_RETENTION_DAYS') ? BACKUP_RETENTION_DAYS : 30;
        
        $this->ensureBackupDirectories();
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Criar backup completo do sistema
     */
    public function createFullBackup($description = '') {
        if (!$this->enabled) {
            throw new Exception("Sistema de backup desabilitado");
        }
        
        $timestamp = date('Y-m-d_H-i-s');
        $backupName = "full_backup_{$timestamp}";
        
        try {
            // Criar diretório do backup
            $backupDir = $this->backupPath . $backupName . '/';
            mkdir($backupDir, 0755, true);
            
            // Backup do banco de dados
            $sqlBackup = $this->createDatabaseBackup($backupDir);
            
            // Backup dos arquivos JSON
            $jsonBackup = $this->createJSONBackup($backupDir);
            
            // Backup dos uploads
            $uploadsBackup = $this->createUploadsBackup($backupDir);
            
            // Backup dos logs
            $logsBackup = $this->createLogsBackup($backupDir);
            
            // Criar manifesto do backup
            $manifest = [
                'type' => 'full',
                'created_at' => date('Y-m-d H:i:s'),
                'description' => $description,
                'version' => '1.0.0',
                'components' => [
                    'database' => $sqlBackup,
                    'json' => $jsonBackup,
                    'uploads' => $uploadsBackup,
                    'logs' => $logsBackup
                ],
                'total_size' => $this->calculateDirectorySize($backupDir)
            ];
            
            file_put_contents($backupDir . 'manifest.json', json_encode($manifest, JSON_PRETTY_PRINT));
            
            // Compactar backup
            $archivePath = $this->createArchive($backupDir, $backupName);
            
            // Limpar diretório temporário
            $this->removeDirectory($backupDir);
            
            // Limpar backups antigos
            $this->cleanupOldBackups();
            
            return [
                'success' => true,
                'backup_file' => $archivePath,
                'size' => filesize($archivePath),
                'manifest' => $manifest
            ];
            
        } catch (Exception $e) {
            // Limpar em caso de erro
            if (isset($backupDir) && is_dir($backupDir)) {
                $this->removeDirectory($backupDir);
            }
            
            throw new Exception("Erro ao criar backup: " . $e->getMessage());
        }
    }
    
    /**
     * Criar backup do banco de dados
     */
    private function createDatabaseBackup($backupDir) {
        if (!USE_DATABASE) {
            return null;
        }
        
        $sqlFile = $backupDir . 'database.sql';
        
        try {
            $pdo = getPDOConnection();
            
            // Obter todas as tabelas
            $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
            
            $sql = "-- Backup do Banco de Dados Mundial 2026\n";
            $sql .= "-- Gerado em: " . date('Y-m-d H:i:s') . "\n";
            $sql .= "-- Versão MySQL: " . $pdo->query("SELECT VERSION()")->fetchColumn() . "\n\n";
            
            foreach ($tables as $table) {
                $sql .= $this->dumpTable($pdo, $table);
            }
            
            file_put_contents($sqlFile, $sql);
            
            return [
                'file' => 'database.sql',
                'tables' => count($tables),
                'size' => filesize($sqlFile)
            ];
            
        } catch (Exception $e) {
            throw new Exception("Erro no backup do banco: " . $e->getMessage());
        }
    }
    
    /**
     * Fazer dump de uma tabela
     */
    private function dumpTable($pdo, $table) {
        $sql = "-- Estrutura da tabela: {$table}\n";
        
        // Obter estrutura
        $createTable = $pdo->query("SHOW CREATE TABLE `{$table}`")->fetch();
        $sql .= $createTable['Create Table'] . ";\n\n";
        
        // Obter dados
        $rows = $pdo->query("SELECT * FROM `{$table}`")->fetchAll(PDO::FETCH_ASSOC);
        
        if (!empty($rows)) {
            $sql .= "-- Dados da tabela: {$table}\n";
            
            foreach ($rows as $row) {
                $values = array_map(function($value) use ($pdo) {
                    if ($value === null) {
                        return 'NULL';
                    }
                    return $pdo->quote($value);
                }, $row);
                
                $sql .= "INSERT INTO `{$table}` VALUES (" . implode(', ', $values) . ");\n";
            }
        }
        
        $sql .= "\n";
        
        return $sql;
    }
    
    /**
     * Criar backup dos arquivos JSON
     */
    private function createJSONBackup($backupDir) {
        $jsonDir = $backupDir . 'json/';
        mkdir($jsonDir, 0755, true);
        
        $dataPath = __DIR__ . '/../../data/';
        $files = glob($dataPath . '*.json');
        
        $backupInfo = [
            'files' => [],
            'total_size' => 0
        ];
        
        foreach ($files as $file) {
            $filename = basename($file);
            $targetFile = $jsonDir . $filename;
            
            if (copy($file, $targetFile)) {
                $backupInfo['files'][] = $filename;
                $backupInfo['total_size'] += filesize($targetFile);
            }
        }
        
        return $backupInfo;
    }
    
    /**
     * Criar backup dos uploads
     */
    private function createUploadsBackup($backupDir) {
        $uploadsDir = $backupDir . 'uploads/';
        mkdir($uploadsDir, 0755, true);
        
        $sourceDir = __DIR__ . '/../../uploads/';
        
        if (!is_dir($sourceDir)) {
            return null;
        }
        
        $this->copyDirectory($sourceDir, $uploadsDir);
        
        return [
            'directory' => 'uploads/',
            'size' => $this->calculateDirectorySize($uploadsDir)
        ];
    }
    
    /**
     * Criar backup dos logs
     */
    private function createLogsBackup($backupDir) {
        $logsDir = $backupDir . 'logs/';
        mkdir($logsDir, 0755, true);
        
        $sourceDir = __DIR__ . '/../../logs/';
        
        if (!is_dir($sourceDir)) {
            return null;
        }
        
        $this->copyDirectory($sourceDir, $logsDir);
        
        return [
            'directory' => 'logs/',
            'size' => $this->calculateDirectorySize($logsDir)
        ];
    }
    
    /**
     * Criar arquivo compactado
     */
    private function createArchive($sourceDir, $backupName) {
        $archivePath = $this->backupPath . $backupName . '.zip';
        
        // Criar arquivo ZIP
        $zip = new ZipArchive();
        
        if ($zip->open($archivePath, ZipArchive::CREATE | ZipArchive::OVERWRITE) === TRUE) {
            $this->addDirectoryToZip($zip, $sourceDir, basename($sourceDir));
            $zip->close();
        } else {
            throw new Exception("Não foi possível criar arquivo ZIP");
        }
        
        return $archivePath;
    }
    
    /**
     * Adicionar diretório ao ZIP
     */
    private function addDirectoryToZip($zip, $sourceDir, $zipDir) {
        $files = scandir($sourceDir);
        
        foreach ($files as $file) {
            if ($file === '.' || $file === '..') {
                continue;
            }
            
            $sourcePath = $sourceDir . '/' . $file;
            $zipPath = $zipDir . '/' . $file;
            
            if (is_dir($sourcePath)) {
                $zip->addEmptyDir($zipPath);
                $this->addDirectoryToZip($zip, $sourcePath, $zipPath);
            } else {
                $zip->addFile($sourcePath, $zipPath);
            }
        }
    }
    
    /**
     * Restaurar backup
     */
    public function restoreBackup($backupFile) {
        if (!file_exists($backupFile)) {
            throw new Exception("Arquivo de backup não encontrado: {$backupFile}");
        }
        
        $tempDir = $this->backupPath . 'restore_' . time() . '/';
        mkdir($tempDir, 0755, true);
        
        try {
            // Extrair backup
            $zip = new ZipArchive();
            
            if ($zip->open($backupFile) !== TRUE) {
                throw new Exception("Não foi possível abrir arquivo de backup");
            }
            
            $zip->extractTo($tempDir);
            $zip->close();
            
            // Ler manifesto
            $manifestFile = $tempDir . 'manifest.json';
            if (!file_exists($manifestFile)) {
                throw new Exception("Manifesto do backup não encontrado");
            }
            
            $manifest = json_decode(file_get_contents($manifestFile), true);
            
            // Restaurar componentes
            $this->restoreDatabase($tempDir, $manifest['components']['database'] ?? null);
            $this->restoreJSON($tempDir, $manifest['components']['json'] ?? null);
            $this->restoreUploads($tempDir, $manifest['components']['uploads'] ?? null);
            $this->restoreLogs($tempDir, $manifest['components']['logs'] ?? null);
            
            // Limpar diretório temporário
            $this->removeDirectory($tempDir);
            
            return [
                'success' => true,
                'manifest' => $manifest,
                'restored_at' => date('Y-m-d H:i:s')
            ];
            
        } catch (Exception $e) {
            // Limpar em caso de erro
            $this->removeDirectory($tempDir);
            throw new Exception("Erro ao restaurar backup: " . $e->getMessage());
        }
    }
    
    /**
     * Restaurar banco de dados
     */
    private function restoreDatabase($backupDir, $dbInfo) {
        if (!$dbInfo || !USE_DATABASE) {
            return;
        }
        
        $sqlFile = $backupDir . $dbInfo['file'];
        
        if (!file_exists($sqlFile)) {
            throw new Exception("Arquivo SQL do backup não encontrado");
        }
        
        $pdo = getPDOConnection();
        
        // Desabilitar verificação de chaves estrangeiras
        $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
        
        // Executar SQL
        $sql = file_get_contents($sqlFile);
        $statements = array_filter(array_map('trim', explode(';', $sql)));
        
        foreach ($statements as $statement) {
            if (!empty($statement)) {
                try {
                    $pdo->exec($statement);
                } catch (PDOException $e) {
                    // Logar erro mas continuar
                    error_log("Erro ao executar statement: " . $e->getMessage());
                }
            }
        }
        
        // Reabilitar verificação de chaves estrangeiras
        $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
    }
    
    /**
     * Restaurar arquivos JSON
     */
    private function restoreJSON($backupDir, $jsonInfo) {
        if (!$jsonInfo) {
            return;
        }
        
        $sourceDir = $backupDir . 'json/';
        $targetDir = __DIR__ . '/../../data/';
        
        if (!is_dir($sourceDir)) {
            return;
        }
        
        $this->copyDirectory($sourceDir, $targetDir);
    }
    
    /**
     * Restaurar uploads
     */
    private function restoreUploads($backupDir, $uploadsInfo) {
        if (!$uploadsInfo) {
            return;
        }
        
        $sourceDir = $backupDir . $uploadsInfo['directory'];
        $targetDir = __DIR__ . '/../../uploads/';
        
        if (!is_dir($sourceDir)) {
            return;
        }
        
        $this->copyDirectory($sourceDir, $targetDir);
    }
    
    /**
     * Restaurar logs
     */
    private function restoreLogs($backupDir, $logsInfo) {
        if (!$logsInfo) {
            return;
        }
        
        $sourceDir = $backupDir . $logsInfo['directory'];
        $targetDir = __DIR__ . '/../../logs/';
        
        if (!is_dir($sourceDir)) {
            return;
        }
        
        $this->copyDirectory($sourceDir, $targetDir);
    }
    
    /**
     * Listar backups disponíveis
     */
    public function listBackups() {
        $backups = [];
        $files = glob($this->backupPath . '*.zip');
        
        foreach ($files as $file) {
            $filename = basename($file, '.zip');
            $info = $this->getBackupInfo($file);
            
            if ($info) {
                $backups[] = [
                    'filename' => basename($file),
                    'name' => $filename,
                    'size' => filesize($file),
                    'created_at' => date('Y-m-d H:i:s', filemtime($file)),
                    'type' => $info['type'] ?? 'unknown',
                    'description' => $info['description'] ?? ''
                ];
            }
        }
        
        // Ordenar por data (mais recente primeiro)
        usort($backups, function($a, $b) {
            return strtotime($b['created_at']) - strtotime($a['created_at']);
        });
        
        return $backups;
    }
    
    /**
     * Obter informações do backup
     */
    private function getBackupInfo($backupFile) {
        $tempDir = $this->backupPath . 'temp_' . time() . '/';
        mkdir($tempDir, 0755, true);
        
        try {
            $zip = new ZipArchive();
            
            if ($zip->open($backupFile) !== TRUE) {
                return null;
            }
            
            $zip->extractTo($tempDir);
            $zip->close();
            
            $manifestFile = $tempDir . 'manifest.json';
            
            if (file_exists($manifestFile)) {
                $info = json_decode(file_get_contents($manifestFile), true);
                $this->removeDirectory($tempDir);
                return $info;
            }
            
        } catch (Exception $e) {
            // Ignorar erros
        }
        
        $this->removeDirectory($tempDir);
        return null;
    }
    
    /**
     * Excluir backup
     */
    public function deleteBackup($filename) {
        $backupFile = $this->backupPath . $filename;
        
        if (!file_exists($backupFile)) {
            return false;
        }
        
        return unlink($backupFile);
    }
    
    /**
     * Limpar backups antigos
     */
    private function cleanupOldBackups() {
        $backups = $this->listBackups();
        $cutoffTime = time() - ($this->retentionDays * 24 * 60 * 60);
        $deleted = 0;
        
        foreach ($backups as $backup) {
            $backupTime = strtotime($backup['created_at']);
            
            if ($backupTime < $cutoffTime) {
                if ($this->deleteBackup($backup['filename'])) {
                    $deleted++;
                }
            }
        }
        
        return $deleted;
    }
    
    /**
     * Copiar diretório recursivamente
     */
    private function copyDirectory($source, $target) {
        if (!is_dir($target)) {
            mkdir($target, 0755, true);
        }
        
        $files = scandir($source);
        
        foreach ($files as $file) {
            if ($file === '.' || $file === '..') {
                continue;
            }
            
            $sourcePath = $source . '/' . $file;
            $targetPath = $target . '/' . $file;
            
            if (is_dir($sourcePath)) {
                $this->copyDirectory($sourcePath, $targetPath);
            } else {
                copy($sourcePath, $targetPath);
            }
        }
    }
    
    /**
     * Remover diretório recursivamente
     */
    private function removeDirectory($dir) {
        if (!is_dir($dir)) {
            return;
        }
        
        $files = array_diff(scandir($dir), ['.', '..']);
        
        foreach ($files as $file) {
            $path = $dir . '/' . $file;
            
            if (is_dir($path)) {
                $this->removeDirectory($path);
            } else {
                unlink($path);
            }
        }
        
        rmdir($dir);
    }
    
    /**
     * Calcular tamanho do diretório
     */
    private function calculateDirectorySize($dir) {
        $totalSize = 0;
        $files = scandir($dir);
        
        foreach ($files as $file) {
            if ($file === '.' || $file === '..') {
                continue;
            }
            
            $path = $dir . '/' . $file;
            
            if (is_dir($path)) {
                $totalSize += $this->calculateDirectorySize($path);
            } else {
                $totalSize += filesize($path);
            }
        }
        
        return $totalSize;
    }
    
    /**
     * Garantir diretórios de backup
     */
    private function ensureBackupDirectories() {
        $directories = [
            $this->backupPath,
            $this->backupPath . 'sql/',
            $this->backupPath . 'json/'
        ];
        
        foreach ($directories as $dir) {
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
        }
        
        // Criar .htaccess para proteger backups
        $htaccess = $this->backupPath . '.htaccess';
        if (!file_exists($htaccess)) {
            file_put_contents($htaccess, "Deny from all\n");
        }
    }
}

// Função helper global
function backup() {
    return BackupManager::getInstance();
}
?>
