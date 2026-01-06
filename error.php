<?php
header('Content-Type: application/json');

$code = isset($_GET['code']) ? intval($_GET['code']) : 500;
$message = '';

switch ($code) {
    case 422:
        $message = 'Error de validación';
        break;
    case 500:
        $message = 'Error interno del servidor';
        break;
    default:
        $message = 'Error desconocido';
}

echo json_encode([
    'success' => false,
    'message' => $message,
    'code' => $code
]); 