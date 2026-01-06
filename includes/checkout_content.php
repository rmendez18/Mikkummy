<?php
// Asegurarse de que las variables necesarias estén disponibles
if (!isset($user) || !isset($total)) {
    header('Location: ../error.php?message=Error al cargar la información del checkout');
    exit;
}
?>

<div class="container">
    <div class="row">
        <div class="col-md-8">
            <div class="card mb-4">
                <div class="card-header">
                    <h4 class="card-title">Información de Pago</h4>
                </div>
                <div class="card-body">
                    <div class="payment-methods">
                        <div class="payment-method active">
                            <iconify-icon icon="mdi:credit-card" width="48" height="48"></iconify-icon>
                            <div>Tarjeta de Crédito</div>
                        </div>
                        <div class="payment-method">
                            <iconify-icon icon="mdi:paypal" width="48" height="48"></iconify-icon>
                            <div>PayPal</div>
                        </div>
                    </div>
                    <form id="payment-form" onsubmit="return processPayment(event)">
                                <div class="mb-3">
                                    <label for="address" class="form-label">Dirección de Envío</label>
                                    <input type="text" class="form-control" id="address" required>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="city" class="form-label">Ciudad</label>
                                        <input type="text" class="form-control" id="city" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="postalCode" class="form-label">Código Postal</label>
                                        <input type="text" class="form-control" id="postalCode" required>
                                    </div>
                                </div>
                                <button type="submit" class="btn btn-primary w-100">
                                    <iconify-icon icon="mdi:credit-card-check"></iconify-icon>
                                    Proceder al Pago
                                </button>
                            </form>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">Resumen del Pedido</h4>
                </div>
                <div class="card-body">
                    <div class="order-summary">
                        <?php foreach ($_SESSION['cart'] as $item): ?>
                        <div class="order-item">
                            <span><?php echo htmlspecialchars($item['name']); ?> x <?php echo $item['quantity']; ?></span>
                            <span>$<?php echo number_format($item['price'] * $item['quantity'], 2); ?></span>
                        </div>
                        <?php endforeach; ?>
                        <div class="order-item">
                            <span>Subtotal</span>
                            <span>$<?php echo number_format($total, 2); ?></span>
                        </div>
                        <div class="order-item">
                            <span>Envío</span>
                            <span>Gratis</span>
                        </div>
                        <div class="order-total">
                            <span>Total</span>
                            <span>$<?php echo number_format($total, 2); ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.payment-methods {
    display: flex;
    gap: 1rem;
    margin-bottom: 2rem;
}

.payment-method {
    flex: 1;
    padding: 1rem;
    border: 1px solid #dee2e6;
    border-radius: 0.5rem;
    text-align: center;
    cursor: pointer;
    transition: all 0.3s ease;
}

.payment-method.active {
    border-color: #0d6efd;
    background-color: #f8f9fa;
}

.payment-method:hover {
    border-color: #0d6efd;
}

.order-summary {
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
}

.order-item {
    display: flex;
    justify-content: space-between;
    padding: 0.5rem 0;
    border-bottom: 1px solid #dee2e6;
}

.order-total {
    display: flex;
    justify-content: space-between;
    padding: 1rem 0;
    font-weight: bold;
    font-size: 1.2rem;
    border-top: 2px solid #dee2e6;
    margin-top: 0.5rem;
}
</style>

<script>
// Formateo de campos
// Ya no es necesario el formateo de tarjeta

// Cambiar método de pago
document.querySelectorAll('.payment-method').forEach(method => {
    method.addEventListener('click', function() {
        document.querySelectorAll('.payment-method').forEach(m => m.classList.remove('active'));
        this.classList.add('active');
    });
});

// Procesar pago
function processPayment(event) {
    event.preventDefault();
    
    // Obtener los datos del formulario
    const formData = {
        address: document.getElementById('address').value,
        city: document.getElementById('city').value,
        postalCode: document.getElementById('postalCode').value
    };

    Swal.fire({
        title: 'Procesando pago...',
        text: 'Conectando con la pasarela de pagos...',
        allowOutsideClick: false,
        didOpen: () => {
            Swal.showLoading();
        }
    });

    // Enviar los datos al servidor
    fetch('process_payment.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify(formData)
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
             // Si hay URL de redirección (Prod o Dev), usarla
             if (data.redirect_url) {
                // Si es desarrollo, podemos mostrar un mensaje antes de redirigir
                if (data.data && data.data.environment === 'development') {
                    Swal.fire({
                        icon: 'success',
                        title: 'Modo Desarrollo',
                        text: 'Pago simulado exitosamente. Redirigiendo...',
                        timer: 1500,
                        showConfirmButton: false
                    }).then(() => {
                        window.location.href = data.redirect_url;
                    });
                } else {
                    // Producción: redirigir directamente
                    window.location.href = data.redirect_url;
                }
             } else if (data.payment_url) {
                // Fallback para compatibilidad
                window.location.href = data.payment_url;
             } else {
                 // Caso raro: éxito pero sin URL (no debería ocurrir con el nuevo backend)
                 Swal.fire({
                    icon: 'success',
                    title: 'Pago Exitoso',
                    text: 'La orden se ha creado correctamente.',
                    confirmButtonText: 'Ir a Inicio'
                 }).then(() => {
                     window.location.href = 'index.php';
                 });
             }
        } else {
             throw new Error(data.message || 'Error al procesar el pago');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        Swal.fire({
            icon: 'error',
            title: 'Error',
            text: error.message || 'Ha ocurrido un error al procesar el pago. Por favor, intente nuevamente.'
        });
    });

    return false;
}
</script> 