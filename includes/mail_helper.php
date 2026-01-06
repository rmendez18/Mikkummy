<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\SMTP;

require_once __DIR__ . '/../vendor/autoload.php';

function sendVerificationEmail($email, $name, $verification_link) {
    try {
        $mail = new PHPMailer(true);
        
        // Configuración del servidor
        $mail->SMTPDebug = SMTP::DEBUG_SERVER; // Activar debug detallado
        $mail->Debugoutput = function($str, $level) {
            error_log("PHPMailer Debug: $str");
        };
        
        $mail->isSMTP();
        $mail->Host = 'smtp.hostinger.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'atencionalcliente@mikummy.com';
        $mail->Password = 'Pumbas90.';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        $mail->Port = 465;
        $mail->CharSet = 'UTF-8';
        $mail->SMTPOptions = array(
            'ssl' => array(
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true
            )
        );

        // Configuración del remitente y destinatario
        $mail->setFrom('atencionalcliente@mikummy.com', 'Mikummy');
        $mail->addAddress($email, $name);

        // Configuración del correo
        $mail->isHTML(true);
        $mail->Subject = 'Verifica tu cuenta en Mikummy';

        // Diseño del correo
        $mail->Body = '
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Verifica tu cuenta en Mikummy</title>
            <style>
                body {
                    font-family: Arial, sans-serif;
                    line-height: 1.6;
                    margin: 0;
                    padding: 0;
                    background-color: #f4f4f4;
                }
                .container {
                    max-width: 600px;
                    margin: 0 auto;
                    padding: 20px;
                    background-color: #ffffff;
                }
                .header {
                    text-align: center;
                    padding: 20px 0;
                    background-color: #ffffff;
                }
                .logo {
                    max-width: 200px;
                    height: auto;
                }
                .content {
                    padding: 30px;
                    background-color: #ffffff;
                    border-radius: 8px;
                    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
                }
                .button {
                    display: inline-block;
                    padding: 12px 24px;
                    background-color: #4CAF50;
                    color: #ffffff;
                    text-decoration: none;
                    border-radius: 4px;
                    margin: 20px 0;
                }
                .footer {
                    text-align: center;
                    padding: 20px;
                    color: #666666;
                    font-size: 12px;
                }
                .paw-print {
                    color: #4CAF50;
                    font-size: 24px;
                    margin: 10px 0;
                }
                .welcome-text {
                    color: #333333;
                    font-size: 24px;
                    margin-bottom: 20px;
                }
                .message {
                    color: #666666;
                    margin-bottom: 30px;
                }
            </style>
        </head>
        <body>
            <div class="container">
                <div class="header">
                    <img src="https://mikummy.com/images/logo.jpeg" alt="Mikummy Logo" class="logo">
                </div>
                <div class="content">
                    <div class="paw-print">🐾</div>
                    <h1 class="welcome-text">¡Bienvenido a Mikummy!</h1>
                    <p class="message">Hola ' . htmlspecialchars($name) . ',</p>
                    <p class="message">Gracias por registrarte en Mikummy. Para comenzar a disfrutar de todos nuestros servicios, por favor verifica tu cuenta haciendo clic en el siguiente botón:</p>
                    <div style="text-align: center;">
                        <a href="' . $verification_link . '" class="button">Verificar mi cuenta</a>
                    </div>
                    <p class="message">Si el botón no funciona, puedes copiar y pegar el siguiente enlace en tu navegador:</p>
                    <p style="word-break: break-all; color: #666666;">' . $verification_link . '</p>
                    <p class="message">Este enlace expirará en 24 horas por razones de seguridad.</p>
                    <p class="message">Si no has creado una cuenta en Mikummy, puedes ignorar este correo.</p>
                </div>
                <div class="footer">
                    <p>© 2024 Mikummy. Todos los derechos reservados.</p>
                    <p>Este es un correo automático, por favor no respondas a este mensaje.</p>
                </div>
            </div>
        </body>
        </html>';

        // Versión de texto plano para clientes que no soportan HTML
        $mail->AltBody = 'Hola ' . $name . ',

Gracias por registrarte en Mikummy. Para verificar tu cuenta, por favor visita el siguiente enlace:

' . $verification_link . '

Este enlace expirará en 24 horas por razones de seguridad.

Si no has creado una cuenta en Mikummy, puedes ignorar este correo.

© 2024 Mikummy. Todos los derechos reservados.';

        error_log("Intentando enviar email a: $email");
        
        // Intentar enviar el correo
        if (!$mail->send()) {
            error_log("Error al enviar email: " . $mail->ErrorInfo);
            return false;
        }
        
        error_log("Email enviado exitosamente a: $email");
        return true;
    } catch (Exception $e) {
        error_log("Error detallado al enviar email de verificación: " . $e->getMessage());
        error_log("Stack trace: " . $e->getTraceAsString());
        return false;
    }
} 