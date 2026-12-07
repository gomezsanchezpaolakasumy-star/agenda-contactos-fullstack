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

$nombreDeUsuario = sanitizar($_POST['nombre_de_usuario'] ?? '');
$password = isset($_POST['password']) ? (string) $_POST['password'] : '';

if ($nombreDeUsuario === '' || trim($password) === '') {
    responderJson(400, ['success' => false, 'message' => 'El usuario y la contraseña son obligatorios']);
}

if (mb_strlen($nombreDeUsuario, 'UTF-8') > 50) {
    responderJson(400, ['success' => false, 'message' => 'El nombre de usuario no puede superar los 50 caracteres']);
}

try {
    // Verificar que el usuario no exista
    $stmt = $pdo->prepare('SELECT id FROM usuarios WHERE nombre_de_usuario = ? LIMIT 1');
    $stmt->execute([$nombreDeUsuario]);
    if ($stmt->fetch()) {
        responderJson(409, ['success' => false, 'message' => 'El nombre de usuario ya está registrado']);
    }

    // Subir foto (opcional)
    $fotoUrl = '';
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] !== UPLOAD_ERR_NO_FILE) {
        try {
            $fotoUrl = subirImagen($_FILES['foto'], 'usuarios');
        } catch (Exception $e) {
            responderJson(400, ['success' => false, 'message' => $e->getMessage()]);
        }
    }

    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

    try {
        $stmt = $pdo->prepare(
            'INSERT INTO usuarios (nombre_de_usuario, password, foto) VALUES (?, ?, ?)'
        );
        $stmt->execute([$nombreDeUsuario, $passwordHash, $fotoUrl]);
    } catch (PDOException $e) {
        // Evitar archivos huérfanos si falla el INSERT
        eliminarImagenUsuario($fotoUrl);

        if ($e->getCode() === '23000') {
            responderJson(409, ['success' => false, 'message' => 'El nombre de usuario ya está registrado']);
        }
        throw $e;
    }

    responderJson(201, ['success' => true, 'message' => 'Usuario registrado correctamente']);
} catch (PDOException $e) {
    error_log('registrar.php: ' . $e->getMessage());
    responderJson(500, ['success' => false, 'message' => 'Error interno del servidor']);
}