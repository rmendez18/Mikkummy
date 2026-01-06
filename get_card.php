<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    die(json_encode(['error' => 'No autorizado']));
}

if (!isset($_GET['id'])) {
    die(json_encode(['error' => 'ID no proporcionado']));
}

$card_id = $_GET['id'];
$user_id = $_SESSION['user_id'];

try {
    $stmt = $conn->prepare("SELECT * FROM cards WHERE id = ? AND user_id = ?");
    $stmt->execute([$card_id, $user_id]);
    $card = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($card) {
        // Enmascarar el número de tarjeta
        $card['card_number'] = '**** **** **** ' . substr($card['card_number'], -4);
        echo json_encode($card);
    } else {
        echo json_encode(['error' => 'Tarjeta no encontrada']);
    }
} catch(PDOException $e) {
    echo json_encode(['error' => 'Error en la base de datos']);
}
?> 