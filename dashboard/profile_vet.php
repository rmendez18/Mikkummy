<?php
session_start();
require_once '../config/database.php';

// Verificar si el usuario está logueado y es un veterinario
if (!isset($_SESSION['veterinarios_id']) || $_SESSION['veterinarios_role'] != 3) {
    header('Location: login_vet.php');
    exit;
}

// Obtener información del veterinario
try {
    $stmt = $conn->prepare("SELECT * FROM veterinarians WHERE id = ?");
    $stmt->execute([$_SESSION['veterinarios_id']]);
    $veterinario = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$veterinario) {
        header('Location: login_vet.php');
        exit;
    }
} catch (Exception $e) {
    error_log("Error al obtener información del veterinario: " . $e->getMessage());
    header('Location: login_vet.php');
    exit;
}

// Procesar actualización de perfil
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $response = ['success' => false, 'message' => ''];
    
    try {
        $fullname = $_POST['fullname'] ?? '';
        $email = $_POST['email'] ?? '';
        $phone = $_POST['phone'] ?? '';
        $address = $_POST['address'] ?? '';
        $specialty = $_POST['specialty'] ?? '';
        
        // Validar campos requeridos
        if (empty($fullname) || empty($email)) {
            throw new Exception("Nombre completo y correo electrónico son campos requeridos");
        }
        
        // Verificar si el email ya existe para otro usuario
        $stmt = $conn->prepare("SELECT id FROM veterinarians WHERE id != ?");
        $stmt->execute([$_SESSION['veterinarios_id']]);
        if ($stmt->fetch()) {
            throw new Exception("El correo electrónico ya está en uso");
        }
        
        // Actualizar información del veterinario
        $stmt = $conn->prepare("UPDATE veterinarians SET name = ?, specialty = ? WHERE id = ?");
        $stmt->execute([$fullname, $specialty, $_SESSION['veterinarios_id']]);
        
        // Actualizar información en la sesión
        $_SESSION['veterinarios_name'] = $fullname;
        
        $response['success'] = true;
        $response['message'] = 'Perfil actualizado exitosamente';
    } catch (Exception $e) {
        $response['message'] = $e->getMessage();
    }
    
    header('Content-Type: application/json');
    echo json_encode($response);
    exit;
}


?>
<!DOCTYPE html>
<html lang="es">
<head>
    <title>Perfil Veterinario - Mikummy</title>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/jpeg" href="../images/logo.jpeg">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" type="text/css" href="../css/vendor.css">
    <link rel="stylesheet" type="text/css" href="../style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Chilanka&family=Montserrat:wght@300;400;500&display=swap" rel="stylesheet">
    <script src="https://code.iconify.design/iconify-icon/1.0.7/iconify-icon.min.js"></script>
    <style>
        :root {
            --primary-color: #FF6B6B;
            --secondary-color: #4ECDC4;
            --dark-color: #2C3E50;
            --light-color: #F7F7F7;
        }
        
        body {
            font-family: 'Montserrat', sans-serif;
            background-color: var(--light-color);
        }
        
        .sidebar {
            background-color: var(--dark-color);
            min-height: 100vh;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        
        .nav-link {
            color: var(--light-color) !important;
            padding: 10px 20px;
            margin: 5px 0;
            border-radius: 5px;
            transition: all 0.3s ease;
        }
        
        .nav-link:hover, .nav-link.active {
            background-color: var(--primary-color);
            color: white !important;
        }
        
        .nav-link iconify-icon {
            margin-right: 10px;
        }
        
        .card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 0 15px rgba(0,0,0,0.1);
            transition: transform 0.3s ease;
        }
        
        .card:hover {
            transform: translateY(-5px);
        }
        
        .profile-header {
            background-color: white;
            border-radius: 10px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 0 15px rgba(0,0,0,0.1);
        }
        
        .profile-image {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
            border: 5px solid white;
            box-shadow: 0 0 15px rgba(0,0,0,0.1);
        }
        
        .stats-card {
            background: linear-gradient(45deg, var(--primary-color), var(--secondary-color));
            color: white;
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 1rem;
        }
        
        .stats-card h3 {
            font-size: 2rem;
            margin-bottom: 0.5rem;
        }
        
        .stats-card p {
            margin-bottom: 0;
            opacity: 0.9;
        }

        .active-calls-list, .pending-calls-list {
            max-height: 300px;
            overflow-y: auto;
        }

        .call-card {
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 10px;
            transition: all 0.3s ease;
        }

        .call-card:hover {
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            transform: translateY(-2px);
        }

        .call-card .user-info {
            display: flex;
            align-items: center;
            margin-bottom: 10px;
        }

        .call-card .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            margin-right: 10px;
        }

        .call-card .call-actions {
            display: flex;
            gap: 10px;
            margin-top: 10px;
        }

        .call-status {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.8rem;
            font-weight: 500;
        }

        .status-active {
            background-color: #d4edda;
            color: #155724;
        }

        .status-pending {
            background-color: #fff3cd;
            color: #856404;
        }

        .status-completed {
            background-color: #cce5ff;
            color: #004085;
        }

        .call-timer {
            font-family: monospace;
            font-size: 1.2rem;
            color: #28a745;
        }

        /* Estilos para citas */
        .appointment-reason {
            max-width: 200px;
            display: inline-block;
            cursor: pointer;
        }

        .appointment-reason:hover {
            color: var(--primary-color);
            text-decoration: underline;
        }

        .status-badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.8rem;
            font-weight: 500;
        }

        .status-scheduled {
            background-color: #fff3cd;
            color: #856404;
        }

        .status-confirmed {
            background-color: #d1ecf1;
            color: #0c5460;
        }

        .status-in_progress {
            background-color: #d4edda;
            color: #155724;
        }

        .status-completed {
            background-color: #cce5ff;
            color: #004085;
        }

        .status-cancelled {
            background-color: #f8d7da;
            color: #721c24;
        }

        .appointment-modal .modal-body {
            max-height: 70vh;
            overflow-y: auto;
        }

        .appointment-info {
            background-color: #f8f9fa;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1rem;
        }

        .appointment-info h6 {
            color: var(--primary-color);
            margin-bottom: 0.5rem;
        }
    </style>
</head>

<body>
    <!-- Navbar para móviles -->
    <nav class="navbar navbar-expand-xl navbar-dark bg-dark d-xl-none">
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
                            <a class="nav-link active" href="profile_vet.php">
                                <iconify-icon icon="mdi:account"></iconify-icon>
                                Mi Perfil
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="appointments.php">
                                <iconify-icon icon="mdi:calendar-check"></iconify-icon>
                                Citas
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="patients.php">
                                <iconify-icon icon="mdi:paw"></iconify-icon>
                                Pacientes
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="medical_records.php">
                                <iconify-icon icon="mdi:file-document"></iconify-icon>
                                Historiales Médicos
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="schedule.php">
                                <iconify-icon icon="mdi:clock-time-four"></iconify-icon>
                                Horario
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="messages_vet.php">
                                <iconify-icon icon="mdi:message"></iconify-icon>
                                Mensajes
                            </a>
                        </li>
                        <li hidden class="nav-item">
                            <a class="nav-link" href="settings.php">
                                <iconify-icon icon="mdi:cog"></iconify-icon>
                                Configuración
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="logout.php">
                                <iconify-icon icon="mdi:logout"></iconify-icon>
                                Cerrar Sesión
                            </a>
                        </li>
                    </ul>
                </div>
            </nav>

            <!-- Contenido principal -->
            <main class="col-lg-10 ms-lg-auto px-4 py-5">
                <!-- Perfil Header -->
                <div class="profile-header">
                    <div class="row align-items-center">
                        <div class="col-md-3 text-center">
                            <img src="<?php echo $veterinario['profile_image'] ?? '../images/default-profile.jpg'; ?>" 
                                 alt="Foto de perfil" 
                                 class="profile-image">
                        </div>
                        <div class="col-md-9">
                            <h2><?php echo htmlspecialchars($veterinario['name']); ?></h2>
                            <p class="text-muted"><?php echo htmlspecialchars($veterinario['specialty']); ?></p>
                            <div class="d-flex gap-3">
                                <span class="badge bg-primary"><?php echo htmlspecialchars($veterinario['license_number'] ?? 'Licencia'); ?></span>
                                <span class="badge bg-info"><?php echo htmlspecialchars($veterinario['tipo_veterinario'] ?? 'Veterinario'); ?></span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Estadísticas -->
                <div class="row">
                    <div class="col-md-3">
                        <div class="stats-card">
                            <h3>25</h3>
                            <p>Citas Hoy</p>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stats-card">
                            <h3>150</h3>
                            <p>Pacientes</p>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stats-card">
                            <h3>12</h3>
                            <p>Mensajes Nuevos</p>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stats-card">
                            <h3>4.8</h3>
                            <p>Calificación</p>
                        </div>
                    </div>
                </div>

                <!-- Información de Contacto -->
                <div class="row mt-4">
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="card-title">Información de Contacto</h5>
                                <ul class="list-unstyled">
                                    <li class="mb-2">
                                        <iconify-icon icon="mdi:email"></iconify-icon>
                                        <?php echo htmlspecialchars($veterinario['email'] ?? 'No especificado'); ?>
                                    </li>
                                    <li class="mb-2">
                                        <iconify-icon icon="mdi:phone"></iconify-icon>
                                        <?php echo htmlspecialchars($veterinario['phone'] ?? 'No especificado'); ?>
                                    </li>
                                    <li class="mb-2">
                                        <iconify-icon icon="mdi:map-marker"></iconify-icon>
                                        <?php echo htmlspecialchars($veterinario['address'] ?? 'No especificado'); ?>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="card-title">Horario de Atención</h5>
                                <ul class="list-unstyled">
                                    <li class="mb-2">Lunes - Viernes: 9:00 AM - 6:00 PM</li>
                                    <li class="mb-2">Sábado: 9:00 AM - 1:00 PM</li>
                                    <li class="mb-2">Domingo: Cerrado</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Sección de Video Llamadas -->
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">
                            <iconify-icon icon="mdi:video" class="me-2"></iconify-icon>
                            Video Consultas
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <!-- Panel de Llamadas Activas -->
                            <div class="col-md-6 mb-4">
                                <div class="card h-100">
                                    <div class="card-header bg-success text-white">
                                        <h6 class="mb-0">Llamadas Activas</h6>
                                    </div>
                                    <div class="card-body">
                                        <div id="activeCalls" class="active-calls-list">
                                            <!-- Las llamadas activas se cargarán aquí dinámicamente -->
                                            <div class="text-center text-muted py-3">
                                                No hay llamadas activas en este momento
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Panel de Llamadas Pendientes -->
                            <div class="col-md-6 mb-4">
                                <div class="card h-100">
                                    <div class="card-header bg-warning text-dark">
                                        <h6 class="mb-0">Llamadas Pendientes</h6>
                                    </div>
                                    <div class="card-body">
                                        <div id="pendingCalls" class="pending-calls-list">
                                            <!-- Las llamadas pendientes se cargarán aquí dinámicamente -->
                                            <div class="text-center text-muted py-3">
                                                No hay llamadas pendientes
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Historial de Llamadas -->
                        <div class="card mt-4">
                            <div class="card-header bg-info text-white">
                                <h6 class="mb-0">Historial de Consultas</h6>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Fecha</th>
                                                <th>Usuario</th>
                                                <th>Mascota</th>
                                                <th>Duración</th>
                                                <th>Estado</th>
                                                <th>Acciones</th>
                                            </tr>
                                        </thead>
                                        <tbody id="callHistory">
                                            <!-- El historial se cargará aquí dinámicamente -->
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>


            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Toggle sidebar en móviles
        document.addEventListener('DOMContentLoaded', function() {
            const sidebar = document.getElementById('sidebar');
            const toggleButton = document.querySelector('.navbar-toggler');
            
            toggleButton.addEventListener('click', function() {
                sidebar.classList.toggle('show');
            });
            
            // Cerrar sidebar al hacer clic fuera en móviles
            document.addEventListener('click', function(event) {
                if (window.innerWidth <= 768) {
                    if (!sidebar.contains(event.target) && !toggleButton.contains(event.target)) {
                        sidebar.classList.remove('show');
                    }
                }
            });
        });

        document.addEventListener('DOMContentLoaded', function() {
            // Inicializar WebSocket para llamadas en tiempo real
            initializeWebSocket();
            
            // Cargar llamadas activas y pendientes
            loadActiveCalls();
            loadPendingCalls();
            loadCallHistory();
        });

        function initializeWebSocket() {
            const ws = new WebSocket('ws://tu-servidor-websocket');
            
            ws.onmessage = function(event) {
                const data = JSON.parse(event.data);
                
                switch(data.type) {
                    case 'new_call':
                        handleNewCall(data.call);
                        break;
                    case 'call_ended':
                        handleCallEnded(data.call);
                        break;
                    case 'call_status_update':
                        updateCallStatus(data.call);
                        break;
                }
            };
        }

        async function loadActiveCalls() {
            try {
                const response = await fetch('get_active_calls.php');
                const data = await response.json();
                
                const activeCallsContainer = document.getElementById('activeCalls');
                activeCallsContainer.innerHTML = '';
                
                if (data.calls.length === 0) {
                    activeCallsContainer.innerHTML = `
                        <div class="text-center text-muted py-3">
                            No hay llamadas activas en este momento
                        </div>
                    `;
                    return;
                }
                
                data.calls.forEach(call => {
                    const callCard = createCallCard(call);
                    activeCallsContainer.appendChild(callCard);
                });
            } catch (error) {
                console.error('Error al cargar llamadas activas:', error);
            }
        }

        async function loadPendingCalls() {
            try {
                const response = await fetch('get_pending_calls.php');
                const data = await response.json();
                
                const pendingCallsContainer = document.getElementById('pendingCalls');
                pendingCallsContainer.innerHTML = '';
                
                if (data.calls.length === 0) {
                    pendingCallsContainer.innerHTML = `
                        <div class="text-center text-muted py-3">
                            No hay llamadas pendientes
                        </div>
                    `;
                    return;
                }
                
                data.calls.forEach(call => {
                    const callCard = createCallCard(call);
                    pendingCallsContainer.appendChild(callCard);
                });
            } catch (error) {
                console.error('Error al cargar llamadas pendientes:', error);
            }
        }

        async function loadCallHistory() {
            try {
                const response = await fetch('get_call_history.php');
                const data = await response.json();
                
                const historyContainer = document.getElementById('callHistory');
                historyContainer.innerHTML = '';
                
                data.calls.forEach(call => {
                    const row = createCallHistoryRow(call);
                    historyContainer.appendChild(row);
                });
            } catch (error) {
                console.error('Error al cargar historial de llamadas:', error);
            }
        }

        function createCallCard(call) {
            const div = document.createElement('div');
            div.className = 'call-card';
            div.innerHTML = `
                <div class="user-info">
                    <img src="${call.user_avatar || 'images/default-avatar.png'}" 
                         alt="${call.user_name}" 
                         class="user-avatar">
                    <div>
                        <h6 class="mb-0">${call.user_name}</h6>
                        <small class="text-muted">Mascota: ${call.pet_name}</small>
                    </div>
                </div>
                <div class="call-info">
                    <p class="mb-2">
                        <strong>Motivo:</strong> ${call.reason}
                    </p>
                    <p class="mb-2">
                        <strong>Membresía:</strong> ${call.membership_type}
                    </p>
                    ${call.status === 'active' ? `
                        <div class="call-timer" data-start-time="${call.start_time}">
                            00:00:00
                        </div>
                    ` : ''}
                </div>
                <div class="call-actions">
                    ${call.status === 'pending' ? `
                        <button class="btn btn-success btn-sm" onclick="acceptCall(${call.id})">
                            <iconify-icon icon="mdi:phone" class="me-1"></iconify-icon>
                            Aceptar
                        </button>
                        <button class="btn btn-danger btn-sm" onclick="rejectCall(${call.id})">
                            <iconify-icon icon="mdi:phone-off" class="me-1"></iconify-icon>
                            Rechazar
                        </button>
                    ` : call.status === 'active' ? `
                        <button class="btn btn-danger btn-sm" onclick="endCall(${call.id})">
                            <iconify-icon icon="mdi:phone-off" class="me-1"></iconify-icon>
                            Finalizar
                        </button>
                    ` : ''}
                </div>
            `;
            return div;
        }

        function createCallHistoryRow(call) {
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td>${new Date(call.date).toLocaleString()}</td>
                <td>${call.user_name}</td>
                <td>${call.pet_name}</td>
                <td>${formatDuration(call.duration)}</td>
                <td>
                    <span class="call-status status-${call.status}">
                        ${getStatusText(call.status)}
                    </span>
                </td>
                <td>
                    <button class="btn btn-sm btn-info" onclick="viewCallDetails(${call.id})">
                        <iconify-icon icon="mdi:eye"></iconify-icon>
                    </button>
                    <button class="btn btn-sm btn-primary" onclick="downloadCallReport(${call.id})">
                        <iconify-icon icon="mdi:file-download"></iconify-icon>
                    </button>
                </td>
            `;
            return tr;
        }

        function formatDuration(seconds) {
            const hours = Math.floor(seconds / 3600);
            const minutes = Math.floor((seconds % 3600) / 60);
            const secs = seconds % 60;
            return `${hours.toString().padStart(2, '0')}:${minutes.toString().padStart(2, '0')}:${secs.toString().padStart(2, '0')}`;
        }

        function getStatusText(status) {
            const statusMap = {
                'active': 'En curso',
                'completed': 'Completada',
                'missed': 'Perdida',
                'rejected': 'Rechazada'
            };
            return statusMap[status] || status;
        }

        async function acceptCall(callId) {
            try {
                const response = await fetch('accept_call.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({ call_id: callId })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    // Recargar las listas de llamadas
                    loadActiveCalls();
                    loadPendingCalls();
                    
                    // Iniciar la llamada
                    initializeVideoCall(callId);
                } else {
                    throw new Error(data.message);
                }
            } catch (error) {
                console.error('Error al aceptar la llamada:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'No se pudo aceptar la llamada'
                });
            }
        }

        async function rejectCall(callId) {
            try {
                const result = await Swal.fire({
                    title: '¿Estás seguro?',
                    text: '¿Deseas rechazar esta llamada?',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Sí, rechazar',
                    cancelButtonText: 'Cancelar'
                });
                
                if (result.isConfirmed) {
                    const response = await fetch('reject_call.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify({ call_id: callId })
                    });
                    
                    const data = await response.json();
                    
                    if (data.success) {
                        loadPendingCalls();
                        Swal.fire({
                            icon: 'success',
                            title: 'Llamada rechazada',
                            timer: 2000,
                            showConfirmButton: false
                        });
                    } else {
                        throw new Error(data.message);
                    }
                }
            } catch (error) {
                console.error('Error al rechazar la llamada:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'No se pudo rechazar la llamada'
                });
            }
        }

        async function endCall(callId) {
            try {
                const result = await Swal.fire({
                    title: '¿Finalizar llamada?',
                    text: '¿Estás seguro de que deseas finalizar esta llamada?',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Sí, finalizar',
                    cancelButtonText: 'Cancelar'
                });
                
                if (result.isConfirmed) {
                    const response = await fetch('end_call.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify({ call_id: callId })
                    });
                    
                    const data = await response.json();
                    
                    if (data.success) {
                        loadActiveCalls();
                        loadCallHistory();
                        Swal.fire({
                            icon: 'success',
                            title: 'Llamada finalizada',
                            timer: 2000,
                            showConfirmButton: false
                        });
                    } else {
                        throw new Error(data.message);
                    }
                }
            } catch (error) {
                console.error('Error al finalizar la llamada:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'No se pudo finalizar la llamada'
                });
            }
        }

        function viewCallDetails(callId) {
            // Implementar la lógica para ver los detalles de la llamada
            Swal.fire({
                title: 'Detalles de la llamada',
                html: 'Cargando detalles...',
                showConfirmButton: false,
                didOpen: async () => {
                    try {
                        const response = await fetch(`get_call_details.php?id=${callId}`);
                        const data = await response.json();
                        
                        if (data.success) {
                            Swal.update({
                                html: `
                                    <div class="text-start">
                                        <p><strong>Usuario:</strong> ${data.call.user_name}</p>
                                        <p><strong>Mascota:</strong> ${data.call.pet_name}</p>
                                        <p><strong>Fecha:</strong> ${new Date(data.call.date).toLocaleString()}</p>
                                        <p><strong>Duración:</strong> ${formatDuration(data.call.duration)}</p>
                                        <p><strong>Motivo:</strong> ${data.call.reason}</p>
                                        <p><strong>Notas:</strong> ${data.call.notes || 'Sin notas'}</p>
                                    </div>
                                `,
                                showConfirmButton: true,
                                confirmButtonText: 'Cerrar'
                            });
                        } else {
                            throw new Error(data.message);
                        }
                    } catch (error) {
                        console.error('Error al cargar detalles:', error);
                        Swal.update({
                            html: 'Error al cargar los detalles de la llamada',
                            showConfirmButton: true,
                            confirmButtonText: 'Cerrar'
                        });
                    }
                }
            });
        }

        async function downloadCallReport(callId) {
            try {
                const response = await fetch(`generate_call_report.php?id=${callId}`);
                const blob = await response.blob();
                
                const url = window.URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url;
                a.download = `reporte_llamada_${callId}.pdf`;
                document.body.appendChild(a);
                a.click();
                window.URL.revokeObjectURL(url);
                document.body.removeChild(a);
            } catch (error) {
                console.error('Error al descargar el reporte:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'No se pudo descargar el reporte'
                });
            }
        }


    </script>
</body>
</html> 