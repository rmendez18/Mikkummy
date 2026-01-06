<?php
session_start();
header('Content-Type: application/json');

$_SESSION['cart'] = [];

$response = [
    'success' => true,
    'message' => 'Carrito limpiado correctamente'
];

echo json_encode($response);
?> 