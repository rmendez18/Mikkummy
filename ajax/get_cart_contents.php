<?php
define('CART_SHARED_SILENT', true);
require_once '../includes/cart_shared.php';

header('Content-Type: application/json');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

try {
    $items = getCartContents();
    $total = getCartTotal();
    $calculation_details = getCartCalculationDetails();

    echo json_encode([
        'success' => true,
        'items' => $items,
        'total' => $total,
        'subtotal_sin_iva' => $calculation_details['subtotal_sin_iva'],
        'iva' => $calculation_details['iva'],
        'iva_rate' => $calculation_details['iva_rate'],
        'subtotal' => $calculation_details['subtotal'],
        'shipping' => $calculation_details['shipping'],
        'final_total' => $calculation_details['total'],
        'has_physical_products' => $calculation_details['has_physical_products']
    ]);
} catch (Exception $e) {
    error_log("Error en get_cart_contents.php: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
        'items' => [],
        'total' => 0,
        'subtotal_sin_iva' => 0,
        'iva' => 0,
        'subtotal' => 0,
        'shipping' => 0,
        'final_total' => 0,
        'has_physical_products' => false
    ]);
}
?> 
