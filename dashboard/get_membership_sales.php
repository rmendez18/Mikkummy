<?php
session_start();
require_once '../config/database.php';

// Verificar si el usuario está logueado y es administrador
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 1) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'No autorizado']);
    exit;
}

// Obtener el período de la solicitud
$period = isset($_GET['period']) ? $_GET['period'] : 'day';

try {
    $query = "";
    $labels = [];
    $values = [];

    switch ($period) {
        case 'day':
            $query = "SELECT DATE(created_at) as date, COUNT(*) as total, SUM(price) as total_sales 
                     FROM memberships 
                     WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
                     GROUP BY DATE(created_at)
                     ORDER BY date";
            break;
        case 'month':
            $query = "SELECT DATE_FORMAT(created_at, '%Y-%m') as date, COUNT(*) as total, SUM(price) as total_sales 
                     FROM memberships 
                     WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
                     GROUP BY DATE_FORMAT(created_at, '%Y-%m')
                     ORDER BY date";
            break;
        case 'year':
            $query = "SELECT YEAR(created_at) as date, COUNT(*) as total, SUM(price) as total_sales 
                     FROM memberships 
                     WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 5 YEAR)
                     GROUP BY YEAR(created_at)
                     ORDER BY date";
            break;
    }

    $stmt = $conn->query($query);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($results as $row) {
        $labels[] = $row['date'];
        $values[] = floatval($row['total_sales']);
    }

    echo json_encode([
        'labels' => $labels,
        'values' => $values
    ]);

} catch (PDOException $e) {
    error_log("Error al obtener datos de ventas: " . $e->getMessage());
    echo json_encode(['error' => 'Error al obtener datos']);
} 