<?php
// Configuración específica para producción
// Este archivo se puede incluir en producción para forzar la configuración correcta

// Forzar modo producción
define('FORCE_PRODUCTION_MODE', true);

define('CLIP_API_URL_PROD', 'https://api.clip.mx');

// URLs de producción
define('CLIP_SUCCESS_URL_PROD', 'https://mikummy.com/payment_success.php');
define('CLIP_FAILURE_URL_PROD', 'https://mikummy.com/payment_failure.php');
define('CLIP_CALLBACK_URL_PROD', 'https://mikummy.com/callback.php');
define('CLIP_CANCEL_URL_PROD', 'https://mikummy.com/cancel.php');

// Configuración de logging para producción
error_log("Configuración de producción cargada");
error_log("API URL: " . CLIP_API_URL_PROD);
?> 
