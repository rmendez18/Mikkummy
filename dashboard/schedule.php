<?php
session_start();
require_once '../config/database.php';

// Verificar si el usuario está logueado (veterinario o usuario)
$is_veterinarian = isset($_SESSION['veterinarios_id']) && $_SESSION['veterinarios_role'] == 3;
$is_user = isset($_SESSION['user_id']) && $_SESSION['user_role'] == 2;

if (!$is_veterinarian && !$is_user) {
    header('Location: login_vet.php');
    exit;
}

// Obtener información del veterinario si está logueado como veterinario
$veterinario = null;
if ($is_veterinarian) {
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
}

// Obtener todos los veterinarios y sus horarios
try {
    $stmt = $conn->prepare("
        SELECT v.id, v.name, v.specialty, v.status,
               s.day_of_week, s.start_time, s.end_time, s.is_available, 
               s.max_appointments, s.notes,
               (SELECT COUNT(*) FROM appointments a 
                WHERE a.veterinarian_id = v.id 
                AND DATE(a.appointment_date) = CURDATE()
                AND DAYOFWEEK(a.appointment_date) = CASE s.day_of_week
                    WHEN 'monday' THEN 2
                    WHEN 'tuesday' THEN 3
                    WHEN 'wednesday' THEN 4
                    WHEN 'thursday' THEN 5
                    WHEN 'friday' THEN 6
                    WHEN 'saturday' THEN 7
                    WHEN 'sunday' THEN 1
                END) as today_appointments
        FROM veterinarians v
        LEFT JOIN schedule s ON v.id = s.veterinarian_id
        WHERE v.status IN ('available', 'active')
        ORDER BY v.name ASC, 
                 FIELD(s.day_of_week, 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday')
    ");
    $stmt->execute();
    $veterinarians_schedule = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    error_log("Error al obtener horarios: " . $e->getMessage());
    $veterinarians_schedule = [];
}

// Organizar datos por veterinario
$veterinarians = [];
foreach ($veterinarians_schedule as $row) {
    $vet_id = $row['id'];
    if (!isset($veterinarians[$vet_id])) {
        $veterinarians[$vet_id] = [
            'id' => $row['id'],
            'name' => $row['name'],
            'specialty' => $row['specialty'],
            'status' => $row['status'],
            'schedule' => []
        ];
    }
    if ($row['day_of_week']) {
        $veterinarians[$vet_id]['schedule'][$row['day_of_week']] = [
            'start_time' => $row['start_time'],
            'end_time' => $row['end_time'],
            'is_available' => $row['is_available'],
            'max_appointments' => $row['max_appointments'],
            'notes' => $row['notes'],
            'today_appointments' => $row['today_appointments']
        ];
    }
}

// Función para obtener el nombre del día en español
function getDayName($day) {
    $days = [
        'monday' => 'Lunes',
        'tuesday' => 'Martes',
        'wednesday' => 'Miércoles',
        'thursday' => 'Jueves',
        'friday' => 'Viernes',
        'saturday' => 'Sábado',
        'sunday' => 'Domingo'
    ];
    return $days[$day] ?? ucfirst($day);
}

// Función para obtener el día actual
function getCurrentDay() {
    $days = ['sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday'];
    return $days[date('w')];
}

// Procesar actualización de horario (solo para veterinarios)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $is_veterinarian) {
    $response = ['success' => false, 'message' => ''];
    
    try {
        $day_of_week = $_POST['day_of_week'] ?? '';
        $start_time = $_POST['start_time'] ?? '';
        $end_time = $_POST['end_time'] ?? '';
        $is_available = $_POST['is_available'] ?? true;
        $max_appointments = $_POST['max_appointments'] ?? 10;
        $notes = $_POST['notes'] ?? '';
        
        // Validar campos requeridos
        if (empty($day_of_week) || empty($start_time) || empty($end_time)) {
            throw new Exception("Día, hora de inicio y hora de fin son requeridos");
        }
        
        // Verificar si ya existe un horario para ese día
        $stmt = $conn->prepare("SELECT id FROM schedule WHERE veterinarian_id = ? AND day_of_week = ?");
        $stmt->execute([$_SESSION['veterinarios_id'], $day_of_week]);
        $existing = $stmt->fetch();
        
        if ($existing) {
            // Actualizar horario existente
            $stmt = $conn->prepare("
                UPDATE schedule 
                SET start_time = ?, end_time = ?, is_available = ?, max_appointments = ?, notes = ? 
                WHERE id = ?
            ");
            $stmt->execute([$start_time, $end_time, $is_available, $max_appointments, $notes, $existing['id']]);
        } else {
            // Crear nuevo horario
            $stmt = $conn->prepare("
                INSERT INTO schedule (veterinarian_id, day_of_week, start_time, end_time, is_available, max_appointments, notes) 
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$_SESSION['veterinarios_id'], $day_of_week, $start_time, $end_time, $is_available, $max_appointments, $notes]);
        }
        
        $response['success'] = true;
        $response['message'] = 'Horario actualizado exitosamente';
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
    <title>Horarios de Veterinarios - Mikummy</title>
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
        
        .schedule-card {
            border-left: 4px solid var(--primary-color);
            transition: all 0.3s ease;
        }
        
        .schedule-card:hover {
            background-color: rgba(255,107,107,0.05);
            transform: translateX(5px);
        }
        
        .status-badge {
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: 500;
        }
        
        .status-available {
            background-color: #d4edda;
            color: #155724;
        }
        
        .status-busy {
            background-color: #fff3cd;
            color: #856404;
        }
        
        .status-offline {
            background-color: #f8d7da;
            color: #721c24;
        }
        
        .time-slot {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 10px;
            font-weight: 500;
            margin: 0.25rem;
            display: inline-block;
        }
        
        .unavailable-slot {
            background-color: #6c757d;
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 10px;
            font-weight: 500;
            margin: 0.25rem;
            display: inline-block;
            opacity: 0.6;
        }
        
        .today-highlight {
            background: linear-gradient(135deg, #28a745, #20c997);
            color: white;
            border-radius: 10px;
            padding: 0.5rem;
            margin: 0.25rem;
            font-weight: bold;
        }
        
        .appointment-count {
            background-color: var(--secondary-color);
            color: white;
            border-radius: 50%;
            width: 25px;
            height: 25px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.8rem;
            font-weight: bold;
            margin-left: 0.5rem;
        }
        
        .vet-avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid var(--primary-color);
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
        
        .schedule-details {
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
            
            .time-slot, .unavailable-slot {
                font-size: 0.8rem;
                padding: 0.3rem 0.8rem;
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
                        <?php if ($is_veterinarian): ?>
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
                                <a class="nav-link active" href="schedule.php">
                                    <iconify-icon icon="mdi:clock-time-four"></iconify-icon>
                                    Horario
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="messages_vet.php">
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
                        <?php else: ?>
                            <li class="nav-item">
                                <a class="nav-link" href="../index.php">
                                    <iconify-icon icon="mdi:home"></iconify-icon>
                                    Inicio
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="../shop.php">
                                    <iconify-icon icon="mdi:shopping"></iconify-icon>
                                    Tienda
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="../blog.php">
                                    <iconify-icon icon="mdi:post"></iconify-icon>
                                    Blog
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="../contact.php">
                                    <iconify-icon icon="mdi:phone"></iconify-icon>
                                    Contacto
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="../logout.php">
                                    <iconify-icon icon="mdi:logout"></iconify-icon>
                                    Cerrar Sesión
                                </a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </div>
            </nav>

            <!-- Contenido principal -->
            <main class="col-lg-10 ms-lg-auto px-4 py-5">
                <!-- Header -->
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h2>
                            <iconify-icon icon="mdi:clock-time-four"></iconify-icon>
                            Horarios de Veterinarios
                        </h2>
                        <p class="text-muted">Consulta los horarios disponibles de nuestros veterinarios</p>
                    </div>
                    <?php if ($is_veterinarian): ?>
                        <button class="btn btn-primary" onclick="showEditScheduleModal()">
                            <iconify-icon icon="mdi:plus"></iconify-icon>
                            Editar Mi Horario
                        </button>
                    <?php endif; ?>
                </div>

                <!-- Filtros -->
                <div class="card mb-4">
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label">Veterinario</label>
                                <select class="form-select" id="vetFilter">
                                    <option value="">Todos los veterinarios</option>
                                    <?php foreach ($veterinarians as $vet): ?>
                                        <option value="<?php echo $vet['id']; ?>">
                                            <?php echo htmlspecialchars($vet['name']); ?> - <?php echo htmlspecialchars($vet['specialty']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Día de la semana</label>
                                <select class="form-select" id="dayFilter">
                                    <option value="">Todos los días</option>
                                    <option value="monday">Lunes</option>
                                    <option value="tuesday">Martes</option>
                                    <option value="wednesday">Miércoles</option>
                                    <option value="thursday">Jueves</option>
                                    <option value="friday">Viernes</option>
                                    <option value="saturday">Sábado</option>
                                    <option value="sunday">Domingo</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Estado</label>
                                <select class="form-select" id="statusFilter">
                                    <option value="">Todos los estados</option>
                                    <option value="available">Disponible</option>
                                    <option value="busy">Ocupado</option>
                                    <option value="offline">Desconectado</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Lista de Veterinarios y Horarios -->
                <div class="row">
                    <?php foreach ($veterinarians as $vet): ?>
                        <div class="col-lg-6 col-xl-4 mb-4 vet-schedule-card" 
                             data-vet-id="<?php echo $vet['id']; ?>" 
                             data-specialty="<?php echo htmlspecialchars($vet['specialty']); ?>"
                             data-status="<?php echo $vet['status']; ?>">
                            <div class="card schedule-card h-100">
                                <div class="card-header">
                                    <div class="d-flex align-items-center">
                                        <img src="<?php echo htmlspecialchars($vet['avatar'] ?? 'https://via.placeholder.com/60x60'); ?>" 
                                             alt="Avatar" class="vet-avatar me-3">
                                        <div>
                                            <h5 class="mb-1"><?php echo htmlspecialchars($vet['name']); ?></h5>
                                            <p class="mb-0 text-muted"><?php echo htmlspecialchars($vet['specialty']); ?></p>
                                            <span class="status-badge status-<?php echo $vet['status']; ?>">
                                                <?php echo ucfirst($vet['status']); ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-body">
                                    <h6 class="card-title mb-3">
                                        <iconify-icon icon="mdi:calendar-week"></iconify-icon>
                                        Horario Semanal
                                    </h6>
                                    
                                    <?php 
                                    $days = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];
                                    $current_day = getCurrentDay();
                                    ?>
                                    
                                    <?php foreach ($days as $day): ?>
                                        <?php if (isset($vet['schedule'][$day])): ?>
                                            <?php $schedule = $vet['schedule'][$day]; ?>
                                            <div class="mb-2 <?php echo ($day === $current_day) ? 'today-highlight' : ''; ?>">
                                                <div class="d-flex justify-content-between align-items-center">
                                                    <span class="fw-bold">
                                                        <?php echo getDayName($day); ?>
                                                        <?php if ($day === $current_day): ?>
                                                            <iconify-icon icon="mdi:star" style="color: #ffd700;"></iconify-icon>
                                                        <?php endif; ?>
                                                    </span>
                                                    <?php if ($schedule['today_appointments'] > 0): ?>
                                                        <span class="appointment-count">
                                                            <?php echo $schedule['today_appointments']; ?>
                                                        </span>
                                                    <?php endif; ?>
                                                </div>
                                                
                                                <?php if ($schedule['is_available']): ?>
                                                    <span class="time-slot">
                                                        <iconify-icon icon="mdi:clock-outline"></iconify-icon>
                                                        <?php echo date('H:i', strtotime($schedule['start_time'])); ?> - 
                                                        <?php echo date('H:i', strtotime($schedule['end_time'])); ?>
                                                    </span>
                                                    <small class="text-muted d-block">
                                                        Máx: <?php echo $schedule['max_appointments']; ?> citas
                                                        <?php if ($schedule['notes']): ?>
                                                            • <?php echo htmlspecialchars($schedule['notes']); ?>
                                                        <?php endif; ?>
                                                    </small>
                                                <?php else: ?>
                                                    <span class="unavailable-slot">
                                                        <iconify-icon icon="mdi:close"></iconify-icon>
                                                        No disponible
                                                    </span>
                                                    <?php if ($schedule['notes']): ?>
                                                        <small class="text-muted d-block">
                                                            <?php echo htmlspecialchars($schedule['notes']); ?>
                                                        </small>
                                                    <?php endif; ?>
                                                <?php endif; ?>
                                            </div>
                                        <?php else: ?>
                                            <div class="mb-2">
                                                <span class="fw-bold"><?php echo getDayName($day); ?></span>
                                                <span class="unavailable-slot">
                                                    <iconify-icon icon="mdi:close"></iconify-icon>
                                                    Sin horario
                                                </span>
                                            </div>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </div>
                                <div class="card-footer">
                                    <div class="btn-group w-100" role="group">
                                        <button class="btn btn-sm btn-outline-primary" onclick="viewVetDetails(<?php echo $vet['id']; ?>)" title="Ver Detalles">
                                            <iconify-icon icon="mdi:eye"></iconify-icon>
                                            Ver Detalles
                                        </button>
                                        <?php if ($is_user): ?>
                                            <button class="btn btn-sm btn-outline-success" onclick="bookAppointment(<?php echo $vet['id']; ?>)" title="Agendar Cita">
                                                <iconify-icon icon="mdi:calendar-plus"></iconify-icon>
                                                Agendar
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </main>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.0.19/dist/sweetalert2.all.min.js"></script>
    <script src="https://code.iconify.design/iconify-icon/1.0.7/iconify-icon.min.js"></script>
    
    <script>
        // Función para filtrar veterinarios
        function filterVeterinarians() {
            const vetFilter = document.getElementById('vetFilter').value;
            const dayFilter = document.getElementById('dayFilter').value;
            const statusFilter = document.getElementById('statusFilter').value;
            
            const cards = document.querySelectorAll('.vet-schedule-card');
            
            cards.forEach(card => {
                let show = true;
                
                // Filtro por veterinario
                if (vetFilter && card.getAttribute('data-vet-id') !== vetFilter) {
                    show = false;
                }
                
                // Filtro por estado
                if (statusFilter && card.getAttribute('data-status') !== statusFilter) {
                    show = false;
                }
                
                // Filtro por día (implementar lógica específica si es necesario)
                if (dayFilter) {
                    // Aquí se podría implementar filtro por día específico
                }
                
                card.style.display = show ? 'block' : 'none';
            });
        }
        
        // Función para ver detalles del veterinario
        function viewVetDetails(vetId) {
            Swal.fire({
                title: 'Detalles del Veterinario',
                text: 'Esta funcionalidad estará disponible próximamente',
                icon: 'info',
                confirmButtonText: 'Entendido'
            });
        }
        
        // Función para agendar cita (solo para usuarios)
        function bookAppointment(vetId) {
            Swal.fire({
                title: 'Agendar Cita',
                text: 'Serás redirigido a la página de citas',
                icon: 'info',
                confirmButtonText: 'Continuar'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = '../appointments.php?vet_id=' + vetId;
                }
            });
        }
        
        // Función para editar horario (solo para veterinarios)
        function showEditScheduleModal() {
            Swal.fire({
                title: 'Editar Mi Horario',
                text: 'Esta funcionalidad estará disponible próximamente',
                icon: 'info',
                confirmButtonText: 'Entendido'
            });
        }
        
        // Event listeners para filtros
        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('vetFilter').addEventListener('change', filterVeterinarians);
            document.getElementById('dayFilter').addEventListener('change', filterVeterinarians);
            document.getElementById('statusFilter').addEventListener('change', filterVeterinarians);
        });
    </script>
</body>
</html> 