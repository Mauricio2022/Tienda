<?php
require_once 'config/helper.php';
$csrf_token = generate_csrf();
require_once 'config/db.php';
$db = Conexion::conectar();
$cats_nav = $db->query("SELECT * FROM categorias")->fetch_all(MYSQLI_ASSOC);
$conf_nav = $db->query("SELECT modo_mantenimiento FROM configuracion WHERE id=1")->fetch_assoc();

// KPIs
$total_users    = count($usuarios ?? []);
$total_admins   = count(array_filter($usuarios ?? [], fn($u) => $u['rol'] === 'admin'));
$total_clientes = count(array_filter($usuarios ?? [], fn($u) => $u['rol'] === 'cliente'));
$total_bloq     = count(array_filter($usuarios ?? [], fn($u) => !empty($u['bloqueo_hasta']) && strtotime($u['bloqueo_hasta']) > time()));
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
<title><?php echo $seo_title ?? 'TechStore Pro'; ?></title>
<link rel="stylesheet" href="assets/css/estilos.css">
<style>
figure.zoom{background-position:50% 50%;background-repeat:no-repeat;position:relative;width:100%;overflow:hidden;cursor:crosshair;border-radius:16px;margin:0;border:1px solid var(--border-color);background-size:200%}
figure.zoom img{transition:opacity .3s;display:block;width:100%;height:450px;object-fit:cover}
figure.zoom:hover img{opacity:0}

.usr-wrapper{max-width:1100px;margin:0 auto;padding:10px 0 40px}

/* KPI row */
.usr-kpi-row{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:16px;margin-bottom:28px}
.usr-kpi{background:var(--bg-card);border:1px solid var(--border-color);border-radius:14px;padding:18px 20px;display:flex;align-items:center;gap:14px;transition:transform .2s}
.usr-kpi:hover{transform:translateY(-2px)}
.usr-kpi-icon{font-size:26px;width:46px;height:46px;border-radius:10px;display:flex;align-items:center;justify-content:center;flex-shrink:0}
.usr-kpi-label{font-size:12px;color:var(--text-muted);font-weight:500}
.usr-kpi-value{font-size:26px;font-weight:900;line-height:1}

/* Toolbar */
.usr-toolbar{display:flex;gap:12px;flex-wrap:wrap;align-items:center;margin-bottom:18px}
.usr-search{flex:1;min-width:200px;position:relative}
.usr-search input{width:100%;padding:10px 16px 10px 38px;border-radius:10px;border:1px solid var(--border-color);background:var(--bg-card);color:var(--text-main);font-size:14px;box-sizing:border-box}
.usr-search .si{position:absolute;left:12px;top:50%;transform:translateY(-50%);color:var(--text-muted)}
.usr-filter select{padding:10px 14px;border-radius:10px;border:1px solid var(--border-color);background:var(--bg-card);color:var(--text-main);font-size:14px;cursor:pointer}
.usr-count{font-size:13px;color:var(--text-muted);margin-left:auto;white-space:nowrap;align-self:center}

/* Tabla */
.usr-table-wrap{overflow-x:auto;border-radius:14px;border:1px solid var(--border-color)}
.usr-table{width:100%;border-collapse:collapse;font-size:14px}
.usr-table th{padding:12px 16px;text-align:left;color:var(--text-muted);font-weight:600;font-size:12px;text-transform:uppercase;letter-spacing:.5px;border-bottom:1px solid var(--border-color);background:var(--bg-card);white-space:nowrap}
.usr-table td{padding:12px 16px;border-bottom:1px solid var(--border-color);vertical-align:middle;background:var(--bg-card)}
.usr-table tr:last-child td{border-bottom:none}
.usr-table tr:hover td{background:rgba(14,165,233,.04)}
.usr-table tbody tr.hidden-row{display:none}

/* Avatar */
.usr-avatar{width:40px;height:40px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:15px;flex-shrink:0;color:#fff}

/* Info usuario */
.usr-info{display:flex;align-items:center;gap:12px}
.usr-nombre{font-weight:600;color:var(--text-main);font-size:14px}
.usr-email{font-size:12px;color:var(--text-muted)}

/* Badges de rol */
.rol-badge{display:inline-block;padding:4px 12px;border-radius:99px;font-size:11px;font-weight:700}
.rol-admin{background:#ede9fe;color:#6d28d9}
.rol-manager{background:#dbeafe;color:#1e40af}
.rol-cliente{background:#d1fae5;color:#065f46}

/* Estado */
.estado-activo{color:#10b981;font-weight:600;font-size:13px}
.estado-bloqueado{color:#ef4444;font-weight:600;font-size:13px}

/* Acciones */
.usr-actions{display:flex;gap:8px;align-items:center}
.btn-edit{background:#0ea5e9;color:#fff;padding:5px 12px;border-radius:7px;font-size:12px;font-weight:600;text-decoration:none;transition:opacity .2s}
.btn-edit:hover{opacity:.85}
.btn-unlock{background:#d1fae5;color:#065f46;padding:5px 12px;border-radius:7px;font-size:12px;font-weight:600;text-decoration:none;transition:background .2s}
.btn-unlock:hover{background:#a7f3d0}
.btn-info{background:var(--bg-body);border:1px solid var(--border-color);color:var(--text-main);padding:5px 10px;border-radius:7px;font-size:12px;cursor:pointer;transition:background .2s}
.btn-info:hover{background:var(--border-color)}

/* Sin resultados */
.usr-empty{text-align:center;padding:40px;color:var(--text-muted);font-size:15px}

/* Modal */
.usr-modal-overlay{display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(15,23,42,.8);z-index:99999;align-items:center;justify-content:center}
.usr-modal{background:var(--bg-card);width:90%;max-width:480px;padding:30px;border-radius:16px;position:relative;border:1px solid var(--border-color)}
.usr-modal h2{margin:0 0 20px;font-size:20px;border-bottom:1px solid var(--border-color);padding-bottom:14px}
.usr-modal-row{display:flex;align-items:flex-start;gap:10px;margin-bottom:12px;font-size:14px}
.usr-modal-row .lbl{color:var(--text-muted);font-weight:600;min-width:110px;font-size:13px}
.usr-modal-close{position:absolute;top:14px;right:18px;background:none;border:none;font-size:22px;cursor:pointer;color:var(--text-muted)}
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
  <a href="index.php?c=admin&a=toggleMantenimiento&csrf_token=<?php echo $csrf_token; ?>" style="color:#fff;text-decoration:underline;margin-left:10px;">Desactivar</a>
</div>
<?php endif; ?>

<!-- NAVBAR -->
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
    <button class="btn-user" style="color:#cbd5e1;font-weight:500;">Catálogo <span>▼</span></button>
    <div class="dropdown-content">
      <a href="index.php">Todas las ofertas</a>
      <?php foreach($cats_nav as $cn): ?><a href="index.php?c=tienda&a=inicio&cat=<?php echo $cn['id']; ?>"><?php echo e($cn['nombre']); ?></a><?php endforeach; ?>
    </div>
  </div>
  <button onclick="toggleDarkMode()" style="background:none;border:none;font-size:20px;cursor:pointer;" id="theme-icon"><script>document.write(localStorage.getItem('dark-mode')==='true'?'☀️':'🌙');</script></button>
  <?php if(!isset($_SESSION['usuario'])): ?><a href="index.php?c=auth&a=login" class="btn-nav">Ingresar</a>
  <?php else: ?><?php if($_SESSION['rol']==='admin'): ?><a href="index.php?c=admin&a=dashboard" style="color:#0ea5e9;font-weight:bold;">⚙️ Admin</a><?php endif; ?>
  <div class="user-dropdown"><button class="btn-user">👤 <?php echo e($_SESSION['usuario']); ?> <span>▼</span></button>
  <div class="dropdown-content">
    <a href="index.php?c=tienda&a=perfil">⚙️ Mis Datos</a>
    <a href="index.php?c=tienda&a=favoritos">❤️ Mis Favoritos</a>
    <a href="index.php?c=tienda&a=misPedidos">📦 Mis Pedidos</a>
    <a href="index.php?c=auth&a=salir" style="color:#ef4444!important;">🚪 Cerrar Sesión</a>
  </div></div><?php endif; ?>
</div></nav>

<!-- CONTENIDO -->
<div class="container">
<div class="usr-wrapper">

  <!-- Cabecera -->
  <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:15px;margin-bottom:24px">
    <h2 style="margin:0;font-size:28px;color:#0ea5e9;font-weight:900;">
      <a href="index.php?c=admin&a=dashboard" style="text-decoration:none;color:var(--text-muted);font-size:22px;">⬅️</a> Gestión de Usuarios
    </h2>
  </div>

  <!-- KPIs -->
  <div class="usr-kpi-row">
    <div class="usr-kpi">
      <div class="usr-kpi-icon" style="background:#dbeafe;">👥</div>
      <div><div class="usr-kpi-label">Total usuarios</div><div class="usr-kpi-value" style="color:#3b82f6;"><?php echo $total_users; ?></div></div>
    </div>
    <div class="usr-kpi">
      <div class="usr-kpi-icon" style="background:#ede9fe;">👑</div>
      <div><div class="usr-kpi-label">Admins</div><div class="usr-kpi-value" style="color:#6d28d9;"><?php echo $total_admins; ?></div></div>
    </div>
    <div class="usr-kpi">
      <div class="usr-kpi-icon" style="background:#d1fae5;">🛍️</div>
      <div><div class="usr-kpi-label">Clientes</div><div class="usr-kpi-value" style="color:#10b981;"><?php echo $total_clientes; ?></div></div>
    </div>
    <div class="usr-kpi">
      <div class="usr-kpi-icon" style="background:#fee2e2;">🔒</div>
      <div><div class="usr-kpi-label">Bloqueados</div><div class="usr-kpi-value" style="color:#ef4444;"><?php echo $total_bloq; ?></div></div>
    </div>
  </div>

  <!-- Toolbar -->
  <div class="usr-toolbar">
    <div class="usr-search">
      <span class="si">🔍</span>
      <input type="text" id="filtroNombre" placeholder="Buscar por nombre o email..." oninput="filtrarUsuarios()">
    </div>
    <div class="usr-filter">
      <select id="filtroRol" onchange="filtrarUsuarios()">
        <option value="">Todos los roles</option>
        <option value="admin">👑 Admin</option>
        <option value="manager">🔧 Manager</option>
        <option value="cliente">🛍️ Cliente</option>
      </select>
    </div>
    <div class="usr-filter">
      <select id="filtroEstado" onchange="filtrarUsuarios()">
        <option value="">Todos los estados</option>
        <option value="activo">✅ Activos</option>
        <option value="bloqueado">🔒 Bloqueados</option>
      </select>
    </div>
    <span class="usr-count" id="contadorUsuarios"><?php echo $total_users; ?> usuarios</span>
  </div>

  <!-- Tabla -->
  <div class="usr-table-wrap">
    <table class="usr-table" id="tablaUsuarios">
      <thead>
        <tr>
          <th>Usuario</th>
          <th>Rol</th>
          <th>Estado</th>
          <th>Teléfono</th>
          <th>Acciones</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach($usuarios as $u):
          $iniciales = strtoupper(substr($u['usuario'], 0, 2));
          $colores   = ['#6366f1','#0ea5e9','#10b981','#f59e0b','#ef4444','#8b5cf6','#ec4899'];
          $color     = $colores[crc32($u['usuario']) % count($colores)];
          $bloqueado = !empty($u['bloqueo_hasta']) && strtotime($u['bloqueo_hasta']) > time();
          $estado    = $bloqueado ? 'bloqueado' : 'activo';
        ?>
        <tr data-nombre="<?php echo strtolower(e($u['usuario'])); ?>"
            data-email="<?php echo strtolower(e($u['email'] ?? '')); ?>"
            data-rol="<?php echo $u['rol']; ?>"
            data-estado="<?php echo $estado; ?>">
          <td>
            <div class="usr-info">
              <div class="usr-avatar" style="background:<?php echo $color; ?>;"><?php echo $iniciales; ?></div>
              <div>
                <div class="usr-nombre"><?php echo e($u['usuario']); ?></div>
                <div class="usr-email"><?php echo e($u['email'] ?? '—'); ?></div>
              </div>
            </div>
          </td>
          <td>
            <span class="rol-badge rol-<?php echo $u['rol']; ?>"><?php echo ucfirst($u['rol']); ?></span>
          </td>
          <td>
            <?php if($bloqueado): ?>
              <span class="estado-bloqueado">🔒 Bloqueado</span>
            <?php else: ?>
              <span class="estado-activo">✅ Activo</span>
            <?php endif; ?>
          </td>
          <td style="color:var(--text-muted);font-size:13px;"><?php echo e($u['telefono'] ?? '—'); ?></td>
          <td>
            <div class="usr-actions">
              <a href="index.php?c=admin&a=editarUsuario&id=<?php echo $u['id']; ?>" class="btn-edit">✏️ Editar</a>
              <button class="btn-info" onclick="verAuditoria(<?php echo $u['id']; ?>)">👁️</button>
              <?php if($bloqueado): ?>
                <a href="index.php?c=admin&a=desbloquearUsuario&id=<?php echo $u['id']; ?>&csrf_token=<?php echo $csrf_token; ?>"
                   class="btn-unlock"
                   onclick="return confirm('¿Desbloquear a <?php echo e($u['usuario']); ?>?');">🔓 Rescatar</a>
              <?php endif; ?>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <div class="usr-empty" id="sinResultados" style="display:none;">😕 No se encontraron usuarios con ese criterio.</div>
  </div>

</div>
</div>

<!-- FOOTER -->
<footer class="footer">
  <div class="footer-grid">
    <div><h4>TechStore</h4><p>El envío siempre va por nuestra cuenta. Llevando la innovación a todos los rincones de El Salvador.</p></div>
    <div><h4>Navegación</h4><a href="index.php">Inicio</a><a href="index.php?c=tienda&a=favoritos">Mis Favoritos</a></div>
    <div><h4>Políticas</h4><a href="#">Términos y Condiciones</a><a href="#">Política de Privacidad</a></div>
    <div><h4>Contacto Seguro</h4><p>📧 soporte@techstore.com</p><p>📍 San Salvador, El Salvador</p><p>🛡️ Sitio verificado.</p></div>
  </div>
  <div class="footer-bottom">&copy; <?php echo date('Y'); ?> TechStore. Todos los derechos reservados.</div>
</footer>

<!-- FLOTANTES -->
<a href="https://wa.me/50370000000?text=Hola,%20necesito%20ayuda" class="whatsapp-float" target="_blank">💬</a>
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

<!-- Modal info usuario -->
<div class="usr-modal-overlay" id="modalUsuarioInfo">
  <div class="usr-modal">
    <button class="usr-modal-close" onclick="document.getElementById('modalUsuarioInfo').style.display='none'">✖</button>
    <h2>👁️ Info del Usuario</h2>
    <div class="usr-modal-row"><span class="lbl">Usuario:</span><span id="u_nom" style="font-weight:600;"></span></div>
    <div class="usr-modal-row"><span class="lbl">Email:</span><span id="u_mail"></span></div>
    <div class="usr-modal-row"><span class="lbl">Teléfono:</span><span id="u_tel"></span></div>
    <div class="usr-modal-row"><span class="lbl">Dirección:</span><span id="u_dir"></span></div>
    <div class="usr-modal-row"><span class="lbl">Intentos fallidos:</span><span id="u_fallos" style="color:#ef4444;font-weight:700;"></span></div>
    <div style="text-align:center;margin-top:20px;" id="caja_desbloqueo"></div>
  </div>
</div>

<script>
// Filtro usuarios
function filtrarUsuarios() {
  let q      = document.getElementById('filtroNombre').value.toLowerCase().trim();
  let rol    = document.getElementById('filtroRol').value;
  let estado = document.getElementById('filtroEstado').value;
  let filas  = document.querySelectorAll('#tablaUsuarios tbody tr');
  let visible = 0;
  filas.forEach(tr => {
    let nombre  = (tr.dataset.nombre || '') + ' ' + (tr.dataset.email || '');
    let trRol   = tr.dataset.rol    || '';
    let trEst   = tr.dataset.estado || '';
    let ok = nombre.includes(q)
          && (rol    === '' || trRol === rol)
          && (estado === '' || trEst === estado);
    tr.classList.toggle('hidden-row', !ok);
    if(ok) visible++;
  });
  document.getElementById('contadorUsuarios').textContent = visible + ' usuarios';
  document.getElementById('sinResultados').style.display = visible === 0 ? 'block' : 'none';
}

// Modal detalle usuario
function verAuditoria(id) {
  fetch('index.php?c=admin&a=obtenerDetallesUsuario&id=' + id)
  .then(r => r.json())
  .then(d => {
    document.getElementById('u_nom').innerText   = d.usuario;
    document.getElementById('u_mail').innerText  = d.email    || 'N/A';
    document.getElementById('u_tel').innerText   = d.telefono || 'N/A';
    document.getElementById('u_dir').innerText   = d.direccion|| 'N/A';
    document.getElementById('u_fallos').innerText= d.intentos_fallidos;
    let btn = d.intentos_fallidos > 0 || d.bloqueo_hasta != null
      ? `<button onclick="desbloquearUser(${id})" style="background:#10b981;color:white;border:none;padding:10px 22px;border-radius:8px;cursor:pointer;font-weight:bold;font-size:14px;">🔓 Forzar Desbloqueo</button>`
      : `<span style="color:#10b981;font-weight:bold;">✅ Cuenta Activa y Sana</span>`;
    document.getElementById('caja_desbloqueo').innerHTML = btn;
    document.getElementById('modalUsuarioInfo').style.display = 'flex';
  });
}

function desbloquearUser(id) {
  let fd = new FormData(); fd.append('id', id); fd.append('csrf_token', '<?= $csrf_token ?>');
  fetch('index.php?c=admin&a=desbloquearUsuarioAjax', {method:'POST', body:fd})
  .then(r => r.json())
  .then(d => {
    if(d.success) {
      Swal.fire('¡Desbloqueado!','El usuario ya puede iniciar sesión.','success');
      document.getElementById('modalUsuarioInfo').style.display = 'none';
      location.reload();
    }
  });
}

// Search AJAX navbar
document.getElementById('searchInput')?.addEventListener('input', function(e) {
  let q=e.target.value, resBox=document.getElementById('ajaxResults');
  if(q.length<2){resBox.style.display='none';return}
  fetch('index.php?c=tienda&a=buscarAjax&q='+q).then(r=>r.json()).then(data=>{
    if(data.length>0){let html='';data.forEach(p=>{html+=`<a href="index.php?c=tienda&a=producto&id=${p.id}"><img src="${p.imagen}"> ${p.nombre} - <b>$${p.precio}</b></a>`});resBox.innerHTML=html;resBox.style.display='block'}else{resBox.style.display='none'}
  });
});
document.addEventListener('click',e=>{if(e.target.id!=='searchInput'){let r=document.getElementById('ajaxResults');if(r)r.style.display='none'}});

function mostrarToast(m,i='✅'){let c=document.getElementById('toast-container'),t=document.createElement('div');t.className='toast';t.innerHTML=`<span style="font-size:20px;">${i}</span> <span>${m}</span>`;c.appendChild(t);setTimeout(()=>t.classList.add('show'),10);setTimeout(()=>{t.classList.remove('show');setTimeout(()=>t.remove(),300)},3000)}
function abrirSideCart(){document.getElementById('side-cart-menu').classList.add('open');document.getElementById('cart-overlay-bg').classList.add('open');actualizarSideCart()}
function cerrarSideCart(){document.getElementById('side-cart-menu').classList.remove('open');document.getElementById('cart-overlay-bg').classList.remove('open')}
function actualizarSideCart(){fetch('index.php?c=tienda&a=obtenerCarritoAjax').then(r=>r.json()).then(d=>{document.getElementById('side-cart-items').innerHTML=d.html;document.getElementById('side-cart-total').innerText='$'+d.total;document.getElementById('cart-count').innerText=d.count;document.getElementById('side-cart-footer').style.display=d.count>0?'block':'none'})}
function removerCarrito(k){fetch('index.php?c=tienda&a=removerCarritoAjax&k='+k).then(r=>r.json()).then(()=>{actualizarSideCart();mostrarToast('Producto removido','🗑️')})}

document.addEventListener('DOMContentLoaded',()=>{let s=sessionStorage.getItem('scrollpos_'+window.location.href);if(s)window.scrollTo(0,s)});
window.addEventListener('beforeunload',()=>{sessionStorage.setItem('scrollpos_'+window.location.href,window.scrollY)});
</script>
<script src="assets/js/app.js"></script>
</body>
</html>

