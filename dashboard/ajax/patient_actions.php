<?php
session_start();
require_once '../../config/database.php';

if (!isset($_SESSION['veterinarios_id']) || $_SESSION['veterinarios_role'] != 3) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Acceso denegado']);
    exit;
}

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
    exit;
}

$action = $_POST['action'] ?? '';

try {
    switch ($action) {
        case 'get_patient_details':
            handleGetPatientDetails($conn);
            break;
        case 'get_patient_history':
            handleGetPatientHistory($conn);
            break;
        case 'add_consultation':
            handleAddConsultation($conn);
            break;
        default:
            echo json_encode(['success' => false, 'message' => 'Acción no válida']);
            break;
    }
} catch (Exception $e) {
    error_log("Error en patient_actions.php: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error interno del servidor']);
}

function handleGetPatientDetails($conn) {
    if (!isset($_POST['patient_id'])) {
        echo json_encode(['success' => false, 'message' => 'ID de paciente requerido']);
        return;
    }

    $patient_id = intval($_POST['patient_id']);

    try {
        $stmt = $conn->prepare("
            SELECT p.*, pt.name as pet_name, pt.type as pet_type, pt.breed as pet_breed, 
                   pt.age as pet_age, pt.gender as pet_gender, pt.weight as pet_weight, pt.photo,
                   u.fullname as owner_name, u.email as owner_email, u.phone as owner_phone
            FROM patients p
            LEFT JOIN pets pt ON p.pet_id = pt.id
            LEFT JOIN users u ON p.user_id = u.id
            WHERE p.id = ?
        ");
        $stmt->execute([$patient_id]);
        $patient = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$patient) {
            echo json_encode(['success' => false, 'message' => 'Paciente no encontrado']);
            return;
        }

        echo json_encode(['success' => true, 'patient' => $patient]);

    } catch (PDOException $e) {
        error_log("Error al obtener detalles del paciente: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Error al obtener detalles del paciente']);
    }
}

function handleGetPatientHistory($conn) {
    if (!isset($_POST['patient_id'])) {
        echo json_encode(['success' => false, 'message' => 'ID de paciente requerido']);
        return;
    }

    $patient_id = intval($_POST['patient_id']);

    try {
        // Obtener información del paciente
        $stmt = $conn->prepare("
            SELECT p.*, pt.name as pet_name, pt.type as pet_type, pt.breed as pet_breed
            FROM patients p
            LEFT JOIN pets pt ON p.pet_id = pt.id
            WHERE p.id = ?
        ");
        $stmt->execute([$patient_id]);
        $patient = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$patient) {
            echo json_encode(['success' => false, 'message' => 'Paciente no encontrado']);
            return;
        }

        // Obtener historial médico
        $stmt = $conn->prepare("
            SELECT h.*, v.name as veterinarian_name, v.specialty as veterinarian_specialty
            FROM historial h
            LEFT JOIN veterinarians v ON h.veterinarian_id = v.id
            WHERE h.patient_id = ?
            ORDER BY h.consultation_date DESC
        ");
        $stmt->execute([$patient_id]);
        $history = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode([
            'success' => true, 
            'patient' => $patient,
            'history' => $history
        ]);

    } catch (PDOException $e) {
        error_log("Error al obtener historial del paciente: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Error al obtener historial del paciente']);
    }
}

function handleAddConsultation($conn) {
    // Validar campos requeridos
    $required_fields = ['patient_id', 'consultation_type', 'consultation_date'];
    foreach ($required_fields as $field) {
        if (!isset($_POST[$field]) || empty($_POST[$field])) {
            echo json_encode(['success' => false, 'message' => "Campo requerido: $field"]);
            return;
        }
    }

    $patient_id = intval($_POST['patient_id']);
    $consultation_type = $_POST['consultation_type'];
    $consultation_date = $_POST['consultation_date'];
    $symptoms = $_POST['symptoms'] ?? '';
    $diagnosis = $_POST['diagnosis'] ?? '';
    $treatment = $_POST['treatment'] ?? '';
    $prescription = $_POST['prescription'] ?? '';
    $notes = $_POST['notes'] ?? '';
    $weight = !empty($_POST['weight']) ? floatval($_POST['weight']) : null;
    $temperature = !empty($_POST['temperature']) ? floatval($_POST['temperature']) : null;
    $blood_pressure = $_POST['blood_pressure'] ?? '';
    $next_appointment = $_POST['next_appointment'] ?? null;

    try {
        // Verificar que el paciente existe
        $stmt = $conn->prepare("SELECT id FROM patients WHERE id = ?");
        $stmt->execute([$patient_id]);
        if (!$stmt->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Paciente no encontrado']);
            return;
        }

        // Insertar la consulta
        $stmt = $conn->prepare("
            INSERT INTO historial (
                patient_id, veterinarian_id, consultation_date, consultation_type,
                symptoms, diagnosis, treatment, prescription, notes,
                weight, temperature, blood_pressure, next_appointment, status
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active')
        ");

        if ($stmt->execute([
            $patient_id,
            $_SESSION['veterinarios_id'],
            $consultation_date,
            $consultation_type,
            $symptoms,
            $diagnosis,
            $treatment,
            $prescription,
            $notes,
            $weight,
            $temperature,
            $blood_pressure,
            $next_appointment
        ])) {
            echo json_encode([
                'success' => true, 
                'message' => 'Consulta agregada exitosamente',
                'consultation_id' => $conn->lastInsertId()
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error al agregar la consulta']);
        }

    } catch (PDOException $e) {
        error_log("Error al agregar consulta: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Error al agregar la consulta']);
    }
}
?>
