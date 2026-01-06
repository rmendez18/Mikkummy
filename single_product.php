<?php
// Iniciar sesión si no está activa
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


// Incluir archivos necesarios
require_once 'config/database.php';
require_once 'check_session.php';
require_once 'translations.php';
require_once 'config/paths.php';

// Definir la URL base y rutas
$is_localhost = in_array($_SERVER['HTTP_HOST'], ['localhost', '127.0.0.1']);
$base_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]";
$base_url = rtrim($base_url, '/');

// Si estamos en localhost, agregar el directorio del proyecto
if ($is_localhost) {
    $base_url .= '/Mikkummy';
}

// Función para obtener la URL de la imagen
function getImageUrl($imagePath) {
    global $base_url;
    
    // Si la ruta está vacía o es null, devolver la imagen por defecto
    if (empty($imagePath)) {
        return $base_url . '/images/products/default-product.jpg';
    }
    
    // Si la ruta ya es una URL completa, la devolvemos tal cual
    if (strpos($imagePath, 'http') === 0) {
        return $imagePath;
    }
    
    // Limpiar la ruta de la imagen
    $imagePath = ltrim($imagePath, '/');
    
    // Si la ruta comienza con 'images/products/', la devolvemos con la base_url
    if (strpos($imagePath, 'images/products/') === 0) {
        return $base_url . '/' . $imagePath;
    }
    
    // Si la ruta es relativa, la construimos con la base_url
    return $base_url . '/images/products/' . $imagePath;
}

// Obtener el ID del producto de la URL
$product_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Obtener detalles del producto
try {
    $stmt = $conn->prepare("
        SELECT p.*, c.name as category_name 
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.id 
        WHERE p.id = ? AND p.status = 'active'
    ");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$product) {
        throw new Exception('Producto no encontrado');
    }
} catch(Exception $e) {
    error_log("Error al obtener el producto: " . $e->getMessage());
    $product = null;
}

// Inicializar array de productos relacionados
$related_products = [];

// Solo obtener productos relacionados si el producto principal existe
if ($product) {
    try {
        // Obtener productos relacionados (misma categoría)
        $stmt = $conn->prepare("
            SELECT p.*, c.name as category_name 
            FROM products p 
            LEFT JOIN categories c ON p.category_id = c.id 
            WHERE p.category_id = ? AND p.id != ? AND p.status = 'active' 
            LIMIT 4
        ");
        
        $stmt->execute([$product['category_id'], $product_id]);
        $related_products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        error_log("Error al obtener productos relacionados: " . $e->getMessage());
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <title>Producto - Mikummy</title>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="format-detection" content="telephone=no">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="author" content="">
    <meta name="keywords" content="">
    <meta name="description" content="">
    <link rel="icon" type="image/jpeg" href="images/logo.jpeg">

    <!-- CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://unpkg.com/swiper@8/swiper-bundle.min.css">
    <link rel="stylesheet" type="text/css" href="css/vendor.css">
    <link rel="stylesheet" type="text/css" href="style.css">
    <link rel="stylesheet" type="text/css" href="css/cart.css">
    <link rel="stylesheet" type="text/css" href="css/mobile-fix.css">
    <link rel="stylesheet" type="text/css" href="css/normalize.css">

    <!-- Fuentes -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Chilanka&family=Montserrat:wght@300;400;500&display=swap" rel="stylesheet">

    <!-- Scripts -->
    <script src="https://code.iconify.design/iconify-icon/1.0.7/iconify-icon.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://unpkg.com/swiper@8/swiper-bundle.min.js"></script>
    <script>window.APP_ENV="<?php echo htmlspecialchars(get_app_env()); ?>";</script>

    <style>
        :root {
            --primary-color: #DEAD6F;
            --secondary-color: #4ECDC4;
            --text-color: #2c3e50;
            --light-gray: #f8f9fa;
            --border-color: #dee2e6;
        }

        body {
            font-family: 'Montserrat', sans-serif;
            color: var(--text-color);
            padding-bottom: 70px;
        }

        /* Header y Menú */
        .main-logo img {
            max-height: 60px;
        }

        .search-bar {
            background: var(--light-gray);
            border-radius: 8px;
            padding: 8px 15px;
        }

        .search-bar input {
            border: none;
            background: transparent;
            padding: 5px;
        }

        /* Menú Móvil - Eliminado para usar includes/mobile_menu.php */

        /* Producto */
        .product-details {
            padding: 2rem 0;
        }

        .product-image {
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .product-image img {
            width: 100%;
            height: auto;
            transition: transform 0.3s ease;
        }

        .product-image:hover img {
            transform: scale(1.05);
        }

        .product-info {
            padding: 1.5rem;
        }

        .product-title {
            color: var(--text-color);
            font-size: 2rem;
            font-weight: 600;
            margin-bottom: 1rem;
        }

        .product-category {
            color: var(--primary-color);
            font-size: 1.1rem;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .product-price {
            color: var(--primary-color);
            font-size: 1.8rem;
            font-weight: 700;
            margin-bottom: 1.5rem;
        }

        .product-description {
            color: #666;
            line-height: 1.6;
            margin-bottom: 2rem;
        }

        .quantity-selector {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .quantity-selector button {
            background: var(--light-gray);
            border: none;
            border-radius: 5px;
            width: 40px;
            height: 40px;
            font-size: 1.2rem;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .quantity-selector button:hover {
            background: var(--primary-color);
            color: white;
        }

        .quantity-selector input {
            width: 60px;
            text-align: center;
            border: 1px solid var(--border-color);
            border-radius: 5px;
            padding: 8px;
        }

        .product-actions {
            display: flex;
            gap: 1rem;
        }

        .btn-cart, .btn-wishlist {
            flex: 1;
            padding: 1rem;
            border: none;
            border-radius: 8px;
            font-weight: 500;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .btn-cart {
            background: var(--primary-color);
            color: white;
        }

        .btn-wishlist {
            background: var(--light-gray);
            color: var(--text-color);
        }

        .btn-cart:hover, .btn-wishlist:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }

        /* Productos Relacionados */
        .related-products {
            padding: 3rem 0;
        }

        .related-products h2 {
            text-align: center;
            margin-bottom: 2rem;
            color: var(--text-color);
        }

        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            overflow: hidden;
            height: 100%;
        }

        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }

        .card img {
            width: 100%;
            height: 200px;
            object-fit: cover;
            transition: transform 0.3s ease;
        }

        .card:hover img {
            transform: scale(1.05);
        }

        .card-body {
            padding: 1.5rem;
        }

        .card-title {
            color: var(--text-color);
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 0.75rem;
        }

        .price {
            color: var(--primary-color);
            font-size: 1.2rem;
            font-weight: 700;
            margin-bottom: 1rem;
        }

        /* Responsive */
        @media (max-width: 991px) {
            .mobile-menu {
                display: block;
            }

            .product-details {
                padding: 1rem 0;
            }

            .product-title {
                font-size: 1.5rem;
            }

            .product-price {
                font-size: 1.5rem;
            }

            .product-actions {
                flex-direction: column;
            }

            .btn-cart, .btn-wishlist {
                width: 100%;
            }
        }

        /* Sidebar Styles */
        .main-menu {
            padding: 1rem 0;
            border-bottom: 1px solid var(--border-color);
        }

        .filter-categories {
            background: transparent;
            font-size: 1rem;
            color: var(--text-color);
            padding: 0.5rem;
            cursor: pointer;
        }

        .menu-list {
            gap: 2rem;
        }

        .menu-list .nav-link {
            color: var(--text-color);
            font-weight: 500;
            transition: color 0.3s ease;
            position: relative;
        }

        .menu-list .nav-link:hover,
        .menu-list .nav-link.active {
            color: var(--primary-color);
        }

        .menu-list .nav-link::after {
            content: '';
            position: absolute;
            bottom: -5px;
            left: 0;
            width: 0;
            height: 2px;
            background: var(--primary-color);
            transition: width 0.3s ease;
        }

        .menu-list .nav-link:hover::after,
        .menu-list .nav-link.active::after {
            width: 100%;
        }

        .cart-icon {
            position: relative;
            cursor: pointer;
        }

        .cart-count {
            position: absolute;
            top: -8px;
            right: -8px;
            background: var(--primary-color);
            color: white;
            font-size: 0.7rem;
            width: 18px;
            height: 18px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .dropdown-menu {
            border: none;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            border-radius: 8px;
        }

        .dropdown-item {
            padding: 0.5rem 1.5rem;
            color: var(--text-color);
            transition: all 0.3s ease;
        }

        .dropdown-item:hover {
            background: var(--light-gray);
            color: var(--primary-color);
        }

        @media (max-width: 991px) {
            .main-menu {
                padding: 0.5rem 0;
            }

            .menu-list {
                gap: 1rem;
            }

            .offcanvas {
                width: 300px;
            }
        }

        /* Estilos para los botones de cantidad */
        .quantity-selector {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .quantity-selector button {
            background: var(--light-gray);
            border: none;
            border-radius: 8px;
            width: 40px;
            height: 40px;
            font-size: 1.2rem;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .quantity-selector button:hover {
            background: var(--primary-color);
            color: white;
        }

        .quantity-selector input {
            width: 60px;
            text-align: center;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            padding: 8px;
            font-size: 1.1rem;
        }

        /* Estilos para los botones de acción */
        .btn-cart {
            background: var(--primary-color);
            color: white;
            border: none;
            border-radius: 8px;
            padding: 1rem 2rem;
            font-weight: 600;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }

        .btn-cart:hover {
            background: darken(var(--primary-color), 10%);
            transform: translateY(-2px);
        }

        .btn-wishlist {
            background: var(--secondary-color);
            color: white;
            border: none;
            border-radius: 8px;
            padding: 1rem 2rem;
            font-weight: 600;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }

        .btn-wishlist:hover {
            background: darken(var(--secondary-color), 10%);
            transform: translateY(-2px);
        }

        /* Estilos para el carrusel de productos similares */
        .similar-products {
            padding: 2rem 0;
        }

        .similar-products-swiper {
            padding: 1rem;
            margin: -1rem;
        }

        .swiper-button-next,
        .swiper-button-prev {
            color: var(--primary-color);
        }

        .swiper-pagination-bullet-active {
            background: var(--primary-color);
        }

        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }

        .card img {
            border-radius: 15px 15px 0 0;
            height: 200px;
            object-fit: cover;
            transition: transform 0.3s ease;
        }

        .card:hover img {
            transform: scale(1.05);
        }

        .badge-new,
        .badge-discount {
            position: absolute;
            top: 1rem;
            right: 1rem;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            z-index: 1;
        }

        .badge-new {
            background: var(--secondary-color);
            color: white;
        }

        .badge-discount {
            background: var(--primary-color);
            color: white;
        }

        /* Estilos para el carrito lateral */
        .offcanvas {
            width: 400px;
            max-width: 100%;
        }

        .offcanvas-header {
            background-color: var(--primary-color);
            color: white;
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

        .cart-total {
            padding: 15px;
            border-top: 1px solid #eee;
            margin-top: auto;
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
</head>

<body>
    <!-- Preloader -->
    <div class="preloader-wrapper">
        <div class="preloader"></div>
    </div>

    <!-- Header -->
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

                <div hidden class="col-sm-6 offset-sm-2 offset-md-0 col-lg-5 d-none d-lg-block">
                    <div class="search-bar">
                        <form id="search-form" class="text-center d-flex align-items-center" action="" method="">
                            <input type="text" class="form-control border-0 bg-transparent" placeholder="Buscar productos...">
                            <iconify-icon icon="mdi:search"></iconify-icon>
                        </form>
                    </div>
                </div>

                <div hidden class="col-sm-8 col-lg-4 d-flex justify-content-end gap-5 align-items-center mt-4 mt-sm-0 justify-content-center justify-content-sm-end">
                    <div class="support-box text-end d-none d-xl-block">
                        <span class="fs-6 secondary-font text-muted">Teléfono</span>
                        <h5 class="mb-0">+980-34984089</h5>
                    </div>
                    <div class="support-box text-end d-none d-xl-block">
                        <span class="fs-6 secondary-font text-muted">Correo</span>
                        <h5 class="mb-0">soporte.mikummy@gmail.com</h5>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <!-- Menú móvil -->
    <?php include 'includes/mobile_menu.php'; ?>

    <!-- Después del header y antes del main -->
    <div class="container">
        <nav class="main-menu d-flex navbar navbar-expand-xxl">
            <div class="d-flex d-xxl-none align-items-end mt-3">
                <ul class="d-flex justify-content-end list-unstyled m-0">
                    <li hidden>
                        <?php include 'includes/user_menu.php'; ?>
                    </li>
                    <li hidden>
                        <a href="wishlist.php" class="mx-3">
                            <iconify-icon icon="mdi:heart" class="fs-4"></iconify-icon>
                        </a>
                    </li>
                    <li hidden>
                        <div class="cart-icon" data-bs-toggle="offcanvas" data-bs-target="#offcanvasCart" aria-controls="offcanvasCart">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24">
                                <path fill="currentColor" d="M8.5 19a1.5 1.5 0 1 0 1.5 1.5A1.5 1.5 0 0 0 8.5 19ZM19 16H7a1 1 0 0 1 0-2h8.491a3.013 3.013 0 0 0 2.885-2.176l1.585-5.55A1 1 0 0 0 19 5H6.74a3.007 3.007 0 0 0-2.82-2H3a1 1 0 0 0 0 2h.921a1.005 1.005 0 0 1 .962.725l.155.545v.005l1.641 5.742A3 3 0 0 0 7 18h12a1 1 0 0 0 0-2Zm-1.326-9l-1.22 4.274a1.005 1.005 0 0 1-.963.726H8.754l-.255-.892L7.326 7ZM16.5 19a1.5 1.5 0 1 0 1.5 1.5a1.5 1.5 0 0 0-1.5-1.5Z"/>
                            </svg>
                            <span class="cart-count">0</span>
                        </div>
                    </li>
                    <li hidden>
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
                        <option>Comprar por Categoría</option>
                        <option>Ropa</option>
                        <option>Comida</option>
                        <option>Juguetes</option>
                    </select>

                    <ul class="navbar-nav menu-list list-unstyled d-flex gap-md-3 mb-0">
                        <li class="nav-item">
                            <a href="index.php" class="nav-link">Inicio</a>
                        </li>
                        <li class="nav-item">
                            <a href="shop.php" class="nav-link">Tienda</a>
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

    <!-- Contenido principal -->
    <main class="main">
        <div class="container">
            <div class="product-details">
                <div class="row">
                    <div class="col-md-6">
                        <div class="product-image">
                            <img src="<?php echo getImageUrl($product['image_url'] ?? ''); ?>" 
                                 alt="<?php echo htmlspecialchars($product['name'] ?? ''); ?>" 
                                 class="img-fluid"
                                 onerror="this.onerror=null; this.src='<?php echo $base_url; ?>/images/products/default-product.jpg';">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="product-info">
                            <h1 class="product-title"><?php echo htmlspecialchars($product['name'] ?? ''); ?></h1>
                            <?php if (isset($product['category_name'])): ?>
                            <div class="product-category">
                                <iconify-icon icon="mdi:tag"></iconify-icon>
                                <?php echo htmlspecialchars($product['category_name']); ?>
                            </div>
                            <?php endif; ?>
                            <div class="product-price">
                                <?php if (isset($product['discount_price']) && $product['discount_price'] < $product['price']): ?>
                                    <span class="text-decoration-line-through">$<?php echo number_format($product['price'], 2); ?></span>
                                    $<?php echo number_format($product['discount_price'], 2); ?>
                                <?php else: ?>
                                    $<?php echo number_format($product['price'], 2); ?>
                                <?php endif; ?>
                            </div>
                            <div class="product-description">
                                <?php echo nl2br(htmlspecialchars($product['description'] ?? '')); ?>
                            </div>
                            <div class="quantity-selector mb-4">
                                <button type="button" onclick="decreaseQuantity()">-</button>
                                <input type="number" id="quantity" value="1" min="1" max="<?php echo $product['stock'] ?? 1; ?>" readonly>
                                <button type="button" onclick="increaseQuantity()">+</button>
                            </div>
                            <div class="product-actions d-flex gap-3">
                                <?php if (isset($_SESSION['user_id'])): ?>
                                    <button class="btn btn-cart flex-grow-1" onclick="addProductToCart(<?php echo $product['id']; ?>)">
                                        <iconify-icon icon="mdi:cart-plus" class="me-2"></iconify-icon>
                                        Agregar al carrito
                                    </button>
                                    <button class="btn btn-primary flex-grow-1" onclick="buyNow(<?php echo $product['id']; ?>)">
                                        <iconify-icon icon="mdi:credit-card" class="me-2"></iconify-icon>
                                        Comprar Ahora
                                    </button>
                                <?php else: ?>
                                    <button class="btn btn-cart flex-grow-1" onclick="showLoginRequired()">
                                        <iconify-icon icon="mdi:cart-plus" class="me-2"></iconify-icon>
                                        Iniciar sesión para comprar
                                    </button>
                                <?php endif; ?>
                                <button class="btn btn-wishlist" onclick="toggleWishlist(<?php echo $product['id']; ?>)">
                                    <iconify-icon icon="mdi:heart" class="me-2"></iconify-icon>
                                    Agregar a favoritos
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Productos similares -->
            <?php if (!empty($related_products)): ?>
            <div class="similar-products mt-5">
                <h2 class="mb-4">Productos similares</h2>
                <div class="swiper similar-products-swiper">
                    <div class="swiper-wrapper">
                        <?php foreach ($related_products as $related): ?>
                        <div class="swiper-slide">
                            <div class="card h-100">
                                <div class="position-relative">
                                    <?php if ($related['is_new']): ?>
                                    <div class="badge-new">Nuevo</div>
                                    <?php endif; ?>
                                    <?php if ($related['discount'] > 0): ?>
                                    <div class="badge-discount">-<?php echo $related['discount']; ?>%</div>
                                    <?php endif; ?>
                                    <img src="<?php echo getImageUrl($related['image_url']); ?>" 
                                         class="card-img-top" 
                                         alt="<?php echo htmlspecialchars($related['name']); ?>"
                                         onerror="this.onerror=null; this.src='<?php echo $base_url; ?>/images/products/default-product.jpg';"
                                         onclick="window.location.href='single_product.php?id=<?php echo $related['id']; ?>'">
                                </div>
                                <div class="card-body">
                                    <h5 class="card-title"><?php echo htmlspecialchars($related['name']); ?></h5>
                                    <div class="rating mb-2">
                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                            <iconify-icon icon="clarity:star-solid" 
                                                         class="<?php echo $i <= $related['rating'] ? 'text-warning' : 'text-muted'; ?>">
                                            </iconify-icon>
                                        <?php endfor; ?>
                                        <span class="ms-1"><?php echo number_format($related['rating'], 1); ?></span>
                                    </div>
                                    <div class="price mb-3">
                                        <?php if ($related['discount'] > 0): ?>
                                            <span class="text-decoration-line-through text-muted me-2">
                                                $<?php echo number_format($related['price'], 2); ?>
                                            </span>
                                            <span class="text-primary">
                                                $<?php echo number_format($related['price'] * (1 - $related['discount']/100), 2); ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="text-primary">
                                                $<?php echo number_format($related['price'], 2); ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="swiper-pagination"></div>
                    <div class="swiper-button-next"></div>
                    <div class="swiper-button-prev"></div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </main>

    <!-- Incluir el contador del carrito -->
    <?php include 'includes/cart_counter.php'; ?>

    <!-- Incluir el carrito lateral -->
    <?php include 'includes/cart_sidebar.php'; ?>

    <!-- Scripts necesarios -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="script.js"></script>

    <script>
        // Proveer función global addToCart si no está disponible
        if (typeof window.addToCart !== 'function') {
            window.addToCart = async function(productId, quantity = 1) {
                try {
                    const response = await fetch('ajax/cart_operations.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: `action=addToCart&product_id=${productId}&quantity=${quantity}`
                    });

                    const data = await response.json();
                    if (data.success) {
                        if (typeof updateCartCounter === 'function') {
                            updateCartCounter();
                        }
                        if (typeof updateCartContent === 'function') {
                            updateCartContent();
                        }
                        // Abrir el carrito lateral automáticamente
                        const offcanvasEl = document.getElementById('offcanvasCart');
                        if (offcanvasEl && typeof bootstrap !== 'undefined') {
                            const offcanvas = bootstrap.Offcanvas.getOrCreateInstance(offcanvasEl);
                            offcanvas.show();
                        }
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
                        throw new Error(data.message || 'Error al agregar al carrito');
                    }
                } catch (error) {
                    console.error('Error en addToCart:', error);
                    if (typeof Swal !== 'undefined') {
                        await Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: error.message || 'Error al agregar al carrito'
                        });
                    } else {
                        alert('Error al agregar al carrito');
                    }
                    return false;
                }
            }
        }

        if (typeof window.updateCartContent !== 'function') {
            window.updateCartContent = async function() {
                const cartItems = document.getElementById('cart-items');
                const cartSubtotal = document.getElementById('cart-subtotal');
                const cartShipping = document.getElementById('cart-shipping');
                const cartTotal = document.getElementById('cart-total');

                const renderItems = (items, totals) => {
                    if (cartItems) {
                        if (items && items.length > 0) {
                            cartItems.innerHTML = items.map(item => {
                                const price = parseFloat(item.price) || 0;
                                const quantity = parseInt(item.quantity) || 0;
                                const img = item.image_url || 'images/products/default-product.jpg';
                                return `
                                    <li class="list-group-item d-flex align-items-center gap-3">
                                        <img src="${img}" alt="${item.name}" class="cart-item-image">
                                        <div class="cart-item-details">
                                            <div class="cart-item-title">${item.name}</div>
                                            <div class="cart-item-price">$${price.toFixed(2)}</div>
                                            <div class="quantity-controls">
                                                <span class="quantity-btn">x${quantity}</span>
                                            </div>
                                        </div>
                                        <button class="quantity-btn" onclick="removeFromCart(${item.cart_id})">
                                            <iconify-icon icon="mdi:trash-can" style="color:#dc3545"></iconify-icon>
                                        </button>
                                    </li>
                                `;
                            }).join('');
                        } else {
                            cartItems.innerHTML = '<li class="list-group-item text-center">Tu carrito está vacío</li>';
                        }
                    }
                    if (totals) {
                        const sub = parseFloat(totals.subtotal || 0);
                        const ship = parseFloat(totals.shipping || 0);
                        const final = parseFloat(totals.final_total || 0);
                        if (cartSubtotal) cartSubtotal.textContent = `$${sub.toFixed(2)}`;
                        if (cartShipping) cartShipping.textContent = totals.has_physical_products && ship > 0 ? `$${ship.toFixed(2)}` : 'GRATIS';
                        if (cartTotal) cartTotal.textContent = `$${final.toFixed(2)}`;
                    }
                };

                try {
                    // Intento 1: endpoint dedicado de contenido
                    const resp1 = await fetch('ajax/get_cart_contents.php');
                    if (resp1.ok) {
                        const data1 = await resp1.json();
                        if (data1 && data1.success && Array.isArray(data1.items)) {
                            renderItems(data1.items, {
                                subtotal: data1.subtotal || 0,
                                shipping: data1.shipping || 0,
                                final_total: data1.final_total || 0,
                                has_physical_products: !!data1.has_physical_products
                            });
                            return true;
                        }
                    } else {
                        throw new Error(`HTTP ${resp1.status}`);
                    }
                } catch (e) {
                    console.warn('Fallo get_cart_contents, probando getCart:', e);
                }

                try {
                    // Intento 2: acción getCart del controlador principal
                    const resp2 = await fetch('ajax/cart_operations.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: 'action=getCart'
                    });
                    if (resp2.ok) {
                        const data2 = await resp2.json();
                        if (data2 && data2.success && data2.data) {
                            renderItems(data2.data.items || [], {
                                subtotal: data2.data.total || 0,
                                shipping: 0,
                                final_total: data2.data.total || 0,
                                has_physical_products: false
                            });
                            return true;
                        }
                    } else {
                        throw new Error(`HTTP ${resp2.status}`);
                    }
                } catch (e2) {
                    console.error('Error al actualizar contenido del carrito (fallback):', e2);
                }
                return false;
            }
        }

        if (typeof window.removeFromCart !== 'function') {
            window.removeFromCart = async function(cartId) {
                try {
                    const response = await fetch('ajax/cart_operations.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: `action=remove&cart_id=${cartId}`
                    });
                    const data = await response.json();
                    if (data.success) {
                        if (typeof updateCartCounter === 'function') updateCartCounter();
                        if (typeof updateCartContent === 'function') updateCartContent();
                        if (typeof Swal !== 'undefined') {
                            await Swal.fire({
                                icon: 'success',
                                title: 'Item eliminado',
                                timer: 1200,
                                showConfirmButton: false
                            });
                        }
                        return true;
                    } else {
                        throw new Error(data.message || 'No se pudo eliminar el item');
                    }
                } catch (e) {
                    console.error('Error al eliminar del carrito:', e);
                    if (typeof Swal !== 'undefined') {
                        await Swal.fire({ icon: 'error', title: 'Error', text: e.message || 'Error al eliminar' });
                    }
                    return false;
                }
            }
        }

        // Ocultar preloader cuando la página esté cargada
        window.addEventListener('load', function() {
            const preloader = document.querySelector('.preloader-wrapper');
            if (preloader) {
                preloader.style.display = 'none';
            }
        });

        // Manejo global de promesas no capturadas para evitar errores "Uncaught (in promise)"
        window.addEventListener('unhandledrejection', function(e) {
            console.warn('Promesa rechazada capturada globalmente:', e.reason);
            e.preventDefault();
        });

        // Manejo de errores de runtime
        if (typeof chrome !== 'undefined' && chrome.runtime && chrome.runtime.lastError) {
            // Ignorar errores de extensiones del navegador
            console.log('Runtime error ignorado:', chrome.runtime.lastError);
        }

        // Función para agregar al carrito con mejor manejo de errores
        function addProductToCart(productId) {
            let quantity = 1;
            const quantityInput = document.getElementById('quantity');
            if (quantityInput) {
                quantity = parseInt(quantityInput.value);
                if (isNaN(quantity) || quantity < 1) {
                    quantity = 1;
                }
            }
            // Validar productId
            if (!productId || isNaN(productId) || productId < 1) {
                showError('ID de producto no válido');
                return;
            }
            if (typeof window.addToCart === 'function') {
                try {
                    window.addToCart(productId, quantity);
                } catch (error) {
                    console.error('Error al llamar window.addToCart:', error);
                    showError('Error al agregar al carrito');
                }
            } else {
                console.error('Función addToCart no disponible');
                showError('Error: Función de carrito no disponible');
            }
        }

        // Función para mostrar errores
        function showError(message) {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: message
                });
            } else {
                alert(message);
            }
        }

        // Función para mostrar mensaje de login requerido
        function showLoginRequired() {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'warning',
                    title: 'Inicio de sesión requerido',
                    text: 'Debes iniciar sesión para agregar productos al carrito',
                    showCancelButton: true,
                    confirmButtonText: 'Iniciar sesión',
                    cancelButtonText: 'Cancelar'
                }).then((result) => {
                    if (result.isConfirmed) {
                        window.location.href = 'login.php';
                    }
                });
            } else {
                alert('Debes iniciar sesión para agregar productos al carrito');
                window.location.href = 'login.php';
            }
        }

        // Funciones para el selector de cantidad
        function decreaseQuantity() {
            const input = document.getElementById('quantity');
            if (!input) return;
            
            const currentValue = parseInt(input.value);
            const minValue = parseInt(input.min);
            
            if (currentValue > minValue) {
                input.value = currentValue - 1;
            }
        }

        function increaseQuantity() {
            const input = document.getElementById('quantity');
            if (!input) return;
            
            const currentValue = parseInt(input.value);
            const maxValue = parseInt(input.max);
            
            if (currentValue < maxValue) {
                input.value = currentValue + 1;
            }
        }

        // Función para agregar a favoritos
        async function toggleWishlist(productId) {
            try {
                console.log('Agregando producto a favoritos:', productId);
                
                // Verificar si el usuario está autenticado
                const response = await fetch('add_to_wishlist.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ product_id: productId })
                });

                const data = await response.json();
                console.log('Respuesta de wishlist:', data);

                if (data.success) {
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'success',
                            title: '¡Agregado a favoritos!',
                            text: data.message,
                            timer: 2000,
                            showConfirmButton: false
                        });
                    } else {
                        alert(data.message);
                    }
                    
                    // Cambiar el icono del botón para mostrar que está en favoritos
                    const wishlistButton = document.querySelector(`button[onclick="toggleWishlist(${productId})"]`);
                    if (wishlistButton) {
                        wishlistButton.innerHTML = '<iconify-icon icon="mdi:heart" class="me-2" style="color: #dc3545;"></iconify-icon>En favoritos';
                        wishlistButton.classList.add('btn-success');
                        wishlistButton.classList.remove('btn-wishlist');
                    }
                } else {
                    if (data.message.includes('ya está en tu lista de deseos')) {
                        // Si ya está en favoritos, preguntar si desea eliminarlo
                        if (typeof Swal !== 'undefined') {
                            const result = await Swal.fire({
                                title: '¿Eliminar de favoritos?',
                                text: 'Este producto ya está en tu lista de deseos. ¿Deseas eliminarlo?',
                                icon: 'question',
                                showCancelButton: true,
                                confirmButtonColor: '#dc3545',
                                cancelButtonColor: '#6c757d',
                                confirmButtonText: 'Sí, eliminar',
                                cancelButtonText: 'Cancelar'
                            });
                            
                            if (result.isConfirmed) {
                                // Buscar el ID del wishlist para eliminarlo
                                await removeFromWishlistByProductId(productId);
                            }
                        } else {
                            if (confirm('Este producto ya está en tu lista de deseos. ¿Deseas eliminarlo?')) {
                                await removeFromWishlistByProductId(productId);
                            }
                        }
                    } else {
                        if (typeof Swal !== 'undefined') {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: data.message
                            });
                        } else {
                            alert('Error: ' + data.message);
                        }
                    }
                }
            } catch (error) {
                console.error('Error en toggleWishlist:', error);
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Ocurrió un error al actualizar la lista de deseos'
                    });
                } else {
                    alert('Error al actualizar la lista de deseos');
                }
            }
        }

        // Función auxiliar para eliminar de wishlist por product_id
        async function removeFromWishlistByProductId(productId) {
            try {
                // Primero obtener el wishlist_id
                const response = await fetch('get_wishlist_id.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ product_id: productId })
                });

                const data = await response.json();
                
                if (data.success && data.wishlist_id) {
                    // Ahora eliminar usando el wishlist_id
                    const removeResponse = await fetch('remove_from_wishlist.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({ wishlist_id: data.wishlist_id })
                    });

                    const removeData = await removeResponse.json();
                    
                    if (removeData.success) {
                        if (typeof Swal !== 'undefined') {
                            Swal.fire({
                                icon: 'success',
                                title: '¡Eliminado!',
                                text: removeData.message,
                                timer: 2000,
                                showConfirmButton: false
                            });
                        } else {
                            alert(removeData.message);
                        }
                        
                        // Restaurar el icono del botón
                        const wishlistButton = document.querySelector(`button[onclick="toggleWishlist(${productId})"]`);
                        if (wishlistButton) {
                            wishlistButton.innerHTML = '<iconify-icon icon="mdi:heart" class="me-2"></iconify-icon>Agregar a favoritos';
                            wishlistButton.classList.remove('btn-success');
                            wishlistButton.classList.add('btn-wishlist');
                        }
                    } else {
                        throw new Error(removeData.message);
                    }
                } else {
                    throw new Error('No se pudo encontrar el item en la lista de deseos');
                }
            } catch (error) {
                console.error('Error al eliminar de wishlist:', error);
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Error al eliminar de favoritos'
                    });
                } else {
                    alert('Error al eliminar de favoritos');
                }
            }
        }

        // Función para comprar ahora (redirigir al formulario de pago)
        async function buyNow(productId) {
            try {
                console.log('buyNow iniciado para producto:', productId);
                
                // Obtener la cantidad seleccionada
                let quantity = 1;
                const quantityInput = document.getElementById('quantity');
                if (quantityInput) {
                    quantity = parseInt(quantityInput.value);
                    if (isNaN(quantity) || quantity < 1) {
                        quantity = 1;
                    }
                }

                // Mostrar indicador de carga
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        title: 'Procesando...',
                        text: 'Redirigiendo al pago seguro',
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });
                }

                // Redirigir al formulario de pago
                const paymentUrl = `payment_form.php?product_id=${productId}&quantity=${quantity}`;
                console.log('Redirigiendo al formulario de pago:', paymentUrl);
                
                // Pequeño retraso para que se vea el loading (opcional, pero mejora UX)
                setTimeout(() => {
                    window.location.href = paymentUrl;
                }, 500);

            } catch (error) {
                console.error('Error en buyNow:', error);
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: error.message
                    });
                } else {
                    alert('Error: ' + error.message);
                }
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            console.log('DOM cargado en single_product.php'); // Debug log
            
            // Inicializar el carrito
            if (typeof loadCart === 'function') {
                try {
                    loadCart();
                } catch (error) {
                    console.error('Error al cargar el carrito:', error);
                }
            }

            // Inicializar el contador del carrito
            if (typeof updateCartCount === 'function') {
                try {
                    updateCartCount();
                } catch (error) {
                    console.error('Error al actualizar contador del carrito:', error);
                }
            }

            // Manejar el clic en el icono del carrito en el menú móvil
            const cartLink = document.querySelector('.mobile-menu a[data-bs-target="#offcanvasCart"]');
            if (cartLink) {
                cartLink.addEventListener('click', function(e) {
                    e.preventDefault();
                    try {
                        const offcanvasCart = new bootstrap.Offcanvas(document.getElementById('offcanvasCart'));
                        offcanvasCart.show();
                        
                        // Actualizar el carrito cuando se abre
                        setTimeout(() => {
                            if (typeof updateCartContent === 'function') {
                                updateCartContent();
                            }
                        }, 100);
                    } catch (error) {
                        console.error('Error al abrir el carrito:', error);
                    }
                });
            }

            // Inicializar Swiper para productos similares
            try {
                const swiper = new Swiper('.similar-products-swiper', {
                    slidesPerView: 1,
                    spaceBetween: 20,
                    pagination: {
                        el: '.swiper-pagination',
                        clickable: true,
                    },
                    navigation: {
                        nextEl: '.swiper-button-next',
                        prevEl: '.swiper-button-prev',
                    },
                    breakpoints: {
                        768: {
                            slidesPerView: 2,
                        },
                        1024: {
                            slidesPerView: 3,
                        },
                        1200: {
                            slidesPerView: 4,
                        }
                    }
                });
            } catch (error) {
                console.error('Error al inicializar Swiper:', error);
            }
        });

        // Manejo global de errores
        window.addEventListener('error', function(e) {
            console.error('Error capturado:', e.error);
        });

        // Manejo de errores de promesas no capturadas
        window.addEventListener('unhandledrejection', function(e) {
            console.error('Promesa rechazada no capturada:', e.reason);
            e.preventDefault();
        });
    </script>
</body>
</html> 
