<?php
session_start();
require_once '../config/database.php';

// Verificar si el usuario está logueado y es admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_role']) || $_SESSION['user_role'] != 1) {
    error_log("Error de autorización: user_id=" . ($_SESSION['user_id'] ?? 'no definido') . 
              ", user_role=" . ($_SESSION['user_role'] ?? 'no definido'));
    header('HTTP/1.1 403 Forbidden');
    echo json_encode([
        'success' => false, 
        'message' => 'No autorizado. Por favor, inicie sesión como administrador.'
    ]);
    exit;
}

try {
    // Verificar si las columnas existen
    $checkColumns = $conn->query("SHOW COLUMNS FROM users LIKE 'latitude'");
    if ($checkColumns->rowCount() == 0) {
        // Agregar las columnas si no existen
        $conn->exec("ALTER TABLE users ADD COLUMN latitude DECIMAL(10,8) DEFAULT NULL, ADD COLUMN longitude DECIMAL(11,8) DEFAULT NULL");
        // Agregar índices para mejorar el rendimiento
        $conn->exec("CREATE INDEX idx_user_location ON users (latitude, longitude)");
        $conn->exec("CREATE INDEX idx_user_address ON users (address, city, country)");
    }

    // Verificar si existe la columna last_location_update
    $checkLastUpdate = $conn->query("SHOW COLUMNS FROM users LIKE 'last_location_update'");
    if ($checkLastUpdate->rowCount() == 0) {
        // Agregar la columna last_location_update si no existe
        $conn->exec("ALTER TABLE users ADD COLUMN last_location_update TIMESTAMP NULL DEFAULT NULL");
        // Agregar índice para la columna de actualización
        $conn->exec("CREATE INDEX idx_last_update ON users (last_location_update)");
    }

    // Obtener datos de ubicación de usuarios agrupados por ubicación con límite de tiempo
    $stmt = $conn->prepare("
        SELECT 
            u.id,
            u.address,
            u.city,
            u.country,
            COALESCE(u.latitude, 0) as latitude,
            COALESCE(u.longitude, 0) as longitude,
            COUNT(*) as total_users,
            MAX(COALESCE(u.last_location_update, NOW())) as last_update
        FROM users u
        WHERE u.rol = 2
        AND u.address IS NOT NULL
        AND u.city IS NOT NULL
        AND u.country IS NOT NULL
        AND (u.last_location_update IS NULL OR u.last_location_update > DATE_SUB(NOW(), INTERVAL 24 HOUR))
        GROUP BY u.address, u.city, u.country, u.latitude, u.longitude
        HAVING COUNT(*) > 0
        LIMIT 1000
    ");
    
    $stmt->execute();
    $locations = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Procesar solo las ubicaciones que necesitan actualización
    $locationsToUpdate = [];
    foreach ($locations as &$location) {
        if ($location['latitude'] == 0 || $location['longitude'] == 0 || 
            (strtotime($location['last_update']) < strtotime('-24 hours'))) {
            $locationsToUpdate[] = $location;
        }
    }
    
    // Actualizar coordenadas en lotes de 10
    if (!empty($locationsToUpdate)) {
        $batchSize = 10;
        $batches = array_chunk($locationsToUpdate, $batchSize);
        
        foreach ($batches as $batch) {
            foreach ($batch as $location) {
                $address = urlencode($location['address'] . ', ' . $location['city'] . ', ' . $location['country']);
                $url = "https://nominatim.openstreetmap.org/search?format=json&q={$address}";
                
                $response = file_get_contents($url);
                $data = json_decode($response, true);
                
                if (!empty($data)) {
                    $updateStmt = $conn->prepare("
                        UPDATE users 
                        SET latitude = ?, 
                            longitude = ?,
                            last_location_update = NOW()
                        WHERE address = ? AND city = ? AND country = ?
                    ");
                    $updateStmt->execute([
                        $data[0]['lat'],
                        $data[0]['lon'],
                        $location['address'],
                        $location['city'],
                        $location['country']
                    ]);
                    
                    // Actualizar las coordenadas en el array de resultados
                    $location['latitude'] = $data[0]['lat'];
                    $location['longitude'] = $data[0]['lon'];
                }
                
                // Esperar 1 segundo entre cada solicitud para respetar los límites de la API
                sleep(1);
            }
        }
    }
    
    // Filtrar ubicaciones sin coordenadas válidas
    $locations = array_filter($locations, function($location) {
        return $location['latitude'] != 0 && $location['longitude'] != 0;
    });
    
    echo json_encode(['success' => true, 'data' => array_values($locations)]);
    
} catch (Exception $e) {
    error_log("Error en get_location_data.php: " . $e->getMessage());
    header('HTTP/1.1 500 Internal Server Error');
    echo json_encode([
        'success' => false,
        'message' => 'Error al obtener datos de ubicación: ' . $e->getMessage()
    ]);
} 