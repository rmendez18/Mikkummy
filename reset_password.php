<?php
require_once 'config/database.php';

// Verificar si la solicitud es POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Método no permitido']);
    exit;
}

// Obtener los datos del formulario
$email = $_POST['email'] ?? '';
$new_password = $_POST['new_password'] ?? '';

// Validar que los campos estén presentes
if (empty($email) || empty($new_password)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Por favor, complete todos los campos']);
    exit;
}

try {
    // Verificar que el correo electrónico existe
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'El correo electrónico no está registrado']);
        exit;
    }

    // Actualizar la contraseña
    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
    $stmt = $conn->prepare("UPDATE users SET password = ? WHERE email = ?");
    $stmt->execute([$hashed_password, $email]);

    echo json_encode([
        'success' => true,
        'message' => 'Contraseña actualizada correctamente'
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Error al actualizar la contraseña: ' . $e->getMessage()
    ]);
} 