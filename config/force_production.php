<?php
// Archivo para forzar modo producción
// Incluir este archivo en el servidor de producción antes de clip_config.php

// Forzar modo producción
define('FORCE_PRODUCTION_MODE', true);

// Configuración específica para el servidor de producción
define('PRODUCTION_HOST', 'mikummy.com');
define('PRODUCTION_API_URL', 'https://api.clip.mx');

// Log de configuración
error_log("Modo producción forzado - " . date('Y-m-d H:i:s'));
error_log("Host de producción: " . PRODUCTION_HOST);
error_log("API URL: " . PRODUCTION_API_URL);
?> 