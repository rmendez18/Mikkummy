<?php
session_start();
require_once 'config/database.php';
// Removido check_session.php para permitir acceso público
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <title>Términos y Condiciones - Mikummy</title>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="format-detection" content="telephone=no">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="author" content="">
    <meta name="keywords" content="">
    <meta name="description" content="">
    <link rel="icon" type="image/jpeg" href="images/logo.jpeg">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" type="text/css" href="css/vendor.css">
    <link rel="stylesheet" type="text/css" href="style.css">
    <link rel="stylesheet" type="text/css" href="css/sidebar-web.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Chilanka&family=Montserrat:wght@300;400;500&display=swap" rel="stylesheet">
    <script src="https://code.iconify.design/iconify-icon/1.0.7/iconify-icon.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
</head>

<body>
    <!-- Preloader -->
    <div class="preloader-wrapper">
        <div class="preloader">
            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">Loading...</span>
            </div>
        </div>
    </div>

    <!-- Header -->
    <header id="header" class="header">
        <div class="container">
            <nav class="main-menu d-flex navbar navbar-expand-xxl">
                <div class="d-flex d-xxl-none align-items-end mt-3">
                    <ul class="d-flex justify-content-end list-unstyled m-0">
                        <?php if (isset($_SESSION['user_id'])): ?>
                        <li>
                            <div class="dropdown">
                                <a href="#" class="mx-3 dropdown-toggle" id="userDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                    <iconify-icon icon="healthicons:person" class="fs-4"></iconify-icon>
                                    <span class="ms-1"><?php echo htmlspecialchars($_SESSION['user_name'] ?? ''); ?></span>
                                </a>
                                <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userDropdown">
                                    <li><a class="dropdown-item" href="profile_user.php">Mi Perfil</a></li>
                                    <li><hr class="dropdown-divider"></li>
                                    <li><a class="dropdown-item" href="logout.php">Cerrar Sesión</a></li>
                                    <li><hr class="dropdown-divider"></li>
                                    <li><a class="dropdown-item text-danger" href="#" onclick="showDeleteAccountInfo(); return false;">
                                        <iconify-icon icon="mdi:delete" class="me-2"></iconify-icon>
                                        Eliminar Cuenta
                                    </a></li>
                                </ul>
                            </div>
                        </li>
                        <?php else: ?>
                            <li>
                                <a href="login.php" class="mx-3">
                                    <iconify-icon icon="healthicons:person" class="fs-4"></iconify-icon>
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

                <button class="navbar-toggler" type="button" data-bs-toggle="offcanvas" data-bs-target="#offcanvasNavbar" aria-controls="offcanvasNavbar">
                    <span class="navbar-toggler-icon"></span>
                </button>

                <div class="offcanvas offcanvas-end" tabindex="-1" id="offcanvasNavbar" aria-labelledby="offcanvasNavbarLabel">
                    <div class="offcanvas-header justify-content-center">
                        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
                    </div>

                    <div class="offcanvas-body justify-content-between">
                        <!-- Menú móvil -->
                        <?php include 'includes/mobile_menu.php'; ?>

                        <div class="d-none d-xxl-flex align-items-end">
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

    <!-- Main Content -->
    <main class="container my-5">
        <div class="row justify-content-center">
            <div class="col-lg-10">
                <div class="card shadow-sm">
                    <div class="card-header bg-primary text-white">
                        <h1 class="h2 mb-0">📄 TÉRMINOS Y CONDICIONES DE USO</h1>
                        <p class="mb-0 mt-2">mikummy.com - Última actualización: [07 de Marzo de 2025]</p>
                    </div>
                    <div class="card-body p-4">
                        <div class="terms-content">
                            <p class="lead mb-4">
                                Bienvenido a mikummy.com (en adelante "el Sitio", "nosotros", "nuestro" o "la Plataforma"). Los presentes Términos y Condiciones (los "Términos") regulan el acceso y uso del Sitio y de los servicios ofrecidos a través del mismo (los "Servicios"). Al acceder o utilizar el Sitio, aceptas los presentes Términos.
                            </p>
                            <p class="mb-4">Si no estás de acuerdo con alguno de los Términos, por favor abstente de utilizar el Sitio.</p>

                            <hr class="my-4">

                            <h2 class="h4 text-primary mb-3">1. Definiciones</h2>
                            <ul class="list-unstyled ms-3">
                                <li class="mb-2">• <strong>Usuario:</strong> cualquier persona que accede o utiliza el Sitio.</li>
                                <li class="mb-2">• <strong>Contenido del Usuario:</strong> textos, imágenes, videos, reseñas u otros materiales cargados por los Usuarios.</li>
                                <li class="mb-2">• <strong>Datos Personales:</strong> información relativa a una persona física identificada o identificable, conforme a la LFPDPPP.</li>
                            </ul>

                            <hr class="my-4">

                            <h2 class="h4 text-primary mb-3">2. Aceptación y Modificaciones</h2>
                            <ol class="ms-3">
                                <li class="mb-2">Al usar el Sitio declaras tener la capacidad legal para contratar conforme a la legislación mexicana.</li>
                                <li class="mb-2">Podemos modificar estos Términos en cualquier momento. La versión vigente estará disponible en el Sitio y tendrá fecha de actualización.</li>
                                <li class="mb-2">El uso continuado del Sitio implica la aceptación de los cambios.</li>
                            </ol>

                            <hr class="my-4">

                            <h2 class="h4 text-primary mb-3">3. Uso del Sitio y Responsabilidad del Usuario</h2>
                            <ul class="list-unstyled ms-3">
                                <li class="mb-2">• Debes usar el Sitio de forma lícita y sin contravenir la legislación mexicana ni derechos de terceros.</li>
                                <li class="mb-2">• Debes proporcionar datos verídicos y mantenerlos actualizados.</li>
                                <li class="mb-2">• Eres responsable de mantener la confidencialidad de tus credenciales y de las actividades realizadas con tu cuenta.</li>
                            </ul>

                            <hr class="my-4">

                            <h2 class="h4 text-primary mb-3">4. Propiedad Intelectual</h2>
                            <p class="mb-3">Todos los contenidos y elementos del Sitio son propiedad de mikummy.com o sus licenciantes y están protegidos por la Ley Federal del Derecho de Autor y demás leyes aplicables en México.</p>
                            <p class="mb-3">Queda prohibida su reproducción, distribución, transformación o explotación sin autorización previa y por escrito.</p>

                            <hr class="my-4">

                            <h2 class="h4 text-primary mb-3">5. Contenido del Usuario</h2>
                            <p class="mb-3">Al enviar contenido al Sitio concedes a mikummy.com una licencia no exclusiva, mundial, gratuita y transferible para usar, reproducir y difundir dicho contenido con fines relacionados con el Sitio.</p>
                            <p class="mb-3">No debes enviar contenido que viole leyes mexicanas, derechos de autor, privacidad o sea difamatorio u ofensivo.</p>

                            <hr class="my-4">

                            <h2 class="h4 text-primary mb-3">6. Limitación de Responsabilidad</h2>
                            <p class="mb-3">El uso del Sitio es bajo tu propio riesgo. mikummy.com no garantiza que el Sitio esté libre de errores o interrupciones.</p>
                            <p class="mb-3">No somos responsables de daños directos o indirectos derivados del uso del Sitio.</p>

                            <hr class="my-4">

                            <h2 class="h4 text-primary mb-3">7. Suspensión o Terminación</h2>
                            <p class="mb-3">Podemos suspender o cancelar tu acceso al Sitio si violas estos Términos o si así lo exige la ley.</p>
                            <p class="mb-3">Al cancelarse tu cuenta, se mantendrán vigentes las cláusulas sobre propiedad intelectual y limitación de responsabilidad.</p>

                            <hr class="my-4">

                            <h2 class="h4 text-primary mb-3">8. Legislación Aplicable y Jurisdicción</h2>
                            <p class="mb-3">Estos Términos se rigen por las leyes de los Estados Unidos Mexicanos. Para cualquier controversia las partes se someten a los tribunales competentes de [Ciudad/Estado de México], renunciando a cualquier otro fuero que pudiera corresponder.</p>

                            <hr class="my-4">

                            <h2 class="h4 text-primary mb-3">9. Contacto</h2>
                            <p class="mb-3">Para cualquier duda sobre estos Términos puedes escribirnos a:</p>
                            <div class="contact-info ms-3">
                                <p class="mb-2"><strong>Correo:</strong> [info@mikummy.com]</p>
                                <p class="mb-2"><strong>Dirección:</strong> [Dirección física en México]</p>
                                <p class="mb-2"><strong>Teléfono:</strong> [55 4486 3522]</p>
                            </div>

                            <hr class="my-5">

                            <h1 class="h2 text-primary mb-4">📄 AVISO DE PRIVACIDAD / POLÍTICA DE PRIVACIDAD</h1>
                            <p class="mb-3"><strong>mikummy.com</strong></p>
                            <p class="mb-4"><strong>Última actualización: [07 de Marzo de 2025]</strong></p>
                            
                            <p class="mb-4">En cumplimiento con la Ley Federal de Protección de Datos Personales en Posesión de los Particulares (LFPDPPP), mikummy.com pone a tu disposición el presente Aviso de Privacidad.</p>

                            <hr class="my-4">

                            <h2 class="h4 text-primary mb-3">1. Identidad y Domicilio del Responsable</h2>
                            <p class="mb-3">mikummy.com, con domicilio en [Dirección completa en México], es responsable del tratamiento de tus Datos Personales.</p>

                            <hr class="my-4">

                            <h2 class="h4 text-primary mb-3">2. Datos Personales que Recabamos</h2>
                            <p class="mb-3">Podemos recopilar:</p>
                            <ul class="list-unstyled ms-3">
                                <li class="mb-2">• Nombre, correo electrónico, teléfono y dirección.</li>
                                <li class="mb-2">• Información de uso del Sitio (dirección IP, navegador, sistema operativo).</li>
                                <li class="mb-2">• Cookies y tecnologías similares.</li>
                                <li class="mb-2">• Contenido que publiques o envíes en el Sitio.</li>
                            </ul>

                            <hr class="my-4">

                            <h2 class="h4 text-primary mb-3">3. Finalidades del Tratamiento</h2>
                            <p class="mb-3">Usamos tus datos para:</p>
                            <ul class="list-unstyled ms-3">
                                <li class="mb-2">• Proporcionar y mejorar los Servicios del Sitio.</li>
                                <li class="mb-2">• Gestionar tu cuenta y autenticación.</li>
                                <li class="mb-2">• Enviar notificaciones, boletines, promociones y publicidad (previo consentimiento).</li>
                                <li class="mb-2">• Cumplir obligaciones legales y prevenir fraudes.</li>
                                <li class="mb-2">• Análisis estadístico y marketing digital (incluyendo Google Ads y Google Analytics).</li>
                            </ul>

                            <hr class="my-4">

                            <h2 class="h4 text-primary mb-3">4. Uso de Cookies y Publicidad</h2>
                            <p class="mb-3">El Sitio utiliza cookies propias y de terceros para:</p>
                            <ul class="list-unstyled ms-3">
                                <li class="mb-2">• Analítica y mejora del servicio.</li>
                                <li class="mb-2">• Publicidad y remarketing (por ejemplo, con Google).</li>
                            </ul>
                            <p class="mb-3">Podrás desactivar cookies en tu navegador, aunque esto podría limitar algunas funciones.</p>

                            <hr class="my-4">

                            <h2 class="h4 text-primary mb-3">5. Transferencia de Datos</h2>
                            <p class="mb-3">Podemos compartir tus Datos Personales con:</p>
                            <ul class="list-unstyled ms-3">
                                <li class="mb-2">• Proveedores de servicios para alojamiento, soporte técnico y publicidad.</li>
                                <li class="mb-2">• Autoridades competentes cuando lo requiera la ley.</li>
                            </ul>
                            <p class="mb-3">No transferimos tus datos a terceros para fines distintos sin tu consentimiento expreso.</p>

                            <hr class="my-4">

                            <h2 class="h4 text-primary mb-3">6. Medidas de Seguridad</h2>
                            <p class="mb-3">Implementamos medidas administrativas, técnicas y físicas para proteger tus Datos Personales conforme a la LFPDPPP.</p>

                            <hr class="my-4">

                            <h2 class="h4 text-primary mb-3">7. Derechos ARCO</h2>
                            <p class="mb-3">Tienes derecho a Acceder, Rectificar, Cancelar u Oponerte (ARCO) al tratamiento de tus Datos Personales, así como a revocar tu consentimiento en cualquier momento.</p>
                            <p class="mb-3">Puedes ejercer estos derechos enviando solicitud a:</p>
                            <p class="mb-3"><strong>Correo electrónico:</strong> [correo@mikummy.com]</p>

                            <hr class="my-4">

                            <h2 class="h4 text-primary mb-3">8. Cambios al Aviso de Privacidad</h2>
                            <p class="mb-3">Podremos modificar este Aviso para cumplir con nuevas disposiciones legales o políticas internas. Publicaremos la versión actualizada en el Sitio con fecha de "Última actualización".</p>

                            <hr class="my-4">

                            <h2 class="h4 text-primary mb-3">9. Contacto</h2>
                            <p class="mb-3">Para dudas sobre privacidad o para ejercer tus derechos ARCO:</p>
                            <div class="contact-info ms-3">
                                <p class="mb-2"><strong>Correo electrónico:</strong> [correo@mikummy.com]</p>
                                <p class="mb-2"><strong>Dirección:</strong> [Dirección completa en México]</p>
                                <p class="mb-2"><strong>Teléfono:</strong> [Número telefónico]</p>
                            </div>

                            <hr class="my-5">

                            <div class="alert alert-info">
                                <h3 class="h5 text-primary mb-3">✅ Checklist Google / México:</h3>
                                <ul class="list-unstyled ms-3">
                                    <li class="mb-2">• Aviso de privacidad visible y accesible.</li>
                                    <li class="mb-2">• Explicación del uso de cookies y remarketing.</li>
                                    <li class="mb-2">• Contacto para ejercer derechos ARCO.</li>
                                    <li class="mb-2">• Bases legales para el tratamiento de datos.</li>
                                    <li class="mb-2">• Transferencias limitadas a proveedores y autoridades.</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <footer id="footer" class="my-5">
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

    <div id="footer-bottom">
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

    <!-- Include Cart Sidebar -->
    <?php include 'includes/cart_sidebar.php'; ?>

    <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/swiper@9/swiper-bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="script.js"></script>
    <script src="https://code.iconify.design/iconify-icon/1.0.7/iconify-icon.min.js"></script>

    <script>
        window.addEventListener('load', function() {
            document.querySelector('.preloader-wrapper').style.display = 'none';
        });
    </script>
</body>
</html>
