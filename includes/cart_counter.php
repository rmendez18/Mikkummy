<?php
// Obtener el conteo del carrito desde la base de datos
$cartCount = 0;
if (isset($_SESSION['user_id'])) {
    try {
        require_once 'config/database.php';
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM cart WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        $cartCount = $result['count'] ?? 0;
    } catch (Exception $e) {
        error_log("Error al obtener contador del carrito: " . $e->getMessage());
        $cartCount = 0;
    }
}
?>

<style>
.cart-count {
    position: absolute;
    top: -8px;
    right: -8px;
    background: #F28D9E;
    color: white;
    border-radius: 50%;
    width: 20px;
    height: 20px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 12px;
    font-weight: 600;
    display: <?php echo $cartCount > 0 ? 'flex' : 'none'; ?>;
}

.cart-icon {
    position: relative;
    display: inline-block;
}
</style>

<script>
function updateCartCount(count) {
    const cartCountElements = document.querySelectorAll('.cart-count');
    cartCountElements.forEach(element => {
        element.textContent = count;
        element.style.display = count > 0 ? 'flex' : 'none';
    });
}

// Función para actualizar el contador del carrito desde la base de datos
async function updateCartCounter() {
    try {
        const response = await fetch('get_cart_count.php', {
            method: 'GET',
            headers: {
                'Content-Type': 'application/json',
            }
        });
        
        const data = await response.json();
        if (data.success) {
            updateCartCount(data.count);
        } else {
            updateCartCount(0);
        }
    } catch (error) {
        console.error('Error al obtener contador del carrito:', error);
        updateCartCount(0);
    }
}

// Actualizar el contador cuando se carga la página
document.addEventListener('DOMContentLoaded', function() {
    updateCartCounter();
});

// Función global para actualizar el contador (usada por otras funciones)
window.updateCartCounter = updateCartCounter;
</script> 