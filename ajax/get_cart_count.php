<?php
// Iniciar sesión
session_start();

// Configurar headers
header('Content-Type: application/json');
header('Cache-Control: no-cache, must-revalidate');

// Inicializar carrito si no existe
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Obtener el conteo del carrito
$count = count($_SESSION['cart']);

// Enviar respuesta JSON
echo json_encode([
    'success' => true,
    'count' => $count
]);
exit;
?> 