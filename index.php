<?php
require_once 'check_session.php';
require_once 'translations.php';
require_once 'includes/blog_functions.php';

// Obtener los 3 posts más recientes
$latestPosts = getLatestBlogPosts(3);
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <title>Mikummy</title>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="format-detection" content="telephone=no">
  <meta name="mobile-web-app-capable" content="yes">
  <meta name="author" content="">
  <meta name="keywords" content="">
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <meta name="description" content="">
  <link rel="icon" type="image/jpeg" href="images/logo.jpeg">
  <script src="https://code.iconify.design/iconify-icon/1.0.7/iconify-icon.min.js"></script>
  
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@9/swiper-bundle.min.css" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha3/dist/css/bootstrap.min.css" rel="stylesheet"
    integrity="sha384-KK94CHFLLe+nY2dmCWGMq91rCGa5gtU4mk92HdvYe+M/SXH301p5ILy+dN9+nJOZ" crossorigin="anonymous">
  
  <link rel="stylesheet" type="text/css" href="css/vendor.css">
  <link rel="stylesheet" type="text/css" href="style.css">
  <link rel="stylesheet" type="text/css" href="css/mobile-fix.css">
  <link rel="stylesheet" type="text/css" href="css/cart.css">
  <link rel="stylesheet" type="text/css" href="css/sidebar-web.css">
  
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Chilanka&family=Montserrat:wght@300;400;500&display=swap"
    rel="stylesheet">
</head>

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

</head>

<body>

  <svg xmlns="http://www.w3.org/2000/svg" style="display: none;">
    <defs>
      <symbol xmlns="http://www.w3.org/2000/svg" id="link" viewBox="0 0 24 24">
        <path fill="currentColor"
          d="M12 19a1 1 0 1 0-1-1a1 1 0 0 0 1 1Zm5 0a1 1 0 1 0-1-1a1 1 0 0 0 1 1Zm0-4a1 1 0 1 0-1-1a1 1 0 0 0 1 1Zm-5 0a1 1 0 1 0-1-1a1 1 0 0 0 1 1Zm7-12h-1V2a1 1 0 0 0-2 0v1H8V2a1 1 0 0 0-2 0v1H5a3 3 0 0 0-3 3v14a3 3 0 0 0 3 3h14a3 3 0 0 0 3-3V6a3 3 0 0 0-3-3Zm1 17a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1v-9h16Zm0-11H4V6a1 1 0 0 1 1-1h1v1a1 1 0 0 0 2 0V5h8v1a1 1 0 0 0 2 0V5h1a1 1 0 0 1 1 1ZM7 15a1 1 0 1 0-1-1a1 1 0 0 0 1 1Zm0 4a1 1 0 1 0-1-1a1 1 0 0 0 1 1Z" />
      </symbol>
      <symbol xmlns="http://www.w3.org/2000/svg" id="arrow-right" viewBox="0 0 24 24">
        <path fill="currentColor"
          d="M17.92 11.62a1 1 0 0 0-.21-.33l-5-5a1 1 0 0 0-1.42 1.42l3.3 3.29H7a1 1 0 0 0 0 2h7.59l-3.3 3.29a1 1 0 0 0 0 1.42a1 1 0 0 0 1.42 0l5-5a1 1 0 0 0 .21-.33a1 1 0 0 0 0-.76Z" />
      </symbol>
      <symbol xmlns="http://www.w3.org/2000/svg" id="category" viewBox="0 0 24 24">
        <path fill="currentColor"
          d="M19 5.5h-6.28l-.32-1a3 3 0 0 0-2.84-2H5a3 3 0 0 0-3 3v13a3 3 0 0 0 3 3h14a3 3 0 0 0 3-3v-10a3 3 0 0 0-3-3Zm1 13a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1v-13a1 1 0 0 1 1-1h4.56a1 1 0 0 1 .95.68l.54 1.64a1 1 0 0 0 .95.68h7a1 1 0 0 1 1 1Z" />
      </symbol>
      <symbol xmlns="http://www.w3.org/2000/svg" id="calendar" viewBox="0 0 24 24">
        <path fill="currentColor"
          d="M19 4h-2V3a1 1 0 0 0-2 0v1H9V3a1 1 0 0 0-2 0v1H5a3 3 0 0 0-3 3v12a3 3 0 0 0 3 3h14a3 3 0 0 0 3-3V7a3 3 0 0 0-3-3Zm1 15a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1v-7h16Zm0-9H4V7a1 1 0 0 1 1-1h2v1a1 1 0 0 0 2 0V6h6v1a1 1 0 0 0 2 0V6h2a1 1 0 0 1 1 1Z" />
      </symbol>
      <symbol xmlns="http://www.w3.org/2000/svg" id="heart" viewBox="0 0 24 24">
        <path fill="currentColor"
          d="M20.16 4.61A6.27 6.27 0 0 0 12 4a6.27 6.27 0 0 0-8.16 9.48l7.45 7.45a1 1 0 0 0 1.42 0l7.45-7.45a6.27 6.27 0 0 0 0-8.87Zm-1.41 7.46L12 18.81l-6.75-6.74a4.28 4.28 0 0 1 3-7.3a4.25 4.25 0 0 1 3 1.25a1 1 0 0 0 1.42 0a4.27 4.27 0 0 1 6 6.05Z" />
      </symbol>
      <symbol xmlns="http://www.w3.org/2000/svg" id="plus" viewBox="0 0 24 24">
        <path fill="currentColor"
          d="M19 11h-6V5a1 1 0 0 0-2 0v6H5a1 1 0 0 0 0 2h6v6a1 1 0 0 0 2 0v-6h6a1 1 0 0 0 0-2Z" />
      </symbol>
      <symbol xmlns="http://www.w3.org/2000/svg" id="minus" viewBox="0 0 24 24">
        <path fill="currentColor" d="M19 11H5a1 1 0 0 0 0 2h14a1 1 0 0 0 0-2Z" />
      </symbol>
      <symbol xmlns="http://www.w3.org/2000/svg" id="cart" viewBox="0 0 24 24">
        <path fill="currentColor"
          d="M8.5 19a1.5 1.5 0 1 0 1.5 1.5A1.5 1.5 0 0 0 8.5 19ZM19 16H7a1 1 0 0 1 0-2h8.491a3.013 3.013 0 0 0 2.885-2.176l1.585-5.55A1 1 0 0 0 19 5H6.74a3.007 3.007 0 0 0-2.82-2H3a1 1 0 0 0 0 2h.921a1.005 1.005 0 0 1 .962.725l.155.545v.005l1.641 5.742A3 3 0 0 0 7 18h12a1 1 0 0 0 0-2Zm-1.326-9l-1.22 4.274a1.005 1.005 0 0 1-.963.726H8.754l-.255-.892L7.326 7ZM16.5 19a1.5 1.5 0 1 0 1.5 1.5a1.5 1.5 0 0 0-1.5-1.5Z" />
      </symbol>
      <symbol xmlns="http://www.w3.org/2000/svg" id="check" viewBox="0 0 24 24">
        <path fill="currentColor"
          d="M18.71 7.21a1 1 0 0 0-1.42 0l-7.45 7.46l-3.13-3.14A1 1 0 1 0 5.29 13l3.84 3.84a1 1 0 0 0 1.42 0l8.16-8.16a1 1 0 0 0 0-1.47Z" />
      </symbol>
      <symbol xmlns="http://www.w3.org/2000/svg" id="trash" viewBox="0 0 24 24">
        <path fill="currentColor"
          d="M10 18a1 1 0 0 0 1-1v-6a1 1 0 0 0-2 0v6a1 1 0 0 0 1 1ZM20 6h-4V5a3 3 0 0 0-3-3h-2a3 3 0 0 0-3 3v1H4a1 1 0 0 0 0 2h1v11a3 3 0 0 0 3 3h8a3 3 0 0 0 3-3V8h1a1 1 0 0 0 0-2ZM10 5a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1v1h-4Zm7 14a1 1 0 0 1-1 1H8a1 1 0 0 1-1-1V8h10Zm-3-1a1 1 0 0 0 1-1v-6a1 1 0 0 0-2 0v6a1 1 0 0 0 1 1Z" />
      </symbol>
      <symbol xmlns="http://www.w3.org/2000/svg" id="star-outline" viewBox="0 0 15 15">
        <path fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"
          d="M7.5 9.804L5.337 11l.413-2.533L4 6.674l2.418-.37L7.5 4l1.082 2.304l2.418.37l-1.75 1.793L9.663 11L7.5 9.804Z" />
      </symbol>
      <symbol xmlns="http://www.w3.org/2000/svg" id="star-solid" viewBox="0 0 15 15">
        <path fill="currentColor"
          d="M7.953 3.788a.5.5 0 0 0-.906 0L6.08 5.85l-2.154.33a.5.5 0 0 0-.283.843l1.574 1.613l-.373 2.284a.5.5 0 0 0 .736.518l1.92-1.063l1.921 1.063a.5.5 0 0 0 .736-.519l-.373-2.283l1.574-1.613a.5.5 0 0 0-.283-.844L8.921 5.85l-.968-2.062Z" />
      </symbol>
      <symbol xmlns="http://www.w3.org/2000/svg" id="search" viewBox="0 0 24 24">
        <path fill="currentColor"
          d="M21.71 20.29L18 16.61A9 9 0 1 0 16.61 18l3.68 3.68a1 1 0 0 0 1.42 0a1 1 0 0 0 0-1.39ZM11 18a7 7 0 1 1 7-7a7 7 0 0 1-7 7Z" />
      </symbol>
      <symbol xmlns="http://www.w3.org/2000/svg" id="user" viewBox="0 0 24 24">
        <path fill="currentColor"
          d="M15.71 12.71a6 6 0 1 0-7.42 0a10 10 0 0 0-6.22 8.18a1 1 0 0 0 2 .22a8 8 0 0 1 15.9 0a1 1 0 0 0 1 .89h.11a1 1 0 0 0 .88-1.1a10 10 0 0 0-6.25-8.19ZM12 12a4 4 0 1 1 4-4a4 4 0 0 1-4 4Z" />
      </symbol>
      <symbol xmlns="http://www.w3.org/2000/svg" id="close" viewBox="0 0 15 15">
        <path fill="currentColor"
          d="M7.953 3.788a.5.5 0 0 0-.906 0L6.08 5.85l-2.154.33a.5.5 0 0 0-.283.843l1.574 1.613l-.373 2.284a.5.5 0 0 0 .736.518l1.92-1.063l1.921 1.063a.5.5 0 0 0 .736-.519l-.373-2.283l1.574-1.613a.5.5 0 0 0-.283-.844L8.921 5.85l-.968-2.062Z" />
      </symbol>

    </defs>
  </svg>

  <div class="preloader-wrapper">
    <div class="preloader">
    </div>
  </div>

  <script>
  (function() {
      // Función forzada para ocultar preloader
      function hidePreloader() {
          const preloader = document.querySelector('.preloader-wrapper');
          if (preloader) {
              preloader.style.opacity = '0';
              preloader.style.transition = 'opacity 0.5s ease';
              setTimeout(() => {
                  preloader.style.display = 'none';
                  preloader.remove();
              }, 500);
          }
      }

      // Ejecutar en load
      window.addEventListener('load', hidePreloader);
      
      // Ejecutar DOMContentLoaded por si acaso
      document.addEventListener('DOMContentLoaded', hidePreloader);

      // Fallbacks agresivos
      setTimeout(hidePreloader, 1000);
      setTimeout(hidePreloader, 3000);
  })();
  </script>

  <!-- Incluir menú móvil al principio para asegurar su carga -->
  <?php include 'includes/mobile_menu.php'; ?>

  <!-- Carrito unificado movido al final del body -->

  <div class="offcanvas offcanvas-end" data-bs-scroll="true" tabindex="-1" id="offcanvasSearch"
    aria-labelledby="Search">
    <div class="offcanvas-header justify-content-center">
      <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body">

      <div class="order-md-last">
        <h4 class="text-primary text-uppercase mb-3">
          Buscar
        </h4>
        <div class="search-bar border rounded-2 border-dark-subtle">
          <form id="search-form-mobile" class="text-center d-flex align-items-center" action="" method="">
            <input type="text" class="form-control border-0 bg-transparent" placeholder="Buscar aquí" />
            <iconify-icon icon="tabler:search" class="fs-4 me-3"></iconify-icon>
          </form>
        </div>
      </div>
    </div>
  </div>

  <header>
    <div class="container py-2">
      <div class="row py-4 pb-0 pb-sm-4 align-items-center ">

        <div class="col-sm-4 col-lg-3 text-center text-sm-start">
          <div class="main-logo">
            <a href="index.php">
              <img src="images/logo.jpeg" alt="logo" class="img-fluid">
            </a>
          </div>
        </div>

        <div class="col-sm-6 offset-sm-2 offset-md-0 col-lg-5 d-none d-lg-block">
          <div class="search-bar border rounded-2 px-3 border-dark-subtle">
            <form id="search-form" class="text-center d-flex align-items-center" action="" method="">
              <input type="text" class="form-control border-0 bg-transparent"
                placeholder="Buscar entre más de 10,000 productos" />
              <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24">
                <path fill="currentColor"
                  d="M21.71 20.29L18 16.61A9 9 0 1 0 16.61 18l3.68 3.68a1 1 0 0 0 1.42 0a1 1 0 0 0 0-1.39ZM11 18a7 7 0 1 1 7-7a7 7 0 0 1-7 7Z" />
              </svg>
            </form>
          </div>
        </div>

        <div
          class="col-sm-8 col-lg-4 d-flex justify-content-end gap-5 align-items-center mt-4 mt-sm-0 justify-content-center justify-content-sm-end">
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
                                <li class="nav-item">
                                    <a href="#" class="nav-link" data-bs-toggle="offcanvas" data-bs-target="#offcanvasCart" aria-controls="offcanvasCart">
                                        <iconify-icon icon="mdi:cart" class="fs-4"></iconify-icon>
                                        <span class="cart-count">0</span>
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

  <section id="banner" style="background: #F9F3EC;">
    <div class="container">
      <div class="swiper main-swiper">
        <div class="swiper-wrapper">

          <div class="swiper-slide py-5">
            <div class="row banner-content align-items-center">
              <div class="img-wrapper col-md-5">
                <img src="images/banner-img.png" class="img-fluid">
              </div>
              <div class="content-wrapper col-md-7 p-5 mb-5">
                <div class="secondary-font text-primary text-uppercase mb-4">Ahorra 10 - 20 %</div>
                <h2 class="banner-title display-1 fw-normal">Mejor destino para <span class="text-primary">tus mascotas</span>
                </h2>
                <a href="shop.php" class="btn btn-outline-dark btn-lg text-uppercase fs-6 rounded-1">
                  comprar ahora
                  <svg width="24" height="24" viewBox="0 0 24 24" class="mb-1">
                    <use xlink:href="#arrow-right"></use>
                  </svg></a>
              </div>

            </div>
          </div>
          <div class="swiper-slide py-5">
            <div class="row banner-content align-items-center">
              <div class="img-wrapper col-md-5">
                <img src="images/banner-img3.png" class="img-fluid">
              </div>
              <div class="content-wrapper col-md-7 p-5 mb-5">
                <div class="secondary-font text-primary text-uppercase mb-4">Ahorra 10 - 20 %</div>
                <h2 class="banner-title display-1 fw-normal">Mejor destino para <span class="text-primary">tus mascotas</span>
                </h2>
                <a href="shop.php" class="btn btn-outline-dark btn-lg text-uppercase fs-6 rounded-1">
                  comprar ahora
                  <svg width="24" height="24" viewBox="0 0 24 24" class="mb-1">
                    <use xlink:href="#arrow-right"></use>
                  </svg></a>
              </div>

            </div>
          </div>
          <div class="swiper-slide py-5">
            <div class="row banner-content align-items-center">
              <div class="img-wrapper col-md-5">
                <img src="images/banner-img4.png" class="img-fluid">
              </div>
              <div class="content-wrapper col-md-7 p-5 mb-5">
                <div class="secondary-font text-primary text-uppercase mb-4">Ahorra 10 - 20 %</div>
                <h2 class="banner-title display-1 fw-normal">Mejor destino para <span class="text-primary">tus mascotas</span>
                </h2>
                <a href="shop.php" class="btn btn-outline-dark btn-lg text-uppercase fs-6 rounded-1">
                  comprar ahora
                  <svg width="24" height="24" viewBox="0 0 24 24" class="mb-1">
                    <use xlink:href="#arrow-right"></use>
                  </svg></a>
              </div>

            </div>
          </div>
        </div>

        <div class="swiper-pagination mb-5"></div>

      </div>
    </div>
  </section>

  <section id="categories">
    <div class="container my-3 py-5">
      <div class="row my-5">
        <div class="col text-center">
          <a href="shop.php" class="categories-item">
            <iconify-icon class="category-icon" icon="ph:bowl-food"></iconify-icon>
            <h5>Comidas</h5>
          </a>
        </div>
        <div class="col text-center">
          <a href="shop.php" class="categories-item">
            <iconify-icon class="category-icon" icon="ph:bird"></iconify-icon>
            <h5>Tienda de Aves</h5>
          </a>
        </div>
        <div class="col text-center">
          <a href="shop.php" class="categories-item">
            <iconify-icon class="category-icon" icon="ph:dog"></iconify-icon>
            <h5>Tienda de Perros</h5>
          </a>
        </div>
        <div class="col text-center">
          <a href="shop.php" class="categories-item">
            <iconify-icon class="category-icon" icon="ph:fish"></iconify-icon>
            <h5>Tienda de Peces</h5>
          </a>
        </div>
        <div class="col text-center">
          <a href="shop.php" class="categories-item">
            <iconify-icon class="category-icon" icon="ph:cat"></iconify-icon>
            <h5>Tienda de Gatos</h5>
          </a>
        </div>
      </div>
    </div>
  </section>

  <section hidden id="foodies" class="my-5">
    <div class="container my-5 py-5">
      <?php
      // Conectar a la base de datos
      require_once 'config/database.php';
      
      // Consulta base para obtener todos los productos
      $sql = "SELECT p.*, c.name as category_name 
              FROM products p 
              INNER JOIN categories c ON p.category_id = c.id 
              WHERE p.status = 1 
              ORDER BY p.created_at DESC";
      
      $result = $conn->query($sql);
      ?>

      <div class="section-header d-md-flex justify-content-between align-items-center">
        <h2 class="display-3 fw-normal">Productos para mascotas</h2>
        
        <!-- Filtro de búsqueda -->
        <div class="search-filter mb-4">
          <form action="" method="GET" class="d-flex gap-2">
            <input type="text" name="search" class="form-control" placeholder="Buscar productos..." value="<?php echo htmlspecialchars($search); ?>">
            <button type="submit" class="btn btn-primary">
              <iconify-icon icon="mdi:magnify"></iconify-icon>
              Buscar
            </button>
            <?php if (!empty($search)): ?>
              <a href="index.php" class="btn btn-outline-secondary">
                <iconify-icon icon="mdi:close"></iconify-icon>
                Limpiar
              </a>
            <?php endif; ?>
          </form>
        </div>
        <div>
          <a href="shop.php?category=1" class="btn btn-outline-dark btn-lg text-uppercase fs-6 rounded-1">
            ver más
            <svg width="24" height="24" viewBox="0 0 24 24" class="mb-1">
              <use xlink:href="#arrow-right"></use>
            </svg></a>
        </div>
      </div>

      <!-- Contenedor de tarjetas de productos -->
      <div class="swiper products-swiper">
        <div class="swiper-wrapper">
          <?php
          if ($result->rowCount() > 0) {
            while($product = $result->fetch(PDO::FETCH_ASSOC)) {
              // Obtener la primera imagen del producto
              $image_sql = "SELECT image_path FROM product_images WHERE product_id = ? LIMIT 1";
              $stmt = $conn->prepare($image_sql);
              $stmt->execute([$product['id']]);
              $image = $stmt->fetch(PDO::FETCH_ASSOC);
              $image_path = $image ? $image['image_path'] : 'images/default-product.jpg';
              
              // Calcular el descuento si existe
              $discount = 0;
              if ($product['discount_price'] > 0) {
                $discount = round((($product['price'] - $product['discount_price']) / $product['price']) * 100);
              }

              // Determinar la clase del producto según el tipo de mascota
              $product_class = '';
              if (stripos($product['name'], 'gato') !== false || stripos($product['name'], 'cat') !== false) {
                $product_class = 'cat';
              } elseif (stripos($product['name'], 'perro') !== false || stripos($product['name'], 'dog') !== false) {
                $product_class = 'dog';
              } elseif (stripos($product['name'], 'ave') !== false || stripos($product['name'], 'bird') !== false) {
                $product_class = 'bird';
              }
          ?>
          <div class="swiper-slide">
            <div class="card h-100 shadow-sm">
              <?php if ($discount > 0): ?>
              <div class="position-absolute top-0 end-0 m-2">
                <span class="badge bg-danger">-<?php echo $discount; ?>%</span>
              </div>
              <?php endif; ?>
              
              <img src="<?php echo $image_path; ?>" class="card-img-top" alt="<?php echo $product['name']; ?>" style="height: 200px; object-fit: cover;">
              
              <div class="card-body">
                <h5 class="card-title"><?php echo $product['name']; ?></h5>
                <p class="card-text text-muted"><?php echo substr($product['description'], 0, 100) . '...'; ?></p>
                
                <div class="d-flex justify-content-between align-items-center mb-3">
                  <div>
                    <?php if ($product['discount_price'] > 0): ?>
                      <span class="text-decoration-line-through text-muted">$<?php echo number_format($product['price'], 2); ?></span>
                      <span class="text-primary fw-bold ms-2">$<?php echo number_format($product['discount_price'], 2); ?></span>
                    <?php else: ?>
                      <span class="text-primary fw-bold">$<?php echo number_format($product['price'], 2); ?></span>
                    <?php endif; ?>
                  </div>
                  <div class="rating">
                    <?php
                    $rating = round($product['rating'] ?? 0);
                    for ($i = 1; $i <= 5; $i++) {
                      if ($i <= $rating) {
                        echo '<iconify-icon icon="clarity:star-solid" class="text-warning"></iconify-icon>';
                      } else {
                        echo '<iconify-icon icon="clarity:star-outline" class="text-warning"></iconify-icon>';
                      }
                    }
                    ?>
                  </div>
                </div>

                <div class="d-flex gap-2">
                  <button onclick="addToCart(<?php echo $product['id']; ?>, 1)" class="btn btn-primary flex-grow-1">
                    <iconify-icon icon="mdi:cart" class="me-2"></iconify-icon>
                    Agregar al carrito
                  </button>
                  <button onclick="addToWishlist(<?php echo $product['id']; ?>)" class="btn btn-outline-danger">
                    <iconify-icon icon="mdi:heart"></iconify-icon>
                  </button>
                </div>
              </div>
            </div>
          </div>
          <?php
            }
          } else {
            echo '<div class="col-12 text-center"><p>No hay productos disponibles' . (!empty($search) ? ' para la búsqueda: ' . htmlspecialchars($search) : '') . '.</p></div>';
          }
          ?>
        </div>
        <!-- Agregar paginación y navegación del swiper -->
        <div class="swiper-pagination"></div>
        <div class="swiper-button-next"></div>
        <div class="swiper-button-prev"></div>
      </div>
    </div>
  </section>

  <!-- Inicializar Swiper para las tarjetas de productos -->
  <script>
    // Manejador global de errores de promesas para suprimir errores 403 no críticos (posiblemente de Iconify o assets externos)
    window.addEventListener('unhandledrejection', function(event) {
      if (event.reason && (event.reason.code === 403 || (event.reason.name === 'i' && event.reason.httpStatus === 200))) {
        event.preventDefault(); // Evitar que aparezca como error en la consola
        console.warn('Aviso: Se suprimió un error 403 no crítico (posiblemente de recursos externos):', event.reason);
      }
    });

    // Inicializar Swiper de Productos
    var productsSwiper = new Swiper('.products-swiper', {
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
        640: {
          slidesPerView: 2,
        },
        768: {
          slidesPerView: 3,
        },
        1024: {
          slidesPerView: 4,
        },
      },
    });

    // Inicializar Swiper de Testimonios
    var testimonialSwiper = new Swiper('.testimonial-swiper', {
      slidesPerView: 1,
      spaceBetween: 20,
      pagination: {
        el: '.swiper-pagination',
        clickable: true,
      },
    });
  </script>

  <section id="banner-2" class="my-3" style="background: #F9F3EC;">
    <div class="container">
      <div class="row flex-row-reverse banner-content align-items-center">
        <div class="img-wrapper col-12 col-md-6">
          <img src="images/banner-img2.png" class="img-fluid">
        </div>
        <div class="content-wrapper col-12 offset-md-1 col-md-5 p-5">
          <div class="secondary-font text-primary text-uppercase mb-3 fs-4">Hasta 40% de descuento</div>
          <h2 class="banner-title display-1 fw-normal">¡Liquidación!!!
          </h2>
          <a href="register.php" class="btn btn-outline-dark btn-lg text-uppercase fs-6 rounded-1">
            comprar ahora
            <svg width="24" height="24" viewBox="0 0 24 24" class="mb-1">
              <use xlink:href="#arrow-right"></use>
            </svg></a>
        </div>

      </div>
    </div>
  </section>

  <section id="testimonial">
    <div class="container my-5 py-5">
      <div class="row">
        <div class="offset-md-1 col-md-10">
          <div class="swiper testimonial-swiper">
            <div class="swiper-wrapper">

              <div class="swiper-slide">
                <div class="row ">
                  <div class="col-2">
                    <iconify-icon icon="ri:double-quotes-l" class="quote-icon text-primary"></iconify-icon>
                  </div>
                  <div class="col-md-10 mt-md-5 p-5 pt-0 pt-md-5">
                    <p class="testimonial-content fs-2">At the core of our practice is the idea that cities are the
                      incubators of our
                      greatest achievements, and the best hope for a sustainable future.</p>
                    <p class="text-black">- Joshima Lin</p>
                  </div>
                </div>
              </div>
              <div class="swiper-slide">
                <div class="row ">
                  <div class="col-2">
                    <iconify-icon icon="ri:double-quotes-l" class="quote-icon text-primary"></iconify-icon>
                  </div>
                  <div class="col-md-10 mt-md-5 p-5 pt-0 pt-md-5">
                    <p class="testimonial-content fs-2">At the core of our practice is the idea that cities are the
                      incubators of our
                      greatest achievements, and the best hope for a sustainable future.</p>
                    <p class="text-black">- Joshima Lin</p>
                  </div>
                </div>
              </div>
              <div class="swiper-slide">
                <div class="row ">
                  <div class="col-2">
                    <iconify-icon icon="ri:double-quotes-l" class="quote-icon text-primary"></iconify-icon>
                  </div>
                  <div class="col-md-10 mt-md-5 p-5 pt-0 pt-md-5">
                    <p class="testimonial-content fs-2">At the core of our practice is the idea that cities are the
                      incubators of our
                      greatest achievements, and the best hope for a sustainable future.</p>
                    <p class="text-black">- Joshima Lin</p>
                  </div>
                </div>
              </div>

            </div>

            <div class="swiper-pagination"></div>

          </div>
        </div>
      </div>
    </div>

  </section>
  <section id="register" style="background: url('images/background-img.png') no-repeat;">
    <div class="container ">
      <div class="row my-5 py-5">
        <div class="offset-md-3 col-md-6 my-5 ">
          <h2 class="display-3 fw-normal text-center">Obtén un descuento en tu <span class="text-primary">primera compra</span>
          </h2>
          <form action="register_with_discount.php" method="POST">
            <div class="mb-3">
              <input type="text" class="form-control form-control-lg" name="name" id="name" required
                placeholder="Ingresa tu nombre completo">
            </div>
            <div class="mb-3">
              <input type="email" class="form-control form-control-lg" name="email" id="email" required
                placeholder="Ingresa tu correo electrónico">
            </div>
            <div class="mb-3">
              <input type="password" class="form-control form-control-lg" name="password" id="password1" required
                placeholder="Crear contraseña">
            </div>
            <div class="mb-3">
              <input type="password" class="form-control form-control-lg" name="password2" id="password2" required
                placeholder="Confirmar contraseña">
            </div>

            <div class="d-grid gap-2">
              <button type="submit" class="btn btn-dark btn-lg rounded-1">Registrarse y obtener un cupon de descuento</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </section>

  <section id="latest-blog" class="my-5">
    <div class="container py-5 my-5">
      <div class="row mt-5">
        <div class="section-header d-md-flex justify-content-between align-items-center mb-3">
          <h2 class="display-3 fw-normal">Blog Post</h2>
          <div>
            <a href="blog.php" class="btn btn-outline-dark btn-lg text-uppercase fs-6 rounded-1">
              ver más
              <svg width="24" height="24" viewBox="0 0 24 24" class="mb-1">
                <use xlink:href="#arrow-right"></use>
              </svg></a>
          </div>
        </div>
      </div>
      <div class="row">
        <?php if (!empty($latestPosts)): ?>
          <script>console.log('Blog posts loaded: <?php echo count($latestPosts); ?>');</script>
          <?php foreach ($latestPosts as $post): ?>
            <div class="col-md-4 my-4 my-md-0">
              <div class="z-1 position-absolute rounded-3 m-2 px-3 pt-1 bg-light">
                <h3 class="secondary-font text-primary m-0"><?php echo date('d', strtotime($post['created_at'])); ?></h3>
                <p class="secondary-font fs-6 m-0"><?php echo date('M', strtotime($post['created_at'])); ?></p>
              </div>
              <div class="card position-relative">
                <a href="blog.php?post=<?php echo $post['id']; ?>">
                  <img src="<?php echo getPostImageUrl($post['image_url']); ?>" class="img-fluid rounded-4" alt="<?php echo htmlspecialchars($post['title']); ?>">
                </a>
                <div class="card-body p-0">
                  <a href="blog.php?post=<?php echo $post['id']; ?>">
                    <h3 class="card-title pt-4 pb-3 m-0"><?php echo htmlspecialchars($post['title']); ?></h3>
                  </a>
                  <div class="card-text">
                    <p class="blog-paragraph fs-6"><?php echo htmlspecialchars(generateExcerpt($post['content'], 120)); ?></p>
                    <a href="blog.php?post=<?php echo $post['id']; ?>" class="blog-read">read more</a>
                  </div>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        <?php else: ?>
          <!-- Fallback si no hay posts -->
          <div class="col-md-4 my-4 my-md-0">
            <div class="z-1 position-absolute rounded-3 m-2 px-3 pt-1 bg-light">
              <h3 class="secondary-font text-primary m-0">20</h3>
              <p class="secondary-font fs-6 m-0">Feb</p>
            </div>
            <div class="card position-relative">
              <a href="blog.php"><img src="images/blog1.jpg" class="img-fluid rounded-4" alt="image"></a>
              <div class="card-body p-0">
                <a href="blog.php">
                  <h3 class="card-title pt-4 pb-3 m-0">10 Reasons to be helpful towards any animals</h3>
                </a>
                <div class="card-text">
                  <p class="blog-paragraph fs-6">At the core of our practice is the idea that cities are the incubators of our greatest achievements, and the best hope for a sustainable future.</p>
                  <a href="blog.php" class="blog-read">read more</a>
                </div>
              </div>
            </div>
          </div>
          <div class="col-md-4 my-4 my-md-0">
            <div class="z-1 position-absolute rounded-3 m-2 px-3 pt-1 bg-light">
              <h3 class="secondary-font text-primary m-0">21</h3>
              <p class="secondary-font fs-6 m-0">Feb</p>
            </div>
            <div class="card position-relative">
              <a href="blog.php"><img src="images/blog2.jpg" class="img-fluid rounded-4" alt="image"></a>
              <div class="card-body p-0">
                <a href="blog.php">
                  <h3 class="card-title pt-4 pb-3 m-0">How to know your pet is hungry</h3>
                </a>
                <div class="card-text">
                  <p class="blog-paragraph fs-6">At the core of our practice is the idea that cities are the incubators of our greatest achievements, and the best hope for a sustainable future.</p>
                  <a href="blog.php" class="blog-read">read more</a>
                </div>
              </div>
            </div>
          </div>
          <div class="col-md-4 my-4 my-md-0">
            <div class="z-1 position-absolute rounded-3 m-2 px-3 pt-1 bg-light">
              <h3 class="secondary-font text-primary m-0">22</h3>
              <p class="secondary-font fs-6 m-0">Feb</p>
            </div>
            <div class="card position-relative">
              <a href="blog.php"><img src="images/blog3.jpg" class="img-fluid rounded-4" alt="image"></a>
              <div class="card-body p-0">
                <a href="blog.php">
                  <h3 class="card-title pt-4 pb-3 m-0">Best home for your pets</h3>
                </a>
                <div class="card-text">
                  <p class="blog-paragraph fs-6">At the core of our practice is the idea that cities are the incubators of our greatest achievements, and the best hope for a sustainable future.</p>
                  <a href="blog.php" class="blog-read">read more</a>
                </div>
              </div>
            </div>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </section>

  <section id="service">
    <div class="container py-5 my-5">
      <div class="row g-md-5 pt-4">
        <div class="col-md-3 my-3">
          <div class="card">
            <div>
              <iconify-icon class="service-icon text-primary" icon="la:shopping-cart"></iconify-icon>
            </div>
            <h3 class="card-title py-2 m-0">Free Delivery</h3>
            <div class="card-text">
              <p class="blog-paragraph fs-6">Lorem ipsum dolor sit amet, consectetur adipi elit.</p>
            </div>
          </div>
        </div>
        <div class="col-md-3 my-3">
          <div class="card">
            <div>
              <iconify-icon class="service-icon text-primary" icon="la:user-check"></iconify-icon>
            </div>
            <h3 class="card-title py-2 m-0">100% secure payment</h3>
            <div class="card-text">
              <p class="blog-paragraph fs-6">Lorem ipsum dolor sit amet, consectetur adipi elit.</p>
            </div>
          </div>
        </div>
        <div class="col-md-3 my-3">
          <div class="card">
            <div>
              <iconify-icon class="service-icon text-primary" icon="la:tag"></iconify-icon>
            </div>
            <h3 class="card-title py-2 m-0">Daily Offer</h3>
            <div class="card-text">
              <p class="blog-paragraph fs-6">Lorem ipsum dolor sit amet, consectetur adipi elit.</p>
            </div>
          </div>
        </div>
        <div class="col-md-3 my-3">
          <div class="card">
            <div>
              <iconify-icon class="service-icon text-primary" icon="la:award"></iconify-icon>
            </div>
            <h3 class="card-title py-2 m-0">Quality guarantee</h3>
            <div class="card-text">
              <p class="blog-paragraph fs-6">Lorem ipsum dolor sit amet, consectetur adipi elit.</p>
            </div>
          </div>
        </div>

      </div>
    </div>
  </section>

  <section id="insta" class="my-5">
    <div class="row g-0 py-5">
      <div class="col instagram-item  text-center position-relative">
        <div class="icon-overlay d-flex justify-content-center position-absolute">
          <iconify-icon class="text-white" icon="la:instagram"></iconify-icon>
        </div>
        <a href="#">
          <img src="images/insta1.jpg" alt="insta-img" class="img-fluid rounded-3">
        </a>
      </div>
      <div class="col instagram-item  text-center position-relative">
        <div class="icon-overlay d-flex justify-content-center position-absolute">
          <iconify-icon class="text-white" icon="la:instagram"></iconify-icon>
        </div>
        <a href="#">
          <img src="images/insta2.jpg" alt="insta-img" class="img-fluid rounded-3">
        </a>
      </div>
      <div class="col instagram-item  text-center position-relative">
        <div class="icon-overlay d-flex justify-content-center position-absolute">
          <iconify-icon class="text-white" icon="la:instagram"></iconify-icon>
        </div>
        <a href="#">
          <img src="images/insta3.jpg" alt="insta-img" class="img-fluid rounded-3">
        </a>
      </div>
      <div class="col instagram-item  text-center position-relative">
        <div class="icon-overlay d-flex justify-content-center position-absolute">
          <iconify-icon class="text-white" icon="la:instagram"></iconify-icon>
        </div>
        <a href="#">
          <img src="images/insta4.jpg" alt="insta-img" class="img-fluid rounded-3">
        </a>
      </div>
      <div class="col instagram-item  text-center position-relative">
        <div class="icon-overlay d-flex justify-content-center position-absolute">
          <iconify-icon class="text-white" icon="la:instagram"></iconify-icon>
        </div>
        <a href="#">
          <img src="images/insta5.jpg" alt="insta-img" class="img-fluid rounded-3">
        </a>
      </div>
      <div class="col instagram-item  text-center position-relative">
        <div class="icon-overlay d-flex justify-content-center position-absolute">
          <iconify-icon class="text-white" icon="la:instagram"></iconify-icon>
        </div>
        <a href="#">
          <img src="images/insta6.jpg" alt="insta-img" class="img-fluid rounded-3">
        </a>
      </div>
    </div>
  </section>

  <footer id="footer" class="my-5 mobile-hide">
    <div class="container py-5 my-5">
      <div class="row">

        <div class="col-md-3">
          <div class="footer-menu">
            <img style="width: 150px;" src="images/logo.jpeg" alt="logo">
            <p class="blog-paragraph fs-6 mt-3">Subscribe to our newsletter to get updates about our grand offers.</p>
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
          <p class="secondary-font">© 2024 Mikummy. All rights reserved.</p>
        </div>
        <div class="col-md-6 text-end">
          <a href="privacidad.php" class="text-decoration-none text-muted">Términos y Condiciones</a>
        </div>
      </div>
    </div>
  </div>


  <!-- Scripts al final del body -->
  <!-- Scripts locales eliminados (404): plugins.js, script.js, cart.js, delete_account.js, cart-web.js -->
  <script src="https://code.iconify.design/iconify-icon/1.0.7/iconify-icon.min.js" defer></script>

  


  <script>
      // Variable global de estado de sesión
      const isLoggedIn = <?php echo isset($_SESSION['user_id']) ? 'true' : 'false'; ?>;

      function loadCategories() {
          fetch('get_categories_frontend.php')
              .then(response => response.json())
              .then(categories => {
                  const categoryList = document.getElementById('categoryList');
                  if (categoryList) {
                      categoryList.innerHTML = `
                          <li class="mb-2">
                              <a href="shop.php" class="text-decoration-none"><?php echo t('all_products'); ?></a>
                          </li>
                      `;
                      
                      categories.forEach(category => {
                          const li = document.createElement('li');
                          li.className = 'mb-2';
                          li.innerHTML = `
                              <a href="shop.php?category=${category.id}" class="text-decoration-none">${category.name}</a>
                          `;
                          categoryList.appendChild(li);
                      });
                  }
              })
              .catch(error => console.error('Error:', error));
      }

      // Cargar categorías cuando el documento esté listo
      document.addEventListener('DOMContentLoaded', loadCategories);

      // Manejar el cambio de categoría
      const categorySelect = document.getElementById('categorySelect');
      if (categorySelect) {
          categorySelect.addEventListener('change', function() {
              const selectedCategory = this.value;
              if (selectedCategory) {
                  window.location.href = `shop.php?category=${selectedCategory}`;
              } else {
                  window.location.href = 'shop.php';
              }
          });
      }

      // Función para cambiar el idioma
      function changeLanguage(lang) {
          fetch('change_language.php', {
              method: 'POST',
              headers: {
                  'Content-Type': 'application/json',
              },
              body: JSON.stringify({ lang: lang })
          })
          .then(response => response.json())
          .then(data => {
              if (data.success) {
                  document.getElementById('currentLanguage').textContent = lang === 'es' ? 'Español' : 'English';
                  location.reload();
              } else {
                  alert('Error al cambiar el idioma');
              }
          })
          .catch(error => console.error('Error:', error));
      }

      // Event listeners para los botones de idioma
      const langButtons = document.querySelectorAll('[data-lang]');
      if (langButtons.length > 0) {
          langButtons.forEach(button => {
              button.addEventListener('click', function(e) {
                  e.preventDefault();
                  const lang = this.dataset.lang;
                  
                  fetch('change_language.php', {
                      method: 'POST',
                      headers: {
                          'Content-Type': 'application/json',
                      },
                      body: JSON.stringify({ lang: lang })
                  })
                  .then(response => response.json())
                  .then(data => {
                      if (data.success) {
                          window.location.reload();
                      } else {
                          console.error('Error al cambiar el idioma');
                      }
                  })
                  .catch(error => console.error('Error:', error));
              });
          });
      }

      // Cargar el idioma actual
      fetch('get_current_language.php')
          .then(response => response.json())
          .then(data => {
              const currentLang = data.lang;
              document.querySelectorAll('[data-lang]').forEach(button => {
                  if (button.dataset.lang === currentLang) {
                      button.classList.add('active');
                  }
              });
          })
          .catch(error => console.error('Error:', error));


  </script>

  <script>
        // Función para proceder al checkout
        function checkout() {
            window.location.href = 'checkout.php';
        }

        // Función para agregar al carrito
        async function addToCart(productId, quantity = 1) {
            // Verificar sesión antes de intentar agregar
            if (!isLoggedIn) {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'info',
                        title: 'Inicia sesión',
                        text: 'Debes iniciar sesión para agregar productos al carrito',
                        showCancelButton: true,
                        confirmButtonText: 'Ir a Login',
                        cancelButtonText: 'Cancelar'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            window.location.href = 'login.php';
                        }
                    });
                } else {
                    if(confirm('Debes iniciar sesión para agregar productos. ¿Ir al login?')) {
                        window.location.href = 'login.php';
                    }
                }
                return false;
            }

            try {
                const formData = new FormData();
                formData.append('product_id', productId);
                formData.append('quantity', quantity);

                const response = await fetch('add_to_cart.php', {
                    method: 'POST',
                    body: formData
                });

                if (!response.ok) {
                     throw new Error(`HTTP error! status: ${response.status}`);
                }

                const data = await response.json();

                if (data.success) {
                    // Actualizar la visualización del carrito y el contador
                    if (typeof window.updateCartContent === 'function') {
                        await window.updateCartContent();
                    }
                    if (typeof window.updateCartCounter === 'function') {
                        window.updateCartCounter();
                    }
                    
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

        // Event listener para cuando se abre el offcanvas del carrito
        document.addEventListener('DOMContentLoaded', function() {
            const cartOffcanvas = document.getElementById('offcanvasCart');
            if (cartOffcanvas) {
                cartOffcanvas.addEventListener('show.bs.offcanvas', function () {
                    if (typeof window.updateCartContent === 'function') {
                        window.updateCartContent();
                    }
                });
            }
            
            // Inicializar el carrito cuando se carga la página
            if (typeof window.updateCartContent === 'function') {
                window.updateCartContent();
            }
        });
  </script>



  
  <?php include 'includes/chat_bubble.php'; ?>
  





  <!-- Incluir el contador del carrito -->
  <?php include 'includes/cart_counter.php'; ?>

  <!-- Incluir el carrito lateral -->
  <?php include 'includes/cart_sidebar.php'; ?>



  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/swiper@9/swiper-bundle.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha3/dist/js/bootstrap.bundle.min.js"></script>

  <script>
  // Consolidar lógica del Preloader
  (function() {
      function hidePreloader() {
          const preloader = document.querySelector('.preloader-wrapper');
          if (preloader) {
              preloader.style.opacity = '0';
              preloader.style.transition = 'opacity 0.5s ease';
              setTimeout(() => {
                  preloader.style.display = 'none';
                  preloader.remove(); // Eliminar del DOM para evitar interferencias
              }, 500);
          }
      }

      // Intentar ocultar en diferentes momentos para asegurar que funcione
      window.addEventListener('load', hidePreloader);
      
      // Fallback agresivo: si no carga en 1.5 segundos, ocultar de todas formas
      setTimeout(hidePreloader, 1500); 
  })();

  // Función para manejar la apertura del carrito
  function handleCartOpen() {
      const cartButton = document.querySelector('.cart-button');
      if (cartButton) {
          cartButton.addEventListener('click', function(e) {
              e.preventDefault();
              if (typeof openCart === 'function') {
                  openCart();
              } else {
                  // Fallback: intentar abrir el offcanvas de bootstrap si existe
                  const offcanvasElement = document.getElementById('offcanvasCart');
                  if (offcanvasElement && typeof bootstrap !== 'undefined') {
                      const offcanvas = new bootstrap.Offcanvas(offcanvasElement);
                      offcanvas.show();
                  }
              }
          });
      }
  }

  // Función para actualizar el carrito (versión segura)
  async function updateCart() {
      try {
          // Intentar obtener datos del carrito si existen funciones globales
          if (typeof window.updateCartContent === 'function') {
              await window.updateCartContent();
          } else {
              // Lógica de respaldo local
              const cart = JSON.parse(localStorage.getItem('cart')) || [];
              const cartItems = document.getElementById('cartItems');
              const cartTotal = document.getElementById('cartTotal');
              
              if (cartItems && cartTotal) {
                  // ... (Lógica de renderizado existente simplificada o delegada)
                  // Nota: Es mejor confiar en cart_sidebar.php si está incluido
              }
          }
      } catch (error) {
          console.warn('Error no crítico en actualización del carrito:', error);
      }
  }

  // Inicialización principal movida al final del archivo

  </script>

  

  <script>
  // ... existing code ...
  // Función duplicada registerUser eliminada
  </script>

  <script>
    // Bloque duplicado eliminado
  </script>

  <script>


  // Inicialización consolidada arriba
  </script>

  <script>
  // ... existing code ...

  // Función para registrar usuario con descuento
  async function registerUser(formData) {
      try {
          const response = await fetch('register_user.php', {
              method: 'POST',
              body: formData
          });
          
          const data = await response.json();
          
          if (data.success) {
              Swal.fire({
                  icon: 'success',
                  title: '¡Registro exitoso!',
                  text: 'Tu código de descuento es: ' + data.discount_code,
                  confirmButtonText: 'Continuar'
              }).then(() => {
                  window.location.href = 'login.php';
              });
          } else {
              throw new Error(data.message || 'Error en el registro');
          }
      } catch (error) {
          Swal.fire({
              icon: 'error',
              title: 'Error',
              text: error.message
          });
      }
  }

  // ... existing code ...
  </script>

  <script>
    document.addEventListener('DOMContentLoaded', async function() {
      // 1. Inicializar UI y Eventos
      if (typeof handleCartOpen === 'function') handleCartOpen();
      if (typeof initCart === 'function') initCart();

      // 2. Actualizar contadores (usando la función de cart_counter.php)
      if (typeof updateCartCounter === 'function') {
          // No usar await para no bloquear la ejecución si falla
          updateCartCounter().catch(e => console.warn('Error no crítico actualizando contador:', e));
      }

      // 3. Inicializar contenido del carrito (sidebar)
      if (typeof updateCart === 'function') {
           // No usar await para no bloquear la ejecución si falla
          updateCart().catch(e => console.warn('Error no crítico en updateCart:', e));
      }

      // 4. Manejo de botones del carrito (Móvil y Desktop)
      const cartLinks = document.querySelectorAll('a[data-bs-target="#offcanvasCart"], .cart-icon[data-bs-target="#offcanvasCart"]');
      cartLinks.forEach(link => {
        link.addEventListener('click', function(e) {
          e.preventDefault();
          const offcanvasElement = document.getElementById('offcanvasCart');
          if (offcanvasElement && typeof bootstrap !== 'undefined') {
              const offcanvasCart = bootstrap.Offcanvas.getInstance(offcanvasElement) || new bootstrap.Offcanvas(offcanvasElement);
              offcanvasCart.show();
          }
        });
      });
    });
  </script>


  <?php include 'includes/mobile_menu.php'; ?>
  <?php include 'includes/android_nav_fix.php'; ?>
</body>

</html>
