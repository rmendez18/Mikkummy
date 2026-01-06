<?php
session_start();

// Obtener el idioma seleccionado del cuerpo de la solicitud
$data = json_decode(file_get_contents('php://input'), true);
$lang = $data['lang'] ?? '';

// Validar el idioma
if (in_array($lang, ['es', 'en'])) {
    $_SESSION['lang'] = $lang;
    echo json_encode(['success' => true]);
} else {
    http_response_code(400);
    echo json_encode(['error' => 'Idioma no válido']);
} 