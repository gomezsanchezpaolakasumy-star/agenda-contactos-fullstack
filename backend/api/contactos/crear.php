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

function campoTexto($clave)
{
    return (isset($_POST[$clave]) && is_string($_POST[$clave])) ? $_POST[$clave] : '';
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

$nombre    = sanitizar(campoTexto('nombre'));
$telefono  = sanitizar(campoTexto('telefono'));
$apellido  = sanitizar(campoTexto('apellido'));
$email     = sanitizar(campoTexto('email'));
$direccion = sanitizar(campoTexto('direccion'));
$notas     = sanitizar(campoTexto('notas'));

// Validaciones de campos obligatorios
if ($nombre === '' || $telefono === '') {
    responderJson(400, ['success' => false, 'message' => 'El nombre y el teléfono son obligatorios']);
}

if (!isset($_FILES['foto']) || $_FILES['foto']['error'] === UPLOAD_ERR_NO_FILE) {
    responderJson(400, ['success' => false, 'message' => 'La foto es obligatoria']);
}

// Validaciones de formato y longitud
if (mb_strlen($nombre, 'UTF-8') > 100 || mb_strlen($apellido, 'UTF-8') > 100) {
    responderJson(400, ['success' => false, 'message' => 'El nombre y el apellido no pueden superar los 100 caracteres']);
}

if (mb_strlen($telefono, 'UTF-8') > 20 || !preg_match('/^[0-9+\-\s().]+$/', trim(campoTexto('telefono')))) {
    responderJson(400, ['success' => false, 'message' => 'El teléfono no es válido']);
}

if ($email !== '' && (mb_strlen($email, 'UTF-8') > 120 || !filter_var(trim(campoTexto('email')), FILTER_VALIDATE_EMAIL))) {
    responderJson(400, ['success' => false, 'message' => 'El correo electrónico no es válido']);
}

if (mb_strlen($direccion, 'UTF-8') > 255) {
    responderJson(400, ['success' => false, 'message' => 'La dirección no puede superar los 255 caracteres']);
}

if (strlen($notas) > 60000) {
    responderJson(400, ['success' => false, 'message' => 'Las notas son demasiado largas']);
}

// Subir foto
try {
    $fotoUrl = subirImagen($_FILES['foto'], 'contactos');
} catch (Exception $e) {
    responderJson(400, ['success' => false, 'message' => $e->getMessage()]);
}

try {
    $stmt = $pdo->prepare(
        'INSERT INTO contactos (usuario_id, nombre, apellido, telefono, email, direccion, notas, foto)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $usuario['id'],
        $nombre,
        $apellido !== '' ? $apellido : null,
        $telefono,
        $email !== '' ? $email : null,
        $direccion !== '' ? $direccion : null,
        $notas !== '' ? $notas : null,
        $fotoUrl
    ]);

    responderJson(201, ['success' => true, 'message' => 'Contacto creado correctamente']);
} catch (PDOException $e) {
    // Evitar archivos huérfanos si falla el INSERT
    eliminarImagenContacto($fotoUrl);
    error_log('crear.php: ' . $e->getMessage());
    responderJson(500, ['success' => false, 'message' => 'Error interno del servidor']);
}
