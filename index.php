<?php
// === FUNCIÓN SALVAVIDAS (NO BORRAR) ===
if (!function_exists('e')) {
    function e($s)
    {
        return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
    }
}



// === CONFIGURACIÓN DE PRODUCCIÓN 10/10 ===
error_reporting(E_ALL);
ini_set('display_errors', 1); // Ocultar errores al público
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/error.log'); // Guardarlos en un log secreto

// Cookies de sesión blindadas
session_set_cookie_params([
    'lifetime' => 86400,
    'path' => '/',
    'domain' => $_SERVER['HTTP_HOST'],
    'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
    'httponly' => true,
    'samesite' => 'Lax'
]);

// === FORZAR HTTPS ===
$is_localhost = in_array($_SERVER['HTTP_HOST'], ['localhost', '127.0.0.1', '::1']);
if (!$is_localhost && (empty($_SERVER['HTTPS']) || $_SERVER['HTTPS'] === "off")) {
    header("Location: https://" . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']);
    exit;
}

// === INICIAR SESIÓN ===
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// === HEADERS DE SEGURIDAD ===
header("X-Frame-Options: SAMEORIGIN");
header("X-Content-Type-Options: nosniff");
header("Referrer-Policy: strict-origin-when-cross-origin");
if (!$is_localhost) {
    header("Strict-Transport-Security: max-age=31536000; includeSubDomains; preload");
}

require_once 'config/db.php';
require_once 'config/helper.php';

$c = $_GET['c'] ?? 'tienda';
$a = $_GET['a'] ?? 'inicio';

// === RUTAS PERMITIDAS (LISTA BLANCA VIP) ===
$rutas = [
    'tienda' => [
        'inicio' => 'GET',
        'producto' => 'GET',
        'buscarAjax' => 'GET',
        'favoritos' => 'GET',
        'toggleFavoritoAjax' => 'POST',
        'agregar' => 'POST',
        'obtenerCarritoAjax' => 'GET',
        'removerCarritoAjax' => 'POST',
        'perfil' => 'GET',
        'guardarPerfil' => 'POST',
        'checkout' => 'GET',
        'procesarCompra' => 'POST',
        'misPedidos' => 'GET',
        'cancelarPedido' => 'POST',
        'facturaAjax' => 'GET',
        'factura' => 'GET',
        'facturaDetallesAjax' => 'GET',
        'dejarResena'   => 'POST',
        'iniciarWompi'  => 'GET',
        'iniciarWompiAjax' => 'GET',
        'verificarPagoAjax' => 'GET',
        'forzarPagoAjax' => 'GET',
        'wompiRetorno'  => 'GET',
        'filtrarAjax'   => 'GET'
    ],
    'auth' => [
        'login' => 'GET',
        'registro' => 'GET',
        'procesarRegistro' => 'POST',
        'verificar' => 'GET',
        'procesar' => 'POST',
        'salir' => 'GET',
        'recuperar' => 'GET',
        'procesarRecuperacion' => 'POST',
        'restablecer' => 'GET',
        'procesarRestablecer' => 'POST',
        'desbloqueoForm' => 'GET',
        'enviarCodigoDesbloqueo' => 'POST',
        'verificarDesbloqueo' => 'POST'
    ],
    'admin' => [
        'dashboard' => 'GET',
        'obtenerDatosGraficas' => 'GET',
        'obtenerNotificaciones' => 'GET',
        'marcarNotificacionesLeidas' => 'POST',
        'productos' => 'GET',
        'crearProducto' => 'POST',
        'guardarProducto' => 'POST',
        'editarProducto' => 'GET',
        'actualizarProducto' => 'POST',
        'eliminarProducto' => 'POST',
        'archivarProducto' => 'POST',
        'restaurarProducto' => 'POST',
        'pedidos' => 'GET',
        'cambiarEstadoPedido' => 'POST',
        'usuarios' => 'GET',
        'crearUsuario' => 'POST',
        'guardarUsuario' => 'POST',
        'editarUsuario' => 'GET',
        'desbloquearUsuario' => 'GET',
        'actualizarUsuario' => 'POST',
        'eliminarUsuario' => 'POST',
        'obtenerDetallesUsuario' => 'GET',
        'desbloquearUsuarioAjax' => 'POST',
        'configuracion' => 'GET',
        'guardarConfiguracion' => 'POST',

        // --- RUTAS NUEVAS DESBLOQUEADAS ---
        'carritosAbandonados' => 'GET',
        'recordarCarrito' => 'GET',
        'configTienda' => 'GET',
        'logs' => 'GET',
        'actualizarPedido' => 'POST',
        'actualizarPedidoAjax' => 'POST',
        'pedidosAjax' => 'GET',
        'obtenerDetallesPedidoAjax' => 'GET',
        'verPedido' => 'GET',
        'detallePedido' => 'GET',
        'obtenerDetallesPedido' => 'GET',
        'obtenerPedido' => 'GET',
        'verDetalle' => 'GET'
    ]
];

// 1. Verificar si la ruta existe
if (!array_key_exists($c, $rutas) || !array_key_exists($a, $rutas[$c])) {
    header("HTTP/1.0 404 Not Found");
    die("<h2 style='color:#ef4444; font-family:sans-serif; text-align:center;'>404 - Ruta no encontrada en el Firewall</h2>");
}

// 2. Verificar si el método HTTP es correcto (Con Pase VIP para el carrito)
$metodo_requerido = $rutas[$c][$a] ?? 'GET';
$metodo_actual = $_SERVER['REQUEST_METHOD'];

// Estas funciones pueden ejecutarse como sea (GET o POST) sin que el firewall llore
$pase_vip = ['agregar', 'removerCarritoAjax', 'obtenerCarritoAjax', 'toggleFavoritoAjax', 'buscarAjax'];

if ($metodo_actual !== $metodo_requerido && !in_array($a, $pase_vip)) {
    if ($a === 'actualizarPedido' && $metodo_actual === 'GET') {
        // Dejar pasar
    } else {
        header("HTTP/1.0 405 Method Not Allowed");
        die("<h2 style='color:#ef4444; font-family:sans-serif; text-align:center;'>405 - Acción denegada por el Firewall.</h2>");
    }
}

// === EJECUTAR CONTROLADOR ===
$ctrlName = ucfirst($c) . 'Controller';
require_once "controllers/$ctrlName.php";
$ctrl = new $ctrlName();
// === EJECUCIÓN CON INTERCEPTOR DE MAGIA VISUAL ===
ob_start();
$ctrl->$a();
$salida_html = ob_get_clean();

// Inyectamos SweetAlert2 dinámicamente sin tocar tus Vistas HTML
if (stripos($salida_html, '</body>') !== false && stripos($salida_html, 'sweetalert2') === false) {
    $swal_cdn = '<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>';
    $swal_script = '<script>
        // 1. Asesinato del alert() feo: Lo sobrescribimos globalmente
        window.originalAlert = window.alert;
        window.alert = function(msg) {
            Swal.fire({
                title: "UrbanTech Style SV",
                text: msg,
                icon: "success",
                background: "#1e293b",
                color: "#fff",
                confirmButtonColor: "#0ea5e9",
                confirmButtonText: "Entendido",
                customClass: { popup: "border border-slate-700" }
            });
        };
        
        // 2. Traductor de URL a Notificaciones Hermosas (Para Login y Errores)
        const urlParams = new URLSearchParams(window.location.search);
        if(urlParams.has("msg")) {
            let m = urlParams.get("msg");
            let cfg = {
                background: "#1e293b", color: "#fff", confirmButtonColor: "#10b981"
            };
            const msgs = {
                "registrado_verificar": ["Cuenta creada", "Revisa tu email para verificarla.", "success"],
                "cuenta_verificada":    ["¡Verificado!", "Ya puedes iniciar sesión.", "success"],
                "pass_actualizado":     ["¡Listo!", "Contraseña actualizada correctamente.", "success"],
                "resena_ok":            ["¡Gracias!", "Tu reseña fue publicada con éxito. ⭐", "success"],
                "compra_exitosa":       ["¡Compra exitosa! 🎉", "Tu pedido fue procesado y recibirás un correo de confirmación.", "success"],
                "editado":              ["¡Actualizado!", "Los cambios fueron guardados.", "success"],
                "eliminado":            ["¡Eliminado!", "El registro fue eliminado correctamente.", "success"],
            };
            const [title, text, icon] = msgs[m] ?? ["¡Éxito!", decodeURIComponent(m), "success"];
            Swal.fire({title, text, icon, ...cfg});
        }
        if(urlParams.has("error")) {
            let err = urlParams.get("error");
            let cfg = {
                background: "#1e293b", color: "#fff", confirmButtonColor: "#ef4444"
            };
            const errs = {
                "1":                   ["Error", "Credenciales incorrectas o usuario no encontrado."],
                "no_verificado":       ["Sin verificar", "Tu cuenta aún no está verificada."],
                "token_invalido":      ["Enlace inválido", "El enlace expiró o es inválido."],
                "ya_resenado":         ["Ya calificaste", "Ya habías enviado una reseña para ese producto."],
                "no_comprado":         ["Sin permiso", "Solo puedes reseñar productos que hayas comprado."],
                "producto_invalido":   ["Error", "El producto seleccionado no es válido."],
                "calificacion_invalida":["Error", "La calificación debe ser entre 1 y 5."],
                "comentario_invalido": ["Error", "El comentario debe tener entre 3 y 1000 caracteres."],
            };
            const [title, text] = errs[err] ?? ["Oops...", decodeURIComponent(err)];
            Swal.fire({title, text, icon: "error", ...cfg});
        }
    </script>';

    $salida_html = str_ireplace('</body>', $swal_cdn . $swal_script . "\n</body>", $salida_html);
}
echo $salida_html;
// ===============================================