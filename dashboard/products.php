<?php
session_start();
require_once '../config/database.php';

// Verificar si el usuario está logueado y es administrador
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 1) {
    header('Location: ../login.php');
    exit;
}

// Verificar y crear directorios necesarios
$base_dir = '../images/';
$products_dir = $base_dir . 'products/';

// Crear directorio base si no existe
if (!file_exists($base_dir)) {
    if (!mkdir($base_dir, 0777, true)) {
        error_log("No se pudo crear el directorio base de imágenes: " . $base_dir);
    }
} else if (!is_writable($base_dir)) {
    if (!chmod($base_dir, 0777)) {
        error_log("No se pudo establecer permisos en el directorio base de imágenes: " . $base_dir);
    }
}

// Crear directorio de productos si no existe
if (!file_exists($products_dir)) {
    if (!mkdir($products_dir, 0777, true)) {
        error_log("No se pudo crear el directorio de productos: " . $products_dir);
    }
} else if (!is_writable($products_dir)) {
    if (!chmod($products_dir, 0777)) {
        error_log("No se pudo establecer permisos en el directorio de productos: " . $products_dir);
    }
}

// Obtener la lista de productos
try {
    $stmt = $conn->query("
        SELECT p.*, c.name as category_name 
        FROM products p 
        JOIN categories c ON p.category_id = c.id 
        ORDER BY p.created_at DESC
    ");
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error al obtener productos: " . $e->getMessage());
    $products = [];
}

// Obtener la lista de categorías
try {
    $stmt = $conn->query("SELECT * FROM categories ORDER BY name");
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error al obtener categorías: " . $e->getMessage());
    $categories = [];
}

// Procesar el formulario de productos
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    try {
        if ($_POST['action'] === 'add_product' || $_POST['action'] === 'edit_product') {
            // Validar datos requeridos
            if (empty($_POST['name']) || empty($_POST['price']) || empty($_POST['stock']) || empty($_POST['category_id'])) {
                throw new Exception('Por favor complete todos los campos requeridos');
            }

            $name = $_POST['name'];
            $description = $_POST['description'] ?? '';
            $price = floatval($_POST['price']);
            $stock = intval($_POST['stock']);
            $category_id = intval($_POST['category_id']);
            $brand = $_POST['brand'] ?? '';
            $status = $_POST['status'] ?? 'active';
            
            // Procesar la imagen si se subió
            $image_url = '';
            if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $upload_dir = '../images/products/';
                
                // Verificar que el directorio existe y tiene permisos
                if (!file_exists($upload_dir)) {
                    if (!mkdir($upload_dir, 0777, true)) {
                        throw new Exception('No se pudo crear el directorio de imágenes');
                    }
                }
                
                if (!is_writable($upload_dir)) {
                    if (!chmod($upload_dir, 0777)) {
                        throw new Exception('No se pudo establecer permisos en el directorio de imágenes');
                    }
                }
                
                $file_extension = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
                $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
                
                if (!in_array($file_extension, $allowed_extensions)) {
                    throw new Exception('Formato de imagen no permitido. Use JPG, JPEG, PNG o GIF.');
                }
                
                // Verificar el tamaño del archivo (máximo 5MB)
                if ($_FILES['image']['size'] > 5 * 1024 * 1024) {
                    throw new Exception('La imagen es demasiado grande. El tamaño máximo permitido es 5MB.');
                }
                
                // Generar nombre único para el archivo
                $file_name = uniqid() . '_' . time() . '.' . $file_extension;
                $target_file = $upload_dir . $file_name;
                
                // Verificar si el archivo ya existe
                if (file_exists($target_file)) {
                    $file_name = uniqid() . '_' . time() . '_' . rand(1000, 9999) . '.' . $file_extension;
                    $target_file = $upload_dir . $file_name;
                }
                
                // Intentar mover el archivo
                if (!move_uploaded_file($_FILES['image']['tmp_name'], $target_file)) {
                    $error = error_get_last();
                    throw new Exception('Error al subir la imagen: ' . ($error['message'] ?? 'Error desconocido'));
                }
                
                // Establecer permisos del archivo
                chmod($target_file, 0644);
                
                // Verificar que el archivo se movió correctamente
                if (!file_exists($target_file)) {
                    throw new Exception('Error al verificar la imagen subida');
                }
                
                // Guardar la ruta relativa desde la raíz del sitio
                $image_url = $file_name; // Solo guardamos el nombre del archivo
            }
            
            if ($_POST['action'] === 'add_product') {
                $stmt = $conn->prepare("
                    INSERT INTO products (name, description, price, stock, category_id, brand, status, image_url, created_at) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
                ");
                $stmt->execute([$name, $description, $price, $stock, $category_id, $brand, $status, $image_url]);
                
                echo json_encode(['success' => true, 'message' => 'Producto agregado correctamente']);
                exit;
            } else {
                $id = $_POST['id'];
                if ($image_url) {
                    $stmt = $conn->prepare("
                        UPDATE products 
                        SET name = ?, description = ?, price = ?, stock = ?, 
                            category_id = ?, brand = ?, status = ?, image_url = ?,
                            updated_at = NOW()
                        WHERE id = ?
                    ");
                    $stmt->execute([$name, $description, $price, $stock, $category_id, $brand, $status, $image_url, $id]);
                } else {
                    $stmt = $conn->prepare("
                        UPDATE products 
                        SET name = ?, description = ?, price = ?, stock = ?, 
                            category_id = ?, brand = ?, status = ?,
                            updated_at = NOW()
                        WHERE id = ?
                    ");
                    $stmt->execute([$name, $description, $price, $stock, $category_id, $brand, $status, $id]);
                }
                
                echo json_encode(['success' => true, 'message' => 'Producto actualizado correctamente']);
                exit;
            }
        } elseif ($_POST['action'] === 'delete_product') {
            $id = $_POST['id'] ?? 0;
            
            $stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
            $stmt->execute([$id]);
            
            echo json_encode(['success' => true, 'message' => 'Producto eliminado correctamente']);
            exit;
        }
    } catch (Exception $e) {
        error_log("Error al procesar el producto: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        exit;
    }
}

// Obtener producto por ID para edición
if (isset($_GET['get_product']) && isset($_GET['id'])) {
    try {
        $stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
        $stmt->execute([$_GET['id']]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$product) {
            throw new Exception('Producto no encontrado');
        }
        
        header('Content-Type: application/json');
        echo json_encode($product);
        exit;
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => $e->getMessage()]);
        exit;
    }
}

// Mostrar mensajes de éxito o error
$success_message = '';
$error_message = '';

if (isset($_GET['success'])) {
    $success_message = 'Producto procesado correctamente.';
} elseif (isset($_GET['error'])) {
    $error_message = urldecode($_GET['error']);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <title>Gestión de Productos - Waggy</title>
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
        
        .status-active {
            color: #28a745;
        }
        
        .status-inactive {
            color: #dc3545;
        }
        
        .stock-low {
            color: #ffc107;
        }
        
        .stock-out {
            color: #dc3545;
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

        /* Estilos mejorados para los modales */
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

        /* Estilos para los formularios en modales */
        .modal .form-group {
            margin-bottom: 1.5rem;
        }

        .modal .form-label {
            font-weight: 500;
            color: var(--dark-color);
            margin-bottom: 0.5rem;
            font-size: 0.95rem;
        }

        .modal .form-control, 
        .modal .form-select {
            border-radius: 8px;
            border: 1px solid #ddd;
            padding: 0.75rem 1rem;
            transition: all 0.3s ease;
            font-size: 0.95rem;
            width: 100%;
        }

        .modal .form-control:focus, 
        .modal .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(255, 107, 107, 0.25);
        }

        .modal textarea.form-control {
            min-height: 100px;
            resize: vertical;
        }

        /* Estilos para los botones en modales */
        .modal .btn {
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.3s ease;
            min-width: 120px;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .modal .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }

        .modal .btn-secondary {
            background-color: #6c757d;
            border-color: #6c757d;
        }

        .modal .btn:hover {
            transform: translateY(-1px);
        }

        /* Estilos responsivos para modales */
        @media (max-width: 768px) {
            .modal-body {
                padding: 1rem;
            }

            .modal .form-control, 
            .modal .form-select {
                padding: 0.5rem 0.75rem;
            }

            .modal .btn {
                padding: 0.5rem 1rem;
                width: 100%;
                margin-bottom: 0.5rem;
            }

            .modal .form-group {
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

        /* Estilos para los botones de acción principales */
        .action-buttons {
            display: flex;
            gap: 1rem;
        }

        .action-buttons .btn {
            padding: 0.5rem 1rem;
            border-radius: 8px;
            font-weight: 500;
            font-size: 0.9rem;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            transition: all 0.3s ease;
            min-width: 120px;
            justify-content: center;
        }

        .action-buttons .btn-success {
            background-color: #28a745;
            border-color: #28a745;
        }

        .action-buttons .btn-success:hover {
            background-color: #218838;
            border-color: #1e7e34;
            transform: translateY(-1px);
        }

        .action-buttons .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }

        .action-buttons .btn-primary:hover {
            background-color: #ff5252;
            border-color: #ff5252;
            transform: translateY(-1px);
        }

        .action-buttons .btn i,
        .action-buttons .btn iconify-icon {
            font-size: 1.1rem;
        }

        /* Estilos para el campo de estatus */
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

        .status-badge i {
            font-size: 0.9rem;
        }

        /* Estilos para los botones de la tabla */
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

        .table-actions .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }

        .table-actions .btn-danger {
            background-color: #dc3545;
            border-color: #dc3545;
        }

        .table-actions .btn i {
            font-size: 0.9rem;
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
                    <h2>Gestión de Productos</h2>
                    <div class="action-buttons">
                        <button class="btn btn-success" onclick="showCategoryModal()">
                            <iconify-icon icon="mdi:tag-plus"></iconify-icon>
                            Nueva Categoría
                        </button>
                        <button class="btn btn-primary" onclick="showAddProductModal()">
                            <iconify-icon icon="mdi:plus"></iconify-icon>
                            Agregar Producto
                        </button>
                    </div>
                </div>

                <!-- Tabla de productos -->
                <div class="card">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Imagen</th>
                                        <th>Nombre</th>
                                        <th>Categoría</th>
                                        <th>Precio</th>
                                        <th>Stock</th>
                                        <th>Estado</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($products as $product): ?>
                                    <tr>
                                        <td><?php echo $product['id']; ?></td>
                                        <td>
                                            <?php if (!empty($product['image_url'])): ?>
                                                <img src="<?php echo htmlspecialchars($product['image_url']); ?>" 
                                                     alt="<?php echo htmlspecialchars($product['name']); ?>" 
                                                     class="img-thumbnail" 
                                                     style="width: 50px; height: 50px; object-fit: cover;"
                                                     onerror="this.onerror=null; this.src='../images/default-product.jpg';">
                                            <?php else: ?>
                                                <img src="../images/default-product.jpg" 
                                                     alt="Imagen predeterminada" 
                                                     class="img-thumbnail" 
                                                     style="width: 50px; height: 50px; object-fit: cover;">
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($product['name']); ?></td>
                                        <td><?php echo htmlspecialchars($product['category_name'] ?? 'Sin categoría'); ?></td>
                                        <td>$<?php echo number_format($product['price'], 2); ?></td>
                                        <td><?php echo $product['stock']; ?></td>
                                        <td>
                                            <span class="status-badge status-<?php echo $product['status'] == 'active' ? 'active' : 'inactive'; ?>">
                                                <i class="fas fa-<?php echo $product['status'] == 'active' ? 'check-circle' : 'times-circle'; ?>"></i>
                                                <?php echo $product['status'] == 'active' ? 'Activo' : 'Inactivo'; ?>
                                            </span>
                                        </td>
                                        <td class="table-actions">
                                            <button class="btn btn-primary btn-sm" onclick="editProduct(<?php echo $product['id']; ?>)">
                                                <i class="fas fa-edit"></i>
                                                Editar
                                            </button>
                                            <button class="btn btn-danger btn-sm" onclick="deleteProduct(<?php echo $product['id']; ?>)">
                                                <i class="fas fa-trash"></i>
                                                Eliminar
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

    <!-- Modal para agregar/editar producto -->
    <div class="modal fade" id="productModal" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalTitle">
                        <i class="fas fa-plus-circle me-2"></i>
                        <span>Agregar Producto</span>
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="productForm" enctype="multipart/form-data">
                        <input type="hidden" id="productId" name="id">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-label">Nombre del Producto</label>
                                    <input type="text" class="form-control" id="name" name="name" required 
                                           placeholder="Ingresa el nombre del producto">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-label">Precio</label>
                                    <div class="input-group">
                                        <span class="input-group-text">$</span>
                                        <input type="number" class="form-control" id="price" name="price" step="0.01" required 
                                               placeholder="0.00">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-label">Stock</label>
                                    <input type="number" class="form-control" id="stock" name="stock" required 
                                           placeholder="Ingresa la cantidad disponible">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-label">Categoría</label>
                                    <select class="form-select" id="category" name="category" required>
                                        <option value="">Seleccione una categoría</option>
                                        <?php foreach ($categories as $category): ?>
                                            <option value="<?php echo htmlspecialchars($category['id']); ?>">
                                                <?php echo htmlspecialchars($category['name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Descripción</label>
                            <textarea class="form-control" id="description" name="description" rows="3" 
                                      placeholder="Describe el producto..."></textarea>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-label">Marca</label>
                                    <input type="text" class="form-control" id="brand" name="brand" 
                                           placeholder="Ingresa la marca del producto">
                                </div>
                            </div>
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
                            <label class="form-label">Imagen del Producto</label>
                            <div class="image-upload-container">
                                <div class="image-preview mb-3">
                                    <img id="imagePreview" src="../images/default-product.jpg" alt="Vista previa de la imagen" class="img-thumbnail" style="max-width: 200px; max-height: 200px;">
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
                    <button type="button" class="btn btn-primary" onclick="saveProduct()">Guardar Producto</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal para nueva categoría -->
    <div class="modal fade" id="newCategoryModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-plus-circle me-2"></i>
                        <span id="categoryModalTitle">Nueva Categoría</span>
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="newCategoryForm">
                        <input type="hidden" id="categoryId">
                        <div class="form-group">
                            <label class="form-label">Nombre de la Categoría</label>
                            <input type="text" class="form-control" id="categoryName" required 
                                   placeholder="Ingresa el nombre de la categoría">
                        </div>
                        <div class="form-group mt-3">
                            <label class="form-label">Descripción</label>
                            <textarea class="form-control" id="categoryDescription" rows="3" required
                                      placeholder="Describe la categoría..."></textarea>
                        </div>
                        <div class="form-group mt-3">
                            <label class="form-label">Estado</label>
                            <select class="form-select" id="categoryStatus" required>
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
                    <button type="button" class="btn btn-primary" onclick="saveCategory()">
                        <i class="fas fa-save me-2"></i>Guardar Categoría
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal para eliminar categoría -->
    <div class="modal fade" id="deleteCategoryModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Eliminar Categoría</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>¿Está seguro de que desea eliminar esta categoría?</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-danger" onclick="confirmDeleteCategory()">Eliminar</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Variables globales
        let productModal;
        let categoryModal;
        let deleteCategoryModal;
        let currentProductId = null;
        let currentCategoryId = null;
        let categories = [];

        // Inicializar modales
        document.addEventListener('DOMContentLoaded', function() {
            productModal = new bootstrap.Modal(document.getElementById('productModal'));
            categoryModal = new bootstrap.Modal(document.getElementById('newCategoryModal'));
            deleteCategoryModal = new bootstrap.Modal(document.getElementById('deleteCategoryModal'));
            
            // Cargar categorías
            loadCategories().catch(error => {
                console.error('Error al inicializar categorías:', error);
            });
            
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

        // Función para cargar categorías
        function loadCategories() {
            return new Promise((resolve, reject) => {
                fetch('get_categories.php')
                    .then(response => {
                        if (!response.ok) {
                            throw new Error(`HTTP error! status: ${response.status}`);
                        }
                        return response.json();
                    })
                    .then(data => {
                        if (data.success) {
                            categories = data.categories;
                            updateCategorySelect();
                            resolve(data);
                        } else {
                            const error = new Error(data.message || 'Error al cargar las categorías');
                            console.error('Error al cargar categorías:', error);
                            showAlert('danger', error.message);
                            reject(error);
                        }
                    })
                    .catch(error => {
                        console.error('Error al cargar categorías:', error);
                        showAlert('danger', 'Error al cargar las categorías: ' + error.message);
                        reject(error);
                    });
            });
        }

        // Función para actualizar el select de categorías
        function updateCategorySelect() {
            const select = document.getElementById('category');
            if (!select) {
                console.warn('El elemento select de categorías no fue encontrado');
                return;
            }

            // Guardar el valor seleccionado actual
            const selectedValue = select.value;
            
            // Limpiar y actualizar opciones
            select.innerHTML = '<option value="">Seleccione una categoría</option>';
            
            categories.forEach(category => {
                const option = document.createElement('option');
                option.value = category.id;
                option.textContent = category.name;
                if (category.id == selectedValue) {
                    option.selected = true;
                }
                select.appendChild(option);
            });
        }

        // Función para mostrar el modal de categoría
        function showCategoryModal(id = null) {
            currentCategoryId = id;
            const modal = document.getElementById('newCategoryModal');
            const form = document.getElementById('newCategoryForm');
            const modalTitle = document.getElementById('categoryModalTitle');
            
            if (id) {
                const category = categories.find(c => c.id === id);
                document.getElementById('categoryId').value = category.id;
                document.getElementById('categoryName').value = category.name;
                document.getElementById('categoryDescription').value = category.description || '';
                document.getElementById('categoryStatus').value = category.status || 'active';
                modalTitle.textContent = 'Editar Categoría';
            } else {
                form.reset();
                document.getElementById('categoryId').value = '';
                document.getElementById('categoryName').value = '';
                document.getElementById('categoryDescription').value = '';
                document.getElementById('categoryStatus').value = 'active';
                modalTitle.textContent = 'Nueva Categoría';
            }
            
            categoryModal.show();
        }

        // Función para guardar categoría
        function saveCategory() {
            const id = document.getElementById('categoryId').value;
            const name = document.getElementById('categoryName').value;
            const description = document.getElementById('categoryDescription').value;
            const status = document.getElementById('categoryStatus').value;
            
            const action = id ? 'edit' : 'add';
            const data = new FormData();
            data.append('action', action);
            data.append('name', name);
            data.append('description', description);
            data.append('status', status);
            if (id) data.append('id', id);
            
            fetch('process_category.php', {
                method: 'POST',
                body: data
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    categoryModal.hide();
                    loadCategories();
                    showAlert('success', data.message);
                } else {
                    showAlert('danger', data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showAlert('danger', 'Error al guardar la categoría');
            });
        }

        // Función para mostrar modal de eliminación de categoría
        function showDeleteCategoryModal(id) {
            currentCategoryId = id;
            deleteCategoryModal.show();
        }

        // Función para confirmar eliminación de categoría
        function confirmDeleteCategory() {
            const data = new FormData();
            data.append('action', 'delete');
            data.append('id', currentCategoryId);
            
            fetch('process_category.php', {
                method: 'POST',
                body: data
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    deleteCategoryModal.hide();
                    loadCategories();
                    showAlert('success', data.message);
                } else {
                    showAlert('danger', data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showAlert('danger', 'Error al eliminar la categoría');
            });
        }

        // Función para mostrar alerta
        function showAlert(type, message) {
            const alertDiv = document.createElement('div');
            alertDiv.className = `alert alert-${type} alert-dismissible fade show`;
            alertDiv.innerHTML = `
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            `;
            document.querySelector('main').insertBefore(alertDiv, document.querySelector('.card'));
            setTimeout(() => alertDiv.remove(), 5000);
        }

        // Función para mostrar el modal de agregar producto
        function showAddProductModal() {
            document.getElementById('productId').value = '';
            document.getElementById('productForm').reset();
            const modalTitle = document.getElementById('modalTitle');
            if (modalTitle) {
                modalTitle.querySelector('span').textContent = 'Agregar Producto';
            }
            const productModal = new bootstrap.Modal(document.getElementById('productModal'));
            productModal.show();
        }

        // Función para editar producto
        function editProduct(id) {
            fetch(`products.php?get_product=1&id=${id}`)
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Error en la respuesta del servidor');
                    }
                    return response.json();
                })
                .then(product => {
                    if (product.error) {
                        throw new Error(product.error);
                    }
                    
                    // Llenar el formulario con los datos del producto
                    document.getElementById('productId').value = product.id;
                    document.getElementById('name').value = product.name;
                    document.getElementById('description').value = product.description;
                    document.getElementById('price').value = product.price;
                    document.getElementById('stock').value = product.stock;
                    document.getElementById('category').value = product.category;
                    document.getElementById('brand').value = product.brand;
                    document.getElementById('status').value = product.status;
                    
                    // Mostrar la imagen actual si existe
                    const currentImage = document.getElementById('currentImage');
                    if (currentImage) {
                        if (product.image_url) {
                            currentImage.src = product.image_url;
                            currentImage.style.display = 'block';
                        } else {
                            currentImage.style.display = 'none';
                        }
                    }
                    
                    // Actualizar el título del modal
                    const modalTitle = document.getElementById('modalTitle');
                    if (modalTitle) {
                        modalTitle.querySelector('span').textContent = 'Editar Producto';
                    }
                    
                    // Mostrar el modal
                    const productModal = new bootstrap.Modal(document.getElementById('productModal'));
                    productModal.show();
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error al cargar el producto: ' + error.message);
                });
        }

        // Función para eliminar producto
        function deleteProduct(id) {
            if (confirm('¿Está seguro de que desea eliminar este producto?')) {
                const formData = new FormData();
                formData.append('action', 'delete_product');
                formData.append('id', id);
                
                fetch('products.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => {
                    if (response.ok) {
                        window.location.href = 'products.php?success=1';
                    } else {
                        throw new Error('Error al eliminar el producto');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    window.location.href = 'products.php?error=' + encodeURIComponent('Error al eliminar el producto');
                });
            }
        }

        // Event listeners para los botones de editar y eliminar
        document.addEventListener('DOMContentLoaded', function() {
            // Eventos para editar producto
            document.querySelectorAll('.edit-product').forEach(button => {
                button.addEventListener('click', function() {
                    const id = this.getAttribute('data-id');
                    editProduct(id);
                });
            });

            // Eventos para eliminar producto
            document.querySelectorAll('.delete-product').forEach(button => {
                button.addEventListener('click', function() {
                    const id = this.getAttribute('data-id');
                    deleteProduct(id);
                });
            });
        });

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

        // Función para guardar producto
        function saveProduct() {
            const form = document.getElementById('productForm');
            const formData = new FormData(form);
            
            // Agregar el action al FormData
            const productId = document.getElementById('productId').value;
            formData.append('action', productId ? 'edit_product' : 'add_product');
            
            // Mostrar mensaje de carga
            const saveButton = document.querySelector('#productModal .btn-primary');
            const originalText = saveButton.innerHTML;
            saveButton.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Guardando...';
            saveButton.disabled = true;
            
            // Validar campos requeridos
            const name = formData.get('name');
            const price = formData.get('price');
            const stock = formData.get('stock');
            const category = formData.get('category');
            
            if (!name || !price || !stock || !category) {
                alert('Por favor complete todos los campos requeridos');
                saveButton.innerHTML = originalText;
                saveButton.disabled = false;
                return;
            }
            
            // Renombrar category a category_id
            formData.append('category_id', category);
            formData.delete('category');
            
            // Validar imagen si se está subiendo
            const imageInput = document.getElementById('image');
            if (imageInput.files.length > 0) {
                const file = imageInput.files[0];
                if (file.size > 2 * 1024 * 1024) {
                    alert('La imagen no debe exceder los 2MB');
                    saveButton.innerHTML = originalText;
                    saveButton.disabled = false;
                    return;
                }
            }
            
            fetch('products.php', {
                method: 'POST',
                body: formData
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                return response.text();
            })
            .then(text => {
                try {
                    const data = JSON.parse(text);
                    if (data.success) {
                        // Cerrar el modal
                        const modal = bootstrap.Modal.getInstance(document.getElementById('productModal'));
                        modal.hide();
                        
                        // Recargar la página para mostrar el nuevo producto
                        window.location.reload();
                    } else {
                        throw new Error(data.message || 'Error al guardar el producto');
                    }
                } catch (e) {
                    if (text.includes('{"success":false')) {
                        const errorMatch = text.match(/"message":"([^"]+)"/);
                        const errorMessage = errorMatch ? errorMatch[1] : 'Error desconocido';
                        throw new Error(errorMessage);
                    } else {
                        console.error('Error parsing response:', text);
                        throw new Error('Error al procesar la respuesta del servidor');
                    }
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error al guardar el producto: ' + error.message);
            })
            .finally(() => {
                // Restaurar el botón
                saveButton.innerHTML = originalText;
                saveButton.disabled = false;
            });
        }
    </script>
</body>
</html> 