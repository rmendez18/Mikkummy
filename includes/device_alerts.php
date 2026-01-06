<script>
document.addEventListener('DOMContentLoaded', function() {
    var userAgent = navigator.userAgent || navigator.vendor || window.opera;
    var isAndroid = /android/i.test(userAgent);
    var isIOS = /iPad|iPhone|iPod/.test(userAgent) && !window.MSStream;

    if (isAndroid) {
        // Alerta para Android
        alert("Estás navegando desde un dispositivo Android.");
    } else if (isIOS) {
        // Alerta para iOS
        alert("Estás navegando desde un dispositivo iOS.");
    }
});
</script>