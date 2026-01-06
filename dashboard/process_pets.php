<?php
session_start();
require_once '../config/database.php';

// Verificar si el usuario está logueado y es administrador
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 1) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit;
}

// Obtener el método de la solicitud
$method = $_SERVER['REQUEST_METHOD'];

// Procesar la solicitud según el método
switch ($method) {
    case 'POST':
        // Obtener los datos de la solicitud
        $data = json_decode(file_get_contents('php://input'), true);
        
        // Si es una solicitud de eliminación
        if (isset($data['action']) && $data['action'] === 'delete') {
            try {
                // Primero obtener la foto de la mascota
                $stmt = $conn->prepare("SELECT photo FROM pets WHERE id = ?");
                $stmt->execute([$data['pet_id']]);
                $pet = $stmt->fetch(PDO::FETCH_ASSOC);
                
                // Eliminar la foto si existe
                if ($pet && $pet['photo']) {
                    $photo_path = '../uploads/pet_images/' . $pet['photo'];
                    if (file_exists($photo_path)) {
                        unlink($photo_path);
                    }
                }
                
                // Eliminar la mascota
                $stmt = $conn->prepare("DELETE FROM pets WHERE id = ?");
                $stmt->execute([$data['pet_id']]);
                
                header('Content-Type: application/json');
                echo json_encode(['success' => true]);
            } catch (PDOException $e) {
                error_log("Error al eliminar mascota: " . $e->getMessage());
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Error al eliminar la mascota']);
            }
            exit;
        }
        
        // Si es una nueva mascota
        try {
            $photo_name = null;
            
            // Procesar la foto si se subió
            if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                $file_extension = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
                $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
                
                if (in_array($file_extension, $allowed_extensions)) {
                    $photo_name = uniqid() . '.' . $file_extension;
                    $upload_path = '../uploads/pet_images/' . $photo_name;
                    
                    if (move_uploaded_file($_FILES['photo']['tmp_name'], $upload_path)) {
                        // La foto se subió correctamente
                    } else {
                        throw new Exception('Error al subir la foto');
                    }
                } else {
                    throw new Exception('Tipo de archivo no permitido');
                }
            }
            
            // Insertar la mascota en la base de datos
            $stmt = $conn->prepare("
                INSERT INTO pets (
                    name, type, breed, age, size, 
                    photo, user_id, created_at, updated_at
                ) VALUES (
                    ?, ?, ?, ?, ?, 
                    ?, ?, NOW(), NOW()
                )
            ");
            
            $stmt->execute([
                $_POST['name'],
                $_POST['type'],
                $_POST['breed'],
                $_POST['age'],
                $_POST['size'],
                $photo_name,
                $_POST['user_id']
            ]);
            
            header('Content-Type: application/json');
            echo json_encode(['success' => true]);
        } catch (Exception $e) {
            error_log("Error al crear mascota: " . $e->getMessage());
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        break;
        
    case 'PUT':
        // Actualizar mascota existente
        $data = json_decode(file_get_contents('php://input'), true);
        
        try {
            $photo_name = $data['current_photo'];
            
            // Procesar nueva foto si se subió
            if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                $file_extension = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
                $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
                
                if (in_array($file_extension, $allowed_extensions)) {
                    // Eliminar foto anterior si existe
                    if ($data['current_photo']) {
                        $old_photo_path = '../uploads/pet_images/' . $data['current_photo'];
                        if (file_exists($old_photo_path)) {
                            unlink($old_photo_path);
                        }
                    }
                    
                    $photo_name = uniqid() . '.' . $file_extension;
                    $upload_path = '../uploads/pet_images/' . $photo_name;
                    
                    if (!move_uploaded_file($_FILES['photo']['tmp_name'], $upload_path)) {
                        throw new Exception('Error al subir la nueva foto');
                    }
                } else {
                    throw new Exception('Tipo de archivo no permitido');
                }
            }
            
            // Actualizar la mascota en la base de datos
            $stmt = $conn->prepare("
                UPDATE pets 
                SET name = ?, type = ?, breed = ?, 
                    age = ?, size = ?, photo = ?,
                    updated_at = NOW()
                WHERE id = ?
            ");
            
            $stmt->execute([
                $data['name'],
                $data['type'],
                $data['breed'],
                $data['age'],
                $data['size'],
                $photo_name,
                $data['id']
            ]);
            
            header('Content-Type: application/json');
            echo json_encode(['success' => true]);
        } catch (Exception $e) {
            error_log("Error al actualizar mascota: " . $e->getMessage());
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        break;
        
    default:
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Método no permitido']);
        break;
} 