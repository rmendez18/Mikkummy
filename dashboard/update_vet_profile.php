<?php
session_start();
require_once '../config/database.php';

// Verificar si el usuario está logueado y es veterinario
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 3) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit;
}

try {
    // Validar datos requeridos
    if (empty($_POST['fullname']) || empty($_POST['email']) || empty($_POST['phone'])) {
        throw new Exception('Todos los campos son requeridos');
    }

    // Validar formato de email
    if (!filter_var($_POST['email'], FILTER_VALIDATE_EMAIL)) {
        throw new Exception('Formato de email inválido');
    }

    // Verificar si el email ya existe (excluyendo el usuario actual)
    $stmt = $conn->prepare("
        SELECT id FROM users 
        WHERE email = ? AND id != ? AND role = 3
    ");
    $stmt->execute([$_POST['email'], $_SESSION['user_id']]);
    if ($stmt->fetch()) {
        throw new Exception('El email ya está registrado');
    }

    // Procesar imagen de perfil si se subió una nueva
    $profile_image = null;
    if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
        $file_type = $_FILES['profile_image']['type'];
        
        if (!in_array($file_type, $allowed_types)) {
            throw new Exception('Tipo de archivo no permitido. Solo se permiten imágenes JPG, PNG y GIF');
        }

        $max_size = 5 * 1024 * 1024; // 5MB
        if ($_FILES['profile_image']['size'] > $max_size) {
            throw new Exception('La imagen es demasiado grande. Máximo 5MB');
        }

        $upload_dir = '../uploads/profiles/';
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }

        $file_extension = pathinfo($_FILES['profile_image']['name'], PATHINFO_EXTENSION);
        $file_name = uniqid('profile_') . '.' . $file_extension;
        $target_path = $upload_dir . $file_name;

        if (move_uploaded_file($_FILES['profile_image']['tmp_name'], $target_path)) {
            $profile_image = 'uploads/profiles/' . $file_name;
        } else {
            throw new Exception('Error al subir la imagen');
        }
    }

    // Actualizar perfil en la base de datos
    $sql = "UPDATE users SET 
            fullname = ?, 
            email = ?, 
            phone = ?
            " . ($profile_image ? ", profile_image = ?" : "") . "
            WHERE id = ? AND role = 3";

    $params = [$_POST['fullname'], $_POST['email'], $_POST['phone']];
    if ($profile_image) {
        $params[] = $profile_image;
    }
    $params[] = $_SESSION['user_id'];

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);

    // Enviar respuesta exitosa
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'message' => 'Perfil actualizado correctamente'
    ]);

} catch (Exception $e) {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?> 