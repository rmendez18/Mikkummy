<?php
session_start();
require_once 'config/database.php';

$response = ['success' => false, 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    // Validar campos vacíos
    if (empty($email) || empty($password)) {
        $response['message'] = 'Por favor, complete todos los campos';
    } else {
        try {
            // Verificar la conexión a la base de datos
            if (!$conn) {
                throw new Exception("No se pudo conectar a la base de datos");
            }

            // Consulta para obtener el usuario con rol 2
            $stmt = $conn->prepare("
                SELECT * FROM users 
                WHERE email = ? AND rol = 2
            ");
            
            if (!$stmt) {
                throw new Exception("Error al preparar la consulta: " . implode(" ", $conn->errorInfo()));
            }

            $stmt->execute([$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user) {
                // Verificar la contraseña
                if (password_verify($password, $user['password'])) {
                    // Verificar si el correo está verificado
                    if (!$user['email_verified']) {
                        $response['message'] = 'Por favor, verifica tu correo electrónico antes de iniciar sesión.';
                    } else {
                        // Iniciar sesión
                        $_SESSION['user_id'] = $user['id'];
                        $_SESSION['user_rol'] = $user['rol'];
                        $_SESSION['user_name'] = $user['name'];
                        $_SESSION['user_email'] = $user['email'];
                        $_SESSION['user_profile_image'] = $user['profile_image'];
                        
                        $response['success'] = true;
                        $response['message'] = 'Inicio de sesión exitoso';
                        $response['redirect'] = 'profile_user.php';
                    }
                } else {
                    $response['message'] = 'Contraseña incorrecta';
                }
            } else {
                $response['message'] = 'Usuario no encontrado o no tiene permisos de acceso';
            }
        } catch (PDOException $e) {
            error_log("Error en login: " . $e->getMessage());
            $response['message'] = 'Error en la base de datos: ' . $e->getMessage();
        } catch (Exception $e) {
            error_log("Error en login: " . $e->getMessage());
            $response['message'] = 'Error: ' . $e->getMessage();
        }
    }

    // Si es una solicitud POST, devolver JSON
    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <title>Iniciar Sesión - Waggy</title>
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
    <script src="https://unpkg.com/swiper/swiper-bundle.min.js"></script>
    <?php include 'includes/mobile_menu.php'; ?>
    <script src="js/jquery-1.11.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/plugins.js"></script>
    <script src="js/script.js"></script>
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
                        <li hidden class="mobile-hide">
                            <a href="wishlist.php" class="mx-3">
                                <iconify-icon icon="mdi:heart" class="fs-4"></iconify-icon>
                            </a>
                        </li>
                        <li class="mobile-hide">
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
                    </div>
                </div>
            </nav>
        </div>
    </header>

    <section id="login" class="my-5">
        <div class="container py-5">
            <div class="row justify-content-center">
                <div class="col-md-6">
                    <div class="bg-white p-5 rounded-4 shadow-sm">
                        <div class="text-center mb-4">
                            <img src="images/logo.jpeg" alt="logo" class="img-fluid" style="max-width: 150px;">
                        </div>
                        <h2 class="display-3 fw-normal mb-4 text-center">Iniciar Sesión</h2>
                        <form method="POST" action="login.php" id="loginForm">
                            <div class="mb-4">
                                <label for="email" class="form-label secondary-font">Correo Electrónico</label>
                                <input type="email" class="form-control form-control-lg border-dark-subtle rounded-1" id="email" name="email" required>
                            </div>
                            <div class="mb-4">
                                <label for="password" class="form-label secondary-font">Contraseña</label>
                                <input type="password" class="form-control form-control-lg border-dark-subtle rounded-1" id="password" name="password" required>
                            </div>
                            <div class="d-grid gap-3">
                                <button type="submit" class="btn btn-primary btn-lg rounded-1">
                                    <h5 class="text-uppercase m-0">Iniciar Sesión</h5>
                                </button>
                                <a href="./register.php" class="btn btn-outline-dark btn-lg text-uppercase fs-6 rounded-1">
                                    Registrarse
                                    <svg width="24" height="24" viewBox="0 0 24 24" class="mb-1">
                                        <use xlink:href="#arrow-right"></use>
                                    </svg>
                                </a>
                            </div>
                            <div class="text-center mt-4">
                                <a href="#" class="text-muted secondary-font" data-bs-toggle="modal" data-bs-target="#forgotPasswordModal">¿Olvidaste tu contraseña?</a>
                            </div>
                            <div class="text-center mt-3">
                                <a href="privacidad.php" class="text-muted secondary-font small">
                                    <iconify-icon icon="mdi:file-document-outline" class="me-1"></iconify-icon>
                                    Términos y Condiciones
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Modal de Recuperación de Contraseña -->
    <div class="modal fade" id="forgotPasswordModal" tabindex="-1" aria-labelledby="forgotPasswordModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="forgotPasswordModalLabel">Recuperar Contraseña</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="forgotPasswordForm">
                        <div class="mb-3">
                            <label for="recovery_email" class="form-label">Correo Electrónico</label>
                            <input type="email" class="form-control" id="recovery_email" name="email" required>
                        </div>
                        <div class="mb-3">
                            <label for="new_password" class="form-label">Nueva Contraseña</label>
                            <input type="password" class="form-control" id="new_password" name="new_password" required>
                        </div>
                        <div class="text-center">
                            <button type="submit" class="btn btn-primary">Actualizar Contraseña</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal de Restablecimiento de Contraseña -->
    <div class="modal fade" id="resetPasswordModal" tabindex="-1" aria-labelledby="resetPasswordModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="resetPasswordModalLabel">Restablecer Contraseña</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="resetPasswordForm" method="POST">
                        <div class="mb-3">
                            <label for="resetEmail" class="form-label">Correo Electrónico</label>
                            <input type="email" class="form-control" id="resetEmail" name="email" required>
                        </div>
                        <div class="mb-3">
                            <label for="newPassword" class="form-label">Nueva Contraseña</label>
                            <input type="password" class="form-control" id="newPassword" name="new_password" required>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">Actualizar Contraseña</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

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
                    <a href="privacidad.php" class="text-decoration-none text-muted secondary-font">
                        <iconify-icon icon="mdi:file-document-outline" class="me-1"></iconify-icon>
                        Términos y Condiciones
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script>
        window.addEventListener('load', function() {
            document.querySelector('.preloader-wrapper').style.display = 'none';
        });

        // Manejar errores de extensiones de Chrome
        window.addEventListener('error', function(e) {
            if (e.filename && e.filename.includes('chrome-extension://')) {
                e.preventDefault();
                e.stopPropagation();
                return false;
            }
        }, true);

        // Manejar el envío del formulario
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            
            fetch('login.php', {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.json();
            })
            .then(data => {
                if (data.success) {
                    window.location.href = data.redirect;
                } else {
                    Swal.fire({
                        title: 'Error',
                        text: data.message,
                        icon: 'error',
                        confirmButtonText: 'Aceptar'
                    });
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire({
                    title: 'Error',
                    text: 'Error en el inicio de sesión. Por favor, intente nuevamente.',
                    icon: 'error',
                    confirmButtonText: 'Aceptar'
                });
            });
        });

        // Manejar el formulario de recuperación de contraseña
        document.getElementById('forgotPasswordForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            formData.append('action', 'update_password');
            
            fetch('login.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire({
                        title: '¡Éxito!',
                        text: data.message,
                        icon: 'success',
                        confirmButtonText: 'Aceptar'
                    }).then((result) => {
                        // Cerrar el modal
                        const modal = bootstrap.Modal.getInstance(document.getElementById('forgotPasswordModal'));
                        modal.hide();
                        // Limpiar el formulario
                        document.getElementById('forgotPasswordForm').reset();
                    });
                } else {
                    Swal.fire({
                        title: 'Error',
                        text: data.message,
                        icon: 'error',
                        confirmButtonText: 'Aceptar'
                    });
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire({
                    title: 'Error',
                    text: 'Error al actualizar la contraseña. Por favor, intente nuevamente.',
                    icon: 'error',
                    confirmButtonText: 'Aceptar'
                });
            });
        });

        // Manejar el envío del formulario de restablecimiento de contraseña
        document.getElementById('resetPasswordForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            
            fetch('reset_password.php', {
                method: 'POST',
                body: formData,
                headers: {
                    'Accept': 'application/json'
                }
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.json();
            })
            .then(data => {
                if (data.success) {
                    Swal.fire({
                        icon: 'success',
                        title: '¡Éxito!',
                        text: data.message,
                        confirmButtonText: 'OK'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            // Cerrar el modal y redirigir al login
                            const modal = bootstrap.Modal.getInstance(document.getElementById('resetPasswordModal'));
                            modal.hide();
                            window.location.href = 'login.php';
                        }
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: data.error
                    });
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Hubo un error al procesar la solicitud'
                });
            });
        });
    </script>
</body>
</html> 
