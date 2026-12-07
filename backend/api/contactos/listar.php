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

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    responderJson(405, ['success' => false, 'message' => 'Método no permitido']);
}

$usuario = autenticarUsuario($pdo);

try {
    $stmt = $pdo->prepare(
        'SELECT id, nombre, apellido, telefono, email, direccion, notas, foto
         FROM contactos
         WHERE usuario_id = ?
         ORDER BY id DESC'
    );
    $stmt->execute([$usuario['id']]);
    $filas = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $contactos = [];
    foreach ($filas as $fila) {
        $fila['id'] = (int) $fila['id'];
        $contactos[] = $fila;
    }

    responderJson(200, ['success' => true, 'data' => $contactos]);
} catch (PDOException $e) {
    error_log('listar.php: ' . $e->getMessage());
    responderJson(500, ['success' => false, 'message' => 'Error interno del servidor']);
}