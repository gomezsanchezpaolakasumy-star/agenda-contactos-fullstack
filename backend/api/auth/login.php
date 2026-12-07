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

$entrada = json_decode(file_get_contents('php://input'), true);

if (!is_array($entrada)) {
    responderJson(400, ['success' => false, 'message' => 'Datos de entrada no válidos']);
}

$nombreDeUsuario = sanitizar(isset($entrada['nombre_de_usuario']) ? $entrada['nombre_de_usuario'] : '');
$password = isset($entrada['password']) && is_string($entrada['password']) ? $entrada['password'] : '';

if ($nombreDeUsuario === '' || $password === '') {
    responderJson(400, ['success' => false, 'message' => 'El usuario y la contraseña son obligatorios']);
}

try {
    $stmt = $pdo->prepare(
        'SELECT id, nombre_de_usuario, password, foto
         FROM usuarios
         WHERE nombre_de_usuario = ?
         LIMIT 1'
    );
    $stmt->execute([$nombreDeUsuario]);
    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$usuario || !password_verify($password, $usuario['password'])) {
        responderJson(401, ['success' => false, 'message' => 'Usuario o clave incorrectos.']);
    }

    $token = bin2hex(random_bytes(32));

    $stmt = $pdo->prepare(
        'UPDATE usuarios
         SET token = ?, token_expiracion = DATE_ADD(NOW(), INTERVAL 24 HOUR)
         WHERE id = ?'
    );
    $stmt->execute([$token, $usuario['id']]);

    responderJson(200, [
        'success' => true,
        'message' => 'Inicio de sesión exitoso',
        'token'   => $token,
        'usuario' => [
            'id'                => (int) $usuario['id'],
            'nombre_de_usuario' => $usuario['nombre_de_usuario'],
            'foto'              => (string) $usuario['foto']
        ]
    ]);
} catch (PDOException $e) {
    error_log('login.php: ' . $e->getMessage());
    responderJson(500, ['success' => false, 'message' => 'Error interno del servidor']);
}