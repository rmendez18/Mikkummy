<?php
require_once 'config/database.php';
require_once 'config/paths.php';

header('Content-Type: application/json');

try {
    $where_conditions = ['active = 1'];
    $params = [];

    // Filtrar por categorías
    if (!empty($_POST['categories'])) {
        $category_ids = array_map('intval', $_POST['categories']);
        $placeholders = str_repeat('?,', count($category_ids) - 1) . '?';
        $where_conditions[] = "category_id IN ($placeholders)";
        $params = array_merge($params, $category_ids);
    }

    // Filtrar por precio mínimo
    if (!empty($_POST['min_price'])) {
        $where_conditions[] = "price >= ?";
        $params[] = floatval($_POST['min_price']);
    }

    // Filtrar por precio máximo
    if (!empty($_POST['max_price'])) {
        $where_conditions[] = "price <= ?";
        $params[] = floatval($_POST['max_price']);
    }

    // Construir la consulta SQL
    $sql = "SELECT * FROM products WHERE " . implode(' AND ', $where_conditions) . " ORDER BY created_at DESC";
    
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // No procesar las rutas de las imágenes aquí, dejarlo para el frontend
    echo json_encode([
        'success' => true,
        'products' => $products,
        'base_url' => get_base_url() // Enviar la URL base al frontend
    ]);

} catch(PDOException $e) {
    error_log("Error al filtrar productos: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'error' => 'Error al obtener los productos'
    ]);
}
?> 