<?php
session_start();
require_once 'config/database.php';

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

// Función para verificar si una columna existe en una tabla
function columnExists($conn, $tableName, $columnName) {
    try {
        $stmt = $conn->prepare("SHOW COLUMNS FROM `$tableName` LIKE ?");
        $stmt->execute([$columnName]);
        return $stmt->rowCount() > 0;
    } catch (PDOException $e) {
        return false;
    }
}

echo "<h1>Diagnóstico de Eliminación de Cuenta</h1>";

// Verificar conexión a la base de datos
try {
    $conn->query("SELECT 1");
    echo "<p style='color: green;'>✅ Conexión a la base de datos exitosa</p>";
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Error de conexión: " . $e->getMessage() . "</p>";
    exit;
}

// Verificar si el usuario está autenticado
if (!isset($_SESSION['user_id'])) {
    echo "<p style='color: orange;'>⚠️ No hay usuario autenticado</p>";
    echo "<p>Para probar la eliminación de cuenta, necesitas estar logueado.</p>";
    echo "<p><a href='login.php'>Ir al login</a></p>";
    exit;
}

$user_id = $_SESSION['user_id'];
echo "<p style='color: green;'>✅ Usuario autenticado: ID " . $user_id . "</p>";

// Verificar si el usuario existe en la base de datos
try {
    $stmt = $conn->prepare("SELECT id, name, email FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    
    if ($user) {
        echo "<p style='color: green;'>✅ Usuario encontrado en la base de datos</p>";
        echo "<p>Nombre: " . htmlspecialchars($user['name']) . "</p>";
        echo "<p>Email: " . htmlspecialchars($user['email']) . "</p>";
    } else {
        echo "<p style='color: red;'>❌ Usuario no encontrado en la base de datos</p>";
        exit;
    }
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Error al verificar usuario: " . $e->getMessage() . "</p>";
    exit;
}

// Lista de tablas que se intentan eliminar en delete_account.php
$tables_to_check = [
    'cart',
    'wishlist', 
    'order_items',
    'orders',
    'purchase_history',
    'user_memberships',
    'user_locations',
    'pets',
    'messages',
    'messages_chat',
    'notifications',
    'video_calls',
    'ice_candidates',
    'transaction_items',
    'transactions',
    'product_ratings',
    'users'
];

echo "<h2>Verificación de Tablas</h2>";

$missing_tables = [];
foreach ($tables_to_check as $table) {
    if (tableExists($conn, $table)) {
        echo "<p style='color: green;'>✅ Tabla '$table' existe</p>";
        
        // Verificar si hay registros del usuario en esta tabla
        try {
            $stmt = $conn->prepare("SELECT COUNT(*) FROM `$table` WHERE user_id = ?");
            $stmt->execute([$user_id]);
            $count = $stmt->fetchColumn();
            echo "<p style='color: blue;'>   - Registros del usuario: $count</p>";
        } catch (PDOException $e) {
            echo "<p style='color: orange;'>   - ⚠️ No se pudo verificar registros: " . $e->getMessage() . "</p>";
        }
    } else {
        echo "<p style='color: red;'>❌ Tabla '$table' NO existe</p>";
        $missing_tables[] = $table;
    }
}

if (!empty($missing_tables)) {
    echo "<h3>Tablas faltantes:</h3>";
    echo "<ul>";
    foreach ($missing_tables as $table) {
        echo "<li>$table</li>";
    }
    echo "</ul>";
}

// Probar la eliminación paso a paso
echo "<h2>Prueba de Eliminación Paso a Paso</h2>";

if (isset($_POST['test_delete'])) {
    try {
        $conn->beginTransaction();
        
        echo "<h3>Iniciando transacción...</h3>";
        
        // Probar cada eliminación individualmente
        $delete_operations = [
            'cart' => "DELETE FROM cart WHERE user_id = ?",
            'wishlist' => "DELETE FROM wishlist WHERE user_id = ?",
            'order_items' => "DELETE FROM order_items WHERE order_id IN (SELECT id FROM orders WHERE user_id = ?)",
            'orders' => "DELETE FROM orders WHERE user_id = ?",
            'purchase_history' => "DELETE FROM purchase_history WHERE user_id = ?",
            'user_memberships' => "DELETE FROM user_memberships WHERE user_id = ?",
            'user_locations' => "DELETE FROM user_locations WHERE user_id = ?",
            'pets' => "DELETE FROM pets WHERE user_id = ?",
            'messages' => "DELETE FROM messages WHERE user_id = ?",
            'messages_chat' => "DELETE FROM messages_chat WHERE user_id = ?",
            'notifications' => "DELETE FROM notifications WHERE user_id = ?",
            'video_calls' => "DELETE FROM video_calls WHERE user_id = ?",
            'ice_candidates' => "DELETE FROM ice_candidates WHERE user_id = ?",
            'transaction_items' => "DELETE FROM transaction_items WHERE transaction_id IN (SELECT id FROM transactions WHERE user_id = ?)",
            'transactions' => "DELETE FROM transactions WHERE user_id = ?",
            'product_ratings' => "DELETE FROM product_ratings WHERE user_id = ?",
            'users' => "DELETE FROM users WHERE id = ?"
        ];
        
        foreach ($delete_operations as $table => $query) {
            if (tableExists($conn, $table)) {
                try {
                    $stmt = $conn->prepare($query);
                    $stmt->execute([$user_id]);
                    $affected = $stmt->rowCount();
                    echo "<p style='color: green;'>✅ $table: $affected registros eliminados</p>";
                } catch (PDOException $e) {
                    echo "<p style='color: red;'>❌ Error en $table: " . $e->getMessage() . "</p>";
                    throw $e;
                }
            } else {
                echo "<p style='color: orange;'>⚠️ Saltando $table (tabla no existe)</p>";
            }
        }
        
        // Si llegamos aquí, todo funcionó
        $conn->rollBack(); // No eliminar realmente, solo probar
        echo "<p style='color: green;'>✅ Todas las operaciones de eliminación funcionaron correctamente</p>";
        echo "<p style='color: blue;'>ℹ️ Se hizo rollback para no eliminar realmente la cuenta</p>";
        
    } catch (PDOException $e) {
        $conn->rollBack();
        echo "<p style='color: red;'>❌ Error durante la eliminación: " . $e->getMessage() . "</p>";
        echo "<p style='color: blue;'>ℹ️ Se hizo rollback para mantener la integridad de los datos</p>";
    }
} else {
    echo "<form method='post'>";
    echo "<button type='submit' name='test_delete' style='background: #007cba; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer;'>Probar Eliminación (Sin Eliminar Realmente)</button>";
    echo "</form>";
}

echo "<h2>Información Adicional</h2>";
echo "<p><strong>Base de datos:</strong> " . DB_NAME . "</p>";
echo "<p><strong>Host:</strong> " . DB_HOST . "</p>";
echo "<p><strong>Usuario:</strong> " . DB_USER . "</p>";

// Verificar permisos de escritura en logs
$log_file = __DIR__ . '/logs/database_errors.log';
if (is_writable($log_file)) {
    echo "<p style='color: green;'>✅ Archivo de log es escribible</p>";
} else {
    echo "<p style='color: red;'>❌ Archivo de log NO es escribible</p>";
}

echo "<h2>Acciones Recomendadas</h2>";
echo "<ol>";
echo "<li>Si hay tablas faltantes, crear las tablas necesarias</li>";
echo "<li>Si hay errores de permisos, verificar permisos de archivos</li>";
echo "<li>Si hay errores de clave foránea, verificar la integridad de los datos</li>";
echo "<li>Revisar los logs de error para más detalles</li>";
echo "</ol>";

echo "<p><a href='delete_account.php' style='background: #dc3545; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Ir a Eliminación Real de Cuenta</a></p>";
?>
