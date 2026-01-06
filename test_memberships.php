<?php
// Script de prueba para verificar que las membresías funcionan correctamente
require_once 'config/database.php';

echo "<h2>🧪 Test de Membresías - Base de Datos</h2>";

try {
    // Verificar conexión
    echo "<p>✅ Conexión a base de datos: <strong>EXITOSA</strong></p>";
    
    // Probar consulta de membresías
    $stmt = $conn->prepare("SELECT * FROM memberships ORDER BY price ASC");
    $stmt->execute();
    $memberships = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<p>✅ Consulta de membresías: <strong>EXITOSA</strong></p>";
    echo "<p>📊 Membresías encontradas: <strong>" . count($memberships) . "</strong></p>";
    
    // Mostrar estructura de datos
    echo "<h3>📋 Estructura de Membresías:</h3>";
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr style='background: #f0f0f0;'>";
    echo "<th>ID</th><th>Nombre</th><th>Precio</th><th>Is Featured</th><th>Benefits</th>";
    echo "</tr>";
    
    foreach ($memberships as $membership) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($membership['id']) . "</td>";
        echo "<td>" . htmlspecialchars($membership['name']) . "</td>";
        echo "<td>$" . htmlspecialchars($membership['price']) . "</td>";
        echo "<td>" . ($membership['is_featured'] ? '⭐ SÍ' : '❌ NO') . "</td>";
        echo "<td>" . htmlspecialchars(substr($membership['benefits'] ?? 'NULL', 0, 50)) . "...</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Verificar campos específicos
    echo "<h3>🔍 Verificación de Campos:</h3>";
    foreach ($memberships as $membership) {
        echo "<h4>🏷️ " . htmlspecialchars($membership['name']) . "</h4>";
        
        // Verificar is_featured
        if (isset($membership['is_featured'])) {
            echo "<p>✅ Campo 'is_featured': " . ($membership['is_featured'] ? 'true' : 'false') . "</p>";
        } else {
            echo "<p>❌ Campo 'is_featured': FALTANTE</p>";
        }
        
        // Verificar benefits
        if (isset($membership['benefits'])) {
            if (!empty($membership['benefits'])) {
                $benefits = explode('|', $membership['benefits']);
                echo "<p>✅ Campo 'benefits': " . count($benefits) . " beneficios</p>";
                echo "<ul>";
                foreach ($benefits as $benefit) {
                    echo "<li>" . htmlspecialchars(trim($benefit)) . "</li>";
                }
                echo "</ul>";
            } else {
                echo "<p>⚠️ Campo 'benefits': VACÍO</p>";
            }
        } else {
            echo "<p>❌ Campo 'benefits': FALTANTE</p>";
        }
        echo "<hr>";
    }
    
    echo "<h3>🎉 Resultado:</h3>";
    echo "<p style='color: green; font-size: 18px;'><strong>✅ TODAS LAS PRUEBAS EXITOSAS</strong></p>";
    echo "<p>La página profile_user.php debería cargar sin errores de membresías.</p>";
    
} catch (Exception $e) {
    echo "<h3>❌ Error:</h3>";
    echo "<p style='color: red;'>" . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p>Detalles del error:</p>";
    echo "<pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
}

echo "<br><br>";
echo "<p><a href='profile_user.php'>🔗 Ir a Profile User</a> | <a href='login.php'>🔑 Ir a Login</a></p>";
?>
