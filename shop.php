<?php
require_once 'check_session.php';
require_once 'translations.php';
require_once 'config/database.php';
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
function getImageUrl($image_path) {
    global $base_url;
    
    try {
        error_log("getImageUrl - Input path: " . $image_path);
        
        if (empty($image_path)) {
            $default_path = $base_url . '/images/products/default-product.jpg';
            error_log("getImageUrl - Using default path: " . $default_path);
            return $default_path;
        }
        
        // Si la imagen ya tiene una URL completa, devolverla tal cual
        if (strpos($image_path, 'http') === 0) {
            error_log("getImageUrl - Full URL detected: " . $image_path);
            return $image_path;
        }
        
        // Limpiar la ruta de la imagen
        $image_path = ltrim($image_path, '/');
        error_log("getImageUrl - Cleaned path: " . $image_path);
        
        // Si la imagen ya incluye 'images/products/', devolverla tal cual
        if (strpos($image_path, 'images/products/') === 0) {
            $full_path = $base_url . '/' . $image_path;
            error_log("getImageUrl - Full products path: " . $full_path);
            return $full_path;
        }
        
        // Por defecto, asumir que es solo el nombre del archivo
        $final_path = $base_url . '/images/products/' . $image_path;
        error_log("getImageUrl - Final path: " . $final_path);
        return $final_path;
    } catch (Exception $e) {
        error_log("Error en getImageUrl: " . $e->getMessage());
        return $base_url . '/images/products/default-product.jpg';
    }
}

// Obtener productos de la base de datos
try {
    $stmt = $conn->query("SELECT * FROM products WHERE active = 1 ORDER BY created_at DESC");
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    error_log("Error al obtener productos: " . $e->getMessage());
    $products = [];
}

// Obtener categorías
try {
    $stmt = $conn->query("SELECT * FROM categories WHERE active = 1 ORDER BY name");
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    error_log("Error al obtener categorías: " . $e->getMessage());
    $categories = [];
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <title>Tienda - Mikummy</title>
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
    <link rel="stylesheet" type="text/css" href="css/cart.css">
<link rel="stylesheet" type="text/css" href="css/sidebar-web.css">
    <link rel="stylesheet" type="text/css" href="css/mobile-fix.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Chilanka&family=Montserrat:wght@300;400;500&display=swap" rel="stylesheet">
    <script src="https://code.iconify.design/iconify-icon/1.0.7/iconify-icon.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <link rel="stylesheet" href="https://unpkg.com/swiper/swiper-bundle.min.css">
    <script src="https://unpkg.com/swiper/swiper-bundle.min.js"></script>
    <script>window.APP_ENV="<?php echo htmlspecialchars(get_app_env()); ?>";</script>
    <style>
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            overflow: hidden;
            background: #fff;
            height: 100%;
        }

        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
        }

        .card img {
            border-radius: 15px 15px 0 0;
            width: 100%;
            height: auto;
            aspect-ratio: 1;
            object-fit: cover;
            transition: transform 0.3s ease;
        }

        @media (max-width: 768px) {
            .card {
                margin-bottom: 1rem;
            }
            
            .card img {
                height: 200px;
                object-fit: cover;
            }
            
            .product-actions {
                flex-direction: column;
                gap: 0.5rem;
            }
            
            .btn-cart, .btn-wishlist {
                width: 100%;
                text-align: center;
            }
            
            .preloader-wrapper {
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: rgba(255, 255, 255, 0.9);
                z-index: 9999;
                display: flex;
                justify-content: center;
                align-items: center;
            }
            
            .preloader {
                width: 50px;
                height: 50px;
                border: 3px solid #f3f3f3;
                border-top: 3px solid #DEAD6F;
                border-radius: 50%;
                animation: spin 1s linear infinite;
            }
            
            @keyframes spin {
                0% { transform: rotate(0deg); }
                100% { transform: rotate(360deg); }
            }
        }

        .card:hover img {
            transform: scale(1.05);
        }

        .card-body {
            padding: 1.5rem;
            position: relative;
        }



        .card-title {
            color: #2c3e50;
            font-size: 1.25rem;
            font-weight: 600;
            margin-bottom: 0.75rem;
            transition: color 0.3s ease;
        }

        .card-title:hover {
            color: #4ECDC4;
        }

        .rating {
            color: #f1c40f;
            margin-bottom: 1rem;
        }

        .rating iconify-icon {
            font-size: 1.1rem;
        }

        .price {
            color: #DEAD6F;
            font-size: 1.35rem;
            font-weight: 700;
            margin-bottom: 1rem;
        }

        .text-decoration-line-through {
            color: #95a5a6;
            font-size: 1.1rem;
        }

        .btn-cart {
            background: #DEAD6F;
            color: white !important;
            border: none;
            border-radius: 8px;
            padding: 0.5rem 1rem;
            font-weight: 500;
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            flex: 1;
        }

        .btn-cart:hover {
            background: #C89B5E;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(222, 173, 111, 0.3);
        }

        .btn-wishlist {
            background: #4ECDC4;
            color: white !important;
            border: none;
            border-radius: 8px;
            padding: 0.5rem;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
        }

        .btn-wishlist:hover {
            background: #45B7AF;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(78, 205, 196, 0.3);
        }

        .btn-wishlist iconify-icon {
            color: white !important;
            font-size: 1.2rem;
        }

        .badge-new {
            background: #4ECDC4;
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            position: absolute;
            top: 15px;
            right: 15px;
            z-index: 1;
            box-shadow: 0 2px 5px rgba(78, 205, 196, 0.3);
        }

        .badge-discount {
            background: #DEAD6F;
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            position: absolute;
            top: 15px;
            right: 15px;
            z-index: 1;
            box-shadow: 0 2px 5px rgba(222, 173, 111, 0.3);
        }

        .product-actions {
            display: flex;
            gap: 0.5rem;
            margin-top: 1rem;
        }

        .product-actions button {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            color: white !important;
        }

        .product-actions button iconify-icon {
            color: white !important;
        }

        .badge {
            font-size: 0.7rem;
            padding: 0.25rem 0.5rem;
        }

        .position-relative {
            position: relative;
        }

        .position-absolute {
            position: absolute;
        }

        .top-0 {
            top: 0;
        }

        .start-100 {
            left: 100%;
        }

        .translate-middle {
            transform: translate(-50%, -50%);
        }

        .rounded-pill {
            border-radius: 50rem;
        }

        .bg-danger {
            background-color: #DEAD6F !important;
        }

        /* Estilos para la barra lateral del carrito */
        .cart-sidebar {
            position: fixed;
            top: 0;
            right: -400px;
            width: 400px;
            height: 100vh;
            background: white;
            box-shadow: -2px 0 5px rgba(0,0,0,0.1);
            z-index: 1000;
            transition: right 0.3s ease;
            overflow-y: auto;
        }

        .cart-sidebar.active {
            right: 0;
        }

        .cart-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 999;
            display: none;
        }

        .cart-overlay.active {
            display: block;
        }

        .cart-header {
            padding: 20px;
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .cart-items {
            padding: 20px;
        }

        .cart-item {
            display: flex;
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 1px solid #eee;
        }

        .cart-item img {
            width: 80px;
            height: 80px;
            object-fit: cover;
            margin-right: 15px;
        }

        .cart-item-details {
            flex: 1;
        }

        .cart-item-title {
            font-weight: bold;
            margin-bottom: 5px;
        }

        .cart-item-price {
            color: #DEAD6F;
            font-weight: bold;
        }

        .cart-item-quantity {
            display: flex;
            align-items: center;
            margin-top: 10px;
        }

        .quantity-btn {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            padding: 5px 10px;
            cursor: pointer;
        }

        .quantity-input {
            width: 50px;
            text-align: center;
            margin: 0 5px;
        }

        .cart-footer {
            padding: 20px;
            border-top: 1px solid #eee;
        }

        .cart-total {
            display: flex;
            justify-content: space-between;
            margin-bottom: 20px;
            font-weight: bold;
        }

        .checkout-btn {
            width: 100%;
            padding: 10px;
            background: #DEAD6F;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }

        /* Estilos para el menú móvil */
        .mobile-menu {
            display: none;
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            background: white;
            box-shadow: 0 -2px 10px rgba(0,0,0,0.1);
            z-index: 1000;
            padding: 10px 0;
        }

        .mobile-menu ul {
            display: flex;
            justify-content: space-around;
            align-items: center;
            list-style: none;
            margin: 0;
            padding: 0;
        }

        .mobile-menu li {
            text-align: center;
        }

        .mobile-menu a {
            color: #333;
            text-decoration: none;
            display: flex;
            flex-direction: column;
            align-items: center;
            font-size: 0.8rem;
        }

        .mobile-menu iconify-icon {
            font-size: 1.5rem;
            margin-bottom: 4px;
        }

        /* Ajuste para el contenido principal */
        body {
            padding-bottom: 70px; /* Altura del menú móvil */
        }

        @media (max-width: 1399px) {
            .mobile-menu {
                display: block;
            }
            
            /* Ocultar el menú superior en móvil */
            .d-flex.d-lg-none.align-items-end.mt-3 {
                display: none !important;
            }
        }

        .cart-icon {
            position: relative;
            display: inline-block;
        }

        .cart-count {
            position: absolute;
            top: -8px;
            right: -8px;
            background-color: #F28D9E;
            color: white;
            border-radius: 50%;
            min-width: 18px;
            height: 18px;
            font-size: 11px;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 0 4px;
            font-weight: bold;
            border: 2px solid white;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .cart-icon iconify-icon {
            font-size: 1.5rem;
            color: #333;
        }

        @media (max-width: 768px) {
            .cart-count {
                top: -6px;
                right: -6px;
                min-width: 16px;
                height: 16px;
                font-size: 10px;
            }
        }

        /* Estilos para el modal de detalles del producto */
        .product-image-container {
            position: relative;
            overflow: hidden;
            border-radius: 10px;
            margin-bottom: 1rem;
        }

        .product-image-container img {
            width: 100%;
            height: auto;
            object-fit: cover;
            transition: transform 0.3s ease;
        }

        .product-image-container:hover img {
            transform: scale(1.05);
        }

        .modal-content {
            border: none;
            border-radius: 15px;
        }

        .modal-header {
            border-bottom: 1px solid #eee;
            padding: 1.5rem;
        }

        .modal-body {
            padding: 2rem;
        }

        .product-category .badge {
            font-size: 0.9rem;
            padding: 0.5rem 1rem;
        }

        .product-price h4 {
            font-size: 1.5rem;
            font-weight: 600;
        }

        .product-description {
            color: #666;
            line-height: 1.6;
        }

        .product-stock {
            color: #666;
        }

        .product-stock .fw-bold {
            color: #28a745;
        }

        @media (max-width: 768px) {
            .modal-body {
                padding: 1rem;
            }

            .product-image-container {
                margin-bottom: 1.5rem;
            }
        }

        /* Estilos para los enlaces de productos */
        .product-link {
            text-decoration: none;
            color: inherit;
            display: block;
            transition: all 0.3s ease;
        }

        .product-link:hover {
            color: #DEAD6F;
        }

        .product-card {
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
        }

        .product-image {
            overflow: hidden;
            border-radius: 15px 15px 0 0;
        }

        .product-image img {
            transition: transform 0.3s ease;
        }

        .product-card:hover .product-image img {
            transform: scale(1.05);
        }

        .btn-cart, .btn-wishlist {
            cursor: pointer;
            z-index: 2;
        }

        /* Estilos para las estrellas de calificación */
        .stars-container {
            display: flex;
            align-items: center;
            gap: 0.2rem;
        }

        .star-rating {
            transition: all 0.2s ease;
        }

        .star-rating:hover {
            transform: scale(1.2);
        }

        .star-rating.active {
            color: #FFD700 !important;
        }

        .rating-value {
            font-size: 0.9rem;
            color: #666;
            margin-left: 0.5rem;
        }
    </style>
</head>

<body>
<svg xmlns="http://www.w3.org/2000/svg" style="display: none;">
<defs>
<symbol xmlns="http://www.w3.org/2000/svg" id="cart" viewBox="0 0 24 24">
        <path fill="currentColor"
          d="M8.5 19a1.5 1.5 0 1 0 1.5 1.5A1.5 1.5 0 0 0 8.5 19ZM19 16H7a1 1 0 0 1 0-2h8.491a3.013 3.013 0 0 0 2.885-2.176l1.585-5.55A1 1 0 0 0 19 5H6.74a3.007 3.007 0 0 0-2.82-2H3a1 1 0 0 0 0 2h.921a1.005 1.005 0 0 1 .962.725l.155.545v.005l1.641 5.742A3 3 0 0 0 7 18h12a1 1 0 0 0 0-2Zm-1.326-9l-1.22 4.274a1.005 1.005 0 0 1-.963.726H8.754l-.255-.892L7.326 7ZM16.5 19a1.5 1.5 0 1 0 1.5 1.5a1.5 1.5 0 0 0-1.5-1.5Z" />
      </symbol>
</defs>
</svg>
    <div class="preloader-wrapper">
        <div class="preloader"></div>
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

    <section id="shop" class="my-5">
        <div class="container">
            <div class="row">
                <div class="col-12 text-center mb-5">
                    <h1 class="display-3 fw-normal">Tienda</h1>
                    <p class="secondary-font text-muted">Descubre nuestros productos para mascotas</p>
                </div>
            </div>

            <!-- Filtros -->
            <div class="filters">
                <div class="container">
                    <div hidden class="filter-section">
                        <h3><?php echo t('categories'); ?></h3>
                        <ul class="category-list" id="categoryList">
                            <!-- Las categorías se cargarán dinámicamente aquí -->
                        </ul>
                    </div>
                    <div class="row mb-4">
                        <div class="col-md-3">
                            <select class="form-select rounded-1" id="sortSelect">
                                <option value="">Ordenar por</option>
                                <option value="price_asc">Precio: Menor a Mayor</option>
                                <option value="price_desc">Precio: Mayor a Menor</option>
                                <option value="name_asc">Nombre: A-Z</option>
                                <option value="name_desc">Nombre: Z-A</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <select class="form-select rounded-1" id="categorySelect">
                                <option value="">Todas las categorías</option>
                                <?php foreach ($categories as $category): ?>
                                    <option value="<?php echo htmlspecialchars($category['id']); ?>">
                                        <?php echo htmlspecialchars($category['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <select class="form-select rounded-1" id="brandSelect">
                                <option value="">Todas las marcas</option>
                                <option value="Waggy">Waggy</option>
                                <option value="PetCare">PetCare</option>
                                <option value="HappyPets">HappyPets</option>
                                <option value="AllPets">AllPets</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <div class="input-group">
                                <input type="text" class="form-control rounded-1" id="searchInput" placeholder="Buscar productos...">
                                <button class="btn btn-primary rounded-1" onclick="searchProducts()">
                                    <iconify-icon icon="tabler:search"></iconify-icon>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Productos -->
            <div class="row" id="productsContainer">
                <?php foreach ($products as $product): ?>
                <div class="col-md-4 mb-4">
                    <div class="card position-relative product-card" onclick="showProductDetails(<?php echo $product['id']; ?>)">
                        <?php if ($product['is_new']): ?>
                        <div class="z-1 position-absolute rounded-3 m-2 px-3 pt-1 bg-light">
                            <span class="text-primary">Nuevo</span>
                        </div>
                        <?php endif; ?>
                        <?php if ($product['discount'] > 0): ?>
                        <div class="z-1 position-absolute rounded-3 m-2 px-3 pt-1 bg-light" style="top: 40px;">
                            <span class="text-danger">-<?php echo $product['discount']; ?>%</span>
                        </div>
                        <?php endif; ?>
                        <div class="product-image">
                            <img src="<?php echo getImageUrl($product['image_url']); ?>" 
                                 class="img-fluid rounded-4" 
                                 alt="<?php echo htmlspecialchars($product['name']); ?>"
                                 onerror="this.onerror=null; this.src='<?php echo getImageUrl('default-product.jpg'); ?>'">
                        </div>
                        
                        <h3 class="card-title pt-4 pb-3 m-0"><?php echo htmlspecialchars($product['name']); ?></h3>
                        <div class="card-text">
                            <span class="rating secondary-font">
                                <div class="stars-container">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <iconify-icon icon="clarity:star-solid" 
                                                     class="star-rating" 
                                                     data-rating="<?php echo $i; ?>"
                                                     data-product-id="<?php echo $product['id']; ?>"
                                                     style="cursor: pointer; font-size: 1.1rem; color: #ccc;"
                                                     onmouseover="hoverStar(this)"
                                                     onmouseout="resetStar(this)"
                                                     onclick="rateProduct(<?php echo $product['id']; ?>, <?php echo $i; ?>)">
                                        </iconify-icon>
                                    <?php endfor; ?>
                                    <span class="rating-value ms-1"><?php echo number_format($product['rating'], 1); ?></span>
                                </div>
                            </span>
                            <h3 class="secondary-font text-primary">
                                <?php if ($product['discount'] > 0): ?>
                                    <span class="text-decoration-line-through text-muted me-2">
                                        $<?php echo number_format($product['price'], 2); ?>
                                    </span>
                                    $<?php echo number_format($product['price'] * (1 - $product['discount']/100), 2); ?>
                                <?php else: ?>
                                    $<?php echo number_format($product['price'], 2); ?>
                                <?php endif; ?>
                            </h3>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Paginación -->
            <div class="row mt-5">
                <div class="col-12">
                    <nav aria-label="Navegación de páginas">
                        <ul class="pagination justify-content-center">
                            <li class="page-item disabled">
                                <a class="page-link" href="#" tabindex="-1">Anterior</a>
                            </li>
                            <li class="page-item active"><a class="page-link" href="#">1</a></li>
                            <li class="page-item"><a class="page-link" href="#">2</a></li>
                            <li class="page-item"><a class="page-link" href="#">3</a></li>
                            <li class="page-item">
                                <a class="page-link" href="#">Siguiente</a>
                            </li>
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
 
    <?php include 'includes/chat_bubble.php'; ?>

    <!-- Incluir el contador del carrito -->
    <?php include 'includes/cart_counter.php'; ?>

    <!-- Incluir el carrito lateral -->
    <?php include 'includes/cart_sidebar.php'; ?>

    <!-- Scripts necesarios -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    

    <script>
    // Función para manejar las rutas de imágenes en JavaScript
    function getImageUrl(image_path) {
        // Si la imagen ya es una URL completa, devolverla tal cual
        if (image_path && image_path.startsWith('http')) {
            return image_path;
        }
        
        // Si no hay imagen, usar la imagen por defecto
        if (!image_path) {
            const isLocalhost = window.location.hostname === 'localhost' || window.location.hostname === '127.0.0.1';
            let baseUrl = window.location.origin;
            
            if (isLocalhost) {
                baseUrl += '/Mikkummy';
            }
            
            return baseUrl + '/images/products/default-product.jpg';
        }
        
        // Para URLs relativas, construir la URL completa
        const isLocalhost = window.location.hostname === 'localhost' || window.location.hostname === '127.0.0.1';
        let baseUrl = window.location.origin;
        
        if (isLocalhost) {
            baseUrl += '/Mikkummy';
        }
        
        // Si la imagen ya incluye 'images/products/', devolverla tal cual
        if (image_path.startsWith('images/products/')) {
            return baseUrl + '/' + image_path;
        }
        
        // Por defecto, asumir que es solo el nombre del archivo
        return baseUrl + '/images/products/' + image_path;
    }

    $(document).ready(function() {
        // Ocultar el preloader cuando la página esté lista
        $('.preloader-wrapper').fadeOut('slow');
        
        // Cargar productos con lazy loading
        function loadProducts() {
            const urlParams = new URLSearchParams(window.location.search);
            const category = urlParams.get('category');
            
            $.ajax({
                url: `get_products.php${category ? '?category=' + category : ''}`,
                method: 'GET',
                success: function(response) {
                    try {
                        // Asegurarse de que la respuesta sea un objeto
                        if (typeof response === 'string') {
                            response = JSON.parse(response);
                        }

                        if (!response.success) {
                            throw new Error(response.message || 'Error al cargar los productos');
                        }

                        if (!Array.isArray(response.products)) {
                            throw new Error('Formato de datos inválido: los productos no son un array');
                        }

                        const container = $('#productsContainer');
                        if (!container.length) return;
                        
                        container.html(response.products.map(product => `
                            <div class="col-md-4 mb-4">
                                <div class="card position-relative product-card" onclick="window.location.href='single_product.php?id=${product.id}'">
                                    ${product.is_new ? `
                                        <div class="z-1 position-absolute rounded-3 m-2 px-3 pt-1 bg-light">
                                            <span class="text-primary">Nuevo</span>
                                        </div>
                                    ` : ''}
                                    ${product.discount > 0 ? `
                                        <div class="z-1 position-absolute rounded-3 m-2 px-3 pt-1 bg-light" style="top: 40px;">
                                            <span class="text-danger">-${product.discount}%</span>
                                        </div>
                                    ` : ''}
                                    <div class="product-image">
                                        <img src="${getImageUrl(product.image_url)}" 
                                             class="img-fluid rounded-4" 
                                             alt="${product.name || 'Producto'}"
                                             onerror="this.onerror=null; this.src='images/products/default-product.jpg';">
                                    </div>
                                    <div class="card-body">
                                        <h3 class="card-title pt-4 pb-3 m-0">${product.name || 'Producto sin nombre'}</h3>
                                        <div class="card-text">
                                            <span class="rating secondary-font">
                                                ${Array(5).fill().map((_, i) => `
                                                    <iconify-icon icon="clarity:star-solid" 
                                                                 class="${i < (product.rating || 0) ? 'text-primary' : 'text-muted'}">
                                                    </iconify-icon>
                                                `).join('')}
                                                ${(product.rating || 0).toFixed(1)}
                                            </span>
                                            <h3 class="secondary-font text-primary">
                                                ${product.discount > 0 ? `
                                                    <span class="text-decoration-line-through text-muted me-2">
                                                        $${parseFloat(product.price || 0).toFixed(2)}
                                                    </span>
                                                    $${(parseFloat(product.price || 0) * (1 - (product.discount || 0)/100)).toFixed(2)}
                                                ` : `$${parseFloat(product.price || 0).toFixed(2)}`}
                                            </h3>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        `).join(''));
                    } catch (error) {
                        console.error('Error al procesar los productos:', error);
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: error.message || 'Error al cargar los productos'
                        });
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Error al cargar productos:', error);
                    let errorMessage = 'Error al cargar los productos';
                    
                    try {
                        const response = JSON.parse(xhr.responseText);
                        errorMessage = response.message || errorMessage;
                    } catch (e) {
                        console.error('Error al parsear respuesta:', e);
                    }

                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: errorMessage
                    });
                }
            });
        }
        
        // Cargar productos inicialmente
        loadProducts();
        
        // Manejar el cambio de categorías
        $('#categorySelect').on('change', function() {
            $('.preloader-wrapper').show();
            loadProducts();
        });
        
        // Manejar el ordenamiento
        $('#sortSelect').on('change', function() {
            $('.preloader-wrapper').show();
            loadProducts();
        });
    });
    </script>

    <!-- Agregar antes del cierre del body -->
    <?php include 'includes/mobile_menu.php'; ?>

    <script>
    // Variables globales para el producto actual
    let currentProduct = null;

    // Función para mostrar los detalles del producto
    function showProductDetails(productId) {
        window.location.href = 'single_product.php?id=' + productId;
    }

    // Funciones para incrementar/decrementar cantidad
    function incrementQuantity() {
        const input = document.getElementById('modalProductQuantity');
        input.value = parseInt(input.value) + 1;
    }

    function decrementQuantity() {
        const input = document.getElementById('modalProductQuantity');
        const newValue = parseInt(input.value) - 1;
        if (newValue >= 1) {
            input.value = newValue;
        }
    }

    // Función para agregar al carrito desde el modal
    function addToCartFromModal() {
        if (!currentProduct) return;
        
        const quantity = parseInt(document.getElementById('modalProductQuantity').value);
        
        // Usar la función global de cart.js si está disponible
        if (typeof window.addToCart === 'function') {
            window.addToCart(currentProduct.id, quantity);
        } else {
            // Fallback: usar la función local
            addToCart(currentProduct.id, currentProduct.name, currentProduct.price, currentProduct.image, quantity);
        }
        
        // Cerrar el modal
        const modal = bootstrap.Modal.getInstance(document.getElementById('productDetailModal'));
        modal.hide();
    }

    // Función para actualizar el contador del carrito
    function updateShopCartCount() {
        // Usar la función global de cart.js directamente
        if (typeof window.updateCartCount === 'function') {
            // Llamar directamente a la función global sin recursión
            window.updateCartCount();
        } else {
            // Fallback: usar fetch directamente
            fetch('ajax/cart_operations.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'action=getCart'
            })
            .then(response => response.json())
            .then(data => {
                if (data.success && data.data) {
                    const cartCounters = document.querySelectorAll('.cart-count, .cart-counter');
                    cartCounters.forEach(counter => {
                        counter.textContent = data.data.count || '0';
                    });
                }
            })
            .catch(error => {
                console.error('Error al actualizar contador:', error);
                // Fallback: usar localStorage si hay error
                const cart = JSON.parse(localStorage.getItem('cart')) || [];
                const totalItems = cart.reduce((sum, item) => sum + item.quantity, 0);
                const cartCounters = document.querySelectorAll('.cart-count, .cart-counter');
                cartCounters.forEach(counter => {
                    counter.textContent = totalItems;
                });
            });
        }
    }

    // Modificar la función que renderiza los productos
    function renderProducts(products) {
        const productsContainer = document.getElementById('products-container');
        if (!productsContainer) return;

        productsContainer.innerHTML = products.map(product => `
            <div class="col-md-4 mb-4">
                <div class="card h-100">
                    <img src="${product.image}" class="card-img-top" alt="${product.name}" 
                         style="cursor: pointer; height: 200px; object-fit: cover;"
                         onclick="showProductDetails(${JSON.stringify(product).replace(/"/g, '&quot;')})">
                    <div class="card-body">
                        <h5 class="card-title">${product.name}</h5>
                        <p class="card-text">${product.description}</p>
                        <p class="card-text"><strong>$${product.price.toFixed(2)}</strong></p>
                        <button class="btn btn-primary" onclick="addToCart(${product.id}, '${product.name}', ${product.price}, '${product.image}')">
                            Agregar al Carrito
                        </button>
                    </div>
                </div>
            </div>
        `).join('');
    }

    // Inicializar el contador del carrito al cargar la página
    document.addEventListener('DOMContentLoaded', function() {
        updateShopCartCount();
    });
    </script>

    <!-- Agregar el modal de detalles del producto antes del cierre del body -->
    <div class="modal fade" id="productDetailModal" tabindex="-1" aria-labelledby="productDetailModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="productDetailModalLabel">Detalles del Producto</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <img id="modalProductImage" src="" alt="Producto" class="img-fluid rounded">
                        </div>
                        <div class="col-md-6">
                            <h3 id="modalProductName"></h3>
                            <p id="modalProductDescription" class="text-muted"></p>
                            <h4 id="modalProductPrice" class="text-primary"></h4>
                            <div class="mt-3">
                                <div class="input-group mb-3">
                                    <button class="btn btn-outline-secondary" type="button" onclick="decrementQuantity()">-</button>
                                    <input type="number" class="form-control text-center" id="modalProductQuantity" value="1" min="1">
                                    <button class="btn btn-outline-secondary" type="button" onclick="incrementQuantity()">+</button>
                                </div>
                                <button class="btn btn-primary w-100" onclick="addToCartFromModal()">
                                    Agregar al Carrito
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
    // Variables globales
    let currentProductId = null;

    // Función para mostrar los detalles del producto
    async function showProductDetails(productId) {
        try {
            currentProductId = productId;
            const response = await fetch(`get_product_details.php?id=${productId}`);
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            
            const product = await response.json();
            
            // Actualizar el contenido del modal
            document.getElementById('modalProductImage').src = getImageUrl(product.image_url);
            document.getElementById('modalProductImage').alt = product.name;
            document.getElementById('modalProductName').textContent = product.name;
            document.getElementById('modalProductCategory').textContent = product.category_name;
            
            // Mostrar precio con descuento si existe
            let priceHtml = '';
            if (product.discount > 0) {
                priceHtml = `
                    <span class="text-decoration-line-through text-muted me-2">
                        $${parseFloat(product.price).toFixed(2)}
                    </span>
                    $${(parseFloat(product.price) * (1 - product.discount/100)).toFixed(2)}
                `;
            } else {
                priceHtml = `$${parseFloat(product.price).toFixed(2)}`;
            }
            document.getElementById('modalProductPrice').innerHTML = priceHtml;
            
            document.getElementById('modalProductDescription').textContent = product.description || 'No hay descripción disponible';
            document.getElementById('modalProductStock').textContent = product.stock;
            
            // Actualizar el rating
            const stars = document.querySelectorAll('#productDetailModal .star-rating');
            const ratingValue = document.getElementById('modalRatingValue');
            const rating = product.rating || 0;
            
            stars.forEach((star, index) => {
                if (index < rating) {
                    star.style.color = '#FFD700';
                    star.classList.add('active');
                } else {
                    star.style.color = '#ccc';
                    star.classList.remove('active');
                }
            });
            
            ratingValue.textContent = rating.toFixed(1);
            
            // Actualizar los botones de acción
            const addToCartBtn = document.getElementById('modalAddToCart');
            const addToWishlistBtn = document.getElementById('modalAddToWishlist');
            
            addToCartBtn.onclick = () => addToCart(productId);
            addToWishlistBtn.onclick = () => addToWishlist(productId);
            
            // Mostrar el modal
            const modal = new bootstrap.Modal(document.getElementById('productDetailModal'));
            modal.show();
        } catch (error) {
            console.error('Error:', error);
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'No se pudieron cargar los detalles del producto'
            });
        }
    }

    // Función para calificar el producto
    async function rateProduct(productId, rating) {
        try {
            const response = await fetch('rate_product.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    product_id: productId,
                    rating: rating
                })
            });

            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }

            const data = await response.json();

            if (data.success) {
                // Actualizar las estrellas visualmente
                const stars = document.querySelectorAll(`.star-rating[data-product-id="${productId}"]`);
                const ratingValue = stars[0].parentElement.querySelector('.rating-value');
                
                stars.forEach((star, index) => {
                    if (index < rating) {
                        star.style.color = '#FFD700';
                        star.classList.add('active');
                    } else {
                        star.style.color = '#ccc';
                        star.classList.remove('active');
                    }
                });
                
                ratingValue.textContent = rating.toFixed(1);

                // Mostrar mensaje de éxito
                Swal.fire({
                    icon: 'success',
                    title: '¡Gracias!',
                    text: 'Tu calificación ha sido registrada',
                    timer: 1500,
                    showConfirmButton: false
                });
            } else {
                throw new Error(data.message || 'Error al calificar el producto');
            }
        } catch (error) {
            console.error('Error:', error);
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: error.message || 'Error al calificar el producto'
            });
        }
    }

    // Función para el efecto hover de las estrellas
    function hoverStar(star) {
        const rating = parseInt(star.dataset.rating);
        const productId = star.dataset.productId;
        const stars = document.querySelectorAll(`.star-rating[data-product-id="${productId}"]`);
        
        stars.forEach((s, index) => {
            if (index < rating) {
                s.style.color = '#FFD700';
            } else {
                s.style.color = '#ccc';
            }
        });
    }

    // Función para resetear las estrellas al quitar el mouse
    function resetStar(star) {
        const productId = star.dataset.productId;
        const stars = document.querySelectorAll(`.star-rating[data-product-id="${productId}"]`);
        const ratingValue = star.parentElement.querySelector('.rating-value');
        const currentRating = parseFloat(ratingValue.textContent);
        
        stars.forEach((s, index) => {
            if (index < currentRating) {
                s.style.color = '#FFD700';
                s.classList.add('active');
            } else {
                s.style.color = '#ccc';
                s.classList.remove('active');
            }
        });
    }

    document.addEventListener('DOMContentLoaded', function() {
        // Inicializar contador del carrito
        updateShopCartCount();

        // Agregar event listeners para los productos
        document.querySelectorAll('.product-card').forEach(card => {
            card.addEventListener('click', function(e) {
                // Evitar el evento si se hizo clic en los botones de acción
                if (e.target.closest('.add-to-cart') || e.target.closest('.btn-wishlist')) {
                    return;
                }
                
                const productId = this.querySelector('.add-to-cart')?.dataset.productId;
                if (productId) {
                    showProductDetails(productId);
                }
            });
        });

        // Agregar event listeners a los botones de carrito
        document.querySelectorAll('.add-to-cart').forEach(button => {
            button.addEventListener('click', async function(e) {
                e.preventDefault();
                e.stopPropagation();
                const productId = this.dataset.productId;
                if (productId) {
                    await addToCart(productId);
                }
            });
        });
    });
    </script>

    <script>
    window.proceedToPayment = async function() {
        try {
            // Mostrar indicador de carga
            Swal.fire({
                title: 'Procesando pago',
                text: 'Por favor, espera un momento...',
                allowOutsideClick: false,
                allowEscapeKey: false,
                showConfirmButton: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            // Obtener el carrito desde la base de datos
            const cartResponse = await fetch('ajax/cart_operations.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'action=getCart'
            });

            const cartData = await cartResponse.json();
            
            if (!cartData.success) {
                throw new Error('Error al obtener el carrito');
            }

            if (!cartData.data || !cartData.data.items || cartData.data.items.length === 0) {
                throw new Error('El carrito está vacío');
            }

            // Preparar los datos para enviar
            const paymentData = {
                cart: cartData.data.items.map(item => ({
                    id: item.product_id,
                    quantity: item.quantity,
                    price: parseFloat(item.price) || 0,
                    discount: parseFloat(item.discount) || 0
                }))
            };

            console.log('Enviando datos de pago:', paymentData);

            // Enviar la solicitud al servidor
            const response = await fetch('process_payment.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(paymentData)
            });

            if (!response.ok) {
                throw new Error(`Error HTTP: ${response.status}`);
            }

            const data = await response.json();
            console.log('Datos parseados:', data);

            if (!data.success) {
                throw new Error(data.message || 'Error al procesar el pago');
            }

            // Redirigir a la página de pago de Clip
            if (data.data && data.data.payment_url) {
                window.location.href = data.data.payment_url;
            } else {
                throw new Error('No se recibió la URL de pago');
            }

        } catch (error) {
            console.log('Error completo:', error);
            Swal.fire({
                icon: 'error',
                title: 'Error en el pago',
                text: error.message || 'Hubo un error al procesar el pago. Por favor, intenta nuevamente.',
                confirmButtonText: 'OK'
            });
        }
    }
    </script>

    <script>
    // Función para agregar al carrito (usando la función global de cart.js)
    function addToCart(productId, productName, productPrice, productImage, quantity = 1) {
        // Usar la función global de cart.js si está disponible
        if (typeof window.addToCart === 'function') {
            window.addToCart(productId, quantity);
        } else {
            // Fallback: usar localStorage si la función global no está disponible
            let cart = JSON.parse(localStorage.getItem('cart')) || [];
            
            // Verificar si el producto ya está en el carrito
            const existingItem = cart.find(item => item.id === productId);
            
            if (existingItem) {
                // Si ya existe, actualizar la cantidad
                existingItem.quantity += quantity;
            } else {
                // Si no existe, agregar nuevo item
                cart.push({
                    id: productId,
                    name: productName,
                    price: productPrice,
                    image: productImage,
                    quantity: quantity
                });
            }
            
            // Guardar el carrito actualizado
            localStorage.setItem('cart', JSON.stringify(cart));
            
            // Actualizar el contador del carrito
            updateShopCartCount();
            
            // Mostrar mensaje de éxito
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'success',
                    title: 'Producto agregado',
                    text: 'El producto ha sido agregado al carrito',
                    timer: 1500,
                    showConfirmButton: false
                });
            }
        }
    }
    </script>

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

        // Función para agregar al carrito
        async function addToCart(productId, quantity = 1) {
            try {
                const formData = new FormData();
                formData.append('product_id', productId);
                formData.append('quantity', quantity);

                const response = await fetch('add_to_cart.php', {
                    method: 'POST',
                    body: formData
                });

                const data = await response.json();

                if (data.success) {
                    // Actualizar la visualización del carrito
                    await updateCartDisplay();
                    
                    // Mostrar notificación de éxito
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'success',
                            title: '¡Agregado al carrito!',
                            text: 'El producto ha sido agregado a tu carrito',
                            timer: 2000,
                            showConfirmButton: false,
                            toast: true,
                            position: 'top-end',
                            timerProgressBar: true
                        });
                    }
                    
                    return true;
                } else {
                    throw new Error(data.message || 'Error al agregar al carrito');
                }
            } catch (error) {
                console.error('Error al agregar al carrito:', error);
                
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: error.message || 'No se pudo agregar el producto al carrito',
                        toast: true,
                        position: 'top-end'
                    });
                } else {
                    alert('Error al agregar al carrito: ' + (error.message || 'Error desconocido'));
                }
                
                return false;
            }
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
</body>
</html>
