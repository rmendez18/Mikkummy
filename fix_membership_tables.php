<?php
require_once 'config/database.php';

echo "<h1>🔧 Corrigiendo Tablas de Membresías</h1>";

// Función para verificar si una tabla existe
function tableExists($conn, $tableName) {
    try {
        $stmt = $conn->prepare("SHOW TABLES LIKE ?");
        $stmt->execute([$tableName]);
        return $stmt->rowCount() > 0;
    } catch (PDOException $e) {
        return false;
    }
}

// Función para verificar si una columna existe
function columnExists($conn, $tableName, $columnName) {
    try {
        $stmt = $conn->prepare("SHOW COLUMNS FROM `$tableName` LIKE ?");
        $stmt->execute([$columnName]);
        return $stmt->rowCount() > 0;
    } catch (PDOException $e) {
        return false;
    }
}

try {
    echo "<h2>📋 Verificando estructura actual...</h2>";
    
    // Verificar tabla memberships
    if (!tableExists($conn, 'memberships')) {
        echo "<p style='color: orange;'>⚠️ Creando tabla 'memberships'...</p>";
        $createMemberships = "
            CREATE TABLE IF NOT EXISTS memberships (
                id INT AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(100) NOT NULL,
                description TEXT NOT NULL,
                price DECIMAL(10,2) NOT NULL,
                duration_days INT NOT NULL,
                pet_size ENUM('miniatura', 'pequeña', 'mediana', 'grande', 'gigante') DEFAULT 'mediana',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ";
        $conn->exec($createMemberships);
        echo "<p style='color: green;'>✅ Tabla 'memberships' creada</p>";
        
        // Insertar membresías por defecto
        $insertMemberships = "
            INSERT INTO memberships (name, description, price, duration_days, pet_size) VALUES
            ('Membresía Básica - Miniatura', 'Acceso básico para mascotas miniatura', 19.99, 30, 'miniatura'),
            ('Membresía Básica - Pequeña', 'Acceso básico para mascotas pequeñas', 24.99, 30, 'pequeña'),
            ('Membresía Básica - Mediana', 'Acceso básico para mascotas medianas', 29.99, 30, 'mediana'),
            ('Membresía Básica - Grande', 'Acceso básico para mascotas grandes', 34.99, 30, 'grande'),
            ('Membresía Básica - Gigante', 'Acceso básico para mascotas gigantes', 39.99, 30, 'gigante'),
            ('Membresía Premium - Miniatura', 'Acceso premium para mascotas miniatura', 39.99, 30, 'miniatura'),
            ('Membresía Premium - Pequeña', 'Acceso premium para mascotas pequeñas', 44.99, 30, 'pequeña'),
            ('Membresía Premium - Mediana', 'Acceso premium para mascotas medianas', 49.99, 30, 'mediana'),
            ('Membresía Premium - Grande', 'Acceso premium para mascotas grandes', 54.99, 30, 'grande'),
            ('Membresía Premium - Gigante', 'Acceso premium para mascotas gigantes', 59.99, 30, 'gigante')
        ";
        $conn->exec($insertMemberships);
        echo "<p style='color: green;'>✅ Membresías por defecto insertadas</p>";
    } else {
        echo "<p style='color: green;'>✅ Tabla 'memberships' existe</p>";
    }
    
    // Verificar tabla user_memberships
    if (!tableExists($conn, 'user_memberships')) {
        echo "<p style='color: orange;'>⚠️ Creando tabla 'user_memberships'...</p>";
        $createUserMemberships = "
            CREATE TABLE IF NOT EXISTS user_memberships (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                membership_id INT NOT NULL,
                membership_type VARCHAR(50) DEFAULT NULL,
                start_date DATETIME NOT NULL,
                end_date DATETIME NOT NULL,
                status ENUM('active', 'expired', 'cancelled') NOT NULL DEFAULT 'active',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                FOREIGN KEY (membership_id) REFERENCES memberships(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ";
        $conn->exec($createUserMemberships);
        echo "<p style='color: green;'>✅ Tabla 'user_memberships' creada</p>";
    } else {
        echo "<p style='color: green;'>✅ Tabla 'user_memberships' existe</p>";
        
        // Verificar si necesita agregar columnas
        if (!columnExists($conn, 'user_memberships', 'membership_type')) {
            echo "<p style='color: orange;'>⚠️ Agregando columna 'membership_type'...</p>";
            $conn->exec("ALTER TABLE user_memberships ADD COLUMN membership_type VARCHAR(50) DEFAULT NULL");
            echo "<p style='color: green;'>✅ Columna 'membership_type' agregada</p>";
        }
    }
    
    // Verificar si hay usuarios sin membresías activas y crear una de prueba
    $stmt = $conn->prepare("SELECT COUNT(*) FROM user_memberships WHERE status = 'active'");
    $stmt->execute();
    $activeMemberships = $stmt->fetchColumn();
    
    if ($activeMemberships == 0) {
        echo "<p style='color: orange;'>⚠️ No hay membresías activas. Creando membresía de prueba...</p>";
        
        // Obtener el primer usuario
        $stmt = $conn->prepare("SELECT id FROM users LIMIT 1");
        $stmt->execute();
        $firstUser = $stmt->fetch();
        
        if ($firstUser) {
            // Obtener la primera membresía
            $stmt = $conn->prepare("SELECT id FROM memberships LIMIT 1");
            $stmt->execute();
            $firstMembership = $stmt->fetch();
            
            if ($firstMembership) {
                $insertTestMembership = "
                    INSERT INTO user_memberships (user_id, membership_id, membership_type, start_date, end_date, status)
                    VALUES (?, ?, 'premium', NOW(), DATE_ADD(NOW(), INTERVAL 1 YEAR), 'active')
                ";
                $stmt = $conn->prepare($insertTestMembership);
                $stmt->execute([$firstUser['id'], $firstMembership['id']]);
                echo "<p style='color: green;'>✅ Membresía de prueba creada para usuario ID: " . $firstUser['id'] . "</p>";
            }
        }
    } else {
        echo "<p style='color: green;'>✅ Hay $activeMemberships membresías activas</p>";
    }
    
    echo "<h2>📊 Estado Final</h2>";
    
    // Mostrar estadísticas
    $stmt = $conn->prepare("SELECT COUNT(*) FROM memberships");
    $stmt->execute();
    $totalMemberships = $stmt->fetchColumn();
    echo "<p><strong>Total de tipos de membresías:</strong> $totalMemberships</p>";
    
    $stmt = $conn->prepare("SELECT COUNT(*) FROM user_memberships WHERE status = 'active'");
    $stmt->execute();
    $activeMemberships = $stmt->fetchColumn();
    echo "<p><strong>Membresías activas:</strong> $activeMemberships</p>";
    
    // Mostrar usuarios con membresías activas
    $stmt = $conn->prepare("
        SELECT u.name, u.email, m.name as membership_name, um.end_date
        FROM user_memberships um
        JOIN users u ON um.user_id = u.id
        LEFT JOIN memberships m ON um.membership_id = m.id
        WHERE um.status = 'active'
        ORDER BY um.end_date DESC
    ");
    $stmt->execute();
    $activeUserMemberships = $stmt->fetchAll();
    
    if (!empty($activeUserMemberships)) {
        echo "<h3>👥 Usuarios con Membresías Activas:</h3>";
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>Usuario</th><th>Email</th><th>Membresía</th><th>Expira</th></tr>";
        foreach ($activeUserMemberships as $membership) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($membership['name'] ?? 'N/A') . "</td>";
            echo "<td>" . htmlspecialchars($membership['email']) . "</td>";
            echo "<td>" . htmlspecialchars($membership['membership_name'] ?? 'Sin especificar') . "</td>";
            echo "<td>" . htmlspecialchars($membership['end_date']) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    echo "<p style='color: green; font-weight: bold;'>🎉 ¡Tablas de membresías corregidas exitosamente!</p>";
    echo "<p><a href='test_delete_account.php' style='background: #007cba; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Probar Funcionalidad</a></p>";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}

echo "<p><a href='run_local.html' style='background: #6c757d; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Volver al Panel</a></p>";
?>
