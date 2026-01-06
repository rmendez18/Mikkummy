<?php
session_start();
require_once '../config/database.php';

// Verificar si el usuario está logueado y es un veterinario afiliado
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 5) {
    header('Location: login_vet_afi.php');
    exit;
}

// Obtener información del veterinario afiliado
try {
    $stmt = $conn->prepare("
        SELECT v.*, u.fullname, u.email 
        FROM veterinario_afiliado v 
        JOIN users u ON v.user_id = u.id 
        WHERE v.user_id = ?
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $veterinario = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$veterinario) {
        header('Location: login_vet_afi.php');
        exit;
    }
} catch (PDOException $e) {
    error_log("Error al obtener datos del veterinario: " . $e->getMessage());
    $error = "Error al cargar los datos del perfil";
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <title>Perfil Veterinario Afiliado - Waggy</title>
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
            min-height: 100vh;
        }
        
        .profile-container {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 1rem;
        }
        
        .profile-card {
            background-color: white;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        .profile-header {
            background-color: var(--primary-color);
            padding: 2rem;
            color: white;
            text-align: center;
        }
        
        .profile-image {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            border: 5px solid white;
            margin: 0 auto 1rem;
            overflow: hidden;
        }
        
        .profile-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .profile-name {
            font-size: 1.5rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
        }
        
        .profile-role {
            font-size: 1rem;
            opacity: 0.9;
        }
        
        .profile-body {
            padding: 2rem;
        }
        
        .info-section {
            margin-bottom: 2rem;
        }
        
        .info-title {
            color: var(--dark-color);
            font-size: 1.2rem;
            font-weight: 600;
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid var(--primary-color);
        }
        
        .info-item {
            display: flex;
            align-items: center;
            margin-bottom: 1rem;
        }
        
        .info-icon {
            margin-right: 1rem;
            color: var(--primary-color);
        }
        
        .info-label {
            font-weight: 500;
            color: var(--dark-color);
            min-width: 120px;
        }
        
        .info-value {
            color: #666;
        }
        
        .btn-edit {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
            border-radius: 10px;
            padding: 0.875rem 1.5rem;
            font-weight: 600;
            font-size: 1rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            transition: all 0.3s ease;
        }
        
        .btn-edit:hover {
            background-color: #ff5252;
            border-color: #ff5252;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(255, 107, 107, 0.3);
        }
        
        @media (max-width: 768px) {
            .profile-container {
                margin: 1rem auto;
            }
            
            .profile-header {
                padding: 1.5rem;
            }
            
            .profile-body {
                padding: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <div class="profile-container">
        <div class="profile-card">
            <div class="profile-header">
                <div class="profile-image">
                    <img src="<?php echo htmlspecialchars($veterinario['image_url'] ?? '../images/default-profile.jpg'); ?>" alt="Foto de perfil">
                </div>
                <h1 class="profile-name"><?php echo htmlspecialchars($veterinario['fullname']); ?></h1>
                <p class="profile-role">Veterinario Afiliado</p>
            </div>
            
            <div class="profile-body">
                <div class="info-section">
                    <h2 class="info-title">Información Personal</h2>
                    
                    <div class="info-item">
                        <iconify-icon icon="mdi:email" class="info-icon"></iconify-icon>
                        <span class="info-label">Email:</span>
                        <span class="info-value"><?php echo htmlspecialchars($veterinario['email']); ?></span>
                    </div>
                    
                    <div class="info-item">
                        <iconify-icon icon="mdi:phone" class="info-icon"></iconify-icon>
                        <span class="info-label">Teléfono:</span>
                        <span class="info-value"><?php echo htmlspecialchars($veterinario['telefono']); ?></span>
                    </div>
                    
                    <div class="info-item">
                        <iconify-icon icon="mdi:map-marker" class="info-icon"></iconify-icon>
                        <span class="info-label">Dirección:</span>
                        <span class="info-value"><?php echo htmlspecialchars($veterinario['direccion']); ?></span>
                    </div>
                </div>
                
                <div class="info-section">
                    <h2 class="info-title">Información Profesional</h2>
                    
                    <div class="info-item">
                        <iconify-icon icon="mdi:card-account-details" class="info-icon"></iconify-icon>
                        <span class="info-label">Cédula:</span>
                        <span class="info-value"><?php echo htmlspecialchars($veterinario['cedula']); ?></span>
                    </div>
                    
                    <div class="info-item">
                        <iconify-icon icon="mdi:briefcase" class="info-icon"></iconify-icon>
                        <span class="info-label">Especialidad:</span>
                        <span class="info-value"><?php echo htmlspecialchars($veterinario['especialidad']); ?></span>
                    </div>
                    
                    <div class="info-item">
                        <iconify-icon icon="mdi:calendar" class="info-icon"></iconify-icon>
                        <span class="info-label">Horario:</span>
                        <span class="info-value"><?php echo htmlspecialchars($veterinario['horario']); ?></span>
                    </div>
                </div>
                
                <div class="d-grid gap-2">
                    <a href="edit_profile_vet_afi.php" class="btn btn-primary btn-edit">
                        <iconify-icon icon="mdi:pencil" class="me-2"></iconify-icon>
                        Editar Perfil
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 