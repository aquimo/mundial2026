<?php
/**
 * Base Repository - Mundial 2026
 * Classe base para todos os repositories
 */

abstract class BaseRepository {
    
    protected $connection;
    protected $table;
    
    public function __construct() {
        $this->connection = $this->getConnection();
    }
    
    /**
     * Carregar variáveis de ambiente do arquivo .env
     */
    private function loadEnvironment() {
        if (!empty($_ENV)) {
            return; // Já carregado
        }
        
        $envFile = __DIR__ . '/../../.env';
        if (file_exists($envFile)) {
            $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            foreach ($lines as $line) {
                if (strpos($line, '#') === 0) {
                    continue;
                }
                
                if (strpos($line, '=') !== false) {
                    list($key, $value) = explode('=', $line, 2);
                    $_ENV[trim($key)] = trim($value);
                }
            }
        }
    }
    
    /**
     * Obter conexão com o banco de dados
     */
    protected function getConnection() {
        static $connection = null;
        
        if ($connection === null) {
            try {
                // Carregar configurações do arquivo .env
                $this->loadEnvironment();
                
                $host = $_ENV['DB_HOST'] ?? 'localhost';
                $dbname = $_ENV['DB_NAME'] ?? 'mundial26';
                $username = $_ENV['DB_USER'] ?? 'root';
                $password = $_ENV['DB_PASS'] ?? '';
                $charset = 'utf8mb4';
                
                $dsn = "mysql:host=$host;dbname=$dbname;charset=$charset";
                $options = [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ];
                
                $connection = new PDO($dsn, $username, $password, $options);
            } catch (PDOException $e) {
                throw new Exception("Erro de conexão com o banco: " . $e->getMessage());
            }
        }
        
        return $connection;
    }
    
    /**
     * Executar query com prepared statement
     */
    protected function executeQuery($sql, $params = []) {
        try {
            $stmt = $this->connection->prepare($sql);
            $stmt->execute($params);
            return $stmt;
        } catch (PDOException $e) {
            throw new Exception("Erro na query: " . $e->getMessage());
        }
    }
    
    /**
     * Obter todos os registros
     */
    public function all() {
        $sql = "SELECT * FROM {$this->table}";
        $stmt = $this->executeQuery($sql);
        return $stmt->fetchAll();
    }
    
    /**
     * Obter por ID
     */
    public function find($id) {
        $sql = "SELECT * FROM {$this->table} WHERE id = :id LIMIT 1";
        $stmt = $this->executeQuery($sql, ['id' => $id]);
        return $stmt->fetch();
    }
    
    /**
     * Obter por campo específico
     */
    public function findBy($field, $value) {
        $sql = "SELECT * FROM {$this->table} WHERE {$field} = :{$field} LIMIT 1";
        $stmt = $this->executeQuery($sql, [$field => $value]);
        return $stmt->fetch();
    }
    
    /**
     * Obter múltiplos por campo
     */
    public function findManyBy($field, $value) {
        $sql = "SELECT * FROM {$this->table} WHERE {$field} = :{$field}";
        $stmt = $this->executeQuery($sql, [$field => $value]);
        return $stmt->fetchAll();
    }
    
    /**
     * Obter por slug
     */
    public function findBySlug($slug) {
        return $this->findBy('slug', $slug);
    }
    
    /**
     * Criar novo registro
     */
    public function create($data) {
        $fields = array_keys($data);
        $placeholders = array_map(fn($field) => ":{$field}", $fields);
        
        $sql = "INSERT INTO {$this->table} (" . implode(', ', $fields) . ") 
                VALUES (" . implode(', ', $placeholders) . ")";
        
        $this->executeQuery($sql, $data);
        return $this->connection->lastInsertId();
    }
    
    /**
     * Atualizar registro
     */
    public function update($id, $data) {
        $fields = array_map(fn($field) => "{$field} = :{$field}", array_keys($data));
        
        $sql = "UPDATE {$this->table} SET " . implode(', ', $fields) . " WHERE id = :id";
        $data['id'] = $id;
        
        $stmt = $this->executeQuery($sql, $data);
        return $stmt->rowCount();
    }
    
    /**
     * Deletar registro
     */
    public function delete($id) {
        $sql = "DELETE FROM {$this->table} WHERE id = :id";
        $stmt = $this->executeQuery($sql, ['id' => $id]);
        return $stmt->rowCount();
    }
    
    /**
     * Contar registros
     */
    public function count() {
        $sql = "SELECT COUNT(*) as count FROM {$this->table}";
        $stmt = $this->executeQuery($sql);
        $result = $stmt->fetch();
        return (int) $result['count'];
    }
    
    /**
     * Contar com condições
     */
    public function countWhere($conditions) {
        $where = [];
        foreach ($conditions as $field => $value) {
            $where[] = "{$field} = :{$field}";
        }
        
        $sql = "SELECT COUNT(*) as count FROM {$this->table} WHERE " . implode(' AND ', $where);
        $stmt = $this->executeQuery($sql, $conditions);
        $result = $stmt->fetch();
        return (int) $result['count'];
    }
    
    /**
     * Verificar se existe
     */
    public function exists($id) {
        $sql = "SELECT COUNT(*) as count FROM {$this->table} WHERE id = :id";
        $stmt = $this->executeQuery($sql, ['id' => $id]);
        $result = $stmt->fetch();
        return $result['count'] > 0;
    }
    
    /**
     * Obter último ID inserido
     */
    public function lastInsertId() {
        return $this->connection->lastInsertId();
    }
    
    /**
     * Iniciar transação
     */
    public function beginTransaction() {
        return $this->connection->beginTransaction();
    }
    
    /**
     * Confirmar transação
     */
    public function commit() {
        return $this->connection->commit();
    }
    
    /**
     * Reverter transação
     */
    public function rollback() {
        return $this->connection->rollback();
    }
    
    /**
     * Construtor de cláusula WHERE dinâmica
     */
    protected function buildWhereClause($conditions) {
        if (empty($conditions)) {
            return ['', []];
        }
        
        $where = [];
        $params = [];
        
        foreach ($conditions as $field => $value) {
            if (is_array($value)) {
                // Para operadores LIKE, >, <, etc.
                $operator = $value['operator'] ?? '=';
                $paramName = str_replace('.', '_', $field);
                $where[] = "{$field} {$operator} :{$paramName}";
                $params[$paramName] = $value['value'];
            } else {
                // Para igualdade simples
                $where[] = "{$field} = :{$field}";
                $params[$field] = $value;
            }
        }
        
        return [implode(' AND ', $where), $params];
    }
    
    /**
     * Construtor de cláusula ORDER BY dinâmica
     */
    protected function buildOrderByClause($orderBy) {
        if (empty($orderBy)) {
            return '';
        }
        
        $orders = [];
        foreach ($orderBy as $field => $direction) {
            $direction = strtoupper($direction) === 'DESC' ? 'DESC' : 'ASC';
            $orders[] = "{$field} {$direction}";
        }
        
        return 'ORDER BY ' . implode(', ', $orders);
    }
    
    /**
     * Construtor de cláusula LIMIT dinâmica
     */
    protected function buildLimitClause($limit, $offset = 0) {
        if ($limit === null) {
            return '';
        }
        
        $sql = "LIMIT {$limit}";
        if ($offset > 0) {
            $sql .= " OFFSET {$offset}";
        }
        
        return $sql;
    }
    
    /**
     * Query genérica com filtros
     */
    public function query($conditions = [], $orderBy = [], $limit = null, $offset = 0) {
        $sql = "SELECT * FROM {$this->table}";
        $params = [];
        
        // WHERE
        if (!empty($conditions)) {
            [$whereClause, $whereParams] = $this->buildWhereClause($conditions);
            $sql .= " WHERE {$whereClause}";
            $params = array_merge($params, $whereParams);
        }
        
        // ORDER BY
        if (!empty($orderBy)) {
            $sql .= " " . $this->buildOrderByClause($orderBy);
        }
        
        // LIMIT
        if ($limit !== null) {
            $sql .= " " . $this->buildLimitClause($limit, $offset);
        }
        
        $stmt = $this->executeQuery($sql, $params);
        return $stmt->fetchAll();
    }
    
    /**
     * Obter um registro com filtros
     */
    public function findOne($conditions = [], $orderBy = []) {
        $results = $this->query($conditions, $orderBy, 1);
        return $results[0] ?? null;
    }
}
