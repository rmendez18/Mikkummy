<?php
session_start();
require_once 'config/database.php';
header('Content-Type: application/json');

// Verificar si el usuario está autenticado
if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Debes iniciar sesión para agregar membresías al carrito'
    ]);
    exit;
}

// Verificar si se recibieron los datos necesarios
if (!isset($_POST['membership_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Faltan datos requeridos'
    ]);
    exit;
}

try {
    $membership_id = intval($_POST['membership_id']);
    $user_id = $_SESSION['user_id'];

    // Verificar si la membresía existe
    $stmt = $conn->prepare("SELECT * FROM memberships WHERE id = ?");
    $stmt->execute([$membership_id]);
    $membership = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$membership) {
        throw new Exception('La membresía no existe');
    }

    // Verificar si la membresía ya está en el carrito
    $stmt = $conn->prepare("SELECT id, quantity FROM cart WHERE user_id = ? AND product_id = ? AND item_type = 'membership'");
    $stmt->execute([$user_id, $membership_id]);
    $existing_item = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($existing_item) {
        // Actualizar la cantidad si la membresía ya está en el carrito
        $new_quantity = $existing_item['quantity'] + 1;
        $stmt = $conn->prepare("UPDATE cart SET quantity = ? WHERE id = ?");
        $stmt->execute([$new_quantity, $existing_item['id']]);
    } else {
        // Insertar nueva membresía en el carrito
        $stmt = $conn->prepare("INSERT INTO cart (user_id, product_id, quantity, item_type) VALUES (?, ?, 1, 'membership')");
        $stmt->execute([$user_id, $membership_id]);
    }

    // Obtener el total de items en el carrito
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM cart WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $total_items = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

    echo json_encode([
        'success' => true,
        'message' => 'Membresía agregada al carrito exitosamente',
        'total_items' => $total_items,
        'membership' => [
            'id' => $membership['id'],
            'name' => $membership['name'],
            'price' => $membership['price'],
            'duration_days' => $membership['duration_days']
        ]
    ]);

} catch (Exception $e) {
    error_log("Error en add_membership_to_cart.php: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Error al agregar la membresía al carrito: ' . $e->getMessage()
    ]);
}
?>
