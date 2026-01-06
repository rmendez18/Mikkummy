<?php
/**
 * Archivo de prueba para verificar la funcionalidad de posts más recientes en index.php
 * Este archivo simula la carga de posts más recientes y muestra la información
 */

require_once 'includes/blog_functions.php';

echo "<!DOCTYPE html>";
echo "<html lang='es'>";
echo "<head>";
echo "<meta charset='UTF-8'>";
echo "<meta name='viewport' content='width=device-width, initial-scale=1.0'>";
echo "<title>Prueba - Posts Más Recientes en Index</title>";
echo "<style>";
echo "body { font-family: Arial, sans-serif; margin: 20px; }";
echo ".test-section { background: #f5f5f5; padding: 20px; margin: 20px 0; border-radius: 8px; }";
echo ".post-card { background: white; padding: 15px; margin: 10px 0; border-radius: 8px; border: 1px solid #ddd; }";
echo ".success { color: green; font-weight: bold; }";
echo ".error { color: red; font-weight: bold; }";
echo ".info { color: blue; font-weight: bold; }";
echo "</style>";
echo "</head>";
echo "<body>";

echo "<h1>🧪 Prueba - Posts Más Recientes en Index.php</h1>";

// 1. Verificar conexión a la base de datos
echo "<div class='test-section'>";
echo "<h2>1. Verificación de Conexión</h2>";
try {
    global $conn;
    if ($conn) {
        echo "<p class='success'>✅ Conexión a la base de datos exitosa</p>";
    } else {
        echo "<p class='error'>❌ Error: No se pudo conectar a la base de datos</p>";
    }
} catch (Exception $e) {
    echo "<p class='error'>❌ Error de conexión: " . $e->getMessage() . "</p>";
}
echo "</div>";

// 2. Verificar estructura de la tabla blog_posts
echo "<div class='test-section'>";
echo "<h2>2. Estructura de la Tabla blog_posts</h2>";
try {
    $stmt = $conn->query("DESCRIBE blog_posts");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<p class='info'>📋 Columnas encontradas:</p>";
    echo "<ul>";
    foreach ($columns as $column) {
        echo "<li><strong>{$column['Field']}</strong> - {$column['Type']} ({$column['Null']})</li>";
    }
    echo "</ul>";
} catch (Exception $e) {
    echo "<p class='error'>❌ Error al verificar estructura: " . $e->getMessage() . "</p>";
}
echo "</div>";

// 3. Verificar datos en la tabla
echo "<div class='test-section'>";
echo "<h2>3. Datos en la Tabla blog_posts</h2>";
try {
    $stmt = $conn->query("SELECT COUNT(*) as total FROM blog_posts");
    $total = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    echo "<p class='info'>📊 Total de posts en la tabla: <strong>{$total}</strong></p>";
    
    $stmt = $conn->query("SELECT COUNT(*) as published FROM blog_posts WHERE status = 'published'");
    $published = $stmt->fetch(PDO::FETCH_ASSOC)['published'];
    
    echo "<p class='info'>📊 Posts publicados: <strong>{$published}</strong></p>";
    
    if ($published > 0) {
        echo "<p class='success'>✅ Hay posts publicados disponibles</p>";
    } else {
        echo "<p class='error'>❌ No hay posts publicados</p>";
    }
} catch (Exception $e) {
    echo "<p class='error'>❌ Error al verificar datos: " . $e->getMessage() . "</p>";
}
echo "</div>";

// 4. Probar función getLatestBlogPosts
echo "<div class='test-section'>";
echo "<h2>4. Prueba de Función getLatestBlogPosts()</h2>";
try {
    $latestPosts = getLatestBlogPosts(3);
    
    if (!empty($latestPosts)) {
        echo "<p class='success'>✅ Función ejecutada correctamente</p>";
        echo "<p class='info'>📊 Posts obtenidos: <strong>" . count($latestPosts) . "</strong></p>";
        
        echo "<h3>Posts Más Recientes:</h3>";
        foreach ($latestPosts as $index => $post) {
            echo "<div class='post-card'>";
            echo "<h4>Post #" . ($index + 1) . "</h4>";
            echo "<p><strong>ID:</strong> {$post['id']}</p>";
            echo "<p><strong>Título:</strong> " . htmlspecialchars($post['title']) . "</p>";
            echo "<p><strong>Autor:</strong> " . htmlspecialchars($post['author_name'] ?? 'N/A') . "</p>";
            echo "<p><strong>Categoría:</strong> " . htmlspecialchars($post['category']) . "</p>";
            echo "<p><strong>Fecha:</strong> " . date('d/m/Y H:i', strtotime($post['created_at'])) . "</p>";
            echo "<p><strong>Estado:</strong> {$post['status']}</p>";
            echo "<p><strong>Imagen:</strong> " . ($post['featured_image'] ?: 'Sin imagen') . "</p>";
            echo "<p><strong>Excerpt:</strong> " . htmlspecialchars(generateExcerpt($post['content'], 100)) . "</p>";
            echo "</div>";
        }
    } else {
        echo "<p class='error'>❌ No se obtuvieron posts</p>";
    }
} catch (Exception $e) {
    echo "<p class='error'>❌ Error en la función: " . $e->getMessage() . "</p>";
}
echo "</div>";

// 5. Simular renderizado HTML
echo "<div class='test-section'>";
echo "<h2>5. Simulación de Renderizado HTML</h2>";
try {
    $latestPosts = getLatestBlogPosts(3);
    
    if (!empty($latestPosts)) {
        echo "<p class='success'>✅ Renderizado simulado exitoso</p>";
        echo "<div style='display: flex; gap: 20px; flex-wrap: wrap;'>";
        
        foreach ($latestPosts as $post) {
            echo "<div style='width: 300px; border: 1px solid #ddd; border-radius: 8px; padding: 15px;'>";
            echo "<div style='background: #f8f9fa; padding: 10px; border-radius: 4px; margin-bottom: 10px;'>";
            echo "<strong>" . date('d', strtotime($post['created_at'])) . "</strong><br>";
            echo "<small>" . date('M', strtotime($post['created_at'])) . "</small>";
            echo "</div>";
            
            if ($post['featured_image']) {
                echo "<img src='" . getPostImageUrl($post['featured_image']) . "' style='width: 100%; height: 150px; object-fit: cover; border-radius: 4px;' alt='Blog Image'>";
            } else {
                echo "<div style='width: 100%; height: 150px; background: #f0f0f0; border-radius: 4px; display: flex; align-items: center; justify-content: center;'>Sin imagen</div>";
            }
            
            echo "<h4 style='margin: 10px 0;'>" . htmlspecialchars($post['title']) . "</h4>";
            echo "<p style='font-size: 14px; color: #666;'>" . htmlspecialchars(generateExcerpt($post['content'], 120)) . "</p>";
            echo "<a href='blog.php?post={$post['id']}' style='color: #007bff; text-decoration: none;'>read more</a>";
            echo "</div>";
        }
        
        echo "</div>";
    } else {
        echo "<p class='error'>❌ No hay posts para renderizar</p>";
    }
} catch (Exception $e) {
    echo "<p class='error'>❌ Error en renderizado: " . $e->getMessage() . "</p>";
}
echo "</div>";

// 6. Verificar funciones auxiliares
echo "<div class='test-section'>";
echo "<h2>6. Verificación de Funciones Auxiliares</h2>";

// Probar generateExcerpt
$testContent = "Este es un contenido de prueba muy largo que debería ser cortado por la función generateExcerpt para mostrar solo una parte del texto y agregar puntos suspensivos al final.";
$excerpt = generateExcerpt($testContent, 50);
echo "<p><strong>generateExcerpt():</strong> " . htmlspecialchars($excerpt) . "</p>";

// Probar getPostImageUrl
$testImageUrl = "uploads/blog/test-image.jpg";
$imageUrl = getPostImageUrl($testImageUrl);
echo "<p><strong>getPostImageUrl():</strong> " . $imageUrl . "</p>";

// Probar formatBlogDate
$testDate = "2024-01-15 10:30:00";
$formattedDate = formatBlogDate($testDate);
echo "<p><strong>formatBlogDate():</strong> " . $formattedDate . "</p>";

echo "</div>";

// 7. Resumen y recomendaciones
echo "<div class='test-section'>";
echo "<h2>7. Resumen y Recomendaciones</h2>";

$latestPosts = getLatestBlogPosts(3);
$totalPosts = count($latestPosts);

if ($totalPosts > 0) {
    echo "<p class='success'>✅ La funcionalidad está lista para usar en index.php</p>";
    echo "<p class='info'>📋 Se mostrarán {$totalPosts} posts más recientes</p>";
    echo "<p class='info'>🔗 Los enlaces apuntarán a blog.php?post=ID</p>";
    echo "<p class='info'>🖼️ Las imágenes se cargarán desde la base de datos</p>";
} else {
    echo "<p class='error'>❌ No hay posts disponibles para mostrar</p>";
    echo "<p class='info'>💡 Recomendación: Crear algunos posts desde el dashboard</p>";
}

echo "<h3>Instrucciones para probar en index.php:</h3>";
echo "<ol>";
echo "<li>Abrir index.php en el navegador</li>";
echo "<li>Desplazarse a la sección 'Blog Post'</li>";
echo "<li>Verificar que se muestren los posts más recientes</li>";
echo "<li>Hacer clic en 'read more' para ir al post completo</li>";
echo "<li>Verificar que las imágenes se muestren correctamente</li>";
echo "</ol>";

echo "</div>";

echo "</body>";
echo "</html>";
?> 