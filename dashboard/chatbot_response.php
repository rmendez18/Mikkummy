<?php
require_once '../config/database.php';
require_once 'check_session_dashboard.php';

header('Content-Type: application/json');

// Cache de respuestas para mejorar el rendimiento
$responseCache = [];

// Función para generar una respuesta natural
function generateResponse($message, $userName) {
    global $responseCache;
    
    // Generar una clave única para el cache
    $cacheKey = md5($message . $userName);
    
    // Verificar si la respuesta está en cache
    if (isset($responseCache[$cacheKey])) {
        return $responseCache[$cacheKey];
    }
    
    // Convertir el mensaje a minúsculas y eliminar caracteres especiales
    $message = mb_strtolower(trim($message), 'UTF-8');
    $message = preg_replace('/[^\p{L}\p{N}\s]/u', '', $message);
    
    // Array de respuestas comunes con más variedad
    $responses = [
        'saludo' => [
            "¡Hola {$userName}! ¿En qué puedo ayudarte hoy?",
            "¡Hola! Me alegra verte por aquí, {$userName}. ¿Cómo puedo asistirte?",
            "¡Buen día {$userName}! ¿En qué puedo ayudarte?",
            "¡Hola {$userName}! ¿Qué tal tu día? ¿En qué puedo ayudarte?",
            "¡Saludos {$userName}! ¿Cómo estás? ¿En qué puedo servirte?"
        ],
        'despedida' => [
            "¡Hasta luego {$userName}! Que tengas un excelente día",
            "¡Adiós {$userName}! No dudes en volver si necesitas algo más",
            "¡Hasta pronto {$userName}! Fue un placer ayudarte",
            "¡Que tengas un buen día {$userName}! Estoy aquí si necesitas algo más",
            "¡Nos vemos pronto {$userName}! No dudes en contactarme si tienes más preguntas"
        ],
        'gracias' => [
            "¡De nada {$userName}! Me alegra haber podido ayudarte",
            "¡Es un placer {$userName}! ¿Hay algo más en lo que pueda ayudarte?",
            "¡Para eso estamos {$userName}! ¿Necesitas algo más?",
            "¡Gracias a ti {$userName}! ¿Hay algo más que quieras saber?",
            "¡Me alegra haber sido útil {$userName}! ¿Necesitas ayuda con algo más?"
        ],
        'membresia' => [
            "¡Claro {$userName}! Nuestras membresías te dan acceso a servicios exclusivos. ¿Te gustaría conocer más detalles?",
            "¡Por supuesto {$userName}! Tenemos diferentes planes de membresía. ¿Cuál te interesa conocer?",
            "¡Con gusto te explico {$userName}! Nuestras membresías incluyen beneficios especiales. ¿Quieres que te cuente más?",
            "¡Hola {$userName}! Nuestras membresías ofrecen grandes beneficios. ¿Te gustaría conocer los planes disponibles?",
            "¡Claro que sí {$userName}! Tenemos varios planes de membresía. ¿Cuál te gustaría conocer primero?"
        ],
        'veterinario' => [
            "¡Hola {$userName}! Nuestros veterinarios están disponibles para atenderte. ¿En qué puedo ayudarte?",
            "¡Claro {$userName}! Tenemos excelentes veterinarios. ¿Qué necesitas saber?",
            "¡Por supuesto {$userName}! Nuestros veterinarios están para ayudarte. ¿Qué te gustaría consultar?",
            "¡Hola {$userName}! Nuestros veterinarios están listos para atenderte. ¿Qué necesitas?",
            "¡Con gusto te ayudo {$userName}! ¿Qué te gustaría saber sobre nuestros veterinarios?"
        ],
        'default' => [
            "Entiendo tu pregunta {$userName}. ¿Podrías darme más detalles para ayudarte mejor?",
            "Interesante consulta {$userName}. ¿Te gustaría que profundicemos en ese tema?",
            "Gracias por tu mensaje {$userName}. ¿Hay algo específico que te gustaría saber?",
            "Entiendo tu interés {$userName}. ¿Podrías especificar un poco más para ayudarte mejor?",
            "Gracias por contactarnos {$userName}. ¿Qué te gustaría saber específicamente?"
        ]
    ];

    // Palabras clave para cada tipo de mensaje
    $keywords = [
        'saludo' => ['hola', 'buenos días', 'buenas', 'saludos', 'buen día', 'buenas tardes', 'buenas noches'],
        'despedida' => ['adiós', 'hasta luego', 'chao', 'hasta pronto', 'nos vemos', 'bye'],
        'gracias' => ['gracias', 'muchas gracias', 'te lo agradezco', 'thank you', 'thanks'],
        'membresia' => ['membresía', 'membresia', 'plan', 'planes', 'beneficios', 'precio', 'costo'],
        'veterinario' => ['veterinario', 'doctor', 'consulta', 'cita', 'médico', 'medico', 'atención', 'atencion']
    ];

    // Determinar el tipo de mensaje
    $type = 'default';
    foreach ($keywords as $key => $words) {
        foreach ($words as $word) {
            if (strpos($message, $word) !== false) {
                $type = $key;
                break 2;
            }
        }
    }

    // Seleccionar una respuesta aleatoria del tipo correspondiente
    $responseArray = $responses[$type];
    $response = $responseArray[array_rand($responseArray)];

    // Guardar en cache
    $responseCache[$cacheKey] = [
        'success' => true,
        'message' => $response
    ];

    return $responseCache[$cacheKey];
}

// Procesar la solicitud
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $data = json_decode(file_get_contents('php://input'), true);
        
        if (!isset($data['message']) || !isset($data['userName'])) {
            throw new Exception('Faltan datos requeridos');
        }

        // Validar y sanitizar los datos
        $message = filter_var($data['message'], FILTER_SANITIZE_STRING);
        $userName = filter_var($data['userName'], FILTER_SANITIZE_STRING);

        if (empty($message) || empty($userName)) {
            throw new Exception('Los datos no pueden estar vacíos');
        }

        $response = generateResponse($message, $userName);
        echo json_encode($response);

    } catch (Exception $e) {
        error_log("Error en chatbot_response.php: " . $e->getMessage());
        echo json_encode([
            'success' => false,
            'error' => 'Error al procesar la solicitud'
        ]);
    }
} else {
    echo json_encode([
        'success' => false,
        'error' => 'Método no permitido'
    ]);
} 