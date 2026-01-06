<?php
session_start();
require_once '../config/database.php';
require_once '../config/paths.php';

// Verificar si el usuario está logueado y es administrador
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 1) {
    header('Location: ../login.php');
    exit;
}

// Actualizar el estatus del administrador al iniciar sesión
if (isset($_SESSION['user_id'])) {
    try {
        $stmt = $conn->prepare("UPDATE admin SET status = 'active' WHERE email = ?");
        $stmt->execute([$_SESSION['email']]);
    } catch (PDOException $e) {
        error_log("Error al actualizar estatus: " . $e->getMessage());
    }
}

// Procesar el formulario de administrador
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $conn->beginTransaction();

        // Obtener los datos del formulario
        $fullname = $_POST['name'] ?? '';
        $email = $_POST['email'] ?? '';
        $phone = $_POST['phone'] ?? '';
        $status = $_POST['status'] ?? 'active';
        $rol = $_POST['rol'] ?? 'admin';
        $password = $_POST['password'] ?? '';

        // Validar campos requeridos
        if (empty($fullname) || empty($email) || empty($password)) {
            throw new Exception('El nombre, email y contraseña son campos requeridos');
        }

        // Verificar si el email ya existe
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->rowCount() > 0) {
            throw new Exception('El email ya está registrado');
        }

        // Hashear la contraseña
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        // Insertar en la tabla users
        $stmt = $conn->prepare("
            INSERT INTO users (fullname, email, password, rol, gender, created_at) 
            VALUES (?, ?, ?, 1, 'M', NOW())
        ");
        $stmt->execute([$fullname, $email, $hashed_password]);
        $user_id = $conn->lastInsertId();

        // Procesar la imagen
        $profile_image = null;
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = '../images/admin/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }

            $file_extension = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];

            if (!in_array($file_extension, $allowed_extensions)) {
                throw new Exception('Formato de imagen no permitido. Use JPG, PNG o GIF.');
            }

            if ($_FILES['image']['size'] > 2 * 1024 * 1024) {
                throw new Exception('La imagen no debe exceder los 2MB');
            }

            $file_name = uniqid() . '.' . $file_extension;
            $target_path = $upload_dir . $file_name;

            if (move_uploaded_file($_FILES['image']['tmp_name'], $target_path)) {
                $profile_image = get_base_url() . '/images/admin/' . $file_name;
            }
        }

        // Insertar en la tabla admin
        $stmt = $conn->prepare("
            INSERT INTO admin (email, fullname, rol, profile_image, phone, status, created_at) 
            VALUES (?, ?, ?, ?, ?, ?, NOW())
        ");
        $stmt->execute([$email, $fullname, $rol, $profile_image, $phone, $status]);

        $conn->commit();
        
        // Enviar respuesta JSON
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'message' => 'Administrador guardado correctamente']);
        exit;

    } catch (Exception $e) {
        $conn->rollBack();
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Error al guardar el administrador: ' . $e->getMessage()]);
        exit;
    }
}

// Obtener la lista de administradores
try {
    $stmt = $conn->query("
        SELECT u.*, a.profile_image, a.phone, a.status,
               CASE 
                   WHEN a.status = 'active' THEN 'Activo'
                   WHEN a.status = 'inactive' THEN 'Inactivo'
                   ELSE 'Desconocido'
               END as status_text,
               DATE_FORMAT(u.created_at, '%d/%m/%Y %H:%i') as formatted_date
        FROM users u 
        LEFT JOIN admin a ON u.email = a.email 
        WHERE u.rol = 1
        ORDER BY u.created_at DESC
    ");
    $admins = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error al obtener administradores: " . $e->getMessage());
    $admins = [];
}

// Mostrar mensajes de éxito o error
$success_message = '';
$error_message = '';

if (isset($_GET['success'])) {
    $success_message = 'Administrador procesado correctamente.';
} elseif (isset($_GET['error'])) {
    $error_message = urldecode($_GET['error']);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <title>Gestión de Administradores - Waggy</title>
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
        
        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }
        
        .btn-primary:hover {
            background-color: #ff5252;
            border-color: #ff5252;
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
        
        .admin-image {
            width: 50px;
            height: 50px;
            object-fit: cover;
            border-radius: 50%;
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
                            <a class="nav-link active" href="admin.php">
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
                <?php if ($success_message): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <?php echo $success_message; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>

                <?php if ($error_message): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <?php echo $error_message; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>

                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>Gestión de Administradores</h2>
                </div>

                <!-- Gráficos -->
                <div class="row mb-4">
                    <!-- Gráfico de cantidad de administradores -->
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="card-title">Cantidad de Administradores</h5>
                                <canvas id="adminCountChart"></canvas>
                            </div>
                        </div>
                    </div>
                    <!-- Gráfico de estatus -->
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="card-title">Estatus de Administradores</h5>
                                <canvas id="adminStatusChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tabla de administradores -->
                <div class="card">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Foto</th>
                                        <th>Nombre</th>
                                        <th>Email</th>
                                        <th>Teléfono</th>
                                        <th>Estado</th>
                                        <th>Fecha Registro</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($admins as $admin): ?>
                                    <tr>
                                        <td><?php echo $admin['id']; ?></td>
                                        <td>
                                            <?php if (!empty($admin['profile_image'])): ?>
                                                <img src="<?php echo htmlspecialchars($admin['profile_image']); ?>" 
                                                     alt="<?php echo htmlspecialchars($admin['fullname']); ?>" 
                                                     class="admin-image">
                                            <?php else: ?>
                                                <img src="<?php echo get_base_url(); ?>/images/default-admin.jpg" 
                                                     alt="Imagen predeterminada" 
                                                     class="admin-image">
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($admin['fullname']); ?></td>
                                        <td><?php echo htmlspecialchars($admin['email']); ?></td>
                                        <td><?php echo htmlspecialchars($admin['phone']); ?></td>
                                        <td>
                                            <span class="status-badge status-<?php echo $admin['status'] == 'active' ? 'active' : 'inactive'; ?>">
                                                <i class="fas fa-<?php echo $admin['status'] == 'active' ? 'check-circle' : 'times-circle'; ?>"></i>
                                                <?php echo $admin['status_text']; ?>
                                            </span>
                                        </td>
                                        <td><?php echo $admin['formatted_date']; ?></td>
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

    <!-- Modal para agregar administrador -->
    <div class="modal fade" id="adminModal" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalTitle">
                        <iconify-icon icon="mdi:account-plus"></iconify-icon>
                        <span>Agregar Administrador</span>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="adminForm" enctype="multipart/form-data">
                        <input type="hidden" id="adminId" name="id">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-label">Nombre Completo</label>
                                    <input type="text" class="form-control" id="name" name="name" required 
                                           placeholder="Ingresa el nombre del administrador">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-label">Email</label>
                                    <input type="email" class="form-control" id="email" name="email" required 
                                           placeholder="Ingresa el email del administrador">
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
                                    <label class="form-label">Confirmar Contraseña</label>
                                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" required 
                                           placeholder="Confirma la contraseña">
                                </div>
                            </div>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-label">Teléfono</label>
                                    <input type="tel" class="form-control" id="phone" name="phone" 
                                           placeholder="Ingresa el número de teléfono">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-label">Rol</label>
                                    <select class="form-select" id="rol" name="rol" required>
                                        <option value="superadmin">Super Administrador</option>
                                        <option value="admin">Administrador</option>
                                        <option value="editor">Editor</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-label">Estado</label>
                                    <select class="form-select" id="status" name="status" required>
                                        <option value="active">Activo</option>
                                        <option value="inactive">Inactivo</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Foto del Administrador</label>
                            <div class="image-upload-container">
                                <div class="image-preview mb-3">
                                    <img id="imagePreview" src="../images/default-admin.jpg" alt="Vista previa de la imagen" class="img-thumbnail" style="max-width: 200px; max-height: 200px;">
                                </div>
                                <div class="input-group">
                                    <input type="file" class="form-control" id="image" name="image" accept="image/*" onchange="previewImage(this)">
                                    <button type="button" class="btn btn-outline-secondary" onclick="document.getElementById('image').click()">
                                        <iconify-icon icon="mdi:image-plus"></iconify-icon> Seleccionar Imagen
                                    </button>
                                </div>
                            </div>
                            <div class="form-text">Formatos permitidos: JPG, PNG, GIF. Tamaño máximo: 2MB</div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-primary" onclick="saveAdmin()">Guardar Administrador</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        // Variables globales
        let adminModal;

        // Inicializar modales
        document.addEventListener('DOMContentLoaded', function() {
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

            // Inicializar gráficos
            initializeCharts();
        });

        // Función para inicializar los gráficos
        function initializeCharts() {
            // Gráfico de cantidad de administradores
            const adminCountCtx = document.getElementById('adminCountChart').getContext('2d');
            new Chart(adminCountCtx, {
                type: 'doughnut',
                data: {
                    labels: ['Administradores'],
                    datasets: [{
                        data: [<?php echo count($admins); ?>],
                        backgroundColor: ['#FF6B6B'],
                        borderColor: ['#FF6B6B'],
                        borderWidth: 1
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

            // Gráfico de estatus
            const adminStatusCtx = document.getElementById('adminStatusChart').getContext('2d');
            const activeCount = <?php echo count(array_filter($admins, function($admin) { return $admin['status'] === 'active'; })); ?>;
            const inactiveCount = <?php echo count(array_filter($admins, function($admin) { return $admin['status'] === 'inactive'; })); ?>;
            
            new Chart(adminStatusCtx, {
                type: 'bar',
                data: {
                    labels: ['Activos', 'Inactivos'],
                    datasets: [{
                        label: 'Cantidad de Administradores',
                        data: [activeCount, inactiveCount],
                        backgroundColor: ['#4ECDC4', '#FF6B6B'],
                        borderColor: ['#4ECDC4', '#FF6B6B'],
                        borderWidth: 1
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

        // Función para mostrar el modal de agregar administrador
        function showAddAdminModal() {
            document.getElementById('adminId').value = '';
            document.getElementById('adminForm').reset();
            const modalTitle = document.getElementById('modalTitle');
            if (modalTitle) {
                modalTitle.querySelector('span').textContent = 'Agregar Administrador';
            }
            adminModal.show();
        }

        // Función para previsualizar la imagen
        function previewImage(input) {
            const preview = document.getElementById('imagePreview');
            const file = input.files[0];
            
            if (file) {
                // Validar tamaño máximo (2MB)
                if (file.size > 2 * 1024 * 1024) {
                    alert('La imagen no debe exceder los 2MB');
                    input.value = '';
                    return;
                }
                
                // Validar tipo de archivo
                const validTypes = ['image/jpeg', 'image/png', 'image/gif'];
                if (!validTypes.includes(file.type)) {
                    alert('Formato de imagen no permitido. Use JPG, PNG o GIF.');
                    input.value = '';
                    return;
                }
                
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.src = e.target.result;
                }
                reader.readAsDataURL(file);
            }
        }

        // Función para guardar administrador
        function saveAdmin() {
            const form = document.getElementById('adminForm');
            const formData = new FormData(form);
            
            // Agregar el action al FormData
            const adminId = document.getElementById('adminId').value;
            formData.append('action', adminId ? 'edit_admin' : 'add_admin');
            
            // Mostrar mensaje de carga
            const saveButton = document.querySelector('#adminModal .btn-primary');
            const originalText = saveButton.innerHTML;
            saveButton.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Guardando...';
            saveButton.disabled = true;

            // Validar campos requeridos
            const name = formData.get('name');
            const email = formData.get('email');
            
            if (!name || !email) {
                alert('Por favor complete todos los campos requeridos');
                saveButton.innerHTML = originalText;
                saveButton.disabled = false;
                return;
            }

            fetch('admin.php', {
                method: 'POST',
                body: formData
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                return response.json();
            })
            .then(data => {
                if (data.success) {
                    // Cerrar el modal
                    const modal = bootstrap.Modal.getInstance(document.getElementById('adminModal'));
                    modal.hide();
                    
                    // Mostrar mensaje de éxito
                    alert('Administrador guardado correctamente');
                    
                    // Recargar la página para mostrar los cambios
                    window.location.reload();
                } else {
                    throw new Error(data.message || 'Error al guardar el administrador');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error al guardar el administrador: ' + error.message);
            })
            .finally(() => {
                // Restaurar el botón
                saveButton.innerHTML = originalText;
                saveButton.disabled = false;
            });
        }

        // Función para actualizar el estatus
        function updateAdminStatus(adminId, newStatus) {
            fetch('update_admin_status.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    admin_id: adminId,
                    status: newStatus
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Recargar la página para actualizar los gráficos
                    window.location.reload();
                } else {
                    alert('Error al actualizar el estatus: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error al actualizar el estatus');
            });
        }
    </script>
</body>
</html> 
