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
                SELECT c.id as cart_id, c.quantity, c.item_type,
                       p.id as product_id, p.name, p.price, p.discount, p.image_url, p.description,
                       m.id as membership_id, m.name as membership_name, m.price as membership_price,
                       m.description as membership_description, m.duration_days
                FROM cart c
                LEFT JOIN products p ON c.product_id = p.id AND c.item_type = 'product'
                LEFT JOIN memberships m ON c.product_id = m.id AND c.item_type = 'membership'
                WHERE c.user_id = ?
                ORDER BY c.created_at DESC
            ");
            $stmt->execute([$user_id]);
            $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $cart_items = [];
            $total = 0.0;
            foreach ($items as $item) {
                if ($item['item_type'] === 'product' && $item['product_id']) {
                    $price = (float)($item['price'] ?? 0);
                    $discount = (float)($item['discount'] ?? 0);
                    $quantity = (int)($item['quantity'] ?? 1);
                    $final_price = $price * (1 - ($discount / 100));
                    $total += $final_price * $quantity;
                    $cart_items[] = [
                        'id' => $item['product_id'],
                        'name' => $item['name'],
                        'price' => $item['price'],
                        'discount' => $item['discount'],
                        'image_url' => $item['image_url'],
                        'description' => $item['description'],
                        'quantity' => $item['quantity'],
                        'type' => 'product',
                        'cart_id' => $item['cart_id']
                    ];
                } elseif ($item['item_type'] === 'membership' && $item['membership_id']) {
                    $price = (float)($item['membership_price'] ?? 0);
                    $quantity = (int)($item['quantity'] ?? 1);
                    $total += $price * $quantity;
                    $cart_items[] = [
                        'id' => $item['membership_id'],
                        'name' => $item['membership_name'],
                        'price' => $item['membership_price'],
                        'description' => $item['membership_description'],
                        'duration_days' => $item['duration_days'],
                        'quantity' => $item['quantity'],
                        'type' => 'membership',
                        'cart_id' => $item['cart_id']
                    ];
                }
            }

            $stmt = $conn->prepare("SELECT COUNT(*) as count FROM cart WHERE user_id = ?");
            $stmt->execute([$user_id]);
            $countRow = $stmt->fetch(PDO::FETCH_ASSOC);
            $count = isset($countRow['count']) ? (int)$countRow['count'] : 0;

            sendJsonResponse(true, '', [
                'count' => $count,
                'items' => $cart_items,
                'total' => round($total, 2)
            ]);
        } catch (Exception $e) {
            error_log("Error al obtener carrito: " . $e->getMessage());
            sendJsonResponse(false, 'Error al obtener el carrito: ' . $e->getMessage());
        }
        break;

    case 'addToCart':
        $product_id = $_POST['product_id'] ?? 0;
        $quantity = $_POST['quantity'] ?? 1;

        if (!$product_id || $quantity < 1) {
            sendJsonResponse(false, 'ID de producto o cantidad no válidos');
        }

        try {
            // Verificar si el producto existe
            $stmt = $conn->prepare("SELECT id FROM products WHERE id = ? AND status = 'active'");
            $stmt->execute([$product_id]);
            if (!$stmt->fetch()) {
                sendJsonResponse(false, 'El producto no existe o no está disponible');
            }

            // Verificar si el producto ya está en el carrito (solo tipo producto)
            $stmt = $conn->prepare("SELECT id, quantity FROM cart WHERE user_id = ? AND product_id = ? AND item_type = 'product'");
            $stmt->execute([$user_id, $product_id]);
            $existing = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($existing) {
                // Actualizar cantidad
                $new_quantity = $existing['quantity'] + $quantity;
                $stmt = $conn->prepare("UPDATE cart SET quantity = ? WHERE id = ?");
                $stmt->execute([$new_quantity, $existing['id']]);
            } else {
                // Insertar nuevo item con tipo producto
                $stmt = $conn->prepare("INSERT INTO cart (user_id, product_id, quantity, item_type) VALUES (?, ?, ?, 'product')");
                $stmt->execute([$user_id, $product_id, $quantity]);
            }

            sendJsonResponse(true, 'Producto agregado al carrito');
        } catch (Exception $e) {
            error_log("Error al agregar al carrito: " . $e->getMessage());
            sendJsonResponse(false, 'Error al agregar el producto al carrito: ' . $e->getMessage());
        }
        break;

    case 'updateQuantity':
        $product_id = $_POST['product_id'] ?? 0;
        $quantity = $_POST['quantity'] ?? 1;

        if (!$product_id) {
            sendJsonResponse(false, 'ID de producto no válido');
        }

        try {
            // Obtener la cantidad actual (solo tipo producto)
            $stmt = $conn->prepare("SELECT id, quantity FROM cart WHERE user_id = ? AND product_id = ? AND item_type = 'product'");
            $stmt->execute([$user_id, $product_id]);
            $item = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$item) {
                sendJsonResponse(false, 'Producto no encontrado en el carrito');
            }

            if ($quantity > 0) {
                // Actualizar cantidad
                $stmt = $conn->prepare("UPDATE cart SET quantity = ? WHERE id = ?");
                $stmt->execute([$quantity, $item['id']]);
            } else {
                // Eliminar producto si la cantidad es 0 o menor
                $stmt = $conn->prepare("DELETE FROM cart WHERE id = ?");
                $stmt->execute([$item['id']]);
            }

            sendJsonResponse(true, 'Cantidad actualizada');
        } catch (Exception $e) {
            error_log("Error al actualizar cantidad: " . $e->getMessage());
            sendJsonResponse(false, 'Error al actualizar la cantidad: ' . $e->getMessage());
        }
        break;

    case 'removeFromCart':
        $product_id = $_POST['product_id'] ?? 0;

        if (!$product_id) {
            sendJsonResponse(false, 'ID de producto no válido');
        }

        try {
            // Eliminar solo items de tipo producto para este endpoint
            $stmt = $conn->prepare("DELETE FROM cart WHERE user_id = ? AND product_id = ? AND item_type = 'product'");
            $stmt->execute([$user_id, $product_id]);
            
            if ($stmt->rowCount() > 0) {
                sendJsonResponse(true, 'Producto eliminado del carrito');
            } else {
                sendJsonResponse(false, 'Producto no encontrado en el carrito');
            }
        } catch (Exception $e) {
            error_log("Error al eliminar del carrito: " . $e->getMessage());
            sendJsonResponse(false, 'Error al eliminar el producto del carrito: ' . $e->getMessage());
        }
        break;

    case 'remove':
        $cart_id = $_POST['cart_id'] ?? 0;

        if (!$cart_id) {
            sendJsonResponse(false, 'ID de carrito no válido');
        }

        try {
            // Verificar que el item pertenece al usuario
            $stmt = $conn->prepare("SELECT id FROM cart WHERE id = ? AND user_id = ?");
            $stmt->execute([$cart_id, $user_id]);
            
            if (!$stmt->fetch()) {
                sendJsonResponse(false, 'Item no encontrado en el carrito');
            }
            
            // Eliminar el item
            $stmt = $conn->prepare("DELETE FROM cart WHERE id = ? AND user_id = ?");
            $stmt->execute([$cart_id, $user_id]);
            
            if ($stmt->rowCount() > 0) {
                sendJsonResponse(true, 'Item eliminado del carrito');
            } else {
                sendJsonResponse(false, 'No se pudo eliminar el item');
            }
        } catch (Exception $e) {
            error_log("Error al eliminar del carrito: " . $e->getMessage());
            sendJsonResponse(false, 'Error al eliminar el item del carrito: ' . $e->getMessage());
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
