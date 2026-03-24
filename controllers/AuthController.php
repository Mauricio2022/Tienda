<?php 
require_once 'models/Usuario.php'; 

class AuthController { 
    public function login() { require_once 'views/auth/login.php'; } 
    public function registro() { require_once 'views/auth/registro.php'; } 

    public function procesarRegistro() { 
        if(function_exists('check_csrf')) check_csrf('POST'); 
        $u = trim($_POST['usuario'] ?? ''); 
        $e = trim($_POST['email'] ?? ''); 
        $p = $_POST['password'] ?? ''; 
        
        $url_u = urlencode($u); $url_e = urlencode($e);

        // Validar que el usuario ponga Nombre y Apellido (Mínimo 2 palabras)
        if(str_word_count($u) < 2) { header("Location: index.php?c=auth&a=registro&error=nombre_incompleto&u=$url_u&e=$url_e"); exit; } 
        if(strlen($u) < 3 || strlen($u) > 50) { header("Location: index.php?c=auth&a=registro&error=3&u=$url_u&e=$url_e"); exit; } 
        if(!filter_var($e, FILTER_VALIDATE_EMAIL)) { header("Location: index.php?c=auth&a=registro&error=4&u=$url_u&e=$url_e"); exit; } 
        if(!preg_match('/^(?=.*[A-Z])(?=.*\d).{8,}$/', $p)) { header("Location: index.php?c=auth&a=registro&error=2&u=$url_u&e=$url_e"); exit; } 
        
        // Revisar SOLO si el email ya existe en la base de datos
        require_once 'config/db.php'; $db = Conexion::conectar();
        $st_chk = $db->prepare("SELECT id FROM usuarios WHERE email=?");
        $st_chk->bind_param("s", $e); $st_chk->execute();
        if($st_chk->get_result()->num_rows > 0) { 
            header("Location: index.php?c=auth&a=registro&error=1&u=$url_u&e=$url_e"); exit; 
        } 
        
        $token = bin2hex(random_bytes(32)); 
        Usuario::crearConVerificacion($u, $e, $p, 'cliente', $token); 
        
        $link = "https://" . $_SERVER['HTTP_HOST'] . "/tienda2/index.php?c=auth&a=verificar&token=" . $token; 
        $msg = "<h3>Hola " . htmlspecialchars($u, ENT_QUOTES, 'UTF-8') . "</h3><p>Verifica tu cuenta aquí:</p><a href='$link'>Verificar Cuenta</a>"; 
        if(function_exists('enviarCorreoReal')) enviarCorreoReal($e, 'Verifica tu cuenta', $msg); 
        
        header("Location: index.php?c=auth&a=login&msg=registrado_verificar"); exit;
    } 

    public function verificar() { 
        $token = $_GET['token'] ?? ''; 
        if(Usuario::verificarCuenta($token)) { header("Location: index.php?c=auth&a=login&msg=cuenta_verificada"); } 
        else { header("Location: index.php?c=auth&a=login&error=token_invalido"); } 
        exit;
    } 

    public function procesar() { 
        if(function_exists('check_csrf')) check_csrf('POST'); 
        $email = $_POST['email'] ?? ''; $pass = $_POST['password'] ?? '';
        $user = Usuario::login($email, $pass); 
        $url_e = urlencode($email);

        if ($user === 'no_verificado') { 
            header("Location: index.php?c=auth&a=login&error=no_verificado&e=$url_e"); exit; 
        } elseif ($user === 'bloqueado') {
            // Enviar código automáticamente y redirigir al login donde aparece el botón de desbloqueo
            $res = Usuario::generarCodigoDesbloqueo($email);
            if ($res && function_exists('enviarCorreoReal')) {
                $msg = "
                    <div style='text-align:center; padding:20px;'>
                        <h2 style='color:#1e293b;'>Cuenta Bloqueada</h2>
                        <p style='color:#64748b;'>Hola <b>{$res['usuario']}</b>, tu cuenta fue bloqueada por múltiples intentos fallidos.</p>
                        <p style='color:#64748b;'>Usa este código para desbloquearla:</p>
                        <h1 style='color:#0ea5e9; font-size:48px; letter-spacing:10px;
                                   background:#f8fafc; padding:20px; border-radius:10px;
                                   border:2px dashed #0ea5e9; display:inline-block;'>
                            {$res['codigo']}
                        </h1>
                        <p style='color:#94a3b8; font-size:13px; margin-top:15px;'>Expira en 15 minutos.</p>
                    </div>";
                enviarCorreoReal($email, '🔒 Tu cuenta fue bloqueada - TechStore', $msg);
            }
            header("Location: index.php?c=auth&a=login&error=bloqueado&e=$url_e"); exit;
        } elseif (is_string($user) && str_starts_with($user, 'intentos_')) {
            $restantes = str_replace('intentos_', '', $user);
            header("Location: index.php?c=auth&a=login&error=intentos&restantes=$restantes&e=$url_e"); exit;
        } elseif ($user) { 
            if(session_status() === PHP_SESSION_NONE) session_start();
            session_regenerate_id(true); 
            $_SESSION['usuario'] = $user['usuario']; 
            $_SESSION['rol'] = $user['rol']; 
            $_SESSION['id_usuario'] = $user['id']; 
            if ($user['rol'] == 'admin') { header("Location: index.php?c=admin&a=dashboard"); } 
            else { header("Location: index.php"); } 
            exit; 
        } else { 
            header("Location: index.php?c=auth&a=login&error=1&e=$url_e"); exit; 
        } 
    }

    // Muestra el formulario para ingresar el código de desbloqueo
    public function desbloqueoForm() {
        $email = $_GET['e'] ?? '';
        require_once 'views/auth/desbloqueo.php';
    }

    // Envía el código al correo del usuario bloqueado
    public function enviarCodigoDesbloqueo() {
        $email = $_POST['email'] ?? '';
        $res = Usuario::generarCodigoDesbloqueo($email);
        if ($res && function_exists('enviarCorreoReal')) {
            $msg = "
                <div style='text-align:center; padding:20px;'>
                    <h2 style='color:#1e293b;'>Código de Desbloqueo</h2>
                    <p style='color:#64748b;'>Hola <b>{$res['usuario']}</b>, usa este código para desbloquear tu cuenta:</p>
                    <h1 style='color:#0ea5e9; font-size:48px; letter-spacing:10px;
                               background:#f8fafc; padding:20px; border-radius:10px;
                               border:2px dashed #0ea5e9; display:inline-block;'>
                        {$res['codigo']}
                    </h1>
                    <p style='color:#94a3b8; font-size:13px; margin-top:15px;'>Expira en 15 minutos. Si no fuiste tú, ignora este mensaje.</p>
                </div>";
            enviarCorreoReal($email, '🔑 Código de Desbloqueo - TechStore', $msg);
        }
        $url_e = urlencode($email);
        header("Location: index.php?c=auth&a=desbloqueoForm&e=$url_e&msg=codigo_enviado"); exit;
    }

    // Verifica el código ingresado y desbloquea la cuenta
    public function verificarDesbloqueo() {
        $email  = $_POST['email'] ?? '';
        $codigo = trim($_POST['codigo'] ?? '');
        $url_e  = urlencode($email);
        if (Usuario::verificarCodigoDesbloqueo($email, $codigo)) {
            header("Location: index.php?c=auth&a=login&msg=cuenta_desbloqueada&e=$url_e"); exit;
        } else {
            header("Location: index.php?c=auth&a=desbloqueoForm&e=$url_e&error=codigo_invalido"); exit;
        }
    } 

    public function salir() { 
        if(session_status() === PHP_SESSION_NONE) session_start();
        session_destroy(); header("Location: index.php"); exit;
    } 

    public function recuperar() { require_once 'views/auth/recuperar.php'; } 

    public function procesarRecuperacion() { 
        if(function_exists('check_csrf')) check_csrf('POST'); 
        $res = Usuario::generarTokenRecuperacion($_POST['email']); 
        if($res){ 
            $link = "https://" . $_SERVER['HTTP_HOST'] . "/tienda2/index.php?c=auth&a=restablecer&token=" . $res['token']; 
            if(function_exists('enviarCorreoReal')) enviarCorreoReal($_POST['email'], "Recuperar Contraseña", "<a href='$link'>Restablecer Contraseña</a>"); 
        } 
        header("Location: index.php?c=auth&a=recuperar&msg=enviado"); exit;
    } 

    public function restablecer() { $token = $_GET['token'] ?? ''; require_once 'views/auth/restablecer.php'; } 

    public function procesarRestablecer() { 
        if(function_exists('check_csrf')) check_csrf('POST'); 
        $token = $_POST['token'] ?? ''; $password = $_POST['password'] ?? '';

        if (!preg_match('/^(?=.*[A-Z])(?=.*\d).{8,}$/', $password)) { 
            header("Location: index.php?c=auth&a=restablecer&token=".$token."&error=clave"); exit; 
        } 

        // Desbloquear al usuario automáticamente si recupera su clave
        require_once 'config/db.php'; $db = Conexion::conectar();
        $st = $db->prepare("SELECT id FROM usuarios WHERE token_recuperacion = ?");
        $st->bind_param("s", $token); $st->execute();
        $res = $st->get_result();
        if($row = $res->fetch_assoc()) {
            $db->query("UPDATE usuarios SET intentos_fallidos = 0, bloqueo_hasta = NULL WHERE id = " . $row['id']);
        }

        if(Usuario::verificarRestablecer($token, $password)){ header("Location: index.php?c=auth&a=login&msg=pass_actualizado"); } 
        else { header("Location: index.php?c=auth&a=restablecer&error=invalido"); } 
        exit;
    } 
} 
?>