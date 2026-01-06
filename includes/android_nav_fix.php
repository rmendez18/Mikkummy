<script>
// Script para prevenir el popup de "Confirmar navegación" en Android/iOS
(function() {
    // 1. Limpiar cualquier handler existente en onbeforeunload
    window.onbeforeunload = null;

    // 2. Interceptar intentos futuros de asignar onbeforeunload
    Object.defineProperty(window, 'onbeforeunload', {
        get: function() { return null; },
        set: function(val) { 
            // Ignorar cualquier intento de establecer este evento
            console.log('Bloqueado intento de establecer onbeforeunload');
            return null; 
        },
        configurable: true
    });

    // 3. Interceptar addEventListener para bloquear 'beforeunload'
    const originalAddEventListener = window.addEventListener;
    window.addEventListener = function(type, listener, options) {
        if (type === 'beforeunload') {
            // Ignorar listeners de beforeunload
            return;
        }
        return originalAddEventListener.call(window, type, listener, options);
    };

    // 4. Agregar un listener en fase de captura para detener cualquier evento que se haya colado
    originalAddEventListener.call(window, 'beforeunload', function(e) {
        e.stopImmediatePropagation();
        delete e['returnValue'];
        return undefined;
    }, true);
})();
</script>