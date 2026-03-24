<?php
require_once 'config/db.php';

class Usuario
{

    // Método privado para asegurar que solo los administradores ejecuten funciones sensibles
    private static function checkAdmin()
    {
        if (session_status() === PHP_SESSION_NONE) session_start();
        if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'admin') {
            die("Acceso denegado: Violación de seguridad detectada.");
        }
    }

    public static function login($email, $pass)
    {
        $db = Conexion::conectar();
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';

        // 1. Verificación de Bloqueo por IP (solo para intentos fallidos, no bloquea éxitos)
        $st_ip = $db->prepare("SELECT attempts, blocked_until FROM login_attempts_ip WHERE ip = ?");
        $st_ip->bind_param("s", $ip);
        $st_ip->execute();
        $ip_data = $st_ip->get_result()->fetch_assoc();
        $ip_bloqueada = ($ip_data && !empty($ip_data['blocked_until']) && strtotime($ip_data['blocked_until']) > time());

        $st = $db->prepare("SELECT * FROM usuarios WHERE email=?");
        $st->bind_param("s", $email);
        $st->execute();
        $user = $st->get_result()->fetch_assoc();

        if ($user) {
            // 2. Verificación de bloqueo de cuenta
            if (!empty($user['bloqueo_hasta']) && strtotime($user['bloqueo_hasta']) > time()) return 'bloqueado';

            // 3. Verificación de contraseña
            if (password_verify($pass, $user['password'])) {
                if (isset($user['verificado']) && $user['verificado'] == 0) return 'no_verificado';

                // 4. Limpieza de intentos al login exitoso
                $st_ok = $db->prepare("UPDATE usuarios SET intentos_fallidos = 0, bloqueo_hasta = NULL WHERE id = ?");
                $st_ok->bind_param("i", $user['id']);
                $st_ok->execute();
                $st_ip_ok = $db->prepare("DELETE FROM login_attempts_ip WHERE ip = ?");
                $st_ip_ok->bind_param("s", $ip);
                $st_ip_ok->execute();

                unset($user['password']);
                return $user;
            } else {
                // Siempre registrar fallo del usuario, IP bloqueada solo afecta su propio contador
                $restantes = self::registrarFallo($user['id'], $user['intentos_fallidos'], $ip, $ip_data['attempts'] ?? 0);
                if ($restantes !== null && $restantes <= 0) return 'bloqueado';
                if ($restantes !== null) return 'intentos_' . $restantes;
                // Fallback por si acaso
                $nuevo_intento = $user['intentos_fallidos'] + 1;
                if ($nuevo_intento >= 3) return 'bloqueado';
                return 'intentos_' . (3 - $nuevo_intento);
            }
        } else {
            if (!$ip_bloqueada) {
                self::registrarFallo(null, 0, $ip, $ip_data['attempts'] ?? 0);
            }
        }
        return false;
    }

    private static function registrarFallo($id_usuario, $intentos_usuario, $ip, $intentos_ip)
    {
        $db = Conexion::conectar();

        $intentos_ip++;
        $bloqueo_ip = ($intentos_ip >= 5) ? date('Y-m-d H:i:s', time() + 900) : NULL;
        $st1 = $db->prepare("INSERT INTO login_attempts_ip (ip, attempts, blocked_until) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE attempts = ?, blocked_until = ?");
        $st1->bind_param("sisis", $ip, $intentos_ip, $bloqueo_ip, $intentos_ip, $bloqueo_ip);
        $st1->execute();

        if ($id_usuario) {
            $intentos_usuario++;
            $limite = 3;
            $bloqueo_usuario = ($intentos_usuario >= $limite) ? date('Y-m-d H:i:s', time() + 900) : NULL;
            $st2 = $db->prepare("UPDATE usuarios SET intentos_fallidos=?, bloqueo_hasta=? WHERE id=?");
            $st2->bind_param("isi", $intentos_usuario, $bloqueo_usuario, $id_usuario);
            $st2->execute();
            // Devolver intentos restantes antes del bloqueo
            return max(0, $limite - $intentos_usuario);
        }
        return null;
    }

    // Genera un código numérico de 6 dígitos y lo guarda en la BD (expira en 15 min)
    public static function generarCodigoDesbloqueo($email)
    {
        $db = Conexion::conectar();
        $st = $db->prepare("SELECT id, usuario FROM usuarios WHERE email = ?");
        $st->bind_param("s", $email);
        $st->execute();
        $u = $st->get_result()->fetch_assoc();
        if (!$u) return false;

        $codigo = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $expira = date('Y-m-d H:i:s', time() + 900);
        $st2 = $db->prepare("UPDATE usuarios SET token_recuperacion=?, expira_token=? WHERE id=?");
        $st2->bind_param("ssi", $codigo, $expira, $u['id']);
        $st2->execute();
        return ['codigo' => $codigo, 'usuario' => $u['usuario']];
    }

    // Verifica el código de desbloqueo y libera la cuenta
    public static function verificarCodigoDesbloqueo($email, $codigo)
    {
        $db = Conexion::conectar();
        $st = $db->prepare("SELECT id FROM usuarios WHERE email = ? AND token_recuperacion = ? AND expira_token > NOW()");
        $st->bind_param("ss", $email, $codigo);
        $st->execute();
        $u = $st->get_result()->fetch_assoc();
        if (!$u) return false;

        $st2 = $db->prepare("UPDATE usuarios SET intentos_fallidos=0, bloqueo_hasta=NULL, token_recuperacion=NULL, expira_token=NULL WHERE id=?");
        $st2->bind_param("i", $u['id']);
        $st2->execute();
        return true;
    }

    public static function obtenerPorId($id)
    {
        $db = Conexion::conectar();
        $st = $db->prepare("SELECT id, usuario, email, rol, direccion, telefono, departamento, municipio, verificado FROM usuarios WHERE id=?");
        $st->bind_param("i", $id);
        $st->execute();
        return $st->get_result()->fetch_assoc();
    }

    // Obtener Todos BLINDADO: Exige ser admin y NUNCA extrae passwords
    public static function obtenerTodos()
    {
        self::checkAdmin();
        $db = Conexion::conectar();
        $res = $db->query("SELECT id, usuario, email, rol, direccion, telefono, verificado, intentos_fallidos, bloqueo_hasta FROM usuarios");
        $u = [];
        while ($f = $res->fetch_assoc()) $u[] = $f;
        return $u;
    }

    public static function actualizarPerfil($id, $dir, $tel, $dep, $mun)
    {
        $db = Conexion::conectar();
        $st = $db->prepare("UPDATE usuarios SET direccion=?, telefono=?, departamento=?, municipio=? WHERE id=?");
        $st->bind_param("ssssi", $dir, $tel, $dep, $mun, $id);
        return $st->execute();
    }
    public static function comprobarExiste($u, $e)
    {
        $db = Conexion::conectar();
        $st = $db->prepare("SELECT id FROM usuarios WHERE email=?");
        $st->bind_param("s", $e);
        $st->execute();
        return $st->get_result()->num_rows > 0;
    }

    public static function crearConVerificacion($u, $e, $p, $r, $token)
    {
        $db = Conexion::conectar();
        $h = password_hash($p, PASSWORD_DEFAULT);
        $st = $db->prepare("INSERT INTO usuarios (usuario, email, password, rol, verificado, token_verificacion) VALUES (?, ?, ?, ?, 0, ?)");
        $st->bind_param("sssss", $u, $e, $h, $r, $token);
        return $st->execute();
    }

    public static function crear($u, $e, $p, $r)
    {
        self::checkAdmin();
        $db = Conexion::conectar();
        $h = password_hash($p, PASSWORD_DEFAULT);
        $st = $db->prepare("INSERT INTO usuarios (usuario, email, password, rol, verificado) VALUES (?, ?, ?, ?, 1)");
        $st->bind_param("ssss", $u, $e, $h, $r);
        return $st->execute();
    }

    // Sentencias Preparadas 100%
    public static function verificarCuenta($token)
    {
        $db = Conexion::conectar();
        $st = $db->prepare("SELECT id FROM usuarios WHERE token_verificacion=?");
        $st->bind_param("s", $token);
        $st->execute();
        $u = $st->get_result()->fetch_assoc();
        if ($u) {
            $st_up = $db->prepare("UPDATE usuarios SET verificado=1, token_verificacion=NULL WHERE id=?");
            $st_up->bind_param("i", $u['id']);
            $st_up->execute();
            return true;
        }
        return false;
    }

    public static function eliminar($id)
    {
        self::checkAdmin();
        $db = Conexion::conectar();
        $st = $db->prepare("DELETE FROM usuarios WHERE id=?");
        $st->bind_param("i", $id);
        return $st->execute();
    }

    public static function actualizarPorAdmin($id, $u, $e, $r, $dir, $tel, $p)
    {
        self::checkAdmin();
        $db = Conexion::conectar();
        if (!empty($p)) {
            $h = password_hash($p, PASSWORD_DEFAULT);
            $st = $db->prepare("UPDATE usuarios SET usuario=?, email=?, rol=?, direccion=?, telefono=?, password=? WHERE id=?");
            $st->bind_param("ssssssi", $u, $e, $r, $dir, $tel, $h, $id);
        } else {
            $st = $db->prepare("UPDATE usuarios SET usuario=?, email=?, rol=?, direccion=?, telefono=? WHERE id=?");
            $st->bind_param("sssssi", $u, $e, $r, $dir, $tel, $id);
        }
        return $st->execute();
    }

    public static function desbloquear($id)
    {
        self::checkAdmin();
        $db = Conexion::conectar();
        $st = $db->prepare("UPDATE usuarios SET intentos_fallidos=0, bloqueo_hasta=NULL WHERE id=?");
        $st->bind_param("i", $id);
        return $st->execute();
    }

    public static function generarTokenRecuperacion($email)
    {
        $db = Conexion::conectar();
        $st = $db->prepare("SELECT id, usuario FROM usuarios WHERE email=?");
        $st->bind_param("s", $email);
        $st->execute();
        $u = $st->get_result()->fetch_assoc();
        if ($u) {
            $token = bin2hex(random_bytes(32));
            $expira = date('Y-m-d H:i:s', time() + 3600);
            $st2 = $db->prepare("UPDATE usuarios SET token_recuperacion=?, expira_token=? WHERE id=?");
            $st2->bind_param("ssi", $token, $expira, $u['id']);
            $st2->execute();
            return ['token' => $token, 'usuario' => $u['usuario']];
        }
        return false;
    }

    public static function verificarRestablecer($token, $pass)
    {
        $db = Conexion::conectar();
        $st = $db->prepare("SELECT id FROM usuarios WHERE token_recuperacion=? AND expira_token > NOW()");
        $st->bind_param("s", $token);
        $st->execute();
        $u = $st->get_result()->fetch_assoc();
        if ($u) {
            $h = password_hash($pass, PASSWORD_DEFAULT);
            $st2 = $db->prepare("UPDATE usuarios SET password=?, token_recuperacion=NULL, expira_token=NULL, intentos_fallidos=0, bloqueo_hasta=NULL WHERE id=?");
            $st2->bind_param("si", $h, $u['id']);
            return $st2->execute();
        }
        return false;
    }
}
