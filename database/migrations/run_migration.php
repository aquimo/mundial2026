<?php
/**
 * Interface Web para Migração - Mundial 2026
 * Executar migração JSON → MySQL via navegador
 */

session_start();

// Verificar se é admin (proteção básica)
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    die("Acesso não autorizado. Faça login no painel admin primeiro.");
}

// Incluir arquivos necessários
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/migrate_all.php';

// Processar migração
$message = '';
$error = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['migrate'])) {
    try {
        $migration = new MigrationManager();
        $success = $migration->migrateAll();
        
        if ($success) {
            $message = "🎉 Migração concluída com sucesso!";
        } else {
            $error = "⚠️ Migração concluída com erros. Verifique o log.";
        }
        
    } catch (Exception $e) {
        $error = "❌ Erro durante a migração: " . $e->getMessage();
    }
}

// Verificar status atual
$status = [
    'mysql_connected' => testDatabaseConnection(),
    'use_database' => USE_DATABASE,
    'db_info' => USE_DATABASE ? getDatabaseInfo() : null
];

// Verificar arquivos JSON
$jsonFiles = [
    'teams' => file_exists(__DIR__ . '/../../data/teams.json'),
    'players' => file_exists(__DIR__ . '/../../data/players.json'),
    'matches' => file_exists(__DIR__ . '/../../data/matches.json'),
    'groups' => file_exists(__DIR__ . '/../../data/groups.json'),
    'stadiums' => file_exists(__DIR__ . '/../../data/stadiums.json'),
    'news' => file_exists(__DIR__ . '/../../data/news.json')
];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Migração JSON → MySQL - Mundial 2026</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f5f5;
            color: #333;
            line-height: 1.6;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .header {
            background: linear-gradient(135deg, #2c3e50, #3498db);
            color: white;
            padding: 30px;
            border-radius: 10px;
            margin-bottom: 30px;
            text-align: center;
        }
        
        .header h1 {
            font-size: 2.5em;
            margin-bottom: 10px;
        }
        
        .header p {
            font-size: 1.2em;
            opacity: 0.9;
        }
        
        .status-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .status-card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .status-card h3 {
            color: #2c3e50;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .status-indicator {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            display: inline-block;
        }
        
        .status-indicator.success {
            background: #27ae60;
        }
        
        .status-indicator.error {
            background: #e74c3c;
        }
        
        .status-indicator.warning {
            background: #f39c12;
        }
        
        .status-details {
            margin-top: 10px;
            font-size: 14px;
            color: #666;
        }
        
        .json-files {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        
        .json-files h3 {
            color: #2c3e50;
            margin-bottom: 15px;
        }
        
        .file-list {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 10px;
        }
        
        .file-item {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 8px;
            background: #f8f9fa;
            border-radius: 5px;
            font-size: 14px;
        }
        
        .file-item.exists {
            background: #d4edda;
            color: #155724;
        }
        
        .file-item.missing {
            background: #f8d7da;
            color: #721c24;
        }
        
        .migration-section {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            text-align: center;
        }
        
        .migration-section h3 {
            color: #2c3e50;
            margin-bottom: 20px;
            font-size: 1.5em;
        }
        
        .btn {
            background: linear-gradient(135deg, #27ae60, #2ecc71);
            color: white;
            border: none;
            padding: 15px 40px;
            font-size: 16px;
            border-radius: 50px;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
            margin: 10px;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(39, 174, 96, 0.3);
        }
        
        .btn:disabled {
            background: #95a5a6;
            cursor: not-allowed;
            transform: none;
        }
        
        .alert {
            padding: 15px 20px;
            border-radius: 5px;
            margin: 20px 0;
            font-weight: 500;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .alert-warning {
            background: #fff3cd;
            color: #856404;
            border: 1px solid #ffeaa7;
        }
        
        .log-section {
            background: #2c3e50;
            color: #ecf0f1;
            padding: 20px;
            border-radius: 5px;
            margin: 20px 0;
            font-family: 'Courier New', monospace;
            font-size: 12px;
            max-height: 400px;
            overflow-y: auto;
        }
        
        .back-link {
            display: inline-block;
            margin-top: 20px;
            color: #3498db;
            text-decoration: none;
            font-weight: 500;
        }
        
        .back-link:hover {
            text-decoration: underline;
        }
        
        @media (max-width: 768px) {
            .container {
                padding: 10px;
            }
            
            .header h1 {
                font-size: 2em;
            }
            
            .status-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🔄 Migração JSON → MySQL</h1>
            <p>Mundial 2026 - Sistema Completo</p>
        </div>
        
        <!-- Status do Sistema -->
        <div class="status-grid">
            <div class="status-card">
                <h3>
                    <span class="status-indicator <?php echo $status['use_database'] ? 'success' : 'warning'; ?>"></span>
                    Modo de Dados
                </h3>
                <div class="status-details">
                    <strong>Configuração:</strong> <?php echo $status['use_database'] ? 'MySQL Ativado' : 'JSON (Fallback)'; ?><br>
                    <strong>Arquivo .env:</strong> USE_DATABASE=<?php echo $status['use_database'] ? 'true' : 'false'; ?>
                </div>
            </div>
            
            <div class="status-card">
                <h3>
                    <span class="status-indicator <?php echo $status['mysql_connected'] ? 'success' : 'error'; ?>"></span>
                    Conexão MySQL
                </h3>
                <div class="status-details">
                    <strong>Status:</strong> <?php echo $status['mysql_connected'] ? 'Conectado' : 'Falha'; ?><br>
                    <?php if ($status['mysql_connected'] && $status['db_info']): ?>
                        <strong>Versão:</strong> <?php echo $status['db_info']['version']; ?><br>
                        <strong>Tabelas:</strong> <?php echo $status['db_info']['table_count']; ?>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="status-card">
                <h3>
                    <span class="status-indicator success"></span>
                    Arquivos de Migração
                </h3>
                <div class="status-details">
                    <strong>Scripts:</strong> migrate_all.php criado<br>
                    <strong>Log:</strong> /logs/migration.log<br>
                    <strong>Config:</strong> database/config.php
                </div>
            </div>
        </div>
        
        <!-- Verificação de Arquivos JSON -->
        <div class="json-files">
            <h3>📁 Arquivos JSON Originais</h3>
            <div class="file-list">
                <?php foreach ($jsonFiles as $file => $exists): ?>
                    <div class="file-item <?php echo $exists ? 'exists' : 'missing'; ?>">
                        <span class="status-indicator <?php echo $exists ? 'success' : 'error'; ?>"></span>
                        <?php echo $file; ?>.json
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        
        <!-- Mensagens -->
        <?php if ($message): ?>
            <div class="alert alert-success">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-error">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <!-- Seção de Migração -->
        <div class="migration-section">
            <h3>🚀 Executar Migração</h3>
            
            <?php if (!$status['mysql_connected']): ?>
                <div class="alert alert-error">
                    ⚠️ Não é possível executar a migração. Conexão com MySQL falhou.<br>
                    Verifique as configurações no arquivo .env
                </div>
            <?php elseif (!$status['use_database']): ?>
                <div class="alert alert-warning">
                    ⚠️ USE_DATABASE=false no arquivo .env.<br>
                    Altere para USE_DATABASE=true para habilitar MySQL.
                </div>
            <?php else: ?>
                <p>
                    Este processo irá migrar todos os dados dos arquivos JSON para as tabelas MySQL.<br>
                    A migração é segura e não alterará os arquivos JSON originais.
                </p>
                
                <form method="POST">
                    <button type="submit" name="migrate" class="btn" onclick="return confirm('Tem certeza que deseja iniciar a migração?')">
                        🔄 Iniciar Migração
                    </button>
                </form>
            <?php endif; ?>
            
            <div class="log-section" id="logOutput" style="display: none;">
                <div id="logContent"></div>
            </div>
        </div>
        
        <a href="../admin/" class="back-link">← Voltar para o Painel Admin</a>
    </div>
    
    <script>
        // Se houver mensagem de sucesso, mostrar log
        <?php if ($success): ?>
            document.getElementById('logOutput').style.display = 'block';
            
            // Carregar log via AJAX (simulado)
            fetch('migration.log')
                .then(response => response.text())
                .then(data => {
                    document.getElementById('logContent').textContent = data;
                })
                .catch(error => {
                    document.getElementById('logContent').textContent = 'Log não disponível via web. Verifique o arquivo /logs/migration.log';
                });
        <?php endif; ?>
        
        // Animação de loading durante migração
        document.querySelector('form').addEventListener('submit', function() {
            const btn = this.querySelector('button');
            btn.disabled = true;
            btn.innerHTML = '⏳ Migrando...';
            
            // Mostrar área de log
            document.getElementById('logOutput').style.display = 'block';
            document.getElementById('logContent').innerHTML = 'Aguardando início da migração...';
        });
    </script>
</body>
</html>
