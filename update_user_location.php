<?php
session_start();
require_once 'config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Usuario no autenticado']);
    exit;
}

$hasCoords = isset($_POST['latitude']) && isset($_POST['longitude']);
$enabledParam = isset($_POST['location_enabled']) ? $_POST['location_enabled'] : '1';
$locationEnabled = $enabledParam === '0' || $enabledParam === 0 ? 0 : 1;

try {
    $user_id = $_SESSION['user_id'];
    $latitude = $hasCoords ? floatval($_POST['latitude']) : 0.0;
    $longitude = $hasCoords ? floatval($_POST['longitude']) : 0.0;

    $stmt = $conn->prepare("SELECT id FROM user_locations WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $exists = $stmt->fetch();

    if ($exists) {
        $stmt = $conn->prepare("
            UPDATE user_locations 
            SET latitude = ?, longitude = ?, location_enabled = ?, last_updated = CURRENT_TIMESTAMP 
            WHERE user_id = ?
        ");
        $stmt->execute([$latitude, $longitude, $locationEnabled, $user_id]);
    } else {
        $stmt = $conn->prepare("
            INSERT INTO user_locations (user_id, latitude, longitude, location_enabled) 
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([$user_id, $latitude, $longitude, $locationEnabled]);
    }

    echo json_encode(['success' => true, 'message' => 'Ubicación actualizada correctamente']);

} catch (PDOException $e) {
    error_log('Error al actualizar ubicación: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error al actualizar la ubicación']);
}
