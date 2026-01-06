<?php
/**
 * Archivo para crear un usuario de prueba
 * Esto soluciona el problema de la clave foránea en el carrito
 */

require_once 'config/database.php';

echo "<h2>Creando Usuario de Prueba</h2>";

try {
    // Verificar si ya existe un usuario con ID 1
    $stmt = $conn->prepare("SELECT id, fullname FROM users WHERE id = 1");
    $stmt->execute();
    $existing_user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($existing_user) {
        echo "<p style='color: green;'>✅ Usuario ID 1 ya existe: {$existing_user['fullname']}</p>";
        echo "<p>No es necesario crear un nuevo usuario.</p>";
    } else {
        // Crear usuario de prueba
        $fullname = 'test_user_' . time();
        $email = 'test_' . time() . '@example.com';
        $password = password_hash('test123', PASSWORD_DEFAULT);
        
        // Insertar usuario con ID específico
        $stmt = $conn->prepare("INSERT INTO users (id, fullname, email, password, created_at) VALUES (1, ?, ?, ?, NOW())");
        $stmt->execute([$fullname, $email, $password]);
        
        echo "<p style='color: green;'>✅ Usuario de prueba creado exitosamente</p>";
        echo "<p><strong>ID:</strong> 1</p>";
        echo "<p><strong>Username:</strong> {$fullname}</p>";
        echo "<p><strong>Email:</strong> {$email}</p>";
        echo "<p><strong>Password:</strong> test123</p>";
    }
    
    // Verificar que el usuario existe
    $stmt = $conn->prepare("SELECT id, fullname, email FROM users WHERE id = 1");
    $stmt->execute();
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user) {
        echo "<h3>Usuario verificado:</h3>";
        echo "<p><strong>ID:</strong> {$user['id']}</p>";
        echo "<p><strong>Username:</strong> {$user['fullname']}</p>";
        echo "<p><strong>Email:</strong> {$user['email']}</p>";
        
        echo "<h3>Próximos pasos:</h3>";
        echo "<ol>";
        echo "<li>Ahora puedes usar el carrito con el usuario ID 1</li>";
        echo "<li>Prueba agregar productos al carrito</li>";
        echo "<li>El error de clave foránea debería estar resuelto</li>";
        echo "</ol>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
    
    // Si hay error, intentar crear sin ID específico
    try {
        echo "<p>Intentando crear usuario sin ID específico...</p>";
        
        $fullname = 'test_user_' . time();
        $email = 'test_' . time() . '@example.com';
        $password = password_hash('test123', PASSWORD_DEFAULT);
        
        $stmt = $conn->prepare("INSERT INTO users (fullname, email, password, created_at) VALUES (?, ?, ?, NOW())");
        $stmt->execute([$fullname, $email, $password]);
        
        $new_user_id = $conn->lastInsertId();
        
        echo "<p style='color: green;'>✅ Usuario creado con ID: {$new_user_id}</p>";
        echo "<p><strong>Username:</strong> {$fullname}</p>";
        echo "<p><strong>Email:</strong> {$email}</p>";
        echo "<p><strong>Password:</strong> test123</p>";
        
        echo "<h3>Actualiza la sesión:</h3>";
        echo "<p>Necesitas actualizar la sesión para usar el ID: {$new_user_id}</p>";
        
    } catch (Exception $e2) {
        echo "<p style='color: red;'>❌ Error al crear usuario: " . $e2->getMessage() . "</p>";
    }
}
?> 