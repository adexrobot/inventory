<?php
/**
 * Database Configuration
 * PDO MySQL Connection Setup
 * Production-ready database configuration
 */

// Load environment variables from .env file
require_once __DIR__ . '/../.env.php';

class Database {
    private $host;
    private $db_name;
    private $user;
    private $pass;
    private $pdo;

    public function __construct() {
        // Get database credentials from environment
        $this->host = getenv('DB_HOST') ?: 'localhost';
        $this->db_name = getenv('DB_NAME') ?: 'inventory_management';
        $this->user = getenv('DB_USER') ?: 'root';
        $this->pass = getenv('DB_PASS') ?: '';
    }

    /**
     * Connect to Database using PDO
     * @return PDO|false
     */
    public function connect() {
        try {
            $dsn = 'mysql:host=' . $this->host . ';dbname=' . $this->db_name . ';charset=utf8mb4';
            
            $this->pdo = new PDO(
                $dsn,
                $this->user,
                $this->pass,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]
            );

            return $this->pdo;
        } catch (PDOException $e) {
            error_log('Database Connection Error: ' . $e->getMessage());
            die('Database connection failed. Please check your configuration.');
        }
    }

    /**
     * Get Database Connection
     * @return PDO
     */
    public function getConnection() {
        if ($this->pdo === null) {
            $this->connect();
        }
        return $this->pdo;
    }

    /**
     * Close Database Connection
     */
    public function disconnect() {
        $this->pdo = null;
    }
}

/**
 * Helper function to get database connection
 */
function connectDatabase() {
    static $db = null;
    
    if ($db === null) {
        $db = new Database();
    }
    
    return $db->getConnection();
}

// Test connection on include
try {
    $testConnection = connectDatabase();
    if ($testConnection) {
        // Connection successful - silently continue
    }
} catch (Exception $e) {
    error_log('Database initialization failed: ' . $e->getMessage());
}
?>
