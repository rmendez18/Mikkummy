<?php
session_start();
require_once '../config/database.php';

// Verificar si el usuario está logueado y es administrador
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 1) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'No autorizado']);
    exit;
}

try {
    $type = isset($_GET['type']) ? $_GET['type'] : 'all';
    
    if ($type === 'all') {
        // Obtener todos los tipos y sus conteos
        $stmt = $conn->query("
            SELECT type, COUNT(*) as total
            FROM pets 
            GROUP BY type
        ");
    } else {
        // Obtener datos específicos del tipo seleccionado
        $stmt = $conn->prepare("
            SELECT type, COUNT(*) as total
            FROM pets 
            WHERE type = ?
            GROUP BY type
        ");
        $stmt->execute([$type]);
    }
    
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Preparar datos para la gráfica
    $labels = array_column($results, 'type');
    $values = array_column($results, 'total');
    
    header('Content-Type: application/json');
    echo json_encode([
        'labels' => $labels,
        'values' => $values
    ]);
    
} catch (PDOException $e) {
    error_log("Error al obtener datos de tipos de mascotas: " . $e->getMessage());
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Error al obtener los datos']);
} 