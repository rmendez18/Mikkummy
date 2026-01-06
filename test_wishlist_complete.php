<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Prueba Completa Wishlist</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://code.iconify.design/iconify-icon/1.0.7/iconify-icon.min.js"></script>
</head>
<body>
    <div class="container mt-5">
        <h1>Prueba Completa de Funcionalidad Wishlist</h1>
        
        <div class="row">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5>Prueba de Agregar a Favoritos</h5>
                    </div>
                    <div class="card-body">
                        <p>Haz clic en el botón para probar la funcionalidad de agregar a favoritos:</p>
                        <button class="btn btn-wishlist" onclick="testToggleWishlist(13)">
                            <iconify-icon icon="mdi:heart" class="me-2"></iconify-icon>
                            Agregar a favoritos
                        </button>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5>Enlaces de Prueba</h5>
                    </div>
                    <div class="card-body">
                        <ul class="list-unstyled">
                            <li><a href="test_wishlist.php" class="btn btn-outline-primary mb-2">Prueba de Base de Datos</a></li>
                            <li><a href="single_product.php?id=13" class="btn btn-outline-success mb-2">Página de Producto</a></li>
                            <li><a href="wishlist.php" class="btn btn-outline-info mb-2">Página de Wishlist</a></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="row mt-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5>Estado de la Funcionalidad</h5>
                    </div>
                    <div class="card-body">
                        <div id="status"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Función de prueba para toggleWishlist
        async function testToggleWishlist(productId) {
            try {
                console.log('Probando toggleWishlist para producto:', productId);
                
                const response = await fetch('add_to_wishlist.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ product_id: productId })
                });

                const data = await response.json();
                console.log('Respuesta:', data);

                if (data.success) {
                    Swal.fire({
                        icon: 'success',
                        title: '¡Éxito!',
                        text: data.message,
                        timer: 2000,
                        showConfirmButton: false
                    });
                    
                    // Cambiar el botón
                    const button = event.target.closest('button');
                    button.innerHTML = '<iconify-icon icon="mdi:heart" class="me-2" style="color: #dc3545;"></iconify-icon>En favoritos';
                    button.classList.add('btn-success');
                    button.classList.remove('btn-wishlist');
                    
                    updateStatus('Producto agregado a favoritos exitosamente', 'success');
                } else {
                    if (data.message.includes('ya está en tu lista de deseos')) {
                        const result = await Swal.fire({
                            title: '¿Eliminar de favoritos?',
                            text: 'Este producto ya está en tu lista de deseos. ¿Deseas eliminarlo?',
                            icon: 'question',
                            showCancelButton: true,
                            confirmButtonColor: '#dc3545',
                            cancelButtonColor: '#6c757d',
                            confirmButtonText: 'Sí, eliminar',
                            cancelButtonText: 'Cancelar'
                        });
                        
                        if (result.isConfirmed) {
                            await testRemoveFromWishlist(productId);
                        }
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error',
                            text: data.message
                        });
                        updateStatus('Error: ' + data.message, 'danger');
                    }
                }
            } catch (error) {
                console.error('Error:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Ocurrió un error al actualizar la lista de deseos'
                });
                updateStatus('Error de conexión', 'danger');
            }
        }

        // Función para eliminar de wishlist
        async function testRemoveFromWishlist(productId) {
            try {
                // Obtener wishlist_id
                const response = await fetch('get_wishlist_id.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ product_id: productId })
                });

                const data = await response.json();
                
                if (data.success && data.wishlist_id) {
                    // Eliminar
                    const removeResponse = await fetch('remove_from_wishlist.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({ wishlist_id: data.wishlist_id })
                    });

                    const removeData = await removeResponse.json();
                    
                    if (removeData.success) {
                        Swal.fire({
                            icon: 'success',
                            title: '¡Eliminado!',
                            text: removeData.message,
                            timer: 2000,
                            showConfirmButton: false
                        });
                        
                        // Restaurar botón
                        const button = document.querySelector('button[onclick="testToggleWishlist(13)"]');
                        button.innerHTML = '<iconify-icon icon="mdi:heart" class="me-2"></iconify-icon>Agregar a favoritos';
                        button.classList.remove('btn-success');
                        button.classList.add('btn-wishlist');
                        
                        updateStatus('Producto eliminado de favoritos exitosamente', 'success');
                    } else {
                        throw new Error(removeData.message);
                    }
                } else {
                    throw new Error('No se pudo encontrar el item en la lista de deseos');
                }
            } catch (error) {
                console.error('Error al eliminar:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Error al eliminar de favoritos'
                });
                updateStatus('Error al eliminar: ' + error.message, 'danger');
            }
        }

        // Función para actualizar el estado
        function updateStatus(message, type) {
            const statusDiv = document.getElementById('status');
            statusDiv.innerHTML = `
                <div class="alert alert-${type} alert-dismissible fade show" role="alert">
                    ${message}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            `;
        }

        // Verificar estado inicial
        document.addEventListener('DOMContentLoaded', function() {
            updateStatus('Página cargada. Listo para probar la funcionalidad de wishlist.', 'info');
        });
    </script>

    <style>
        .btn-wishlist {
            background: #6c757d;
            color: white !important;
            border: none;
            border-radius: 8px;
            padding: 0.75rem 1.5rem;
            font-weight: 600;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }

        .btn-wishlist:hover {
            background: #5a6268;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(108, 117, 125, 0.3);
        }

        .btn-success {
            background: #198754 !important;
            color: white !important;
        }

        .btn-success:hover {
            background: #157347 !important;
        }
    </style>
</body>
</html> 