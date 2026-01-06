<?php
session_start();
require_once 'config/database.php';
header('Content-Type: application/json');

try {
    // Verificar si el usuario está autenticado
    if (!isset($_SESSION['user_id'])) {
        throw new Exception('Debes iniciar sesión para actualizar el carrito');
    }

    // Verificar si se recibieron los datos necesarios
    if (!isset($_POST['product_id']) || !is_numeric($_POST['product_id']) || 
        !isset($_POST['quantity']) || !is_numeric($_POST['quantity'])) {
        throw new Exception('Datos inválidos');
    }

    $product_id = intval($_POST['product_id']);
    $quantity = intval($_POST['quantity']);
    $user_id = $_SESSION['user_id'];

    // Verificar si el producto existe en el carrito
    $stmt = $conn->prepare("SELECT id FROM cart WHERE user_id = :user_id AND product_id = :product_id");
    $stmt->bindParam(':user_id', $user_id);
    $stmt->bindParam(':product_id', $product_id);
    $stmt->execute();

    if ($stmt->rowCount() === 0) {
        throw new Exception('El producto no está en el carrito');
    }

    // Actualizar la cantidad
    $stmt = $conn->prepare("UPDATE cart SET quantity = :quantity WHERE user_id = :user_id AND product_id = :product_id");
    $stmt->bindParam(':quantity', $quantity);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->bindParam(':product_id', $product_id);

    if ($stmt->execute()) {
        // Obtener el total de items en el carrito
        $stmt = $conn->prepare("SELECT COUNT(*) as total FROM cart WHERE user_id = :user_id");
        $stmt->bindParam(':user_id', $user_id);
        $stmt->execute();
        $total_items = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

        echo json_encode([
            'success' => true,
            'message' => 'Cantidad actualizada correctamente',
            'total_items' => $total_items
        ]);
    } else {
        throw new Exception('Error al actualizar la cantidad');
    }

} catch (PDOException $e) {
    error_log("Error de base de datos en update_cart.php: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error de base de datos: ' . $e->getMessage()
    ]);
} catch (Exception $e) {
    error_log("Error en update_cart.php: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
} 