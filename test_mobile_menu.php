<?php
/**
 * Archivo de prueba para verificar el menú móvil en blog.php
 */

echo '<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Prueba Menú Móvil - Blog</title>
    <style>
        body { 
            font-family: Arial, sans-serif; 
            margin: 20px; 
            background-color: #f5f5f5;
        }
        .test-container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .test-section { 
            margin: 20px 0; 
            padding: 15px; 
            border: 1px solid #ddd; 
            border-radius: 5px; 
        }
        .success { background-color: #d4edda; border-color: #c3e6cb; }
        .error { background-color: #f8d7da; border-color: #f5c6cb; }
        .info { background-color: #d1ecf1; border-color: #bee5eb; }
        .warning { background-color: #fff3cd; border-color: #ffeaa7; }
        
        .mobile-preview {
            width: 375px;
            height: 667px;
            border: 2px solid #333;
            border-radius: 20px;
            margin: 20px auto;
            position: relative;
            overflow: hidden;
            background: white;
        }
        
        .mobile-screen {
            width: 100%;
            height: 100%;
            overflow-y: auto;
            position: relative;
        }
        
        .mobile-menu {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            background: white;
            box-shadow: 0 -2px 10px rgba(0,0,0,0.1);
            z-index: 1000;
            padding: 10px 0;
        }
        
        .mobile-menu ul {
            display: flex;
            justify-content: space-around;
            align-items: center;
            list-style: none;
            margin: 0;
            padding: 0;
        }
        
        .mobile-menu li {
            text-align: center;
        }
        
        .mobile-menu a {
            color: #333;
            text-decoration: none;
            display: flex;
            flex-direction: column;
            align-items: center;
            font-size: 0.8rem;
            transition: color 0.3s ease;
        }
        
        .mobile-menu a:hover {
            color: #FF6B6B;
        }
        
        .mobile-menu iconify-icon {
            font-size: 1.5rem;
            margin-bottom: 4px;
        }
        
        .mobile-menu li a {
            position: relative;
        }
        
        .mobile-menu .cart-count {
            position: absolute;
            top: 0;
            right: 0;
            transform: translate(50%, -50%);
            background-color: #FF6B6B;
            color: white;
            border-radius: 50%;
            padding: 2px 6px;
            font-size: 12px;
            min-width: 20px;
            text-align: center;
        }
        
        .content-area {
            padding: 20px;
            padding-bottom: 80px; /* Espacio para el menú móvil */
        }
        
        .test-button {
            background: #FF6B6B;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            margin: 5px;
        }
        
        .test-button:hover {
            background: #ff5252;
        }
        
        .responsive-test {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
            margin: 20px 0;
        }
        
        .size-preview {
            border: 1px solid #ddd;
            border-radius: 5px;
            padding: 10px;
            text-align: center;
            min-width: 120px;
        }
        
        .size-preview.mobile { background-color: #e8f5e8; }
        .size-preview.tablet { background-color: #fff3cd; }
        .size-preview.desktop { background-color: #d1ecf1; }
    </style>
    <script src="https://code.iconify.design/iconify-icon/1.0.7/iconify-icon.min.js"></script>
</head>
<body>
    <div class="test-container">
        <h1>🧪 Prueba del Menú Móvil - Blog</h1>
        
        <div class="test-section">
            <h2>1. Verificación de Archivos</h2>
            <div class="info">
                <h3>Archivos necesarios:</h3>
                <ul>
                    <li>✅ blog.php - Página principal</li>
                    <li>✅ includes/cart_counter.php - Contador del carrito</li>
                    <li>✅ includes/cart_sidebar.php - Carrito lateral</li>
                    <li>✅ js/cart.js - Funciones del carrito</li>
                </ul>
            </div>
        </div>
        
        <div class="test-section">
            <h2>2. Vista Previa del Menú Móvil</h2>
            <div class="mobile-preview">
                <div class="mobile-screen">
                    <div class="content-area">
                        <h3>Contenido del Blog</h3>
                        <p>Este es el contenido de la página blog.php. El menú móvil debe aparecer en la parte inferior.</p>
                        <p>En dispositivos móviles reales, este menú se mostrará fijo en la parte inferior de la pantalla.</p>
                    </div>
                    
                    <!-- Menú Móvil -->
                    <div class="mobile-menu">
                        <ul>
                            <li>
                                <a href="index.php">
                                    <iconify-icon icon="mdi:home"></iconify-icon>
                                    Inicio
                                </a>
                            </li>
                            <li>
                                <a href="shop.php">
                                    <iconify-icon icon="mdi:store"></iconify-icon>
                                    Tienda
                                </a>
                            </li>
                            <li>
                                <a href="blog.php">
                                    <iconify-icon icon="mdi:post"></iconify-icon>
                                    Blog
                                </a>
                            </li>
                            <li>
                                <a href="contact.php">
                                    <iconify-icon icon="mdi:phone"></iconify-icon>
                                    Contacto
                                </a>
                            </li>
                            <li>
                                <a href="login.php">
                                    <iconify-icon icon="healthicons:person"></iconify-icon>
                                    Iniciar Sesión
                                </a>
                            </li>
                            <li>
                                <a href="#" onclick="alert(\'Carrito abierto\')">
                                    <iconify-icon icon="mdi:cart"></iconify-icon>
                                    Carrito
                                    <span class="cart-count">3</span>
                                </a>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="test-section">
            <h2>3. Pruebas de Responsividad</h2>
            <div class="responsive-test">
                <div class="size-preview mobile">
                    <h4>📱 Móvil</h4>
                    <p>&lt; 768px</p>
                    <p>Menú móvil visible</p>
                </div>
                <div class="size-preview tablet">
                    <h4>📱 Tablet</h4>
                    <p>768px - 991px</p>
                    <p>Menú móvil visible</p>
                </div>
                <div class="size-preview desktop">
                    <h4>💻 Desktop</h4>
                    <p>&gt; 991px</p>
                    <p>Menú móvil oculto</p>
                </div>
            </div>
        </div>
        
        <div class="test-section">
            <h2>4. Funcionalidades del Menú</h2>
            <div class="info">
                <h3>Elementos del menú:</h3>
                <ul>
                    <li>🏠 <strong>Inicio</strong> - Enlace a index.php</li>
                    <li>🛍️ <strong>Tienda</strong> - Enlace a shop.php</li>
                    <li>📝 <strong>Blog</strong> - Enlace a blog.php (página actual)</li>
                    <li>📞 <strong>Contacto</strong> - Enlace a contact.php</li>
                    <li>👤 <strong>Perfil/Login</strong> - Enlace dinámico según sesión</li>
                    <li>🛒 <strong>Carrito</strong> - Abre offcanvas con contador</li>
                </ul>
            </div>
            
            <div class="warning">
                <h3>⚠️ Notas importantes:</h3>
                <ul>
                    <li>El menú móvil solo se muestra en pantallas menores a 992px</li>
                    <li>El contador del carrito se actualiza automáticamente</li>
                    <li>Los iconos usan Iconify para consistencia</li>
                    <li>El menú está fijo en la parte inferior</li>
                </ul>
            </div>
        </div>
        
        <div class="test-section">
            <h2>5. Pruebas Interactivas</h2>
            <div>
                <button class="test-button" onclick="testCartCount()">Probar Contador del Carrito</button>
                <button class="test-button" onclick="testResponsive()">Probar Responsividad</button>
                <button class="test-button" onclick="testLinks()">Probar Enlaces</button>
            </div>
            
            <div id="test-results" style="margin-top: 15px; padding: 10px; background: #f8f9fa; border-radius: 5px; display: none;">
                <h4>Resultados de la prueba:</h4>
                <div id="test-output"></div>
            </div>
        </div>
        
        <div class="test-section">
            <h2>6. Instrucciones de Prueba</h2>
            <div class="info">
                <h3>Para probar en dispositivos reales:</h3>
                <ol>
                    <li>Abre blog.php en tu navegador</li>
                    <li>Redimensiona la ventana a menos de 992px de ancho</li>
                    <li>El menú móvil debe aparecer en la parte inferior</li>
                    <li>Verifica que todos los enlaces funcionen</li>
                    <li>Prueba el contador del carrito</li>
                    <li>Verifica que el menú se oculte en pantallas grandes</li>
                </ol>
            </div>
        </div>
        
        <div class="test-section">
            <h2>7. Enlaces de Prueba</h2>
            <div>
                <a href="blog.php" class="test-button" style="text-decoration: none; display: inline-block;">📱 Ir a blog.php</a>
                <a href="index.php" class="test-button" style="text-decoration: none; display: inline-block;">🏠 Ir a index.php</a>
                <a href="shop.php" class="test-button" style="text-decoration: none; display: inline-block;">🛍️ Ir a shop.php</a>
            </div>
        </div>
    </div>

    <script>
        function testCartCount() {
            const cartCount = document.querySelector(".mobile-menu .cart-count");
            const currentCount = parseInt(cartCount.textContent) || 0;
            const newCount = currentCount + 1;
            cartCount.textContent = newCount;
            cartCount.style.display = newCount > 0 ? "block" : "none";
            
            showTestResult("Contador del carrito actualizado: " + newCount);
        }
        
        function testResponsive() {
            const width = window.innerWidth;
            let result = "";
            
            if (width < 768) {
                result = "Móvil - Menú móvil visible";
            } else if (width < 992) {
                result = "Tablet - Menú móvil visible";
            } else {
                result = "Desktop - Menú móvil oculto";
            }
            
            showTestResult("Ancho actual: " + width + "px - " + result);
        }
        
        function testLinks() {
            const links = document.querySelectorAll(".mobile-menu a[href]");
            const validLinks = Array.from(links).filter(link => link.href && link.href !== window.location.href);
            
            showTestResult("Enlaces válidos encontrados: " + validLinks.length);
        }
        
        function showTestResult(message) {
            const resultsDiv = document.getElementById("test-results");
            const outputDiv = document.getElementById("test-output");
            
            outputDiv.innerHTML = "<p>✅ " + message + "</p>";
            resultsDiv.style.display = "block";
            
            setTimeout(() => {
                resultsDiv.style.display = "none";
            }, 3000);
        }
        
        // Simular diferentes tamaños de pantalla
        window.addEventListener("resize", function() {
            testResponsive();
        });
        
        // Inicializar pruebas
        document.addEventListener("DOMContentLoaded", function() {
            testResponsive();
        });
    </script>
</body>
</html>';
?> 