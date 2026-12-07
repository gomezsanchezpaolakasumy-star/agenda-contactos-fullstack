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

$id = isset($_POST['id']) && is_string($_POST['id'])
    ? filter_var($_POST['id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
    : false;

if ($id === false) {
    responderJson(400, ['success' => false, 'message' => 'ID de contacto no válido']);
}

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

try {
    // Verificar que el contacto exista y pertenezca al usuario autenticado
    $stmt = $pdo->prepare('SELECT id, foto FROM contactos WHERE id = ? AND usuario_id = ? LIMIT 1');
    $stmt->execute([$id, $usuario['id']]);
    $contactoActual = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$contactoActual) {
        responderJson(404, ['success' => false, 'message' => 'Contacto no encontrado o sin permisos']);
    }

    $fotoAnterior = (string) $contactoActual['foto'];
    $fotoNueva = $fotoAnterior;
    $seSubioFoto = false;

    // Foto opcional: si no se envía archivo, se conserva la anterior
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] !== UPLOAD_ERR_NO_FILE) {
        try {
            $fotoNueva = subirImagen($_FILES['foto'], 'contactos');
            $seSubioFoto = true;
        } catch (Exception $e) {
            responderJson(400, ['success' => false, 'message' => $e->getMessage()]);
        }
    }

    try {
        $stmt = $pdo->prepare(
            'UPDATE contactos
             SET nombre = ?, apellido = ?, telefono = ?, email = ?, direccion = ?, notas = ?, foto = ?
             WHERE id = ? AND usuario_id = ?'
        );
        $stmt->execute([
            $nombre,
            $apellido !== '' ? $apellido : null,
            $telefono,
            $email !== '' ? $email : null,
            $direccion !== '' ? $direccion : null,
            $notas !== '' ? $notas : null,
            $fotoNueva,
            $id,
            $usuario['id']
        ]);
    } catch (PDOException $e) {
        if ($seSubioFoto) {
            eliminarImagenContacto($fotoNueva);
        }
        throw $e;
    }

    // Borrar la foto anterior si fue reemplazada
    if ($seSubioFoto && $fotoAnterior !== '') {
        eliminarImagenContacto($fotoAnterior);
    }

    responderJson(200, ['success' => true, 'message' => 'Contacto actualizado correctamente']);
} catch (PDOException $e) {
    error_log('actualizar.php: ' . $e->getMessage());
    responderJson(500, ['success' => false, 'message' => 'Error interno del servidor']);
}
