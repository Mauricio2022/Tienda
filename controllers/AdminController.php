<?php require_once 'models/Usuario.php';
require_once 'models/Producto.php';
require_once 'models/Pedido.php';
require_once 'models/Sistema.php';
class AdminController
{
    public function __construct()
    {
        if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'admin') {
            header("Location: index.php");
            exit;
        }
    }
    public function dashboard()
    {
        $db = Conexion::conectar();
        $f_inicio = $_GET['f_inicio'] ?? date('Y-m-01');
        $f_fin = $_GET['f_fin'] ?? date('Y-m-t');
        $st = $db->prepare("SELECT SUM(total) as t FROM pedidos WHERE estado != 'Cancelado' AND DATE(fecha) >= ? AND DATE(fecha) <= ?");
        $st->bind_param("ss", $f_inicio, $f_fin);
        $st->execute();
        $ingresos = $st->get_result()->fetch_assoc()['t'] ?? 0;
        $st_g = $db->prepare("SELECT estado, COUNT(*) as cantidad FROM pedidos WHERE DATE(fecha) >= ? AND DATE(fecha) <= ? GROUP BY estado");
        $st_g->bind_param("ss", $f_inicio, $f_fin);
        $st_g->execute();
        $pedidos_grafico = $st_g->get_result()->fetch_all(MYSQLI_ASSOC);
        $stock_bajo = $db->query("SELECT * FROM productos WHERE stock <= 5")->fetch_all(MYSQLI_ASSOC);
        $conf = Sistema::getConfig();
        require_once 'views/admin/dashboard.php';
    }
    public function configTienda()
    {
        $conf = Sistema::getConfig();
        require_once 'views/admin/configuracion.php';
    }
    public function guardarConfig()
    {
        check_csrf('POST');
        $img = '';
        if (isset($_FILES['hero_imagen']) && $_FILES['hero_imagen']['error'] == 0) {
            $ext = pathinfo($_FILES['hero_imagen']['name'], PATHINFO_EXTENSION);
            $ruta = 'assets/uploads/hero_' . time() . '.' . $ext;
            move_uploaded_file($_FILES['hero_imagen']['tmp_name'], $ruta);
            $img = $ruta;
        }
        Sistema::updateConfig($_POST['hero_titulo'], $_POST['hero_subtitulo'], $img);
        registrarLog('Configuración CMS', 'Se actualizó el banner principal');
        header("Location: index.php?c=admin&a=configTienda&msg=ok");
    }
    public function toggleMantenimiento()
    {
        check_csrf('GET');
        Sistema::toggleMantenimiento();
        registrarLog('Sistema', 'Modo Mantenimiento modificado');
        header("Location: index.php?c=admin&a=dashboard");
    }
    public function logs()
    {
        $logs = Sistema::getLogs();
        require_once 'views/admin/logs.php';
    }
    public function carritosAbandonados()
    {
        $db = Conexion::conectar();
        $res = $db->query("SELECT c.*, u.usuario, u.email FROM carritos_activos c JOIN usuarios u ON c.id_usuario=u.id WHERE c.ultima_modificacion < DATE_SUB(NOW(), INTERVAL 2 HOUR) ORDER BY c.ultima_modificacion DESC");
        $abandonados = [];
        while ($f = $res->fetch_assoc()) $abandonados[] = $f;
        require_once 'views/admin/carritos_abandonados.php';
    }
    public function recordarCarrito()
    {
        check_csrf('GET');
        $db = Conexion::conectar();
        $st = $db->prepare("SELECT email, usuario FROM usuarios WHERE id=?");
        $st->bind_param("i", $_GET['id_usuario']);
        $st->execute();
        $u = $st->get_result()->fetch_assoc();
        if ($u) {
            enviarCorreoReal($u['email'], '¡Olvidaste algo en tu carrito!', "<h3>Hola " . e($u['usuario']) . "</h3><p>Vimos que dejaste unos productos increíbles en tu carrito. Entra a tu cuenta para completar tu compra con envío gratis.</p>");
            registrarLog('Marketing', 'Correo carrito abandonado enviado a ' . $u['email']);
        }
        header("Location: index.php?c=admin&a=carritosAbandonados&msg=enviado");
    }
    public function respaldoSQL()
    {
        $db = Conexion::conectar();
        $tablas = [];
        $r = $db->query("SHOW TABLES");
        while ($row = $r->fetch_row()) $tablas[] = $row[0];
        $sql = "-- Respaldo TechStore\n-- Fecha: " . date('Y-m-d H:i:s') . "\n\n";
        foreach ($tablas as $t) {
            $res = $db->query("SELECT * FROM $t");
            $sql .= "DROP TABLE IF EXISTS $t;\n";
            $row2 = $db->query("SHOW CREATE TABLE $t")->fetch_row();
            $sql .= $row2[1] . ";\n\n";
            while ($row = $res->fetch_assoc()) {
                $vals = array_map(function ($v) use ($db) {
                    return isset($v) ? "'" . $db->real_escape_string($v) . "'" : "NULL";
                }, array_values($row));
                $sql .= "INSERT INTO $t VALUES (" . implode(", ", $vals) . ");\n";
            }
            $sql .= "\n\n";
        }
        registrarLog('Sistema', 'Admin descargó respaldo SQL completo');
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename=backup_techstore_' . date('Ymd_His') . '.sql');
        echo $sql;
        exit;
    }
    public function exportarPedidosCSV()
    {
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename=pedidos_' . date('Y-m-d') . '.csv');
        $s = fopen('php://output', 'w');
        fputcsv($s, ['ID Orden', 'Cliente', 'Total', 'Pago', 'Estado', 'Fecha']);
        foreach (Pedido::obtenerTodos() as $p) fputcsv($s, [$p['id'], $p['usuario'], $p['total'], $p['metodo_pago'], $p['estado'], $p['fecha']]);
        fclose($s);
        exit;
    }
    public function exportarInventarioCSV()
    {
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename=inventario_' . date('Y-m-d') . '.csv');
        $s = fopen('php://output', 'w');
        fputcsv($s, ['ID', 'Categoria', 'Nombre', 'Precio', 'Stock']);
        foreach (Producto::obtenerTodos() as $p) fputcsv($s, [$p['id'], $p['categoria'], $p['nombre'], $p['precio'], $p['stock']]);
        fclose($s);
        exit;
    }
    public function usuarios()
    {
        $usuarios = Usuario::obtenerTodos();
        require_once 'views/admin/usuarios.php';
    }
    public function crearUsuario()
    {
        check_csrf('POST');
        if (!preg_match('/^(?=.*[A-Z])(?=.*\d).{8,}$/', $_POST['password'])) {
            header("Location: index.php?c=admin&a=usuarios&error=clave");
            exit;
        }
        Usuario::crear($_POST['usuario'], $_POST['email'], $_POST['password'], $_POST['rol']);
        registrarLog('Admin Creó Usuario', 'Email: ' . $_POST['email']);
        header("Location: index.php?c=admin&a=usuarios");
    }
    public function eliminarUsuario()
    {
        check_csrf('GET');
        Usuario::eliminar($_GET['id']);
        registrarLog('Admin Eliminó Usuario', 'ID: ' . $_GET['id']);
        header("Location: index.php?c=admin&a=usuarios");
    }
    public function editarUsuario()
    {
        $user = Usuario::obtenerPorId($_GET['id']);
        require_once 'views/admin/editar_usuario.php';
    }
    public function actualizarUsuario()
    {
        check_csrf('POST');
        if (!empty($_POST['password']) && !preg_match('/^(?=.*[A-Z])(?=.*\d).{8,}$/', $_POST['password'])) die("Clave débil");
        Usuario::actualizarPorAdmin($_POST['id'], $_POST['usuario'], $_POST['email'], $_POST['rol'], $_POST['direccion'] ?? '', $_POST['telefono'] ?? '', $_POST['password'] ?? '');
        registrarLog('Admin Editó Usuario', 'ID: ' . $_POST['id']);
        header("Location: index.php?c=admin&a=usuarios&msg=editado");
    }
    public function desbloquearUsuario()
    {
        check_csrf('GET');
        Usuario::desbloquear($_GET['id']);
        registrarLog('Admin Desbloqueó Usuario', 'ID: ' . $_GET['id']);
        header("Location: index.php?c=admin&a=usuarios&msg=desbloqueado");
    }

    // ── PRODUCTOS ────────────────────────────────────────────────────────────

    public function productos()
    {
        // Activos: archivado = 0
        $productos   = Producto::obtenerTodos();

        // Archivados: archivado = 1
        $db          = Conexion::conectar();
        $res         = $db->query("
            SELECT p.*, c.nombre AS categoria
            FROM productos p
            LEFT JOIN categorias c ON p.id_categoria = c.id
            WHERE p.archivado = 1
            ORDER BY p.id DESC
        ");
        $archivados  = $res->fetch_all(MYSQLI_ASSOC);

        $categorias  = Producto::obtenerCategorias();
        require_once 'views/admin/productos.php';
    }

    public function crearProducto()
    {
        check_csrf('POST');
        $imagenes = [];
        if (!empty($_POST['imagen_url'])) $imagenes[] = $_POST['imagen_url'];
        if (isset($_FILES['imagenes'])) {
            for ($i = 0; $i < count($_FILES['imagenes']['name']) && $i < 5; $i++) {
                if ($_FILES['imagenes']['error'][$i] == 0) {
                    $ext = pathinfo($_FILES['imagenes']['name'][$i], PATHINFO_EXTENSION);
                    $ruta = 'assets/uploads/prod_' . time() . '_' . $i . '.' . $ext;
                    move_uploaded_file($_FILES['imagenes']['tmp_name'][$i], $ruta);
                    $imagenes[] = $ruta;
                }
            }
        }
        $imagenes = array_pad($imagenes, 5, '');
        Producto::crear($_POST['id_categoria'], substr(trim($_POST['nombre']), 0, 100), $_POST['descripcion'], $_POST['precio'], $_POST['precio_anterior'], $_POST['stock'], $imagenes[0], $imagenes[1], $imagenes[2], $imagenes[3], $imagenes[4]);
        registrarLog('Admin Creó Producto', 'Nombre: ' . $_POST['nombre']);
        header("Location: index.php?c=admin&a=productos");
    }

    public function editarProducto()
    {
        $p = Producto::obtenerPorId($_GET['id']);
        $categorias = Producto::obtenerCategorias();
        require_once 'views/admin/editar_producto.php';
    }

    public function actualizarProducto()
    {
        check_csrf('POST');
        $p_antiguo = Producto::obtenerPorId($_POST['id']);
        $imagenes = [$p_antiguo['imagen'], $p_antiguo['imagen2'], $p_antiguo['imagen3'], $p_antiguo['imagen4'], $p_antiguo['imagen5']];
        if (isset($_FILES['imagenes']) && $_FILES['imagenes']['error'][0] == 0) {
            $imagenes = [];
            for ($i = 0; $i < count($_FILES['imagenes']['name']) && $i < 5; $i++) {
                if ($_FILES['imagenes']['error'][$i] == 0) {
                    $ext = pathinfo($_FILES['imagenes']['name'][$i], PATHINFO_EXTENSION);
                    $ruta = 'assets/uploads/prod_' . time() . '_' . $i . '.' . $ext;
                    move_uploaded_file($_FILES['imagenes']['tmp_name'][$i], $ruta);
                    $imagenes[] = $ruta;
                }
            }
        } else if (!empty($_POST['imagen_url'])) {
            $imagenes[0] = $_POST['imagen_url'];
        }
        $imagenes = array_pad($imagenes, 5, '');
        Producto::actualizar($_POST['id'], $_POST['id_categoria'], substr(trim($_POST['nombre']), 0, 100), $_POST['descripcion'] ?? '', $_POST['precio'], $_POST['precio_anterior'], $_POST['stock'], $imagenes[0], $imagenes[1], $imagenes[2], $imagenes[3], $imagenes[4]);
        registrarLog('Admin Editó Producto', 'ID: ' . $_POST['id']);
        header("Location: index.php?c=admin&a=productos&msg=editado");
    }

    public function eliminarProducto()
    {
        check_csrf('POST');
        $id = (int)($_POST['id'] ?? 0);
        if (!$id) { header("Location: index.php?c=admin&a=productos&error=id"); exit; }
        Producto::eliminar($id);
        registrarLog('Admin Eliminó Producto', 'ID: ' . $id);
        header("Location: index.php?c=admin&a=productos&msg=eliminado");
    }

    // ── NUEVO: Archivar producto (oculta de la tienda, no elimina) ────────────
    public function archivarProducto()
    {
        check_csrf('POST');
        $id = (int)($_POST['id'] ?? 0);
        if (!$id) { header("Location: index.php?c=admin&a=productos&error=id"); exit; }

        $db = Conexion::conectar();
        $st = $db->prepare("UPDATE productos SET archivado = 1 WHERE id = ?");
        $st->bind_param("i", $id);
        $st->execute();

        registrarLog('Admin Archivó Producto', 'ID: ' . $id);
        header("Location: index.php?c=admin&a=productos&msg=archivado");
    }

    // ── NUEVO: Restaurar producto archivado (vuelve a aparecer en la tienda) ──
    public function restaurarProducto()
    {
        check_csrf('POST');
        $id = (int)($_POST['id'] ?? 0);
        if (!$id) { header("Location: index.php?c=admin&a=productos&error=id"); exit; }

        $db = Conexion::conectar();
        $st = $db->prepare("UPDATE productos SET archivado = 0 WHERE id = ?");
        $st->bind_param("i", $id);
        $st->execute();

        registrarLog('Admin Restauró Producto', 'ID: ' . $id);
        header("Location: index.php?c=admin&a=productos&msg=restaurado");
    }

    // ── PEDIDOS ──────────────────────────────────────────────────────────────

    public function pedidos()
    {
        $q = $_GET['q'] ?? '';
        $estado_filtro = $_GET['estado_filtro'] ?? '';
        $pedidos_todos = Pedido::obtenerTodos($q);
        $pedidos = [];
        if ($estado_filtro !== '') {
            foreach ($pedidos_todos as $pt) {
                if ($pt['estado'] == $estado_filtro) $pedidos[] = $pt;
            }
        } else {
            $pedidos = $pedidos_todos;
        }
        require_once 'views/admin/pedidos.php';
    }
    public function actualizarPedido()
    {
        check_csrf('POST');
        Pedido::actualizarEstado($_POST['id'], $_POST['estado']);
        $ped = Pedido::obtenerPorId($_POST['id']);
        enviarCorreoReal($ped['email'], "Actualización de Orden #" . $ped['id'], "<h3>Hola " . e($ped['usuario']) . ",</h3><p>El estado de tu orden ha sido actualizado a: <b style='color:#0ea5e9; font-size:18px;'>" . e($_POST['estado']) . "</b></p><p>Puedes revisar los detalles entrando a tu cuenta.</p>");
        registrarLog('Cambio Estado Pedido', 'Orden #' . $_POST['id'] . ' paso a ' . $_POST['estado']);
        header("Location: index.php?c=admin&a=pedidos");
    }

    // Endpoint JSON para polling en tiempo real desde pedidos.php
    public function pedidosAjax() {
        ob_clean();
        header('Content-Type: application/json; charset=utf-8');
        if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'admin') { echo json_encode(['error' => 'No autorizado']); exit; }
        $pedidos = Pedido::obtenerTodos('');
        echo json_encode(['pedidos' => $pedidos]);
        exit;
    }

    // Versión AJAX de actualizarPedido — responde JSON sin redirigir
    public function actualizarPedidoAjax()
    {
        ob_clean();
        header('Content-Type: application/json; charset=utf-8');
        check_csrf('POST');
        $id     = (int)($_POST['id'] ?? 0);
        $estado = $_POST['estado'] ?? '';
        if (!$id || !$estado) { echo json_encode(['success' => false, 'msg' => 'Datos inválidos']); exit; }

        Pedido::actualizarEstado($id, $estado);
        $ped = Pedido::obtenerPorId($id);
        if ($ped) {
            enviarCorreoReal($ped['email'], "Actualización de Orden #" . $ped['id'], "<h3>Hola " . e($ped['usuario']) . ",</h3><p>El estado de tu orden ha sido actualizado a: <b style='color:#0ea5e9; font-size:18px;'>" . e($estado) . "</b></p><p>Puedes revisar los detalles entrando a tu cuenta.</p>");
        }
        registrarLog('Cambio Estado Pedido', 'Orden #' . $id . ' pasó a ' . $estado);
        echo json_encode(['success' => true, 'id' => $id, 'estado' => $estado]);
        exit;
    }
    public function detallesPedidoAjax()
    {
        if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'admin') exit;
        $pedido = Pedido::obtenerPorId($_GET['id']);
        $detalles = Pedido::obtenerDetalles($_GET['id']);
        $tel_limpio = preg_replace('/[^0-9]/', '', $pedido['telefono']);
        $html = "<div style='text-align:left;'> <h4 style='color:#0ea5e9; margin-bottom:10px; border-bottom:2px solid var(--border-color); padding-bottom:5px;'>👤 Datos del Cliente</h4> <p style='margin:5px 0;'><b>Nombre:</b> " . e($pedido['usuario']) . "</p> <p style='margin:5px 0;'><b>Email:</b> " . e($pedido['email']) . "</p> <p style='margin:5px 0; display:flex; align-items:center; gap:10px;'><b>Tel:</b> " . e($pedido['telefono']) . " <a href='https://wa.me/503" . $tel_limpio . "' target='_blank' style='background:#25d366; color:white; padding:4px 10px; border-radius:15px; text-decoration:none; font-size:12px; font-weight:bold;'>💬 Chatear</a></p> <h4 style='color:#0ea5e9; margin:15px 0 10px 0; border-bottom:2px solid var(--border-color); padding-bottom:5px;'>📍 Dirección de Envío</h4> <p style='margin:5px 0;'><b>Ubicación:</b> " . e($pedido['departamento']) . ", " . e($pedido['municipio']) . "</p> <p style='margin:5px 0;'><b>Detalle:</b> " . e($pedido['direccion']) . "</p> <h4 style='color:#0ea5e9; margin:15px 0 10px 0; border-bottom:2px solid var(--border-color); padding-bottom:5px;'>🛍️ Productos Comprados</h4><ul style='list-style:none; padding:0; margin:0;'>";
        foreach ($detalles as $d) {
            $html .= "<li style='display:flex; justify-content:space-between; margin-bottom:8px; padding-bottom:8px; border-bottom:1px dashed var(--border-color);'><span>" . e($d['nombre']) . "</span> <b style='color:#10b981;'>$" . number_format($d['precio'], 2) . "</b></li>";
        }
        $html .= "</ul><div style='text-align:right; font-size:20px; margin-top:15px;'><b>Total pagado: <span style='color:#0ea5e9;'>$" . number_format($pedido['total'], 2) . "</span></b></div></div>";
        echo json_encode(['html' => $html]);
        exit;
    }

    // === MOTOR DEL MODAL DEL OJO (A PRUEBA DE FALLOS) ===
    public function obtenerDetallesPedido() {
        ob_clean();
        header('Content-Type: application/json; charset=utf-8');
        
        if(session_status() === PHP_SESSION_NONE) session_start();
        require_once 'config/db.php';
        $db = Conexion::conectar();
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        
        if ($id === 0) { echo json_encode(['error' => 'ID inválido recibido por el servidor.']); exit; }

        $st = $db->prepare("SELECT p.*, u.usuario, u.email, u.telefono, u.direccion as dir_usuario FROM pedidos p LEFT JOIN usuarios u ON p.id_usuario = u.id WHERE p.id = ?");
        $st->bind_param("i", $id); $st->execute();
        $pedido = $st->get_result()->fetch_assoc();
        
        if(!$pedido) { echo json_encode(['error' => 'No se encontró el pedido en la base de datos.']); exit; }

        $detalles = [];
        try {
            $st2 = $db->prepare("SELECT d.cantidad, d.precio, pr.nombre FROM detalles_pedido d JOIN productos pr ON d.id_producto = pr.id WHERE d.id_pedido = ?");
            if($st2) {
                $st2->bind_param("i", $id); 
                $st2->execute();
                $res2 = $st2->get_result();
                while($row2 = $res2->fetch_assoc()) {
                    $detalles[] = $row2;
                }
            }
        } catch(Exception $e) {}

        echo json_encode(['pedido' => $pedido, 'detalles' => $detalles]);
        exit;
    }

    // === MOTOR DE GRÁFICAS AVANZADAS ===
    public function obtenerDatosGraficas() {
        ob_clean(); header('Content-Type: application/json; charset=utf-8');
        require_once 'config/db.php'; $db = Conexion::conectar();
        
        $ventas_mes = []; $meses = [];
        for ($i = 5; $i >= 0; $i--) {
            $mes = date('Y-m', strtotime("-$i months"));
            $st = $db->query("SELECT SUM(total) as total FROM pedidos WHERE DATE_FORMAT(fecha, '%Y-%m') = '$mes' AND estado != 'cancelado'");
            $row = $st->fetch_assoc();
            $meses[] = date('M', strtotime($mes . '-01'));
            $ventas_mes[] = $row['total'] ? (float)$row['total'] : 0;
        }

        $top_nombres = []; $top_cantidades = [];
        try {
            $st2 = $db->query("SELECT pr.nombre, SUM(d.cantidad) as cant FROM detalles_pedido d JOIN productos pr ON d.id_producto = pr.id GROUP BY d.id_producto ORDER BY cant DESC LIMIT 5");
            while($row = $st2->fetch_assoc()) {
                $top_nombres[] = substr($row['nombre'], 0, 15) . '...';
                $top_cantidades[] = (int)$row['cant'];
            }
        } catch(Exception $e) {}

        echo json_encode(['meses' => $meses, 'ventas' => $ventas_mes, 'top_nombres' => $top_nombres, 'top_cantidades' => $top_cantidades]);
        exit;
    }

    // === MOTOR DE NOTIFICACIONES ===
    public function obtenerNotificaciones() {
        ob_clean(); header('Content-Type: application/json; charset=utf-8');
        require_once 'config/db.php'; $db = Conexion::conectar();
        $res = $db->query("SELECT * FROM notificaciones_admin WHERE leida = 0 ORDER BY fecha DESC LIMIT 10");
        $notas = [];
        while($r = $res->fetch_assoc()) $notas[] = $r;
        echo json_encode($notas); exit;
    }

    public function marcarNotificacionesLeidas() {
        require_once 'config/db.php'; $db = Conexion::conectar();
        $db->query("UPDATE notificaciones_admin SET leida = 1 WHERE leida = 0");
        exit;
    }

    // === AUDITORÍA DE USUARIOS ===
    public function obtenerDetallesUsuario() {
        ob_clean(); header('Content-Type: application/json; charset=utf-8');
        require_once 'config/db.php'; $db = Conexion::conectar();
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        $st = $db->prepare("SELECT id, usuario, email, rol, direccion, telefono, departamento, municipio, intentos_fallidos, bloqueo_hasta, verificado FROM usuarios WHERE id = ?");
        $st->bind_param("i", $id); $st->execute();
        $user = $st->get_result()->fetch_assoc();
        echo json_encode($user); exit;
    }
    
    public function desbloquearUsuarioAjax() {
        if(function_exists('check_csrf')) check_csrf('POST');
        require_once 'config/db.php'; $db = Conexion::conectar();
        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        $st = $db->prepare("UPDATE usuarios SET intentos_fallidos=0, bloqueo_hasta=NULL WHERE id=?");
        $st->bind_param("i", $id); 
        echo json_encode(['success' => $st->execute()]); exit;
    }

    // === MOTOR DEL OJO (INFO DE PEDIDOS) ===
    public function obtenerDetallesPedidoAjax() {
        ob_clean(); header('Content-Type: application/json; charset=utf-8');
        require_once 'config/db.php'; $db = Conexion::conectar();
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        
        $st = $db->prepare("SELECT p.*, u.usuario, u.email, u.telefono, u.direccion as dir_usuario FROM pedidos p JOIN usuarios u ON p.id_usuario = u.id WHERE p.id = ?");
        $st->bind_param("i", $id); $st->execute();
        $pedido = $st->get_result()->fetch_assoc();
        
        if(!$pedido) { echo json_encode(['error' => true]); exit; }
        
        $detalles = [];
        $st2 = $db->prepare("SELECT d.cantidad, d.precio, pr.nombre FROM detalles_pedido d JOIN productos pr ON d.id_producto = pr.id WHERE d.id_pedido = ?");
        $st2->bind_param("i", $id); $st2->execute();
        $res2 = $st2->get_result();
        while($row = $res2->fetch_assoc()) $detalles[] = $row;
        
        $pedido['direccion'] = !empty($pedido['direccion']) ? $pedido['direccion'] : $pedido['dir_usuario'];
        
        echo json_encode(['pedido' => $pedido, 'detalles' => $detalles]); exit;
    }
}
