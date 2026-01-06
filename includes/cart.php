<?php
session_start();

// Inicializar el carrito si no existe
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Función para agregar un producto al carrito
function addToCart($productId, $quantity = 1) {
    if (isset($_SESSION['cart'][$productId])) {
        $_SESSION['cart'][$productId] += $quantity;
    } else {
        $_SESSION['cart'][$productId] = $quantity;
    }
    return true;
}

// Función para actualizar la cantidad de un producto en el carrito
function updateCartQuantity($productId, $quantity) {
    if ($quantity > 0) {
        $_SESSION['cart'][$productId] = $quantity;
        return true;
    } else {
        unset($_SESSION['cart'][$productId]);
        return true;
    }
}

// Función para eliminar un producto del carrito
function removeFromCart($productId) {
    if (isset($_SESSION['cart'][$productId])) {
        unset($_SESSION['cart'][$productId]);
        return true;
    }
    return false;
}

// Función para obtener el contenido del carrito
function getCartContents() {
    return $_SESSION['cart'];
}

// Función para obtener el total de items en el carrito
function getCartItemCount() {
    return array_sum($_SESSION['cart']);
}

// Función para limpiar el carrito
function clearCart() {
    $_SESSION['cart'] = [];
    return true;
}
?> 