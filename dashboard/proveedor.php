<?php
session_start();
require_once '../config/database.php';

// Verificar si el usuario está logueado y tiene el rol correcto
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_role'])) {
    header('Location: login.php');
    exit;
}

// Obtener la lista de proveedores
function obtenerProveedores() {
    global $conn;
    try {
        $stmt = $conn->prepare("SELECT * FROM proveedor ORDER BY nombre ASC");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error al obtener proveedores: " . $e->getMessage());
        return [];
    }
}

// Procesar el formulario de nuevo proveedor
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'crear':
                try {
                    $stmt = $conn->prepare("INSERT INTO proveedor (nombre, contacto, telefono, email, direccion, tipo_proveedor, estado, notas, fecha_registro) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())");
                    $stmt->execute([
                        $_POST['nombre'],
                        $_POST['contacto'],
                        $_POST['telefono'],
                        $_POST['email'],
                        $_POST['direccion'],
                        $_POST['tipo_proveedor'],
                        $_POST['estado'],
                        $_POST['notas']
                    ]);
                    $mensaje = "Proveedor agregado exitosamente";
                } catch (PDOException $e) {
                    error_log("Error al crear proveedor: " . $e->getMessage());
                    $error = "Error al crear el proveedor";
                }
                break;

            case 'editar':
                try {
                    $stmt = $conn->prepare("UPDATE proveedor SET nombre = ?, contacto = ?, telefono = ?, email = ?, direccion = ?, tipo_proveedor = ?, estado = ?, notas = ? WHERE id = ?");
                    $stmt->execute([
                        $_POST['nombre'],
                        $_POST['contacto'],
                        $_POST['telefono'],
                        $_POST['email'],
                        $_POST['direccion'],
                        $_POST['tipo_proveedor'],
                        $_POST['estado'],
                        $_POST['notas'],
                        $_POST['id']
                    ]);
                    $mensaje = "Proveedor actualizado exitosamente";
                } catch (PDOException $e) {
                    error_log("Error al actualizar proveedor: " . $e->getMessage());
                    $error = "Error al actualizar el proveedor";
                }
                break;

            case 'eliminar':
                try {
                    $stmt = $conn->prepare("DELETE FROM proveedor WHERE id = ?");
                    $stmt->execute([$_POST['id']]);
                    $mensaje = "Proveedor eliminado exitosamente";
                } catch (PDOException $e) {
                    error_log("Error al eliminar proveedor: " . $e->getMessage());
                    $error = "Error al eliminar el proveedor";
                }
                break;
        }
    }
}

$proveedores = obtenerProveedores();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <title>Gestión de Proveedores - Waggy</title>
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
    <style>
        :root {
            --primary-color: #FF6B6B;
            --secondary-color: #4ECDC4;
            --dark-color: #2C3E50;
            --light-color: #F7F7F7;
            --success-color: #2ECC71;
            --warning-color: #F1C40F;
            --danger-color: #E74C3C;
            --info-color: #3498DB;
            --gray-100: #F8F9FA;
            --gray-200: #E9ECEF;
            --gray-300: #DEE2E6;
            --gray-400: #CED4DA;
            --gray-500: #ADB5BD;
            --gray-600: #6C757D;
            --gray-700: #495057;
            --gray-800: #343A40;
            --gray-900: #212529;
        }

        body {
            font-family: 'Montserrat', sans-serif;
            background-color: var(--light-color);
            min-height: 100vh;
            overflow-x: hidden;
        }

        .sidebar {
            background-color: var(--dark-color);
            min-height: 100vh;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
            position: fixed;
            width: 250px;
            z-index: 1000;
            transition: all 0.3s ease;
            overflow-y: auto;
        }

        .sidebar .nav-link {
            color: var(--light-color) !important;
            padding: 12px 20px;
            margin: 5px 0;
            border-radius: 8px;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .sidebar .nav-link:hover,
        .sidebar .nav-link.active {
            background-color: var(--primary-color);
            color: white !important;
            transform: translateX(5px);
        }

        .sidebar .nav-link iconify-icon {
            font-size: 1.2rem;
        }

        main {
            margin-left: 250px;
            padding: 20px;
            transition: all 0.3s ease;
            min-height: 100vh;
        }

        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            margin-bottom: 20px;
            overflow: hidden;
            background: white;
        }

        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }

        .card-header {
            background-color: white;
            border-bottom: 1px solid var(--gray-200);
            padding: 15px 20px;
        }

        .card-title {
            color: var(--dark-color);
            font-weight: 600;
            margin: 0;
        }

        .card-body {
            padding: 20px;
        }

        .table th {
            background-color: var(--dark-color);
            color: white;
            font-weight: 500;
            padding: 12px 15px;
            border: none;
            white-space: nowrap;
        }

        .table td {
            padding: 12px 15px;
            vertical-align: middle;
            border-color: var(--gray-200);
        }

        .table tbody tr:hover {
            background-color: var(--gray-100);
        }

        .btn {
            border-radius: 8px;
            padding: 8px 16px;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
        }

        .btn-sm {
            padding: 5px 10px;
            font-size: 0.875rem;
        }

        .btn-group {
            gap: 5px;
            flex-wrap: wrap;
        }

        .badge {
            padding: 6px 12px;
            border-radius: 6px;
            font-weight: 500;
        }

        @media (max-width: 768px) {
            .sidebar {
                position: static;
                height: auto;
                padding-top: 0;
            }

            main {
                margin-left: 0;
            }
        }
    </style>
</head>
<body>
    <div class="container-fluid">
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
        <div class="row">
            <!-- Sidebar -->
            <nav class="col-md-3 col-xl-2 d-md-block sidebar">
                <div class="sidebar-sticky">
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
                        <li class="nav-item">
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
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Gestión de Proveedores</h1>
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#nuevoProveedorModal">
                        <iconify-icon icon="mdi:plus-circle"></iconify-icon>
                        Nuevo Proveedor
                    </button>
                </div>

                <?php if (isset($mensaje)): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?php echo htmlspecialchars($mensaje); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>

                <?php if (isset($error)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?php echo htmlspecialchars($error); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>

                <!-- Tarjeta de Proveedores -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title">Lista de Proveedores</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Nombre</th>
                                        <th>Contacto</th>
                                        <th>Teléfono</th>
                                        <th>Email</th>
                                        <th>Dirección</th>
                                        <th>Tipo</th>
                                        <th>Estado</th>
                                        <th>Fecha Registro</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($proveedores as $proveedor): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($proveedor['id']); ?></td>
                                        <td><?php echo htmlspecialchars($proveedor['nombre']); ?></td>
                                        <td><?php echo htmlspecialchars($proveedor['contacto']); ?></td>
                                        <td><?php echo htmlspecialchars($proveedor['telefono']); ?></td>
                                        <td><?php echo htmlspecialchars($proveedor['email']); ?></td>
                                        <td><?php echo htmlspecialchars($proveedor['direccion']); ?></td>
                                        <td><?php echo htmlspecialchars($proveedor['tipo_proveedor']); ?></td>
                                        <td>
                                            <span class="badge bg-<?php echo $proveedor['estado'] == 'Activo' ? 'success' : 'danger'; ?>">
                                                <?php echo htmlspecialchars($proveedor['estado']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo date('d/m/Y', strtotime($proveedor['fecha_registro'])); ?></td>
                                        <td>
                                            <div class="btn-group">
                                                <button type="button" class="btn btn-sm btn-info" 
                                                        data-bs-toggle="modal" 
                                                        data-bs-target="#verProveedorModal"
                                                        data-id="<?php echo $proveedor['id']; ?>"
                                                        data-nombre="<?php echo htmlspecialchars($proveedor['nombre']); ?>"
                                                        data-contacto="<?php echo htmlspecialchars($proveedor['contacto']); ?>"
                                                        data-telefono="<?php echo htmlspecialchars($proveedor['telefono']); ?>"
                                                        data-email="<?php echo htmlspecialchars($proveedor['email']); ?>"
                                                        data-direccion="<?php echo htmlspecialchars($proveedor['direccion']); ?>"
                                                        data-tipo="<?php echo htmlspecialchars($proveedor['tipo_proveedor']); ?>"
                                                        data-estado="<?php echo htmlspecialchars($proveedor['estado']); ?>"
                                                        data-notas="<?php echo htmlspecialchars($proveedor['notas']); ?>">
                                                    <iconify-icon icon="mdi:eye"></iconify-icon>
                                                </button>
                                                <button type="button" class="btn btn-sm btn-warning" 
                                                        data-bs-toggle="modal" 
                                                        data-bs-target="#editarProveedorModal"
                                                        data-id="<?php echo $proveedor['id']; ?>"
                                                        data-nombre="<?php echo htmlspecialchars($proveedor['nombre']); ?>"
                                                        data-contacto="<?php echo htmlspecialchars($proveedor['contacto']); ?>"
                                                        data-telefono="<?php echo htmlspecialchars($proveedor['telefono']); ?>"
                                                        data-email="<?php echo htmlspecialchars($proveedor['email']); ?>"
                                                        data-direccion="<?php echo htmlspecialchars($proveedor['direccion']); ?>"
                                                        data-tipo="<?php echo htmlspecialchars($proveedor['tipo_proveedor']); ?>"
                                                        data-estado="<?php echo htmlspecialchars($proveedor['estado']); ?>"
                                                        data-notas="<?php echo htmlspecialchars($proveedor['notas']); ?>">
                                                    <iconify-icon icon="mdi:pencil"></iconify-icon>
                                                </button>
                                                <button type="button" class="btn btn-sm btn-danger" 
                                                        data-bs-toggle="modal" 
                                                        data-bs-target="#eliminarProveedorModal"
                                                        data-id="<?php echo $proveedor['id']; ?>"
                                                        data-nombre="<?php echo htmlspecialchars($proveedor['nombre']); ?>">
                                                    <iconify-icon icon="mdi:delete"></iconify-icon>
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

    <!-- Modal Nuevo Proveedor -->
    <div class="modal fade" id="nuevoProveedorModal" tabindex="-1" aria-labelledby="nuevoProveedorModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="nuevoProveedorModalLabel">Nuevo Proveedor</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="crear">
                        <div class="mb-3">
                            <label for="nombre" class="form-label">Nombre</label>
                            <input type="text" class="form-control" id="nombre" name="nombre" required>
                        </div>
                        <div class="mb-3">
                            <label for="contacto" class="form-label">Contacto</label>
                            <input type="text" class="form-control" id="contacto" name="contacto" required>
                        </div>
                        <div class="mb-3">
                            <label for="telefono" class="form-label">Teléfono</label>
                            <input type="tel" class="form-control" id="telefono" name="telefono" required>
                        </div>
                        <div class="mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" class="form-control" id="email" name="email" required>
                        </div>
                        <div class="mb-3">
                            <label for="direccion" class="form-label">Dirección</label>
                            <textarea class="form-control" id="direccion" name="direccion" rows="3" required></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="tipo_proveedor" class="form-label">Tipo de Proveedor</label>
                            <select class="form-select" id="tipo_proveedor" name="tipo_proveedor" required>
                                <option value="">Seleccione un tipo</option>
                                <option value="Alimentos">Alimentos</option>
                                <option value="Medicamentos">Medicamentos</option>
                                <option value="Equipamiento">Equipamiento</option>
                                <option value="Servicios">Servicios</option>
                                <option value="Otros">Otros</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="estado" class="form-label">Estado</label>
                            <select class="form-select" id="estado" name="estado" required>
                                <option value="Activo">Activo</option>
                                <option value="Inactivo">Inactivo</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="notas" class="form-label">Notas</label>
                            <textarea class="form-control" id="notas" name="notas" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Guardar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Editar Proveedor -->
    <div class="modal fade" id="editarProveedorModal" tabindex="-1" aria-labelledby="editarProveedorModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editarProveedorModalLabel">Editar Proveedor</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="editar">
                        <input type="hidden" name="id" id="edit_id">
                        <div class="mb-3">
                            <label for="edit_nombre" class="form-label">Nombre</label>
                            <input type="text" class="form-control" id="edit_nombre" name="nombre" required>
                        </div>
                        <div class="mb-3">
                            <label for="edit_contacto" class="form-label">Contacto</label>
                            <input type="text" class="form-control" id="edit_contacto" name="contacto" required>
                        </div>
                        <div class="mb-3">
                            <label for="edit_telefono" class="form-label">Teléfono</label>
                            <input type="tel" class="form-control" id="edit_telefono" name="telefono" required>
                        </div>
                        <div class="mb-3">
                            <label for="edit_email" class="form-label">Email</label>
                            <input type="email" class="form-control" id="edit_email" name="email" required>
                        </div>
                        <div class="mb-3">
                            <label for="edit_direccion" class="form-label">Dirección</label>
                            <textarea class="form-control" id="edit_direccion" name="direccion" rows="3" required></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="edit_tipo_proveedor" class="form-label">Tipo de Proveedor</label>
                            <select class="form-select" id="edit_tipo_proveedor" name="tipo_proveedor" required>
                                <option value="Alimentos">Alimentos</option>
                                <option value="Medicamentos">Medicamentos</option>
                                <option value="Equipamiento">Equipamiento</option>
                                <option value="Servicios">Servicios</option>
                                <option value="Otros">Otros</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="edit_estado" class="form-label">Estado</label>
                            <select class="form-select" id="edit_estado" name="estado" required>
                                <option value="Activo">Activo</option>
                                <option value="Inactivo">Inactivo</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="edit_notas" class="form-label">Notas</label>
                            <textarea class="form-control" id="edit_notas" name="notas" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Guardar cambios</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Ver Proveedor -->
    <div class="modal fade" id="verProveedorModal" tabindex="-1" aria-labelledby="verProveedorModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="verProveedorModalLabel">Detalles del Proveedor</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <p><strong>Nombre:</strong> <span id="view_nombre"></span></p>
                            <p><strong>Contacto:</strong> <span id="view_contacto"></span></p>
                            <p><strong>Teléfono:</strong> <span id="view_telefono"></span></p>
                        </div>
                        <div class="col-md-6">
                            <p><strong>Email:</strong> <span id="view_email"></span></p>
                            <p><strong>Tipo:</strong> <span id="view_tipo"></span></p>
                            <p><strong>Estado:</strong> <span id="view_estado"></span></p>
                        </div>
                    </div>
                    <div class="row mt-3">
                        <div class="col-12">
                            <p><strong>Dirección:</strong></p>
                            <p id="view_direccion"></p>
                        </div>
                    </div>
                    <div class="row mt-3">
                        <div class="col-12">
                            <p><strong>Notas:</strong></p>
                            <p id="view_notas"></p>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Eliminar Proveedor -->
    <div class="modal fade" id="eliminarProveedorModal" tabindex="-1" aria-labelledby="eliminarProveedorModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="eliminarProveedorModalLabel">Eliminar Proveedor</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="eliminar">
                        <input type="hidden" name="id" id="delete_id">
                        <p>¿Estás seguro de que deseas eliminar al proveedor <span id="delete_nombre"></span>?</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-danger">Eliminar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Script para manejar los modales de edición y eliminación
        document.addEventListener('DOMContentLoaded', function() {
            // Ver proveedor
            const verModal = document.getElementById('verProveedorModal');
            verModal.addEventListener('show.bs.modal', function(event) {
                const button = event.relatedTarget;
                const id = button.getAttribute('data-id');
                const nombre = button.getAttribute('data-nombre');
                const contacto = button.getAttribute('data-contacto');
                const telefono = button.getAttribute('data-telefono');
                const email = button.getAttribute('data-email');
                const direccion = button.getAttribute('data-direccion');
                const tipo = button.getAttribute('data-tipo');
                const estado = button.getAttribute('data-estado');
                const notas = button.getAttribute('data-notas');

                verModal.querySelector('#view_nombre').textContent = nombre;
                verModal.querySelector('#view_contacto').textContent = contacto;
                verModal.querySelector('#view_telefono').textContent = telefono;
                verModal.querySelector('#view_email').textContent = email;
                verModal.querySelector('#view_direccion').textContent = direccion;
                verModal.querySelector('#view_tipo').textContent = tipo;
                verModal.querySelector('#view_estado').textContent = estado;
                verModal.querySelector('#view_notas').textContent = notas;
            });

            // Editar proveedor
            const editarModal = document.getElementById('editarProveedorModal');
            editarModal.addEventListener('show.bs.modal', function(event) {
                const button = event.relatedTarget;
                const id = button.getAttribute('data-id');
                const nombre = button.getAttribute('data-nombre');
                const contacto = button.getAttribute('data-contacto');
                const telefono = button.getAttribute('data-telefono');
                const email = button.getAttribute('data-email');
                const direccion = button.getAttribute('data-direccion');
                const tipo = button.getAttribute('data-tipo');
                const estado = button.getAttribute('data-estado');
                const notas = button.getAttribute('data-notas');

                editarModal.querySelector('#edit_id').value = id;
                editarModal.querySelector('#edit_nombre').value = nombre;
                editarModal.querySelector('#edit_contacto').value = contacto;
                editarModal.querySelector('#edit_telefono').value = telefono;
                editarModal.querySelector('#edit_email').value = email;
                editarModal.querySelector('#edit_direccion').value = direccion;
                editarModal.querySelector('#edit_tipo_proveedor').value = tipo;
                editarModal.querySelector('#edit_estado').value = estado;
                editarModal.querySelector('#edit_notas').value = notas;
            });

            // Eliminar proveedor
            const eliminarModal = document.getElementById('eliminarProveedorModal');
            eliminarModal.addEventListener('show.bs.modal', function(event) {
                const button = event.relatedTarget;
                const id = button.getAttribute('data-id');
                const nombre = button.getAttribute('data-nombre');

                eliminarModal.querySelector('#delete_id').value = id;
                eliminarModal.querySelector('#delete_nombre').textContent = nombre;
            });
        });
    </script>
</body>
</html> 