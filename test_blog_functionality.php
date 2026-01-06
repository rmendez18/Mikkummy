<?php
/**
 * Archivo de prueba para verificar la funcionalidad del blog
 * Este archivo prueba las funciones de blog y muestra información de debugging
 */

require_once 'config/database.php';
require_once 'includes/blog_functions.php';

echo "<h1>Prueba de Funcionalidad del Blog</h1>";
echo "<style>
    body { font-family: Arial, sans-serif; margin: 20px; }
    .test-section { margin: 20px 0; padding: 15px; border: 1px solid #ddd; border-radius: 5px; }
    .success { background-color: #d4edda; border-color: #c3e6cb; }
    .error { background-color: #f8d7da; border-color: #f5c6cb; }
    .info { background-color: #d1ecf1; border-color: #bee5eb; }
    pre { background-color: #f8f9fa; padding: 10px; border-radius: 3px; overflow-x: auto; }
</style>";

// 1. Probar conexión a la base de datos
echo "<div class='test-section'>";
echo "<h2>1. Prueba de Conexión a la Base de Datos</h2>";
try {
    $stmt = $conn->query("SELECT 1");
    echo "<div class='success'>✅ Conexión a la base de datos exitosa</div>";
} catch (PDOException $e) {
    echo "<div class='error'>❌ Error de conexión: " . $e->getMessage() . "</div>";
}
echo "</div>";

// 2. Verificar si la tabla blog_posts existe
echo "<div class='test-section'>";
echo "<h2>2. Verificación de la Tabla blog_posts</h2>";
try {
    $stmt = $conn->query("SHOW TABLES LIKE 'blog_posts'");
    $tableExists = $stmt->rowCount() > 0;
    
    if ($tableExists) {
        echo "<div class='success'>✅ La tabla blog_posts existe</div>";
        
        // Mostrar estructura de la tabla
        $stmt = $conn->query("DESCRIBE blog_posts");
        $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo "<h3>Estructura de la tabla:</h3>";
        echo "<pre>";
        foreach ($columns as $column) {
            echo "{$column['Field']} - {$column['Type']} - {$column['Null']} - {$column['Key']}\n";
        }
        echo "</pre>";
    } else {
        echo "<div class='error'>❌ La tabla blog_posts no existe</div>";
    }
} catch (PDOException $e) {
    echo "<div class='error'>❌ Error al verificar tabla: " . $e->getMessage() . "</div>";
}
echo "</div>";

// 3. Contar posts en la base de datos
echo "<div class='test-section'>";
echo "<h2>3. Conteo de Posts</h2>";
try {
    $totalPosts = getTotalBlogPosts();
    echo "<div class='info'>📊 Total de posts en la base de datos: <strong>{$totalPosts}</strong></div>";
    
    if ($totalPosts == 0) {
        echo "<div class='error'>⚠️ No hay posts en la base de datos. Esto puede ser normal si aún no se han creado posts desde el dashboard.</div>";
    }
} catch (Exception $e) {
    echo "<div class='error'>❌ Error al contar posts: " . $e->getMessage() . "</div>";
}
echo "</div>";

// 4. Obtener posts de ejemplo
echo "<div class='test-section'>";
echo "<h2>4. Posts Disponibles</h2>";
try {
    $posts = getBlogPosts(5); // Obtener solo 5 posts para la prueba
    
    if (empty($posts)) {
        echo "<div class='info'>📝 No hay posts disponibles para mostrar</div>";
    } else {
        echo "<div class='success'>✅ Se encontraron " . count($posts) . " posts</div>";
        echo "<h3>Posts disponibles:</h3>";
        foreach ($posts as $index => $post) {
            echo "<div style='margin: 10px 0; padding: 10px; border: 1px solid #ccc; border-radius: 5px;'>";
            echo "<strong>Post " . ($index + 1) . ":</strong><br>";
            echo "ID: {$post['id']}<br>";
            echo "Título: {$post['title']}<br>";
            echo "Categoría: {$post['category']}<br>";
            echo "Autor: " . ($post['author_name'] ?? 'N/A') . "<br>";
            echo "Fecha: " . formatBlogDate($post['created_at']) . "<br>";
            echo "Vistas: {$post['views']}<br>";
            echo "Estado: " . ($post['status'] ? 'Activo' : 'Inactivo') . "<br>";
            echo "Imagen: " . ($post['image_url'] ?: 'Sin imagen') . "<br>";
            echo "</div>";
        }
    }
} catch (Exception $e) {
    echo "<div class='error'>❌ Error al obtener posts: " . $e->getMessage() . "</div>";
}
echo "</div>";

// 5. Obtener categorías
echo "<div class='test-section'>";
echo "<h2>5. Categorías Disponibles</h2>";
try {
    $categories = getBlogCategories();
    
    if (empty($categories)) {
        echo "<div class='info'>📝 No hay categorías disponibles</div>";
    } else {
        echo "<div class='success'>✅ Se encontraron " . count($categories) . " categorías</div>";
        echo "<h3>Categorías:</h3>";
        foreach ($categories as $category) {
            echo "<div style='margin: 5px 0;'>";
            echo "• {$category['category']} ({$category['post_count']} posts)";
            echo "</div>";
        }
    }
} catch (Exception $e) {
    echo "<div class='error'>❌ Error al obtener categorías: " . $e->getMessage() . "</div>";
}
echo "</div>";

// 6. Probar función de búsqueda
echo "<div class='test-section'>";
echo "<h2>6. Prueba de Búsqueda</h2>";
try {
    $searchResults = getBlogPosts(3, 0, null, 'cuidados');
    echo "<div class='info'>🔍 Búsqueda de 'cuidados': " . count($searchResults) . " resultados</div>";
    
    if (!empty($searchResults)) {
        echo "<h3>Resultados de búsqueda:</h3>";
        foreach ($searchResults as $post) {
            echo "<div style='margin: 5px 0;'>";
            echo "• {$post['title']}";
            echo "</div>";
        }
    }
} catch (Exception $e) {
    echo "<div class='error'>❌ Error en búsqueda: " . $e->getMessage() . "</div>";
}
echo "</div>";

// 7. Probar función de filtro por categoría
echo "<div class='test-section'>";
echo "<h2>7. Prueba de Filtro por Categoría</h2>";
try {
    $categories = getBlogCategories();
    if (!empty($categories)) {
        $firstCategory = $categories[0]['category'];
        $filteredPosts = getBlogPosts(3, 0, $firstCategory, null);
        echo "<div class='info'>📂 Filtro por categoría '{$firstCategory}': " . count($filteredPosts) . " resultados</div>";
        
        if (!empty($filteredPosts)) {
            echo "<h3>Posts filtrados:</h3>";
            foreach ($filteredPosts as $post) {
                echo "<div style='margin: 5px 0;'>";
                echo "• {$post['title']} ({$post['category']})";
                echo "</div>";
            }
        }
    } else {
        echo "<div class='info'>📝 No hay categorías para probar el filtro</div>";
    }
} catch (Exception $e) {
    echo "<div class='error'>❌ Error en filtro: " . $e->getMessage() . "</div>";
}
echo "</div>";

// 8. Probar funciones de utilidad
echo "<div class='test-section'>";
echo "<h2>8. Prueba de Funciones de Utilidad</h2>";

// Probar formatBlogDate
$testDate = date('Y-m-d H:i:s');
$formattedDate = formatBlogDate($testDate);
echo "<div class='info'>📅 Formateo de fecha: '{$testDate}' → '{$formattedDate}'</div>";

// Probar generateExcerpt
$testContent = "Este es un contenido de prueba muy largo que debería ser cortado para crear un excerpt. Debería mostrar solo una parte del texto y agregar puntos suspensivos al final.";
$excerpt = generateExcerpt($testContent, 50);
echo "<div class='info'>📝 Excerpt generado: '{$excerpt}'</div>";

// Probar getPostImageUrl
$testImageUrl = "images/blog1.jpg";
$imageUrl = getPostImageUrl($testImageUrl);
echo "<div class='info'>🖼️ URL de imagen: '{$testImageUrl}' → '{$imageUrl}'</div>";

echo "</div>";

// 9. Verificar archivos necesarios
echo "<div class='test-section'>";
echo "<h2>9. Verificación de Archivos</h2>";

$requiredFiles = [
    'config/database.php',
    'includes/blog_functions.php',
    'blog.php',
    'images/placeholder.jpg'
];

foreach ($requiredFiles as $file) {
    if (file_exists($file)) {
        echo "<div class='success'>✅ {$file}</div>";
    } else {
        echo "<div class='error'>❌ {$file} (no encontrado)</div>";
    }
}
echo "</div>";

// 10. Resumen y recomendaciones
echo "<div class='test-section'>";
echo "<h2>10. Resumen y Recomendaciones</h2>";

$totalPosts = getTotalBlogPosts();
if ($totalPosts == 0) {
    echo "<div class='info'>";
    echo "<h3>📋 Para que el blog funcione correctamente:</h3>";
    echo "<ol>";
    echo "<li>Accede al dashboard como administrador</li>";
    echo "<li>Ve a la sección de Blog</li>";
    echo "<li>Crea algunos posts de prueba</li>";
    echo "<li>Verifica que los posts tengan estado 'Activo'</li>";
    echo "<li>Asigna imágenes a los posts</li>";
    echo "<li>Visita blog.php para ver los posts</li>";
    echo "</ol>";
    echo "</div>";
} else {
    echo "<div class='success'>";
    echo "<h3>🎉 El blog está funcionando correctamente</h3>";
    echo "<p>Hay {$totalPosts} posts disponibles. Puedes visitar <a href='blog.php'>blog.php</a> para verlos.</p>";
    echo "</div>";
}

echo "</div>";

echo "<div style='margin-top: 30px; padding: 15px; background-color: #e9ecef; border-radius: 5px;'>";
echo "<h3>🔧 Información de Debugging</h3>";
echo "<p><strong>PHP Version:</strong> " . phpversion() . "</p>";
echo "<p><strong>Server:</strong> " . ($_SERVER['SERVER_SOFTWARE'] ?? 'N/A') . "</p>";
echo "<p><strong>Database:</strong> " . ($conn->getAttribute(PDO::ATTR_SERVER_VERSION) ?? 'N/A') . "</p>";
echo "<p><strong>Current Time:</strong> " . date('Y-m-d H:i:s') . "</p>";
echo "</div>";
?> 