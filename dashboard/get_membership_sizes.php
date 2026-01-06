<?php
session_start();
require_once '../config/database.php';

// Verificar si el usuario está logueado y es administrador
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 1) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'No autorizado']);
    exit;
}

// Obtener el tamaño de la solicitud
$size = isset($_GET['size']) ? $_GET['size'] : 'all';

try {
    $query = "SELECT 
                CASE 
                    WHEN pet_size = 'miniatura' THEN 'Miniatura'
                    WHEN pet_size = 'pequeña' THEN 'Pequeña'
                    WHEN pet_size = 'mediana' THEN 'Mediana'
                    WHEN pet_size = 'grande' THEN 'Grande'
                    WHEN pet_size = 'gigante' THEN 'Gigante'
                    ELSE 'Otro'
                END as size,
                COUNT(*) as total,
                SUM(price) as total_sales
              FROM memberships";

    if ($size !== 'all') {
        $query .= " WHERE pet_size = :size";
    }

    $query .= " GROUP BY pet_size ORDER BY total DESC";

    $stmt = $conn->prepare($query);
    if ($size !== 'all') {
        $stmt->bindParam(':size', $size);
    }
    $stmt->execute();
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $labels = [];
    $values = [];

    foreach ($results as $row) {
        $labels[] = $row['size'];
        $values[] = intval($row['total']);
    }

    echo json_encode([
        'labels' => $labels,
        'values' => $values
    ]);

} catch (PDOException $e) {
    error_log("Error al obtener datos de tamaños: " . $e->getMessage());
    echo json_encode(['error' => 'Error al obtener datos']);
} 