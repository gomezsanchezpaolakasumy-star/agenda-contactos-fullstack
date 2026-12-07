<?php
require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/upload.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método no permitido'], JSON_UNESCAPED_UNICODE);
    exit;
}

$usuario = autenticarUsuario($pdo);

http_response_code(200);
echo json_encode([
    'success' => true,
    'data'    => [
        'id'                => (int) $usuario['id'],
        'nombre_de_usuario' => $usuario['nombre_de_usuario'],
        'foto'              => (string) $usuario['foto']
    ]
], JSON_UNESCAPED_UNICODE);