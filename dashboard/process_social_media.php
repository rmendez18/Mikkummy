<?php
require_once '../check_session.php';
require_once '../config/database.php';

// Verificar si el usuario está logueado y es administrador
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 1) {
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit;
}

// Verificar si se recibieron los datos necesarios
if (!isset($_POST['title']) || !isset($_POST['description']) || !isset($_POST['platforms'])) {
    echo json_encode(['success' => false, 'message' => 'Faltan datos requeridos']);
    exit;
}

try {
    // Procesar la imagen si se subió una
    $image_path = null;
    if (isset($_FILES['media']) && $_FILES['media']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = '../uploads/campaigns/';
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }

        $file_extension = strtolower(pathinfo($_FILES['media']['name'], PATHINFO_EXTENSION));
        $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];

        if (!in_array($file_extension, $allowed_extensions)) {
            throw new Exception('Tipo de archivo no permitido');
        }

        $file_name = uniqid() . '.' . $file_extension;
        $target_path = $upload_dir . $file_name;

        if (move_uploaded_file($_FILES['media']['tmp_name'], $target_path)) {
            $image_path = 'uploads/campaigns/' . $file_name;
        }
    }

    // Preparar los datos para la base de datos
    $platforms = implode(',', $_POST['platforms']);
    $tags = isset($_POST['tags']) ? $_POST['tags'] : '';
    $text_content = isset($_POST['text_content']) ? $_POST['text_content'] : '';
    $media_type = isset($_POST['media_type']) ? $_POST['media_type'] : 'text';
    $background_type = isset($_POST['background_type']) ? $_POST['background_type'] : null;
    $scheduled_date = isset($_POST['scheduled_date']) ? $_POST['scheduled_date'] : date('Y-m-d H:i:s');

    // Insertar en la base de datos
    $stmt = $conn->prepare("
        INSERT INTO social_media_campaigns (
            title, description, platforms, tags, text_content, 
            image_path, media_type, background_type, created_by, 
            created_at, scheduled_date, status
        ) VALUES (
            ?, ?, ?, ?, ?, 
            ?, ?, ?, ?, 
            NOW(), ?, 'draft'
        )
    ");
    
    $stmt->execute([
        $_POST['title'],
        $_POST['description'],
        $platforms,
        $tags,
        $text_content,
        $image_path,
        $media_type,
        $background_type,
        $_SESSION['user_id'],
        $scheduled_date
    ]);

    echo json_encode([
        'success' => true,
        'message' => 'Campaña guardada exitosamente'
    ]);

} catch (Exception $e) {
    error_log("Error al guardar campaña: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Error al guardar la campaña: ' . $e->getMessage()
    ]);
} 