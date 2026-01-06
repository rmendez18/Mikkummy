# Configuración de Clip - Sistema de Pagos Mikummy

## 🔧 Descripción General

Clip es el proveedor de pagos utilizado por Mikummy para procesar transacciones en línea. Este documento describe la configuración y funcionamiento del sistema de pagos.

## 🎯 Características del Sistema

### ✅ Funcionalidades Implementadas

1. **Detección Automática de Entorno**: El sistema detecta automáticamente si está en desarrollo o producción
2. **Credenciales Separadas**: Diferentes credenciales para desarrollo y producción
3. **URLs Dinámicas**: URLs de callback que cambian según el entorno
4. **Manejo de Errores**: Sistema robusto de manejo de errores y logging
5. **Modo Desarrollo**: Simulación de pagos sin procesar transacciones reales

## 🔄 Detección de Entorno

### 🌐 Lógica de Detección

El sistema detecta automáticamente el entorno basándose en el host:

```php
$host = $_SERVER['HTTP_HOST'] ?? '';
$is_production = false;

if (strpos($host, 'mikummy.com') !== false || 
    strpos($host, 'www.mikummy.com') !== false ||
    strpos($host, '.com') !== false ||
    strpos($host, '.mx') !== false) {
    $is_production = true;
}
```

### 📋 Entornos Soportados

- **Desarrollo**: `localhost`, `127.0.0.1`, etc.
- **Producción**: `mikummy.com`, `www.mikummy.com`, dominios `.com`, `.mx`

## 🔑 Configuración de Credenciales

### 🧪 Credenciales de Prueba (Desarrollo)

```php
define('CLIP_MERCHANT_ID_TEST', 'test_6009b1a0-1a89-4c93-8401-a8717ce81844');
define('CLIP_API_KEY_TEST', '4e179862-abdd-482d-9297-c8c34727d163');
define('CLIP_SECRET_KEY_TEST', 'test_secret_key');
```

### 🚀 Credenciales de Producción

```php
define('CLIP_MERCHANT_ID_PROD', 'mikummyprod');
define('CLIP_API_KEY_PROD', 'b41f4acd-e8a9-4433-9256-4c6cd514c962');
define('CLIP_SECRET_KEY_PROD', 'dabc2c92-4088-41ac-af8f-7e4f1a8e2051');
```

## 🌐 URLs de la API

### 📡 Endpoints de Clip

- **API URL**: `https://api.clip.mx`
- **Endpoint de Cargos**: `/charges`
- **URL Completa**: `https://api.clip.mx/charges`

### 🔗 URLs de Callback

#### 🏠 Desarrollo (Localhost)
```php
CLIP_SUCCESS_URL = 'http://localhost/waggy-1.0.0v2_2/payment_success.php'
CLIP_FAILURE_URL = 'http://localhost/waggy-1.0.0v2_2/payment_failure.php'
CLIP_CALLBACK_URL = 'http://localhost/waggy-1.0.0v2_2/callback.php'
CLIP_CANCEL_URL = 'http://localhost/waggy-1.0.0v2_2/payment_failure.php'
```

#### 🌍 Producción (Mikummy.com)
```php
CLIP_SUCCESS_URL = 'https://mikummy.com/payment_success.php'
CLIP_FAILURE_URL = 'https://mikummy.com/payment_failure.php'
CLIP_CALLBACK_URL = 'https://mikummy.com/callback.php'
CLIP_CANCEL_URL = 'https://mikummy.com/cancel.php'
```

## 📊 Estructura de Datos

### 💳 Datos del Cargo

```php
$clip_data = [
    'amount' => intval($total * 100), // Monto en centavos
    'currency' => 'MXN',
    'description' => "Compra: {$product_name} - Mikummy",
    'order_id' => $order_id,
    'redirect_url' => CLIP_SUCCESS_URL,
    'cancel_url' => CLIP_FAILURE_URL,
    'webhook_url' => CLIP_CALLBACK_URL,
    'customer_email' => $customer_email,
    'payment_method_types' => ['card'],
    'capture_method' => 'automatic'
];
```

### 🔐 Headers de Autenticación

```php
$headers = [
    'Authorization: Basic ' . base64_encode($clip_api_key . ':' . $clip_api_secret),
    'Content-Type: application/json',
    'Accept: application/json',
    'User-Agent: Mikummy-Payment/1.0'
];
```

## 🧪 Modo de Desarrollo

### 🎭 Características del Modo Desarrollo

1. **Simulación de Respuesta**: No se procesan pagos reales
2. **Respuesta Simulada**: Se genera una respuesta de Clip simulada
3. **Sin Redirección**: No se redirige a Clip automáticamente
4. **Logging Detallado**: Se registran todas las operaciones

### 📝 Respuesta Simulada

```php
$clip_response = [
    'id' => 'ch_' . uniqid(),
    'amount' => intval($total * 100),
    'currency' => 'MXN',
    'status' => 'pending'
];
```

## 🚀 Modo de Producción

### ⚡ Características del Modo Producción

1. **Pagos Reales**: Se procesan transacciones reales
2. **Redirección a Clip**: El usuario es redirigido a Clip para completar el pago
3. **Webhooks**: Se reciben notificaciones de Clip
4. **Seguridad SSL**: Conexiones encriptadas

### 🔄 Flujo de Pago en Producción

1. **Crear Cargo**: Se envía petición a Clip para crear el cargo
2. **Obtener URL**: Se recibe la URL de pago de Clip
3. **Redirección**: El usuario es redirigido a Clip
4. **Procesamiento**: Clip procesa el pago
5. **Callback**: Clip notifica el resultado
6. **Redirección Final**: Usuario regresa a Mikummy

## 📁 Archivos de Configuración

### 🔧 Archivos Principales

1. **`config/clip_config.php`**
   - Configuración principal de Clip
   - Detección de entorno
   - Definición de credenciales

2. **`process_direct_payment.php`**
   - Procesamiento de compras directas
   - Integración con Clip

3. **`process_payment.php`**
   - Procesamiento de compras del carrito
   - Integración con Clip

### 🧪 Archivos de Prueba

1. **`test_clip_connection.php`**
   - Prueba de conectividad con Clip
   - Verificación de credenciales
   - Diagnóstico de problemas

## 🔍 Diagnóstico de Problemas

### ❌ Errores Comunes

1. **"Could not resolve host"**
   - **Causa**: Problema de DNS o conectividad
   - **Solución**: Verificar conectividad de red

2. **"Authentication failed"**
   - **Causa**: Credenciales incorrectas
   - **Solución**: Verificar API Key y Secret Key

3. **"Invalid request"**
   - **Causa**: Datos malformados
   - **Solución**: Verificar estructura de datos

### 🛠️ Herramientas de Diagnóstico

1. **Prueba de Conectividad**:
   ```
   http://localhost/waggy-1.0.0v2_2/test_clip_connection.php
   ```

2. **Logs del Sistema**:
   - Archivo: `error.log`
   - Ubicación: Directorio raíz del proyecto

3. **Información de cURL**:
   - Versión de cURL
   - Versión de SSL
   - Configuración de red

## 🔒 Seguridad

### ✅ Medidas Implementadas

1. **SSL/TLS**: Todas las conexiones son encriptadas
2. **Autenticación**: Uso de Basic Auth con credenciales
3. **Validación**: Validación de datos antes del envío
4. **Logging Seguro**: No se registran contraseñas en logs

### 🛡️ Configuración de Seguridad

```php
curl_setopt_array($ch, [
    CURLOPT_SSL_VERIFYPEER => true,
    CURLOPT_SSL_VERIFYHOST => 2,
    CURLOPT_TIMEOUT => 30,
    CURLOPT_CONNECTTIMEOUT => 10
]);
```

## 📈 Monitoreo

### 📊 Métricas a Monitorear

1. **Tasa de Éxito**: Porcentaje de pagos exitosos
2. **Tiempo de Respuesta**: Velocidad de respuesta de Clip
3. **Errores**: Frecuencia y tipos de errores
4. **Conectividad**: Estado de la conexión con Clip

### 🔍 Logs de Monitoreo

```php
// Logs de éxito
error_log("Pago procesado exitosamente - Order ID: " . $order_id);

// Logs de error
error_log("Error en Clip: " . $error_message);

// Logs de configuración
error_log("Configuración de Clip cargada - Modo: " . CLIP_MODE);
```

## 🚀 Despliegue

### 📋 Checklist de Despliegue

- [ ] Credenciales de producción configuradas
- [ ] URLs de callback actualizadas
- [ ] SSL configurado correctamente
- [ ] Pruebas de conectividad realizadas
- [ ] Logs configurados
- [ ] Monitoreo activado

### 🔧 Configuración de Producción

1. **Verificar Credenciales**: Confirmar que las credenciales de producción son correctas
2. **Configurar URLs**: Asegurar que las URLs de callback apuntan al dominio correcto
3. **Probar Conectividad**: Ejecutar pruebas de conectividad
4. **Activar Monitoreo**: Configurar alertas de errores

## 📞 Soporte

### 🆘 En Caso de Problemas

1. **Revisar Logs**: `error.log`
2. **Ejecutar Pruebas**: `test_clip_connection.php`
3. **Verificar Configuración**: `config/clip_config.php`
4. **Contactar Soporte**: Clip o equipo técnico

### 📧 Contacto Técnico

- **Email**: atencionalcliente@mikummy.com
- **Teléfono**: +52 1 55 1234 5678
- **WhatsApp**: +52 1 55 1234 5678

---

**Versión**: 1.0  
**Última Actualización**: Enero 2025  
**Desarrollado por**: Equipo Mikummy 