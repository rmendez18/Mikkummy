<?php
session_start();
require_once '../config/database.php';

// Verificar si el usuario está logueado y es administrador
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 1) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit;
}

// Verificar si se proporcionó un ID
if (!isset($_GET['id'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'ID no proporcionado']);
    exit;
}

try {
    // Obtener los detalles del post
    $stmt = $conn->prepare("
        SELECT p.*, u.name as author_name 
        FROM blog_posts p
        JOIN users u ON p.author_id = u.id
        WHERE p.id = ?
    ");
    $stmt->execute([$_GET['id']]);
    $post = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($post) {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'post' => $post
        ]);
    } else {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'message' => 'Post no encontrado'
        ]);
    }
} catch (PDOException $e) {
    error_log("Error al obtener post: " . $e->getMessage());
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'message' => 'Error al obtener el post'
    ]);
} 