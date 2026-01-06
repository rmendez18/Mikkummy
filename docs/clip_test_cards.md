# Tarjetas de Prueba de Clip

## Información General
Este documento contiene las tarjetas de prueba proporcionadas por Clip para realizar pruebas de pago en modo desarrollo.

## Tarjetas que Funcionan (Status: Paid)

### Visa
- **Número**: 4766944332216006
- **Banco**: BANCO NACIONAL DE MEXICO SA
- **Tipo**: Debit
- **País**: MX

### MasterCard
- **Número**: 5215956400364553
- **Banco**: BANCOPPEL SA INSTITUCION BANCA MULTIPLE
- **Tipo**: Debit
- **País**: MX

### American Express
- **Número**: 377770358335399
- **Banco**: AEB MEXICO SA-SERVE PLATFORM
- **Tipo**: Debit
- **País**: MX

## Tarjetas que Fallan (Status: Rejected)

### Sin Fondos Suficientes
- **Visa**: 4766946633961107
- **MasterCard**: 5215956787486953
- **Amex**: 377770541774520

### No Honrar
- **Visa**: 4766942396031055
- **MasterCard**: 5215958944601201
- **Amex**: 377770520127013

### Tarjeta Restringida
- **Visa**: 4766942421754408
- **MasterCard**: 5215958126824514
- **Amex**: 377770887509613

### Excede Límite de Retiro
- **Visa**: 4766948501592253
- **MasterCard**: 5215951213724507
- **Amex**: 377770935123896

## Datos de Prueba Comunes

### Fechas de Expiración
- **Mes**: 12
- **Año**: 2025
- **CVV**: 123

### Información del Cliente
- **Nombre**: Juan Pérez
- **Email**: test@example.com
- **Teléfono**: 5512345678
- **Dirección**: Calle de Prueba 123, Ciudad de México, CDMX, 01000

## Instrucciones de Uso

1. **Modo Desarrollo**: Asegúrate de que el sistema esté en modo desarrollo
2. **Tarjeta Correcta**: Usa una de las tarjetas con status "Paid"
3. **Datos Válidos**: Completa todos los campos del formulario
4. **Pruebas de Error**: Usa las tarjetas con status "Rejected" para probar manejo de errores

## Configuración del Sistema

Para forzar el modo desarrollo, edita `config/clip_config.php`:
```php
$force_development = true; // Forzar modo desarrollo
```

## Logs de Prueba

Los logs de las pruebas se guardan en:
- `error.log` - Errores generales
- `logs/database_errors.log` - Errores de base de datos

## Comandos de Prueba

Para probar la conexión con Clip:
```bash
curl -X POST http://localhost/waggy-1.0.0v2_2/test_clip_payment.php
```

## Notas Importantes

- Las tarjetas de prueba solo funcionan en modo desarrollo
- En producción, usa tarjetas reales
- Los montos de prueba deben ser pequeños (ej: $100.00 MXN)
- Siempre verifica los logs para diagnosticar problemas 