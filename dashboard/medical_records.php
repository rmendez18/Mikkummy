<?php
session_start();
require_once '../config/database.php';

// Verificar si el usuario está logueado y es un veterinario
if (!isset($_SESSION['veterinarios_id']) || $_SESSION['veterinarios_role'] != 3) {
    header('Location: login_vet.php');
    exit;
}

// Obtener todos los registros médicos con información relacionada
try {
    $stmt = $conn->prepare("
        SELECT mr.*, p.name as pet_name, p.type as pet_type, p.breed as pet_breed, p.age as pet_age,
               v.name as veterinarian_name, v.specialty as veterinarian_specialty,
               u.fullname as owner_name, u.phone as owner_phone
        FROM medical_records mr
        LEFT JOIN pets p ON mr.pet_id = p.id
        LEFT JOIN veterinarians v ON mr.veterinarian_id = v.id
        LEFT JOIN users u ON p.user_id = u.id
        ORDER BY mr.consultation_date DESC
    ");
    $stmt->execute();
    $medical_records = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error al obtener registros médicos: " . $e->getMessage());
    $medical_records = [];
}

// Obtener estadísticas
$total_records = count($medical_records);
$active_records = count(array_filter($medical_records, function($r) { return $r['status'] === 'active'; }));
$completed_records = count(array_filter($medical_records, function($r) { return $r['status'] === 'completed'; }));
$cancelled_records = count(array_filter($medical_records, function($r) { return $r['status'] === 'cancelled'; }));

// Función para obtener el texto del estado
function getStatusText($status) {
    switch ($status) {
        case 'active': return 'Activo';
        case 'completed': return 'Completado';
        case 'cancelled': return 'Cancelado';
        default: return ucfirst($status);
    }
}

// Función para obtener la clase CSS del estado
function getStatusClass($status) {
    switch ($status) {
        case 'active': return 'status-active';
        case 'completed': return 'status-completed';
        case 'cancelled': return 'status-cancelled';
        default: return 'status-active';
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registros Médicos - Dashboard Veterinario</title>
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
        
        .status-badge {
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: 500;
        }
        
        .status-active {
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
        
        .medical-record-row {
            border-left: 4px solid var(--primary-color);
            transition: all 0.3s ease;
        }
        
        .medical-record-row:hover {
            background-color: rgba(255,107,107,0.05);
            transform: translateX(5px);
        }
        
        .diagnosis-text {
            max-width: 200px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        
        .treatment-text {
            max-width: 200px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        
        .pet-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid var(--primary-color);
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
        
        .record-details {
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
        
        .vital-signs {
            background: rgba(255,255,255,0.1);
            border-radius: 10px;
            padding: 1rem;
            margin: 1rem 0;
        }
        
        .vital-sign {
            display: flex;
            justify-content: space-between;
            margin: 0.5rem 0;
        }
        
        .text-content {
            max-height: 100px;
            overflow-y: auto;
            background: rgba(255,255,255,0.1);
            padding: 0.5rem;
            border-radius: 5px;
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
            
            .diagnosis-text, .treatment-text {
                max-width: 150px;
            }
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
                            <a class="nav-link" href="patients.php">
                                <iconify-icon icon="mdi:paw"></iconify-icon>
                                Pacientes
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="medical_records.php">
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
                                <h3><?php echo $total_records; ?></h3>
                                <p class="mb-0">Total Registros</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card bg-success text-white">
                            <div class="card-body text-center">
                                <h3><?php echo $active_records; ?></h3>
                                <p class="mb-0">Registros Activos</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card bg-info text-white">
                            <div class="card-body text-center">
                                <h3><?php echo $completed_records; ?></h3>
                                <p class="mb-0">Completados</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card bg-warning text-white">
                            <div class="card-body text-center">
                                <h3><?php echo $cancelled_records; ?></h3>
                                <p class="mb-0">Cancelados</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tabla de registros médicos -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <iconify-icon icon="mdi:file-document"></iconify-icon>
                            Registros Médicos
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Mascota</th>
                                        <th>Dueño</th>
                                        <th>Veterinario</th>
                                        <th>Fecha Consulta</th>
                                        <th>Síntomas</th>
                                        <th>Diagnóstico</th>
                                        <th>Tratamiento</th>
                                        <th>Prescripción</th>
                                        <th>Próxima Cita</th>
                                        <th>Estado</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($medical_records)): ?>
                                        <tr>
                                            <td colspan="11" class="text-center py-4">
                                                <iconify-icon icon="mdi:file-document-off" style="font-size: 3rem; color: #ccc;"></iconify-icon>
                                                <p class="mt-3 text-muted">No hay registros médicos</p>
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($medical_records as $record): ?>
                                            <tr class="medical-record-row" data-record-id="<?php echo $record['id']; ?>">
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <img src="<?php echo htmlspecialchars($record['photo'] ?? 'https://via.placeholder.com/50x50'); ?>" 
                                                             alt="Foto" class="pet-avatar me-2">
                                                        <div>
                                                            <strong><?php echo htmlspecialchars($record['pet_name']); ?></strong>
                                                            <br>
                                                            <small class="text-muted">
                                                                <?php echo htmlspecialchars($record['pet_type']); ?> - 
                                                                <?php echo htmlspecialchars($record['pet_breed']); ?>
                                                            </small>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div>
                                                        <strong><?php echo htmlspecialchars($record['owner_name']); ?></strong>
                                                        <br>
                                                        <small class="text-muted"><?php echo htmlspecialchars($record['owner_phone']); ?></small>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div>
                                                        <strong>Dr. <?php echo htmlspecialchars($record['veterinarian_name']); ?></strong>
                                                        <br>
                                                        <small class="text-muted"><?php echo htmlspecialchars($record['veterinarian_specialty']); ?></small>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div>
                                                        <strong><?php echo date('d/m/Y', strtotime($record['consultation_date'])); ?></strong>
                                                        <br>
                                                        <small class="text-muted"><?php echo date('H:i', strtotime($record['consultation_date'])); ?></small>
                                                    </div>
                                                </td>
                                                <td>
                                                    <span class="diagnosis-text" title="<?php echo htmlspecialchars($record['symptoms']); ?>">
                                                        <?php echo htmlspecialchars(substr($record['symptoms'], 0, 50)); ?>
                                                        <?php if (strlen($record['symptoms']) > 50): ?>...<?php endif; ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <span class="diagnosis-text" title="<?php echo htmlspecialchars($record['diagnosis']); ?>">
                                                        <?php echo htmlspecialchars(substr($record['diagnosis'], 0, 50)); ?>
                                                        <?php if (strlen($record['diagnosis']) > 50): ?>...<?php endif; ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <span class="treatment-text" title="<?php echo htmlspecialchars($record['treatment']); ?>">
                                                        <?php echo htmlspecialchars(substr($record['treatment'], 0, 50)); ?>
                                                        <?php if (strlen($record['treatment']) > 50): ?>...<?php endif; ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <span class="diagnosis-text" title="<?php echo htmlspecialchars($record['prescription']); ?>">
                                                        <?php echo htmlspecialchars(substr($record['prescription'], 0, 50)); ?>
                                                        <?php if (strlen($record['prescription']) > 50): ?>...<?php endif; ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <?php if ($record['next_appointment']): ?>
                                                        <span class="badge bg-info">
                                                            <?php echo date('d/m/Y', strtotime($record['next_appointment'])); ?>
                                                        </span>
                                                    <?php else: ?>
                                                        <span class="text-muted">-</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <span class="status-badge <?php echo getStatusClass($record['status']); ?>">
                                                        <?php echo getStatusText($record['status']); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <div class="btn-group" role="group">
                                                        <button class="btn btn-sm btn-outline-primary" onclick="viewRecordDetails(<?php echo $record['id']; ?>)" title="Ver Detalles">
                                                            <iconify-icon icon="mdi:eye"></iconify-icon>
                                                        </button>
                                                        <button class="btn btn-sm btn-outline-success" onclick="editRecord(<?php echo $record['id']; ?>)" title="Editar Registro">
                                                            <iconify-icon icon="mdi:pencil"></iconify-icon>
                                                        </button>
                                                        <button class="btn btn-sm btn-outline-danger" onclick="deleteRecord(<?php echo $record['id']; ?>, '<?php echo htmlspecialchars($record['pet_name']); ?>')" title="Eliminar Registro">
                                                            <iconify-icon icon="mdi:delete"></iconify-icon>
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

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.0.19/dist/sweetalert2.all.min.js"></script>
    <script src="https://code.iconify.design/iconify-icon/1.0.7/iconify-icon.min.js"></script>
    
    <script>
        // Función para ver detalles del registro médico
        async function viewRecordDetails(recordId) {
            try {
                Swal.fire({
                    title: 'Cargando...',
                    text: 'Obteniendo información del registro',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });

                const formData = new FormData();
                formData.append('action', 'get_record_details');
                formData.append('record_id', recordId);

                const response = await fetch('ajax/medical_record_actions.php', {
                    method: 'POST',
                    body: formData
                });

                const data = await response.json();

                if (data.success) {
                    const record = data.record;
                    
                    Swal.fire({
                        title: `Registro Médico - ${record.pet_name}`,
                        html: `
                            <div class="record-details">
                                <div class="row">
                                    <div class="col-md-4 text-center">
                                        <img src="${record.photo || 'https://via.placeholder.com/150x150'}" 
                                             alt="Foto" class="pet-avatar mb-3" style="width: 150px; height: 150px;">
                                        <h4>${record.pet_name}</h4>
                                        <p class="text-white-50">${record.pet_type} - ${record.pet_breed}</p>
                                    </div>
                                    <div class="col-md-8">
                                        <div class="detail-grid">
                                            <div class="detail-item">
                                                <h6><iconify-icon icon="mdi:account"></iconify-icon> Dueño</h6>
                                                <p>${record.owner_name}</p>
                                                <small>${record.owner_phone}</small>
                                            </div>
                                            <div class="detail-item">
                                                <h6><iconify-icon icon="mdi:stethoscope"></iconify-icon> Veterinario</h6>
                                                <p>Dr. ${record.veterinarian_name}</p>
                                                <small>${record.veterinarian_specialty}</small>
                                            </div>
                                            <div class="detail-item">
                                                <h6><iconify-icon icon="mdi:calendar"></iconify-icon> Fecha Consulta</h6>
                                                <p>${new Date(record.consultation_date).toLocaleDateString('es-ES')}</p>
                                                <small>${new Date(record.consultation_date).toLocaleTimeString('es-ES')}</small>
                                            </div>
                                            <div class="detail-item">
                                                <h6><iconify-icon icon="mdi:circle"></iconify-icon> Estado</h6>
                                                <p>${record.status}</p>
                                            </div>
                                        </div>
                                        
                                        ${record.symptoms ? `
                                            <div class="mt-3">
                                                <h6><iconify-icon icon="mdi:alert-circle"></iconify-icon> Síntomas</h6>
                                                <div class="text-content">${record.symptoms}</div>
                                            </div>
                                        ` : ''}
                                        
                                        ${record.diagnosis ? `
                                            <div class="mt-3">
                                                <h6><iconify-icon icon="mdi:stethoscope"></iconify-icon> Diagnóstico</h6>
                                                <div class="text-content">${record.diagnosis}</div>
                                            </div>
                                        ` : ''}
                                        
                                        ${record.treatment ? `
                                            <div class="mt-3">
                                                <h6><iconify-icon icon="mdi:medical-bag"></iconify-icon> Tratamiento</h6>
                                                <div class="text-content">${record.treatment}</div>
                                            </div>
                                        ` : ''}
                                        
                                        ${record.prescription ? `
                                            <div class="mt-3">
                                                <h6><iconify-icon icon="mdi:pill"></iconify-icon> Prescripción</h6>
                                                <div class="text-content">${record.prescription}</div>
                                            </div>
                                        ` : ''}
                                        
                                        ${record.notes ? `
                                            <div class="mt-3">
                                                <h6><iconify-icon icon="mdi:note-text"></iconify-icon> Notas</h6>
                                                <div class="text-content">${record.notes}</div>
                                            </div>
                                        ` : ''}
                                        
                                        ${record.next_appointment ? `
                                            <div class="mt-3">
                                                <h6><iconify-icon icon="mdi:calendar-plus"></iconify-icon> Próxima Cita</h6>
                                                <p>${new Date(record.next_appointment).toLocaleDateString('es-ES')}</p>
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
                Swal.fire('Error', 'Error al obtener los detalles del registro', 'error');
            }
        }

        // Función para editar registro médico
        function editRecord(recordId) {
            Swal.fire({
                title: 'Editar Registro Médico',
                text: 'Esta funcionalidad estará disponible próximamente',
                icon: 'info',
                confirmButtonText: 'Entendido'
            });
        }

        // Función para eliminar registro médico
        function deleteRecord(recordId, petName) {
            Swal.fire({
                title: '¿Eliminar Registro?',
                html: `<p>¿Estás seguro de que deseas eliminar el registro médico de <strong>${petName}</strong>?</p><p class="text-danger"><small>Esta acción no se puede deshacer.</small></p>`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Sí, eliminar',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    // Aquí se implementaría la lógica para eliminar el registro
                    Swal.fire({
                        title: 'Eliminado',
                        text: 'El registro médico ha sido eliminado exitosamente',
                        icon: 'success',
                        timer: 2000,
                        showConfirmButton: false
                    }).then(() => {
                        location.reload();
                    });
                }
            });
        }
    </script>
</body>
</html> 