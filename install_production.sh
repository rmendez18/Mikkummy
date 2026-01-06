#!/bin/bash

# Script de instalación para modo producción
echo "=== Configuración de Producción para Waggy ==="

# Verificar si estamos en el directorio correcto
if [ ! -f "config/clip_config.php" ]; then
    echo "Error: No se encontró config/clip_config.php"
    echo "Ejecutar este script desde el directorio raíz del proyecto"
    exit 1
fi

# Crear archivo force_production.php
echo "Creando archivo force_production.php..."
cat > config/force_production.php << 'EOF'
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
EOF

echo "✅ Archivo force_production.php creado"

# Verificar conectividad
echo "Verificando conectividad con Clip..."
if curl -s -I https://api.clip.mx > /dev/null 2>&1; then
    echo "✅ Conectividad con Clip OK"
else
    echo "❌ Error de conectividad con Clip"
    echo "Verificar configuración de red y firewall"
fi

# Verificar DNS
echo "Verificando resolución DNS..."
if nslookup api.clip.mx > /dev/null 2>&1; then
    echo "✅ Resolución DNS OK"
else
    echo "❌ Error de resolución DNS"
fi

# Crear directorio de logs si no existe
if [ ! -d "logs" ]; then
    mkdir logs
    echo "✅ Directorio logs creado"
fi

# Verificar permisos de logs
chmod 755 logs
chmod 644 logs/*.log 2>/dev/null || true
echo "✅ Permisos de logs configurados"

# Crear archivo de prueba
echo "Creando archivo de prueba..."
cat > test_production_setup.php << 'EOF'
<?php
// Prueba de configuración de producción
require_once 'config/clip_config.php';

echo "<h2>Prueba de Configuración de Producción</h2>";
echo "<p><strong>Modo:</strong> " . CLIP_MODE . "</p>";
echo "<p><strong>API URL:</strong> " . CLIP_API_URL . "</p>";
echo "<p><strong>Merchant ID:</strong> " . CLIP_MERCHANT_ID . "</p>";

// Probar conectividad
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, CLIP_API_URL);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 10);
curl_setopt($ch, CURLOPT_NOBODY, true);

$result = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);
curl_close($ch);

if ($error) {
    echo "<p><strong>Error:</strong> " . $error . "</p>";
} else {
    echo "<p><strong>Conectividad:</strong> OK (HTTP $http_code)</p>";
}

echo "<p><strong>Configuración completada.</strong></p>";
?>
EOF

echo "✅ Archivo de prueba creado"

echo ""
echo "=== Configuración Completada ==="
echo "Para verificar la configuración, acceder a:"
echo "https://mikummy.com/test_production_setup.php"
echo ""
echo "Para ver logs detallados, revisar:"
echo "logs/app.log"
echo ""
echo "Si hay problemas, consultar:"
echo "docs/production_setup.md" 