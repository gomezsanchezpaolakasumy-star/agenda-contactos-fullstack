<?php
// Conexión PDO a MySQL

// ====== Configuración (ajustar según el entorno) ======
$host     = 'localhost';
$db_name  = 'agenda_contactos';
$username = 'root';
$password = '';

// URL pública base de la API (sin diagonal final)
define('BASE_URL', 'https://tu-dominio.com/api');
// ======================================================

try {
    $dsn = "mysql:host={$host};dbname={$db_name};charset=utf8mb4";

    $pdo = new PDO($dsn, $username, $password, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (PDOException $e) {
    // El detalle real solo se registra en el log del servidor
    error_log('Error de conexión PDO: ' . $e->getMessage());

    http_response_code(500);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode([
        'success' => false,
        'message' => 'Error de conexión a la base de datos'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}