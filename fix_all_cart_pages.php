<?php
/**
 * Script para corregir el carrito en todas las páginas
 * Corrige: index.php, blog.php, contact.php
 */

echo "<h1>Corrección del Carrito en Todas las Páginas</h1>";

// Función para corregir un archivo específico
function fixCartInFile($filename) {
    if (!file_exists($filename)) {
        echo "✗ $filename no existe<br>";
        return false;
    }
    
    $content = file_get_contents($filename);
    
    // Reemplazar las funciones del carrito que usan localStorage
    $oldCartFunctions = [
        // Event listener antiguo
        'document.getElementById(\'offcanvasCart\').addEventListener(\'show.bs.offcanvas\', function () {
    updateCart();
});',
        
        // Función addToCart con localStorage
        'async function addToCart(item) {
            try {
                let cart = JSON.parse(localStorage.getItem(\'cart\')) || [];
                
                // Verificar si el item ya está en el carrito
                const existingItem = cart.find(cartItem => cartItem.id === item.id);
                
                if (existingItem) {
                    await Swal.fire({
                        icon: \'warning\',
                        title: \'Atención\',
                        text: \'Este item ya está en tu carrito\'
                    });
                    return;
                }

                // Agregar el item al carrito
                cart.push(item);

                // Guardar el carrito actualizado
                localStorage.setItem(\'cart\', JSON.stringify(cart));

                // Actualizar el contador y la visualización
                updateCartCounter();
                updateCartDisplay();

                // Mostrar mensaje de éxito
                await Swal.fire({
                    icon: \'success\',
                    title: \'¡Item agregado!\',
                    text: \'El item ha sido agregado a tu carrito\',
                    timer: 1500,
                    showConfirmButton: false
                });

                return true;
            } catch (error) {
                console.error(\'Error al agregar al carrito:\', error);
                await Swal.fire(\'Error\', \'Error al agregar el item al carrito\', \'error\');
                return false;
            }
        }',
        
        // Función updateCartCounter con localStorage
        'function updateCartCounter() {
            const cart = JSON.parse(localStorage.getItem(\'cart\')) || [];
            const cartCounters = document.querySelectorAll(\'.cart-count\');
            cartCounters.forEach(counter => {
                counter.textContent = cart.length;
                counter.style.display = cart.length > 0 ? \'block\' : \'none\';
            });
        }',
        
        // Función updateCartDisplay con localStorage
        'async function updateCartDisplay() {
            try {
                const cart = JSON.parse(localStorage.getItem(\'cart\')) || [];
                const cartItems = document.getElementById(\'cart-items\');
                const cartTotal = document.getElementById(\'cart-total\');
                
                // Calcular el total correctamente
                const total = cart.reduce((sum, item) => {
                    const price = parseFloat(item.price) || 0;
                    return sum + price;
                }, 0);

                // Actualizar los items del carrito
                if (cartItems) {
                    if (cart.length > 0) {
                        cartItems.innerHTML = cart.map(item => `
                            <div class="list-group-item">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="mb-0">${item.name || \'Producto\'}</h6>
                                        <small class="text-muted">${item.description || \'\'}</small>
                                        ${item.type === \'membership\' ? 
                                            `<small class="text-muted d-block">Duración: ${item.duration} días</small>` : 
                                            `<small class="text-muted d-block">Cantidad: ${item.quantity || 1}</small>`
                                        }
                                    </div>
                                    <div class="d-flex align-items-center">
                                        <span class="fw-bold me-3">$${parseFloat(item.price || 0).toFixed(2)}</span>
                                        <button class="btn btn-outline-danger btn-sm" onclick="removeFromCart(\'${item.id}\')">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        `).join(\'\');
                    } else {
                        cartItems.innerHTML = \'<p class="text-center text-muted">No hay items en el carrito</p>\';
                    }
                }

                if (cartTotal) {
                    cartTotal.textContent = `$${total.toFixed(2)}`;
                }
            } catch (error) {
                console.error(\'Error al actualizar la visualización del carrito:\', error);
            }
        }',
        
        // Inicialización antigua
        'document.addEventListener(\'DOMContentLoaded\', function() {
            updateCartCounter();
            updateCartDisplay();
        });'
    ];
    
    $newCartFunctions = [
        // Event listener nuevo
        'document.addEventListener(\'DOMContentLoaded\', function() {
    const offcanvasCart = document.getElementById(\'offcanvasCart\');
    if (offcanvasCart) {
        offcanvasCart.addEventListener(\'show.bs.offcanvas\', function () {
            // Cargar los items del carrito cuando se abre
            if (typeof updateCartContent === \'function\') {
                updateCartContent();
            }
        });
        
        // Corregir el problema de cierre doble
        offcanvasCart.addEventListener(\'hidden.bs.offcanvas\', function () {
            // Asegurar que el offcanvas esté completamente cerrado
            const backdrop = document.querySelector(\'.offcanvas-backdrop\');
            if (backdrop) {
                backdrop.remove();
            }
        });
    }
    
    // Inicializar el carrito cuando se carga la página
    if (typeof updateCartContent === \'function\') {
        updateCartContent();
    }
    if (typeof updateCartCounter === \'function\') {
        updateCartCounter();
    }
});',
        
        // Función addToCart nueva
        'async function addToCart(productId, quantity = 1) {
    try {
        const response = await fetch(\'ajax/cart_operations.php\', {
            method: \'POST\',
            headers: {
                \'Content-Type\': \'application/x-www-form-urlencoded\',
            },
            body: `action=addToCart&productId=${productId}&quantity=${quantity}`
        });

        const data = await response.json();
        
        if (data.success) {
            // Actualizar contadores y visualización
            if (typeof updateCartCounter === \'function\') {
                updateCartCounter();
            }
            if (typeof updateCartContent === \'function\') {
                updateCartContent();
            }
            updateCartCounters();

            // Mostrar mensaje de éxito
            if (typeof Swal !== \'undefined\') {
                await Swal.fire({
                    icon: \'success\',
                    title: \'¡Producto agregado!\',
                    text: \'El producto ha sido agregado a tu carrito\',
                    timer: 1500,
                    showConfirmButton: false
                });
            }
            return true;
        } else {
            if (typeof Swal !== \'undefined\') {
                await Swal.fire({
                    icon: \'error\',
                    title: \'Error\',
                    text: data.message || \'Error al agregar el producto al carrito\'
                });
            }
            return false;
        }
    } catch (error) {
        console.error(\'Error al agregar al carrito:\', error);
        if (typeof Swal !== \'undefined\') {
            await Swal.fire(\'Error\', \'Error al agregar el producto al carrito\', \'error\');
        }
        return false;
    }
}',
        
        // Función updateCartCounter nueva
        'async function updateCartCounter() {
    try {
        const response = await fetch(\'get_cart_count.php\', {
            method: \'GET\',
            headers: {
                \'Content-Type\': \'application/json\',
            }
        });
        
        const data = await response.json();
        if (data.success) {
            const cartCountElements = document.querySelectorAll(\'.cart-count\');
            cartCountElements.forEach(element => {
                element.textContent = data.count;
                element.style.display = data.count > 0 ? \'flex\' : \'none\';
            });
        }
    } catch (error) {
        console.error(\'Error al obtener contador del carrito:\', error);
    }
}',
        
        // Función updateCartDisplay nueva
        'function updateCartDisplay() {
    if (typeof updateCartContent === \'function\') {
        updateCartContent();
    }
}',
        
        // Inicialización nueva
        'document.addEventListener(\'DOMContentLoaded\', function() {
    updateCartCounters();
    if (typeof updateCartCounter === \'function\') {
        updateCartCounter();
    }
    if (typeof updateCartContent === \'function\') {
        updateCartContent();
    }
});'
    ];
    
    // Reemplazar las funciones
    for ($i = 0; $i < count($oldCartFunctions); $i++) {
        $content = str_replace($oldCartFunctions[$i], $newCartFunctions[$i], $content);
    }
    
    // Agregar funciones adicionales si no existen
    $additionalFunctions = '
// Función para actualizar el contador del carrito desde la base de datos
async function updateCartCounters() {
    try {
        const response = await fetch(\'get_cart_count.php\', {
            method: \'GET\',
            headers: {
                \'Content-Type\': \'application/json\',
            }
        });
        
        const data = await response.json();
        const count = data.success ? data.count : 0;
        
        const mobileCartCount = document.getElementById(\'mobileCartCount\');
        const desktopCartCount = document.getElementById(\'desktopCartCount\');
        
        if (mobileCartCount) {
            mobileCartCount.textContent = count;
            mobileCartCount.style.display = count > 0 ? \'block\' : \'none\';
        }
        
        if (desktopCartCount) {
            desktopCartCount.textContent = count;
            desktopCartCount.style.display = count > 0 ? \'block\' : \'none\';
        }
    } catch (error) {
        console.error(\'Error al actualizar contadores del carrito:\', error);
    }
}

// Función para remover del carrito usando la base de datos
async function removeFromCart(productId) {
    try {
        const response = await fetch(\'ajax/cart_operations.php\', {
            method: \'POST\',
            headers: {
                \'Content-Type\': \'application/x-www-form-urlencoded\',
            },
            body: `action=removeFromCart&productId=${productId}`
        });

        const data = await response.json();
        
        if (data.success) {
            // Actualizar contadores y visualización
            if (typeof updateCartCounter === \'function\') {
                updateCartCounter();
            }
            if (typeof updateCartContent === \'function\') {
                updateCartContent();
            }
            updateCartCounters();

            // Mostrar mensaje de éxito
            if (typeof Swal !== \'undefined\') {
                await Swal.fire({
                    icon: \'success\',
                    title: \'Producto removido\',
                    text: \'El producto ha sido removido del carrito\',
                    timer: 1500,
                    showConfirmButton: false
                });
            }
            return true;
        } else {
            if (typeof Swal !== \'undefined\') {
                await Swal.fire({
                    icon: \'error\',
                    title: \'Error\',
                    text: data.message || \'Error al remover el producto del carrito\'
                });
            }
            return false;
        }
    } catch (error) {
        console.error(\'Error al remover del carrito:\', error);
        if (typeof Swal !== \'undefined\') {
            await Swal.fire(\'Error\', \'Error al remover el producto del carrito\', \'error\');
        }
        return false;
    }
}

// Función para actualizar cantidad en el carrito
async function updateQuantity(productId, change) {
    try {
        const response = await fetch(\'ajax/cart_operations.php\', {
            method: \'POST\',
            headers: {
                \'Content-Type\': \'application/x-www-form-urlencoded\',
            },
            body: `action=updateQuantity&productId=${productId}&change=${change}`
        });

        const data = await response.json();
        
        if (data.success) {
            // Actualizar contadores y visualización
            if (typeof updateCartCounter === \'function\') {
                updateCartCounter();
            }
            if (typeof updateCartContent === \'function\') {
                updateCartContent();
            }
            updateCartCounters();
            return true;
        } else {
            if (typeof Swal !== \'undefined\') {
                await Swal.fire({
                    icon: \'error\',
                    title: \'Error\',
                    text: data.message || \'Error al actualizar la cantidad\'
                });
            }
            return false;
        }
    } catch (error) {
        console.error(\'Error al actualizar cantidad:\', error);
        if (typeof Swal !== \'undefined\') {
            await Swal.fire(\'Error\', \'Error al actualizar la cantidad\', \'error\');
        }
        return false;
    }
}';
    
    // Agregar las funciones adicionales antes del cierre del último script
    $lastScriptPos = strrpos($content, '</script>');
    if ($lastScriptPos !== false) {
        $content = substr($content, 0, $lastScriptPos) . $additionalFunctions . substr($content, $lastScriptPos);
    }
    
    // Guardar el archivo corregido
    if (file_put_contents($filename, $content)) {
        echo "✓ $filename corregido<br>";
        return true;
    } else {
        echo "✗ Error al corregir $filename<br>";
        return false;
    }
}

// Corregir cada archivo
echo "<h2>Corrigiendo archivos:</h2>";

$files_to_fix = ['index.php', 'blog.php', 'contact.php'];
$fixed_count = 0;

foreach ($files_to_fix as $file) {
    if (fixCartInFile($file)) {
        $fixed_count++;
    }
}

echo "<h2>Resumen:</h2>";
echo "<div style='background: #d4edda; padding: 15px; border-radius: 5px;'>";
echo "<strong>✓ Archivos corregidos: $fixed_count de " . count($files_to_fix) . "</strong><br>";
echo "1. index.php - Funciones del carrito actualizadas para usar base de datos<br>";
echo "2. blog.php - Funciones del carrito actualizadas para usar base de datos<br>";
echo "3. contact.php - Funciones del carrito actualizadas para usar base de datos<br>";
echo "</div>";

echo "<h2>Funciones agregadas:</h2>";
echo "<ul>";
echo "<li>updateCartCounters() - Actualiza contadores desde la base de datos</li>";
echo "<li>addToCart(productId, quantity) - Agrega productos usando base de datos</li>";
echo "<li>removeFromCart(productId) - Remueve productos usando base de datos</li>";
echo "<li>updateQuantity(productId, change) - Actualiza cantidades usando base de datos</li>";
echo "<li>Event listeners para apertura y cierre correcto del offcanvas</li>";
echo "</ul>";

echo "<h2>Próximos pasos:</h2>";
echo "<div style='background: #fff3cd; padding: 15px; border-radius: 5px;'>";
echo "<strong>Para verificar las correcciones:</strong><br>";
echo "1. Abrir index.php, blog.php y contact.php<br>";
echo "2. Iniciar sesión como usuario<br>";
echo "3. Hacer clic en el icono del carrito<br>";
echo "4. Verificar que se muestren los productos del carrito<br>";
echo "5. Verificar que el contador coincida con los items<br>";
echo "6. Probar agregar/remover productos<br>";
echo "</div>";

echo "<br><a href='test_cart_simple.php' class='btn btn-primary'>Probar Carrito</a>";
echo "<br><a href='index.php' class='btn btn-secondary'>Ir a Index</a>";
echo "<br><a href='blog.php' class='btn btn-info'>Ir a Blog</a>";
echo "<br><a href='contact.php' class='btn btn-warning'>Ir a Contact</a>";
?> 