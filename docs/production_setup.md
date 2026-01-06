# Configuración de Producción para Clip

## Problema
El error "Could not resolve host: api.clip.mx" en modo producción indica que el sistema no puede conectarse a la API de Clip.

## Solución

### Opción 1: Usar archivo force_production.php (Recomendado)

1. En el servidor de producción, renombrar el archivo:
   ```bash
   mv config/force_production.php config/force_production.php.active
   ```

2. O crear el archivo si no existe:
   ```php
   <?php
   // Archivo para forzar modo producción
   define('FORCE_PRODUCTION_MODE', true);
   define('PRODUCTION_HOST', 'mikummy.com');
   define('PRODUCTION_API_URL', 'https://api.clip.mx');
   ?>
   ```

### Opción 2: Usar archivo production_config.php

1. En el servidor de producción, renombrar:
   ```bash
   mv config/production_config.php config/production_config.php.active
   ```

### Opción 3: Configuración manual

1. Editar `config/clip_config.php`
2. Cambiar la variable `$force_development = false;` a `$force_development = false;`
3. Asegurar que el host detectado sea correcto

## Verificación

### 1. Probar conectividad
Acceder a: `https://mikummy.com/test_production_clip.php`

### 2. Verificar logs
Revisar el archivo `logs/app.log` para ver los mensajes de configuración.

### 3. Probar DNS
```bash
nslookup api.clip.mx
ping api.clip.mx
```

## Configuración de Red

### Verificar conectividad desde el servidor
```bash
# Probar conectividad HTTP
curl -I https://api.clip.mx

# Probar resolución DNS
dig api.clip.mx

# Probar puerto 443
telnet api.clip.mx 443
```

### Configuración de firewall
Asegurar que el puerto 443 esté abierto para conexiones salientes.

### Configuración de proxy (si aplica)
Si el servidor usa proxy, configurar las variables de entorno:
```bash
export HTTP_PROXY=http://proxy:port
export HTTPS_PROXY=http://proxy:port
```

## Troubleshooting

### Error: Could not resolve host
1. Verificar conectividad de red
2. Verificar configuración DNS
3. Verificar firewall
4. Verificar proxy

### Error: Connection timeout
1. Verificar conectividad a internet
2. Verificar configuración de firewall
3. Verificar proxy

### Error: SSL/TLS
1. Verificar certificados SSL
2. Actualizar OpenSSL
3. Verificar configuración de cURL

## Logs de Debug

Los logs se guardan en:
- `logs/app.log` - Logs generales
- `logs/database_errors.log` - Errores de base de datos

Para habilitar logs detallados, agregar en `config/clip_config.php`:
```php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);
```

## Contacto

Para problemas de conectividad con Clip:
- Email: soporte@clip.mx
- Documentación: https://docs.clip.mx 