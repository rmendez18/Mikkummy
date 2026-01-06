<?php
session_start();
require_once '../config/database.php';

// Verificar si el usuario está logueado y es administrador
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 1) {
    header('Location: ../login.php');
    exit;
}

// Obtener estadísticas de productos
try {
    // Total de productos
    $stmt = $conn->query("SELECT COUNT(*) as total FROM products");
    $total_products = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

    // Obtener distribución de usuarios por ubicación
    $stmt = $conn->query("
        SELECT 
            address,
            city,
            country,
            COUNT(*) as total_users
        FROM users 
        WHERE rol = 2 
        GROUP BY address, city, country
        ORDER BY total_users DESC
    ");
    $user_locations = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Productos por categoría con total de ventas
    $stmt = $conn->query("
        SELECT p.category, 
               COUNT(p.id) as total_products,
               COALESCE(SUM(ph.quantity), 0) as total_sales
        FROM products p
        LEFT JOIN purchase_history ph ON p.id = ph.product_id
        GROUP BY p.category
    ");
    $products_by_category = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Productos con bajo stock (menos de 10 unidades)
    $stmt = $conn->query("SELECT COUNT(*) as total FROM products WHERE stock < 10");
    $low_stock = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

    // Productos más vendidos con detalles
    $stmt = $conn->query("
        SELECT p.name, 
               p.category,
               COUNT(ph.id) as total_sales,
               COALESCE(SUM(ph.quantity), 0) as total_quantity,
               COALESCE(SUM(ph.total_price), 0) as total_revenue
        FROM products p 
        LEFT JOIN purchase_history ph ON p.id = ph.product_id 
        GROUP BY p.id, p.name, p.category
        ORDER BY total_sales DESC 
        LIMIT 5
    ");
    $top_products = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Obtener tipos de mascotas
    $stmt = $conn->query("SELECT DISTINCT type FROM pets ORDER BY type");
    $pet_types = $stmt->fetchAll(PDO::FETCH_COLUMN);

    // Obtener tallas de mascotas
    $stmt = $conn->query("SELECT DISTINCT size FROM pets ORDER BY size");
    $pet_sizes = $stmt->fetchAll(PDO::FETCH_COLUMN);

} catch (PDOException $e) {
    error_log("Error al obtener estadísticas: " . $e->getMessage());
    $total_products = 0;
    $products_by_category = [];
    $low_stock = 0;
    $top_products = [];
    $pet_types = [];
    $pet_sizes = [];
}
?>
<!DOCTYPE html>
<html lang="es">
  <head>
    <title>Dashboard - Waggy</title>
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
    <!-- Leaflet CSS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <style>
        #userMap {
            height: 400px;
            width: 100%;
            border-radius: 8px;
            margin-top: 1rem;
        }
        .location-card {
            height: 100%;
        }
        .location-card .card-body {
            padding: 0;
        }
        .location-info {
            padding: 1rem;
            background: #f8f9fa;
            border-radius: 8px;
            margin-bottom: 1rem;
        }
        .location-stats {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0.5rem;
        }
        .location-stats span {
            font-size: 0.9rem;
            color: #666;
        }
        /* Estilos para la tabla de distribución de mascotas */
        .pets-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            margin-top: 1rem;
            background: #fff;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        }

        .pets-table th {
            background: #f8f9fa;
            color: #495057;
            font-weight: 600;
            padding: 1rem;
            text-align: left;
            border-bottom: 2px solid #e9ecef;
            font-size: 0.9rem;
        }

        .pets-table td {
            padding: 1rem;
            border-bottom: 1px solid #e9ecef;
            color: #495057;
            font-size: 0.9rem;
        }

        .pets-table tr:last-child td {
            border-bottom: none;
        }

        .pets-table tr:hover {
            background-color: #f8f9fa;
        }

        .pets-table .pet-name {
            font-weight: 500;
            color: #2c3e50;
        }

        .pets-table .pet-type {
            color: #6c757d;
        }

        .pets-table .pet-owner {
            color: #2c3e50;
        }

        .pets-table .pet-status {
            padding: 0.5rem 0.75rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 500;
        }

        .pets-table .status-active {
            background-color: #e8f5e9;
            color: #2e7d32;
        }

        .pets-table .status-inactive {
            background-color: #ffebee;
            color: #c62828;
        }

        .pets-table .pet-actions {
            display: flex;
            gap: 0.5rem;
        }

        .pets-table .btn-action {
            padding: 0.5rem;
            border-radius: 6px;
            border: none;
            background: transparent;
            color: #6c757d;
            transition: all 0.2s ease;
            cursor: pointer;
        }

        .pets-table .btn-action:hover {
            background: #f8f9fa;
            color: #2c3e50;
        }

        .pets-table .btn-action i {
            font-size: 1.1rem;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .pets-table {
                display: block;
                overflow-x: auto;
                white-space: nowrap;
            }
            
            .pets-table th,
            .pets-table td {
                padding: 0.75rem;
                font-size: 0.85rem;
            }
            
            .pets-table .pet-actions {
                flex-direction: column;
            }
            
            .pets-table .btn-action {
                padding: 0.4rem;
            }
        }

        /* Estilos para el contenedor de la tabla */
        .pets-table-container {
            background: #fff;
            border-radius: 10px;
            padding: 1.5rem;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            margin-top: 1.5rem;
        }

        .pets-table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }

        .pets-table-title {
            font-size: 1.1rem;
            font-weight: 600;
            color: #2c3e50;
            margin: 0;
        }

        .pets-table-actions {
            display: flex;
            gap: 0.5rem;
        }

        .btn-add-pet {
            padding: 0.5rem 1rem;
            background: #4CAF50;
            color: white;
            border: none;
            border-radius: 6px;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            transition: all 0.2s ease;
        }

        .btn-add-pet:hover {
            background: #43A047;
            transform: translateY(-1px);
        }

        .btn-add-pet i {
            font-size: 1.1rem;
        }

        /* Estilos para el modal de agregar mascota */
        .modal-content {
            border-radius: 10px;
            border: none;
        }

        .modal-header {
            background: #f8f9fa;
            border-bottom: 1px solid #e9ecef;
            padding: 1.25rem;
        }

        .modal-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: #2c3e50;
            margin: 0;
        }

        .modal-body {
            padding: 1.5rem;
        }

        .form-group {
            margin-bottom: 1.25rem;
        }

        .form-label {
            font-weight: 500;
            color: #495057;
            margin-bottom: 0.5rem;
        }

        .form-control {
            border: 1px solid #ced4da;
            border-radius: 6px;
            padding: 0.75rem;
            font-size: 0.95rem;
            transition: all 0.2s ease;
        }

        .form-control:focus {
            border-color: #80bdff;
            box-shadow: 0 0 0 0.2rem rgba(0,123,255,0.25);
        }

        .modal-footer {
            border-top: 1px solid #e9ecef;
            padding: 1.25rem;
        }

        .btn-secondary {
            background: #6c757d;
            color: white;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 6px;
            font-weight: 500;
            transition: all 0.2s ease;
        }

        .btn-secondary:hover {
            background: #5a6268;
        }

        .btn-primary {
            background: #007bff;
            color: white;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 6px;
            font-weight: 500;
            transition: all 0.2s ease;
        }

        .btn-primary:hover {
            background: #0056b3;
        }

        /* Estilos para la gráfica de distribución de mascotas */
        .chart-container {
            background: #fff;
            border-radius: 10px;
            padding: 1.5rem;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            height: 100%;
        }

        .chart-wrapper {
            position: relative;
            height: 300px;
            margin-top: 1rem;
        }

        .chart-title {
            font-size: 1.1rem;
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 1rem;
        }

        .chart-filters {
            display: flex;
            gap: 1rem;
            margin-bottom: 1rem;
            flex-wrap: wrap;
        }

        .chart-filter {
            min-width: 150px;
        }

        .chart-filter select {
            width: 100%;
            padding: 0.5rem;
            border: 1px solid #ced4da;
            border-radius: 6px;
            font-size: 0.9rem;
            color: #495057;
            background-color: #fff;
            transition: all 0.2s ease;
        }

        .chart-filter select:focus {
            border-color: #80bdff;
            box-shadow: 0 0 0 0.2rem rgba(0,123,255,0.25);
            outline: none;
        }

        /* Eliminar estilos de la tabla de mascotas que ya no se usarán */
        .pets-table-container,
        .pets-table,
        .pets-table-header,
        .pets-table-title,
        .pets-table-actions,
        .btn-add-pet,
        .pet-name,
        .pet-type,
        .pet-owner,
        .pet-status,
        .status-active,
        .status-inactive,
        .pet-actions,
        .btn-action {
            display: none;
        }
    </style>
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
                            <a class="nav-link active" href="index.php">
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
                            <a class="nav-link" href="veterinarios.php">
                                <iconify-icon icon="mdi:doctor"></iconify-icon>
                                Veterinarios
                            </a>
                        </li>
                        <li hiiden class="nav-item">
                            <a class="nav-link" href="proveedor.php">
                                <iconify-icon icon="mdi:doctor"></iconify-icon>
                                Proveedores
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
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>Dashboard</h2>
                </div>
                
                <!-- Tarjetas de estadísticas -->
                <div class="row mb-4">
                    <div class="col-md-4">
                        <div class="card stat-card">
                            <div class="card-body">
                                <h5 class="card-title">Total de Productos</h5>
                                <div class="stat-number"><?php echo $total_products; ?></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card stat-card">
                            <div class="card-body">
                                <h5 class="card-title">Productos con Bajo Stock</h5>
                                <div class="stat-number"><?php echo $low_stock; ?></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card stat-card">
                            <div class="card-body">
                                <h5 class="card-title">Categorías de Productos</h5>
                                <div class="stat-number"><?php echo count($products_by_category); ?></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Gráficas y tablas -->
                <div class="row">
                    <!-- Gráfica de ventas por período -->
                    <div class="col-md-6 mb-4">
                        <div class="chart-container">
                            <h3 class="card-title mb-4">Ventas por Período</h3>
                            <div class="chart-wrapper">
                                <canvas id="salesChart"></canvas>
                            </div>
                        </div>
                    </div>

                    <!-- Gráfica de tamaños de mascotas -->
                    <div class="col-md-6 mb-4">
                        <div class="chart-container">
                            <h3 class="chart-title">Distribución de Mascotas</h3>
                            <div class="chart-filters">
                                <div class="chart-filter">
                                    <select id="petTypeFilter" class="form-select">
                                        <option value="all">Todos los tipos</option>
                                        <?php foreach ($pet_types as $type): ?>
                                            <option value="<?php echo htmlspecialchars($type); ?>">
                                                <?php echo htmlspecialchars(ucfirst($type)); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="chart-filter">
                                    <select id="petSizeFilter" class="form-select">
                                        <option value="all">Todos los tamaños</option>
                                        <?php foreach ($pet_sizes as $size): ?>
                                            <option value="<?php echo htmlspecialchars($size); ?>">
                                                <?php echo htmlspecialchars(ucfirst($size)); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="chart-wrapper">
                                <canvas id="petDistributionChart"></canvas>
                            </div>
                        </div>
                    </div>

                    <!-- Gráfica de Geolocalización -->
                    <div class="col-md-6 mb-4">
                        <div class="card location-card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="card-title mb-0">Distribución de Usuarios por Ubicación</h5>
                                <div class="btn-group">
                                    <button class="btn btn-sm btn-outline-secondary" onclick="exportMapData('pdf')">
                                        <i class="fas fa-file-pdf"></i> PDF
                                    </button>
                                    <button class="btn btn-sm btn-outline-secondary" onclick="exportMapData('excel')">
                                        <i class="fas fa-file-excel"></i> Excel
                                    </button>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="location-info mb-3">
                                    <div class="location-stats">
                                        <span>Total de ubicaciones: <strong id="totalLocations">0</strong></span>
                                        <span>Usuarios activos: <strong id="totalUsers">0</strong></span>
                                    </div>
                                </div>
                                <div id="userMap" style="height: 400px; border-radius: 8px;"></div>
                                <div class="mt-3">
                                    <div class="table-responsive">
                                        <table class="table table-sm table-hover">
                                            <thead>
                                                <tr>
                                                    <th>Ubicación</th>
                                                    <th>Usuarios</th>
                                                </tr>
                                            </thead>
                                            <tbody id="locationTableBody">
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tabla de productos más vendidos -->
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="card-title mb-0">Productos Más Vendidos</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Nombre</th>
                                                <th>Categoría</th>
                                                <th>Ventas Totales</th>
                                                <th>Cantidad Vendida</th>
                                                <th>Ingresos</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($top_products as $product): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($product['name']); ?></td>
                                                <td><?php echo htmlspecialchars($product['category']); ?></td>
                                                <td><?php echo $product['total_sales']; ?></td>
                                                <td><?php echo $product['total_quantity']; ?></td>
                                                <td>$<?php echo number_format($product['total_revenue'], 2); ?></td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Después del último div de contenido, antes del cierre de main -->
                <div hidden class="row mt-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="card-title mb-0">Distribución de Usuarios por Ubicación</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div id="userMap"></div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="table-responsive">
                                            <table class="table table-hover">
                                                <thead>
                                                    <tr>
                                                        <th>Dirección</th>
                                                        <th>Ciudad</th>
                                                        <th>País</th>
                                                        <th>Total Usuarios</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($user_locations as $location): ?>
                                                    <tr>
                                                        <td><?php echo htmlspecialchars($location['address']); ?></td>
                                                        <td><?php echo htmlspecialchars($location['city']); ?></td>
                                                        <td><?php echo htmlspecialchars($location['country']); ?></td>
                                                        <td><?php echo $location['total_users']; ?></td>
                                                    </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Sección de Gestión de Descuentos -->
                <div class="container mt-5">
                    <div class="row">
                        <div class="col-12">
                            <div class="card shadow-sm">
                                <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                                    <h5 class="mb-0">
                                        <iconify-icon icon="mdi:percent" class="me-2"></iconify-icon>
                                        Gestión de Descuentos
                                    </h5>
                                    <button type="button" class="btn btn-light btn-sm" data-bs-toggle="modal" data-bs-target="#createDiscountModal">
                                        <iconify-icon icon="mdi:plus" class="me-1"></iconify-icon>
                                        Nuevo Descuento
                                    </button>
                                </div>
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <table class="table table-hover">
                                            <thead>
                                                <tr>
                                                    <th>ID</th>
                                                    <th>Usuario</th>
                                                    <th>Código</th>
                                                    <th>Porcentaje</th>
                                                    <th>Estado</th>
                                                    <th>Fecha Creación</th>
                                                    <th>Fecha Uso</th>
                                                    <th>Acciones</th>
                                                </tr>
                                            </thead>
                                            <tbody id="discountsTable">
                                                <!-- Los descuentos se cargarán dinámicamente -->
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Modal para crear descuento -->
                <div class="modal fade" id="createDiscountModal" tabindex="-1">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">Crear Nuevo Descuento</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <form id="createDiscountForm">
                                    <div class="mb-3">
                                        <label for="user_email" class="form-label">Correo del Usuario</label>
                                        <input type="email" class="form-control" id="user_email" required>
                                    </div>
                                    <div class="mb-3">
                                        <label for="discount_percentage" class="form-label">Porcentaje de Descuento</label>
                                        <input type="number" class="form-control" id="discount_percentage" min="1" max="100" required>
                                    </div>
                                </form>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                                <button type="button" class="btn btn-primary" onclick="createDiscount()">Crear Descuento</button>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/dashboard.js"></script>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        let map = null;
        let markers = [];
        let currentController = null;
        let currentTimeout = null;
        let isMapInitialized = false;
        let markerGroup = null;
        let tileLayer = null;
        let retryCount = 0;
        const MAX_RETRIES = 3;

        function initUserMap() {
            return new Promise((resolve, reject) => {
                try {
                    // Limpiar el mapa existente si existe
                    if (map) {
                        map.remove();
                        map = null;
                    }
                    
                    // Limpiar marcadores existentes
                    if (markerGroup) {
                        markerGroup.clearLayers();
                        markerGroup = null;
                    }
                    markers = [];
                    
                    // Asegurarse de que el contenedor del mapa existe
                    const mapContainer = document.getElementById('userMap');
                    if (!mapContainer) {
                        throw new Error('El contenedor del mapa no existe');
                    }

                    // Inicializar nuevo mapa con zoom más cercano
                    map = L.map('userMap', {
                        zoomControl: true,
                        maxZoom: 18,
                        minZoom: 2,
                        dragging: true,
                        touchZoom: true,
                        scrollWheelZoom: true,
                        attributionControl: true,
                        preferCanvas: true, // Mejor rendimiento
                        updateWhenIdle: true, // Actualizar tiles solo cuando el mapa está quieto
                        updateWhenZooming: false // No actualizar durante el zoom
                    });

                    // Configurar el tile layer con opciones de retry
                    tileLayer = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                        attribution: '© OpenStreetMap contributors',
                        maxZoom: 18,
                        subdomains: 'abc',
                        tileSize: 256,
                        zoomOffset: 0,
                        crossOrigin: true,
                        errorTileUrl: 'https://tile.openstreetmap.org/0/0/0.png', // Tile de fallback
                        maxNativeZoom: 18,
                        updateWhenIdle: true,
                        updateWhenZooming: false,
                        keepBuffer: 2
                    }).addTo(map);

                    // Manejar errores de carga de tiles
                    tileLayer.on('tileerror', function(e) {
                        console.warn('Error al cargar tile:', e);
                        if (retryCount < MAX_RETRIES) {
                            retryCount++;
                            setTimeout(() => {
                                tileLayer.reload();
                            }, 1000 * retryCount);
                        }
                    });

                    // Crear grupo de marcadores
                    markerGroup = L.featureGroup().addTo(map);

                    // Establecer vista inicial
                    map.setView([0, 0], 2);

                    // Esperar a que el mapa esté listo
                    map.whenReady(() => {
                        isMapInitialized = true;
                        retryCount = 0;
                        resolve();
                    });

                } catch (error) {
                    console.error('Error al inicializar el mapa:', error);
                    reject(error);
                }
            });
        }

        async function updateMapData() {
            try {
                // Mostrar indicador de carga
                const mapContainer = document.getElementById('userMap');
                if (!mapContainer) {
                    throw new Error('El contenedor del mapa no existe');
                }

                mapContainer.innerHTML = '<div class="text-center p-5"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">Cargando...</span></div></div>';

                // Asegurarse de que el mapa está inicializado
                if (!isMapInitialized || !map) {
                    await initUserMap();
                }

                // Cancelar cualquier solicitud anterior
                if (currentController) {
                    currentController.abort();
                    currentController = null;
                }
                if (currentTimeout) {
                    clearTimeout(currentTimeout);
                    currentTimeout = null;
                }

                // Crear un nuevo controlador de aborto
                currentController = new AbortController();
                const signal = currentController.signal;

                // Establecer un timeout para la solicitud
                currentTimeout = setTimeout(() => {
                    if (currentController) {
                        currentController.abort();
                        showError('La solicitud ha excedido el tiempo de espera. Por favor, intente nuevamente.');
                    }
                }, 30000);

                const response = await fetch('get_location_data.php', { 
                    signal,
                    headers: {
                        'Cache-Control': 'no-cache',
                        'Pragma': 'no-cache'
                    }
                });

                if (currentTimeout) {
                    clearTimeout(currentTimeout);
                    currentTimeout = null;
                }

                if (!response.ok) {
                    if (response.status === 403) {
                        window.location.href = '../login.php';
                        throw new Error('No autorizado. Redirigiendo al login...');
                    }
                    throw new Error(`Error HTTP: ${response.status}`);
                }

                const data = await response.json();
                if (!data.success) {
                    throw new Error(data.message || 'Error al cargar los datos');
                }

                if (!isMapInitialized || !map || !markerGroup) {
                    throw new Error('El mapa no está disponible');
                }

                // Limpiar marcadores existentes
                markerGroup.clearLayers();
                markers = [];

                let totalUsers = 0;
                let bounds = L.latLngBounds([]);
                const locationTableBody = document.getElementById('locationTableBody');
                if (locationTableBody) {
                    locationTableBody.innerHTML = '';
                }

                // Procesar datos en lotes
                const batchSize = 50;
                const batches = [];
                for (let i = 0; i < data.data.length; i += batchSize) {
                    batches.push(data.data.slice(i, i + batchSize));
                }

                for (let i = 0; i < batches.length; i++) {
                    const batch = batches[i];
                    await new Promise(resolve => setTimeout(resolve, 100 * i));

                    for (const location of batch) {
                        if (signal.aborted || !isMapInitialized || !map || !markerGroup) {
                            throw new Error('Operación cancelada');
                        }

                        if (location.latitude && location.longitude) {
                            totalUsers += location.total_users;

                            // Crear marcador con círculo para mostrar densidad
                            const marker = L.marker([location.latitude, location.longitude], {
                                riseOnHover: true,
                                title: `${location.city}, ${location.country}`,
                                icon: L.divIcon({
                                    className: 'custom-marker',
                                    html: `<div class="marker-pin"></div><span class="marker-count">${location.total_users}</span>`,
                                    iconSize: [30, 42],
                                    iconAnchor: [15, 42]
                                })
                            }).bindPopup(`
                                <div class="text-center">
                                    <strong>${location.address}</strong><br>
                                    ${location.city}, ${location.country}<br>
                                    <span class="badge bg-primary">${location.total_users} usuarios</span>
                                    <br>
                                    <small class="text-muted">Última actualización: ${new Date(location.last_update).toLocaleString()}</small>
                                </div>
                            `);

                            // Agregar círculo para mostrar densidad
                            const radius = Math.min(50, Math.max(10, location.total_users * 5));
                            const circle = L.circle([location.latitude, location.longitude], {
                                color: '#FF6B6B',
                                fillColor: '#FF6B6B',
                                fillOpacity: 0.3,
                                radius: radius * 1000,
                                weight: 1
                            });

                            // Agregar al grupo de marcadores
                            const group = L.featureGroup([marker, circle]).addTo(markerGroup);
                            markers.push(group);
                            bounds.extend([location.latitude, location.longitude]);

                            // Agregar fila a la tabla
                            if (locationTableBody) {
                                const row = document.createElement('tr');
                                row.innerHTML = `
                                    <td>
                                        <strong>${location.city}, ${location.country}</strong><br>
                                        <small class="text-muted">${location.address}</small>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-primary">${location.total_users}</span>
                                    </td>
                                `;
                                locationTableBody.appendChild(row);
                            }
                        }
                    }
                }

                // Ajustar el zoom para mostrar todos los marcadores
                if (data.data.length > 0) {
                    map.fitBounds(bounds, { 
                        padding: [50, 50],
                        maxZoom: 15,
                        animate: true
                    });
                }

                // Actualizar estadísticas
                const totalLocationsElement = document.getElementById('totalLocations');
                const totalUsersElement = document.getElementById('totalUsers');
                if (totalLocationsElement) totalLocationsElement.textContent = data.data.length;
                if (totalUsersElement) totalUsersElement.textContent = totalUsers;

                // Actualizar cada 30 segundos si la página está visible
                if (document.visibilityState === 'visible') {
                    setTimeout(updateMapData, 30000);
                }

            } catch (error) {
                if (error.name === 'AbortError') {
                    console.log('Operación cancelada por el usuario');
                    return;
                }
                console.error('Error:', error);
                showError(error.message);
            }
        }

        // Función para limpiar recursos
        function cleanup() {
            isMapInitialized = false;
            
            if (currentController) {
                currentController.abort();
                currentController = null;
            }
            if (currentTimeout) {
                clearTimeout(currentTimeout);
                currentTimeout = null;
            }
            if (markerGroup) {
                markerGroup.clearLayers();
                markerGroup = null;
            }
            if (tileLayer) {
                tileLayer.remove();
                tileLayer = null;
            }
            if (map) {
                try {
                    map.remove();
                } catch (error) {
                    console.error('Error al remover el mapa:', error);
                }
                map = null;
            }
            markers = [];
            retryCount = 0;
        }

        // Inicializar el mapa cuando el documento esté listo
        document.addEventListener('DOMContentLoaded', async function() {
            try {
                await initUserMap();
                
                // Actualizar el mapa cada 5 minutos si la página está visible
                setInterval(() => {
                    if (document.visibilityState === 'visible') {
                        updateMapData();
                    }
                }, 300000);
            } catch (error) {
                console.error('Error al inicializar el mapa:', error);
                showError('Error al inicializar el mapa. Por favor, recargue la página.');
            }
        });

        // Agregar event listeners
        window.addEventListener('beforeunload', cleanup);
        window.addEventListener('unload', cleanup);
        document.addEventListener('visibilitychange', async () => {
            if (document.hidden) {
                cleanup();
            } else {
                try {
                    await initUserMap();
                } catch (error) {
                    console.error('Error al reinicializar el mapa:', error);
                }
            }
        });

        // Manejar errores de red
        window.addEventListener('online', async () => {
            if (document.visibilityState === 'visible') {
                try {
                    await initUserMap();
                } catch (error) {
                    console.error('Error al reinicializar el mapa después de recuperar la conexión:', error);
                }
            }
        });

        // Función para exportar datos del mapa
        function exportMapData(format) {
            fetch('get_location_data.php')
                .then(response => response.json())
                .then(response => {
                    if (!response.success) {
                        throw new Error(response.message || 'Error al cargar los datos');
                    }
                    
                    const data = response.data;
                    if (format === 'pdf') {
                        // Implementar exportación a PDF
                        alert('Exportación a PDF en desarrollo');
                    } else if (format === 'excel') {
                        // Implementar exportación a Excel
                        alert('Exportación a Excel en desarrollo');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error al exportar los datos: ' + error.message);
                });
        }

        // Inicializar gráficas
        let salesChart = null;
        let petDistributionChart = null;

        function initCharts() {
            // Inicializar gráfica de ventas
            const salesCtx = document.getElementById('salesChart').getContext('2d');
            salesChart = new Chart(salesCtx, {
                type: 'line',
                data: {
                    labels: ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun'],
                    datasets: [{
                        label: 'Ventas',
                        data: [12, 19, 3, 5, 2, 3],
                        borderColor: '#FF6B6B',
                        tension: 0.4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false
                }
            });

            // Inicializar gráfica de distribución de mascotas
            const petDistributionCtx = document.getElementById('petDistributionChart').getContext('2d');
            petDistributionChart = new Chart(petDistributionCtx, {
                type: 'pie',
                data: {
                    labels: ['Perros', 'Gatos', 'Otros'],
                    datasets: [{
                        data: [60, 30, 10],
                        backgroundColor: [
                            'rgba(255, 107, 107, 0.8)',
                            'rgba(78, 205, 196, 0.8)',
                            'rgba(255, 165, 0, 0.8)'
                        ]
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false
                }
            });
        }

        // Función para actualizar opciones de las gráficas
        function updateChartOptions() {
            const charts = [salesChart, petDistributionChart].filter(chart => chart !== null);
            charts.forEach(chart => {
                if (chart) {
                    chart.options.responsive = true;
                    chart.options.maintainAspectRatio = false;
                    chart.update();
                }
            });
        }

        // Inicializar todo cuando el documento esté listo
        document.addEventListener('DOMContentLoaded', function() {
            initCharts();
            initUserMap();
            
            // Actualizar el mapa cada 5 minutos
            setInterval(() => {
                if (document.visibilityState === 'visible') {
                    updateMapData();
                }
            }, 300000);
            
            // Actualizar opciones de las gráficas cuando cambie el tamaño de la ventana
            window.addEventListener('resize', updateChartOptions);
        });

        // Agregar estilos para los marcadores personalizados
        const style = document.createElement('style');
        style.textContent = `
            .custom-marker {
                position: relative;
            }
            .marker-pin {
                width: 30px;
                height: 30px;
                border-radius: 50% 50% 50% 0;
                background: #FF6B6B;
                position: absolute;
                transform: rotate(-45deg);
                left: 50%;
                top: 50%;
                margin: -15px 0 0 -15px;
                box-shadow: 0 2px 4px rgba(0,0,0,0.3);
            }
            .marker-count {
                position: absolute;
                width: 100%;
                text-align: center;
                color: white;
                font-weight: bold;
                font-size: 12px;
                top: 50%;
                left: 50%;
                transform: translate(-50%, -50%);
            }
        `;
        document.head.appendChild(style);

        // Función para cargar descuentos
        async function loadDiscounts() {
            try {
                const response = await fetch('get_discounts.php');
                const data = await response.json();
                
                if (!data.success) {
                    throw new Error(data.message);
                }

                const tbody = document.getElementById('discountsTable');
                tbody.innerHTML = '';

                data.discounts.forEach(discount => {
                    const tr = document.createElement('tr');
                    tr.innerHTML = `
                        <td>${discount.id}</td>
                        <td>${discount.user_name}</td>
                        <td>${discount.code}</td>
                        <td>${discount.percentage}%</td>
                        <td>
                            <span class="badge ${discount.is_used ? 'bg-danger' : 'bg-success'}">
                                ${discount.is_used ? 'Usado' : 'Disponible'}
                            </span>
                        </td>
                        <td>${new Date(discount.created_at).toLocaleDateString()}</td>
                        <td>${discount.used_at ? new Date(discount.used_at).toLocaleDateString() : '-'}</td>
                        <td>
                            <button class="btn btn-sm btn-danger" onclick="deleteDiscount(${discount.id})">
                                <iconify-icon icon="mdi:delete"></iconify-icon>
                            </button>
                        </td>
                    `;
                    tbody.appendChild(tr);
                });
            } catch (error) {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: error.message
                });
            }
        }

        // Función para crear descuento
        async function createDiscount() {
            const email = document.getElementById('user_email').value;
            const percentage = document.getElementById('discount_percentage').value;

            try {
                const response = await fetch('create_discount.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({ email, percentage })
                });

                const data = await response.json();

                if (data.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Éxito',
                        text: 'Descuento creado correctamente'
                    }).then(() => {
                        $('#createDiscountModal').modal('hide');
                        loadDiscounts();
                    });
                } else {
                    throw new Error(data.message);
                }
            } catch (error) {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: error.message
                });
            }
        }

        // Función para eliminar descuento
        async function deleteDiscount(id) {
            try {
                const result = await Swal.fire({
                    icon: 'warning',
                    title: '¿Estás seguro?',
                    text: 'Esta acción no se puede deshacer',
                    showCancelButton: true,
                    confirmButtonText: 'Sí, eliminar',
                    cancelButtonText: 'Cancelar'
                });

                if (result.isConfirmed) {
                    const response = await fetch('delete_discount.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify({ id })
                    });

                    const data = await response.json();

                    if (data.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Éxito',
                            text: 'Descuento eliminado correctamente'
                        }).then(() => {
                            loadDiscounts();
                        });
                    } else {
                        throw new Error(data.message);
                    }
                }
            } catch (error) {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: error.message
                });
            }
        }

        // Cargar descuentos al iniciar
        document.addEventListener('DOMContentLoaded', () => {
            loadDiscounts();
        });
    </script>
  </body>
</html>
