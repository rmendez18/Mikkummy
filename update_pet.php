<?php
session_start();
require_once 'config/database.php';

// Verificar si el usuario está autenticado
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Usuario no autenticado']);
    exit;
}

// Verificar si se recibieron los datos del formulario
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
    exit;
}

try {
    // Obtener los datos del formulario
    $pet_id = $_POST['pet_id'] ?? '';
    $pet_name = $_POST['pet_name'] ?? '';
    $pet_type = $_POST['pet_type'] ?? '';
    $pet_breed = $_POST['pet_breed'] ?? '';
    $pet_gender = $_POST['pet_gender'] ?? '';
    $pet_weight = $_POST['pet_weight'] ?? '';
    $pet_age = $_POST['pet_age'] ?? '';

    // Validar campos requeridos
    $required_fields = ['pet_id', 'pet_name', 'pet_type', 'pet_breed', 'pet_gender', 'pet_weight', 'pet_age'];
    foreach ($required_fields as $field) {
        if (empty($_POST[$field])) {
            echo json_encode(['success' => false, 'message' => "El campo {$field} es requerido"]);
            exit;
        }
    }

    // Verificar que la mascota pertenece al usuario
    $stmt = $conn->prepare("SELECT id FROM pets WHERE id = ? AND user_id = ?");
    $stmt->execute([$pet_id, $_SESSION['user_id']]);
    if (!$stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'No tienes permiso para editar esta mascota']);
        exit;
    }

    // Procesar la imagen si se subió una nueva
    $photo = null;
    if (isset($_FILES['pet_photo']) && $_FILES['pet_photo']['error'] !== UPLOAD_ERR_NO_FILE) {
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
        $max_size = 5 * 1024 * 1024; // 5MB

        if ($_FILES['pet_photo']['error'] !== UPLOAD_ERR_OK) {
            $error_messages = [
                UPLOAD_ERR_INI_SIZE => 'El archivo excede el tamaño máximo permitido por PHP',
                UPLOAD_ERR_FORM_SIZE => 'El archivo excede el tamaño máximo permitido por el formulario',
                UPLOAD_ERR_PARTIAL => 'El archivo solo se subió parcialmente',
                UPLOAD_ERR_NO_TMP_DIR => 'Falta la carpeta temporal',
                UPLOAD_ERR_CANT_WRITE => 'No se pudo escribir el archivo en el servidor',
                UPLOAD_ERR_EXTENSION => 'Una extensión de PHP detuvo la subida del archivo'
            ];
            $error_message = $error_messages[$_FILES['pet_photo']['error']] ?? 'Error desconocido al subir el archivo';
            echo json_encode(['success' => false, 'message' => $error_message]);
            exit;
        }

        if (!in_array($_FILES['pet_photo']['type'], $allowed_types)) {
            echo json_encode(['success' => false, 'message' => 'Tipo de archivo no permitido. Solo se permiten JPG, PNG y GIF']);
            exit;
        }

        if ($_FILES['pet_photo']['size'] > $max_size) {
            echo json_encode(['success' => false, 'message' => 'El archivo es demasiado grande. Tamaño máximo: 5MB']);
            exit;
        }

        $upload_dir = 'uploads/pet_images/';
        
        // Verificar y crear el directorio si no existe
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }

        // Generar nombre único para el archivo
        $file_extension = pathinfo($_FILES['pet_photo']['name'], PATHINFO_EXTENSION);
        $photo = uniqid() . '.' . $file_extension;
        $upload_path = $upload_dir . $photo;

        // Mover el archivo subido
        if (!move_uploaded_file($_FILES['pet_photo']['tmp_name'], $upload_path)) {
            echo json_encode(['success' => false, 'message' => 'Error al guardar la imagen']);
            exit;
        }

        // Eliminar la imagen anterior si existe
        $stmt = $conn->prepare("SELECT photo FROM pets WHERE id = ?");
        $stmt->execute([$pet_id]);
        $old_photo = $stmt->fetchColumn();
        if ($old_photo && file_exists($upload_dir . $old_photo)) {
            unlink($upload_dir . $old_photo);
        }
    }

    // Actualizar la mascota en la base de datos
    $query = "UPDATE pets SET 
              name = ?, 
              type = ?, 
              breed = ?, 
              gender = ?, 
              weight = ?, 
              age = ?";
    
    $params = [$pet_name, $pet_type, $pet_breed, $pet_gender, $pet_weight, $pet_age];

    if ($photo) {
        $query .= ", photo = ?";
        $params[] = $photo;
    }

    $query .= " WHERE id = ? AND user_id = ?";
    $params[] = $pet_id;
    $params[] = $_SESSION['user_id'];

    $stmt = $conn->prepare($query);
    $stmt->execute($params);

    echo json_encode(['success' => true, 'message' => 'Mascota actualizada correctamente']);

} catch (PDOException $e) {
    error_log("Error en update_pet.php: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error al actualizar la mascota: ' . $e->getMessage()]);
}
?> 