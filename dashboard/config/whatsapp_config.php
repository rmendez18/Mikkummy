<?php
// Configuración de la API de WhatsApp Business Cloud
define('WHATSAPP_API_TOKEN', 'TU_TOKEN_AQUI'); // Reemplazar con tu token de acceso
define('WHATSAPP_PHONE_NUMBER_ID', 'TU_PHONE_NUMBER_ID'); // Reemplazar con tu ID de número de teléfono
define('WHATSAPP_API_VERSION', 'v17.0');
define('WHATSAPP_API_URL', 'https://graph.facebook.com/' . WHATSAPP_API_VERSION);

// Configuración de la base de datos para logs
define('WHATSAPP_LOGS_TABLE', 'whatsapp_logs');

// Configuración de seguridad
define('WHATSAPP_WEBHOOK_SECRET', 'TU_WEBHOOK_SECRET'); // Reemplazar con tu secreto de webhook

// Configuración de caché
define('WHATSAPP_CACHE_DURATION', 3600); // 1 hora en segundos

// Configuración de reintentos
define('WHATSAPP_MAX_RETRIES', 3);
define('WHATSAPP_RETRY_DELAY', 1000); // 1 segundo en milisegundos 