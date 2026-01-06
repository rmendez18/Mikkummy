<?php
require_once 'check_session.php';
require_once 'translations.php';
require_once 'config/database.php';
require_once 'config/paths.php';
require_once 'includes/blog_functions.php';

// Obtener parámetros de la URL
$selectedCategory = isset($_GET['category']) ? $_GET['category'] : null;
$searchTerm = isset($_GET['search']) ? trim($_GET['search']) : null;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$postsPerPage = 9; // Posts por página
$offset = ($page - 1) * $postsPerPage;

// Obtener posts del blog usando las nuevas funciones
$posts = getBlogPosts($postsPerPage, $offset, $selectedCategory, $searchTerm);

// Obtener total de posts para paginación
$totalPosts = getTotalBlogPosts($selectedCategory, $searchTerm);
$totalPages = ceil($totalPosts / $postsPerPage);

// Obtener categorías
$categories = getBlogCategories();

// Log para debugging
error_log("Blog - Posts encontrados: " . count($posts));
error_log("Blog - Total posts: " . $totalPosts);
error_log("Blog - Categoría seleccionada: " . ($selectedCategory ?: 'todas'));
error_log("Blog - Término de búsqueda: " . ($searchTerm ?: 'ninguno'));
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <title>Blog - Mikummy</title>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="format-detection" content="telephone=no">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="author" content="">
    <meta name="keywords" content="">
    <meta name="description" content="">
    <link rel="icon" type="image/jpeg" href="images/logo.jpeg">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" type="text/css" href="css/vendor.css">
    <link rel="stylesheet" type="text/css" href="style.css">
<link rel="stylesheet" type="text/css" href="css/mobile-fix.css">
    <link rel="stylesheet" type="text/css" href="css/cart.css">
<link rel="stylesheet" type="text/css" href="css/sidebar-web.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Chilanka&family=Montserrat:wght@300;400;500&display=swap" rel="stylesheet">
    <script src="https://code.iconify.design/iconify-icon/1.0.7/iconify-icon.min.js"></script>
    <script>window.APP_ENV="<?php echo htmlspecialchars(get_app_env()); ?>";</script>

    <style>
        :root {
            --primary-color: #FF6B6B;
            --secondary-color: #4ECDC4;
            --dark-color: #2C3E50;
            --light-color: #F7F7F7;
        }

        body {
            font-family: 'Montserrat', sans-serif;
            background-color: white;
            padding-top: 80px;
            padding-bottom: 70px; /* Altura del menú móvil */
        }

        .blog-header {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 3rem 0;
            margin-bottom: 3rem;
            text-align: center;
        }

        .blog-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            height: 100%;
            margin-bottom: 2rem;
        }

        .blog-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }

        .blog-image {
            width: 100%;
            height: 200px;
            object-fit: cover;
        }

        .blog-content {
            padding: 1.5rem;
        }

        .blog-meta {
            display: flex;
            gap: 1rem;
            margin-bottom: 1rem;
            font-size: 0.9rem;
            color: #666;
            flex-wrap: wrap;
        }

        .blog-meta i {
            color: var(--primary-color);
        }

        .blog-title {
            font-size: 1.25rem;
            font-weight: 600;
            margin-bottom: 1rem;
            color: var(--dark-color);
            line-height: 1.3;
        }

        .blog-excerpt {
            color: #666;
            margin-bottom: 1.5rem;
            line-height: 1.6;
        }

        .btn-read-more {
            background-color: var(--primary-color);
            color: white;
            border: none;
            padding: 0.5rem 1.5rem;
            border-radius: 25px;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
        }

        .btn-read-more:hover {
            background-color: #ff5252;
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(255,107,107,0.3);
        }

        /* Estilos para el modal */
        .modal-content {
            border-radius: 15px;
            border: none;
        }

        .modal-header {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            border-radius: 15px 15px 0 0;
            padding: 1.5rem;
            border-bottom: none;
        }

        .modal-body {
            padding: 2rem;
        }

        .modal-footer {
            padding: 1.5rem;
            border-top: 1px solid rgba(0,0,0,0.1);
        }

        .blog-full-content {
            line-height: 1.8;
            color: #444;
        }

        .blog-full-content img {
            max-width: 100%;
            height: auto;
            border-radius: 10px;
            margin: 1rem 0;
        }

        .blog-full-meta {
            display: flex;
            gap: 2rem;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid rgba(0,0,0,0.1);
            flex-wrap: wrap;
        }

        .blog-full-meta div {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .blog-full-meta i {
            color: var(--primary-color);
        }

        /* Filtros y búsqueda */
        .blog-filters {
            background: white;
            padding: 2rem;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            margin-bottom: 3rem;
        }

        .search-box {
            position: relative;
        }

        .search-box input {
            padding-right: 50px;
            border-radius: 25px;
            border: 2px solid #eee;
        }

        .search-box button {
            position: absolute;
            right: 5px;
            top: 50%;
            transform: translateY(-50%);
            border: none;
            background: var(--primary-color);
            color: white;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .category-filter {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
            margin-top: 1rem;
        }

        .category-btn {
            padding: 0.5rem 1.5rem;
            border: 2px solid var(--primary-color);
            background: transparent;
            color: var(--primary-color);
            border-radius: 25px;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .category-btn:hover,
        .category-btn.active {
            background: var(--primary-color);
            color: white;
        }

        /* Paginación */
        .pagination .page-link {
            color: var(--primary-color);
            border-color: #eee;
        }

        .pagination .page-item.active .page-link {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }

        /* Estado de carga */
        .loading {
            text-align: center;
            padding: 2rem;
        }

        .spinner-border {
            color: var(--primary-color);
        }

        /* Mensaje de no resultados */
        .no-results {
            text-align: center;
            padding: 3rem;
            color: #666;
        }

        .no-results i {
            font-size: 3rem;
            color: #ddd;
            margin-bottom: 1rem;
        }

        /* Estilos para el menú móvil - Eliminados para usar mobile-fix.css */
    </style>
</head>

<body>
    <!-- Incluir menú móvil -->
    <?php include 'includes/mobile_menu.php'; ?>

    <div class="preloader-wrapper">
        <div class="preloader">
            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">Cargando...</span>
            </div>
        </div>
    </div>

    <header>
        <div class="container py-2">
            <div class="row py-4 pb-0 pb-sm-4 align-items-center">
                <div class="col-sm-4 col-lg-3 text-center text-sm-start">
                    <div class="main-logo">
                        <a href="index.php">
                            <img src="images/logo.jpeg" alt="logo" class="img-fluid">
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <div class="container-fluid">
            <hr class="m-0">
        </div>

        <div class="container">
            <nav class="main-menu d-flex navbar navbar-expand-xxl">
                <div class="d-flex d-xxl-none align-items-end mt-3">
                    <ul class="d-flex justify-content-end list-unstyled m-0">
                        <li>
                            <?php include 'includes/user_menu.php'; ?>
                        </li>
                        <li>
                            <a href="wishlist.php" class="mx-3">
                                <iconify-icon icon="mdi:heart" class="fs-4"></iconify-icon>
                            </a>
                        </li>
                        <li>
                            <div class="cart-icon" data-bs-toggle="offcanvas" data-bs-target="#offcanvasCart" aria-controls="offcanvasCart">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24">
                                    <path fill="currentColor" d="M8.5 19a1.5 1.5 0 1 0 1.5 1.5A1.5 1.5 0 0 0 8.5 19ZM19 16H7a1 1 0 0 1 0-2h8.491a3.013 3.013 0 0 0 2.885-2.176l1.585-5.55A1 1 0 0 0 19 5H6.74a3.007 3.007 0 0 0-2.82-2H3a1 1 0 0 0 0 2h.921a1.005 1.005 0 0 1 .962.725l.155.545v.005l1.641 5.742A3 3 0 0 0 7 18h12a1 1 0 0 0 0-2Zm-1.326-9l-1.22 4.274a1.005 1.005 0 0 1-.963.726H8.754l-.255-.892L7.326 7ZM16.5 19a1.5 1.5 0 1 0 1.5 1.5a1.5 1.5 0 0 0-1.5-1.5Z"/>
                                </svg>
                                <span class="cart-count">0</span>
                            </div>
                        </li>
                        <li>
                            <a href="#" class="mx-3" data-bs-toggle="offcanvas" data-bs-target="#offcanvasSearch" aria-controls="offcanvasSearch">
                                <iconify-icon icon="tabler:search" class="fs-4"></iconify-icon>
                            </a>
                        </li>
                    </ul>
                </div>

                <button class="navbar-toggler" type="button" data-bs-toggle="offcanvas" data-bs-target="#offcanvasNavbar" aria-controls="offcanvasNavbar">
                    <span class="navbar-toggler-icon"></span>
                </button>

                <div class="offcanvas offcanvas-end" tabindex="-1" id="offcanvasNavbar" aria-labelledby="offcanvasNavbarLabel">
                    <div class="offcanvas-header justify-content-center">
                        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
                    </div>

                    <div class="offcanvas-body justify-content-between">
                        <select class="filter-categories border-0 mb-0 me-5">
                            <option>Shop by Category</option>
                            <option>Clothes</option>
                            <option>Food</option>
                            <option>Food</option>
                            <option>Toy</option>
                        </select>

                        <ul class="navbar-nav menu-list list-unstyled d-flex gap-md-3 mb-0">
                            <li class="nav-item">
                                <a href="index.php" class="nav-link">Inicio</a>
                            </li>
                            <li class="nav-item">
                                <a href="shop.php" class="nav-link active">Tienda</a>
                            </li>
                            <li class="nav-item">
                                <a href="blog.php" class="nav-link">Blog</a>
                            </li>
                            <li class="nav-item">
                                <a href="contact.php" class="nav-link">Contacto</a>
                            </li>
                        </ul>

                        <div class="d-none d-lg-flex align-items-end">
                            <ul class="d-flex justify-content-end list-unstyled m-0">
                                <?php if (isset($_SESSION['user_id'])): ?>
                                    <li class="dropdown">
                                        <a href="#" class="mx-3 dropdown-toggle" id="userDropdownDesktop" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                            <iconify-icon icon="healthicons:person" class="fs-4"></iconify-icon>
                                        </a>
                                        <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userDropdownDesktop">
                                            <li><a class="dropdown-item" href="profile_user.php">Mi Perfil</a></li>
                                            <li><hr class="dropdown-divider"></li>
                                            <li><a class="dropdown-item" href="logout.php">Cerrar Sesión</a></li>
                                            <li><hr class="dropdown-divider"></li>
                                            <li><a class="dropdown-item text-danger" href="#" onclick="showDeleteAccountInfo(); return false;">
                                                <iconify-icon icon="mdi:delete" class="me-2"></iconify-icon>
                                                Eliminar Cuenta
                                            </a></li>
                                        </ul>
                                    </li>
                                <?php else: ?>
                                    <li>
                                        <a href="login.php" class="mx-3">
                                            <iconify-icon icon="healthicons:person" class="fs-4"></iconify-icon>
                                            <span class="ms-1">Iniciar Sesión</span>
                                        </a>
                                    </li>
                                <?php endif; ?>
                                <li>
                                    <a href="wishlist.php" class="mx-3">
                                        <iconify-icon icon="mdi:heart" class="fs-4"></iconify-icon>
                                    </a>
                                </li>
                                <li>
                                    <div class="cart-icon" data-bs-toggle="offcanvas" data-bs-target="#offcanvasCart" aria-controls="offcanvasCart">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24">
                                            <path fill="currentColor" d="M8.5 19a1.5 1.5 0 1 0 1.5 1.5A1.5 1.5 0 0 0 8.5 19ZM19 16H7a1 1 0 0 1 0-2h8.491a3.013 3.013 0 0 0 2.885-2.176l1.585-5.55A1 1 0 0 0 19 5H6.74a3.007 3.007 0 0 0-2.82-2H3a1 1 0 0 0 0 2h.921a1.005 1.005 0 0 1 .962.725l.155.545v.005l1.641 5.742A3 3 0 0 0 7 18h12a1 1 0 0 0 0-2Zm-1.326-9l-1.22 4.274a1.005 1.005 0 0 1-.963.726H8.754l-.255-.892L7.326 7ZM16.5 19a1.5 1.5 0 1 0 1.5 1.5a1.5 1.5 0 0 0-1.5-1.5Z"/>
                                        </svg>
                                        <span class="cart-count">0</span>
                                    </div>
                                </li>
                                <li>
                                    <a href="#" class="mx-3" data-bs-toggle="offcanvas" data-bs-target="#offcanvasSearch" aria-controls="offcanvasSearch">
                                        <iconify-icon icon="tabler:search" class="fs-4"></iconify-icon>
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </nav>
        </div>
    </header>

    <section id="blog" class="my-5">
        <div class="container">
            <div class="row">
                <div class="col-12 text-center mb-5">
                    <h1 class="display-3 fw-normal">Blog</h1>
                    <p class="secondary-font text-muted">Descubre artículos interesantes sobre mascotas</p>
                </div>
            </div>

            <!-- Filtros -->
            <div class="filters">
                <div class="container">
                    <div class="filter-section">
                        <h3><?php echo t('categories'); ?></h3>
                        <ul class="category-list">
                            <li class="mb-2">
                                <a href="blog.php" class="text-decoration-none <?php echo !isset($_GET['category']) ? 'active' : ''; ?>">
                                    <?php echo t('all_posts'); ?>
                                </a>
                            </li>
                            <?php foreach ($categories as $category): ?>
                            <li class="mb-2">
                                <a href="blog.php?category=<?php echo urlencode($category['category']); ?>" 
                                   class="text-decoration-none <?php echo isset($_GET['category']) && $_GET['category'] === $category['category'] ? 'active' : ''; ?>">
                                    <?php echo htmlspecialchars($category['category']); ?>
                                </a>
                            </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <div class="input-group">
                                <input type="text" class="form-control rounded-1" id="searchInput" placeholder="<?php echo t('search_posts'); ?>">
                                <button class="btn btn-primary rounded-1" onclick="searchPosts()">
                                    <iconify-icon icon="tabler:search"></iconify-icon>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Posts del Blog -->
            <div class="row">
                <?php if (empty($posts)): ?>
                    <div class="col-12 text-center mb-5">
                        <p class="text-muted">No se encontraron publicaciones para mostrar.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($posts as $post): ?>
                    <div class="col-md-4 mb-4">
                        <div class="blog-card">
                            <img src="<?php echo getFeaturedImageUrl($post['featured_image']); ?>" 
                                 alt="<?php echo htmlspecialchars($post['title']); ?>" 
                                 class="blog-image"
                                 onerror="this.src='images/placeholder.jpg'">
                            <div class="blog-content">
                                <div class="blog-meta">
                                    <div><i class="far fa-calendar"></i> <?php echo formatBlogDate($post['created_at']); ?></div>
                                    <div><i class="far fa-folder"></i> <?php echo htmlspecialchars($post['category']); ?></div>
                                    <div><i class="far fa-user"></i> <?php echo htmlspecialchars($post['author_name'] ?? 'Admin'); ?></div>
                                </div>
                                <h3 class="blog-title"><?php echo htmlspecialchars($post['title']); ?></h3>
                                <p class="blog-excerpt">
                                    <?php echo htmlspecialchars(generateExcerpt($post['content'])); ?>
                                </p>
                                <button class="btn-read-more" onclick="showPost(<?php echo htmlspecialchars(json_encode($post)); ?>)">
                                    Ver más
                                </button>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- Paginación -->
            <div class="row mt-5">
                <div class="col-12">
                    <nav aria-label="Navegación de páginas">
                        <ul class="pagination justify-content-center">
                            <?php if ($page > 1): ?>
                            <li class="page-item">
                                <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>">Anterior</a>
                            </li>
                            <?php else: ?>
                            <li class="page-item disabled">
                                <a class="page-link" href="#" tabindex="-1">Anterior</a>
                            </li>
                            <?php endif; ?>

                            <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                            <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>"><?php echo $i; ?></a>
                            </li>
                            <?php endfor; ?>

                            <?php if ($page < $totalPages): ?>
                            <li class="page-item">
                                <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>">Siguiente</a>
                            </li>
                            <?php else: ?>
                            <li class="page-item disabled">
                                <a class="page-link" href="#">Siguiente</a>
                            </li>
                            <?php endif; ?>
                        </ul>
                    </nav>
                </div>
            </div>
        </div>
    </section>

    <footer id="footer" class="my-5 mobile-hide">
        <div class="container py-5 my-5">
            <div class="row">
                <div class="col-md-3">
                    <div class="footer-menu">
                        <img style="width: 150px;" src="images/logo.jpeg" alt="logo" class="footer-logo">
                        <p class="blog-paragraph fs-6 mt-3">Suscríbete a nuestro boletín para recibir actualizaciones sobre nuestras ofertas.</p>
                        <div class="social-links">
                            <ul class="d-flex list-unstyled gap-2">
                                <li class="social">
                                    <a href="#">
                                        <iconify-icon class="social-icon" icon="ri:facebook-fill"></iconify-icon>
                                    </a>
                                </li>
                                <li class="social">
                                    <a href="#">
                                        <iconify-icon class="social-icon" icon="ri:twitter-fill"></iconify-icon>
                                    </a>
                                </li>
                                <li class="social">
                                    <a href="#">
                                        <iconify-icon class="social-icon" icon="ri:instagram-fill"></iconify-icon>
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </footer>

    <div id="footer-bottom" class="mobile-hide">
        <div class="container">
            <hr class="m-0">
            <div class="row mt-3">
                <div class="col-md-6 copyright">
                    <p class="secondary-font">© 2024 Mikummy. Todos los derechos reservados.</p>
                </div>
                <div class="col-md-6 text-end">
                    <a href="privacidad.php" class="text-decoration-none text-muted">Términos y Condiciones</a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/swiper@9/swiper-bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha3/dist/js/bootstrap.bundle.min.js"></script>
    
    <script src="https://code.iconify.design/iconify-icon/1.0.7/iconify-icon.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <script>
        // Preloader
        window.addEventListener('load', function() {
            document.querySelector('.preloader-wrapper').style.display = 'none';
        });

        // Funcionalidad de búsqueda
        function searchPosts() {
            const searchTerm = document.getElementById('searchInput').value.trim();
            if (searchTerm) {
                window.location.href = `blog.php?search=${encodeURIComponent(searchTerm)}`;
            }
        }

        // Permitir búsqueda al presionar Enter
        (function() {
            const input = document.getElementById('searchInput');
            if (input) {
                input.addEventListener('keypress', function(e) {
                    if (e.key === 'Enter') {
                        searchPosts();
                    }
                });
            }
        })();

        // Mantener el término de búsqueda en el input si existe
        window.addEventListener('load', function() {
            const urlParams = new URLSearchParams(window.location.search);
            const searchTerm = urlParams.get('search');
            const input = document.getElementById('searchInput');
            if (searchTerm && input) {
                input.value = searchTerm;
            }
        });

        // Manejo del cambio de idioma
        document.addEventListener('DOMContentLoaded', function() {
            const languageDropdown = document.getElementById('languageDropdown');
            const currentLanguage = document.getElementById('currentLanguage');
            const dropdownItems = document.querySelectorAll('[data-lang]');

            const currentLang = localStorage.getItem('language') || 'es';
            if (currentLanguage) {
                currentLanguage.textContent = currentLang.toUpperCase();
            }

            if (languageDropdown && currentLanguage) {
                dropdownItems.forEach(item => {
                    item.addEventListener('click', function(e) {
                        e.preventDefault();
                        const lang = this.getAttribute('data-lang');
                        localStorage.setItem('language', lang);
                        currentLanguage.textContent = lang.toUpperCase();
                        location.reload();
                    });
                });
            }
        });

        // Función para actualizar el contador del carrito desde la base de datos
        async function updateCartCount() {
            try {
                const response = await fetch('get_cart_count.php', {
                    method: 'GET',
                    headers: {
                        'Content-Type': 'application/json',
                    }
                });
                
                const data = await response.json();
                const count = data.success ? data.count : 0;
                
                const cartCount = document.getElementById('cartCount');
                const desktopCartCount = document.getElementById('desktopCartCount');
                const mobileCartCount = document.querySelector('.mobile-menu .cart-count');
                
                if (cartCount) {
                    cartCount.textContent = count;
                    cartCount.style.display = count > 0 ? 'block' : 'none';
                }
                
                if (desktopCartCount) {
                    desktopCartCount.textContent = count;
                    desktopCartCount.style.display = count > 0 ? 'block' : 'none';
                }
                
                if (mobileCartCount) {
                    mobileCartCount.textContent = count;
                    mobileCartCount.style.display = count > 0 ? 'block' : 'none';
                }
            } catch (error) {
                console.error('Error al actualizar contador del carrito:', error);
            }
        }

        // Función para agregar al carrito usando la base de datos
        async function addToCart(productId, quantity = 1) {
            try {
                const response = await fetch('ajax/cart_operations.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `action=addToCart&productId=${productId}&quantity=${quantity}`
                });

                const data = await response.json();
                
                if (data.success) {
                    // Actualizar contadores y visualización
                    if (typeof updateCartCounter === 'function') {
                        updateCartCounter();
                    }
                    if (typeof updateCartContent === 'function') {
                        updateCartContent();
                    }
                    updateCartCount();

                    // Mostrar mensaje de éxito
                    if (typeof Swal !== 'undefined') {
                        await Swal.fire({
                            icon: 'success',
                            title: '¡Producto agregado!',
                            text: 'El producto ha sido agregado a tu carrito',
                            timer: 1500,
                            showConfirmButton: false
                        });
                    }
                    return true;
                } else {
                    if (typeof Swal !== 'undefined') {
                        await Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: data.message || 'Error al agregar el producto al carrito'
                        });
                    }
                    return false;
                }
            } catch (error) {
                console.error('Error al agregar al carrito:', error);
                if (typeof Swal !== 'undefined') {
                    await Swal.fire('Error', 'Error al agregar el producto al carrito', 'error');
                }
                return false;
            }
        }

        // Función para remover del carrito usando la base de datos
        async function removeFromCart(productId) {
            try {
                const response = await fetch('ajax/cart_operations.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `action=removeFromCart&productId=${productId}`
                });

                const data = await response.json();
                
                if (data.success) {
                    // Actualizar contadores y visualización
                    if (typeof updateCartCounter === 'function') {
                        updateCartCounter();
                    }
                    if (typeof updateCartContent === 'function') {
                        updateCartContent();
                    }
                    updateCartCount();

                    // Mostrar mensaje de éxito
                    if (typeof Swal !== 'undefined') {
                        await Swal.fire({
                            icon: 'success',
                            title: 'Producto removido',
                            text: 'El producto ha sido removido del carrito',
                            timer: 1500,
                            showConfirmButton: false
                        });
                    }
                    return true;
                } else {
                    if (typeof Swal !== 'undefined') {
                        await Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: data.message || 'Error al remover el producto del carrito'
                        });
                    }
                    return false;
                }
            } catch (error) {
                console.error('Error al remover del carrito:', error);
                if (typeof Swal !== 'undefined') {
                    await Swal.fire('Error', 'Error al remover el producto del carrito', 'error');
                }
                return false;
            }
        }

        // Función para actualizar cantidad en el carrito
        async function updateQuantity(productId, change) {
            try {
                const response = await fetch('ajax/cart_operations.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `action=updateQuantity&productId=${productId}&change=${change}`
                });

                const data = await response.json();
                
                if (data.success) {
                    // Actualizar contadores y visualización
                    if (typeof updateCartCounter === 'function') {
                        updateCartCounter();
                    }
                    if (typeof updateCartContent === 'function') {
                        updateCartContent();
                    }
                    updateCartCount();
                    return true;
                } else {
                    if (typeof Swal !== 'undefined') {
                        await Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: data.message || 'Error al actualizar la cantidad'
                        });
                    }
                    return false;
                }
            } catch (error) {
                console.error('Error al actualizar cantidad:', error);
                if (typeof Swal !== 'undefined') {
                    await Swal.fire('Error', 'Error al actualizar la cantidad', 'error');
                }
                return false;
            }
        }

        // Event listener para cuando se abre el offcanvas del carrito
        document.addEventListener('DOMContentLoaded', function() {
            const offcanvasCart = document.getElementById('offcanvasCart');
            if (offcanvasCart) {
                offcanvasCart.addEventListener('show.bs.offcanvas', function () {
                    // Cargar los items del carrito cuando se abre
                    if (typeof updateCartContent === 'function') {
                        updateCartContent();
                    }
                });
                
                // Corregir el problema de cierre doble
                offcanvasCart.addEventListener('hidden.bs.offcanvas', function () {
                    // Asegurar que el offcanvas esté completamente cerrado
                    const backdrop = document.querySelector('.offcanvas-backdrop');
                    if (backdrop) {
                        backdrop.remove();
                    }
                });
            }
            
            // Inicializar el carrito cuando se carga la página
            updateCartCount();
            if (typeof updateCartContent === 'function') {
                updateCartContent();
            }
        });

        // Función para mostrar el post en el modal
        function showPost(post) {
            // Verificar que el post existe
            if (!post) {
                console.error('No se proporcionó un post válido');
                return;
            }

            // Obtener los elementos del DOM
            const postTitle = document.getElementById('postTitle');
            const postDate = document.getElementById('postDate');
            const postCategory = document.getElementById('postCategory');
            const postAuthor = document.getElementById('postAuthor');
            const postContent = document.getElementById('postContent');

            // Verificar que los elementos existen antes de modificarlos
            if (postTitle) postTitle.textContent = post.title || '';
            if (postDate) postDate.textContent = post.created_at ? new Date(post.created_at).toLocaleDateString() : '';
            if (postCategory) postCategory.textContent = post.category || '';
            if (postAuthor) postAuthor.textContent = post.author_name || '';
            if (postContent) postContent.innerHTML = post.content || '';

            // Mostrar el modal
            const postModal = new bootstrap.Modal(document.getElementById('postModal'));
            postModal.show();
        }

        // Asegurarse de que el código se ejecute después de que el DOM esté cargado
        document.addEventListener('DOMContentLoaded', function() {
            // Inicializar el modal si es necesario
            const postModal = document.getElementById('postModal');
            if (postModal) {
                new bootstrap.Modal(postModal);
            }
        });

        document.addEventListener('DOMContentLoaded', function() {
            // Inicializar el contador del carrito
            updateCartCounter();
            
            // Inicializar el contenido del carrito
            updateCartDisplay();

            // Manejar el clic en el icono del carrito en el menú móvil
            const cartLink = document.querySelector('.mobile-menu a[data-bs-target="#offcanvasCart"]');
            if (cartLink) {
                cartLink.addEventListener('click', function(e) {
                    e.preventDefault();
                    const offcanvasCart = new bootstrap.Offcanvas(document.getElementById('offcanvasCart'));
                    offcanvasCart.show();
                });
            }
        });
    </script>

    


    <!-- Incluir el contador del carrito -->
    <?php include 'includes/cart_counter.php'; ?>

    <!-- Incluir el carrito lateral -->
    <?php include 'includes/cart_sidebar.php'; ?>

    <!-- Scripts necesarios -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <!-- Scripts locales eliminados (404): plugins.js, script.js, cart.js -->

    <style>
        /* Estilos para el carrito lateral */
        .offcanvas {
            width: 400px;
            max-width: 100%;
        }

        .offcanvas-header {
            background-color: var(--primary-color);
            color: white;
            padding: 1rem;
        }

        .offcanvas-header .btn-close {
            filter: brightness(0) invert(1);
        }

        .cart-item {
            display: flex;
            align-items: center;
            padding: 15px;
            border-bottom: 1px solid #eee;
            transition: all 0.3s ease;
        }

        .cart-item:hover {
            background-color: #f8f9fa;
        }

        .cart-item img {
            width: 80px;
            height: 80px;
            object-fit: cover;
            border-radius: 8px;
            margin-right: 15px;
        }

        .cart-item-details {
            flex-grow: 1;
        }

        .cart-item-title {
            font-weight: 600;
            margin-bottom: 5px;
            color: var(--text-color);
        }

        .cart-item-price {
            color: var(--primary-color);
            font-weight: 600;
        }

        .quantity-controls {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .quantity-controls button {
            padding: 2px 8px;
            border-radius: 4px;
            border: 1px solid #ddd;
            background: white;
            transition: all 0.3s ease;
        }

        .quantity-controls button:hover {
            background: var(--primary-color);
            color: white;
            border-color: var(--primary-color);
        }

        .cart-footer {
            padding: 15px;
            border-top: 1px solid #eee;
            margin-top: auto;
            background: white;
            position: sticky;
            bottom: 0;
        }

        .cart-total {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            font-size: 1.2em;
            font-weight: bold;
        }

        .btn-clip {
            width: 100%;
            padding: 10px;
            border: none;
            background: transparent;
            transition: transform 0.3s ease;
        }

        .btn-clip:hover {
            transform: scale(1.02);
        }

        .cart-count {
            position: absolute;
            top: -8px;
            right: -8px;
            background-color: var(--primary-color);
            color: white;
            border-radius: 50%;
            padding: 2px 6px;
            font-size: 12px;
            min-width: 20px;
            text-align: center;
        }

        /* Estilos para el menú móvil */
        .mobile-menu li a {
            position: relative;
        }

        .mobile-menu .cart-count {
            position: absolute;
            top: 0;
            right: 0;
            transform: translate(50%, -50%);
        }
    </style>

    <script>
        async function proceedToPayment() {
            if (typeof window.proceedToPayment === 'function') {
                return window.proceedToPayment();
            }
            try {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        title: 'Procesando pago',
                        text: 'Por favor, espera un momento...',
                        allowOutsideClick: false,
                        allowEscapeKey: false,
                        showConfirmButton: false,
                        didOpen: () => Swal.showLoading()
                    });
                }
                const cartResponse = await fetch('ajax/cart_actions.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: 'action=getCart'
                });
                const cartData = await cartResponse.json();
                if (!cartData.success || !cartData.data || !cartData.data.items || cartData.data.items.length === 0) {
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({ icon: 'info', title: 'Carrito vacío', text: 'Agrega algunos productos antes de proceder al pago' });
                    }
                    return;
                }
                if (typeof Swal !== 'undefined') Swal.close();
                const response = await fetch('process_payment.php', { method: 'POST', headers: { 'Content-Type': 'application/json' } });
                const data = await response.json();
                if (!data.success) throw new Error(data.message || 'Error al procesar el pago');
                const url = data.payment_url || (data.data && data.data.payment_url);
                if (url) {
                    window.location.href = url;
                } else {
                    window.location.href = 'payment_success.php?order_id=' + (data.data && data.data.order_id);
                }
            } catch (error) {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({ icon: 'error', title: 'Error', text: error.message });
                }
            }
        }
    </script>

    <!-- Modal para ver el post completo -->
    <div class="modal fade" id="postModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="postTitle"></h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="blog-full-meta">
                        <div><i class="far fa-calendar"></i> <span id="postDate"></span></div>
                        <div><i class="far fa-folder"></i> <span id="postCategory"></span></div>
                        <div><i class="far fa-user"></i> <span id="postAuthor"></span></div>
                    </div>
                    <div class="blog-full-content" id="postContent"></div>
                </div>
            </div>
        </div>
    </div>

    
    <?php include 'includes/chat_bubble.php'; ?>
    <?php include 'includes/cart_shared.php'; ?>

    <!-- Agregar antes del cierre del body -->
    <?php include 'includes/mobile_menu.php'; ?>

    <!-- Cart Popup -->
    <div class="offcanvas offcanvas-end" data-bs-scroll="true" tabindex="-1" id="offcanvasCart" aria-labelledby="My Cart">
        <div class="offcanvas-header justify-content-center">
            <h5 class="offcanvas-title" id="offcanvasCartLabel">Tu Carrito</h5>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
        </div>
        <div class="offcanvas-body">
            <div class="order-md-last">
                <div id="cart-items" class="list-group mb-3">
                    <!-- Los items del carrito se agregarán aquí dinámicamente -->
                </div>
                <!-- Detalles de cálculo del carrito -->
                <div class="cart-calculation-details border-top pt-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span>Subtotal:</span>
                        <span id="cart-subtotal">$0.00</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-2" id="shipping-row">
                        <span>Envío:</span>
                        <span id="cart-shipping">$0.00</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-3 fw-bold border-top pt-2">
                        <span>Total:</span>
                        <span id="cart-total" class="text-primary">$0.00</span>
                    </div>
                </div>
                <button class="w-100 btn btn-primary btn-lg" type="button" onclick="checkout()">Proceder al pago</button>
            </div>
        </div>
    </div>

    <script>
        // Función para actualizar la visualización del carrito
        async function updateCartDisplay() {
            try {
                // Obtener el carrito desde la base de datos
                const response = await fetch('ajax/get_cart_contents.php');
                const data = await response.json();
                
                if (!data.success) {
                    console.error('Error al obtener carrito:', data.message);
                    return false;
                }
                
                const cart = data.items || [];
                const total = data.total || 0;
                
                const cartItems = document.getElementById('cart-items');
                const cartTotal = document.getElementById('cart-total');
                
                // Actualizar el carrito principal (Tu Carrito)
                if (cartItems) {
                    if (cart.length > 0) {
                        cartItems.innerHTML = cart.map(item => `
                            <div class="d-flex justify-content-between align-items-center mb-3 p-3 bg-light rounded">
                                <div>
                                    <h6 class="mb-0">${item.name}</h6>
                                    <small class="text-muted">
                                        ${item.type === 'membership' ? 
                                            `Duración: ${item.duration_days} días` : 
                                            `Cantidad: ${item.quantity}`
                                        }
                                    </small>
                                </div>
                                <div class="d-flex align-items-center">
                                    <span class="fw-bold me-3">$${parseFloat(item.price).toFixed(2)}</span>
                                    <button class="btn btn-outline-danger btn-sm" onclick="removeFromCart(${item.cart_id})">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </div>
                            </div>
                        `).join('');
                    } else {
                        cartItems.innerHTML = '<p class="text-center text-muted">No hay items en el carrito</p>';
                    }
                }

                // Actualizar los totales y cálculos detallados
                const cartSubtotal = document.getElementById('cart-subtotal');
                const cartShipping = document.getElementById('cart-shipping');
                const shippingRow = document.getElementById('shipping-row');
                
                if (cartSubtotal) {
                    cartSubtotal.textContent = `$${(data.subtotal || 0).toFixed(2)}`;
                }
                
                if (cartShipping && shippingRow) {
                    if (data.has_physical_products && data.shipping > 0) {
                        cartShipping.textContent = `$${data.shipping.toFixed(2)}`;
                        shippingRow.style.display = 'flex';
                    } else {
                        cartShipping.textContent = 'GRATIS';
                        shippingRow.style.display = 'flex';
                    }
                }
                
                if (cartTotal) {
                    cartTotal.textContent = `$${(data.final_total || 0).toFixed(2)}`;
                }

                // Actualizar contadores de carrito
                const cartCounters = document.querySelectorAll('.cart-count');
                cartCounters.forEach(counter => {
                    counter.textContent = cart.length;
                    counter.style.display = cart.length > 0 ? 'block' : 'none';
                });

                return true;
            } catch (error) {
                console.error('Error al actualizar el carrito:', error);
                return false;
            }
        }

        // Función para eliminar items del carrito
        async function removeFromCart(cartId) {
            try {
                const response = await fetch('ajax/cart_operations.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `action=remove&cart_id=${cartId}`
                });

                const data = await response.json();

                if (data.success) {
                    await updateCartDisplay();

                    // Mostrar mensaje de confirmación
                    if (typeof Swal !== 'undefined') {
                        await Swal.fire({
                            icon: 'success',
                            title: '¡Item eliminado!',
                            text: 'El item ha sido removido del carrito',
                            timer: 1500,
                            showConfirmButton: false
                        });
                    }
                } else {
                    throw new Error(data.message || 'Error al eliminar item');
                }

                return true;
            } catch (error) {
                console.error('Error al eliminar del carrito:', error);
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'No se pudo eliminar el item del carrito'
                    });
                }
                return false;
            }
        }

        // Función para proceder al checkout
        function checkout() {
            window.location.href = 'checkout.php';
        }

        // Función para mostrar información de eliminar cuenta
        function showDeleteAccountInfo() {
            Swal.fire({
                title: '¿Eliminar cuenta?',
                text: 'Esta acción no se puede deshacer. Todos tus datos serán eliminados permanentemente.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Sí, eliminar cuenta',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = 'delete_account.php';
                }
            });
        }

        // Event listeners
        document.addEventListener('DOMContentLoaded', function() {
            const cartOffcanvas = document.getElementById('offcanvasCart');
            if (cartOffcanvas) {
                cartOffcanvas.addEventListener('show.bs.offcanvas', function () {
                    updateCartDisplay();
                });
            }
            
            // Inicializar el carrito cuando se carga la página
            updateCartDisplay();
        });
    </script>

    <?php include 'includes/android_nav_fix.php'; ?>
    <!-- Incluir menú móvil al final -->
    <?php include 'includes/mobile_menu.php'; ?>
</body>
</html>
