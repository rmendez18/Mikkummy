<?php
session_start();
require_once '../config/database.php';

// Verificar si el usuario está autenticado
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    exit(json_encode(['success' => false, 'message' => 'No autorizado']));
}

// Procesar eliminación de producto
if (isset($_POST['action']) && $_POST['action'] === 'delete' && isset($_POST['id'])) {
    try {
        $stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
        $stmt->execute([$_POST['id']]);
        echo json_encode(['success' => true]);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error al eliminar el producto']);
    }
    exit;
}

// Procesar agregar/editar producto
try {
    $id = isset($_POST['id']) ? $_POST['id'] : null;
    $name = $_POST['name'];
    $description = $_POST['description'];
    $price = $_POST['price'];
    $stock = $_POST['stock'];
    $category = $_POST['category'];
    $brand = $_POST['brand'];
    $status = $_POST['status'];
    
    // Procesar imagen si se subió una nueva
    $image_url = null;
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = '../images/products/';
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $file_extension = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
        
        if (!in_array($file_extension, $allowed_extensions)) {
            throw new Exception('Tipo de archivo no permitido');
        }
        
        $file_name = uniqid() . '.' . $file_extension;
        $target_path = $upload_dir . $file_name;
        
        if (move_uploaded_file($_FILES['image']['tmp_name'], $target_path)) {
            $image_url = 'images/products/' . $file_name;
        } else {
            throw new Exception('Error al subir la imagen');
        }
    }
    
    if ($id) {
        // Actualizar producto existente
        $sql = "UPDATE products SET 
                name = ?, 
                description = ?, 
                price = ?, 
                stock = ?, 
                category = ?, 
                brand = ?, 
                status = ?";
        
        $params = [$name, $description, $price, $stock, $category, $brand, $status];
        
        if ($image_url) {
            $sql .= ", image_url = ?";
            $params[] = $image_url;
        }
        
        $sql .= " WHERE id = ?";
        $params[] = $id;
        
        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
    } else {
        // Insertar nuevo producto
        $stmt = $conn->prepare("
            INSERT INTO products (name, description, price, stock, category, brand, status, image_url) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$name, $description, $price, $stock, $category, $brand, $status, $image_url]);
    }
    
    echo json_encode(['success' => true]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
} 