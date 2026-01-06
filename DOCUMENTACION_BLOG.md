# Documentación del Sistema de Blog

## Descripción General

El sistema de blog permite mostrar posts creados desde el dashboard en la página `blog.php`. Los posts se almacenan en la tabla `blog_posts` de la base de datos y se pueden visualizar tanto en modo desarrollo como en producción.

## Estructura de Archivos

### Archivos Principales

1. **`blog.php`** - Página principal del blog donde se muestran los posts
2. **`includes/blog_functions.php`** - Funciones para manejar la lógica del blog
3. **`test_blog_functionality.php`** - Archivo de prueba para verificar la funcionalidad
4. **`database/blog_posts.sql`** - Estructura de la tabla de posts

### Archivos del Dashboard

1. **`dashboard/blog.php`** - Panel de administración para crear y gestionar posts

## Estructura de la Base de Datos

### Tabla `blog_posts`

```sql
CREATE TABLE `blog_posts` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `title` varchar(255) NOT NULL,
    `slug` varchar(255) NOT NULL,
    `content` text NOT NULL,
    `excerpt` text,
    `image_url` varchar(255),
    `author_id` int(11) NOT NULL,
    `category` varchar(50) NOT NULL,
    `tags` varchar(255),
    `status` tinyint(1) NOT NULL DEFAULT '1',
    `views` int(11) NOT NULL DEFAULT '0',
    `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `slug` (`slug`),
    KEY `author_id` (`author_id`),
    CONSTRAINT `blog_posts_ibfk_1` FOREIGN KEY (`author_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
);
```

## Funciones Disponibles

### En `includes/blog_functions.php`

#### 1. `getBlogPosts($limit, $offset, $category, $search)`
Obtiene posts del blog con filtros opcionales.

**Parámetros:**
- `$limit` (int): Límite de posts a obtener (0 = sin límite)
- `$offset` (int): Offset para paginación
- `$category` (string): Categoría específica (opcional)
- `$search` (string): Término de búsqueda (opcional)

**Retorna:** Array de posts

#### 2. `getBlogPost($identifier, $type)`
Obtiene un post específico por ID o slug.

**Parámetros:**
- `$identifier` (mixed): ID o slug del post
- `$type` (string): 'id' o 'slug'

**Retorna:** Array del post o null

#### 3. `getBlogCategories()`
Obtiene las categorías únicas de los posts.

**Retorna:** Array de categorías con conteo de posts

#### 4. `getTotalBlogPosts($category, $search)`
Obtiene el total de posts para paginación.

**Parámetros:**
- `$category` (string): Categoría específica (opcional)
- `$search` (string): Término de búsqueda (opcional)

**Retorna:** Número total de posts

#### 5. `formatBlogDate($date)`
Formatea la fecha para mostrar de forma amigable.

**Parámetros:**
- `$date` (string): Fecha en formato MySQL

**Retorna:** Fecha formateada (ej: "Hace 2 días")

#### 6. `generateExcerpt($content, $length)`
Genera un excerpt del contenido.

**Parámetros:**
- `$content` (string): Contenido completo
- `$length` (int): Longitud máxima del excerpt

**Retorna:** Excerpt generado

#### 7. `getPostImageUrl($imageUrl, $fallbackUrl)`
Obtiene la URL de la imagen del post con fallback.

**Parámetros:**
- `$imageUrl` (string): URL de la imagen
- `$fallbackUrl` (string): URL de imagen por defecto

**Retorna:** URL de la imagen válida

## Características del Blog

### 1. Paginación
- Muestra 9 posts por página
- Navegación entre páginas
- Mantiene filtros y búsquedas al cambiar de página

### 2. Filtros
- Filtro por categorías
- Búsqueda por título, contenido y excerpt
- Combinación de filtros y búsqueda

### 3. Visualización
- Diseño responsive con Bootstrap 5
- Cards con imágenes, títulos y excerpts
- Modal para ver posts completos
- Contador de vistas
- Información del autor

### 4. Funcionalidades
- Incremento automático de vistas
- Formateo de fechas relativo
- Manejo de imágenes con fallback
- Compatibilidad con modo desarrollo y producción

## Cómo Usar

### 1. Crear Posts desde el Dashboard

1. Accede al dashboard como administrador
2. Ve a la sección "Blog"
3. Haz clic en "Nuevo Post"
4. Completa los campos:
   - Título
   - Contenido
   - Categoría
   - Imagen (opcional)
   - Tags (opcional)
5. Guarda el post

### 2. Ver Posts en el Blog

1. Visita `blog.php`
2. Los posts se mostrarán automáticamente
3. Usa los filtros para buscar por categoría
4. Usa la búsqueda para encontrar posts específicos
5. Haz clic en "Ver más" para leer el post completo

### 3. Personalizar el Blog

#### Cambiar Posts por Página
En `blog.php`, línea 15:
```php
$postsPerPage = 9; // Cambiar este número
```

#### Cambiar Estilos
Los estilos están en la sección `<style>` de `blog.php`. Puedes modificar:
- Colores principales (variables CSS)
- Tamaños de cards
- Espaciado
- Tipografías

#### Agregar Nuevas Funcionalidades
1. Crea nuevas funciones en `includes/blog_functions.php`
2. Incluye la lógica en `blog.php`
3. Agrega los estilos correspondientes

## Compatibilidad

### Modo Desarrollo
- Usa la base de datos local
- Logs de error habilitados
- Debugging disponible

### Modo Producción
- Usa la base de datos de producción
- Manejo de errores optimizado
- Sin logs de debugging

## Archivos de Prueba

### `test_blog_functionality.php`
Este archivo verifica:
1. Conexión a la base de datos
2. Existencia de la tabla blog_posts
3. Conteo de posts
4. Funcionamiento de las funciones
5. Categorías disponibles
6. Búsqueda y filtros
7. Funciones de utilidad

**Para usar:**
1. Accede a `test_blog_functionality.php` en tu navegador
2. Revisa los resultados de cada prueba
3. Sigue las recomendaciones si hay errores

## Solución de Problemas

### Problema: No se muestran posts
**Solución:**
1. Verifica que la tabla `blog_posts` existe
2. Confirma que hay posts con `status = 1`
3. Revisa los logs de error
4. Ejecuta `test_blog_functionality.php`

### Problema: Error de conexión a la base de datos
**Solución:**
1. Verifica la configuración en `config/database.php`
2. Confirma que el servidor MySQL está funcionando
3. Revisa las credenciales de la base de datos

### Problema: Las imágenes no se muestran
**Solución:**
1. Verifica que las rutas de las imágenes son correctas
2. Confirma que los archivos existen en el servidor
3. Revisa los permisos de los archivos
4. La función `getPostImageUrl()` maneja fallbacks automáticamente

### Problema: La búsqueda no funciona
**Solución:**
1. Verifica que la función `getBlogPosts()` recibe el parámetro de búsqueda
2. Confirma que los posts tienen contenido en los campos buscables
3. Revisa los logs de error

## Mejoras Futuras

### Sugerencias de Mejora
1. **Comentarios en posts**: Sistema de comentarios para los usuarios
2. **Posts relacionados**: Mostrar posts similares al final de cada post
3. **Compartir en redes sociales**: Botones para compartir posts
4. **Newsletter**: Suscripción a nuevos posts
5. **SEO mejorado**: Meta tags dinámicos para cada post
6. **Caché**: Implementar caché para mejorar el rendimiento
7. **API REST**: Crear endpoints para consumir el blog desde otras aplicaciones

### Implementación de Comentarios
```sql
CREATE TABLE `blog_comments` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `post_id` int(11) NOT NULL,
    `user_id` int(11) NOT NULL,
    `comment` text NOT NULL,
    `status` tinyint(1) NOT NULL DEFAULT '1',
    `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `post_id` (`post_id`),
    KEY `user_id` (`user_id`),
    CONSTRAINT `blog_comments_ibfk_1` FOREIGN KEY (`post_id`) REFERENCES `blog_posts` (`id`) ON DELETE CASCADE,
    CONSTRAINT `blog_comments_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
);
```

## Conclusión

El sistema de blog está completamente funcional y listo para usar. Proporciona una base sólida para mostrar contenido creado desde el dashboard, con características como paginación, búsqueda, filtros y un diseño responsive.

Para comenzar a usar el blog:
1. Ejecuta `test_blog_functionality.php` para verificar que todo funciona
2. Crea algunos posts desde el dashboard
3. Visita `blog.php` para ver los posts
4. Personaliza según tus necesidades

El sistema es escalable y puede ser extendido fácilmente con nuevas funcionalidades según los requerimientos del proyecto. 