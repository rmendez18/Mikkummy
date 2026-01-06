<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

// Verificar si el usuario está autenticado y es admin
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit;
}

// Obtener datos del POST
$data = json_decode(file_get_contents('php://input'), true);
$email = $data['email'] ?? '';
$percentage = floatval($data['percentage'] ?? 0);

// Validaciones
if (empty($email) || $percentage <= 0 || $percentage > 100) {
    echo json_encode(['success' => false, 'message' => 'Datos inválidos']);
    exit;
}

try {
    // Verificar si el usuario existe
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        echo json_encode(['success' => false, 'message' => 'Usuario no encontrado']);
        exit;
    }

    // Generar código de descuento
    $code = generateDiscountCode();

    // Insertar descuento
    $stmt = $conn->prepare("INSERT INTO discounts (user_id, code, percentage) VALUES (?, ?, ?)");
    $stmt->execute([$user['id'], $code, $percentage]);

    echo json_encode([
        'success' => true,
        'message' => 'Descuento creado correctamente',
        'code' => $code
    ]);
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error al crear descuento: ' . $e->getMessage()
    ]);
}

function generateDiscountCode() {
    $characters = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $code = '';
    for ($i = 0; $i < 8; $i++) {
        $code .= $characters[rand(0, strlen($characters) - 1)];
    }
    return $code;
} 
