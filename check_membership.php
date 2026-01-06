<?php
session_start();
require_once 'config/database.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Para modo desarrollo, permitir acceso sin autenticación
$isDevelopment = (strpos($_SERVER['HTTP_HOST'], 'localhost') !== false || 
                  strpos($_SERVER['HTTP_HOST'], '127.0.0.1') !== false ||
                  strpos($_SERVER['HTTP_HOST'], '.local') !== false);

if (!isset($_SESSION['user_id'])) {
    if ($isDevelopment) {
        // En modo desarrollo, simular que el usuario tiene membresía activa
        echo json_encode([
            'success' => true,
            'hasActiveMembership' => true,
            'membership' => [
                'id' => 1,
                'name' => 'Membresía de Desarrollo',
                'expiration_date' => date('Y-m-d H:i:s', strtotime('+1 year'))
            ],
            'development_mode' => true
        ]);
        exit;
    } else {
        echo json_encode([
            'success' => false,
            'hasActiveMembership' => false,
            'message' => 'No hay sesión activa'
        ]);
        exit;
    }
}

try {
    // Verificar que las tablas existan
    $tablesExist = true;
    $missingTables = [];
    
    $requiredTables = ['user_memberships', 'memberships'];
    foreach ($requiredTables as $table) {
        $stmt = $conn->prepare("SHOW TABLES LIKE ?");
        $stmt->execute([$table]);
        if ($stmt->rowCount() === 0) {
            $tablesExist = false;
            $missingTables[] = $table;
        }
    }
    
    if (!$tablesExist) {
        if ($isDevelopment) {
            // En modo desarrollo, simular membresía activa si faltan tablas
            echo json_encode([
                'success' => true,
                'hasActiveMembership' => true,
                'membership' => [
                    'id' => 1,
                    'name' => 'Membresía de Desarrollo (Tablas Faltantes)',
                    'expiration_date' => date('Y-m-d H:i:s', strtotime('+1 year'))
                ],
                'development_mode' => true,
                'missing_tables' => $missingTables
            ]);
            exit;
        } else {
            throw new Exception('Faltan tablas de base de datos: ' . implode(', ', $missingTables));
        }
    }
    
    // Consultar la membresía activa del usuario - intentar ambas estructuras
    $membership = null;
    
    // Intentar con la estructura nueva (con tabla memberships)
    try {
        $stmt = $conn->prepare("
            SELECT um.*, m.name as membership_name
            FROM user_memberships um
            LEFT JOIN memberships m ON um.membership_id = m.id
            WHERE um.user_id = ? 
            AND um.status = 'active' 
            AND um.end_date > CURRENT_TIMESTAMP
            ORDER BY um.end_date DESC
            LIMIT 1
        ");
        
        $stmt->execute([$_SESSION['user_id']]);
        $membership = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error con estructura nueva: " . $e->getMessage());
    }
    
    // Si no encontró con la estructura nueva, intentar con la estructura antigua
    if (!$membership) {
        try {
            $stmt = $conn->prepare("
                SELECT um.*, um.membership_type as membership_name
                FROM user_memberships um
                WHERE um.user_id = ? 
                AND um.status = 'active' 
                AND um.end_date > CURRENT_TIMESTAMP
                ORDER BY um.end_date DESC
                LIMIT 1
            ");
            
            $stmt->execute([$_SESSION['user_id']]);
            $membership = $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error con estructura antigua: " . $e->getMessage());
        }
    }

    // Para depuración
    error_log("User ID: " . $_SESSION['user_id']);
    error_log("Development mode: " . ($isDevelopment ? 'true' : 'false'));
    error_log("Membership query result: " . print_r($membership, true));

    if ($membership) {
        echo json_encode([
            'success' => true,
            'hasActiveMembership' => true,
            'membership' => [
                'id' => $membership['id'],
                'name' => $membership['membership_name'] ?? 'Membresía Activa',
                'expiration_date' => $membership['end_date']
            ],
            'development_mode' => $isDevelopment
        ]);
    } else {
        if ($isDevelopment) {
            // En modo desarrollo, crear una membresía temporal si no existe
            echo json_encode([
                'success' => true,
                'hasActiveMembership' => true,
                'membership' => [
                    'id' => 0,
                    'name' => 'Membresía de Desarrollo (Temporal)',
                    'expiration_date' => date('Y-m-d H:i:s', strtotime('+1 year'))
                ],
                'development_mode' => true,
                'temporary_membership' => true
            ]);
        } else {
            echo json_encode([
                'success' => true,
                'hasActiveMembership' => false,
                'message' => 'No tienes una membresía activa',
                'show_membership_modal' => true
            ]);
        }
    }
} catch (PDOException $e) {
    error_log("Error al verificar membresía: " . $e->getMessage());
    
    if ($isDevelopment) {
        // En modo desarrollo, simular membresía activa incluso con errores
        echo json_encode([
            'success' => true,
            'hasActiveMembership' => true,
            'membership' => [
                'id' => 1,
                'name' => 'Membresía de Desarrollo (Error DB)',
                'expiration_date' => date('Y-m-d H:i:s', strtotime('+1 year'))
            ],
            'development_mode' => true,
            'db_error' => $e->getMessage()
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'hasActiveMembership' => false,
            'message' => 'Error al verificar la membresía: ' . $e->getMessage()
        ]);
    }
} 