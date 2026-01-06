<?php
session_start();
require_once '../config/database.php';

// Verificar si el usuario está logueado y es administrador
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 1) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit;
}

// Función para validar y procesar la imagen
function processImage($file, $target_dir) {
    $errors = [];
    $image_path = null;
    
    // Verificar si se subió un archivo
    if (!isset($file['tmp_name']) || empty($file['tmp_name'])) {
        $errors[] = 'No se ha seleccionado ninguna imagen';
        return ['success' => false, 'errors' => $errors, 'path' => null];
    }
    
    // Verificar si es una imagen válida
    $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
    if (!in_array($file['type'], $allowed_types)) {
        $errors[] = 'El archivo debe ser una imagen (JPG, PNG o GIF)';
        return ['success' => false, 'errors' => $errors, 'path' => null];
    }
    
    // Verificar tamaño del archivo (máximo 5MB)
    if ($file['size'] > 5 * 1024 * 1024) {
        $errors[] = 'La imagen no debe superar los 5MB';
        return ['success' => false, 'errors' => $errors, 'path' => null];
    }
    
    // Crear directorio si no existe
    if (!file_exists($target_dir)) {
        if (!mkdir($target_dir, 0777, true)) {
            $errors[] = 'Error al crear el directorio de imágenes';
            return ['success' => false, 'errors' => $errors, 'path' => null];
        }
    }
    
    // Generar nombre único para la imagen
    $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $new_filename = uniqid() . '_' . time() . '.' . $file_extension;
    $target_file = $target_dir . $new_filename;
    
    // Intentar mover el archivo
    if (!move_uploaded_file($file['tmp_name'], $target_file)) {
        $errors[] = 'Error al subir la imagen';
        return ['success' => false, 'errors' => $errors, 'path' => null];
    }
    
    // Verificar si la imagen se subió correctamente
    if (!file_exists($target_file)) {
        $errors[] = 'La imagen no se guardó correctamente';
        return ['success' => false, 'errors' => $errors, 'path' => null];
    }
    
    return [
        'success' => true,
        'errors' => [],
        'path' => $new_filename
    ];
}

// Procesar la solicitud según la acción
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    try {
        switch ($action) {
            case 'add':
                // Validar campos requeridos
                $required_fields = ['title', 'content', 'category'];
                $missing_fields = [];
                
                foreach ($required_fields as $field) {
                    if (!isset($_POST[$field]) || empty(trim($_POST[$field]))) {
                        $missing_fields[] = $field;
                    }
                }
                
                if (!empty($missing_fields)) {
                    throw new Exception('Campos requeridos faltantes: ' . implode(', ', $missing_fields));
                }
                
                // Procesar la imagen destacada
                $image_result = ['success' => true, 'path' => null];
                if (isset($_FILES['featured_image']) && $_FILES['featured_image']['error'] !== UPLOAD_ERR_NO_FILE) {
                    $target_dir = '../uploads/blog/';
                    $image_result = processImage($_FILES['featured_image'], $target_dir);
                    
                    if (!$image_result['success']) {
                        throw new Exception('Error en la imagen: ' . implode(', ', $image_result['errors']));
                    }
                }
                
                // Preparar la consulta SQL
                $sql = "INSERT INTO blog_posts (title, content, category, featured_image, author_id, status) 
                        VALUES (:title, :content, :category, :featured_image, :author_id, :status)";
                
                $stmt = $conn->prepare($sql);
                $stmt->execute([
                    ':title' => $_POST['title'],
                    ':content' => $_POST['content'],
                    ':category' => $_POST['category'],
                    ':featured_image' => $image_result['path'],
                    ':author_id' => $_SESSION['user_id'],
                    ':status' => $_POST['status'] ?? 'draft'
                ]);
                
                $post_id = $conn->lastInsertId();
                
                // Obtener los datos del post creado
                $stmt = $conn->query("SELECT * FROM blog_posts WHERE id = $post_id");
                $post = $stmt->fetch(PDO::FETCH_ASSOC);
                
                echo json_encode([
                    'success' => true,
                    'message' => 'Post creado exitosamente',
                    'post' => $post
                ]);
                break;
                
            case 'edit':
                // Validar campos requeridos
                if (!isset($_POST['id']) || empty($_POST['id'])) {
                    throw new Exception('ID del post no proporcionado');
                }
                
                $required_fields = ['title', 'content', 'category'];
                $missing_fields = [];
                
                foreach ($required_fields as $field) {
                    if (!isset($_POST[$field]) || empty(trim($_POST[$field]))) {
                        $missing_fields[] = $field;
                    }
                }
                
                if (!empty($missing_fields)) {
                    throw new Exception('Campos requeridos faltantes: ' . implode(', ', $missing_fields));
                }
                
                // Procesar la nueva imagen si se proporciona
                $image_path = null;
                if (isset($_FILES['featured_image']) && $_FILES['featured_image']['error'] !== UPLOAD_ERR_NO_FILE) {
                    $target_dir = '../uploads/blog/';
                    $image_result = processImage($_FILES['featured_image'], $target_dir);
                    
                    if (!$image_result['success']) {
                        throw new Exception('Error en la imagen: ' . implode(', ', $image_result['errors']));
                    }
                    
                    $image_path = $image_result['path'];
                    
                    // Eliminar la imagen anterior
                    $stmt = $conn->query("SELECT featured_image FROM blog_posts WHERE id = " . $_POST['id']);
                    $old_image = $stmt->fetchColumn();
                    
                    if ($old_image && file_exists($target_dir . $old_image)) {
                        unlink($target_dir . $old_image);
                    }
                }
                
                // Preparar la consulta SQL
                $sql = "UPDATE blog_posts SET 
                        title = :title,
                        content = :content,
                        category = :category,
                        status = :status";
                
                if ($image_path) {
                    $sql .= ", featured_image = :featured_image";
                }
                
                $sql .= " WHERE id = :id";
                
                $stmt = $conn->prepare($sql);
                $params = [
                    ':title' => $_POST['title'],
                    ':content' => $_POST['content'],
                    ':category' => $_POST['category'],
                    ':status' => $_POST['status'] ?? 'draft',
                    ':id' => $_POST['id']
                ];
                
                if ($image_path) {
                    $params[':featured_image'] = $image_path;
                }
                
                $stmt->execute($params);
                
                // Obtener los datos actualizados del post
                $stmt = $conn->query("SELECT * FROM blog_posts WHERE id = " . $_POST['id']);
                $post = $stmt->fetch(PDO::FETCH_ASSOC);
                
                echo json_encode([
                    'success' => true,
                    'message' => 'Post actualizado exitosamente',
                    'post' => $post
                ]);
                break;
                
            case 'delete':
                if (!isset($_POST['id']) || empty($_POST['id'])) {
                    throw new Exception('ID del post no proporcionado');
                }
                
                // Obtener la imagen antes de eliminar
                $stmt = $conn->query("SELECT featured_image FROM blog_posts WHERE id = " . $_POST['id']);
                $image = $stmt->fetchColumn();
                
                // Eliminar el post
                $stmt = $conn->prepare("DELETE FROM blog_posts WHERE id = :id");
                $stmt->execute([':id' => $_POST['id']]);
                
                // Eliminar la imagen si existe
                if ($image && file_exists('../uploads/blog/' . $image)) {
                    unlink('../uploads/blog/' . $image);
                }
                
                echo json_encode([
                    'success' => true,
                    'message' => 'Post eliminado exitosamente'
                ]);
                break;
                
            default:
                throw new Exception('Acción no válida');
        }
        
    } catch (Exception $e) {
        error_log("Error en process_blog.php: " . $e->getMessage());
        echo json_encode([
            'success' => false,
            'message' => 'Error al procesar la solicitud: ' . $e->getMessage()
        ]);
    }
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Método no permitido'
    ]);
} 