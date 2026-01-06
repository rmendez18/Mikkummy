<?php
session_start();
require_once 'config/database.php';

// Verificar si el usuario está autenticado
if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Usuario no autenticado'
    ]);
    exit;
}

try {
    // Obtener las coordenadas del usuario si se proporcionan
    $userLat = null;
    $userLng = null;
    $radio = null;
    $radios_permitidos = [5, 10, 20, 50];
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $data = json_decode(file_get_contents('php://input'), true);
        if (isset($data['latitude']) && isset($data['longitude'])) {
            $userLat = $data['latitude'];
            $userLng = $data['longitude'];
        }
        if (isset($data['radio']) && in_array((int)$data['radio'], $radios_permitidos)) {
            $radio = (int)$data['radio'];
        }
    }

    // Consulta base para obtener las sucursales
    $query = "SELECT * FROM sucursales WHERE status = 'active'";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $sucursales = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Si tenemos las coordenadas del usuario, calcular las distancias
    if ($userLat !== null && $userLng !== null) {
        foreach ($sucursales as &$sucursal) {
            $sucursal['distancia'] = calcularDistancia(
                $userLat,
                $userLng,
                $sucursal['latitude'],
                $sucursal['longitude']
            );
        }
        // Ordenar por distancia
        usort($sucursales, function($a, $b) {
            return $a['distancia'] <=> $b['distancia'];
        });
        // Filtrar por radio si se especificó
        if ($radio !== null) {
            $sucursales = array_filter($sucursales, function($sucursal) use ($radio) {
                return isset($sucursal['distancia']) && $sucursal['distancia'] <= $radio;
            });
            // Reindexar
            $sucursales = array_values($sucursales);
        }
    }

    echo json_encode([
        'success' => true,
        'sucursales' => $sucursales,
        'radio_usado' => $radio
    ]);

} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error al obtener las sucursales: ' . $e->getMessage()
    ]);
}

// Función para calcular la distancia entre dos puntos usando la fórmula de Haversine
function calcularDistancia($lat1, $lon1, $lat2, $lon2) {
    $radio = 6371; // Radio de la Tierra en kilómetros

    $lat1 = deg2rad($lat1);
    $lon1 = deg2rad($lon1);
    $lat2 = deg2rad($lat2);
    $lon2 = deg2rad($lon2);

    $dlat = $lat2 - $lat1;
    $dlon = $lon2 - $lon1;

    $a = sin($dlat/2) * sin($dlat/2) + cos($lat1) * cos($lat2) * sin($dlon/2) * sin($dlon/2);
    $c = 2 * atan2(sqrt($a), sqrt(1-$a));
    $distancia = $radio * $c;

    return $distancia;
} 