<?php
session_start();
require_once '../config/database.php';

// Verificar si el usuario está logueado y es administrador
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 1) {
    header('Location: ../login.php');
    exit;
}

// Obtener todos los veterinarios
try {
    $stmt = $conn->prepare("
        SELECT id, name, specialty, avatar, status, created_at, updated_at
        FROM veterinarians 
        ORDER BY created_at DESC
    ");
    $stmt->execute();
    $veterinarians = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error al obtener veterinarios: " . $e->getMessage());
    $veterinarians = [];
}

// Obtener todas las mascotas con información del dueño
try {
                    $stmt = $conn->prepare("
        SELECT p.*, u.fullname as owner_name, u.email as owner_email
        FROM pets p
        LEFT JOIN users u ON p.user_id = u.id
        ORDER BY p.created_at DESC
        ");
        $stmt->execute();
    $pets = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
    error_log("Error al obtener mascotas: " . $e->getMessage());
    $pets = [];
}

// Obtener historial médico de todas las mascotas
try {
        $stmt = $conn->prepare("
        SELECT mr.*, p.name as pet_name, p.type as pet_type, p.breed as pet_breed,
               v.name as veterinarian_name, v.specialty as veterinarian_specialty,
               u.fullname as owner_name
        FROM medical_records mr
        LEFT JOIN pets p ON mr.pet_id = p.id
        LEFT JOIN veterinarians v ON mr.veterinarian_id = v.id
            LEFT JOIN users u ON p.user_id = u.id
        ORDER BY mr.consultation_date DESC
        ");
        $stmt->execute();
    $medical_records = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
    error_log("Error al obtener historial médico: " . $e->getMessage());
    $medical_records = [];
}

// Función para obtener el estado en español
function getStatusText($status) {
    switch ($status) {
        case 'available':
            return 'Disponible';
        case 'busy':
            return 'Ocupado';
        case 'offline':
            return 'Desconectado';
        default:
            return 'Desconocido';
    }
}

// Función para obtener la clase CSS del estado
function getStatusClass($status) {
    switch ($status) {
        case 'available':
            return 'status-active';
        case 'busy':
            return 'status-warning';
        case 'offline':
            return 'status-inactive';
        default:
            return 'status-inactive';
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Veterinarios - Dashboard</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Iconify -->
    <script src="https://code.iconify.design/iconify-icon/1.0.7/iconify-icon.min.js"></script>
    
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <style>
        :root {
            --primary-color: #F28D9E;
            --dark-color: #2c3e50;
            --light-color: #ecf0f1;
        }
        
        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .sidebar {
            background-color: var(--dark-color);
            min-height: 100vh;
            box-shadow: 2px 0 5px rgba(0,0,0,0.1);
        }
        
        .sidebar .nav-link {
            color: #bdc3c7;
            padding: 1rem 1.5rem;
            border-radius: 0;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        
        .sidebar .nav-link:hover,
        .sidebar .nav-link.active {
            background-color: var(--primary-color);
            color: white;
            transform: translateX(5px);
        }
        
        .main-content {
            padding: 2rem;
        }
        
        .page-header {
            background: linear-gradient(135deg, var(--primary-color), #ff6b9d);
            color: white;
            padding: 2rem;
            border-radius: 15px;
            margin-bottom: 2rem;
            box-shadow: 0 4px 15px rgba(242, 141, 158, 0.3);
        }
        
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            transition: transform 0.3s ease;
        }
        
        .card:hover {
            transform: translateY(-5px);
        }
        
        .card-header {
            background: linear-gradient(135deg, var(--dark-color), #34495e);
            color: white;
            border-radius: 15px 15px 0 0 !important;
            padding: 1.5rem;
        }
        
        .table {
            margin-bottom: 0;
        }
        
        .table th {
            background-color: var(--dark-color);
            color: white;
            border: none;
            padding: 1rem;
            font-weight: 600;
        }
        
        .table td {
            padding: 1rem;
            vertical-align: middle;
            border-color: #e9ecef;
        }
        
        .table tbody tr:hover {
            background-color: #f8f9fa;
        }
        
        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
            border-radius: 25px;
            padding: 0.75rem 1.5rem;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .btn-primary:hover {
            background-color: #ff5252;
            border-color: #ff5252;
            transform: translateY(-2px);
        }
        
        .status-badge {
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: 500;
            font-size: 0.85rem;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            transition: all 0.3s ease;
        }
        
        .status-active {
            background-color: #d4edda;
            color: #155724;
        }
        
        .status-warning {
            background-color: #fff3cd;
            color: #856404;
        }
        
        .status-inactive {
            background-color: #f8d7da;
            color: #721c24;
        }
        
        .table-actions .btn {
            padding: 0.4rem 0.8rem;
            border-radius: 6px;
            font-size: 0.85rem;
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            transition: all 0.3s ease;
        }
        
        .table-actions .btn:hover {
            transform: translateY(-1px);
        }
        
        .vet-avatar {
            width: 50px;
            height: 50px;
            object-fit: cover;
            border-radius: 50%;
            border: 3px solid var(--primary-color);
        }
        
        .stats-card {
            background: linear-gradient(135deg, var(--primary-color), #ff6b9d);
            color: white;
            border-radius: 15px;
            padding: 1.5rem;
            margin-bottom: 1rem;
        }
        
        .stats-number {
            font-size: 2rem;
            font-weight: bold;
            margin-bottom: 0.5rem;
        }
        
        .stats-label {
            font-size: 0.9rem;
            opacity: 0.9;
        }
        
        .pet-avatar {
            width: 50px;
            height: 50px;
            object-fit: cover;
            border-radius: 50%;
            border: 3px solid var(--primary-color);
        }
        
        .diagnosis-text, .treatment-text {
            max-width: 200px;
            display: inline-block;
            cursor: pointer;
        }
        
        .diagnosis-text:hover, .treatment-text:hover {
            color: var(--primary-color);
            text-decoration: underline;
        }
        
        .medical-record-modal .modal-body {
            max-height: 70vh;
            overflow-y: auto;
        }
        
        .medical-info {
            background-color: #f8f9fa;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1rem;
        }
        
        .medical-info h6 {
            color: var(--primary-color);
            margin-bottom: 0.5rem;
        }
        
        .prescription-box {
            background-color: #fff3cd;
            border: 1px solid #ffeaa7;
            border-radius: 8px;
            padding: 1rem;
            margin-top: 1rem;
        }
        
        .notes-box {
            background-color: #d1ecf1;
            border: 1px solid #bee5eb;
            border-radius: 8px;
            padding: 1rem;
            margin-top: 1rem;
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
                            <a class="nav-link" href="index.php">
                                <iconify-icon icon="mdi:view-dashboard"></iconify-icon>
                                Inicio
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="admin.php">
                                <iconify-icon icon="mdi:account-supervisor"></iconify-icon>
                                Administradores
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="users.php">
                                <iconify-icon icon="mdi:account-group"></iconify-icon>
                                Usuarios
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="veterinarios.php">
                                <iconify-icon icon="mdi:medical-bag"></iconify-icon>
                                Veterinarios
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="products.php">
                                <iconify-icon icon="mdi:package-variant"></iconify-icon>
                                Productos
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="orders.php">
                                <iconify-icon icon="mdi:cart"></iconify-icon>
                                Pedidos
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="memberships.php">
                                <iconify-icon icon="mdi:crown"></iconify-icon>
                                Membresías
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="blog.php">
                                <iconify-icon icon="mdi:post"></iconify-icon>
                                Blog
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="marketing.php">
                                <iconify-icon icon="mdi:bullhorn"></iconify-icon>
                                Marketing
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
            <main class="col-lg-10 main-content">
                <!-- Header de la página -->
                <div class="page-header">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <h1 class="mb-2">
                                <iconify-icon icon="mdi:medical-bag" class="me-3"></iconify-icon>
                                Gestión de Veterinarios
                            </h1>
                            <p class="mb-0 opacity-75">Administra los veterinarios registrados en el sistema</p>
                        </div>
                        <div class="col-md-4 text-md-end">
                            <button class="btn btn-light" onclick="addVeterinarian()">
                                <iconify-icon icon="mdi:plus" class="me-2"></iconify-icon>
                        Agregar Veterinario
                    </button>
                        </div>
                    </div>
                </div>

                <!-- Estadísticas -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="stats-card">
                            <div class="stats-number"><?php echo count($veterinarians); ?></div>
                            <div class="stats-label">Total Veterinarios</div>
                            </div>
                        </div>
                    <div class="col-md-3">
                        <div class="stats-card">
                            <div class="stats-number">
                                <?php echo count(array_filter($veterinarians, function($vet) { return $vet['status'] === 'available'; })); ?>
                    </div>
                            <div class="stats-label">Disponibles</div>
                                        </div>
                                    </div>
                    <div class="col-md-3">
                        <div class="stats-card">
                            <div class="stats-number">
                                <?php echo count(array_filter($veterinarians, function($vet) { return $vet['status'] === 'busy'; })); ?>
                                        </div>
                            <div class="stats-label">Ocupados</div>
                                    </div>
                                </div>
                    <div class="col-md-3">
                        <div class="stats-card">
                            <div class="stats-number">
                                <?php echo count(array_filter($veterinarians, function($vet) { return $vet['status'] === 'offline'; })); ?>
                            </div>
                            <div class="stats-label">Desconectados</div>
                        </div>
                    </div>
                </div>

                <!-- Tabla de veterinarios -->
                        <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <iconify-icon icon="mdi:table" class="me-2"></iconify-icon>
                            Lista de Veterinarios
                        </h5>
                                    </div>
                    <div class="card-body p-0">
                                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                                <thead>
                                                    <tr>
                                        <th>Avatar</th>
                                        <th>Nombre</th>
                                        <th>Especialidad</th>
                                        <th>Estado</th>
                                        <th>Fecha de Registro</th>
                                        <th>Acciones</th>
                                                    </tr>
                                                </thead>
                                <tbody>
                                    <?php if (empty($veterinarians)): ?>
                                        <tr>
                                            <td colspan="6" class="text-center py-4">
                                                <iconify-icon icon="mdi:medical-bag-off" style="font-size: 3rem; color: #ccc;"></iconify-icon>
                                                <p class="mt-3 text-muted">No hay veterinarios registrados</p>
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($veterinarians as $vet): ?>
                                            <tr data-vet-id="<?php echo $vet['id']; ?>">
                                                <td>
                                                    <?php if ($vet['avatar']): ?>
                                                        <img src="<?php echo htmlspecialchars($vet['avatar']); ?>" 
                                                             alt="Avatar" class="vet-avatar">
                                                    <?php else: ?>
                                                        <div class="vet-avatar d-flex align-items-center justify-content-center bg-light">
                                                            <iconify-icon icon="mdi:account" style="font-size: 1.5rem; color: #666;"></iconify-icon>
                                                        </div>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <strong class="vet-name"><?php echo htmlspecialchars($vet['name']); ?></strong>
                                                </td>
                                                <td>
                                                    <span class="badge bg-info vet-specialty"><?php echo htmlspecialchars($vet['specialty']); ?></span>
                                                </td>
                                                <td>
                                                    <span class="status-badge <?php echo getStatusClass($vet['status']); ?>" data-status="<?php echo $vet['status']; ?>">
                                                        <iconify-icon icon="mdi:circle" style="font-size: 0.5rem;"></iconify-icon>
                                                        <?php echo getStatusText($vet['status']); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <small class="text-muted">
                                                        <?php echo date('d/m/Y H:i', strtotime($vet['created_at'])); ?>
                                                    </small>
                                                </td>
                                                <td>
                                                    <div class="table-actions">
                                                        <button class="btn btn-sm btn-outline-primary" 
                                                                onclick="editVeterinarian(<?php echo $vet['id']; ?>)">
                                                            <iconify-icon icon="mdi:pencil"></iconify-icon>
                                                            Editar
                                                        </button>
                                                        <button class="btn btn-sm btn-outline-danger" 
                                                                onclick="deleteVeterinarian(<?php echo $vet['id']; ?>, '<?php echo htmlspecialchars($vet['name']); ?>')">
                                                            <iconify-icon icon="mdi:delete"></iconify-icon>
                                                            Eliminar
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

                <!-- Sección de Mascotas -->
                <div class="card mt-4">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <iconify-icon icon="mdi:paw" class="me-2"></iconify-icon>
                            Mascotas Registradas
                        </h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                                <thead>
                                                    <tr>
                                        <th>Foto</th>
                                        <th>Nombre</th>
                                        <th>Tipo</th>
                                        <th>Raza</th>
                                        <th>Edad</th>
                                        <th>Género</th>
                                                        <th>Dueño</th>
                                        <th>Ciudad</th>
                                        <th>Acciones</th>
                                                    </tr>
                                                </thead>
                                <tbody>
                                    <?php if (empty($pets)): ?>
                                        <tr>
                                            <td colspan="9" class="text-center py-4">
                                                <iconify-icon icon="mdi:paw-off" style="font-size: 3rem; color: #ccc;"></iconify-icon>
                                                <p class="mt-3 text-muted">No hay mascotas registradas</p>
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($pets as $pet): ?>
                                            <tr>
                                                <td>
                                                    <?php if ($pet['photo']): ?>
                                                        <img src="<?php echo htmlspecialchars($pet['photo']); ?>" 
                                                             alt="Foto de <?php echo htmlspecialchars($pet['name']); ?>" 
                                                             class="pet-avatar">
                                                    <?php else: ?>
                                                        <div class="pet-avatar d-flex align-items-center justify-content-center bg-light">
                                                            <iconify-icon icon="mdi:paw" style="font-size: 1.5rem; color: #666;"></iconify-icon>
                                        </div>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($pet['name']); ?></strong>
                                                </td>
                                                <td>
                                                    <span class="badge bg-primary"><?php echo htmlspecialchars(ucfirst($pet['type'])); ?></span>
                                                </td>
                                                <td><?php echo htmlspecialchars($pet['breed']); ?></td>
                                                <td>
                                                    <span class="badge bg-info"><?php echo $pet['age']; ?> años</span>
                                                </td>
                                                <td>
                                                    <span class="badge bg-secondary"><?php echo htmlspecialchars(ucfirst($pet['gender'])); ?></span>
                                                </td>
                                                <td>
                                                    <small class="text-muted">
                                                        <?php echo htmlspecialchars($pet['owner_name'] ?? 'No especificado'); ?>
                                                    </small>
                                                </td>
                                                <td>
                                                    <small class="text-muted">
                                                        <?php echo htmlspecialchars($pet['owner_city']); ?>
                                                    </small>
                                                </td>
                                                <td>
                                                    <div class="table-actions">
                                                        <button class="btn btn-sm btn-outline-info" 
                                                                onclick="viewPetDetails(<?php echo $pet['id']; ?>)">
                                                            <iconify-icon icon="mdi:eye"></iconify-icon>
                                                            Ver
                                                        </button>
                                                        <button class="btn btn-sm btn-outline-primary" 
                                                                onclick="viewMedicalHistory(<?php echo $pet['id']; ?>, '<?php echo htmlspecialchars($pet['name']); ?>')">
                                                            <iconify-icon icon="mdi:medical-bag"></iconify-icon>
                                                            Historial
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

                <!-- Sección de Historial Médico -->
                <div class="card mt-4">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <iconify-icon icon="mdi:medical-bag" class="me-2"></iconify-icon>
                            Historial Médico
                        </h5>
                    </div>
                    <div class="card-body p-0">
                <div class="table-responsive">
                            <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                        <th>Fecha</th>
                                        <th>Mascota</th>
                                        <th>Veterinario</th>
                                        <th>Diagnóstico</th>
                                        <th>Tratamiento</th>
                                <th>Estado</th>
                                        <th>Próxima Cita</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                                    <?php if (empty($medical_records)): ?>
                                        <tr>
                                            <td colspan="8" class="text-center py-4">
                                                <iconify-icon icon="mdi:medical-bag-off" style="font-size: 3rem; color: #ccc;"></iconify-icon>
                                                <p class="mt-3 text-muted">No hay registros médicos</p>
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($medical_records as $record): ?>
                                            <tr>
                                                <td>
                                                    <small class="text-muted">
                                                        <?php echo date('d/m/Y H:i', strtotime($record['consultation_date'])); ?>
                                                    </small>
                                                </td>
                                                <td>
                                                    <div>
                                                        <strong><?php echo htmlspecialchars($record['pet_name']); ?></strong>
                                                        <br>
                                                        <small class="text-muted">
                                                            <?php echo htmlspecialchars($record['pet_type']); ?> - 
                                                            <?php echo htmlspecialchars($record['pet_breed']); ?>
                                                        </small>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div>
                                                        <strong><?php echo htmlspecialchars($record['veterinarian_name']); ?></strong>
                                                        <br>
                                                        <small class="text-muted">
                                                            <?php echo htmlspecialchars($record['veterinarian_specialty']); ?>
                                                        </small>
                                                    </div>
                                                </td>
                                                <td>
                                                    <span class="diagnosis-text" title="<?php echo htmlspecialchars($record['diagnosis']); ?>">
                                                        <?php echo htmlspecialchars(substr($record['diagnosis'], 0, 30)); ?>
                                                        <?php if (strlen($record['diagnosis']) > 30): ?>...<?php endif; ?>
                                        </span>
                                    </td>
                                    <td>
                                                    <span class="treatment-text" title="<?php echo htmlspecialchars($record['treatment']); ?>">
                                                        <?php echo htmlspecialchars(substr($record['treatment'], 0, 30)); ?>
                                                        <?php if (strlen($record['treatment']) > 30): ?>...<?php endif; ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <span class="status-badge <?php echo getStatusClass($record['status']); ?>">
                                                        <iconify-icon icon="mdi:circle" style="font-size: 0.5rem;"></iconify-icon>
                                                        <?php echo ucfirst($record['status']); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <?php if ($record['next_appointment']): ?>
                                                        <small class="text-muted">
                                                            <?php echo date('d/m/Y', strtotime($record['next_appointment'])); ?>
                                                        </small>
                                                    <?php else: ?>
                                                        <small class="text-muted">No programada</small>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <div class="table-actions">
                                                        <button class="btn btn-sm btn-outline-info" 
                                                                onclick="viewMedicalRecord(<?php echo $record['id']; ?>)">
                                                            <iconify-icon icon="mdi:eye"></iconify-icon>
                                                            Ver
                                                        </button>
                                                        <button class="btn btn-sm btn-outline-primary" 
                                                                onclick="editMedicalRecord(<?php echo $record['id']; ?>)">
                                            <iconify-icon icon="mdi:pencil"></iconify-icon>
                                                            Editar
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

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        // Función para agregar veterinario
        function addVeterinarian() {
            Swal.fire({
                title: 'Agregar Veterinario',
                html: `
                    <form id="addVetForm">
                        <div class="mb-3">
                            <label class="form-label">Nombre</label>
                            <input type="text" class="form-control" id="vetName" required>
                            </div>
                        <div class="mb-3">
                            <label class="form-label">Especialidad</label>
                            <input type="text" class="form-control" id="vetSpecialty" required>
                            </div>
                        <div class="mb-3">
                            <label class="form-label">Estado</label>
                            <select class="form-select" id="vetStatus">
                                <option value="available">Disponible</option>
                                <option value="busy">Ocupado</option>
                                <option value="offline">Desconectado</option>
                            </select>
                        </div>
                    </form>
                `,
                showCancelButton: true,
                confirmButtonText: 'Agregar',
                cancelButtonText: 'Cancelar',
                preConfirm: () => {
                    const name = document.getElementById('vetName').value;
                    const specialty = document.getElementById('vetSpecialty').value;
                    const status = document.getElementById('vetStatus').value;
                    
                    if (!name || !specialty) {
                        Swal.showValidationMessage('Todos los campos son requeridos');
                        return false;
                    }
                    
                    return { name, specialty, status };
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    // Aquí iría la lógica para agregar el veterinario
                    Swal.fire('Éxito', 'Veterinario agregado correctamente', 'success');
                    setTimeout(() => {
                        location.reload();
                    }, 1500);
                }
            });
        }

        // Función para editar veterinario
        function editVeterinarian(vetId) {
            // Obtener datos del veterinario para prellenar el formulario
            const vetRow = document.querySelector(`tr[data-vet-id="${vetId}"]`);
            if (!vetRow) {
                Swal.fire('Error', 'No se encontró la información del veterinario', 'error');
                return;
            }

            const vetName = vetRow.querySelector('.vet-name').textContent;
            const vetSpecialty = vetRow.querySelector('.vet-specialty').textContent;
            const vetStatus = vetRow.querySelector('.status-badge').getAttribute('data-status');

            Swal.fire({
                title: 'Editar Veterinario',
                html: `
                    <form id="editVetForm">
                        <div class="mb-3">
                            <label for="vetName" class="form-label">Nombre</label>
                            <input type="text" class="form-control" id="vetName" value="${vetName}" required>
                        </div>
                        <div class="mb-3">
                            <label for="vetSpecialty" class="form-label">Especialidad</label>
                            <input type="text" class="form-control" id="vetSpecialty" value="${vetSpecialty}" required>
                </div>
                        <div class="mb-3">
                            <label for="vetStatus" class="form-label">Estado</label>
                            <select class="form-control" id="vetStatus" required>
                                <option value="available" ${vetStatus === 'available' ? 'selected' : ''}>Disponible</option>
                                <option value="busy" ${vetStatus === 'busy' ? 'selected' : ''}>Ocupado</option>
                                <option value="offline" ${vetStatus === 'offline' ? 'selected' : ''}>Desconectado</option>
                                <option value="active" ${vetStatus === 'active' ? 'selected' : ''}>Activo</option>
                                <option value="inactive" ${vetStatus === 'inactive' ? 'selected' : ''}>Inactivo</option>
                                <option value="suspended" ${vetStatus === 'suspended' ? 'selected' : ''}>Suspendido</option>
                            </select>
                </div>
                        <div class="mb-3">
                            <label for="vetAvatar" class="form-label">URL del Avatar</label>
                            <input type="url" class="form-control" id="vetAvatar" placeholder="https://ejemplo.com/avatar.jpg">
            </div>
                    </form>
                `,
                showCancelButton: true,
                confirmButtonText: 'Guardar Cambios',
                cancelButtonText: 'Cancelar',
                preConfirm: () => {
                    const name = document.getElementById('vetName').value;
                    const specialty = document.getElementById('vetSpecialty').value;
                    const status = document.getElementById('vetStatus').value;
                    const avatar = document.getElementById('vetAvatar').value;
                    
                    if (!name || !specialty || !status) {
                        Swal.showValidationMessage('Por favor completa todos los campos requeridos');
                        return false;
                    }
                    
                    return { name, specialty, status, avatar };
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    // Mostrar loading
            Swal.fire({
                        title: 'Actualizando...',
                        text: 'Por favor espera',
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });

                    // Enviar datos al servidor
                    const formData = new FormData();
                    formData.append('action', 'edit');
                    formData.append('vet_id', vetId);
                    formData.append('name', result.value.name);
                    formData.append('specialty', result.value.specialty);
                    formData.append('status', result.value.status);
                    formData.append('avatar', result.value.avatar);

                    fetch('ajax/veterinarian_actions.php', {
                    method: 'POST',
                    body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                if (data.success) {
                            Swal.fire({
                                icon: 'success',
                                title: '¡Veterinario actualizado!',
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
                    })
                    .catch(error => {
                console.error('Error:', error);
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'Error al actualizar el veterinario'
                        });
                    });
                }
            });
        }

        // Función para eliminar veterinario
        function deleteVeterinarian(vetId, vetName) {
            Swal.fire({
                title: '¿Eliminar Veterinario?',
                html: `
                    <p>¿Estás seguro de que deseas eliminar al veterinario <strong>${vetName}</strong>?</p>
                    <p class="text-danger"><small>Esta acción no se puede deshacer.</small></p>
                `,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Sí, eliminar',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    // Mostrar loading
                    Swal.fire({
                        title: 'Eliminando...',
                        text: 'Por favor espera',
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });

                    // Enviar solicitud de eliminación
                    const formData = new FormData();
                    formData.append('action', 'delete');
                    formData.append('vet_id', vetId);

                    fetch('ajax/veterinarian_actions.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                    if (data.success) {
                            Swal.fire({
                                icon: 'success',
                                title: '¡Veterinario eliminado!',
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
                    })
                    .catch(error => {
                    console.error('Error:', error);
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'Error al eliminar el veterinario'
                        });
                    });
                }
            });
        }

        // Función para ver detalles de mascota
        function viewPetDetails(petId) {
            Swal.fire({
                title: 'Detalles de la Mascota',
                text: `¿Deseas ver los detalles de la mascota con ID ${petId}?`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Ver Detalles',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    // Aquí iría la lógica para mostrar detalles de la mascota
                    Swal.fire('Info', 'Función de detalles en desarrollo', 'info');
                }
            });
        }

        // Función para ver historial médico de una mascota
        function viewMedicalHistory(petId, petName) {
            Swal.fire({
                title: `Historial Médico de ${petName}`,
                text: `¿Deseas ver el historial médico completo de ${petName}?`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Ver Historial',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    // Aquí iría la lógica para mostrar el historial médico
                    Swal.fire('Info', 'Función de historial médico en desarrollo', 'info');
                }
            });
        }

        // Función para ver registro médico completo
        function viewMedicalRecord(recordId) {
            Swal.fire({
                title: 'Registro Médico',
                text: `¿Deseas ver el registro médico completo con ID ${recordId}?`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Ver Registro',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    // Aquí iría la lógica para mostrar el registro médico completo
                    Swal.fire('Info', 'Función de registro médico en desarrollo', 'info');
                }
            });
        }

        // Función para editar registro médico
        function editMedicalRecord(recordId) {
            Swal.fire({
                title: 'Editar Registro Médico',
                text: `¿Deseas editar el registro médico con ID ${recordId}?`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Editar',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    // Aquí iría la lógica para editar el registro médico
                    Swal.fire('Info', 'Función de edición en desarrollo', 'info');
                }
            });
        }

        // Inicializar tooltips
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });

        // Agregar tooltips a los textos truncados
        document.addEventListener('DOMContentLoaded', function() {
            const diagnosisElements = document.querySelectorAll('.diagnosis-text');
            const treatmentElements = document.querySelectorAll('.treatment-text');
            
            diagnosisElements.forEach(element => {
                if (element.title) {
                    new bootstrap.Tooltip(element);
                }
            });
            
            treatmentElements.forEach(element => {
                if (element.title) {
                    new bootstrap.Tooltip(element);
                }
            });
        });
    </script>
</body>
</html> 