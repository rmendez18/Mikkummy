<?php
// Función para sanitizar input
function sanitize_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

// Función para verificar si el usuario está logueado
function is_logged_in() {
    return isset($_SESSION['user_id']);
}

// Función para obtener el nombre del usuario
function get_user_name($conn, $user_id) {
    try {
        $stmt = $conn->prepare("SELECT name FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch();
        return $user ? $user['name'] : '';
    } catch (PDOException $e) {
        error_log("Error al obtener nombre de usuario: " . $e->getMessage());
        return '';
    }
}

// Función para obtener el total del carrito
function get_cart_total($conn, $user_id) {
    try {
        $stmt = $conn->prepare("SELECT SUM(c.quantity * p.price) as total 
                               FROM cart c 
                               JOIN products p ON c.product_id = p.id 
                               WHERE c.user_id = ?");
        $stmt->execute([$user_id]);
        $result = $stmt->fetch();
        return $result ? $result['total'] : 0;
    } catch (PDOException $e) {
        error_log("Error al obtener total del carrito: " . $e->getMessage());
        return 0;
    }
}

// Función para verificar si un producto existe
function product_exists($conn, $product_id) {
    try {
        $stmt = $conn->prepare("SELECT id FROM products WHERE id = ?");
        $stmt->execute([$product_id]);
        return $stmt->fetch() ? true : false;
    } catch (PDOException $e) {
        error_log("Error al verificar producto: " . $e->getMessage());
        return false;
    }
}

// Función para verificar si hay stock disponible
function check_stock($conn, $product_id, $quantity) {
    try {
        $stmt = $conn->prepare("SELECT stock FROM products WHERE id = ?");
        $stmt->execute([$product_id]);
        $product = $stmt->fetch();
        return $product && $product['stock'] >= $quantity;
    } catch (PDOException $e) {
        error_log("Error al verificar stock: " . $e->getMessage());
        return false;
    }
}

// Función para actualizar el stock
function update_stock($conn, $product_id, $quantity) {
    try {
        $stmt = $conn->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");
        return $stmt->execute([$quantity, $product_id]);
    } catch (PDOException $e) {
        error_log("Error al actualizar stock: " . $e->getMessage());
        return false;
    }
}

// Función para registrar una compra
function register_purchase($conn, $user_id, $total) {
    try {
        $stmt = $conn->prepare("INSERT INTO purchases (user_id, total, purchase_date) VALUES (?, ?, NOW())");
        return $stmt->execute([$user_id, $total]);
    } catch (PDOException $e) {
        error_log("Error al registrar compra: " . $e->getMessage());
        return false;
    }
}

// Función para registrar los detalles de una compra
function register_purchase_details($conn, $purchase_id, $product_id, $quantity, $price) {
    try {
        $stmt = $conn->prepare("INSERT INTO purchase_details (purchase_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
        return $stmt->execute([$purchase_id, $product_id, $quantity, $price]);
    } catch (PDOException $e) {
        error_log("Error al registrar detalles de compra: " . $e->getMessage());
        return false;
    }
}

// Función para sanitizar datos
function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

// Función para verificar si la tabla existe
function tableExists($conn, $tableName) {
    try {
        $result = $conn->query("SHOW TABLES LIKE '$tableName'");
        return $result->rowCount() > 0;
    } catch (PDOException $e) {
        error_log('Error al verificar tabla: ' . $e->getMessage());
        return false;
    }
}

// Función para crear la tabla de ubicaciones
function createVeterinaryLocationsTable($conn) {
    try {
        $sql = "CREATE TABLE IF NOT EXISTS veterinary_locations (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(255) NOT NULL,
            address TEXT NOT NULL,
            latitude DECIMAL(10, 8) NOT NULL,
            longitude DECIMAL(11, 8) NOT NULL,
            phone VARCHAR(20),
            schedule TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )";
        $conn->exec($sql);
        return true;
    } catch (PDOException $e) {
        error_log('Error al crear tabla: ' . $e->getMessage());
        return false;
    }
}

// Función para insertar datos de ejemplo
function insertSampleData($conn) {
    try {
        $locations = [
            [
                'name' => 'Veterinaria Central',
                'address' => 'Av. Insurgentes Sur 123, Ciudad de México',
                'latitude' => 19.4326,
                'longitude' => -99.1332,
                'phone' => '555-123-4567',
                'schedule' => 'Lunes a Viernes 9:00 - 18:00'
            ],
            [
                'name' => 'Clínica Veterinaria Norte',
                'address' => 'Av. Reforma 456, Ciudad de México',
                'latitude' => 19.4327,
                'longitude' => -99.1333,
                'phone' => '555-234-5678',
                'schedule' => 'Lunes a Sábado 8:00 - 20:00'
            ]
        ];

        $stmt = $conn->prepare("INSERT INTO veterinary_locations (name, address, latitude, longitude, phone, schedule) VALUES (?, ?, ?, ?, ?, ?)");
        foreach ($locations as $location) {
            $stmt->execute([
                $location['name'],
                $location['address'],
                $location['latitude'],
                $location['longitude'],
                $location['phone'],
                $location['schedule']
            ]);
        }
        return true;
    } catch (PDOException $e) {
        error_log('Error al insertar datos: ' . $e->getMessage());
        return false;
    }
}
?> 