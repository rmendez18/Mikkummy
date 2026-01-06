<?php
session_start();
require_once '../../config/database.php';

header('Content-Type: application/json');

// Verificar si el usuario está logueado y es administrador
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 1) {
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    switch ($action) {
        case 'create_veterinarian':
            try {
                // Iniciar transacción
                $conn->beginTransaction();

                // Datos del usuario
                $name = $_POST['name'] ?? '';
                $email = $_POST['email'] ?? '';
                $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
                $phone = $_POST['phone'] ?? '';
                $address = $_POST['address'] ?? '';
                $city = $_POST['city'] ?? '';
                $country = $_POST['country'] ?? '';
                $role = $_POST['role'] ?? 3; // 3 para veterinario, 5 para veterinario afiliado
                $status = 1; // Activo por defecto

                // Verificar si el email ya existe
                $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
                $stmt->execute([$email]);
                if ($stmt->fetch()) {
                    throw new Exception('El email ya está registrado');
                }

                // Insertar en la tabla users
                $stmt = $conn->prepare("
                    INSERT INTO users (name, email, password, phone, address, city, country, rol, status, created_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
                ");
                
                $stmt->execute([$name, $email, $password, $phone, $address, $city, $country, $role, $status]);
                $userId = $conn->lastInsertId();

                // Datos específicos del veterinario
                $specialty = $_POST['specialty'] ?? '';
                $license = $_POST['license'] ?? '';
                $experience = $_POST['experience'] ?? '';
                $clinic_name = $_POST['clinic_name'] ?? '';
                $clinic_address = $_POST['clinic_address'] ?? '';
                $clinic_phone = $_POST['clinic_phone'] ?? '';
                $working_hours = $_POST['working_hours'] ?? '';
                $services = $_POST['services'] ?? '';
                $is_affiliate = ($role == 5) ? 1 : 0;

                // Verificar si la tabla veterinarios existe
                $stmt = $conn->query("SHOW TABLES LIKE 'veterinarios'");
                if ($stmt->rowCount() == 0) {
                    // Crear la tabla veterinarios si no existe
                    $conn->exec("
                        CREATE TABLE IF NOT EXISTS veterinarios (
                            id INT AUTO_INCREMENT PRIMARY KEY,
                            user_id INT NOT NULL,
                            specialty VARCHAR(100) NOT NULL,
                            license_number VARCHAR(50) NOT NULL,
                            years_experience INT NOT NULL,
                            clinic_name VARCHAR(100) NOT NULL,
                            clinic_address TEXT NOT NULL,
                            clinic_phone VARCHAR(20) NOT NULL,
                            working_hours VARCHAR(100) NOT NULL,
                            services TEXT NOT NULL,
                            is_affiliate TINYINT(1) DEFAULT 0,
                            created_at DATETIME NOT NULL,
                            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
                        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
                    ");
                }

                // Insertar en la tabla veterinarios
                $stmt = $conn->prepare("
                    INSERT INTO veterinarios (
                        user_id, specialty, license_number, years_experience,
                        clinic_name, clinic_address, clinic_phone, working_hours,
                        services, is_affiliate, created_at
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
                ");

                $stmt->execute([
                    $userId, $specialty, $license, $experience,
                    $clinic_name, $clinic_address, $clinic_phone, $working_hours,
                    $services, $is_affiliate
                ]);

                // Confirmar transacción
                $conn->commit();

                echo json_encode([
                    'success' => true,
                    'message' => 'Veterinario creado exitosamente'
                ]);

            } catch (Exception $e) {
                // Revertir transacción en caso de error
                $conn->rollBack();
                error_log("Error al crear veterinario: " . $e->getMessage());
                echo json_encode([
                    'success' => false,
                    'message' => 'Error al crear el veterinario: ' . $e->getMessage()
                ]);
            }
            break;

        case 'add':
            // Validar campos requeridos
            $required_fields = ['fullname', 'email', 'password', 'rol', 'status'];
            foreach ($required_fields as $field) {
                if (!isset($_POST[$field]) || empty($_POST[$field])) {
                    echo json_encode(['success' => false, 'message' => "El campo {$field} es requerido"]);
                    exit;
                }
            }

            // Verificar si el email ya existe
            $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$_POST['email']]);
            if ($stmt->fetch()) {
                echo json_encode(['success' => false, 'message' => 'El email ya está registrado']);
                exit;
            }

            // Insertar nuevo usuario
            $stmt = $conn->prepare("INSERT INTO users (fullname, email, password, rol, status, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
            $stmt->execute([
                $_POST['fullname'],
                $_POST['email'],
                password_hash($_POST['password'], PASSWORD_DEFAULT),
                $_POST['rol'],
                $_POST['status']
            ]);

            echo json_encode(['success' => true, 'message' => 'Usuario agregado correctamente']);
            break;

        case 'delete':
            if (!isset($_POST['id'])) {
                echo json_encode(['success' => false, 'message' => 'No se proporcionó el ID del usuario']);
                exit;
            }

            // Verificar si el usuario existe
            $stmt = $conn->prepare("SELECT id FROM users WHERE id = ?");
            $stmt->execute([$_POST['id']]);
            if (!$stmt->fetch()) {
                echo json_encode(['success' => false, 'message' => 'El usuario no existe']);
                exit;
            }

            // Eliminar usuario
            $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$_POST['id']]);

            echo json_encode(['success' => true, 'message' => 'Usuario eliminado correctamente']);
            break;

        case 'update':
            if (!isset($_POST['id'])) {
                echo json_encode(['success' => false, 'message' => 'No se proporcionó el ID del usuario']);
                exit;
            }

            // Verificar si el usuario existe
            $stmt = $conn->prepare("SELECT id FROM users WHERE id = ?");
            $stmt->execute([$_POST['id']]);
            if (!$stmt->fetch()) {
                echo json_encode(['success' => false, 'message' => 'El usuario no existe']);
                exit;
            }

            // Actualizar usuario
            $updates = [];
            $params = [];

            if (isset($_POST['fullname'])) {
                $updates[] = "fullname = ?";
                $params[] = $_POST['fullname'];
            }

            if (isset($_POST['email'])) {
                $updates[] = "email = ?";
                $params[] = $_POST['email'];
            }

            if (isset($_POST['password'])) {
                $updates[] = "password = ?";
                $params[] = password_hash($_POST['password'], PASSWORD_DEFAULT);
            }

            if (isset($_POST['rol'])) {
                $updates[] = "rol = ?";
                $params[] = $_POST['rol'];
            }

            if (isset($_POST['status'])) {
                $updates[] = "status = ?";
                $params[] = $_POST['status'];
            }

            if (empty($updates)) {
                echo json_encode(['success' => false, 'message' => 'No se proporcionaron datos para actualizar']);
                exit;
            }

            $params[] = $_POST['id'];
            $sql = "UPDATE users SET " . implode(", ", $updates) . " WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->execute($params);

            echo json_encode(['success' => true, 'message' => 'Usuario actualizado correctamente']);
            break;

        case 'get_veterinarians':
            try {
                $query = "
                    SELECT 
                        u.id,
                        u.name,
                        u.email,
                        u.phone,
                        u.address,
                        u.city,
                        u.country,
                        u.rol,
                        u.status,
                        u.created_at,
                        v.specialty,
                        v.license_number,
                        v.years_experience,
                        v.clinic_name,
                        v.clinic_address,
                        v.clinic_phone,
                        v.working_hours,
                        v.services,
                        v.is_affiliate,
                        CASE 
                            WHEN u.rol = 3 THEN 'Veterinario'
                            WHEN u.rol = 5 THEN 'Veterinario Afiliado'
                        END as role_name
                    FROM users u
                    INNER JOIN veterinarios v ON u.id = v.user_id
                    WHERE u.rol IN (3, 5)
                    ORDER BY u.created_at DESC
                ";

                $stmt = $conn->query($query);
                $veterinarians = $stmt->fetchAll(PDO::FETCH_ASSOC);

                echo json_encode([
                    'success' => true,
                    'data' => $veterinarians
                ]);

            } catch (Exception $e) {
                error_log("Error al obtener veterinarios: " . $e->getMessage());
                echo json_encode([
                    'success' => false,
                    'message' => 'Error al obtener los veterinarios: ' . $e->getMessage()
                ]);
            }
            break;

        case 'get_veterinarian_by_id':
            try {
                $id = $_POST['id'] ?? 0;
                
                $query = "
                    SELECT 
                        u.id,
                        u.name,
                        u.email,
                        u.phone,
                        u.address,
                        u.city,
                        u.country,
                        u.rol,
                        u.status,
                        u.created_at,
                        v.specialty,
                        v.license_number,
                        v.years_experience,
                        v.clinic_name,
                        v.clinic_address,
                        v.clinic_phone,
                        v.working_hours,
                        v.services,
                        v.is_affiliate,
                        CASE 
                            WHEN u.rol = 3 THEN 'Veterinario'
                            WHEN u.rol = 5 THEN 'Veterinario Afiliado'
                        END as role_name
                    FROM users u
                    INNER JOIN veterinarios v ON u.id = v.user_id
                    WHERE u.id = ? AND u.rol IN (3, 5)
                ";

                $stmt = $conn->prepare($query);
                $stmt->execute([$id]);
                $veterinarian = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($veterinarian) {
                    echo json_encode([
                        'success' => true,
                        'data' => $veterinarian
                    ]);
                } else {
                    throw new Exception('Veterinario no encontrado');
                }

            } catch (Exception $e) {
                error_log("Error al obtener veterinario: " . $e->getMessage());
                echo json_encode([
                    'success' => false,
                    'message' => 'Error al obtener el veterinario: ' . $e->getMessage()
                ]);
            }
            break;

        case 'update_veterinarian':
            try {
                $conn->beginTransaction();

                $id = $_POST['id'] ?? 0;
                $name = $_POST['name'] ?? '';
                $email = $_POST['email'] ?? '';
                $phone = $_POST['phone'] ?? '';
                $address = $_POST['address'] ?? '';
                $city = $_POST['city'] ?? '';
                $country = $_POST['country'] ?? '';
                $role = $_POST['role'] ?? 3;
                $status = $_POST['status'] ?? 1;

                // Actualizar tabla users
                $stmt = $conn->prepare("
                    UPDATE users 
                    SET name = ?, email = ?, phone = ?, address = ?, 
                        city = ?, country = ?, rol = ?, status = ?
                    WHERE id = ? AND rol IN (3, 5)
                ");
                
                $stmt->execute([
                    $name, $email, $phone, $address, 
                    $city, $country, $role, $status, $id
                ]);

                // Datos específicos del veterinario
                $specialty = $_POST['specialty'] ?? '';
                $license = $_POST['license'] ?? '';
                $experience = $_POST['experience'] ?? '';
                $clinic_name = $_POST['clinic_name'] ?? '';
                $clinic_address = $_POST['clinic_address'] ?? '';
                $clinic_phone = $_POST['clinic_phone'] ?? '';
                $working_hours = $_POST['working_hours'] ?? '';
                $services = $_POST['services'] ?? '';
                $is_affiliate = ($role == 5) ? 1 : 0;

                // Actualizar tabla veterinarios
                $stmt = $conn->prepare("
                    UPDATE veterinarios 
                    SET specialty = ?, license_number = ?, years_experience = ?,
                        clinic_name = ?, clinic_address = ?, clinic_phone = ?,
                        working_hours = ?, services = ?, is_affiliate = ?
                    WHERE user_id = ?
                ");

                $stmt->execute([
                    $specialty, $license, $experience,
                    $clinic_name, $clinic_address, $clinic_phone,
                    $working_hours, $services, $is_affiliate, $id
                ]);

                $conn->commit();

                echo json_encode([
                    'success' => true,
                    'message' => 'Veterinario actualizado exitosamente'
                ]);

            } catch (Exception $e) {
                $conn->rollBack();
                error_log("Error al actualizar veterinario: " . $e->getMessage());
                echo json_encode([
                    'success' => false,
                    'message' => 'Error al actualizar el veterinario: ' . $e->getMessage()
                ]);
            }
            break;

        case 'delete_veterinarian':
            try {
                $id = $_POST['id'] ?? 0;

                // La eliminación en cascada se manejará automáticamente por la clave foránea
                $stmt = $conn->prepare("DELETE FROM users WHERE id = ? AND rol IN (3, 5)");
                $stmt->execute([$id]);

                echo json_encode([
                    'success' => true,
                    'message' => 'Veterinario eliminado exitosamente'
                ]);

            } catch (Exception $e) {
                error_log("Error al eliminar veterinario: " . $e->getMessage());
                echo json_encode([
                    'success' => false,
                    'message' => 'Error al eliminar el veterinario: ' . $e->getMessage()
                ]);
            }
            break;

        case 'migrate_veterinarians':
            try {
                // Iniciar transacción
                $conn->beginTransaction();

                // Verificar si la tabla veterinarios existe
                $stmt = $conn->query("SHOW TABLES LIKE 'veterinarios'");
                if ($stmt->rowCount() == 0) {
                    // Crear la tabla veterinarios si no existe
                    $conn->exec("
                        CREATE TABLE IF NOT EXISTS veterinarios (
                            id INT AUTO_INCREMENT PRIMARY KEY,
                            user_id INT NOT NULL,
                            specialty VARCHAR(100) NOT NULL,
                            license_number VARCHAR(50) NOT NULL,
                            years_experience INT NOT NULL,
                            clinic_name VARCHAR(100) NOT NULL,
                            clinic_address TEXT NOT NULL,
                            clinic_phone VARCHAR(20) NOT NULL,
                            working_hours VARCHAR(100) NOT NULL,
                            services TEXT NOT NULL,
                            is_affiliate TINYINT(1) DEFAULT 0,
                            created_at DATETIME NOT NULL,
                            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
                        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
                    ");
                }

                // Obtener veterinarios que aún no están en la tabla veterinarios
                $query = "
                    SELECT u.* 
                    FROM users u 
                    LEFT JOIN veterinarios v ON u.id = v.user_id 
                    WHERE u.rol IN (3, 5) 
                    AND v.id IS NULL
                ";
                
                $stmt = $conn->query($query);
                $veterinarians = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                $migrated = 0;
                $errors = [];

                foreach ($veterinarians as $vet) {
                    try {
                        // Insertar en la tabla veterinarios con valores por defecto
                        $stmt = $conn->prepare("
                            INSERT INTO veterinarios (
                                user_id, 
                                specialty, 
                                license_number, 
                                years_experience,
                                clinic_name, 
                                clinic_address, 
                                clinic_phone, 
                                working_hours,
                                services, 
                                is_affiliate, 
                                created_at
                            ) VALUES (
                                ?, 
                                'General', 
                                'PENDIENTE', 
                                0,
                                'Clínica por definir', 
                                ?, 
                                ?, 
                                'Por definir',
                                'Servicios por definir', 
                                ?, 
                                ?
                            )
                        ");

                        $is_affiliate = ($vet['rol'] == 5) ? 1 : 0;
                        $stmt->execute([
                            $vet['id'],
                            $vet['address'],
                            $vet['phone'],
                            $is_affiliate,
                            $vet['created_at']
                        ]);

                        $migrated++;
                    } catch (Exception $e) {
                        $errors[] = "Error al migrar veterinario ID {$vet['id']}: " . $e->getMessage();
                    }
                }

                // Confirmar transacción
                $conn->commit();

                echo json_encode([
                    'success' => true,
                    'message' => "Migración completada. Se migraron {$migrated} veterinarios.",
                    'errors' => $errors
                ]);

            } catch (Exception $e) {
                // Revertir transacción en caso de error
                $conn->rollBack();
                error_log("Error en la migración de veterinarios: " . $e->getMessage());
                echo json_encode([
                    'success' => false,
                    'message' => 'Error en la migración: ' . $e->getMessage()
                ]);
            }
            break;

        case 'get_migration_status':
            try {
                // Obtener estadísticas de la migración
                $query = "
                    SELECT 
                        COUNT(*) as total_vets,
                        SUM(CASE WHEN v.id IS NOT NULL THEN 1 ELSE 0 END) as migrated_vets,
                        SUM(CASE WHEN v.id IS NULL THEN 1 ELSE 0 END) as pending_vets
                    FROM users u
                    LEFT JOIN veterinarios v ON u.id = v.user_id
                    WHERE u.rol IN (3, 5)
                ";

                $stmt = $conn->query($query);
                $stats = $stmt->fetch(PDO::FETCH_ASSOC);

                echo json_encode([
                    'success' => true,
                    'data' => $stats
                ]);

            } catch (Exception $e) {
                error_log("Error al obtener estado de migración: " . $e->getMessage());
                echo json_encode([
                    'success' => false,
                    'message' => 'Error al obtener estado de migración: ' . $e->getMessage()
                ]);
            }
            break;

        default:
            echo json_encode([
                'success' => false,
                'message' => 'Acción no válida'
            ]);
            break;
    }
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Método no permitido'
    ]);
} 