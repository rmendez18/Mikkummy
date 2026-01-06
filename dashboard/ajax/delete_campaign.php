<?php
require_once '../../check_session.php';
require_once '../../config/database.php';

// Verificar si el usuario está logueado y es administrador
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit;
}

// Verificar si se recibió el ID de la campaña
if (!isset($_POST['id'])) {
    echo json_encode(['success' => false, 'message' => 'ID de campaña no especificado']);
    exit;
}

try {
    // Obtener la información de la imagen antes de eliminar
    $stmt = $conn->prepare("SELECT image_path FROM social_campaigns WHERE id = ?");
    $stmt->execute([$_POST['id']]);
    $campaign = $stmt->fetch(PDO::FETCH_ASSOC);

    // Eliminar la campaña
    $stmt = $conn->prepare("DELETE FROM social_campaigns WHERE id = ?");
    $stmt->execute([$_POST['id']]);

    // Si había una imagen, eliminarla
    if ($campaign && $campaign['image_path']) {
        $image_path = '../../' . $campaign['image_path'];
        if (file_exists($image_path)) {
            unlink($image_path);
        }
    }

    echo json_encode([
        'success' => true,
        'message' => 'Campaña eliminada exitosamente'
    ]);

} catch (Exception $e) {
    error_log("Error al eliminar campaña: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Error al eliminar la campaña: ' . $e->getMessage()
    ]);
}
?> 