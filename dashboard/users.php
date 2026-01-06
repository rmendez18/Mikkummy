<?php
session_start();
require_once '../config/database.php';

// Verificar si el usuario está logueado y es administrador
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 1) {
    header('Location: ../login.php');
    exit;
}

// Obtener la lista de usuarios
try {
    $stmt = $conn->query("SELECT * FROM users ORDER BY created_at DESC");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error al obtener usuarios: " . $e->getMessage());
    $users = [];
}

// Obtener datos para las gráficas
try {
    // Usuarios por fecha (últimos 30 días)
    $stmt = $conn->query("
        SELECT DATE(created_at) as fecha, COUNT(*) as total 
        FROM users 
        WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
        GROUP BY DATE(created_at) 
        ORDER BY fecha ASC
    ");
    $users_by_date = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Usuarios por país/ciudad
    $stmt = $conn->query("
        SELECT country, city, COUNT(*) as total 
        FROM users 
        WHERE country IS NOT NULL AND city IS NOT NULL 
        GROUP BY country, city 
        ORDER BY total DESC
    ");
    $users_by_location = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Usuarios por género
    $stmt = $conn->query("
        SELECT gender, COUNT(*) as total 
        FROM users 
        WHERE gender IN ('M', 'F') 
        GROUP BY gender
    ");
    $users_by_gender = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Total de usuarios por rol
    $stmt = $conn->query("
        SELECT rol, COUNT(*) as total 
        FROM users 
        GROUP BY rol
    ");
    $users_by_role = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log("Error al obtener datos para gráficas: " . $e->getMessage());
    $users_by_date = [];
    $users_by_location = [];
    $users_by_gender = [];
    $users_by_role = [];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <title>Gestión de Usuarios - Waggy</title>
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
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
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
        
        .card-title {
            color: var(--dark-color);
            font-weight: 500;
        }
        
        .btn-outline-secondary {
            color: var(--primary-color);
            border-color: var(--primary-color);
        }
        
        .btn-outline-secondary:hover {
            background-color: var(--primary-color);
            color: white;
        }
        
        .navbar-toggler {
            border: none;
            padding: 0.5rem;
        }
        
        .navbar-toggler:focus {
            box-shadow: none;
        }
        
        @media (max-width: 768px) {
            .sidebar {
                position: fixed;
                top: 0;
                left: -100%;
                width: 250px;
                z-index: 1000;
                transition: all 0.3s ease;
            }
            
            .sidebar.show {
                left: 0;
            }
            
            main {
                margin-left: 0 !important;
            }
        }
        
        .table th {
            background-color: var(--dark-color);
            color: white;
        }
        
        .badge {
            padding: 0.5em 1em;
        }
        
        .badge-admin {
            background-color: var(--primary-color);
        }
        
        .badge-user {
            background-color: var(--secondary-color);
        }
        
        .badge-vet {
            background-color: #FFA500;
        }
        
        .badge-prov {
            background-color: #9B59B6;
        }
        
        .chart-container {
            position: relative;
            margin: 20px 0;
            padding: 20px;
            background: white;
            border-radius: 10px;
            box-shadow: 0 0 15px rgba(0,0,0,0.1);
        }
        
        /* Estilo específico para la gráfica de género */
        #genderChart {
            height: 170px !important;
            width: 170px !important;
            margin: 0 auto;
        }
        
        .chart-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .chart-title {
            color: var(--dark-color);
            font-weight: 500;
            margin: 0;
        }
        
        .chart-actions {
            display: flex;
            gap: 10px;
        }
        
        .btn-export {
            padding: 5px 10px;
            font-size: 0.9rem;
        }
        
        .filter-container {
            margin-bottom: 20px;
        }

        /* Estilos específicos para el modal de usuario */
        #newUserModal .modal-dialog {
            max-width: 600px;
            margin: 1.75rem auto;
        }

        #newUserModal .modal-content {
            border-radius: 15px;
            border: none;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
            max-height: 90vh;
            overflow-y: auto;
        }

        #newUserModal .modal-header {
            background-color: var(--dark-color);
            color: white;
            border-radius: 15px 15px 0 0;
            padding: 1.25rem;
            border-bottom: none;
            position: sticky;
            top: 0;
            z-index: 1;
        }

        #newUserModal .modal-body {
            padding: 1.5rem;
            max-height: calc(90vh - 140px);
            overflow-y: auto;
        }

        #newUserModal .modal-footer {
            padding: 1.25rem;
            border-top: 1px solid #eee;
            position: sticky;
            bottom: 0;
            background: white;
            z-index: 1;
        }

        #newUserModal .form-group {
            margin-bottom: 1.25rem;
        }

        #newUserModal .form-label {
            font-weight: 500;
            color: var(--dark-color);
            margin-bottom: 0.5rem;
            font-size: 0.95rem;
        }

        #newUserModal .form-control,
        #newUserModal .form-select {
            border-radius: 8px;
            border: 1px solid #ddd;
            padding: 0.75rem 1rem;
            transition: all 0.3s ease;
            font-size: 0.95rem;
            width: 100%;
        }

        #newUserModal .form-control:focus,
        #newUserModal .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(255, 107, 107, 0.25);
        }

        #newUserModal .btn {
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.3s ease;
            min-width: 120px;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        #newUserModal .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }

        #newUserModal .btn-secondary {
            background-color: #6c757d;
            border-color: #6c757d;
        }

        #newUserModal .btn:hover {
            transform: translateY(-1px);
        }

        /* Estilos para el scrollbar del modal */
        #newUserModal .modal-body::-webkit-scrollbar {
            width: 8px;
        }

        #newUserModal .modal-body::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 4px;
        }

        #newUserModal .modal-body::-webkit-scrollbar-thumb {
            background: #888;
            border-radius: 4px;
        }

        #newUserModal .modal-body::-webkit-scrollbar-thumb:hover {
            background: #555;
        }

        @media (max-width: 768px) {
            #newUserModal .modal-dialog {
                margin: 1rem;
            }

            #newUserModal .modal-body {
                padding: 1rem;
            }

            #newUserModal .form-control,
            #newUserModal .form-select {
                padding: 0.5rem 0.75rem;
            }

            #newUserModal .btn {
                padding: 0.5rem 1rem;
                width: 100%;
                margin-bottom: 0.5rem;
            }

            #newUserModal .form-group {
                margin-bottom: 1rem;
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
                            <a class="nav-link active" href="users.php">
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
                                Productos
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="memberships.php">
                                <i class="fas fa-id-card"></i>
                                <span>Membresías</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="marketing.php">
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
                <!-- Tabla de Usuarios -->
                <div class="card mb-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">Lista de Usuarios</h5>
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newUserModal">
                            <iconify-icon icon="mdi:plus"></iconify-icon>
                            Agregar Usuario
                        </button>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Foto</th>
                                        <th>ID</th>
                                        <th>Nombre Completo</th>
                                        <th>Email</th>
                                        <th>Teléfono</th>
                                        <th>Rol</th>
                                        <th>Ciudad</th>
                                        <th>País</th>
                                        <th>Estado</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    try {
                                        $stmt = $conn->query("SELECT * FROM users ORDER BY created_at DESC");
                                        while ($user = $stmt->fetch(PDO::FETCH_ASSOC)) {
                                            $role_name = '';
                                            switch ($user['role']) {
                                                case '1':
                                                    $role_name = 'Administrador';
                                                    $role_class = 'badge bg-danger';
                                                    break;
                                                case '2':
                                                    $role_name = 'Cliente';
                                                    $role_class = 'badge bg-success';
                                                    break;
                                                case '3':
                                                    $role_name = 'Veterinario';
                                                    $role_class = 'badge bg-primary';
                                                    break;
                                                case '4':
                                                    $role_name = 'Proveedor';
                                                    $role_class = 'badge bg-warning';
                                                    break;
                                                default:
                                                    $role_name = 'Desconocido';
                                                    $role_class = 'badge bg-secondary';
                                            }
                                            
                                            $status_class = $user['status'] == 1 ? 'text-success' : 'text-danger';
                                            $status_text = $user['status'] == 1 ? 'Activo' : 'Inactivo';
                                            
                                            echo "<tr>";
                                            // Columna de foto de perfil
                                            echo "<td class='text-center'>";
                                            echo "<img src='" . ($user['profile_image'] ?? '../images/default-profile.jpg') . "' 
                                                  alt='Foto de perfil' 
                                                  class='rounded-circle'
                                                  style='width: 40px; height: 40px; object-fit: cover;'>";
                                            echo "</td>";
                                            echo "<td>" . htmlspecialchars($user['id']) . "</td>";
                                            echo "<td>" . htmlspecialchars($user['fullname']) . "</td>";
                                            echo "<td>" . htmlspecialchars($user['email']) . "</td>";
                                            echo "<td>" . htmlspecialchars($user['phone']) . "</td>";
                                            echo "<td><span class='{$role_class}'>" . htmlspecialchars($role_name) . "</span></td>";
                                            echo "<td>" . htmlspecialchars($user['city']) . "</td>";
                                            echo "<td>" . htmlspecialchars($user['country']) . "</td>";
                                            echo "<td><span class='{$status_class}'>{$status_text}</span></td>";
                                            echo "<td>";
                                            echo "<div class='btn-group'>";
                                            echo "<button class='btn btn-sm btn-primary me-2' onclick='editUser(" . htmlspecialchars($user['id']) . ")'>";
                                            echo "<iconify-icon icon='mdi:pencil'></iconify-icon>";
                                            echo "</button>";
                                            echo "<button class='btn btn-sm btn-danger' onclick='deleteUser(" . htmlspecialchars($user['id']) . ")'>";
                                            echo "<iconify-icon icon='mdi:delete'></iconify-icon>";
                                            echo "</button>";
                                            echo "</div>";
                                            echo "</td>";
                                            echo "</tr>";
                                        }
                                    } catch (PDOException $e) {
                                        error_log("Error al obtener usuarios: " . $e->getMessage());
                                    }
                                    ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Gráficas y estadísticas -->
                <div class="row">
                    <!-- Gráfica 1: Usuarios por fecha -->
                    <div class="chart-container">
                        <div class="chart-header">
                            <h3 class="chart-title">Usuarios Registrados por Fecha</h3>
                            <div class="chart-actions">
                                <select class="form-select form-select-sm" id="dateFilter" onchange="updateDateChart()">
                                    <option value="day">Por Día</option>
                                    <option value="month">Por Mes</option>
                                    <option value="year">Por Año</option>
                                </select>
                                <button class="btn btn-sm btn-outline-secondary btn-export" onclick="exportChart('dateChart', 'pdf')">
                                    <iconify-icon icon="mdi:file-pdf"></iconify-icon> PDF
                                </button>
                                <button class="btn btn-sm btn-outline-secondary btn-export" onclick="exportChart('dateChart', 'excel')">
                                    <iconify-icon icon="mdi:file-excel"></iconify-icon> Excel
                                </button>
                                <button class="btn btn-sm btn-outline-secondary btn-export" onclick="printChart('dateChart')">
                                    <iconify-icon icon="mdi:printer"></iconify-icon> Imprimir
                                </button>
                            </div>
                        </div>
                        <canvas id="dateChart"></canvas>
                    </div>

                    <!-- Gráfica 2: Usuarios por ubicación -->
                    <div class="chart-container">
                        <div class="chart-header">
                            <h3 class="chart-title">Usuarios por Ubicación</h3>
                            <div class="chart-actions">
                                <select class="form-select form-select-sm" id="locationFilter" onchange="updateLocationChart()">
                                    <option value="country">Por País</option>
                                    <option value="city">Por Ciudad</option>
                                </select>
                                <button class="btn btn-sm btn-outline-secondary btn-export" onclick="exportChart('locationChart', 'pdf')">
                                    <iconify-icon icon="mdi:file-pdf"></iconify-icon> PDF
                                </button>
                                <button class="btn btn-sm btn-outline-secondary btn-export" onclick="exportChart('locationChart', 'excel')">
                                    <iconify-icon icon="mdi:file-excel"></iconify-icon> Excel
                                </button>
                                <button class="btn btn-sm btn-outline-secondary btn-export" onclick="printChart('locationChart')">
                                    <iconify-icon icon="mdi:printer"></iconify-icon> Imprimir
                                </button>
                            </div>
                        </div>
                        <canvas id="locationChart"></canvas>
                    </div>

                    <!-- Gráfica 3: Usuarios por género -->
                    <div class="chart-container">
                        <div class="chart-header">
                            <h3 class="chart-title">Usuarios por Género</h3>
                            <div class="chart-actions">
                                <select class="form-select form-select-sm" id="genderFilter" onchange="updateGenderChart()">
                                    <option value="all">Todos</option>
                                    <option value="M">Masculino</option>
                                    <option value="F">Femenino</option>
                                </select>
                                <button class="btn btn-sm btn-outline-secondary btn-export" onclick="exportChart('genderChart', 'pdf')">
                                    <iconify-icon icon="mdi:file-pdf"></iconify-icon> PDF
                                </button>
                                <button class="btn btn-sm btn-outline-secondary btn-export" onclick="exportChart('genderChart', 'excel')">
                                    <iconify-icon icon="mdi:file-excel"></iconify-icon> Excel
                                </button>
                                <button class="btn btn-sm btn-outline-secondary btn-export" onclick="printChart('genderChart')">
                                    <iconify-icon icon="mdi:printer"></iconify-icon> Imprimir
                                </button>
                            </div>
                        </div>
                        <canvas id="genderChart"></canvas>
                    </div>

                    <!-- Gráfica 4: Total de usuarios por rol -->
                    <div class="chart-container">
                        <div class="chart-header">
                            <h3 class="chart-title">Total de Usuarios por Rol</h3>
                            <div class="chart-actions">
                                <select class="form-select form-select-sm" id="roleFilter" onchange="updateRoleChart()">
                                    <option value="all">Todos los Roles</option>
                                    <option value="1">Administrador</option>
                                    <option value="2">Usuario</option>
                                    <option value="3">Veterinario</option>
                                    <option value="4">Proveedor</option>
                                </select>
                                <button class="btn btn-sm btn-outline-secondary btn-export" onclick="exportChart('roleChart', 'pdf')">
                                    <iconify-icon icon="mdi:file-pdf"></iconify-icon> PDF
                                </button>
                                <button class="btn btn-sm btn-outline-secondary btn-export" onclick="exportChart('roleChart', 'excel')">
                                    <iconify-icon icon="mdi:file-excel"></iconify-icon> Excel
                                </button>
                                <button class="btn btn-sm btn-outline-secondary btn-export" onclick="printChart('roleChart')">
                                    <iconify-icon icon="mdi:printer"></iconify-icon> Imprimir
                                </button>
                            </div>
                        </div>
                        <canvas id="roleChart"></canvas>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Modal para agregar/editar usuario -->
    <div class="modal fade" id="newUserModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-user-plus me-2"></i>
                        <span id="userModalTitle">Agregar Usuario</span>
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="userForm">
                        <input type="hidden" id="userId">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-label">Nombre</label>
                                    <input type="text" class="form-control" id="name" name="name" required 
                                           placeholder="Ingresa el nombre">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-label">Apellido</label>
                                    <input type="text" class="form-control" id="lastname" name="lastname" required 
                                           placeholder="Ingresa el apellido">
                                </div>
                            </div>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-label">Email</label>
                                    <input type="email" class="form-control" id="email" name="email" required 
                                           placeholder="Ingresa el email">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-label">Teléfono</label>
                                    <input type="tel" class="form-control" id="phone" name="phone" required 
                                           placeholder="Ingresa el teléfono">
                                </div>
                            </div>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-label">Contraseña</label>
                                    <input type="password" class="form-control" id="password" name="password" required 
                                           placeholder="Ingresa la contraseña">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-label">Rol</label>
                                    <select class="form-select" id="role" name="role" required>
                                        <option value="">Seleccione un rol</option>
                                        <option value="1">Administrador</option>
                                        <option value="2">Usuario</option>
                                        <option value="3">Veterinario</option>
                                        <option value="4">Proveedor</option>
                                        <option value="5">Veterinario Afiliado</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Dirección</label>
                            <textarea class="form-control" id="address" name="address" rows="2" 
                                      placeholder="Ingresa la dirección"></textarea>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times me-2"></i>Cancelar
                    </button>
                    <button type="button" class="btn btn-primary" onclick="saveUser()">
                        <i class="fas fa-save me-2"></i>Guardar Usuario
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal para ver historial de compras -->
    <div class="modal fade" id="purchaseHistoryModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Historial de Compras</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>ID Compra</th>
                                    <th>Producto</th>
                                    <th>Cantidad</th>
                                    <th>Precio Total</th>
                                    <th>Fecha</th>
                                </tr>
                            </thead>
                            <tbody id="purchaseHistoryTable">
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Editar Usuario -->
    <div class="modal fade" id="editUserModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Editar Usuario</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="editUserForm" enctype="multipart/form-data">
                        <input type="hidden" name="user_id" id="edit_user_id">
                        <div class="mb-3">
                            <label class="form-label">Foto de Perfil</label>
                            <div class="d-flex align-items-center gap-3 mb-2">
                                <img id="current_profile_image" src="../images/default-profile.jpg" 
                                     alt="Foto de perfil actual" 
                                     class="rounded-circle"
                                     style="width: 64px; height: 64px; object-fit: cover;">
                                <div class="flex-grow-1">
                                    <input type="file" class="form-control" name="profile_image" id="edit_profile_image" 
                                           accept="image/*" onchange="previewImage(this)">
                                    <small class="text-muted">Formatos permitidos: JPG, PNG. Tamaño máximo: 2MB</small>
                                </div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Nombre Completo</label>
                            <input type="text" class="form-control" name="fullname" id="edit_fullname" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" name="email" id="edit_email" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Teléfono</label>
                            <input type="tel" class="form-control" name="phone" id="edit_phone" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Rol</label>
                            <select class="form-select" name="role" id="edit_role" required>
                                <option value="">Seleccione un rol</option>
                                <option value="1">Administrador</option>
                                <option value="2">Usuario</option>
                                <option value="3">Veterinario</option>
                                <option value="4">Proveedor</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Nueva Contraseña (dejar en blanco para mantener la actual)</label>
                            <input type="password" class="form-control" name="password" id="edit_password">
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-primary" onclick="saveEditedUser()">Guardar Cambios</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal para crear veterinario -->
    <div class="modal fade" id="newVeterinarianModal" tabindex="-1" aria-labelledby="newVeterinarianModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="newVeterinarianModalLabel">Crear Nuevo Veterinario</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="veterinarianForm">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="name" class="form-label">Nombre completo</label>
                                <input type="text" class="form-control" id="name" name="name" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="email" class="form-label">Correo electrónico</label>
                                <input type="email" class="form-control" id="email" name="email" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="password" class="form-label">Contraseña</label>
                                <input type="password" class="form-control" id="password" name="password" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="phone" class="form-label">Teléfono</label>
                                <input type="tel" class="form-control" id="phone" name="phone" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="address" class="form-label">Dirección</label>
                                <input type="text" class="form-control" id="address" name="address" required>
                            </div>
                            <div class="col-md-3 mb-3">
                                <label for="city" class="form-label">Ciudad</label>
                                <input type="text" class="form-control" id="city" name="city" required>
                            </div>
                            <div class="col-md-3 mb-3">
                                <label for="country" class="form-label">País</label>
                                <input type="text" class="form-control" id="country" name="country" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="role" class="form-label">Tipo de Veterinario</label>
                                <select class="form-select" id="role" name="role" required>
                                    <option value="3">Veterinario</option>
                                    <option value="5">Veterinario Afiliado</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="specialty" class="form-label">Especialidad</label>
                                <input type="text" class="form-control" id="specialty" name="specialty" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="license" class="form-label">Número de Licencia</label>
                                <input type="text" class="form-control" id="license" name="license" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="experience" class="form-label">Años de Experiencia</label>
                                <input type="number" class="form-control" id="experience" name="experience" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="clinic_name" class="form-label">Nombre de la Clínica</label>
                                <input type="text" class="form-control" id="clinic_name" name="clinic_name" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="clinic_phone" class="form-label">Teléfono de la Clínica</label>
                                <input type="tel" class="form-control" id="clinic_phone" name="clinic_phone" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="clinic_address" class="form-label">Dirección de la Clínica</label>
                            <input type="text" class="form-control" id="clinic_address" name="clinic_address" required>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="working_hours" class="form-label">Horario de Trabajo</label>
                                <input type="text" class="form-control" id="working_hours" name="working_hours" placeholder="Ej: L-V 9:00-18:00" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="services" class="form-label">Servicios Ofrecidos</label>
                                <input type="text" class="form-control" id="services" name="services" placeholder="Ej: Consulta, Cirugía, Vacunas" required>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-primary" id="saveVeterinarian">Guardar</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../js/jquery-1.11.0.min.js"></script>
    <script src="../js/plugins.js"></script>
    <script src="../js/script.js"></script>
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

        // Función para guardar usuario
        function saveUser() {
            const form = document.getElementById('userForm');
            const formData = new FormData();
            
            // Obtener valores de los campos
            formData.append('name', document.getElementById('name').value.trim());
            formData.append('lastname', document.getElementById('lastname').value.trim());
            formData.append('email', document.getElementById('email').value.trim());
            formData.append('phone', document.getElementById('phone').value.trim());
            formData.append('password', document.getElementById('password').value);
            formData.append('role', document.getElementById('role').value);
            formData.append('address', document.getElementById('address').value.trim());
            
            // Verificar si es edición o creación
            const userId = document.getElementById('userId').value;
            if (userId) {
                formData.append('id', userId);
                formData.append('action', 'edit');
            } else {
                formData.append('action', 'add');
            }
            
            // Validar campos requeridos
            const requiredFields = ['name', 'lastname', 'email', 'phone', 'password', 'role'];
            const missingFields = [];
            
            requiredFields.forEach(field => {
                if (!formData.get(field)) {
                    missingFields.push(field);
                }
            });
            
            if (missingFields.length > 0) {
                showAlert('danger', 'Por favor complete los siguientes campos: ' + missingFields.join(', '));
                return;
            }
            
            // Enviar datos al servidor
            fetch('process_user.php', {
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
                    // Cerrar el modal
                    const modal = bootstrap.Modal.getInstance(document.getElementById('newUserModal'));
                    modal.hide();
                    
                    // Recargar la página
                    window.location.reload();
                } else {
                    showAlert('danger', data.message || 'Error al guardar el usuario');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showAlert('danger', 'Error al procesar la solicitud. Por favor, intente nuevamente.');
            });
        }

        // Función para mostrar alertas
        function showAlert(type, message) {
            const alertDiv = document.createElement('div');
            alertDiv.className = `alert alert-${type} alert-dismissible fade show error-message`;
            alertDiv.role = 'alert';
            alertDiv.innerHTML = `
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            `;
            
            // Insertar la alerta antes del formulario
            const form = document.getElementById('userForm');
            form.parentNode.insertBefore(alertDiv, form);
            
            // Auto-cerrar después de 5 segundos
            setTimeout(() => {
                alertDiv.remove();
            }, 5000);
        }

        // Función para actualizar las gráficas con nuevos datos
        function updateCharts(data) {
            // Actualizar gráfica de fecha
            if (data.users_by_date) {
                dateChart.data.labels = data.users_by_date.map(item => item.fecha);
                dateChart.data.datasets[0].data = data.users_by_date.map(item => item.total);
                dateChart.update();
            }

            // Actualizar gráfica de ubicación
            if (data.users_by_location) {
                locationChart.data.labels = data.users_by_location.map(item => `${item.country} - ${item.city}`);
                locationChart.data.datasets[0].data = data.users_by_location.map(item => item.total);
                locationChart.update();
            }

            // Actualizar gráfica de género
            if (data.users_by_gender) {
                const maleCount = data.users_by_gender.find(item => item.gender === 'M')?.total || 0;
                const femaleCount = data.users_by_gender.find(item => item.gender === 'F')?.total || 0;
                genderChart.data.datasets[0].data = [maleCount, femaleCount];
                genderChart.update();
            }

            // Actualizar gráfica de total de usuarios por rol
            if (data.users_by_role) {
                const roleLabels = {
                    '1': 'Administrador',
                    '2': 'Usuario',
                    '3': 'Veterinario',
                    '4': 'Proveedor'
                };
                
                roleChart.data.labels = data.users_by_role.map(item => roleLabels[item.rol] || `Rol ${item.rol}`);
                roleChart.data.datasets[0].data = data.users_by_role.map(item => item.total);
                roleChart.update();
            }
        }

        // Función para editar usuario
        function editUser(userId) {
            fetch('get_user.php?id=' + userId)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const user = data.user;
                        document.getElementById('edit_user_id').value = user.id;
                        document.getElementById('edit_fullname').value = user.fullname;
                        document.getElementById('edit_email').value = user.email;
                        document.getElementById('edit_phone').value = user.phone;
                        document.getElementById('edit_role').value = user.role;
                        document.getElementById('edit_password').value = '';
                        
                        // Actualizar la imagen de perfil actual
                        const profileImage = document.getElementById('current_profile_image');
                        profileImage.src = user.profile_image ? user.profile_image : '../images/default-profile.jpg';
                        
                        const editModal = new bootstrap.Modal(document.getElementById('editUserModal'));
                        editModal.show();
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: data.message || 'Error al cargar los datos del usuario'
                        });
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: 'Error al cargar los datos del usuario'
                    });
                });
        }

        // Función para guardar los cambios del usuario
        function saveEditedUser() {
            const form = document.getElementById('editUserForm');
            const formData = new FormData(form);

            fetch('update_user.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const editModal = bootstrap.Modal.getInstance(document.getElementById('editUserModal'));
                    editModal.hide();
                    
                    Swal.fire({
                        icon: 'success',
                        title: '¡Éxito!',
                        text: 'Usuario actualizado correctamente',
                        showConfirmButton: false,
                        timer: 1500
                    }).then(() => {
                        location.reload();
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Error',
                        text: data.message || 'Error al actualizar el usuario'
                    });
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Error al actualizar el usuario'
                });
            });
        }

        // Función para eliminar usuario
        function deleteUser(userId) {
            Swal.fire({
                title: '¿Estás seguro?',
                text: "Esta acción no se puede deshacer",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Sí, eliminar',
                cancelButtonText: 'Cancelar'
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch('delete_user.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({ user_id: userId })
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            Swal.fire({
                                icon: 'success',
                                title: '¡Eliminado!',
                                text: 'El usuario ha sido eliminado correctamente',
                                showConfirmButton: false,
                                timer: 1500
                            }).then(() => {
                                window.location.reload();
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Error',
                                text: data.message || 'Error al eliminar el usuario'
                            });
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: 'Error al eliminar el usuario'
                        });
                    });
                }
            });
        }

        // Función para ver historial de compras
        function viewPurchaseHistory(userId) {
            fetch('get_purchase_history.php?user_id=' + userId)
                .then(response => response.json())
                .then(data => {
                    const tableBody = document.getElementById('purchaseHistoryTable');
                    tableBody.innerHTML = '';
                    
                    data.forEach(purchase => {
                        const row = document.createElement('tr');
                        row.innerHTML = `
                            <td>${purchase.id}</td>
                            <td>${purchase.product_name}</td>
                            <td>${purchase.quantity}</td>
                            <td>$${purchase.total_price}</td>
                            <td>${formatDate(purchase.purchase_date)}</td>
                        `;
                        tableBody.appendChild(row);
                    });
                    
                    new bootstrap.Modal(document.getElementById('purchaseHistoryModal')).show();
                })
                .catch(error => console.error('Error:', error));
        }

        // Datos para las gráficas
        const usersByDate = <?php echo json_encode($users_by_date); ?>;
        const usersByLocation = <?php echo json_encode($users_by_location); ?>;
        const usersByGender = <?php echo json_encode($users_by_gender); ?>;
        const usersByRole = <?php echo json_encode($users_by_role); ?>;

        // Inicializar gráficas
        let dateChart, locationChart, genderChart, roleChart;

        function initCharts() {
            // Gráfica de usuarios por fecha (línea)
            const dateCtx = document.getElementById('dateChart').getContext('2d');
            dateChart = new Chart(dateCtx, {
                type: 'line',
                data: {
                    labels: usersByDate.map(item => {
                        const date = new Date(item.fecha);
                        return date.toLocaleDateString('es-ES', { 
                            day: '2-digit', 
                            month: '2-digit' 
                        });
                    }),
                    datasets: [{
                        label: 'Usuarios Registrados',
                        data: usersByDate.map(item => item.total),
                        borderColor: '#FF6B6B',
                        backgroundColor: 'rgba(255, 107, 107, 0.1)',
                        tension: 0.1,
                        fill: true
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: {
                            position: 'top',
                        },
                        title: {
                            display: true,
                            text: 'Registro de Usuarios (Últimos 30 días)'
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                stepSize: 1
                            }
                        }
                    }
                }
            });

            // Gráfica de usuarios por ubicación (línea)
            const locationCtx = document.getElementById('locationChart').getContext('2d');
            locationChart = new Chart(locationCtx, {
                type: 'line',
                data: {
                    labels: usersByLocation.map(item => `${item.city}, ${item.country}`),
                    datasets: [{
                        label: 'Usuarios por Ubicación',
                        data: usersByLocation.map(item => item.total),
                        borderColor: '#4ECDC4',
                        backgroundColor: 'rgba(78, 205, 196, 0.1)',
                        tension: 0.1,
                        fill: true
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: {
                            position: 'top',
                        },
                        title: {
                            display: true,
                            text: 'Distribución de Usuarios por Ubicación'
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                stepSize: 1
                            }
                        }
                    }
                }
            });

            // Gráfica de usuarios por género (pie)
            const genderCtx = document.getElementById('genderChart').getContext('2d');
            genderChart = new Chart(genderCtx, {
                type: 'pie',
                data: {
                    labels: ['Masculino', 'Femenino'],
                    datasets: [{
                        data: [0, 0],
                        backgroundColor: ['#4ECDC4', '#FF6B6B'],
                        borderColor: ['#4ECDC4', '#FF6B6B'],
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'top',
                        },
                        title: {
                            display: true,
                            text: 'Distribución por Género'
                        }
                    }
                }
            });

            // Gráfica de total de usuarios por rol (barras)
            const roleCtx = document.getElementById('roleChart').getContext('2d');
            roleChart = new Chart(roleCtx, {
                type: 'bar',
                data: {
                    labels: [],
                    datasets: [{
                        label: 'Total de Usuarios',
                        data: [],
                        backgroundColor: ['#FF6B6B', '#4ECDC4', '#FFA500', '#9B59B6'],
                        borderColor: ['#FF6B6B', '#4ECDC4', '#FFA500', '#9B59B6'],
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: {
                            position: 'top',
                        },
                        title: {
                            display: true,
                            text: 'Distribución de Usuarios por Rol'
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                stepSize: 1
                            }
                        }
                    }
                }
            });

            // Actualizar datos iniciales
            updateCharts({
                users_by_date: <?php echo json_encode($users_by_date); ?>,
                users_by_location: <?php echo json_encode($users_by_location); ?>,
                users_by_gender: <?php echo json_encode($users_by_gender); ?>,
                users_by_role: <?php echo json_encode($users_by_role); ?>
            });
        }

        // Funciones para actualizar gráficas
        function updateDateChart() {
            const filter = document.getElementById('dateFilter').value;
            let query = '';
            
            switch(filter) {
                case 'day':
                    query = "SELECT DATE(created_at) as fecha, COUNT(*) as total FROM users WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) GROUP BY DATE(created_at) ORDER BY fecha ASC";
                    break;
                case 'month':
                    query = "SELECT DATE_FORMAT(created_at, '%Y-%m') as fecha, COUNT(*) as total FROM users WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH) GROUP BY DATE_FORMAT(created_at, '%Y-%m') ORDER BY fecha ASC";
                    break;
                case 'year':
                    query = "SELECT YEAR(created_at) as fecha, COUNT(*) as total FROM users GROUP BY YEAR(created_at) ORDER BY fecha ASC";
                    break;
            }

            fetch('get_chart_data.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `query=${encodeURIComponent(query)}`
            })
            .then(response => response.json())
            .then(data => {
                dateChart.data.labels = data.map(item => {
                    const date = new Date(item.fecha);
                    return filter === 'year' ? 
                        date.getFullYear() : 
                        date.toLocaleDateString('es-ES', { 
                            day: '2-digit', 
                            month: '2-digit' 
                        });
                });
                dateChart.data.datasets[0].data = data.map(item => item.total);
                dateChart.update();
            })
            .catch(error => console.error('Error:', error));
        }

        function updateLocationChart() {
            const filter = document.getElementById('locationFilter').value;
            let query = filter === 'country' ? 
                "SELECT country as location, COUNT(*) as total FROM users WHERE country IS NOT NULL GROUP BY country ORDER BY total DESC" :
                "SELECT city as location, COUNT(*) as total FROM users WHERE city IS NOT NULL GROUP BY city ORDER BY total DESC";

            fetch('get_chart_data.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `query=${encodeURIComponent(query)}`
            })
            .then(response => response.json())
            .then(data => {
                locationChart.data.labels = data.map(item => item.location);
                locationChart.data.datasets[0].data = data.map(item => item.total);
                locationChart.update();
            })
            .catch(error => console.error('Error:', error));
        }

        function updateGenderChart() {
            const filter = document.getElementById('genderFilter').value;
            let query = '';
            
            if (filter === 'all') {
                query = "SELECT gender, COUNT(*) as total FROM users WHERE gender IN ('M', 'F') GROUP BY gender";
            } else {
                query = "SELECT gender, COUNT(*) as total FROM users WHERE gender = ? GROUP BY gender";
            }

            fetch('get_chart_data.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: filter === 'all' ? 
                    `query=${encodeURIComponent(query)}` : 
                    `query=${encodeURIComponent(query)}&params=${encodeURIComponent(JSON.stringify([filter]))}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.length > 0) {
                    genderChart.data.labels = data.map(item => item.gender === 'M' ? 'Masculino' : 'Femenino');
                    genderChart.data.datasets[0].data = data.map(item => item.total);
                    genderChart.update();
                } else {
                    genderChart.data.labels = ['No hay datos'];
                    genderChart.data.datasets[0].data = [0];
                    genderChart.update();
                }
            })
            .catch(error => console.error('Error:', error));
        }

        // Función para actualizar la gráfica de roles
        function updateRoleChart() {
            const filter = document.getElementById('roleFilter').value;
            let query = '';
            
            if (filter === 'all') {
                query = "SELECT rol, COUNT(*) as total FROM users GROUP BY rol ORDER BY rol ASC";
            } else {
                query = "SELECT rol, COUNT(*) as total FROM users WHERE rol = ? GROUP BY rol";
            }

            fetch('get_chart_data.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: filter === 'all' ? 
                    `query=${encodeURIComponent(query)}` : 
                    `query=${encodeURIComponent(query)}&params=${encodeURIComponent(JSON.stringify([filter]))}`
            })
            .then(response => response.json())
            .then(data => {
                const roleLabels = {
                    '1': 'Administrador',
                    '2': 'Usuario',
                    '3': 'Veterinario',
                    '4': 'Proveedor'
                };
                
                roleChart.data.labels = data.map(item => roleLabels[item.rol] || `Rol ${item.rol}`);
                roleChart.data.datasets[0].data = data.map(item => item.total);
                roleChart.update();
            })
            .catch(error => console.error('Error:', error));
        }

        // Funciones de exportación
        function exportChart(chartId, format) {
            const canvas = document.getElementById(chartId);
            const chart = Chart.getChart(chartId);
            
            if (format === 'pdf') {
                const imgData = canvas.toDataURL('image/png');
                const pdf = new jsPDF();
                pdf.addImage(imgData, 'PNG', 10, 10, 190, 100);
                pdf.save('grafica.pdf');
            } else if (format === 'excel') {
                const data = chart.data.datasets[0].data;
                const labels = chart.data.labels;
                const ws = XLSX.utils.json_to_sheet(
                    labels.map((label, i) => ({
                        'Etiqueta': label,
                        'Valor': data[i]
                    }))
                );
                const wb = XLSX.utils.book_new();
                XLSX.utils.book_append_sheet(wb, ws, 'Datos');
                XLSX.writeFile(wb, 'grafica.xlsx');
            }
        }

        function printChart(chartId) {
            const canvas = document.getElementById(chartId);
            const win = window.open('', '', 'height=600,width=800');
            win.document.write('<html><head><title>Imprimir Gráfica</title>');
            win.document.write('</head><body>');
            win.document.write('<img src="' + canvas.toDataURL() + '"/>');
            win.document.write('</body></html>');
            win.document.close();
            win.print();
        }

        // Inicializar gráficas cuando el documento esté listo
        document.addEventListener('DOMContentLoaded', function() {
            initCharts();
        });

        // Agregar después de las funciones existentes
        function previewImage(input) {
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    document.getElementById('current_profile_image').src = e.target.result;
                }
                
                reader.readAsDataURL(input.files[0]);
            }
        }

        // Función para crear veterinario
        function createVeterinarian(formData) {
            return fetch('ajax/user_actions.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    Swal.fire({
                        icon: 'success',
                        title: '¡Éxito!',
                        text: data.message,
                        showConfirmButton: false,
                        timer: 1500
                    }).then(() => {
                        $('#newVeterinarianModal').modal('hide');
                        location.reload();
                    });
                } else {
                    throw new Error(data.message);
                }
            })
            .catch(error => {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: error.message || 'Error al crear el veterinario'
                });
            });
        }

        // Evento para guardar veterinario
        document.getElementById('saveVeterinarian').addEventListener('click', function() {
            const form = document.getElementById('veterinarianForm');
            if (!form.checkValidity()) {
                form.reportValidity();
                return;
            }

            const formData = new FormData(form);
            formData.append('action', 'create_veterinarian');

            createVeterinarian(formData);
        });

        // Agregar botón para crear veterinario en la interfaz
        document.querySelector('.card-header .btn-group').insertAdjacentHTML('beforeend', `
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newVeterinarianModal">
                <i class="fas fa-plus"></i> Nuevo Veterinario
            </button>
        `);
    </script>
</body>
</html> 