<?php
/**
 * Script para verificar la estructura real de la tabla blog_posts
 * y ajustar las funciones según sea necesario
 */

require_once 'config/database.php';

echo "<h1>Verificación de Estructura de Tabla blog_posts</h1>";
echo "<style>
    body { font-family: Arial, sans-serif; margin: 20px; }
    .section { margin: 20px 0; padding: 15px; border: 1px solid #ddd; border-radius: 5px; }
    .success { background-color: #d4edda; border-color: #c3e6cb; }
    .error { background-color: #f8d7da; border-color: #f5c6cb; }
    .info { background-color: #d1ecf1; border-color: #bee5eb; }
    pre { background-color: #f8f9fa; padding: 10px; border-radius: 3px; overflow-x: auto; }
</style>";

// 1. Verificar estructura actual de la tabla
echo "<div class='section'>";
echo "<h2>1. Estructura Actual de la Tabla blog_posts</h2>";

try {
    $stmt = $conn->query("DESCRIBE blog_posts");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h3>Columnas actuales:</h3>";
    echo "<pre>";
    foreach ($columns as $column) {
        echo "{$column['Field']} - {$column['Type']} - {$column['Null']} - {$column['Key']} - {$column['Default']}\n";
    }
    echo "</pre>";
    
    // Crear array de columnas para facilitar la verificación
    $currentColumns = array_column($columns, 'Field');
    echo "<h3>Lista de columnas:</h3>";
    echo "<pre>" . implode(", ", $currentColumns) . "</pre>";
    
} catch (PDOException $e) {
    echo "<div class='error'>❌ Error al obtener estructura: " . $e->getMessage() . "</div>";
}
echo "</div>";

// 2. Verificar si faltan columnas necesarias
echo "<div class='section'>";
echo "<h2>2. Verificación de Columnas Necesarias</h2>";

$requiredColumns = [
    'id' => 'int(11) NOT NULL AUTO_INCREMENT',
    'title' => 'varchar(255) NOT NULL',
    'slug' => 'varchar(255) NOT NULL',
    'content' => 'text NOT NULL',
    'excerpt' => 'text',
    'image_url' => 'varchar(255)',
    'author_id' => 'int(11) NOT NULL',
    'category' => 'varchar(50) NOT NULL',
    'tags' => 'varchar(255)',
    'status' => 'tinyint(1) NOT NULL DEFAULT 1',
    'views' => 'int(11) NOT NULL DEFAULT 0',
    'created_at' => 'timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP',
    'updated_at' => 'timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP'
];

$missingColumns = [];
$existingColumns = [];

foreach ($requiredColumns as $column => $definition) {
    if (in_array($column, $currentColumns)) {
        $existingColumns[] = $column;
        echo "<div class='success'>✅ {$column}</div>";
    } else {
        $missingColumns[] = $column;
        echo "<div class='error'>❌ {$column} - FALTA</div>";
    }
}

echo "<h3>Resumen:</h3>";
echo "<div class='info'>Columnas existentes: " . count($existingColumns) . "</div>";
echo "<div class='info'>Columnas faltantes: " . count($missingColumns) . "</div>";

if (!empty($missingColumns)) {
    echo "<h3>Columnas que faltan:</h3>";
    echo "<pre>" . implode(", ", $missingColumns) . "</pre>";
}
echo "</div>";

// 3. Generar SQL para agregar columnas faltantes
if (!empty($missingColumns)) {
    echo "<div class='section'>";
    echo "<h2>3. SQL para Agregar Columnas Faltantes</h2>";
    echo "<div class='info'>Ejecuta estos comandos SQL para completar la estructura de la tabla:</div>";
    echo "<pre>";
    
    foreach ($missingColumns as $column) {
        $definition = $requiredColumns[$column];
        echo "ALTER TABLE blog_posts ADD COLUMN {$column} {$definition};\n";
    }
    
    // Agregar índices si es necesario
    if (!in_array('slug', $currentColumns)) {
        echo "\n-- Agregar índice único para slug\n";
        echo "ALTER TABLE blog_posts ADD UNIQUE KEY slug (slug);\n";
    }
    
    if (!in_array('author_id', $currentColumns)) {
        echo "\n-- Agregar clave foránea para author_id\n";
        echo "ALTER TABLE blog_posts ADD CONSTRAINT blog_posts_ibfk_1 FOREIGN KEY (author_id) REFERENCES users (id) ON DELETE CASCADE;\n";
    }
    
    echo "</pre>";
    echo "</div>";
}

// 4. Verificar datos existentes
echo "<div class='section'>";
echo "<h2>4. Datos Existentes</h2>";

try {
    $stmt = $conn->query("SELECT COUNT(*) as total FROM blog_posts");
    $totalPosts = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    echo "<div class='info'>📊 Total de posts en la tabla: <strong>{$totalPosts}</strong></div>";
    
    if ($totalPosts > 0) {
        echo "<h3>Ejemplo de posts existentes:</h3>";
        $stmt = $conn->query("SELECT * FROM blog_posts LIMIT 3");
        $posts = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($posts as $index => $post) {
            echo "<div style='margin: 10px 0; padding: 10px; border: 1px solid #ccc; border-radius: 5px;'>";
            echo "<strong>Post " . ($index + 1) . ":</strong><br>";
            foreach ($post as $key => $value) {
                $displayValue = is_null($value) ? 'NULL' : (strlen($value) > 100 ? substr($value, 0, 100) . '...' : $value);
                echo "{$key}: {$displayValue}<br>";
            }
            echo "</div>";
        }
    }
    
} catch (PDOException $e) {
    echo "<div class='error'>❌ Error al obtener datos: " . $e->getMessage() . "</div>";
}
echo "</div>";

// 5. Crear versión actualizada de las funciones
echo "<div class='section'>";
echo "<h2>5. Funciones Actualizadas</h2>";

echo "<div class='info'>Basado en la estructura actual, aquí están las funciones actualizadas:</div>";

$functionCode = '<?php
/**
 * Funciones actualizadas para manejar la carga y visualización de blogs
 * Compatible con la estructura actual de la tabla blog_posts
 */

require_once __DIR__ . \'/../config/database.php\';

/**
 * Obtiene todos los posts del blog con información del autor
 */
function getBlogPosts($limit = 0, $offset = 0, $category = null, $search = null) {
    global $conn;
    
    try {
        $sql = "
            SELECT bp.*, u.fullname as author_name, u.email as author_email
            FROM blog_posts bp 
            LEFT JOIN users u ON bp.author_id = u.id 
            WHERE bp.status = \'published\'
        ";
        
        $params = [];
        
        // Filtrar por categoría si se especifica
        if ($category && $category !== \'all\') {
            $sql .= " AND bp.category = ?";
            $params[] = $category;
        }
        
        // Filtrar por búsqueda si se especifica
        if ($search) {
            $sql .= " AND (bp.title LIKE ? OR bp.content LIKE ?)";
            $searchTerm = "%{$search}%";
            $params[] = $searchTerm;
            $params[] = $searchTerm;
        }
        
        $sql .= " ORDER BY bp.created_at DESC";
        
        // Aplicar límite y offset si se especifican
        if ($limit > 0) {
            $sql .= " LIMIT ?";
            $params[] = $limit;
            
            if ($offset > 0) {
                $sql .= " OFFSET ?";
                $params[] = $offset;
            }
        }
        
        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
        
    } catch(PDOException $e) {
        error_log("Error al obtener posts del blog: " . $e->getMessage());
        return [];
    }
}

/**
 * Obtiene las categorías únicas de los posts
 */
function getBlogCategories() {
    global $conn;
    
    try {
        $stmt = $conn->query("
            SELECT DISTINCT category, COUNT(*) as post_count 
            FROM blog_posts 
            WHERE status = \'published\' 
            GROUP BY category 
            ORDER BY category
        ");
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
        
    } catch(PDOException $e) {
        error_log("Error al obtener categorías del blog: " . $e->getMessage());
        return [];
    }
}

/**
 * Obtiene el total de posts para paginación
 */
function getTotalBlogPosts($category = null, $search = null) {
    global $conn;
    
    try {
        $sql = "SELECT COUNT(*) as total FROM blog_posts WHERE status = \'published\'";
        $params = [];
        
        if ($category && $category !== \'all\') {
            $sql .= " AND category = ?";
            $params[] = $category;
        }
        
        if ($search) {
            $sql .= " AND (title LIKE ? OR content LIKE ?)";
            $searchTerm = "%{$search}%";
            $params[] = $searchTerm;
            $params[] = $searchTerm;
        }
        
        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        
        return $stmt->fetch(PDO::FETCH_ASSOC)[\'total\'];
        
    } catch(PDOException $e) {
        error_log("Error al obtener total de posts: " . $e->getMessage());
        return 0;
    }
}

/**
 * Formatea la fecha para mostrar
 */
function formatBlogDate($date) {
    $timestamp = strtotime($date);
    $now = time();
    $diff = $now - $timestamp;
    
    if ($diff < 60) {
        return "Hace un momento";
    } elseif ($diff < 3600) {
        $minutes = floor($diff / 60);
        return "Hace {$minutes} minuto" . ($minutes > 1 ? \'s\' : \'\');
    } elseif ($diff < 86400) {
        $hours = floor($diff / 3600);
        return "Hace {$hours} hora" . ($hours > 1 ? \'s\' : \'\');
    } elseif ($diff < 604800) {
        $days = floor($diff / 86400);
        return "Hace {$days} día" . ($days > 1 ? \'s\' : \'\');
    } else {
        return date(\'d/m/Y\', $timestamp);
    }
}

/**
 * Genera un excerpt del contenido
 */
function generateExcerpt($content, $length = 150) {
    $content = strip_tags($content);
    if (strlen($content) <= $length) {
        return $content;
    }
    
    $excerpt = substr($content, 0, $length);
    $lastSpace = strrpos($excerpt, \' \');
    
    if ($lastSpace !== false) {
        $excerpt = substr($excerpt, 0, $lastSpace);
    }
    
    return $excerpt . \'...\';
}

/**
 * Obtiene la URL de la imagen del post
 */
function getPostImageUrl($imageUrl, $fallbackUrl = \'images/placeholder.jpg\') {
    if (empty($imageUrl)) {
        return $fallbackUrl;
    }
    
    // Si es una URL completa, devolverla tal como está
    if (filter_var($imageUrl, FILTER_VALIDATE_URL)) {
        return $imageUrl;
    }
    
    // Si es una ruta relativa, verificar si existe
    $fullPath = __DIR__ . \'/../\' . $imageUrl;
    if (file_exists($fullPath)) {
        return $imageUrl;
    }
    
    return $fallbackUrl;
}
?>';

echo "<pre>" . htmlspecialchars($functionCode) . "</pre>";
echo "</div>";

// 6. Recomendaciones
echo "<div class='section'>";
echo "<h2>6. Recomendaciones</h2>";

if (empty($missingColumns)) {
    echo "<div class='success'>";
    echo "<h3>🎉 La tabla blog_posts está completa</h3>";
    echo "<p>Puedes usar las funciones actualizadas para mostrar los blogs.</p>";
    echo "</div>";
} else {
    echo "<div class='error'>";
    echo "<h3>⚠️ Acciones necesarias:</h3>";
    echo "<ol>";
    echo "<li>Ejecuta los comandos SQL para agregar las columnas faltantes</li>";
    echo "<li>Actualiza el archivo includes/blog_functions.php con las funciones corregidas</li>";
    echo "<li>Verifica que los posts existentes tengan el estado correcto ('published')</li>";
    echo "<li>Ejecuta test_blog_functionality.php nuevamente</li>";
    echo "</ol>";
    echo "</div>";
}

echo "</div>";

echo "<div style='margin-top: 30px; padding: 15px; background-color: #e9ecef; border-radius: 5px;'>";
echo "<h3>🔧 Información de Debugging</h3>";
echo "<p><strong>PHP Version:</strong> " . phpversion() . "</p>";
echo "<p><strong>Database:</strong> " . ($conn->getAttribute(PDO::ATTR_SERVER_VERSION) ?? 'N/A') . "</p>";
echo "<p><strong>Current Time:</strong> " . date('Y-m-d H:i:s') . "</p>";
echo "</div>";
?> 