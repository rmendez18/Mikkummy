<?php
session_start();

// Función para verificar si el usuario está logueado
function isUserLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Función para agregar producto al carrito
function addToCart($product) {
    if (!isUserLoggedIn()) {
        return [
            'success' => false,
            'message' => 'Por favor inicia sesión para agregar productos al carrito',
            'redirect' => 'login.php'
        ];
    }

    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }

    // Verificar si el producto ya está en el carrito
    $productExists = false;
    foreach ($_SESSION['cart'] as &$item) {
        if ($item['id'] == $product['id']) {
            $item['quantity']++;
            $productExists = true;
            break;
        }
    }

    // Si el producto no existe, agregarlo
    if (!$productExists) {
        $product['quantity'] = 1;
        $_SESSION['cart'][] = $product;
    }

    return [
        'success' => true,
        'message' => 'Producto agregado al carrito',
        'cartCount' => count($_SESSION['cart'])
    ];
}

// Función para obtener el conteo del carrito
function getCartCount() {
    if (!isset($_SESSION['cart'])) {
        return 0;
    }
    return count($_SESSION['cart']);
}

// Función para actualizar el carrito
function updateCart($productId, $quantity) {
    if (!isset($_SESSION['cart'])) {
        return false;
    }

    foreach ($_SESSION['cart'] as $key => $item) {
        if ($item['id'] == $productId) {
            if ($quantity <= 0) {
                unset($_SESSION['cart'][$key]);
            } else {
                $_SESSION['cart'][$key]['quantity'] = $quantity;
            }
            return true;
        }
    }
    return false;
}

// Función para eliminar producto del carrito
function removeFromCart($productId) {
    if (!isset($_SESSION['cart'])) {
        return false;
    }

    foreach ($_SESSION['cart'] as $key => $item) {
        if ($item['id'] == $productId) {
            unset($_SESSION['cart'][$key]);
            $_SESSION['cart'] = array_values($_SESSION['cart']); // Reindexar array
            return true;
        }
    }
    return false;
}

// Función para obtener el total del carrito
function getCartTotal() {
    if (!isset($_SESSION['cart'])) {
        return 0;
    }

    $total = 0;
    foreach ($_SESSION['cart'] as $item) {
        $total += $item['price'] * $item['quantity'];
    }
    return $total;
}
?> 