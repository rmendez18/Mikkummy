<?php
session_start();
require_once '../config/database.php';

// Verificar si el usuario está logueado y es administrador
if (!isset($_SESSION['user_id']) || $_SESSION['user_rol'] != 1) {
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit;
}

// Obtener datos del request
$data = json_decode(file_get_contents('php://input'), true);

// Validar datos requeridos
if (empty($data['fullname']) || empty($data['email']) || empty($data['phone']) || 
    empty($data['city']) || empty($data['country']) || empty($data['cedula_profesional']) ||
    empty($data['tipo_veterinario']) || empty($data['address'])) {
    echo json_encode(['success' => false, 'message' => 'Todos los campos son requeridos']);
    exit;
}

try {
    // Iniciar transacción
    $conn->beginTransaction();

    // Verificar si el email ya existe para otro usuario
    $stmt = $conn->prepare("
        SELECT id FROM users 
        WHERE email = ? AND id != ? AND rol = 3
    ");
    $stmt->execute([$data['email'], $data['id'] ?? 0]);
    if ($stmt->fetch()) {
        throw new Exception("El email ya está registrado");
    }

    // Verificar si la cédula profesional ya existe
    $stmt = $conn->prepare("
        SELECT id FROM veterinarios 
        WHERE cedula_profesional = ? AND id != ?
    ");
    $stmt->execute([$data['cedula_profesional'], $data['id'] ?? 0]);
    if ($stmt->fetch()) {
        throw new Exception("La cédula profesional ya está registrada");
    }

    if (empty($data['id'])) {
        // Insertar nuevo veterinario en users
        if (empty($data['password'])) {
            throw new Exception("La contraseña es requerida para nuevos veterinarios");
        }

        $stmt = $conn->prepare("
            INSERT INTO users (fullname, email, password, phone, city, country, rol, status, created_at)
            VALUES (?, ?, ?, ?, ?, ?, 3, ?, NOW())
        ");
        $stmt->execute([
            $data['fullname'],
            $data['email'],
            password_hash($data['password'], PASSWORD_DEFAULT),
            $data['phone'],
            $data['city'],
            $data['country'],
            $data['status'] ?? 1
        ]);

        $user_id = $conn->lastInsertId();

        // Insertar en la tabla veterinarios
        $stmt = $conn->prepare("
            INSERT INTO veterinarios (
                user_id, fullname, phone, address, city, country, 
                cedula_profesional, tipo_veterinario, rol, horarios, status
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 3, ?, ?)
        ");

        // Preparar horarios por defecto
        $horarios_default = json_encode([
            'lunes' => ['inicio' => '09:00', 'fin' => '18:00'],
            'martes' => ['inicio' => '09:00', 'fin' => '18:00'],
            'miercoles' => ['inicio' => '09:00', 'fin' => '18:00'],
            'jueves' => ['inicio' => '09:00', 'fin' => '18:00'],
            'viernes' => ['inicio' => '09:00', 'fin' => '18:00'],
            'sabado' => ['inicio' => '09:00', 'fin' => '14:00'],
            'domingo' => ['inicio' => null, 'fin' => null]
        ]);

        $status = isset($data['status']) ? (int)$data['status'] : 1;

        $stmt->execute([
            $user_id,
            $data['fullname'],
            $data['phone'],
            $data['address'],
            $data['city'],
            $data['country'],
            $data['cedula_profesional'],
            $data['tipo_veterinario'],
            $horarios_default,
            $status
        ]);

        $message = 'Veterinario agregado exitosamente';
    } else {
        // Actualizar veterinario existente en users
        if (!empty($data['password'])) {
            $stmt = $conn->prepare("
                UPDATE users 
                SET fullname = ?, email = ?, password = ?, phone = ?, 
                    city = ?, country = ?, status = ?
                WHERE id = ? AND rol = 3
            ");
            $stmt->execute([
                $data['fullname'],
                $data['email'],
                password_hash($data['password'], PASSWORD_DEFAULT),
                $data['phone'],
                $data['city'],
                $data['country'],
                $data['status'] ?? 1,
                $data['id']
            ]);
        } else {
            $stmt = $conn->prepare("
                UPDATE users 
                SET fullname = ?, email = ?, phone = ?, 
                    city = ?, country = ?, status = ?
                WHERE id = ? AND rol = 3
            ");
            $stmt->execute([
                $data['fullname'],
                $data['email'],
                $data['phone'],
                $data['city'],
                $data['country'],
                $data['status'] ?? 1,
                $data['id']
            ]);
        }

        // Actualizar en la tabla veterinarios
        $stmt = $conn->prepare("
            UPDATE veterinarios 
            SET fullname = ?, phone = ?, address = ?, city = ?, 
                country = ?, cedula_profesional = ?, tipo_veterinario = ?, status = ?
            WHERE user_id = ?
        ");

        $status = isset($data['status']) ? (int)$data['status'] : 1;

        $stmt->execute([
            $data['fullname'],
            $data['phone'],
            $data['address'],
            $data['city'],
            $data['country'],
            $data['cedula_profesional'],
            $data['tipo_veterinario'],
            $status,
            $data['id']
        ]);

        $message = 'Veterinario actualizado exitosamente';
    }

    // Confirmar transacción
    $conn->commit();
    echo json_encode(['success' => true, 'message' => $message]);
} catch (Exception $e) {
    // Revertir transacción en caso de error
    $conn->rollBack();
    error_log("Error al guardar veterinario: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error al guardar los datos del veterinario: ' . $e->getMessage()]);
} 