<?php
session_start();
require_once 'config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $password2 = $_POST['password2'];
    $discount_code = 'WELCOME20'; // Código de descuento fijo

    // Validaciones
    if (empty($name) || empty($email) || empty($password) || empty($password2)) {
        $_SESSION['error'] = "Todos los campos son obligatorios.";
        header("Location: index.php");
        exit;
    }

    if ($password !== $password2) {
        $_SESSION['error'] = "Las contraseñas no coinciden.";
        header("Location: index.php");
        exit;
    }

    if (strlen($password) < 6) {
        $_SESSION['error'] = "La contraseña debe tener al menos 6 caracteres.";
        header("Location: index.php");
        exit;
    }

    try {
        // Verificar si el email ya existe
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $_SESSION['error'] = "Este correo electrónico ya está registrado.";
            header("Location: index.php");
            exit;
        }

        // Hash de la contraseña
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        // Insertar el nuevo usuario
        $stmt = $conn->prepare("
            INSERT INTO users (name, email, password, discount_code, discount_percentage, created_at) 
            VALUES (?, ?, ?, ?, 20, CURRENT_TIMESTAMP)
        ");
        
        $stmt->execute([$name, $email, $hashed_password, $discount_code]);

        // Obtener el ID del usuario recién creado
        $user_id = $conn->lastInsertId();

        // Iniciar sesión automáticamente
        $_SESSION['user_id'] = $user_id;
        $_SESSION['user_name'] = $name;
        $_SESSION['discount_code'] = $discount_code;
        $_SESSION['discount_percentage'] = 20;

        // Mensaje de éxito
        $_SESSION['success'] = "¡Registro exitoso! Tu código de descuento del 20% es: " . $discount_code;
        
        // Redirigir al usuario
        header("Location: shop.php");
        exit;

    } catch (PDOException $e) {
        error_log("Error en register_with_discount.php: " . $e->getMessage());
        $_SESSION['error'] = "Error al registrar el usuario. Por favor, intenta de nuevo.";
        header("Location: index.php");
        exit;
    }
} else {
    header("Location: index.php");
    exit;
} 