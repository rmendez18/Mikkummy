<?php
session_start();
require_once '../config/database.php';

// Verificar si el usuario está logueado y es administrador
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 1) {
    header('Location: ../login.php');
    exit;
}

// Obtener la lista de pedidos con información detallada
try {
    // Consulta principal para obtener órdenes con información de items
    $stmt = $conn->prepare("
        SELECT o.*, 
               u.name as user_name, 
               u.email as user_email,
               u.city,
               u.country,
               GROUP_CONCAT(
                   CONCAT(
                       p.name, ' (', oi.quantity, ' x $', oi.unit_price, ')'
                   ) SEPARATOR '|'
               ) as items_details,
               COUNT(oi.id) as total_items,
               SUM(oi.quantity) as total_quantity,
               SUM(oi.quantity * oi.unit_price) as subtotal
        FROM orders o 
        JOIN users u ON o.user_id = u.id 
        LEFT JOIN order_items oi ON o.id = oi.order_id
        LEFT JOIN products p ON oi.product_id = p.id
        GROUP BY o.id
        ORDER BY o.created_at DESC
    ");
    $stmt->execute();
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Estadísticas por usuario
    $stmt = $conn->prepare("
        SELECT u.name, COUNT(o.id) as total_orders
        FROM users u
        LEFT JOIN orders o ON u.id = o.user_id
        GROUP BY u.id
        ORDER BY total_orders DESC
        LIMIT 10
    ");
    $stmt->execute();
    $userStats = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Estadísticas por producto
    $stmt = $conn->prepare("
        SELECT p.name, SUM(oi.quantity) as total_sold
        FROM products p
        JOIN order_items oi ON p.id = oi.product_id
        GROUP BY p.id
        ORDER BY total_sold DESC
        LIMIT 10
    ");
    $stmt->execute();
    $productStats = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Estadísticas por ubicación
    $stmt = $conn->prepare("
        SELECT u.city, COUNT(o.id) as total_orders
        FROM users u
        JOIN orders o ON u.id = o.user_id
        WHERE u.city IS NOT NULL
        GROUP BY u.city
        ORDER BY total_orders DESC
        LIMIT 10
    ");
    $stmt->execute();
    $locationStats = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Estadísticas por país
    $stmt = $conn->prepare("
        SELECT u.country, COUNT(o.id) as total_orders
        FROM users u
        JOIN orders o ON u.id = o.user_id
        WHERE u.country IS NOT NULL
        GROUP BY u.country
        ORDER BY total_orders DESC
        LIMIT 10
    ");
    $stmt->execute();
    $countryStats = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Estadísticas por estado de orden
    $stmt = $conn->prepare("
        SELECT status, COUNT(*) as total
        FROM orders
        GROUP BY status
    ");
    $stmt->execute();
    $statusStats = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log("Error al obtener pedidos: " . $e->getMessage());
    $orders = [];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <title>Gestión de Pedidos - Waggy</title>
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
        
        .table th {
            background-color: var(--dark-color);
            color: white;
        }
        
        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }
        
        .btn-primary:hover {
            background-color: #ff5252;
            border-color: #ff5252;
        }
        
        .status-badge {
            padding: 5px 10px;
            border-radius: 15px;
            font-size: 0.9em;
        }
        
        .status-pending {
            background-color: #ffc107;
            color: #000;
        }
        
        .status-processing {
            background-color: #17a2b8;
            color: white;
        }
        
        .status-shipped {
            background-color: #28a745;
            color: white;
        }
        
        .status-delivered {
            background-color: #6c757d;
            color: white;
        }
        
        .status-cancelled {
            background-color: #dc3545;
            color: white;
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
        
        .chart-container {
            position: relative;
            margin: auto;
            height: 300px;
            margin-bottom: 2rem;
        }
        
        .stats-card {
            background: white;
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 0 15px rgba(0,0,0,0.1);
        }
        
        .stats-card h5 {
            color: var(--dark-color);
            margin-bottom: 1rem;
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
                            <a class="nav-link active" href="orders.php">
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
                <h2 class="mb-4">Gestión de Pedidos</h2>

                <!-- Gráficas -->
                <div class="row mb-4">
                    <div class="col-md-6">
                        <div class="stats-card">
                            <h5>Órdenes por Usuario</h5>
                            <div class="chart-container">
                                <canvas id="userChart"></canvas>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="stats-card">
                            <h5>Productos más Vendidos</h5>
                            <div class="chart-container">
                                <canvas id="productChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row mb-4">
                    <div class="col-md-6">
                        <div class="stats-card">
                            <h5>Órdenes por Ubicación</h5>
                            <div class="chart-container">
                                <canvas id="locationChart"></canvas>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="stats-card">
                            <h5>Órdenes por País</h5>
                            <div class="chart-container">
                                <canvas id="countryChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row mb-4">
                    <div class="col-md-6">
                        <div class="stats-card">
                            <h5>Estado de las Órdenes</h5>
                            <div class="chart-container">
                                <canvas id="statusChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tabla de pedidos -->
                <div class="card">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Cliente</th>
                                        <th>Ubicación</th>
                                        <th>Productos</th>
                                        <th>Total Items</th>
                                        <th>Subtotal</th>
                                        <th>Estado</th>
                                        <th>Fecha</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($orders as $order): ?>
                                    <tr>
                                        <td><?php echo $order['id']; ?></td>
                                        <td>
                                            <?php echo htmlspecialchars($order['user_name']); ?><br>
                                            <small class="text-muted"><?php echo htmlspecialchars($order['user_email']); ?></small>
                                        </td>
                                        <td>
                                            <?php echo htmlspecialchars($order['city']); ?><br>
                                            <small class="text-muted"><?php echo htmlspecialchars($order['country']); ?></small>
                                        </td>
                                        <td>
                                            <?php 
                                            if ($order['items_details']) {
                                                $items = explode('|', $order['items_details']);
                                                foreach ($items as $item) {
                                                    echo htmlspecialchars($item) . '<br>';
                                                }
                                            } else {
                                                echo 'Sin productos';
                                            }
                                            ?>
                                        </td>
                                        <td>
                                            <?php echo $order['total_items']; ?> items<br>
                                            <small class="text-muted"><?php echo $order['total_quantity']; ?> unidades</small>
                                        </td>
                                        <td>
                                            $<?php echo number_format($order['subtotal'], 2); ?><br>
                                            <small class="text-muted">Total: $<?php echo number_format($order['total_amount'], 2); ?></small>
                                        </td>
                                        <td>
                                            <span class="status-badge status-<?php echo $order['status']; ?>">
                                                <?php
                                                $status_labels = [
                                                    'pending' => 'Pendiente',
                                                    'processing' => 'Procesando',
                                                    'shipped' => 'Enviado',
                                                    'delivered' => 'Entregado',
                                                    'cancelled' => 'Cancelado'
                                                ];
                                                echo $status_labels[$order['status']];
                                                ?>
                                            </span>
                                        </td>
                                        <td><?php echo date('d/m/Y H:i', strtotime($order['created_at'])); ?></td>
                                        <td>
                                            <button class="btn btn-sm btn-primary" onclick="viewOrderDetails(<?php echo $order['id']; ?>)">
                                                <iconify-icon icon="mdi:eye"></iconify-icon>
                                            </button>
                                            <button class="btn btn-sm btn-success" onclick="updateOrderStatus(<?php echo $order['id']; ?>)">
                                                <iconify-icon icon="mdi:update"></iconify-icon>
                                            </button>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Modal para ver detalles del pedido -->
    <div class="modal fade" id="orderDetailsModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Detalles del Pedido</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div id="orderDetails"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal para actualizar estado -->
    <div class="modal fade" id="updateStatusModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Actualizar Estado del Pedido</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="updateStatusForm">
                        <input type="hidden" id="orderId">
                        <div class="mb-3">
                            <label for="status" class="form-label">Estado</label>
                            <select class="form-select" id="status" required>
                                <option value="pending">Pendiente</option>
                                <option value="processing">Procesando</option>
                                <option value="shipped">Enviado</option>
                                <option value="delivered">Entregado</option>
                                <option value="cancelled">Cancelado</option>
                            </select>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-primary" onclick="saveOrderStatus()">Guardar</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Variables globales
        let orderDetailsModal;
        let updateStatusModal;
        let currentOrderId = null;

        // Inicializar modales
        document.addEventListener('DOMContentLoaded', function() {
            orderDetailsModal = new bootstrap.Modal(document.getElementById('orderDetailsModal'));
            updateStatusModal = new bootstrap.Modal(document.getElementById('updateStatusModal'));
            
            // Toggle sidebar en móviles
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

        // Función para ver detalles del pedido
        function viewOrderDetails(id) {
            currentOrderId = id;
            
            // Obtener detalles del pedido
            fetch('get_order_details.php?id=' + id)
                .then(response => response.json())
                .then(data => {
                    const order = data.order;
                    const items = data.items;
                    
                    let html = `
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <h6>Información del Cliente</h6>
                                <p><strong>Nombre:</strong> ${order.user_name}</p>
                                <p><strong>Email:</strong> ${order.user_email}</p>
                                <p><strong>Ubicación:</strong> ${order.city}, ${order.country}</p>
                            </div>
                            <div class="col-md-6">
                                <h6>Información del Pedido</h6>
                                <p><strong>ID:</strong> ${order.id}</p>
                                <p><strong>Fecha:</strong> ${new Date(order.created_at).toLocaleString()}</p>
                                <p><strong>Estado:</strong> ${order.status}</p>
                                <p><strong>Método de Pago:</strong> ${order.payment_method || 'No especificado'}</p>
                            </div>
                        </div>
                        
                        <h6>Productos</h6>
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Producto</th>
                                    <th>Cantidad</th>
                                    <th>Precio Unitario</th>
                                    <th>Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                    `;
                    
                    items.forEach(item => {
                        html += `
                            <tr>
                                <td>${item.product_name}</td>
                                <td>${item.quantity}</td>
                                <td>$${parseFloat(item.unit_price).toFixed(2)}</td>
                                <td>$${(item.quantity * item.unit_price).toFixed(2)}</td>
                            </tr>
                        `;
                    });
                    
                    html += `
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="3" class="text-end"><strong>Subtotal:</strong></td>
                                    <td><strong>$${parseFloat(order.subtotal).toFixed(2)}</strong></td>
                                </tr>
                                <tr>
                                    <td colspan="3" class="text-end"><strong>Total:</strong></td>
                                    <td><strong>$${parseFloat(order.total_amount).toFixed(2)}</strong></td>
                                </tr>
                            </tfoot>
                        </table>
                    `;
                    
                    document.getElementById('orderDetails').innerHTML = html;
                    orderDetailsModal.show();
                })
                .catch(error => console.error('Error:', error));
        }

        // Función para actualizar estado del pedido
        function updateOrderStatus(id) {
            currentOrderId = id;
            document.getElementById('orderId').value = id;
            updateStatusModal.show();
        }

        // Función para guardar el nuevo estado
        function saveOrderStatus() {
            const status = document.getElementById('status').value;
            
            fetch('process_order.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=update_status&id=${currentOrderId}&status=${status}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    updateStatusModal.hide();
                    location.reload();
                } else {
                    alert(data.message || 'Error al actualizar el estado');
                }
            })
            .catch(error => console.error('Error:', error));
        }

        // Datos para las gráficas
        const userData = <?php echo json_encode($userStats); ?>;
        const productData = <?php echo json_encode($productStats); ?>;
        const locationData = <?php echo json_encode($locationStats); ?>;
        const countryData = <?php echo json_encode($countryStats); ?>;
        const statusData = <?php echo json_encode($statusStats); ?>;

        // Configuración común para las gráficas
        const chartConfig = {
            type: 'bar',
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                    }
                }
            }
        };

        // Gráfica de usuarios
        new Chart(document.getElementById('userChart'), {
            ...chartConfig,
            data: {
                labels: userData.map(item => item.name),
                datasets: [{
                    label: 'Total de Órdenes',
                    data: userData.map(item => item.total_orders),
                    backgroundColor: 'rgba(54, 162, 235, 0.5)',
                    borderColor: 'rgba(54, 162, 235, 1)',
                    borderWidth: 1
                }]
            }
        });

        // Gráfica de productos
        new Chart(document.getElementById('productChart'), {
            ...chartConfig,
            data: {
                labels: productData.map(item => item.name),
                datasets: [{
                    label: 'Unidades Vendidas',
                    data: productData.map(item => item.total_sold),
                    backgroundColor: 'rgba(75, 192, 192, 0.5)',
                    borderColor: 'rgba(75, 192, 192, 1)',
                    borderWidth: 1
                }]
            }
        });

        // Gráfica de ubicaciones
        new Chart(document.getElementById('locationChart'), {
            ...chartConfig,
            data: {
                labels: locationData.map(item => item.city),
                datasets: [{
                    label: 'Total de Órdenes',
                    data: locationData.map(item => item.total_orders),
                    backgroundColor: 'rgba(153, 102, 255, 0.5)',
                    borderColor: 'rgba(153, 102, 255, 1)',
                    borderWidth: 1
                }]
            }
        });

        // Gráfica de países
        new Chart(document.getElementById('countryChart'), {
            ...chartConfig,
            data: {
                labels: countryData.map(item => item.country),
                datasets: [{
                    label: 'Total de Órdenes',
                    data: countryData.map(item => item.total_orders),
                    backgroundColor: 'rgba(255, 159, 64, 0.5)',
                    borderColor: 'rgba(255, 159, 64, 1)',
                    borderWidth: 1
                }]
            }
        });

        // Gráfica de estados
        new Chart(document.getElementById('statusChart'), {
            type: 'pie',
            data: {
                labels: statusData.map(item => item.status),
                datasets: [{
                    data: statusData.map(item => item.total),
                    backgroundColor: [
                        'rgba(255, 206, 86, 0.5)',
                        'rgba(75, 192, 192, 0.5)',
                        'rgba(255, 99, 132, 0.5)',
                        'rgba(54, 162, 235, 0.5)',
                        'rgba(153, 102, 255, 0.5)'
                    ],
                    borderColor: [
                        'rgba(255, 206, 86, 1)',
                        'rgba(75, 192, 192, 1)',
                        'rgba(255, 99, 132, 1)',
                        'rgba(54, 162, 235, 1)',
                        'rgba(153, 102, 255, 1)'
                    ],
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                    }
                }
            }
        });
    </script>
</body>
</html> 