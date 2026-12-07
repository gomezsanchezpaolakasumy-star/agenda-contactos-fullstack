<?php
// Utilidades de subida de imágenes y sanitización de texto

/**
 * Sube una imagen (JPG, PNG o WEBP) y devuelve su URL pública completa.
 *
 * @param array  $file    Elemento de $_FILES (ej. $_FILES['foto'])
 * @param string $carpeta 'usuarios' o 'contactos'
 * @return string URL pública, ej. https://tu-dominio.com/api/uploads/contactos/archivo.jpg
 * @throws Exception Con un mensaje seguro para mostrar al cliente si la subida falla.
 */
function subirImagen($file, $carpeta)
{
    $carpetasPermitidas = ['usuarios', 'contactos'];
    if (!in_array($carpeta, $carpetasPermitidas, true)) {
        throw new Exception('Carpeta de destino no válida');
    }

    if (!is_array($file) || !isset($file['error']) || is_array($file['error'])) {
        throw new Exception('Archivo no válido');
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('Error al subir la imagen');
    }

    $maxBytes = 5 * 1024 * 1024; // 5 MB
    if ($file['size'] <= 0 || $file['size'] > $maxBytes) {
        throw new Exception('La imagen debe pesar máximo 5 MB');
    }

    if (!is_uploaded_file($file['tmp_name'])) {
        throw new Exception('Archivo no válido');
    }

    // Validar extensión
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $extensionesPermitidas = ['jpg', 'jpeg', 'png', 'webp'];
    if (!in_array($extension, $extensionesPermitidas, true)) {
        throw new Exception('Formato no permitido. Usa JPG, PNG o WEBP');
    }

    // Validar MIME real del contenido
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);

    $mimesPermitidos = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];
    if (!isset($mimesPermitidos[$mime])) {
        throw new Exception('Formato no permitido. Usa JPG, PNG o WEBP');
    }

    // Verificar que la extensión coincida con el tipo real
    $extensionReal = $mimesPermitidos[$mime];
    if ($extension === 'jpeg') {
        $extension = 'jpg';
    }
    if ($extension !== $extensionReal) {
        throw new Exception('La extensión no coincide con el tipo de imagen');
    }

    // Crear carpeta destino si no existe
    $directorio = dirname(__DIR__) . '/uploads/' . $carpeta . '/';
    if (!is_dir($directorio)) {
        if (!mkdir($directorio, 0755, true) && !is_dir($directorio)) {
            error_log('No se pudo crear el directorio: ' . $directorio);
            throw new Exception('No se pudo guardar la imagen');
        }
    }

    // Nombre único
    $nombreArchivo = bin2hex(random_bytes(16)) . '_' . time() . '.' . $extensionReal;
    $rutaDestino = $directorio . $nombreArchivo;

    if (!move_uploaded_file($file['tmp_name'], $rutaDestino)) {
        error_log('No se pudo mover el archivo a: ' . $rutaDestino);
        throw new Exception('No se pudo guardar la imagen');
    }

    return rtrim(BASE_URL, '/') . '/uploads/' . $carpeta . '/' . $nombreArchivo;
}

/**
 * Limpia texto de entrada contra XSS.
 */
function sanitizar($texto)
{
    return htmlspecialchars(trim((string) $texto), ENT_QUOTES, 'UTF-8');
}
