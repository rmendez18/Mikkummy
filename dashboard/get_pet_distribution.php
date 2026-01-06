<?php
session_start();
require_once '../config/database.php';

// Verificar si el usuario está logueado y es administrador
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 1) {
    http_response_code(403);
    echo json_encode(['error' => 'No autorizado']);
    exit;
}

try {
    $type = isset($_GET['type']) ? $_GET['type'] : 'all';
    $size = isset($_GET['size']) ? $_GET['size'] : 'all';

    // Construir la consulta base
    $query = "SELECT ";
    
    if ($type === 'all' && $size === 'all') {
        // Si ambos filtros son 'all', mostrar distribución por tipo
        $query .= "type as label, COUNT(*) as value FROM pets GROUP BY type";
    } elseif ($type !== 'all' && $size === 'all') {
        // Si solo se filtra por tipo, mostrar distribución por talla
        $query .= "size as label, COUNT(*) as value FROM pets WHERE type = :type GROUP BY size";
    } elseif ($type === 'all' && $size !== 'all') {
        // Si solo se filtra por talla, mostrar distribución por tipo
        $query .= "type as label, COUNT(*) as value FROM pets WHERE size = :size GROUP BY type";
    } else {
        // Si ambos filtros están activos, mostrar conteo total
        $query .= "'Total' as label, COUNT(*) as value FROM pets WHERE type = :type AND size = :size";
    }

    $stmt = $conn->prepare($query);

    // Vincular parámetros según los filtros
    if ($type !== 'all' && $size === 'all') {
        $stmt->bindParam(':type', $type);
    } elseif ($type === 'all' && $size !== 'all') {
        $stmt->bindParam(':size', $size);
    } elseif ($type !== 'all' && $size !== 'all') {
        $stmt->bindParam(':type', $type);
        $stmt->bindParam(':size', $size);
    }

    $stmt->execute();
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Formatear los resultados para la gráfica
    $labels = array_column($results, 'label');
    $values = array_column($results, 'value');

    echo json_encode([
        'labels' => $labels,
        'values' => $values
    ]);

} catch (PDOException $e) {
    error_log("Error al obtener datos de mascotas: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Error al obtener datos']);
} 