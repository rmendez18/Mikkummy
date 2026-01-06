<?php
require_once 'check_session.php';
require_once 'config/database.php';
require_once 'config/paths.php';

// Verificar si el usuario está autenticado
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Obtener los productos de la lista de deseos
$stmt = $conn->prepare("
    SELECT p.*, w.id as wishlist_id 
    FROM wishlist w 
    JOIN products p ON w.product_id = p.id 
    WHERE w.user_id = ?
    ORDER BY w.created_at DESC
");
$stmt->execute([$_SESSION['user_id']]);
$wishlist_items = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <title>Mi Lista de Deseos - WAGGY</title>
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
    <script>window.APP_ENV="<?php echo htmlspecialchars(get_app_env()); ?>";</script>
    <link rel="stylesheet" href="https://unpkg.com/swiper@9/swiper-bundle.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Chilanka&family=Montserrat:wght@300;400;500&display=swap" rel="stylesheet">
    <script src="https://code.iconify.design/iconify-icon/1.0.7/iconify-icon.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/cart.js"></script>
    <script src="js/wishlist.js"></script>
    <style>
        body { padding-bottom: 70px; }
    </style>
</head>

<body>
    <div class="preloader-wrapper">
        <div class="preloader"></div>
    </div>

    <!-- Incluir el contador del carrito -->
    <?php include 'includes/cart_counter.php'; ?>

    <!-- Incluir el carrito lateral -->
    <?php include 'includes/cart_sidebar.php'; ?>

    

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
                                <a href="index.php" class="nav-link">Home</a>
                            </li>
                            <li class="nav-item">
                                <a href="shop.php" class="nav-link">Shop</a>
                            </li>
                            <li class="nav-item">
                                <a href="blog.php" class="nav-link">Blog</a>
                            </li>
                            <li class="nav-item">
                                <a href="contact.php" class="nav-link">Contact</a>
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

    <section id="wishlist" class="my-5">
        <div class="container py-5">
            <h2 class="display-3 fw-normal mb-5">Mi Lista de Deseos</h2>
            
            <div class="row">
                <?php if (empty($wishlist_items)): ?>
                    <div class="col-12 text-center py-5">
                        <h3 class="mb-4">Tu lista de deseos está vacía</h3>
                        <a href="shop.php" class="btn btn-outline-dark btn-lg text-uppercase fs-6 rounded-1">
                            Continuar Comprando
                            <iconify-icon icon="mdi:arrow-right" class="ms-2"></iconify-icon>
                        </a>
                    </div>
                <?php else: ?>
                    <?php foreach ($wishlist_items as $item): ?>
                        <div class="col-md-4 mb-4">
                            <div class="card position-relative">
                                <?php if ($item['is_new']): ?>
                                    <div class="z-1 position-absolute rounded-3 m-2 px-3 pt-1 bg-light">
                                        <span class="text-primary">Nuevo</span>
                                    </div>
                                <?php endif; ?>
                                <?php if ($item['discount'] > 0): ?>
                                    <div class="z-1 position-absolute rounded-3 m-2 px-3 pt-1 bg-light" style="top: 40px;">
                                        <span class="text-danger">-<?php echo $item['discount']; ?>%</span>
                                    </div>
                                <?php endif; ?>
                                <a href="single-product.php?id=<?php echo $item['id']; ?>">
                                    <img src="<?php echo htmlspecialchars($item['image_url']); ?>" 
                                         class="img-fluid rounded-4" 
                                         alt="<?php echo htmlspecialchars($item['name']); ?>"
                                         onerror="this.onerror=null; this.src='./images/products/default-product.jpg';">
                                </a>
                                <div class="card-body p-0">
                                    <a href="single-product.php?id=<?php echo $item['id']; ?>">
                                        <h3 class="card-title pt-4 pb-3 m-0"><?php echo htmlspecialchars($item['name']); ?></h3>
                                    </a>
                                    <div class="card-text">
                                        <span class="rating secondary-font">
                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                                <iconify-icon icon="clarity:star-solid" 
                                                             class="<?php echo $i <= $item['rating'] ? 'text-primary' : 'text-muted'; ?>">
                                                </iconify-icon>
                                            <?php endfor; ?>
                                            <?php echo number_format($item['rating'], 1); ?>
                                        </span>
                                        <h3 class="secondary-font text-primary">
                                            <?php if ($item['discount'] > 0): ?>
                                                <span class="text-decoration-line-through text-muted me-2">
                                                    $<?php echo number_format($item['price'], 2); ?>
                                                </span>
                                                $<?php echo number_format($item['price'] * (1 - $item['discount']/100), 2); ?>
                                            <?php else: ?>
                                                $<?php echo number_format($item['price'], 2); ?>
                                            <?php endif; ?>
                                        </h3>
                                        <div class="d-flex flex-wrap mt-3">
                                            <button class="btn btn-primary flex-grow-1" onclick="addProductToCart('<?php echo $item['id']; ?>', '<?php echo htmlspecialchars($item['name']); ?>', <?php echo $item['price']; ?>)">
                                                <iconify-icon icon="mdi:cart" class="me-2"></iconify-icon>
                                                Agregar al Carrito
                                            </button>
                                            <button class="btn btn-danger" onclick="removeFromWishlist(<?php echo $item['wishlist_id']; ?>)">
                                                <iconify-icon icon="mdi:heart-off" class="me-2"></iconify-icon>
                                                Eliminar
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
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

    <!-- Popup de Checkout -->
    <div class="offcanvas offcanvas-end offcanvas-checkout" tabindex="-1" id="offcanvasCheckout" aria-labelledby="offcanvasCheckoutLabel">
        <div class="offcanvas-header">
            <h5 class="offcanvas-title" id="offcanvasCheckoutLabel">Checkout</h5>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
        </div>
        <div class="offcanvas-body">
            <div class="checkout-form">
                <h3 class="mb-4">Información de Envío</h3>
                <form>
                    <div class="mb-3">
                        <label for="nombre" class="form-label secondary-font">Nombre Completo</label>
                        <input type="text" class="form-control" id="nombre" required>
                    </div>
                    <div class="mb-3">
                        <label for="email" class="form-label secondary-font">Correo Electrónico</label>
                        <input type="email" class="form-control" id="email" required>
                    </div>
                    <div class="mb-3">
                        <label for="telefono" class="form-label secondary-font">Teléfono</label>
                        <input type="tel" class="form-control" id="telefono" required>
                    </div>
                    <div class="mb-3">
                        <label for="direccion" class="form-label secondary-font">Dirección</label>
                        <textarea class="form-control" id="direccion" rows="3" required></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="ciudad" class="form-label secondary-font">Ciudad</label>
                        <input type="text" class="form-control" id="ciudad" required>
                    </div>
                    <div class="mb-3">
                        <label for="codigoPostal" class="form-label secondary-font">Código Postal</label>
                        <input type="text" class="form-control" id="codigoPostal" required>
                    </div>
                    <div class="mb-3">
                        <label for="pais" class="form-label secondary-font">País</label>
                        <select class="form-select" id="pais" required>
                            <option value="">Seleccione un país</option>
                            <option value="MX">México</option>
                            <option value="US">Estados Unidos</option>
                            <option value="CA">Canadá</option>
                        </select>
                    </div>

                    <h3 class="mb-4 mt-5">Información de Pago</h3>
                    <div class="mb-3">
                        <label for="tarjeta" class="form-label secondary-font">Número de Tarjeta</label>
                        <input type="text" class="form-control" id="tarjeta" required>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="fechaExpiracion" class="form-label secondary-font">Fecha de Expiración</label>
                            <input type="text" class="form-control" id="fechaExpiracion" placeholder="MM/AA" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="cvv" class="form-label secondary-font">CVV</label>
                            <input type="text" class="form-control" id="cvv" required>
                        </div>
                    </div>

                    <div class="order-summary mt-5">
                        <h3 class="mb-4">Resumen del Pedido</h3>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="secondary-font">Subtotal</span>
                            <span class="secondary-font">$54.00</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="secondary-font">Envío</span>
                            <span class="secondary-font">$5.00</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span class="secondary-font">Impuestos</span>
                            <span class="secondary-font">$8.64</span>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between mb-4">
                            <span class="secondary-font fw-bold">Total</span>
                            <span class="secondary-font fw-bold">$67.64</span>
                        </div>
                        <button type="submit" class="btn btn-primary w-100 text-uppercase">Realizar Pago</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Menú Móvil -->
    <?php include 'includes/mobile_menu.php'; ?>

    <script src="js/jquery-1.11.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://unpkg.com/swiper@9/swiper-bundle.min.js"></script>
    <script src="js/plugins.js"></script>
    <script src="js/script.js"></script>
    <script src="js/delete_account.js"></script>
    <script src="js/cart-web.js"></script>
    <script src="js/auth.js"></script>
    <script>
        // Ocultar preloader cuando la página esté cargada
        window.addEventListener('load', function() {
            document.querySelector('.preloader-wrapper').style.display = 'none';
        });

        function removeFromWishlist(wishlistId) {
            Swal.fire({
                title: '¿Estás seguro?',
                text: "¿Deseas eliminar este producto de tu lista de deseos?",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Sí, eliminar',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch('remove_from_wishlist.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({ wishlist_id: wishlistId })
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire({
                                icon: 'success',
                                title: '¡Eliminado!',
                                text: 'El producto ha sido eliminado de tu lista de deseos',
                                timer: 1500,
                                showConfirmButton: false
                            }).then(() => {
                                window.location.reload();
                            });
                        } else {
                            throw new Error(data.message || 'Error al eliminar el producto');
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: error.message || 'Error al eliminar el producto'
                        });
                    });
                }
            });
        }

        function addProductToCart(productId) {
            if (window.addToCart && window.openCart) {
                window.addToCart(productId, 1).then(() => {
                    window.openCart();
                });
            } else {
                alert('No se pudo agregar al carrito. Intenta recargar la página.');
            }
        }

        function updateCartCount() {
            fetch('get_cart_count.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const cartCounters = document.querySelectorAll('.cart-count');
                        cartCounters.forEach(counter => {
                            counter.textContent = data.count;
                        });
                    }
                })
                .catch(error => console.error('Error al actualizar contador:', error));
        }

        // Asegurarse de que el menú móvil funcione correctamente
        document.addEventListener('DOMContentLoaded', function() {
            // Actualizar el contador del carrito en el menú móvil
            function updateMobileCartCount() {
                const cartCount = document.querySelector('.mobile-menu .cart-count');
                if (cartCount) {
                    fetch('get_cart_count.php')
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                cartCount.textContent = data.count;
                            }
                        })
                        .catch(error => console.error('Error al actualizar contador:', error));
                }
            }

            // Actualizar el contador inicialmente
            updateMobileCartCount();

            // Actualizar el contador cuando se agrega un producto al carrito
            document.addEventListener('cartUpdated', updateMobileCartCount);
        });

        // Función para proceder al pago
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
                const cartResponse = await fetch('ajax/cart_operations.php', {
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

        // Inicializar el carrito cuando el documento esté listo
        document.addEventListener('DOMContentLoaded', function() {
            // Inicializar el contador del carrito
            if (typeof updateCartCount === 'function') {
                updateCartCount();
            }
            
            // Inicializar el contenido del carrito
            if (typeof updateCartContent === 'function') {
                updateCartContent();
            }

            // Manejar el clic en el icono del carrito en el menú móvil
            const cartLink = document.querySelector('.mobile-menu a[data-bs-toggle="offcanvas"]');
            if (cartLink) {
                cartLink.addEventListener('click', function(e) {
                    e.preventDefault();
                    const offcanvasCart = new bootstrap.Offcanvas(document.getElementById('offcanvasCart'));
                    offcanvasCart.show();
                });
            }
        });
    </script>
    <?php include 'includes/android_nav_fix.php'; ?>
</body>
</html> 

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

    .btn-cart {
        background: #DEAD6F;
        color: white !important;
        border: none;
        border-radius: 8px;
        padding: 0.75rem 1.5rem;
        font-weight: 600;
        transition: all 0.3s ease;
        text-transform: uppercase;
        letter-spacing: 0.5px;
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
        padding: 0.75rem;
        transition: all 0.3s ease;
    }

    .btn-wishlist:hover {
        background: #45B7AF;
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(78, 205, 196, 0.3);
    }

    .btn-wishlist iconify-icon {
        color: white !important;
    }

    .product-actions {
        display: flex;
        gap: 0.75rem;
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
    }

    .btn-danger {
        background: #dc3545;
        color: white !important;
        border: none;
        border-radius: 8px;
        padding: 0.75rem 1.5rem;
        font-weight: 600;
        transition: all 0.3s ease;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
    }

    .btn-danger:hover {
        background: #c82333;
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(220, 53, 69, 0.3);
    }

    .btn-danger iconify-icon {
        color: white !important;
    }

    @media (max-width: 768px) {
        .btn-danger {
            width: 100%;
            margin-top: 0.5rem;
        }
    }

    /* Estilos para el menú móvil - Removidos para usar mobile-fix.css */
</style> 
    <style>

    </style>
