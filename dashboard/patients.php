<?php
session_start();
require_once '../config/database.php';

// Verificar si el usuario está logueado y es un veterinario
if (!isset($_SESSION['veterinarios_id']) || $_SESSION['veterinarios_role'] != 3) {
    header('Location: login_vet.php');
    exit;
}

// Obtener todos los pacientes con información de mascotas y dueños
try {
    $stmt = $conn->prepare("
        SELECT p.*, pt.name as pet_name, pt.type as pet_type, pt.breed as pet_breed, 
               pt.age as pet_age, pt.gender as pet_gender, pt.weight as pet_weight,
               u.fullname as owner_name, u.email as owner_email, u.phone as owner_phone
        FROM patients p
        LEFT JOIN pets pt ON p.pet_id = pt.id
        LEFT JOIN users u ON p.user_id = u.id
        ORDER BY p.created_at DESC
    ");
    $stmt->execute();
    $patients = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error al obtener pacientes: " . $e->getMessage());
    $patients = [];
}

// Obtener estadísticas
$total_patients = count($patients);
$active_patients = count(array_filter($patients, function($p) { return $p['status'] === 'active'; }));
$inactive_patients = count(array_filter($patients, function($p) { return $p['status'] === 'inactive'; }));
$deceased_patients = count(array_filter($patients, function($p) { return $p['status'] === 'deceased'; }));

// Obtener historial médico de todos los pacientes
try {
    $stmt = $conn->prepare("
        SELECT h.*, p.patient_code, pt.name as pet_name, pt.type as pet_type,
               v.name as veterinarian_name, v.specialty as veterinarian_specialty,
               u.fullname as owner_name
        FROM historial h
        LEFT JOIN patients p ON h.patient_id = p.id
        LEFT JOIN pets pt ON p.pet_id = pt.id
        LEFT JOIN veterinarians v ON h.veterinarian_id = v.id
        LEFT JOIN users u ON p.user_id = u.id
        ORDER BY h.consultation_date DESC
    ");
    $stmt->execute();
    $historial = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error al obtener historial: " . $e->getMessage());
    $historial = [];
}

// Función para obtener el historial de un paciente específico
function getPatientHistory($conn, $patient_id) {
    try {
        $stmt = $conn->prepare("
            SELECT h.*, v.name as veterinarian_name, v.specialty as veterinarian_specialty
            FROM historial h
            LEFT JOIN veterinarians v ON h.veterinarian_id = v.id
            WHERE h.patient_id = ?
            ORDER BY h.consultation_date DESC
        ");
        $stmt->execute([$patient_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error al obtener historial del paciente: " . $e->getMessage());
        return [];
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pacientes - Dashboard Veterinario</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11.0.19/dist/sweetalert2.min.css">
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
        
        .patient-card {
            border-left: 4px solid var(--primary-color);
            margin-bottom: 1rem;
        }
        
        .patient-card.active {
            border-left-color: #28a745;
        }
        
        .patient-card.inactive {
            border-left-color: #ffc107;
        }
        
        .patient-card.deceased {
            border-left-color: #dc3545;
        }
        
        .status-badge {
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: 500;
        }
        
        .status-active {
            background-color: #d4edda;
            color: #155724;
        }
        
        .status-inactive {
            background-color: #fff3cd;
            color: #856404;
        }
        
        .status-deceased {
            background-color: #f8d7da;
            color: #721c24;
        }
        
        .history-item {
            border-left: 3px solid var(--primary-color);
            padding: 1rem;
            margin-bottom: 1rem;
            background: rgba(255,255,255,0.8);
            border-radius: 8px;
        }
        
        .history-item.consultation {
            border-left-color: #007bff;
        }
        
        .history-item.vaccination {
            border-left-color: #28a745;
        }
        
        .history-item.surgery {
            border-left-color: #dc3545;
        }
        
        .history-item.emergency {
            border-left-color: #ffc107;
        }
        
        .history-item.follow_up {
            border-left-color: #17a2b8;
        }
        
        .history-item.checkup {
            border-left-color: #6f42c1;
        }
        
        .pet-avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid var(--primary-color);
        }
        
        .vital-signs {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 10px;
            padding: 1rem;
            margin: 1rem 0;
        }
        
        .vital-sign {
            display: flex;
            justify-content: space-between;
            margin: 0.5rem 0;
        }
        
        .consultation-type-badge {
            padding: 0.3rem 0.8rem;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        
        .modal-xl {
            max-width: 90%;
        }
        
        .patient-details {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            color: white;
            border-radius: 15px;
            padding: 2rem;
            margin-bottom: 2rem;
        }
        
        .patient-info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1rem;
            margin-top: 1rem;
        }
        
        .info-item {
            background: rgba(255,255,255,0.1);
            padding: 1rem;
            border-radius: 10px;
            backdrop-filter: blur(10px);
        }
        
        .info-item h6 {
            margin-bottom: 0.5rem;
            font-weight: 600;
        }
        
        .info-item p {
            margin: 0;
            font-size: 0.9rem;
        }
    </style>
</head>
<body>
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
                            <a class="nav-link active" href="patients.php">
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
                <!-- Header con estadísticas -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card bg-primary text-white">
                            <div class="card-body text-center">
                                <h3><?php echo $total_patients; ?></h3>
                                <p class="mb-0">Total Pacientes</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card bg-success text-white">
                            <div class="card-body text-center">
                                <h3><?php echo $active_patients; ?></h3>
                                <p class="mb-0">Pacientes Activos</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card bg-warning text-white">
                            <div class="card-body text-center">
                                <h3><?php echo $inactive_patients; ?></h3>
                                <p class="mb-0">Pacientes Inactivos</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card bg-info text-white">
                            <div class="card-body text-center">
                                <h3><?php echo count($historial); ?></h3>
                                <p class="mb-0">Consultas Realizadas</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tabla de pacientes -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <iconify-icon icon="mdi:account-group"></iconify-icon>
                            Lista de Pacientes
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Código</th>
                                        <th>Mascota</th>
                                        <th>Dueño</th>
                                        <th>Especie</th>
                                        <th>Edad</th>
                                        <th>Estado</th>
                                        <th>Registro</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($patients)): ?>
                                        <tr>
                                            <td colspan="8" class="text-center py-4">
                                                <iconify-icon icon="mdi:account-off" style="font-size: 3rem; color: #ccc;"></iconify-icon>
                                                <p class="mt-3 text-muted">No hay pacientes registrados</p>
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($patients as $patient): ?>
                                            <tr data-patient-id="<?php echo $patient['id']; ?>">
                                                <td>
                                                    <strong><?php echo htmlspecialchars($patient['patient_code']); ?></strong>
                                                </td>
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <img src="<?php echo htmlspecialchars($patient['photo'] ?? 'https://via.placeholder.com/40x40'); ?>" 
                                                             alt="Foto" class="pet-avatar me-3" style="width: 40px; height: 40px;">
                                                        <div>
                                                            <strong><?php echo htmlspecialchars($patient['pet_name']); ?></strong>
                                                            <br>
                                                            <small class="text-muted"><?php echo htmlspecialchars($patient['pet_breed']); ?></small>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div>
                                                        <strong><?php echo htmlspecialchars($patient['owner_name']); ?></strong>
                                                        <br>
                                                        <small class="text-muted"><?php echo htmlspecialchars($patient['owner_phone']); ?></small>
                                                    </div>
                                                </td>
                                                <td>
                                                    <span class="badge bg-info"><?php echo htmlspecialchars($patient['pet_type']); ?></span>
                                                </td>
                                                <td>
                                                    <span class="badge bg-secondary"><?php echo $patient['pet_age']; ?> años</span>
                                                </td>
                                                <td>
                                                    <span class="status-badge status-<?php echo $patient['status']; ?>">
                                                        <?php echo ucfirst($patient['status']); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <small class="text-muted">
                                                        <?php echo date('d/m/Y', strtotime($patient['registration_date'])); ?>
                                                    </small>
                                                </td>
                                                <td>
                                                    <div class="btn-group" role="group">
                                                        <button class="btn btn-sm btn-outline-primary" onclick="viewPatientDetails(<?php echo $patient['id']; ?>)" title="Ver Detalles">
                                                            <iconify-icon icon="mdi:eye"></iconify-icon>
                                                        </button>
                                                        <button class="btn btn-sm btn-outline-success" onclick="viewPatientHistory(<?php echo $patient['id']; ?>)" title="Ver Historial">
                                                            <iconify-icon icon="mdi:history"></iconify-icon>
                                                        </button>
                                                        <button class="btn btn-sm btn-outline-info" onclick="addConsultation(<?php echo $patient['id']; ?>)" title="Agregar Consulta">
                                                            <iconify-icon icon="mdi:plus"></iconify-icon>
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

    <!-- Modal para detalles del paciente -->
    <div class="modal fade" id="patientDetailsModal" tabindex="-1">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Detalles del Paciente</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="patientDetailsContent">
                    <!-- Contenido dinámico -->
                </div>
            </div>
        </div>
    </div>

    <!-- Modal para historial del paciente -->
    <div class="modal fade" id="patientHistoryModal" tabindex="-1">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Historial Médico</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="patientHistoryContent">
                    <!-- Contenido dinámico -->
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.0.19/dist/sweetalert2.all.min.js"></script>
    <script src="https://code.iconify.design/iconify-icon/1.0.7/iconify-icon.min.js"></script>
    
    <script>
        // Función para ver detalles del paciente
        async function viewPatientDetails(patientId) {
            try {
                Swal.fire({
                    title: 'Cargando...',
                    text: 'Obteniendo información del paciente',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });

                const formData = new FormData();
                formData.append('action', 'get_patient_details');
                formData.append('patient_id', patientId);

                const response = await fetch('ajax/patient_actions.php', {
                    method: 'POST',
                    body: formData
                });

                const data = await response.json();

                if (data.success) {
                    const patient = data.patient;
                    
                    Swal.fire({
                        title: `Paciente: ${patient.pet_name}`,
                        html: `
                            <div class="patient-details">
                                <div class="row">
                                    <div class="col-md-4 text-center">
                                        <img src="${patient.photo || 'https://via.placeholder.com/150x150'}" 
                                             alt="Foto" class="pet-avatar mb-3" style="width: 150px; height: 150px;">
                                        <h4>${patient.pet_name}</h4>
                                        <p class="text-white-50">${patient.patient_code}</p>
                                    </div>
                                    <div class="col-md-8">
                                        <div class="patient-info-grid">
                                            <div class="info-item">
                                                <h6><iconify-icon icon="mdi:account"></iconify-icon> Dueño</h6>
                                                <p>${patient.owner_name}</p>
                                                <small>${patient.owner_phone}</small>
                                            </div>
                                            <div class="info-item">
                                                <h6><iconify-icon icon="mdi:paw"></iconify-icon> Especie</h6>
                                                <p>${patient.pet_type} - ${patient.pet_breed}</p>
                                            </div>
                                            <div class="info-item">
                                                <h6><iconify-icon icon="mdi:calendar"></iconify-icon> Edad</h6>
                                                <p>${patient.pet_age} años (${patient.pet_gender})</p>
                                            </div>
                                            <div class="info-item">
                                                <h6><iconify-icon icon="mdi:weight"></iconify-icon> Peso</h6>
                                                <p>${patient.pet_weight} kg</p>
                                            </div>
                                            <div class="info-item">
                                                <h6><iconify-icon icon="mdi:calendar-check"></iconify-icon> Registro</h6>
                                                <p>${new Date(patient.registration_date).toLocaleDateString('es-ES')}</p>
                                            </div>
                                            <div class="info-item">
                                                <h6><iconify-icon icon="mdi:circle"></iconify-icon> Estado</h6>
                                                <p>${patient.status}</p>
                                            </div>
                                        </div>
                                        ${patient.notes ? `
                                            <div class="mt-3">
                                                <h6><iconify-icon icon="mdi:note-text"></iconify-icon> Notas</h6>
                                                <p class="text-white-50">${patient.notes}</p>
                                            </div>
                                        ` : ''}
                                    </div>
                                </div>
                            </div>
                        `,
                        width: '800px',
                        showConfirmButton: true,
                        confirmButtonText: 'Cerrar',
                        confirmButtonColor: '#3085d6'
                    });
                } else {
                    throw new Error(data.message);
                }
            } catch (error) {
                console.error('Error:', error);
                Swal.fire('Error', 'Error al obtener los detalles del paciente', 'error');
            }
        }

        // Función para ver historial del paciente
        async function viewPatientHistory(patientId) {
            try {
                Swal.fire({
                    title: 'Cargando...',
                    text: 'Obteniendo historial médico',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });

                const formData = new FormData();
                formData.append('action', 'get_patient_history');
                formData.append('patient_id', patientId);

                const response = await fetch('ajax/patient_actions.php', {
                    method: 'POST',
                    body: formData
                });

                const data = await response.json();

                if (data.success) {
                    const history = data.history;
                    const patient = data.patient;
                    
                    if (history.length === 0) {
                        Swal.fire({
                            title: `Historial de ${patient.pet_name}`,
                            html: `
                                <div class="text-center py-4">
                                    <iconify-icon icon="mdi:history" style="font-size: 4rem; color: #ccc;"></iconify-icon>
                                    <h4 class="mt-3 text-muted">No hay historial médico</h4>
                                    <p class="text-muted">Este paciente aún no tiene consultas registradas</p>
                                </div>
                            `,
                            showConfirmButton: true,
                            confirmButtonText: 'Cerrar'
                        });
                        return;
                    }

                    const historyHtml = history.map(consultation => {
                        const consultationDate = new Date(consultation.consultation_date);
                        const typeColors = {
                            'consultation': '#007bff',
                            'vaccination': '#28a745',
                            'surgery': '#dc3545',
                            'emergency': '#ffc107',
                            'follow_up': '#17a2b8',
                            'checkup': '#6f42c1'
                        };
                        
                        return `
                            <div class="history-item ${consultation.consultation_type}">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <div>
                                        <h6 class="mb-1">
                                            <span class="consultation-type-badge" style="background-color: ${typeColors[consultation.consultation_type]}; color: white;">
                                                ${consultation.consultation_type.replace('_', ' ').toUpperCase()}
                                            </span>
                                        </h6>
                                        <small class="text-muted">
                                            <iconify-icon icon="mdi:calendar"></iconify-icon>
                                            ${consultationDate.toLocaleDateString('es-ES')} - ${consultationDate.toLocaleTimeString('es-ES', {hour: '2-digit', minute:'2-digit'})}
                                        </small>
                                    </div>
                                    <div class="text-end">
                                        <small class="text-muted">Dr. ${consultation.veterinarian_name}</small><br>
                                        <small class="text-muted">${consultation.veterinarian_specialty}</small>
                                    </div>
                                </div>
                                
                                ${consultation.weight || consultation.temperature ? `
                                    <div class="vital-signs">
                                        <h6><iconify-icon icon="mdi:heart-pulse"></iconify-icon> Signos Vitales</h6>
                                        ${consultation.weight ? `<div class="vital-sign"><span>Peso:</span><span>${consultation.weight} kg</span></div>` : ''}
                                        ${consultation.temperature ? `<div class="vital-sign"><span>Temperatura:</span><span>${consultation.temperature}°C</span></div>` : ''}
                                        ${consultation.blood_pressure ? `<div class="vital-sign"><span>Presión:</span><span>${consultation.blood_pressure}</span></div>` : ''}
                                    </div>
                                ` : ''}
                                
                                ${consultation.symptoms ? `
                                    <div class="mb-2">
                                        <strong><iconify-icon icon="mdi:alert-circle"></iconify-icon> Síntomas:</strong>
                                        <p class="mb-1">${consultation.symptoms}</p>
                                    </div>
                                ` : ''}
                                
                                ${consultation.diagnosis ? `
                                    <div class="mb-2">
                                        <strong><iconify-icon icon="mdi:stethoscope"></iconify-icon> Diagnóstico:</strong>
                                        <p class="mb-1">${consultation.diagnosis}</p>
                                    </div>
                                ` : ''}
                                
                                ${consultation.treatment ? `
                                    <div class="mb-2">
                                        <strong><iconify-icon icon="mdi:medical-bag"></iconify-icon> Tratamiento:</strong>
                                        <p class="mb-1">${consultation.treatment}</p>
                                    </div>
                                ` : ''}
                                
                                ${consultation.prescription ? `
                                    <div class="mb-2">
                                        <strong><iconify-icon icon="mdi:pill"></iconify-icon> Prescripción:</strong>
                                        <p class="mb-1">${consultation.prescription}</p>
                                    </div>
                                ` : ''}
                                
                                ${consultation.notes ? `
                                    <div class="mb-2">
                                        <strong><iconify-icon icon="mdi:note-text"></iconify-icon> Notas:</strong>
                                        <p class="mb-1">${consultation.notes}</p>
                                    </div>
                                ` : ''}
                                
                                ${consultation.next_appointment ? `
                                    <div class="mb-2">
                                        <strong><iconify-icon icon="mdi:calendar-plus"></iconify-icon> Próxima Cita:</strong>
                                        <p class="mb-1">${new Date(consultation.next_appointment).toLocaleDateString('es-ES')}</p>
                                    </div>
                                ` : ''}
                            </div>
                        `;
                    }).join('');

                    Swal.fire({
                        title: `Historial Médico - ${patient.pet_name}`,
                        html: `
                            <div class="text-start" style="max-height: 70vh; overflow-y: auto;">
                                ${historyHtml}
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
                Swal.fire('Error', 'Error al obtener el historial del paciente', 'error');
            }
        }

        // Función para agregar consulta
        function addConsultation(patientId) {
            Swal.fire({
                title: 'Agregar Nueva Consulta',
                html: `
                    <form id="consultationForm">
                        <div class="mb-3">
                            <label for="consultationType" class="form-label">Tipo de Consulta</label>
                            <select class="form-control" id="consultationType" required>
                                <option value="">Seleccionar tipo</option>
                                <option value="consultation">Consulta General</option>
                                <option value="vaccination">Vacunación</option>
                                <option value="surgery">Cirugía</option>
                                <option value="emergency">Emergencia</option>
                                <option value="follow_up">Seguimiento</option>
                                <option value="checkup">Control Rutinario</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="consultationDate" class="form-label">Fecha y Hora</label>
                            <input type="datetime-local" class="form-control" id="consultationDate" required>
                        </div>
                        <div class="mb-3">
                            <label for="symptoms" class="form-label">Síntomas</label>
                            <textarea class="form-control" id="symptoms" rows="3" placeholder="Describir síntomas..."></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="diagnosis" class="form-label">Diagnóstico</label>
                            <textarea class="form-control" id="diagnosis" rows="3" placeholder="Diagnóstico..."></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="treatment" class="form-label">Tratamiento</label>
                            <textarea class="form-control" id="treatment" rows="3" placeholder="Tratamiento aplicado..."></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="prescription" class="form-label">Prescripción</label>
                            <textarea class="form-control" id="prescription" rows="3" placeholder="Medicamentos recetados..."></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="notes" class="form-label">Notas Adicionales</label>
                            <textarea class="form-control" id="notes" rows="3" placeholder="Notas adicionales..."></textarea>
                        </div>
                        <div class="row">
                            <div class="col-md-4">
                                <label for="weight" class="form-label">Peso (kg)</label>
                                <input type="number" step="0.1" class="form-control" id="weight" placeholder="0.0">
                            </div>
                            <div class="col-md-4">
                                <label for="temperature" class="form-label">Temperatura (°C)</label>
                                <input type="number" step="0.1" class="form-control" id="temperature" placeholder="0.0">
                            </div>
                            <div class="col-md-4">
                                <label for="bloodPressure" class="form-label">Presión Arterial</label>
                                <input type="text" class="form-control" id="bloodPressure" placeholder="120/80">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="nextAppointment" class="form-label">Próxima Cita</label>
                            <input type="date" class="form-control" id="nextAppointment">
                        </div>
                    </form>
                `,
                showCancelButton: true,
                confirmButtonText: 'Guardar Consulta',
                cancelButtonText: 'Cancelar',
                preConfirm: () => {
                    const form = document.getElementById('consultationForm');
                    const formData = new FormData(form);
                    
                    // Validaciones básicas
                    if (!formData.get('consultationType') || !formData.get('consultationDate')) {
                        Swal.showValidationMessage('Por favor completa los campos requeridos');
                        return false;
                    }
                    
                    return {
                        patient_id: patientId,
                        consultation_type: document.getElementById('consultationType').value,
                        consultation_date: document.getElementById('consultationDate').value,
                        symptoms: document.getElementById('symptoms').value,
                        diagnosis: document.getElementById('diagnosis').value,
                        treatment: document.getElementById('treatment').value,
                        prescription: document.getElementById('prescription').value,
                        notes: document.getElementById('notes').value,
                        weight: document.getElementById('weight').value,
                        temperature: document.getElementById('temperature').value,
                        blood_pressure: document.getElementById('bloodPressure').value,
                        next_appointment: document.getElementById('nextAppointment').value
                    };
                }
            }).then(async (result) => {
                if (result.isConfirmed) {
                    try {
                        const formData = new FormData();
                        formData.append('action', 'add_consultation');
                        Object.keys(result.value).forEach(key => {
                            formData.append(key, result.value[key]);
                        });

                        const response = await fetch('ajax/patient_actions.php', {
                            method: 'POST',
                            body: formData
                        });

                        const data = await response.json();

                        if (data.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Consulta Agregada',
                                text: 'La consulta ha sido registrada exitosamente',
                                timer: 2000,
                                showConfirmButton: false
                            }).then(() => {
                                location.reload();
                            });
                        } else {
                            throw new Error(data.message);
                        }
                    } catch (error) {
                        console.error('Error:', error);
                        Swal.fire('Error', 'Error al agregar la consulta', 'error');
                    }
                }
            });
        }

        // Establecer fecha y hora actual en el formulario
        document.addEventListener('DOMContentLoaded', function() {
            const now = new Date();
            const localDateTime = new Date(now.getTime() - now.getTimezoneOffset() * 60000).toISOString().slice(0, 16);
            
            // Si hay un modal abierto, establecer la fecha
            if (document.getElementById('consultationDate')) {
                document.getElementById('consultationDate').value = localDateTime;
            }
        });
    </script>
</body>
</html> 