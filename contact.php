<?php
require_once 'check_session.php';
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <title>Contacto - Mikummy</title>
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
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Chilanka&family=Montserrat:wght@300;400;500&display=swap" rel="stylesheet">
    <script src="https://code.iconify.design/iconify-icon/1.0.7/iconify-icon.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="stylesheet" type="text/css" href="css/cart.css">
<link rel="stylesheet" type="text/css" href="css/sidebar-web.css">
    <style>


        /* Ajuste para el contenido principal */
        body {
            padding-bottom: 70px; /* Altura del menú móvil */
        }

        @media (max-width: 1399px) {
            .mobile-menu {
                display: block;
            }
        }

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
</head>

<body>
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
                            <?php 
                            $buttonClass = 'cart-icon';
                            include 'includes/cart_button.php'; 
                            ?>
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
                                <a href="shop.php" class="nav-link">Tienda</a>
                            </li>
                            <li class="nav-item">
                                <a href="blog.php" class="nav-link">Blog</a>
                            </li>
                            <li class="nav-item">
                                <a href="contact.php" class="nav-link active">Contacto</a>
                            </li>
                            <li class="nav-item">
                                <a href="#" class="nav-link" data-bs-toggle="offcanvas" data-bs-target="#offcanvasCart" aria-controls="offcanvasCart">
                                    <iconify-icon icon="mdi:cart" class="fs-4"></iconify-icon>
                                    <span class="cart-count">0</span>
                                </a>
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

    <section id="contact" class="my-5">
        <div class="container py-5">
            <div class="row justify-content-center">
                <div class="col-md-8">
                    <div class="bg-white p-5 rounded-4 shadow-sm">
                        <h2 class="display-3 fw-normal mb-4">Contáctanos</h2>
                        <p class="secondary-font text-muted mb-5">¿Tienes alguna pregunta o sugerencia? No dudes en contactarnos.</p>
                        
                        <div class="row mb-5">
                            <div class="col-md-4 mb-4">
                                <div class="text-center">
                                    <iconify-icon icon="mdi:phone" class="fs-1 text-primary mb-3"></iconify-icon>
                                    <h5 class="secondary-font">Teléfono</h5>
                                    <p class="text-muted">+1 234 567 890</p>
                                </div>
                            </div>
                            <div class="col-md-4 mb-4">
                                <div class="text-center">
                                    <iconify-icon icon="mdi:email" class="fs-1 text-primary mb-3"></iconify-icon>
                                    <h5 class="secondary-font">Email</h5>
                                    <p class="text-muted">sociales@mikummy.com</p>
                                </div>
                            </div>
                            <div class="col-md-4 mb-4">
                                <div class="text-center">
                                    <iconify-icon icon="mdi:map-marker" class="fs-1 text-primary mb-3"></iconify-icon>
                                    <h5 class="secondary-font">Dirección</h5>
                                    <p class="text-muted">123 Calle Principal, Ciudad</p>
                                </div>
                            </div>
                        </div>

                        <div class="contact-form">
                            <form id="contactForm" class="row g-3">
                                <div class="col-md-6">
                                    <label for="fullname" class="form-label">Nombre Completo</label>
                                    <input type="text" class="form-control" id="fullname" name="fullname" required>
                                </div>
                                <div class="col-md-6">
                                    <label for="email" class="form-label">Correo Electrónico</label>
                                    <input type="email" class="form-control" id="email" name="email" required>
                                </div>
                                <div class="col-md-6">
                                    <label for="phone" class="form-label">Teléfono</label>
                                    <input type="tel" class="form-control" id="phone" name="phone" required>
                                </div>
                                <div class="col-md-6">
                                    <label for="subject" class="form-label">Asunto</label>
                                    <input type="text" class="form-control" id="subject" name="subject" required>
                                </div>
                                <div class="col-12">
                                    <label for="message" class="form-label">Mensaje</label>
                                    <textarea class="form-control" id="message" name="message" rows="5" required></textarea>
                                </div>
                                <div class="col-12">
                                    <button type="submit" class="btn btn-primary">Enviar Mensaje</button>
                                </div>
                            </form>
                        </div>
                    </div>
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
                        <p class="blog-paragraph fs-6 mt-3">Suscríbete a nuestro boletín para recibir actualizaciones sobre nuestras ofertas especiales.</p>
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
                                        <iconify-icon class="social-icon" icon="ri:pinterest-fill"></iconify-icon>
                                    </a>
                                </li>
                                <li class="social">
                                    <a href="#">
                                        <iconify-icon class="social-icon" icon="ri:instagram-fill"></iconify-icon>
                                    </a>
                                </li>
                                <li class="social">
                                    <a href="#">
                                        <iconify-icon class="social-icon" icon="ri:youtube-fill"></iconify-icon>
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
    
    <script>
        window.addEventListener('load', function() {
            document.querySelector('.preloader-wrapper').style.display = 'none';
        });

        // Manejo del formulario de contacto
        document.getElementById('contactForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            
            fetch('process_message.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire({
                        icon: 'success',
                        title: '¡Mensaje Enviado!',
                        text: 'Gracias por contactarnos. Nos pondremos en contacto con usted a la brevedad.',
                        confirmButtonText: 'OK',
                        confirmButtonColor: '#0d6efd',
                        customClass: {
                            popup: 'rounded-4',
                            title: 'secondary-font',
                            confirmButton: 'btn btn-primary'
                        }
                    }).then((result) => {
                        if (result.isConfirmed) {
                            document.getElementById('contactForm').reset();
                        }
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: data.message || 'Hubo un error al enviar el mensaje. Por favor, intente nuevamente.',
                        confirmButtonText: 'OK',
                        confirmButtonColor: '#0d6efd',
                        customClass: {
                            popup: 'rounded-4',
                            title: 'secondary-font',
                            confirmButton: 'btn btn-primary'
                        }
                    });
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Hubo un error al enviar el mensaje. Por favor, intente nuevamente.',
                    confirmButtonText: 'OK',
                    confirmButtonColor: '#0d6efd',
                    customClass: {
                        popup: 'rounded-4',
                        title: 'secondary-font',
                        confirmButton: 'btn btn-primary'
                    }
                });
            });
        });

        document.addEventListener('DOMContentLoaded', function() {
            // Inicializar el contador del carrito
            updateCartCounter();
            
            // Inicializar el contenido del carrito
            updateCartDisplay();

            // Event listener para cuando se abre el offcanvas del carrito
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
    </script>

    <!-- Sidebar Cart -->
    <div class="offcanvas offcanvas-end" data-bs-scroll="true" tabindex="-1" id="offcanvasCart" aria-labelledby="offcanvasCartLabel">
        <div class="offcanvas-header">
            <h5 class="offcanvas-title" id="offcanvasCartLabel">Tu Carrito</h5>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
        </div>
        <div class="offcanvas-body">
            <div id="cartItems">
                <!-- Los items del carrito se cargarán aquí dinámicamente -->
            </div>
            <div class="cart-footer">
                <div class="cart-total">
                    <span>Total:</span>
                    <span id="cartTotal">$0.00</span>
                </div>
                <div class="clip-payment-button">
                    <button class="btn btn-clip" onclick="proceedToPayment()">
                        <img src="assets/images/clip-button.svg" 
                             alt="Paga con Clip" 
                             style="width: 100%; max-width: 300px;"
                             onerror="this.onerror=null; this.src='data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMzAwIiBoZWlnaHQ9IjUwIiB2aWV3Qm94PSIwIDAgMzAwIDUwIiBmaWxsPSJub25lIiB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciPjxyZWN0IHdpZHRoPSIzMDAiIGhlaWdodD0iNTAiIGZpbGw9IiNGRjYwMDAiLz48dGV4dCB4PSI1MCUiIHk9IjUwJSIgZG9taW5hbnQtYmFzZWxpbmU9Im1pZGRsZSIgdGV4dC1hbmNob3I9Im1pZGRsZSIgZmlsbD0id2hpdGUiIGZvbnQtc2l6ZT0iMjAiPkFncmVnYXIgYWwgQ2Fycml0bzwvdGV4dD48L3N2Zz4='"
                        />
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Agregar antes del cierre del body -->
    <?php include 'includes/mobile_menu.php'; ?>

    <?php include 'includes/cart_sidebar.php'; ?>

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

    <?php include 'includes/chat_bubble.php'; ?>
    <?php include 'includes/android_nav_fix.php'; ?>
</body>

</html> 
