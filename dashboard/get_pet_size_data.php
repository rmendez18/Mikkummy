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
    $size = isset($_GET['size']) ? $_GET['size'] : 'all';
    
    if ($size === 'all') {
        // Obtener todos los tamaños y sus conteos
        $stmt = $conn->query("
            SELECT size, COUNT(*) as total
            FROM pets 
            GROUP BY size
        ");
    } else {
        // Obtener datos específicos del tamaño seleccionado
        $stmt = $conn->prepare("
            SELECT size, COUNT(*) as total
            FROM pets 
            WHERE size = ?
            GROUP BY size
        ");
        $stmt->execute([$size]);
    }
    
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Preparar datos para la gráfica
    $labels = array_column($results, 'size');
    $values = array_column($results, 'total');
    
    header('Content-Type: application/json');
    echo json_encode([
        'labels' => $labels,
        'values' => $values
    ]);
    
} catch (PDOException $e) {
    error_log("Error al obtener datos de tamaños de mascotas: " . $e->getMessage());
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Error al obtener los datos']);
} 