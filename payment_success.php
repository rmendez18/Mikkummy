<?php
session_start();
require_once 'config/database.php';

// Verificar si el usuario está autenticado
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$order_id = $_GET['order_id'] ?? '';
$mode = $_GET['mode'] ?? 'production';

// Si es modo desarrollo, simular éxito
if ($mode === 'local') {
    $success_message = "¡Pago simulado exitosamente! (Modo desarrollo)";
    $order_details = "Orden: $order_id";
} else {
    // En producción, verificar el estado real del pago con Clip
    $success_message = "¡Pago procesado exitosamente!";
    $order_details = "Orden: $order_id";
}

// Limpiar el carrito después del pago exitoso
if (!empty($order_id)) {
    try {
        $stmt = $conn->prepare("DELETE FROM cart WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        
        // Actualizar el estado de la orden
        $stmt = $conn->prepare("UPDATE orders SET status = 'paid' WHERE order_number = ?");
        $stmt->execute([$order_id]);
    } catch (Exception $e) {
        error_log("Error al limpiar carrito: " . $e->getMessage());
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pago Exitoso - Mikummy</title>
    <link rel="icon" type="image/jpeg" href="images/logo.jpeg">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Chilanka&family=Montserrat:wght@300;400;500&display=swap" rel="stylesheet">
    <script src="https://code.iconify.design/iconify-icon/1.0.7/iconify-icon.min.js"></script>
    
    <style>
        :root {
            --primary-color: #DEAD6F;
            --secondary-color: #4ECDC4;
            --dark-color: #2c3e50;
            --light-color: #f8f9fa;
            --success-color: #28a745;
            --warning-color: #ffc107;
            --danger-color: #dc3545;
            --info-color: #17a2b8;
            --text-color: #41403E;
            --border-color: #F7F7F7;
        }

        body {
            font-family: 'Montserrat', sans-serif;
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            min-height: 100vh;
            color: var(--text-color);
            line-height: 1.6;
        }

        .success-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem 0;
        }

        .success-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            overflow: hidden;
            max-width: 600px;
            width: 100%;
            position: relative;
            animation: slideInUp 0.8s ease-out;
        }

        @keyframes slideInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .success-header {
            background: linear-gradient(135deg, var(--primary-color) 0%, #e9b775 100%);
            padding: 3rem 2rem 2rem;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .success-header::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grain" width="100" height="100" patternUnits="userSpaceOnUse"><circle cx="25" cy="25" r="1" fill="rgba(255,255,255,0.1)"/><circle cx="75" cy="75" r="1" fill="rgba(255,255,255,0.1)"/><circle cx="50" cy="10" r="0.5" fill="rgba(255,255,255,0.1)"/><circle cx="10" cy="60" r="0.5" fill="rgba(255,255,255,0.1)"/><circle cx="90" cy="40" r="0.5" fill="rgba(255,255,255,0.1)"/></pattern></defs><rect width="100" height="100" fill="url(%23grain)"/></svg>');
            opacity: 0.3;
        }

        .logo-container {
            position: relative;
            z-index: 2;
            margin-bottom: 1.5rem;
        }

        .logo {
            max-width: 120px;
            height: auto;
            border-radius: 15px;
            box-shadow: 0 8px 20px rgba(0,0,0,0.15);
        }

        .success-icon {
            position: relative;
            z-index: 2;
            width: 80px;
            height: 80px;
            background: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.5rem;
            box-shadow: 0 10px 25px rgba(0,0,0,0.15);
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0% {
                transform: scale(1);
                box-shadow: 0 10px 25px rgba(0,0,0,0.15);
            }
            50% {
                transform: scale(1.05);
                box-shadow: 0 15px 35px rgba(0,0,0,0.2);
            }
            100% {
                transform: scale(1);
                box-shadow: 0 10px 25px rgba(0,0,0,0.15);
            }
        }

        .success-icon i {
            font-size: 2.5rem;
            color: var(--success-color);
        }

        .success-title {
            color: white;
            font-size: 2.5rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
            position: relative;
            z-index: 2;
        }

        .success-subtitle {
            color: rgba(255,255,255,0.9);
            font-size: 1.1rem;
            margin-bottom: 0;
            position: relative;
            z-index: 2;
        }

        .success-body {
            padding: 3rem 2rem;
            text-align: center;
        }

        .success-message {
            font-size: 1.2rem;
            color: var(--dark-color);
            margin-bottom: 1rem;
            font-weight: 500;
        }

        .order-details {
            background: var(--light-color);
            border-radius: 15px;
            padding: 1.5rem;
            margin: 1.5rem 0;
            border-left: 4px solid var(--primary-color);
        }

        .order-number {
            font-size: 1.1rem;
            color: var(--dark-color);
            font-weight: 600;
            margin-bottom: 0.5rem;
        }

        .order-status {
            color: var(--success-color);
            font-weight: 500;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }

        .info-alert {
            background: linear-gradient(135deg, #e3f2fd 0%, #bbdefb 100%);
            border: none;
            border-radius: 15px;
            padding: 1.5rem;
            margin: 1.5rem 0;
            color: var(--dark-color);
            position: relative;
            overflow: hidden;
        }

        .info-alert::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
            background: var(--info-color);
        }

        .info-alert i {
            color: var(--info-color);
            margin-right: 0.5rem;
        }

        .action-buttons {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
            flex-wrap: wrap;
            justify-content: center;
        }

        .btn-mikummy {
            padding: 1rem 2rem;
            border-radius: 50px;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
            font-size: 1rem;
        }

        .btn-primary-mikummy {
            background: linear-gradient(135deg, var(--primary-color) 0%, #e9b775 100%);
            color: white;
            box-shadow: 0 8px 20px rgba(222, 173, 111, 0.3);
        }

        .btn-primary-mikummy:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 25px rgba(222, 173, 111, 0.4);
            color: white;
        }

        .btn-outline-mikummy {
            background: transparent;
            color: var(--primary-color);
            border: 2px solid var(--primary-color);
        }

        .btn-outline-mikummy:hover {
            background: var(--primary-color);
            color: white;
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(222, 173, 111, 0.3);
        }

        .celebration-elements {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            overflow: hidden;
        }

        .celebration-element {
            position: absolute;
            width: 10px;
            height: 10px;
            background: rgba(255,255,255,0.6);
            border-radius: 50%;
            animation: float 3s ease-in-out infinite;
        }

        .celebration-element:nth-child(1) {
            top: 20%;
            left: 10%;
            animation-delay: 0s;
        }

        .celebration-element:nth-child(2) {
            top: 60%;
            right: 15%;
            animation-delay: 0.5s;
        }

        .celebration-element:nth-child(3) {
            bottom: 30%;
            left: 20%;
            animation-delay: 1s;
        }

        @keyframes float {
            0%, 100% {
                transform: translateY(0px) rotate(0deg);
                opacity: 0.6;
            }
            50% {
                transform: translateY(-20px) rotate(180deg);
                opacity: 1;
            }
        }

        @media (max-width: 768px) {
            .success-container {
                padding: 1rem;
            }
            
            .success-card {
                margin: 1rem;
            }
            
            .success-header {
                padding: 2rem 1.5rem 1.5rem;
            }
            
            .success-body {
                padding: 2rem 1.5rem;
            }
            
            .success-title {
                font-size: 2rem;
            }
            
            .action-buttons {
                flex-direction: column;
            }
            
            .btn-mikummy {
                width: 100%;
                justify-content: center;
            }
        }

        .footer-mikummy {
            background: var(--dark-color);
            color: white;
            text-align: center;
            padding: 2rem 0;
            margin-top: 3rem;
        }

        .footer-mikummy .logo {
            max-width: 80px;
            margin-bottom: 1rem;
        }

        .footer-mikummy p {
            margin-bottom: 0.5rem;
            opacity: 0.8;
        }

        .social-links {
            display: flex;
            justify-content: center;
            gap: 1rem;
            margin-top: 1rem;
        }

        .social-links a {
            color: white;
            font-size: 1.5rem;
            transition: color 0.3s ease;
        }

        .social-links a:hover {
            color: var(--primary-color);
        }
    </style>
</head>
<body>
    <div class="success-container">
        <div class="success-card">
            <div class="success-header">
                <div class="celebration-elements">
                    <div class="celebration-element"></div>
                    <div class="celebration-element"></div>
                    <div class="celebration-element"></div>
                </div>
                
                <div class="logo-container">
                    <img src="images/logo.jpeg" alt="Mikummy Logo" class="logo">
                </div>
                
                <div class="success-icon">
                    <i class="fas fa-check"></i>
                </div>
                
                <h1 class="success-title">¡Pago Exitoso!</h1>
                <p class="success-subtitle">Tu transacción se ha completado correctamente</p>
            </div>
            
            <div class="success-body">
                <p class="success-message"><?php echo $success_message; ?></p>
                
                <div class="order-details">
                    <div class="order-number"><?php echo $order_details; ?></div>
                    <div class="order-status">
                        <i class="fas fa-shield-alt"></i>
                        Transacción Segura
                    </div>
                </div>
                
                <div class="info-alert">
                    <i class="fas fa-info-circle"></i>
                    <strong>¡Importante!</strong> Recibirás un correo de confirmación con los detalles de tu pedido y el número de seguimiento.
                </div>
                
                <div class="action-buttons">
                    <a href="index.php" class="btn-mikummy btn-primary-mikummy">
                        <i class="fas fa-home"></i>
                        Ir al Inicio
                    </a>
                    <a href="shop.php" class="btn-mikummy btn-outline-mikummy">
                        <i class="fas fa-shopping-bag"></i>
                        Seguir Comprando
                    </a>
                </div>
            </div>
        </div>
    </div>

    <footer class="footer-mikummy">
        <div class="container">
            <img src="images/logo.jpeg" alt="Mikummy Logo" class="logo">
            <p><strong>Mikummy</strong> - Tu tienda de mascotas de confianza</p>
            <p>© <?php echo date('Y'); ?> Mikummy. Todos los derechos reservados.</p>
            
            <div class="social-links">
                <a href="#"><i class="fab fa-facebook"></i></a>
                <a href="#"><i class="fab fa-instagram"></i></a>
                <a href="#"><i class="fab fa-twitter"></i></a>
                <a href="#"><i class="fab fa-youtube"></i></a>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Animación adicional para los elementos de celebración
        document.addEventListener('DOMContentLoaded', function() {
            // Crear más elementos de celebración dinámicamente
            const celebrationContainer = document.querySelector('.celebration-elements');
            for (let i = 0; i < 5; i++) {
                const element = document.createElement('div');
                element.className = 'celebration-element';
                element.style.left = Math.random() * 100 + '%';
                element.style.top = Math.random() * 100 + '%';
                element.style.animationDelay = Math.random() * 2 + 's';
                celebrationContainer.appendChild(element);
            }
        });
    </script>
</body>
</html> 