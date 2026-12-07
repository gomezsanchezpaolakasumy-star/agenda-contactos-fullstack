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

function eliminarImagenContacto($url)
{
    $prefijo = rtrim(BASE_URL, '/') . '/uploads/contactos/';
    if (!is_string($url) || strpos($url, $prefijo) !== 0) {
        return;
    }
    $ruta = dirname(__DIR__) . '/uploads/contactos/' . basename($url);
    if (is_file($ruta)) {
        @unlink($ruta);
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responderJson(405, ['success' => false, 'message' => 'Método no permitido']);
}

$usuario = autenticarUsuario($pdo);

$entrada = json_decode(file_get_contents('php://input'), true);

if (!is_array($entrada) || !isset($entrada['id'])) {
    responderJson(400, ['success' => false, 'message' => 'ID de contacto no válido']);
}

$id = (is_int($entrada['id']) || is_string($entrada['id']))
    ? filter_var($entrada['id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
    : false;

if ($id === false) {
    responderJson(400, ['success' => false, 'message' => 'ID de contacto no válido']);
}

try {
    // Obtener la foto (solo si pertenece al usuario) para limpiarla tras eliminar
    $stmt = $pdo->prepare('SELECT foto FROM contactos WHERE id = ? AND usuario_id = ? LIMIT 1');
    $stmt->execute([$id, $usuario['id']]);
    $contacto = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$contacto) {
        responderJson(404, ['success' => false, 'message' => 'Contacto no encontrado o sin permisos']);
    }

    $stmt = $pdo->prepare('DELETE FROM contactos WHERE id = ? AND usuario_id = ?');
    $stmt->execute([$id, $usuario['id']]);

    if ($stmt->rowCount() === 0) {
        responderJson(404, ['success' => false, 'message' => 'Contacto no encontrado o sin permisos']);
    }

    eliminarImagenContacto((string) $contacto['foto']);

    responderJson(200, ['success' => true, 'message' => 'Contacto eliminado correctamente']);
} catch (PDOException $e) {
    error_log('eliminar.php: ' . $e->getMessage());
    responderJson(500, ['success' => false, 'message' => 'Error interno del servidor']);
}
