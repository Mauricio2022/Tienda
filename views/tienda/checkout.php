<?php
require_once 'config/helper.php';
$csrf_token = generate_csrf();
require_once 'config/db.php';

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: Sat, 01 Jan 2000 00:00:00 GMT');

$db = Conexion::conectar();
$cats_nav = $db->query("SELECT * FROM categorias")->fetch_all(MYSQLI_ASSOC);
$conf_nav = $db->query("SELECT modo_mantenimiento FROM configuracion WHERE id=1")->fetch_assoc();

$total = 0;
$items_checkout = [];
foreach ($_SESSION['carrito'] ?? [] as $item) {
    $cant = $item['cantidad'] ?? 1;
    $sub  = $item['precio'] * $cant;
    $total += $sub;
    $items_checkout[] = array_merge($item, ['cantidad' => $cant, 'subtotal' => $sub]);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
<title>Checkout Seguro — TechStore</title>
<link rel="stylesheet" href="assets/css/estilos.css">
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<script>
if(localStorage.getItem('dark-mode')==='true'){document.documentElement.classList.add('dark-mode');}
function toggleDarkMode(){let h=document.documentElement;h.classList.toggle('dark-mode');localStorage.setItem('dark-mode',h.classList.contains('dark-mode'));document.getElementById('theme-icon').innerText=h.classList.contains('dark-mode')?'☀️':'🌙';}
window.addEventListener('pageshow',function(e){if(e.persisted){if(localStorage.getItem('dark-mode')==='true')document.documentElement.classList.add('dark-mode');else document.documentElement.classList.remove('dark-mode');fetch('index.php?c=tienda&a=obtenerCarritoAjax').then(r=>r.json()).then(d=>{if(d.count===0)window.location.replace('index.php?c=tienda&a=misPedidos');}).catch(()=>{});}});
</script>
<style>
*{box-sizing:border-box;}
body{font-family:'DM Sans',sans-serif;}
.ck-wrap{max-width:1060px;margin:40px auto;padding:0 20px 60px;display:grid;grid-template-columns:1fr 400px;gap:28px;align-items:start;}
@media(max-width:820px){.ck-wrap{grid-template-columns:1fr;}}
.ck-span{grid-column:1/-1;}
.ck-breadcrumb{font-size:13px;color:#94a3b8;display:flex;align-items:center;gap:8px;margin-bottom:4px;}
.ck-breadcrumb a{color:#0ea5e9;text-decoration:none;font-weight:600;}
.ck-title{font-size:28px;font-weight:800;color:var(--text-main,#0f172a);margin:0 0 4px;display:flex;align-items:center;gap:10px;}
.ck-card{background:var(--bg-card,#fff);border:1px solid var(--border-color,#e2e8f0);border-radius:20px;padding:28px;}
.ck-card-title{font-size:15px;font-weight:800;color:var(--text-main,#0f172a);margin:0 0 20px;display:flex;align-items:center;gap:8px;padding-bottom:14px;border-bottom:1px solid var(--border-color,#f1f5f9);}
.ck-addr-grid{display:grid;grid-template-columns:1fr 1fr;gap:12px;}
@media(max-width:500px){.ck-addr-grid{grid-template-columns:1fr;}}
.ck-field{background:var(--bg-body,#f8fafc);border-radius:12px;padding:12px 16px;display:flex;flex-direction:column;gap:2px;}
.ck-field .lbl{font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:#94a3b8;}
.ck-field .val{font-size:14px;font-weight:600;color:var(--text-main,#1e293b);}
.ck-full{grid-column:1/-1;}
.ck-delivery{margin-top:16px;background:#eff6ff;border-left:3px solid #0ea5e9;padding:12px 16px;border-radius:0 10px 10px 0;font-size:13px;font-weight:600;color:#0369a1;}
.ck-no-addr{background:#fff1f2;border-left:3px solid #ef4444;padding:14px 16px;border-radius:0 10px 10px 0;font-size:14px;color:#b91c1c;font-weight:600;}
.ck-no-addr a{color:#ef4444;font-weight:700;}
/* Items */
.ck-item{display:flex;align-items:center;gap:14px;padding:12px 0;border-bottom:1px solid var(--border-color,#f1f5f9);}
.ck-item:last-of-type{border-bottom:none;padding-bottom:0;}
.ck-item img{width:54px;height:54px;border-radius:10px;object-fit:cover;flex-shrink:0;border:1px solid var(--border-color,#e2e8f0);}
.ck-item-info{flex:1;min-width:0;}
.ck-item-name{font-size:13px;font-weight:700;color:var(--text-main,#1e293b);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.ck-item-qty{font-size:12px;color:#94a3b8;margin-top:2px;}
.ck-item-price{font-size:15px;font-weight:800;color:#0ea5e9;flex-shrink:0;}
/* Totales */
.ck-sum-row{display:flex;justify-content:space-between;align-items:center;padding:8px 0;font-size:14px;border-bottom:1px solid var(--border-color,#f1f5f9);}
.ck-sum-row:last-of-type{border-bottom:none;}
.ck-sum-row .lbl{color:#64748b;font-weight:500;}
.ck-sum-row .val{font-weight:700;color:var(--text-main,#1e293b);}
.ck-total-row{display:flex;justify-content:space-between;align-items:center;padding:16px 0 0;margin-top:8px;border-top:2px solid var(--border-color,#e2e8f0);}
.ck-total-row .lbl{font-size:16px;font-weight:800;color:var(--text-main,#0f172a);}
.ck-total-row .val{font-size:26px;font-weight:900;color:#0ea5e9;}
/* Métodos */
.ck-methods{display:flex;flex-direction:column;gap:12px;margin-top:4px;}
.ck-method{border:2px solid var(--border-color,#e2e8f0);border-radius:14px;padding:16px 20px;cursor:pointer;transition:all .2s;display:flex;align-items:center;gap:14px;background:var(--bg-card,#fff);position:relative;overflow:hidden;}
.ck-method:hover{border-color:#0ea5e9;}
.ck-method.active{border-color:#0ea5e9;background:#eff6ff;}
.dark-mode .ck-method.active{background:rgba(14,165,233,.1);}
.ck-radio{width:20px;height:20px;border:2px solid #cbd5e1;border-radius:50%;flex-shrink:0;display:flex;align-items:center;justify-content:center;transition:all .2s;}
.ck-method.active .ck-radio{border-color:#0ea5e9;background:#0ea5e9;}
.ck-method.active .ck-radio::after{content:'';width:8px;height:8px;background:#fff;border-radius:50%;}
.ck-method-icon{font-size:24px;flex-shrink:0;}
.ck-method-name{font-size:15px;font-weight:700;color:var(--text-main,#1e293b);}
.ck-method-desc{font-size:12px;color:#94a3b8;margin-top:2px;font-weight:500;}
.ck-badge{position:absolute;right:16px;top:50%;transform:translateY(-50%);background:#e11d48;color:#fff;font-size:10px;font-weight:800;padding:3px 8px;border-radius:99px;letter-spacing:.5px;}
.ck-efectivo-info{display:none;margin-top:12px;background:#f0fdf4;border:1px solid #bbf7d0;border-radius:12px;padding:14px 16px;font-size:13px;color:#166534;line-height:1.6;}
.ck-efectivo-info.show{display:block;}
/* Botón pagar */
.ck-pay-btn{width:100%;padding:16px;border:none;border-radius:14px;font-size:16px;font-weight:800;cursor:pointer;margin-top:20px;font-family:'DM Sans',sans-serif;transition:all .2s;display:flex;align-items:center;justify-content:center;gap:10px;background:linear-gradient(135deg,#0ea5e9,#0284c7);color:#fff;box-shadow:0 4px 14px rgba(14,165,233,.4);}
.ck-pay-btn:hover:not(:disabled){transform:translateY(-2px);box-shadow:0 8px 20px rgba(14,165,233,.5);}
.ck-pay-btn:disabled{opacity:.6;cursor:not-allowed;}
.ck-trust{display:flex;align-items:center;justify-content:center;gap:16px;margin-top:16px;flex-wrap:wrap;}
.ck-trust span{font-size:11px;font-weight:600;color:#94a3b8;}
/* Modal Wompi */
.wompi-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,.75);backdrop-filter:blur(8px);z-index:99999;align-items:center;justify-content:center;}
.wompi-overlay.open{display:flex;animation:fov .25s ease;}
@keyframes fov{from{opacity:0}to{opacity:1}}
.wompi-box{background:#fff;width:95%;max-width:480px;height:88vh;border-radius:22px;overflow:hidden;display:flex;flex-direction:column;box-shadow:0 30px 60px rgba(0,0,0,.4);animation:sup .3s cubic-bezier(.34,1.2,.64,1);}
.dark-mode .wompi-box{background:#0f172a;border:1px solid #1e293b;}
@keyframes sup{from{transform:translateY(40px);opacity:0}to{transform:translateY(0);opacity:1}}
.wompi-hdr{background:linear-gradient(135deg,#be123c,#e11d48);color:#fff;padding:16px 20px;display:flex;justify-content:space-between;align-items:center;flex-shrink:0;}
.wompi-hdr-title{font-size:15px;font-weight:800;}
.wompi-hdr-sub{font-size:11px;opacity:.8;margin-top:1px;}
.wompi-close{background:rgba(255,255,255,.15);border:none;color:#fff;width:32px;height:32px;border-radius:50%;font-size:20px;cursor:pointer;display:flex;align-items:center;justify-content:center;transition:background .2s;line-height:1;}
.wompi-close:hover{background:rgba(255,255,255,.3);}
.wompi-statusbar{background:var(--bg-body,#f8fafc);padding:10px 20px;display:flex;justify-content:space-between;align-items:center;border-bottom:1px solid var(--border-color,#e2e8f0);flex-shrink:0;}
.wompi-indicator{display:flex;align-items:center;gap:8px;font-size:12px;color:#64748b;font-weight:600;}
.pdot{width:8px;height:8px;background:#0ea5e9;border-radius:50%;animation:pd 1.5s infinite;}
@keyframes pd{0%,100%{opacity:1;transform:scale(1)}50%{opacity:.5;transform:scale(1.3)}}
.wompi-done{background:#10b981;color:#fff;border:none;padding:7px 16px;border-radius:99px;font-size:12px;font-weight:800;cursor:pointer;font-family:'DM Sans',sans-serif;transition:all .2s;}
.wompi-done:hover{background:#059669;transform:scale(1.03);}
#wompiFrame{flex:1;border:none;width:100%;}
/* Processing */
.proc-overlay{display:none;position:fixed;inset:0;z-index:999999;background:rgba(15,23,42,.97);flex-direction:column;align-items:center;justify-content:center;color:#fff;text-align:center;}
.proc-overlay.open{display:flex;}
.spinner{width:56px;height:56px;border:4px solid rgba(255,255,255,.1);border-top-color:#0ea5e9;border-radius:50%;animation:sp .9s linear infinite;margin-bottom:24px;}
@keyframes sp{to{transform:rotate(360deg)}}
.proc-overlay h2{font-size:22px;font-weight:800;margin:0 0 8px;}
.proc-overlay p{font-size:14px;opacity:.6;max-width:280px;line-height:1.5;}
/* Garantías */
.ck-guarantee{display:flex;align-items:center;gap:12px;font-size:13px;color:var(--text-main,#334155);}
</style>
</head>
<body>
<?php if(($_SESSION['rol']??'')==='admin' && $conf_nav['modo_mantenimiento']==1): ?>
<div style="background:#ef4444;color:#fff;text-align:center;padding:10px;font-weight:bold;z-index:9999;position:relative;">⚠️ MODO MANTENIMIENTO <a href="index.php?c=admin&a=toggleMantenimiento&csrf_token=<?php echo $csrf_token;?>" style="color:#fff;text-decoration:underline;margin-left:10px;">Desactivar</a></div>
<?php endif; ?>

<nav class="navbar">
  <a href="index.php" class="logo">Tech<span style="color:#0ea5e9;">Store</span></a>
  <div class="search-container">
    <form action="index.php" method="GET" class="search-form">
      <input type="hidden" name="c" value="tienda"><input type="hidden" name="a" value="inicio">
      <input type="text" name="q" id="searchInput" placeholder="¿Qué buscas?" autocomplete="off" value="<?php echo e($_GET['q']??'');?>">
      <span class="search-icon">🔍</span>
    </form>
    <div id="ajaxResults"></div>
  </div>
  <div class="menu">
    <div class="user-dropdown">
      <button class="btn-user" style="color:#cbd5e1;font-weight:500;">Catálogo <span>▼</span></button>
      <div class="dropdown-content">
        <a href="index.php">Todas las ofertas</a>
        <?php foreach($cats_nav as $cn):?><a href="index.php?c=tienda&a=inicio&cat=<?php echo $cn['id'];?>"><?php echo e($cn['nombre']);?></a><?php endforeach;?>
      </div>
    </div>
    <button onclick="toggleDarkMode()" style="background:none;border:none;font-size:20px;cursor:pointer;" id="theme-icon"><script>document.write(localStorage.getItem('dark-mode')==='true'?'☀️':'🌙');</script></button>
    <?php if(!isset($_SESSION['usuario'])): ?>
      <a href="index.php?c=auth&a=login" class="btn-nav">Ingresar</a>
    <?php else: ?>
      <?php if($_SESSION['rol']=='admin'): ?><a href="index.php?c=admin&a=dashboard" style="color:#0ea5e9;font-weight:bold;">⚙️ Admin</a><?php endif; ?>
      <div class="user-dropdown"><button class="btn-user">👤 <?php echo e($_SESSION['usuario']);?> <span>▼</span></button>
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

<div class="container">
<div class="ck-wrap">

  <div class="ck-span ck-breadcrumb"><a href="index.php">Inicio</a> › <a href="index.php?c=tienda&a=inicio">Catálogo</a> › Checkout</div>
  <h1 class="ck-span ck-title">🔒 Checkout Seguro</h1>

  <!-- IZQUIERDA -->
  <div style="display:flex;flex-direction:column;gap:20px;">

    <!-- Envío -->
    <div class="ck-card">
      <div class="ck-card-title">📍 Datos de Envío</div>
      <?php if(empty($user['departamento'])||empty($user['direccion'])): ?>
        <div class="ck-no-addr">⚠️ No tienes dirección guardada. <a href="index.php?c=tienda&a=perfil">Completa tu perfil aquí</a>.</div>
      <?php else: ?>
        <div class="ck-addr-grid">
          <div class="ck-field"><span class="lbl">Destinatario</span><span class="val">👤 <?php echo e($user['usuario']);?></span></div>
          <div class="ck-field"><span class="lbl">Departamento</span><span class="val"><?php echo e($user['departamento']);?></span></div>
          <div class="ck-field"><span class="lbl">Municipio</span><span class="val"><?php echo e($user['municipio']);?></span></div>
          <div class="ck-field"><span class="lbl">Teléfono</span><span class="val"><?php echo e($user['telefono']?:'No registrado');?></span></div>
          <div class="ck-field ck-full"><span class="lbl">Dirección detallada</span><span class="val">📌 <?php echo e($user['direccion']);?></span></div>
        </div>
        <div class="ck-delivery" id="delivery-info">🚚 Calculando tiempo de entrega...</div>
        <div style="margin-top:12px;"><a href="index.php?c=tienda&a=perfil" style="font-size:12px;color:#0ea5e9;font-weight:600;text-decoration:none;">✏️ Cambiar dirección</a></div>
      <?php endif; ?>
    </div>

    <!-- Pago -->
    <?php if(!empty($user['departamento'])&&!empty($user['direccion'])): ?>
    <div class="ck-card">
      <div class="ck-card-title">💳 Método de Pago</div>
      <div class="ck-methods">
        <div class="ck-method active" id="method-wompi" onclick="selectMethod('wompi')">
          <div class="ck-radio"></div>
          <div class="ck-method-icon">🏦</div>
          <div><div class="ck-method-name">Wompi — Banco Agrícola</div><div class="ck-method-desc">Visa · Mastercard · Débito · Crédito</div></div>
          <span class="ck-badge">RECOMENDADO</span>
        </div>
        <div class="ck-method" id="method-efectivo" onclick="selectMethod('efectivo')">
          <div class="ck-radio"></div>
          <div class="ck-method-icon">💵</div>
          <div><div class="ck-method-name">Pagar con Efectivo</div><div class="ck-method-desc">Contra entrega · Solo zona metropolitana</div></div>
        </div>
      </div>
      <div class="ck-efectivo-info" id="efectivo-info">
        💡 <strong>¿Cómo funciona?</strong><br>
        El repartidor cobrará al momento de la entrega. Ten listo el monto exacto: <strong>$<?php echo number_format($total,2);?></strong>.
      </div>
      <button class="ck-pay-btn" id="btnPagar" onclick="procesarPago()">
        <span id="btn-icon">🔒</span>
        <span id="btn-text">Pagar $<?php echo number_format($total,2);?> con Wompi</span>
      </button>
      <div class="ck-trust">
        <span>🔒 SSL Seguro</span><span>🚚 Envío Gratis</span><span>✅ Pago Protegido</span><span>↩️ Devolución fácil</span>
      </div>
    </div>
    <?php endif; ?>

  </div><!-- /izquierda -->

  <!-- DERECHA -->
  <div style="display:flex;flex-direction:column;gap:20px;position:sticky;top:20px;">

    <div class="ck-card">
      <div class="ck-card-title">🛍️ Tu Pedido
        <span style="background:#eff6ff;color:#0ea5e9;font-size:11px;padding:3px 10px;border-radius:99px;margin-left:auto;"><?php echo count($items_checkout);?> producto<?php echo count($items_checkout)!==1?'s':'';?></span>
      </div>
      <?php foreach($items_checkout as $item): ?>
      <div class="ck-item">
        <img src="<?php echo e($item['imagen']);?>" alt="<?php echo e($item['nombre']);?>">
        <div class="ck-item-info">
          <div class="ck-item-name"><?php echo e($item['nombre']);?></div>
          <div class="ck-item-qty">x<?php echo $item['cantidad'];?> × $<?php echo number_format($item['precio'],2);?></div>
        </div>
        <div class="ck-item-price">$<?php echo number_format($item['subtotal'],2);?></div>
      </div>
      <?php endforeach; ?>
      <div style="margin-top:16px;">
        <div class="ck-sum-row"><span class="lbl">Subtotal</span><span class="val">$<?php echo number_format($total,2);?></span></div>
        <div class="ck-sum-row"><span class="lbl">Envío</span><span class="val" style="color:#10b981;">¡Gratis! 🎉</span></div>
        <div class="ck-sum-row"><span class="lbl">IVA</span><span class="val" style="color:#94a3b8;">Incluido</span></div>
        <div class="ck-total-row"><span class="lbl">Total</span><span class="val">$<?php echo number_format($total,2);?></span></div>
      </div>
    </div>

    <div class="ck-card" style="padding:20px 24px;display:flex;flex-direction:column;gap:14px;">
      <div class="ck-guarantee"><span style="font-size:20px;">🔒</span><span><strong>Pago 100% seguro.</strong> Datos cifrados con SSL.</span></div>
      <div class="ck-guarantee"><span style="font-size:20px;">📦</span><span><strong>Envío gratis</strong> a toda El Salvador.</span></div>
      <div class="ck-guarantee"><span style="font-size:20px;">↩️</span><span><strong>Devolución sin complicaciones</strong> en 7 días.</span></div>
    </div>

  </div><!-- /derecha -->

</div><!-- /ck-wrap -->
</div><!-- /container -->

<!-- MODAL WOMPI -->
<div class="wompi-overlay" id="wompiOverlay">
  <div class="wompi-box">
    <div class="wompi-hdr">
      <div style="display:flex;align-items:center;gap:10px;">
        <span style="font-size:22px;">🏦</span>
        <div><div class="wompi-hdr-title">Wompi · Banco Agrícola</div><div class="wompi-hdr-sub">Pago seguro y encriptado</div></div>
      </div>
      <button class="wompi-close" onclick="cerrarWompi()">&times;</button>
    </div>
    <div class="wompi-statusbar">
      <div class="wompi-indicator"><div class="pdot"></div> Esperando confirmación...</div>
      <button class="wompi-done" onclick="verificarManual()">✅ Ya pagué</button>
    </div>
    <iframe id="wompiFrame" src="about:blank"></iframe>
  </div>
</div>

<!-- OVERLAY PROCESANDO -->
<div class="proc-overlay" id="procOverlay">
  <div class="spinner"></div>
  <h2 id="proc-title">Verificando tu pago...</h2>
  <p id="proc-msg">Estamos confirmando con Wompi. No cierres esta ventana.</p>
</div>

<footer class="footer">
  <div class="footer-grid">
    <div><h4>TechStore</h4><p>El envío siempre va por nuestra cuenta. Llevando la innovación a todos los rincones de El Salvador.</p></div>
    <div><h4>Navegación</h4><a href="index.php">Inicio</a><a href="index.php?c=tienda&a=favoritos">Mis Favoritos</a></div>
    <div><h4>Políticas</h4><a href="#">Términos y Condiciones</a><a href="#">Política de Privacidad</a></div>
    <div><h4>Contacto Seguro</h4><p>📧 soporte@techstore.com</p><p>📍 San Salvador, El Salvador</p><p>🛡️ Sitio verificado.</p></div>
  </div>
  <div class="footer-bottom">&copy; <?php echo date('Y');?> TechStore. Todos los derechos reservados.</div>
</footer>

<a href="https://wa.me/50370000000?text=Hola,%20necesito%20ayuda" class="whatsapp-float" target="_blank">💬</a>
<button onclick="abrirSideCart()" class="cart-floating" style="border:none;cursor:pointer;">🛒<div class="cart-badge" id="cart-count"><?php echo count($_SESSION['carrito']??[]);?></div></button>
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
    <a href="index.php?c=tienda&a=checkout" class="btn-submit" style="text-align:center;text-decoration:none;display:block;padding:15px;">Proceder al Checkout 🔒</a>
  </div>
</div>

<script>
// ── Entrega ──
document.addEventListener('DOMContentLoaded',()=>{
  const d='<?php echo addslashes($user['departamento']??'');?>';
  const el=document.getElementById('delivery-info');
  if(!el)return;
  if(['San Salvador','La Libertad'].includes(d)) el.innerHTML='🚚 Entrega estimada: <strong>1 a 2 días hábiles</strong>';
  else if(['Santa Ana','San Miguel'].includes(d)) el.innerHTML='🚚 Entrega estimada: <strong>2 a 3 días hábiles</strong>';
  else if(d) el.innerHTML='🚚 Entrega estimada: <strong>3 a 5 días hábiles</strong>';
});

// ── Método de pago ──
let metodo='wompi';
function selectMethod(m){
  metodo=m;
  document.querySelectorAll('.ck-method').forEach(e=>e.classList.remove('active'));
  document.getElementById('method-'+m).classList.add('active');
  const info=document.getElementById('efectivo-info');
  const txt=document.getElementById('btn-text');
  const ico=document.getElementById('btn-icon');
  const tot='<?php echo number_format($total,2);?>';
  if(m==='wompi'){info.classList.remove('show');txt.innerText='Pagar $'+tot+' con Wompi';ico.innerText='🔒';}
  else{info.classList.add('show');txt.innerText='Confirmar Pedido — Pago en Efectivo';ico.innerText='💵';}
}

// ── Procesar ──
function procesarPago(){
  if(metodo==='wompi') abrirWompi();
  else procesarEfectivo();
}

function procesarEfectivo(){
  const form=document.createElement('form');
  form.method='POST';
  form.action='index.php?c=tienda&a=procesarCompra';
  form.innerHTML='<input name="csrf_token" value="<?php echo $csrf_token;?>"><input name="metodo" value="Efectivo (Contra Entrega)">';
  document.body.appendChild(form);
  form.submit();
}

// ── Wompi ──
let polling=null;

function abrirWompi(){
  const btn=document.getElementById('btnPagar');
  btn.disabled=true; btn.innerHTML='<span>⌛</span><span>Iniciando Wompi...</span>';
  fetch('index.php?c=tienda&a=iniciarWompiAjax')
    .then(r=>r.json())
    .then(data=>{
      if(data.success&&data.url){
        document.getElementById('wompiFrame').src=data.url;
        document.getElementById('wompiOverlay').classList.add('open');
        iniciarPolling();
      } else {
        alert(data.error||'Error al conectar con Wompi.');
      }
    })
    .catch(()=>alert('Error técnico al iniciar pasarela.'))
    .finally(()=>{btn.disabled=false;btn.innerHTML='<span>🔒</span><span>Pagar $<?php echo number_format($total,2);?> con Wompi</span>';});
}

function cerrarWompi(){
  document.getElementById('wompiOverlay').classList.remove('open');
  document.getElementById('wompiFrame').src='about:blank';
  if(polling)clearInterval(polling);
}

function iniciarPolling(){
  if(polling)clearInterval(polling);
  polling=setInterval(checkSilencioso,5000);
}

function checkSilencioso(){
  fetch('index.php?c=tienda&a=verificarPagoAjax')
    .then(r=>r.json())
    .then(data=>{
      if(data.success){
        clearInterval(polling);
        cerrarWompi();
        mostrarProc('¡Pago Confirmado! ✅','Tu pedido está siendo preparado. Redirigiendo...');
        setTimeout(()=>{ window.location.href='index.php?c=tienda&a=misPedidos&msg=compra_exitosa&new_id='+data.id_pedido; },2000);
      }
    }).catch(()=>{});
}

function verificarManual(){
  cerrarWompi();
  mostrarProc('Verificando tu pago...','Estamos confirmando tu transacción. No cierres esta ventana.');
  fetch('index.php?c=tienda&a=verificarPagoAjax')
    .then(r=>r.json())
    .then(data=>{
      if(data.success){
        mostrarProc('¡Pago Confirmado! ✅','Tu pedido está listo. Redirigiendo...');
        setTimeout(()=>{ window.location.href='index.php?c=tienda&a=misPedidos&msg=compra_exitosa&new_id='+data.id_pedido; },2000);
      } else {
        ocultarProc();
        Swal.fire({
          title:'Pago no detectado aún',
          text:'Si ya completaste el pago en Wompi, espera unos segundos e intenta de nuevo.',
          icon:'warning',background:'#1e293b',color:'#fff',
          confirmButtonColor:'#0ea5e9',confirmButtonText:'Reintentar',
          showCancelButton:true,cancelButtonText:'Cancelar',cancelButtonColor:'#64748b'
        }).then(r=>{if(r.isConfirmed)abrirWompi();});
      }
    })
    .catch(()=>{ocultarProc();alert('Error de conexión. Intenta de nuevo.');});
}

function mostrarProc(t,m){
  document.getElementById('proc-title').innerText=t;
  document.getElementById('proc-msg').innerText=m;
  document.getElementById('procOverlay').classList.add('open');
}
function ocultarProc(){document.getElementById('procOverlay').classList.remove('open');}

// ── Utilidades ──
function mostrarToast(m,i='✅'){let c=document.getElementById('toast-container'),t=document.createElement('div');t.className='toast';t.innerHTML=`<span style="font-size:20px;">${i}</span><span>${m}</span>`;c.appendChild(t);setTimeout(()=>t.classList.add('show'),10);setTimeout(()=>{t.classList.remove('show');setTimeout(()=>t.remove(),300)},3000);}
function abrirSideCart(){document.getElementById('side-cart-menu').classList.add('open');document.getElementById('cart-overlay-bg').classList.add('open');actualizarSideCart();}
function cerrarSideCart(){document.getElementById('side-cart-menu').classList.remove('open');document.getElementById('cart-overlay-bg').classList.remove('open');}
function actualizarSideCart(){fetch('index.php?c=tienda&a=obtenerCarritoAjax').then(r=>r.json()).then(d=>{document.getElementById('side-cart-items').innerHTML=d.html;document.getElementById('side-cart-total').innerText='$'+d.total;document.getElementById('cart-count').innerText=d.count;document.getElementById('side-cart-footer').style.display=d.count>0?'block':'none'});}
function removerCarrito(k){fetch('index.php?c=tienda&a=removerCarritoAjax&k='+k).then(r=>r.json()).then(()=>{actualizarSideCart();mostrarToast('Producto removido','🗑️')});}
document.getElementById('searchInput')?.addEventListener('input',function(e){let q=e.target.value,r=document.getElementById('ajaxResults');if(q.length<2){r.style.display='none';return;}fetch('index.php?c=tienda&a=buscarAjax&q='+q).then(r=>r.json()).then(d=>{if(d.length>0){let h='';d.forEach(p=>{h+=`<a href="index.php?c=tienda&a=producto&id=${p.id}"><img src="${p.imagen}">${p.nombre} - <b>$${p.precio}</b></a>`;});r.innerHTML=h;r.style.display='block';}else r.style.display='none';});});
document.addEventListener('click',e=>{if(e.target.id!=='searchInput'){let r=document.getElementById('ajaxResults');if(r)r.style.display='none';}});
</script>
<script src="assets/js/app.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</body>
</html>
