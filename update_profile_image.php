<?php
session_start();
require_once 'config/database.php';

// Asegurarse de que no haya salida antes de los headers
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/error.log');

header('Content-Type: application/json');

try {
    // Verificar si el usuario está autenticado
    if (!isset($_SESSION['user_id'])) {
        throw new Exception('No autorizado', 401);
    }

    // Verificar si se recibió una imagen
    if (!isset($_FILES['profile_image']) || $_FILES['profile_image']['error'] !== UPLOAD_ERR_OK) {
        $uploadError = isset($_FILES['profile_image']) ? $_FILES['profile_image']['error'] : 'No file uploaded';
        error_log("Upload error: " . print_r($uploadError, true));
        throw new Exception('No se recibió ninguna imagen o hubo un error en la subida: ' . $uploadError, 400);
    }

    $file = $_FILES['profile_image'];
    $userId = $_SESSION['user_id'];

    // Log file information
    error_log("File information: " . print_r($file, true));

    // Validar el tipo de archivo usando finfo
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    error_log("Detected MIME type: " . $mimeType);

    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
    if (!in_array($mimeType, $allowedTypes)) {
        throw new Exception('Tipo de archivo no permitido. Solo se aceptan imágenes JPG, PNG o GIF. Tipo detectado: ' . $mimeType, 400);
    }

    // Validar el tamaño del archivo (máximo 5MB)
    if ($file['size'] > 5 * 1024 * 1024) {
        throw new Exception('La imagen es demasiado grande. El tamaño máximo permitido es 5MB.', 400);
    }

    // Crear el directorio si no existe
    $uploadDir = __DIR__ . '/uploads/profile_images/';
    if (!file_exists($uploadDir)) {
        if (!mkdir($uploadDir, 0777, true)) {
            error_log("Failed to create directory: " . $uploadDir);
            throw new Exception('Error al crear el directorio de destino', 500);
        }
    }

    // Verificar permisos del directorio
    if (!is_writable($uploadDir)) {
        error_log("Directory not writable: " . $uploadDir);
        throw new Exception('El directorio de destino no tiene permisos de escritura', 500);
    }

    // Generar un nombre único para el archivo
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $fileName = uniqid() . '.' . $extension;
    $filePath = $uploadDir . $fileName;

    error_log("Attempting to move file to: " . $filePath);

    // Mover el archivo al directorio de destino
    if (!move_uploaded_file($file['tmp_name'], $filePath)) {
        $moveError = error_get_last();
        error_log("Move failed: " . print_r($moveError, true));
        throw new Exception('Error al guardar la imagen: ' . ($moveError['message'] ?? 'Unknown error'), 500);
    }

    // Verificar que el archivo se haya creado correctamente
    if (!file_exists($filePath)) {
        error_log("File does not exist after move: " . $filePath);
        throw new Exception('El archivo no se creó correctamente', 500);
    }

    try {
        // Obtener la imagen anterior antes de actualizar
        $stmt = $conn->prepare("SELECT profile_image FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $oldImage = $stmt->fetch(PDO::FETCH_ASSOC)['profile_image'];

        // Actualizar la base de datos
        $stmt = $conn->prepare("UPDATE users SET profile_image = ? WHERE id = ?");
        if (!$stmt->execute([$fileName, $userId])) {
            // Si falla la actualización de la BD, eliminar la imagen subida
            unlink($filePath);
            throw new Exception('Error al actualizar la base de datos', 500);
        }

        // Eliminar la imagen anterior si existe
        if ($oldImage && file_exists($uploadDir . $oldImage)) {
            unlink($uploadDir . $oldImage);
        }

        // Actualizar la imagen en la sesión
        $_SESSION['user_profile_image'] = $fileName;

        echo json_encode([
            'success' => true,
            'message' => 'Imagen de perfil actualizada correctamente',
            'image_path' => 'uploads/profile_images/' . $fileName,
            'image_name' => $fileName
        ]);
    } catch (PDOException $e) {
        error_log("Database error: " . $e->getMessage());
        // Si hay un error en la base de datos, eliminar la imagen subida
        if (file_exists($filePath)) {
            unlink($filePath);
        }
        throw new Exception('Error en la base de datos: ' . $e->getMessage(), 500);
    }

} catch (Exception $e) {
    error_log("Error in profile image upload: " . $e->getMessage());
    http_response_code($e->getCode() && $e->getCode() >= 400 ? $e->getCode() : 500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?> 