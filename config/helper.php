<?php
/**
 * TechStore - Helper Definitivo
 * CORRECCIONES APLICADAS:
 *   - Carga PHPMailer manual desde vendor/PHPMailer/src/ (sin Composer)
 *   - $mail->Host corregido a 'smtp.gmail.com'
 *   - $ruta_adjunto siempre opcional (null por defecto)
 *   - Fallback nativo si PHPMailer falla
 */

// ========================================================================
// 1. ESCAPE DE DATOS
// ========================================================================
if (!function_exists('e')) {
    function e($value) {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

// ========================================================================
// 2. SEGURIDAD CSRF
// ========================================================================
if (!function_exists('generate_csrf')) {
    function generate_csrf() {
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
}

if (!function_exists('check_csrf')) {
    function check_csrf($method = 'POST') {
        $token = $_POST['csrf_token'] ?? $_GET['csrf_token'] ?? '';
        return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
    }
}

// ========================================================================
// 3. SISTEMA DE LOGS
// ========================================================================
if (!function_exists('registrarLog')) {
    function registrarLog($accion, $detalle) {
        try {
            require_once __DIR__ . '/db.php';
            $db = Conexion::conectar();
            $st = $db->prepare("INSERT INTO logs (accion, detalle, fecha) VALUES (?, ?, NOW())");
            if ($st) {
                $st->bind_param("ss", $accion, $detalle);
                $st->execute();
            }
        } catch (Exception $e) {
            // Silenciado: un error de log no debe detener la app
        }
    }
}

// ========================================================================
// 4. CARGA MANUAL DE PHPMAILER (sin Composer)
//    Ruta detectada: vendor/PHPMailer/src/
// ========================================================================
if (!class_exists('PHPMailer\PHPMailer\PHPMailer')) {
    $phpmailer_base = __DIR__ . '/../vendor/PHPMailer/src/';
    if (file_exists($phpmailer_base . 'PHPMailer.php')) {
        require_once $phpmailer_base . 'Exception.php';
        require_once $phpmailer_base . 'PHPMailer.php';
        require_once $phpmailer_base . 'SMTP.php';
    }
}

// ========================================================================
// 5. CONFIGURACIÓN SMTP
//    Solo toca estos valores si cambias de cuenta o proveedor
// ========================================================================
if (!defined('SMTP_HOST'))      define('SMTP_HOST',      'smtp.gmail.com');
if (!defined('SMTP_USER'))      define('SMTP_USER',      'urbantechstylesv@gmail.com');
if (!defined('SMTP_PASS'))      define('SMTP_PASS',      'casurnnzmspsrxhs');
if (!defined('SMTP_PORT'))      define('SMTP_PORT',      465);
if (!defined('SMTP_FROM'))      define('SMTP_FROM',      'urbantechstylesv@gmail.com');
if (!defined('SMTP_FROM_NAME')) define('SMTP_FROM_NAME', 'TechStore El Salvador');

// ========================================================================
// 6. FUNCIÓN PRINCIPAL DE CORREO
// ========================================================================
if (!function_exists('enviarCorreoReal')) {

    function enviarCorreoReal(string $email, string $asunto, string $mensaje_html, ?string $ruta_adjunto = null): bool {

        // Plantilla visual que envuelve cualquier mensaje
        $plantilla = "
        <div style='background:#f1f5f9; padding:20px; font-family:sans-serif;'>
            <div style='max-width:600px; margin:0 auto; background:#ffffff; border-radius:10px; overflow:hidden;'>
                <div style='background:#0ea5e9; padding:20px; color:white; text-align:center;'>
                    <h2 style='margin:0;'>TechStore</h2>
                </div>
                <div style='padding:30px; color:#1e293b; line-height:1.6;'>
                    {$mensaje_html}
                </div>
                <div style='background:#f8fafc; padding:15px; text-align:center; color:#64748b; font-size:12px; border-top:1px solid #e2e8f0;'>
                    &copy; " . date('Y') . " TechStore El Salvador. Todos los derechos reservados.
                </div>
            </div>
        </div>";

        // ── INTENTO CON PHPMAILER ────────────────────────────────────────
        if (class_exists('PHPMailer\PHPMailer\PHPMailer')) {
            $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
            try {
                $mail->isSMTP();
                $mail->Host       = SMTP_HOST;   // 'smtp.gmail.com' ✅ CORREGIDO
                $mail->SMTPAuth   = true;
                $mail->Username   = SMTP_USER;
                $mail->Password   = SMTP_PASS;
                $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
                $mail->Port       = SMTP_PORT;   // 465

                $mail->setFrom(SMTP_FROM, SMTP_FROM_NAME);
                $mail->addAddress($email);
                $mail->CharSet = 'UTF-8';

                // Adjunto PDF si se proporcionó ruta
                if (!empty($ruta_adjunto)) {
                    $ruta_real = file_exists($ruta_adjunto)
                        ? $ruta_adjunto
                        : __DIR__ . '/../' . $ruta_adjunto;

                    if (file_exists($ruta_real)) {
                        $mail->addAttachment($ruta_real);
                    }
                }

                $mail->isHTML(true);
                $mail->Subject = $asunto;
                $mail->Body    = $plantilla;
                $mail->AltBody = strip_tags($mensaje_html);

                $mail->send();
                return true;

            } catch (\Exception $ex) {
                registrarLog('Error SMTP', $mail->ErrorInfo);
                return _fallback_mail_nativo($email, $asunto, $plantilla, $ruta_adjunto);
            }
        }

        // ── FALLBACK si PHPMailer no cargó ───────────────────────────────
        registrarLog('Aviso SMTP', 'PHPMailer no encontrado, usando mail() nativo para: ' . $email);
        return _fallback_mail_nativo($email, $asunto, $plantilla, $ruta_adjunto);
    }
}

// ========================================================================
// 7. FALLBACK NATIVO CON SOPORTE PARA ADJUNTOS
// ========================================================================
if (!function_exists('_fallback_mail_nativo')) {
    function _fallback_mail_nativo(string $email, string $asunto, string $cuerpo_html, ?string $ruta_adjunto = null): bool {
        $boundary = md5(uniqid(time(), true));

        $headers  = "MIME-Version: 1.0\r\n";
        $headers .= "From: " . SMTP_FROM_NAME . " <" . SMTP_FROM . ">\r\n";
        $headers .= "Content-Type: multipart/mixed; boundary=\"{$boundary}\"\r\n";

        $cuerpo  = "--{$boundary}\r\n";
        $cuerpo .= "Content-Type: text/html; charset=UTF-8\r\n";
        $cuerpo .= "Content-Transfer-Encoding: 7bit\r\n\r\n";
        $cuerpo .= $cuerpo_html . "\r\n\r\n";

        if (!empty($ruta_adjunto)) {
            $ruta_real = file_exists($ruta_adjunto) ? $ruta_adjunto : __DIR__ . '/../' . $ruta_adjunto;
            if (file_exists($ruta_real)) {
                $archivo  = file_get_contents($ruta_real);
                $cuerpo  .= "--{$boundary}\r\n";
                $cuerpo  .= "Content-Type: application/pdf; name=\"" . basename($ruta_real) . "\"\r\n";
                $cuerpo  .= "Content-Disposition: attachment; filename=\"" . basename($ruta_real) . "\"\r\n";
                $cuerpo  .= "Content-Transfer-Encoding: base64\r\n\r\n";
                $cuerpo  .= chunk_split(base64_encode($archivo)) . "\r\n";
            }
        }

        $cuerpo .= "--{$boundary}--";
        return @mail($email, $asunto, $cuerpo, $headers);
    }
}

// ========================================================================
// 8. CORREO DE CÓDIGO DE DESBLOQUEO
// ========================================================================
if (!function_exists('enviarCodigoDesbloqueo')) {
    function enviarCodigoDesbloqueo(string $email, string $codigo): bool {
        $asunto = "🔑 Código de Desbloqueo - TechStore";
        $msg    = "
            <div style='text-align:center; padding:20px;'>
                <h2 style='color:#1e293b;'>Tu cuenta ha sido bloqueada temporalmente</h2>
                <p style='color:#64748b;'>Usa este código para recuperar el acceso:</p>
                <h1 style='color:#0ea5e9; font-size:40px; letter-spacing:8px;
                           background:#f8fafc; padding:20px; border-radius:10px;
                           border:2px dashed #0ea5e9; display:inline-block;'>
                    {$codigo}
                </h1>
                <p style='color:#94a3b8; font-size:13px; margin-top:15px;'>
                    Este código expira en 15 minutos.
                </p>
            </div>";
        return enviarCorreoReal($email, $asunto, $msg);
    }
}
?>
