<?php
// Configurar el archivo de log personalizado
ini_set('log_errors', 1);
ini_set('error_log', dirname(__FILE__) . '/logs/app.log');

// Deshabilitar la salida de errores al navegador
ini_set('display_errors', 0);
error_reporting(E_ALL);

// Iniciar el buffer de salida
ob_start();

session_start();
require_once 'config/database.php';

// Asegurarse de que la respuesta sea JSON
header('Content-Type: application/json');

// Función para enviar respuesta JSON y terminar
function sendJsonResponse($success, $message, $data = null) {
    $response = [
        'success' => $success,
        'message' => $message
    ];
    if ($data !== null) {
        $response['data'] = $data;
    }
    echo json_encode($response);
    exit;
}

// Función para crear directorio de forma segura
function createDirectorySecure($path) {
    if (!file_exists($path)) {
        $oldmask = umask(0);
        $result = @mkdir($path, 0777, true);
        umask($oldmask);
        if (!$result) {
            error_log("Error al crear directorio: " . $path . " - " . error_get_last()['message']);
            return false;
        }
    }
    return is_writable($path);
}

// Verificar si el usuario está autenticado
if (!isset($_SESSION['user_id'])) {
    error_log("Intento de acceso sin autenticación");
    sendJsonResponse(false, 'Usuario no autenticado');
}

// Verificar si se recibieron los datos del formulario
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    error_log("Método no permitido: " . $_SERVER['REQUEST_METHOD']);
    sendJsonResponse(false, 'Método no permitido');
}

try {
    error_log("Iniciando proceso de agregar mascota para usuario: " . $_SESSION['user_id']);
    
    // Obtener los datos del formulario
    $pet_name = $_POST['pet_name'] ?? '';
    $pet_type = $_POST['pet_type'] ?? '';
    $pet_breed = $_POST['pet_breed'] ?? '';
    $pet_birthdate = $_POST['pet_birthdate'] ?? '';
    $pet_gender = $_POST['pet_gender'] ?? '';
    $pet_weight = $_POST['pet_weight'] ?? '';
    $pet_size = $_POST['pet_size'] ?? '';
    $pet_age = $_POST['pet_age'] ?? '';
    $owner_city = $_POST['owner_city'] ?? '';
    $owner_country = $_POST['owner_country'] ?? '';
    $owner_address = $_POST['owner_address'] ?? '';
    $owner_phone = $_POST['owner_phone'] ?? '';

    // Validar campos requeridos
    $required_fields = ['pet_name', 'pet_type', 'pet_breed', 'pet_birthdate', 'pet_gender', 'pet_weight', 'pet_size', 'pet_age'];
    foreach ($required_fields as $field) {
        if (empty($_POST[$field])) {
            error_log("Campo requerido faltante: " . $field);
            sendJsonResponse(false, "El campo {$field} es requerido");
        }
    }

    // Procesar la imagen si se subió una
    $photo = null;
    if (isset($_FILES['pet_photo']) && $_FILES['pet_photo']['error'] !== UPLOAD_ERR_NO_FILE) {
        error_log("Procesando imagen de mascota...");
        
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
        $max_size = 5 * 1024 * 1024; // 5MB

        // Verificar si hay un error en la subida
        if ($_FILES['pet_photo']['error'] !== UPLOAD_ERR_OK) {
            $error_messages = [
                UPLOAD_ERR_INI_SIZE => 'El archivo excede el tamaño máximo permitido por PHP',
                UPLOAD_ERR_FORM_SIZE => 'El archivo excede el tamaño máximo permitido por el formulario',
                UPLOAD_ERR_PARTIAL => 'El archivo solo se subió parcialmente',
                UPLOAD_ERR_NO_TMP_DIR => 'Falta la carpeta temporal',
                UPLOAD_ERR_CANT_WRITE => 'No se pudo escribir el archivo en el servidor',
                UPLOAD_ERR_EXTENSION => 'Una extensión de PHP detuvo la subida del archivo'
            ];
            $error_message = $error_messages[$_FILES['pet_photo']['error']] ?? 'Error desconocido al subir el archivo';
            error_log("Error en la subida del archivo: " . $error_message);
            sendJsonResponse(false, $error_message);
        }

        // Verificar el tipo MIME real del archivo
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime_type = finfo_file($finfo, $_FILES['pet_photo']['tmp_name']);
        finfo_close($finfo);

        error_log("Tipo MIME del archivo: " . $mime_type);

        if (!in_array($mime_type, $allowed_types)) {
            error_log("Tipo de archivo no permitido: " . $mime_type);
            sendJsonResponse(false, 'Tipo de archivo no permitido. Solo se permiten JPG, PNG y GIF');
        }

        if ($_FILES['pet_photo']['size'] > $max_size) {
            error_log("Archivo demasiado grande: " . $_FILES['pet_photo']['size'] . " bytes");
            sendJsonResponse(false, 'El archivo es demasiado grande. Tamaño máximo: 5MB');
        }

        // Crear y verificar el directorio de uploads
        $base_upload_dir = dirname(__FILE__) . '/uploads';
        $pet_images_dir = $base_upload_dir . '/pet_images';
        
        error_log("Verificando directorios de upload...");
        error_log("Base upload dir: " . $base_upload_dir);
        error_log("Pet images dir: " . $pet_images_dir);
        
        // Crear directorios si no existen
        if (!createDirectorySecure($base_upload_dir) || !createDirectorySecure($pet_images_dir)) {
            error_log("No se pueden crear los directorios necesarios en: " . $base_upload_dir);
            sendJsonResponse(false, 'Error al crear los directorios necesarios');
        }

        // Generar nombre único para el archivo
        $file_extension = strtolower(pathinfo($_FILES['pet_photo']['name'], PATHINFO_EXTENSION));
        $photo = uniqid() . '.' . $file_extension;
        $upload_path = $pet_images_dir . '/' . $photo;

        error_log("Intentando guardar archivo en: " . $upload_path);

        // Intentar mover el archivo
        if (!@move_uploaded_file($_FILES['pet_photo']['tmp_name'], $upload_path)) {
            $error = error_get_last();
            error_log("Error al mover archivo: " . ($error ? $error['message'] : 'Error desconocido'));
            error_log("Permisos del directorio destino: " . substr(sprintf('%o', fileperms($pet_images_dir)), -4));
            sendJsonResponse(false, 'Error al guardar la imagen. Por favor, intente de nuevo.');
        }

        // Verificar que el archivo se haya guardado
        if (!file_exists($upload_path)) {
            error_log("El archivo no existe después de moverlo: " . $upload_path);
            sendJsonResponse(false, 'Error al verificar el archivo guardado');
        }

        // Intentar establecer permisos del archivo
        @chmod($upload_path, 0644);
        error_log("Archivo guardado exitosamente: " . $upload_path);
    }

    // Validar que la imagen es obligatoria
    if (empty($photo)) {
        error_log("Imagen de mascota no proporcionada");
        sendJsonResponse(false, 'La imagen de la mascota es obligatoria. Por favor, selecciona una imagen.');
    }

    error_log("Preparando para insertar en la base de datos...");

    // Insertar la mascota en la base de datos
    $stmt = $conn->prepare("
        INSERT INTO pets (
            user_id, name, type, breed, birthdate, gender, weight, size, age, 
            owner_city, owner_country, owner_address, owner_phone, photo, created_at
        ) VALUES (
            ?, ?, ?, ?, ?, ?, ?, ?, ?, 
            ?, ?, ?, ?, ?, NOW()
        )
    ");

    $stmt->execute([
        $_SESSION['user_id'], $pet_name, $pet_type, $pet_breed, $pet_birthdate, $pet_gender, 
        $pet_weight, $pet_size, $pet_age, 
        $owner_city, $owner_country, $owner_address, $owner_phone, $photo
    ]);

    error_log("Mascota agregada exitosamente a la base de datos");
    sendJsonResponse(true, 'Mascota agregada correctamente', ['photo' => $photo]);

} catch (PDOException $e) {
    error_log("Error en la base de datos: " . $e->getMessage());
    sendJsonResponse(false, 'Error al agregar la mascota: ' . $e->getMessage());
} catch (Exception $e) {
    error_log("Error general: " . $e->getMessage());
    sendJsonResponse(false, 'Error inesperado: ' . $e->getMessage());
}

// Limpiar cualquier salida pendiente
ob_end_clean();
?> 