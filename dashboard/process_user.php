<?php
session_start();
require_once '../config/database.php';

// Establecer el tipo de contenido como JSON
header('Content-Type: application/json');

// Verificar si el usuario está logueado y es administrador
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 1) {
    echo json_encode(['success' => false, 'message' => 'No tienes permisos para realizar esta acción']);
    exit;
}

// Verificar si se recibió una acción
if (!isset($_POST['action'])) {
    echo json_encode(['success' => false, 'message' => 'No se especificó una acción']);
    exit;
}

$action = $_POST['action'];

try {
    switch ($action) {
        case 'add':
            // Validar campos requeridos
            $required_fields = ['name', 'lastname', 'email', 'phone', 'password', 'role'];
            $missing_fields = [];
            
            foreach ($required_fields as $field) {
                if (!isset($_POST[$field]) || empty($_POST[$field])) {
                    $missing_fields[] = $field;
                }
            }
            
            if (!empty($missing_fields)) {
                echo json_encode([
                    'success' => false, 
                    'message' => 'Los siguientes campos son requeridos: ' . implode(', ', $missing_fields)
                ]);
                exit;
            }
            
            // Validar formato de email
            if (!filter_var($_POST['email'], FILTER_VALIDATE_EMAIL)) {
                echo json_encode(['success' => false, 'message' => 'El formato del email no es válido']);
                exit;
            }
            
            // Validar email único
            $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$_POST['email']]);
            if ($stmt->rowCount() > 0) {
                echo json_encode(['success' => false, 'message' => 'El email ya está registrado']);
                exit;
            }
            
            // Validar longitud de contraseña
            if (strlen($_POST['password']) < 6) {
                echo json_encode(['success' => false, 'message' => 'La contraseña debe tener al menos 6 caracteres']);
                exit;
            }
            
            // Insertar nuevo usuario
            $stmt = $conn->prepare("
                INSERT INTO users (
                    fullname, 
                    email, 
                    phone, 
                    password, 
                    rol, 
                    address,
                    created_at
                ) VALUES (?, ?, ?, ?, ?, ?, NOW())
            ");
            
            $hashed_password = password_hash($_POST['password'], PASSWORD_DEFAULT);
            $fullname = $_POST['name'] . ' ' . $_POST['lastname'];
            
            $stmt->execute([
                $fullname,
                $_POST['email'],
                $_POST['phone'],
                $hashed_password,
                $_POST['role'],
                $_POST['address'] ?? ''
            ]);
            
            $new_user_id = $conn->lastInsertId();
            
            // Obtener datos del usuario recién creado
            $stmt = $conn->prepare("
                SELECT id, fullname, email, rol, created_at 
                FROM users 
                WHERE id = ?
            ");
            $stmt->execute([$new_user_id]);
            $new_user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            echo json_encode([
                'success' => true,
                'message' => 'Usuario agregado exitosamente',
                'new_user' => $new_user
            ]);
            break;
            
        case 'edit':
            // Validar campos requeridos
            if (!isset($_POST['id']) || empty($_POST['id'])) {
                echo json_encode(['success' => false, 'message' => 'ID de usuario no proporcionado']);
                exit;
            }
            
            $required_fields = ['name', 'lastname', 'email', 'phone', 'role'];
            $missing_fields = [];
            
            foreach ($required_fields as $field) {
                if (!isset($_POST[$field]) || empty($_POST[$field])) {
                    $missing_fields[] = $field;
                }
            }
            
            if (!empty($missing_fields)) {
                echo json_encode([
                    'success' => false, 
                    'message' => 'Los siguientes campos son requeridos: ' . implode(', ', $missing_fields)
                ]);
                exit;
            }
            
            // Validar formato de email
            if (!filter_var($_POST['email'], FILTER_VALIDATE_EMAIL)) {
                echo json_encode(['success' => false, 'message' => 'El formato del email no es válido']);
                exit;
            }
            
            // Validar email único (excluyendo el usuario actual)
            $stmt = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $stmt->execute([$_POST['email'], $_POST['id']]);
            if ($stmt->rowCount() > 0) {
                echo json_encode(['success' => false, 'message' => 'El email ya está registrado']);
                exit;
            }
            
            // Actualizar usuario
            $sql = "UPDATE users SET 
                    fullname = ?, 
                    email = ?, 
                    phone = ?, 
                    rol = ?, 
                    address = ?";
            
            $params = [
                $_POST['name'] . ' ' . $_POST['lastname'],
                $_POST['email'],
                $_POST['phone'],
                $_POST['role'],
                $_POST['address'] ?? ''
            ];
            
            // Si se proporciona una nueva contraseña, actualizarla
            if (!empty($_POST['password'])) {
                if (strlen($_POST['password']) < 6) {
                    echo json_encode(['success' => false, 'message' => 'La contraseña debe tener al menos 6 caracteres']);
                    exit;
                }
                $sql .= ", password = ?";
                $params[] = password_hash($_POST['password'], PASSWORD_DEFAULT);
            }
            
            $sql .= " WHERE id = ?";
            $params[] = $_POST['id'];
            
            $stmt = $conn->prepare($sql);
            $stmt->execute($params);
            
            echo json_encode([
                'success' => true,
                'message' => 'Usuario actualizado exitosamente'
            ]);
            break;
            
        case 'delete':
            if (!isset($_POST['id']) || empty($_POST['id'])) {
                echo json_encode(['success' => false, 'message' => 'ID de usuario no proporcionado']);
                exit;
            }
            
            $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$_POST['id']]);
            
            echo json_encode([
                'success' => true,
                'message' => 'Usuario eliminado exitosamente'
            ]);
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Acción no válida']);
    }
} catch (PDOException $e) {
    error_log("Error en process_user.php: " . $e->getMessage());
    echo json_encode([
        'success' => false, 
        'message' => 'Error al procesar la solicitud: ' . $e->getMessage()
    ]);
}
?> 