<?php
session_start();
require_once 'config/database.php';

// Verificar si el usuario está autenticado
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Usuario no autenticado']);
    exit;
}

// Verificar si se proporcionó el ID de la membresía
if (!isset($_GET['id'])) {
    echo json_encode(['success' => false, 'message' => 'ID de membresía no proporcionado']);
    exit;
}

$membership_id = $_GET['id'];

try {
    // Obtener los detalles de la membresía
    $stmt = $conn->prepare("SELECT * FROM memberships WHERE id = ?");
    $stmt->execute([$membership_id]);
    $membership = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$membership) {
        echo json_encode(['success' => false, 'message' => 'Membresía no encontrada']);
        exit;
    }

    // Procesar los beneficios si están en formato JSON
    if (!empty($membership['benefits'])) {
        $benefits = json_decode($membership['benefits'], true);
        if (is_array($benefits)) {
            $membership['benefits'] = $benefits;
        } else {
            $membership['benefits'] = [];
        }
    } else {
        $membership['benefits'] = [];
    }

    echo json_encode([
        'success' => true,
        'membership' => $membership
    ]);

} catch (PDOException $e) {
    error_log("Error en get_membership_details.php: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error al obtener los detalles de la membresía']);
}
?> 