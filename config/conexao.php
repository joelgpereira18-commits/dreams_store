<?php
/**
 * Database Connection
 * Uses environment variables from config.php
 * No hardcoded credentials!
 */

require_once __DIR__ . '/config.php';

// Initialize secure session
initSecureSession();

// Load database configuration
$dbConfig = dbConfig();

try {
    $dsn = "mysql:host={$dbConfig['host']};port={$dbConfig['port']};dbname={$dbConfig['dbname']};charset={$dbConfig['charset']}";

    $conn = new PDO($dsn, $dbConfig['username'], $dbConfig['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES {$dbConfig['charset']} COLLATE utf8mb4_general_ci",
    ]);

    // Compatibilidade: definir $pdo também
    $pdo = $conn;

} catch (PDOException $e) {
    // Em produção, não mostre detalhes do erro para o usuário
    error_log("Database connection error: " . $e->getMessage());
    http_response_code(503);
    die("Erro de conexão com a base de dados. Tente novamente mais tarde.");
}