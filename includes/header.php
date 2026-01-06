<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Waggy - Tienda de Mascotas</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <!-- Swiper CSS -->
    <link rel="stylesheet" href="https://unpkg.com/swiper/swiper-bundle.min.css">
    
    <!-- SweetAlert2 CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="css/cart.css">
    
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Swiper JS -->
    <script src="https://unpkg.com/swiper/swiper-bundle.min.js"></script>
    
    <!-- SweetAlert2 JS -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <!-- Iconify -->
    <script src="https://code.iconify.design/iconify-icon/1.0.7/iconify-icon.min.js"></script>
</head>
<body>
    <!-- Header -->
    <header class="bg-dark text-light py-3">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-3">
                    <a href="index.php" class="text-light text-decoration-none">
                        <h1 class="h4 mb-0">Mikummy</h1>
                    </a>
                </div>
                <div class="col-md-6">
                    <form class="d-flex" action="shop.php" method="GET">
                        <input class="form-control me-2" type="search" name="search" placeholder="Buscar productos..." aria-label="Buscar">
                        <button class="btn btn-outline-light" type="submit">Buscar</button>
                    </form>
                </div>
                <div class="col-md-3 text-end">
                    <button type="button" class="btn btn-outline-light me-2" onclick="openCart()">
                        <i class="fas fa-shopping-cart"></i>
                        <span id="cart-count" class="badge bg-primary">0</span>
                    </button>
                    <a href="wishlist.php" class="btn btn-outline-light me-2">
                        <i class="fas fa-heart"></i>
                    </a>
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <div class="dropdown d-inline-block">
                            <button class="btn btn-outline-light dropdown-toggle" type="button" id="userMenu" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="fas fa-user"></i>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userMenu">
                                <li><a class="dropdown-item" href="profile.php">Mi Perfil</a></li>
                                <li><a class="dropdown-item" href="orders.php">Mis Pedidos</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="logout.php">Cerrar Sesión</a></li>
                            </ul>
                        </div>
                    <?php else: ?>
                        <a href="login.php" class="btn btn-outline-light">Iniciar Sesión</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </header>

    <!-- Navigation -->
    <nav class="navbar navbar-expand-xxl navbar-light bg-light">
        <div class="container">
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                
                <ul class="navbar-nav d-none d-xxl-flex">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">Inicio</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="shop.php">Tienda</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="about.php">Nosotros</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="contact.php">Contacto</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <?php include 'includes/cart_sidebar.php'; ?>

    <!-- Custom Scripts -->
    <script src="js/cart.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        console.log('Página cargada - Prueba Final iniciada');
        console.log('jQuery disponible:', typeof jQuery !== 'undefined');
        console.log('Bootstrap disponible:', typeof bootstrap !== 'undefined');
        console.log('SweetAlert2 disponible:', typeof Swal !== 'undefined');
        console.log('addToCart disponible:', typeof addToCart !== 'undefined');
        console.log('updateCartContent disponible:', typeof updateCartContent !== 'undefined');
        console.log('forceCartUpdate disponible:', typeof forceCartUpdate !== 'undefined');
        console.log('User ID en sesión:', '<?php echo isset($_SESSION["user_id"]) ? $_SESSION["user_id"] : "No hay sesión"; ?>');
        
        // Inicializar el carrito
        if (typeof updateCartContent === 'function') {
            updateCartContent();
        }
    });
    </script>
</body>
</html> 