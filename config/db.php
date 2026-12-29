<?php

define('DB_HOST', 'localhost');
define('DB_NAME', 'easydoc');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');


function getDB(): PDO {
    static $pdo = null;

    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (PDOException $e) {
            echo json_encode([
                'success' => false,
                'message' => 'Database connection failed'
            ]);
            exit;
        }
    }

    return $pdo;
}

function startSecureSession(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

function logLoginAttempt(string $role, int $userId, bool $success): void {
    try {
        $db = getDB();

        $stmt = $db->prepare(
            "INSERT INTO login_logs (role, user_id, ip_address, success)
             VALUES (?, ?, ?, ?)"
        );

        $stmt->execute([
            $role,
            $userId,
            $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            $success ? 1 : 0
        ]);

    } catch (Exception $e) {
        error_log('Failed to log login attempt: ' . $e->getMessage());
    }
}

function jsonExit(array $data) {
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}