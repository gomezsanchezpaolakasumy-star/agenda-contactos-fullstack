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

function eliminarImagenUsuario($url)
{
    $prefijo = rtrim(BASE_URL, '/') . '/uploads/usuarios/';
    if (!is_string($url) || strpos($url, $prefijo) !== 0) {
        return;
    }
    $ruta = dirname(__DIR__) . '/uploads/usuarios/' . basename($url);
    if (is_file($ruta)) {
        @unlink($ruta);
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responderJson(405, ['success' => false, 'message' => 'Método no permitido']);
}

$usuarioActual = autenticarUsuario($pdo);
$usuarioId = (int) $usuarioActual['id'];
$fotoActual = (string) $usuarioActual['foto'];

$nombreDeUsuario = sanitizar($_POST['nombre_de_usuario'] ?? '');
$password = isset($_POST['password']) ? (string) $_POST['password'] : '';

if ($nombreDeUsuario === '') {
    responderJson(400, ['success' => false, 'message' => 'El nombre de usuario es obligatorio']);
}

if (mb_strlen($nombreDeUsuario, 'UTF-8') > 50) {
    responderJson(400, ['success' => false, 'message' => 'El nombre de usuario no puede superar los 50 caracteres']);
}

try {
    // El nombre no debe pertenecer a otro usuario
    $stmt = $pdo->prepare('SELECT id FROM usuarios WHERE nombre_de_usuario = ? AND id <> ? LIMIT 1');
    $stmt->execute([$nombreDeUsuario, $usuarioId]);
    if ($stmt->fetch()) {
        responderJson(409, ['success' => false, 'message' => 'El nombre de usuario ya está en uso']);
    }

    // Foto opcional: si no se envía archivo, se conserva la anterior
    $fotoNueva = $fotoActual;
    $seSubioFoto = false;
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] !== UPLOAD_ERR_NO_FILE) {
        try {
            $fotoNueva = subirImagen($_FILES['foto'], 'usuarios');
            $seSubioFoto = true;
        } catch (Exception $e) {
            responderJson(400, ['success' => false, 'message' => $e->getMessage()]);
        }
    }

    try {
        if (trim($password) !== '') {
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare(
                'UPDATE usuarios SET nombre_de_usuario = ?, password = ?, foto = ? WHERE id = ?'
            );
            $stmt->execute([$nombreDeUsuario, $passwordHash, $fotoNueva, $usuarioId]);
        } else {
            $stmt = $pdo->prepare(
                'UPDATE usuarios SET nombre_de_usuario = ?, foto = ? WHERE id = ?'
            );
            $stmt->execute([$nombreDeUsuario, $fotoNueva, $usuarioId]);
        }
    } catch (PDOException $e) {
        if ($seSubioFoto) {
            eliminarImagenUsuario($fotoNueva);
        }
        if ($e->getCode() === '23000') {
            responderJson(409, ['success' => false, 'message' => 'El nombre de usuario ya está en uso']);
        }
        throw $e;
    }

    // Borrar la foto anterior si fue reemplazada
    if ($seSubioFoto && $fotoActual !== '') {
        eliminarImagenUsuario($fotoActual);
    }

    responderJson(200, [
        'success' => true,
        'message' => 'Perfil actualizado correctamente',
        'data'    => [
            'id'                => $usuarioId,
            'nombre_de_usuario' => $nombreDeUsuario,
            'foto'              => $fotoNueva
        ]
    ]);
} catch (PDOException $e) {
    error_log('editar.php: ' . $e->getMessage());
    responderJson(500, ['success' => false, 'message' => 'Error interno del servidor']);
}