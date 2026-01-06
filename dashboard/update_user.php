<?php
session_start();
require_once '../config/database.php';

// Verificar si el usuario está logueado y es administrador
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 1) {
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit;
}

// Verificar si se recibieron los datos necesarios
if (!isset($_POST['user_id']) || !isset($_POST['fullname']) || !isset($_POST['email']) || !isset($_POST['phone']) || !isset($_POST['role'])) {
    echo json_encode(['success' => false, 'message' => 'Faltan datos requeridos']);
    exit;
}

try {
    // Verificar si el email ya existe para otro usuario
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
    $stmt->execute([$_POST['email'], $_POST['user_id']]);
    if ($stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'El email ya está registrado']);
        exit;
    }

    // Preparar la consulta de actualización
    $sql = "UPDATE users SET fullname = ?, email = ?, phone = ?, rol = ?";
    $params = [$_POST['fullname'], $_POST['email'], $_POST['phone'], $_POST['role']];

    // Si se proporcionó una nueva contraseña, incluirla en la actualización
    if (!empty($_POST['password'])) {
        $sql .= ", password = ?";
        $params[] = password_hash($_POST['password'], PASSWORD_DEFAULT);
    }

    $sql .= " WHERE id = ?";
    $params[] = $_POST['user_id'];

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);

    echo json_encode(['success' => true, 'message' => 'Usuario actualizado correctamente']);

} catch (PDOException $e) {
    error_log("Error al actualizar usuario: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error al actualizar el usuario']);
}
?> 