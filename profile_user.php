<?php
require_once 'check_session.php';
require_once 'config/database.php';

// Verificar si el usuario está autenticado
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Obtener la información del usuario
try {
    $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        // Si no se encuentra el usuario, redirigir al login
        session_destroy();
        header('Location: login.php');
        exit;
    }

    // Obtener las mascotas del usuario
    $stmt = $conn->prepare("SELECT * FROM pets WHERE user_id = ? ORDER BY created_at DESC");
    $stmt->execute([$_SESSION['user_id']]);
    $pets = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Obtener las membresías disponibles
    $stmt = $conn->prepare("SELECT * FROM memberships ORDER BY price ASC");
    $stmt->execute();
    $memberships = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Obtener la membresía activa del usuario
    $stmt = $conn->prepare("
        SELECT m.*, um.start_date, um.end_date, um.status
        FROM user_memberships um
        JOIN memberships m ON um.membership_id = m.id
        WHERE um.user_id = ? AND um.status = 'active'
        AND um.end_date >= CURRENT_DATE()
        ORDER BY um.end_date DESC
        LIMIT 1
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $activeMembership = $stmt->fetch(PDO::FETCH_ASSOC);

    // Obtener el historial de compras del usuario
    $stmt = $conn->prepare("
        SELECT o.*, 
               COUNT(oi.id) as total_items,
               SUM(oi.quantity) as total_quantity
        FROM orders o
        LEFT JOIN order_items oi ON o.id = oi.order_id
        WHERE o.user_id = ?
        GROUP BY o.id
        ORDER BY o.created_at DESC
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Obtener las ubicaciones de veterinarios
    try {
        $stmt = $conn->prepare("SELECT * FROM veterinary_locations WHERE status = 1 ORDER BY name ASC");
        $stmt->execute();
        $veterinaryLocations = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error al obtener ubicaciones de veterinarios: " . $e->getMessage());
        $veterinaryLocations = [];
    }

    try {
        $stmt = $conn->prepare("SELECT latitude, longitude, location_enabled, last_updated FROM user_locations WHERE user_id = ? ORDER BY last_updated DESC LIMIT 1");
        $stmt->execute([$_SESSION['user_id']]);
        $userLocationData = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $userLocationData = null;
    }

} catch (PDOException $e) {
    // Manejar el error de base de datos
    error_log("Error de base de datos: " . $e->getMessage());
    $error = "Ha ocurrido un error al obtener la información.";
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <title>Mi Perfil - WAGGY</title>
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
    <link rel="stylesheet" type="text/css" href="css/chat.css">
    <link rel="stylesheet" type="text/css" href="css/cart.css">
    <link rel="stylesheet" type="text/css" href="css/sidebar-web.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Chilanka&family=Montserrat:wght@300;400;500&display=swap" rel="stylesheet">
    <script src="https://code.iconify.design/iconify-icon/1.0.7/iconify-icon.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://sdk.mercadopago.com/js/v2"></script>
    <script src="https://unpkg.com/swiper/swiper-bundle.min.js"></script>
    <style>
        /* iPad/Mobile Touch Targets - Directriz 2.5.5 (WCAG) */
        @media (max-width: 1024px), (hover: none) and (pointer: coarse) {
            button, 
            .btn, 
            .nav-link,
            .dropdown-item,
            .page-link,
            .close-btn,
            .call-control-btn {
                min-height: 44px !important;
                min-width: 44px !important;
                touch-action: manipulation; /* Mejora la respuesta táctil */
            }

            /* Ajuste para botones dentro de grupos o tablas */
            .btn-group .btn,
            .table .btn {
                margin-bottom: 2px;
                margin-top: 2px;
            }

            /* Asegurar espacio entre elementos interactivos */
            .d-grid .btn + .btn,
            .d-flex .btn + .btn {
                margin-left: 8px;
            }
        }

        /* Estilos base para el scroll */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        html {
            height: 100%;
            overflow-y: auto;
            -webkit-overflow-scrolling: touch;
        }

        body {
            min-height: 100%;
            position: relative;
            overflow-y: auto;
            -webkit-overflow-scrolling: touch;
            padding-bottom: 60px; /* Espacio para el footer */
        }

        /* Contenedor principal */
        .container {
            position: relative;
            width: 100%;
            max-width: 100%;
            padding-right: 15px;
            padding-left: 15px;
            margin-right: auto;
            margin-left: auto;
        }

        /* Ajustes para secciones */
        section {
            position: relative;
            width: 100%;
            overflow: visible;
        }

        /* Ajustes para modales */
        .modal {
            overflow-y: auto !important;
            -webkit-overflow-scrolling: touch;
        }

        .modal-dialog {
            margin: 1rem;
            max-height: calc(100vh - 2rem);
            overflow-y: auto;
        }

        .modal-content {
            max-height: calc(100vh - 2rem);
            overflow-y: auto;
        }

        /* Ajustes para paneles */
        .veterinarian-panel,
        .vet-panel {
            max-height: 90vh;
            overflow-y: auto;
            -webkit-overflow-scrolling: touch;
        }

        .vet-panel-content {
            max-height: 90vh;
            overflow-y: auto;
        }

        /* Ajustes para el panel de video */
        .video-call-screen {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 1050;
            background: #000;
            overflow: hidden;
        }

        /* Ajustes para el footer */
        #footer {
            position: relative;
            width: 100%;
            margin-top: auto;
        }

        #footer-bottom {
            position: relative;
            width: 100%;
        }

        /* Ajustes para el carrito lateral */
        .offcanvas {
            overflow-y: auto;
            -webkit-overflow-scrolling: touch;
        }

        .offcanvas-body {
            overflow-y: auto;
            -webkit-overflow-scrolling: touch;
        }

        /* Ajustes para dispositivos móviles */
        @media (max-width: 768px) {
            body {
                overflow-y: auto !important;
                -webkit-overflow-scrolling: touch;
            }

            .container {
                padding-right: 10px;
                padding-left: 10px;
            }

            .modal-dialog {
                margin: 0.5rem;
            }

            .modal-content {
                max-height: calc(100vh - 1rem);
            }
        }

        .pet-image-container {
            position: relative;
            width: 200px;
            height: 200px;
            margin: 0 auto;
            border-radius: 50%;
            overflow: hidden;
        }

        .pet-image-container img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 50%;
            transition: all 0.3s ease;
        }

        .pet-card-image {
            width: 150px;
            height: 150px;
            object-fit: cover;
            border-radius: 50%;
            margin: 20px auto 10px;
            display: block;
            border: 3px solid #f8f9fa;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
        }

        .pet-card-image:hover {
            transform: scale(1.05);
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
        }

        .pet-card {
            text-align: center;
            transition: all 0.3s ease;
            padding: 15px;
        }

        .pet-card:hover {
            transform: translateY(-5px);
        }

        .pet-actions {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin: 10px 0;
        }

        .pet-actions button {
        width: 44px; /* Aumentado para mejor tacto */
        height: 44px; /* Aumentado para mejor tacto */
        padding: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        transition: all 0.3s ease;
    }

    /* Ajustes específicos para iPad y tablets (incluyendo Pro) */
    @media (min-width: 768px) and (max-width: 1399px) {
        .pet-actions {
            opacity: 1 !important; /* Siempre visible en tablet */
            margin-top: 15px;
            display: flex !important;
            flex-direction: row !important; /* Forzar dirección horizontal */
            flex-wrap: nowrap !important; /* Evitar que se envuelvan */
            justify-content: center !important; /* Centrar horizontalmente */
            gap: 12px;
        }
        
        .pet-actions button {
            width: 48px; /* Aún más grande en tablet */
            height: 48px;
            min-width: 48px; /* Asegurar ancho mínimo */
            min-height: 48px; /* Asegurar alto mínimo */
        }
    }

        .pet-actions button:hover {
            transform: scale(1.1);
        }

        /* Estilos para la tarjeta de membresía tipo tarjeta de crédito */
        .membership-card {
            position: relative;
            background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
            border-radius: 15px;
            padding: 2rem;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            border: 1px solid rgba(0,0,0,0.1);
        }

        .membership-card .card-logo {
            font-size: 2.5rem;
            color: #ffc107;
            margin-bottom: 1rem;
        }

        .membership-card .card-title {
            color: #2c3e50;
            font-size: 1.5rem;
            margin-bottom: 0.5rem;
        }

        .membership-card .membership-price {
            font-size: 1.25rem;
            color:rgb(254, 255, 254);
            font-weight: bold;
            margin-bottom: 1rem;
        }

        .membership-card .membership-dates {
            background-color: #f8f9fa;
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 1rem;
        }

        .membership-card .membership-benefits ul li {
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .membership-card .membership-benefits ul li iconify-icon {
            font-size: 1.2rem;
        }

        .membership-card::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: rgba(255,255,255,0.1);
            transform: rotate(45deg);
            pointer-events: none;
        }

        .membership-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.25), 0 10px 10px rgba(0,0,0,0.22);
        }

        .membership-card .chip {
            width: 50px;
            height: 40px;
            background: linear-gradient(135deg, #ffd700 0%, #b8860b 100%);
            border-radius: 8px;
            margin-bottom: 25px;
        }

        .membership-card .card-title {
            color: #fff;
            font-size: 1.8rem;
            margin-bottom: 5px;
            font-weight: 600;
            letter-spacing: 1px;
        }

        .membership-price {
            font-size: 2.5rem;
            font-weight: bold;
            color: #fff;
            margin: 15px 0;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.2);
        }

        .membership-benefits {
            margin: 15px 0;
            font-size: 0.9rem;
            color: #fff;
        }

        .membership-benefits ul {
            padding-left: 20px;
        }

        .membership-benefits li {
            margin-bottom: 8px;
            position: relative;
        }

        .membership-benefits li::before {
            content: '•';
            position: absolute;
            left: -15px;
            color: #fff;
        }

        .membership-button {
            margin-top: 20px;
        }

        .membership-button .btn {
            width: 100%;
            border: 2px solid #fff;
            background: transparent;
            color: #fff;
            padding: 10px 20px;
            transition: all 0.3s ease;
        }

        .membership-button .btn:hover {
            background: #fff;
            color: #f28d9e;
        }

        .membership-card.featured {
            background: linear-gradient(45deg, #ff6b81, #f28d9e);
        }

        .membership-card .card-number {
            font-family: 'Courier New', monospace;
            font-size: 1.2rem;
            letter-spacing: 2px;
            margin: 10px 0;
            color: rgba(255,255,255,0.9);
        }

        .membership-card .card-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 20px;
        }

        .membership-card .card-logo {
            position: absolute;
            top: 20px;
            right: 20px;
            font-size: 2rem;
            color: rgba(255,255,255,0.8);
        }

        .medical-history-table {
            font-size: 0.9rem;
        }
        
        .medical-history-table th {
            background-color: #f8f9fa;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 0.8rem;
            letter-spacing: 0.5px;
        }
        
        .medical-history-table td {
            vertical-align: middle;
        }
        
        .status-badge {
            padding: 0.35em 0.65em;
            font-size: 0.75em;
            font-weight: 600;
            border-radius: 0.25rem;
        }
        
        .status-completed {
            background-color: #d1e7dd;
            color: #0f5132;
        }
        
        .status-in-progress {
            background-color: #fff3cd;
            color: #856404;
        }
        
        .medical-history-modal .modal-content {
            border-radius: 0.5rem;
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
        }
        
        .medical-history-modal .modal-header {
            border-bottom: none;
            padding: 1rem 1.5rem;
        }
        
        .medical-history-modal .modal-body {
            padding: 1.5rem;
        }
        
        .medical-history-modal .modal-footer {
            border-top: none;
            padding: 1rem 1.5rem;
        }

        .membership-actions {
            margin-top: 20px;
        }
        
        .membership-details {
            padding: 20px;
        }
        
        .membership-details h4 {
            color: #333;
            margin-bottom: 15px;
        }
        
        .membership-details p {
            color: #666;
            line-height: 1.6;
        }
        
        .membership-details .benefits-list {
            margin-top: 15px;
        }
        
        .membership-details .benefits-list li {
            margin-bottom: 8px;
            color: #444;
        }

        .cart-summary {
            position: sticky;
            top: 20px;
            background-color: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .cart-item {
            border: 1px solid #dee2e6;
            transition: all 0.3s ease;
        }

        .cart-item:hover {
            box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
            transform: translateY(-2px);
        }

        .cart-item .btn {
            transition: all 0.3s ease;
        }

        .cart-item .btn:hover {
            transform: scale(1.05);
        }

        /* Estilos para el modal de detalles de membresía */
        .membership-details-modal .modal-content {
            border: none;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }

        .membership-details-modal .modal-header {
            background: linear-gradient(45deg, #f28d9e, #e7b6bf);
            border-radius: 15px 15px 0 0;
            padding: 1.5rem;
        }

        .membership-details-modal .modal-title {
            color: #fff;
            font-size: 1.5rem;
            font-weight: 600;
        }

        .membership-details-modal .modal-body {
            padding: 2rem;
        }

        .membership-details {
            background-color: #fff;
            border-radius: 12px;
            padding: 2rem;
        }

        .membership-details h4 {
            color: #333;
            font-size: 2rem;
            font-weight: 600;
            margin-bottom: 1rem;
        }

        .membership-details .description {
            color: #666;
            font-size: 1.1rem;
            line-height: 1.6;
            margin-bottom: 2rem;
        }

        .membership-details .benefits-list {
            background-color: #f8f9fa;
            border-radius: 10px;
            padding: 1.5rem;
            margin: 1.5rem 0;
        }

        .membership-details .benefits-list h5 {
            color: #333;
            font-size: 1.2rem;
            font-weight: 600;
            margin-bottom: 1rem;
        }

        .membership-details .benefits-list ul {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .membership-details .benefits-list li {
            color: #555;
            font-size: 1rem;
            padding: 0.5rem 0;
            padding-left: 1.8rem;
            position: relative;
        }

        .membership-details .benefits-list li:before {
            content: '✓';
            color: #28a745;
            position: absolute;
            left: 0;
            font-weight: bold;
        }

        .membership-details .price-info {
            background: linear-gradient(45deg, #f28d9e, #e7b6bf);
            border-radius: 10px;
            padding: 1.5rem;
            color: #fff;
            text-align: center;
            margin-top: 2rem;
        }

        .membership-details .price-info h5 {
            font-size: 2.5rem;
            font-weight: 700;
            margin: 0;
        }

        .membership-details .price-info p {
            font-size: 1.1rem;
            margin: 0.5rem 0 0;
            opacity: 0.9;
        }

        .membership-details-modal .modal-footer {
            border: none;
            padding: 1.5rem;
            justify-content: center;
            gap: 1rem;
        }

        .membership-details-modal .btn {
            padding: 0.8rem 2rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            border-radius: 50px;
            transition: all 0.3s ease;
        }

        .membership-details-modal .btn-secondary {
            background-color: #f8f9fa;
            border: 2px solid #dee2e6;
            color: #6c757d;
        }

        .membership-details-modal .btn-secondary:hover {
            background-color: #e9ecef;
            border-color: #ced4da;
            color: #495057;
        }

        .membership-details-modal .btn-primary {
            background: linear-gradient(45deg, #f28d9e, #e7b6bf);
            border: none;
            box-shadow: 0 4px 15px rgba(242, 141, 158, 0.4);
        }

        .membership-details-modal .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(242, 141, 158, 0.6);
        }

        .modal-content {
            border-radius: 15px;
            border: none;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
        }
        
        .modal-header {
            border-radius: 15px 15px 0 0;
            padding: 1.5rem;
        }
        
        .modal-body {
            padding: 2rem;
        }
        
        .modal-footer {
            border-radius: 0 0 15px 15px;
            padding: 1.5rem;
        }
        
        .card {
            border-radius: 10px;
            transition: transform 0.3s ease;
        }
        
        .card:hover {
            transform: translateY(-5px);
        }
        
        .card-header {
            border-radius: 10px 10px 0 0 !important;
            padding: 1rem;
        }
        
        .form-control {
            border-radius: 8px;
            padding: 0.75rem 1rem;
            border: 1px solid #dee2e6;
        }
        
        .form-control:focus {
            border-color: #80bdff;
            box-shadow: 0 0 0 0.2rem rgba(0,123,255,.25);
        }
        
        .input-group-text {
            background-color: #f8f9fa;
            border: 1px solid #dee2e6;
        }
        
        .btn {
            border-radius: 8px;
            padding: 0.75rem 1.5rem;
            font-weight: 500;
        }
        
        .btn-primary {
            background: #f28d9e;
            border: none;
        }
        
        /* Utility classes for responsiveness */
        @media (min-width: 768px) {
            .w-md-auto {
                width: auto !important;
            }
        }

        /* Apple Human Interface Guidelines - Touch Targets */
        .btn, .btn-sm, .btn-lg {
            min-height: 44px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        /* Adjustments for iPad specific view */
        @media (min-width: 768px) and (max-width: 1399px) {
            .btn.w-md-auto {
                width: auto !important;
                min-width: 120px; /* Ensure buttons aren't too small on tablet */
            }
            
            /* Ensure circular buttons are large enough on touch devices */
            .btn.rounded-circle {
                min-width: 44px;
                min-height: 44px;
            }
        }
        
        /* Apple Human Interface Guidelines - Touch Targets */
        .btn, .btn-sm, .btn-lg {
            min-height: 44px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .btn.rounded-circle {
             width: 44px;
             height: 44px;
             padding: 0;
        }
        
        .btn-primary:hover {
            background: #e7b6bf;
        }
        
        .btn-outline-secondary {
            border: 2px solid #6c757d;
            color: #6c757d;
        }
        
        .btn-outline-secondary:hover {
            background-color: #6c757d;
            color: white;
        }

        .profile-image-container {
            position: relative;
            width: 150px;
            height: 150px;
            margin: 0 auto 20px;
        }

        .profile-image-wrapper {
            position: relative;
            width: 100%;
            height: 100%;
            border-radius: 50%;
            overflow: hidden;
        }

        .profile-image {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 50%;
            transition: all 0.3s ease;
        }

        .profile-image-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .profile-image-wrapper:hover .profile-image-overlay {
            opacity: 1;
        }

        .profile-image-actions {
            display: flex;
            gap: 10px;
        }

        .profile-image-actions button {
            width: 44px;
            height: 44px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(255, 255, 255, 0.9);
            border: none;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .profile-image-actions button:hover {
            transform: scale(1.1);
            background: white;
        }

        /* Estilos para la burbuja de video llamada */
        .video-call-bubble {
            position: fixed;
            bottom: 93px;
            right: 87px;
            width: 65px;
            height: 65px;
            background: #f28d9e;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
            transition: all 0.3s ease;
            z-index: 1000;
        }

        .video-call-bubble:hover {
            transform: scale(1.1);
            background: #ff6b81;
        }

        .video-call-bubble i {
            color: white;
            font-size: 24px;
        }

        /* Estilos para el panel de veterinarios mejorado */
        .veterinarian-panel {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.6);
            backdrop-filter: blur(8px);
            z-index: 1001;
            animation: fadeIn 0.3s ease-out;
        }

        .veterinarian-panel.show {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
        }

        .veterinarian-content {
            background: linear-gradient(135deg, #ffffff 0%, #f8faff 100%);
            border-radius: 20px;
            box-shadow: 
                0 20px 40px rgba(0, 0, 0, 0.12),
                0 8px 20px rgba(0, 0, 0, 0.08),
                inset 0 1px 0 rgba(255, 255, 255, 0.8);
            width: 100%;
            max-width: 900px;
            max-height: 85vh;
            overflow: hidden;
            position: relative;
            animation: slideUp 0.3s ease-out;
            margin: 0.5rem;
        }

        @media (max-width: 768px) {
            .veterinarian-content {
                border-radius: 16px;
                max-height: 90vh;
                margin: 0.25rem;
                width: calc(100% - 0.5rem);
            }
        }

        .veterinarian-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 1.5rem 2rem 1.25rem;
            color: white;
            position: relative;
            overflow: hidden;
        }

        @media (max-width: 768px) {
            .veterinarian-header {
                padding: 1.25rem 1.5rem 1rem;
            }
        }

        .veterinarian-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.1'%3E%3Ccircle cx='20' cy='20' r='2'/%3E%3Ccircle cx='40' cy='40' r='2'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
            opacity: 0.3;
        }

        .veterinarian-header h3 {
            margin: 0;
            font-size: 1.5rem;
            font-weight: 700;
            position: relative;
            z-index: 2;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding-right: 3rem;
        }

        @media (max-width: 768px) {
            .veterinarian-header h3 {
                font-size: 1.2rem;
                gap: 0.5rem;
                padding-right: 2.5rem;
            }
        }

        .veterinarian-header .close-btn {
            position: absolute;
            top: 50%;
            right: 1.5rem;
            transform: translateY(-50%);
            background: rgba(255, 255, 255, 0.2);
            border: none;
            color: white;
            width: 36px;
            height: 36px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
            cursor: pointer;
            transition: all 0.3s ease;
            z-index: 3;
        }

        @media (max-width: 768px) {
            .veterinarian-header .close-btn {
                width: 32px;
                height: 32px;
                font-size: 0.9rem;
                right: 1.25rem;
            }
        }

        .veterinarian-header .close-btn:hover {
            background: rgba(255, 255, 255, 0.3);
            transform: translateY(-50%) rotate(90deg);
        }

        .veterinarian-body {
            padding: 1.5rem 1.5rem 1rem;
            max-height: calc(85vh - 100px);
            overflow-y: auto;
        }

        @media (max-width: 768px) {
            .veterinarian-body {
                padding: 1rem 1rem 0.75rem;
                max-height: calc(90vh - 80px);
            }
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        @keyframes slideUp {
            from { 
                opacity: 0;
                transform: translateY(30px) scale(0.95);
            }
            to { 
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        /* Estilos responsivos para las tarjetas de veterinarios */
        .veterinarian-list {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
            gap: 1.2rem;
            padding: 1rem;
        }

        /* Responsive breakpoints */
        @media (max-width: 768px) {
            .veterinarian-list {
                grid-template-columns: 1fr;
                gap: 1rem;
                padding: 0.75rem;
            }
        }

        @media (min-width: 769px) and (max-width: 1024px) {
            .veterinarian-list {
                grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
                gap: 1rem;
            }
        }

        @media (min-width: 1025px) {
            .veterinarian-list {
                grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
                gap: 1.2rem;
            }
        }

        .vet-card {
            background: linear-gradient(135deg, #ffffff 0%, #fafbff 100%);
            border-radius: 16px;
            padding: 0;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            border: 1px solid rgba(230, 235, 245, 0.8);
            position: relative;
            overflow: hidden;
            box-shadow: 
                0 2px 12px rgba(0, 0, 0, 0.06),
                0 1px 3px rgba(0, 0, 0, 0.04);
            display: flex;
            flex-direction: column;
            min-height: 180px;
        }

        .vet-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #667eea, #764ba2, #f093fb);
            transform: scaleX(0);
            transition: transform 0.3s ease;
        }

        .vet-card:hover::before {
            transform: scaleX(1);
        }

        .vet-card:hover {
            transform: translateY(-4px);
            box-shadow: 
                0 12px 24px rgba(0, 0, 0, 0.1),
                0 4px 8px rgba(0, 0, 0, 0.06);
            border-color: rgba(102, 126, 234, 0.4);
        }

        @media (max-width: 768px) {
            .vet-card:hover {
                transform: translateY(-2px);
                box-shadow: 
                    0 8px 16px rgba(0, 0, 0, 0.08),
                    0 2px 4px rgba(0, 0, 0, 0.04);
            }
        }

        .vet-card.disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none !important;
        }

        .vet-card.disabled:hover {
            box-shadow: 
                0 4px 20px rgba(0, 0, 0, 0.08),
                0 1px 3px rgba(0, 0, 0, 0.06);
        }

        .vet-card-header {
            padding: 1.25rem 1.25rem 0.75rem;
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
            position: relative;
            flex: 1;
        }

        .vet-card-top {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 1rem;
        }

        .vet-main-info {
            display: flex;
            align-items: center;
            gap: 1rem;
            flex: 1;
            min-width: 0;
        }

        .vet-avatar {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 700;
            font-size: 1.3rem;
            box-shadow: 
                0 4px 12px rgba(102, 126, 234, 0.25),
                inset 0 1px 0 rgba(255, 255, 255, 0.2);
            position: relative;
            overflow: hidden;
            flex-shrink: 0;
        }

        @media (max-width: 768px) {
            .vet-card-header {
                padding: 1rem 1rem 0.5rem;
            }
            
            .vet-avatar {
                width: 50px;
                height: 50px;
                font-size: 1.1rem;
                border-radius: 10px;
            }
        }

        .vet-avatar::before {
            content: '';
            position: absolute;
            top: -2px;
            left: -2px;
            right: -2px;
            bottom: -2px;
            background: linear-gradient(45deg, #667eea, #764ba2, #f093fb, #667eea);
            border-radius: 22px;
            z-index: -1;
            animation: borderRotate 3s linear infinite;
        }

        @keyframes borderRotate {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .vet-info {
            flex: 1;
            min-width: 0;
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
        }

        .vet-details h4 {
            margin: 0;
            color: #1a1a1a;
            font-weight: 700;
            font-size: 1.1rem;
            line-height: 1.2;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .vet-specialty {
            display: flex;
            align-items: center;
            gap: 0.4rem;
            color: #64748b;
            font-size: 0.85rem;
            font-weight: 500;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .vet-specialty i {
            color: #667eea;
            font-size: 0.9rem;
            flex-shrink: 0;
        }

        .vet-status {
            display: flex;
            align-items: center;
            gap: 0.4rem;
            padding: 0.4rem 0.8rem;
            border-radius: 20px;
            font-size: 0.7rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            backdrop-filter: blur(10px);
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            flex-shrink: 0;
            white-space: nowrap;
        }

        @media (max-width: 768px) {
            .vet-details h4 {
                font-size: 1rem;
            }
            
            .vet-specialty {
                font-size: 0.8rem;
            }
            
            .vet-status {
                font-size: 0.65rem;
                padding: 0.3rem 0.6rem;
                gap: 0.3rem;
            }
        }

        .vet-status.available {
            background: rgba(76, 175, 80, 0.15);
            color: #2e7d32;
            border: 1px solid rgba(76, 175, 80, 0.3);
        }

        .vet-status.busy {
            background: rgba(255, 152, 0, 0.15);
            color: #e65100;
            border: 1px solid rgba(255, 152, 0, 0.3);
        }

        .vet-status.offline {
            background: rgba(244, 67, 54, 0.15);
            color: #c62828;
            border: 1px solid rgba(244, 67, 54, 0.3);
        }

        .status-icon {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            position: relative;
        }

        .status-icon.available {
            background: #4caf50;
            animation: pulse-green 2s infinite;
        }

        .status-icon.busy {
            background: #ff9800;
            animation: pulse-orange 2s infinite;
        }

        .status-icon.offline {
            background: #f44336;
        }

        @keyframes pulse-green {
            0% { box-shadow: 0 0 0 0 rgba(76, 175, 80, 0.7); }
            70% { box-shadow: 0 0 0 6px rgba(76, 175, 80, 0); }
            100% { box-shadow: 0 0 0 0 rgba(76, 175, 80, 0); }
        }

        @keyframes pulse-orange {
            0% { box-shadow: 0 0 0 0 rgba(255, 152, 0, 0.7); }
            70% { box-shadow: 0 0 0 6px rgba(255, 152, 0, 0); }
            100% { box-shadow: 0 0 0 0 rgba(255, 152, 0, 0); }
        }

        .vet-card-footer {
            padding: 0 1.25rem 1.25rem;
            margin-top: auto;
        }

        .call-button {
            width: 100%;
            border: none;
            border-radius: 12px;
            padding: 0.75rem 1rem;
            font-weight: 600;
            font-size: 0.9rem;
            cursor: pointer;
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            min-height: 44px;
        }

        @media (max-width: 768px) {
            .vet-card-footer {
                padding: 0 1rem 1rem;
            }
            
            .call-button {
                font-size: 0.85rem;
                padding: 0.65rem 0.85rem;
                min-height: 38px;
            }
        }

        .call-button.available {
            background: linear-gradient(135deg, #4caf50 0%, #45a049 100%);
            color: white;
            box-shadow: 0 6px 20px rgba(76, 175, 80, 0.3);
        }

        .call-button.available:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 30px rgba(76, 175, 80, 0.4);
        }

        .call-button.available::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.3), transparent);
            transition: left 0.6s;
        }

        .call-button.available:hover::before {
            left: 100%;
        }

        .call-button.disabled {
            background: linear-gradient(135deg, #e0e0e0 0%, #bdbdbd 100%);
            color: #757575;
            cursor: not-allowed;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }

        .call-button i {
            font-size: 1.1rem;
        }

        /* Indicadores de carga mejorados */
        .loading-container {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 4rem 2rem;
            color: #64748b;
        }

        .loading-spinner {
            width: 40px;
            height: 40px;
            border: 3px solid #e2e8f0;
            border-top: 3px solid #667eea;
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin-bottom: 1rem;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            color: #64748b;
        }

        .empty-state i {
            font-size: 4rem;
            color: #cbd5e1;
            margin-bottom: 1rem;
        }

        .empty-state h4 {
            color: #475569;
            margin-bottom: 0.5rem;
        }

        .veterinarian-list {
            max-height: 400px;
            overflow-y: auto;
        }

        .veterinarian-card {
            display: flex;
            align-items: center;
            padding: 15px;
            border: 1px solid #eee;
            border-radius: 10px;
            margin-bottom: 10px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .veterinarian-card:hover {
            background: #f8f9fa;
            transform: translateX(5px);
        }

        .veterinarian-avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            margin-right: 15px;
        }

        .veterinarian-info {
            flex: 1;
        }

        .veterinarian-name {
            font-weight: bold;
            margin-bottom: 5px;
        }

        .veterinarian-specialty {
            color: #666;
            font-size: 0.9em;
        }

        /* Estilos para la pantalla de video llamada */
        .video-call-screen {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: #000;
            z-index: 1002;
        }

        .video-container {
            position: relative;
            width: 100%;
            height: 100%;
        }

        .remote-video {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .local-video {
            position: absolute;
            bottom: 20px;
            right: 20px;
            width: 200px;
            height: 150px;
            border-radius: 10px;
            border: 2px solid white;
            object-fit: cover;
        }

        .call-controls {
            position: absolute;
            bottom: 20px;
            left: 50%;
            transform: translateX(-50%);
            display: flex;
            gap: 20px;
        }

        .call-control-btn {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            border: none;
            background: rgba(255,255,255,0.2);
            color: white;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .call-control-btn:hover {
            background: rgba(255,255,255,0.3);
        }

        .call-control-btn.end-call {
            background: #dc3545;
        }

        .call-control-btn.end-call:hover {
            background: #c82333;
        }

        .vet-panel {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1000;
        }

        .vet-panel.active {
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .vet-panel-content {
            background: white;
            padding: 20px;
            border-radius: 10px;
            width: 90%;
            max-width: 600px;
            max-height: 80vh;
            overflow-y: auto;
            position: relative;
        }

        .close-btn {
            position: absolute;
            top: 10px;
            right: 10px;
            background: none;
            border: none;
            font-size: 24px;
            cursor: pointer;
            color: #666;
        }

        .vet-list {
            margin-top: 20px;
        }

        .vet-card {
            display: flex;
            align-items: center;
            padding: 15px;
            border: 1px solid #eee;
            border-radius: 8px;
            margin-bottom: 10px;
            background: #fff;
            transition: transform 0.2s;
        }

        .vet-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }

        .vet-avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            object-fit: cover;
            margin-right: 15px;
        }

        .vet-info {
            flex: 1;
        }

        .vet-info h3 {
            margin: 0 0 5px 0;
            color: #333;
        }

        .vet-info p {
            margin: 0;
            color: #666;
        }

        .start-call-btn {
            background: #4CAF50;
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 5px;
            cursor: pointer;
            transition: background 0.2s;
        }

        .start-call-btn:hover {
            background: #45a049;
        }

        .loading-spinner {
            text-align: center;
            padding: 20px;
        }

        .spinner {
            border: 4px solid #f3f3f3;
            border-top: 4px solid #3498db;
            border-radius: 50%;
            width: 30px;
            height: 30px;
            animation: spin 1s linear infinite;
            margin: 0 auto;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .no-vets-message {
            text-align: center;
            padding: 20px;
            color: #666;
        }

        /* Ajustes para el menú desplegable en móvil */
        @media (max-width: 768px) {
            .dropdown-menu.show {
                position: fixed !important;
                top: auto !important;
                left: 0 !important;
                right: 0 !important;
                width: 100% !important;
                max-width: 100% !important;
                margin: 0 !important;
                border-radius: 0 !important;
                border-left: none !important;
                border-right: none !important;
                transform: none !important;
                padding: 0.5rem 0 !important;
                box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1) !important;
            }

            .dropdown-menu.show .dropdown-item {
                padding: 0.75rem 1rem !important;
                white-space: normal !important;
                text-align: center !important;
            }
        }

        /* Estilos para la tarjeta de detalles de mascota */
        .pet-details-container {
            padding: 20px;
        }

        .pet-image-wrapper {
            width: 200px;
            height: 200px;
            margin: 0 auto;
            border-radius: 50%;
            overflow: hidden;
            border: 4px solid #F28D9E;
            box-shadow: 0 4px 8px rgba(242, 141, 158, 0.2);
        }

        .pet-detail-image {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .pet-info-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            margin-top: 20px;
        }

        .section-title {
            color: #F28D9E;
            font-size: 1.5rem;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #F28D9E;
        }

        .info-section {
            margin-bottom: 25px;
        }

        .info-item {
            display: flex;
            align-items: center;
            margin-bottom: 15px;
            padding: 10px;
            background: #f8f9fa;
            border-radius: 8px;
            transition: all 0.3s ease;
        }

        .info-item:hover {
            background: #fff;
            box-shadow: 0 2px 8px rgba(242, 141, 158, 0.1);
            transform: translateX(5px);
        }

        .info-icon {
            font-size: 24px;
            color: #F28D9E;
            margin-right: 15px;
        }

        .info-label {
            font-weight: 600;
            color: #333;
            margin-right: 10px;
            min-width: 80px;
        }

        .info-value {
            color: #666;
        }

        .notes-content {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            color: #666;
            line-height: 1.6;
        }

        @media (max-width: 768px) {
            .pet-image-wrapper {
                width: 150px;
                height: 150px;
            }

            .pet-info-card {
                padding: 15px;
            }

            .info-item {
                flex-direction: column;
                align-items: flex-start;
                text-align: left;
            }

            .info-icon {
                margin-bottom: 5px;
            }
        }

        .membership-card {
            border: 1px solid #f28d9e;
            border-radius: 15px;
            transition: all 0.3s ease;
            background: #f28d9e;
            position: relative;
            overflow: hidden;
        }

        .membership-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }

        .membership-card.premium {
            border: 2px solid #F28D9E;
            transform: scale(1.05);
        }

        .membership-card.premium:hover {
            transform: scale(1.05) translateY(-5px);
        }

        .membership-card .card-header {
            background: linear-gradient(45deg, #f28d9e, #f28d9e);
            border-bottom: none;
            padding: 2rem 1rem;
        }

        .membership-card.premium .card-header {
            background: linear-gradient(45deg, #F28D9E, #ff6b81);
            color: white;
        }

        .membership-icon {
            font-size: 3rem;
            color: #F28D9E;
        }

        .membership-card.premium .membership-icon {
            color: white;
        }

        .price {
            margin-top: 1rem;
            font-size: 1.5rem;
            font-weight: bold;
        }

        .price .currency {
            font-size: 1.2rem;
            vertical-align: top;
        }

        .price .amount {
            font-size: 2.5rem;
        }

        .price .period {
            font-size: 1rem;
            color: #6c757d;
        }

        .membership-card.premium .price .period {
            color: rgba(255,255,255,0.8);
        }

        .benefits-list {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .benefits-list li {
            padding: 0.75rem 0;
            border-bottom: 1px solid #f0f0f0;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .benefits-list li:last-child {
            border-bottom: none;
        }

        .benefits-list iconify-icon {
            font-size: 1.2rem;
        }

        .popular-badge {
            position: absolute;
            top: 1rem;
            right: -2rem;
            background: #F28D9E;
            color: white;
            padding: 0.5rem 3rem;
            transform: rotate(45deg);
            font-size: 0.8rem;
            font-weight: bold;
        }

        .membership-card .card-footer {
            background: none;
            border-top: 1px solid #f0f0f0;
            padding: 1.5rem;
        }

        .membership-card .btn {
            padding: 0.75rem 1.5rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        @media (max-width: 768px) {
            .membership-card.premium {
                transform: none;
            }
            
            .membership-card.premium:hover {
                transform: translateY(-5px);
            }
        }

        /* Estilos para el historial de compras tipo celular */
        .purchase-history-scroll {
            max-height: 400px;
            overflow-y: auto;
            /* Scrollbar personalizada */
            scrollbar-width: thin;
            scrollbar-color: #F28D9E #f0f0f0;
        }
        
        .purchase-history-scroll::-webkit-scrollbar {
            width: 6px;
        }
        
        .purchase-history-scroll::-webkit-scrollbar-track {
            background: #f0f0f0;
        }
        
        .purchase-history-scroll::-webkit-scrollbar-thumb {
            background-color: #F28D9E;
            border-radius: 10px;
        }
        
        .purchase-history-scroll thead th {
            position: sticky;
            top: 0;
            background-color: white;
            z-index: 1;
            box-shadow: 0 2px 2px -1px rgba(0, 0, 0, 0.1);
        }

        /* Ajustes para móviles en la tabla de historial */
        @media (max-width: 768px) {
            .purchase-history-scroll table {
                min-width: 600px; /* Asegura que la tabla tenga ancho suficiente para scroll horizontal si es necesario */
            }
            
            .purchase-history-scroll td, 
            .purchase-history-scroll th {
                white-space: nowrap;
                padding: 1rem 0.5rem;
            }

            /* Botones más grandes para tacto */
            .purchase-history-scroll .btn {
                width: 44px;
                height: 44px;
                display: flex;
                align-items: center;
                justify-content: center;
                padding: 0;
            }
        }
    </style>
</head>

<body>
    <div class="preloader-wrapper">
        <div class="preloader"></div>
    </div>

    <script>
    (function() {
        var hidePreloader = function() {
            var preloader = document.querySelector('.preloader-wrapper');
            if (preloader) preloader.style.display = 'none';
        };
        // Ocultar al cargar DOM y como fallback por tiempo
        document.addEventListener('DOMContentLoaded', hidePreloader);
        window.addEventListener('load', hidePreloader);
        setTimeout(hidePreloader, 3000);
    })();
    </script>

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

    <section id="profile" class="my-5">
        <div class="container py-5">
            <div class="row justify-content-center">
                <div class="col-md-6">
                    <!-- Tarjeta de Información Básica -->
                    <div class="bg-white p-5 rounded-4 shadow-sm mb-4">
                        <div class="d-flex flex-column flex-md-row flex-wrap justify-content-between align-items-start align-items-md-center mb-4">
                            <h2 class="display-3 fw-normal mb-3 mb-md-0">Información Básica</h2>
                            <button type="button" class="btn btn-primary rounded-1 w-100 w-md-auto" id="editBasicInfo">
                                <h5 class="text-uppercase m-0">Editar</h5>
                            </button>
                        </div>
                        <div class="row">
                            <div class="col-md-12 mb-4">
                                <div class="profile-image-container">
                                <div class="profile-image-wrapper">
                                        <?php 
                                            $candidate = null;
                                            if (isset($_SESSION['user_profile_image']) && !empty($_SESSION['user_profile_image'])) {
                                                $candidate = 'uploads/profile_images/' . ($_SESSION['user_profile_image'] ?? '');
                                            } elseif (isset($user['profile_image']) && !empty($user['profile_image'])) {
                                                $candidate = 'uploads/profile_images/' . ($user['profile_image'] ?? '');
                                            }
                                            $src_profile = 'images/placeholder.jpg';
                                            if ($candidate) {
                                                $abs = __DIR__ . '/' . $candidate;
                                                if (file_exists($abs)) { $src_profile = $candidate; }
                                            }
                                        ?>
                                        <img id="profileImagePreview" onerror="this.onerror=null; this.src='images/placeholder.jpg'" src="<?php echo htmlspecialchars($src_profile); ?>" alt="Foto de perfil" class="profile-image">
                                        <div class="profile-image-overlay">
                                            <input type="file" id="profileImage" name="profile_image" accept="image/*" style="display: none;">
                                            <div class="profile-image-actions">
                                                <button type="button" class="btn btn-light btn-sm" onclick="document.getElementById('profileImage').click()">
                                                    <iconify-icon icon="mdi:camera"></iconify-icon>
                                                </button>
                                                <button type="button" class="btn btn-light btn-sm" onclick="takePhoto()">
                                                    <iconify-icon icon="mdi:camera-plus"></iconify-icon>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label secondary-font">Nombre Completo</label>
                                <input type="text" class="form-control form-control-lg border-dark-subtle rounded-1" id="fullname" value="<?php echo htmlspecialchars($user['fullname'] ?? $user['name'] ?? ''); ?>" readonly>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label secondary-font">Correo Electrónico</label>
                                <input type="email" class="form-control form-control-lg border-dark-subtle rounded-1" id="email" value="<?php echo htmlspecialchars($user['email']); ?>" readonly>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label secondary-font">Teléfono</label>
                                <input type="tel" 
                                       class="form-control form-control-lg border-dark-subtle rounded-1" 
                                       id="phone" 
                                       value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" 
                                       readonly>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label secondary-font">Dirección</label>
                                <input type="text" 
                                       class="form-control form-control-lg border-dark-subtle rounded-1" 
                                       id="address" 
                                       value="<?php echo htmlspecialchars($user['address'] ?? ''); ?>" 
                                       readonly>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label secondary-font">Edad</label>
                                <input type="number" 
                                       class="form-control form-control-lg border-dark-subtle rounded-1" 
                                       id="age" 
                                       value="<?php echo htmlspecialchars($user['age'] ?? ''); ?>" 
                                       readonly>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label secondary-font">Ciudad</label>
                                <input type="text" 
                                       class="form-control form-control-lg border-dark-subtle rounded-1" 
                                       id="city" 
                                       value="<?php echo htmlspecialchars($user['city'] ?? ''); ?>" 
                                       readonly>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label secondary-font">País</label>
                                <input type="text" 
                                       class="form-control form-control-lg border-dark-subtle rounded-1" 
                                       id="country" 
                                       value="<?php echo htmlspecialchars($user['country'] ?? ''); ?>" 
                                       readonly>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label secondary-font">Fecha de Registro</label>
                                <input type="text" class="form-control form-control-lg border-dark-subtle rounded-1" id="created_at" value="<?php echo htmlspecialchars(date('d/m/Y', strtotime($user['created_at']))); ?>" readonly>
                            </div>
                </div>
            </div>
        </div>

        <div class="col-md-6">
                    <!-- Panel de Ubicación (Tiendas/Veterinarios) -->
                    <div id="locationStatusPanel" class="bg-white p-5 rounded-4 shadow-sm mb-4">
                        <div class="d-flex flex-column flex-md-row flex-wrap justify-content-between align-items-start align-items-md-center mb-4 gap-3">
                        <h2 class="display-6 fw-normal mb-0">Ubicación de Tiendas</h2>
                        <button type="button" class="btn btn-outline-primary w-100 w-md-auto px-4 py-2" id="refreshLocationBtn">
                            <span class="d-flex align-items-center justify-content-center">
                                <iconify-icon icon="mdi:refresh" class="me-2"></iconify-icon>
                                Actualizar ubicación
                            </span>
                        </button>
                    </div>
                        <div class="row">
                            <div class="col-12 mb-3">
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="secondary-font">Permisos</span>
                                    <span id="locationPermissionBadge" class="badge <?php echo (!empty($userLocationData) && (int)($userLocationData['location_enabled'] ?? 0) === 1) ? 'bg-success' : 'bg-secondary'; ?>">
                                        <?php echo (!empty($userLocationData) && (int)($userLocationData['location_enabled'] ?? 0) === 1) ? 'Activo' : 'Desactivado'; ?>
                                    </span>
                                </div>
                            </div>
                            <div class="col-12 mb-3">
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="secondary-font">Última actualización</span>
                                    <span class="text-muted" id="locationLastUpdated">
                                        <?php echo !empty($userLocationData['last_updated']) ? date('d/m/Y H:i', strtotime($userLocationData['last_updated'])) : 'Sin registro'; ?>
                                    </span>
                                </div>
                            </div>
                            <div class="col-12">
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="secondary-font">Coordenadas</span>
                                    <span class="text-muted" id="locationCoordinates">
                                        <?php 
                                        $lat = isset($userLocationData['latitude']) ? (float)$userLocationData['latitude'] : 0;
                                        $lon = isset($userLocationData['longitude']) ? (float)$userLocationData['longitude'] : 0;
                                        echo ($lat !== 0 || $lon !== 0) ? (number_format($lat, 6) . ', ' . number_format($lon, 6)) : 'No disponibles';
                                        ?>
                                    </span>
                                </div>
                            </div>
                            <div class="col-12">
                                <div id="miniLocationMap" style="height: 200px; border-radius: 8px; margin-top: 8px;"></div>
                            </div>
                        </div>
                    </div>
                    <!-- Tarjeta de Mis Mascotas -->
                    <div class="bg-white p-5 rounded-4 shadow-sm mb-4">
                        <div class="d-flex flex-column flex-md-row flex-wrap justify-content-between align-items-start align-items-md-center mb-4 gap-3">
                            <h2 class="display-6 fw-normal mb-3 mb-md-0">Mis Mascotas</h2>
                            <button class="btn btn-primary rounded-1 w-100 w-md-auto d-flex align-items-center justify-content-center gap-2" data-bs-toggle="modal" data-bs-target="#addPetModal" style="min-height: 44px;">
                                <iconify-icon icon="mdi:plus" class="fs-4"></iconify-icon>
                                <span class="text-uppercase fw-bold">Agregar Mascota</span>
                            </button>
                        </div>
                        <div id="petsList" class="row">
                            <?php if (!empty($pets)): ?>
                                <?php foreach ($pets as $pet): ?>
                                    <div class="col-md-6 mb-4" id="pet-<?php echo $pet['id']; ?>">
                                        <div class="card h-100 pet-card">
                                            <?php
                                            $image_path = 'images/default-pet.jpg';
                                            if (!empty($pet['photo'])) {
                                                $full_path = 'uploads/pet_images/' . $pet['photo'];
                                                if (file_exists($full_path)) {
                                                    $image_path = $full_path;
                                                }
                                            }
                                            ?>
                                            <img src="<?php echo $image_path; ?>" 
                                                 class="pet-card-image"
                                                 alt="<?php echo htmlspecialchars($pet['name']); ?>">
                                            <div class="pet-actions">
                                                <button class="btn btn-danger btn-sm" 
                                                        onclick="deletePet(<?php echo $pet['id']; ?>)"
                                                        title="Eliminar mascota">
                                                    <iconify-icon icon="mdi:trash-can" style="font-size: 20px;"></iconify-icon>
                                                </button>
                                                <button class="btn btn-info btn-sm" 
                                                        onclick="viewPetDetails(<?php echo $pet['id']; ?>)"
                                                        title="Ver detalles">
                                                    <iconify-icon icon="mdi:eye" style="font-size: 20px; color: white;"></iconify-icon>
                                                </button>
                                                <button class="btn btn-secondary btn-sm" 
                                                        onclick="viewMedicalHistory(<?php echo $pet['id']; ?>)"
                                                        title="Ver historial médico">
                                                    <iconify-icon icon="mdi:medical-bag" style="font-size: 20px;"></iconify-icon>
                                                </button>
                        </div>
                                            <div class="card-body">
                                                <h5 class="card-title"><?php echo htmlspecialchars($pet['name']); ?></h5>
                                                <p class="card-text">
                                                    <strong>Tipo:</strong> <?php echo htmlspecialchars(ucfirst($pet['type'])); ?><br>
                                                    <strong>Raza:</strong> <?php echo htmlspecialchars($pet['breed']); ?>
                                                </p>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="col-12 text-center">
                                    <p class="text-muted">No tienes mascotas registradas aún.</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="col-md-6">
                    <!-- Tarjeta de Membresías -->
                    <div class="bg-white p-5 rounded-4 shadow-sm mb-4">
                        <div class="d-flex flex-column flex-md-row flex-wrap justify-content-between align-items-start align-items-md-center mb-4 gap-3">
                            <h2 class="display-6 fw-normal mb-3 mb-md-0">Membresías</h2>
                            <button class="btn btn-primary rounded-1 w-100 w-md-auto d-flex align-items-center justify-content-center gap-2" data-bs-toggle="modal" data-bs-target="#addMembershipModal" style="min-height: 44px;">
                                <iconify-icon icon="mdi:crown" class="fs-4"></iconify-icon>
                                <span class="text-uppercase fw-bold">Adquirir Membresía</span>
                            </button>
                        </div>
                        <div class="row">
                            <div class="col-12">
                                <div class="membership-status p-4 bg-light rounded-3 text-center">
                                    <h4 class="mb-3">Estado de Membresía</h4>
                                    <?php if ($activeMembership): ?>
                                        <div class="active-membership">
                                            <div class="membership-card mb-4">
                                                <div class="card-logo">
                                                    <iconify-icon icon="mdi:crown"></iconify-icon>
                                                </div>
                                                <h3 class="card-title"><?php echo htmlspecialchars($activeMembership['name']); ?></h3>
                                                <div class="membership-price">
                                                    $<?php echo number_format($activeMembership['price'], 2); ?>/mes
                                                </div>
                                                <div class="membership-dates mt-3">
                                                    <p class="mb-1">
                                                        <strong>Inicio:</strong> 
                                                        <?php echo date('d/m/Y', strtotime($activeMembership['start_date'])); ?>
                                                    </p>
                                                    <p class="mb-1">
                                                        <strong>Vencimiento:</strong> 
                                                        <?php echo date('d/m/Y', strtotime($activeMembership['end_date'])); ?>
                                                    </p>
                                                </div>
                                                <div class="membership-benefits mt-3">
                                                    <?php 
                                                    $benefits = json_decode($activeMembership['benefits'], true);
                                                    if (is_array($benefits)): ?>
                                                        <ul class="list-unstyled">
                                                            <?php foreach ($benefits as $benefit): ?>
                                                                <li>
                                                                    <iconify-icon icon="mdi:check-circle" class="text-success"></iconify-icon>
                                                                    <?php echo htmlspecialchars($benefit); ?>
                                                                </li>
                                                            <?php endforeach; ?>
                                                        </ul>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    <?php else: ?>
                                        <p class="mb-2">No tienes una membresía activa</p>
                                        <p class="text-muted">Adquiere una membresía para obtener beneficios exclusivos</p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-6">
                    <!-- Tarjeta de Historial de Compras -->
                    <div class="bg-white p-5 rounded-4 shadow-sm mb-4">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <h2 class="display-6 fw-normal">Historial de Compras</h2>
                        </div>
                        <div class="table-responsive purchase-history-scroll">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Fecha</th>
                                        <th>Total</th>
                                        <th>Estado</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($orders)): ?>
                                        <?php foreach ($orders as $order): ?>
                                            <tr>
                                                <td>#<?php echo $order['id']; ?></td>
                                                <td><?php echo date('d/m/Y', strtotime($order['created_at'])); ?></td>
                                                <td>$<?php echo number_format($order['total_amount'], 2); ?></td>
                                                <td>
                                                    <?php
                                                    $statusClass = '';
                                                    switch($order['status']) {
                                                        case 'pending':
                                                            $statusClass = 'bg-warning text-dark';
                                                            $statusText = 'Pendiente';
                                                            break;
                                                        case 'paid':
                                                            $statusClass = 'bg-success text-white';
                                                            $statusText = 'Pagado';
                                                            break;
                                                        case 'cancelled':
                                                            $statusClass = 'bg-danger text-white';
                                                            $statusText = 'Cancelado';
                                                            break;
                                                        default:
                                                            $statusClass = 'bg-secondary text-white';
                                                            $statusText = ucfirst($order['status']);
                                                    }
                                                    ?>
                                                    <span class="badge rounded-pill px-3 py-2 <?php echo $statusClass; ?>">
                                                        <?php echo $statusText; ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <button class="btn btn-sm btn-primary" onclick="viewOrderDetails(<?php echo $order['id']; ?>)">
                                                        <iconify-icon icon="mdi:eye" style="font-size: 20px;"></iconify-icon>
                                                    </button>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="5" class="text-center">No hay compras registradas</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Modal para Agregar Mascota -->
    <div class="modal fade" id="addPetModal" tabindex="-1" aria-labelledby="addPetModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header" style="background-color: #F28D9E; color: white;">
                    <h5 class="modal-title" id="addPetModalLabel">
                        <iconify-icon icon="mdi:paw" class="me-2"></iconify-icon>
                        Agregar Nueva Mascota
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="addPetForm" enctype="multipart/form-data" class="needs-validation" novalidate>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-4">
                                    <label for="pet_name" class="form-label fw-bold">Nombre de la Mascota</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><iconify-icon icon="mdi:paw"></iconify-icon></span>
                                        <input type="text" class="form-control" id="pet_name" name="pet_name" required>
                                    </div>
                                </div>
                                <div class="mb-4">
                                    <label for="pet_type" class="form-label fw-bold">Tipo de Mascota</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><iconify-icon icon="mdi:pet"></iconify-icon></span>
                                        <select class="form-select" id="pet_type" name="pet_type" required>
                                            <option value="">Seleccione un tipo</option>
                                            <option value="perro">Perro</option>
                                            <option value="gato">Gato</option>
                                            <option value="otro">Otro</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="mb-4">
                                    <label for="pet_breed" class="form-label fw-bold">Raza</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><iconify-icon icon="mdi:tag"></iconify-icon></span>
                                        <input type="text" class="form-control" id="pet_breed" name="pet_breed" required>
                                    </div>
                                </div>
                                <div class="mb-4">
                                    <label for="pet_birthdate" class="form-label fw-bold">Fecha de Nacimiento</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><iconify-icon icon="mdi:calendar"></iconify-icon></span>
                                        <input type="date" class="form-control" id="pet_birthdate" name="pet_birthdate" required>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-4">
                                    <label for="pet_gender" class="form-label fw-bold">Género</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><iconify-icon icon="mdi:gender-male-female"></iconify-icon></span>
                                        <select class="form-select" id="pet_gender" name="pet_gender" required>
                                            <option value="">Seleccione un género</option>
                                            <option value="macho">Macho</option>
                                            <option value="hembra">Hembra</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="mb-4">
                                    <label for="pet_weight" class="form-label fw-bold">Peso (kg)</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><iconify-icon icon="mdi:weight"></iconify-icon></span>
                                        <input type="number" class="form-control" id="pet_weight" name="pet_weight" min="0" step="0.1" required>
                                    </div>
                                </div>
                                <div class="mb-4">
                                    <label for="pet_size" class="form-label fw-bold">Tamaño</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><iconify-icon icon="mdi:ruler"></iconify-icon></span>
                                        <select class="form-select" id="pet_size" name="pet_size" required>
                                            <option value="">Seleccione un tamaño</option>
                                            <option value="pequeño">Pequeño</option>
                                            <option value="mediano">Mediano</option>
                                            <option value="grande">Grande</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="mb-4">
                                    <label for="pet_age" class="form-label fw-bold">Edad (años)</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><iconify-icon icon="mdi:clock"></iconify-icon></span>
                                        <input type="number" class="form-control" id="pet_age" name="pet_age" min="0" step="0.1" required>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-12">
                                <div class="mb-4">
                                    <label for="pet_photo" class="form-label fw-bold">Foto de la Mascota</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><iconify-icon icon="mdi:camera"></iconify-icon></span>
                                        <input type="file" class="form-control" id="pet_photo" name="pet_photo" accept="image/*">
                                    </div>
                                    <div class="form-text">Formatos permitidos: JPG, PNG, GIF. Tamaño máximo: 5MB</div>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">
                        <iconify-icon icon="mdi:close" class="me-2"></iconify-icon>
                        Cancelar
                    </button>
                    <button type="button" class="btn" style="background-color: #F28D9E; color: white;" id="savePet">
                        <iconify-icon icon="mdi:content-save" class="me-2"></iconify-icon>
                        Guardar Mascota
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal para Adquirir Membresía -->
    <div class="modal fade" id="addMembershipModal" tabindex="-1" aria-labelledby="addMembershipModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addMembershipModalLabel">Adquirir Membresía</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row justify-content-center">
                        <div class="col-12">
                    <div class="row justify-content-center">
                        <?php foreach ($memberships as $membership): ?>
                                    <div class="col-md-6 mb-4">
                                <div class="membership-card <?php echo $membership['is_featured'] ? 'featured' : ''; ?>">
                                    <div class="card-logo">
                                        <iconify-icon icon="mdi:paw"></iconify-icon>
                                    </div>
                                    <div class="chip"></div>
                                    <h3 class="card-title"><?php echo htmlspecialchars($membership['name']); ?></h3>
                                    <div class="card-number">**** **** **** <?php echo sprintf('%04d', $membership['id']); ?></div>
                                    <div class="membership-price">
                                        $<?php echo number_format($membership['price'], 2); ?>/mes
                                    </div>
                                    <div class="membership-benefits">
                                        <?php 
                                        $benefits = json_decode($membership['benefits'], true);
                                        if (is_array($benefits)): ?>
                                            <ul class="list-unstyled">
                                                <?php foreach ($benefits as $benefit): ?>
                                                    <li><?php echo htmlspecialchars($benefit); ?></li>
                                                <?php endforeach; ?>
                                            </ul>
                                        <?php endif; ?>
                                    </div>
                                    <div class="card-footer">
                                        <span>MEMBER SINCE <?php echo date('m/y'); ?></span>
                                        <span>VALID THRU 12/25</span>
                                    </div>
                                    <div class="membership-actions d-flex justify-content-between mt-3">
                                        <button class="btn btn-outline-light rounded-pill w-100" 
                                                onclick="showMembershipDetails(<?php echo $membership['id']; ?>)">
                                            <i class="fas fa-info-circle me-2"></i>Detalles
                                        </button>
                                    </div>
                                    <?php if ($membership['is_featured']): ?>
                                        <div class="featured-badge position-absolute top-0 start-50 translate-middle">
                                            <span class="badge bg-white text-primary">Plan Recomendado</span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal para Detalles de Membresía -->
    <div class="modal fade" id="membershipDetailsModal" tabindex="-1" aria-labelledby="membershipDetailsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header" style="background-color: #F28D9E; color: white;">
                    <h5 class="modal-title" id="membershipDetailsModalLabel">
                        <iconify-icon icon="mdi:crown" class="me-2"></iconify-icon>
                        Detalles de la Membresía
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-4 text-center">
                            <div class="membership-icon mb-4">
                                <iconify-icon icon="mdi:crown" style="font-size: 80px; color: #F28D9E;"></iconify-icon>
                            </div>
                            <h3 id="membershipName" class="mb-3" style="color: #F28D9E; font-weight: 600;"></h3>
                            <div class="membership-price mb-4">
                                <h2 id="membershipPrice" style="color: #F28D9E; font-weight: 700;"></h2>
                                <p class="text-muted">por mes</p>
                            </div>
                        </div>
                        <div class="col-md-8">
                            <div class="membership-description mb-4">
                                <h5 class="mb-3" style="color: #F28D9E; font-weight: 600;">Descripción</h5>
                                <p id="membershipDescription" class="text-muted"></p>
                            </div>
                            <div class="membership-benefits mb-4">
                                <h5 class="mb-3" style="color: #F28D9E; font-weight: 600;">Beneficios</h5>
                                <ul id="membershipBenefits" class="list-unstyled">
                                    <!-- Los beneficios se cargarán dinámicamente -->
                                </ul>
                            </div>
                            <div class="membership-duration mb-4">
                                <h5 class="mb-3" style="color: #F28D9E; font-weight: 600;">Duración</h5>
                                <p id="membershipDuration" class="text-muted"></p>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">
                        <iconify-icon icon="mdi:close" class="me-2"></iconify-icon>
                        Cerrar
                    </button>
                    <button type="button" class="btn" style="background-color: #F28D9E; color: white;" id="selectMembershipBtn">
                        <iconify-icon icon="mdi:check" class="me-2"></iconify-icon>
                        Seleccionar Plan
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal para editar tarjeta -->
    <div class="modal fade" id="editCardModal" tabindex="-1" aria-labelledby="editCardModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editCardModalLabel">Editar Tarjeta</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="editCardForm">
                        <input type="hidden" id="cardId" name="cardId">
                        <div class="mb-3">
                            <label for="cardNumber" class="form-label">Número de Tarjeta</label>
                            <input type="text" class="form-control" id="cardNumber" name="cardNumber" required>
                        </div>
                        <div class="mb-3">
                            <label for="cardName" class="form-label">Nombre en la Tarjeta</label>
                            <input type="text" class="form-control" id="cardName" name="cardName" required>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="expiryDate" class="form-label">Fecha de Expiración</label>
                                <input type="text" class="form-control" id="expiryDate" name="expiryDate" placeholder="MM/AA" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="cvv" class="form-label">CVV</label>
                                <input type="text" class="form-control" id="cvv" name="cvv" required>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-primary" onclick="saveCardEdit()">Guardar Cambios</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal para ver detalles de mascota -->
    <div class="modal fade" id="viewPetModal" tabindex="-1" aria-labelledby="viewPetModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="viewPetModalLabel">Detalles de la Mascota</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="petDetails">
                        <!-- Los detalles de la mascota se cargarán aquí dinámicamente -->
                    </div>
                </div>
                <div hidden class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                    <button type="button" class="btn btn-primary" onclick="editPet()">Editar Mascota</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal para editar mascota -->
    <div class="modal fade" id="editPetModal" tabindex="-1" aria-labelledby="editPetModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editPetModalLabel">Editar Mascota</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="editPetForm">
                        <input type="hidden" id="petId" name="petId">
                        <div class="mb-3">
                            <label for="petName" class="form-label">Nombre de la Mascota</label>
                            <input type="text" class="form-control" id="petName" name="petName" required>
                        </div>
                        <div class="mb-3">
                            <label for="petType" class="form-label">Tipo de Mascota</label>
                            <select class="form-select" id="petType" name="petType" required>
                                <option value="perro">Perro</option>
                                <option value="gato">Gato</option>
                                <option value="ave">Ave</option>
                                <option value="otro">Otro</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="petBreed" class="form-label">Raza</label>
                            <input type="text" class="form-control" id="petBreed" name="petBreed" required>
                        </div>
                        <div class="mb-3">
                            <label for="petAge" class="form-label">Edad</label>
                            <input type="number" class="form-control" id="petAge" name="petAge" required>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-primary" onclick="savePetEdit()">Guardar Cambios</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal para Editar Información Básica -->
    <div class="modal fade" id="editBasicInfoModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header" style="background-color: #F28D9E; color: white;">
                    <h5 class="modal-title">
                        <iconify-icon icon="mdi:account-edit" class="me-2"></iconify-icon>
                        Editar Información Básica
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="editBasicInfoForm">
                        <div class="mb-3">
                            <label for="modalFullname" class="form-label">Nombre Completo</label>
                            <input type="text" class="form-control" id="modalFullname" readonly>
                        </div>
                        <div class="mb-3">
                            <label for="modalEmail" class="form-label">Correo Electrónico</label>
                            <input type="email" class="form-control" id="modalEmail" readonly>
                        </div>
                        <div class="mb-3">
                            <label for="modalPhone" class="form-label">Teléfono</label>
                            <input type="tel" class="form-control" id="modalPhone">
                        </div>
                        <div class="mb-3">
                            <label for="modalAddress" class="form-label">Dirección</label>
                            <input type="text" class="form-control" id="modalAddress">
                        </div>
                        <div class="mb-3">
                            <label for="modalAge" class="form-label">Edad</label>
                            <input type="number" class="form-control" id="modalAge" min="0" max="120">
                        </div>
                        <div class="mb-3">
                            <label for="modalCity" class="form-label">Ciudad</label>
                            <input type="text" class="form-control" id="modalCity">
                        </div>
                        <div class="mb-3">
                            <label for="modalCountry" class="form-label">País</label>
                            <input type="text" class="form-control" id="modalCountry">
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-primary" id="saveBasicInfo" style="background-color: #F28D9E; border-color: #F28D9E;">
                        <iconify-icon icon="mdi:content-save" class="me-2"></iconify-icon>
                        Guardar Cambios
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal para Editar Información Adicional -->
    <div class="modal fade" id="editAdditionalInfoModal" tabindex="-1" aria-labelledby="editAdditionalInfoModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editAdditionalInfoModalLabel">Editar Información Adicional</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="additionalInfoForm">
                        <div class="mb-3">
                            <label for="age" class="form-label secondary-font">Edad</label>
                            <input type="number" 
                                   class="form-control form-control-lg border-dark-subtle rounded-1" 
                                   id="age" 
                                   name="age" 
                                   value="<?php echo htmlspecialchars($user['age'] ?? ''); ?>"
                                   min="0"
                                   max="120">
                        </div>
                        <div class="mb-3">
                            <label for="city" class="form-label secondary-font">Ciudad</label>
                            <input type="text" 
                                   class="form-control form-control-lg border-dark-subtle rounded-1" 
                                   id="city" 
                                   name="city" 
                                   value="<?php echo htmlspecialchars($user['city'] ?? ''); ?>">
                        </div>
                        <div class="mb-3">
                            <label for="country" class="form-label secondary-font">País</label>
                            <input type="text" 
                                   class="form-control form-control-lg border-dark-subtle rounded-1" 
                                   id="country" 
                                   name="country" 
                                   value="<?php echo htmlspecialchars($user['country'] ?? ''); ?>">
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-dark rounded-1" data-bs-dismiss="modal">
                        <h5 class="text-uppercase m-0">Cancelar</h5>
                    </button>
                    <button type="button" class="btn btn-primary rounded-1" id="saveAdditionalInfo">
                        <h5 class="text-uppercase m-0">Guardar Cambios</h5>
                    </button>
                </div>
            </div>
        </div>
    </div>


    <!-- Modal para historial médico -->
    <div class="modal fade" id="medicalHistoryModal" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header" style="background-color: #F28D9E; color: white;">
                    <h5 class="modal-title">
                        <iconify-icon icon="mdi:file-medical" class="me-2"></iconify-icon>
                        <span id="medicalHistoryTitle">Historial Médico</span>
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="table-responsive purchase-history-scroll">
                        <table class="table table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th>Fecha</th>
                                    <th>Veterinario</th>
                                    <th>Diagnóstico</th>
                                    <th>Tratamiento</th>
                                    <th>Estado</th>
                                </tr>
                            </thead>
                            <tbody id="medicalHistoryBody">
                                <!-- El contenido se cargará dinámicamente -->
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal de Checkout -->
    <div class="modal fade" id="checkoutModal" tabindex="-1" aria-labelledby="checkoutModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title" id="checkoutModalLabel">
                        <i class="fas fa-credit-card me-2"></i>
                        Proceso de Pago
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <!-- Información del Cliente -->
                        <div class="col-md-6">
                            <div class="card mb-4 border-0 shadow-sm">
                                <div class="card-header bg-light">
                                    <h6 class="mb-0">
                                        <i class="fas fa-user me-2 text-primary"></i>
                                        Información del Cliente
                                    </h6>
                                </div>
                                <div class="card-body">
                                    <div class="mb-3">
                                        <label class="form-label text-muted">Nombre Completo</label>
                                        <p class="form-control-static fw-bold"><?php echo htmlspecialchars($user['name']); ?></p>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label text-muted">Correo Electrónico</label>
                                        <p class="form-control-static fw-bold"><?php echo htmlspecialchars($user['email']); ?></p>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label text-muted">Teléfono</label>
                                        <p class="form-control-static fw-bold"><?php echo htmlspecialchars($user['phone'] ?? 'No especificado'); ?></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <!-- Información de Pago -->
                        <div class="col-md-6">
                            <div class="card border-0 shadow-sm">
                                <div class="card-header bg-light">
                                    <h6 class="mb-0">
                                        <i class="fas fa-credit-card me-2 text-primary"></i>
                                        Información de Pago
                                    </h6>
                                </div>
                                <div class="card-body">
                                    <form id="paymentForm">
                                        <div class="mb-3">
                                            <label for="cardNumber" class="form-label">Número de Tarjeta</label>
                                            <div class="input-group">
                                                <span class="input-group-text"><i class="fas fa-credit-card"></i></span>
                                                <input type="text" class="form-control" id="cardNumber" placeholder="1234 5678 9012 3456" required>
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="col-md-6 mb-3">
                                                <label for="expiryDate" class="form-label">Fecha de Vencimiento</label>
                                                <div class="input-group">
                                                    <span class="input-group-text"><i class="fas fa-calendar"></i></span>
                                                    <input type="text" class="form-control" id="expiryDate" placeholder="MM/AA" required>
                                                </div>
                                            </div>
                                            <div class="col-md-6 mb-3">
                                                <label for="cvv" class="form-label">CVV</label>
                                                <div class="input-group">
                                                    <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                                    <input type="text" class="form-control" id="cvv" placeholder="123" required>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="mb-3">
                                            <label for="cardName" class="form-label">Nombre en la Tarjeta</label>
                                            <div class="input-group">
                                                <span class="input-group-text"><i class="fas fa-user"></i></span>
                                                <input type="text" class="form-control" id="cardName" placeholder="Nombre como aparece en la tarjeta" required>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- Resumen del Pago -->
                    <div class="card mt-4 border-0 shadow-sm">
                        <div class="card-header bg-light">
                            <h6 class="mb-0">
                                <i class="fas fa-receipt me-2 text-primary"></i>
                                Resumen del Pago
                            </h6>
                        </div>
                        <div class="card-body">
                            <div id="checkoutItems" class="mb-3">
                                <!-- Los items del carrito se cargarán aquí -->
                            </div>
                            <div class="d-flex justify-content-between align-items-center mt-3 p-3 bg-light rounded">
                                <h5 class="mb-0">Total a Pagar:</h5>
                                <h4 class="mb-0 text-primary" id="checkoutTotal">$0.00</h4>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times me-2"></i>Cancelar
                    </button>
                    <button type="button" class="btn btn-primary" id="processPayment">
                        <i class="fas fa-lock me-2"></i>Procesar Pago
                    </button>
                </div>
            </div>
        </div>
    </div>
    

    <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/swiper@9/swiper-bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.iconify.design/iconify-icon/1.0.7/iconify-icon.min.js"></script>
    <script src="https://webrtc.github.io/adapter/adapter-latest.js"></script>
    <script>
        // Variables globales para video llamada
        let localStream = null;
        let peerConnection = null;
        let selectedVeterinarian = null;
        
        // Elementos del DOM gestionados por initializeElements()


        // Función para verificar membresía activa
        async function checkActiveMembership() {
            try {
                const response = await fetch('check_membership.php');
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                const data = await response.json();
                
                if (!data.success) {
                    throw new Error(data.error || 'Error al verificar la membresía');
                }

                if (!data.hasActiveMembership) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Membresía Requerida',
                        text: 'Necesitas una membresía activa para realizar video llamadas',
                        showCancelButton: true,
                        confirmButtonText: 'Ver Membresías',
                        cancelButtonText: 'Cancelar'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            const membershipModal = new bootstrap.Modal(document.getElementById('addMembershipModal'));
                            membershipModal.show();
                        }
                    });
                    return false;
                }

                return true;
            } catch (error) {
                console.error('Error al verificar membresía:', error);
                throw error;
            }
        }

        // Seleccionar veterinario
        async function selectVeterinarian(vet) {
            try {
                const hasActiveMembership = await checkActiveMembership();
                if (!hasActiveMembership) {
                    return;
                }

                const veterinarianPanel = document.getElementById('veterinarianPanel');
                const videoCallScreen = document.getElementById('videoCallScreen');
                
                if (!veterinarianPanel || !videoCallScreen) {
                    console.error('Elementos necesarios no encontrados');
                    return;
                }

                selectedVeterinarian = vet;
                veterinarianPanel.style.display = 'none';
                videoCallScreen.style.display = 'block';
                
                await initializeVideoCall();
            } catch (error) {
                console.error('Error al seleccionar veterinario:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Error al seleccionar el veterinario'
                });
            }
        }

        // Inicializar video llamada
        async function initializeVideoCall() {
            try {
                const localVideo = document.getElementById('localVideo');
                if (!localVideo) {
                    throw new Error('Elemento localVideo no encontrado');
                }

                const stream = await navigator.mediaDevices.getUserMedia({
                    video: true,
                    audio: true
                });

                localVideo.srcObject = stream;
                localVideo.play().catch(error => {
                    console.error('Error al reproducir video local:', error);
                });

                // Aquí iría la lógica para establecer la conexión WebRTC
                // con el veterinario seleccionado
                return stream;
            } catch (error) {
                console.error('Error al acceder a la cámara/micrófono:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Error al acceder a la cámara o micrófono. Por favor, verifica los permisos de tu navegador.'
                });
                throw error;
            }
        }

        // Función para iniciar video llamada
        async function startVideoCall(veterinarianId) {
            // Verificar si el navegador soporta WebRTC
            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Tu navegador no soporta video llamadas. Por favor, usa un navegador moderno como Chrome, Firefox o Edge.'
                });
                return;
            }

            // Mostrar diálogo de confirmación
            Swal.fire({
                title: 'Iniciar Video Llamada',
                text: '¿Deseas iniciar una video llamada con el veterinario?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Sí, iniciar',
                cancelButtonText: 'Cancelar',
                allowOutsideClick: false
            }).then((result) => {
                if (result.isConfirmed) {
                    // Verificar permisos de cámara y micrófono
                    navigator.mediaDevices.getUserMedia({ video: true, audio: true })
                        .then(stream => {
                            // Detener el stream inmediatamente ya que solo queremos verificar los permisos
                            stream.getTracks().forEach(track => track.stop());
                            
                            // Redirigir a la página de video llamada
                            window.location.href = `video_call.php?vet_id=${veterinarianId}`;
                        })
                        .catch(error => {
                            console.error('Error al acceder a la cámara/micrófono:', error);
                            Swal.fire({
                                icon: 'error',
                                title: 'Error de Permisos',
                                text: 'Por favor, permite el acceso a la cámara y micrófono para realizar video llamadas.',
                                confirmButtonText: 'Entendido'
                            });
                        });
                }
            });
        }
    </script>

    <?php include 'includes/chat_bubble.php'; ?>
    <?php include 'includes/cart_shared.php'; ?>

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

    <!-- Burbuja de video llamada eliminada -->

    <!-- Panel de selección de veterinarios mejorado -->
    <div class="veterinarian-panel" id="veterinarianPanel">
        <div class="veterinarian-content">
            <div class="veterinarian-header">
                <h3>
                    <i class="fas fa-user-md"></i>
                    Selecciona un Veterinario Disponible
                </h3>
                <button class="close-btn" onclick="closeVeterinarianPanel()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="veterinarian-body">
                <div class="veterinarian-list" id="veterinarianList">
                    <!-- Los veterinarios se cargarán dinámicamente aquí -->
                </div>
            </div>
        </div>
    </div>

    <!-- Pantalla de video llamada -->
    <div class="video-call-screen" id="videoCallScreen">
        <div class="video-container">
            <video id="remoteVideo" class="remote-video" autoplay playsinline></video>
            <video id="localVideo" class="local-video" autoplay playsinline muted></video>
            <div class="call-controls">
                <button class="call-control-btn" id="toggleMic">
                    <i class="fas fa-microphone"></i>
                </button>
                <button class="call-control-btn" id="toggleCamera">
                    <i class="fas fa-video"></i>
                </button>
                <button class="call-control-btn end-call" id="endCall">
                    <i class="fas fa-phone-slash"></i>
                </button>
            </div>
        </div>
    </div>

    <!-- Reemplazar el kit de Font Awesome por la versión CDN -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="https://webrtc.github.io/adapter/adapter-latest.js"></script>


    <!-- Panel eliminado - Se usa solo veterinarianPanel -->

    <script>

        // Función para cerrar el panel de veterinarios con animación
        function closeVeterinarianPanel() {
            const veterinarianPanel = document.getElementById('veterinarianPanel');
            if (veterinarianPanel) {
                veterinarianPanel.classList.remove('show');
                setTimeout(() => {
                    veterinarianPanel.style.display = 'none';
                }, 300);
            }
        }
    </script>


    <script>
    // Función para el botón de tomar foto (simula clic en input file)
    function takePhoto() {
        document.getElementById('profileImage').click();
    }

    document.addEventListener('DOMContentLoaded', function() {
        const profileImage = document.getElementById('profileImage');
        const profileImagePreview = document.getElementById('profileImagePreview');

        profileImage.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                // Validar el tipo de archivo
                const allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
                if (!allowedTypes.includes(file.type)) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Solo se permiten imágenes JPG, PNG o GIF'
                    });
                    return;
                }

                // Validar el tamaño (máximo 5MB)
                if (file.size > 5 * 1024 * 1024) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'La imagen no debe superar los 5MB'
                    });
                    return;
                }

                // Crear FormData y enviar la imagen
                const formData = new FormData();
                formData.append('profile_image', file);

                fetch('update_profile_image.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => {
                    if (!response.ok) {
                        return response.json().then(err => Promise.reject(err));
                    }
                    return response.json();
                })
                .then(data => {
                    if (data.success) {
                        Swal.fire({
                            icon: 'success',
                            title: '¡Éxito!',
                            text: 'La imagen de perfil se ha actualizado correctamente'
                        });
                        // Actualizar la imagen mostrada
                        document.querySelector('.profile-image').src = data.image_path + '?t=' + new Date().getTime();
                    } else {
                        throw new Error(data.message || 'Error al actualizar la imagen');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: error.message || 'Ha ocurrido un error al actualizar la imagen de perfil'
                    });
                });
            }
        });
    });
    </script>

    <script>
        // Variable global para almacenar la membresía seleccionada
        let selectedMembership = null;

        // Función para mostrar los detalles de la membresía
        function showMembershipDetails(membershipId) {
            fetch('get_membership_details.php?id=' + membershipId)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const membership = data.membership;
                        // Asegurarse de que benefits sea un array válido
                        let benefits = [];
                        try {
                            benefits = typeof membership.benefits === 'string' ? 
                                JSON.parse(membership.benefits) : 
                                (Array.isArray(membership.benefits) ? membership.benefits : []);
                        } catch (e) {
                            console.error('Error al parsear beneficios:', e);
                            benefits = [];
                        }

                        Swal.fire({
                            title: `<h3 class="text-primary fw-bold mb-0">${membership.name}</h3>`,
                            html: `
                                <div class="text-start p-3">
                                    <div class="mb-4">
                                        <h5 class="text-primary mb-3 border-bottom pb-2">
                                            <i class="fas fa-star me-2" style="color: #F28D9E;"></i>Detalles del Plan
                                        </h5>
                                        <div class="d-flex justify-content-between align-items-center mb-3 bg-light p-3 rounded shadow-sm">
                                            <span class="fw-bold text-dark">Precio Mensual:</span>
                                            <span class="h4 mb-0" style="color: #F28D9E; font-weight: 700;">$${membership.price}</span>
                                        </div>
                                        <div class="d-flex justify-content-between align-items-center mb-3 bg-light p-3 rounded shadow-sm">
                                            <span class="fw-bold text-dark">Duración:</span>
                                            <span class="badge" style="background-color: #F28D9E; color: white; padding: 8px 12px;">${membership.duration_days} días</span>
                                        </div>
                                        <div class="mb-3">
                                            <h6 class="fw-bold mb-2" style="color: #F28D9E;">
                                                <i class="fas fa-info-circle me-2"></i>Descripción Completa:
                                            </h6>
                                            <div class="p-3 bg-light rounded shadow-sm">
                                                ${membership.description || 'Sin descripción disponible'}
                                            </div>
                                        </div>
                                        <div class="d-flex justify-content-between align-items-center mb-3 bg-light p-3 rounded shadow-sm">
                                            <span class="fw-bold text-dark">Estado:</span>
                                            <span class="badge p-2" style="background-color: ${membership.status === 'active' ? '#28a745' : '#ffc107'}; color: white;">
                                                ${membership.status === 'active' ? 'Disponible' : 'No disponible'}
                                            </span>
                                        </div>
                                    </div>

                                    <div class="mb-4">
                                        <h5 class="text-primary mb-3 border-bottom pb-2">
                                            <i class="fas fa-gift me-2" style="color: #F28D9E;"></i>Beneficios Incluidos
                                        </h5>
                                        <div class="p-3 bg-light rounded shadow-sm">
                                            <ul class="list-unstyled mb-0">
                                                ${benefits.map(benefit => `
                                                    <li class="mb-2 p-2 bg-white rounded">
                                                        <i class="fas fa-check-circle me-2" style="color: #28a745;"></i>
                                                        ${benefit}
                                                    </li>
                                                `).join('')}
                                            </ul>
                                        </div>
                                    </div>

                                    <div class="mb-4">
                                        <h5 class="text-primary mb-3 border-bottom pb-2">
                                            <i class="fas fa-list me-2" style="color: #F28D9E;"></i>Características del Plan
                                        </h5>
                                        <div class="p-3 bg-light rounded shadow-sm">
                                            <ul class="list-unstyled mb-0">
                                                <li class="mb-2 p-2 bg-white rounded">
                                                    <i class="fas fa-calendar-alt me-2" style="color: #F28D9E;"></i>
                                                    <span class="fw-bold text-dark">Fecha de Creación:</span>
                                                    ${new Date(membership.created_at).toLocaleDateString()}
                                                </li>
                                                <li class="mb-2 p-2 bg-white rounded">
                                                    <i class="fas fa-clock me-2" style="color: #F28D9E;"></i>
                                                    <span class="fw-bold text-dark">Última Actualización:</span>
                                                    ${new Date(membership.updated_at).toLocaleDateString()}
                                                </li>
                                                <li class="mb-2 p-2 bg-white rounded">
                                                    <i class="fas fa-tag me-2" style="color: #F28D9E;"></i>
                                                    <span class="fw-bold text-dark">Categoría:</span>
                                                    ${membership.category || 'General'}
                                                </li>
                                            </ul>
                                        </div>
                                    </div>

                                    <div class="mb-4">
                                        <h5 class="text-primary mb-3 border-bottom pb-2">
                                            <i class="fas fa-file-contract me-2" style="color: #F28D9E;"></i>Términos y Condiciones
                                        </h5>
                                        <div class="p-3 bg-light rounded shadow-sm">
                                            <ul class="list-unstyled mb-0">
                                                <li class="mb-2 p-2 bg-white rounded">
                                                    <i class="fas fa-info-circle me-2" style="color: #F28D9E;"></i>
                                                    La membresía se renueva automáticamente cada ${membership.duration_days} días
                                                </li>
                                                <li class="mb-2 p-2 bg-white rounded">
                                                    <i class="fas fa-info-circle me-2" style="color: #F28D9E;"></i>
                                                    Puedes cancelar en cualquier momento
                                                </li>
                                                <li class="mb-2 p-2 bg-white rounded">
                                                    <i class="fas fa-info-circle me-2" style="color: #F28D9E;"></i>
                                                    Los beneficios son no transferibles
                                                </li>
                                            </ul>
                                        </div>
                                    </div>

                                    <div class="alert" style="background-color: #F28D9E; color: white; border: none; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                                        <i class="fas fa-star text-warning me-2"></i>
                                        ¡Aprovecha todos los beneficios de tu membresía!
                                    </div>
                                </div>
                            `,
                            icon: 'info',
                            showCancelButton: true,
                            confirmButtonText: 'Seleccionar Plan',
                            cancelButtonText: 'Cerrar',
                            confirmButtonColor: '#F28D9E',
                            width: '700px',
                            customClass: {
                                container: 'membership-details-modal',
                                popup: 'shadow-lg',
                                title: 'text-primary',
                                content: 'p-0',
                                confirmButton: 'btn btn-primary px-4 py-2',
                                cancelButton: 'btn btn-outline-secondary px-4 py-2'
                            }
                        }).then(async (result) => {
                            if (result.isConfirmed) {
                                try {
                                    // Agregar la membresía al carrito usando AJAX
                                    const formData = new FormData();
                                    formData.append('membership_id', membership.id);

                                    const response = await fetch('add_membership_to_cart.php', {
                                        method: 'POST',
                                        body: formData
                                    });

                                    const data = await response.json();

                                    if (data.success) {
                                        // Actualizar la visualización del carrito
                                        await updateCartDisplay();

                                        // Mostrar mensaje de éxito
                                        Swal.fire({
                                            icon: 'success',
                                            title: '¡Plan agregado!',
                                            text: 'El plan ha sido agregado a tu carrito',
                                            timer: 2000,
                                            showConfirmButton: false
                                        });
                                    } else {
                                        Swal.fire({
                                            icon: 'error',
                                            title: 'Error',
                                            text: data.message || 'Error al agregar la membresía al carrito'
                                        });
                                    }
                                } catch (error) {
                                    console.error('Error:', error);
                                    Swal.fire('Error', 'Error al agregar la membresía al carrito', 'error');
                                }
                            }
                        });
                    } else {
                        Swal.fire('Error', data.message || 'Error al cargar los detalles', 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    Swal.fire('Error', 'Error al cargar los detalles', 'error');
                });
        }

        // Listener para sincronización del carrito
        document.addEventListener('cart-updated', function(e) {
            const data = e.detail;
            if (!data) return;

            const cart = data.items || [];
            // Manejo flexible de totales dependiendo de la fuente del evento (get_cart_contents vs cart_operations)
            const finalTotal = data.final_total !== undefined ? data.final_total : (data.total || 0);
            const subtotal = data.subtotal !== undefined ? data.subtotal : (data.total || 0); // Fallback si no hay desglose
            const shipping = data.shipping || 0;
            const hasPhysical = !!data.has_physical_products;

            const mainCartItems = document.getElementById('mainCartItems');
            const cartSummaryItems = document.getElementById('cartSummaryItems');
            const mainCartTotal = document.getElementById('mainCartTotal');
            const cartSummaryTotal = document.getElementById('cartSummaryTotal');
            
            // Helper para renderizar items
            const renderItem = (item) => `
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
                        <button class="btn btn-outline-danger btn-sm" onclick="window.removeFromCart(${item.cart_id})">
                            <i class="fas fa-trash-alt"></i>
                        </button>
                    </div>
                </div>
            `;

            const renderSummaryItem = (item) => `
                <div class="d-flex justify-content-between align-items-center mb-2">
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
                        <span class="fw-bold me-2">$${parseFloat(item.price).toFixed(2)}</span>
                        <button class="btn btn-outline-danger btn-sm" onclick="window.removeFromCart(${item.cart_id})">
                            <i class="fas fa-trash-alt"></i>
                        </button>
                    </div>
                </div>
            `;

            // Renderizar items en el panel principal
            if (mainCartItems) {
                if (cart.length > 0) {
                    mainCartItems.innerHTML = cart.map(renderItem).join('');
                } else {
                    mainCartItems.innerHTML = '<p class="text-center text-muted">No hay items en el carrito</p>';
                }
            }

            // Renderizar items en el resumen
            if (cartSummaryItems) {
                if (cart.length > 0) {
                    cartSummaryItems.innerHTML = cart.map(renderSummaryItem).join('');
                } else {
                    cartSummaryItems.innerHTML = '<p class="text-center text-muted">No hay items en el carrito</p>';
                }
            }

            // Actualizar totales visuales del modal si existen
            const cartSubtotalEl = document.getElementById('cart-subtotal');
            const cartShippingEl = document.getElementById('cart-shipping');
            const shippingRow = document.getElementById('shipping-row');
            
            if (cartSubtotalEl) {
                cartSubtotalEl.textContent = `$${parseFloat(subtotal).toFixed(2)}`;
            }
            
            if (cartShippingEl && shippingRow) {
                if (hasPhysical && shipping > 0) {
                    cartShippingEl.textContent = `$${parseFloat(shipping).toFixed(2)}`;
                    shippingRow.style.display = 'flex';
                } else {
                    cartShippingEl.textContent = 'GRATIS';
                    shippingRow.style.display = 'flex';
                }
            }

            // Actualizar totales principales
            if (mainCartTotal) mainCartTotal.textContent = `$${parseFloat(finalTotal).toFixed(2)}`;
            if (cartSummaryTotal) cartSummaryTotal.textContent = `$${parseFloat(finalTotal).toFixed(2)}`;

            // Actualizar botón de pago
            const checkoutButton = document.getElementById('checkoutButton');
            if (checkoutButton) {
                checkoutButton.disabled = cart.length === 0;
            }
        });

        // Función para seleccionar membresía
        async function selectMembership(membershipId) {
            try {
                const response = await fetch('get_membership_details.php?id=' + membershipId);
                const data = await response.json();

                if (data.success) {
                    const membership = data.membership;
                    let benefits = [];
                    try {
                        benefits = typeof membership.benefits === 'string' ? 
                            JSON.parse(membership.benefits) : 
                            (Array.isArray(membership.benefits) ? membership.benefits : []);
                    } catch (e) {
                        console.error('Error al parsear beneficios:', e);
                        benefits = [];
                    }

                    // Obtener el carrito actual
                    let cart = JSON.parse(localStorage.getItem('cart')) || [];
                    
                    // Verificar si la membresía ya está en el carrito
                    const existingMembership = cart.find(item => item.id === membership.id);
                    
                    if (existingMembership) {
                        await Swal.fire({
                            icon: 'warning',
                            title: 'Atención',
                            text: 'Esta membresía ya está en tu carrito'
                        });
                        return;
                    }

                    // Agregar la membresía al carrito
                    cart.push({
                        id: membership.id,
                        name: membership.name,
                        price: parseFloat(membership.price) || 0,
                        duration: membership.duration_days || 0,
                        description: membership.description || '',
                        benefits: benefits
                    });

                    // Guardar el carrito actualizado
                    localStorage.setItem('cart', JSON.stringify(cart));

                    // Actualizar la visualización del carrito
                    await updateCartDisplay();

                    // Mostrar mensaje de éxito
                    await Swal.fire({
                        icon: 'success',
                        title: '¡Plan agregado!',
                        text: 'El plan ha sido agregado a tu carrito',
                        timer: 2000,
                        showConfirmButton: false
                    });

                    return true;
                } else {
                    throw new Error(data.message || 'Error al cargar los detalles');
                }
            } catch (error) {
                console.error('Error:', error);
                await Swal.fire('Error', 'Error al procesar la selección', 'error');
                return false;
            }
        }

        // Cargar el carrito al iniciar la página
        document.addEventListener('DOMContentLoaded', () => {
            if (typeof window.updateCartContent === 'function') {
                window.updateCartContent();
            }
            
            // Event listener para el botón de seleccionar membresía en el modal de detalles
            const selectBtn = document.getElementById('selectMembershipBtn');
            if (selectBtn) {
                selectBtn.addEventListener('click', async function() {
                    if (selectedMembership) {
                        try {
                            // Agregar la membresía al carrito usando AJAX
                            const formData = new FormData();
                            formData.append('membership_id', selectedMembership.id);

                            const response = await fetch('add_membership_to_cart.php', {
                                method: 'POST',
                                body: formData
                            });

                            const data = await response.json();

                            if (data.success) {
                                // Cerrar el modal de detalles
                                const modal = bootstrap.Modal.getInstance(document.getElementById('membershipDetailsModal'));
                                if (modal) {
                                    modal.hide();
                                }

                                // Actualizar la visualización del carrito (Global)
                                if (typeof window.updateCartContent === 'function') {
                                    await window.updateCartContent();
                                }

                                // Mostrar mensaje de éxito
                                Swal.fire({
                                    icon: 'success',
                                    title: '¡Plan agregado!',
                                    text: 'El plan ha sido agregado a tu carrito',
                                    timer: 2000,
                                    showConfirmButton: false
                                });
                            } else {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Error',
                                    text: data.message || 'Error al agregar la membresía al carrito'
                                });
                            }
                        } catch (error) {
                            console.error('Error:', error);
                            Swal.fire('Error', 'Error al agregar la membresía al carrito', 'error');
                        }
                    } else {
                        Swal.fire('Error', 'No se ha seleccionado ninguna membresía', 'error');
                    }
                });
            }
        });
    </script>

    <script>
        // Función para verificar si un elemento existe
        function elementExists(elementId) {
            return document.getElementById(elementId) !== null;
        }

        // Función para inicializar elementos del DOM de manera segura
        function initializeElements() {
            const elements = {
                veterinarianPanel: document.getElementById('veterinarianPanel'),
                veterinarianList: document.getElementById('veterinarianList'),
                videoCallScreen: document.getElementById('videoCallScreen'),
                localVideo: document.getElementById('localVideo'),
                remoteVideo: document.getElementById('remoteVideo'),
                toggleMic: document.getElementById('toggleMic'),
                toggleCamera: document.getElementById('toggleCamera'),
                endCall: document.getElementById('endCall'),
                vetPanel: document.getElementById('vetPanel'),
                closeVetPanel: document.getElementById('closeVetPanel'),
                vetList: document.getElementById('vetList'),
                loadingVets: document.getElementById('loadingVets'),
                noVetsMessage: document.getElementById('noVetsMessage')
            };

            // Video call bubble listener removed

            // Inicializar controles de video si existen
            if (elements.toggleMic) {
                elements.toggleMic.addEventListener('click', () => {
                    if (localStream) {
                        const audioTrack = localStream.getAudioTracks()[0];
                        audioTrack.enabled = !audioTrack.enabled;
                        elements.toggleMic.innerHTML = `<i class="fas fa-microphone${audioTrack.enabled ? '' : '-slash'}"></i>`;
                    }
                });
            }

            if (elements.toggleCamera) {
                elements.toggleCamera.addEventListener('click', () => {
                    if (localStream) {
                        const videoTrack = localStream.getVideoTracks()[0];
                        videoTrack.enabled = !videoTrack.enabled;
                        elements.toggleCamera.innerHTML = `<i class="fas fa-video${videoTrack.enabled ? '' : '-slash'}"></i>`;
                    }
                });
            }

            if (elements.endCall) {
                elements.endCall.addEventListener('click', () => {
                    if (localStream) {
                        localStream.getTracks().forEach(track => track.stop());
                    }
                    if (peerConnection) {
                        peerConnection.close();
                    }
                    if (elements.videoCallScreen) {
                        elements.videoCallScreen.style.display = 'none';
                    }
                    if (elements.localVideo) {
                        elements.localVideo.srcObject = null;
                    }
                    if (elements.remoteVideo) {
                        elements.remoteVideo.srcObject = null;
                    }
                });
            }

            // Inicializar panel de veterinarios si existe
            if (elements.closeVetPanel && elements.vetPanel) {
                elements.closeVetPanel.addEventListener('click', () => {
                    elements.vetPanel.classList.remove('active');
                });
            }

            return elements;
        }

        // Función para cargar veterinarios disponibles de manera segura
        async function loadAvailableVeterinarians() {
            const elements = initializeElements();
            if (!elements.veterinarianList) return;

            try {
                // Mostrar indicador de carga mejorado
                elements.veterinarianList.innerHTML = `
                    <div class="loading-container">
                        <div class="loading-spinner"></div>
                        <h4>Cargando veterinarios...</h4>
                        <p>Buscando veterinarios disponibles para ti</p>
                    </div>
                `;

                const response = await fetch('get_available_veterinarians.php');
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                
                const data = await response.json();
                
                if (!data.success) {
                    throw new Error(data.error || 'Error al cargar veterinarios');
                }

                elements.veterinarianList.innerHTML = '';
                
                if (!data.veterinarians || data.veterinarians.length === 0) {
                    elements.veterinarianList.innerHTML = `
                        <div class="empty-state">
                            <i class="fas fa-user-md"></i>
                            <h4>No hay veterinarios disponibles</h4>
                            <p>En este momento no hay veterinarios disponibles para videollamadas.</p>
                        </div>
                    `;
                    return;
                }

                data.veterinarians.forEach(vet => {
                    const vetCard = document.createElement('div');
                    vetCard.className = 'vet-card';
                    
                    // Determinar el estado y color del icono
                    let statusClass = 'available';
                    let statusText = 'Disponible';
                    
                    if (vet.status === 'busy') {
                        statusClass = 'busy';
                        statusText = 'Ocupado';
                    } else if (vet.status === 'offline') {
                        statusClass = 'offline';
                        statusText = 'No disponible';
                    }
                    
                    // Obtener iniciales para el avatar
                    const initials = vet.fullname.split(' ').map(name => name[0]).join('').substring(0, 2).toUpperCase();
                    
                    vetCard.innerHTML = `
                        <div class="vet-card-header">
                            <div class="vet-card-top">
                                <div class="vet-main-info">
                                    <div class="vet-avatar">
                                        ${initials}
                                    </div>
                                    <div class="vet-info">
                                        <div class="vet-details">
                                            <h4 title="${vet.fullname}">${vet.fullname}</h4>
                                        </div>
                                        <div class="vet-specialty" title="${vet.specialty || 'Especialidad no especificada'}">
                                            <i class="fas fa-stethoscope"></i>
                                            ${vet.specialty || 'Especialidad no especificada'}
                                        </div>
                                    </div>
                                </div>
                                <div class="vet-status ${statusClass}">
                                    <div class="status-icon ${statusClass}"></div>
                                    ${statusText}
                                </div>
                            </div>
                        </div>
                        <div class="vet-card-footer">
                            <button class="call-button ${vet.status === 'available' ? 'available' : 'disabled'}" ${vet.status !== 'available' ? 'disabled' : ''}>
                                <i class="fas fa-video"></i>
                                ${vet.status === 'available' ? 'Iniciar Videollamada' : 'No Disponible'}
                            </button>
                        </div>
                    `;
                    
                    // Solo permitir clic si está disponible
                    if (vet.status === 'available') {
                        vetCard.onclick = () => selectVeterinarian(vet);
                    } else {
                        vetCard.style.opacity = '0.6';
                        vetCard.style.cursor = 'not-allowed';
                    }
                    
                    elements.veterinarianList.appendChild(vetCard);
                });
            } catch (error) {
                console.error('Error al cargar veterinarios:', error);
                if (elements.veterinarianList) {
                    elements.veterinarianList.innerHTML = `
                        <div class="empty-state">
                            <i class="fas fa-exclamation-triangle" style="color: #ef4444;"></i>
                            <h4>Error al cargar veterinarios</h4>
                            <p>Ha ocurrido un error al cargar la lista de veterinarios.</p>
                            <button class="call-button available" onclick="loadAvailableVeterinarians()" style="max-width: 200px; margin: 1rem auto;">
                                <i class="fas fa-redo"></i>
                                Intentar nuevamente
                            </button>
                        </div>
                    `;
                }
            }
        }

        // Inicializar cuando el DOM esté listo
        document.addEventListener('DOMContentLoaded', function() {
            initializeElements();
        });
    </script>

    <!-- Función para proceder al checkout -->
    <script>
    async function proceedToCheckout() {
        try {
            // Obtener carrito desde la base de datos
            const response = await fetch('ajax/get_cart_contents.php');
            const data = await response.json();
            
            if (!data.success) {
                throw new Error(data.message || 'Error al obtener carrito');
            }
            
            const cart = data.items || [];
            
            if (cart.length === 0) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Carrito Vacío',
                    text: 'Agrega items a tu carrito antes de proceder al pago'
                });
                return;
            }

        // Actualizar el contenido del modal de checkout
        const checkoutItems = document.getElementById('checkoutItems');
        const checkoutTotal = document.getElementById('checkoutTotal');
        
            // Calcular el total correctamente
            const total = data.total || 0;

            if (checkoutItems) {
            checkoutItems.innerHTML = cart.map(item => {
                return `
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <h6 class="mb-0">${item.name}</h6>
                            ${item.type === 'membership' ? 
                                `<small class="text-muted">Duración: ${item.duration_days || 0} días</small>` : 
                                `<small class="text-muted">Cantidad: ${item.quantity}</small>`
                            }
                        </div>
                        <span class="fw-bold">$${parseFloat(item.price).toFixed(2)}</span>
                    </div>
                `;
            }).join('');
            }

        if (checkoutTotal) { checkoutTotal.textContent = `$${total.toFixed(2)}`; }

        // Mostrar el modal de checkout usando Bootstrap 5
        const checkoutModal = document.getElementById('checkoutModal');
        const modal = new bootstrap.Modal(checkoutModal);
        modal.show();

        // Agregar event listener al botón de procesar pago
        const processPaymentButton = document.getElementById('processPayment');
        if (processPaymentButton) {
            processPaymentButton.onclick = function() {
                const cardNumber = document.getElementById('cardNumber').value;
                const expiryDate = document.getElementById('expiryDate').value;
                const cvv = document.getElementById('cvv').value;
                const cardName = document.getElementById('cardName').value;

                if (!cardNumber || !expiryDate || !cvv || !cardName) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Por favor completa todos los campos del formulario'
                    });
                    return;
                }

                // Simular procesamiento de pago
                Swal.fire({
                    title: 'Procesando pago...',
                    text: 'Por favor espera un momento',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });

                // Simular una llamada al servidor
                setTimeout(() => {
                    Swal.fire({
                        icon: 'success',
                        title: '¡Pago Exitoso!',
                        text: 'Tu pago ha sido procesado correctamente',
                        confirmButtonText: 'Continuar'
                    }).then(async (result) => {
                        if (result.isConfirmed) {
                            // Limpiar el carrito en la base de datos
                            await fetch('ajax/cart_operations.php', {
                                method: 'POST',
                                body: new URLSearchParams({'action': 'clear'})
                            });
                            // Actualizar la vista del carrito
                            updateCartDisplay();
                            // Cerrar el modal
                            const checkoutModal = document.getElementById('checkoutModal');
                            const modal = bootstrap.Modal.getInstance(checkoutModal);
                            modal.hide();
                            // Redirigir a la página de confirmación
                            window.location.href = 'payment_confirmation.php';
                        }
                    });
                }, 2000);
            };
        }
        } catch (error) {
            console.error('Error al procesar checkout:', error);
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'Error al cargar el carrito. Intenta nuevamente.'
            });
        }
    }

    // Asegurarse de que el botón de proceder al pago tenga el evento onclick
    // document.addEventListener('DOMContentLoaded', function() {
    //     const checkoutButton = document.querySelector('button[onclick="proceedToCheckout()"]');
    //     if (checkoutButton) {
    //         checkoutButton.addEventListener('click', proceedToCheckout);
    //     }
    // });
    </script>

    <!-- Modal para ver detalles de la orden -->
    <div class="modal fade" id="orderDetailsModal" tabindex="-1" aria-labelledby="orderDetailsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header" style="background-color: #F28D9E; color: white;">
                    <h5 class="modal-title" id="orderDetailsModalLabel">
                        <iconify-icon icon="mdi:receipt" class="me-2"></iconify-icon>
                        Detalles de la Orden
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="orderDetailsContent">
                        <!-- El contenido se cargará dinámicamente -->
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Función para ver los detalles de una orden
        async function viewOrderDetails(orderId) {
            try {
                const response = await fetch(`get_order_details.php?id=${orderId}`);
                if (!response.ok) {
                    throw new Error('Error al obtener los detalles de la orden');
                }
                
                const data = await response.json();
                
                if (!data.order || !data.items) {
                    throw new Error('Datos de la orden no encontrados');
                }

                const order = data.order;
                const items = data.items;

                // Crear el contenido del modal
                let content = `
                    <div class="order-info mb-4">
                        <div class="row">
                            <div class="col-md-6">
                                <h6 class="mb-2">Información de la Orden</h6>
                                <p class="mb-1"><strong>ID de Orden:</strong> #${order.id}</p>
                                <p class="mb-1"><strong>Fecha:</strong> ${new Date(order.created_at).toLocaleDateString()}</p>
                                <p class="mb-1"><strong>Estado:</strong> 
                                    <span class="badge ${getStatusClass(order.status)}">${getStatusText(order.status)}</span>
                                </p>
                            </div>
                            <div class="col-md-6">
                                <h6 class="mb-2">Información de Pago</h6>
                                <p class="mb-1"><strong>Método de Pago:</strong> ${order.payment_method || 'No especificado'}</p>
                                <p class="mb-1"><strong>Total:</strong> $${parseFloat(order.total_amount).toFixed(2)}</p>
                            </div>
                        </div>
                    </div>
                    <div class="order-items">
                        <h6 class="mb-3">Productos</h6>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Producto</th>
                                        <th>Cantidad</th>
                                        <th>Precio Unitario</th>
                                        <th>Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    ${items.map(item => `
                                        <tr>
                                            <td>${item.product_name}</td>
                                            <td>${item.quantity}</td>
                                            <td>$${parseFloat(item.unit_price).toFixed(2)}</td>
                                            <td>$${parseFloat(item.quantity * item.unit_price).toFixed(2)}</td>
                                        </tr>
                                    `).join('')}
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <td colspan="3" class="text-end"><strong>Total:</strong></td>
                                        <td><strong>$${parseFloat(order.total_amount).toFixed(2)}</strong></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                `;

                // Actualizar el contenido del modal
                document.getElementById('orderDetailsContent').innerHTML = content;

                // Mostrar el modal
                const orderDetailsModal = new bootstrap.Modal(document.getElementById('orderDetailsModal'));
                orderDetailsModal.show();

            } catch (error) {
                console.error('Error:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'No se pudieron cargar los detalles de la orden'
                });
            }
        }

        // Función auxiliar para obtener la clase CSS del estado
        function getStatusClass(status) {
            switch(status) {
                case 'pending':
                    return 'bg-warning text-dark';
                case 'paid':
                    return 'bg-success text-white';
                case 'cancelled':
                    return 'bg-danger text-white';
                default:
                    return 'bg-secondary text-white';
            }
        }

        // Función auxiliar para obtener el texto del estado
        function getStatusText(status) {
            switch(status) {
                case 'pending':
                    return 'Pendiente';
                case 'paid':
                    return 'Pagado';
                case 'cancelled':
                    return 'Cancelado';
                default:
                    return status.charAt(0).toUpperCase() + status.slice(1);
            }
        }
    </script>

    <!-- Incluir el contador del carrito -->
    <?php include 'includes/cart_counter.php'; ?>

    <!-- Incluir el carrito lateral -->
    <?php include 'includes/cart_sidebar.php'; ?>

    <script>
    // Actualizar contadores al cargar la página
    document.addEventListener('DOMContentLoaded', () => {
        if (typeof window.updateCartContent === 'function') {
            window.updateCartContent();
        }
    });
    </script>

    <script>
        function viewPetDetails(petId) {
            fetch(`get_pet_details.php?id=${petId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const pet = data.pet;
                        const modal = new bootstrap.Modal(document.getElementById('viewPetModal'));
                        document.getElementById('petDetails').innerHTML = `
                            <div class="pet-details-container">
                                <div class="text-center mb-4">
                                    <div class="pet-image-wrapper">
                                        <img src="${pet.image_url}" alt="${pet.name}" class="img-fluid rounded-circle pet-detail-image">
                                    </div>
                                </div>
                                <div class="pet-info-card">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="info-section">
                                                <h4 class="section-title">Información Básica</h4>
                                                <div class="info-item">
                                                    <iconify-icon icon="mdi:paw" class="info-icon"></iconify-icon>
                                                    <span class="info-label">Nombre:</span>
                                                    <span class="info-value">${pet.name}</span>
                                                </div>
                                                <div class="info-item">
                                                    <iconify-icon icon="mdi:pet" class="info-icon"></iconify-icon>
                                                    <span class="info-label">Tipo:</span>
                                                    <span class="info-value">${pet.type}</span>
                                                </div>
                                                <div class="info-item">
                                                    <iconify-icon icon="mdi:tag" class="info-icon"></iconify-icon>
                                                    <span class="info-label">Raza:</span>
                                                    <span class="info-value">${pet.breed}</span>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="info-section">
                                                <h4 class="section-title">Características</h4>
                                                <div class="info-item">
                                                    <iconify-icon icon="mdi:clock" class="info-icon"></iconify-icon>
                                                    <span class="info-label">Edad:</span>
                                                    <span class="info-value">${pet.age || 'No especificada'}</span>
                                                </div>
                                                <div class="info-item">
                                                    <iconify-icon icon="mdi:weight" class="info-icon"></iconify-icon>
                                                    <span class="info-label">Peso:</span>
                                                    <span class="info-value">${pet.weight || 'No especificado'}</span>
                                                </div>
                                                <div class="info-item">
                                                    <iconify-icon icon="mdi:gender-male-female" class="info-icon"></iconify-icon>
                                                    <span class="info-label">Género:</span>
                                                    <span class="info-value">${pet.gender || 'No especificado'}</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row mt-4">
                                        <div class="col-12">
                                            <div class="info-section">
                                                <h4 class="section-title">Notas Adicionales</h4>
                                                <div class="notes-content">
                                                    ${pet.notes || 'Sin notas adicionales'}
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        `;
                        modal.show();
                    } else {
                        Swal.fire('Error', data.message, 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    Swal.fire('Error', 'Error al cargar los detalles de la mascota', 'error');
                });
        }

        function viewMedicalHistory(petId) {
            if (!petId) {
                Swal.fire('Error', 'ID de mascota no proporcionado', 'error');
                return;
            }
            
            fetch(`get_medical_history.php?pet_id=${petId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const modal = new bootstrap.Modal(document.getElementById('medicalHistoryModal'));
                        const tbody = document.getElementById('medicalHistoryBody');
                        
                        if (data.records && data.records.length > 0) {
                            tbody.innerHTML = data.records.map(record => `
                                <tr>
                                    <td>${new Date(record.date).toLocaleDateString()}</td>
                                    <td>${record.veterinarian}</td>
                                    <td>${record.diagnosis}</td>
                                    <td>${record.treatment}</td>
                                    <td>
                                        <span class="badge ${record.status === 'completed' ? 'bg-success' : 'bg-warning'}">
                                            ${record.status === 'completed' ? 'Completado' : 'En progreso'}
                                        </span>
                                    </td>
                                </tr>
                            `).join('');
                        } else {
                            tbody.innerHTML = '<tr><td colspan="5" class="text-center">No hay registros médicos disponibles</td></tr>';
                        }
                        
                        modal.show();
                    } else {
                        Swal.fire('Error', data.message || 'Error al cargar el historial médico', 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    Swal.fire('Error', 'Error al cargar el historial médico', 'error');
                });
        }
    </script>

    <script>
        // Función para manejar el botón de editar información básica
        document.getElementById('editBasicInfo').addEventListener('click', function() {
            // Obtener los valores actuales
            const fullname = document.getElementById('fullname').value;
            const email = document.getElementById('email').value;
            const phone = document.getElementById('phone').value;
            const address = document.getElementById('address').value;
            const age = document.getElementById('age').value;
            const city = document.getElementById('city').value;
            const country = document.getElementById('country').value;

            // Llenar el formulario del modal
            document.getElementById('modalFullname').value = fullname;
            document.getElementById('modalEmail').value = email;
            document.getElementById('modalPhone').value = phone;
            document.getElementById('modalAddress').value = address;
            document.getElementById('modalAge').value = age;
            document.getElementById('modalCity').value = city;
            document.getElementById('modalCountry').value = country;

            // Mostrar el modal
            const modal = new bootstrap.Modal(document.getElementById('editBasicInfoModal'));
            modal.show();
        });

        // Función para guardar los cambios
        document.getElementById('saveBasicInfo').addEventListener('click', function() {
            const formData = new FormData();
            formData.append('phone', document.getElementById('modalPhone').value);
            formData.append('address', document.getElementById('modalAddress').value);
            formData.append('age', document.getElementById('modalAge').value);
            formData.append('city', document.getElementById('modalCity').value);
            formData.append('country', document.getElementById('modalCountry').value);

            fetch('update_profile.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Actualizar los valores en la página
                    document.getElementById('phone').value = document.getElementById('modalPhone').value;
                    document.getElementById('address').value = document.getElementById('modalAddress').value;
                    document.getElementById('age').value = document.getElementById('modalAge').value;
                    document.getElementById('city').value = document.getElementById('modalCity').value;
                    document.getElementById('country').value = document.getElementById('modalCountry').value;

                    // Cerrar el modal
                    const modal = bootstrap.Modal.getInstance(document.getElementById('editBasicInfoModal'));
                    modal.hide();

                    // Mostrar mensaje de éxito
                    Swal.fire({
                        icon: 'success',
                        title: '¡Éxito!',
                        text: 'Tu información ha sido actualizada correctamente',
                        timer: 2000,
                        showConfirmButton: false
                    });
                } else {
                    throw new Error(data.error || 'Error al actualizar la información');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: error.message || 'Error al actualizar la información'
                });
            });
        });
    </script>

    <script>
        // Fix for aria-hidden issue on modals
        document.addEventListener('shown.bs.modal', function (event) {
            const modal = event.target;
            modal.removeAttribute('aria-hidden');
            // Ensure focus is within the modal
            const focusable = modal.querySelector('button, [href], input, select, textarea, [tabindex]:not([tabindex="-1"])');
            if (focusable) {
                focusable.focus();
            }
        });

        // Función para guardar una nueva mascota
        document.getElementById('savePet').addEventListener('click', function() {
            const form = document.getElementById('addPetForm');
            const formData = new FormData(form);

            // Validar el formulario
            if (!form.checkValidity()) {
                form.reportValidity();
                return;
            }

            // Mostrar indicador de carga
            Swal.fire({
                title: 'Guardando mascota...',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            // Enviar datos al servidor
            fetch('add_pet.php', {
                method: 'POST',
                body: formData
            })
            .then(response => {
                if (!response.ok) {
                    return response.text().then(text => {
                        try {
                            // Intentar parsear como JSON
                            const json = JSON.parse(text);
                            throw new Error(json.message || 'Error al guardar la mascota');
                        } catch (e) {
                            // Si no es JSON, mostrar el error como texto
                            console.error('Respuesta no JSON:', text);
                            throw new Error('Error en el servidor al procesar la solicitud');
                        }
                    });
                }
                return response.json();
            })
            .then(data => {
                if (data.success) {
                    Swal.fire({
                        icon: 'success',
                        title: '¡Éxito!',
                        text: data.message,
                        timer: 2000,
                        showConfirmButton: false
                    }).then(() => {
                        // Cerrar el modal
                        const modal = bootstrap.Modal.getInstance(document.getElementById('addPetModal'));
                        modal.hide();
                        // Recargar la página para mostrar la nueva mascota
                        window.location.reload();
                    });
                } else {
                    throw new Error(data.message || 'Error al guardar la mascota');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: error.message || 'Error al guardar la mascota'
                });
            });
        });

        // Función para eliminar una mascota
        function deletePet(petId) {
            Swal.fire({
                title: '¿Estás seguro?',
                text: "Esta acción no se puede deshacer",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Sí, eliminar',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch('delete_pet.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({ pet_id: petId })
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire({
                                icon: 'success',
                                title: '¡Eliminado!',
                                text: 'La mascota ha sido eliminada',
                                timer: 2000,
                                showConfirmButton: false
                            }).then(() => {
                                window.location.reload();
                            });
                        } else {
                            throw new Error(data.message || 'Error al eliminar la mascota');
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: error.message || 'Error al eliminar la mascota'
                        });
                    });
                }
            });
        }

        // Función para ver detalles de la mascota
        function viewPetDetails(petId) {
            fetch(`get_pet_details.php?id=${petId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const pet = data.pet;
                        const modal = new bootstrap.Modal(document.getElementById('viewPetModal'));
                        document.getElementById('petDetails').innerHTML = `
                            <div class="pet-details-container">
                                <div class="text-center mb-4">
                                    <div class="pet-image-wrapper">
                                        <img src="${pet.image_url}" alt="${pet.name}" class="img-fluid rounded-circle pet-detail-image">
                                    </div>
                                </div>
                                <div class="pet-info-card">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="info-section">
                                                <h4 class="section-title">Información Básica</h4>
                                                <div class="info-item">
                                                    <iconify-icon icon="mdi:paw" class="info-icon"></iconify-icon>
                                                    <span class="info-label">Nombre:</span>
                                                    <span class="info-value">${pet.name}</span>
                                                </div>
                                                <div class="info-item">
                                                    <iconify-icon icon="mdi:pet" class="info-icon"></iconify-icon>
                                                    <span class="info-label">Tipo:</span>
                                                    <span class="info-value">${pet.type}</span>
                                                </div>
                                                <div class="info-item">
                                                    <iconify-icon icon="mdi:tag" class="info-icon"></iconify-icon>
                                                    <span class="info-label">Raza:</span>
                                                    <span class="info-value">${pet.breed}</span>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="info-section">
                                                <h4 class="section-title">Características</h4>
                                                <div class="info-item">
                                                    <iconify-icon icon="mdi:clock" class="info-icon"></iconify-icon>
                                                    <span class="info-label">Edad:</span>
                                                    <span class="info-value">${pet.age || 'No especificada'}</span>
                                                </div>
                                                <div class="info-item">
                                                    <iconify-icon icon="mdi:weight" class="info-icon"></iconify-icon>
                                                    <span class="info-label">Peso:</span>
                                                    <span class="info-value">${pet.weight || 'No especificado'}</span>
                                                </div>
                                                <div class="info-item">
                                                    <iconify-icon icon="mdi:gender-male-female" class="info-icon"></iconify-icon>
                                                    <span class="info-label">Género:</span>
                                                    <span class="info-value">${pet.gender || 'No especificado'}</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row mt-4">
                                        <div class="col-12">
                                            <div class="info-section">
                                                <h4 class="section-title">Notas Adicionales</h4>
                                                <div class="notes-content">
                                                    ${pet.notes || 'Sin notas adicionales'}
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        `;
                        modal.show();
                    } else {
                        Swal.fire('Error', data.message, 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    Swal.fire('Error', 'Error al cargar los detalles de la mascota', 'error');
                });
        }

        // Función para ver el historial médico
        function viewMedicalHistory(petId) {
            if (!petId) {
                Swal.fire('Error', 'ID de mascota no proporcionado', 'error');
                return;
            }
            
            fetch(`get_medical_history.php?pet_id=${petId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const modal = new bootstrap.Modal(document.getElementById('medicalHistoryModal'));
                        const tbody = document.getElementById('medicalHistoryBody');
                        
                        if (data.records && data.records.length > 0) {
                            tbody.innerHTML = data.records.map(record => `
                                <tr>
                                    <td>${new Date(record.date).toLocaleDateString()}</td>
                                    <td>${record.veterinarian}</td>
                                    <td>${record.diagnosis}</td>
                                    <td>${record.treatment}</td>
                                    <td>
                                        <span class="badge ${record.status === 'completed' ? 'bg-success' : 'bg-warning'}">
                                            ${record.status === 'completed' ? 'Completado' : 'En progreso'}
                                        </span>
                                    </td>
                                </tr>
                            `).join('');
                        } else {
                            tbody.innerHTML = '<tr><td colspan="5" class="text-center">No hay registros médicos disponibles</td></tr>';
                        }
                        
                        modal.show();
                    } else {
                        Swal.fire('Error', data.message || 'Error al cargar el historial médico', 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    Swal.fire('Error', 'Error al cargar el historial médico', 'error');
                });
        }
    </script>

    <!-- Agregar esto en el head de la página -->
    <script>
        // Funciones de carrito eliminadas para evitar duplicidad.
        // Se utiliza la lógica centralizada en includes/cart_sidebar.php y js/script.js
    </script>

    <!-- Agregar esto en el navbar donde está el icono del carrito -->
    <style>
        .cart-counter {
            position: absolute;
            top: -5px;
            right: -5px;
            background-color: #F28D9E;
            color: white;
            border-radius: 50%;
            padding: 2px 6px;
            font-size: 12px;
            display: none;
        }
    </style>

    <!-- Modificar el icono del carrito en el navbar -->

    <!-- Agregar el modal del carrito -->
    <div hidden class="modal fade" id="cartModal" tabindex="-1" aria-labelledby="cartModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="cartModalLabel">Tu Carrito</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="mainCartItems">
                        <!-- Los items del carrito se cargarán aquí -->
                    </div>
                    <div class="d-flex justify-content-between align-items-center mt-3">
                        <h5 class="mb-0">Total:</h5>
                        <h5 class="mb-0" id="mainCartTotal">$0.00</h5>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                    <button type="button" class="btn btn-primary" onclick="proceedToCheckout()" id="checkoutButton">Proceder al Pago</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Sección de Mapa de Sucursales -->
    <div hidden class="container mt-5">
        <div class="row">
            <div class="col-12">
                <div class="card shadow-sm">
                    <div class="card-header" style="background-color: #f28d9e; color: white;">
                        <h5 class="mb-0">
                            <iconify-icon icon="mdi:map-marker" class="me-2"></iconify-icon>
                            Sucursales de Veterinarios
                        </h5>
                    </div>
                    <div class="card-body">
                        <div id="map" style="height: 500px; width: 100%; border-radius: 8px;"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Agregar Leaflet CSS y JS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

    <script>
    let map;
    let userMarker;
    let vetMarkers = [];
    let userLocation = null;
    let selectedRadio = 10; // Valor por defecto

    function isWebView() {
        const ua = navigator.userAgent || '';
        const androidWV = /Android/.test(ua) && /wv|Version\//.test(ua) && !/Chrome\//.test(ua);
        const iosWV = /iPhone|iPad|iPod/.test(ua) && !/Safari\//.test(ua);
        return androidWV || iosWV || !!window.ReactNativeWebView || !!(window.webkit && window.webkit.messageHandlers);
    }

    // Función para mostrar error en el mapa
    function showMapError(message) {
        document.getElementById('map').innerHTML = `
            <div class="alert alert-danger m-3">
                <iconify-icon icon="mdi:alert-circle" class="me-2"></iconify-icon>
                ${message}
            </div>
        `;
    }

    // Función para solicitar acceso a la ubicación (Modificada para Directriz 5.1.1)
    function requestLocationAccess() {
        // Ya no mostramos una alerta personalizada antes del sistema (Directriz 5.1.1)
        // Solicitamos la ubicación directamente y el sistema operativo gestionará el permiso.
        getCurrentLocation();
    }

    // Funciones auxiliares globales para WebView
    function isWebView() {
        const ua = navigator.userAgent || '';
        const androidWV = /Android/.test(ua) && /wv|Version\//.test(ua) && !/Chrome\//.test(ua);
        const iosWV = /iPhone|iPad|iPod/.test(ua) && !/Safari\//.test(ua);
        return androidWV || iosWV || !!window.ReactNativeWebView || !!(window.webkit && window.webkit.messageHandlers);
    }

    function isAndroidWebView() {
        const ua = navigator.userAgent || '';
        return /Android/.test(ua) && (/wv|Version\//.test(ua) || !!window.ReactNativeWebView);
    }

    function isIOSWebView() {
        const ua = navigator.userAgent || '';
        return (/iPhone|iPad|iPod/.test(ua) && !/Safari\//.test(ua)) || !!(window.webkit && window.webkit.messageHandlers);
    }

    function requestNativeGeolocation() {
        if (!window.nativeGeoListenerAdded) {
            window.nativeGeoListenerAdded = true;
            window.addEventListener('message', function(e) {
                try {
                    const d = typeof e.data === 'string' ? JSON.parse(e.data) : e.data;
                    if (d && d.type === 'GEOLOCATION' && d.latitude && d.longitude) {
                        var lat = Number(d.latitude);
                        var lon = Number(d.longitude);
                        userLocation = { latitude: lat, longitude: lon };
                        var now = Date.now();
                        
                        // Actualizar UI y DB
                        updateLocationInDatabase(lat, lon, true);
                        updateMapWithUserLocation(lat, lon);
                        loadVeterinaryLocationsWithFilter(lat, lon, selectedRadio);
                        updateLocationPanel(true, lat, lon);
                        
                        // Actualizar sucursales si estamos en esa pestaña
                        if (typeof loadSucursalesWithLocation === 'function') {
                            loadSucursalesWithLocation(lat, lon);
                        }
                    }
                } catch (_) {}
            });
        }

        // Detectar plataforma y enviar mensaje específico para configuración nativa
        if (isAndroidWebView()) {
            // Intento 1: Interface Android estándar (si existe)
            if (window.Android && window.Android.requestLocationPermission) {
                window.Android.requestLocationPermission();
                return true;
            }
            // Intento 2: ReactNativeWebView
            if (window.ReactNativeWebView && window.ReactNativeWebView.postMessage) {
                window.ReactNativeWebView.postMessage(JSON.stringify({ 
                    type: 'REQUEST_GEOLOCATION',
                    showSettingsAlert: true // Flag para indicar que muestre alerta nativa con opción de ajustes
                }));
                return true;
            }
        }
        
        if (isIOSWebView()) {
            if (window.webkit && window.webkit.messageHandlers && window.webkit.messageHandlers.geolocation) {
                window.webkit.messageHandlers.geolocation.postMessage({ 
                    action: 'request',
                    showSettingsAlert: true // Flag para iOS
                });
                return true;
            }
        }
        
        // Fallback genérico
        if (window.ReactNativeWebView && window.ReactNativeWebView.postMessage) {
            window.ReactNativeWebView.postMessage(JSON.stringify({ type: 'REQUEST_GEOLOCATION' }));
            return true;
        }
        
        return false;
    }

    // Función para obtener la ubicación actual
    function getCurrentLocation() {


        if (!navigator.geolocation) {
            const bridged = isWebView() && requestNativeGeolocation();
            if (!bridged) {
                updateLocationInDatabase(0, 0, false);
                loadVeterinaryLocations();
                updateLocationPanel(false, 0, 0);
            }
            return;
        }

        let resolved = false;
        navigator.geolocation.getCurrentPosition(
            function(position) {
                resolved = true;
                const lat = position.coords.latitude;
                const lon = position.coords.longitude;
                userLocation = position.coords;
                updateLocationInDatabase(lat, lon, true);
                updateMapWithUserLocation(lat, lon);
                loadVeterinaryLocationsWithFilter(lat, lon, selectedRadio);
                updateLocationPanel(true, lat, lon);
            },
            function(error) {
                const bridged = isWebView() && requestNativeGeolocation();
                if (!bridged) {
                    updateLocationInDatabase(0, 0, false);
                    loadVeterinaryLocations();
                    updateLocationPanel(false, 0, 0);
                }
            },
            { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
        );
        setTimeout(function() {
            if (!resolved && isWebView()) {
                requestNativeGeolocation();
            }
        }, 3000);
    }

    var geoWatchId = null;
    var nativeGeoInterval = null;
    var lastGeoSaveTs = 0;
    var lastPosTs = 0;
    var saveIntervalMs = 15000;
    function startAutoGeolocation() {
        function success(position) {
            const lat = position.coords.latitude;
            const lon = position.coords.longitude;
            userLocation = position.coords;
            const now = Date.now();
            var speedMs = 0;
            if (lastUserLat !== null && lastUserLon !== null && lastPosTs) {
                var distKm = calculateDistance(lastUserLat, lastUserLon, lat, lon);
                var dt = (now - lastPosTs) / 1000;
                if (dt > 0) speedMs = (distKm * 1000) / dt;
            }
            if (speedMs < 1) { recenterThresholdKm = 0.02; saveIntervalMs = 30000; }
            else if (speedMs < 5) { recenterThresholdKm = 0.05; saveIntervalMs = 20000; }
            else { recenterThresholdKm = 0.10; saveIntervalMs = 10000; }
            if (!lastGeoSaveTs || (now - lastGeoSaveTs) > saveIntervalMs) {
                updateLocationInDatabase(lat, lon, true);
                lastGeoSaveTs = now;
            }
            updateMapWithUserLocation(lat, lon);
            loadVeterinaryLocationsWithFilter(lat, lon, selectedRadio);
            updateLocationPanel(true, lat, lon);
            lastUserLat = lat; lastUserLon = lon; lastPosTs = now;
        }
        function error() {
            const bridged = isWebView() && requestNativeGeolocation();
            if (!bridged) {
                updateLocationInDatabase(0, 0, false);
                loadVeterinaryLocations();
                updateLocationPanel(false, 0, 0);
            }
        }
        if (navigator.geolocation) {
            geoWatchId = navigator.geolocation.watchPosition(success, error, { enableHighAccuracy: true, timeout: 10000, maximumAge: 5000 });
        } else if (isWebView()) {
            if (!nativeGeoInterval) {
                nativeGeoInterval = setInterval(function() { requestNativeGeolocation(); }, 5000);
            }
        }
    }

    // Función para actualizar la ubicación en la base de datos
    async function updateLocationInDatabase(latitude, longitude, enabled = true) {
        try {
            const formData = new FormData();
            formData.append('latitude', latitude);
            formData.append('longitude', longitude);
            formData.append('location_enabled', enabled ? '1' : '0');

            const response = await fetch('update_user_location.php', {
                method: 'POST',
                body: formData
            });

            const data = await response.json();
            if (!data.success) {
                console.error('Error al actualizar ubicación:', data.message);
            }
        } catch (error) {
            console.error('Error al actualizar ubicación:', error);
        }
    }

    function updateLocationPanel(enabled, lat, lon) {
        var badge = document.getElementById('locationPermissionBadge');
        var last = document.getElementById('locationLastUpdated');
        var coords = document.getElementById('locationCoordinates');
        var panel = document.getElementById('locationStatusPanel');
        if (badge) {
            badge.classList.remove('bg-success');
            badge.classList.remove('bg-secondary');
            badge.classList.add(enabled ? 'bg-success' : 'bg-secondary');
            badge.textContent = enabled ? 'Activo' : 'Desactivado';
        }
        if (last) {
            var now = new Date();
            last.textContent = enabled ? now.toLocaleString('es-ES') : 'Sin registro';
        }
        if (coords) {
            if (enabled && lat && lon) {
                coords.textContent = Number(lat).toFixed(6) + ', ' + Number(lon).toFixed(6);
            } else {
                coords.textContent = 'No disponibles';
            }
        }
        // Panel visibility is now handled by CSS/HTML structure, not toggled here
        // to ensure the "Refresh" button is always accessible.
        
        if (enabled && lat && lon) {
            ensureMiniMap(lat, lon);
        }
    }

    var miniMap = null;
    var miniMarker = null;
    var lastUserLat = null;
    var lastUserLon = null;
    var recenterThresholdKm = 0.05;
    function ensureMiniMap(lat, lon) {
        var el = document.getElementById('miniLocationMap');
        if (!el) return;
        if (!miniMap) {
            miniMap = L.map('miniLocationMap').setView([lat, lon], 14);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png').addTo(miniMap);
        }
        var recenterMini = true;
        if (lastUserLat !== null && lastUserLon !== null) {
            var d2 = calculateDistance(lastUserLat, lastUserLon, lat, lon);
            recenterMini = d2 >= recenterThresholdKm;
        }
        if (recenterMini) {
            miniMap.setView([lat, lon], 14);
        }
        if (miniMarker) {
            miniMap.removeLayer(miniMarker);
        }
        miniMarker = L.marker([lat, lon]).addTo(miniMap);
    }

    document.addEventListener('DOMContentLoaded', function() {
        var btn = document.getElementById('refreshLocationBtn');
        if (btn) {
            btn.addEventListener('click', function() {
                getCurrentLocation();
            });
        }
        var sucursalesTabLink = document.querySelector('a[data-bs-target="#sucursales"]');
        if (sucursalesTabLink) {
            sucursalesTabLink.style.display = 'none';
        }
        // startAutoGeolocation(); // Eliminado para cumplir con Directriz 5.1.1 (No solicitar al cargar)
    });

    // Función para inicializar el mapa
    function initMap() {
        try {
            // Coordenadas iniciales (Ciudad de México)
            const defaultLocation = [19.4326, -99.1332];

            // Crear el mapa
            map = L.map('map').setView(defaultLocation, 12);

            // Agregar capa de OpenStreetMap
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
            }).addTo(map);

            // Cargar ubicaciones de veterinarios (sin filtro de distancia inicial)
            loadVeterinaryLocations();

        } catch (error) {
            console.error('Error al inicializar el mapa:', error);
            showMapError('Error al inicializar el mapa');
        }
    }

    // Función para actualizar el mapa con la ubicación del usuario
    function updateMapWithUserLocation(latitude, longitude) {
        if (userMarker) {
            map.removeLayer(userMarker);
        }
        userMarker = L.marker([latitude, longitude], {
            icon: L.divIcon({
                className: 'user-marker',
                html: '<div style="background-color: #4285F4; width: 25px; height: 25px; border-radius: 50%; border: 3px solid white; box-shadow: 0 0 8px rgba(0,0,0,0.4); display: flex; align-items: center; justify-content: center;"><i class="fas fa-user" style="color: white; font-size: 12px;"></i></div>'
            })
        }).addTo(map);
        const userPopup = L.popup({ maxWidth: 200 }).setContent('<div class="p-2"><h6 class="mb-1"><i class="fas fa-user"></i> Tu ubicación</h6><p class="mb-0"><small>' + latitude.toFixed(5) + ', ' + longitude.toFixed(5) + '</small></p></div>');
        userMarker.bindPopup(userPopup);
        var shouldRecenter = true;
        if (lastUserLat !== null && lastUserLon !== null) {
            var d = calculateDistance(lastUserLat, lastUserLon, latitude, longitude);
            shouldRecenter = d >= recenterThresholdKm;
        }
        if (shouldRecenter) {
            map.setView([latitude, longitude], 14);
            lastUserLat = latitude;
            lastUserLon = longitude;
        }
    }

    // Función para cargar ubicaciones de veterinarios con filtro de radio
    async function loadVeterinaryLocationsWithFilter(userLat, userLng, radio) {
        try {
            const response = await fetch('get_veterinary_locations.php');
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            const data = await response.json();

            if (!data.success) {
                throw new Error(data.message || 'Error al cargar ubicaciones');
            }

            // Limpiar marcadores existentes
            vetMarkers.forEach(marker => map.removeLayer(marker));
            vetMarkers = [];

            // Filtrar ubicaciones por radio si tenemos ubicación del usuario
            let filteredLocations = data.locations;
            if (userLat && userLng) {
                filteredLocations = data.locations.filter(location => {
                    const distance = calculateDistance(userLat, userLng, location.latitude, location.longitude);
                    return distance <= radio;
                });
            }

            // Crear marcadores para cada ubicación filtrada
            filteredLocations.forEach(location => {
                const distance = userLat && userLng ? 
                    calculateDistance(userLat, userLng, location.latitude, location.longitude) : null;

                const marker = L.marker([location.latitude, location.longitude], {
                    icon: L.divIcon({
                        className: 'vet-marker',
                        html: '<div style="background-color: #FF5252; width: 20px; height: 20px; border-radius: 50%; border: 3px solid white; box-shadow: 0 0 5px rgba(0,0,0,0.3);"></div>'
                    })
                }).addTo(map);

                // Crear popup con información
                const popup = L.popup({
                    maxWidth: 300
                }).setContent(`
                    <div class="p-2">
                        <h6 class="mb-1">${location.name}</h6>
                        <p class="mb-1"><small>${location.address}</small></p>
                        <p class="mb-1"><small>${location.phone}</small></p>
                        <p class="mb-1"><small>Horario: ${location.hours}</small></p>
                        ${distance ? `<p class="mb-0"><small><strong>Distancia: ${distance.toFixed(2)} km</strong></small></p>` : ''}
                    </div>
                `);

                marker.bindPopup(popup);
                vetMarkers.push(marker);
            });

            // Ajustar el zoom para mostrar todos los marcadores
            if (vetMarkers.length > 0) {
                const group = new L.featureGroup(vetMarkers);
                if (userMarker) {
                    group.addLayer(userMarker);
                }
                map.fitBounds(group.getBounds().pad(0.1));
            }

        } catch (error) {
            console.error('Error al cargar ubicaciones:', error);
            showMapError('Error al cargar las ubicaciones de las sucursales');
        }
    }

    // Función para cargar ubicaciones de veterinarios (sin filtro)
    async function loadVeterinaryLocations() {
        await loadVeterinaryLocationsWithFilter(null, null, null);
    }

    // Función para calcular distancia entre dos puntos
    function calculateDistance(lat1, lon1, lat2, lon2) {
        const R = 6371; // Radio de la Tierra en kilómetros
        const dLat = (lat2 - lat1) * Math.PI / 180;
        const dLon = (lon2 - lon1) * Math.PI / 180;
        const a = Math.sin(dLat/2) * Math.sin(dLat/2) +
                  Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) *
                  Math.sin(dLon/2) * Math.sin(dLon/2);
        const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));
        return R * c;
    }

    // Inicializar mapa cuando el documento esté listo
    document.addEventListener('DOMContentLoaded', initMap);
    </script>

    <style>
    .user-marker {
        background: none;
        border: none;
    }
    .vet-marker {
        background: none;
        border: none;
    }
    .leaflet-popup-content {
        margin: 10px;
    }
    .leaflet-popup-content h6 {
        color: #333;
        font-weight: 600;
    }
    .leaflet-popup-content p {
        color: #666;
    }
    /* Estilos para el popup de SweetAlert2 */
    .swal2-popup {
        font-size: 1rem !important;
    }
    .swal2-html-container {
        margin: 1rem 0 !important;
    }
    .swal2-confirm {
        background-color: #4285F4 !important;
    }
    .swal2-cancel {
        background-color: #6c757d !important;
    }

    /* Mejoras de Responsividad para iPad y Móviles (Directriz 2.3.3) */
    @media (min-width: 768px) {
        .w-md-auto {
            width: auto !important;
        }
    }

    @media (min-width: 768px) and (max-width: 1399px) {
        .btn {
            min-height: 44px; /* Tamaño mínimo de toque recomendado por Apple */
            font-size: 1rem;
            white-space: normal; /* Permitir que el texto se ajuste si es largo */
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        
        /* Ajuste específico para acciones de mascotas y botones agrupados */
        .pet-actions {
            flex-wrap: wrap;
            gap: 15px;
            justify-content: center;
        }
        
        .pet-actions button {
            width: 50px; /* Un poco más grandes en iPad */
            height: 50px;
            padding: 0;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .pet-actions button iconify-icon {
            font-size: 24px !important;
        }

        /* Botones principales de sección (Editar Info, Agregar Mascota) */
        #editBasicInfo, button[data-bs-target="#addPetModal"] {
            padding: 10px 20px;
            font-size: 1.1rem;
        }

        .modal-dialog {
            max-width: 90%;
            margin: 1.75rem auto;
        }
        
        .modal-footer {
            flex-wrap: wrap;
            gap: 10px;
            justify-content: center;
        }
        
        .modal-footer .btn {
            min-width: 120px; /* Ancho mínimo para botones de modal */
        }

        .card {
            margin-bottom: 20px;
        }
        
        /* Asegurar que los botones en tarjetas no se desborden */
        .card-body .d-flex {
            flex-wrap: wrap;
            gap: 10px;
        }
        
        /* Ajuste para el encabezado del perfil en iPad */
        .col-md-4, .col-md-8 {
            width: 100%;
            margin-bottom: 20px;
        }
        
        /* Ajuste para la tabla de historial médico */
        .medical-history-table {
            display: block;
            overflow-x: auto;
            white-space: nowrap;
        }

        /* Ajustes para iPad Pro y pantallas medianas */
        .col-md-6 {
            padding: 0 15px;
        }
    }

    @media (max-width: 767px) {
        .btn {
            width: 100%;
            margin-bottom: 0.5rem;
            min-height: 44px;
        }
        /* Ajuste para botones dentro de tarjetas o listas */
        .card-body .d-flex {
            flex-direction: column;
            gap: 10px;
        }
        .card-body .btn {
            width: 100%;
        }
        .badge {
            align-self: flex-start;
        }
    }
    </style>

    <!-- Pestaña de Sucursales -->
    <div class="tab-pane fade" id="sucursales" role="tabpanel" style="display:none;">
        <div class="container mt-4">
            <div class="row">
                <div class="col-12">
                    <div class="alert alert-info" id="locationAlert" style="display: none;">
                        <i class="fas fa-info-circle"></i> Por favor, permite el acceso a tu ubicación para ver las sucursales más cercanas.
                    </div>
                    <div id="sucursalesList" class="row">
                        <!-- Las sucursales se cargarán aquí dinámicamente -->
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
    // Variable para controlar si ya se mostró el mensaje de geolocalización
    let locationMessageShown = false;

    // Agregar selector de radio arriba de la lista de sucursales
    function renderRadioSelector() {
        let selectorDiv = document.getElementById('radioSelectorDiv');
        if (!selectorDiv) {
            selectorDiv = document.createElement('div');
            selectorDiv.id = 'radioSelectorDiv';
            selectorDiv.className = 'mb-3';
            const sucursalesList = document.getElementById('sucursalesList');
            if (sucursalesList && sucursalesList.parentNode) {
                sucursalesList.parentNode.insertBefore(selectorDiv, sucursalesList);
            }
        }
        selectorDiv.innerHTML = `
            <label for="radioSelector" class="form-label"><i class="fas fa-ruler-combined"></i> Buscar sucursales en un radio de:</label>
            <select id="radioSelector" class="form-select form-select-sm" style="width: auto; display: inline-block; margin-left: 8px;">
                <option value="5">5 km</option>
                <option value="10" selected>10 km</option>
                <option value="20">20 km</option>
                <option value="50">50 km</option>
            </select>
        `;
        document.getElementById('radioSelector').value = selectedRadio;
        document.getElementById('radioSelector').addEventListener('change', function() {
            selectedRadio = parseInt(this.value);
            if (userLocation) {
                loadSucursalesWithLocation(userLocation.latitude, userLocation.longitude);
                // También actualizar el mapa con el nuevo radio
                loadVeterinaryLocationsWithFilter(userLocation.latitude, userLocation.longitude, selectedRadio);
            }
        });
    }

    // Mostrar la ubicación del usuario en el apartado de sucursales
    function showUserLocationOnSucursales(latitude, longitude) {
        let userLocationDiv = document.getElementById('userLocationInfo');
        if (!userLocationDiv) {
            userLocationDiv = document.createElement('div');
            userLocationDiv.id = 'userLocationInfo';
            userLocationDiv.className = 'alert alert-success mb-3';
            const sucursalesList = document.getElementById('sucursalesList');
            if (sucursalesList && sucursalesList.parentNode) {
                sucursalesList.parentNode.insertBefore(userLocationDiv, sucursalesList);
            }
        }
        userLocationDiv.innerHTML = `<i class="fas fa-map-marker-alt"></i> Tu ubicación actual: <b>${latitude.toFixed(5)}, ${longitude.toFixed(5)}</b>`;
    }

    // Cargar sucursales (sin ubicación)
    async function loadSucursales() {
        const sucursalesList = document.getElementById('sucursalesList');
        if (!sucursalesList) return;
        if (document.getElementById('userLocationInfo')) {
            document.getElementById('userLocationInfo').remove();
        }
        if (document.getElementById('radioSelectorDiv')) {
            document.getElementById('radioSelectorDiv').remove();
        }
        try {
            const response = await fetch('get_sucursales.php');
            const data = await response.json();
            if (data.success && Array.isArray(data.sucursales)) {
                if (data.sucursales.length === 0) {
                    sucursalesList.innerHTML = `<div class="col-12"><div class="alert alert-info">No hay sucursales disponibles en este momento.</div></div>`;
                    return;
                }
                sucursalesList.innerHTML = data.sucursales.map(sucursal => `
                    <div class="col-md-4 mb-4">
                        <div class="card h-100">
                            <div class="card-body">
                                <h5 class="card-title">${sucursal.nombre}</h5>
                                <p class="card-text">
                                    <i class="fas fa-map-marker-alt"></i> ${sucursal.direccion}<br>
                                    <i class="fas fa-phone"></i> ${sucursal.telefono}<br>
                                    <i class="fas fa-clock"></i> ${sucursal.horario}
                                </p>
                                <div class="d-flex justify-content-between align-items-center">
                                    <button class="btn btn-primary btn-sm" onclick="verUbicacion(${sucursal.id})">
                                        <i class="fas fa-map"></i> Ver en mapa
                                    </button>
                                    <span class="badge bg-info">${sucursal.distancia ? sucursal.distancia + ' km' : 'Distancia no disponible'}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                `).join('');
            } else {
                throw new Error(data.message || 'Error al cargar sucursales');
            }
        } catch (error) {
            console.error('Error:', error);
            sucursalesList.innerHTML = `<div class="col-12"><div class="alert alert-danger">Error al cargar las sucursales. Por favor, intenta de nuevo.<button class="btn btn-link" onclick="loadSucursales()">Reintentar</button></div></div>`;
        }
    }

    // Cargar sucursales con ubicación y radio
    async function loadSucursalesWithLocation(latitude, longitude, radios = [5, 10, 20, 50], intento = 0) {
        const sucursalesList = document.getElementById('sucursalesList');
        if (!sucursalesList) return;
        showUserLocationOnSucursales(latitude, longitude);
        renderRadioSelector();
        let radioActual = selectedRadio;
        if (intento > 0 && intento < radios.length) {
            radioActual = radios[intento];
            // Actualizar visualmente el selector de radio
            const radioSelector = document.getElementById('radioSelector');
            if (radioSelector) {
                radioSelector.value = radioActual;
            }
            selectedRadio = radioActual;
        }
        try {
            const response = await fetch('get_sucursales.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ latitude, longitude, radio: radioActual })
            });
            const data = await response.json();
            if (data.success && Array.isArray(data.sucursales)) {
                if (data.sucursales.length === 0) {
                    // Si no hay sucursales y quedan radios por probar, intentar con el siguiente radio
                    const siguienteIntento = intento + 1;
                    if (siguienteIntento < radios.length) {
                        if (radioActual === selectedRadio) {
                            sucursalesList.innerHTML = `<div class='col-12'><div class='alert alert-warning'>No hay sucursales dentro de ${radioActual} km de tu ubicación. Buscando en un radio mayor...</div></div>`;
                        }
                        setTimeout(() => {
                            loadSucursalesWithLocation(latitude, longitude, radios, siguienteIntento);
                        }, 1200);
                        return;
                    } else {
                        sucursalesList.innerHTML = `<div class='col-12'><div class='alert alert-danger'>No se encontraron sucursales cercanas en ningún radio disponible.</div></div>`;
                        return;
                    }
                }
                sucursalesList.innerHTML = data.sucursales.map(sucursal => `
                    <div class="col-md-4 mb-4">
                        <div class="card h-100">
                            <div class="card-body">
                                <h5 class="card-title">${sucursal.nombre}</h5>
                                <p class="card-text">
                                    <i class="fas fa-map-marker-alt"></i> ${sucursal.direccion}<br>
                                    <i class="fas fa-phone"></i> ${sucursal.telefono}<br>
                                    <i class="fas fa-clock"></i> ${sucursal.horario}
                                </p>
                                <div class="d-flex justify-content-between align-items-center">
                                    <button class="btn btn-primary btn-sm" onclick="verUbicacion(${sucursal.id})">
                                        <i class="fas fa-map"></i> Ver en mapa
                                    </button>
                                    <span class="badge bg-info">${sucursal.distancia ? sucursal.distancia.toFixed(2) + ' km' : 'Distancia no disponible'}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                `).join('');
            } else {
                throw new Error(data.message || 'Error al cargar sucursales');
            }
        } catch (error) {
            console.error('Error:', error);
            sucursalesList.innerHTML = `<div class="col-12"><div class="alert alert-danger">Error al cargar las sucursales. Por favor, intenta de nuevo.<button class="btn btn-link" onclick="loadSucursalesWithLocation(${latitude},${longitude})">Reintentar</button></div></div>`;
        }
    }

    // Función para ver la ubicación en el mapa
    function verUbicacion(sucursalId) {
        // Implementar la lógica para mostrar el mapa con la ubicación
        Swal.fire({
            title: 'Ver en Mapa',
            text: 'Esta función estará disponible próximamente',
            icon: 'info',
            confirmButtonText: 'Entendido'
        });
    }

    // Flujo de permisos y geolocalización unificado
    function startLocationTracking() {
        // Ocultar alerta por defecto si existe
        const locationAlert = document.getElementById('locationAlert');
        if (locationAlert) locationAlert.style.display = 'none';

        // Lógica específica para WebView (App Android/iOS)
        if (isWebView()) {
            console.log('Detectado entorno WebView/App. Delegando geolocalización al nativo.');
            // En WebView, no mostramos la alerta HTML personalizada.
            // Solicitamos al nativo que gestione los permisos y la UI (incluyendo alertas de ajustes).
            const requested = requestNativeGeolocation();
            
            if (!requested) {
                // Fallback si no se pudo contactar con el puente nativo
                console.warn('No se pudo invocar el puente nativo, intentando API web estándar.');
            } else {
                // Si se solicitó al nativo, cargamos sucursales por defecto mientras esperamos respuesta
                loadSucursales();
                return;
            }
        }

        if (navigator.geolocation) {
            // Si no se ha mostrado el permiso antes, mostrar la alerta informativa
            // Pero NO bloquear la petición de ubicación.
            // La alerta es solo visual para indicar al usuario que necesitamos su ubicación.
            if (!localStorage.getItem('locationPermissionShown')) {
                if (locationAlert) {
                    locationAlert.style.display = 'block';
                }
            }

            navigator.geolocation.getCurrentPosition(
                position => {
                    const { latitude, longitude } = position.coords;
                    userLocation = position.coords;
                    
                    // Guardar que ya se intentó/obtuvo
                    localStorage.setItem('locationPermissionShown', 'true');
                    
                    // Ocultar el mensaje de alerta
                    if (locationAlert) {
                        locationAlert.style.display = 'none';
                    }
                    
                    // Actualizar las sucursales con la nueva ubicación
                    loadSucursalesWithLocation(latitude, longitude);
                },
                error => {
                    console.error('Error al obtener ubicación:', error);
                    // Guardar que ya se intentó (aunque falló o fue denegado)
                    localStorage.setItem('locationPermissionShown', 'true');
                    
                    // Ocultar el mensaje
                    if (locationAlert) {
                        locationAlert.style.display = 'none';
                    }
                    
                    // Cargar sucursales sin distancia (fallback)
                    loadSucursales();
                },
                {
                    enableHighAccuracy: true,
                    timeout: 5000,
                    maximumAge: 0
                }
            );
        } else {
            console.error('Geolocalización no soportada');
            // Guardar flag para no insistir con UI
            localStorage.setItem('locationPermissionShown', 'true');
            
            if (locationAlert) {
                locationAlert.style.display = 'none';
            }
            
            // Cargar sucursales sin distancia
            loadSucursales();
        }
    }

    // Cargar sucursales cuando se muestre la pestaña
    document.addEventListener('DOMContentLoaded', function() {
        const sucursalesTab = document.querySelector('a[data-bs-target="#sucursales"]');
        if (sucursalesTab) {
            sucursalesTab.addEventListener('shown.bs.tab', () => {
                startLocationTracking();
            });
        }
    });
    </script>
    <?php include 'includes/mobile_menu.php'; ?>
<?php include 'includes/device_alerts.php'; ?>
<?php include 'includes/android_nav_fix.php'; ?>
</body>
</html> 
