<?php
// Autenticación por token propietario almacenado en la BD

/**
 * Obtiene el header Authorization de forma compatible con Apache y Nginx.
 */
function obtenerHeaderAuthorization()
{
    if (!empty($_SERVER['HTTP_AUTHORIZATION'])) {
        return $_SERVER['HTTP_AUTHORIZATION'];
    }

    if (!empty($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
        return $_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
    }

    if (function_exists('getallheaders')) {
        $headers = getallheaders();
        if (is_array($headers)) {
            foreach ($headers as $nombre => $valor) {
                if (strtolower($nombre) === 'authorization') {
                    return $valor;
                }
            }
        }
    }

    return null;
}

/**
 * Responde 401 y termina la ejecución.
 */
function responderNoAutorizado()
{
    http_response_code(401);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode([
        'success' => false,
        'message' => 'No autorizado o token expirado'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Valida el token Bearer y devuelve el usuario autenticado
 * (id, nombre_de_usuario, foto). Si no es válido, responde 401 y hace exit.
 */
function autenticarUsuario($pdo)
{
    $authHeader = obtenerHeaderAuthorization();

    if ($authHeader === null || !preg_match('/^Bearer\s+(\S+)$/i', trim($authHeader), $coincidencias)) {
        responderNoAutorizado();
    }

    $token = $coincidencias[1];

    try {
        $stmt = $pdo->prepare(
            'SELECT id, nombre_de_usuario, foto
             FROM usuarios
             WHERE token = ? AND token_expiracion > NOW()
             LIMIT 1'
        );
        $stmt->execute([$token]);
        $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log('Error en autenticarUsuario: ' . $e->getMessage());

        http_response_code(500);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode([
            'success' => false,
            'message' => 'Error interno del servidor'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if (!$usuario) {
        responderNoAutorizado();
    }

    return $usuario;
}