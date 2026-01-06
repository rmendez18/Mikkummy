<?php
session_start();
require_once '../check_session.php';
require_once '../config/database.php';

// Verificar si el usuario es administrador
if (!isset($_SESSION['admin_id']) || !$_SESSION['is_admin']) {
    header('Location: ../login.php');
    exit();
}

// Inicializar array de usuarios
$users = [];

try {
    // Consulta para obtener todos los usuarios y administradores
    $sql = "SELECT 
                'user' as type,
                id as user_id,
                fullname,
                email,
                phone,
                gender,
                address,
                created_at
            FROM user
            UNION ALL
            SELECT 
                'admin' as type,
                id as user_id,
                fullname,
                email,
                phone,
                gender,
                address,
                created_at
            FROM admin
            ORDER BY created_at DESC";

    $stmt = $conn->prepare($sql);
    $stmt->execute();
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Depuración
    error_log("Número de usuarios encontrados: " . count($users));
    if (empty($users)) {
        error_log("No se encontraron usuarios en la base de datos");
    } else {
        error_log("Primer usuario encontrado: " . print_r($users[0], true));
    }

} catch(PDOException $e) {
    error_log("Error al obtener usuarios: " . $e->getMessage());
    error_log("SQL: " . $sql);
    error_log("Error completo: " . print_r($e, true));
}

// Verificar si hay errores de PHP
if (error_get_last()) {
    error_log("Errores de PHP: " . print_r(error_get_last(), true));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Usuarios - Dashboard Waggy</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" type="text/css" href="../css/vendor.css">
    <link rel="stylesheet" type="text/css" href="../style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Chilanka&family=Montserrat:wght@300;400;500&display=swap" rel="stylesheet">
    <script src="https://code.iconify.design/iconify-icon/1.0.7/iconify-icon.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
    <style>
        :root {
            --primary-color: #f28d9e;
            --secondary-color: #4ECDC4;
            --accent-color: #FFE66D;
            --dark-color: #DEAD6F;
            --light-color: #F7F7F7;
        }
        /* Estilos para el sidebar en desktop */
        @media (min-width: 768px) {
            .sidebar {
                position: fixed;
                top: 0;
                bottom: 0;
                left: 0;
                z-index: 100;
                padding: 48px 0 0;
                box-shadow: inset -1px 0 0 rgba(0, 0, 0, .1);
                background-color: var(--dark-color) !important;
                width: 16.666667%;
            }
        }
        /* Estilos para el sidebar en móvil */
        @media (max-width: 767.98px) {
            .sidebar {
                position: fixed;
                top: 0;
                bottom: 0;
                left: 0;
                z-index: 1000;
                padding: 48px 0 0;
                box-shadow: inset -1px 0 0 rgba(0, 0, 0, .1);
                background-color: var(--dark-color) !important;
                width: 80%;
                max-width: 300px;
                transform: translateX(-100%);
                transition: transform 0.3s ease-in-out;
            }
            .sidebar.show {
                transform: translateX(0);
            }
            main {
                padding-top: 0;
            }
            /* Ajuste para el botón hamburguesa */
            .btn-primary {
                background-color: var(--dark-color);
                border-color: var(--dark-color);
                padding: 0.75rem;
                font-size: 1.1rem;
                margin-bottom: 1rem;
            }
            .btn-primary:hover {
                background-color: var(--primary-color);
                border-color: var(--primary-color);
            }
            .btn-primary iconify-icon {
                margin-right: 0.5rem;
            }
        }
        .nav-link {
            color: var(--light-color);
            padding: 1rem;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
        }
        .nav-link:hover {
            background-color: var(--primary-color);
            color: var(--light-color);
        }
        .nav-link.active {
            background-color: var(--primary-color);
            color: var(--light-color);
        }
        .nav-link iconify-icon {
            margin-right: 0.5rem;
            font-size: 1.2rem;
        }
        /* Estilos para el botón hamburguesa */
        .btn-primary {
            background-color: var(--dark-color);
            border-color: var(--dark-color);
            padding: 0.75rem;
            font-size: 1.1rem;
        }
        .btn-primary:hover {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }
        .btn-primary iconify-icon {
            margin-right: 0.5rem;
        }
        main {
            padding-top: 48px;
        }
        @media (max-width: 767.98px) {
            main {
                padding-top: 0;
            }
        }
        .card {
            border-radius: 15px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            border: none;
            transition: transform 0.3s ease;
        }
        .card:hover {
            transform: translateY(-5px);
        }
        .card-title {
            color: var(--dark-color);
        }
        .btn-outline-secondary {
            color: var(--primary-color);
            border-color: var(--primary-color);
        }
        .btn-outline-secondary:hover {
            background-color: var(--primary-color);
            color: var(--light-color);
        }
        .badge {
            background-color: var(--primary-color) !important;
        }
        .preloader-wrapper {
            background-color: var(--light-color);
        }
        .spinner-border {
            color: var(--primary-color) !important;
        }
        .chart-container {
            position: relative;
            height: 300px;
            margin-bottom: 20px;
        }
        .export-buttons {
            margin-bottom: 20px;
        }
        .filter-section {
            margin-bottom: 20px;
            padding: 15px;
            background-color: var(--light-color);
            border-radius: 10px;
        }
        /* Ajustes para la tabla en móvil */
        @media (max-width: 767.98px) {
            .table-responsive {
                margin-bottom: 1rem;
            }
            .table td, .table th {
                white-space: nowrap;
            }
        }
    </style>
</head>
<body>
    <div class="preloader-wrapper">
        <div class="preloader">
            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">Loading...</span>
            </div>
        </div>
    </div>

    <div class="container-fluid">
        <div class="row">
            <!-- Botón hamburguesa para móvil -->
            <div class="col-12 d-md-none">
                <button class="btn btn-primary w-100 mb-3" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarMenu">
                    <iconify-icon icon="mdi:menu"></iconify-icon> Menú
                </button>
            </div>

            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 d-md-block sidebar collapse" id="sidebarMenu">
                <div class="position-sticky pt-3">
                    <div class="text-center mb-4">
                        <img src="../images/logo.jpeg" alt="Waggy Logo" class="img-fluid" style="max-width: 150px;">
                    </div>
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link" href="index.php">
                                <iconify-icon icon="mdi:view-dashboard"></iconify-icon>
                                Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="users.php">
                                <iconify-icon icon="mdi:account-group"></iconify-icon>
                                Usuarios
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
            </div>

            <!-- Main content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Estadísticas de Usuarios</h1>
                    <div class="d-none d-md-block">
                        <select class="form-select" id="userSection" onchange="changeUserSection(this.value)">
                            <option value="graphs">Ver Gráficas</option>
                            <option value="register">Registrar Usuario</option>
                        </select>
                    </div>
                </div>

                <!-- Contenedor para las diferentes secciones -->
                <div id="graphsSection">
                    <!-- Gráfica de Registros por Tiempo -->
                    <div class="card mb-4">
                        <div class="card-body">
                            <h5 class="card-title">Registros de Usuarios por Tiempo</h5>
                            <div class="filter-section">
                                <div class="row">
                                    <div class="col-md-4">
                                        <select class="form-select" id="timeFilter">
                                            <option value="day">Por Día</option>
                                            <option value="month">Por Mes</option>
                                            <option value="year">Por Año</option>
                                        </select>
                                    </div>
                                    <div class="col-md-8">
                                        <div class="export-buttons">
                                            <button class="btn btn-sm btn-outline-secondary" onclick="exportToPDF('timeChart')">
                                                <iconify-icon icon="mdi:file-pdf"></iconify-icon> PDF
                                            </button>
                                            <button class="btn btn-sm btn-outline-secondary" onclick="exportToExcel('timeChart')">
                                                <iconify-icon icon="mdi:file-excel"></iconify-icon> Excel
                                            </button>
                                            <button class="btn btn-sm btn-outline-secondary" onclick="printChart('timeChart')">
                                                <iconify-icon icon="mdi:printer"></iconify-icon> Imprimir
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="chart-container">
                                <canvas id="timeChart"></canvas>
                            </div>
                        </div>
                    </div>

                    <!-- Gráfica de Registros por Ubicación -->
                    <div class="card mb-4">
                        <div class="card-body">
                            <h5 class="card-title">Registros de Usuarios por Ubicación</h5>
                            <div class="filter-section">
                                <div class="row">
                                    <div class="col-md-4">
                                        <select class="form-select" id="locationFilter">
                                            <option value="country">Por País</option>
                                            <option value="city">Por Ciudad</option>
                                        </select>
                                    </div>
                                    <div class="col-md-8">
                                        <div class="export-buttons">
                                            <button class="btn btn-sm btn-outline-secondary" onclick="exportToPDF('locationChart')">
                                                <iconify-icon icon="mdi:file-pdf"></iconify-icon> PDF
                                            </button>
                                            <button class="btn btn-sm btn-outline-secondary" onclick="exportToExcel('locationChart')">
                                                <iconify-icon icon="mdi:file-excel"></iconify-icon> Excel
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="chart-container">
                                <canvas id="locationChart"></canvas>
                            </div>
                        </div>
                    </div>

                    <!-- Gráfica de Registros por Género -->
                    <div class="card mb-4">
                        <div class="card-body">
                            <h5 class="card-title">Registros de Usuarios por Género</h5>
                            <div class="filter-section">
                                <div class="row">
                                    <div class="col-md-8 offset-md-4">
                                        <div class="export-buttons">
                                            <button class="btn btn-sm btn-outline-secondary" onclick="exportToPDF('genderChart')">
                                                <iconify-icon icon="mdi:file-pdf"></iconify-icon> PDF
                                            </button>
                                            <button class="btn btn-sm btn-outline-secondary" onclick="exportToExcel('genderChart')">
                                                <iconify-icon icon="mdi:file-excel"></iconify-icon> Excel
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="chart-container">
                                <canvas id="genderChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

                <div id="registerSection" style="display: none;">
                    <div class="card mb-4">
                        <div class="card-body">
                            <h5 class="card-title">Registrar Nuevo Usuario</h5>
                            <form id="registerUserForm">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="fullname" class="form-label">Nombre Completo</label>
                                        <input type="text" class="form-control" id="fullname" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="email" class="form-label">Correo Electrónico</label>
                                        <input type="email" class="form-control" id="email" required>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="password" class="form-label">Contraseña</label>
                                        <input type="password" class="form-control" id="password" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="confirm_password" class="form-label">Confirmar Contraseña</label>
                                        <input type="password" class="form-control" id="confirm_password" required>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="phone" class="form-label">Teléfono</label>
                                        <input type="tel" class="form-control" id="phone">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="gender" class="form-label">Género</label>
                                        <select class="form-select" id="gender">
                                            <option value="">Seleccionar</option>
                                            <option value="male">Masculino</option>
                                            <option value="female">Femenino</option>
                                            <option value="other">Otro</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="user_type" class="form-label">Tipo de Usuario</label>
                                        <select class="form-select" id="user_type" required>
                                            <option value="">Seleccionar</option>
                                            <option value="admin">Administrador</option>
                                            <option value="normal">Usuario Normal</option>
                                            <option value="veterinarian">Veterinario</option>
                                            <option value="supplier">Proveedor</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="address" class="form-label">Dirección</label>
                                        <textarea class="form-control" id="address" rows="3"></textarea>
                                    </div>
                                </div>
                                <button type="submit" class="btn btn-primary">Registrar Usuario</button>
                            </form>
                        </div>
                    </div>

                    <!-- Tabla de Usuarios -->
                    <div class="card">
                        <div class="card-body">
                            <h5 class="card-title">Usuarios Registrados</h5>
                            <?php if (empty($users)): ?>
                                <div class="alert alert-info">
                                    No hay usuarios registrados en el sistema.
                                </div>
                            <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Nombre Completo</th>
                                            <th>Correo</th>
                                            <th>Teléfono</th>
                                            <th>Género</th>
                                            <th>Tipo de Usuario</th>
                                            <th>Dirección</th>
                                            <th>Fecha de Registro</th>
                                            <th>Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($users as $user): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($user['fullname']); ?></td>
                                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                                            <td><?php echo htmlspecialchars($user['phone'] ?? 'No especificado'); ?></td>
                                            <td><?php 
                                                switch($user['gender']) {
                                                    case 'male':
                                                        echo 'Masculino';
                                                        break;
                                                    case 'female':
                                                        echo 'Femenino';
                                                        break;
                                                    default:
                                                        echo 'No especificado';
                                                }
                                            ?></td>
                                            <td><?php 
                                                switch($user['type']) {
                                                    case 'admin':
                                                        echo 'Administrador';
                                                        break;
                                                    case 'user':
                                                        echo 'Usuario Normal';
                                                        break;
                                                    default:
                                                        echo 'No especificado';
                                                }
                                            ?></td>
                                            <td><?php echo htmlspecialchars($user['address'] ?? 'No especificada'); ?></td>
                                            <td><?php echo date('d/m/Y', strtotime($user['created_at'])); ?></td>
                                            <td>
                                                <?php if ($user['type'] === 'user'): ?>
                                                <button class="btn btn-sm btn-info" onclick="viewPurchases(<?php echo $user['user_id']; ?>)">
                                                    <iconify-icon icon="mdi:cart"></iconify-icon>
                                                </button>
                                                <?php endif; ?>
                                                <button class="btn btn-sm btn-warning" onclick="editUser(<?php echo $user['user_id']; ?>, '<?php echo $user['type']; ?>')">
                                                    <iconify-icon icon="mdi:pencil"></iconify-icon>
                                                </button>
                                                <?php if ($user['type'] === 'user'): ?>
                                                <button class="btn btn-sm btn-danger" onclick="deleteUser(<?php echo $user['user_id']; ?>)">
                                                    <iconify-icon icon="mdi:delete"></iconify-icon>
                                                </button>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Modal de Historial de Compras -->
                <div class="modal fade" id="purchasesModal" tabindex="-1">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">Historial de Compras</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <div class="table-responsive">
                                    <table class="table">
                                        <thead>
                                            <tr>
                                                <th>ID Compra</th>
                                                <th>Fecha</th>
                                                <th>Total</th>
                                                <th>Estado</th>
                                                <th>Acciones</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <td>#12345</td>
                                                <td>2024-03-23</td>
                                                <td>$1,234.56</td>
                                                <td>Completada</td>
                                                <td>
                                                    <button class="btn btn-sm btn-primary" onclick="viewTicket(12345)">
                                                        <iconify-icon icon="mdi:receipt"></iconify-icon> Ver Ticket
                                                    </button>
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Modal de Ticket -->
                <div class="modal fade" id="ticketModal" tabindex="-1">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">Ticket de Compra</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <div class="ticket-content">
                                    <div class="text-center mb-4">
                                        <img src="../images/logo.jpeg" alt="Waggy Logo" class="img-fluid" style="max-width: 150px;">
                                        <h4>Waggy</h4>
                                    </div>
                                    <div class="ticket-details">
                                        <p><strong>ID Compra:</strong> #12345</p>
                                        <p><strong>Fecha:</strong> 2024-03-23</p>
                                        <p><strong>Cliente:</strong> Juan Pérez</p>
                                        <hr>
                                        <h6>Productos:</h6>
                                        <table class="table table-sm">
                                            <thead>
                                                <tr>
                                                    <th>Producto</th>
                                                    <th>Cantidad</th>
                                                    <th>Precio</th>
                                                    <th>Total</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr>
                                                    <td>Producto 1</td>
                                                    <td>2</td>
                                                    <td>$100.00</td>
                                                    <td>$200.00</td>
                                                </tr>
                                                <tr>
                                                    <td>Producto 2</td>
                                                    <td>1</td>
                                                    <td>$150.00</td>
                                                    <td>$150.00</td>
                                                </tr>
                                            </tbody>
                                            <tfoot>
                                                <tr>
                                                    <td colspan="3" class="text-end"><strong>Total:</strong></td>
                                                    <td><strong>$350.00</strong></td>
                                                </tr>
                                            </tfoot>
                                        </table>
                                    </div>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                                <button type="button" class="btn btn-primary" onclick="printTicket()">
                                    <iconify-icon icon="mdi:printer"></iconify-icon> Imprimir
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="../js/jquery-1.11.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../js/plugins.js"></script>
    <script src="../js/script.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        // Datos de ejemplo (reemplazar con datos reales de la base de datos)
        const timeData = {
            day: {
                labels: ['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'],
                data: [12, 19, 3, 5, 2, 3, 7]
            },
            month: {
                labels: ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun'],
                data: [120, 190, 30, 50, 20, 30]
            },
            year: {
                labels: ['2019', '2020', '2021', '2022', '2023'],
                data: [1200, 1900, 300, 500, 200]
            }
        };

        const locationData = {
            country: {
                labels: ['México', 'Estados Unidos', 'España', 'Colombia', 'Argentina'],
                data: [300, 250, 200, 150, 100]
            },
            city: {
                labels: ['CDMX', 'Guadalajara', 'Monterrey', 'Puebla', 'Querétaro'],
                data: [150, 120, 100, 80, 60]
            }
        };

        const genderData = {
            labels: ['Masculino', 'Femenino', 'Otro'],
            data: [45, 52, 3]
        };

        // Inicializar gráficas
        let timeChart = new Chart(document.getElementById('timeChart').getContext('2d'), {
            type: 'line',
            data: {
                labels: timeData.day.labels,
                datasets: [{
                    label: 'Usuarios Registrados',
                    data: timeData.day.data,
                    borderColor: 'rgb(75, 192, 192)',
                    tension: 0.1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false
            }
        });

        let locationChart = new Chart(document.getElementById('locationChart').getContext('2d'), {
            type: 'bar',
            data: {
                labels: locationData.country.labels,
                datasets: [{
                    label: 'Usuarios por País',
                    data: locationData.country.data,
                    backgroundColor: 'rgba(75, 192, 192, 0.2)',
                    borderColor: 'rgb(75, 192, 192)',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false
            }
        });

        let genderChart = new Chart(document.getElementById('genderChart').getContext('2d'), {
            type: 'doughnut',
            data: {
                labels: genderData.labels,
                datasets: [{
                    data: genderData.data,
                    backgroundColor: [
                        'rgb(75, 192, 192)',
                        'rgb(255, 99, 132)',
                        'rgb(255, 205, 86)'
                    ]
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false
            }
        });

        // Eventos para los filtros
        document.getElementById('timeFilter').addEventListener('change', function(e) {
            const period = e.target.value;
            timeChart.data.labels = timeData[period].labels;
            timeChart.data.datasets[0].data = timeData[period].data;
            timeChart.update();
        });

        document.getElementById('locationFilter').addEventListener('change', function(e) {
            const type = e.target.value;
            locationChart.data.labels = locationData[type].labels;
            locationChart.data.datasets[0].data = locationData[type].data;
            locationChart.data.datasets[0].label = type === 'country' ? 'Usuarios por País' : 'Usuarios por Ciudad';
            locationChart.update();
        });

        // Funciones de exportación
        function exportToPDF(chartId) {
            const canvas = document.getElementById(chartId);
            const imgData = canvas.toDataURL('image/png');
            const pdf = new jspdf.jsPDF();
            const imgProps = pdf.getImageProperties(imgData);
            const pdfWidth = pdf.internal.pageSize.getWidth();
            const pdfHeight = (imgProps.height * pdfWidth) / imgProps.width;
            pdf.addImage(imgData, 'PNG', 0, 0, pdfWidth, pdfHeight);
            pdf.save('grafica.pdf');
        }

        function exportToExcel(chartId) {
            const canvas = document.getElementById(chartId);
            const chart = Chart.getChart(chartId);
            const data = chart.data.datasets[0].data;
            const labels = chart.data.labels;
            
            const ws = XLSX.utils.aoa_to_sheet([
                ['Etiqueta', 'Valor'],
                ...labels.map((label, i) => [label, data[i]])
            ]);
            
            const wb = XLSX.utils.book_new();
            XLSX.utils.book_append_sheet(wb, ws, "Datos");
            XLSX.writeFile(wb, "grafica.xlsx");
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

        // Función para cambiar entre secciones
        function changeUserSection(section) {
            document.getElementById('graphsSection').style.display = section === 'graphs' ? 'block' : 'none';
            document.getElementById('registerSection').style.display = section === 'register' ? 'block' : 'none';
        }

        // Manejar el envío del formulario de registro
        document.getElementById('registerUserForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;

            if (password !== confirmPassword) {
                alert('Las contraseñas no coinciden');
                return;
            }

            // Aquí iría el código para enviar los datos al servidor
            const formData = {
                fullname: document.getElementById('fullname').value,
                email: document.getElementById('email').value,
                password: password,
                phone: document.getElementById('phone').value,
                gender: document.getElementById('gender').value,
                address: document.getElementById('address').value
            };

            // Simular envío de datos (reemplazar con llamada real al servidor)
            console.log('Datos del formulario:', formData);
            alert('Usuario registrado exitosamente');
            this.reset();
        });

        // Funciones para la gestión de usuarios
        function viewPurchases(userId) {
            const purchasesModal = new bootstrap.Modal(document.getElementById('purchasesModal'));
            purchasesModal.show();
        }

        function viewTicket(purchaseId) {
            const ticketModal = new bootstrap.Modal(document.getElementById('ticketModal'));
            ticketModal.show();
        }

        function printTicket() {
            const ticketContent = document.querySelector('.ticket-content');
            const win = window.open('', '', 'height=600,width=400');
            win.document.write('<html><head><title>Ticket de Compra</title>');
            win.document.write('<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">');
            win.document.write('</head><body>');
            win.document.write(ticketContent.innerHTML);
            win.document.write('</body></html>');
            win.document.close();
            win.print();
        }

        function editUser(userId, userType) {
            // Implementar edición de usuario
            alert('Función de edición en desarrollo');
        }

        function deleteUser(userId) {
            if (confirm('¿Está seguro de eliminar este usuario?')) {
                // Implementar eliminación de usuario
                alert('Usuario eliminado exitosamente');
            }
        }

        // Ocultar el preloader cuando la página esté cargada
        window.addEventListener('load', function() {
            document.querySelector('.preloader-wrapper').style.display = 'none';
        });
    </script>
</body>
</html> 