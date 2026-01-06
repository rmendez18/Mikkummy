<?php
session_start();
require_once 'config/database.php';
require_once 'check_session.php';

// Verificar si el usuario está autenticado
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Usuario no autenticado']);
    exit;
}

// Verificar si la solicitud es POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
    exit;
}

// Obtener los datos del carrito
$memberships = json_decode($_POST['memberships'], true);

if (!$memberships) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Datos de membresías inválidos']);
    exit;
}

try {
    // Iniciar transacción
    $conn->beginTransaction();

    // Procesar cada membresía
    foreach ($memberships as $membership) {
        // Calcular fecha de inicio y fin
        $start_date = date('Y-m-d');
        $end_date = date('Y-m-d', strtotime("+{$membership['duration']} months"));

        // Insertar en user_memberships
        $stmt = $conn->prepare("
            INSERT INTO user_memberships (user_id, membership_id, start_date, end_date, status)
            VALUES (?, ?, ?, ?, 'active')
        ");
        $stmt->execute([
            $_SESSION['user_id'],
            $membership['id'],
            $start_date,
            $end_date
        ]);
    }

    // Confirmar transacción
    $conn->commit();

    echo json_encode([
        'success' => true,
        'message' => 'Membresías adquiridas exitosamente'
    ]);

} catch (Exception $e) {
    // Revertir transacción en caso de error
    $conn->rollBack();
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error al procesar la compra: ' . $e->getMessage()
    ]);
}
?> 