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

// Obtener las video llamadas de usuarios con membresías activas
try {
    $stmt = $conn->prepare("
        SELECT vc.*, 
               u.fullname as user_name, u.email as user_email, u.phone as user_phone,
               p.name as pet_name, p.type as pet_type, p.breed as pet_breed,
               m.name as membership_name, m.duration_days,
               um.start_date, um.end_date, um.status as membership_status
        FROM video_calls vc
        JOIN users u ON vc.user_id = u.id
        LEFT JOIN pets p ON u.id = p.user_id
        LEFT JOIN user_memberships um ON u.id = um.user_id
        LEFT JOIN memberships m ON um.membership_id = m.id
        WHERE vc.vet_id = ? 
        AND um.status = 'active' 
        AND um.end_date >= NOW()
        ORDER BY vc.created_at DESC
    ");
    $stmt->execute([$_SESSION['veterinarios_id']]);
    $video_calls = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    error_log("Error al obtener video llamadas: " . $e->getMessage());
    $video_calls = [];
}

// Obtener estadísticas
$total_calls = count($video_calls);
$pending_calls = count(array_filter($video_calls, function($call) { return $call['status'] === 'pending'; }));
$active_calls = count(array_filter($video_calls, function($call) { return $call['status'] === 'active'; }));
$ended_calls = count(array_filter($video_calls, function($call) { return $call['status'] === 'ended'; }));

// Función para obtener el texto del estado
function getCallStatusText($status) {
    switch ($status) {
        case 'pending': return 'Pendiente';
        case 'active': return 'Activa';
        case 'ended': return 'Finalizada';
        default: return ucfirst($status);
    }
}

// Función para obtener la clase CSS del estado
function getCallStatusClass($status) {
    switch ($status) {
        case 'pending': return 'status-pending';
        case 'active': return 'status-active';
        case 'ended': return 'status-ended';
        default: return 'status-pending';
    }
}

// Procesar respuesta a video llamada
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $response = ['success' => false, 'message' => ''];
    
    try {
        $action = $_POST['action'] ?? '';
        $call_id = $_POST['call_id'] ?? '';
        
        if (empty($action) || empty($call_id)) {
            throw new Exception("Acción y ID de llamada son requeridos");
        }
        
        switch ($action) {
            case 'accept_call':
                $stmt = $conn->prepare("UPDATE video_calls SET status = 'active', updated_at = NOW() WHERE id = ? AND vet_id = ?");
                $stmt->execute([$call_id, $_SESSION['veterinarios_id']]);
                $response['success'] = true;
                $response['message'] = 'Llamada aceptada exitosamente';
                break;
                
            case 'end_call':
                $stmt = $conn->prepare("UPDATE video_calls SET status = 'ended', updated_at = NOW() WHERE id = ? AND vet_id = ?");
                $stmt->execute([$call_id, $_SESSION['veterinarios_id']]);
                $response['success'] = true;
                $response['message'] = 'Llamada finalizada exitosamente';
                break;
                
            default:
                throw new Exception("Acción no válida");
        }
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
    <title>Video Llamadas - Dashboard Veterinario</title>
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
        
        .call-card {
            border-left: 4px solid var(--primary-color);
            transition: all 0.3s ease;
        }
        
        .call-card:hover {
            background-color: rgba(255,107,107,0.05);
            transform: translateX(5px);
        }
        
        .status-badge {
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: 500;
        }
        
        .status-pending {
            background-color: #fff3cd;
            color: #856404;
        }
        
        .status-active {
            background-color: #d4edda;
            color: #155724;
        }
        
        .status-ended {
            background-color: #cce5ff;
            color: #004085;
        }
        
        .user-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid var(--primary-color);
        }
        
        .membership-badge {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 0.25rem 0.5rem;
            border-radius: 10px;
            font-size: 0.8rem;
        }
        
        .call-duration {
            font-family: monospace;
            font-size: 1.1rem;
            color: var(--primary-color);
        }
        
        .table thead th {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border: none;
            padding: 1rem;
        }
        
        .table tbody tr {
            transition: all 0.3s ease;
        }
        
        .table tbody tr:hover {
            background: linear-gradient(135deg, rgba(255,107,107,0.1), rgba(78,205,196,0.1));
        }
        
        .table tbody td {
            padding: 1rem;
            border: none;
            border-bottom: 1px solid rgba(0,0,0,0.05);
            vertical-align: middle;
        }
        
        .btn-group .btn {
            margin: 0 2px;
            border-radius: 8px;
            padding: 0.4rem 0.8rem;
            font-size: 0.8rem;
        }
        
        .btn-group .btn:hover {
            transform: translateY(-1px);
        }
        
        .modal-xl {
            max-width: 90%;
        }
        
        .call-details {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
            padding: 2rem;
            margin-bottom: 2rem;
        }
        
        .detail-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1rem;
            margin-top: 1rem;
        }
        
        .detail-item {
            background: rgba(255,255,255,0.1);
            padding: 1rem;
            border-radius: 10px;
            backdrop-filter: blur(10px);
        }
        
        .detail-item h6 {
            margin-bottom: 0.5rem;
            font-weight: 600;
        }
        
        .detail-item p {
            margin: 0;
            font-size: 0.9rem;
        }
        
        /* Responsive improvements */
        @media (max-width: 768px) {
            .table-responsive {
                font-size: 0.8rem;
            }
            
            .btn-group .btn {
                padding: 0.3rem 0.6rem;
                font-size: 0.7rem;
            }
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
                            <a class="nav-link" href="profile_vet.php">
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
                            <a class="nav-link active" href="messages_vet.php">
                                <iconify-icon icon="mdi:message"></iconify-icon>
                                Video Llamadas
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
                <!-- Header con estadísticas -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card bg-primary text-white">
                            <div class="card-body text-center">
                                <h3><?php echo $total_calls; ?></h3>
                                <p class="mb-0">Total Llamadas</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card bg-warning text-white">
                            <div class="card-body text-center">
                                <h3><?php echo $pending_calls; ?></h3>
                                <p class="mb-0">Pendientes</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card bg-success text-white">
                            <div class="card-body text-center">
                                <h3><?php echo $active_calls; ?></h3>
                                <p class="mb-0">Activas</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card bg-info text-white">
                            <div class="card-body text-center">
                                <h3><?php echo $ended_calls; ?></h3>
                                <p class="mb-0">Finalizadas</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tabla de video llamadas -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <iconify-icon icon="mdi:video"></iconify-icon>
                            Video Llamadas de Usuarios con Membresías Activas
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Usuario</th>
                                        <th>Mascota</th>
                                        <th>Membresía</th>
                                        <th>Estado</th>
                                        <th>Fecha</th>
                                        <th>Duración</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($video_calls)): ?>
                                        <tr>
                                            <td colspan="7" class="text-center py-4">
                                                <iconify-icon icon="mdi:video-off" style="font-size: 3rem; color: #ccc;"></iconify-icon>
                                                <p class="mt-3 text-muted">No hay video llamadas pendientes</p>
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($video_calls as $call): ?>
                                            <tr class="call-card" data-call-id="<?php echo $call['id']; ?>">
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <img src="<?php echo htmlspecialchars($call['user_photo'] ?? 'https://via.placeholder.com/50x50'); ?>" 
                                                             alt="Foto" class="user-avatar me-2">
                                                        <div>
                                                            <strong><?php echo htmlspecialchars($call['user_name']); ?></strong>
                                                            <br>
                                                            <small class="text-muted">
                                                                <iconify-icon icon="mdi:email"></iconify-icon>
                                                                <?php echo htmlspecialchars($call['user_email']); ?>
                                                            </small>
                                                            <br>
                                                            <small class="text-muted">
                                                                <iconify-icon icon="mdi:phone"></iconify-icon>
                                                                <?php echo htmlspecialchars($call['user_phone']); ?>
                                                            </small>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div>
                                                        <strong><?php echo htmlspecialchars($call['pet_name']); ?></strong>
                                                        <br>
                                                        <small class="text-muted">
                                                            <?php echo htmlspecialchars($call['pet_type']); ?> - 
                                                            <?php echo htmlspecialchars($call['pet_breed']); ?>
                                                        </small>
                                                    </div>
                                                </td>
                                                <td>
                                                    <span class="membership-badge">
                                                        <?php echo htmlspecialchars($call['membership_name']); ?>
                                                    </span>
                                                    <br>
                                                    <small class="text-muted">
                                                        Válida hasta: <?php echo date('d/m/Y', strtotime($call['end_date'])); ?>
                                                    </small>
                                                </td>
                                                <td>
                                                    <span class="status-badge <?php echo getCallStatusClass($call['status']); ?>">
                                                        <?php echo getCallStatusText($call['status']); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <div>
                                                        <strong><?php echo date('d/m/Y', strtotime($call['created_at'])); ?></strong>
                                                        <br>
                                                        <small class="text-muted"><?php echo date('H:i', strtotime($call['created_at'])); ?></small>
                                                    </div>
                                                </td>
                                                <td>
                                                    <?php if ($call['status'] === 'active'): ?>
                                                        <span class="call-duration" id="duration-<?php echo $call['id']; ?>">
                                                            <iconify-icon icon="mdi:clock"></iconify-icon>
                                                            <span id="timer-<?php echo $call['id']; ?>">00:00</span>
                                                        </span>
                                                    <?php elseif ($call['status'] === 'ended'): ?>
                                                        <span class="text-muted">
                                                            <iconify-icon icon="mdi:clock-check"></iconify-icon>
                                                            Finalizada
                                                        </span>
                                                    <?php else: ?>
                                                        <span class="text-muted">-</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <div class="btn-group" role="group">
                                                        <button class="btn btn-sm btn-outline-primary" onclick="viewCallDetails(<?php echo $call['id']; ?>)" title="Ver Detalles">
                                                            <iconify-icon icon="mdi:eye"></iconify-icon>
                                                        </button>
                                                        <?php if ($call['status'] === 'pending'): ?>
                                                            <button class="btn btn-sm btn-outline-success" onclick="acceptCall(<?php echo $call['id']; ?>)" title="Aceptar Llamada">
                                                                <iconify-icon icon="mdi:phone"></iconify-icon>
                                                            </button>
                                                        <?php elseif ($call['status'] === 'active'): ?>
                                                            <button class="btn btn-sm btn-outline-danger" onclick="endCall(<?php echo $call['id']; ?>)" title="Finalizar Llamada">
                                                                <iconify-icon icon="mdi:phone-off"></iconify-icon>
                                                            </button>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.0.19/dist/sweetalert2.all.min.js"></script>
    <script src="https://code.iconify.design/iconify-icon/1.0.7/iconify-icon.min.js"></script>
    
    <script>
        // Función para ver detalles de la llamada
        async function viewCallDetails(callId) {
            try {
                Swal.fire({
                    title: 'Cargando...',
                    text: 'Obteniendo información de la llamada',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });

                const formData = new FormData();
                formData.append('action', 'get_call_details');
                formData.append('call_id', callId);

                const response = await fetch('ajax/video_call_actions.php', {
                    method: 'POST',
                    body: formData
                });

                const data = await response.json();

                if (data.success) {
                    const call = data.call;
                    
                    Swal.fire({
                        title: `Video Llamada - ${call.user_name}`,
                        html: `
                            <div class="call-details">
                                <div class="row">
                                    <div class="col-md-4 text-center">
                                        <img src="${call.user_photo || 'https://via.placeholder.com/150x150'}" 
                                             alt="Foto" class="user-avatar mb-3" style="width: 150px; height: 150px;">
                                        <h4>${call.user_name}</h4>
                                        <p class="text-white-50">${call.user_email}</p>
                                    </div>
                                    <div class="col-md-8">
                                        <div class="detail-grid">
                                            <div class="detail-item">
                                                <h6><iconify-icon icon="mdi:paw"></iconify-icon> Mascota</h6>
                                                <p>${call.pet_name}</p>
                                                <small>${call.pet_type} - ${call.pet_breed}</small>
                                            </div>
                                            <div class="detail-item">
                                                <h6><iconify-icon icon="mdi:crown"></iconify-icon> Membresía</h6>
                                                <p>${call.membership_name}</p>
                                                <small>Válida hasta: ${new Date(call.end_date).toLocaleDateString('es-ES')}</small>
                                            </div>
                                            <div class="detail-item">
                                                <h6><iconify-icon icon="mdi:calendar"></iconify-icon> Fecha Llamada</h6>
                                                <p>${new Date(call.created_at).toLocaleDateString('es-ES')}</p>
                                                <small>${new Date(call.created_at).toLocaleTimeString('es-ES')}</small>
                                            </div>
                                            <div class="detail-item">
                                                <h6><iconify-icon icon="mdi:circle"></iconify-icon> Estado</h6>
                                                <p>${call.status}</p>
                                            </div>
                                        </div>
                                        
                                        ${call.status === 'active' ? `
                                            <div class="mt-3">
                                                <h6><iconify-icon icon="mdi:clock"></iconify-icon> Duración de la Llamada</h6>
                                                <p class="call-duration">${getCallDuration(call.created_at)}</p>
                                            </div>
                                        ` : ''}
                                    </div>
                                </div>
                            </div>
                        `,
                        width: '900px',
                        showConfirmButton: true,
                        confirmButtonText: 'Cerrar',
                        confirmButtonColor: '#3085d6'
                    });
                } else {
                    throw new Error(data.message);
                }
            } catch (error) {
                console.error('Error:', error);
                Swal.fire('Error', 'Error al obtener los detalles de la llamada', 'error');
            }
        }

        // Función para aceptar llamada
        async function acceptCall(callId) {
            try {
                const result = await Swal.fire({
                    title: '¿Aceptar Llamada?',
                    text: '¿Estás seguro de que deseas aceptar esta video llamada?',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#28a745',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'Sí, aceptar',
                    cancelButtonText: 'Cancelar'
                });

                if (result.isConfirmed) {
                    Swal.fire({
                        title: 'Aceptando...',
                        text: 'Por favor espera',
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });

                    const formData = new FormData();
                    formData.append('action', 'accept_call');
                    formData.append('call_id', callId);

                    const response = await fetch('messages_vet.php', {
                        method: 'POST',
                        body: formData
                    });

                    const data = await response.json();

                    if (data.success) {
                        Swal.fire({
                            title: '¡Llamada Aceptada!',
                            text: data.message,
                            icon: 'success',
                            timer: 2000,
                            showConfirmButton: false
                        }).then(() => {
                            location.reload();
                        });
                    } else {
                        throw new Error(data.message);
                    }
                }
            } catch (error) {
                console.error('Error:', error);
                Swal.fire('Error', 'Error al aceptar la llamada', 'error');
            }
        }

        // Función para finalizar llamada
        async function endCall(callId) {
            try {
                const result = await Swal.fire({
                    title: '¿Finalizar Llamada?',
                    text: '¿Estás seguro de que deseas finalizar esta video llamada?',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#dc3545',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'Sí, finalizar',
                    cancelButtonText: 'Cancelar'
                });

                if (result.isConfirmed) {
                    Swal.fire({
                        title: 'Finalizando...',
                        text: 'Por favor espera',
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });

                    const formData = new FormData();
                    formData.append('action', 'end_call');
                    formData.append('call_id', callId);

                    const response = await fetch('messages_vet.php', {
                        method: 'POST',
                        body: formData
                    });

                    const data = await response.json();

                    if (data.success) {
                        Swal.fire({
                            title: '¡Llamada Finalizada!',
                            text: data.message,
                            icon: 'success',
                            timer: 2000,
                            showConfirmButton: false
                        }).then(() => {
                            location.reload();
                        });
                    } else {
                        throw new Error(data.message);
                    }
                }
            } catch (error) {
                console.error('Error:', error);
                Swal.fire('Error', 'Error al finalizar la llamada', 'error');
            }
        }

        // Función para calcular duración de llamada
        function getCallDuration(startTime) {
            const start = new Date(startTime);
            const now = new Date();
            const diff = Math.floor((now - start) / 1000); // diferencia en segundos
            
            const minutes = Math.floor(diff / 60);
            const seconds = diff % 60;
            
            return `${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;
        }

        // Actualizar timers para llamadas activas
        function updateTimers() {
            const activeCalls = document.querySelectorAll('[data-call-id]');
            activeCalls.forEach(callRow => {
                const callId = callRow.getAttribute('data-call-id');
                const status = callRow.querySelector('.status-badge').textContent.trim();
                
                if (status === 'Activa') {
                    const timerElement = document.getElementById(`timer-${callId}`);
                    if (timerElement) {
                        const startTime = callRow.getAttribute('data-start-time');
                        if (startTime) {
                            timerElement.textContent = getCallDuration(startTime);
                        }
                    }
                }
            });
        }

        // Actualizar timers cada segundo
        setInterval(updateTimers, 1000);
    </script>
</body>
</html> 