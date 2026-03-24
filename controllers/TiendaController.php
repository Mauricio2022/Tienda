<?php
require_once 'models/Producto.php';
require_once 'models/Usuario.php';
require_once 'models/Pedido.php';
require_once 'models/Sistema.php';

class TiendaController
{
    private function sincronizarCarrito()
    {
        if (isset($_SESSION['id_usuario']) && isset($_SESSION['carrito'])) {
            $db = Conexion::conectar();
            $j = json_encode($_SESSION['carrito']);
            $st = $db->prepare("INSERT INTO carritos_activos (id_usuario, contenido_json) VALUES (?,?) ON DUPLICATE KEY UPDATE contenido_json=?");
            $st->bind_param("iss", $_SESSION['id_usuario'], $j, $j);
            $st->execute();
        }
    }

    public function inicio()
    {
        $q = $_GET['q'] ?? '';
        $cat = isset($_GET['cat']) ? (int)$_GET['cat'] : 0;
        $orden = $_GET['orden'] ?? 'reciente';
        $id_user = $_SESSION['id_usuario'] ?? 0;
        $productos = Producto::obtenerTodos($q, $cat, $orden, $id_user);
        $categorias = Producto::obtenerCategorias();
        $conf = Sistema::getConfig();
        require_once 'views/tienda/inicio.php';
    }

    public function producto()
    {
        $id = (int)($_GET['id'] ?? 0);
        $p = Producto::obtenerPorId($id);
        if (!$p) {
            header('Location: index.php');
            exit;
        }
        $similares = Producto::obtenerSimilares($p['id_categoria'], $p['id'], 4);
        $resenas = Producto::obtenerResenas($id);
        require_once 'views/tienda/producto.php';
    }

    public function buscarAjax()
    {
        $q = $_GET['q'] ?? '';
        $p = Producto::obtenerTodos($q);
        echo json_encode($p);
        exit;
    }

    public function favoritos()
    {
        if (!isset($_SESSION['id_usuario'])) {
            header("Location: index.php?c=auth&a=login");
            exit;
        }
        $productos = Producto::obtenerMisFavoritos($_SESSION['id_usuario']);
        require_once 'views/tienda/favoritos.php';
    }

    public function toggleFavoritoAjax()
    {
        if (!isset($_SESSION['id_usuario'])) {
            echo json_encode(['status' => 'login']);
            exit;
        }
        $res = Producto::toggleFavorito($_GET['id'], $_SESSION['id_usuario']);
        echo json_encode(['status' => $res]);
        exit;
    }

    public function agregar()
    {
        if (!isset($_SESSION['carrito'])) {
            $_SESSION['carrito'] = [];
        }

        // Aceptar POST prioritario, pero sin bloquear GET
        $id  = (int)($_POST['id']  ?? $_GET['id']  ?? 0);
        $qty = (int)($_POST['qty'] ?? $_GET['qty'] ?? 1);

        $qty = max(1, $qty);

        if ($id <= 0) {
            echo json_encode(['status' => 'error', 'msg' => 'ID inválido.']);
            exit;
        }

        $prod = Producto::obtenerPorId($id);

        if (!$prod) {
            echo json_encode(['status' => 'error', 'msg' => 'Producto no encontrado.']);
            exit;
        }

        // Calcular cuánto ya hay en carrito
        $cant_en_carrito = 0;
        foreach ($_SESSION['carrito'] as $item) {
            if ($item['id'] == $id) {
                $cant_en_carrito += ($item['cantidad'] ?? 1);
            }
        }

        $disponible = $prod['stock'] - $cant_en_carrito;

        if ($disponible <= 0) {
            echo json_encode(['status' => 'error', 'msg' => 'Stock máximo alcanzado.']);
            exit;
        }

        $qty = min($qty, $disponible);

        $encontrado = false;

        foreach ($_SESSION['carrito'] as &$item) {
            if ($item['id'] == $id) {
                $item['cantidad'] += $qty;
                $item['subtotal'] = round($item['precio'] * $item['cantidad'], 2);
                $encontrado = true;
                break;
            }
        }
        unset($item);

        if (!$encontrado) {
            $_SESSION['carrito'][] = [
                'id'       => $prod['id'],
                'nombre'   => $prod['nombre'],
                'precio'   => $prod['precio'],
                'imagen'   => $prod['imagen'],
                'cantidad' => $qty,
                'subtotal' => round($prod['precio'] * $qty, 2)
            ];
        }

        $this->sincronizarCarrito();

        $total_items = array_sum(array_column($_SESSION['carrito'], 'cantidad'));

        echo json_encode([
            'status' => 'ok',
            'count'  => $total_items
        ]);
        exit;
    }

    public function obtenerCarritoAjax()
    {
        $html = '';
        $total = 0;
        $total_items = 0;
        if (empty($_SESSION['carrito'])) {
            $html = '<div class="empty-state"><span class="icon">🛒</span><h3>Tu carrito está vacío</h3></div>';
        } else {
            foreach ($_SESSION['carrito'] as $k => $i) {
                $cant    = $i['cantidad'] ?? 1;
                $subtotal = $i['precio'] * $cant;
                $total   += $subtotal;
                $total_items += $cant;
                $html .= "
                <div style='display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid var(--border-color); padding:12px 0; gap:10px;'>
                    <div style='display:flex; gap:10px; align-items:center; flex:1;'>
                        <img src='{$i['imagen']}' style='width:50px; height:50px; border-radius:8px; object-fit:cover; flex-shrink:0;'>
                        <div style='flex:1;'>
                            <h4 style='font-size:13px; margin:0 0 4px;'>{$i['nombre']}</h4>
                            <span style='color:var(--text-muted); font-size:12px;'>x{$cant} &times; \$" . number_format($i['precio'], 2) . "</span><br>
                            <b style='color:#0ea5e9; font-size:14px;'>\$" . number_format($subtotal, 2) . "</b>
                        </div>
                    </div>
                    <button onclick='removerCarrito({$k})' style='background:none; border:none; color:#ef4444; font-size:18px; cursor:pointer; flex-shrink:0;'>🗑️</button>
                </div>";
            }
        }
        echo json_encode(['html' => $html, 'total' => number_format($total, 2), 'count' => $total_items]);
        exit;
    }

    public function removerCarritoAjax()
    {
        $k = (int)$_GET['k'];
        if (isset($_SESSION['carrito'][$k])) unset($_SESSION['carrito'][$k]);
        $_SESSION['carrito'] = array_values($_SESSION['carrito']);
        $this->sincronizarCarrito();
        echo json_encode(['status' => 'ok']);
        exit;
    }

    public function perfil()
    {
        if (!isset($_SESSION['id_usuario'])) {
            header("Location: index.php?c=auth&a=login");
            exit;
        }
        $user = Usuario::obtenerPorId($_SESSION['id_usuario']);
        require_once 'views/tienda/perfil.php';
    }

    public function guardarPerfil()
    {
        check_csrf('POST');
        Usuario::actualizarPerfil($_SESSION['id_usuario'], substr(trim($_POST['direccion']), 0, 255), substr(trim($_POST['telefono']), 0, 20), substr(trim($_POST['departamento']), 0, 50), substr(trim($_POST['municipio']), 0, 50));
        registrarLog('Perfil Actualizado', 'Usuario ID: ' . $_SESSION['id_usuario']);
        header("Location: index.php?c=tienda&a=perfil&msg=ok");
    }

    public function checkout()
    {
        if (!isset($_SESSION['id_usuario'])) {
            header("Location: index.php?c=auth&a=login");
            exit;
        }
        // No cachear el checkout para que el botón atrás no lo restaure
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        header('Expires: Sat, 01 Jan 2000 00:00:00 GMT');
        $user = Usuario::obtenerPorId($_SESSION['id_usuario']);
        require_once 'views/tienda/checkout.php';
    }

    public function procesarCompra()
    {
        check_csrf('POST');
        if (empty($_SESSION['carrito'])) {
            header("Location: index.php");
            exit;
        }
        $metodos = ['Transferencia Bancaria', 'Tarjeta Débito/Crédito', 'Binance Pay API', 'Wompi'];
        $metodo = in_array($_POST['metodo'], $metodos) ? $_POST['metodo'] : 'Transferencia Bancaria';

        // Si eligió Wompi, guardar carrito en sesión y redirigir
        if ($metodo === 'Wompi') {
            // Calcular total real antes de redirigir
            $total_wompi = 0;
            foreach ($_SESSION['carrito'] as $item) {
                $p = Producto::obtenerPorId($item['id']);
                if ($p) $total_wompi += $p['precio'] * ($item['cantidad'] ?? 1);
            }
            // Guardar referencia única en sesión para verificar al retorno
            $_SESSION['wompi_ref'] = 'TS-' . $_SESSION['id_usuario'] . '-' . time();
            $_SESSION['wompi_total'] = $total_wompi;
            header("Location: index.php?c=tienda&a=iniciarWompi");
            exit;
        }

        $db = Conexion::conectar();
        $db->begin_transaction();
        try {
            $total_real = 0;
            foreach ($_SESSION['carrito'] as $item) {
                $id_prod = $item['id'];
                $cant = $item['cantidad'] ?? 1;
                $p = Producto::obtenerPorId($id_prod);
                if (!$p || $p['stock'] < $cant) throw new Exception("Sin stock de: " . e($p['nombre'] ?? "Producto"));
                $total_real += ($p['precio'] * $cant);
                $st_stock = $db->prepare("UPDATE productos SET stock = stock - ? WHERE id = ?");
                $st_stock->bind_param("ii", $cant, $id_prod);
                $st_stock->execute();
            }

            $st_ped = $db->prepare("INSERT INTO pedidos (id_usuario, total, metodo_pago, estado) VALUES (?, ?, ?, 'Pendiente')");
            $st_ped->bind_param("ids", $_SESSION['id_usuario'], $total_real, $metodo);
            $st_ped->execute();
            $id_pedido = $st_ped->insert_id;

            foreach ($_SESSION['carrito'] as $item) {
                $pf   = Producto::obtenerPorId($item['id']);
                $cant = $item['cantidad'] ?? 1;
                $s_det = $db->prepare("INSERT INTO detalles_pedido (id_pedido, id_producto, cantidad, precio) VALUES (?, ?, ?, ?)");
                $s_det->bind_param("iiid", $id_pedido, $pf['id'], $cant, $pf['precio']);
                $s_det->execute();
            }
            $db->commit();

            $_SESSION['carrito'] = [];
            $db->query("DELETE FROM carritos_activos WHERE id_usuario=" . $_SESSION['id_usuario']);

            // === REFACTOR: PROCESAR CORREO Y FACTURA (CENTRALIZADO) ===
            $u = Usuario::obtenerPorId($_SESSION['id_usuario']);
            $this->procesarPostCompra($id_pedido, $total_real, $metodo, $u);

            header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
            header('Pragma: no-cache');
            header("Location: index.php?c=tienda&a=misPedidos&msg=compra_exitosa&new_id=" . $id_pedido);
        } catch (Exception $e) {
            $db->rollback();
            header("Location: index.php?c=tienda&a=checkout&error=" . urlencode($e->getMessage()));
        }
    }

    public function misPedidos()
    {
        if (!isset($_SESSION['id_usuario'])) {
            header("Location: index.php?c=auth&a=login");
            exit;
        }
        $pedidos = Pedido::obtenerPorUsuario($_SESSION['id_usuario']);
        require_once 'views/tienda/mis_pedidos.php';
    }

    public function cancelarPedido()
    {
        check_csrf('GET');
        if (!isset($_SESSION['id_usuario'])) exit;
        Pedido::cancelar($_GET['id'], $_SESSION['id_usuario']);
        registrarLog('Pedido Cancelado', 'Pedido #' . $_GET['id']);
        header("Location: index.php?c=tienda&a=misPedidos&msg=cancelado");
    }

    public function facturaAjax()
    {
        if (!isset($_SESSION['id_usuario'])) exit;
        $pedido = Pedido::obtenerPorId($_GET['id']);
        if (!$pedido || ($pedido['id_usuario'] != $_SESSION['id_usuario'] && $_SESSION['rol'] != 'admin')) exit;
        $detalles = Pedido::obtenerDetalles($pedido['id']);
        $h = '<div style="text-align:left; background:var(--bg-body); padding:20px; border-radius:12px; margin-bottom:15px;"><p>Estado: <b>' . e($pedido['estado']) . '</b></p>';
        foreach ($detalles as $d) {
            $h .= '<div style="display:flex; justify-content:space-between; margin-bottom:8px; border-bottom:1px dashed var(--border-color);"><span>' . e($d['nombre']) . '</span><b style="color:#0ea5e9;">$' . number_format($d['precio'], 2) . '</b></div>';
        }
        $h .= '<div style="display:flex; justify-content:space-between; font-size:18px; margin-top:15px;"><span>Total:</span><b style="color:#10b981;">$' . number_format($pedido['total'], 2) . '</b></div></div><a href="index.php?c=tienda&a=factura&id=' . $pedido['id'] . '" target="_blank" class="btn-submit" style="display:block; text-align:center; text-decoration:none;">📥 Descargar PDF</a>';
        echo json_encode(['html' => $h]);
    }

    public function factura_old()
    {
        if (!isset($_SESSION['id_usuario'])) exit;
        $pedido = Pedido::obtenerPorId($_GET['id']);
        if (!$pedido || ($pedido['id_usuario'] != $_SESSION['id_usuario'] && $_SESSION['rol'] != 'admin')) die();
        $detalles = Pedido::obtenerDetalles($pedido['id']);
        require_once 'views/tienda/factura.php';
    }

    // === FACTURA AJAX PARA USUARIO (Solo puede ver sus propios pedidos) ===
    public function facturaDetallesAjax()
    {
        ob_clean();
        header('Content-Type: application/json; charset=utf-8');
        if (!isset($_SESSION['id_usuario'])) {
            echo json_encode(['error' => 'No autorizado']);
            exit;
        }

        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        $db = Conexion::conectar();

        // Verificar que el pedido pertenece al usuario logueado
        $st = $db->prepare("SELECT p.*, u.usuario, u.email, u.telefono, u.direccion as dir_usuario FROM pedidos p JOIN usuarios u ON p.id_usuario = u.id WHERE p.id = ? AND p.id_usuario = ?");
        $st->bind_param("ii", $id, $_SESSION['id_usuario']);
        $st->execute();
        $pedido = $st->get_result()->fetch_assoc();

        if (!$pedido) {
            echo json_encode(['error' => 'Pedido no encontrado']);
            exit;
        }

        $detalles = [];
        $st2 = $db->prepare("SELECT d.id_producto, d.cantidad, d.precio, pr.nombre FROM detalles_pedido d JOIN productos pr ON d.id_producto = pr.id WHERE d.id_pedido = ?");
        $st2->bind_param("i", $id);
        $st2->execute();
        $res2 = $st2->get_result();
        while ($row = $res2->fetch_assoc()) $detalles[] = $row;

        // Agregar qué productos ya reseñó el usuario
        $resenados = Producto::obtenerResenasPorPedido($id, $_SESSION['id_usuario']);
        echo json_encode(['pedido' => $pedido, 'detalles' => $detalles, 'resenados' => $resenados]);
        exit;
    }

    public function dejarResena()
    {
        check_csrf('POST');

        // Debe estar logueado
        if (!isset($_SESSION['id_usuario'])) {
            header("Location: index.php?c=auth&a=login");
            exit;
        }

        // Sanitizar y validar entradas
        $id_producto  = (int)($_POST['id_producto'] ?? 0);
        $calificacion = (int)($_POST['calificacion'] ?? 0);
        $comentario   = trim(strip_tags($_POST['comentario'] ?? ''));

        // Validaciones estrictas
        if ($id_producto <= 0) {
            header("Location: index.php?c=tienda&a=misPedidos&error=producto_invalido");
            exit;
        }
        if ($calificacion < 1 || $calificacion > 5) {
            header("Location: index.php?c=tienda&a=misPedidos&error=calificacion_invalida");
            exit;
        }
        if (mb_strlen($comentario) < 3 || mb_strlen($comentario) > 1000) {
            header("Location: index.php?c=tienda&a=misPedidos&error=comentario_invalido");
            exit;
        }

        // Verificar que el producto existe
        $prod = Producto::obtenerPorId($id_producto);
        if (!$prod) {
            header("Location: index.php?c=tienda&a=misPedidos&error=producto_invalido");
            exit;
        }

        // Verificar que el usuario compró ese producto (no puede reseñar lo que no compró)
        $db = Conexion::conectar();
        $st_check = $db->prepare(
            "SELECT dp.id FROM detalles_pedido dp
             JOIN pedidos p ON dp.id_pedido = p.id
             WHERE dp.id_producto = ? AND p.id_usuario = ?
             LIMIT 1"
        );
        $st_check->bind_param("ii", $id_producto, $_SESSION['id_usuario']);
        $st_check->execute();
        if ($st_check->get_result()->num_rows === 0) {
            header("Location: index.php?c=tienda&a=misPedidos&error=no_comprado");
            exit;
        }

        // Verificar que no haya reseñado ya ese producto
        if (Producto::yaReseno($id_producto, $_SESSION['id_usuario'])) {
            header("Location: index.php?c=tienda&a=misPedidos&error=ya_resenado");
            exit;
        }

        Producto::agregarResena($id_producto, $_SESSION['id_usuario'], $calificacion, $comentario);
        registrarLog('Reseña', 'Usuario ID ' . $_SESSION['id_usuario'] . ' calificó producto ID ' . $id_producto);
        header("Location: index.php?c=tienda&a=misPedidos&msg=resena_ok");
    }

    public function factura()
    {
        if (session_status() === PHP_SESSION_NONE) session_start();
        $id = $_GET['id'] ?? 0;
        require_once 'config/db.php';
        $db = Conexion::conectar();

        $st = $db->prepare("SELECT p.*, u.usuario, u.email, u.telefono, u.direccion as dir_usuario FROM pedidos p JOIN usuarios u ON p.id_usuario = u.id WHERE p.id = ? AND p.id_usuario = ?");
        $st->bind_param("ii", $id, $_SESSION['id_usuario']);
        $st->execute();
        $pedido = $st->get_result()->fetch_assoc();
        if (!$pedido) die("Pedido no encontrado o acceso denegado.");

        // --- CONEXIÓN DIRECTA Y BLINDADA A DETALLES_PEDIDO ---
        $detalles = [];
        try {
            $st2 = $db->prepare("SELECT d.cantidad, d.precio, pr.nombre FROM detalles_pedido d JOIN productos pr ON d.id_producto = pr.id WHERE d.id_pedido = ?");
            if ($st2) {
                $st2->bind_param("i", $id);
                $st2->execute();
                $res2 = $st2->get_result();
                while ($row2 = $res2->fetch_assoc()) {
                    $detalles[] = $row2;
                }
            }
        } catch (Exception $e) {
            // Silencio en producción
        }
        // ----------------------------------------------------
        ob_start();
        require 'views/tienda/factura_pdf.php';
        $html = ob_get_clean();

        require_once 'vendor/dompdf/autoload.inc.php';
        $dompdf = new \Dompdf\Dompdf();
        $dompdf->set_option('isHtml5ParserEnabled', true);
        $dompdf->set_option('isRemoteEnabled', true);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();
        $dompdf->stream("Factura_UrbanTech_" . $id . ".pdf", ["Attachment" => 0]);
        exit;
    }

    public function filtrarAjax()
    {
        ob_clean();
        header('Content-Type: application/json; charset=utf-8');
        $q      = $_GET['q']     ?? '';
        $cat    = isset($_GET['cat'])   ? (int)$_GET['cat']   : 0;
        $orden  = $_GET['orden'] ?? 'reciente';
        $id_user = $_SESSION['id_usuario'] ?? 0;
        $productos = Producto::obtenerTodos($q, $cat, $orden, $id_user);

        // Calcular rango de precios global para los sliders
        $precios = array_column($productos, 'precio');
        $precio_min_global = !empty($precios) ? (int)floor(min($precios)) : 0;
        $precio_max_global = !empty($precios) ? (int)ceil(max($precios))  : 9999;

        // Generar HTML de las cards
        ob_start();
        foreach ($productos as $p):
            $descuento = 0;
            if (!empty($p['precio_anterior']) && $p['precio_anterior'] > $p['precio'])
                $descuento = round((1 - $p['precio'] / $p['precio_anterior']) * 100);
            $stock_ok  = $p['stock'] > 0;
            $stock_low = $p['stock'] > 0 && $p['stock'] <= 5;
?>
            <div class="producto-card" data-precio="<?php echo $p['precio']; ?>" data-nombre="<?php echo strtolower(htmlspecialchars((string)$p['nombre'], ENT_QUOTES, 'UTF-8')); ?>">
                <?php if ($stock_low): ?>
                    <div style="position:absolute;top:15px;left:15px;background:#ef4444;color:white;font-size:11px;font-weight:bold;padding:4px 8px;border-radius:4px;z-index:10;">🔥 ¡Últimos <?php echo $p['stock']; ?>!</div>
                <?php endif; ?>
                <?php if ($descuento > 0): ?>
                    <div style="position:absolute;top:<?php echo $stock_low ? '42px' : '15px'; ?>;left:15px;background:#f59e0b;color:#fff;font-size:11px;font-weight:800;padding:4px 9px;border-radius:4px;z-index:10;">-<?php echo $descuento; ?>%</div>
                <?php endif; ?>
                <div class="wishlist-heart" onclick="toggleFav(<?php echo $p['id']; ?>, this)" title="Favoritos" style="color:<?php echo !empty($p['es_favorito']) ? '#ef4444' : '#cbd5e1'; ?>;">
                    <?php echo !empty($p['es_favorito']) ? '❤️' : '🤍'; ?>
                </div>
                <a href="index.php?c=tienda&a=producto&id=<?php echo $p['id']; ?>" style="text-decoration:none;color:inherit;display:block;">
                    <img src="<?php echo htmlspecialchars((string)$p['imagen'], ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars((string)$p['nombre'], ENT_QUOTES, 'UTF-8'); ?>" loading="lazy">
                    <div class="producto-info">
                        <span class="badge-cat"><?php echo htmlspecialchars((string)($p['categoria'] ?? 'General'), ENT_QUOTES, 'UTF-8'); ?></span>
                        <h3><?php echo htmlspecialchars((string)$p['nombre'], ENT_QUOTES, 'UTF-8'); ?></h3>
                </a>
                <div class="estrellas">
                    <?php $prom = round($p['promedio_estrellas'] ?? 0);
                    for ($i = 1; $i <= 5; $i++) echo ($i <= $prom) ? '⭐' : '<span style="color:#cbd5e1;">★</span>'; ?>
                    <small style="color:var(--text-muted);">(<?php echo (int)($p['total_resenas'] ?? 0); ?>)</small>
                </div>
                <div class="precio">
                    <div>
                        <?php if ($descuento > 0): ?><del style="color:var(--text-muted);font-size:14px;margin-right:5px;">$<?php echo number_format($p['precio_anterior'], 2); ?></del><?php endif; ?>
                        <span style="font-size:20px;font-weight:900;color:#0ea5e9;">$<?php echo number_format($p['precio'], 2); ?></span>
                    </div>
                    <small style="color:var(--text-muted);font-size:12px;">
                        <?php if ($stock_ok): ?><span style="color:#10b981;">● En stock</span><?php else: ?><span style="color:#ef4444;">● Agotado</span><?php endif; ?>
                    </small>
                </div>
                <?php if ($stock_ok): ?>
                    <div style="display:flex;align-items:center;gap:10px;margin-bottom:10px;">
                        <div style="display:flex;align-items:center;border:1px solid var(--border-color);border-radius:8px;overflow:hidden;background:var(--bg-body);">
                            <button onclick="cambiarCantidad(<?php echo $p['id']; ?>,-1)" style="background:none;border:none;width:32px;height:32px;font-size:18px;cursor:pointer;color:var(--text-main);line-height:1;">−</button>
                            <span id="qty-<?php echo $p['id']; ?>" style="min-width:28px;text-align:center;font-weight:700;font-size:15px;color:var(--text-main);">1</span>
                            <button onclick="cambiarCantidad(<?php echo $p['id']; ?>,1,<?php echo $p['stock']; ?>)" style="background:none;border:none;width:32px;height:32px;font-size:18px;cursor:pointer;color:var(--text-main);line-height:1;">+</button>
                        </div>
                        <button class="btn-comprar" id="btn-<?php echo $p['id']; ?>" onclick="agregarAlCarrito(<?php echo $p['id']; ?>)" style="flex:1;margin:0;">🛒 Añadir al Carrito</button>
                    </div>
                <?php else: ?>
                    <button class="btn-comprar" style="background:#94a3b8;cursor:not-allowed;" disabled>🚫 Agotado</button>
                <?php endif; ?>
            </div>
<?php endforeach;
        $html = ob_get_clean();
        $total = count($productos);
        echo json_encode([
            'html'              => $html,
            'total'             => $total,
            'precio_min_global' => $precio_min_global,
            'precio_max_global' => $precio_max_global,
        ]);
        exit;
    }

    // =====================================================================
    // WOMPI - BANCO AGRÍCOLA
    // =====================================================================
    const WOMPI_APP_ID     = 'af51f059-bb08-4f55-9640-9c23a38622fc';
    const WOMPI_API_SECRET = 'caa64fe5-4753-48a9-8fb6-298293501819';
    const WOMPI_URL        = 'https://api.wompi.sv/EnlacePago';
    const WOMPI_TOKEN_URL  = 'https://id.wompi.sv/connect/token';
    const WOMPI_URL_CONSULTA = 'https://api.wompi.sv/Transaccion';

    public function iniciarWompiAjax()
    {
        $this->iniciarWompi(true);
    }

    public function verificarPagoAjax()
    {
        if (!isset($_SESSION['wompi_ref'])) {
            echo json_encode(['success' => false, 'error' => 'No hay referencia activa']);
            exit;
        }

        $token = $this->obtenerTokenWompi();
        if (!$token) {
            echo json_encode(['success' => false, 'error' => 'Error de auth']);
            exit;
        }

        $ref = $_SESSION['wompi_ref'];
        $id_enlace = $_SESSION['wompi_id_enlace'] ?? '';
        
        $aprobada = false;
        $id_transaccion_wompi = '';

        // --- PASO 1: Consultar la Transacción Directamente por Referencia (Más confiable) ---
        $url_trans = "https://api.wompi.sv/Transaccion?identificadorEnlaceComercio=" . $ref;
        $ch = curl_init($url_trans);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => [
                'Authorization: Bearer ' . $token,
                'Accept: application/json'
            ],
            CURLOPT_SSL_VERIFYPEER => false,
        ]);
        $res_trans = curl_exec($ch);
        $data_trans = json_decode($res_trans, true);
        curl_close($ch);

        $transacciones = $data_trans['transacciones'] ?? $data_trans['data'] ?? $data_trans ?? [];
        if (is_array($transacciones)) {
            foreach ($transacciones as $t) {
                if (($t['esAprobada'] ?? 0) == 1 || ($t['estado'] ?? '') == 'Aprobado') {
                    $aprobada = true;
                    $id_transaccion_wompi = $t['idTransaccion'] ?? $t['id'] ?? '';
                    break;
                }
            }
        }

        // --- PASO 2: Fallback al Enlace de Pago (Por si el anterior falla) ---
        if (!$aprobada && $id_enlace) {
            $url_link = "https://api.wompi.sv/EnlacePago/" . $id_enlace;
            $ch = curl_init($url_link);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPHEADER     => [
                    'Authorization: Bearer ' . $token,
                    'Accept: application/json'
                ],
                CURLOPT_SSL_VERIFYPEER => false,
            ]);
            $res_link = curl_exec($ch);
            $data_link = json_decode($res_link, true);
            curl_close($ch);

            if (($data_link['cantidadPagosExitosos'] ?? 0) > 0) {
                $aprobada = true;
                $id_transaccion_wompi = "LINK-CONFIRMED-" . $id_enlace;
            }
        }
        
        // LOG para depuración
        file_put_contents('wompi_debug.txt', 
            date('[Y-m-d H:i:s]') . " DUAL CHECK - REF: $ref - APROB: " . ($aprobada ? 'SI' : 'NO') . "\n" .
            "  TRANS RAW: " . $res_trans . "\n" .
            "  LINK RAW:  " . ($res_link ?? 'no consultado') . "\n",
        FILE_APPEND);

        if ($aprobada) {
            registrarLog('Wompi Éxito', "Pago aprobado para REF: $ref");
            $this->wompiFinalizarProceso($id_transaccion_wompi);
            exit;
        }

        $error_msg = 'Wompi dice que el pago aún no se ha completado.';
        if (isset($data['mensajes'])) $error_msg .= ' ' . implode(', ', (array)$data['mensajes']);
        
        $esta_productivo = $data_link['estaProductivo'] ?? false;

        echo json_encode([
            'success'   => false, 
            'error'     => $error_msg,
            'debug_raw' => $esta_productivo ? 'HIDDEN' : ($data_trans ?? $data_link ?? [])
        ]);
        exit;
    }

    public function forzarPagoAjax()
    {
        // ESTA FUNCIÓN ES SOLO PARA PRUEBAS TÉCNICAS INICIALES.
        // En una app real, esta función no existiría o requeriría permisos de Súper Admin.
        if (!isset($_SESSION['id_usuario']) || $_SESSION['id_usuario'] != 1) { // Solo ID 1 (Admin) puede forzar
            echo json_encode(['success' => false, 'error' => 'No tienes permisos para esta acción de depuración']);
            exit;
        }
        
        registrarLog('Wompi Bypass Admin', "El Administrador forzó la orden para REF: " . ($_SESSION['wompi_ref'] ?? 'N/A'));
        $this->wompiFinalizarProceso("DEV-BYPASS-" . time());
        exit;
    }

    private function wompiFinalizarProceso($id_transaccion)
    {
        // Lógica de creación de pedido (extraída de wompiRetorno)
        $db = Conexion::conectar();
        $db->begin_transaction();
        try {
            $total_real = 0;
            foreach ($_SESSION['carrito'] as $item) {
                $id_prod = $item['id'];
                $cant = $item['cantidad'] ?? 1;
                $p = Producto::obtenerPorId($id_prod);
                if (!$p || $p['stock'] < $cant) throw new Exception("Sin stock de: " . ($p['nombre'] ?? "Prod"));
                $total_real += ($p['precio'] * $cant);
                $st_stock = $db->prepare("UPDATE productos SET stock = stock - ? WHERE id = ?");
                $st_stock->bind_param("ii", $cant, $id_prod);
                $st_stock->execute();
            }

            $metodo = 'Wompi SV (Verificado)';
            $st_ped = $db->prepare("INSERT INTO pedidos (id_usuario, total, metodo_pago, estado) VALUES (?, ?, ?, 'Procesando')");
            $st_ped->bind_param("ids", $_SESSION['id_usuario'], $total_real, $metodo);
            $st_ped->execute();
            $id_pedido = $st_ped->insert_id;

            foreach ($_SESSION['carrito'] as $item) {
                $pf = Producto::obtenerPorId($item['id']);
                $cant = $item['cantidad'] ?? 1;
                $s_det = $db->prepare("INSERT INTO detalles_pedido (id_pedido, id_producto, cantidad, precio) VALUES (?, ?, ?, ?)");
                $s_det->bind_param("iiid", $id_pedido, $pf['id'], $cant, $pf['precio']);
                $s_det->execute();
            }
            $db->commit();
            // === ENVIAR CORREO Y FACTURA (NUEVO) ===
            $u = Usuario::obtenerPorId($_SESSION['id_usuario']);
            $this->procesarPostCompra($id_pedido, $total_real, $metodo, $u);

            unset($_SESSION['carrito'], $_SESSION['wompi_ref'], $_SESSION['wompi_total']);
            $db->query("DELETE FROM carritos_activos WHERE id_usuario=" . (int)$_SESSION['id_usuario']);
            echo json_encode(['success' => true, 'id_pedido' => $id_pedido]);
        } catch (Exception $e) {
            $db->rollback();
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    private function procesarPostCompra($id_pedido, $total, $metodo, $u)
    {
        try {
            $ruta_pdf = null;
            $dompdf_path = 'vendor/dompdf/autoload.inc.php';

            if (file_exists($dompdf_path)) {
                require_once $dompdf_path;

                // Preparar las variables para factura_pdf.php
                $pedido = [
                    'id'          => $id_pedido,
                    'usuario'     => $u['usuario'],
                    'email'       => $u['email'],
                    'telefono'    => $u['telefono'] ?? 'N/A',
                    'direccion'   => ($u['departamento'] ?? '') . ', ' . ($u['municipio'] ?? ''),
                    'fecha'       => date('Y-m-d H:i:s'),
                    'estado'      => 'Procesando',
                    'total'       => $total,
                    'metodo_pago' => $metodo,
                ];

                // Obtener detalles del pedido
                $detalles = [];
                $db_pdf = Conexion::conectar();
                $st_det = $db_pdf->prepare("SELECT d.cantidad, d.precio, pr.nombre FROM detalles_pedido d JOIN productos pr ON d.id_producto = pr.id WHERE d.id_pedido = ?");
                $st_det->bind_param("i", $id_pedido);
                $st_det->execute();
                $res_det = $st_det->get_result();
                while ($row_det = $res_det->fetch_assoc()) $detalles[] = $row_det;

                ob_start();
                require 'views/tienda/factura_pdf.php';
                $htmlPdf = ob_get_clean();

                $options = new \Dompdf\Options();
                $options->set('isRemoteEnabled', true);
                $options->set('isHtml5ParserEnabled', true);
                $dompdf = new \Dompdf\Dompdf($options);
                $dompdf->loadHtml($htmlPdf);
                $dompdf->setPaper('A4', 'portrait');
                $dompdf->render();

                $ruta_pdf = 'assets/uploads/factura_' . $id_pedido . '.pdf';
                file_put_contents($ruta_pdf, $dompdf->output());

                $msg_correo = '<h3 style="color:#0ea5e9;">¡Gracias por tu compra, ' . e($u['usuario']) . '!</h3>
                    <p>Tu orden <b>#' . $id_pedido . '</b> por <b>$' . number_format($total, 2) . '</b> ha sido procesada con éxito (' . $metodo . ').</p>
                    <p>Adjunto encontrarás tu factura comercial en PDF con el detalle completo de tu compra.</p>';
            } else {
                $msg_correo = '<h3 style="color:#0ea5e9;">¡Gracias por tu compra, ' . e($u['usuario']) . '!</h3>
                    <p>Tu orden <b>#' . $id_pedido . '</b> por <b>$' . number_format($total, 2) . '</b> ha sido procesada con éxito (' . $metodo . ').</p>
                    <p>Puedes ver tu factura en la sección <b>Mis Pedidos</b> de tu cuenta.</p>';
            }

            enviarCorreoReal($u['email'], '¡Tu orden #' . $id_pedido . ' está confirmada!', $msg_correo, $ruta_pdf);
            registrarLog('Nueva Compra', 'Pedido #' . $id_pedido . ' por $' . $total . ' (' . $metodo . ')');

        } catch (Exception $e) {
            registrarLog('Error PostCompra', $e->getMessage());
        }
    }

    public function iniciarWompi($is_ajax = false)
    {
        if (!isset($_SESSION['id_usuario']) || empty($_SESSION['carrito'])) {
            header("Location: index.php");
            exit;
        }

        $total_usd = 0;
        foreach ($_SESSION['carrito'] as $item) {
            $p = Producto::obtenerPorId($item['id']);
            if ($p) $total_usd += $p['precio'] * ($item['cantidad'] ?? 1);
        }

        if ($total_usd > 1000) {
            $msg = "Wompi SV tiene un límite de $1,000.00 por transacción. Tu total es de $" . number_format($total_usd, 2) . ". Prueba con menos productos.";
            if ($is_ajax) {
                echo json_encode(['success' => false, 'error' => $msg]);
                exit;
            }
            header("Location: index.php?c=tienda&a=checkout&error=" . urlencode($msg));
            exit;
        }

        $token = $this->obtenerTokenWompi();
        if (!$token) {
            if ($is_ajax) {
                echo json_encode(['success' => false, 'error' => 'Error de autenticación con Wompi']);
                exit;
            }
            header("Location: index.php?c=tienda&a=checkout&error=" . urlencode("Error de autenticación con Wompi"));
            exit;
        }

        $referencia = 'TS-' . $_SESSION['id_usuario'] . '-' . time();
        $_SESSION['wompi_ref']   = $referencia;
        $_SESSION['wompi_total'] = $total_usd;

        $u = Usuario::obtenerPorId($_SESSION['id_usuario']);

        // Payload según documentación oficial Wompi SV
        $payload = [
            'identificadorEnlaceComercio' => $referencia,
            'monto'                       => round($total_usd, 2),
            'nombreProducto'              => 'Orden TechStore #' . $referencia,
            'configuracion'               => [
                'urlRedirect'    => 'http://localhost/tienda2/index.php?c=tienda&a=wompiRetorno',
                'urlWebhook'     => null,
                'emailsNotificacion' => $u['email'],
                'pagoExpiryMinutos' => 30,
            ],
        ];

        $ch = curl_init(self::WOMPI_URL);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $token,
            ],
            CURLOPT_POSTFIELDS     => json_encode($payload),
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_SSL_VERIFYPEER => false, // Cambiar a true en PRODUCCIÓN
        ]);
        $resp  = curl_exec($ch);
        $http  = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        // DEBUG TEMPORAL
        file_put_contents('wompi_debug.txt', date('[Y-m-d H:i:s]') . " HTTP: " . $http . "\nPAYLOAD: " . json_encode($payload) . "\nRESP: " . $resp . "\nERROR: " . $error . "\n---\n", FILE_APPEND);

        if ($error || !in_array($http, [200, 201])) {
            registrarLog('Wompi Error', 'HTTP ' . $http . ' - ' . ($error ?: $resp));
            if ($is_ajax) {
                echo json_encode(['success' => false, 'error' => 'HTTP ' . $http . ' - ' . ($error ?: 'Error de conexión')]);
                exit;
            }
            header("Location: index.php?c=tienda&a=checkout&error=" . urlencode("Error al conectar con Wompi. Intenta otro método de pago."));
            exit;
        }

        $data = json_decode($resp, true);

        // La respuesta de Wompi SV devuelve urlEnlace
        $checkout_url = $data['urlEnlace'] ?? $data['data']['urlEnlace'] ?? $data['urlEnlaceLargo'] ?? null;

        if (!$checkout_url) {
            registrarLog('Wompi Error', 'Sin urlEnlacePago: ' . $resp);
            if ($is_ajax) {
                echo json_encode(['success' => false, 'error' => 'Wompi no devolvió URL de pago']);
                exit;
            }
            header("Location: index.php?c=tienda&a=checkout&error=" . urlencode("Wompi no devolvió URL de pago. Intenta de nuevo."));
            exit;
        }

        $_SESSION['wompi_checkout_id'] = $data['token'] ?? $data['data']['token'] ?? $referencia;
        $_SESSION['wompi_id_enlace']   = $data['idEnlace'] ?? $data['data']['idEnlace'] ?? null;

        if ($is_ajax) {
            echo json_encode(['success' => true, 'url' => $checkout_url]);
            exit;
        }

        header("Location: " . $checkout_url);
        exit;
    }

    public function wompiRetorno()
    {
        if (!isset($_SESSION['id_usuario'])) {
            header("Location: index.php?c=auth&a=login");
            exit;
        }

        // Guardar todos los parámetros que manda Wompi para debug
        file_put_contents('wompi_debug.txt', date('[Y-m-d H:i:s]') . " RETORNO GET: " . json_encode($_GET) . "\n---\n", FILE_APPEND);

        // Wompi manda esAprobada=1 cuando el pago fue exitoso
        $es_aprobada     = $_GET['esAprobada']         ?? '0';
        $id_transaccion  = $_GET['idTransaccion']       ?? '';
        $monto           = $_GET['monto']               ?? '';
        $hash_recibido   = $_GET['hash']                ?? '';

        // Verificar hash anti-fraude: SHA256(idTransaccion+monto+esReal+formaPago+esAprobada+codigoAutorizacion+mensaje+secret)
        if ($hash_recibido) {
            $cadena = $id_transaccion
                . $monto
                . ($_GET['esReal']              ?? '')
                . ($_GET['formaPago']            ?? '')
                . $es_aprobada
                . ($_GET['codigoAutorizacion']   ?? '')
                . ($_GET['mensaje']              ?? '')
                . self::WOMPI_API_SECRET;
            $hash_esperado = hash('sha256', $cadena);
            if ($hash_recibido !== $hash_esperado) {
                registrarLog('Wompi Fraude', 'Hash inválido. Transaccion=' . $id_transaccion);
                header("Location: index.php?c=tienda&a=checkout&error=" . urlencode("Verificación de seguridad fallida."));
                exit;
            }
        }

        if ($es_aprobada !== '1') {
            registrarLog('Wompi Pago Rechazado', 'Transaccion=' . $id_transaccion . ' esAprobada=' . $es_aprobada);
            header("Location: index.php?c=tienda&a=checkout&error=" . urlencode("El pago fue rechazado o cancelado. Intenta de nuevo."));
            exit;
        }

        // ✅ PAGO APROBADO — procesar el pedido igual que procesarCompra
        if (empty($_SESSION['carrito'])) {
            header("Location: index.php?c=tienda&a=misPedidos");
            exit;
        }

        $db = Conexion::conectar();
        $db->begin_transaction();
        try {
            $total_real = 0;
            foreach ($_SESSION['carrito'] as $item) {
                $id_prod = $item['id'];
                $cant = $item['cantidad'] ?? 1;
                $p = Producto::obtenerPorId($id_prod);
                if (!$p || $p['stock'] < $cant) throw new Exception("Sin stock de: " . e($p['nombre'] ?? "Producto"));
                $total_real += ($p['precio'] * $cant);
                $st_stock = $db->prepare("UPDATE productos SET stock = stock - ? WHERE id = ?");
                $st_stock->bind_param("ii", $cant, $id_prod);
                $st_stock->execute();
            }

            $metodo = 'Wompi (Banco Agrícola)';
            $st_ped = $db->prepare("INSERT INTO pedidos (id_usuario, total, metodo_pago, estado) VALUES (?, ?, ?, 'Procesando')");
            $st_ped->bind_param("ids", $_SESSION['id_usuario'], $total_real, $metodo);
            $st_ped->execute();
            $id_pedido = $st_ped->insert_id;

            foreach ($_SESSION['carrito'] as $item) {
                $pf   = Producto::obtenerPorId($item['id']);
                $cant = $item['cantidad'] ?? 1;
                $s_det = $db->prepare("INSERT INTO detalles_pedido (id_pedido, id_producto, cantidad, precio) VALUES (?, ?, ?, ?)");
                $s_det->bind_param("iiid", $id_pedido, $pf['id'], $cant, $pf['precio']);
                $s_det->execute();
            }
            $db->commit();

            // Limpiar sesión de Wompi
            unset($_SESSION['carrito'], $_SESSION['wompi_ref'], $_SESSION['wompi_total'], $_SESSION['wompi_checkout_id']);
            $db->query("DELETE FROM carritos_activos WHERE id_usuario=" . (int)$_SESSION['id_usuario']);

            $u = Usuario::obtenerPorId($_SESSION['id_usuario']);
            $msg_correo = '<h3 style="color:#0ea5e9;">¡Pago confirmado, ' . e($u['usuario']) . '!</h3>
                <p>Tu pago vía <b>Wompi · Banco Agrícola</b> fue aprobado. 🎉</p>
                <p>Orden <b>#' . $id_pedido . '</b> por <b>$' . number_format($total_real, 2) . '</b>.</p>
                <p>Puedes ver tu factura en la sección <b>Mis Pedidos</b>.</p>';
            enviarCorreoReal($u['email'], '¡Tu orden #' . $id_pedido . ' está confirmada!', $msg_correo);
            registrarLog('Wompi Compra OK', 'Pedido #' . $id_pedido . ' ref=' . $id_transaccion . ' $' . $total_real);
            header("Location: index.php?c=tienda&a=misPedidos&msg=compra_exitosa&new_id=" . $id_pedido);
        } catch (Exception $e) {
            $db->rollback();
            registrarLog('Wompi Error BD', $e->getMessage());
            header("Location: index.php?c=tienda&a=checkout&error=" . urlencode($e->getMessage()));
        }
        exit;
    }

    private function obtenerTokenWompi()
    {
        $payload = [
            'grant_type'    => 'client_credentials',
            'client_id'     => self::WOMPI_APP_ID,
            'client_secret' => self::WOMPI_API_SECRET,
            'audience'      => 'wompi_api'
        ];

        $ch = curl_init(self::WOMPI_TOKEN_URL);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => http_build_query($payload),
            CURLOPT_HTTPHEADER     => ['Content-Type: application/x-www-form-urlencoded'],
            CURLOPT_SSL_VERIFYPEER => false,
        ]);

        $res = curl_exec($ch);
        $data = json_decode($res, true);
        curl_close($ch);

        return $data['access_token'] ?? null;
    }
}
