<?php
// Asegurar que no haya salida antes de los headers
ob_start();

// Iniciar sesión
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Configurar headers
header('Content-Type: application/json');
header('Cache-Control: no-cache, must-revalidate');

// Incluir la conexión a la base de datos
try {
    require_once '../config/database.php';
} catch (Exception $e) {
    error_log("Error al conectar a la base de datos: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Error de conexión a la base de datos: ' . $e->getMessage()
    ]);
    exit;
}

// Función para enviar respuesta JSON
function sendJsonResponse($success, $message = '', $data = []) {
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data' => $data
    ]);
    exit;
}

// Verificar método de solicitud
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJsonResponse(false, 'Método no permitido');
}

// Verificar si el usuario está autenticado
if (!isset($_SESSION['user_id'])) {
    sendJsonResponse(false, 'Debes iniciar sesión para usar el carrito');
}

$user_id = $_SESSION['user_id'];

// Obtener acción
$action = $_POST['action'] ?? '';

// Sanitizar la acción
$action = trim(strip_tags($action));

// Manejar acciones
switch ($action) {
    case 'getCart':
        try {
            $stmt = $conn->prepare("
                SELECT c.id, c.quantity, p.id as product_id, p.name, p.price, p.discount, p.image_url, p.description
                FROM cart c
                JOIN products p ON c.product_id = p.id
                WHERE c.user_id = ?
            ");
            $stmt->execute([$user_id]);
            $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $total = 0.0;
            foreach ($items as $item) {
                $price = (float)($item['price'] ?? 0);
                $discount = (float)($item['discount'] ?? 0);
                $quantity = (int)($item['quantity'] ?? 1);
                $final_price = $price * (1 - ($discount / 100));
                $total += $final_price * $quantity;
            }

            $stmt = $conn->prepare("SELECT COUNT(*) as count FROM cart WHERE user_id = ?");
            $stmt->execute([$user_id]);
            $countRow = $stmt->fetch(PDO::FETCH_ASSOC);
            $count = isset($countRow['count']) ? (int)$countRow['count'] : 0;

            sendJsonResponse(true, '', [
                'count' => $count,
                'items' => $items,
                'total' => round($total, 2)
            ]);
        } catch (Exception $e) {
            error_log("Error al obtener carrito: " . $e->getMessage());
            sendJsonResponse(false, 'Error al obtener el carrito: ' . $e->getMessage());
        }
        break;

    case 'remove':
        $productId = isset($_POST['productId']) ? intval($_POST['productId']) : 0;

        if (!$productId) {
            sendJsonResponse(false, 'ID de producto no válido');
        }

        try {
            $stmt = $conn->prepare("DELETE FROM cart WHERE user_id = ? AND product_id = ?");
            $stmt->execute([$user_id, $productId]);
            
            if ($stmt->rowCount() > 0) {
                // Obtener el nuevo conteo
                $stmt = $conn->prepare("SELECT COUNT(*) as count FROM cart WHERE user_id = ?");
                $stmt->execute([$user_id]);
                $count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
                
                sendJsonResponse(true, 'Producto eliminado del carrito', ['count' => $count]);
            } else {
                sendJsonResponse(false, 'Producto no encontrado en el carrito');
            }
        } catch (Exception $e) {
            error_log("Error al eliminar del carrito: " . $e->getMessage());
            sendJsonResponse(false, 'Error al eliminar el producto del carrito: ' . $e->getMessage());
        }
        break;

    case 'clear':
        try {
            $stmt = $conn->prepare("DELETE FROM cart WHERE user_id = ?");
            $stmt->execute([$user_id]);
            
            sendJsonResponse(true, 'Carrito limpiado exitosamente');
        } catch (Exception $e) {
            error_log("Error al limpiar el carrito: " . $e->getMessage());
            sendJsonResponse(false, 'Error al limpiar el carrito: ' . $e->getMessage());
        }
        break;

    default:
        sendJsonResponse(false, 'Acción no válida');
} 
