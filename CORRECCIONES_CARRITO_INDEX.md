# CORRECCIONES DEL CARRITO EN INDEX.PHP

## Problemas Identificados

1. **Contador del carrito no coincide con items mostrados**: El contador muestra un número pero el carrito lateral está vacío
2. **Carrito lateral no muestra items**: Al abrir el carrito no se cargan los productos
3. **Problema de cierre doble**: Al cerrar el carrito se queda una ventana adicional abierta

## Soluciones Aplicadas

### 1. Corregido includes/cart_counter.php ✅
- Actualizada función `updateCartCounter()` para usar base de datos
- Mejorado manejo de errores
- Agregada función global `window.updateCartCounter`

### 2. Corregido includes/cart_sidebar.php ✅
- Agregado event listener para apertura del offcanvas
- Agregado event listener para cierre del offcanvas
- Función `loadCartItems()` para cargar contenido
- Corrección del problema de backdrop

### 3. Correcciones Necesarias en index.php

#### PASO 1: Eliminar funciones duplicadas (líneas 1381-1490 aproximadamente)

Buscar y **ELIMINAR** estas funciones que usan localStorage:

```javascript
// ELIMINAR ESTAS FUNCIONES:
async function addToCart(item) { ... }
function updateCartCounter() { ... }
async function updateCartDisplay() { ... }
```

#### PASO 2: Reemplazar con nuevas funciones que usan base de datos

**AGREGAR** estas funciones después de la línea 1350:

```javascript
// Event listener para cuando se abre el offcanvas del carrito
document.addEventListener('DOMContentLoaded', function() {
    const offcanvasCart = document.getElementById('offcanvasCart');
    if (offcanvasCart) {
        offcanvasCart.addEventListener('show.bs.offcanvas', function () {
            // Cargar los items del carrito cuando se abre
            if (typeof updateCartContent === 'function') {
                updateCartContent();
            }
        });
        
        // Corregir el problema de cierre doble
        offcanvasCart.addEventListener('hidden.bs.offcanvas', function () {
            // Asegurar que el offcanvas esté completamente cerrado
            const backdrop = document.querySelector('.offcanvas-backdrop');
            if (backdrop) {
                backdrop.remove();
            }
        });
    }
    
    // Inicializar el carrito cuando se carga la página
    if (typeof updateCartContent === 'function') {
        updateCartContent();
    }
    if (typeof updateCartCounter === 'function') {
        updateCartCounter();
    }
});

// Función para actualizar el contador del carrito desde la base de datos
async function updateCartCounters() {
    try {
        const response = await fetch('get_cart_count.php', {
            method: 'GET',
            headers: {
                'Content-Type': 'application/json',
            }
        });
        
        const data = await response.json();
        const count = data.success ? data.count : 0;
        
        const mobileCartCount = document.getElementById('mobileCartCount');
        const desktopCartCount = document.getElementById('desktopCartCount');
        
        if (mobileCartCount) {
            mobileCartCount.textContent = count;
            mobileCartCount.style.display = count > 0 ? 'block' : 'none';
        }
        
        if (desktopCartCount) {
            desktopCartCount.textContent = count;
            desktopCartCount.style.display = count > 0 ? 'block' : 'none';
        }
    } catch (error) {
        console.error('Error al actualizar contadores del carrito:', error);
    }
}

// Función para agregar al carrito usando la base de datos
async function addToCart(productId, quantity = 1) {
    try {
        const response = await fetch('ajax/cart_operations.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `action=addToCart&productId=${productId}&quantity=${quantity}`
        });

        const data = await response.json();
        
        if (data.success) {
            // Actualizar contadores y visualización
            if (typeof updateCartCounter === 'function') {
                updateCartCounter();
            }
            if (typeof updateCartContent === 'function') {
                updateCartContent();
            }
            updateCartCounters();

            // Mostrar mensaje de éxito
            if (typeof Swal !== 'undefined') {
                await Swal.fire({
                    icon: 'success',
                    title: '¡Producto agregado!',
                    text: 'El producto ha sido agregado a tu carrito',
                    timer: 1500,
                    showConfirmButton: false
                });
            }
            return true;
        } else {
            if (typeof Swal !== 'undefined') {
                await Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: data.message || 'Error al agregar el producto al carrito'
                });
            }
            return false;
        }
    } catch (error) {
        console.error('Error al agregar al carrito:', error);
        if (typeof Swal !== 'undefined') {
            await Swal.fire('Error', 'Error al agregar el producto al carrito', 'error');
        }
        return false;
    }
}

// Función para remover del carrito usando la base de datos
async function removeFromCart(productId) {
    try {
        const response = await fetch('ajax/cart_operations.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `action=removeFromCart&productId=${productId}`
        });

        const data = await response.json();
        
        if (data.success) {
            // Actualizar contadores y visualización
            if (typeof updateCartCounter === 'function') {
                updateCartCounter();
            }
            if (typeof updateCartContent === 'function') {
                updateCartContent();
            }
            updateCartCounters();

            // Mostrar mensaje de éxito
            if (typeof Swal !== 'undefined') {
                await Swal.fire({
                    icon: 'success',
                    title: 'Producto removido',
                    text: 'El producto ha sido removido del carrito',
                    timer: 1500,
                    showConfirmButton: false
                });
            }
            return true;
        } else {
            if (typeof Swal !== 'undefined') {
                await Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: data.message || 'Error al remover el producto del carrito'
                });
            }
            return false;
        }
    } catch (error) {
        console.error('Error al remover del carrito:', error);
        if (typeof Swal !== 'undefined') {
            await Swal.fire('Error', 'Error al remover el producto del carrito', 'error');
        }
        return false;
    }
}

// Función para actualizar cantidad en el carrito
async function updateQuantity(productId, change) {
    try {
        const response = await fetch('ajax/cart_operations.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `action=updateQuantity&productId=${productId}&change=${change}`
        });

        const data = await response.json();
        
        if (data.success) {
            // Actualizar contadores y visualización
            if (typeof updateCartCounter === 'function') {
                updateCartCounter();
            }
            if (typeof updateCartContent === 'function') {
                updateCartContent();
            }
            updateCartCounters();
            return true;
        } else {
            if (typeof Swal !== 'undefined') {
                await Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: data.message || 'Error al actualizar la cantidad'
                });
            }
            return false;
        }
    } catch (error) {
        console.error('Error al actualizar cantidad:', error);
        if (typeof Swal !== 'undefined') {
            await Swal.fire('Error', 'Error al actualizar la cantidad', 'error');
        }
        return false;
    }
}

// Inicializar el carrito al cargar la página
document.addEventListener('DOMContentLoaded', function() {
    updateCartCounters();
    if (typeof updateCartCounter === 'function') {
        updateCartCounter();
    }
    if (typeof updateCartContent === 'function') {
        updateCartContent();
    }
});
```

## Verificación de Correcciones

### Para Desarrollo:
1. Abrir `index.php` en el navegador
2. Iniciar sesión como usuario
3. Agregar un producto al carrito
4. Verificar que el contador se actualice
5. Hacer clic en el icono del carrito
6. Verificar que se muestren los items
7. Cerrar el carrito y verificar que no quede ventana adicional

### Para Producción:
1. Aplicar las mismas correcciones
2. Probar en el servidor de producción
3. Verificar que todas las funciones funcionen correctamente

## Archivos Modificados

- ✅ `includes/cart_counter.php` - Corregido
- ✅ `includes/cart_sidebar.php` - Corregido  
- ⚠️ `index.php` - **REQUIERE CORRECCIÓN MANUAL**

## Funciones Clave

- `updateCartContent()` - Carga los items del carrito (definida en js/cart.js)
- `updateCartCounter()` - Actualiza el contador del carrito
- `addToCart(productId, quantity)` - Agrega producto al carrito
- `removeFromCart(productId)` - Remueve producto del carrito
- `updateQuantity(productId, change)` - Actualiza cantidad

## Notas Importantes

- Asegúrate de que el usuario esté logueado
- Verifica que `js/cart.js` esté incluido en index.php
- Las funciones usan `fetch()` para comunicación con el servidor
- Se mantiene compatibilidad con SweetAlert2 para notificaciones 