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

$id = isset($_GET['id']) && is_string($_GET['id'])
    ? filter_var($_GET['id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
    : false;

if ($id === false) {
    responderJson(400, ['success' => false, 'message' => 'ID de contacto no válido']);
}

try {
    $stmt = $pdo->prepare(
        'SELECT id, nombre, apellido, telefono, email, direccion, notas, foto
         FROM contactos
         WHERE id = ? AND usuario_id = ?
         LIMIT 1'
    );
    $stmt->execute([$id, $usuario['id']]);
    $contacto = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$contacto) {
        responderJson(404, ['success' => false, 'message' => 'Contacto no encontrado o sin permisos']);
    }

    $contacto['id'] = (int) $contacto['id'];

    responderJson(200, ['success' => true, 'data' => $contacto]);
} catch (PDOException $e) {
    error_log('detalle.php: ' . $e->getMessage());
    responderJson(500, ['success' => false, 'message' => 'Error interno del servidor']);
}
