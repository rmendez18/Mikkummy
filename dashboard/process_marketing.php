<?php
session_start();
require_once '../config/database.php';

// Verificar si el usuario está logueado y es administrador
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 1) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit;
}

// Obtener el método de la solicitud
$method = $_SERVER['REQUEST_METHOD'];

// Procesar la solicitud según el método
switch ($method) {
    case 'POST':
        // Obtener los datos de la solicitud
        $data = json_decode(file_get_contents('php://input'), true);
        
        // Si es una solicitud de eliminación
        if (isset($data['action']) && $data['action'] === 'delete') {
            try {
                $stmt = $conn->prepare("DELETE FROM marketing_campaigns WHERE id = ?");
                $stmt->execute([$data['campaign_id']]);
                
                header('Content-Type: application/json');
                echo json_encode(['success' => true]);
            } catch (PDOException $e) {
                error_log("Error al eliminar campaña: " . $e->getMessage());
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Error al eliminar la campaña']);
            }
            exit;
        }
        
        // Si es una nueva campaña
        try {
            $stmt = $conn->prepare("
                INSERT INTO marketing_campaigns (
                    name, description, type, budget, 
                    start_date, end_date, status, 
                    created_at, updated_at
                ) VALUES (
                    ?, ?, ?, ?, 
                    ?, ?, 'active',
                    NOW(), NOW()
                )
            ");
            
            $stmt->execute([
                $_POST['name'],
                $_POST['description'],
                $_POST['type'],
                $_POST['budget'],
                $_POST['start_date'],
                $_POST['end_date']
            ]);
            
            header('Content-Type: application/json');
            echo json_encode(['success' => true]);
        } catch (PDOException $e) {
            error_log("Error al crear campaña: " . $e->getMessage());
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Error al crear la campaña']);
        }

        // Verificar si se ha enviado una acción adicional
        $action = $_POST['action'] ?? '';

        switch ($action) {
            case 'save_mass_message':
                try {
                    // Validar datos
                    if (empty($_POST['subject']) || empty($_POST['content']) || empty($_POST['roles'])) {
                        throw new Exception('Todos los campos son requeridos');
                    }

                    // Preparar roles
                    $roles = json_encode($_POST['roles']);

                    // Insertar mensaje
                    $stmt = $conn->prepare("
                        INSERT INTO mass_messages (subject, type, content, target_roles, status, created_at)
                        VALUES (?, ?, ?, ?, 'pending', NOW())
                    ");
                    $stmt->execute([
                        $_POST['subject'],
                        $_POST['type'],
                        $_POST['content'],
                        $roles
                    ]);

                    echo json_encode(['success' => true]);
                } catch (Exception $e) {
                    error_log("Error al guardar mensaje masivo: " . $e->getMessage());
                    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
                }
                break;

            case 'send_mass_message':
                try {
                    if (empty($_POST['id'])) {
                        throw new Exception('ID no proporcionado');
                    }

                    // Obtener el mensaje
                    $stmt = $conn->prepare("SELECT * FROM mass_messages WHERE id = ?");
                    $stmt->execute([$_POST['id']]);
                    $message = $stmt->fetch(PDO::FETCH_ASSOC);

                    if (!$message) {
                        throw new Exception('Mensaje no encontrado');
                    }

                    // Obtener destinatarios según roles
                    $roles = json_decode($message['target_roles'], true);
                    $placeholders = str_repeat('?,', count($roles) - 1) . '?';
                    $stmt = $conn->prepare("SELECT id, email, name FROM users WHERE role IN ($placeholders)");
                    $stmt->execute($roles);
                    $recipients = $stmt->fetchAll(PDO::FETCH_ASSOC);

                    // Enviar mensajes según el tipo
                    foreach ($recipients as $recipient) {
                        if ($message['type'] === 'email' || $message['type'] === 'both') {
                            // Aquí iría la lógica para enviar email
                            // Por ahora solo registramos el intento
                            $stmt = $conn->prepare("
                                INSERT INTO mass_message_logs (message_id, user_id, type, status, created_at)
                                VALUES (?, ?, 'email', 'sent', NOW())
                            ");
                            $stmt->execute([$message['id'], $recipient['id']]);
                        }

                        if ($message['type'] === 'notification' || $message['type'] === 'both') {
                            // Aquí iría la lógica para enviar notificación
                            // Por ahora solo registramos el intento
                            $stmt = $conn->prepare("
                                INSERT INTO mass_message_logs (message_id, user_id, type, status, created_at)
                                VALUES (?, ?, 'notification', 'sent', NOW())
                            ");
                            $stmt->execute([$message['id'], $recipient['id']]);
                        }
                    }

                    // Actualizar estado del mensaje
                    $stmt = $conn->prepare("UPDATE mass_messages SET status = 'sent' WHERE id = ?");
                    $stmt->execute([$_POST['id']]);

                    echo json_encode(['success' => true]);
                } catch (Exception $e) {
                    error_log("Error al enviar mensaje masivo: " . $e->getMessage());
                    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
                }
                break;

            case 'delete_mass_message':
                try {
                    if (empty($_POST['id'])) {
                        throw new Exception('ID no proporcionado');
                    }

                    // Eliminar logs asociados
                    $stmt = $conn->prepare("DELETE FROM mass_message_logs WHERE message_id = ?");
                    $stmt->execute([$_POST['id']]);

                    // Eliminar mensaje
                    $stmt = $conn->prepare("DELETE FROM mass_messages WHERE id = ?");
                    $stmt->execute([$_POST['id']]);

                    echo json_encode(['success' => true]);
                } catch (Exception $e) {
                    error_log("Error al eliminar mensaje masivo: " . $e->getMessage());
                    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
                }
                break;

            case 'mark_read':
                try {
                    if (empty($_POST['id'])) {
                        throw new Exception('ID no proporcionado');
                    }

                    $stmt = $conn->prepare("UPDATE contact_messages SET is_read = 1 WHERE id = ?");
                    $stmt->execute([$_POST['id']]);

                    echo json_encode(['success' => true]);
                } catch (Exception $e) {
                    error_log("Error al marcar mensaje como leído: " . $e->getMessage());
                    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
                }
                break;

            case 'delete_message':
                try {
                    if (empty($_POST['id'])) {
                        throw new Exception('ID no proporcionado');
                    }

                    $stmt = $conn->prepare("DELETE FROM contact_messages WHERE id = ?");
                    $stmt->execute([$_POST['id']]);

                    echo json_encode(['success' => true]);
                } catch (Exception $e) {
                    error_log("Error al eliminar mensaje: " . $e->getMessage());
                    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
                }
                break;

            default:
                throw new Exception('Acción no válida');
        }
        break;
        
    case 'PUT':
        // Actualizar campaña existente
        $data = json_decode(file_get_contents('php://input'), true);
        
        try {
            $stmt = $conn->prepare("
                UPDATE marketing_campaigns 
                SET name = ?, description = ?, type = ?, 
                    budget = ?, start_date = ?, end_date = ?,
                    status = ?, updated_at = NOW()
                WHERE id = ?
            ");
            
            $stmt->execute([
                $data['name'],
                $data['description'],
                $data['type'],
                $data['budget'],
                $data['start_date'],
                $data['end_date'],
                $data['status'],
                $data['id']
            ]);
            
            header('Content-Type: application/json');
            echo json_encode(['success' => true]);
        } catch (PDOException $e) {
            error_log("Error al actualizar campaña: " . $e->getMessage());
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Error al actualizar la campaña']);
        }
        break;
        
    default:
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Método no permitido']);
        break;
} 