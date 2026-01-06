<?php
session_start();
require_once '../config/database.php';

// Verificar si el usuario está logueado y es administrador
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 1) {
    header('Location: ../login.php');
    exit;
}

// Obtener estadísticas del blog
try {
    // Total de posts
    $stmt = $conn->query("SELECT COUNT(*) as total FROM blog_posts");
    $total_posts = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

    // Posts por categoría
    $stmt = $conn->query("
        SELECT category, COUNT(*) as total,
               SUM(CASE WHEN status = 'published' THEN 1 ELSE 0 END) as published
        FROM blog_posts 
        GROUP BY category
    ");
    $posts_by_category = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Posts por estado
    $stmt = $conn->query("
        SELECT status, COUNT(*) as total
        FROM blog_posts 
        GROUP BY status
    ");
    $posts_by_status = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Últimos posts
    $stmt = $conn->query("
        SELECT p.*, u.fullname as author_name 
        FROM blog_posts p
        JOIN users u ON p.author_id = u.id
        ORDER BY p.created_at DESC
        LIMIT 5
    ");
    $recent_posts = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log("Error al obtener estadísticas del blog: " . $e->getMessage());
    $total_posts = 0;
    $posts_by_category = [];
    $posts_by_status = [];
    $recent_posts = [];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <title>Blog - Waggy</title>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/jpeg" href="../images/logo.jpeg">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" type="text/css" href="../css/vendor.css">
    <link rel="stylesheet" type="text/css" href="../style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Chilanka&family=Montserrat:wght@300;400;500&display=swap" rel="stylesheet">
    <script src="https://code.iconify.design/iconify-icon/1.0.7/iconify-icon.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --primary-color: #FF6B6B;
            --secondary-color: #4ECDC4;
            --dark-color: #2C3E50;
            --light-color: #F7F7F7;
        }
        
        body {
            font-family: 'Montserrat', sans-serif;
            background-color: var(--light-color);
        }
        
        .sidebar {
            background-color: var(--dark-color);
            min-height: 100vh;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        
        .nav-link {
            color: var(--light-color) !important;
            padding: 10px 20px;
            margin: 5px 0;
            border-radius: 5px;
            transition: all 0.3s ease;
        }
        
        .nav-link:hover, .nav-link.active {
            background-color: var(--primary-color);
            color: white !important;
        }
        
        .nav-link iconify-icon {
            margin-right: 10px;
        }
        
        .card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 0 15px rgba(0,0,0,0.1);
            transition: transform 0.3s ease;
        }
        
        .card:hover {
            transform: translateY(-5px);
        }
        
        .card-title {
            color: var(--dark-color);
            font-weight: 500;
        }
        
        .stat-card {
            background: linear-gradient(45deg, var(--primary-color), var(--secondary-color));
            color: white;
        }
        
        .stat-card .card-title {
            color: white;
        }
        
        .stat-number {
            font-size: 2rem;
            font-weight: bold;
        }
        
        .chart-container {
            position: relative;
            margin: 20px 0;
            padding: 20px;
            background: white;
            border-radius: 10px;
            box-shadow: 0 0 15px rgba(0,0,0,0.1);
            height: 400px;
            display: flex;
            flex-direction: column;
        }
        
        .chart-wrapper {
            position: relative;
            height: calc(100% - 60px);
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .chart-container canvas {
            max-width: 100%;
            max-height: 100%;
            margin: auto;
        }

        .chart-container h3 {
            margin-bottom: 20px;
            color: var(--dark-color);
            font-size: 1.2rem;
            font-weight: 500;
        }
        
        .table th {
            background-color: var(--dark-color);
            color: white;
        }
        
        @media (max-width: 768px) {
            .sidebar {
                position: fixed;
                top: 0;
                left: -100%;
                width: 250px;
                z-index: 1000;
                transition: all 0.3s ease;
            }
            
            .sidebar.show {
                left: 0;
            }
            
            main {
                margin-left: 0 !important;
            }
        }

        /* Estilos para el modal de nuevo post */
        .modal-lg {
            max-width: 800px;
        }

        .modal-content {
            border-radius: 15px;
            border: none;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
            max-height: 90vh;
            overflow-y: auto;
        }

        .modal-header {
            background-color: var(--dark-color);
            color: white;
            border-radius: 15px 15px 0 0;
            padding: 1.5rem;
            border-bottom: none;
            position: sticky;
            top: 0;
            z-index: 1;
        }

        .modal-body {
            padding: 2rem;
            max-height: calc(90vh - 140px);
            overflow-y: auto;
        }

        .modal-footer {
            padding: 1.5rem;
            border-top: 1px solid #eee;
            position: sticky;
            bottom: 0;
            background: white;
            z-index: 1;
        }

        .form-label {
            font-weight: 500;
            color: var(--dark-color);
            margin-bottom: 0.5rem;
            font-size: 0.95rem;
        }

        .form-control, .form-select {
            border-radius: 8px;
            border: 1px solid #ddd;
            padding: 0.75rem 1rem;
            transition: all 0.3s ease;
            font-size: 0.95rem;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(255, 107, 107, 0.25);
        }

        .form-text {
            color: #666;
            font-size: 0.85rem;
            margin-top: 0.5rem;
        }

        .image-preview {
            width: 100%;
            height: 200px;
            border-radius: 8px;
            overflow: hidden;
            margin-top: 1rem;
            display: none;
            border: 2px dashed #ddd;
        }

        .image-preview img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        #postContent, #edit_content {
            min-height: 300px;
            resize: vertical;
            max-height: 400px;
            overflow-y: auto;
            padding: 1rem;
            line-height: 1.6;
        }

        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.3s ease;
            min-width: 120px;
        }

        .btn-secondary {
            background-color: #6c757d;
            border-color: #6c757d;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.3s ease;
            min-width: 120px;
        }

        /* Estilos responsivos mejorados */
        @media (max-width: 768px) {
            .modal-body {
                padding: 1rem;
            }

            .form-control, .form-select {
                padding: 0.5rem 0.75rem;
            }

            .btn-primary, .btn-secondary {
                padding: 0.5rem 1rem;
                width: 100%;
                margin-bottom: 0.5rem;
            }

            .image-preview {
                height: 150px;
            }

            #postContent, #edit_content {
                min-height: 200px;
                max-height: 300px;
            }
        }

        /* Estilos para el scrollbar del modal */
        .modal-body::-webkit-scrollbar {
            width: 8px;
        }

        .modal-body::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 4px;
        }

        .modal-body::-webkit-scrollbar-thumb {
            background: #888;
            border-radius: 4px;
        }

        .modal-body::-webkit-scrollbar-thumb:hover {
            background: #555;
        }
    </style>
</head>
<body>
    <!-- Navbar para móviles -->
    <nav class="navbar navbar-expand-xl navbar-dark bg-dark d-xl-none">
        <div class="container-fluid">
            <a class="navbar-brand" href="#">
                <img src="../images/logo.jpeg" alt="logo" height="40">
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#sidebar">
                <iconify-icon icon="mdi:menu" class="text-white"></iconify-icon>
            </button>
        </div>
    </nav>

    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <nav id="sidebar" class="col-xl-2 d-none d-xl-block sidebar">
                <div class="position-sticky">
                    <div class="text-center py-4">
                        <img src="../images/logo.jpeg" alt="logo" height="60" class="rounded-circle">
                    </div>
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link" href="index.php">
                                <iconify-icon icon="mdi:view-dashboard"></iconify-icon>
                                Inicio
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="admin.php">
                                <iconify-icon icon="mdi:account-supervisor"></iconify-icon>
                                Administradores
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="users.php">
                                <iconify-icon icon="mdi:account-group"></iconify-icon>
                                Usuarios
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="products.php">
                                <iconify-icon icon="mdi:package-variant"></iconify-icon>
                                <span>Productos</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="memberships.php">
                                <i class="fas fa-id-card"></i>
                                <span>Membresías</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="marketing.php">
                                <iconify-icon icon="mdi:bullhorn"></iconify-icon>
                                Marketing
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="chat.php">
                                <iconify-icon icon="mdi:bullhorn"></iconify-icon>
                                Chat
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="pets.php">
                                <iconify-icon icon="mdi:paw"></iconify-icon>
                                Mascotas
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="blog.php">
                                <iconify-icon icon="mdi:post"></iconify-icon>
                                Blog
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="orders.php">
                                <iconify-icon icon="mdi:cart"></iconify-icon>
                                Pedidos
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="../logout.php">
                                <iconify-icon icon="mdi:logout"></iconify-icon>
                                Cerrar Sesión
                            </a>
                        </li>
                    </ul>
                </div>
            </nav>

            <!-- Contenido principal -->
            <main class="col-lg-10 ms-lg-auto px-4 py-5">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>Blog</h2>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addPostModal">
                        <iconify-icon icon="mdi:plus"></iconify-icon>
                        Nuevo Post
                    </button>
                </div>

                <!-- Tarjetas de estadísticas -->
                <div class="row mb-4">
                    <div class="col-md-4">
                        <div class="card stat-card">
                            <div class="card-body">
                                <h5 class="card-title">Total de Posts</h5>
                                <div class="stat-number"><?php echo $total_posts; ?></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card stat-card">
                            <div class="card-body">
                                <h5 class="card-title">Categorías</h5>
                                <div class="stat-number"><?php echo count($posts_by_category); ?></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card stat-card">
                            <div class="card-body">
                                <h5 class="card-title">Posts Publicados</h5>
                                <div class="stat-number">
                                    <?php 
                                    $published = array_filter($posts_by_status, function($post) {
                                        return $post['status'] === 'published';
                                    });
                                    echo count($published) > 0 ? $published[0]['total'] : 0;
                                    ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Gráficas y tablas -->
                <div class="row">
                    <!-- Gráfica de posts por categoría -->
                    <div class="col-md-6">
                        <div class="chart-container">
                            <h3 class="card-title mb-4">Posts por Categoría</h3>
                            <div class="chart-wrapper">
                                <canvas id="postCategoryChart"></canvas>
                            </div>
                        </div>
                    </div>

                    <!-- Gráfica de posts por estado -->
                    <div class="col-md-6">
                        <div class="chart-container">
                            <h3 class="card-title mb-4">Posts por Estado</h3>
                            <div class="chart-wrapper">
                                <canvas id="postStatusChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tabla de últimos posts -->
                <div class="row mt-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="card-title mb-0">Últimos Posts</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Título</th>
                                                <th>Categoría</th>
                                                <th>Autor</th>
                                                <th>Estado</th>
                                                <th>Fecha</th>
                                                <th>Acciones</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($recent_posts as $post): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($post['title']); ?></td>
                                                <td><?php echo htmlspecialchars($post['category']); ?></td>
                                                <td><?php echo htmlspecialchars($post['author_name']); ?></td>
                                                <td>
                                                    <span class="badge bg-<?php echo $post['status'] === 'published' ? 'success' : 'warning'; ?>">
                                                        <?php echo ucfirst($post['status']); ?>
                                                    </span>
                                                </td>
                                                <td><?php echo date('d/m/Y', strtotime($post['created_at'])); ?></td>
                                                <td>
                                                    <button class="btn btn-sm btn-primary" onclick="editPost(<?php echo $post['id']; ?>)">
                                                        <iconify-icon icon="mdi:pencil"></iconify-icon>
                                                    </button>
                                                    <button class="btn btn-sm btn-danger" onclick="deletePost(<?php echo $post['id']; ?>)">
                                                        <iconify-icon icon="mdi:delete"></iconify-icon>
                                                    </button>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Modal para nuevo post -->
    <div class="modal fade" id="addPostModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Nuevo Post</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="postForm">
                        <div class="mb-3">
                            <label for="postTitle" class="form-label">Título</label>
                            <input type="text" class="form-control" id="postTitle" name="title" required>
                        </div>
                        <div class="mb-3">
                            <label for="postCategory" class="form-label">Categoría</label>
                            <select class="form-select" id="postCategory" name="category" required>
                                <option value="">Seleccione una categoría</option>
                                <option value="cuidados">Cuidados</option>
                                <option value="alimentacion">Alimentación</option>
                                <option value="razas">Razas</option>
                                <option value="salud">Salud</option>
                                <option value="entrenamiento">Entrenamiento</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="featuredImage" class="form-label">Imagen Destacada</label>
                            <input type="file" class="form-control" id="featuredImage" name="featured_image" accept="image/*">
                            <div class="form-text">Formatos permitidos: JPG, PNG, GIF. Tamaño máximo: 5MB</div>
                        </div>
                        <div class="mb-3">
                            <label for="postContent" class="form-label">Contenido</label>
                            <textarea class="form-control" id="postContent" name="content" rows="10" required></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="postStatus" class="form-label">Estado</label>
                            <select class="form-select" id="postStatus" name="status">
                                <option value="draft">Borrador</option>
                                <option value="published">Publicado</option>
                            </select>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-primary" onclick="savePost()">Guardar Post</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal para ver/editar post -->
    <div class="modal fade" id="viewPostModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Ver/Editar Post</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="editPostForm" enctype="multipart/form-data">
                        <input type="hidden" name="post_id" id="edit_post_id">
                        <div class="mb-3">
                            <label class="form-label">Título</label>
                            <input type="text" class="form-control" name="title" id="edit_title" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Categoría</label>
                            <select class="form-select" name="category" id="edit_category" required>
                                <option value="noticias">Noticias</option>
                                <option value="datos_interesantes">Datos Interesantes</option>
                                <option value="cuidados">Cuidados</option>
                                <option value="alimentacion">Alimentación</option>
                                <option value="salud">Salud</option>
                                <option value="entrenamiento">Entrenamiento</option>
                                <option value="razas">Razas</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Imagen Destacada</label>
                            <input type="file" class="form-control" name="featured_image" accept="image/*">
                            <div class="form-text">Dejar vacío para mantener la imagen actual</div>
                            <div id="current_image_preview" class="mt-2"></div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Contenido</label>
                            <textarea class="form-control" name="content" id="edit_content" rows="10" required></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Estado</label>
                            <select class="form-select" name="status" id="edit_status" required>
                                <option value="draft">Borrador</option>
                                <option value="published">Publicado</option>
                            </select>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-primary" onclick="updatePost()">Actualizar</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal de Comentarios -->
    <div class="modal fade" id="commentsModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Comentarios del Post</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div id="commentsList" class="mb-4">
                        <!-- Los comentarios se cargarán dinámicamente aquí -->
                    </div>
                    
                    <form id="commentForm" class="mt-4">
                        <input type="hidden" name="post_id" id="commentPostId">
                        <div class="form-group">
                            <label for="commentContent">Nuevo Comentario</label>
                            <textarea class="form-control" id="commentContent" name="content" rows="3" required></textarea>
                        </div>
                        <div class="d-flex justify-content-end mt-3">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-paper-plane"></i> Enviar Comentario
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/dashboard.js"></script>
    <script>
        // Toggle sidebar en móviles
        document.addEventListener('DOMContentLoaded', function() {
            const sidebar = document.getElementById('sidebar');
            const toggleButton = document.querySelector('.navbar-toggler');
            
            toggleButton.addEventListener('click', function() {
                sidebar.classList.toggle('show');
            });
            
            // Cerrar sidebar al hacer clic fuera en móviles
            document.addEventListener('click', function(event) {
                if (window.innerWidth <= 768) {
                    if (!sidebar.contains(event.target) && !toggleButton.contains(event.target)) {
                        sidebar.classList.remove('show');
                    }
                }
            });

            // Inicializar gráfica de posts por categoría
            const postCategoryCtx = document.getElementById('postCategoryChart').getContext('2d');
            new Chart(postCategoryCtx, {
                type: 'pie',
                data: {
                    labels: <?php echo json_encode(array_column($posts_by_category, 'category')); ?>,
                    datasets: [{
                        data: <?php echo json_encode(array_column($posts_by_category, 'total')); ?>,
                        backgroundColor: ['#FF6B6B', '#4ECDC4', '#FFA500', '#9B59B6', '#3498DB'],
                        borderColor: ['#FF6B6B', '#4ECDC4', '#FFA500', '#9B59B6', '#3498DB'],
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'right',
                            labels: {
                                padding: 20,
                                font: {
                                    size: 12
                                }
                            }
                        },
                        title: {
                            display: true,
                            text: 'Distribución de Posts por Categoría',
                            font: {
                                size: 14
                            },
                            padding: {
                                bottom: 20
                            }
                        }
                    }
                }
            });

            // Inicializar gráfica de posts por estado
            const postStatusCtx = document.getElementById('postStatusChart').getContext('2d');
            new Chart(postStatusCtx, {
                type: 'pie',
                data: {
                    labels: <?php echo json_encode(array_column($posts_by_status, 'status')); ?>,
                    datasets: [{
                        data: <?php echo json_encode(array_column($posts_by_status, 'total')); ?>,
                        backgroundColor: ['#FF6B6B', '#4ECDC4', '#FFA500'],
                        borderColor: ['#FF6B6B', '#4ECDC4', '#FFA500'],
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'right',
                            labels: {
                                padding: 20,
                                font: {
                                    size: 12
                                }
                            }
                        },
                        title: {
                            display: true,
                            text: 'Distribución de Posts por Estado',
                            font: {
                                size: 14
                            },
                            padding: {
                                bottom: 20
                            }
                        }
                    }
                }
            });

            // Inicializar editor de texto enriquecido
            initializeCharts();
            
            // Inicializar formularios
            initializeForms();
        });

        // Función para inicializar gráficas
        function initializeCharts() {
            // ... existing chart initialization code ...
        }

        // Función para inicializar formularios
        function initializeForms() {
            // Formulario de nuevo post
            const newPostForm = document.getElementById('postForm');
            if (newPostForm) {
                newPostForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    savePost();
                });
            }

            // Formulario de edición de post
            const editPostForm = document.getElementById('editPostForm');
            if (editPostForm) {
                editPostForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    updatePost();
                });
            }

            // Formulario de nuevo comentario
            const commentForm = document.getElementById('commentForm');
            if (commentForm) {
                commentForm.addEventListener('submit', saveComment);
            }
        }

        // Función para mostrar mensajes de error
        function showError(message) {
            const errorDiv = document.createElement('div');
            errorDiv.className = 'alert alert-danger alert-dismissible fade show';
            errorDiv.innerHTML = `
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            `;
            document.querySelector('.modal-body').insertBefore(errorDiv, document.querySelector('.modal-body').firstChild);
        }

        // Función para limpiar mensajes de error
        function clearErrors() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => alert.remove());
        }

        // Función para validar el formulario
        function validateForm() {
            clearErrors();
            let isValid = true;
            
            // Validar título
            const title = document.getElementById('postTitle').value.trim();
            if (!title) {
                showError('El título es requerido');
                isValid = false;
            }
            
            // Validar categoría
            const category = document.getElementById('postCategory').value;
            if (!category) {
                showError('La categoría es requerida');
                isValid = false;
            }
            
            // Validar contenido
            const content = document.getElementById('postContent').value.trim();
            if (!content) {
                showError('El contenido es requerido');
                isValid = false;
            }
            
            // Validar imagen
            const imageInput = document.getElementById('featuredImage');
            if (imageInput.files.length > 0) {
                const file = imageInput.files[0];
                const allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
                const maxSize = 5 * 1024 * 1024; // 5MB
                
                if (!allowedTypes.includes(file.type)) {
                    showError('La imagen debe ser JPG, PNG o GIF');
                    isValid = false;
                }
                
                if (file.size > maxSize) {
                    showError('La imagen no debe superar los 5MB');
                    isValid = false;
                }
            }
            
            return isValid;
        }

        // Función para guardar el post
        function savePost() {
            if (!validateForm()) {
                return;
            }
            
            const formData = new FormData();
            formData.append('action', 'add');
            formData.append('title', document.getElementById('postTitle').value.trim());
            formData.append('content', document.getElementById('postContent').value.trim());
            formData.append('category', document.getElementById('postCategory').value);
            formData.append('status', document.getElementById('postStatus').value);
            
            const imageInput = document.getElementById('featuredImage');
            if (imageInput.files.length > 0) {
                formData.append('featured_image', imageInput.files[0]);
            }
            
            // Mostrar indicador de carga
            const submitButton = document.querySelector('.modal-footer .btn-primary');
            const originalText = submitButton.innerHTML;
            submitButton.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Guardando...';
            submitButton.disabled = true;
            
            fetch('process_blog.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Cerrar el modal
                    const modal = bootstrap.Modal.getInstance(document.getElementById('addPostModal'));
                    modal.hide();
                    
                    // Recargar la tabla
                    loadPosts();
                    
                    // Mostrar mensaje de éxito
                    showSuccess('Post guardado exitosamente');
                } else {
                    showError(data.message || 'Error al guardar el post');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showError('Error al procesar la solicitud');
            })
            .finally(() => {
                // Restaurar el botón
                submitButton.innerHTML = originalText;
                submitButton.disabled = false;
            });
        }

        // Función para mostrar mensaje de éxito
        function showSuccess(message) {
            const successDiv = document.createElement('div');
            successDiv.className = 'alert alert-success alert-dismissible fade show';
            successDiv.innerHTML = `
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            `;
            document.querySelector('.container-fluid').insertBefore(successDiv, document.querySelector('.row').firstChild);
            
            // Eliminar el mensaje después de 5 segundos
            setTimeout(() => {
                successDiv.remove();
            }, 5000);
        }

        // Función para mostrar el modal de nuevo post
        function showAddPostModal() {
            clearErrors();
            document.getElementById('postForm').reset();
            document.getElementById('postStatus').value = 'draft';
            const modal = new bootstrap.Modal(document.getElementById('addPostModal'));
            modal.show();
        }

        // Función para editar post
        function editPost(postId) {
            fetch(`get_post.php?id=${postId}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const post = data.post;
                    document.getElementById('edit_post_id').value = post.id;
                    document.getElementById('edit_title').value = post.title;
                    document.getElementById('edit_category').value = post.category;
                    document.getElementById('edit_content').value = post.content;
                    document.getElementById('edit_status').value = post.status;
                    
                    if (post.featured_image) {
                        document.getElementById('current_image_preview').innerHTML = `
                            <img src="../uploads/blog_images/${post.featured_image}" 
                                 alt="Imagen actual" 
                                 class="img-thumbnail" 
                                 style="max-height: 200px;">
                        `;
                    }
                    
                    new bootstrap.Modal(document.getElementById('viewPostModal')).show();
                } else {
                    alert('Error al cargar el post: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error al cargar el post');
            });
        }

        // Función para actualizar post
        function updatePost() {
            const form = document.getElementById('editPostForm');
            const formData = new FormData(form);
            formData.append('action', 'update');

            fetch('process_blog.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert('Error al actualizar el post: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error al actualizar el post');
            });
        }

        // Función para ver comentarios
        function viewComments(postId) {
            document.getElementById('commentPostId').value = postId;
            loadComments(postId);
            new bootstrap.Modal(document.getElementById('commentsModal')).show();
        }

        // Función para cargar los comentarios de un post
        function loadComments(postId) {
            fetch(`get_comments.php?post_id=${postId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const commentsContainer = document.getElementById('commentsList');
                        commentsContainer.innerHTML = '';
                        
                        data.comments.forEach(comment => {
                            const commentElement = document.createElement('div');
                            commentElement.className = 'comment-item mb-3';
                            commentElement.innerHTML = `
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <h6 class="mb-1">${comment.author_name}</h6>
                                        <p class="mb-1">${comment.content}</p>
                                        <small class="text-muted">${new Date(comment.created_at).toLocaleString()}</small>
                                    </div>
                                    <div class="btn-group">
                                        <button class="btn btn-sm btn-outline-primary" onclick="editComment(${comment.id})">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="btn btn-sm btn-outline-danger" onclick="deleteComment(${comment.id})">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                        <button class="btn btn-sm btn-outline-${comment.status === 'approved' ? 'warning' : 'success'}" 
                                                onclick="toggleCommentStatus(${comment.id})">
                                            <i class="fas fa-${comment.status === 'approved' ? 'ban' : 'check'}"></i>
                                        </button>
                                    </div>
                                </div>
                            `;
                            commentsContainer.appendChild(commentElement);
                        });
                    } else {
                        showAlert('error', data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showAlert('error', 'Error al cargar los comentarios');
                });
        }

        // Función para guardar un nuevo comentario
        function saveComment(event) {
            event.preventDefault();
            const form = event.target;
            const formData = new FormData(form);
            formData.append('action', 'create');

            fetch('process_comments.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert('success', data.message);
                    form.reset();
                    loadComments(formData.get('post_id'));
                } else {
                    showAlert('error', data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showAlert('error', 'Error al guardar el comentario');
            });
        }

        // Función para editar un comentario
        function editComment(commentId) {
            const commentElement = document.querySelector(`[data-comment-id="${commentId}"]`);
            const content = commentElement.querySelector('.comment-content').textContent;
            
            const editForm = document.createElement('form');
            editForm.innerHTML = `
                <div class="form-group">
                    <textarea class="form-control" rows="3">${content}</textarea>
                </div>
                <div class="d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-secondary" onclick="cancelEdit(${commentId})">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Guardar</button>
                </div>
            `;
            
            editForm.onsubmit = (e) => {
                e.preventDefault();
                const newContent = editForm.querySelector('textarea').value;
                
                const formData = new FormData();
                formData.append('action', 'update');
                formData.append('comment_id', commentId);
                formData.append('content', newContent);
                
                fetch('process_comments.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showAlert('success', data.message);
                        loadComments(commentElement.dataset.postId);
                    } else {
                        showAlert('error', data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showAlert('error', 'Error al actualizar el comentario');
                });
            };
            
            commentElement.querySelector('.comment-content').replaceWith(editForm);
        }

        // Función para eliminar un comentario
        function deleteComment(commentId) {
            if (confirm('¿Estás seguro de que deseas eliminar este comentario?')) {
                const formData = new FormData();
                formData.append('action', 'delete');
                formData.append('comment_id', commentId);
                
                fetch('process_comments.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showAlert('success', data.message);
                        const commentElement = document.querySelector(`[data-comment-id="${commentId}"]`);
                        loadComments(commentElement.dataset.postId);
                    } else {
                        showAlert('error', data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showAlert('error', 'Error al eliminar el comentario');
                });
            }
        }

        // Función para cambiar el estado de un comentario
        function toggleCommentStatus(commentId) {
            const formData = new FormData();
            formData.append('action', 'toggle_status');
            formData.append('comment_id', commentId);
            
            fetch('process_comments.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showAlert('success', data.message);
                    const commentElement = document.querySelector(`[data-comment-id="${commentId}"]`);
                    loadComments(commentElement.dataset.postId);
                } else {
                    showAlert('error', data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showAlert('error', 'Error al cambiar el estado del comentario');
            });
        }

        // Función para mostrar alertas
        function showAlert(type, message) {
            const alertDiv = document.createElement('div');
            alertDiv.className = `alert alert-${type} alert-dismissible fade show`;
            alertDiv.innerHTML = `
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            `;
            
            const container = document.querySelector('.container-fluid');
            container.insertBefore(alertDiv, container.firstChild);
            
            setTimeout(() => {
                alertDiv.remove();
            }, 5000);
        }

        // Función para mostrar vista previa de la imagen
        document.querySelector('input[name="featured_image"]').addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const preview = document.getElementById('imagePreview');
                    preview.querySelector('img').src = e.target.result;
                    preview.style.display = 'block';
                }
                reader.readAsDataURL(file);
            }
        });
    </script>
</body>
</html> 