<?php
require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/upload.php';

function responderJson($codigo, $datos)
{
    http_response_code($codigo);
    echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responderJson(405, ['success' => false, 'message' => 'Método no permitido']);
}

$usuario = autenticarUsuario($pdo);

try {
    $stmt = $pdo->prepare('UPDATE usuarios SET token = NULL, token_expiracion = NULL WHERE id = ?');
    $stmt->execute([$usuario['id']]);

    responderJson(200, ['success' => true, 'message' => 'Sesión cerrada correctamente']);
} catch (PDOException $e) {
    error_log('logout.php: ' . $e->getMessage());
    responderJson(500, ['success' => false, 'message' => 'Error interno del servidor']);
}