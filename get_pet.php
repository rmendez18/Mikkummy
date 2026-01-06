<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    die(json_encode(['error' => 'No autorizado']));
}

if (!isset($_GET['id'])) {
    die(json_encode(['error' => 'ID no proporcionado']));
}

$pet_id = $_GET['id'];
$user_id = $_SESSION['user_id'];

try {
    $stmt = $conn->prepare("SELECT * FROM pets WHERE id = ? AND user_id = ?");
    $stmt->execute([$pet_id, $user_id]);
    $pet = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($pet) {
        echo json_encode($pet);
    } else {
        echo json_encode(['error' => 'Mascota no encontrada']);
    }
} catch(PDOException $e) {
    echo json_encode(['error' => 'Error en la base de datos']);
}
?> 