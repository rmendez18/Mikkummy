<?php
session_start();
require_once '../config/database.php';

// Verificar si el usuario está logueado y es administrador
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 1) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'No autorizado']);
    exit;
}

// Verificar si se recibió una consulta
if (!isset($_POST['query'])) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'No se proporcionó consulta']);
    exit;
}

try {
    $query = $_POST['query'];
    
    // Si hay parámetros, usar prepared statement
    if (isset($_POST['params'])) {
        $params = json_decode($_POST['params'], true);
        $stmt = $conn->prepare($query);
        $stmt->execute($params);
    } else {
        $stmt = $conn->query($query);
    }
    
    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    header('Content-Type: application/json');
    echo json_encode($data);
} catch (PDOException $e) {
    error_log("Error en consulta de gráfica: " . $e->getMessage());
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Error al obtener datos']);
}
?> 