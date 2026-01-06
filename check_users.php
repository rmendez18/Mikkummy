<?php
/**
 * Archivo para verificar usuarios en la base de datos
 */

require_once 'config/database.php';

echo "<h2>Verificando Usuarios en la Base de Datos</h2>";

try {
    // Verificar si la tabla users existe
    $stmt = $conn->query("SHOW TABLES LIKE 'users'");
    if ($stmt->rowCount() == 0) {
        echo "<p style='color: red;'>❌ La tabla 'users' no existe</p>";
        exit;
    }
    
    echo "<p style='color: green;'>✅ La tabla 'users' existe</p>";
    
    // Verificar estructura de la tabla users
    $stmt = $conn->query("DESCRIBE users");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h3>Estructura de la tabla users:</h3>";
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><th>Campo</th><th>Tipo</th><th>Nulo</th><th>Clave</th><th>Default</th></tr>";
    foreach ($columns as $column) {
        echo "<tr>";
        echo "<td>{$column['Field']}</td>";
        echo "<td>{$column['Type']}</td>";
        echo "<td>{$column['Null']}</td>";
        echo "<td>{$column['Key']}</td>";
        echo "<td>{$column['Default']}</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Verificar usuarios existentes
    $stmt = $conn->query("SELECT id, fullname, email, created_at FROM users ORDER BY id");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h3>Usuarios existentes:</h3>";
    if (count($users) > 0) {
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th>ID</th><th>Username</th><th>Email</th><th>Creado</th></tr>";
        foreach ($users as $user) {
            echo "<tr>";
            echo "<td>{$user['id']}</td>";
            echo "<td>{$user['fullname']}</td>";
            echo "<td>{$user['email']}</td>";
            echo "<td>{$user['created_at']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p style='color: orange;'>⚠️ No hay usuarios en la base de datos</p>";
    }
    
    // Verificar si hay usuarios con ID específicos
    $test_ids = [1, 2, 3, 4, 5];
    echo "<h3>Verificando IDs específicos:</h3>";
    foreach ($test_ids as $test_id) {
        $stmt = $conn->prepare("SELECT id, fullname FROM users WHERE id = ?");
        $stmt->execute([$test_id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user) {
            echo "<p style='color: green;'>✅ Usuario ID {$test_id} existe: {$user['fullname']}</p>";
        } else {
            echo "<p style='color: red;'>❌ Usuario ID {$test_id} no existe</p>";
        }
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}
?> 