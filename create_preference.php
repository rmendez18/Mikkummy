<?php
require_once 'config/database.php';
require_once 'check_session.php';

// Verificar si el usuario está autenticado
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'No autorizado']);
    exit;
}

// Obtener el contenido JSON del cuerpo de la solicitud
$json = file_get_contents('php://input');
$data = json_decode($json, true);

if (!$data) {
    http_response_code(400);
    echo json_encode(['error' => 'Datos inválidos']);
    exit;
}

try {
    // Configurar Mercado Pago
    require_once 'vendor/autoload.php';
    MercadoPago\SDK::setAccessToken('YOUR_ACCESS_TOKEN');

    // Crear la preferencia de pago
    $preference = new MercadoPago\Preference();

    // Configurar los items
    $preference->items = $data['items'];

    // Configurar el pagador
    $preference->payer = $data['payer'];

    // Configurar los métodos de pago
    $preference->payment_methods = $data['payment_methods'];

    // Configurar las URLs de retorno
    $preference->back_urls = $data['back_urls'];

    // Configurar el retorno automático
    $preference->auto_return = $data['auto_return'];

    // Guardar la preferencia
    $preference->save();

    // Devolver el ID de la preferencia
    echo json_encode(['id' => $preference->id]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Error al crear la preferencia de pago: ' . $e->getMessage()]);
}
?> 