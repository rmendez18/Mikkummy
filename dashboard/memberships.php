<?php
session_start();
require_once '../config/database.php';

// Verificar si el usuario está autenticado
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Obtener todas las membresías
$stmt = $conn->query("SELECT * FROM memberships ORDER BY name");
$memberships = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <title>Gestión de Membresías - Waggy</title>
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
        
        .card-title {
            color: var(--dark-color);
            font-weight: 500;
        }
        
        .table th {
            background-color: var(--dark-color);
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

        /* Estilos mejorados para el modal de nueva membresía */
        .modal-lg {
            max-width: 800px;
        }

        .modal-content {
            border-radius: 15px;
            border: none;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
            max-height: 90vh;
            overflow-y: auto;
        }

        .modal-header {
            background-color: var(--dark-color);
            color: white;
            border-radius: 15px 15px 0 0;
            padding: 1.5rem;
            border-bottom: none;
            position: sticky;
            top: 0;
            z-index: 1;
        }

        .modal-body {
            padding: 2rem;
            max-height: calc(90vh - 140px);
            overflow-y: auto;
        }

        .modal-footer {
            padding: 1.5rem;
            border-top: 1px solid #eee;
            position: sticky;
            bottom: 0;
            background: white;
            z-index: 1;
        }

        .form-label {
            font-weight: 500;
            color: var(--dark-color);
            margin-bottom: 0.5rem;
            font-size: 0.95rem;
        }

        .form-control, .form-select {
            border-radius: 8px;
            border: 1px solid #ddd;
            padding: 0.75rem 1rem;
            transition: all 0.3s ease;
            font-size: 0.95rem;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(255, 107, 107, 0.25);
        }

        .form-text {
            color: #666;
            font-size: 0.85rem;
            margin-top: 0.5rem;
        }

        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.3s ease;
            min-width: 120px;
        }

        .btn-secondary {
            background-color: #6c757d;
            border-color: #6c757d;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.3s ease;
            min-width: 120px;
        }

        /* Estilos para la tabla de membresías */
        .membership-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            overflow: hidden;
            height: 100%;
        }

        .membership-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }

        .membership-header {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 1.5rem;
            text-align: center;
        }

        .membership-body {
            padding: 1.5rem;
        }

        .membership-price {
            font-size: 2rem;
            font-weight: bold;
            color: var(--dark-color);
            margin: 1rem 0;
        }

        .membership-features {
            list-style: none;
            padding: 0;
            margin: 1.5rem 0;
        }

        .membership-features li {
            padding: 0.5rem 0;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .membership-features li i {
            color: var(--primary-color);
        }

        .membership-footer {
            padding: 1rem 1.5rem;
            border-top: 1px solid #eee;
            text-align: center;
        }

        /* Estilos responsivos mejorados */
        @media (max-width: 768px) {
            .modal-body {
                padding: 1rem;
            }

            .form-control, .form-select {
                padding: 0.5rem 0.75rem;
            }

            .btn-primary, .btn-secondary {
                padding: 0.5rem 1rem;
                width: 100%;
                margin-bottom: 0.5rem;
            }

            .membership-card {
                margin-bottom: 1rem;
            }
        }

        /* Estilos para el scrollbar del modal */
        .modal-body::-webkit-scrollbar {
            width: 8px;
        }

        .modal-body::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 4px;
        }

        .modal-body::-webkit-scrollbar-thumb {
            background: #888;
            border-radius: 4px;
        }

        .modal-body::-webkit-scrollbar-thumb:hover {
            background: #555;
        }

        /* Estilos para los botones de la tabla */
        .table .btn {
            padding: 0.5rem 1rem;
            border-radius: 6px;
            font-size: 0.875rem;
            transition: all 0.2s ease;
            margin: 0 0.25rem;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            min-width: 100px;
        }

        .table .btn i {
            font-size: 0.875rem;
        }

        .table .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }

        .table .btn-primary:hover {
            background-color: #ff5252;
            border-color: #ff5252;
            transform: translateY(-1px);
        }

        .table .btn-danger {
            background-color: #dc3545;
            border-color: #dc3545;
        }

        .table .btn-danger:hover {
            background-color: #c82333;
            border-color: #bd2130;
            transform: translateY(-1px);
        }

        .table .btn-group {
            display: flex;
            gap: 0.5rem;
        }

        /* Estilos para la tabla */
        .table {
            margin-bottom: 0;
        }

        .table th {
            background-color: var(--dark-color);
            color: white;
            font-weight: 500;
            padding: 1rem;
            vertical-align: middle;
        }

        .table td {
            padding: 1rem;
            vertical-align: middle;
        }

        .table tbody tr:hover {
            background-color: rgba(0,0,0,0.02);
        }

        /* Estilos responsivos para la tabla */
        @media (max-width: 768px) {
            .table .btn {
                padding: 0.4rem 0.75rem;
                font-size: 0.8rem;
                min-width: 90px;
            }

            .table .btn i {
                font-size: 0.8rem;
            }

            .table td, .table th {
                padding: 0.75rem;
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
                            <a class="nav-link active" href="products.php">
                                <iconify-icon icon="mdi:package-variant"></iconify-icon>
                                Productos
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="memberships.php">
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
                    <h2>Gestión de Membresías</h2>
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newMembershipModal">
                        <i class="fas fa-plus"></i> Nueva Membresía
                    </button>
                </div>

                <div class="card">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Nombre</th>
                                        <th>Descripción</th>
                                        <th>Precio</th>
                                        <th>Duración (días)</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($memberships as $membership): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($membership['id']); ?></td>
                                        <td><?php echo htmlspecialchars($membership['name']); ?></td>
                                        <td><?php echo htmlspecialchars($membership['description']); ?></td>
                                        <td>$<?php echo number_format($membership['price'], 2); ?></td>
                                        <td><?php echo htmlspecialchars($membership['duration_days']); ?></td>
                                        <td>
                                            <div class="btn-group">
                                                <button class="btn btn-primary edit-membership" 
                                                        data-id="<?php echo $membership['id']; ?>"
                                                        data-name="<?php echo htmlspecialchars($membership['name']); ?>"
                                                        data-description="<?php echo htmlspecialchars($membership['description']); ?>"
                                                        data-price="<?php echo $membership['price']; ?>"
                                                        data-duration="<?php echo $membership['duration_days']; ?>"
                                                        title="Editar membresía">
                                                    <i class="fas fa-edit"></i>
                                                    <span>Editar</span>
                                                </button>
                                                <button class="btn btn-danger delete-membership" 
                                                        data-id="<?php echo $membership['id']; ?>"
                                                        title="Eliminar membresía">
                                                    <i class="fas fa-trash"></i>
                                                    <span>Eliminar</span>
                                                </button>
                                            </div>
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

    <!-- Modal para nueva membresía -->
    <div class="modal fade" id="newMembershipModal" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-plus-circle me-2"></i>
                        Nueva Membresía
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="newMembershipForm">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-label">Nombre de la Membresía</label>
                                    <input type="text" class="form-control" name="name" required 
                                           placeholder="Ingresa un nombre descriptivo">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-label">Precio</label>
                                    <div class="input-group">
                                        <span class="input-group-text">$</span>
                                        <input type="number" class="form-control" name="price" required 
                                               placeholder="0.00" step="0.01" min="0">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="form-group mt-3">
                            <label class="form-label">Duración (días)</label>
                            <input type="number" class="form-control" name="duration" required 
                                   placeholder="Ingresa la duración en días" min="1">
                        </div>

                        <div class="form-group mt-3">
                            <label class="form-label">Descripción</label>
                            <textarea class="form-control" name="description" rows="3" required
                                      placeholder="Describe los beneficios de esta membresía..."></textarea>
                        </div>

                        <div class="form-group mt-3">
                            <label class="form-label">Características</label>
                            <div id="featuresList">
                                <div class="input-group mb-2">
                                    <input type="text" class="form-control" name="features[]" required
                                           placeholder="Agrega una característica">
                                    <button type="button" class="btn btn-outline-danger" onclick="removeFeature(this)">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </div>
                            <button type="button" class="btn btn-outline-primary btn-sm mt-2" onclick="addFeature()">
                                <i class="fas fa-plus"></i> Agregar Característica
                            </button>
                        </div>

                        <div class="form-group mt-3">
                            <label class="form-label">Estado</label>
                            <select class="form-select" name="status" required>
                                <option value="active">Activa</option>
                                <option value="inactive">Inactiva</option>
                            </select>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="fas fa-times me-2"></i>Cancelar
                    </button>
                    <button type="button" class="btn btn-primary" onclick="saveMembership()">
                        <i class="fas fa-save me-2"></i>Guardar Membresía
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const modal = document.getElementById('newMembershipModal');
            const form = document.getElementById('newMembershipForm');
            const saveButton = document.querySelector('.btn-primary');
            const modalTitle = document.querySelector('.modal-title');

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

            // Función para limpiar el formulario
            function clearForm() {
                form.reset();
                document.getElementById('membershipId').value = '';
                modalTitle.textContent = 'Nueva Membresía';
            }

            // Función para guardar membresía
            function saveMembership() {
                const name = document.querySelector('input[name="name"]').value;
                const description = document.querySelector('textarea[name="description"]').value;
                const price = document.querySelector('input[name="price"]').value;
                const duration = document.querySelector('input[name="duration"]').value;
                const status = document.querySelector('select[name="status"]').value;
                const features = Array.from(document.querySelectorAll('input[name="features[]"]')).map(input => input.value);

                const data = {
                    name: name,
                    description: description,
                    price: price,
                    duration_days: duration,
                    status: status,
                    features: features
                };

                fetch('process_membership.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(data)
                })
                .then(response => response.json())
                .then(result => {
                    if (result.success) {
                        location.reload();
                    } else {
                        alert(result.message || 'Error al guardar la membresía');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error al guardar la membresía');
                });
            }

            // Event listener para el botón de guardar
            saveButton.addEventListener('click', saveMembership);

            // Event listener para editar membresía
            document.querySelectorAll('.edit-membership').forEach(button => {
                button.addEventListener('click', function() {
                    const id = this.dataset.id;
                    const name = this.dataset.name;
                    const description = this.dataset.description;
                    const price = this.dataset.price;
                    const duration = this.dataset.duration;

                    document.querySelector('input[name="name"]').value = name;
                    document.querySelector('textarea[name="description"]').value = description;
                    document.querySelector('input[name="price"]').value = price;
                    document.querySelector('input[name="duration"]').value = duration;

                    modalTitle.textContent = 'Editar Membresía';
                    new bootstrap.Modal(modal).show();
                });
            });

            // Event listener para eliminar membresía
            document.querySelectorAll('.delete-membership').forEach(button => {
                button.addEventListener('click', function() {
                    if (confirm('¿Está seguro de que desea eliminar esta membresía?')) {
                        const id = this.dataset.id;

                        fetch('process_membership.php', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json'
                            },
                            body: JSON.stringify({
                                action: 'delete',
                                id: id
                            })
                        })
                        .then(response => response.json())
                        .then(result => {
                            if (result.success) {
                                location.reload();
                            } else {
                                alert(result.message || 'Error al eliminar la membresía');
                            }
                        })
                        .catch(error => {
                            console.error('Error:', error);
                            alert('Error al eliminar la membresía');
                        });
                    }
                });
            });

            // Limpiar formulario al cerrar el modal
            modal.addEventListener('hidden.bs.modal', clearForm);

            // Función para agregar características
            function addFeature() {
                const featuresList = document.getElementById('featuresList');
                const newFeature = document.createElement('div');
                newFeature.className = 'input-group mb-2';
                newFeature.innerHTML = `
                    <input type="text" class="form-control" name="features[]" required
                           placeholder="Agrega una característica">
                    <button type="button" class="btn btn-outline-danger" onclick="removeFeature(this)">
                        <i class="fas fa-trash"></i>
                    </button>
                `;
                featuresList.appendChild(newFeature);
            }

            // Función para eliminar características
            function removeFeature(button) {
                button.closest('.input-group').remove();
            }
        });
    </script>
</body>
</html> 