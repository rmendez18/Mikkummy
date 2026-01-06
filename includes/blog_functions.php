<?php
/**
 * Funciones para manejar la carga y visualización de blogs
 * Compatible con modo desarrollo y producción
 * Actualizado para la estructura real de la tabla blog_posts
 */

require_once __DIR__ . '/../config/database.php';

/**
 * Obtiene todos los posts del blog con información del autor
 * @param int $limit Límite de posts a obtener (0 = sin límite)
 * @param int $offset Offset para paginación
 * @param string $category Categoría específica (opcional)
 * @param string $search Término de búsqueda (opcional)
 * @return array Array de posts
 */
function getBlogPosts($limit = 0, $offset = 0, $category = null, $search = null) {
    global $conn;
    
    try {
        $sql = "
            SELECT bp.*, u.fullname as author_name, u.email as author_email
            FROM blog_posts bp 
            LEFT JOIN users u ON bp.author_id = u.id 
            WHERE bp.status = 'published'
        ";
        
        $params = [];
        
        // Filtrar por categoría si se especifica
        if ($category && $category !== 'all') {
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
 * Obtiene un post específico por ID o slug
 * @param mixed $identifier ID o slug del post
 * @param string $type 'id' o 'slug'
 * @return array|null Post encontrado o null
 */
function getBlogPost($identifier, $type = 'id') {
    global $conn;
    
    try {
        $sql = "
            SELECT bp.*, u.fullname as author_name, u.email as author_email
            FROM blog_posts bp 
            LEFT JOIN users u ON bp.author_id = u.id 
            WHERE bp.status = 'published'
        ";
        
        if ($type === 'slug') {
            $sql .= " AND bp.slug = ?";
        } else {
            $sql .= " AND bp.id = ?";
        }
        
        $stmt = $conn->prepare($sql);
        $stmt->execute([$identifier]);
        
        $post = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($post) {
            // Incrementar las vistas si existe la columna
            incrementPostViews($post['id']);
        }
        
        return $post;
        
    } catch(PDOException $e) {
        error_log("Error al obtener post del blog: " . $e->getMessage());
        return null;
    }
}

/**
 * Obtiene las categorías únicas de los posts
 * @return array Array de categorías
 */
function getBlogCategories() {
    global $conn;
    
    try {
        $stmt = $conn->query("
            SELECT DISTINCT category, COUNT(*) as post_count 
            FROM blog_posts 
            WHERE status = 'published' 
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
 * Incrementa el contador de vistas de un post
 * @param int $postId ID del post
 */
function incrementPostViews($postId) {
    global $conn;
    
    try {
        // Verificar si la columna views existe
        $stmt = $conn->query("SHOW COLUMNS FROM blog_posts LIKE 'views'");
        if ($stmt->rowCount() > 0) {
            $stmt = $conn->prepare("UPDATE blog_posts SET views = views + 1 WHERE id = ?");
            $stmt->execute([$postId]);
        }
    } catch(PDOException $e) {
        error_log("Error al incrementar vistas del post: " . $e->getMessage());
    }
}

/**
 * Obtiene posts relacionados basados en categoría
 * @param int $currentPostId ID del post actual
 * @param string $category Categoría del post
 * @param int $limit Límite de posts relacionados
 * @return array Array de posts relacionados
 */
function getRelatedPosts($currentPostId, $category, $limit = 3) {
    global $conn;
    
    try {
        $stmt = $conn->prepare("
            SELECT bp.*, u.fullname as author_name
            FROM blog_posts bp 
            LEFT JOIN users u ON bp.author_id = u.id 
            WHERE bp.status = 'published' 
            AND bp.id != ? 
            AND bp.category = ?
            ORDER BY bp.created_at DESC
            LIMIT ?
        ");
        
        $stmt->execute([$currentPostId, $category, $limit]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
        
    } catch(PDOException $e) {
        error_log("Error al obtener posts relacionados: " . $e->getMessage());
        return [];
    }
}

/**
 * Obtiene el total de posts para paginación
 * @param string $category Categoría específica (opcional)
 * @param string $search Término de búsqueda (opcional)
 * @return int Total de posts
 */
function getTotalBlogPosts($category = null, $search = null) {
    global $conn;
    
    try {
        $sql = "SELECT COUNT(*) as total FROM blog_posts WHERE status = 'published'";
        $params = [];
        
        if ($category && $category !== 'all') {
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
        
        return $stmt->fetch(PDO::FETCH_ASSOC)['total'];
        
    } catch(PDOException $e) {
        error_log("Error al obtener total de posts: " . $e->getMessage());
        return 0;
    }
}

/**
 * Formatea la fecha para mostrar
 * @param string $date Fecha en formato MySQL
 * @return string Fecha formateada
 */
function formatBlogDate($date) {
    $timestamp = strtotime($date);
    $now = time();
    $diff = $now - $timestamp;
    
    if ($diff < 60) {
        return "Hace un momento";
    } elseif ($diff < 3600) {
        $minutes = floor($diff / 60);
        return "Hace {$minutes} minuto" . ($minutes > 1 ? 's' : '');
    } elseif ($diff < 86400) {
        $hours = floor($diff / 3600);
        return "Hace {$hours} hora" . ($hours > 1 ? 's' : '');
    } elseif ($diff < 604800) {
        $days = floor($diff / 86400);
        return "Hace {$days} día" . ($days > 1 ? 's' : '');
    } else {
        return date('d/m/Y', $timestamp);
    }
}

/**
 * Genera un excerpt del contenido
 * @param string $content Contenido completo
 * @param int $length Longitud máxima del excerpt
 * @return string Excerpt generado
 */
function generateExcerpt($content, $length = 150) {
    $content = strip_tags($content);
    if (strlen($content) <= $length) {
        return $content;
    }
    
    $excerpt = substr($content, 0, $length);
    $lastSpace = strrpos($excerpt, ' ');
    
    if ($lastSpace !== false) {
        $excerpt = substr($excerpt, 0, $lastSpace);
    }
    
    return $excerpt . '...';
}

/**
 * Obtiene la URL de la imagen del post
 * @param string $imageUrl URL de la imagen
 * @param string $fallbackUrl URL de imagen por defecto
 * @return string URL de la imagen
 */
function getPostImageUrl($imageUrl, $fallbackUrl = 'images/placeholder.jpg') {
    if (empty($imageUrl)) {
        return $fallbackUrl;
    }
    
    // Si es una URL completa, devolverla tal como está
    if (filter_var($imageUrl, FILTER_VALIDATE_URL)) {
        return $imageUrl;
    }
    
    // Si es una ruta relativa, verificar si existe
    $fullPath = __DIR__ . '/../' . $imageUrl;
    if (file_exists($fullPath)) {
        return $imageUrl;
    }
    
    return $fallbackUrl;
}

/**
 * Obtiene la URL de la imagen destacada del post (compatible con la estructura actual)
 * @param string $featuredImage URL de la imagen destacada
 * @param string $fallbackUrl URL de imagen por defecto
 * @return string URL de la imagen
 */
function getFeaturedImageUrl($featuredImage, $fallbackUrl = 'images/placeholder.jpg') {
    if (empty($featuredImage)) {
        return $fallbackUrl;
    }
    
    // Si es una URL completa, devolverla tal como está
    if (filter_var($featuredImage, FILTER_VALIDATE_URL)) {
        return $featuredImage;
    }
    
    // Si es una ruta relativa, verificar si existe
    $fullPath = __DIR__ . '/../uploads/blog/' . $featuredImage;
    if (file_exists($fullPath)) {
        return 'uploads/blog/' . $featuredImage;
    }
    
    return $fallbackUrl;
}

/**
 * Obtiene los posts más recientes para mostrar en la página principal
 * @param int $limit Número de posts a obtener (por defecto 3)
 * @return array Array de posts más recientes
 */
function getLatestBlogPosts($limit = 3) {
    global $conn;
    
    try {
        $sql = "
            SELECT bp.*, u.fullname as author_name
            FROM blog_posts bp 
            LEFT JOIN users u ON bp.author_id = u.id 
            WHERE bp.status = 'published'
            ORDER BY bp.created_at DESC
            LIMIT ?
        ";
        
        $stmt = $conn->prepare($sql);
        $stmt->execute([$limit]);
        
        $posts = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Agregar image_url basado en featured_image para compatibilidad
        foreach ($posts as &$post) {
            $post['image_url'] = $post['featured_image'];
        }
        
        return $posts;
        
    } catch(PDOException $e) {
        error_log("Error al obtener posts más recientes: " . $e->getMessage());
        return [];
    }
}
?> 