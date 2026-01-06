<?php
session_start();
require_once 'config/database.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Para modo desarrollo, reducir errores de display
$isDevelopment = (strpos($_SERVER['HTTP_HOST'], 'localhost') !== false || 
                  strpos($_SERVER['HTTP_HOST'], '127.0.0.1') !== false ||
                  strpos($_SERVER['HTTP_HOST'], '.local') !== false);

if ($isDevelopment) {
    error_reporting(E_ALL);
    ini_set('display_errors', 0); // No mostrar errores en la respuesta JSON
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

try {
    // Verificar si la tabla veterinarians existe
    $stmt = $conn->prepare("SHOW TABLES LIKE 'veterinarians'");
    $stmt->execute();
    $veterinariansTableExists = $stmt->rowCount() > 0;
    
    $veterinarians = [];
    
    if ($veterinariansTableExists) {
        // Intentar con la estructura moderna
        try {
            $stmt = $conn->prepare("
                SELECT 
                    id,
                    name as fullname,
                    specialty,
                    status,
                    CASE 
                        WHEN status = 'available' THEN 'Disponible'
                        WHEN status = 'busy' THEN 'Ocupado'
                        ELSE 'No disponible'
                    END as status_text
                FROM veterinarians
                ORDER BY name ASC
            ");
            
            $stmt->execute();
            $veterinarians = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // En modo desarrollo, agregar estados variados
            if ($isDevelopment && !empty($veterinarians)) {
                for ($i = 0; $i < count($veterinarians); $i++) {
                    // Asignar estados diferentes para mostrar variedad
                    if ($i % 3 === 0) {
                        $veterinarians[$i]['status'] = 'available';
                        $veterinarians[$i]['status_text'] = 'Disponible';
                    } elseif ($i % 3 === 1) {
                        $veterinarians[$i]['status'] = 'busy';
                        $veterinarians[$i]['status_text'] = 'Ocupado';
                    } else {
                        $veterinarians[$i]['status'] = 'offline';
                        $veterinarians[$i]['status_text'] = 'No disponible';
                    }
                }
            }
        } catch (PDOException $e) {
            error_log("Error con estructura moderna de veterinarians: " . $e->getMessage());
            
            // Intentar con estructura alternativa
            try {
                $stmt = $conn->prepare("
                    SELECT 
                        id,
                        fullname,
                        specialty,
                        'available' as status,
                        'Disponible' as status_text
                    FROM veterinarians
                    WHERE active = 1 OR status = 1
                    ORDER BY fullname ASC
                ");
                
                $stmt->execute();
                $veterinarians = $stmt->fetchAll(PDO::FETCH_ASSOC);
            } catch (PDOException $e2) {
                error_log("Error con estructura alternativa de veterinarians: " . $e2->getMessage());
            }
        }
    }
    
    // Si no hay veterinarios reales, crear datos de prueba para desarrollo
    if (empty($veterinarians) && $isDevelopment) {
        $veterinarians = [
            [
                'id' => 1,
                'fullname' => 'Dr. Juan Pérez',
                'specialty' => 'Medicina General',
                'status' => 'available',
                'status_text' => 'Disponible'
            ],
            [
                'id' => 2,
                'fullname' => 'Dra. María González',
                'specialty' => 'Cirugía Veterinaria',
                'status' => 'busy',
                'status_text' => 'Ocupado'
            ],
            [
                'id' => 3,
                'fullname' => 'Dr. Carlos Rodríguez',
                'specialty' => 'Dermatología',
                'status' => 'available',
                'status_text' => 'Disponible'
            ],
            [
                'id' => 4,
                'fullname' => 'Dra. Ana Martínez',
                'specialty' => 'Cardiología',
                'status' => 'offline',
                'status_text' => 'No disponible'
            ],
            [
                'id' => 5,
                'fullname' => 'Dr. Luis Fernández',
                'specialty' => 'Neurología',
                'status' => 'available',
                'status_text' => 'Disponible'
            ]
        ];
        
        error_log("Usando veterinarios de prueba para desarrollo con diferentes estados");
    }

    // Procesar los datos para la respuesta
    $formattedVeterinarians = array_map(function($vet) {
        return [
            'id' => $vet['id'],
            'fullname' => $vet['fullname'] ?? $vet['name'] ?? 'Veterinario',
            'specialty' => $vet['specialty'] ?? 'Especialidad no especificada',
            'status' => $vet['status'] ?? 'available',
            'status_text' => $vet['status_text'] ?? 'Disponible',
            'avatar' => $vet['avatar'] ?? 'images/default-vet.jpg'
        ];
    }, $veterinarians);

    // Log para depuración
    error_log("Veterinarios encontrados: " . count($formattedVeterinarians));
    error_log("Development mode: " . ($isDevelopment ? 'true' : 'false'));
    error_log("Table exists: " . ($veterinariansTableExists ? 'true' : 'false'));

    echo json_encode([
        'success' => true,
        'veterinarians' => $formattedVeterinarians,
        'development_mode' => $isDevelopment,
        'table_exists' => $veterinariansTableExists,
        'count' => count($formattedVeterinarians)
    ]);

} catch (PDOException $e) {
    error_log("Error al obtener veterinarios: " . $e->getMessage());
    
    if ($isDevelopment) {
        // En modo desarrollo, devolver datos de prueba en caso de error
        echo json_encode([
            'success' => true,
            'veterinarians' => [
                [
                    'id' => 999,
                    'fullname' => 'Dr. Test (Error DB)',
                    'specialty' => 'Medicina de Emergencia',
                    'status' => 'available',
                    'status_text' => 'Disponible',
                    'avatar' => 'images/default-vet.jpg'
                ]
            ],
            'development_mode' => true,
            'error_fallback' => true,
            'db_error' => $e->getMessage()
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Error al obtener la lista de veterinarios. Por favor, intenta más tarde.',
            'error_code' => 'VET_LIST_ERROR'
        ]);
    }
} 