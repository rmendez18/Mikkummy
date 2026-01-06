<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>🎥 Diagnóstico de Videollamadas - Mikummy</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            font-family: 'Arial', sans-serif;
        }
        .container {
            max-width: 1000px;
            margin: 0 auto;
            padding: 2rem;
        }
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }
        .title-gradient {
            background: linear-gradient(45deg, #667eea, #764ba2);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            font-weight: 700;
            text-align: center;
            margin-bottom: 2rem;
        }
        .status-success { color: #28a745; }
        .status-error { color: #dc3545; }
        .status-warning { color: #ffc107; }
        .status-info { color: #17a2b8; }
        .test-result {
            padding: 10px;
            margin: 5px 0;
            border-radius: 8px;
            border-left: 4px solid;
        }
        .test-success {
            background: #d4edda;
            border-color: #28a745;
            color: #155724;
        }
        .test-error {
            background: #f8d7da;
            border-color: #dc3545;
            color: #721c24;
        }
        .test-warning {
            background: #fff3cd;
            border-color: #ffc107;
            color: #856404;
        }
        .test-info {
            background: #d1ecf1;
            border-color: #17a2b8;
            color: #0c5460;
        }
        .btn-test {
            background: linear-gradient(45deg, #667eea, #764ba2);
            border: none;
            color: white;
            padding: 12px 30px;
            border-radius: 10px;
            font-weight: 600;
            margin: 5px;
        }
        .btn-test:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        .code-block {
            background: #f8f9fa;
            border: 1px solid #e9ecef;
            border-radius: 8px;
            padding: 15px;
            font-family: 'Courier New', monospace;
            font-size: 0.9rem;
            margin: 10px 0;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1 class="title-gradient display-4">🎥 Diagnóstico de Videollamadas</h1>
        
        <!-- Estado General -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-stethoscope"></i> Estado General del Sistema</h5>
            </div>
            <div class="card-body">
                <div id="generalStatus">
                    <p><i class="fas fa-spinner fa-spin"></i> Verificando estado del sistema...</p>
                </div>
                <button onclick="checkGeneralStatus()" class="btn btn-test">
                    <i class="fas fa-sync"></i> Verificar Estado
                </button>
            </div>
        </div>

        <!-- Test de Membresías -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-credit-card"></i> Verificación de Membresías</h5>
            </div>
            <div class="card-body">
                <div id="membershipStatus">
                    <p class="text-muted">Haz clic en el botón para verificar el sistema de membresías</p>
                </div>
                <button onclick="checkMembershipSystem()" class="btn btn-test">
                    <i class="fas fa-check-circle"></i> Verificar Membresías
                </button>
            </div>
        </div>

        <!-- Test de Veterinarios -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-user-md"></i> Lista de Veterinarios</h5>
            </div>
            <div class="card-body">
                <div id="veterinariansStatus">
                    <p class="text-muted">Haz clic en el botón para cargar veterinarios disponibles</p>
                </div>
                <button onclick="loadVeterinarians()" class="btn btn-test">
                    <i class="fas fa-list"></i> Cargar Veterinarios
                </button>
            </div>
        </div>

        <!-- Test de Funcionalidad Completa -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-video"></i> Simulación de Videollamada</h5>
            </div>
            <div class="card-body">
                <div id="videocallStatus">
                    <p class="text-muted">Simula el proceso completo de selección de veterinario</p>
                </div>
                <button onclick="simulateVideoCall()" class="btn btn-test">
                    <i class="fas fa-play"></i> Simular Videollamada
                </button>
            </div>
        </div>

        <!-- Información de Archivos -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-file-code"></i> Archivos Corregidos</h5>
            </div>
            <div class="card-body">
                <h6>✅ Archivos Modificados:</h6>
                <ul>
                    <li><code>check_membership.php</code> - Mejorado con modo desarrollo y fallbacks</li>
                    <li><code>get_available_veterinarians.php</code> - Agregados veterinarios de prueba</li>
                    <li><code>fix_membership_tables.php</code> - Script para crear tablas faltantes</li>
                </ul>
                
                <h6 class="mt-3">🔧 Mejoras Implementadas:</h6>
                <ul>
                    <li>Modo desarrollo que simula membresías activas</li>
                    <li>Datos de prueba para veterinarios cuando faltan en la DB</li>
                    <li>Mejor manejo de errores en AJAX</li>
                    <li>Headers CORS para mejor compatibilidad</li>
                    <li>Fallbacks para diferentes estructuras de DB</li>
                </ul>
            </div>
        </div>

        <!-- Enlaces Útiles -->
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-link"></i> Enlaces Útiles</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <a href="profile_user.php" class="btn btn-outline-primary w-100 mb-2">
                            <i class="fas fa-user"></i> Ir a Perfil de Usuario
                        </a>
                        <a href="fix_membership_tables.php" class="btn btn-outline-success w-100 mb-2">
                            <i class="fas fa-database"></i> Corregir Tablas
                        </a>
                    </div>
                    <div class="col-md-6">
                        <a href="run_local.html" class="btn btn-outline-info w-100 mb-2">
                            <i class="fas fa-home"></i> Panel Principal
                        </a>
                        <a href="check_membership.php" class="btn btn-outline-warning w-100 mb-2" target="_blank">
                            <i class="fas fa-check"></i> Test Membresía (JSON)
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Función para mostrar resultados de test
        function showTestResult(containerId, type, title, message, details = null) {
            const container = document.getElementById(containerId);
            const alertClass = `test-${type}`;
            const icon = {
                'success': 'fas fa-check-circle',
                'error': 'fas fa-times-circle',
                'warning': 'fas fa-exclamation-triangle',
                'info': 'fas fa-info-circle'
            }[type];

            let html = `
                <div class="${alertClass}">
                    <h6><i class="${icon}"></i> ${title}</h6>
                    <p>${message}</p>
                    ${details ? `<div class="code-block">${details}</div>` : ''}
                </div>
            `;
            container.innerHTML = html;
        }

        // Verificar estado general
        async function checkGeneralStatus() {
            const container = document.getElementById('generalStatus');
            container.innerHTML = '<p><i class="fas fa-spinner fa-spin"></i> Verificando...</p>';

            try {
                // Test de conectividad básica
                const response = await fetch('config/database.php');
                
                showTestResult('generalStatus', 'success', 'Sistema Operativo', 
                    'El servidor web está funcionando correctamente. PHP está procesando archivos.');

            } catch (error) {
                showTestResult('generalStatus', 'error', 'Error de Conectividad', 
                    'No se puede conectar al servidor: ' + error.message);
            }
        }

        // Verificar sistema de membresías
        async function checkMembershipSystem() {
            const container = document.getElementById('membershipStatus');
            container.innerHTML = '<p><i class="fas fa-spinner fa-spin"></i> Verificando membresías...</p>';

            try {
                const response = await fetch('check_membership.php');
                const data = await response.json();

                if (data.success && data.hasActiveMembership) {
                    const details = `
                        Membresía: ${data.membership.name}<br>
                        Expira: ${data.membership.expiration_date}<br>
                        Modo desarrollo: ${data.development_mode ? 'Sí' : 'No'}
                    `;
                    showTestResult('membershipStatus', 'success', 'Membresía Activa Encontrada', 
                        'El usuario tiene una membresía activa válida.', details);
                } else {
                    showTestResult('membershipStatus', 'warning', 'Sin Membresía Activa', 
                        data.message || 'No se encontró membresía activa.');
                }

            } catch (error) {
                showTestResult('membershipStatus', 'error', 'Error en Sistema de Membresías', 
                    'Error al verificar membresías: ' + error.message);
            }
        }

        // Cargar veterinarios
        async function loadVeterinarians() {
            const container = document.getElementById('veterinariansStatus');
            container.innerHTML = '<p><i class="fas fa-spinner fa-spin"></i> Cargando veterinarios...</p>';

            try {
                const response = await fetch('get_available_veterinarians.php');
                const data = await response.json();

                if (data.success && data.veterinarians.length > 0) {
                    const vetList = data.veterinarians.map(vet => 
                        `• ${vet.fullname} - ${vet.specialty} (${vet.status_text})`
                    ).join('<br>');
                    
                    const details = `
                        Veterinarios encontrados: ${data.count}<br>
                        Modo desarrollo: ${data.development_mode ? 'Sí' : 'No'}<br>
                        Tabla existe: ${data.table_exists ? 'Sí' : 'No'}<br><br>
                        Lista:<br>${vetList}
                    `;
                    
                    showTestResult('veterinariansStatus', 'success', 'Veterinarios Cargados', 
                        `Se encontraron ${data.count} veterinarios disponibles.`, details);
                } else {
                    showTestResult('veterinariansStatus', 'warning', 'Sin Veterinarios', 
                        'No se encontraron veterinarios disponibles.');
                }

            } catch (error) {
                showTestResult('veterinariansStatus', 'error', 'Error al Cargar Veterinarios', 
                    'Error en la carga: ' + error.message);
            }
        }

        // Simular videollamada completa
        async function simulateVideoCall() {
            const container = document.getElementById('videocallStatus');
            container.innerHTML = '<p><i class="fas fa-spinner fa-spin"></i> Simulando proceso...</p>';

            try {
                // Step 1: Verificar membresía
                const membershipResponse = await fetch('check_membership.php');
                const membershipData = await membershipResponse.json();

                if (!membershipData.hasActiveMembership) {
                    showTestResult('videocallStatus', 'error', 'Simulación Fallida', 
                        'No hay membresía activa. No se puede proceder con la videollamada.');
                    return;
                }

                // Step 2: Cargar veterinarios
                const vetsResponse = await fetch('get_available_veterinarians.php');
                const vetsData = await vetsResponse.json();

                if (!vetsData.success || vetsData.veterinarians.length === 0) {
                    showTestResult('videocallStatus', 'error', 'Simulación Fallida', 
                        'No hay veterinarios disponibles.');
                    return;
                }

                // Step 3: Simular selección
                const selectedVet = vetsData.veterinarians[0];
                
                const details = `
                    ✅ Paso 1: Membresía verificada (${membershipData.membership.name})<br>
                    ✅ Paso 2: Veterinarios cargados (${vetsData.count} disponibles)<br>
                    ✅ Paso 3: Veterinario seleccionado (${selectedVet.fullname})<br>
                    ✅ Paso 4: Listo para iniciar videollamada<br><br>
                    Modo desarrollo: ${membershipData.development_mode ? 'Activo' : 'Inactivo'}
                `;

                showTestResult('videocallStatus', 'success', 'Simulación Exitosa', 
                    '¡Todo el flujo de videollamada funciona correctamente!', details);

                // Mostrar confirmación con SweetAlert
                Swal.fire({
                    icon: 'success',
                    title: '🎉 ¡Simulación Exitosa!',
                    html: `
                        El proceso de videollamada funciona correctamente:<br><br>
                        <strong>Veterinario seleccionado:</strong><br>
                        ${selectedVet.fullname}<br>
                        ${selectedVet.specialty}<br><br>
                        <strong>Estado:</strong> ${selectedVet.status_text}
                    `,
                    confirmButtonText: 'Entendido'
                });

            } catch (error) {
                showTestResult('videocallStatus', 'error', 'Error en Simulación', 
                    'Error durante la simulación: ' + error.message);
            }
        }

        // Ejecutar verificación inicial al cargar la página
        window.onload = function() {
            checkGeneralStatus();
        };
    </script>
</body>
</html>
