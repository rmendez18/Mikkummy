<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . '/../vendor/autoload.php';

// Detectar si estamos en producción
$is_production = (strpos($_SERVER['HTTP_HOST'], 'mikummy.com') !== false);

// Configuración del correo
if ($is_production) {
        // Configuración para producción
        $smtp_host = 'smtp.hostinger.com';
        $smtp_port = 465;
        $smtp_username = 'atencionalcliente@mikummy.com';
        $smtp_password = 'Pumbas90.';
        $from_email = 'atencionalcliente@mikummy.com'; // Coincidir con el username para evitar bloqueos
        $from_name = 'Mikummy';
    } else {
        // Configuración para desarrollo local
        $smtp_host = 'smtp.hostinger.com';
        $smtp_port = 465;
        $smtp_username = 'atencionalcliente@mikummy.com';
        $smtp_password = 'Pumbas90.';
        $from_email = 'atencionalcliente@mikummy.com';
        $from_name = 'Mikummy (Desarrollo)';
    }

function sendVerificationEmail($email, $name, $verification_link) {
    global $smtp_host, $smtp_port, $smtp_username, $smtp_password, $from_email, $from_name;

    // URL del logo (asegurarse de que sea una URL pública absoluta)
    $logoUrl = 'https://mikummy.com/images/logo.jpeg';

    try {
        $mail = new PHPMailer(true);
        
        // Activar el registro de errores
        error_log("Iniciando envío de correo a: " . $email);
        
        // Configuración del servidor
        $mail->SMTPDebug = 0; // Deshabilitar debug para evitar salida en producción
        $mail->Debugoutput = function($str, $level) {
            error_log("PHPMailer Debug: $str");
        };
        
        $mail->isSMTP();
        $mail->Host = $smtp_host;
        $mail->SMTPAuth = true;
        $mail->Username = $smtp_username;
        $mail->Password = $smtp_password;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        $mail->Port = $smtp_port;
        $mail->CharSet = 'UTF-8';
        
        // Configuración adicional para mejorar la entrega
        $mail->SMTPOptions = array(
            'ssl' => array(
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true
            )
        );

        // Remitente y destinatario
        $mail->setFrom($from_email, $from_name);
        $mail->addAddress($email, $name);

        // Contenido
        $mail->isHTML(true);
        $mail->Subject = 'Verifica tu cuenta en Mikummy';
        
        // Cuerpo del correo con diseño mejorado
        $mail->Body = '
        <!DOCTYPE html>
        <html>
        <head>
            <style>
                body { font-family: "Montserrat", Arial, sans-serif; line-height: 1.6; color: #333; background-color: #f7f7f7; margin: 0; padding: 0; }
                .container { max-width: 600px; margin: 20px auto; background-color: #ffffff; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); overflow: hidden; }
                .header { text-align: center; padding: 30px 20px; background-color: #ffffff; border-bottom: 3px solid #DEAD6F; }
                .logo { max-width: 150px; height: auto; }
                .content { padding: 40px 30px; text-align: center; }
                .h1 { color: #2c3e50; font-size: 24px; margin-bottom: 20px; }
                .message { font-size: 16px; color: #555; margin-bottom: 30px; }
                .validation-note { background-color: #fdf2e9; border-left: 4px solid #DEAD6F; padding: 15px; margin: 20px 0; font-style: italic; color: #666; font-size: 14px; text-align: left; }
                .button { 
                    display: inline-block;
                    padding: 14px 28px;
                    background-color: #DEAD6F;
                    color: white !important;
                    text-decoration: none;
                    border-radius: 50px;
                    font-weight: bold;
                    font-size: 16px;
                    transition: background-color 0.3s;
                    box-shadow: 0 4px 6px rgba(222, 173, 111, 0.3);
                }
                .button:hover { background-color: #c99655; }
                .footer { 
                    background-color: #f8f9fa;
                    padding: 20px;
                    text-align: center;
                    font-size: 12px;
                    color: #999;
                    border-top: 1px solid #eee;
                }
            </style>
        </head>
        <body>
            <div class="container">
                <div class="header">
                    <img src="' . $logoUrl . '" alt="Mikummy Logo" class="logo">
                </div>
                <div class="content">
                    <h1 class="h1">¡Bienvenido a Mikummy!</h1>
                    <p class="message">Hola ' . htmlspecialchars($name) . ',<br>Gracias por unirte a nuestra comunidad.</p>
                    
                    <div class="validation-note">
                        Este correo ha sido enviado para validar su veracidad. Por favor, da click en el botón de abajo para confirmar y activar tu cuenta para el inicio de sesión.
                    </div>

                    <a href="' . $verification_link . '" class="button">Confirmar y Activar Cuenta</a>
                    
                    <p style="margin-top: 30px; font-size: 13px; color: #999;">
                        Si el botón no funciona, copia y pega el siguiente enlace en tu navegador:<br>
                        <a href="' . $verification_link . '" style="color: #DEAD6F;">' . $verification_link . '</a>
                    </p>
                </div>
                <div class="footer">
                    <p>Este mensaje fue enviado a ' . htmlspecialchars($email) . '</p>
                    <p>&copy; ' . date('Y') . ' Mikummy. Todos los derechos reservados.</p>
                </div>
            </div>
        </body>
        </html>';

        // Versión en texto plano para clientes que no soportan HTML
        $mail->AltBody = "Hola $name,\n\n" .
            "Bienvenido a Mikummy. Este correo ha sido enviado para validar su veracidad.\n\n" .
            "Por favor, da click en el siguiente enlace para confirmar y activar tu cuenta:\n" .
            $verification_link . "\n\n" .
            "Si no creaste esta cuenta, puedes ignorar este correo.\n\n" .
            "Saludos,\n" .
            "El equipo de Mikummy";

        // Intentar enviar el correo
        if (!$mail->send()) {
            error_log("Error al enviar el correo: " . $mail->ErrorInfo);
            throw new Exception("Error al enviar el correo: " . $mail->ErrorInfo);
        }

        error_log("Correo enviado exitosamente a: " . $email);
        return true;
        
    } catch (Exception $e) {
        error_log("Error en sendVerificationEmail: " . $e->getMessage());
        error_log("Stack trace: " . $e->getTraceAsString());
        return false;
    }
} 