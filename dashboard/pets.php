<?php
session_start();
require_once '../config/database.php';

// Verificar si el usuario está logueado y es administrador
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 1) {
    header('Location: ../login.php');
    exit;
}

// Obtener la lista de mascotas con información del dueño
try {
    $stmt = $conn->query("
        SELECT 
            p.*,
            u.fullname as owner_name,
            u.email as owner_email,
            u.phone as owner_phone,
            u.address as owner_address
        FROM pets p
        LEFT JOIN users u ON p.user_id = u.id
        ORDER BY p.created_at DESC
    ");
    $pets = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error al obtener mascotas: " . $e->getMessage());
    $pets = [];
}

// Obtener estadísticas de mascotas
try {
    // Total de mascotas
    $stmt = $conn->query("SELECT COUNT(*) as total FROM pets");
    $total_pets = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

    // Mascotas por tipo
    $stmt = $conn->query("
        SELECT type, COUNT(*) as count 
        FROM pets 
        GROUP BY type
    ");
    $pets_by_type = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Mascotas por raza
    $stmt = $conn->query("
        SELECT breed, COUNT(*) as count 
        FROM pets 
        GROUP BY breed
        ORDER BY count DESC
        LIMIT 5
    ");
    $top_breeds = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log("Error al obtener estadísticas: " . $e->getMessage());
    $total_pets = 0;
    $pets_by_type = [];
    $top_breeds = [];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <title>Gestión de Mascotas - Waggy</title>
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
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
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
        
        .card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 0 15px rgba(0,0,0,0.1);
            transition: transform 0.3s ease;
        }
        
        .card:hover {
            transform: translateY(-5px);
        }
        
        .pet-image {
            width: 100px;
            height: 100px;
            object-fit: cover;
            border-radius: 50%;
            border: 3px solid var(--primary-color);
        }
        
        .pet-type-badge {
            background-color: var(--secondary-color);
            color: white;
            padding: 0.3rem 0.8rem;
            border-radius: 15px;
            font-size: 0.8rem;
        }
        
        .pet-breed-badge {
            background-color: var(--primary-color);
            color: white;
            padding: 0.3rem 0.8rem;
            border-radius: 15px;
            font-size: 0.8rem;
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
                                <iconify-icon icon="mdi:chat"></iconify-icon>
                                Chat
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="pets.php">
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
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Gestión de Mascotas</h1>
                </div>

                <!-- Estadísticas -->
                <div class="row mb-4">
                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="card-title">Total de Mascotas</h5>
                                <h2><?php echo $total_pets; ?></h2>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="card-title">Distribución por Tipo</h5>
                                <canvas id="petsTypeChart"></canvas>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="card-title">Razas más Populares</h5>
                                <canvas id="topBreedsChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tabla de mascotas -->
                <div class="card">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th>Imagen</th>
                                        <th>Nombre</th>
                                        <th>Tipo</th>
                                        <th>Raza</th>
                                        <th>Edad</th>
                                        <th>Dueño</th>
                                        <th>Contacto</th>
                                        <th>Estado</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($pets as $pet): ?>
                                        <tr>
                                            <td>
                                                <img src="<?php echo $pet['image'] ?? '../images/default-pet.jpg'; ?>" 
                                                     alt="<?php echo htmlspecialchars($pet['name']); ?>" 
                                                     class="pet-image">
                                            </td>
                                            <td><?php echo htmlspecialchars($pet['name']); ?></td>
                                            <td>
                                                <span class="pet-type-badge">
                                                    <?php echo htmlspecialchars($pet['type']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="pet-breed-badge">
                                                    <?php echo htmlspecialchars($pet['breed']); ?>
                                                </span>
                                            </td>
                                            <td><?php echo $pet['age']; ?> años</td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($pet['owner_name']); ?></strong><br>
                                                <small><?php echo htmlspecialchars($pet['owner_email']); ?></small>
                                            </td>
                                            <td>
                                                <?php echo htmlspecialchars($pet['owner_phone'] ?? 'No especificado'); ?><br>
                                                <small><?php echo htmlspecialchars($pet['owner_address'] ?? 'No especificada'); ?></small>
                                            </td>
                                            <td>
                                                <span class="badge bg-<?php echo $pet['status'] ? 'success' : 'danger'; ?>">
                                                    <?php echo $pet['status'] ? 'Activo' : 'Inactivo'; ?>
                                                </span>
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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Variables para los gráficos
        let petsTypeChart = null;
        let topBreedsChart = null;

        // Función para inicializar los gráficos
        function initializeCharts() {
            // Gráfico de tipos de mascotas
            const typeCtx = document.getElementById('petsTypeChart').getContext('2d');
            petsTypeChart = new Chart(typeCtx, {
                type: 'doughnut',
                data: {
                    labels: <?php echo json_encode(array_column($pets_by_type, 'type')); ?>,
                    datasets: [{
                        data: <?php echo json_encode(array_column($pets_by_type, 'count')); ?>,
                        backgroundColor: [
                            '#FF6B6B',
                            '#4ECDC4',
                            '#45B7AF',
                            '#FF5252'
                        ]
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: {
                            position: 'bottom'
                        }
                    }
                }
            });

            // Gráfico de razas más populares
            const breedsCtx = document.getElementById('topBreedsChart').getContext('2d');
            topBreedsChart = new Chart(breedsCtx, {
                type: 'bar',
                data: {
                    labels: <?php echo json_encode(array_column($top_breeds, 'breed')); ?>,
                    datasets: [{
                        label: 'Cantidad',
                        data: <?php echo json_encode(array_column($top_breeds, 'count')); ?>,
                        backgroundColor: '#FF6B6B'
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: {
                            display: false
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
        }

        // Inicializar gráficos al cargar la página
        document.addEventListener('DOMContentLoaded', initializeCharts);

        // Limpiar gráficos al cerrar la página
        window.addEventListener('beforeunload', () => {
            if (petsTypeChart) {
                petsTypeChart.destroy();
            }
            if (topBreedsChart) {
                topBreedsChart.destroy();
            }
        });
    </script>
</body>
</html> 