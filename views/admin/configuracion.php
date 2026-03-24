<?php require_once 'config/helper.php'; ?> <?php 
require_once 'config/db.php';
$db = Conexion::conectar();
$cats_nav = $db->query("SELECT * FROM categorias")->fetch_all(MYSQLI_ASSOC);
$conf_nav = $db->query("SELECT modo_mantenimiento FROM configuracion WHERE id=1")->fetch_assoc();
?>
<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
<title><?php echo $seo_title ?? 'TechStore Pro'; ?></title>
<link rel="stylesheet" href="assets/css/estilos.css">
<style>
figure.zoom { background-position: 50% 50%; background-repeat: no-repeat; position: relative; width: 100%; overflow: hidden; cursor: crosshair; border-radius:16px; margin:0; border:1px solid var(--border-color); background-size: 200%; }
figure.zoom img { transition: opacity 0.3s; display: block; width: 100%; height: 450px; object-fit: cover; }
figure.zoom:hover img { opacity: 0; }
</style>
<script>
if(localStorage.getItem('dark-mode') === 'true') { document.documentElement.classList.add('dark-mode'); }
function toggleDarkMode() {
    let html = document.documentElement; html.classList.toggle('dark-mode');
    localStorage.setItem('dark-mode', html.classList.contains('dark-mode'));
    document.getElementById('theme-icon').innerText = html.classList.contains('dark-mode') ? '☀️' : '🌙';
}
</script>
</head>
<body>
<?php if(($_SESSION['rol']??'') == 'admin' && $conf_nav['modo_mantenimiento'] == 1): ?>
<div style="background:#ef4444; color:white; text-align:center; padding:10px; font-weight:bold; z-index:9999; position:relative;">⚠️ LA TIENDA ESTÁ EN MODO MANTENIMIENTO (Solo tú puedes verla) <a href="index.php?c=admin&a=toggleMantenimiento&csrf_token=<?php echo $_SESSION['csrf_token']; ?>" style="color:#fff; text-decoration:underline; margin-left:10px;">Desactivar</a></div>
<?php endif; ?>
<nav class="navbar"><a href="index.php" class="logo">Tech<span style="color:#0ea5e9;">Store</span></a>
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
        <button class="btn-user" style="color:#cbd5e1; font-weight:500;">Catálogo <span>▼</span></button>
        <div class="dropdown-content">
            <a href="index.php">Todas las ofertas</a>
            <?php foreach($cats_nav as $cn): ?><a href="index.php?c=tienda&a=inicio&cat=<?php echo $cn['id']; ?>"><?php echo e($cn['nombre']); ?></a><?php endforeach; ?>
        </div>
    </div>
    <button onclick="toggleDarkMode()" style="background:none; border:none; font-size:20px; cursor:pointer;" id="theme-icon"><script>document.write(localStorage.getItem('dark-mode') === 'true' ? '☀️' : '🌙');</script></button>
    <?php if(!isset($_SESSION['usuario'])): ?><a href="index.php?c=auth&a=login" class="btn-nav">Ingresar</a>
    <?php else: ?><?php if($_SESSION['rol'] == 'admin'): ?><a href="index.php?c=admin&a=dashboard" style="color:#0ea5e9; font-weight:bold;">⚙️ Admin</a><?php endif; ?>
    <div class="user-dropdown"><button class="btn-user">👤 <?php echo e($_SESSION['usuario']); ?> <span>▼</span></button>
    <div class="dropdown-content">
    <a href="index.php?c=tienda&a=perfil">⚙️ Mis Datos</a>
    <a href="index.php?c=tienda&a=favoritos">❤️ Mis Favoritos</a>
    <a href="index.php?c=tienda&a=misPedidos">📦 Mis Pedidos</a>
    <a href="index.php?c=auth&a=salir" style="color:#ef4444 !important;">🚪 Cerrar Sesión</a>
    </div></div><?php endif; ?>
</div></nav><div class="container"> <div class='form-container' style='max-width:700px;'> <h2><a href='index.php?c=admin&a=dashboard' style='text-decoration:none;'>⬅️</a> Gestor de Contenido (CMS)</h2> <p style='color:var(--text-muted); margin-bottom:20px;'>Edita la página principal sin tocar el código.</p> <?php if(isset($_GET['msg']) && $_GET['msg']=='ok') echo "<div style='background:#10b981; color:white; padding:15px; border-radius:8px; margin-bottom:20px; font-weight:bold;'>✅ Configuración Guardada Correctamente. <a href='index.php' target='_blank' style='color:#fff; text-decoration:underline;'>Ver Tienda</a></div>"; ?> <form action='index.php?c=admin&a=guardarConfig' method='POST' enctype='multipart/form-data'> <input type='hidden' name='csrf_token' value='<?php echo $_SESSION['csrf_token']; ?>'> <h3 style='color:#0ea5e9; border-bottom:2px solid var(--border-color); padding-bottom:10px; margin-bottom:15px;'>Banner Principal (Hero)</h3> <div class='input-group'><label>Título Principal</label><input type='text' name='hero_titulo' value='<?php echo e($conf['hero_titulo']); ?>' required></div> <div class='input-group'><label>Subtítulo / Mensaje</label><textarea name='hero_subtitulo' required style='height:100px;'><?php echo e($conf['hero_subtitulo']); ?></textarea></div> <div class='input-group'> <label>Imagen de Fondo Actual</label> <?php if(!empty($conf['hero_imagen'])): ?> <img src='<?php echo e($conf['hero_imagen']); ?>' style='width:100%; height:150px; object-fit:cover; border-radius:8px; margin-bottom:10px;'> <?php endif; ?> <input type='file' name='hero_imagen' accept='image/*' style='padding:10px; background:var(--bg-input); border:1px dashed #0ea5e9;'> <small style='color:var(--text-muted);'>Sube una imagen ancha (ej. 1920x600). Se aplicará un filtro oscuro automáticamente para que el texto resalte.</small> </div> <button type='submit' class='btn-submit' style='background:#10b981;'>Guardar Cambios en la Web</button> </form> </div> </div>
<footer class="footer">
    <div class="footer-grid">
        <div><h4>TechStore</h4><p>El envío siempre va por nuestra cuenta. Llevando la innovación a todos los rincones de El Salvador.</p></div>
        <div><h4>Navegación</h4><a href="index.php">Inicio</a><a href="index.php?c=tienda&a=favoritos">Mis Favoritos</a></div>
        <div><h4>Políticas</h4><a href="#">Términos y Condiciones</a><a href="#">Política de Privacidad</a></div>
        <div><h4>Contacto Seguro</h4><p>📧 soporte@techstore.com</p><p>📍 San Salvador, El Salvador</p><p>🛡️ Sitio verificado.</p></div>
    </div>
    <div class="footer-bottom">&copy; <?php echo date('Y'); ?> TechStore. Todos los derechos reservados.</div>
</footer>
<a href="https://wa.me/50370000000?text=Hola,%20necesito%20ayuda" class="whatsapp-float" target="_blank" title="Contactar Soporte">💬</a>
<button onclick="abrirSideCart()" class="cart-floating" style="border:none; cursor:pointer;">🛒<div class="cart-badge" id="cart-count"><?php echo count($_SESSION['carrito']??[]); ?></div></button>
<div id="custom-popup" class="modal-overlay"><div class="modal-contenido"><h3 id="popup-titulo"></h3><div id="popup-texto"></div><button id="popup-cerrar" onclick="cerrarMensaje()">Aceptar</button></div></div>
<div id="toast-container"></div>
<div id="cart-overlay-bg" class="cart-overlay-bg" onclick="cerrarSideCart()"></div>
<div id="side-cart-menu" class="side-cart-menu">
    <div style="display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid var(--border-color); padding-bottom:15px; margin-bottom:15px;"><h2 style="color:var(--text-main); font-size:22px;">Mi Carrito 🛒</h2><button onclick="cerrarSideCart()" style="background:none; border:none; font-size:24px; cursor:pointer; color:var(--text-muted);">✖</button></div>
    <div id="side-cart-items" style="flex:1; overflow-y:auto; padding-right:10px;"></div>
    <div id="side-cart-footer" style="display:none; border-top:1px solid var(--border-color); padding-top:20px; margin-top:15px;">
        <div style="display:flex; justify-content:space-between; margin-bottom:15px; font-size:20px; font-weight:bold; color:var(--text-main);"><span>Total:</span> <span id="side-cart-total">$0.00</span></div>
        <p style="text-align:center; color:#10b981; font-weight:bold; font-size:13px; margin-bottom:10px;">¡Envío Gratis Incluido! 🚚</p>
        <a href="index.php?c=tienda&a=checkout" class="btn-submit" style="text-align:center; text-decoration:none; display:block; padding:15px;">Proceder al Checkout 🔒</a>
    </div>
</div>
<script>
document.getElementById('searchInput')?.addEventListener('input', function(e) {
    let q = e.target.value; let resBox = document.getElementById('ajaxResults');
    if(q.length < 2) { resBox.style.display = 'none'; return; }
    fetch('index.php?c=tienda&a=buscarAjax&q=' + q).then(r => r.json()).then(data => {
        if(data.length > 0) {
            let html = ''; data.forEach(p => { html += `<a href="index.php?c=tienda&a=producto&id=${p.id}"><img src="${p.imagen}"> ${p.nombre} - <b>$${p.precio}</b></a>`; });
            resBox.innerHTML = html; resBox.style.display = 'block';
        } else { resBox.style.display = 'none'; }
    });
});
document.addEventListener('click', function(e) { if(e.target.id !== 'searchInput') { let r = document.getElementById('ajaxResults'); if(r) r.style.display = 'none'; } });
function mostrarToast(mensaje, icono = '✅') { let container = document.getElementById('toast-container'); let toast = document.createElement('div'); toast.className = 'toast'; toast.innerHTML = `<span style="font-size:20px;">${icono}</span> <span>${mensaje}</span>`; container.appendChild(toast); setTimeout(() => { toast.classList.add('show'); }, 10); setTimeout(() => { toast.classList.remove('show'); setTimeout(()=>toast.remove(), 300); }, 3000); }
function abrirSideCart() { document.getElementById('side-cart-menu').classList.add('open'); document.getElementById('cart-overlay-bg').classList.add('open'); actualizarSideCart(); }
function cerrarSideCart() { document.getElementById('side-cart-menu').classList.remove('open'); document.getElementById('cart-overlay-bg').classList.remove('open'); }
function actualizarSideCart() { fetch('index.php?c=tienda&a=obtenerCarritoAjax').then(r=>r.json()).then(d=>{ document.getElementById('side-cart-items').innerHTML = d.html; document.getElementById('side-cart-total').innerText = '$' + d.total; document.getElementById('cart-count').innerText = d.count; document.getElementById('side-cart-footer').style.display = (d.count > 0) ? 'block' : 'none'; }); }
function removerCarrito(k) { fetch('index.php?c=tienda&a=removerCarritoAjax&k='+k).then(r=>r.json()).then(d=>{ actualizarSideCart(); mostrarToast('Producto removido', '🗑️'); }); }
</script>
<script src="assets/js/app.js"></script><script>
// Memoria de Scroll UX
document.addEventListener("DOMContentLoaded", function() { 
    let scrollpos = sessionStorage.getItem('scrollpos_' + window.location.href);
    if (scrollpos) window.scrollTo(0, scrollpos);
});
window.addEventListener("beforeunload", function() {
    sessionStorage.setItem('scrollpos_' + window.location.href, window.scrollY);
});
</script>
</body></html>
