<?php
require_once 'config/database.php';
require_once 'check_session.php';

// Verificar si el usuario está autenticado
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'No autorizado']);
    exit;
}

// Verificar si la solicitud es POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Obtener los datos del usuario actual
        $stmt = $conn->prepare("SELECT fullname, email FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $currentUser = $stmt->fetch(PDO::FETCH_ASSOC);

        // Usar los datos actuales del usuario para fullname y email
        $fullname = $currentUser['fullname'];
        $email = $currentUser['email'];
        
        // Obtener los campos editables
        $phone = $_POST['phone'] ?? '';
        $address = $_POST['address'] ?? '';
        $age = $_POST['age'] ?? '';
        $city = $_POST['city'] ?? '';
        $country = $_POST['country'] ?? '';

        // Actualizar los datos del usuario
        $stmt = $conn->prepare("UPDATE users SET phone = ?, address = ?, age = ?, city = ?, country = ? WHERE id = ?");
        $stmt->execute([$phone, $address, $age, $city, $country, $_SESSION['user_id']]);

        echo json_encode(['success' => true]);
    } catch (Exception $e) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
} else {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Método no permitido']);
} 