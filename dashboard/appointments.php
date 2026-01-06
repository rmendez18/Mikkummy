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

// Obtener mascotas disponibles para citas
try {
    $stmt = $conn->prepare("
        SELECT p.*, u.fullname as owner_name, u.email as owner_email, u.phone as owner_phone
        FROM pets p
        LEFT JOIN users u ON p.user_id = u.id
        ORDER BY p.name ASC
    ");
    $stmt->execute();
    $mascotas_disponibles = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    error_log("Error al obtener mascotas: " . $e->getMessage());
    $mascotas_disponibles = [];
}

// Obtener citas del veterinario
try {
    $stmt = $conn->prepare("
        SELECT c.*, p.name as pet_name, p.type as pet_type, p.breed as pet_breed,
               u.fullname as owner_name, u.phone as owner_phone
        FROM appointments c
        LEFT JOIN pets p ON c.pet_id = p.id
        LEFT JOIN users u ON p.user_id = u.id
        WHERE c.veterinarian_id = ?
        ORDER BY c.appointment_date DESC
    ");
    $stmt->execute([$_SESSION['veterinarios_id']]);
    $citas_veterinario = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    error_log("Error al obtener citas: " . $e->getMessage());
    $citas_veterinario = [];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <title>Citas - Mikummy</title>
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
        
        .appointment-card {
            border-left: 4px solid var(--primary-color);
            margin-bottom: 1rem;
        }
        
        .appointment-card.pending {
            border-left-color: #ffc107;
        }
        
        .appointment-card.completed {
            border-left-color: #28a745;
        }
        
        .appointment-card.cancelled {
            border-left-color: #dc3545;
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
        
        .status-completed {
            background-color: #d4edda;
            color: #155724;
        }
        
        .status-cancelled {
            background-color: #f8d7da;
            color: #721c24;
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
                            <a class="nav-link" href="profile_vet.php">
                                <iconify-icon icon="mdi:account"></iconify-icon>
                                Mi Perfil
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="appointments.php">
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
                <!-- Header con estadísticas -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card bg-primary text-white">
                            <div class="card-body text-center">
                                <h3><?php echo count(array_filter($citas_veterinario, function($cita) { return $cita['status'] === 'scheduled'; })); ?></h3>
                                <p class="mb-0">Citas Programadas</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card bg-success text-white">
                            <div class="card-body text-center">
                                <h3><?php echo count(array_filter($citas_veterinario, function($cita) { return $cita['status'] === 'confirmed'; })); ?></h3>
                                <p class="mb-0">Citas Confirmadas</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card bg-info text-white">
                            <div class="card-body text-center">
                                <h3><?php echo count(array_filter($citas_veterinario, function($cita) { return $cita['status'] === 'completed'; })); ?></h3>
                                <p class="mb-0">Citas Completadas</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card bg-warning text-white">
                            <div class="card-body text-center">
                                <h3><?php echo count($mascotas_disponibles); ?></h3>
                                <p class="mb-0">Pacientes Registrados</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Sección de Citas -->
                <div class="card mb-4">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0">
                            <iconify-icon icon="mdi:calendar-check" class="me-2"></iconify-icon>
                            Gestión de Citas
                        </h5>
                    </div>
                    <div class="card-body">
                        <!-- Botón para crear nueva cita -->
                        <div class="mb-4">
                            <button class="btn btn-primary" onclick="showCreateAppointmentModal()">
                                <iconify-icon icon="mdi:plus" class="me-2"></iconify-icon>
                                Crear Nueva Cita
                            </button>
                        </div>

                        <!-- Filtros de citas -->
                        <div class="row mb-4">
                            <div class="col-md-3">
                                <select class="form-select" id="statusFilter" onchange="filterAppointments()">
                                    <option value="">Todos los estados</option>
                                    <option value="scheduled">Programadas</option>
                                    <option value="confirmed">Confirmadas</option>
                                    <option value="in_progress">En Progreso</option>
                                    <option value="completed">Completadas</option>
                                    <option value="cancelled">Canceladas</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <select class="form-select" id="typeFilter" onchange="filterAppointments()">
                                    <option value="">Todos los tipos</option>
                                    <option value="consultation">Consulta</option>
                                    <option value="vaccination">Vacunación</option>
                                    <option value="surgery">Cirugía</option>
                                    <option value="emergency">Emergencia</option>
                                    <option value="follow_up">Seguimiento</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <input type="date" class="form-control" id="dateFilter" onchange="filterAppointments()">
                            </div>
                            <div class="col-md-3">
                                <button class="btn btn-outline-secondary" onclick="clearFilters()">
                                    <iconify-icon icon="mdi:refresh" class="me-2"></iconify-icon>
                                    Limpiar Filtros
                                </button>
                            </div>
                        </div>

                        <!-- Tabla de citas -->
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Fecha y Hora</th>
                                        <th>Mascota</th>
                                        <th>Dueño</th>
                                        <th>Tipo</th>
                                        <th>Motivo</th>
                                        <th>Estado</th>
                                        <th>Duración</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody id="appointmentsTable">
                                    <?php if (empty($citas_veterinario)): ?>
                                        <tr>
                                            <td colspan="8" class="text-center py-4">
                                                <iconify-icon icon="mdi:calendar-off" style="font-size: 3rem; color: #ccc;"></iconify-icon>
                                                <p class="mt-3 text-muted">No hay citas programadas</p>
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($citas_veterinario as $cita): ?>
                                            <tr data-appointment-id="<?php echo $cita['id']; ?>" 
                                                data-status="<?php echo $cita['status']; ?>" 
                                                data-type="<?php echo $cita['appointment_type']; ?>"
                                                data-date="<?php echo date('Y-m-d', strtotime($cita['appointment_date'])); ?>">
                                                <td>
                                                    <strong><?php echo date('d/m/Y', strtotime($cita['appointment_date'])); ?></strong>
                                                    <br>
                                                    <small class="text-muted"><?php echo date('H:i', strtotime($cita['appointment_date'])); ?></small>
                                                </td>
                                                <td>
                                                    <div>
                                                        <strong><?php echo htmlspecialchars($cita['pet_name']); ?></strong>
                                                        <br>
                                                        <small class="text-muted">
                                                            <?php echo htmlspecialchars($cita['pet_type']); ?> - 
                                                            <?php echo htmlspecialchars($cita['pet_breed']); ?>
                                                        </small>
                    </div>
                                                </td>
                                                <td>
                                        <div>
                                                        <strong><?php echo htmlspecialchars($cita['owner_name']); ?></strong>
                                                        <br>
                                                        <small class="text-muted"><?php echo htmlspecialchars($cita['owner_phone']); ?></small>
                                        </div>
                                                </td>
                                                <td>
                                                    <span class="badge bg-info"><?php echo ucfirst($cita['appointment_type']); ?></span>
                                                </td>
                                                <td>
                                                    <span class="appointment-reason" title="<?php echo htmlspecialchars($cita['reason']); ?>">
                                                        <?php echo htmlspecialchars(substr($cita['reason'], 0, 30)); ?>
                                                        <?php if (strlen($cita['reason']) > 30): ?>...<?php endif; ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <span class="status-badge status-<?php echo $cita['status']; ?>">
                                                        <?php echo ucfirst(str_replace('_', ' ', $cita['status'])); ?>
                                        </span>
                                                </td>
                                                <td>
                                                    <span class="badge bg-secondary"><?php echo $cita['duration_minutes']; ?> min</span>
                                                </td>
                                                <td>
                                                    <div class="btn-group" role="group">
                                                        <button class="btn btn-sm btn-outline-primary" onclick="viewAppointment(<?php echo $cita['id']; ?>)">
                                            <iconify-icon icon="mdi:eye"></iconify-icon>
                                        </button>
                                                        <button class="btn btn-sm btn-outline-success" onclick="editAppointment(<?php echo $cita['id']; ?>)">
                                                            <iconify-icon icon="mdi:pencil"></iconify-icon>
                                            </button>
                                                        <button class="btn btn-sm btn-outline-danger" onclick="cancelAppointment(<?php echo $cita['id']; ?>, '<?php echo htmlspecialchars($cita['pet_name']); ?>')">
                                                <iconify-icon icon="mdi:close"></iconify-icon>
                                            </button>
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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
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

            // Agregar tooltips a los textos truncados
            const appointmentReasons = document.querySelectorAll('.appointment-reason');
            appointmentReasons.forEach(element => {
                if (element.title) {
                    new bootstrap.Tooltip(element);
                }
            });
        });

        // ===== FUNCIONES PARA GESTIÓN DE CITAS =====

        // Función para mostrar modal de crear cita
        function showCreateAppointmentModal() {
            Swal.fire({
                title: 'Crear Nueva Cita',
                html: `
                    <form id="createAppointmentForm">
                        <div class="mb-3">
                            <label for="petSelect" class="form-label">Mascota</label>
                            <select class="form-control" id="petSelect" required>
                                <option value="">Seleccionar mascota</option>
                                <?php foreach ($mascotas_disponibles as $mascota): ?>
                                    <option value="<?php echo $mascota['id']; ?>">
                                        <?php echo htmlspecialchars($mascota['name']); ?> 
                                        (<?php echo htmlspecialchars($mascota['owner_name']); ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="appointmentDate" class="form-label">Fecha y Hora</label>
                            <input type="datetime-local" class="form-control" id="appointmentDate" required>
                        </div>
                        <div class="mb-3">
                            <label for="appointmentType" class="form-label">Tipo de Cita</label>
                            <select class="form-control" id="appointmentType" required>
                                <option value="consultation">Consulta</option>
                                <option value="vaccination">Vacunación</option>
                                <option value="surgery">Cirugía</option>
                                <option value="emergency">Emergencia</option>
                                <option value="follow_up">Seguimiento</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="appointmentReason" class="form-label">Motivo</label>
                            <textarea class="form-control" id="appointmentReason" rows="3" required></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="appointmentNotes" class="form-label">Notas</label>
                            <textarea class="form-control" id="appointmentNotes" rows="2"></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="appointmentDuration" class="form-label">Duración (minutos)</label>
                            <input type="number" class="form-control" id="appointmentDuration" value="30" min="15" max="180" required>
                        </div>
                    </form>
                `,
                showCancelButton: true,
                confirmButtonText: 'Crear Cita',
                cancelButtonText: 'Cancelar',
                preConfirm: () => {
                    const petId = document.getElementById('petSelect').value;
                    const appointmentDate = document.getElementById('appointmentDate').value;
                    const appointmentType = document.getElementById('appointmentType').value;
                    const appointmentReason = document.getElementById('appointmentReason').value;
                    const appointmentNotes = document.getElementById('appointmentNotes').value;
                    const appointmentDuration = document.getElementById('appointmentDuration').value;
                    
                    if (!petId || !appointmentDate || !appointmentType || !appointmentReason) {
                        Swal.showValidationMessage('Por favor completa todos los campos requeridos');
                        return false;
                    }
                    
                    return {
                        pet_id: petId,
                        appointment_date: appointmentDate,
                        appointment_type: appointmentType,
                        reason: appointmentReason,
                        notes: appointmentNotes,
                        duration_minutes: appointmentDuration
                    };
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    createAppointment(result.value);
                }
            });
        }

        // Función para crear cita
        async function createAppointment(appointmentData) {
            try {
                const formData = new FormData();
                formData.append('action', 'create');
                formData.append('veterinarian_id', <?php echo $_SESSION['veterinarios_id']; ?>);
                formData.append('pet_id', appointmentData.pet_id);
                formData.append('appointment_date', appointmentData.appointment_date);
                formData.append('appointment_type', appointmentData.appointment_type);
                formData.append('reason', appointmentData.reason);
                formData.append('notes', appointmentData.notes);
                formData.append('duration_minutes', appointmentData.duration_minutes);

                const response = await fetch('ajax/appointment_actions.php', {
                    method: 'POST',
                    body: formData
                });

                const data = await response.json();

                if (data.success) {
                    Swal.fire({
                        icon: 'success',
                        title: '¡Cita creada!',
                        text: data.message,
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
            } catch (error) {
                console.error('Error al crear cita:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Error al crear la cita'
                });
            }
        }

        // Función para ver detalles de cita
        async function viewAppointment(appointmentId) {
            try {
                Swal.fire({
                    title: 'Cargando detalles...',
                    text: 'Obteniendo información de la cita',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });

                const formData = new FormData();
                formData.append('action', 'get_details');
                formData.append('appointment_id', appointmentId);

                const response = await fetch('ajax/appointment_actions.php', {
                    method: 'POST',
                    body: formData
                });

                const data = await response.json();

                if (data.success) {
                    const appointment = data.appointment;
                    const statusText = {
                        'scheduled': 'Programada',
                        'confirmed': 'Confirmada',
                        'in_progress': 'En Progreso',
                        'completed': 'Completada',
                        'cancelled': 'Cancelada'
                    };

                    const typeText = {
                        'consultation': 'Consulta',
                        'vaccination': 'Vacunación',
                        'surgery': 'Cirugía',
                        'emergency': 'Emergencia',
                        'follow_up': 'Seguimiento'
                    };

                    Swal.fire({
                        title: `Detalles de la Cita #${appointment.id}`,
                        html: `
                            <div class="text-start">
                                <div class="appointment-info mb-3">
                                    <h6><iconify-icon icon="mdi:calendar"></iconify-icon> Fecha y Hora</h6>
                                    <p class="mb-0">${new Date(appointment.appointment_date).toLocaleString('es-ES')}</p>
                                </div>
                                
                                <div class="appointment-info mb-3">
                                    <h6><iconify-icon icon="mdi:paw"></iconify-icon> Información de la Mascota</h6>
                                    <p class="mb-1"><strong>Nombre:</strong> ${appointment.pet_name}</p>
                                    <p class="mb-1"><strong>Tipo:</strong> ${appointment.pet_type}</p>
                                    <p class="mb-0"><strong>Raza:</strong> ${appointment.pet_breed}</p>
                                </div>
                                
                                <div class="appointment-info mb-3">
                                    <h6><iconify-icon icon="mdi:account"></iconify-icon> Información del Dueño</h6>
                                    <p class="mb-1"><strong>Nombre:</strong> ${appointment.owner_name}</p>
                                    <p class="mb-0"><strong>Teléfono:</strong> ${appointment.owner_phone}</p>
                                </div>
                                
                                <div class="appointment-info mb-3">
                                    <h6><iconify-icon icon="mdi:medical-bag"></iconify-icon> Detalles de la Cita</h6>
                                    <p class="mb-1"><strong>Tipo:</strong> ${typeText[appointment.appointment_type]}</p>
                                    <p class="mb-1"><strong>Estado:</strong> <span class="status-badge status-${appointment.status}">${statusText[appointment.status]}</span></p>
                                    <p class="mb-1"><strong>Duración:</strong> ${appointment.duration_minutes} minutos</p>
                                    <p class="mb-1"><strong>Motivo:</strong> ${appointment.reason}</p>
                                    ${appointment.notes ? `<p class="mb-0"><strong>Notas:</strong> ${appointment.notes}</p>` : ''}
                                </div>
                                
                                <div class="appointment-info mb-3">
                                    <h6><iconify-icon icon="mdi:clock-outline"></iconify-icon> Información del Sistema</h6>
                                    <p class="mb-1"><strong>Creada:</strong> ${new Date(appointment.created_at).toLocaleString('es-ES')}</p>
                                    <p class="mb-0"><strong>Actualizada:</strong> ${new Date(appointment.updated_at).toLocaleString('es-ES')}</p>
                                </div>
                            </div>
                        `,
                        width: '600px',
                        showConfirmButton: true,
                        confirmButtonText: 'Cerrar',
                        confirmButtonColor: '#3085d6'
                    });
                } else {
                    throw new Error(data.message);
                }
            } catch (error) {
                console.error('Error al obtener detalles de la cita:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'No se pudieron cargar los detalles de la cita'
                });
            }
        }

        // Función para editar cita
        async function editAppointment(appointmentId) {
            try {
                // Primero obtener los datos actuales de la cita
                const formData = new FormData();
                formData.append('action', 'get_details');
                formData.append('appointment_id', appointmentId);

                const response = await fetch('ajax/appointment_actions.php', {
                    method: 'POST',
                    body: formData
                });

                const data = await response.json();

                if (!data.success) {
                    throw new Error(data.message);
                }

                const appointment = data.appointment;
                const appointmentDate = new Date(appointment.appointment_date);
                const formattedDate = appointmentDate.toISOString().slice(0, 16);

                Swal.fire({
                    title: 'Editar Cita',
                    html: `
                        <form id="editAppointmentForm">
                            <div class="mb-3">
                                <label for="editAppointmentDate" class="form-label">Fecha y Hora</label>
                                <input type="datetime-local" class="form-control" id="editAppointmentDate" value="${formattedDate}" required>
                            </div>
                            <div class="mb-3">
                                <label for="editAppointmentType" class="form-label">Tipo de Cita</label>
                                <select class="form-control" id="editAppointmentType" required>
                                    <option value="consultation" ${appointment.appointment_type === 'consultation' ? 'selected' : ''}>Consulta</option>
                                    <option value="vaccination" ${appointment.appointment_type === 'vaccination' ? 'selected' : ''}>Vacunación</option>
                                    <option value="surgery" ${appointment.appointment_type === 'surgery' ? 'selected' : ''}>Cirugía</option>
                                    <option value="emergency" ${appointment.appointment_type === 'emergency' ? 'selected' : ''}>Emergencia</option>
                                    <option value="follow_up" ${appointment.appointment_type === 'follow_up' ? 'selected' : ''}>Seguimiento</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label for="editAppointmentReason" class="form-label">Motivo</label>
                                <textarea class="form-control" id="editAppointmentReason" rows="3" required>${appointment.reason}</textarea>
                            </div>
                            <div class="mb-3">
                                <label for="editAppointmentNotes" class="form-label">Notas</label>
                                <textarea class="form-control" id="editAppointmentNotes" rows="2">${appointment.notes || ''}</textarea>
                            </div>
                            <div class="mb-3">
                                <label for="editAppointmentDuration" class="form-label">Duración (minutos)</label>
                                <input type="number" class="form-control" id="editAppointmentDuration" value="${appointment.duration_minutes}" min="15" max="180" required>
                            </div>
                            <div class="mb-3">
                                <label for="editAppointmentStatus" class="form-label">Estado</label>
                                <select class="form-control" id="editAppointmentStatus" required>
                                    <option value="scheduled" ${appointment.status === 'scheduled' ? 'selected' : ''}>Programada</option>
                                    <option value="confirmed" ${appointment.status === 'confirmed' ? 'selected' : ''}>Confirmada</option>
                                    <option value="in_progress" ${appointment.status === 'in_progress' ? 'selected' : ''}>En Progreso</option>
                                    <option value="completed" ${appointment.status === 'completed' ? 'selected' : ''}>Completada</option>
                                    <option value="cancelled" ${appointment.status === 'cancelled' ? 'selected' : ''}>Cancelada</option>
                                </select>
                            </div>
                        </form>
                    `,
                    showCancelButton: true,
                    confirmButtonText: 'Guardar Cambios',
                    cancelButtonText: 'Cancelar',
                    preConfirm: () => {
                        const appointmentDate = document.getElementById('editAppointmentDate').value;
                        const appointmentType = document.getElementById('editAppointmentType').value;
                        const appointmentReason = document.getElementById('editAppointmentReason').value;
                        const appointmentNotes = document.getElementById('editAppointmentNotes').value;
                        const appointmentDuration = document.getElementById('editAppointmentDuration').value;
                        const appointmentStatus = document.getElementById('editAppointmentStatus').value;
                        
                        if (!appointmentDate || !appointmentType || !appointmentReason) {
                            Swal.showValidationMessage('Por favor completa todos los campos requeridos');
                            return false;
                        }
                        
                        return {
                            appointment_date: appointmentDate,
                            appointment_type: appointmentType,
                            reason: appointmentReason,
                            notes: appointmentNotes,
                            duration_minutes: appointmentDuration,
                            status: appointmentStatus
                        };
                    }
                }).then(async (result) => {
                    if (result.isConfirmed) {
                        await updateAppointment(appointmentId, result.value);
                    }
                });
            } catch (error) {
                console.error('Error al editar cita:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'No se pudo cargar la información de la cita'
                });
            }
        }

        // Función para actualizar cita
        async function updateAppointment(appointmentId, appointmentData) {
            try {
                const formData = new FormData();
                formData.append('action', 'update');
                formData.append('appointment_id', appointmentId);
                formData.append('appointment_date', appointmentData.appointment_date);
                formData.append('appointment_type', appointmentData.appointment_type);
                formData.append('reason', appointmentData.reason);
                formData.append('notes', appointmentData.notes);
                formData.append('duration_minutes', appointmentData.duration_minutes);
                formData.append('status', appointmentData.status);

                const response = await fetch('ajax/appointment_actions.php', {
                    method: 'POST',
                    body: formData
                });

                const data = await response.json();

                if (data.success) {
                    Swal.fire({
                        icon: 'success',
                        title: '¡Cita actualizada!',
                        text: data.message,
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
            } catch (error) {
                console.error('Error al actualizar cita:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Error al actualizar la cita'
                });
            }
        }

        // Función para cancelar/eliminar cita
        async function cancelAppointment(appointmentId, petName) {
            try {
                const result = await Swal.fire({
                    title: '¿Cancelar Cita?',
                    html: `
                        <p>¿Estás seguro de que deseas cancelar la cita para <strong>${petName}</strong>?</p>
                        <p class="text-danger"><small>Esta acción cambiará el estado de la cita a "Cancelada".</small></p>
                    `,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#3085d6',
                    confirmButtonText: 'Sí, cancelar',
                    cancelButtonText: 'No, mantener'
                });

                if (result.isConfirmed) {
                    const formData = new FormData();
                    formData.append('action', 'cancel');
                    formData.append('appointment_id', appointmentId);

                    const response = await fetch('ajax/appointment_actions.php', {
                        method: 'POST',
                        body: formData
                    });

                    const data = await response.json();

                    if (data.success) {
                        Swal.fire({
                            icon: 'success',
                            title: '¡Cita cancelada!',
                            text: data.message,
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
                }
            } catch (error) {
                console.error('Error al cancelar cita:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Error al cancelar la cita'
                });
            }
        }

        // Función para filtrar citas
        function filterAppointments() {
            const statusFilter = document.getElementById('statusFilter').value;
            const typeFilter = document.getElementById('typeFilter').value;
            const dateFilter = document.getElementById('dateFilter').value;
            
            const rows = document.querySelectorAll('#appointmentsTable tr[data-appointment-id]');
            
            rows.forEach(row => {
                let show = true;
                
                if (statusFilter && row.getAttribute('data-status') !== statusFilter) {
                    show = false;
                }
                
                if (typeFilter && row.getAttribute('data-type') !== typeFilter) {
                    show = false;
                }
                
                if (dateFilter && row.getAttribute('data-date') !== dateFilter) {
                    show = false;
                }
                
                row.style.display = show ? '' : 'none';
            });
        }

        // Función para limpiar filtros
        function clearFilters() {
            document.getElementById('statusFilter').value = '';
            document.getElementById('typeFilter').value = '';
            document.getElementById('dateFilter').value = '';
            
            const rows = document.querySelectorAll('#appointmentsTable tr[data-appointment-id]');
            rows.forEach(row => {
                row.style.display = '';
            });
        }
    </script>
</body>
</html> 