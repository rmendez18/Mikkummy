<?php
session_start();
require_once 'config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit;
}

// Obtener datos de la solicitud
$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['type']) || !isset($data['vet_id'])) {
    echo json_encode(['success' => false, 'message' => 'Datos inválidos']);
    exit;
}

try {
    // Verificar que el veterinario existe y está activo
    $stmt = $conn->prepare("SELECT v.*, u.fullname FROM veterinarians v 
                           JOIN users u ON v.user_id = u.id 
                           WHERE v.id = ? AND v.status = 1");
    $stmt->execute([$data['vet_id']]);
    $veterinarian = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$veterinarian) {
        echo json_encode(['success' => false, 'message' => 'Veterinario no encontrado']);
        exit;
    }

    // Manejar diferentes tipos de señales
    switch ($data['type']) {
        case 'offer':
            // Guardar la oferta en la base de datos
            $stmt = $conn->prepare("INSERT INTO video_calls (user_id, vet_id, offer, status) 
                                  VALUES (?, ?, ?, 'pending')");
            $stmt->execute([
                $_SESSION['user_id'],
                $data['vet_id'],
                json_encode($data['offer'])
            ]);
            
            // Notificar al veterinario (aquí podrías implementar notificaciones push)
            echo json_encode([
                'success' => true,
                'message' => 'Oferta enviada al veterinario'
            ]);
            break;

        case 'answer':
            // Actualizar la llamada con la respuesta
            $stmt = $conn->prepare("UPDATE video_calls 
                                  SET answer = ?, status = 'active' 
                                  WHERE user_id = ? AND vet_id = ? 
                                  AND status = 'pending'");
            $stmt->execute([
                json_encode($data['answer']),
                $_SESSION['user_id'],
                $data['vet_id']
            ]);
            
            echo json_encode([
                'success' => true,
                'message' => 'Respuesta procesada'
            ]);
            break;

        case 'ice-candidate':
            // Guardar el candidato ICE
            $stmt = $conn->prepare("INSERT INTO ice_candidates (call_id, candidate) 
                                  SELECT id, ? FROM video_calls 
                                  WHERE user_id = ? AND vet_id = ? 
                                  AND status = 'active'");
            $stmt->execute([
                json_encode($data['candidate']),
                $_SESSION['user_id'],
                $data['vet_id']
            ]);
            
            echo json_encode([
                'success' => true,
                'message' => 'Candidato ICE guardado'
            ]);
            break;

        default:
            echo json_encode([
                'success' => false,
                'message' => 'Tipo de señal no reconocido'
            ]);
    }
} catch (PDOException $e) {
    error_log("Error en handle_video_call.php: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Error al procesar la solicitud'
    ]);
} 