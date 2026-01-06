<?php
require_once 'includes/mailer.php';

// Activar el registro de errores
ini_set('display_errors', 1);
error_reporting(E_ALL);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/error.log');

echo "<h1>Prueba de envío de correo</h1>";

try {
    // Datos de prueba
    $test_email = "rmendez.sat@gmail.com";
    $test_name = "Rodrigo Mendez";
    $test_link = "https://mikummy.com/verify.php?token=test123";

    echo "<p>Intentando enviar correo de prueba a: $test_email</p>";

    // Intentar enviar el correo
    $result = sendVerificationEmail($test_email, $test_name, $test_link);

    if ($result) {
        echo "<p style='color: green;'>Correo enviado exitosamente</p>";
    } else {
        echo "<p style='color: red;'>Error al enviar el correo</p>";
    }

} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
    echo "<p>Stack trace:</p>";
    echo "<pre>" . $e->getTraceAsString() . "</pre>";
}
?> 