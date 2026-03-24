<?php require_once 'config/helper.php'; ?>
<?php
require_once 'config/db.php';
$db = Conexion::conectar();
$cats_nav   = $db->query("SELECT * FROM categorias")->fetch_all(MYSQLI_ASSOC);
$conf_nav   = $db->query("SELECT modo_mantenimiento FROM configuracion WHERE id=1")->fetch_assoc();

// ── Pedidos pendientes para notificación ──────────────────────────────────────
$res_pendientes   = $db->query("SELECT COUNT(*) as cant FROM pedidos WHERE estado IN ('pendiente','procesando')");
$cant_pendientes  = $res_pendientes ? $res_pendientes->fetch_assoc()['cant'] : 0;

// ── KPI: Total usuarios ───────────────────────────────────────────────────────
$res_usuarios     = $db->query("SELECT COUNT(*) as c FROM usuarios");
$total_usuarios   = $res_usuarios ? $res_usuarios->fetch_assoc()['c'] : 0;

// ── KPI: Total pedidos del periodo (reutiliza $ingresos ya calculado en el controlador) ──
$res_tot_pedidos  = $db->query("SELECT COUNT(*) as c FROM pedidos");
$total_pedidos    = $res_tot_pedidos ? $res_tot_pedidos->fetch_assoc()['c'] : 0;

// ── KPI: Clientes nuevos — columna fecha no disponible, mostramos verificados ──
$res_nuevos       = $db->query("SELECT COUNT(*) as c FROM usuarios WHERE verificado = 1");
$clientes_nuevos  = $res_nuevos ? $res_nuevos->fetch_assoc()['c'] : 0;

// ── Últimos 8 pedidos ─────────────────────────────────────────────────────────
$res_ultimos = $db->query("
    SELECT p.id, p.total, p.estado, p.fecha, u.usuario AS cliente
    FROM pedidos p
    LEFT JOIN usuarios u ON u.id = p.id_usuario
    ORDER BY p.fecha DESC
    LIMIT 8
");
$ultimos_pedidos = $res_ultimos ? $res_ultimos->fetch_all(MYSQLI_ASSOC) : [];

// ── Top 5 productos más vendidos ──────────────────────────────────────────────
$res_top = $db->query("
    SELECT pr.nombre, SUM(dp.cantidad) AS vendidos
    FROM detalles_pedido dp
    JOIN productos pr ON pr.id = dp.id_producto
    GROUP BY dp.id_producto
    ORDER BY vendidos DESC
    LIMIT 5
");
$top_productos = $res_top ? $res_top->fetch_all(MYSQLI_ASSOC) : [];
$max_vendidos  = !empty($top_productos) ? max(array_column($top_productos,'vendidos')) : 1;

// ── Ventas por día (últimos 14 días) para gráfica de línea ───────────────────
$res_ventas_dia = $db->query("
    SELECT DATE(fecha) AS dia, SUM(total) AS total_dia
    FROM pedidos
    WHERE fecha >= DATE_SUB(NOW(), INTERVAL 14 DAY)
      AND estado NOT IN ('cancelado')
    GROUP BY dia
    ORDER BY dia ASC
");
$ventas_dia = $res_ventas_dia ? $res_ventas_dia->fetch_all(MYSQLI_ASSOC) : [];

// ── Badges para tarjetas del menú ────────────────────────────────────────────
$badge_usuarios  = $total_usuarios;
$badge_pedidos   = $cant_pendientes;
$res_prod_count  = $db->query("SELECT COUNT(*) as c FROM productos");
$badge_productos = $res_prod_count ? $res_prod_count->fetch_assoc()['c'] : 0;
$res_carr        = $db->query("SELECT COUNT(DISTINCT id_usuario) as c FROM carritos_activos WHERE ultima_modificacion >= DATE_SUB(NOW(), INTERVAL 7 DAY)");
$badge_carritos  = $res_carr ? $res_carr->fetch_assoc()['c'] : 0;
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
<title><?php echo $seo_title ?? 'TechStore Pro — Admin'; ?></title>
<link rel="stylesheet" href="assets/css/estilos.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<style>
/* ── Zoom figure (heredado) ───────────────────────────────────── */
figure.zoom{background-position:50% 50%;background-repeat:no-repeat;position:relative;width:100%;overflow:hidden;cursor:crosshair;border-radius:16px;margin:0;border:1px solid var(--border-color);background-size:200%}
figure.zoom img{transition:opacity .3s;display:block;width:100%;height:450px;object-fit:cover}
figure.zoom:hover img{opacity:0}

/* ── Dashboard específico ─────────────────────────────────────── */
.dash-wrapper{max-width:1100px;margin:0 auto;padding:10px 0 40px}

/* Cabecera del panel */
.dash-header{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:15px;margin-bottom:28px}
.dash-header h2{font-size:30px;color:#0ea5e9;margin:0;font-weight:900;letter-spacing:-0.5px}
.dash-header .dash-actions{display:flex;gap:10px;flex-wrap:wrap}

/* Filtro de fechas */
.dash-filter{background:var(--bg-card);padding:18px 20px;border-radius:14px;border:1px solid var(--border-color);margin-bottom:24px;display:flex;gap:15px;align-items:flex-end;flex-wrap:wrap}
.dash-filter .input-group{margin:0;flex:1;min-width:160px}

/* Alerta stock */
.stock-alert{background:#fee2e2;border-left:4px solid #ef4444;padding:14px 18px;border-radius:10px;margin-bottom:24px;color:#991b1b}
.stock-alert h3{margin-bottom:8px;font-size:16px}
.stock-alert ul{margin-left:18px;font-size:14px;line-height:1.8}

/* KPI Cards */
.kpi-row{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:18px;margin-bottom:28px}
.kpi-card{background:var(--bg-card);border:1px solid var(--border-color);border-radius:14px;padding:22px 20px;display:flex;align-items:center;gap:16px;transition:transform .2s,box-shadow .2s}
.kpi-card:hover{transform:translateY(-3px);box-shadow:0 8px 30px rgba(0,0,0,.15)}
.kpi-icon{font-size:32px;width:52px;height:52px;border-radius:12px;display:flex;align-items:center;justify-content:center;flex-shrink:0}
.kpi-info{display:flex;flex-direction:column}
.kpi-label{font-size:13px;color:var(--text-muted);font-weight:500;margin-bottom:4px}
.kpi-value{font-size:28px;font-weight:900;line-height:1}
.kpi-sub{font-size:12px;color:var(--text-muted);margin-top:4px}

/* Fila de gráficas */
.charts-row{display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:28px}
@media(max-width:700px){.charts-row{grid-template-columns:1fr}}
.chart-card{background:var(--bg-card);border:1px solid var(--border-color);border-radius:14px;padding:20px}
.chart-card h4{font-size:15px;font-weight:700;color:var(--text-main);margin:0 0 16px}
.chart-card canvas{width:100%!important}

/* Menú de accesos rápidos */
.admin-menu-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:16px;margin-bottom:28px}
.admin-menu-card{background:var(--bg-card);border:1px solid var(--border-color);border-radius:14px;padding:22px 14px;text-align:center;text-decoration:none;color:var(--text-main);transition:transform .2s,box-shadow .2s;position:relative;display:flex;flex-direction:column;align-items:center;gap:6px}
.admin-menu-card:hover{transform:translateY(-4px);box-shadow:0 10px 30px rgba(0,0,0,.18);border-color:#0ea5e9}
.admin-menu-card .icon{font-size:30px}
.admin-menu-card h3{font-size:14px;font-weight:600;margin:0}
.menu-badge{position:absolute;top:10px;right:10px;background:#ef4444;color:#fff;font-size:11px;font-weight:700;border-radius:99px;padding:2px 8px;min-width:22px;text-align:center}
.menu-badge.green{background:#10b981}
.menu-badge.blue{background:#0ea5e9}

/* Fila inferior: últimos pedidos + top productos */
.bottom-row{display:grid;grid-template-columns:1.5fr 1fr;gap:20px;margin-bottom:28px}
@media(max-width:800px){.bottom-row{grid-template-columns:1fr}}
.table-card{background:var(--bg-card);border:1px solid var(--border-color);border-radius:14px;padding:20px;overflow:hidden}
.table-card h4{font-size:15px;font-weight:700;color:var(--text-main);margin:0 0 16px;display:flex;justify-content:space-between;align-items:center}
.table-card h4 a{font-size:12px;color:#0ea5e9;font-weight:500;text-decoration:none}
.mini-table{width:100%;border-collapse:collapse;font-size:13px}
.mini-table th{text-align:left;padding:7px 10px;color:var(--text-muted);font-weight:600;border-bottom:1px solid var(--border-color);white-space:nowrap}
.mini-table td{padding:9px 10px;border-bottom:1px solid var(--border-color);vertical-align:middle}
.mini-table tr:last-child td{border-bottom:none}
.mini-table tr:hover td{background:rgba(14,165,233,.05)}

/* Badges de estado */
.estado-badge{display:inline-block;padding:3px 10px;border-radius:99px;font-size:11px;font-weight:700;white-space:nowrap}
.estado-pendiente{background:#fef9c3;color:#92400e}
.estado-procesando{background:#dbeafe;color:#1e40af}
.estado-enviado{background:#d1fae5;color:#065f46}
.estado-entregado{background:#bbf7d0;color:#14532d}
.estado-cancelado{background:#fee2e2;color:#991b1b}

/* Top productos */
.top-prod-item{margin-bottom:14px}
.top-prod-nombre{font-size:13px;font-weight:600;color:var(--text-main);margin-bottom:5px;display:flex;justify-content:space-between}
.top-prod-bar-bg{background:var(--border-color);border-radius:99px;height:8px;overflow:hidden}
.top-prod-bar{height:8px;border-radius:99px;background:linear-gradient(90deg,#0ea5e9,#6366f1);transition:width .8s ease}

/* Notificación pulse */
@keyframes pulse{0%,100%{box-shadow:0 0 0 0 rgba(239,68,68,.5)}50%{box-shadow:0 0 0 8px rgba(239,68,68,0)}}
.notif-pulse{animation:pulse 1.8s infinite}

/* Indicador de actividad en vivo */
.live-dot{display:inline-block;width:8px;height:8px;background:#10b981;border-radius:50%;margin-right:6px;animation:pulse 1.5s infinite}
</style>
<script>
if(localStorage.getItem('dark-mode')==='true'){document.documentElement.classList.add('dark-mode')}
function toggleDarkMode(){let h=document.documentElement;h.classList.toggle('dark-mode');localStorage.setItem('dark-mode',h.classList.contains('dark-mode'));document.getElementById('theme-icon').innerText=h.classList.contains('dark-mode')?'☀️':'🌙'}
</script>
</head>
<body>

<?php if(($_SESSION['rol']??'')==='admin' && $conf_nav['modo_mantenimiento']==1): ?>
<div style="background:#ef4444;color:white;text-align:center;padding:10px;font-weight:bold;z-index:9999;position:relative;">
  ⚠️ LA TIENDA ESTÁ EN MODO MANTENIMIENTO (Solo tú puedes verla)
  <a href="index.php?c=admin&a=toggleMantenimiento&csrf_token=<?php echo $_SESSION['csrf_token']; ?>" style="color:#fff;text-decoration:underline;margin-left:10px;">Desactivar</a>
</div>
<?php endif; ?>

<!-- ══ NAVBAR ══════════════════════════════════════════════════════════════ -->
<nav class="navbar">
  <a href="index.php" class="logo">Tech<span style="color:#0ea5e9;">Store</span></a>
  <div class="mobile-menu-toggle" onclick="document.querySelector('.navbar .menu').classList.toggle('open')"></div>&#10;    <div class="search-container">
    <form action="index.php" method="GET" class="search-form">
      <input type="hidden" name="c" value="tienda"><input type="hidden" name="a" value="inicio">
      <input type="text" name="q" id="searchInput" placeholder="¿Qué buscas?" autocomplete="off" value="<?php echo e($_GET['q']??''); ?>">
      <span class="search-icon">🔍</span>
    </form>
    <div id="ajaxResults"></div>
  </div>
  <div class="menu">
    <div class="user-dropdown">
      <button class="btn-user" style="color:#cbd5e1;font-weight:500;">Catálogo <span>▼</span></button>
      <div class="dropdown-content">
        <a href="index.php">Todas las ofertas</a>
        <?php foreach($cats_nav as $cn): ?>
          <a href="index.php?c=tienda&a=inicio&cat=<?php echo $cn['id']; ?>"><?php echo e($cn['nombre']); ?></a>
        <?php endforeach; ?>
      </div>
    </div>
    <button onclick="toggleDarkMode()" style="background:none;border:none;font-size:20px;cursor:pointer;" id="theme-icon">
      <script>document.write(localStorage.getItem('dark-mode')==='true'?'☀️':'🌙');</script>
    </button>
    <?php if(!isset($_SESSION['usuario'])): ?>
      <a href="index.php?c=auth&a=login" class="btn-nav">Ingresar</a>
    <?php else: ?>
      <?php if($_SESSION['rol']==='admin'): ?>
        <a href="index.php?c=admin&a=dashboard" style="color:#0ea5e9;font-weight:bold;">⚙️ Admin</a>
      <?php endif; ?>
      <div class="user-dropdown">
        <button class="btn-user">👤 <?php echo e($_SESSION['usuario']); ?> <span>▼</span></button>
        <div class="dropdown-content">
          <a href="index.php?c=tienda&a=perfil">⚙️ Mis Datos</a>
          <a href="index.php?c=tienda&a=favoritos">❤️ Mis Favoritos</a>
          <a href="index.php?c=tienda&a=misPedidos">📦 Mis Pedidos</a>
          <a href="index.php?c=auth&a=salir" style="color:#ef4444!important;">🚪 Cerrar Sesión</a>
        </div>
      </div>
    <?php endif; ?>
  </div>
</nav>

<!-- ══ CONTENIDO ══════════════════════════════════════════════════════════ -->
<div class="container">
<div class="dash-wrapper">

  <!-- Cabecera -->
  <div class="dash-header">
    <div>
      <h2>📊 Panel Financiero</h2>
      <span style="font-size:13px;color:var(--text-muted);"><span class="live-dot"></span>Actualización automática cada 30 s</span>
    </div>
    <div class="dash-actions">
      <a href="index.php?c=admin&a=toggleMantenimiento&csrf_token=<?php echo $_SESSION['csrf_token']; ?>"
         class="btn-nav"
         style="background:<?php echo ($conf['modo_mantenimiento']??0)==1?'#ef4444':'#f59e0b'; ?>;"
         onclick="return confirm('¿Cambiar el estado de Mantenimiento Público?');">
        <?php echo ($conf['modo_mantenimiento']??0)==1?'🚨 Mantenimiento ON':'🚧 Activar Mantenimiento'; ?>
      </a>
      <a href="index.php?c=admin&a=respaldoSQL" class="btn-nav" style="background:#4f46e5;">💾 Respaldo SQL</a>
    </div>
  </div>

  <!-- Filtro de fechas -->
  <form action="index.php" method="GET" class="dash-filter">
    <input type="hidden" name="c" value="admin"><input type="hidden" name="a" value="dashboard">
    <div class="input-group"><label>Desde la fecha:</label><input type="date" name="f_inicio" value="<?php echo e($f_inicio??''); ?>"></div>
    <div class="input-group"><label>Hasta la fecha:</label><input type="date" name="f_fin" value="<?php echo e($f_fin??''); ?>"></div>
    <button type="submit" class="btn-submit" style="width:auto;padding:12px 25px;">Filtrar 🔍</button>
  </form>

  <!-- Alerta stock bajo -->
  <?php if(!empty($stock_bajo)): ?>
  <div class="stock-alert">
    <h3>⚠️ Alerta de Inventario Bajo</h3>
    <ul>
      <?php foreach($stock_bajo as $sb): ?>
        <li><b><?php echo e($sb['nombre']); ?></b>: Solo quedan <?php echo $sb['stock']; ?> unidades.
          <a href="index.php?c=admin&a=editarProducto&id=<?php echo $sb['id']; ?>" style="color:#ef4444;font-weight:bold;text-decoration:none;">[Reabastecer]</a>
        </li>
      <?php endforeach; ?>
    </ul>
  </div>
  <?php endif; ?>

  <!-- ── KPI Cards ── -->
  <div class="kpi-row">
    <div class="kpi-card">
      <div class="kpi-icon" style="background:#d1fae5;">💰</div>
      <div class="kpi-info">
        <span class="kpi-label">Ingresos del Periodo</span>
        <span class="kpi-value" style="color:#10b981;">$<?php echo number_format($ingresos??0,2); ?></span>
        <span class="kpi-sub">Pedidos completados</span>
      </div>
    </div>
    <div class="kpi-card">
      <div class="kpi-icon" style="background:#dbeafe;">📦</div>
      <div class="kpi-info">
        <span class="kpi-label">Total Pedidos</span>
        <span class="kpi-value" style="color:#3b82f6;"><?php echo $total_pedidos; ?></span>
        <span class="kpi-sub"><?php echo $cant_pendientes; ?> pendientes ahora</span>
      </div>
    </div>
    <div class="kpi-card">
      <div class="kpi-icon" style="background:#ede9fe;">👥</div>
      <div class="kpi-info">
        <span class="kpi-label">Usuarios Totales</span>
        <span class="kpi-value" style="color:#6366f1;"><?php echo $total_usuarios; ?></span>
        <span class="kpi-sub"><?php echo $clientes_nuevos; ?> verificados</span>
      </div>
    </div>
    <div class="kpi-card <?php echo $cant_pendientes>0?'notif-pulse':''; ?>">
      <div class="kpi-icon" style="background:#fee2e2;">🔔</div>
      <div class="kpi-info">
        <span class="kpi-label">Sin Atender</span>
        <span class="kpi-value" style="color:#ef4444;"><?php echo $cant_pendientes; ?></span>
        <span class="kpi-sub">Pedidos pendientes/procesando</span>
      </div>
    </div>
  </div>

  <!-- ── Gráficas ── -->
  <div class="charts-row">
    <div class="chart-card">
      <h4>📈 Ventas por día (últimos 14 días)</h4>
      <canvas id="graficoLinea" height="180"></canvas>
    </div>
    <div class="chart-card">
      <h4>🍩 Estado de Pedidos</h4>
      <div style="display:flex;justify-content:center;align-items:center;height:180px;">
        <canvas id="graficoPedidos" style="max-width:200px;max-height:180px;"></canvas>
      </div>
    </div>
  </div>

  <!-- ── Accesos rápidos con badges ── -->
  <div class="admin-menu-grid">
    <a href="index.php?c=admin&a=usuarios" class="admin-menu-card">
      <?php if($badge_usuarios>0): ?><span class="menu-badge blue"><?php echo $badge_usuarios; ?></span><?php endif; ?>
      <span class="icon">👥</span><h3>Usuarios</h3>
    </a>
    <a href="index.php?c=admin&a=productos" class="admin-menu-card">
      <?php if($badge_productos>0): ?><span class="menu-badge blue"><?php echo $badge_productos; ?></span><?php endif; ?>
      <span class="icon">💻</span><h3>Productos</h3>
    </a>
    <a href="index.php?c=admin&a=pedidos" class="admin-menu-card" style="border-bottom:4px solid #10b981;">
      <?php if($badge_pedidos>0): ?><span class="menu-badge"><?php echo $badge_pedidos; ?></span><?php endif; ?>
      <span class="icon">📦</span><h3>Pedidos</h3>
    </a>
    <a href="index.php?c=admin&a=carritosAbandonados" class="admin-menu-card">
      <?php if($badge_carritos>0): ?><span class="menu-badge"><?php echo $badge_carritos; ?></span><?php endif; ?>
      <span class="icon">🛒👻</span><h3>Carritos Olvidados</h3>
    </a>
    <a href="index.php?c=admin&a=configTienda" class="admin-menu-card">
      <span class="icon">⚙️</span><h3>Ajustes CMS</h3>
    </a>
    <a href="index.php?c=admin&a=logs" class="admin-menu-card">
      <span class="icon">🛡️</span><h3>Auditoría</h3>
    </a>
  </div>

  <!-- ── Últimos pedidos + Top productos ── -->
  <div class="bottom-row">

    <!-- Tabla últimos pedidos -->
    <div class="table-card">
      <h4>🕐 Últimos Pedidos <a href="index.php?c=admin&a=pedidos">Ver todos →</a></h4>
      <?php if(!empty($ultimos_pedidos)): ?>
      <table class="mini-table">
        <thead>
          <tr>
            <th>#</th>
            <th>Cliente</th>
            <th>Total</th>
            <th>Estado</th>
            <th>Fecha</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach($ultimos_pedidos as $up): ?>
          <tr>
            <td><a href="index.php?c=admin&a=pedidos&id=<?php echo $up['id']; ?>" style="color:#0ea5e9;font-weight:700;">#<?php echo $up['id']; ?></a></td>
            <td><?php echo e($up['cliente']??'—'); ?></td>
            <td style="font-weight:700;color:#10b981;">$<?php echo number_format($up['total'],2); ?></td>
            <td><span class="estado-badge estado-<?php echo $up['estado']; ?>"><?php echo ucfirst($up['estado']); ?></span></td>
            <td style="color:var(--text-muted);font-size:12px;"><?php echo date('d/m H:i', strtotime($up['fecha'])); ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <?php else: ?>
        <p style="color:var(--text-muted);text-align:center;padding:20px 0;">Sin pedidos aún.</p>
      <?php endif; ?>
    </div>

    <!-- Top 5 productos -->
    <div class="table-card">
      <h4>🏆 Top Productos Vendidos</h4>
      <?php if(!empty($top_productos)): ?>
        <?php foreach($top_productos as $i => $tp): ?>
        <div class="top-prod-item">
          <div class="top-prod-nombre">
            <span><?php echo ($i+1).'. '.e($tp['nombre']); ?></span>
            <span style="color:#0ea5e9;font-weight:700;"><?php echo $tp['vendidos']; ?> uds.</span>
          </div>
          <div class="top-prod-bar-bg">
            <div class="top-prod-bar" style="width:<?php echo round(($tp['vendidos']/$max_vendidos)*100); ?>%"></div>
          </div>
        </div>
        <?php endforeach; ?>
      <?php else: ?>
        <p style="color:var(--text-muted);text-align:center;padding:20px 0;">Sin datos de ventas aún.</p>
      <?php endif; ?>
    </div>

  </div><!-- /bottom-row -->

</div><!-- /dash-wrapper -->
</div><!-- /container -->

<!-- ══ FOOTER ═══════════════════════════════════════════════════════════ -->
<footer class="footer">
  <div class="footer-grid">
    <div><h4>TechStore</h4><p>El envío siempre va por nuestra cuenta. Llevando la innovación a todos los rincones de El Salvador.</p></div>
    <div><h4>Navegación</h4><a href="index.php">Inicio</a><a href="index.php?c=tienda&a=favoritos">Mis Favoritos</a></div>
    <div><h4>Políticas</h4><a href="#">Términos y Condiciones</a><a href="#">Política de Privacidad</a></div>
    <div><h4>Contacto Seguro</h4><p>📧 soporte@techstore.com</p><p>📍 San Salvador, El Salvador</p><p>🛡️ Sitio verificado.</p></div>
  </div>
  <div class="footer-bottom">&copy; <?php echo date('Y'); ?> TechStore. Todos los derechos reservados.</div>
</footer>

<!-- ══ FLOTANTES ════════════════════════════════════════════════════════ -->
<a href="https://wa.me/50370000000?text=Hola,%20necesito%20ayuda" class="whatsapp-float" target="_blank" title="Contactar Soporte">💬</a>
<button onclick="abrirSideCart()" class="cart-floating" style="border:none;cursor:pointer;">🛒<div class="cart-badge" id="cart-count"><?php echo count($_SESSION['carrito']??[]); ?></div></button>
<div id="custom-popup" class="modal-overlay"><div class="modal-contenido"><h3 id="popup-titulo"></h3><div id="popup-texto"></div><button id="popup-cerrar" onclick="cerrarMensaje()">Aceptar</button></div></div>
<div id="toast-container"></div>
<div id="cart-overlay-bg" class="cart-overlay-bg" onclick="cerrarSideCart()"></div>
<div id="side-cart-menu" class="side-cart-menu">
  <div style="display:flex;justify-content:space-between;align-items:center;border-bottom:1px solid var(--border-color);padding-bottom:15px;margin-bottom:15px;">
    <h2 style="color:var(--text-main);font-size:22px;">Mi Carrito 🛒</h2>
    <button onclick="cerrarSideCart()" style="background:none;border:none;font-size:24px;cursor:pointer;color:var(--text-muted);">✖</button>
  </div>
  <div id="side-cart-items" style="flex:1;overflow-y:auto;padding-right:10px;"></div>
  <div id="side-cart-footer" style="display:none;border-top:1px solid var(--border-color);padding-top:20px;margin-top:15px;">
    <div style="display:flex;justify-content:space-between;margin-bottom:15px;font-size:20px;font-weight:bold;color:var(--text-main);"><span>Total:</span><span id="side-cart-total">$0.00</span></div>
    <p style="text-align:center;color:#10b981;font-weight:bold;font-size:13px;margin-bottom:10px;">¡Envío Gratis Incluido! 🚚</p>
    <a href="index.php?c=tienda&a=checkout" class="btn-submit" style="text-align:center;text-decoration:none;display:block;padding:15px;">Proceder al Checkout 🔒</a>
  </div>
</div>

<!-- ══ SCRIPTS ══════════════════════════════════════════════════════════ -->
<script>
// ── Gráfica de línea: ventas por día ──────────────────────────────────────
const ventasDia   = <?php echo json_encode($ventas_dia); ?>;
const isDark      = localStorage.getItem('dark-mode') === 'true';
const gridColor   = isDark ? 'rgba(255,255,255,.08)' : 'rgba(0,0,0,.07)';
const textColor   = isDark ? '#f8fafc' : '#1e293b';

const ctxLinea = document.getElementById('graficoLinea');
if(ventasDia.length > 0) {
  new Chart(ctxLinea, {
    type: 'line',
    data: {
      labels: ventasDia.map(d => d.dia),
      datasets: [{
        label: 'Ventas ($)',
        data: ventasDia.map(d => parseFloat(d.total_dia)),
        borderColor: '#0ea5e9',
        backgroundColor: 'rgba(14,165,233,.15)',
        fill: true,
        tension: 0.4,
        pointBackgroundColor: '#0ea5e9',
        pointRadius: 4
      }]
    },
    options: {
      responsive: true,
      plugins: { legend: { display: false } },
      scales: {
        x: { ticks: { color: textColor, font:{size:11} }, grid: { color: gridColor } },
        y: { ticks: { color: textColor, font:{size:11}, callback: v => '$'+v }, grid: { color: gridColor } }
      }
    }
  });
} else {
  ctxLinea.parentElement.innerHTML = '<p style="text-align:center;color:gray;margin-top:60px;">Sin datos en los últimos 14 días.</p>';
}

// ── Gráfica de dona: estados ──────────────────────────────────────────────
const ctxDona    = document.getElementById('graficoPedidos');
const dataGrafico = <?php echo json_encode($pedidos_grafico??[]); ?>;
const etiquetas  = dataGrafico.map(d => d.estado);
const cantidades = dataGrafico.map(d => d.cantidad);
if(cantidades.length > 0) {
  new Chart(ctxDona, {
    type: 'doughnut',
    data: {
      labels: etiquetas,
      datasets: [{ data: cantidades, backgroundColor: ['#fef08a','#bae6fd','#fbcfe8','#bbf7d0','#fecaca'], borderColor: 'transparent' }]
    },
    options: { color: textColor, plugins: { legend: { labels: { color: textColor, font:{size:12} } } } }
  });
} else {
  ctxDona.parentElement.innerHTML = '<p style="text-align:center;color:gray;margin-top:60px;">Sin datos en este periodo.</p>';
}

// ── Barra de búsqueda AJAX ────────────────────────────────────────────────
document.getElementById('searchInput')?.addEventListener('input', function(e) {
  let q = e.target.value, resBox = document.getElementById('ajaxResults');
  if(q.length < 2) { resBox.style.display='none'; return; }
  fetch('index.php?c=tienda&a=buscarAjax&q='+q).then(r=>r.json()).then(data => {
    if(data.length > 0) {
      let html=''; data.forEach(p => { html+=`<a href="index.php?c=tienda&a=producto&id=${p.id}"><img src="${p.imagen}"> ${p.nombre} - <b>$${p.precio}</b></a>`; });
      resBox.innerHTML=html; resBox.style.display='block';
    } else { resBox.style.display='none'; }
  });
});
document.addEventListener('click', e => { if(e.target.id!=='searchInput'){let r=document.getElementById('ajaxResults');if(r)r.style.display='none';} });

// ── Toast / side-cart ─────────────────────────────────────────────────────
function mostrarToast(m,i='✅'){let c=document.getElementById('toast-container'),t=document.createElement('div');t.className='toast';t.innerHTML=`<span style="font-size:20px;">${i}</span> <span>${m}</span>`;c.appendChild(t);setTimeout(()=>t.classList.add('show'),10);setTimeout(()=>{t.classList.remove('show');setTimeout(()=>t.remove(),300)},3000)}
function abrirSideCart(){document.getElementById('side-cart-menu').classList.add('open');document.getElementById('cart-overlay-bg').classList.add('open');actualizarSideCart()}
function cerrarSideCart(){document.getElementById('side-cart-menu').classList.remove('open');document.getElementById('cart-overlay-bg').classList.remove('open')}
function actualizarSideCart(){fetch('index.php?c=tienda&a=obtenerCarritoAjax').then(r=>r.json()).then(d=>{document.getElementById('side-cart-items').innerHTML=d.html;document.getElementById('side-cart-total').innerText='$'+d.total;document.getElementById('cart-count').innerText=d.count;document.getElementById('side-cart-footer').style.display=d.count>0?'block':'none'})}
function removerCarrito(k){fetch('index.php?c=tienda&a=removerCarritoAjax&k='+k).then(r=>r.json()).then(()=>{actualizarSideCart();mostrarToast('Producto removido','🗑️')})}

// ── Memoria de Scroll UX ──────────────────────────────────────────────────
document.addEventListener('DOMContentLoaded',()=>{let s=sessionStorage.getItem('scrollpos_'+window.location.href);if(s)window.scrollTo(0,s)});
window.addEventListener('beforeunload',()=>{sessionStorage.setItem('scrollpos_'+window.location.href,window.scrollY)});

// ── Notificación de bienvenida (1 vez por sesión) ─────────────────────────
document.addEventListener('DOMContentLoaded', () => {
  let pendientes = <?= (int)$cant_pendientes ?>;
  if(pendientes > 0 && !sessionStorage.getItem('jefe_bienvenido')) {
    setTimeout(() => {
      Swal.fire({
        title: '¡Nuevas Órdenes, Jefe!',
        html: `Tienes <b>${pendientes}</b> pedido(s) esperando ser atendido(s).<br>¡A facturar se ha dicho!`,
        icon: 'success',
        background: '#0f172a',
        color: '#fff',
        confirmButtonColor: '#10b981',
        confirmButtonText: '📦 Ir a los Pedidos',
        showCancelButton: true,
        cancelButtonText: 'Ver el Panel',
        cancelButtonColor: '#64748b',
        backdrop: 'rgba(15,23,42,0.85)'
      }).then(r => { if(r.isConfirmed) window.location.href='index.php?c=admin&a=pedidos'; });
      sessionStorage.setItem('jefe_bienvenido','true');
    }, 700);
  }
});

// ── Polling de notificaciones en tiempo real (cada 30 s) ──────────────────
let ultimoConteo = <?= (int)$cant_pendientes ?>;
setInterval(() => {
  fetch('index.php?c=admin&a=contarPendientesAjax')
    .then(r => r.json())
    .then(data => {
      if(data.pendientes === undefined) return;
      let nuevos = data.pendientes;
      // Actualizar badge en la tarjeta de pedidos
      document.querySelectorAll('.admin-menu-card').forEach(card => {
        if(card.href && card.href.includes('a=pedidos')) {
          let badge = card.querySelector('.menu-badge');
          if(nuevos > 0) {
            if(!badge){ badge=document.createElement('span'); badge.className='menu-badge'; card.prepend(badge); }
            badge.textContent = nuevos;
          } else if(badge) { badge.remove(); }
        }
      });
      // Actualizar KPI card de "Sin Atender"
      let kpiVal = document.querySelector('.kpi-value[data-kpi="pendientes"]');
      if(kpiVal) kpiVal.textContent = nuevos;
      // Toast si llegaron pedidos nuevos
      if(nuevos > ultimoConteo) {
        mostrarToast(`¡${nuevos - ultimoConteo} nuevo(s) pedido(s) entraron!`, '🔔');
      }
      ultimoConteo = nuevos;
    }).catch(() => {}); // Silenciar errores de red sin molestar
}, 30000);
</script>
<script src="assets/js/app.js"></script>
</body>
</html>

