<?php
session_start();
require_once '../config/database.php';

// Verificar si el usuario está logueado y es administrador
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 1) {
    header('Location: ../login.php');
    exit;
}

// Obtener estadísticas de marketing
try {
    // Total de campañas
    $stmt = $conn->query("SELECT COUNT(*) as total FROM marketing");
    $total_campaigns = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

    // Campañas por tipo
    $stmt = $conn->query("
        SELECT campaign_type, COUNT(*) as total,
               SUM(CASE WHEN status = 'sent' THEN 1 ELSE 0 END) as sent
        FROM marketing 
        GROUP BY campaign_type
    ");
    $campaigns_by_type = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Campañas por estado
    $stmt = $conn->query("
        SELECT status, COUNT(*) as total
        FROM marketing 
        GROUP BY status
    ");
    $campaigns_by_status = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Últimas campañas
    $stmt = $conn->query("
        SELECT * FROM marketing
        ORDER BY created_at DESC
        LIMIT 5
    ");
    $recent_campaigns = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log("Error al obtener estadísticas de marketing: " . $e->getMessage());
    $total_campaigns = 0;
    $campaigns_by_type = [];
    $campaigns_by_status = [];
    $recent_campaigns = [];
}

// Obtener mensajes de contacto con información del usuario
try {
    $stmt = $conn->query("
        SELECT cm.*, u.phone 
        FROM contact_messages cm
        LEFT JOIN users u ON cm.email = u.email
        ORDER BY cm.created_at DESC
    ");
    $contact_messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error al obtener mensajes de contacto: " . $e->getMessage());
    $contact_messages = [];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <title>Marketing - Waggy</title>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/jpeg" href="../images/logo.jpeg">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" type="text/css" href="../css/vendor.css">
    <link rel="stylesheet" type="text/css" href="../style.css">
    <link rel="stylesheet" type="text/css" href="css/dashboard.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Chilanka&family=Montserrat:wght@300;400;500&display=swap" rel="stylesheet">
    <script src="https://code.iconify.design/iconify-icon/1.0.7/iconify-icon.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        :root {
            --primary-color: #FF6B6B;
            --secondary-color: #4ECDC4;
            --dark-color: #2C3E50;
            --light-color: #F7F7F7;
            --success-color: #2ECC71;
            --warning-color: #F1C40F;
            --danger-color: #E74C3C;
            --info-color: #3498DB;
        }
        
        body {
            font-family: 'Montserrat', sans-serif;
            background-color: var(--light-color);
            min-height: 100vh;
        }
        
        /* Sidebar Styles */
        .sidebar {
            background-color: var(--dark-color);
            min-height: 100vh;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
            position: fixed;
            width: 250px;
            z-index: 1000;
            transition: all 0.3s ease;
        }
        
        .nav-link {
            color: var(--light-color) !important;
            padding: 12px 20px;
            margin: 5px 0;
            border-radius: 8px;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .nav-link:hover, .nav-link.active {
            background-color: var(--primary-color);
            color: white !important;
            transform: translateX(5px);
        }
        
        .nav-link iconify-icon {
            font-size: 1.2rem;
        }
        
        /* Main Content Styles */
        main {
            margin-left: 250px;
            padding: 20px;
            transition: all 0.3s ease;
        }
        
        /* Card Styles */
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            margin-bottom: 20px;
            overflow: hidden;
        }
        
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }
        
        .card-header {
            background-color: white;
            border-bottom: 1px solid rgba(0,0,0,0.1);
            padding: 15px 20px;
        }
        
        .card-title {
            color: var(--dark-color);
            font-weight: 600;
            margin: 0;
        }
        
        .card-body {
            padding: 20px;
        }
        
        /* Stat Cards */
        .stat-card {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 20px;
            border-radius: 15px;
            height: 100%;
        }
        
        .stat-card .card-title {
            color: white;
            font-size: 1.1rem;
            margin-bottom: 15px;
        }
        
        .stat-number {
            font-size: 2.5rem;
            font-weight: bold;
            margin: 0;
        }
        
        /* Chart Containers */
        .chart-container {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            transition: all 0.3s ease;
            height: 400px;
            margin-bottom: 2rem;
        }
        
        .chart-wrapper {
            height: 100%;
            width: 100%;
        }
        
        /* Table Styles */
        .table-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            overflow: hidden;
            margin-bottom: 2rem;
        }
        
        .table {
            margin: 0;
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
        }
        
        .table th {
            background: var(--dark-color);
            color: white;
            font-weight: 600;
            padding: 1.2rem;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border: none;
            white-space: nowrap;
        }
        
        .table td {
            padding: 1.2rem;
            vertical-align: middle;
            border-bottom: 1px solid rgba(0,0,0,0.05);
            font-size: 0.95rem;
            color: #2c3e50;
        }
        
        .table tbody tr {
            transition: all 0.3s ease;
        }
        
        .table tbody tr:hover {
            background-color: rgba(78, 205, 196, 0.05);
            transform: translateY(-1px);
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
        }
        
        /* Button Styles */
        .btn {
            padding: 0.6rem 1.2rem;
            border-radius: 8px;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            transition: all 0.3s ease;
            font-size: 0.9rem;
        }
        
        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }
        
        .btn-primary:hover {
            background-color: #ff5252;
            border-color: #ff5252;
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(255,107,107,0.3);
        }
        
        .btn-secondary {
            background-color: var(--secondary-color);
            border-color: var(--secondary-color);
        }
        
        .btn-secondary:hover {
            background-color: #3dbeb6;
            border-color: #3dbeb6;
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(78,205,196,0.3);
        }
        
        .btn-info {
            background-color: var(--info-color);
            border-color: var(--info-color);
            color: white;
        }
        
        .btn-info:hover {
            background-color: #2980b9;
            border-color: #2980b9;
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(52,152,219,0.3);
        }
        
        .btn-success {
            background-color: var(--success-color);
            border-color: var(--success-color);
        }
        
        .btn-success:hover {
            background-color: #27ae60;
            border-color: #27ae60;
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(46,204,113,0.3);
        }
        
        .btn-warning {
            background-color: var(--warning-color);
            border-color: var(--warning-color);
            color: #000;
        }
        
        .btn-warning:hover {
            background-color: #f39c12;
            border-color: #f39c12;
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(241,196,15,0.3);
        }
        
        .btn-danger {
            background-color: var(--danger-color);
            border-color: var(--danger-color);
        }
        
        .btn-danger:hover {
            background-color: #c0392b;
            border-color: #c0392b;
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(231,76,60,0.3);
        }
        
        /* Badge Styles */
        .badge {
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: 500;
            font-size: 0.85rem;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .bg-success {
            background-color: var(--success-color) !important;
        }
        
        .bg-warning {
            background-color: var(--warning-color) !important;
        }
        
        .bg-danger {
            background-color: var(--danger-color) !important;
        }
        
        .bg-info {
            background-color: var(--info-color) !important;
        }
        
        /* Modal Styles */
        .modal-content {
            border-radius: 15px;
            border: none;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        
        .modal-header {
            background-color: var(--dark-color);
            color: white;
            border-radius: 15px 15px 0 0;
            padding: 1.5rem;
            border-bottom: none;
        }
        
        .modal-body {
            padding: 2rem;
        }
        
        .modal-footer {
            padding: 1.5rem;
            border-top: 1px solid rgba(0,0,0,0.05);
        }
        
        /* Form Styles */
        .form-control, .form-select {
            border-radius: 8px;
            border: 1px solid rgba(0,0,0,0.1);
            padding: 10px 15px;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(255,107,107,0.25);
        }
        
        /* Responsive Styles */
        @media (max-width: 991px) {
            .sidebar {
                left: -250px;
            }
            
            .sidebar.show {
                left: 0;
            }
            
            main {
                margin-left: 0;
            }
            
            .stat-card {
                margin-bottom: 20px;
            }
            
            .chart-container {
                height: 300px;
            }
        }
        
        @media (max-width: 768px) {
            .card-header {
                flex-direction: column;
                gap: 10px;
            }
            
            .input-group {
                width: 100% !important;
            }
            
            .table-responsive {
                margin: 0 -20px;
            }
            
            .btn-group {
                flex-wrap: wrap;
            }
            
            .btn-group .btn {
                margin: 2px;
            }
            
            .table td, .table th {
                padding: 0.75rem;
            }
            
            .btn {
                padding: 0.5rem 1rem;
            }
            
            .stat-card {
                margin-bottom: 1rem;
            }
            
            .chart-container {
                height: 300px;
                margin-bottom: 1rem;
            }
        }
        
        /* Animations */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .card, .stat-card, .chart-container {
            animation: fadeIn 0.5s ease-out;
        }
        
        /* Custom Scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }
        
        ::-webkit-scrollbar-track {
            background: var(--light-color);
        }
        
        ::-webkit-scrollbar-thumb {
            background: var(--primary-color);
            border-radius: 4px;
        }
        
        ::-webkit-scrollbar-thumb:hover {
            background: var(--secondary-color);
        }

        /* Estilos mejorados para el modal de nueva campaña */
        .modal-lg {
            max-width: 800px;
        }

        .modal-content {
            border-radius: 15px;
            border: none;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
            max-height: 90vh;
            overflow-y: auto;
        }

        .modal-header {
            background-color: var(--dark-color);
            color: white;
            border-radius: 15px 15px 0 0;
            padding: 1.5rem;
            border-bottom: none;
            position: sticky;
            top: 0;
            z-index: 1;
        }

        .modal-body {
            padding: 2rem;
            max-height: calc(90vh - 140px);
            overflow-y: auto;
        }

        .modal-footer {
            padding: 1.5rem;
            border-top: 1px solid #eee;
            position: sticky;
            bottom: 0;
            background: white;
            z-index: 1;
        }

        .form-label {
            font-weight: 500;
            color: var(--dark-color);
            margin-bottom: 0.5rem;
            font-size: 0.95rem;
        }

        .form-control, .form-select {
            border-radius: 8px;
            border: 1px solid #ddd;
            padding: 0.75rem 1rem;
            transition: all 0.3s ease;
            font-size: 0.95rem;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(255, 107, 107, 0.25);
        }

        .form-text {
            color: #666;
            font-size: 0.85rem;
            margin-top: 0.5rem;
        }

        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.3s ease;
            min-width: 120px;
        }

        .btn-secondary {
            background-color: #6c757d;
            border-color: #6c757d;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.3s ease;
            min-width: 120px;
        }

        /* Estilos para el editor de texto */
        #campaignContent {
            min-height: 200px;
            resize: vertical;
            max-height: 400px;
            overflow-y: auto;
            padding: 1rem;
            line-height: 1.6;
        }

        /* Estilos para los checkboxes de roles */
        .role-checkboxes {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 1rem;
            margin-top: 1rem;
        }

        .role-checkbox {
            display: flex;
            align-items: center;
            padding: 0.5rem;
            border: 1px solid #ddd;
            border-radius: 8px;
            transition: all 0.3s ease;
        }

        .role-checkbox:hover {
            background-color: #f8f9fa;
            border-color: var(--primary-color);
        }

        .role-checkbox input[type="checkbox"] {
            margin-right: 0.5rem;
        }

        /* Estilos responsivos mejorados */
        @media (max-width: 768px) {
            .modal-body {
                padding: 1rem;
            }

            .form-control, .form-select {
                padding: 0.5rem 0.75rem;
            }

            .btn-primary, .btn-secondary {
                padding: 0.5rem 1rem;
                width: 100%;
                margin-bottom: 0.5rem;
            }

            .role-checkboxes {
                grid-template-columns: 1fr;
            }

            #campaignContent {
                min-height: 150px;
                max-height: 300px;
            }
        }

        /* Estilos para el scrollbar del modal */
        .modal-body::-webkit-scrollbar {
            width: 8px;
        }

        .modal-body::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 4px;
        }

        .modal-body::-webkit-scrollbar-thumb {
            background: #888;
            border-radius: 4px;
        }

        .modal-body::-webkit-scrollbar-thumb:hover {
            background: #555;
        }

        /* Estilos para la interfaz de WhatsApp */
        .whatsapp-interface {
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            background: #f0f2f5;
            height: 500px;
            display: flex;
            flex-direction: column;
        }

        .whatsapp-header {
            background: #075E54;
            padding: 15px;
            color: white;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .whatsapp-header .profile-pic {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .whatsapp-header .profile-pic i {
            color: #075E54;
            font-size: 20px;
        }

        .whatsapp-header .contact-info {
            flex: 1;
        }

        .whatsapp-header .contact-info h6 {
            margin: 0;
            font-size: 16px;
        }

        .whatsapp-header .contact-info small {
            opacity: 0.8;
            font-size: 13px;
        }

        .whatsapp-messages {
            flex: 1;
            padding: 20px;
            overflow-y: auto;
            background: #E5DDD5;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .message {
            max-width: 65%;
            padding: 8px 12px;
            border-radius: 7.5px;
            position: relative;
            line-height: 1.4;
            word-wrap: break-word;
        }

        .message.received {
            align-self: flex-start;
            background: white;
            border-radius: 0 7.5px 7.5px 7.5px;
        }

        .message.sent {
            align-self: flex-end;
            background: #DCF8C6;
            border-radius: 7.5px 0 7.5px 7.5px;
        }

        .message .time {
            font-size: 11px;
            color: #667781;
            margin-top: 4px;
            text-align: right;
        }

        .whatsapp-input {
            background: #f0f2f5;
            padding: 10px;
            border-top: 1px solid #ddd;
            display: flex;
            align-items: flex-end;
            gap: 10px;
        }

        .whatsapp-input textarea {
            flex: 1;
            border: none;
            border-radius: 8px;
            padding: 9px 12px;
            resize: none;
            max-height: 100px;
            background: white;
            font-size: 14px;
            line-height: 1.4;
        }

        .whatsapp-input textarea:focus {
            outline: none;
            box-shadow: 0 0 0 1px #075E54;
        }

        .whatsapp-input .btn {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            padding: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #075E54;
            border: none;
            color: white;
            transition: all 0.3s ease;
        }

        .whatsapp-input .btn:hover {
            background: #128C7E;
            transform: scale(1.05);
        }

        .whatsapp-input .btn i {
            font-size: 20px;
        }

        /* Estilos para el scrollbar del chat */
        .whatsapp-messages::-webkit-scrollbar {
            width: 6px;
        }

        .whatsapp-messages::-webkit-scrollbar-track {
            background: transparent;
        }

        .whatsapp-messages::-webkit-scrollbar-thumb {
            background: #888;
            border-radius: 3px;
        }

        .whatsapp-messages::-webkit-scrollbar-thumb:hover {
            background: #555;
        }

        /* Animación para nuevos mensajes */
        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .message {
            animation: slideIn 0.3s ease-out;
        }

        /* Estilos para la interfaz de email */
        .email-interface {
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            background: #f8f9fa;
            height: 500px;
            display: flex;
            flex-direction: column;
        }

        .email-header {
            background: #007bff;
            padding: 15px;
            color: white;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .email-header .profile-pic {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .email-header .profile-pic i {
            color: #007bff;
            font-size: 20px;
        }

        .email-header .contact-info {
            flex: 1;
        }

        .email-header .contact-info h6 {
            margin: 0;
            font-size: 16px;
        }

        .email-header .contact-info small {
            opacity: 0.8;
            font-size: 13px;
        }

        .email-content {
            flex: 1;
            padding: 20px;
            overflow-y: auto;
            background: #fff;
        }

        .email-form {
            max-width: 100%;
        }

        .email-form .form-control {
            border-radius: 8px;
            border: 1px solid #ddd;
            padding: 10px;
            font-size: 14px;
        }

        .email-form .form-control:focus {
            border-color: #007bff;
            box-shadow: 0 0 0 0.2rem rgba(0,123,255,0.25);
        }

        .email-form textarea {
            resize: none;
            min-height: 150px;
        }

        .email-form .btn-primary {
            background-color: #007bff;
            border-color: #007bff;
            padding: 10px 20px;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .email-form .btn-primary:hover {
            background-color: #0056b3;
            border-color: #0056b3;
            transform: translateY(-1px);
        }

        /* Estilos mejorados para los botones de las tablas */
        .table .btn-group {
            display: flex;
            gap: 0.5rem;
            flex-wrap: nowrap;
        }

        .table .btn {
            padding: 0.5rem 1rem;
            font-size: 0.85rem;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            transition: all 0.3s ease;
            min-width: 40px;
            justify-content: center;
        }

        .table .btn i, 
        .table .btn iconify-icon {
            font-size: 1rem;
        }

        .table .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }

        .table .btn-primary:hover {
            background-color: #ff5252;
            border-color: #ff5252;
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(255,107,107,0.3);
        }

        .table .btn-info {
            background-color: var(--info-color);
            border-color: var(--info-color);
            color: white;
        }

        .table .btn-info:hover {
            background-color: #2980b9;
            border-color: #2980b9;
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(52,152,219,0.3);
        }

        .table .btn-success {
            background-color: var(--success-color);
            border-color: var(--success-color);
        }

        .table .btn-success:hover {
            background-color: #27ae60;
            border-color: #27ae60;
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(46,204,113,0.3);
        }

        .table .btn-warning {
            background-color: var(--warning-color);
            border-color: var(--warning-color);
            color: #000;
        }

        .table .btn-warning:hover {
            background-color: #f39c12;
            border-color: #f39c12;
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(241,196,15,0.3);
        }

        .table .btn-danger {
            background-color: var(--danger-color);
            border-color: var(--danger-color);
        }

        .table .btn-danger:hover {
            background-color: #c0392b;
            border-color: #c0392b;
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(231,76,60,0.3);
        }

        /* Estilos para los estados en las tablas */
        .table .status-badge {
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: 500;
            font-size: 0.85rem;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .table .text-success {
            color: var(--success-color) !important;
            font-weight: 500;
        }

        .table .text-warning {
            color: var(--warning-color) !important;
            font-weight: 500;
        }

        /* Estilos responsivos para las tablas */
        @media (max-width: 768px) {
            .table-container {
                margin: 0 -1rem;
                border-radius: 0;
            }
            
            .table td, 
            .table th {
                padding: 1rem;
            }
            
            .table .btn-group {
                flex-direction: column;
                gap: 0.5rem;
            }
            
            .table .btn {
                width: 100%;
                justify-content: center;
            }
        }

        /* Estilos para las tarjetas de conexión */
        .social-connection-card {
            background: #fff;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
        }

        .social-connection-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }

        .social-connection-card .badge {
            font-size: 0.9rem;
            padding: 8px 12px;
        }

        .social-connection-card .btn {
            transition: all 0.3s ease;
        }

        .social-connection-card .btn:hover {
            transform: translateY(-2px);
        }
    </style>
    <!-- Facebook SDK -->
    <script async defer crossorigin="anonymous" src="https://connect.facebook.net/es_LA/sdk.js#xfbml=1&version=v18.0&appId=TU_APP_ID" nonce="random_nonce"></script>
</head>
<body>
    <!-- Navbar para móviles -->
    <nav class="navbar navbar-expand-xl navbar-dark bg-dark d-xl-none fixed-top">
        <div class="container-fluid">
            <a class="navbar-brand" href="#">
                <img src="../images/logo.jpeg" alt="logo" height="40">
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#sidebar">
                <iconify-icon icon="mdi:menu" class="text-white"></iconify-icon>
            </button>
        </div>
    </nav>

    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <nav id="sidebar" class="col-xl-2 d-none d-xl-block sidebar">
                <div class="position-sticky">
                    <div class="text-center py-4">
                        <img src="../images/logo.jpeg" alt="logo" height="60" class="rounded-circle">
                    </div>
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link" href="index.php">
                                <iconify-icon icon="mdi:view-dashboard"></iconify-icon>
                                Inicio
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="users.php">
                                <iconify-icon icon="mdi:account-group"></iconify-icon>
                                Usuarios
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="veterinarios.php">
                                <iconify-icon icon="mdi:doctor"></iconify-icon>
                                Veterinarios
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="products.php">
                                <iconify-icon icon="mdi:package-variant"></iconify-icon>
                                <span>Productos</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="memberships.php">
                                <i class="fas fa-id-card"></i>
                                <span>Membresías</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="marketing.php">
                                <iconify-icon icon="mdi:bullhorn"></iconify-icon>
                                Marketing
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="chat.php">
                                <iconify-icon icon="mdi:bullhorn"></iconify-icon>
                                Chat
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="pets.php">
                                <iconify-icon icon="mdi:paw"></iconify-icon>
                                Mascotas
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="blog.php">
                                <iconify-icon icon="mdi:post"></iconify-icon>
                                Blog
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="orders.php">
                                <iconify-icon icon="mdi:cart"></iconify-icon>
                                Pedidos
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="../logout.php">
                                <iconify-icon icon="mdi:logout"></iconify-icon>
                                Cerrar Sesión
                            </a>
                        </li>
                    </ul>
                </div>
            </nav>

            <!-- Contenido principal -->
            <main class="col-lg-10 ms-lg-auto px-4 py-5">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>Marketing</h2>
                    <div class="btn-group">
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newCampaignModal">
                            <iconify-icon icon="mdi:plus"></iconify-icon>
                            Nueva Campaña
                        </button>
                        <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#newSocialMediaModal">
                            <iconify-icon icon="mdi:share-variant"></iconify-icon>
                            Nueva Campaña Social
                        </button>
                    </div>
                </div>

                <!-- Tarjetas de estadísticas -->
                <div class="row mb-4">
                    <div class="col-md-3 mb-4">
                        <div class="card stat-card">
                            <div class="card-body">
                                <h5 class="card-title">Campañas Activas</h5>
                                <div class="stat-number"><?php echo $active_campaigns; ?></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-4">
                        <div class="card stat-card">
                            <div class="card-body">
                                <h5 class="card-title">Tasa de Apertura</h5>
                                <div class="stat-number"><?php echo number_format($open_rate, 1); ?>%</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-4">
                        <div class="card stat-card">
                            <div class="card-body">
                                <h5 class="card-title">Tasa de Clic</h5>
                                <div class="stat-number"><?php echo number_format($click_rate, 1); ?>%</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3 mb-4">
                        <div class="card stat-card">
                            <div class="card-body">
                                <h5 class="card-title">Suscriptores</h5>
                                <div class="stat-number"><?php echo $total_subscribers; ?></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Gráficas y tablas -->
                <div class="row">
                    <!-- Gráfica de campañas por tipo -->
                    <div class="col-md-6">
                        <div class="chart-container">
                            <div class="d-flex justify-content-between align-items-center mb-4">
                                <h3 class="card-title mb-0">Campañas por Tipo</h3>
                                <select class="form-select form-select-sm" id="campaignTypeFilter" style="width: auto;">
                                    <option value="all">Todos los tipos</option>
                                    <?php foreach ($campaigns_by_type as $type): ?>
                                        <option value="<?php echo htmlspecialchars($type['campaign_type']); ?>">
                                            <?php echo htmlspecialchars(ucfirst($type['campaign_type'])); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="chart-wrapper">
                                <canvas id="campaignTypeChart"></canvas>
                            </div>
                        </div>
                    </div>

                    <!-- Gráfica de campañas por estado -->
                    <div class="col-md-6">
                        <div class="chart-container">
                            <div class="d-flex justify-content-between align-items-center mb-4">
                                <h3 class="card-title mb-0">Campañas por Estado</h3>
                                <select class="form-select form-select-sm" id="campaignStatusFilter" style="width: auto;">
                                    <option value="all">Todos los estados</option>
                                    <?php foreach ($campaigns_by_status as $status): ?>
                                        <option value="<?php echo htmlspecialchars($status['status']); ?>">
                                            <?php echo htmlspecialchars(ucfirst($status['status'])); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="chart-wrapper">
                                <canvas id="campaignStatusChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tabla de últimas campañas -->
                <div class="row mt-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="card-title mb-0">Últimas Campañas</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Nombre</th>
                                                <th>Tipo</th>
                                                <th>Asunto</th>
                                                <th>Destinatario</th>
                                                <th>Fecha de Envío</th>
                                                <th>Estado</th>
                                                <th>Acciones</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($recent_campaigns as $campaign): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($campaign['campaign_name']); ?></td>
                                                <td><?php echo htmlspecialchars(ucfirst($campaign['campaign_type'])); ?></td>
                                                <td><?php echo htmlspecialchars($campaign['subject']); ?></td>
                                                <td><?php echo htmlspecialchars(ucfirst($campaign['recipient_type'])); ?></td>
                                                <td><?php echo date('d/m/Y H:i', strtotime($campaign['scheduled_date'])); ?></td>
                                                <td>
                                                    <span class="badge bg-<?php 
                                                        echo $campaign['status'] === 'sent' ? 'success' : 
                                                            ($campaign['status'] === 'scheduled' ? 'warning' : 'danger'); 
                                                    ?>">
                                                        <?php echo ucfirst($campaign['status']); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <button class="btn btn-sm btn-primary" onclick="editCampaign(<?php echo $campaign['id']; ?>)">
                                                        <iconify-icon icon="mdi:pencil"></iconify-icon>
                                                    </button>
                                                    <button class="btn btn-sm btn-danger" onclick="deleteCampaign(<?php echo $campaign['id']; ?>)">
                                                        <iconify-icon icon="mdi:delete"></iconify-icon>
                                                    </button>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Campañas de Redes Sociales -->
                <div class="row mt-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="card-title mb-0">Campañas de Redes Sociales</h5>
                                <div class="btn-group">
                                    <button class="btn btn-sm btn-outline-primary" onclick="filterSocialCampaigns('all')">
                                        Todas
                                    </button>
                                    <button class="btn btn-sm btn-outline-primary" onclick="filterSocialCampaigns('facebook')">
                                        <i class="fab fa-facebook"></i> Facebook
                                    </button>
                                    <button class="btn btn-sm btn-outline-primary" onclick="filterSocialCampaigns('instagram')">
                                        <i class="fab fa-instagram"></i> Instagram
                                    </button>
                                    <button class="btn btn-sm btn-outline-primary" onclick="filterSocialCampaigns('tiktok')">
                                        <i class="fab fa-tiktok"></i> TikTok
                                    </button>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Título</th>
                                                <th>Plataforma</th>
                                                <th>Tipo</th>
                                                <th>Fecha Programada</th>
                                                <th>Estado</th>
                                                <th>Vista Previa</th>
                                                <th>Acciones</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php
                                            try {
                                                $stmt = $conn->query("
                                                    SELECT * FROM social_media_campaigns 
                                                    ORDER BY scheduled_date DESC
                                                ");
                                                while ($campaign = $stmt->fetch(PDO::FETCH_ASSOC)):
                                            ?>
                                            <tr class="social-campaign" data-platform="<?php echo $campaign['platform']; ?>">
                                                <td><?php echo htmlspecialchars($campaign['title']); ?></td>
                                                <td>
                                                    <i class="fab fa-<?php echo $campaign['platform']; ?>"></i>
                                                    <?php echo ucfirst($campaign['platform']); ?>
                                                </td>
                                                <td><?php echo ucfirst($campaign['media_type']); ?></td>
                                                <td><?php echo date('d/m/Y H:i', strtotime($campaign['scheduled_date'])); ?></td>
                                                <td>
                                                    <span class="badge bg-<?php 
                                                        echo $campaign['status'] === 'published' ? 'success' : 
                                                            ($campaign['status'] === 'scheduled' ? 'warning' : 
                                                            ($campaign['status'] === 'draft' ? 'info' : 'danger')); 
                                                    ?>">
                                                        <?php echo ucfirst($campaign['status']); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <button class="btn btn-sm btn-info" onclick="previewCampaign(<?php echo $campaign['id']; ?>)">
                                                        <i class="fas fa-eye"></i>
                                                    </button>
                                                </td>
                                                <td>
                                                    <div class="btn-group">
                                                        <button class="btn btn-sm btn-primary" onclick="editSocialCampaign(<?php echo $campaign['id']; ?>)">
                                                            <i class="fas fa-edit"></i>
                                                        </button>
                                                        <button class="btn btn-sm btn-success" onclick="publishCampaign(<?php echo $campaign['id']; ?>)">
                                                            <i class="fas fa-share"></i>
                                                        </button>
                                                        <button class="btn btn-sm btn-danger" onclick="deleteSocialCampaign(<?php echo $campaign['id']; ?>)">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                            <?php
                                                endwhile;
                                            } catch (PDOException $e) {
                                                echo "<tr><td colspan='7' class='text-center'>Error al cargar las campañas</td></tr>";
                                            }
                                            ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Mensajes de Usuarios -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Mensajes de Usuarios</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Nombre</th>
                                        <th>Email</th>
                                        <th>Teléfono</th>
                                        <th>Asunto</th>
                                        <th>Fecha</th>
                                        <th>Estado</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    try {
                                        $stmt = $conn->query("SELECT * FROM messages ORDER BY created_at DESC");
                                        while ($message = $stmt->fetch(PDO::FETCH_ASSOC)) {
                                            $statusClass = $message['status'] == 1 ? 'text-success' : 'text-warning';
                                            $statusText = $message['status'] == 1 ? 'Leído' : 'No leído';
                                            ?>
                                            <tr>
                                                <td><?php echo $message['id']; ?></td>
                                                <td><?php echo htmlspecialchars($message['fullname']); ?></td>
                                                <td><?php echo htmlspecialchars($message['email']); ?></td>
                                                <td><?php echo htmlspecialchars($message['phone']); ?></td>
                                                <td><?php echo htmlspecialchars($message['subject']); ?></td>
                                                <td><?php echo date('d/m/Y H:i', strtotime($message['created_at'])); ?></td>
                                                <td><span class="<?php echo $statusClass; ?>"><?php echo $statusText; ?></span></td>
                                                <td>
                                                    <div class="btn-group" role="group">
                                                        <button type="button" class="btn btn-sm btn-info text-white" onclick="viewMessage(<?php echo $message['id']; ?>)">
                                                            <i class="fas fa-eye"></i> Ver
                                                        </button>
                                                        <button type="button" class="btn btn-sm btn-success" onclick="respondWhatsApp('<?php echo htmlspecialchars($message['phone']); ?>')">
                                                            <i class="fab fa-whatsapp"></i> WhatsApp
                                                        </button>
                                                        <button type="button" class="btn btn-sm btn-primary" onclick="respondEmail('<?php echo htmlspecialchars($message['email']); ?>')">
                                                            <i class="fas fa-envelope"></i> Email
                                                        </button>
                                                        <button type="button" class="btn btn-sm btn-warning" onclick="markAsRead(<?php echo $message['id']; ?>)">
                                                            <i class="fas fa-check"></i> Leído
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                            <?php
                                        }
                                    } catch(PDOException $e) {
                                        echo "<tr><td colspan='8' class='text-center'>Error al cargar los mensajes</td></tr>";
                                    }
                                    ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="row mb-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="card-title mb-0">Conexiones de Redes Sociales</h5>
                                <button class="btn btn-primary" onclick="refreshConnections()">
                                    <i class="fas fa-sync-alt"></i> Actualizar
                                </button>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <!-- Facebook -->
                                    <div class="col-md-4 mb-4">
                                        <div class="social-connection-card">
                                            <div class="d-flex align-items-center mb-3">
                                                <i class="fab fa-facebook fa-2x text-primary me-3"></i>
                                                <h6 class="mb-0">Facebook</h6>
                                            </div>
                                            <div id="facebookStatus" class="mb-3">
                                                <span class="badge bg-danger">No conectado</span>
                                            </div>
                                            <button class="btn btn-outline-primary w-100" onclick="connectSocialMedia('facebook')">
                                                <i class="fab fa-facebook me-2"></i>Conectar Facebook
                                            </button>
                                        </div>
                                    </div>

                                    <!-- Instagram -->
                                    <div class="col-md-4 mb-4">
                                        <div class="social-connection-card">
                                            <div class="d-flex align-items-center mb-3">
                                                <i class="fab fa-instagram fa-2x text-danger me-3"></i>
                                                <h6 class="mb-0">Instagram</h6>
                                            </div>
                                            <div id="instagramStatus" class="mb-3">
                                                <span class="badge bg-danger">No conectado</span>
                                            </div>
                                            <button class="btn btn-outline-danger w-100" onclick="connectSocialMedia('instagram')">
                                                <i class="fab fa-instagram me-2"></i>Conectar Instagram
                                            </button>
                                        </div>
                                    </div>

                                    <!-- TikTok -->
                                    <div class="col-md-4 mb-4">
                                        <div class="social-connection-card">
                                            <div class="d-flex align-items-center mb-3">
                                                <i class="fab fa-tiktok fa-2x text-dark me-3"></i>
                                                <h6 class="mb-0">TikTok</h6>
                                            </div>
                                            <div id="tiktokStatus" class="mb-3">
                                                <span class="badge bg-danger">No conectado</span>
                                            </div>
                                            <button class="btn btn-outline-dark w-100" onclick="connectSocialMedia('tiktok')">
                                                <i class="fab fa-tiktok me-2"></i>Conectar TikTok
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Modal para nueva campaña -->
    <div class="modal fade" id="newCampaignModal" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-bullhorn me-2"></i>
                        Nueva Campaña
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="newCampaignForm">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-label">Nombre de la Campaña</label>
                                    <input type="text" class="form-control" name="name" required 
                                           placeholder="Ingresa un nombre descriptivo">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-label">Tipo de Campaña</label>
                                    <select class="form-select" name="type" required>
                                        <option value="">Selecciona un tipo</option>
                                        <option value="email">Email</option>
                                        <option value="sms">SMS</option>
                                        <option value="push">Notificación Push</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="form-group mt-3">
                            <label class="form-label">Asunto</label>
                            <input type="text" class="form-control" name="subject" required 
                                   placeholder="Ingresa el asunto del mensaje">
                        </div>

                        <div class="form-group mt-3">
                            <label class="form-label">Contenido</label>
                            <textarea class="form-control" name="content" id="campaignContent" required
                                      placeholder="Escribe el contenido de tu campaña aquí..."></textarea>
                        </div>

                        <div class="form-group mt-3">
                            <label class="form-label">Destinatarios</label>
                            <div class="role-checkboxes">
                                <div class="role-checkbox">
                                    <input type="checkbox" name="roles[]" value="1" id="role_admin">
                                    <label for="role_admin">Administradores</label>
                                </div>
                                <div class="role-checkbox">
                                    <input type="checkbox" name="roles[]" value="2" id="role_veterinario">
                                    <label for="role_veterinario">Veterinarios</label>
                                </div>
                                <div class="role-checkbox">
                                    <input type="checkbox" name="roles[]" value="3" id="role_cliente">
                                    <label for="role_cliente">Clientes</label>
                                </div>
                            </div>
                        </div>

                        <div class="form-group mt-3">
                            <label class="form-label">Fecha de Envío</label>
                            <input type="datetime-local" class="form-control" name="scheduled_date" required>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times me-2"></i>Cancelar
                    </button>
                    <button type="button" class="btn btn-primary" onclick="saveCampaign()">
                        <i class="fas fa-save me-2"></i>Guardar Campaña
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal para ver campaña -->
    <div class="modal fade" id="viewCampaignModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Ver Campaña</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div id="campaignDetails"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal para ver mensaje -->
    <div class="modal fade" id="messageModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Detalles del Mensaje</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-8">
                            <div id="messageDetails" class="mb-4"></div>
                            <div class="card">
                                <div class="card-body p-0">
                                    <!-- Interfaz de WhatsApp -->
                                    <div class="whatsapp-interface" style="display: none;">
                                        <div class="whatsapp-header">
                                            <div class="profile-pic">
                                                <i class="fab fa-whatsapp"></i>
                                            </div>
                                            <div class="contact-info">
                                                <h6>WhatsApp</h6>
                                                <small id="whatsappNumber"></small>
                                            </div>
                                        </div>
                                        <div class="whatsapp-messages" id="whatsappChat">
                                            <!-- Los mensajes se agregarán aquí dinámicamente -->
                                        </div>
                                        <div class="whatsapp-input">
                                            <textarea id="responseMessage" placeholder="Escribe un mensaje..." rows="1"></textarea>
                                            <button class="btn" onclick="sendWhatsAppMessage()">
                                                <i class="fab fa-whatsapp"></i>
                                            </button>
                                        </div>
                                    </div>

                                    <!-- Interfaz de Email -->
                                    <div class="email-interface">
                                        <div class="email-header">
                                            <div class="profile-pic">
                                                <i class="fas fa-envelope"></i>
                                            </div>
                                            <div class="contact-info">
                                                <h6>Correo Electrónico</h6>
                                                <small id="emailAddress"></small>
                                            </div>
                                        </div>
                                        <div class="email-content">
                                            <div class="email-form">
                                                <div class="form-group mb-3">
                                                    <label class="form-label">Asunto</label>
                                                    <input type="text" class="form-control" id="emailSubject" placeholder="Asunto del correo">
                                                </div>
                                                <div class="form-group mb-3">
                                                    <label class="form-label">Mensaje</label>
                                                    <textarea class="form-control" id="emailMessage" rows="6" placeholder="Escribe tu mensaje aquí..."></textarea>
                                                </div>
                                                <div class="form-group">
                                                    <button class="btn btn-primary w-100" onclick="sendEmailMessage()">
                                                        <i class="fas fa-paper-plane me-2"></i>Enviar Correo
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card">
                                <div class="card-body">
                                    <h6 class="card-title">Información del Contacto</h6>
                                    <div id="contactInfo"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal para nueva campaña de redes sociales -->
    <div class="modal fade" id="newSocialMediaModal" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-share-alt me-2"></i>
                        Nueva Campaña en Redes Sociales
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="newSocialMediaForm">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-label">Título</label>
                                    <input type="text" class="form-control" name="title" required 
                                           placeholder="Ingresa un título atractivo">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-label">Plataformas</label>
                                    <div class="platform-checkboxes">
                                        <div class="form-check mb-2">
                                            <input class="form-check-input" type="checkbox" name="platforms[]" value="facebook" id="platformFacebook">
                                            <label class="form-check-label" for="platformFacebook">
                                                <i class="fab fa-facebook text-primary"></i> Facebook
                                            </label>
                                        </div>
                                        <div class="form-check mb-2">
                                            <input class="form-check-input" type="checkbox" name="platforms[]" value="instagram" id="platformInstagram">
                                            <label class="form-check-label" for="platformInstagram">
                                                <i class="fab fa-instagram text-danger"></i> Instagram
                                            </label>
                                        </div>
                                        <div class="form-check mb-2">
                                            <input class="form-check-input" type="checkbox" name="platforms[]" value="tiktok" id="platformTiktok">
                                            <label class="form-check-label" for="platformTiktok">
                                                <i class="fab fa-tiktok"></i> TikTok
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="form-group mt-3">
                            <label class="form-label">Descripción</label>
                            <textarea class="form-control" name="description" rows="4" required
                                      placeholder="Escribe la descripción de tu publicación..."></textarea>
                        </div>

                        <div class="form-group mt-3">
                            <label class="form-label">Etiquetas</label>
                            <input type="text" class="form-control" name="tags" 
                                   placeholder="Ingresa las etiquetas separadas por comas">
                            <small class="form-text text-muted">Ejemplo: mascotas, perros, gatos, veterinaria</small>
                        </div>

                        <div class="form-group mt-3">
                            <label class="form-label">Tipo de Contenido</label>
                            <select class="form-select" name="media_type" required onchange="toggleMediaInput(this.value)">
                                <option value="">Selecciona el tipo de contenido</option>
                                <option value="image">Imagen</option>
                                <option value="text">Texto con Fondo</option>
                            </select>
                        </div>

                        <div id="imageInput" class="form-group mt-3" style="display: none;">
                            <label class="form-label">Imagen</label>
                            <input type="file" class="form-control" name="media" accept="image/*">
                            <small class="form-text text-muted">Formatos permitidos: JPG, PNG, GIF. Tamaño máximo: 5MB</small>
                        </div>

                        <div id="textInput" class="form-group mt-3" style="display: none;">
                            <label class="form-label">Texto</label>
                            <textarea class="form-control" name="text_content" rows="4"
                                      placeholder="Escribe el texto que aparecerá sobre el fondo..."></textarea>
                            
                            <label class="form-label mt-3">Tipo de Fondo</label>
                            <select class="form-select" name="background_type">
                                <option value="paw_prints">Huellas de Mascotas</option>
                                <option value="solid">Color Sólido</option>
                                <option value="gradient">Degradado</option>
                            </select>
                        </div>

                        <div class="form-group mt-3">
                            <label class="form-label">Fecha de Publicación</label>
                            <input type="datetime-local" class="form-control" name="scheduled_date" required>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times me-2"></i>Cancelar
                    </button>
                    <button type="button" class="btn btn-primary" onclick="saveSocialMediaCampaign()">
                        <i class="fas fa-save me-2"></i>Guardar Campaña
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/dashboard.js"></script>
    <script>
        // Inicializar gráfica de campañas por tipo
        const campaignTypeCtx = document.getElementById('campaignTypeChart').getContext('2d');
        new Chart(campaignTypeCtx, {
            type: 'pie',
            data: {
                labels: <?php echo json_encode(array_column($campaigns_by_type, 'campaign_type')); ?>,
                datasets: [{
                    data: <?php echo json_encode(array_column($campaigns_by_type, 'sent')); ?>,
                    backgroundColor: ['#FF6B6B', '#4ECDC4', '#FFA500', '#9B59B6'],
                    borderColor: ['#FF6B6B', '#4ECDC4', '#FFA500', '#9B59B6'],
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'right',
                        labels: {
                            padding: 20,
                            font: {
                                size: 12
                            }
                        }
                    },
                    title: {
                        display: true,
                        text: 'Distribución de Campañas por Tipo',
                        font: {
                            size: 14
                        },
                        padding: {
                            bottom: 20
                        }
                    }
                }
            }
        });

        // Inicializar gráfica de campañas por estado
        const campaignStatusCtx = document.getElementById('campaignStatusChart').getContext('2d');
        new Chart(campaignStatusCtx, {
            type: 'pie',
            data: {
                labels: <?php echo json_encode(array_column($campaigns_by_status, 'status')); ?>,
                datasets: [{
                    data: <?php echo json_encode(array_column($campaigns_by_status, 'total')); ?>,
                    backgroundColor: ['#FF6B6B', '#4ECDC4', '#FFA500'],
                    borderColor: ['#FF6B6B', '#4ECDC4', '#FFA500'],
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'right',
                        labels: {
                            padding: 20,
                            font: {
                                size: 12
                            }
                        }
                    },
                    title: {
                        display: true,
                        text: 'Distribución de Campañas por Estado',
                        font: {
                            size: 14
                        },
                        padding: {
                            bottom: 20
                        }
                    }
                }
            }
        });

        // Funciones para manejar campañas
        function saveCampaign() {
            const form = document.getElementById('newCampaignForm');
            const formData = new FormData(form);

            fetch('process_marketing.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert(data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error al guardar la campaña');
            });
        }

        function viewCampaign(id) {
            fetch(`get_campaign.php?id=${id}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const campaign = data.campaign;
                    document.getElementById('campaignDetails').innerHTML = `
                        <h6>Nombre</h6>
                        <p>${campaign.name}</p>
                        <h6>Tipo</h6>
                        <p>${campaign.type}</p>
                        <h6>Asunto</h6>
                        <p>${campaign.subject}</p>
                        <h6>Contenido</h6>
                        <p>${campaign.content}</p>
                        <h6>Fecha de Envío</h6>
                        <p>${campaign.send_date}</p>
                        <h6>Estado</h6>
                        <p>${campaign.status}</p>
                    `;
                    new bootstrap.Modal(document.getElementById('viewCampaignModal')).show();
                } else {
                    alert(data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error al cargar la campaña');
            });
        }

        function sendCampaign(id) {
            if (confirm('¿Estás seguro de que deseas enviar esta campaña?')) {
                fetch('process_marketing.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `action=send_campaign&id=${id}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert(data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error al enviar la campaña');
                });
            }
        }

        function deleteCampaign(id) {
            if (confirm('¿Estás seguro de que deseas eliminar esta campaña?')) {
                fetch('process_marketing.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `action=delete_campaign&id=${id}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert(data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error al eliminar la campaña');
                });
            }
        }

        let currentMessage = null;

        function showWhatsAppInterface() {
            document.querySelector('.whatsapp-interface').style.display = 'block';
            document.querySelector('.email-interface').style.display = 'none';
            document.getElementById('whatsappNumber').textContent = currentMessage.phone;
            document.getElementById('whatsappChat').innerHTML = `
                <div class="message received mb-3">
                    <div class="message-content">
                        ${currentMessage.message}
                    </div>
                </div>
            `;
        }

        function sendWhatsAppMessage() {
            const messageInput = document.getElementById('responseMessage');
            const message = messageInput.value.trim();
            
            if (!message) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Atención',
                    text: 'Por favor, escribe un mensaje antes de enviar'
                });
                return;
            }

            const chat = document.getElementById('whatsappChat');
            const currentTime = new Date().toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'});
            
            // Agregar el mensaje al chat
            chat.innerHTML += `
                <div class="message sent">
                    <div class="message-content">
                        ${message}
                        <div class="time">${currentTime}</div>
                    </div>
                </div>
            `;

            // Limpiar el campo de mensaje
            messageInput.value = '';
            
            // Ajustar altura del textarea
            messageInput.style.height = 'auto';
            
            // Hacer scroll al final del chat
            chat.scrollTop = chat.scrollHeight;

            // Limpiar el número de teléfono (eliminar caracteres no numéricos)
            const phoneNumber = currentMessage.phone.replace(/\D/g, '');
            
            // Crear la URL de WhatsApp con el formato correcto
            const whatsappUrl = `https://wa.me/${phoneNumber}?text=${encodeURIComponent(message)}`;
            
            // Abrir WhatsApp en una nueva pestaña
            window.open(whatsappUrl, '_blank');

            // Mostrar mensaje de éxito
            Swal.fire({
                icon: 'success',
                title: 'Mensaje Enviado',
                text: 'Tu mensaje ha sido enviado por WhatsApp',
                timer: 2000,
                showConfirmButton: false
            });
        }

        // Ajustar altura del textarea automáticamente
        document.getElementById('responseMessage').addEventListener('input', function() {
            this.style.height = 'auto';
            this.style.height = (this.scrollHeight) + 'px';
        });

        function viewMessage(id) {
            fetch('get_message.php?id=' + id)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        currentMessage = data.message;
                        document.getElementById('messageDetails').innerHTML = `
                            <h6 class="mb-3">Mensaje Original</h6>
                            <p class="mb-3">${currentMessage.message}</p>
                            <small class="text-muted">
                                <strong>Asunto:</strong> ${currentMessage.subject}<br>
                                <strong>Fecha:</strong> ${new Date(currentMessage.created_at).toLocaleString()}
                            </small>
                        `;

                        document.getElementById('contactInfo').innerHTML = `
                            <p><strong>Nombre:</strong> ${currentMessage.fullname}</p>
                            <p><strong>Email:</strong> ${currentMessage.email}</p>
                            <p><strong>Teléfono:</strong> ${currentMessage.phone}</p>
                        `;

                        new bootstrap.Modal(document.getElementById('messageModal')).show();
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: data.message
                        });
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Error al cargar el mensaje'
                    });
                });
        }

        function sendEmailMessage() {
            const subject = document.getElementById('emailSubject').value.trim();
            const message = document.getElementById('emailMessage').value.trim();
            
            if (!subject || !message) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Atención',
                    text: 'Por favor, completa todos los campos del correo'
                });
                return;
            }

            // Crear el enlace mailto con los parámetros codificados
            const mailtoLink = `mailto:${currentMessage.email}?subject=${encodeURIComponent(subject)}&body=${encodeURIComponent(message)}`;
            
            // Abrir el cliente de correo predeterminado
            window.location.href = mailtoLink;

            // Mostrar mensaje de éxito
            Swal.fire({
                icon: 'success',
                title: 'Correo Preparado',
                text: 'El correo se abrirá en tu cliente de correo predeterminado',
                timer: 2000,
                showConfirmButton: false
            });
        }

        function respondWhatsApp(phone) {
            currentMessage = { phone: phone };
            document.getElementById('whatsappNumber').textContent = phone;
            document.getElementById('whatsappChat').innerHTML = `
                <div class="message received">
                    <div class="message-content">
                        Hola, ¿en qué puedo ayudarte?
                        <div class="time">${new Date().toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'})}</div>
                    </div>
                </div>
            `;
            new bootstrap.Modal(document.getElementById('messageModal')).show();
        }

        function respondEmail(email) {
            currentMessage = { email: email };
            document.getElementById('emailAddress').textContent = email;
            document.getElementById('emailSubject').value = `Re: ${currentMessage.subject || 'Mensaje de Waggy'}`;
            document.getElementById('emailMessage').value = '';
            
            // Ocultar interfaz de WhatsApp y mostrar interfaz de email
            document.querySelector('.whatsapp-interface').style.display = 'none';
            document.querySelector('.email-interface').style.display = 'block';
            
            new bootstrap.Modal(document.getElementById('messageModal')).show();
        }

        function markAsRead(id) {
            fetch('mark_message_read.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ id: id })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Éxito',
                        text: 'Mensaje marcado como leído',
                        timer: 1500,
                        showConfirmButton: false
                    }).then(() => {
                        location.reload();
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: data.message
                    });
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Error al marcar el mensaje como leído'
                });
            });
        }

        function toggleMediaInput(type) {
            const imageInput = document.getElementById('imageInput');
            const textInput = document.getElementById('textInput');
            
            if (type === 'image') {
                imageInput.style.display = 'block';
                textInput.style.display = 'none';
            } else if (type === 'text') {
                imageInput.style.display = 'none';
                textInput.style.display = 'block';
            } else {
                imageInput.style.display = 'none';
                textInput.style.display = 'none';
            }
        }

        function saveSocialMediaCampaign() {
            const form = document.getElementById('newSocialMediaForm');
            const formData = new FormData(form);
            
            // Validar que al menos una plataforma esté seleccionada
            const platforms = formData.getAll('platforms[]');
            if (platforms.length === 0) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Atención',
                    text: 'Debes seleccionar al menos una plataforma'
                });
                return;
            }

            // Verificar que las plataformas seleccionadas estén conectadas
            const unconnectedPlatforms = platforms.filter(platform => {
                const statusElement = document.getElementById(`${platform}Status`);
                return statusElement.querySelector('.badge').classList.contains('bg-danger');
            });

            if (unconnectedPlatforms.length > 0) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Plataformas no conectadas',
                    text: `Debes conectar las siguientes plataformas antes de continuar: ${unconnectedPlatforms.join(', ')}`,
                    confirmButtonText: 'Conectar ahora',
                    showCancelButton: true,
                    cancelButtonText: 'Cancelar'
                }).then((result) => {
                    if (result.isConfirmed) {
                        unconnectedPlatforms.forEach(platform => {
                            connectSocialMedia(platform);
                        });
                    }
                });
                return;
            }

            // Mostrar indicador de carga
            Swal.fire({
                title: 'Guardando campaña...',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            fetch('process_social_media.php', {
                method: 'POST',
                body: formData
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Error en la respuesta del servidor');
                }
                return response.json();
            })
            .then(data => {
                if (data.success) {
                    Swal.fire({
                        icon: 'success',
                        title: '¡Éxito!',
                        text: 'Campaña guardada correctamente',
                        timer: 2000,
                        showConfirmButton: false
                    }).then(() => {
                        location.reload();
                    });
                } else {
                    throw new Error(data.message || 'Error al guardar la campaña');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: error.message || 'Error al guardar la campaña'
                });
            });
        }

        function filterSocialCampaigns(platform) {
            const rows = document.querySelectorAll('.social-campaign');
            rows.forEach(row => {
                if (platform === 'all' || row.dataset.platform === platform) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        }

        function previewCampaign(id) {
            fetch(`get_social_campaign.php?id=${id}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const campaign = data.campaign;
                        let previewHtml = `
                            <div class="social-preview">
                                <h5>${campaign.title}</h5>
                                <p>${campaign.description}</p>
                        `;

                        if (campaign.media_type === 'image' && campaign.media_url) {
                            previewHtml += `<img src="../${campaign.media_url}" class="img-fluid rounded mb-3" alt="Preview">`;
                        } else if (campaign.media_type === 'text') {
                            previewHtml += `
                                <div class="text-preview p-4 rounded" style="background: ${campaign.background_type === 'paw_prints' ? 'url(../images/paw-prints-bg.png)' : 'white'}">
                                    <p class="mb-0">${campaign.text_content}</p>
                                </div>
                            `;
                        }

                        if (campaign.tags) {
                            previewHtml += `
                                <div class="mt-3">
                                    <small class="text-muted">Etiquetas: ${campaign.tags}</small>
                                </div>
                            `;
                        }

                        previewHtml += '</div>';

                        Swal.fire({
                            title: 'Vista Previa',
                            html: previewHtml,
                            width: '600px',
                            showCloseButton: true,
                            showConfirmButton: false
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: data.message
                        });
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Error al cargar la vista previa'
                    });
                });
        }

        function editSocialCampaign(id) {
            // Implementar la lógica de edición
            Swal.fire({
                icon: 'info',
                title: 'Próximamente',
                text: 'La funcionalidad de edición estará disponible pronto'
            });
        }

        function publishCampaign(id) {
            Swal.fire({
                title: '¿Publicar ahora?',
                text: '¿Estás seguro de que deseas publicar esta campaña inmediatamente?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Sí, publicar',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch('publish_social_campaign.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({ id: id })
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire({
                                icon: 'success',
                                title: '¡Publicado!',
                                text: 'La campaña ha sido publicada exitosamente',
                                timer: 2000,
                                showConfirmButton: false
                            }).then(() => {
                                location.reload();
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: data.message
                            });
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'Error al publicar la campaña'
                        });
                    });
                }
            });
        }

        function deleteSocialCampaign(id) {
            Swal.fire({
                title: '¿Eliminar campaña?',
                text: '¿Estás seguro de que deseas eliminar esta campaña? Esta acción no se puede deshacer.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Sí, eliminar',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch('delete_social_campaign.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({ id: id })
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire({
                                icon: 'success',
                                title: '¡Eliminado!',
                                text: 'La campaña ha sido eliminada exitosamente',
                                timer: 2000,
                                showConfirmButton: false
                            }).then(() => {
                                location.reload();
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: data.message
                            });
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'Error al eliminar la campaña'
                        });
                    });
                }
            });
        }

        // Función para conectar con redes sociales
        function connectSocialMedia(platform) {
            switch(platform) {
                case 'facebook':
                    FB.login(function(response) {
                        if (response.authResponse) {
                            // Enviar el token al servidor
                            fetch('save_facebook_token.php', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                },
                                body: JSON.stringify({
                                    access_token: response.authResponse.accessToken
                                })
                            })
                            .then(response => response.json())
                            .then(data => {
                                if (data.success) {
                                    updateConnectionStatus('facebook', true);
                                    Swal.fire({
                                        icon: 'success',
                                        title: '¡Conectado!',
                                        text: 'Tu cuenta de Facebook ha sido conectada exitosamente'
                                    });
                                } else {
                                    throw new Error(data.message);
                                }
                            })
                            .catch(error => {
                                console.error('Error:', error);
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Error',
                                    text: 'No se pudo conectar con Facebook'
                                });
                            });
                        }
                    }, {scope: 'publish_actions,pages_manage_posts,pages_read_engagement'});
                    break;
                    
                case 'instagram':
                    window.location.href = 'instagram_auth.php';
                    break;
                    
                case 'tiktok':
                    window.location.href = 'tiktok_auth.php';
                    break;
            }
        }

        // Función para actualizar el estado de conexión
        function updateConnectionStatus(platform, isConnected) {
            const statusElement = document.getElementById(`${platform}Status`);
            if (isConnected) {
                statusElement.innerHTML = '<span class="badge bg-success">Conectado</span>';
            } else {
                statusElement.innerHTML = '<span class="badge bg-danger">No conectado</span>';
            }
        }

        // Función para refrescar el estado de las conexiones
        function refreshConnections() {
            fetch('check_social_connections.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        Object.keys(data.connections).forEach(platform => {
                            updateConnectionStatus(platform, data.connections[platform]);
                        });
                    }
                })
                .catch(error => {
                    console.error('Error al verificar conexiones:', error);
                });
        }

        // Verificar conexiones al cargar la página
        document.addEventListener('DOMContentLoaded', function() {
            refreshConnections();
        });
    </script>
</body>
</html> 